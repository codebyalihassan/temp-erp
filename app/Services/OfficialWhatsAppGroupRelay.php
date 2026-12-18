<?php

namespace App\Services;

use App\Adapters\WhatsAppAdapter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OfficialWhatsAppGroupRelay
{
    /**
     * Official Meta webhook: { "events": [ ... ] }.
     * Any customer chatting with the official number is copied into the Baileys group.
     *
     * @param array<string, mixed> $payload
     */
    public function isOfficialPayload(array $payload): bool
    {
        if (($payload['object'] ?? '') === 'whatsapp_business_account') {
            return true;
        }

        if (isset($payload['events']) && is_array($payload['events'])) {
            return true;
        }

        $event = strtolower((string) ($payload['event'] ?? ''));

        return in_array($event, ['message', 'echo', 'message_echo', 'outbound'], true)
            && (isset($payload['from']) || isset($payload['to']) || isset($payload['recipient']));
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{sent: int, failed: int, replied: int}
     */
    public function relay(array $payload): array
    {
        $sent = 0;
        $failed = 0;
        $replied = 0;
        $replyMessage = '';
        foreach ($this->events($payload) as $event) {
            if (! $this->isChatEvent($event)) {
                continue;
            }

            $id = trim((string) ($event['id'] ?? ''));
            $cacheKey = $id !== '' ? 'wa-official-relay:' . sha1($id . '|' . ($this->isOfficialSide($event) ? 'out' : 'in')) : '';
            if ($cacheKey !== '' && ! Cache::add($cacheKey, 1, now()->addDays(3))) {
                continue;
            }

            $customerSide = ! $this->isOfficialSide($event);
            if ($customerSide) {
                $copied = $this->copyToGroup($event, $id);
                if ($copied === true) {
                    $sent++;
                } elseif ($copied === false) {
                    $failed++;
                }
            }

            $answer = $this->answerOnOfficialNumber($event);
            if (! empty($answer['ok'])) {
                $replied++;
            } elseif (($answer['message'] ?? '') !== '' && ($answer['message'] ?? '') !== 'Official outbound message.') {
                $replyMessage = (string) $answer['message'];
            }

            if (! $customerSide) {
                $copied = $this->copyToGroup($event, $id);
                if ($copied === true) {
                    $sent++;
                } elseif ($copied === false) {
                    if ($cacheKey !== '') {
                        Cache::forget($cacheKey);
                    }
                    $failed++;
                }
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'replied' => $replied, 'reply' => $replyMessage];
    }

    /**
     * @param array<string, mixed> $event
     * @return array{ok: bool, message?: string}
     */
    private function answerOnOfficialNumber(array $event): array
    {
        if ($this->isOfficialSide($event)) {
            return ['ok' => false, 'message' => 'Official outbound message.'];
        }

        $phone = preg_replace('/\D+/', '', (string) ($event['from'] ?? $event['sender'] ?? $event['wa_id'] ?? '')) ?? '';
        $text = $this->messageText($event);
        if ($phone === '' || $text === '') {
            return ['ok' => false, 'message' => 'Customer phone or text is missing.'];
        }
        if (! $this->replyAllowed($phone)) {
            return ['ok' => false, 'message' => 'This number is not on the reply list.'];
        }

        $buttonId = is_array($event['button'] ?? null) ? trim((string) ($event['button']['id'] ?? '')) : '';
        $messageId = trim((string) ($event['id'] ?? ''));

        return app(WhatsAppDocumentBot::class)->answerOfficialCustomer($phone, $text, $messageId !== '' ? $messageId : null, $buttonId);
    }

    /**
     * @param array<string, mixed> $event
     */
    private function copyToGroup(array $event, string $id): ?bool
    {
        $text = $this->preview($event);
        if ($text === null) {
            return null;
        }

        $result = app(WhatsAppAdapter::class)->sendTextToGroup(
            $text,
            $this->groupId(),
            'official-wa-relay'
        );
        if (! empty($result['ok'])) {
            Log::channel('whatsapp-webhook')->info('Official chat copied to Baileys group', [
                'group' => $this->groupId(),
                'id' => $id,
            ]);

            return true;
        }

        Log::channel('whatsapp-webhook')->warning('Official chat was not copied to the group', [
            'group' => $this->groupId(),
            'id' => $id,
            'result' => $result['message'] ?? null,
        ]);

        return false;
    }

    private function replyAllowed(string $phone): bool
    {
        $phone = preg_replace('/\D+/', '', $phone) ?? '';
        foreach (config('whatsapp.official.reply_numbers', []) as $number) {
            $allowed = preg_replace('/\D+/', '', (string) $number) ?? '';
            if ($allowed !== '' && $allowed === $phone) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $event
     */
    public function preview(array $event): ?string
    {
        $body = $this->messageText($event);
        if ($body === '') {
            return null;
        }

        $phone = $this->phone($event);
        $phoneText = $phone !== '' ? '+' . $phone : '';

        if ($this->isOfficialSide($event)) {
            $header = '*Official*';
            if ($phoneText !== '') {
                $header .= ' to ' . $phoneText;
            }

            return $header . "\n" . $body;
        }

        $name = trim((string) ($event['name'] ?? ''));
        if ($name === '') {
            $name = 'Customer';
        }

        $header = '*' . $name . '*';
        if ($phoneText !== '') {
            $header .= "\n" . $phoneText;
        }

        return $header . "\n" . $body;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<int, array<string, mixed>>
     */
    private function events(array $payload): array
    {
        $meta = $this->metaEvents($payload);
        if ($meta !== []) {
            return $meta;
        }

        if (isset($payload['events']) && is_array($payload['events'])) {
            $events = [];
            foreach ($payload['events'] as $event) {
                if (is_array($event)) {
                    $events[] = $event;
                }
            }

            return $events;
        }

        return [$payload];
    }

    /**
     * Meta Cloud API customer webhook, forwarded as-is.
     *
     * @param array<string, mixed> $payload
     * @return array<int, array<string, mixed>>
     */
    private function metaEvents(array $payload): array
    {
        if (! isset($payload['entry']) || ! is_array($payload['entry'])) {
            return [];
        }

        $events = [];
        foreach ($payload['entry'] as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            foreach ($entry['changes'] ?? [] as $change) {
                $value = is_array($change) ? ($change['value'] ?? null) : null;
                if (! is_array($value)) {
                    continue;
                }
                $name = '';
                foreach ($value['contacts'] ?? [] as $contact) {
                    if (! is_array($contact)) {
                        continue;
                    }
                    $name = trim((string) ($contact['profile']['name'] ?? ''));
                    if ($name !== '') {
                        break;
                    }
                }
                foreach ($value['messages'] ?? [] as $message) {
                    if (! is_array($message)) {
                        continue;
                    }
                    $text = '';
                    $button = null;
                    if (is_array($message['text'] ?? null)) {
                        $text = trim((string) ($message['text']['body'] ?? ''));
                    }
                    if (is_array($message['button'] ?? null)) {
                        $button = [
                            'id' => trim((string) ($message['button']['payload'] ?? '')),
                            'title' => trim((string) ($message['button']['text'] ?? '')),
                        ];
                        if ($text === '') {
                            $text = $button['title'] !== '' ? $button['title'] : $button['id'];
                        }
                    }
                    if (is_array($message['interactive'] ?? null)) {
                        $reply = $message['interactive']['button_reply'] ?? $message['interactive']['list_reply'] ?? [];
                        if (is_array($reply)) {
                            $button = [
                                'id' => trim((string) ($reply['id'] ?? '')),
                                'title' => trim((string) ($reply['title'] ?? '')),
                            ];
                            if ($text === '') {
                                $text = $button['title'] !== '' ? $button['title'] : $button['id'];
                            }
                        }
                    }
                    $events[] = [
                        'event' => 'message',
                        'id' => (string) ($message['id'] ?? ''),
                        'from' => (string) ($message['from'] ?? ''),
                        'name' => $name,
                        'type' => (string) ($message['type'] ?? 'text'),
                        'text' => $text,
                        'button' => $button,
                    ];
                }
            }
        }

        return $events;
    }

    /**
     * @param array<string, mixed> $event
     */
    private function isChatEvent(array $event): bool
    {
        $name = strtolower((string) ($event['event'] ?? 'message'));

        return in_array($name, ['message', 'echo', 'message_echo', 'outbound'], true);
    }

    /**
     * @param array<string, mixed> $event
     */
    private function isOfficialSide(array $event): bool
    {
        $name = strtolower((string) ($event['event'] ?? ''));
        if (in_array($name, ['echo', 'message_echo', 'outbound'], true)) {
            return true;
        }

        foreach (['from_me', 'fromMe', 'echo'] as $key) {
            $value = $event[$key] ?? false;
            if ($value === true || $value === 1 || $value === '1' || $value === 'true') {
                return true;
            }
        }

        $direction = strtolower((string) ($event['direction'] ?? ''));

        return in_array($direction, ['out', 'outbound', 'business', 'official'], true);
    }

    /**
     * @param array<string, mixed> $event
     */
    private function phone(array $event): string
    {
        $raw = $this->isOfficialSide($event)
            ? ($event['to'] ?? $event['recipient'] ?? $event['from'] ?? '')
            : ($event['from'] ?? $event['recipient'] ?? '');

        return preg_replace('/\D+/', '', (string) $raw) ?? '';
    }

    /**
     * @param array<string, mixed> $event
     */
    private function messageText(array $event): string
    {
        $raw = $event['text'] ?? $event['body'] ?? $event['message'] ?? '';
        if (is_array($raw)) {
            $text = trim((string) ($raw['body'] ?? $raw['text'] ?? ''));
        } else {
            $text = trim((string) $raw);
        }
        if ($text === '' && is_array($event['button'] ?? null)) {
            $text = trim((string) ($event['button']['title'] ?? $event['button']['id'] ?? ''));
        }
        if ($text === '' && is_array($event['location'] ?? null)) {
            $lat = $event['location']['latitude'] ?? '';
            $lng = $event['location']['longitude'] ?? '';
            $text = trim('Location ' . $lat . ' ' . $lng);
        }

        $type = strtolower((string) ($event['type'] ?? 'text'));
        if (in_array($type, ['image', 'document', 'video', 'audio', 'sticker'], true)) {
            $filename = is_array($event['media'] ?? null) ? trim((string) ($event['media']['filename'] ?? '')) : '';
            $label = 'Sent ' . $type . ($filename !== '' ? ': ' . $filename : '');
            $text = $text !== '' ? $label . "\n" . $text : $label;
        }

        return $text;
    }

    private function groupId(): string
    {
        $id = trim((string) config('whatsapp.bridge_group_id', '120363430533616097@g.us'));
        if ($id !== '' && strpos($id, '@') === false) {
            $id .= '@g.us';
        }

        return $id;
    }
}
