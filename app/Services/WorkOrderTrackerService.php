<?php

namespace App\Services;

use App\Adapters\WhatsAppAdapter;
use App\Models\UsCustomerOrder;
use App\Models\WorkOrderChase;
use App\Models\WorkOrderChaseLog;
use App\UsOrderPackingListOrder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WorkOrderTrackerService
{
    public const ESCALATE_AFTER = 3;

    public const CLIQ_CHANNEL_ID = 'P5692462000006351005';

    /** WhatsApp group that also receives the logistics report (same chunks as Cliq). */
    public const WHATSAPP_GROUP_ID = '120363427328017440@g.us';

    /** Set false to stop sending that channel. */
    public const SEND_CLIQ = true;
    public const SEND_WHATSAPP = true;

    /** Only consider orders with job_date on/after this date. */
    public const MIN_JOB_DATE = '2026-01-01';

    /**
     * Test / internal customers — never chase.
     * Matched against customer company_name or name (case-insensitive).
     */
    public const EXCLUDED_CUSTOMER_NAMES = [
        'print 247',
        'print 247 llc',
        'test customer linda james',
        'color wing',
        'colorwing',
        'color wing llc',
        'colorwing llc',
    ];

    /** Colorwing business-company ids — never chase / never include in report. */
    public const COLORWING_COMPANY_IDS = [];

    public const KIND_FOLDING = 'folding';
    public const KIND_MYLOR = 'mylor';
    public const KIND_MYLOR_GRAVURE = 'mylor_gravure';
    public const KIND_LABEL = 'label';
    public const KIND_RIGID = 'rigid';
    public const KIND_OTHER = 'other';

    public const THRESHOLD_FOLDING = 10;
    public const THRESHOLD_MYLOR = 10;
    public const THRESHOLD_MYLOR_GRAVURE = 12;
    public const THRESHOLD_LABEL = 10;
    public const THRESHOLD_RIGID = 13;
    public const THRESHOLD_OTHER = 10;

    /** Early watch list: show under "To be shipped" from this many business days. */
    public const TO_BE_SHIPPED_DAYS = 8;

    /** Minimum business days used for candidate SQL cutoff */
    public const THRESHOLD_MIN = 8;

    public const CLOSE_PRODUCTION_NOT_SHIP = 'production_not_ship';

    /** Cliq text key hard-limit is 5000; stay under with margin. */
    public const CLIQ_MAX_CHARS = 4500;

    /**
     * Create chase cases for in-production orders past threshold with no packing list.
     */
    public function syncOpenCases(): int
    {
        $created = 0;
        $minJobDate = Carbon::parse(self::MIN_JOB_DATE)->startOfDay();
        // Pull candidates at least TO_BE_SHIPPED_DAYS business days old (Sat/Sun excluded).
        $candidateCutoff = Carbon::today()->subWeekdays(self::THRESHOLD_MIN)->toDateString();

        $orders = UsCustomerOrder::query()
            ->where('new_status', 3)
            ->where(function ($q) {
                $q->whereNull('production_not_ship')->orWhere('production_not_ship', 0);
            })
            ->where(function ($q) {
                $q->whereNull('on_hold')->orWhere('on_hold', 0);
            })
            ->whereNotNull('job_date')
            ->whereDate('job_date', '>=', $minJobDate->toDateString())
            ->whereDate('job_date', '<=', $candidateCutoff)
            ->whereHas('customer', function ($q) {
                $this->applyExcludedCustomerFilter($q);
            })
            ->whereDoesntHave('activeWorkOrderChases')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('us_order_packing_list_orders')
                    ->whereColumn('us_order_packing_list_orders.order_id', 'us_customer_order.id');
            })
            ->with(['inv_detail', 'queryDetail', 'customer'])
            ->orderBy('id')
            ->get();

        foreach ($orders as $order) {
            if ($this->isExcludedCustomer($order) || $this->isProductionNotShip($order) || $this->isColorWingOrder($order) || (int) ($order->on_hold ?? 0) === 1) {
                continue;
            }

            $kindInfo = $this->resolveProductKind($order);
            $daysInProd = $this->businessDaysSinceJobDate($order);
            if ($daysInProd < self::TO_BE_SHIPPED_DAYS) {
                continue;
            }

            if ($this->hasPackingList((int) $order->id)) {
                continue;
            }

            $chase = WorkOrderChase::create([
                'order_id' => $order->id,
                'product_kind' => $kindInfo['kind'],
                'threshold_days' => $kindInfo['days'],
                'status' => WorkOrderChase::STATUS_OPEN,
                'next_ask_at' => Carbon::today()->toDateString(),
                'unanswered_chase_count' => 0,
            ]);

            $this->log($chase, 'opened', [
                'order_ref' => $this->orderRef($order),
                'product_kind' => $kindInfo['kind'],
                'threshold_days' => $kindInfo['days'],
                'days_in_production' => $daysInProd,
            ]);

            $created++;
        }

        return $created;
    }

    public function isTexasWeekend(): bool
    {
        return Carbon::now('America/Chicago')->isWeekend();
    }

    /**
     * Process due chases and send Cliq immediately (used by --sync).
     */
    public function runDailyChase(): array
    {
        if ($this->isTexasWeekend()) {
            Log::info('WorkOrderTracker skipped: Saturday/Sunday holiday');

            return [
                'synced' => 0,
                'notified' => 0,
                'escalated' => 0,
                'closed' => 0,
                'reports' => 0,
                'skipped' => true,
            ];
        }
        $result = $this->processDailyChase();
        $reports = 0;

        $report = $result['report'] ?? [];
        $hasRows = !empty($report['late'])
            || !empty($report['to_be_shipped'])
            || !empty($report['orders']);
        if ($hasRows && $this->sendLogisticsReport($report)) {
            $reports = 1;
        }

        return [
            'synced' => $result['synced'],
            'notified' => $result['notified'],
            'escalated' => $result['escalated'],
            'closed' => $result['closed'],
            'reports' => $reports,
        ];
    }

    /**
     * Sync + update chase cases. Returns one serializable logistics report (no Cliq send).
     */
    public function processDailyChase(): array
    {
        if ($this->isTexasWeekend()) {
            Log::info('WorkOrderTracker process skipped: Saturday/Sunday holiday');

            return [
                'synced' => 0,
                'notified' => 0,
                'escalated' => 0,
                'closed' => 0,
                'report' => [
                    'late' => [],
                    'to_be_shipped' => [],
                    'orders' => [],
                ],
                'skipped' => true,
            ];
        }
        $synced = $this->syncOpenCases();
        $closed = $this->closeResolvedCases();
        $notified = 0;
        $escalated = 0;

        $chases = WorkOrderChase::query()
            ->active()
            ->with(['order.customer', 'order.inv_detail', 'order.queryDetail', 'order.facility'])
            ->get();

        $lateOrders = [];
        $toBeShippedOrders = [];

        foreach ($chases as $chase) {
            $order = $chase->order;
            if (!$order) {
                $this->closeChase($chase, 'manual', null, ['reason' => 'order_missing']);
                $closed++;
                continue;
            }

            if ((int) $order->new_status !== 3) {
                $this->closeChase($chase, 'left_production');
                $closed++;
                continue;
            }

            if ($this->hasPackingList((int) $order->id)) {
                $this->closeChase($chase, 'packing_list_created');
                $closed++;
                continue;
            }

            if ($this->isExcludedCustomer($order)) {
                $this->closeChase($chase, 'manual', null, ['reason' => 'excluded_customer']);
                $closed++;
                continue;
            }

            if ($this->isColorWingOrder($order)) {
                $this->closeChase($chase, 'manual', null, ['reason' => 'color_wing']);
                $closed++;
                continue;
            }

            if ($this->isProductionNotShip($order)) {
                $this->closeChase($chase, self::CLOSE_PRODUCTION_NOT_SHIP, null, ['reason' => 'production_not_ship']);
                $closed++;
                continue;
            }

            if ((int) ($order->on_hold ?? 0) === 1) {
                $this->closeChase($chase, 'on_hold', null, ['reason' => 'on_hold']);
                $closed++;
                continue;
            }

            $kindInfo = $this->resolveProductKind($order);
            $daysInProd = $this->businessDaysSinceJobDate($order);
            $isDue = $chase->next_ask_at === null
                || Carbon::parse($chase->next_ask_at)->startOfDay()->lte(Carbon::today()->startOfDay());

            // Escalate / unanswered count ONLY for late orders that are due.
            // Every job run still includes both lists in the outgoing message.
            if (!$this->isLateOrder($order, $chase)) {
                if ($isDue) {
                    $chase->product_kind = $kindInfo['kind'];
                    $chase->threshold_days = $kindInfo['days'];
                    $chase->next_ask_at = Carbon::tomorrow()->toDateString();
                    $chase->save();
                }

                if ($this->isToBeShippedOrder($order, $chase)) {
                    $toBeShippedOrders[] = $this->makeReportOrderRow($chase, $order, $kindInfo, $daysInProd, false);
                }
                continue;
            }

            $justEscalated = false;
            if ($isDue) {
                // Resume from reason hold when expected ship date has arrived.
                if ($chase->status === WorkOrderChase::STATUS_REASON_HOLD) {
                    $chase->status = WorkOrderChase::STATUS_OPEN;
                }

                $chase->unanswered_chase_count = (int) $chase->unanswered_chase_count + 1;
                $chase->last_notified_at = Carbon::now();
                $chase->next_ask_at = Carbon::tomorrow()->toDateString();
                $notified++;

                if ($chase->unanswered_chase_count >= self::ESCALATE_AFTER) {
                    $chase->status = WorkOrderChase::STATUS_ESCALATED;
                    $justEscalated = true;
                    $this->log($chase, 'escalated', [
                        'unanswered_chase_count' => $chase->unanswered_chase_count,
                    ]);
                    $escalated++;
                } else {
                    $chase->status = WorkOrderChase::STATUS_OPEN;
                    $this->log($chase, 'notified', [
                        'unanswered_chase_count' => $chase->unanswered_chase_count,
                    ]);
                }

                $chase->product_kind = $kindInfo['kind'];
                $chase->threshold_days = $kindInfo['days'];
                $chase->save();
            }

            $lateOrders[] = $this->makeReportOrderRow(
                $chase,
                $order,
                $kindInfo,
                $daysInProd,
                $justEscalated || $chase->status === WorkOrderChase::STATUS_ESCALATED
            );
        }

        return [
            'synced' => $synced,
            'notified' => $notified,
            'escalated' => $escalated,
            'closed' => $closed,
            'report' => [
                'late' => $lateOrders,
                'to_be_shipped' => $toBeShippedOrders,
                'orders' => $lateOrders,
            ],
        ];
    }

    protected function makeReportOrderRow(
        WorkOrderChase $chase,
        UsCustomerOrder $order,
        array $kindInfo,
        int $daysInProd,
        bool $escalated
    ): array {
        $customer = $order->customer;

        return [
            'chase_id' => $chase->id,
            'order_id' => $order->id,
            'order_ref' => $this->orderRef($order),
            'customer' => optional($customer)->company_name ?: optional($customer)->name ?: 'N/A',
            'product_kind' => $kindInfo['kind'],
            'kind_label' => $this->kindLabel($kindInfo['kind']),
            'days_in_production' => $daysInProd,
            'threshold_days' => $kindInfo['days'],
            'facility' => optional($order->facility)->name,
            'delay_reason' => $chase->delay_reason,
            'expected_ship_date' => optional($chase->expected_ship_date)->toDateString(),
            'status' => $chase->status,
            'escalated' => $escalated,
        ];
    }

    /**
     * Close active chases that now have a packing list or left production.
     */
    public function closeResolvedCases(): int
    {
        $closed = 0;

        $chases = WorkOrderChase::query()
            ->active()
            ->with('order')
            ->get();

        foreach ($chases as $chase) {
            $order = $chase->order;
            if (!$order) {
                $this->closeChase($chase, 'manual', null, ['reason' => 'order_missing']);
                $closed++;
                continue;
            }

            if ((int) $order->new_status !== 3) {
                $this->closeChase($chase, 'left_production');
                $closed++;
                continue;
            }

            if ($this->hasPackingList((int) $order->id)) {
                $this->closeChase($chase, 'packing_list_created');
                $closed++;
                continue;
            }

            if ($this->isProductionNotShip($order)) {
                $this->closeChase($chase, self::CLOSE_PRODUCTION_NOT_SHIP, null, ['reason' => 'production_not_ship']);
                $closed++;
                continue;
            }

            if ($this->isColorWingOrder($order)) {
                $this->closeChase($chase, 'manual', null, ['reason' => 'color_wing']);
                $closed++;
                continue;
            }

            if ((int) ($order->on_hold ?? 0) === 1) {
                $this->closeChase($chase, 'on_hold', null, ['reason' => 'on_hold']);
                $closed++;
            }
        }

        return $closed;
    }

    /**
     * Tag order as production-but-not-ship: hide from tracker + block reverse to pending.
     */
    public function markProductionNotShip(WorkOrderChase $chase, $user = null, ?string $note = null): WorkOrderChase
    {
        $order = $chase->order ?: UsCustomerOrder::find($chase->order_id);
        if ($order) {
            stampOrderProductionNotShip($order);
        }

        if ($chase->status !== WorkOrderChase::STATUS_CLOSED) {
            $this->closeChase($chase, self::CLOSE_PRODUCTION_NOT_SHIP, $user, [
                'note' => $note,
            ]);
        } else {
            $this->log($chase, 'production_not_ship', [
                'note' => $note,
            ], $user ? $user->id : null);
        }

        return $chase->fresh(['order']);
    }

    public function isProductionNotShip(?UsCustomerOrder $order): bool
    {
        if (!$order) {
            return false;
        }

        return (int) ($order->production_not_ship ?? 0) === 1;
    }

    public function isColorWingOrder(?UsCustomerOrder $order): bool
    {
        if (!$order) {
            return false;
        }

        return in_array((int) optional($order->customer)->company_id, self::COLORWING_COMPANY_IDS, true)
            || $this->customerNameLooksLikeColorWing($order->customer);
    }

    /**
     * Set delay reason only (keeps status open unless already escalated).
     */
    public function setReason(WorkOrderChase $chase, string $reason, $user = null): WorkOrderChase
    {
        $chase->delay_reason = $reason;
        $chase->unanswered_chase_count = 0;
        if ($chase->status !== WorkOrderChase::STATUS_REASON_HOLD) {
            $chase->status = $chase->status === WorkOrderChase::STATUS_ESCALATED
                ? WorkOrderChase::STATUS_ESCALATED
                : WorkOrderChase::STATUS_OPEN;
        }
        $chase->save();

        $this->log($chase, 'reason_set', [
            'delay_reason' => $reason,
        ], $user ? $user->id : null);

        return $chase->fresh();
    }

    /**
     * Set expected ship date + reason; pause daily chase until that date.
     */
    public function setExpectedShipDate(
        WorkOrderChase $chase,
        Carbon $shipDate,
        string $reason,
        $user = null
    ): WorkOrderChase {
        if ($shipDate->lt(Carbon::today()->startOfDay())) {
            throw new \InvalidArgumentException('Expected ship date cannot be in the past.');
        }

        $chase->expected_ship_date = $shipDate->toDateString();
        $chase->delay_reason = $reason;
        $chase->next_ask_at = $shipDate->toDateString();
        $chase->status = WorkOrderChase::STATUS_REASON_HOLD;
        $chase->unanswered_chase_count = 0;
        $chase->save();

        $this->log($chase, 'ship_date_set', [
            'expected_ship_date' => $chase->expected_ship_date->toDateString(),
            'delay_reason' => $reason,
        ], $user ? $user->id : null);

        return $chase->fresh();
    }

    public function sendLogisticsReport(array $report): bool
    {
        $late = $report['late'] ?? null;
        $toBeShipped = $report['to_be_shipped'] ?? null;
        if ($late === null && $toBeShipped === null) {
            $late = $report['orders'] ?? [];
            $toBeShipped = [];
        }

        $late = is_array($late) ? $late : [];
        $toBeShipped = is_array($toBeShipped) ? $toBeShipped : [];

        if (empty($late) && empty($toBeShipped)) {
            Log::info('WorkOrderTracker Cliq skipped: empty report');
            return false;
        }

        $chunks = array_merge(
            $this->buildSectionReportChunks($late, 'late'),
            $this->buildSectionReportChunks($toBeShipped, 'to_be_shipped')
        );

        if (!self::SEND_CLIQ && !self::SEND_WHATSAPP) {
            Log::info('WorkOrderTracker send skipped: SEND_CLIQ and SEND_WHATSAPP are both false');
            return false;
        }

        $ok = true;
        foreach ($chunks as $index => $message) {
            if (self::SEND_CLIQ) {
                $sentCliq = $this->sendCliqChannelDirect($message);
                if (!$sentCliq) {
                    $ok = false;
                    Log::error('WorkOrderTracker Cliq chunk failed', [
                        'chunk' => $index + 1,
                        'total_chunks' => count($chunks),
                        'chars' => strlen($message),
                        'channel_id' => self::CLIQ_CHANNEL_ID,
                    ]);
                }
            }

            if (self::SEND_WHATSAPP) {
                $sentWhatsapp = $this->sendWhatsAppGroupDirect($message);
                if ($sentWhatsapp === false) {
                    $ok = false;
                    Log::error('WorkOrderTracker WhatsApp chunk failed', [
                        'chunk' => $index + 1,
                        'total_chunks' => count($chunks),
                        'chars' => strlen($message),
                        'group_id' => self::WHATSAPP_GROUP_ID,
                    ]);
                }
            }

            if ($index < count($chunks) - 1) {
                usleep(300000);
            }
        }

        return $ok;
    }

    /**
     * Send the same report chunk to the logistics WhatsApp group.
     *
     * @return bool|null true sent, false failed, null skipped (no group id)
     */
    protected function sendWhatsAppGroupDirect(string $message)
    {
        if (!self::SEND_WHATSAPP) {
            return null;
        }

        $groupId = trim((string) self::WHATSAPP_GROUP_ID);
        if ($groupId === '') {
            Log::warning('WorkOrderTracker WhatsApp skipped: WHATSAPP_GROUP_ID is empty');
            return null;
        }

        $appUrl = (string) config('app.url');
        $force = filter_var(env('WORK_ORDER_TRACKER_FORCE_CLIQ', false), FILTER_VALIDATE_BOOLEAN);
        $urlLooksLive = stripos($appUrl, 'erp.print247.us') !== false
            || stripos($appUrl, 'print247.us') !== false;

        if (!$force && !isDomainLive() && !$urlLooksLive) {
            Log::warning('WorkOrderTracker WhatsApp skipped: domain not live', [
                'app_url' => $appUrl,
                'is_domain_live' => isDomainLive(),
            ]);
            return false;
        }

        try {
            $result = app(WhatsAppAdapter::class)->send([
                'type' => WhatsAppAdapter::TYPE_TEXT,
                'target' => WhatsAppAdapter::TARGET_GROUP,
                'group_id' => $groupId,
                'message' => $message,
                'source' => 'work-order-tracker',
            ]);
            $ok = !empty($result['ok']);

            Log::info('WorkOrderTracker WhatsApp response', [
                'group_id' => $groupId,
                'ok' => $ok,
                'chars' => strlen($message),
                'api_message' => $result['message'] ?? null,
            ]);

            return $ok;
        } catch (\Throwable $e) {
            Log::error('WorkOrderTracker WhatsApp failed: ' . $e->getMessage(), [
                'group_id' => $groupId,
            ]);
            return false;
        }
    }

    /**
     * Send Cliq channel message without relying on isDomainLive() (broken in artisan/cron on private IP).
     * Uses longer timeout than ZohoCliqHelper (1s) so Vercel can respond.
     */
    protected function sendCliqChannelDirect(string $message): bool
    {
        if (!self::SEND_CLIQ) {
            return true;
        }

        $channelId = trim((string) self::CLIQ_CHANNEL_ID);
        if ($channelId === '') {
            Log::warning('WorkOrderTracker Cliq skipped: CLIQ_CHANNEL_ID is empty');
            return false;
        }

        try {
            $payload = json_encode([
                'channelId' => $channelId,
                'message' => $message,
            ]);

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => 'https://zoho-chat-node-t3qv.vercel.app/api/send-channel-message',
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Content-Length: ' . strlen($payload),
                ],
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
            ]);
            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($errno) {
                Log::error('WorkOrderTracker Cliq curl error', [
                    'channel_id' => $channelId,
                    'errno' => $errno,
                    'error' => $error,
                ]);
                return false;
            }

            $apiOk = false;
            if (is_string($body) && $body !== '') {
                $decoded = json_decode($body, true);
                if (is_array($decoded) && array_key_exists('success', $decoded)) {
                    $apiOk = (bool) $decoded['success'];
                } else {
                    $apiOk = $status >= 200 && $status < 300;
                }
            } else {
                $apiOk = $status >= 200 && $status < 300;
            }

            Log::info('WorkOrderTracker Cliq response', [
                'channel_id' => $channelId,
                'http_status' => $status,
                'api_ok' => $apiOk,
                'chars' => strlen($message),
                'body' => is_string($body) ? substr($body, 0, 500) : null,
            ]);

            return $apiOk;
        } catch (\Throwable $e) {
            Log::error('WorkOrderTracker Cliq failed: ' . $e->getMessage(), [
                'channel_id' => $channelId,
            ]);
            return false;
        }
    }

    /**
     * Build one or more Cliq messages under the 5000-char Cliq text limit.
     *
     * @return string[]
     */
    public function buildLogisticsReportChunks(array $report): array
    {
        $late = $report['late'] ?? null;
        $toBeShipped = $report['to_be_shipped'] ?? null;
        if ($late === null && $toBeShipped === null) {
            $late = $report['orders'] ?? [];
            $toBeShipped = [];
        }

        return array_merge(
            $this->buildSectionReportChunks(is_array($late) ? $late : [], 'late'),
            $this->buildSectionReportChunks(is_array($toBeShipped) ? $toBeShipped : [], 'to_be_shipped')
        );
    }

    /**
     * @param array<int, array> $orders
     * @return string[]
     */
    protected function buildSectionReportChunks(array $orders, string $section): array
    {
        if ($orders === []) {
            return [];
        }

        $isLate = $section === 'late';
        $link = url('/admin/work-order-chases?tab=' . ($isLate ? 'late' : 'to_be_shipped'));
        $date = Carbon::today()->format('d M Y');
        $total = count($orders);
        $divider = '──────────────────────';
        $title = $isLate
            ? '*WORK ORDER TRACKER — LATE ORDERS*'
            : '*WORK ORDER TRACKER — TO BE SHIPPED*';
        $subtitle = $isLate
            ? 'Packing list missing · past product limit'
            : 'Packing list missing · approaching product limit';
        $countLabel = $isLate ? 'Late orders' : 'To be shipped';

        $orderBlocks = [];
        $i = 1;
        foreach ($orders as $row) {
            $orderBlocks[] = $this->formatOrderBlock($row, $i);
            $i++;
        }

        $chunks = [];
        $currentBlocks = [];
        $headerReserve = 280;
        $footerReserve = 80;
        $maxBody = self::CLIQ_MAX_CHARS - $headerReserve - $footerReserve;

        foreach ($orderBlocks as $block) {
            $candidate = $currentBlocks === []
                ? $block
                : implode("\n", $currentBlocks) . "\n" . $block;

            if (strlen($candidate) > $maxBody && $currentBlocks !== []) {
                $chunks[] = $currentBlocks;
                $currentBlocks = [$block];
            } else {
                $currentBlocks[] = $block;
            }
        }
        if ($currentBlocks !== []) {
            $chunks[] = $currentBlocks;
        }

        $messages = [];
        $partCount = max(1, count($chunks));
        foreach ($chunks as $partIndex => $blocks) {
            $part = $partIndex + 1;
            $lines = [];
            $lines[] = $divider;
            $lines[] = $title;
            $lines[] = $subtitle;
            $lines[] = $divider;
            $lines[] = 'Date: *' . $date . '*';
            $lines[] = $countLabel . ': *' . $total . '* | Part *' . $part . '/' . $partCount . '*';
            $lines[] = $divider;
            $lines[] = implode("\n", $blocks);
            $lines[] = $divider;
            $lines[] = 'Admin: ' . $link;
            $messages[] = implode("\n", $lines);
        }

        return $messages;
    }

    protected function formatOrderBlock(array $row, int $index): string
    {
        $tag = !empty($row['escalated']) ? ' 🚨' : '';
        $reason = trim((string) ($row['delay_reason'] ?? ''));
        if (strlen($reason) > 80) {
            $reason = substr($reason, 0, 77) . '...';
        }
        $ship = $row['expected_ship_date'] ?? null;
        $ref = $row['order_ref'] ?? ('#' . ($row['order_id'] ?? ''));
        $customer = $row['customer'] ?? 'N/A';
        if (strlen($customer) > 40) {
            $customer = substr($customer, 0, 37) . '...';
        }
        $type = $row['kind_label'] ?? $row['product_kind'] ?? 'Other';
        $days = (int) ($row['days_in_production'] ?? 0);
        $limit = (int) ($row['threshold_days'] ?? 0);

        $line = $index . '. *' . $ref . '*' . $tag
            . "\n" . $customer . ' | Type: *' . $type . '* | ' . $days . 'd/' . $limit;

        $meta = [];
        if ($reason !== '') {
            $meta[] = 'reason: ' . $reason;
        }
        if (!empty($ship)) {
            $meta[] = 'ship: ' . $ship;
        }
        if ($meta !== []) {
            $line .= "\n" . implode(' | ', $meta);
        }

        return $line;
    }

    /** @deprecated use buildLogisticsReportChunks */
    public function buildLogisticsReportMessage(array $report): string
    {
        $chunks = $this->buildLogisticsReportChunks($report);
        return $chunks[0] ?? '';
    }

    /**
     * @return array{kind: string, days: int}
     */
    public function resolveProductKind(UsCustomerOrder $order): array
    {
        $type = null;
        $printMachine = null;

        if ($order->inv_detail && !empty($order->inv_detail->json)) {
            $json = json_decode($order->inv_detail->json);
            if ($json && isset($json->type)) {
                $type = (int) $json->type;
            }
            if ($json && isset($json->print_machine)) {
                $printMachine = $json->print_machine;
            }
        }

        if ($type === null && $order->queryDetail) {
            $type = (int) $order->queryDetail->type;
        }

        if ($printMachine === null && $order->queryDetail) {
            $printMachine = $order->queryDetail->print_machine;
        }

        // type: 1=folding, 2=mylor, 3=label, 4=rigid
        if ($type === 4) {
            return ['kind' => self::KIND_RIGID, 'days' => self::THRESHOLD_RIGID];
        }

        if ($type === 2) {
            if ($this->printMachineHasGravure($printMachine)) {
                return ['kind' => self::KIND_MYLOR_GRAVURE, 'days' => self::THRESHOLD_MYLOR_GRAVURE];
            }
            return ['kind' => self::KIND_MYLOR, 'days' => self::THRESHOLD_MYLOR];
        }

        if ($type === 1) {
            return ['kind' => self::KIND_FOLDING, 'days' => self::THRESHOLD_FOLDING];
        }

        if ($type === 3) {
            return ['kind' => self::KIND_LABEL, 'days' => self::THRESHOLD_LABEL];
        }

        return ['kind' => self::KIND_OTHER, 'days' => self::THRESHOLD_OTHER];
    }

    public function kindLabel(?string $kind): string
    {
        switch ($kind) {
            case self::KIND_FOLDING:
                return 'Folding';
            case self::KIND_MYLOR:
                return 'Mylor';
            case self::KIND_MYLOR_GRAVURE:
            case 'mylar_gravure': // legacy stored value
                return 'Mylor Gravure';
            case self::KIND_LABEL:
                return 'Label';
            case self::KIND_RIGID:
                return 'Rigid';
            default:
                return 'Other';
        }
    }

    /**
     * Business days since job_date (Saturday & Sunday excluded).
     */
    public function businessDaysSinceJobDate(UsCustomerOrder $order): int
    {
        if (empty($order->job_date)) {
            return 0;
        }

        $job = Carbon::parse($order->job_date)->startOfDay();
        $today = Carbon::today()->startOfDay();

        if ($job->greaterThan($today)) {
            return 0;
        }

        return max(0, (int) $job->diffInWeekdays($today));
    }

    public function calendarDaysSinceJobDate(UsCustomerOrder $order): int
    {
        return $this->businessDaysSinceJobDate($order);
    }

    /**
     * Late = business days have reached/exceeded the product-kind threshold.
     */
    public function isLateOrder(?UsCustomerOrder $order, ?WorkOrderChase $chase = null): bool
    {
        if (!$order) {
            return false;
        }

        $kindInfo = $this->resolveProductKind($order);
        $threshold = (int) ($kindInfo['days'] ?? optional($chase)->threshold_days ?? self::THRESHOLD_OTHER);

        return $this->businessDaysSinceJobDate($order) >= $threshold;
    }

    /**
     * To be shipped watch list: 8+ business days but not yet late.
     */
    public function isToBeShippedOrder(?UsCustomerOrder $order, ?WorkOrderChase $chase = null): bool
    {
        if (!$order) {
            return false;
        }

        $days = $this->businessDaysSinceJobDate($order);
        if ($days < self::TO_BE_SHIPPED_DAYS) {
            return false;
        }

        return !$this->isLateOrder($order, $chase);
    }

    public function hasPackingList(int $orderId): bool
    {
        return UsOrderPackingListOrder::where('order_id', $orderId)->exists();
    }

    public function orderRef(?UsCustomerOrder $order): string
    {
        if (!$order) {
            return 'N/A';
        }

        $ref = $order->order_ref;
        if ($ref !== null && $ref !== '') {
            return (string) $ref;
        }

        return '#' . $order->id;
    }

    /**
     * Internal / test customers that should never be chased.
     */
    public function isExcludedCustomer(?UsCustomerOrder $order): bool
    {
        if (!$order) {
            return false;
        }

        $customer = $order->customer;
        if (!$customer) {
            return false;
        }

        $names = array_filter([
            strtolower(trim((string) $customer->company_name)),
            strtolower(trim((string) $customer->name)),
        ]);

        foreach ($names as $name) {
            if (in_array($name, self::EXCLUDED_CUSTOMER_NAMES, true)) {
                return true;
            }
        }

        return false;
    }

    public function applyExcludedCustomerFilter($customerQuery): void
    {
        $excluded = self::EXCLUDED_CUSTOMER_NAMES;
        $customerQuery->where(function ($q) use ($excluded) {
            foreach ($excluded as $name) {
                $q->whereRaw('LOWER(TRIM(COALESCE(company_name, ""))) != ?', [$name])
                    ->whereRaw('LOWER(TRIM(COALESCE(name, ""))) != ?', [$name]);
            }
        })->where(function ($q) {
            $q->whereNull('company_id')->orWhereNotIn('company_id', self::COLORWING_COMPANY_IDS);
        })->whereRaw('LOWER(CONCAT(COALESCE(company_name, ""), " ", COALESCE(name, ""))) NOT LIKE ?', ['%colorwing%'])
            ->whereRaw('LOWER(CONCAT(COALESCE(company_name, ""), " ", COALESCE(name, ""))) NOT LIKE ?', ['%color wing%']);
    }

    protected function customerNameLooksLikeColorWing($customer): bool
    {
        if (!$customer) {
            return false;
        }

        $haystack = strtolower(trim((string) $customer->company_name) . ' ' . trim((string) $customer->name));

        return strpos($haystack, 'colorwing') !== false || strpos($haystack, 'color wing') !== false;
    }

    protected function printMachineHasGravure($printMachine): bool
    {
        if ($printMachine === null || $printMachine === '') {
            return false;
        }

        if (is_string($printMachine)) {
            $decoded = json_decode($printMachine, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $printMachine = $decoded;
            } else {
                return stripos($printMachine, 'gravure') !== false;
            }
        }

        if (is_array($printMachine)) {
            foreach ($printMachine as $machine) {
                if (is_string($machine) && stripos($machine, 'gravure') !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function closeChase(WorkOrderChase $chase, string $reason, $user = null, array $meta = []): void
    {
        $chase->status = WorkOrderChase::STATUS_CLOSED;
        $chase->closed_at = Carbon::now();
        $chase->close_reason = $reason;
        $chase->save();

        $this->log($chase, 'closed', array_merge(['close_reason' => $reason], $meta), $user ? $user->id : null);
    }

    protected function log(WorkOrderChase $chase, string $action, array $meta = [], ?int $userId = null): void
    {
        WorkOrderChaseLog::create([
            'chase_id' => $chase->id,
            'action' => $action,
            'meta' => $meta,
            'user_id' => $userId,
        ]);
    }
}
