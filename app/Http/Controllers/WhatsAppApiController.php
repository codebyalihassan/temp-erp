<?php

namespace App\Http\Controllers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class WhatsAppApiController extends Controller
{
    public function index()
    {
        if (! auth()->check()) {
            abort(403);
        }

        return view('vendor.voyager.whatsapp-api.index', [
            'defaults' => [
                'base_url' => rtrim((string) config('whatsapp.wabiz.base_url', 'https://whatsapi.biztekapps.us'), '/'),
                'token' => (string) config('whatsapp.wabiz.token', ''),
                'sessionName' => (string) config('whatsapp.wabiz.session_name', 'mypc'),
                'groupId' => (string) config('whatsapp.group_id', ''),
                'phone' => '',
                'chatUrl' => 'https://whatsapi.biztekapps.us/chat',
            ],
        ]);
    }

    /**
     * Incoming WhatsApp message webhook.
     * The full body is written to storage/logs/whatsapp-webhook-*.log
     */
    public function messageWebhook(Request $request)
    {
        Log::info('Incoming message webhook received', ['request' => $request->all()]);

        $raw = (string) $request->getContent();
        $payload = $request->all();
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $payload = array_merge($payload, $decoded);
            }
        }
        if (! is_array($payload)) {
            $payload = ['_raw' => $raw];
        }

        $body = $raw !== ''
            ? $raw
            : (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $relay = app(\App\Services\OfficialWhatsAppGroupRelay::class);
        if ($relay->isOfficialPayload($payload)) {
            Log::channel('whatsapp-webhook')->info($body, [
                'method' => $request->method(),
                'ip' => $request->ip(),
                'source' => 'official',
                'payload' => $payload,
            ]);

            try {
                $result = $relay->relay($payload);
            } catch (\Throwable $e) {
                Log::channel('whatsapp-webhook')->error('Official chat relay failed', [
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'ok' => false,
                    'message' => 'Relay failed.',
                ], 500);
            }

            $failed = (int) ($result['failed'] ?? 0);

            return response()->json([
                'ok' => $failed === 0,
                'relayed' => (int) ($result['sent'] ?? 0),
                'replied' => (int) ($result['replied'] ?? 0),
                'reply' => (string) ($result['reply'] ?? ''),
                'message' => $failed === 0 ? 'Official chat relayed.' : 'Relay incomplete.',
            ], $failed === 0 ? 200 : 500);
        }

        $saved = $this->saveWebhookMessage($payload, $raw);

        Log::channel('whatsapp-webhook')->info($body, [
            'method' => $request->method(),
            'ip' => $request->ip(),
            'query' => $request->query(),
            'content_type' => $request->header('Content-Type'),
            'payload' => $payload,
            'saved' => $saved,
        ]);

        try {
            app(\App\Services\WhatsAppDocumentBot::class)->handle($payload);
        } catch (\Throwable $e) {
            Log::channel('whatsapp-webhook')->error('WhatsApp document reply failed', [
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'ok' => true,
            'saved' => $saved,
            'message' => 'Webhook received.',
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function saveWebhookMessage(array $payload, string $raw): bool
    {
        try {
            $this->ensureWebhookTable();
            $phone = preg_replace('/\D+/', '', (string) ($payload['senderPhone'] ?? $payload['conversationPhone'] ?? $payload['peerPhone'] ?? '')) ?? '';
            $text = trim((string) ($payload['text'] ?? $payload['textPreview'] ?? ''));
            if ($text === '') {
                $text = $raw;
            }
            $fromMe = $payload['fromMe'] ?? false;
            if (is_string($fromMe)) {
                $fromMe = in_array(strtolower($fromMe), ['1', 'true', 'yes'], true);
            }

            DB::table('whatsapp_chat_logs')->insert([
                'direction' => $fromMe ? 'out' : 'in',
                'phone' => $phone !== '' ? substr($phone, 0, 32) : '0',
                'name' => isset($payload['pushName']) ? substr((string) $payload['pushName'], 0, 120) : null,
                'message_id' => isset($payload['messageId']) && $payload['messageId'] !== ''
                    ? substr((string) $payload['messageId'], 0, 128)
                    : null,
                'text' => $text,
                'button' => isset($payload['buttonId']) || isset($payload['buttonText'])
                    ? substr((string) ($payload['buttonId'] ?? $payload['buttonText']), 0, 255)
                    : null,
                'file' => isset($payload['mediaFileName']) ? substr((string) $payload['mediaFileName'], 0, 255) : null,
                'ok' => null,
                'created_at' => now(),
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::channel('whatsapp-webhook')->warning('WhatsApp webhook DB save failed', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function ensureWebhookTable(): void
    {
        if (Schema::hasTable('whatsapp_chat_logs')) {
            return;
        }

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

    public function call(Request $request)
    {
        if (! auth()->check()) {
            abort(403);
        }

        $action = (string) $request->input('action', '');
        $baseUrl = rtrim((string) $request->input('base_url', config('whatsapp.wabiz.base_url')), '/');
        $token = trim((string) $request->input('token', config('whatsapp.wabiz.token')));
        $sessionName = trim((string) $request->input('sessionName', config('whatsapp.wabiz.session_name')));

        if ($baseUrl === '' || $token === '') {
            return response()->json([
                'ok' => false,
                'message' => 'base_url and token are required.',
            ], 422);
        }

        $map = $this->actionMap();
        if (! isset($map[$action])) {
            return response()->json([
                'ok' => false,
                'message' => 'Unknown action: ' . $action,
                'available' => array_keys($map),
            ], 422);
        }

        $def = $map[$action];
        $method = strtoupper($def['method']);
        $path = $def['path'];
        $timeout = (int) config('whatsapp.timeout', 60);

        try {
            $http = Http::timeout($timeout)
                ->withHeaders([
                    'x-auth-token' => $token,
                    'Accept' => 'application/json',
                ]);

            $url = $baseUrl . $path;
            $query = [];
            $jsonBody = null;
            $asMultipart = ! empty($def['multipart']);

            if (! empty($def['query'])) {
                foreach ($def['query'] as $key) {
                    $query[$key] = $key === 'sessionName' ? $sessionName : $request->input($key);
                }
            }

            if (! empty($def['json'])) {
                $jsonBody = [];
                foreach ($def['json'] as $key) {
                    if ($key === 'sessionName') {
                        $jsonBody[$key] = $sessionName;
                        continue;
                    }
                    if ($key === 'participants') {
                        $raw = (string) $request->input('participants', '');
                        $jsonBody[$key] = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $raw))));
                        continue;
                    }
                    $jsonBody[$key] = $request->input($key);
                }
            }

            if ($asMultipart) {
                $multipart = [
                    'sessionName' => $sessionName,
                    'message' => (string) $request->input('message', ''),
                ];
                if ($request->filled('number')) {
                    $multipart['number'] = (string) $request->input('number');
                }
                if ($request->filled('groupId')) {
                    $multipart['groupId'] = (string) $request->input('groupId');
                }

                if ($request->hasFile('file')) {
                    $file = $request->file('file');
                    $http = $http->attach(
                        'file',
                        file_get_contents($file->getRealPath()),
                        $file->getClientOriginalName()
                    );
                } else {
                    return response()->json([
                        'ok' => false,
                        'message' => 'File is required for this action.',
                    ], 422);
                }

                $response = $http->post($url, $multipart);
            } elseif ($method === 'GET') {
                $response = $http->get($url, $query);
            } elseif ($method === 'DELETE') {
                $response = $http->delete($url . ($sessionName !== '' ? '/' . rawurlencode($sessionName) : ''), $query);
            } else {
                $response = $http->withHeaders(['Content-Type' => 'application/json'])
                    ->send($method, $url, ['json' => $jsonBody ?? []]);
            }

            $body = $response->json();
            if ($body === null) {
                $body = $response->body();
            }

            return response()->json([
                'ok' => $response->successful(),
                'http_status' => $response->status(),
                'request' => [
                    'action' => $action,
                    'method' => $method,
                    'url' => $url,
                    'query' => $query,
                    'json' => $jsonBody,
                    'multipart' => $asMultipart,
                ],
                'response' => $body,
            ], $response->successful() ? 200 : 422);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @return array<string, array{method:string,path:string,query?:array,json?:array,multipart?:bool}>
     */
    protected function actionMap(): array
    {
        return [
            'status' => [
                'method' => 'GET',
                'path' => '/Status',
                'query' => ['sessionName'],
            ],
            'status_lowercase' => [
                'method' => 'GET',
                'path' => '/status',
                'query' => ['sessionName'],
            ],
            'health' => [
                'method' => 'GET',
                'path' => '/health',
            ],
            'terminate_session' => [
                'method' => 'POST',
                'path' => '/session/terminate',
                'json' => ['sessionName'],
            ],
            'delete_session' => [
                'method' => 'DELETE',
                'path' => '/session',
            ],
            'send_message' => [
                'method' => 'POST',
                'path' => '/send-message',
                'json' => ['sessionName', 'number', 'message'],
            ],
            'send_file' => [
                'method' => 'POST',
                'path' => '/send-message',
                'multipart' => true,
            ],
            'send_group_message' => [
                'method' => 'POST',
                'path' => '/send-group-message',
                'json' => ['sessionName', 'groupId', 'message'],
            ],
            'send_group_file' => [
                'method' => 'POST',
                'path' => '/send-group-message',
                'multipart' => true,
            ],
            'create_group' => [
                'method' => 'POST',
                'path' => '/group/create',
                'json' => ['sessionName', 'subject', 'participants'],
            ],
            'list_groups' => [
                'method' => 'GET',
                'path' => '/group/list',
                'query' => ['sessionName'],
            ],
            'group_metadata' => [
                'method' => 'GET',
                'path' => '/group/metadata',
                'query' => ['sessionName', 'groupId'],
            ],
            'add_participant' => [
                'method' => 'POST',
                'path' => '/group/participants/add',
                'json' => ['sessionName', 'groupId', 'participants'],
            ],
            'remove_participant' => [
                'method' => 'POST',
                'path' => '/group/participants/remove',
                'json' => ['sessionName', 'groupId', 'participants'],
            ],
            'promote_participant' => [
                'method' => 'POST',
                'path' => '/group/participants/promote',
                'json' => ['sessionName', 'groupId', 'participants'],
            ],
            'demote_participant' => [
                'method' => 'POST',
                'path' => '/group/participants/demote',
                'json' => ['sessionName', 'groupId', 'participants'],
            ],
            'update_group_subject' => [
                'method' => 'POST',
                'path' => '/group/update-subject',
                'json' => ['sessionName', 'groupId', 'subject'],
            ],
            'leave_group' => [
                'method' => 'POST',
                'path' => '/group/leave',
                'json' => ['sessionName', 'groupId'],
            ],
        ];
    }
}
