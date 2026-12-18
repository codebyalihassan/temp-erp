<?php

namespace Tests\Feature;

use App\Http\Controllers\ArtworkProofV6Controller;
use App\Models\ArtworkSignatureAgreement;
use App\Pdf;
use App\Services\ZohoSign\ArtworkSignatureService;
use App\Services\ZohoSign\V4ProofAgreementDocument;
use App\Services\ZohoSign\V5ProofAgreementDocument;
use App\Services\ZohoSign\V6ProofAgreementDocument;
use App\Services\ZohoSign\ZohoSignClient;
use App\Services\ZohoSign\ZohoSignOAuthService;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class ArtworkApprovalV6InfrastructureTest extends TestCase
{
    public function test_v6_routes_and_layout_are_registered_without_replacing_v5_routes(): void
    {
        $routes = app('router')->getRoutes();

        $this->assertSame('approve-pdf-v6/{serial}', $routes->getByName('pdf.approval.v6.secure')->uri());
        $this->assertContains('signed', $routes->getByName('pdf.approval.v6.secure')->middleware());
        $this->assertSame('admin/pdfs/{id}/approve-v6', $routes->getByName('admin.pdfs.approve-v6')->uri());
        $this->assertNotNull($routes->getByName('pdf.approval.v5.secure'));
        $this->assertNotNull($routes->getByName('api.zoho-sign.webhook'));
        $this->assertTrue(is_subclass_of(V6ProofAgreementDocument::class, V4ProofAgreementDocument::class));
        $this->assertNotSame(V5ProofAgreementDocument::LAYOUT_VERSION, V6ProofAgreementDocument::LAYOUT_VERSION);
        $this->assertInstanceOf(ArtworkProofV6Controller::class, app(ArtworkProofV6Controller::class));
    }

    public function test_v6_uses_completion_only_and_keeps_the_v5_legacy_rule(): void
    {
        $service = app(ArtworkSignatureService::class);
        $method = new \ReflectionMethod($service, 'completionStatusesFor');
        $method->setAccessible(true);

        $v6 = new ArtworkSignatureAgreement([
            'spec_snapshot' => ['document_layout' => V6ProofAgreementDocument::LAYOUT_VERSION],
        ]);
        $v5 = new ArtworkSignatureAgreement([
            'spec_snapshot' => ['document_layout' => V5ProofAgreementDocument::LAYOUT_VERSION],
        ]);

        $this->assertSame(['completed'], $method->invoke($service, $v6));
        $this->assertSame(['completed', 'signed'], $method->invoke($service, $v5));
    }

    public function test_v6_create_request_uses_native_zoho_email_instead_of_an_embed_link(): void
    {
        config([
            'zoho_sign.api_url' => 'https://sign.zoho.test/api/v1',
            'zoho_sign.testing' => true,
            'zoho_sign.expiration_days' => 7,
            'zoho_sign.reminder_period' => 2,
        ]);

        $oauth = Mockery::mock(ZohoSignOAuthService::class);
        $oauth->shouldReceive('accessToken')->once()->withNoArgs()->andReturn('test-token');
        $client = new ZohoSignClient($oauth);

        $agreement = new ArtworkSignatureAgreement([
            'spec_snapshot' => [
                'document_layout' => V6ProofAgreementDocument::LAYOUT_VERSION,
                'order_reference' => 'ORDER-123',
            ],
            'proof_version' => 3,
            'signer_name' => 'Customer Name',
            'signer_email' => 'customer@example.com',
            'public_id' => str_repeat('a', 64),
        ]);
        $pdf = new Pdf();
        $pdf->serial = 'ART-123';
        $pdf->name = 'Friendly Coffee "Label" — Premium <V2>';
        $agreement->setRelation('pdf', $pdf);

        Http::fake([
            'sign.zoho.test/*' => Http::response(['code' => 0, 'requests' => []], 200),
        ]);

        $client->createRequest($agreement, '%PDF-source', '%PDF-certificate');

        Http::assertSent(function ($request) {
            $body = $request->body();

            return strpos($body, '"action_type":"SIGN"') !== false
                && strpos($body, '"recipient_email":"customer@example.com"') !== false
                && strpos($body, '"is_embedded"') === false
                && strpos($body, 'Artwork Approval - Friendly Coffee Label - Premium V2 - Order ORDER-123') !== false
                && strpos($body, 'Click the Zoho Sign button in this email') !== false
                && strpos($body, '"email_reminders":true') !== false
                && strpos($body, '"reminder_period":2') !== false
                && strpos($body, '"description"') === false
                && strpos($body, 'Friendly Coffee \"Label\"') === false;
        });
    }
}
