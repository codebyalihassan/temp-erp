<?php

namespace App\Adapters;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppAdapter
{
    public const TARGET_GROUP = 'group';

    public const TARGET_CHAT = 'chat';

    public const TYPE_TEXT = 'text';

    public const TYPE_FILE = 'file';

    public function isProviderConfigured(): bool
    {
        if (! config('whatsapp.enabled')) {
            return false;
        }

        if (config('whatsapp.provider') === 'wabiz') {
            return trim((string) config('whatsapp.wabiz.token')) !== ''
                && trim((string) config('whatsapp.wabiz.session_name')) !== ''
                && trim((string) config('whatsapp.wabiz.base_url')) !== '';
        }

        return false;
    }

    public function isConfigured(): bool
    {
        return $this->isProviderConfigured()
            && trim((string) config('whatsapp.group_id')) !== '';
    }

    /**
     * Single outbound gate for every WhatsApp message.
     *
     * @param array{
     *     type?: string,
     *     target?: string,
     *     group_id?: string|null,
     *     number?: string|null,
     *     message?: string,
     *     file?: string|null,
     *     file_name?: string|null,
     *     source?: string|null
     * } $payload
     * @return array{ok: bool, message: string, response?: mixed}
     */
    public function send(array $payload): array
    {
        $type = $payload['type'] ?? ((($payload['file'] ?? '') !== '') ? self::TYPE_FILE : self::TYPE_TEXT);
        $target = $payload['target'] ?? ((($payload['number'] ?? '') !== '') ? self::TARGET_CHAT : self::TARGET_GROUP);
        $message = (string) ($payload['message'] ?? '');
        $source = (string) ($payload['source'] ?? 'app');
        $filePath = (string) ($payload['file'] ?? '');
        $fileName = $payload['file_name'] ?? null;

        if (! $this->isProviderConfigured()) {
            return $this->fail('WhatsApp is not enabled or configured.', $source, $target, $type);
        }

        if ($type === self::TYPE_FILE && ($filePath === '' || ! is_file($filePath))) {
            return $this->fail('File not found: ' . $filePath, $source, $target, $type);
        }

        if (config('whatsapp.provider') !== 'wabiz') {
            return $this->fail('Unsupported WhatsApp provider: ' . config('whatsapp.provider'), $source, $target, $type);
        }

        if ($target === self::TARGET_CHAT) {
            $number = $this->normalizeNumber((string) ($payload['number'] ?? ''));
            if ($number === '') {
                return $this->fail('WhatsApp number is missing.', $source, $target, $type);
            }

            $result = $type === self::TYPE_FILE
                ? $this->sendWabizChatFile($number, $filePath, $message, $fileName)
                : $this->sendWabizChatText($number, $message);
        } else {
            $groupId = $this->resolveGroupId($payload['group_id'] ?? null);
            if ($groupId === '') {
                return $this->fail('WhatsApp group id is missing.', $source, $target, $type);
            }

            $result = $type === self::TYPE_FILE
                ? $this->sendWabizGroupFile($groupId, $filePath, $message, $fileName)
                : $this->sendWabizGroupText($groupId, $message);
        }

        $result['source'] = $source;
        Log::info('WhatsAppAdapter send', [
            'ok' => $result['ok'] ?? false,
            'source' => $source,
            'target' => $target,
            'type' => $type,
            'message' => $result['message'] ?? null,
        ]);

        return $result;
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    public function sendTextToGroup(string $message, ?string $groupId = null, ?string $source = null): array
    {
        return $this->send([
            'type' => self::TYPE_TEXT,
            'target' => self::TARGET_GROUP,
            'group_id' => $groupId,
            'message' => $message,
            'source' => $source,
        ]);
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    public function sendFileToGroup(string $filePath, string $caption = '', ?string $groupId = null, ?string $fileName = null, ?string $source = null): array
    {
        return $this->send([
            'type' => self::TYPE_FILE,
            'target' => self::TARGET_GROUP,
            'group_id' => $groupId,
            'message' => $caption,
            'file' => $filePath,
            'file_name' => $fileName,
            'source' => $source,
        ]);
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    public function sendTextToChat(string $number, string $message, ?string $source = null): array
    {
        return $this->send([
            'type' => self::TYPE_TEXT,
            'target' => self::TARGET_CHAT,
            'number' => $number,
            'message' => $message,
            'source' => $source,
        ]);
    }

    /**
     * Text plus reply buttons. The gateway accepts extra fields on /send-message.
     *
     * @param array<int, array{id:string,text:string}> $buttons
     * @return array{ok: bool, message: string, response?: mixed}
     */
    public function sendTextWithButtons(string $number, string $message, array $buttons, ?string $source = null): array
    {
        $number = $this->normalizeNumber($number);
        if (! $this->isProviderConfigured()) {
            return $this->fail('WhatsApp is not enabled or configured.', (string) $source, self::TARGET_CHAT, self::TYPE_TEXT);
        }
        if ($number === '') {
            return $this->fail('WhatsApp number is missing.', (string) $source, self::TARGET_CHAT, self::TYPE_TEXT);
        }

        $json = [
            'sessionName' => $this->sessionName(),
            'number' => $number,
            'message' => $message,
        ];
        if ($buttons !== []) {
            $mapped = array_map(function (array $button) {
                $id = (string) ($button['id'] ?? '');
                $text = (string) ($button['text'] ?? '');

                return [
                    'buttonId' => $id,
                    'buttonText' => ['displayText' => $text],
                    'type' => 1,
                    'id' => $id,
                    'text' => $text,
                ];
            }, array_values($buttons));
            $json['buttons'] = $mapped;
            $json['templateButtons'] = [];
            foreach (array_values($buttons) as $index => $button) {
                $json['templateButtons'][] = [
                    'index' => $index + 1,
                    'quickReplyButton' => [
                        'displayText' => (string) ($button['text'] ?? ''),
                        'id' => (string) ($button['id'] ?? ''),
                    ],
                ];
            }
            $json['useTemplateButtons'] = true;
            $json['footer'] = 'Print247';
        }

        $result = $this->postJson('/send-message', $json, 'Text sent to WhatsApp chat.');
        $result['source'] = (string) $source;
        Log::info('WhatsAppAdapter send buttons', [
            'ok' => $result['ok'] ?? false,
            'source' => $source,
            'buttons' => count($buttons),
            'message' => $result['message'] ?? null,
        ]);

        return $result;
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    public function sendFileToChat(string $number, string $filePath, string $caption = '', ?string $fileName = null, ?string $source = null): array
    {
        return $this->send([
            'type' => self::TYPE_FILE,
            'target' => self::TARGET_CHAT,
            'number' => $number,
            'message' => $caption,
            'file' => $filePath,
            'file_name' => $fileName,
            'source' => $source,
        ]);
    }

    protected function resolveGroupId($groupId): string
    {
        $id = trim((string) ($groupId !== null && trim((string) $groupId) !== ''
            ? $groupId
            : config('whatsapp.group_id')));

        if ($id !== '' && strpos($id, '@') === false) {
            $id .= '@g.us';
        }

        return $id;
    }

    protected function normalizeNumber(string $number): string
    {
        return preg_replace('/\D+/', '', $number) ?? '';
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    protected function fail(string $message, string $source, string $target, string $type): array
    {
        Log::warning('WhatsAppAdapter skipped/failed', compact('message', 'source', 'target', 'type'));

        return ['ok' => false, 'message' => $message, 'source' => $source];
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    protected function sendWabizGroupText(string $groupId, string $message): array
    {
        return $this->postJson('/send-group-message', [
            'sessionName' => $this->sessionName(),
            'groupId' => $groupId,
            'message' => $message,
        ], 'Text sent to WhatsApp group.');
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    protected function sendWabizChatText(string $number, string $message): array
    {
        return $this->postJson('/send-message', [
            'sessionName' => $this->sessionName(),
            'number' => $number,
            'message' => $message,
        ], 'Text sent to WhatsApp chat.');
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    protected function sendWabizGroupFile(string $groupId, string $filePath, string $caption, ?string $fileName = null): array
    {
        return $this->postFile('/send-group-message', [
            'sessionName' => $this->sessionName(),
            'groupId' => $groupId,
            'message' => $caption,
        ], $filePath, $fileName);
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    protected function sendWabizChatFile(string $number, string $filePath, string $caption, ?string $fileName = null): array
    {
        return $this->postFile('/send-message', [
            'sessionName' => $this->sessionName(),
            'number' => $number,
            'message' => $caption,
        ], $filePath, $fileName);
    }

    /**
     * @param array<string, mixed> $json
     * @return array{ok: bool, message: string, response?: mixed}
     */
    protected function postJson(string $path, array $json, string $okMessage): array
    {
        $attempts = 3;
        $lastBody = null;
        $lastStatus = null;

        for ($i = 1; $i <= $attempts; $i++) {
            try {
                $response = Http::timeout((int) config('whatsapp.timeout', 60))
                    ->withHeaders($this->authHeaders(true))
                    ->post($this->baseUrl() . $path, $json);

                $body = $response->json() ?? $response->body();
                $lastBody = $body;
                $lastStatus = $response->status();

                if ($response->successful()) {
                    return ['ok' => true, 'message' => $okMessage, 'response' => $body];
                }

                Log::warning('WhatsAppAdapter JSON send failed', [
                    'status' => $response->status(),
                    'body' => $body,
                    'path' => $path,
                    'attempt' => $i,
                ]);

                if (! in_array($response->status(), [429, 502, 503, 504], true) || $i === $attempts) {
                    return [
                        'ok' => false,
                        'message' => 'WhatsApp API failed with HTTP ' . $response->status(),
                        'response' => $body,
                    ];
                }
            } catch (\Throwable $e) {
                Log::error('WhatsAppAdapter JSON exception', [
                    'error' => $e->getMessage(),
                    'path' => $path,
                    'attempt' => $i,
                ]);

                if ($i === $attempts) {
                    return ['ok' => false, 'message' => $e->getMessage()];
                }
            }

            sleep(5);
        }

        return [
            'ok' => false,
            'message' => 'WhatsApp API failed with HTTP ' . ($lastStatus ?? 0),
            'response' => $lastBody,
        ];
    }

    /**
     * @param array<string, mixed> $fields
     * @return array{ok: bool, message: string, response?: mixed}
     */
    protected function postFile(string $path, array $fields, string $filePath, ?string $fileName = null): array
    {
        $name = $fileName ?: basename($filePath);

        try {
            $mime = strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'pdf'
                ? 'application/pdf'
                : 'audio/mpeg';

            $response = Http::timeout((int) config('whatsapp.timeout', 60))
                ->withHeaders($this->authHeaders(false))
                ->attach('file', file_get_contents($filePath), $name, [
                    'Content-Type' => $mime,
                ])
                ->post($this->baseUrl() . $path, $fields);

            $body = $response->json() ?? $response->body();

            if ($response->successful()) {
                return ['ok' => true, 'message' => 'File sent to WhatsApp.', 'response' => $body];
            }

            Log::warning('WhatsAppAdapter file send failed', [
                'status' => $response->status(),
                'body' => $body,
                'path' => $path,
            ]);

            return [
                'ok' => false,
                'message' => 'WhatsApp file API failed with HTTP ' . $response->status(),
                'response' => $body,
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsAppAdapter file exception', [
                'error' => $e->getMessage(),
                'path' => $path,
            ]);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    protected function baseUrl(): string
    {
        return rtrim((string) config('whatsapp.wabiz.base_url'), '/');
    }

    protected function sessionName(): string
    {
        return trim((string) config('whatsapp.wabiz.session_name'));
    }

    /**
     * @return array<string, string>
     */
    protected function authHeaders(bool $json): array
    {
        $headers = [
            'x-auth-token' => trim((string) config('whatsapp.wabiz.token')),
            'Accept' => 'application/json',
        ];

        if ($json) {
            $headers['Content-Type'] = 'application/json';
        }

        return $headers;
    }
}
