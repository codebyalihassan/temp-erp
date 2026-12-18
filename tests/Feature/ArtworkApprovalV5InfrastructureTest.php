<?php

namespace Tests\Feature;

use App\Services\EmailJs\EmailJsService;
use App\Services\ZohoSign\V4ProofAgreementDocument;
use App\Services\ZohoSign\V5ProofAgreementDocument;
use App\Services\ZohoSign\ArtworkSignatureService;
use App\Http\Controllers\ArtworkProofV5Controller;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ArtworkApprovalV5InfrastructureTest extends TestCase
{
    public function test_v5_secure_and_admin_routes_are_registered(): void
    {
        $routes = app('router')->getRoutes();
        $secure = $routes->getByName('pdf.approval.v5.secure');
        $admin = $routes->getByName('admin.pdfs.approve-v5');

        $this->assertNotNull($secure);
        $this->assertSame('approve-pdf-v5/{serial}', $secure->uri());
        $this->assertContains('signed', $secure->middleware());
        $this->assertNotNull($admin);
        $this->assertSame('admin/pdfs/{id}/approve-v5', $admin->uri());
    }

    public function test_v5_has_distinct_identity_while_reusing_locked_v4_renderer(): void
    {
        $this->assertTrue(is_subclass_of(V5ProofAgreementDocument::class, V4ProofAgreementDocument::class));
        $this->assertNotSame(V4ProofAgreementDocument::LAYOUT_VERSION, V5ProofAgreementDocument::LAYOUT_VERSION);
        $this->assertInstanceOf(ArtworkProofV5Controller::class, app(ArtworkProofV5Controller::class));

        $method = new \ReflectionMethod(ArtworkSignatureService::class, 'approvalStatusTarget');
        $method->setAccessible(true);
        $service = app(ArtworkSignatureService::class);
        $this->assertSame(2, $method->invoke($service, V5ProofAgreementDocument::LAYOUT_VERSION));
        $this->assertSame(1, $method->invoke($service, V4ProofAgreementDocument::LAYOUT_VERSION));

        $controller = app(ArtworkProofV5Controller::class);
        $failureMethod = new \ReflectionMethod(ArtworkProofV5Controller::class, 'safeFailureMessage');
        $failureMethod->setAccessible(true);
        $failure = $failureMethod->invoke($controller, new \TypeError('Example runtime type failure'), 'EmailJS invitation delivery');
        $this->assertStringContainsString('EmailJS invitation delivery failed (TypeError)', $failure);
        $this->assertStringContainsString('Example runtime type failure', $failure);
    }

    public function test_emailjs_invitation_stays_server_side_and_contains_signing_link(): void
    {
        config([
            'services.emailjs.service_id' => 'service_test',
            'services.emailjs.zoho_sign_template_id' => 'template_test',
            'services.emailjs.public_key' => 'public_test',
            'services.emailjs.private_key' => 'private_test',
            'services.emailjs.company_name' => 'Print247 Test',
            'services.emailjs.support_email' => 'support@example.com',
            'zoho_sign.expiration_days' => 7,
        ]);
        Http::fake(['api.emailjs.com/*' => Http::response('OK', 200)]);

        app(EmailJsService::class)->sendZohoSigningInvitation([
            'to_email' => 'customer@example.com',
            'to_name' => 'Test Customer',
            'signing_url' => 'https://sign.zoho.com/secure-test-link',
            'job_name' => 'Test Job',
            'artwork_reference' => 'TEST-123',
            'proof_version' => 'V5',
        ]);

        Http::assertSent(function ($request) {
            $payload = $request->data();

            $requiredVariables = [
                'to_email', 'to_name', 'customer_email', 'customer_name',
                'signing_url', 'zoho_sign_url', 'job_name', 'artwork_reference',
                'proof_version', 'company_name', 'email_subject', 'action_label',
                'intro_text', 'security_notice', 'expiration_days', 'sent_at_utc',
                'support_email', 'current_year',
            ];

            return $request->url() === 'https://api.emailjs.com/api/v1.0/email/send'
                && $payload['service_id'] === 'service_test'
                && $payload['accessToken'] === 'private_test'
                && data_get($payload, 'template_params.to_email') === 'customer@example.com'
                && data_get($payload, 'template_params.signing_url') === 'https://sign.zoho.com/secure-test-link'
                && data_get($payload, 'template_params.company_name') === 'Print247 Test'
                && data_get($payload, 'template_params.support_email') === 'support@example.com'
                && data_get($payload, 'template_params.expiration_days') === '7'
                && empty(array_diff($requiredVariables, array_keys($payload['template_params'])));
        });
    }
}
