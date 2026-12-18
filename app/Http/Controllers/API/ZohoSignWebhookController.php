<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessZohoSignWebhook;
use App\Models\ZohoSignWebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ZohoSignWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $secret = (string) config('zoho_sign.webhook_secret');
        if ($secret === '') {
            Log::channel('zoho-sign')->error('Webhook rejected because its secret is not configured.');
            return response()->json(['message' => 'Webhook is not configured.'], 503);
        }

        $raw = $request->getContent();
        if ($raw === '' || $raw === false) {
            $raw = (string) file_get_contents('php://input');
        }

        if (!$this->signatureIsValid($request, (string) $raw, $secret)) {
            Log::channel('zoho-sign')->warning('Webhook signature verification failed.', [
                'ip' => $request->ip(),
                'headers' => array_intersect_key($request->headers->all(), array_flip([
                    'x-zs-webhook-signature',
                    'x-zoho-sign-webhook-signature',
                    'x-zoho-webhook-token',
                    'x-zs-webhook-signature-256',
                ])),
            ]);
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = $this->decodePayload($request, (string) $raw);
        if (!is_array($payload) || $payload === []) {
            Log::channel('zoho-sign')->warning('Webhook payload could not be decoded.', [
                'content_type' => $request->header('Content-Type'),
                'body_preview' => substr((string) $raw, 0, 300),
            ]);
            return response()->json(['message' => 'Invalid JSON payload.'], 422);
        }

        $payload = $this->normalizePayload($payload);
        $requestId = $this->extractRequestId($payload);
        $operation = $this->extractOperationType($payload);
        $eventType = $this->mapEventType($operation);

        try {
            $event = ZohoSignWebhookEvent::firstOrCreate(
                ['event_key' => hash('sha256', (string) $raw)],
                [
                    'provider_request_id' => $requestId,
                    'event_type' => $eventType,
                    'payload' => $payload,
                ]
            );
        } catch (Throwable $exception) {
            Log::channel('zoho-sign')->error('Webhook event could not be persisted.', [
                'message' => $exception->getMessage(),
                'request_id' => $requestId,
                'event_type' => $eventType,
            ]);
            throw $exception;
        }

        // Repair earlier incomplete rows for the same delivery body.
        $dirty = false;
        if (!$event->provider_request_id && $requestId) {
            $event->provider_request_id = $requestId;
            $dirty = true;
        }
        if (!$event->event_type && $eventType) {
            $event->event_type = $eventType;
            $dirty = true;
        }
        if (empty($event->payload) && $payload) {
            $event->payload = $payload;
            $dirty = true;
        }
        if ($dirty) {
            $event->save();
        }

        if (!$event->provider_request_id) {
            Log::channel('zoho-sign')->warning('Webhook saved without request_id.', [
                'event_id' => $event->id,
                'event_type' => $event->event_type,
                'payload_keys' => array_keys($payload),
            ]);
        }

        $claimed = ZohoSignWebhookEvent::whereKey($event->id)
            ->whereNull('processed_at')
            ->whereNull('dispatched_at')
            ->update(['dispatched_at' => now(), 'updated_at' => now()]);
        if ($claimed) {
            try {
                ProcessZohoSignWebhook::dispatch($event->id)
                    ->onConnection(config('zoho_sign.queue_connection'))
                    ->onQueue(config('zoho_sign.queue'));
            } catch (Throwable $exception) {
                ZohoSignWebhookEvent::whereKey($event->id)->whereNull('processed_at')->update(['dispatched_at' => null]);
                throw $exception;
            }
        }

        return response()->json(['status' => 'accepted', 'event_id' => $event->id], 202);
    }

    private function signatureIsValid(Request $request, string $raw, string $secret): bool
    {
        $provided = trim((string) (
            $request->header('X-ZS-WEBHOOK-SIGNATURE')
            ?: $request->header('X-Zoho-Sign-Webhook-Signature')
            ?: $request->header('X-ZS-WEBHOOK-SIGNATURE-256')
            ?: $request->header('X-Zoho-Webhook-Token')
            ?: ''
        ));
        if ($provided === '' || $raw === '') {
            return false;
        }

        $binary = hash_hmac('sha256', $raw, $secret, true);
        $candidates = [
            base64_encode($binary),
            hash_hmac('sha256', $raw, $secret, false),
        ];

        foreach ($candidates as $expected) {
            if (hash_equals($expected, $provided)) {
                return true;
            }
        }

        return false;
    }

    private function decodePayload(Request $request, string $raw): ?array
    {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $form = $request->request->all();
        if ($form === [] && $request->isMethod('POST')) {
            $form = $request->all();
        }
        if (!is_array($form) || $form === []) {
            return null;
        }

        foreach (['payload', 'data', 'requests', 'notifications'] as $key) {
            if (!isset($form[$key]) || !is_string($form[$key])) {
                continue;
            }
            $nested = json_decode($form[$key], true);
            if (is_array($nested)) {
                $form[$key] = $nested;
            }
        }

        return $form;
    }

    private function normalizePayload(array $payload): array
    {
        foreach (['requests', 'notifications', 'request', 'notification'] as $key) {
            if (!isset($payload[$key]) || !is_string($payload[$key])) {
                continue;
            }
            $nested = json_decode($payload[$key], true);
            if (is_array($nested)) {
                $payload[$key] = $nested;
            }
        }

        return $payload;
    }

    private function extractRequestId(array $payload): ?string
    {
        foreach ([
            data_get($payload, 'requests.request_id'),
            data_get($payload, 'request.request_id'),
            data_get($payload, 'notifications.request_id'),
            data_get($payload, 'notification.request_id'),
            data_get($payload, 'request_id'),
        ] as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                return trim((string) $candidate);
            }
        }

        return $this->findValue($payload, 'request_id');
    }

    private function extractOperationType(array $payload): ?string
    {
        foreach ([
            data_get($payload, 'notifications.operation_type'),
            data_get($payload, 'notification.operation_type'),
            data_get($payload, 'notifications.operation'),
            data_get($payload, 'operation_type'),
            data_get($payload, 'event_type'),
        ] as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                return trim((string) $candidate);
            }
        }

        return $this->findValue($payload, 'operation_type') ?: $this->findValue($payload, 'event_type');
    }

    private function findValue(array $payload, string $key): ?string
    {
        foreach ($payload as $currentKey => $value) {
            if ($currentKey === $key && is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
            if (is_array($value)) {
                $found = $this->findValue($value, $key);
                if ($found !== null) {
                    return $found;
                }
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
            'requestrejected' => 'declined',
        ];

        return $map[$normalized] ?? ($normalized !== '' ? $normalized : null);
    }
}
