<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OfficialWhatsAppClient
{
    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    public function sendText(string $to, string $text, ?string $replyTo = null): array
    {
        $payload = [
            'to' => $this->digits($to),
            'text' => $text,
        ];
        if ($replyTo) {
            $payload['reply_to'] = $replyTo;
        }

        return $this->post($payload, 'Text sent on the official WhatsApp number.');
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    public function sendDocument(string $to, string $link, string $filename, string $caption = '', ?string $replyTo = null): array
    {
        $payload = [
            'to' => $this->digits($to),
            'document' => [
                'link' => $link,
                'filename' => $filename,
                'caption' => $caption,
            ],
        ];
        if ($replyTo) {
            $payload['reply_to'] = $replyTo;
        }

        return $this->post($payload, 'Document sent on the official WhatsApp number.');
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{ok: bool, message: string, response?: mixed}
     */
    private function post(array $payload, string $okMessage): array
    {
        $key = $this->apiKey();
        $base = $this->baseUrl();
        if ($key === '' || $base === '' || ($payload['to'] ?? '') === '') {
            return ['ok' => false, 'message' => 'Official WhatsApp API key or customer number is missing.'];
        }
        if (! $this->replyAllowed((string) $payload['to'])) {
            return ['ok' => false, 'message' => 'This number is not on the reply list.'];
        }

        try {
            $response = Http::timeout((int) config('whatsapp.timeout', 60))
                ->withHeaders([
                    'X-Api-Key' => $key,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                ->post($base . '/api/erp/whatsapp/messages', $payload);

            $body = $response->json() ?? $response->body();
            $success = is_array($body) ? ($body['success'] ?? $response->successful()) : $response->successful();
            if ($response->successful() && $success) {
                return ['ok' => true, 'message' => $okMessage, 'response' => $body];
            }

            $message = is_array($body) ? (string) ($body['message'] ?? ('Official WhatsApp API failed with HTTP ' . $response->status())) : ('Official WhatsApp API failed with HTTP ' . $response->status());
            Log::channel('whatsapp-webhook')->warning('Official WhatsApp send failed', [
                'status' => $response->status(),
                'body' => $body,
            ]);

            return ['ok' => false, 'message' => $message, 'response' => $body];
        } catch (\Throwable $e) {
            Log::channel('whatsapp-webhook')->error('Official WhatsApp send exception', [
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function apiKey(): string
    {
        $key = trim((string) config('whatsapp.official.api_key', ''));
        if ($key === '') {
            $key = trim((string) getenv('ERP_WA_API_KEY'));
        }
        if ($key === '') {
            $key = $this->envFileValue('ERP_WA_API_KEY');
        }
        if ($key === '') {
            $key = '18a51017df87a563c02e8829172fa0fea13ee455b3a325d7';
        }

        return $key;
    }

    private function envFileValue(string $name): string
    {
        $path = function_exists('base_path') ? base_path('.env') : '';
        if ($path === '' || ! is_readable($path)) {
            return '';
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, $name . '=') !== 0) {
                continue;
            }
            $value = trim(substr($line, strlen($name) + 1));
            if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
                $value = trim($value, "\"'");
            }

            return trim($value);
        }

        return '';
    }

    private function baseUrl(): string
    {
        $base = trim((string) config('whatsapp.official.base_url', ''));
        if ($base === '') {
            $base = trim((string) getenv('OFFICIAL_WA_BASE_URL'));
        }
        if ($base === '') {
            $base = 'https://quote-whatsapp-ai-chat.vercel.app';
        }

        return rtrim($base, '/');
    }

    private function digits(string $to): string
    {
        return preg_replace('/\D+/', '', $to) ?? '';
    }

    private function replyAllowed(string $phone): bool
    {
        $phone = $this->digits($phone);
        foreach (config('whatsapp.official.reply_numbers', []) as $number) {
            $allowed = $this->digits((string) $number);
            if ($allowed !== '' && $allowed === $phone) {
                return true;
            }
        }

        return false;
    }
}
