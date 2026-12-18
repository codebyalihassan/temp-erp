<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class SendExhibitionQuoteStatusWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const EVENT_NAME = 'quote.status_changed';

    public $tries = 6;
    public $timeout = 15;

    private string $eventId;
    private string $body;

    public function __construct(string $eventId, string $body)
    {
        $this->eventId = $eventId;
        $this->body = $body;
    }

    public function backoff(): array
    {
        return [30, 120, 600, 3600, 21600];
    }

    public function handle(): void
    {
        $attempt = $this->job ? $this->attempts() : 1;

        $url = trim((string) config('services.quote_notifications.url'));
        $secret = trim((string) config('services.quote_notifications.secret'));

        if (!$url || !$secret) {
            Log::error('Exhibition quote webhook configuration is incomplete.', [
                'event_id' => $this->eventId,
                'attempt' => $attempt,
                'url_configured' => $url !== '',
                'secret_configured' => $secret !== '',
            ]);

            throw new RuntimeException('Exhibition quote webhook URL or secret is not configured.');
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            Log::error('Exhibition quote webhook URL is invalid.', [
                'event_id' => $this->eventId,
                'attempt' => $attempt,
                'url' => $url,
            ]);

            throw new RuntimeException('Exhibition quote webhook URL must be a valid HTTPS URL.');
        }

        $timestamp = (string) time();
        $deliveryId = (string) Str::uuid();
        $signature = hash_hmac('sha256', $timestamp . '.' . $this->body, $secret);

        $headers = [
            'Content-Type' => 'application/json; charset=utf-8',
            'Accept' => 'application/json',
            'X-Print247-Event' => self::EVENT_NAME,
            'X-Print247-Delivery' => $deliveryId,
            'X-Print247-Timestamp' => $timestamp,
            'X-Print247-Signature' => 'sha256=' . $signature,
            'User-Agent' => config('services.quote_notifications.user_agent'),
        ];

        try {
            $response = Http::timeout(10)
                ->withHeaders($headers)
                ->withBody($this->body, 'application/json; charset=utf-8')
                ->post($url);
        } catch (\Throwable $exception) {
            Log::error('Exhibition quote webhook request threw an exception.', [
                'event_id' => $this->eventId,
                'delivery_id' => $deliveryId,
                'attempt' => $attempt,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        if ($response->successful() || $response->status() === 409) {
            Log::info('Exhibition quote webhook delivered.', [
                'event_id' => $this->eventId,
                'delivery_id' => $deliveryId,
                'attempt' => $attempt,
                'status' => $response->status(),
                'response' => $response->json(),
                'payload' => json_decode($this->body, true),
            ]);
            return;
        }

        if ($response->serverError() || in_array($response->status(), [408, 425, 429], true)) {
            Log::warning('Exhibition quote webhook returned a retryable response.', [
                'event_id' => $this->eventId,
                'delivery_id' => $deliveryId,
                'attempt' => $attempt,
                'status' => $response->status(),
                'response' => Str::limit($response->body(), 1000),
            ]);

            throw new RuntimeException('Quote webhook returned HTTP ' . $response->status());
        }

        Log::warning('Exhibition quote webhook rejected without retry.', [
            'event_id' => $this->eventId,
            'delivery_id' => $deliveryId,
            'attempt' => $attempt,
            'status' => $response->status(),
            'response' => Str::limit($response->body(), 1000),
        ]);
    }
}
