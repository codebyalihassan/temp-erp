<?php

namespace Tests\Feature;

use App\Jobs\ProcessZohoSignWebhook;
use App\Models\IntegrationOAuthAccount;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class ZohoSignWebhookTest extends TestCase
{
    use DatabaseTransactions;

    public function test_webhook_requires_a_valid_hmac_and_deduplicates_delivery(): void
    {
        Queue::fake();
        config([
            'zoho_sign.webhook_secret' => 'test-webhook-secret',
            'zoho_sign.queue_connection' => 'sync',
            'zoho_sign.queue' => 'zoho-sign',
        ]);

        $requestId = 'TEST-' . Str::uuid();
        $body = json_encode([
            'requests' => ['request_id' => $requestId],
            'notifications' => ['operation_type' => 'RequestCompleted'],
        ]);

        $this->call('POST', '/api/zoho-sign/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_ZS_WEBHOOK_SIGNATURE' => 'invalid',
        ], $body)->assertUnauthorized();

        $signature = base64_encode(hash_hmac('sha256', $body, 'test-webhook-secret', true));
        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_ZS_WEBHOOK_SIGNATURE' => $signature,
        ];

        $this->call('POST', '/api/zoho-sign/webhook', [], [], [], $server, $body)->assertStatus(202);
        $this->call('POST', '/api/zoho-sign/webhook', [], [], [], $server, $body)->assertStatus(202);

        $this->assertSame(1, DB::table('zoho_sign_webhook_events')->where('provider_request_id', $requestId)->count());
        $this->assertSame('completed', DB::table('zoho_sign_webhook_events')->where('provider_request_id', $requestId)->value('event_type'));
        Queue::assertPushed(ProcessZohoSignWebhook::class, 1);
    }

    public function test_webhook_parses_nested_json_strings_and_recipient_signed(): void
    {
        Queue::fake();
        config([
            'zoho_sign.webhook_secret' => 'test-webhook-secret',
            'zoho_sign.queue_connection' => 'sync',
            'zoho_sign.queue' => 'zoho-sign',
        ]);

        $requestId = 'REQ-' . Str::uuid();
        $body = json_encode([
            'requests' => json_encode(['request_id' => $requestId, 'request_status' => 'inprogress']),
            'notifications' => json_encode(['operation_type' => 'RecipientSigned', 'request_id' => $requestId]),
        ]);
        $signature = base64_encode(hash_hmac('sha256', $body, 'test-webhook-secret', true));

        $this->call('POST', '/api/zoho-sign/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_ZS_WEBHOOK_SIGNATURE' => $signature,
        ], $body)->assertStatus(202);

        $row = DB::table('zoho_sign_webhook_events')->where('provider_request_id', $requestId)->first();
        $this->assertNotNull($row);
        $this->assertSame('signed', $row->event_type);
    }

    public function test_oauth_tokens_are_encrypted_at_rest(): void
    {
        $account = IntegrationOAuthAccount::create([
            'provider' => 'zoho_sign_test_' . Str::random(8),
            'access_token' => 'plain-access-token',
            'refresh_token' => 'plain-refresh-token',
            'access_token_expires_at' => now()->addHour(),
        ]);

        $stored = DB::table('integration_oauth_accounts')->where('id', $account->id)->first();
        $this->assertNotSame('plain-access-token', $stored->access_token);
        $this->assertNotSame('plain-refresh-token', $stored->refresh_token);
        $this->assertSame('plain-access-token', $account->fresh()->access_token);
    }
}
