<?php

namespace App\Services;

use App\Adapters\WhatsAppAdapter;
use App\Constants\CombineFinishingIds;
use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use App\Traits\GenerateEncodedToken;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class WhatsAppDocumentBot
{
    use GenerateEncodedToken;

    private static bool $chatTableReady = false;

    private ?string $replyGroupId = null;

    private ?string $officialPhone = null;

    private ?string $officialReplyTo = null;

    /** @var array<int, array{ok: bool, message?: string}> */
    private array $officialSends = [];

    public function handle(array $payload): void
    {
        if ($this->isFromMe($payload)) {
            return;
        }

        $groupId = $this->allowedGroupId($payload);
        if ($groupId === null) {
            return;
        }
        $this->replyGroupId = $groupId;

        $messageId = trim((string) ($payload['messageId'] ?? ''));
        if ($messageId !== '' && ! Cache::add('wa-doc-msg:' . $messageId, 1, now()->addDay())) {
            return;
        }

        $phone = preg_replace('/\D+/', '', (string) ($payload['senderPhone'] ?? $payload['conversationPhone'] ?? $payload['participant'] ?? '')) ?? '';
        if ($phone === '') {
            $phone = 'group';
        }

        $this->respond($phone, $this->plainText((string) ($payload['text'] ?? '')), $this->buttonId($payload));
    }

    /**
     * @return array{ok: bool, message?: string}
     */
    public function answerOfficialCustomer(string $phone, string $text, ?string $messageId = null, string $buttonId = ''): array
    {
        $phone = preg_replace('/\D+/', '', $phone) ?? '';
        if ($phone === '') {
            return ['ok' => false, 'message' => 'Customer phone is missing.'];
        }

        $this->replyGroupId = null;
        $this->officialPhone = $phone;
        $this->officialSends = [];
        $this->officialReplyTo = $messageId !== null && $messageId !== '' ? $messageId : null;
        if ($messageId !== null && $messageId !== '' && ! Cache::add('wa-doc-official:' . $messageId, 1, now()->addDay())) {
            return ['ok' => false, 'message' => 'This customer message was already answered.'];
        }

        try {
            $this->respond($phone, $this->plainText($text), trim($buttonId));
        } catch (Throwable $e) {
            if ($messageId !== null && $messageId !== '') {
                Cache::forget('wa-doc-official:' . $messageId);
            }
            Log::channel('whatsapp-webhook')->error('Official order/invoice reply failed', [
                'phone' => $phone,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Official reply failed.'];
        }

        $ok = $this->officialSends !== [] && collect($this->officialSends)->contains(fn ($row) => ! empty($row['ok']));
        if (! $ok && $messageId !== null && $messageId !== '') {
            Cache::forget('wa-doc-official:' . $messageId);
        }

        return [
            'ok' => $ok,
            'message' => $ok ? 'Official reply sent.' : 'Official number did not accept the reply.',
        ];
    }

    private function respond(string $phone, string $text, string $buttonId): void
    {
        if (preg_match('/^pdf:(invoice|order):(\d+)$/', $buttonId, $match)) {
            $this->sendStoredPdf($phone, $match[1], (int) $match[2]);
            return;
        }

        if ($this->isInvoiceOnlyReply($text) || $this->isInvoiceOnlyReply($buttonId)) {
            $this->sendCachedInvoice($phone);
            return;
        }

        if ($this->isPdfReply($text)) {
            $parsedForPdf = $this->parseReference($text);
            if ($parsedForPdf !== null) {
                $this->sendParsedPdf($phone, $parsedForPdf, $text);
                return;
            }
            $this->sendCachedPdf($phone, $text);
            return;
        }

        $parsed = $this->parseReference($text);
        if ($parsed === null) {
            return;
        }

        if ($parsed['kind'] === 'invoice') {
            $this->sendInvoiceForNumber($phone, $parsed);
            return;
        }

        $invoice = $this->findInvoice($parsed);
        $order = $this->findOrder($parsed);

        if (! $invoice && ! $order) {
            $this->send($phone, 'No invoice or order found for ' . $parsed['label'] . '.');
            return;
        }

        $wantInvoice = $parsed['kind'] === 'invoice';
        if (! $wantInvoice && $order) {
            $this->replyForOrder($phone, $order);
            return;
        }

        if ($invoice) {
            Cache::put($this->cacheKey($phone), [
                'invoice_id' => (int) $invoice->id,
                'order_id' => $order ? (int) $order->id : null,
            ], now()->addHours(12));
            $this->send($phone, $this->invoiceText($invoice));
            $this->sendStoredPdf($phone, 'invoice', (int) $invoice->id);
        }
    }

    private function replyForOrder(string $phone, UsCustomerOrder $order): void
    {
        $linkedInvoiceId = $this->invoiceIdForOrder($order);
        Cache::put($this->cacheKey($phone), [
            'invoice_id' => $linkedInvoiceId,
            'order_id' => (int) $order->id,
        ], now()->addHours(12));

        $invoice = $linkedInvoiceId
            ? Invoice::with(['customer', 'estimate_detail'])->find($linkedInvoiceId)
            : null;
        $message = $this->orderText($order);
        if ($invoice && $this->officialPhone !== null && $this->officialPhone !== '') {
            $message .= "\n\n" . $this->invoiceText($invoice);
        }

        if ($this->officialPhone !== null && $this->officialPhone !== '') {
            $this->send($phone, $message);
            $this->sendStoredPdf($phone, 'order', (int) $order->id);
            if ($invoice) {
                $this->sendStoredPdf($phone, 'invoice', (int) $invoice->id);
            }

            return;
        }

        $buttons = [];
        if ($linkedInvoiceId) {
            $message .= "\n\nReply *invoice* for the invoice.";
            $buttons[] = [
                'id' => 'pdf:invoice:' . $linkedInvoiceId,
                'text' => 'Invoice',
            ];
        }
        $this->send($phone, $message, $buttons);
        $this->sendStoredPdf($phone, 'order', (int) $order->id);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function isFromMe(array $payload): bool
    {
        $fromMe = $payload['fromMe'] ?? false;
        if (is_string($fromMe)) {
            return in_array(strtolower($fromMe), ['1', 'true', 'yes'], true);
        }

        return (bool) $fromMe;
    }

    /**
     * Direct chats are ignored. Only the configured document-bot group is handled.
     *
     * @param array<string, mixed> $payload
     */
    private function allowedGroupId(array $payload): ?string
    {
        $jid = trim((string) ($payload['chatJid'] ?? $payload['remoteJid'] ?? $payload['groupId'] ?? ''));
        if ($jid === '' || ! str_ends_with(strtolower($jid), '@g.us')) {
            return null;
        }

        $allowed = $this->normalizeGroupId((string) config('whatsapp.document_bot_group_id', ''));
        if ($allowed === '' || strcasecmp($this->normalizeGroupId($jid), $allowed) !== 0) {
            return null;
        }

        return $this->normalizeGroupId($jid);
    }

    private function normalizeGroupId(string $groupId): string
    {
        $id = trim($groupId);
        if ($id === '') {
            return '';
        }
        if (strpos($id, '@') === false) {
            $id .= '@g.us';
        }

        return $id;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buttonId(array $payload): string
    {
        $candidates = [
            $payload['buttonId'] ?? null,
            $payload['selectedButtonId'] ?? null,
            $payload['selectedId'] ?? null,
            data_get($payload, 'data.message.buttonsResponseMessage.selectedButtonId'),
            data_get($payload, 'data.message.templateButtonReplyMessage.selectedId'),
        ];

        foreach ($candidates as $candidate) {
            $id = trim((string) ($candidate ?? ''));
            if ($id !== '') {
                return $id;
            }
        }

        return '';
    }

    private function isPdfReply(string $text): bool
    {
        return (bool) preg_match('/\bpdf\b/i', $text);
    }

    private function isInvoiceOnlyReply(string $text): bool
    {
        return (bool) preg_match('/^invoice(\s+pdf)?$/i', trim($text));
    }

    private function sendCachedInvoice(string $phone): void
    {
        $cached = Cache::get($this->cacheKey($phone));
        $invoiceId = (int) (is_array($cached) ? ($cached['invoice_id'] ?? 0) : 0);
        $orderId = (int) (is_array($cached) ? ($cached['order_id'] ?? 0) : 0);
        if ($orderId > 0) {
            $order = UsCustomerOrder::with(['inv_detail', 'order_takingDetail'])->find($orderId);
            $invoiceId = $order ? (int) $this->invoiceIdForOrder($order) : 0;
        }
        if ($invoiceId < 1) {
            $this->send($phone, 'Invoice not found for this order.');
            return;
        }

        $invoice = Invoice::with(['customer', 'estimate_detail'])->find($invoiceId);
        if ($invoice) {
            $this->send($phone, $this->invoiceText($invoice));
        }
        $this->sendStoredPdf($phone, 'invoice', $invoiceId);
    }

    private function invoiceIdForOrder(UsCustomerOrder $order): ?int
    {
        $detailIds = [];
        $ownDetail = (int) $order->invoice_detail_id;
        if ($ownDetail > 0) {
            $detailIds[] = $ownDetail;
        }
        if ($order->relationLoaded('order_takingDetail')) {
            foreach ($order->order_takingDetail as $detail) {
                $detailId = (int) ($detail->invoice_detail_id ?? 0);
                if ($detailId > 0) {
                    $detailIds[] = $detailId;
                }
            }
        }
        foreach (array_values(array_unique($detailIds)) as $detailId) {
            $invoiceId = (int) DB::table('invoice_details')->where('id', $detailId)->value('invoice_id');
            $live = $this->liveInvoiceId($invoiceId);
            if ($live) {
                return $live;
            }
        }

        $fromDetail = (int) optional($order->inv_detail)->invoice_id;
        $live = $this->liveInvoiceId($fromDetail);
        if ($live) {
            return $live;
        }

        $pdfIds = [];
        if ((int) $order->pdf_id > 0) {
            $pdfIds[] = (int) $order->pdf_id;
        }
        if ($order->relationLoaded('order_takingDetail')) {
            foreach ($order->order_takingDetail as $detail) {
                $pdfId = (int) ($detail->pdf_id ?? 0);
                if ($pdfId > 0) {
                    $pdfIds[] = $pdfId;
                }
            }
        }
        foreach (array_values(array_unique($pdfIds)) as $pdfId) {
            $invoiceId = (int) DB::table('pdfs')->where('id', $pdfId)->value('invoice_id');
            $live = $this->liveInvoiceId($invoiceId);
            if ($live) {
                return $live;
            }
        }

        $orderNos = [];
        if ((int) $order->order_no > 0) {
            $orderNos[] = (int) $order->order_no;
        }
        if ($order->relationLoaded('order_takingDetail')) {
            foreach ($order->order_takingDetail as $detail) {
                $orderNo = (int) ($detail->order_no ?? 0);
                if ($orderNo > 0) {
                    $orderNos[] = $orderNo;
                }
            }
        }
        if ($orderNos !== []) {
            $invoiceId = (int) DB::table('invoice_details')
                ->whereIn('order_no', array_values(array_unique($orderNos)))
                ->orderByDesc('id')
                ->value('invoice_id');
            $live = $this->liveInvoiceId($invoiceId);
            if ($live) {
                return $live;
            }
        }

        return $this->liveInvoiceId((int) $order->inv_no);
    }

    private function liveInvoiceId(int $invoiceId): ?int
    {
        if ($invoiceId < 1) {
            return null;
        }

        return Invoice::query()->whereKey($invoiceId)->exists() ? $invoiceId : null;
    }

    /**
     * "invoice 15103" means the invoice attached to that order.
     * A bare invoice id still works when no order uses that number.
     *
     * @param array{kind:?string,id:int,year:?int,month:?int,label:string} $parsed
     */
    private function sendInvoiceForNumber(string $phone, array $parsed): void
    {
        $order = $this->findOrder($parsed);
        $invoice = null;
        if ($order) {
            $linkedInvoiceId = $this->invoiceIdForOrder($order);
            if ($linkedInvoiceId) {
                $invoice = Invoice::with(['customer', 'estimate_detail'])->find($linkedInvoiceId);
            }
        }
        if (! $invoice) {
            $invoice = $this->findInvoice($parsed);
        }
        if (! $invoice) {
            $this->send($phone, 'No invoice or order found for ' . $parsed['label'] . '.');
            return;
        }

        Cache::put($this->cacheKey($phone), [
            'invoice_id' => (int) $invoice->id,
            'order_id' => $order ? (int) $order->id : null,
        ], now()->addHours(12));
        $this->send($phone, $this->invoiceText($invoice));
        $this->sendStoredPdf($phone, 'invoice', (int) $invoice->id);
    }

    /**
     * @param array{kind:?string,id:int,year:?int,month:?int,label:string} $parsed
     */
    private function sendParsedPdf(string $phone, array $parsed, string $text): void
    {
        $wantsInvoice = (bool) preg_match('/invoice|\binv\b/i', $text) || $parsed['kind'] === 'invoice';
        $wantsOrder = (bool) preg_match('/\border\b/i', $text) || $parsed['kind'] === 'order';

        $invoice = $wantsOrder && ! $wantsInvoice ? null : $this->findInvoice($parsed);
        $order = $this->findOrder($parsed);

        if ($wantsInvoice && ! $wantsOrder) {
            $linkedInvoiceId = $order ? $this->invoiceIdForOrder($order) : null;
            if ($linkedInvoiceId) {
                $this->sendStoredPdf($phone, 'invoice', $linkedInvoiceId);
                return;
            }
            if ($invoice) {
                $this->sendStoredPdf($phone, 'invoice', (int) $invoice->id);
                return;
            }
            $this->send($phone, 'No invoice or order found for ' . $parsed['label'] . '.');
            return;
        }
        if ($wantsOrder && ! $wantsInvoice && $order) {
            $this->sendStoredPdf($phone, 'order', (int) $order->id);
            return;
        }
        if ($invoice && ! $order) {
            $this->sendStoredPdf($phone, 'invoice', (int) $invoice->id);
            return;
        }
        if ($order && ! $invoice) {
            $this->sendStoredPdf($phone, 'order', (int) $order->id);
            return;
        }
        if ($invoice && $order) {
            Cache::put($this->cacheKey($phone), [
                'invoice_id' => (int) $invoice->id,
                'order_id' => (int) $order->id,
            ], now()->addHours(12));
            $this->send($phone, 'Reply *Invoice PDF* or *Order PDF*.');
            return;
        }

        $this->send($phone, 'No invoice or order found for ' . $parsed['label'] . '.');
    }

    /**
     * @return array{kind:?string,id:int,year:?int,month:?int,label:string}|null
     */
    private function parseReference(string $text): ?array
    {
        $kind = null;
        if (preg_match('/\binvoice\b|\binv\b/i', $text)) {
            $kind = 'invoice';
        } elseif (preg_match('/\border\b/i', $text)) {
            $kind = 'order';
        }

        if (preg_match('/(\d{1,6})\s*-\s*(\d{4})\s*-\s*(\d{1,2})/', $text, $match)) {
            $id = (int) $match[1];
            $year = (int) $match[2];
            $month = (int) $match[3];
            if ($id < 1 || $month < 1 || $month > 12) {
                return null;
            }

            return [
                'kind' => $kind,
                'id' => $id,
                'year' => $year,
                'month' => $month,
                'label' => sprintf('%04d-%04d-%02d', $id, $year, $month),
            ];
        }

        if (preg_match('/(\d{1,6})\s*-\s*(\d{1,2})\s*-\s*(\d{1,2})\b/', $text, $match)) {
            $short = $this->shortDatedReference((int) $match[1], (int) $match[2], (int) $match[3], $kind);
            if ($short !== null) {
                return $short;
            }
        }

        $compact = trim((string) preg_replace('/[\s#,]+/', '', $text), ". \t");
        $digitsOnly = (bool) preg_match('/^\d{1,8}$/', $compact);
        if ($digitsOnly) {
            $id = (int) $compact;
            if ($id < 1) {
                return null;
            }

            return [
                'kind' => $kind,
                'id' => $id,
                'year' => null,
                'month' => null,
                'label' => $compact,
            ];
        }
        if ($kind === null) {
            return null;
        }

        if (! preg_match('/\b(\d{1,8})\b/', $text, $match)) {
            return null;
        }

        $id = (int) $match[1];
        if ($id < 1) {
            return null;
        }

        return [
            'kind' => $kind,
            'id' => $id,
            'year' => null,
            'month' => null,
            'label' => $digitsOnly ? $compact : $match[1],
        ];
    }

    /**
     * @param array{id:int,year:?int,month:?int} $parsed
     */
    private function findInvoice(array $parsed): ?Invoice
    {
        $invoice = $this->invoiceById($parsed, true);
        if ($invoice || empty($parsed['year'])) {
            return $invoice;
        }

        return $this->invoiceById($parsed, false);
    }

    /**
     * @param array{id:int,year:?int,month:?int} $parsed
     */
    private function invoiceById(array $parsed, bool $dated): ?Invoice
    {
        $query = Invoice::query()->where('id', $parsed['id']);
        if ($dated && $parsed['year'] && $parsed['month']) {
            $query->whereYear('date', $parsed['year'])->whereMonth('date', $parsed['month']);
        }

        return $query->with(['customer', 'estimate_detail'])->first();
    }

    /**
     * @param array{id:int,year:?int,month:?int} $parsed
     */
    private function findOrder(array $parsed): ?UsCustomerOrder
    {
        $order = $this->orderByRef($parsed, true);
        if ($order || empty($parsed['year'])) {
            return $order;
        }

        return $this->orderByRef($parsed, false);
    }

    /**
     * @param array{id:int,year:?int,month:?int} $parsed
     */
    private function orderByRef(array $parsed, bool $dated): ?UsCustomerOrder
    {
        $query = UsCustomerOrder::query()->where('ref_order_id', $parsed['id']);
        if ($dated && $parsed['year'] && $parsed['month']) {
            $query->whereYear('job_date', $parsed['year'])->whereMonth('job_date', $parsed['month']);
        }

        return $query->with(['customer', 'order_takingDetail.invoice_detail', 'inv_detail', 'sku_name_all', 'qc_view'])->orderByDesc('id')->first();
    }

    private function invoiceText(Invoice $invoice): string
    {
        $customer = optional($invoice->customer)->company_name ?: (optional($invoice->customer)->name ?: '-');
        $payment = match ((int) $invoice->payment_status) {
            2 => 'Fully paid',
            1 => 'Partially paid',
            default => 'Not paid',
        };
        $status = (int) $invoice->status === 1 ? 'Cancelled' : 'Active';
        $date = $invoice->date ? date('d M Y', strtotime((string) $invoice->date)) : '-';

        $lines = [
            '*Invoice ' . $invoice->id . '*',
            '*Customer:* ' . $customer,
            '*Date:* ' . $date,
            '*Payment:* ' . $payment,
            '*Status:* ' . $status,
        ];
        if ($invoice->estimate_detail->isNotEmpty()) {
            $lines[] = '*Items*';
        }
        $this->appendInvoiceItems($lines, $invoice);
        $lines[] = '*Total:* ' . number_format((float) $invoice->total, 2);

        return implode("\n", $lines);
    }

    /**
     * @param array<int, string> $lines
     */
    private function appendInvoiceItems(array &$lines, Invoice $invoice): void
    {
        $details = $invoice->estimate_detail->take(8);
        foreach ($details as $detail) {
            $heading = trim(preg_replace('/\s+/', ' ', strip_tags((string) $detail->heading)) ?? '');
            if ($heading === '') {
                $heading = 'Item';
            }
            $piece = '• ' . $heading;
            if ($detail->unit_quantity !== null && $detail->unit_quantity !== '') {
                $piece .= ' × ' . $this->qtyText($detail->unit_quantity);
            }
            $lines[] = $piece . ' — ' . number_format((float) $detail->line_total, 2);
        }
        $extra = $invoice->estimate_detail->count() - $details->count();
        if ($extra > 0) {
            $lines[] = '+ ' . $extra . ' more';
        }
    }

    private function orderText(UsCustomerOrder $order): string
    {
        $customer = optional($order->customer)->company_name ?: (optional($order->customer)->name ?: '-');
        $date = $order->job_date ? date('d M Y', strtotime((string) $order->job_date)) : '-';
        $lines = [
            '*Order ' . $this->orderNumber($order) . '*',
            '*Customer:* ' . $customer,
            '*Date:* ' . $date,
            '*Status:* ' . $this->orderStatus($order),
        ];
        if (! empty($order->portal_ship_status)) {
            $lines[] = '*Shipment:* ' . $order->portal_ship_status;
        }

        $details = $order->order_takingDetail->take(8);
        if ($details->isNotEmpty()) {
            $lines[] = '*Jobs*';
        }
        $total = 0.0;
        $priced = false;
        foreach ($details as $detail) {
            $name = trim((string) ($detail->job_name ?: 'Job'));
            [$qty, $unit, $line] = $this->detailPrice($detail);
            $piece = '• ' . $name;
            if ($qty !== null && $qty !== '') {
                $piece .= ' × ' . $this->qtyText($qty);
            }
            if ($line !== null) {
                $piece .= ' — ' . $this->money($line);
                $total += $line;
                $priced = true;
            } elseif ($unit > 0) {
                $piece .= ' @ ' . $this->money($unit);
            }
            $lines[] = $piece;
        }
        $extra = $order->order_takingDetail->count() - $details->count();
        if ($extra > 0) {
            $lines[] = '+ ' . $extra . ' more';
        }
        if (! $priced && (float) $order->inv_amount > 0) {
            $total = (float) $order->inv_amount;
            $priced = true;
        }
        if ($priced) {
            $lines[] = '*Total:* ' . $this->money($total);
        }

        return implode("\n", $lines);
    }

    private function orderStatus(UsCustomerOrder $order): string
    {
        return match ((int) $order->new_status) {
            0 => 'Pending',
            3 => 'In production',
            50 => 'Cancelled',
            default => 'Status ' . $order->new_status,
        };
    }

    private function sendCachedPdf(string $phone, string $text): void
    {
        $cached = Cache::get($this->cacheKey($phone));
        $invoiceId = (int) (is_array($cached) ? ($cached['invoice_id'] ?? 0) : 0);
        $orderId = (int) (is_array($cached) ? ($cached['order_id'] ?? 0) : 0);
        $wantsInvoice = (bool) preg_match('/invoice/i', $text);
        $wantsOrder = (bool) preg_match('/order/i', $text);

        if ($wantsInvoice && $invoiceId > 0) {
            $this->sendStoredPdf($phone, 'invoice', $invoiceId);
            return;
        }
        if ($wantsOrder && $orderId > 0) {
            $this->sendStoredPdf($phone, 'order', $orderId);
            return;
        }
        if (! $wantsInvoice && ! $wantsOrder) {
            if ($invoiceId > 0 && $orderId === 0) {
                $this->sendStoredPdf($phone, 'invoice', $invoiceId);
                return;
            }
            if ($orderId > 0 && $invoiceId === 0) {
                $this->sendStoredPdf($phone, 'order', $orderId);
                return;
            }
            if ($invoiceId > 0 && $orderId > 0) {
                $this->send($phone, 'Reply *Invoice PDF* or *Order PDF*.');
                return;
            }
        }

        $this->send($phone, 'Send the invoice or order number first.');
    }

    private function sendStoredPdf(string $phone, string $kind, int $id): void
    {
        try {
            if ($kind === 'invoice') {
                $this->sendInvoicePdf($phone, $id);
                return;
            }
            $this->sendOrderPdf($phone, $id);
        } catch (Throwable $e) {
            Log::channel('whatsapp-webhook')->error('WhatsApp PDF send failed', [
                'kind' => $kind,
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            $this->send($phone, 'Could not send the PDF right now.');
        }
    }

    private function sendInvoicePdf(string $phone, int $id): void
    {
        $invoice = Invoice::withCommercialInvoiceRelations()->find($id);
        if (! $invoice) {
            $this->send($phone, 'Invoice not found.');
            return;
        }

        Invoice::prepareForCommercialInvoicePdf($invoice);
        foreach ($invoice->estimate_detail as $detail) {
            $detail->s_heading = $this->whatsappToHtml((string) $detail->heading);
            $detail->s_detail = $this->whatsappToHtml((string) $detail->detail);
        }

        $pdf = makeCommercialInvoicePdf($invoice);
        $name = 'Invoice ' . $invoice->inv_ref . '.pdf';
        $path = $this->writePdf($name, $pdf->output());
        $this->sendFile($phone, $path, $name, '');
    }

    private function orderNumber(UsCustomerOrder $order): string
    {
        $number = $order->ref_order_id;
        if ($number !== null && $number !== '') {
            return (string) $number;
        }

        return (string) $order->id;
    }

    private function sendOrderPdf(string $phone, int $id): void
    {
        $order = UsCustomerOrder::with(['customer', 'inv_detail', 'sku_name_all', 'qc_view'])->find($id);
        if (! $order) {
            $this->send($phone, 'Order not found.');
            return;
        }

        $ref = $this->orderNumber($order);
        $name = 'Order Form ' . $ref . '.pdf';
        $path = $this->writePdf($name, $this->orderFormPdfBinary($order));
        $this->sendFile($phone, $path, $name, '');
        $this->sendPrintPlan($phone, $order);
        $this->sendColorwingJobCard($phone, $order);
    }

    private function sendPrintPlan(string $phone, UsCustomerOrder $order): void
    {
        try {
            $plan = app(OrderPlanPdf::class)->make($order);
        } catch (Throwable $e) {
            Log::channel('whatsapp-webhook')->error('WhatsApp print plan failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            $this->send($phone, 'Print plan could not be sent.');

            return;
        }

        if ($plan === null) {
            return;
        }
        if (empty($plan['binary'])) {
            if (! empty($plan['message'])) {
                $this->send($phone, $plan['message']);
            }

            return;
        }

        $name = (string) $plan['filename'];
        $path = $this->writePdf($name, $plan['binary']);
        $this->sendFile($phone, $path, $name, '');
    }

    private function sendColorwingJobCard(string $phone, UsCustomerOrder $order): void
    {
        try {
            if (! app(OrderPlanPdf::class)->isColorwing($order)) {
                return;
            }

            set_time_limit(180);
            $card = $this->colorwingJobCardPdf((int) $order->id);
        } catch (Throwable $e) {
            Log::channel('whatsapp-webhook')->error('WhatsApp ColorWing job card failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            $this->send($phone, 'ColorWing job card could not be sent.');

            return;
        }

        if ($card === null) {
            $this->send($phone, 'ColorWing job card is not ready for this order.');

            return;
        }

        $ref = $this->orderNumber($order);
        $name = 'ColorWing Job Card ' . $ref . '.pdf';
        $path = $this->writePdf($name, $card);
        $this->sendFile($phone, $path, $name, '');
    }

    private function colorwingJobCardPdf(int $orderId): ?string
    {
        $base = rtrim((string) config('colorwing_order_price.portal_api', 'https://portal.colorwing.com/api'), '/');
        $response = Http::timeout(120)->get($base . '/erp-job-card/' . $orderId, [
            'token' => (string) config('colorwing_order_price.token'),
        ]);

        if ($response->status() === 404) {
            return null;
        }
        if (! $response->successful()) {
            throw new \RuntimeException('ColorWing job card HTTP ' . $response->status());
        }

        $body = $response->body();
        if (! str_starts_with($body, '%PDF')) {
            throw new \RuntimeException('ColorWing job card was not a PDF.');
        }

        return $body;
    }

    private function orderFormPdfBinary(UsCustomerOrder $orderForm): string
    {
        $detail = optional($orderForm->inv_detail)->MainRfqQueryDetail;
        if (! $detail) {
            throw new \RuntimeException('Order form detail is missing.');
        }

        weight_calculate_single_detail($detail);
        $single_weight = (float) ($detail->weight ?? 0) > 0
            ? round((float) $detail->weight / 1.13, 2)
            : ($detail->weight ?? 0);

        $pdfRecord = \App\Pdf::find($orderForm->pdf_id);
        if (! $pdfRecord) {
            throw new \RuntimeException('Order form PDF record is missing.');
        }

        $invoice = Invoice::with('estimate_detail.order')->find($pdfRecord->invoice_id);
        $data = $orderForm;
        $token = $this->generateLongSafeToken((int) $orderForm->pdf_id);
        $nfcFinishIds = CombineFinishingIds::NFC;
        $pdf = Pdf::loadView('vendor.voyager.portal_customer_order.pdfs.v1.index', [
            'single_weight' => $single_weight,
            'pdf' => $pdfRecord,
            'invoice' => $invoice,
            'data' => $data,
            'token' => $token ?: '',
            'nfcFinishIds' => $nfcFinishIds,
        ])->setOptions(commercialInvoicePdfOptions());
        stampOrderFormPageNumbers($pdf);

        return $pdf->output();
    }

    private function publishPdf(string $path, string $name): string
    {
        $dir = public_path('whatsapp-docs');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?: 'document.pdf';
        $file = date('YmdHis') . '-' . $safe;
        copy($path, $dir . DIRECTORY_SEPARATOR . $file);
        $base = rtrim((string) config('whatsapp.official.public_url', ''), '/');
        if ($base === '') {
            $base = 'https://erp.print247.us';
        }

        return $base . '/whatsapp-docs/' . rawurlencode($file);
    }

    private function mirrorOfficialToGroup(string $message): void
    {
        $group = trim((string) config('whatsapp.bridge_group_id', ''));
        if ($group === '' || trim($message) === '') {
            return;
        }

        $header = '*Official*';
        if ($this->officialPhone) {
            $header .= ' to +' . $this->officialPhone;
        }
        app(WhatsAppAdapter::class)->sendTextToGroup($header . "\n" . $message, $group, 'official-wa-relay');
    }

    private function mirrorOfficialFileToGroup(string $path, string $name, string $caption): void
    {
        $group = trim((string) config('whatsapp.bridge_group_id', ''));
        if ($group === '' || ! is_file($path)) {
            return;
        }

        $header = '*Official*';
        if ($this->officialPhone) {
            $header .= ' to +' . $this->officialPhone;
        }
        if (trim($caption) !== '') {
            $header .= "\n" . $caption;
        }
        app(WhatsAppAdapter::class)->sendFileToGroup($path, $header, $group, $name, 'official-wa-relay');
    }

    private function writePdf(string $name, string $binary): string
    {
        $dir = storage_path('app/whatsapp-docs');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?: 'document.pdf';
        $path = $dir . DIRECTORY_SEPARATOR . $safe;
        file_put_contents($path, $binary);

        return $path;
    }

    private function sendFile(string $phone, string $path, string $name, string $caption): void
    {
        if ($this->officialPhone !== null && $this->officialPhone !== '') {
            $link = $this->publishPdf($path, $name);
            $result = app(OfficialWhatsAppClient::class)->sendDocument($this->officialPhone, $link, $name, $caption);
            $this->officialSends[] = [
                'ok' => ! empty($result['ok']),
                'message' => (string) ($result['message'] ?? ''),
            ];
            $this->chatLog('file', $this->officialPhone, $caption, [
                'file' => $name,
                'ok' => $result['ok'] ?? false,
            ]);
            if (! empty($result['ok'])) {
                $this->mirrorOfficialFileToGroup($path, $name, $caption);
            }
            if (empty($result['ok'])) {
                Log::channel('whatsapp-webhook')->warning('Official PDF was not accepted', [
                    'phone' => $this->officialPhone,
                    'file' => $name,
                    'result' => $result['message'] ?? null,
                ]);
                $this->send($phone, 'PDF could not be sent. Please try again.');
            }

            return;
        }

        if ($this->replyGroupId === null || $this->replyGroupId === '') {
            return;
        }

        $result = app(WhatsAppAdapter::class)->sendFileToGroup($path, $caption, $this->replyGroupId, $name, 'whatsapp-document-bot');
        $this->chatLog('file', $phone, $caption, [
            'file' => $name,
            'ok' => $result['ok'] ?? false,
        ]);
        if (empty($result['ok'])) {
            Log::channel('whatsapp-webhook')->warning('WhatsApp PDF was not accepted', [
                'phone' => $phone,
                'group' => $this->replyGroupId,
                'file' => $name,
                'result' => $result['message'] ?? null,
            ]);
            $this->send($phone, 'PDF could not be sent. Please try again.');
        }
    }

    /**
     * @param array<string, mixed> $extra
     */
    public function storeWebhook(array $payload): void
    {
        $text = trim((string) ($payload['text'] ?? $payload['textPreview'] ?? ''));
        $messageId = trim((string) ($payload['messageId'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string) ($payload['senderPhone'] ?? $payload['conversationPhone'] ?? $payload['peerPhone'] ?? '')) ?? '';
        $file = $payload['mediaFileName'] ?? null;
        if ($text === '' && $messageId === '' && $phone === '' && empty($file)) {
            return;
        }

        $this->chatLog(! empty($payload['fromMe']) ? 'out' : 'in', $phone !== '' ? $phone : '0', $text, [
            'name' => $payload['pushName'] ?? null,
            'message_id' => $messageId,
            'button' => $payload['buttonId'] ?? $payload['buttonText'] ?? null,
            'file' => $file,
        ]);
    }

    private function chatLog(string $direction, string $phone, string $text, array $extra = []): void
    {
        try {
            Log::channel('whatsapp-chat')->info($direction, array_merge([
                'phone' => $phone,
                'text' => $text,
            ], $extra));
        } catch (Throwable $e) {
        }

        try {
            $this->ensureChatTable();
            DB::table('whatsapp_chat_logs')->insert([
                'direction' => substr($direction, 0, 10),
                'phone' => substr($phone, 0, 32),
                'name' => isset($extra['name']) ? substr((string) $extra['name'], 0, 120) : null,
                'message_id' => isset($extra['message_id']) && $extra['message_id'] !== ''
                    ? substr((string) $extra['message_id'], 0, 128)
                    : null,
                'text' => $text,
                'button' => isset($extra['button']) ? substr((string) $extra['button'], 0, 255) : null,
                'file' => isset($extra['file']) ? substr((string) $extra['file'], 0, 255) : null,
                'ok' => array_key_exists('ok', $extra) ? (int) (bool) $extra['ok'] : null,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::channel('whatsapp-webhook')->warning('WhatsApp chat DB save failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function ensureChatTable(): void
    {
        if (self::$chatTableReady) {
            return;
        }
        if (! Schema::hasTable('whatsapp_chat_logs')) {
            Schema::create('whatsapp_chat_logs', function (Blueprint $table) {
                $table->id();
                $table->string('direction', 10)->index();
                $table->string('phone', 32)->index();
                $table->string('name', 120)->nullable();
                $table->string('message_id', 128)->nullable()->index();
                $table->text('text')->nullable();
                $table->string('button', 255)->nullable();
                $table->string('file', 255)->nullable();
                $table->boolean('ok')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
        self::$chatTableReady = true;
    }

    /**
     * @param array<int, array{id:string,text:string}> $buttons
     */
    private function send(string $phone, string $message, array $buttons = []): void
    {
        if ($this->officialPhone !== null && $this->officialPhone !== '') {
            $result = app(OfficialWhatsAppClient::class)->sendText($this->officialPhone, $message, $this->officialReplyTo);
            $this->officialSends[] = [
                'ok' => ! empty($result['ok']),
                'message' => (string) ($result['message'] ?? ''),
            ];
            $this->chatLog('out', $this->officialPhone, $message, [
                'ok' => $result['ok'] ?? false,
            ]);
            if (! empty($result['ok'])) {
                $this->mirrorOfficialToGroup($message);
            }
            Log::channel('whatsapp-webhook')->info('Official document reply', [
                'phone' => $this->officialPhone,
                'ok' => $result['ok'] ?? false,
                'message' => $result['message'] ?? null,
            ]);

            return;
        }

        if ($this->replyGroupId === null || $this->replyGroupId === '') {
            return;
        }

        $result = app(WhatsAppAdapter::class)->sendTextToGroup($message, $this->replyGroupId, 'whatsapp-document-bot');
        $this->chatLog('out', $phone, $message, [
            'ok' => $result['ok'] ?? false,
        ]);
        Log::channel('whatsapp-webhook')->info('WhatsApp document reply', [
            'phone' => $phone,
            'group' => $this->replyGroupId,
            'ok' => $result['ok'] ?? false,
            'message' => $result['message'] ?? null,
        ]);
    }

    /**
     * @return array{0:mixed,1:float,2:?float}
     */
    private function detailPrice($detail): array
    {
        $qty = $detail->unit_quantity;
        $unit = (float) ($detail->unit_price ?? 0);
        $line = null;

        if ($unit > 0 && $qty !== null && $qty !== '') {
            $line = $unit * (float) $qty;
        }

        $invoiceDetail = $detail->invoice_detail ?? null;
        if ($line === null && $invoiceDetail) {
            if ($invoiceDetail->line_total !== null && $invoiceDetail->line_total !== '') {
                $line = (float) $invoiceDetail->line_total;
            } elseif ((float) ($invoiceDetail->unit_price ?? 0) > 0) {
                $unit = (float) $invoiceDetail->unit_price;
                $line = ($qty !== null && $qty !== '') ? $unit * (float) $qty : $unit;
            }
        }

        return [$qty, $unit, $line];
    }

    private function qtyText($qty): string
    {
        $number = (float) $qty;
        if (floor($number) == $number) {
            return number_format($number, 0);
        }

        return rtrim(rtrim(number_format($number, 2), '0'), '.');
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2);
    }

    private function cacheKey(string $phone): string
    {
        if ($this->replyGroupId !== null && $this->replyGroupId !== '') {
            return 'wa-doc-group:' . $this->replyGroupId;
        }

        return 'wa-doc-phone:' . $phone;
    }

    private function plainText(string $text): string
    {
        $text = trim($text);
        $text = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $text) ?? $text;
        $text = preg_replace('/^[*_~]+|[*_~]+$/u', '', trim($text)) ?? $text;

        return trim($text);
    }

    /**
     * PDF names use 15103-26-11. Short refs use 15103-11-26.
     *
     * @return array{kind:?string,id:int,year:?int,month:?int,label:string}|null
     */
    private function shortDatedReference(int $id, int $left, int $right, ?string $kind): ?array
    {
        if ($id < 1) {
            return null;
        }

        $year = null;
        $month = null;
        if ($left > 12 && $left < 100 && $right >= 1 && $right <= 12) {
            $year = 2000 + $left;
            $month = $right;
        } elseif ($right > 12 && $right < 100 && $left >= 1 && $left <= 12) {
            $year = 2000 + $right;
            $month = $left;
        }

        if ($year === null || $month === null) {
            return null;
        }

        return [
            'kind' => $kind,
            'id' => $id,
            'year' => $year,
            'month' => $month,
            'label' => sprintf('%04d-%04d-%02d', $id, $year, $month),
        ];
    }

    private function whatsappToHtml(string $message): string
    {
        $styles = ['*' => 'b', '_' => 'i', '~' => 'strike'];

        return (string) preg_replace_callback(
            '/(?<!\w)([*~_])(.+?)\1(?!\w)/',
            function ($match) use ($styles) {
                return '<' . $styles[$match[1]] . '>' . $match[2] . '</' . $styles[$match[1]] . '>';
            },
            $message
        );
    }
}
