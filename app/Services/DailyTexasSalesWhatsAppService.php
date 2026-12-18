<?php

namespace App\Services;

use App\Adapters\WhatsAppAdapter;
use App\InvoicePaymentHead;
use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DailyTexasSalesWhatsAppService
{
    public const TIMEZONE = 'America/Chicago';

    public const WINDOW_START_HOUR = 8;

    public const WINDOW_END_HOUR = 18;

    /**
     * @return array{
     *     from: Carbon,
     *     to: Carbon,
     *     texas_date: string,
     *     quotes_count: int,
     *     invoices_count: int,
     *     invoices_total: float,
     *     payments_count: int,
     *     payments_total: float,
     *     orders_count: int,
     *     text: string,
     *     voice_text: string,
     *     text_sent: bool,
     *     voice_sent: bool,
     *     skipped: bool,
     *     skip_reason: string|null
     * }
     */
    public function run(?string $texasDate = null, bool $dryRun = false, bool $sendVoice = true, bool $force = false): array
    {
        $window = $this->window($texasDate);
        $stats = $this->stats($window['from'], $window['to']);
        $text = $this->buildTextMessage($window, $stats);
        $voiceText = $this->buildVoiceScript($window, $stats);

        $textSent = false;
        $voiceSent = false;
        $skipped = false;
        $skipReason = null;
        $voiceError = null;

        $texasDay = Carbon::parse($window['texas_date'], self::TIMEZONE);
        if (! $force && $texasDay->isWeekend()) {
            $skipped = true;
            $skipReason = 'Saturday/Sunday holiday — summary not sent.';
            Log::info('Daily Texas sales WhatsApp skipped (weekend)', [
                'texas_date' => $window['texas_date'],
            ]);

            return array_merge($window, $stats, [
                'text' => $skipReason . "\n" . $text,
                'voice_text' => $voiceText,
                'text_sent' => false,
                'voice_sent' => false,
                'skipped' => true,
                'skip_reason' => $skipReason,
                'voice_error' => null,
            ]);
        }

        if (! $dryRun) {
            $groupId = trim((string) config('whatsapp.daily_sales_group_id', config('whatsapp.group_id')));
//            $groupId = "120363432297309484@g.us";
            $whatsapp = app(WhatsAppAdapter::class);
            $textResult = $whatsapp->send([
                'type' => WhatsAppAdapter::TYPE_TEXT,
                'target' => WhatsAppAdapter::TARGET_GROUP,
                'group_id' => $groupId !== '' ? $groupId : null,
                'message' => $text,
                'source' => 'daily-texas-sales',
            ]);
            $textSent = ! empty($textResult['ok']);

            if (! $textSent) {
                Log::error('Daily Texas sales WhatsApp text failed', $textResult);
            }

            if ($sendVoice) {
                $voice = $this->makeVoiceFile($voiceText);
                $audioPath = $voice['path'] ?? null;
                $voiceError = $voice['error'] ?? null;
                if ($audioPath) {
                    $voiceResult = $whatsapp->send([
                        'type' => WhatsAppAdapter::TYPE_FILE,
                        'target' => WhatsAppAdapter::TARGET_GROUP,
                        'group_id' => $groupId !== '' ? $groupId : null,
                        'message' => 'Daily sales voice',
                        'file' => $audioPath,
                        'file_name' => 'daily-sales.mp3',
                        'source' => 'daily-texas-sales',
                    ]);
                    $voiceSent = ! empty($voiceResult['ok']);
                    if (! $voiceSent) {
                        $voiceError = (string) ($voiceResult['message'] ?? 'WhatsApp file send failed');
                        Log::error('Daily Texas sales WhatsApp voice failed', $voiceResult);
                    }
                    @unlink($audioPath);
                } else {
                    $voiceError = $voiceError ?: 'Voice file could not be generated';
                    Log::error('Daily Texas sales voice file could not be generated', [
                        'error' => $voiceError,
                    ]);
                }
            }
        }

        return array_merge($window, $stats, [
            'text' => $text,
            'voice_text' => $voiceText,
            'text_sent' => $textSent,
            'voice_sent' => $voiceSent,
            'skipped' => $skipped,
            'skip_reason' => $skipReason,
            'voice_error' => $voiceError,
        ]);
    }

    /**
     * @return array{from: Carbon, to: Carbon, texas_date: string}
     */
    public function window(?string $texasDate = null): array
    {
        if ($texasDate) {
            $day = Carbon::parse($texasDate, self::TIMEZONE)->startOfDay();
        } else {
            $now = Carbon::now(self::TIMEZONE);
            $day = $now->copy()->startOfDay();
            if ($now->hour < self::WINDOW_END_HOUR) {
                $day->subDay();
            }
        }

        $from = $day->copy()->setTime(self::WINDOW_START_HOUR, 0, 0);
        $to = $day->copy()->setTime(self::WINDOW_END_HOUR, 0, 0);

        return [
            'from' => $from,
            'to' => $to,
            'texas_date' => $day->toDateString(),
        ];
    }

    /**
     * @return array{quotes_count: int, invoices_count: int, invoices_total: float, payments_count: int, payments_total: float, orders_count: int}
     */
    public function stats(Carbon $fromTexas, Carbon $toTexas): array
    {
        $appTz = (string) config('app.timezone', 'Asia/Karachi');
        $from = $fromTexas->copy()->timezone($appTz)->toDateTimeString();
        $to = $toTexas->copy()->timezone($appTz)->toDateTimeString();

        $quotesCount = UsCustomerOrderLastest::query()
            ->whereIn('status_order', [4, 5])
            ->whereBetween('created_at', [$from, $to])
            ->count();

        $invoiceQuery = Invoice::query()
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 1);
            })
            ->whereBetween('created_at', [$from, $to]);

        $invoicesCount = (clone $invoiceQuery)->count();

        $paymentQuery = InvoicePaymentHead::query()
            ->whereNull('deleted_at')
            ->whereDate('date', $fromTexas->toDateString());

        $paymentsCount = (clone $paymentQuery)->count();
        $paymentsTotal = (float) (clone $paymentQuery)->sum('total_amount');

        $productionOrdersQuery = UsCustomerOrder::query()
            ->where('new_status', 3)
            ->whereDate('job_date', $fromTexas->toDateString());

        $ordersCount = (clone $productionOrdersQuery)->count();

        // Invoice amount: sum of invoice lines for orders that went into production (same set as Orders).
        $invoicesTotal = (float) (clone $productionOrdersQuery)
            ->whereNotNull('us_customer_order.invoice_detail_id')
            ->join('invoice_details', 'invoice_details.id', '=', 'us_customer_order.invoice_detail_id')
            ->where('invoice_details.status', 1)
            ->sum('invoice_details.line_total');

        return [
            'quotes_count' => $quotesCount,
            'invoices_count' => $invoicesCount,
            'invoices_total' => $invoicesTotal,
            'payments_count' => $paymentsCount,
            'payments_total' => $paymentsTotal,
            'orders_count' => $ordersCount,
        ];
    }

    /**
     * @param array{from: Carbon, to: Carbon, texas_date: string} $window
     * @param array{quotes_count: int, invoices_count: int, invoices_total: float, payments_count: int, payments_total: float, orders_count: int} $stats
     */
    public function buildTextMessage(array $window, array $stats): string
    {
        $dateLabel = Carbon::parse($window['texas_date'])->format('d M Y');
        $divider = '──────────────────────';

        return implode("\n", [
            "*{$dateLabel}*",
            $divider,
            '📊 *DAILY SALES REPORT*',
            $divider,
            'Quotes: *' . number_format($stats['quotes_count']) . '*',
            'Invoices: *' . number_format($stats['invoices_count']) . '*',
            'Invoice amount: *' . $this->money($stats['invoices_total']) . '*',
            'Payments: *' . number_format($stats['payments_count']) . '*',
            'Payment amount: *' . $this->money($stats['payments_total']) . '*',
            'Orders: *' . number_format($stats['orders_count']) . '*',
            $divider,
        ]);
    }

    /**
     * @param array{from: Carbon, to: Carbon, texas_date: string} $window
     * @param array{quotes_count: int, invoices_count: int, invoices_total: float, payments_count: int, payments_total: float, orders_count: int} $stats
     */
    public function buildVoiceScript(array $window, array $stats): string
    {
        $name = trim((string) config('whatsapp.daily_sales_voice_to', 'Shoaib')) ?: 'Shoaib';
        $dateLabel = Carbon::parse($window['texas_date'])->format('F jS');
        $quotes = (int) $stats['quotes_count'];
        $invoices = (int) $stats['invoices_count'];
        $payments = (int) $stats['payments_count'];
        $orders = (int) $stats['orders_count'];
        $quoteLine = $this->speakInt($quotes) . ' ' . $this->plural($quotes, 'quote');
        $invoiceLine = $this->speakInt($invoices) . ' ' . $this->plural($invoices, 'invoice');
        $paymentLine = $this->speakInt($payments) . ' ' . $this->plural($payments, 'payment');
        $orderLine = $this->speakInt($orders) . ' ' . $this->plural($orders, 'order');

        return "Hey {$name}. "
            . "Just a quick update for {$dateLabel}. "
            . "We got {$quoteLine}, and {$invoiceLine} for " . $this->speakMoneyWords((float) $stats['invoices_total']) . '. '
            . "Payments were {$paymentLine}, for " . $this->speakMoneyWords((float) $stats['payments_total']) . '. '
            . "And {$orderLine} went into production.";
    }

    protected function plural(int $count, string $word): string
    {
        return $count === 1 ? $word : $word . 's';
    }

    protected function money(float $amount): string
    {
        return '$' . number_format(round($amount, 0));
    }

    protected function speakInt(int $number): string
    {
        return $this->spellNumber($number);
    }

    protected function speakMoneyWords(float $amount): string
    {
        $dollars = (int) round($amount);

        return $this->spellNumber($dollars) . ' dollars';
    }

    protected function speakMoney(float $amount): string
    {
        return $this->speakMoneyWords($amount);
    }

    protected function spellNumber(int $number): string
    {
        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
            $spoken = $formatter->format($number);
            if (is_string($spoken) && $spoken !== '') {
                return $spoken;
            }
        }

        return (string) $number;
    }

    /**
     * @return array{path: string|null, error: string|null}
     */
    protected function makeVoiceFile(string $script): array
    {
        $dir = storage_path('app/tmp');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $path = $dir . DIRECTORY_SEPARATOR . 'daily-texas-sales-' . uniqid('', true) . '.mp3';
        $tts = app(EdgeNeuralTtsService::class)->synthesizeFriendly($script);

        if (empty($tts['audio'])) {
            return [
                'path' => null,
                'error' => $tts['error'] ?? 'TTS produced no audio',
            ];
        }

        if (file_put_contents($path, $tts['audio']) === false) {
            return ['path' => null, 'error' => 'Could not write mp3 to disk'];
        }

        return ['path' => $path, 'error' => null];
    }
}
