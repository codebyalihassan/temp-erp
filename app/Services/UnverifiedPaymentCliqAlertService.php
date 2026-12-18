<?php

namespace App\Services;

use App\InvoicePaymentHead;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class UnverifiedPaymentCliqAlertService
{
    public const HOURS_THRESHOLD = 48;

    public const CLIQ_CHANNEL_ID = 'P5692462000006341007';

    public const CLIQ_MAX_CHARS = 4500;

    public function sendAlert(): array
    {
        $payments = $this->overdueUnverifiedPayments();
        $count = $payments->count();

        if ($count === 0) {
            Log::info('Unverified payment Cliq skipped: none over 48 hours');

            return ['count' => 0, 'sent' => true];
        }

        $chunks = $this->buildMessageChunks($payments);
        $ok = true;

        foreach ($chunks as $index => $message) {
            $sent = $this->sendCliqChannelMessage($message);
            if (!$sent) {
                $ok = false;
                Log::error('Unverified payment Cliq chunk failed', [
                    'chunk' => $index + 1,
                    'total_chunks' => count($chunks),
                    'chars' => strlen($message),
                    'channel_id' => self::CLIQ_CHANNEL_ID,
                ]);
            }

            if ($index < count($chunks) - 1) {
                usleep(300000);
            }
        }

        Log::info('Unverified payment Cliq alert finished', [
            'count' => $count,
            'chunks' => count($chunks),
            'sent' => $ok,
            'channel_id' => self::CLIQ_CHANNEL_ID,
        ]);

        return ['count' => $count, 'sent' => $ok];
    }

    public function overdueUnverifiedPayments()
    {
        $now = Carbon::now('America/Chicago');
        $cutoff = $now->copy()->subHours(self::HOURS_THRESHOLD);

        return InvoicePaymentHead::query()
            ->with(['customer:id,company_name', 'users:id,name'])
            ->where(function ($q) {
                $q->where('is_verified', 0)->orWhereNull('is_verified');
            })
            ->where('created_at', '<=', $cutoff)
            ->orderBy('created_at')
            ->get()
            ->filter(function (InvoicePaymentHead $payment) use ($now) {
                if (!$payment->created_at) {
                    return false;
                }

                $createdAt = Carbon::parse($payment->created_at)->timezone('America/Chicago');
                $payment->weekday_wait_hours = $this->weekdayHoursBetween($createdAt, $now);

                return $payment->weekday_wait_hours >= self::HOURS_THRESHOLD;
            })
            ->values();
    }

    /**
     * Hours between two Texas timestamps, skipping Saturday and Sunday entirely.
     */
    public function weekdayHoursBetween(Carbon $from, Carbon $to): int
    {
        $cursor = $from->copy()->timezone('America/Chicago');
        $end = $to->copy()->timezone('America/Chicago');
        if ($cursor->gte($end)) {
            return 0;
        }

        $seconds = 0;
        while ($cursor->lt($end)) {
            if ($cursor->isWeekend()) {
                $cursor->next(Carbon::MONDAY)->startOfDay();
                continue;
            }

            $segmentEnd = $cursor->copy()->addDay()->startOfDay();
            if ($segmentEnd->gt($end)) {
                $segmentEnd = $end->copy();
            }

            $seconds += $segmentEnd->getTimestamp() - $cursor->getTimestamp();
            $cursor = $segmentEnd;
        }

        return (int) floor($seconds / 3600);
    }

    protected function buildMessageChunks($payments): array
    {
        $listUrl = rtrim((string) config('app.url'), '/') . '/admin/invoice-payment-heads';
        $now = Carbon::now('America/Chicago');
        $total = $payments->count();
        $totalAmount = (float) $payments->sum('total_amount');

        $header = "⚠️ Unverified payments reminder\n";
        $header .= 'Total: ' . $total . '  |  Amount: $' . number_format($totalAmount, 2) . "\n";
        $header .= $listUrl . "\n";

        $blocks = [];
        foreach ($payments as $payment) {
            $createdAt = $payment->created_at
                ? Carbon::parse($payment->created_at)->timezone('America/Chicago')
                : null;
            $hours = isset($payment->weekday_wait_hours)
                ? (int) $payment->weekday_wait_hours
                : ($createdAt ? $this->weekdayHoursBetween($createdAt, $now) : 0);
            $customer = $payment->customer->company_name ?? 'N/A';
            $saleRep = $payment->users->name ?? 'Unassigned';
            $editUrl = rtrim((string) config('app.url'), '/') . '/admin/invoice-payment-heads/' . $payment->id . '/edit';

            $blocks[] = implode("\n", [
                '',
                '• ' . ($payment->payment_ref ?: '#' . $payment->id),
                '  Customer: ' . $customer,
                '  Sale rep: ' . $saleRep,
                '  Amount: $' . number_format((float) $payment->total_amount, 2),
                '  Created: ' . ($createdAt ? $createdAt->format('m-d-Y h:i A') : '-'),
                '  Waiting: ' . $hours . ' hours',
                '  ' . $editUrl,
            ]);
        }

        $chunks = [];
        $current = $header;
        foreach ($blocks as $block) {
            if (strlen($current . $block) > self::CLIQ_MAX_CHARS) {
                $chunks[] = $current;
                $current = $header . "\n(continued)\n" . $block;
            } else {
                $current .= $block;
            }
        }

        if (trim($current) !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    protected function sendCliqChannelMessage(string $message): bool
    {
        $channelId = trim((string) self::CLIQ_CHANNEL_ID);
        if ($channelId === '') {
            Log::warning('Unverified payment Cliq skipped: channel id is empty');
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
                Log::error('Unverified payment Cliq curl error', [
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

            Log::info('Unverified payment Cliq response', [
                'channel_id' => $channelId,
                'http_status' => $status,
                'api_ok' => $apiOk,
                'chars' => strlen($message),
                'body' => is_string($body) ? substr($body, 0, 500) : null,
            ]);

            return $apiOk;
        } catch (\Throwable $e) {
            Log::error('Unverified payment Cliq failed: ' . $e->getMessage(), [
                'channel_id' => $channelId,
            ]);
            return false;
        }
    }
}
