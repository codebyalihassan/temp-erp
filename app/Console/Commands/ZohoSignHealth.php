<?php

namespace App\Console\Commands;

use App\Models\ArtworkSignatureAgreement;
use App\Models\ZohoSignWebhookEvent;
use App\Services\ZohoSign\ZohoSignOAuthService;
use App\Services\ZohoSign\V6ProofAgreementDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ZohoSignHealth extends Command
{
    protected $signature = 'zoho-sign:health';
    protected $description = 'Check Zoho Sign configuration, OAuth connection, and pending work';

    public function handle(ZohoSignOAuthService $oauth)
    {
        $checks = [
            'enabled' => (bool) config('zoho_sign.enabled'),
            'client_credentials' => (bool) (config('zoho_sign.client_id') && config('zoho_sign.client_secret') && config('zoho_sign.redirect_uri')),
            'webhook_secret' => (bool) config('zoho_sign.webhook_secret'),
            'oauth_connected' => $oauth->isConnected(),
            'v6_layout' => V6ProofAgreementDocument::LAYOUT_VERSION,
            'v6_webhook_url' => url('/api/zoho-sign/webhook'),
            'queue_connection' => (string) config('zoho_sign.queue_connection'),
            'lifecycle_schema' => Schema::hasColumn('artwork_signature_agreements', 'completed_at')
                && Schema::hasColumn('artwork_signature_agreements', 'last_webhook_at'),
            'pending_agreements' => ArtworkSignatureAgreement::whereIn('status', [ArtworkSignatureAgreement::CREATING, ArtworkSignatureAgreement::OUT_FOR_SIGNATURE])->count(),
            'failed_webhooks' => ZohoSignWebhookEvent::whereNotNull('failed_at')->whereNull('processed_at')->count(),
        ];

        foreach ($checks as $name => $value) {
            $this->line($name . ': ' . (is_bool($value) ? ($value ? 'yes' : 'no') : $value));
        }

        return $checks['enabled'] && (
            !$checks['client_credentials']
            || !$checks['webhook_secret']
            || !$checks['oauth_connected']
            || !$checks['lifecycle_schema']
        ) ? 1 : 0;
    }
}
