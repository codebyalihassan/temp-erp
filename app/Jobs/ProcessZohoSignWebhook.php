<?php

namespace App\Jobs;

use App\Models\ZohoSignWebhookEvent;
use App\Services\ZohoSign\ArtworkSignatureService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ProcessZohoSignWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $timeout = 210;

    private int $eventId;

    public function __construct(int $eventId)
    {
        $this->eventId = $eventId;
    }

    public function backoff(): array
    {
        return [30, 120, 600, 1800];
    }

    public function handle(ArtworkSignatureService $signatures): void
    {
        Cache::lock('zoho-sign-webhook-event:' . $this->eventId, 240)->block(10, function () use ($signatures) {
            $event = ZohoSignWebhookEvent::find($this->eventId);
            if (!$event || $event->processed_at) {
                return;
            }

            $payload = is_array($event->payload) ? $event->payload : [];
            if (!$event->provider_request_id) {
                $event->provider_request_id = $this->extractRequestId($payload);
            }
            if (!$event->event_type) {
                $event->event_type = $this->mapEventType($this->extractOperationType($payload));
            }
            if ($event->isDirty()) {
                $event->save();
            }

            if (!$event->provider_request_id) {
                $event->failed_at = now();
                $event->error_message = 'Zoho Sign webhook did not contain a request_id.';
                $event->processed_at = now();
                $event->save();
                Log::channel('zoho-sign')->error('Webhook event marked processed without request_id.', [
                    'event_id' => $event->id,
                ]);
                return;
            }

            try {
                $agreement = $signatures->recordWebhookReceipt($event->provider_request_id, $event->event_type);
                if (!$agreement) {
                    // Persist the webhook audit row cleanly; reconcile can catch up later.
                    $event->error_message = 'No V6 agreement matched provider_request_id ' . $event->provider_request_id;
                    $event->processed_at = now();
                    $event->failed_at = null;
                    $event->save();
                    Log::channel('zoho-sign')->warning('Webhook ignored: unknown V6 request_id.', [
                        'event_id' => $event->id,
                        'provider_request_id' => $event->provider_request_id,
                        'event_type' => $event->event_type,
                    ]);
                    return;
                }

                $signatures->syncByProviderRequestId($event->provider_request_id);
                $event->processed_at = now();
                $event->failed_at = null;
                $event->error_message = null;
                $event->save();
            } catch (Throwable $exception) {
                $event->error_message = Str::limit($exception->getMessage(), 2000, '');
                $event->save();
                throw $exception;
            }
        });
    }

    public function failed(Throwable $exception): void
    {
        ZohoSignWebhookEvent::whereKey($this->eventId)->update([
            'failed_at' => now(),
            'error_message' => Str::limit($exception->getMessage(), 2000, ''),
            'updated_at' => now(),
        ]);
    }

    private function extractRequestId(array $payload): ?string
    {
        foreach ([
            data_get($payload, 'requests.request_id'),
            data_get($payload, 'notifications.request_id'),
            data_get($payload, 'request_id'),
        ] as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                return trim((string) $candidate);
            }
        }

        return null;
    }

    private function extractOperationType(array $payload): ?string
    {
        foreach ([
            data_get($payload, 'notifications.operation_type'),
            data_get($payload, 'notifications.operation'),
            data_get($payload, 'operation_type'),
            data_get($payload, 'event_type'),
        ] as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                return trim((string) $candidate);
            }
        }

        return null;
    }

    private function mapEventType(?string $event): ?string
    {
        $normalized = strtolower(preg_replace('/[^a-z]/i', '', (string) $event));
        $map = [
            'requestsubmitted' => 'sent',
            'requestsent' => 'sent',
            'requestviewed' => 'viewed',
            'documentsigned' => 'signed',
            'requestsigned' => 'signed',
            'recipientsigned' => 'signed',
            'requestcompleted' => 'completed',
            'requestdeclined' => 'declined',
            'requestexpired' => 'expired',
            'requestrecalled' => 'cancelled',
        ];

        return $map[$normalized] ?? ($normalized !== '' ? $normalized : null);
    }
}
