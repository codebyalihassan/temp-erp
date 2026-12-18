<?php

use App\Models\ArtworkSignatureAgreement;
use App\Models\IntegrationOAuthAccount;
use App\Http\Controllers\API\ZohoSignWebhookController;
use App\Http\Controllers\ArtworkProofV3Controller;
use App\Http\Controllers\ArtworkProofV4Controller;
use App\Http\Middleware\SecureTabLink;
use App\Jobs\ProcessZohoSignWebhook;
use App\Jobs\RecallSupersededZohoRequest;
use App\Pdf;
use App\Services\ZohoSign\ArtworkSignatureService;
use App\Services\ZohoSign\ZohoSignClient;
use App\Traits\GenerateEncodedToken;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$staleMode = in_array('--stale', $argv ?? [], true);
$legacyLayoutMode = in_array('--legacy-layout', $argv ?? [], true);
$v4Mode = in_array('--v4', $argv ?? [], true);
$phpOnlyMode = $v4Mode && in_array('--php-only', $argv ?? [], true);
if (in_array('--no-sandbox', $argv ?? [], true)) {
    config(['zoho_sign.v3_pdf.no_sandbox' => true, 'zoho_sign.v4_pdf.no_sandbox' => true]);
}
if ($v4Mode && in_array('--without-pdftoppm', $argv ?? [], true)) {
    config(['zoho_sign.v4_pdf.pdftoppm_binary' => '/missing-v4-pdftoppm']);
}
if ($phpOnlyMode) {
    config([
        'zoho_sign.v4_pdf.pdftoppm_binary' => '/missing-v4-pdftoppm',
        'zoho_sign.v4_pdf.pdftocairo_binary' => '/missing-v4-pdftocairo',
        'zoho_sign.v4_pdf.ghostscript_binary' => '/missing-v4-gs',
        'zoho_sign.v4_pdf.chrome_binary' => '/missing-v4-chromium',
        'zoho_sign.v4_pdf.separate_artwork' => false,
        'zoho_sign.v4_pdf.force_raster' => true,
    ]);
}

$assert = function ($condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

DB::beginTransaction();
Storage::fake('local');

try {
    $customer = DB::table('customers')
        ->whereNotNull('email')
        ->where('email', 'like', '%@%')
        ->where(function ($query) {
            $query->whereNotNull('name')->orWhereNotNull('company_name');
        })
        ->first();
    $assert((bool) $customer, 'A customer with a valid email is required for the smoke test.');

    config([
        'zoho_sign.enabled' => true,
        'zoho_sign.testing' => true,
        'zoho_sign.client_id' => 'smoke-client',
        'zoho_sign.client_secret' => 'smoke-secret',
        'zoho_sign.redirect_uri' => 'https://erp.print247.us/admin/integrations/zoho-sign/callback',
        'zoho_sign.post_sign_host' => 'https://approve.print247.us',
        'zoho_sign.source_allowed_hosts' => ['example.com'],
        'zoho_sign.webhook_secret' => 'smoke-webhook-secret',
    ]);
    $providerRequestId = 'REQ-SMOKE-' . strtoupper(bin2hex(random_bytes(6)));

    Queue::fake();
    $webhookBody = json_encode([
        'requests' => ['request_id' => $providerRequestId],
        'notifications' => ['operation_type' => 'RequestCompleted'],
    ]);
    $webhookSignature = base64_encode(hash_hmac('sha256', $webhookBody, config('zoho_sign.webhook_secret'), true));
    $webhookRequest = Request::create('/api/zoho-sign/webhook', 'POST', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_ZS_WEBHOOK_SIGNATURE' => $webhookSignature,
    ], $webhookBody);
    $webhookController = app(ZohoSignWebhookController::class);
    $badWebhookRequest = Request::create('/api/zoho-sign/webhook', 'POST', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_ZS_WEBHOOK_SIGNATURE' => 'invalid-signature',
    ], $webhookBody);
    $assert($webhookController($badWebhookRequest)->getStatusCode() === 401, 'Invalid webhook signature was not rejected.');
    $assert($webhookController($webhookRequest)->getStatusCode() === 202, 'Valid webhook was not accepted.');
    $assert($webhookController($webhookRequest)->getStatusCode() === 202, 'Duplicate webhook was not acknowledged.');
    $assert(DB::table('zoho_sign_webhook_events')->where('provider_request_id', $providerRequestId)->count() === 1, 'Duplicate webhook created more than one event.');
    $assert(Queue::pushed(ProcessZohoSignWebhook::class)->count() === 1, 'Duplicate webhook dispatched more than one job.');

    IntegrationOAuthAccount::updateOrCreate(['provider' => 'zoho_sign'], [
        'access_token' => 'smoke-access-token',
        'refresh_token' => 'smoke-refresh-token',
        'access_token_expires_at' => now()->addHour(),
    ]);
    $storedToken = DB::table('integration_oauth_accounts')->where('provider', 'zoho_sign')->value('access_token');
    $assert($storedToken !== 'smoke-access-token' && $storedToken !== null, 'OAuth access token was not encrypted at rest.');

    $serial = 'ZOHO-SMOKE-' . strtoupper(bin2hex(random_bytes(8)));
    $sourceUrl = 'https://example.com/print247-smoke-artwork.pdf';
    $pdfId = DB::table('pdfs')->insertGetId([
        'serial' => $serial,
        'name' => 'Zoho Sign Smoke Proof',
        'file' => $sourceUrl,
        'status' => 0,
        'sale_rep_approvel' => 1,
        'ap_status' => 0,
        'customer_id' => $customer->id,
        'user_id' => DB::table('users')->value('id') ?: 1,
        'file_versions' => 1,
        'size' => '6 x 8 in',
        'style' => 'Smoke Test',
        'quantity' => '1000',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $sourcePdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML('<h1>Print247 smoke artwork</h1>')->output();
    $signedPdf = "%PDF-1.4\n% Signed smoke package\n";
    $certificatePdf = "%PDF-1.4\n% Completion certificate\n";
    $signerEmail = strtolower(trim((string) $customer->email));
    $postSignHost = (string) config('zoho_sign.post_sign_host');

    Http::fake(function (ClientRequest $request) use ($assert, $sourceUrl, $sourcePdf, $signedPdf, $certificatePdf, $signerEmail, $providerRequestId, $postSignHost, $v4Mode, $phpOnlyMode) {
        $url = $request->url();
        // Simulate a legacy envelope's late completion separately from the replacement.
        if (strpos($url, '/requests/' . $providerRequestId . '-LEGACY') !== false) {
            $providerRequestId .= '-LEGACY';
        }
        if ($url === $sourceUrl) {
            return Http::response($sourcePdf, 200, ['Content-Type' => 'application/pdf']);
        }
        if ($request->method() === 'POST' && strpos($url, '/requests/' . $providerRequestId . '/submit') !== false) {
            if ($v4Mode) {
                $dataPart = collect($request->data())->firstWhere('name', 'data');
                $submitPayload = json_decode((string) ($dataPart['contents'] ?? ''), true);
                $fields = data_get($submitPayload, 'requests.actions.0.fields', []);
                $assert(count($fields) === 2, 'V4 signature fields were not submitted.');
                $assert(collect($fields)->every(function ($field) {
                    return ($field['document_id'] ?? null) === 'DOC-SPEC';
                }), 'V4 signature was not placed on the combined artwork proof document.');
            }
            return Http::response(['code' => 0, 'status' => 'success', 'requests' => ['request_id' => $providerRequestId, 'request_status' => 'inprogress']], 200);
        }
        if ($request->method() === 'POST' && strpos($url, '/requests/' . $providerRequestId . '/recall') !== false) {
            return Http::response(['code' => 0, 'status' => 'success', 'message' => 'Document has been recalled'], 200);
        }
        if ($request->method() === 'POST' && strpos($url, '/embedtoken') !== false) {
            $assert(strpos($url, '-LEGACY/') === false, 'Continue Signing reopened the old layout.');
            $hostPart = collect($request->data())->firstWhere('name', 'host');
            $assert($request->isMultipart(), 'The embedded-signing host was not sent as multipart form data.');
            $assert(($hostPart['contents'] ?? null) === $postSignHost, 'The embedded-signing host was missing or incorrect.');
            $assert(strpos($url, 'testing=') === false, 'The testing parameter leaked into the embed-token URL.');

            return Http::response(['code' => 0, 'status' => 'success', 'sign_url' => 'https://sign.zoho.com/sign/smoke'], 200);
        }
        if ($request->method() === 'POST' && preg_match('#/requests(?:\?|$)#', $url)) {
            $testingPart = collect($request->data())->firstWhere('name', 'testing');
            $assert(($testingPart['contents'] ?? null) === 'true', 'Zoho testing mode was not sent with request creation.');
            $dataPart = collect($request->data())->firstWhere('name', 'data');
            $payload = json_decode((string) ($dataPart['contents'] ?? ''), true);
            $action = data_get($payload, 'requests.actions.0');
            if ($v4Mode) {
                $assert(!array_key_exists('verify_recipient', $action), 'V4 still sent verify_recipient to Zoho.');
                $assert(!isset($action['verification_type']), 'V4 still requested an email verification step.');
            } else {
                $assert(($action['verify_recipient'] ?? null) === true, 'V3 recipient verification changed.');
                $assert(($action['verification_type'] ?? null) === 'EMAIL', 'V3 email verification changed.');
            }
            if ($v4Mode) {
                $artworkPart = collect($request->data())->first(function ($part) {
                    return ($part['name'] ?? null) === 'file' && ($part['filename'] ?? null) === 'artwork-proof-v4-specification.pdf';
                });
                $assert((bool) $artworkPart, 'V4 did not upload the V4 PDF filename to Zoho.');
                $originalArtworkPart = collect($request->data())->first(function ($part) {
                    return ($part['name'] ?? null) === 'file' && ($part['filename'] ?? null) === 'original-artwork-proof.pdf';
                });
                $assert(!$originalArtworkPart, 'V4 unexpectedly split the artwork into a second Zoho document.');
                $assert(strpos((string) data_get($payload, 'requests.redirect_pages.sign_success'), '/pdf/approve-v4/') !== false,
                    'Zoho success did not return to the V4 route.');
            }

            return Http::response([
                'code' => 0,
                'status' => 'success',
                'requests' => [
                    'request_id' => $providerRequestId,
                    'request_status' => 'draft',
                    'actions' => [['action_id' => 'ACT-SMOKE']],
                    'document_ids' => [
                        ['document_id' => 'DOC-SPEC'],
                        ['document_id' => 'DOC-CERT'],
                    ],
                ],
            ], 200);
        }
        if ($request->method() === 'GET' && strpos($url, '/requests/' . $providerRequestId . '/completioncertificate') !== false) {
            return Http::response($certificatePdf, 200, ['Content-Type' => 'application/pdf']);
        }
        if ($request->method() === 'GET' && strpos($url, '/requests/' . $providerRequestId . '/pdf') !== false) {
            return Http::response($signedPdf, 200, ['Content-Type' => 'application/pdf']);
        }
        if ($request->method() === 'GET' && strpos($url, '/requests/' . $providerRequestId) !== false) {
            return Http::response([
                'code' => 0,
                'status' => 'success',
                'requests' => [
                    'request_id' => $providerRequestId,
                    'request_status' => 'completed',
                    'actions' => [['action_id' => 'ACT-SMOKE', 'recipient_email' => $signerEmail]],
                ],
            ], 200);
        }

        return Http::response(['code' => 9999, 'message' => 'Unexpected smoke request: ' . $url], 500);
    });

    $service = app(ArtworkSignatureService::class);
    $readyPdf = Pdf::withoutGlobalScopes()->findOrFail($pdfId);
    $legacyAgreement = null;
    if ($legacyLayoutMode) {
        $snapshotMethod = new ReflectionMethod($service, 'snapshot');
        $snapshotMethod->setAccessible(true);
        $snapshot = $snapshotMethod->invoke($service, $readyPdf);
        unset($snapshot['document_layout']);
        $hashMethod = new ReflectionMethod($service, 'hashSnapshot');
        $hashMethod->setAccessible(true);
        $snapshotHash = $hashMethod->invoke($service, $snapshot);
        $sourceHash = hash('sha256', $sourcePdf);
        $legacyKey = hash('sha256', implode('|', [$pdfId, 1, $sourceUrl, $sourceHash, $snapshotHash, 'zoho_sign']));
        $prepareMethod = new ReflectionMethod($service, 'prepareAgreement');
        $prepareMethod->setAccessible(true);
        $legacyAgreement = $prepareMethod->invoke(
            $service, $readyPdf, 1, $sourceUrl, $sourceHash, $snapshot,
            $snapshotHash, $legacyKey, $service->signerFor($readyPdf),
            Request::create('/legacy-fixture', 'POST')
        );
        $legacyAgreement->update([
            'status' => ArtworkSignatureAgreement::OUT_FOR_SIGNATURE,
            'provider_request_id' => $providerRequestId . '-LEGACY',
            'provider_action_id' => 'ACT-SMOKE',
        ]);
        Storage::disk('local')->put($legacyAgreement->source_path, $sourcePdf);
    }
    $assert($service->isReadyForApproval($readyPdf), 'The V3 artwork-ready state was not recognized.');
    foreach ([
        ['status' => 1, 'sale_rep_approvel' => 1, 'file' => $sourceUrl],
        ['status' => 0, 'sale_rep_approvel' => 0, 'file' => $sourceUrl],
        ['status' => 0, 'sale_rep_approvel' => 1, 'file' => null],
    ] as $notReadyAttributes) {
        $notReadyPdf = clone $readyPdf;
        $notReadyPdf->forceFill($notReadyAttributes);
        $assert(!$service->isReadyForApproval($notReadyPdf), 'An invalid V3 artwork-ready state was accepted.');
    }

    $versionPath = $v4Mode ? 'v4' : 'v3';
    $controller = $v4Mode ? app(ArtworkProofV4Controller::class) : app(ArtworkProofV3Controller::class);
    $request = Request::create('/pdf/approve-' . $versionPath . '/' . $serial . '/approve', 'POST', [
        'acknowledgement' => '1',
        'color_acknowledgement' => '1',
    ], [], [], ['REMOTE_ADDR' => '203.0.113.10', 'HTTP_USER_AGENT' => 'Print247 smoke test']);

    $session = app('session.store');
    $session->forget('artwork_proof_access.' . hash('sha256', $serial));
    $request->setLaravelSession($session);
    $unauthorizedResponse = $controller->approveArtwork($request, $serial);
    $assert($unauthorizedResponse->getStatusCode() === 403, 'An unverified public proof link could start signing.');

    $tokenIssuer = new class {
        use GenerateEncodedToken;

        public function issue(string $serial): string
        {
            return $this->generateToken($serial);
        }
    };
    $secureRequest = Request::create('/approve-pdf-' . $versionPath . '/' . $serial, 'GET', [
        'token' => $tokenIssuer->issue($serial),
    ]);
    $secureRequest->setLaravelSession($session);
    app(SecureTabLink::class)->handle($secureRequest, function () {
        return response('ok');
    });
    $assert(
        (int) $session->get('artwork_proof_access.' . hash('sha256', $serial), 0) >= time(),
        'The secure proof link did not grant a short-lived approval session.'
    );
    $authorizedResponse = $controller->approveArtwork($request, $serial);
    $authorizedPayload = $authorizedResponse->getData(true);
    $assert($authorizedResponse->getStatusCode() === 200, 'A verified proof session could not start signing.');
    $assert(($authorizedPayload['redirect_url'] ?? null) === 'https://sign.zoho.com/sign/smoke', 'Embedded signing URL was not returned.');
    $started = [
        'sign_url' => $authorizedPayload['redirect_url'],
        'agreement' => ArtworkSignatureAgreement::where('public_id', $authorizedPayload['agreement_id'])->firstOrFail(),
    ];
    $assert($started['agreement']->status === ArtworkSignatureAgreement::OUT_FOR_SIGNATURE, 'Agreement was not submitted.');

    $duplicate = $service->start(Pdf::withoutGlobalScopes()->findOrFail($pdfId), $request,
        $v4Mode ? \App\Services\ZohoSign\V4ProofAgreementDocument::LAYOUT_VERSION : \App\Services\ZohoSign\V3ProofAgreementDocument::LAYOUT_VERSION);
    $assert($duplicate['agreement']->id === $started['agreement']->id, 'Duplicate approval click created another agreement.');

    if ($legacyLayoutMode) {
        $assert($started['agreement']->id !== $legacyAgreement->id, 'Old layout was reused.');
        $assert(data_get($started['agreement']->spec_snapshot, 'document_layout') === \App\Services\ZohoSign\V3ProofAgreementDocument::LAYOUT_VERSION, 'New layout version was not recorded.');
        $assert($legacyAgreement->fresh()->status === ArtworkSignatureAgreement::SUPERSEDED, 'Legacy envelope was not superseded.');
        $assert(Storage::disk('local')->get($legacyAgreement->source_path) === $sourcePdf, 'Legacy PDF was overwritten.');
        $assert(Queue::pushed(RecallSupersededZohoRequest::class)->count() === 1, 'Legacy recall was not queued exactly once.');
        (new RecallSupersededZohoRequest($legacyAgreement->id))->handle(app(ZohoSignClient::class));
        $assert($legacyAgreement->fresh()->provider_status === 'recalled', 'Legacy request was not recalled.');
        $lateLegacy = $service->sync($legacyAgreement->fresh());
        $assert($lateLegacy->status === ArtworkSignatureAgreement::SIGNED_SUPERSEDED, 'Late legacy signature was not quarantined.');
        $assert((int) DB::table('pdfs')->where('id', $pdfId)->value('ap_status') === 0, 'Legacy signature approved the replacement proof.');
        $assert($lateLegacy->approval_log_id === null, 'Legacy signature wrote an approval log.');
        echo "Legacy layout replaced; duplicate click reused replacement; late legacy signature blocked.\n";
    }

    if ($staleMode) {
        DB::table('pdfs')->where('id', $pdfId)->update(['file_versions' => 2, 'updated_at' => now()]);
        $service->supersedeActiveForPdf($pdfId);
        $assert($started['agreement']->fresh()->status === ArtworkSignatureAgreement::SUPERSEDED, 'Stale request was not superseded locally.');
        $assert(Queue::pushed(RecallSupersededZohoRequest::class)->count() === 1, 'Superseded Zoho request was not queued for recall.');
        (new RecallSupersededZohoRequest($started['agreement']->id))->handle(app(ZohoSignClient::class));
        $assert($started['agreement']->fresh()->provider_status === 'recalled', 'Superseded Zoho request was not recalled.');
    }

    $completed = $service->sync($started['agreement']->fresh());
    if ($staleMode) {
        $assert($completed->status === ArtworkSignatureAgreement::SIGNED_SUPERSEDED, 'A stale signature was not quarantined.');
        $assert((int) DB::table('pdfs')->where('id', $pdfId)->value('ap_status') === 0, 'A stale signature incorrectly approved the current artwork.');
        $assert($completed->approval_log_id === null, 'A stale signature incorrectly created an approval log.');
    } else {
        $assert($completed->status === ArtworkSignatureAgreement::SIGNED, 'Completed request was not finalized.');
        $assert((int) DB::table('pdfs')->where('id', $pdfId)->value('ap_status') === 1, 'Current artwork was not approved.');
        $assert(DB::table('logs_pdfs')->where('id', $completed->approval_log_id)->where('status', 'approve')->exists(), 'Approval audit log was not created.');
    }
    $assert(
        $completed->signed_document_path && Storage::disk('local')->exists($completed->signed_document_path),
        'Signed package was not stored privately (status=' . $completed->status
            . ', path=' . ($completed->signed_document_path ?: 'null') . ').'
    );
    $assert(
        $completed->completion_certificate_path && Storage::disk('local')->exists($completed->completion_certificate_path),
        'Completion certificate was not stored privately (status=' . $completed->status
            . ', path=' . ($completed->completion_certificate_path ?: 'null') . ').'
    );

    echo $staleMode ? "Zoho Sign stale-proof smoke test passed.\n" : "Zoho Sign smoke test passed.\n";
} finally {
    DB::rollBack();
}
