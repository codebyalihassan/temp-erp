<?php

namespace App\Services\LiveChat;

use App\Models\LiveChatNotification;
use Illuminate\Support\Facades\Log;

class LiveChatTakeoverService
{
    public const FCM_TYPE = 'live_chat_takeover';

    /**
     * Persist the takeover notification and notify via FCM.
     */
    public function createAndNotify(array $payload): LiveChatNotification
    {
        $notification = LiveChatNotification::create([
            'chat_id' => $payload['chat_id'],
            'assigned_user_id' => $payload['assigned_user_id'],
            'customer_name' => $payload['customer_name'] ?? null,
            'customer_email' => $payload['customer_email'] ?? null,
            'customer_phone' => $payload['customer_phone'] ?? null,
            'message_preview' => $payload['message_preview'] ?? null,
            'reference_id' => $payload['reference_id'] ?? null,
            'chat_url' => $payload['chat_url'],
        ]);

        $eventPayload = $this->buildPayload($notification);

        $this->sendFcm($notification, $eventPayload);

        return $notification;
    }

    /**
     * Payload shared by FCM data + Pusher event.
     */
    public function buildPayload(LiveChatNotification $notification): array
    {
        return [
            'type' => self::FCM_TYPE,
            'id' => $notification->id,
            'chat_id' => $notification->chat_id,
            'assigned_user_id' => $notification->assigned_user_id,
            'customer_name' => $notification->customer_name,
            'customer_email' => $notification->customer_email,
            'customer_phone' => $notification->customer_phone,
            'message_preview' => $notification->message_preview,
            'reference_id' => $notification->reference_id,
            'chat_url' => $notification->chat_url,
            'created_at' => $notification->created_at
                ? $notification->created_at->toIso8601String()
                : now()->toIso8601String(),
        ];
    }

    /**
     * Send high-priority FCM to the assigned user's device tokens.
     */
    public function sendFcm(LiveChatNotification $notification, array $payload = null): void
    {
        $tokens = getFCMTokensFromUserIds([$notification->assigned_user_id]);

        if (empty($tokens)) {
            Log::warning('[LiveChat] No FCM tokens for assigned user.', [
                'assigned_user_id' => $notification->assigned_user_id,
                'chat_id' => $notification->chat_id,
            ]);
            return;
        }

        $payload = $payload ?: $this->buildPayload($notification);
        $title = 'New Customer Chat Requires Your Attention';
        $body = $this->buildBody($notification);

        // FCM data values must be strings
        $data = [];
        foreach ($payload as $key => $value) {
            $data[$key] = $value === null ? '' : (string) $value;
        }
        $data['notifyUser'] = 'no';
        $data['tag'] = 'live-chat-' . $notification->chat_id;

        try {
            $result = \sendFCMNotification($title, $body, $tokens, $data);
            if (!$result) {
                throw new \RuntimeException('FCM helper did not confirm delivery.');
            }

            Log::info('[LiveChat] FCM takeover sent.', [
                'notification_id' => $notification->id,
                'assigned_user_id' => $notification->assigned_user_id,
                'token_count' => count($tokens),
            ]);
        } catch (\Throwable $e) {
            Log::error('[LiveChat] FCM send failed: ' . $e->getMessage(), [
                'notification_id' => $notification->id,
            ]);
        }
    }

    protected function buildBody(LiveChatNotification $notification): string
    {
        $parts = array_filter([
            $notification->customer_name,
            $notification->message_preview
                ? mb_strimwidth($notification->message_preview, 0, 80, '...')
                : null,
        ]);

        return $parts
            ? implode(' — ', $parts)
            : 'A customer chat needs your attention.';
    }
}
