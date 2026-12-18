<?php

namespace App\Services\EmailJs;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class EmailJsService
{
    public function assertConfigured(): void
    {
        if (trim((string) config('services.emailjs.service_id')) === ''
            || trim((string) config('services.emailjs.zoho_sign_template_id')) === ''
            || trim((string) config('services.emailjs.public_key')) === '') {
            throw new RuntimeException('EmailJS is not configured. Set EMAILJS_SERVICE_ID, EMAILJS_ZOHO_SIGN_TEMPLATE_ID, and EMAILJS_PUBLIC_KEY, then clear the Laravel config cache.');
        }
    }

    public function sendZohoSigningInvitation(array $data): void
    {
        $serviceId = trim((string) config('services.emailjs.service_id'));
        $templateId = trim((string) config('services.emailjs.zoho_sign_template_id'));
        $publicKey = trim((string) config('services.emailjs.public_key'));
        $privateKey = trim((string) config('services.emailjs.private_key'));

        $this->assertConfigured();

        $required = ['to_email', 'to_name', 'signing_url', 'job_name', 'artwork_reference', 'proof_version'];
        foreach ($required as $key) {
            if (!isset($data[$key]) || trim((string) $data[$key]) === '') {
                throw new RuntimeException('EmailJS V5 invitation is missing required variable: ' . $key . '.');
            }
        }

        $toEmail = strtolower(trim((string) $data['to_email']));
        $toName = trim((string) $data['to_name']);
        $signingUrl = trim((string) $data['signing_url']);
        $jobName = trim((string) $data['job_name']);
        $reference = trim((string) $data['artwork_reference']);
        $proofVersion = trim((string) $data['proof_version']);
        if (filter_var($toEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('EmailJS V5 invitation has an invalid recipient email address.');
        }
        if (filter_var($signingUrl, FILTER_VALIDATE_URL) === false
            || strtolower((string) parse_url($signingUrl, PHP_URL_SCHEME)) !== 'https') {
            throw new RuntimeException('EmailJS V5 invitation has an invalid Zoho signing URL.');
        }

        $companyName = trim((string) config('services.emailjs.company_name', 'Print247')) ?: 'Print247';
        $supportEmail = strtolower(trim((string) config('services.emailjs.support_email', '')));
        $expirationDays = max(1, (int) config('zoho_sign.expiration_days', 7));
        $subject = 'Signature required: ' . $reference . ' - ' . $jobName;

        $payload = [
            'service_id' => $serviceId,
            'template_id' => $templateId,
            'user_id' => $publicKey,
            'template_params' => [
                'to_email' => $toEmail,
                'to_name' => $toName,
                'customer_email' => $toEmail,
                'customer_name' => $toName,
                'signing_url' => $signingUrl,
                'zoho_sign_url' => $signingUrl,
                'job_name' => $jobName,
                'artwork_reference' => $reference,
                'proof_version' => $proofVersion,
                'company_name' => $companyName,
                'email_subject' => Str::limit($subject, 180, ''),
                'action_label' => 'Review and Sign Artwork',
                'intro_text' => 'Your final artwork proof is ready for review and signature.',
                'security_notice' => 'Zoho Sign will verify your email address before allowing the document to be signed.',
                'expiration_days' => (string) $expirationDays,
                'sent_at_utc' => now('UTC')->format('M j, Y g:i A') . ' UTC',
                'support_email' => $supportEmail,
                'current_year' => now('UTC')->format('Y'),
            ],
        ];
        if ($privateKey !== '') {
            $payload['accessToken'] = $privateKey;
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        $response = Http::acceptJson()
            ->asJson()
            ->withHeaders(array_filter([
                'Origin' => $appUrl,
                'Referer' => $appUrl !== '' ? $appUrl . '/' : null,
                'User-Agent' => 'Print247-Artwork-Approval-V5/1.0',
            ]))
            ->timeout(20)
            ->post('https://api.emailjs.com/api/v1.0/email/send', $payload);

        if (!$response->successful()) {
            $providerMessage = trim(preg_replace('/\s+/', ' ', strip_tags((string) $response->body())));
            throw new RuntimeException(
                'EmailJS could not deliver the V5 signing invitation (HTTP ' . $response->status() . ')'
                . ($providerMessage !== '' ? ': ' . Str::limit($providerMessage, 300, '') : '.')
            );
        }
    }
}
