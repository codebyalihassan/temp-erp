<?php

namespace App\Services\ZohoSign;

use App\Models\ArtworkSignatureAgreement;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class ZohoSignClient
{
    private ZohoSignOAuthService $oauth;

    public function __construct(ZohoSignOAuthService $oauth)
    {
        $this->oauth = $oauth;
    }

    public function createRequest(ArtworkSignatureAgreement $agreement, string $sourcePdf, string $certificatePdf, ?string $artworkPdf = null): array
    {
        $orderReference = $this->sanitizeZohoText(
            (string) (data_get($agreement->spec_snapshot, 'order_reference') ?: $agreement->pdf->serial),
            60
        );
        $orderReference = $orderReference !== '' ? $orderReference : 'Order';
        $proofNumber = $this->sanitizeZohoText(
            (string) (data_get($agreement->spec_snapshot, 'proof_number') ?: $agreement->proof_version),
            40
        );
        $jobName = $this->sanitizeZohoText((string) $agreement->pdf->name, 80);
        $jobName = $jobName !== '' ? $jobName : 'Artwork Proof';
        $requestName = $this->sanitizeZohoText(
            'Artwork Approval - ' . $jobName . ' - Order ' . $orderReference,
            120
        );
        $customerNote = $this->sanitizeZohoText(
            'Please review the artwork for ' . $jobName . ' carefully. Click the Zoho Sign button in this email and sign the document to confirm customer approval. Proof '
            . ($proofNumber !== '' ? $proofNumber : '1')
            . ', version V' . (int) $agreement->proof_version . '.',
            500
        );
        $signerName = $this->sanitizeZohoText((string) $agreement->signer_name, 100);
        $signerAction = [
            'recipient_name' => $signerName !== '' ? $signerName : 'Customer',
            'recipient_email' => strtolower(trim((string) $agreement->signer_email)),
            'action_type' => 'SIGN',
            'signing_order' => 0,
        ];
        if (!$this->isV6($agreement)) {
            $signerAction['is_embedded'] = true;
        }
        if (config('zoho_sign.require_otp')) {
            $signerAction['verify_recipient'] = true;
            $signerAction['verification_type'] = strtoupper(trim((string) config('zoho_sign.verification_type', 'EMAIL'))) ?: 'EMAIL';
        }
        $payload = [
            'requests' => [
                'request_name' => $requestName !== '' ? $requestName : 'Artwork Approval',
                'notes' => $customerNote,
                'expiration_days' => max(1, (int) config('zoho_sign.expiration_days', 7)),
                'is_sequential' => true,
                'email_reminders' => true,
                'reminder_period' => max(1, (int) config('zoho_sign.reminder_period', 2)),
                'actions' => [$signerAction],
                'redirect_pages' => [
                    'sign_success' => $this->returnUrl($agreement),
                    'sign_completed' => $this->returnUrl($agreement),
                    'sign_declined' => $this->returnUrl($agreement),
                    'sign_later' => $this->returnUrl($agreement),
                ],
            ],
        ];

        $form = ['data' => json_encode($payload)];
        // Only live requests omit Zoho's "Document ID" / "For demo purpose only" headers.
        // Zoho trial plans still stamp those headers until the trial is cancelled or upgraded.
        if ($this->isTestingModeEnabled()) {
            $form['testing'] = 'true';
        }

        $response = $this->authenticated(function ($token) use ($form, $sourcePdf, $certificatePdf, $artworkPdf, $agreement) {
            $request = Http::withHeaders($this->headers($token))
                ->timeout(60)
                ->attach('file', $sourcePdf, $this->proofFilename($agreement));
            if ($artworkPdf !== null) {
                $request->attach('file', $artworkPdf, 'original-artwork-proof.pdf');
            }

            return $request->attach('file', $certificatePdf, 'approval-certificate.pdf')
                ->post($this->url('/requests'), $form);
        });

        return $this->json($response, 'create signature request');
    }

    public function submitRequest(ArtworkSignatureAgreement $agreement, string $documentId, ?string $certificateDocumentId = null): array
    {
        $field = config(($this->isV4($agreement) || $this->isV5($agreement) || $this->isV6($agreement)) ? 'zoho_sign.v4_signature_field' : 'zoho_sign.signature_field');
        $signerName = $this->sanitizeZohoText((string) $agreement->signer_name, 100);
        $pageCount = max(1, (int) data_get($agreement->spec_snapshot, 'agreement_page_count', 1));
        $signEveryPage = (bool) config('zoho_sign.sign_every_page', true)
            && ($this->isV4($agreement) || $this->isV5($agreement) || $this->isV6($agreement));
        $signaturePages = $signEveryPage
            ? range(0, $pageCount - 1)
            : [(int) ($field['page_no'] ?? 0)];

        $fields = [];
        foreach ($signaturePages as $index => $pageNo) {
            $suffix = $signEveryPage && count($signaturePages) > 1 ? ' (page ' . ($pageNo + 1) . ')' : '';
            $fields[] = [
                'document_id' => $documentId,
                'field_name' => 'Customer Signature' . $suffix,
                'field_label' => 'Customer Signature' . $suffix,
                'field_type_name' => 'Signature',
                'field_category' => 'image',
                'is_mandatory' => true,
                'page_no' => (int) $pageNo,
                'x_coord' => $field['x'],
                'y_coord' => $field['y'],
                'abs_width' => $field['width'],
                'abs_height' => $field['height'],
            ];
            if ($index === 0) {
                $fields[] = [
                    'document_id' => $documentId,
                    'field_name' => 'Signed Date',
                    'field_label' => 'Signed Date',
                    'field_type_name' => 'Date',
                    'field_category' => 'datefield',
                    'is_mandatory' => true,
                    'date_format' => 'MMM dd, yyyy',
                    'page_no' => (int) $pageNo,
                    'x_coord' => $field['x'],
                    'y_coord' => $field['y'] + $field['height'] + 8,
                    'abs_width' => $field['width'],
                    'abs_height' => 24,
                ];
            }
        }

        // V4–V6 attach a separate approval certificate PDF; require signature there too.
        if ($certificateDocumentId
            && $certificateDocumentId !== $documentId
            && ($this->isV4($agreement) || $this->isV5($agreement) || $this->isV6($agreement))) {
            $certificatePageCount = max(1, (int) data_get($agreement->spec_snapshot, 'certificate_page_count', 2));
            $certificatePages = $signEveryPage
                ? range(0, $certificatePageCount - 1)
                : [0];
            $certificateField = config('zoho_sign.certificate_signature_field', $field);

            foreach ($certificatePages as $index => $pageNo) {
                $suffix = count($certificatePages) > 1
                    ? ' (certificate page ' . ($pageNo + 1) . ')'
                    : ' (certificate)';
                $fields[] = [
                    'document_id' => $certificateDocumentId,
                    'field_name' => 'Customer Signature' . $suffix,
                    'field_label' => 'Customer Signature' . $suffix,
                    'field_type_name' => 'Signature',
                    'field_category' => 'image',
                    'is_mandatory' => true,
                    'page_no' => (int) $pageNo,
                    'x_coord' => (int) ($certificateField['x'] ?? $field['x']),
                    'y_coord' => (int) ($certificateField['y'] ?? $field['y']),
                    'abs_width' => (int) ($certificateField['width'] ?? $field['width']),
                    'abs_height' => (int) ($certificateField['height'] ?? $field['height']),
                ];
                if ($index === 0) {
                    $fields[] = [
                        'document_id' => $certificateDocumentId,
                        'field_name' => 'Signed Date (certificate)',
                        'field_label' => 'Signed Date',
                        'field_type_name' => 'Date',
                        'field_category' => 'datefield',
                        'is_mandatory' => true,
                        'date_format' => 'MMM dd, yyyy',
                        'page_no' => (int) $pageNo,
                        'x_coord' => (int) ($certificateField['x'] ?? $field['x']),
                        'y_coord' => (int) ($certificateField['y'] ?? $field['y'])
                            + (int) ($certificateField['height'] ?? $field['height'])
                            + 8,
                        'abs_width' => (int) ($certificateField['width'] ?? $field['width']),
                        'abs_height' => 24,
                    ];
                }
            }
        }

        if ($this->isV6($agreement)) {
            $terms = config('zoho_sign.v6_terms_checkbox_field');
            $autoCheckTerms = (bool) config('zoho_sign.terms_auto_check', false);
            $fields[] = [
                'document_id' => $documentId,
                'field_name' => 'Terms and Conditions',
                'field_label' => 'I agree to the Terms and Conditions',
                'field_type_name' => 'Checkbox',
                'field_category' => 'checkbox',
                'is_mandatory' => true,
                'default_value' => $autoCheckTerms,
                'page_no' => (int) ($terms['page_no'] ?? 0),
                'x_coord' => (int) ($terms['x'] ?? 14),
                'y_coord' => (int) ($terms['y'] ?? 964),
                'abs_width' => (int) ($terms['width'] ?? 14),
                'abs_height' => (int) ($terms['height'] ?? 14),
                'description_tooltip' => 'Required: agree to Print247 Terms and Conditions before signing.',
            ];
        }

        $payload = ['requests' => ['actions' => [[
            'action_id' => $agreement->provider_action_id,
            'recipient_name' => $signerName !== '' ? $signerName : 'Customer',
            'recipient_email' => strtolower(trim((string) $agreement->signer_email)),
            'action_type' => 'SIGN',
            'fields' => $fields,
        ]]]];

        $response = $this->authenticated(function ($token) use ($agreement, $payload) {
            return Http::withHeaders($this->headers($token))
                ->timeout(45)
                ->asMultipart()
                ->post($this->url('/requests/' . $agreement->provider_request_id . '/submit'), [
                    ['name' => 'data', 'contents' => json_encode($payload)],
                ]);
        });

        return $this->json($response, 'submit signature request');
    }

    public function embeddedSigningUrl(ArtworkSignatureAgreement $agreement): string
    {
        $host = $this->validatedPostSignHost();
        $response = $this->authenticated(function ($token) use ($agreement, $host) {
            return Http::withHeaders($this->headers($token))
                ->asMultipart()
                ->timeout(30)
                ->post($this->url('/requests/' . $agreement->provider_request_id . '/actions/' . $agreement->provider_action_id . '/embedtoken'), [
                    ['name' => 'host', 'contents' => $host],
                ]);
        });
        $payload = $this->json($response, 'generate embedded signing URL');
        if (empty($payload['sign_url'])) {
            throw new RuntimeException('Zoho Sign did not return a signing URL.');
        }

        $signUrl = (string) $payload['sign_url'];
        $expectedHost = strtolower((string) parse_url(config('zoho_sign.api_url'), PHP_URL_HOST));
        if (filter_var($signUrl, FILTER_VALIDATE_URL) === false
            || strtolower((string) parse_url($signUrl, PHP_URL_SCHEME)) !== 'https'
            || strtolower((string) parse_url($signUrl, PHP_URL_HOST)) !== $expectedHost) {
            throw new RuntimeException('Zoho Sign returned an invalid signing URL.');
        }

        return $signUrl;
    }

    public function requestDetails(string $requestId): array
    {
        $response = $this->authenticated(function ($token) use ($requestId) {
            return Http::withHeaders($this->headers($token))->timeout(30)->get($this->url('/requests/' . $requestId));
        });

        return $this->json($response, 'retrieve signature request');
    }

    public function downloadSignedDocument(string $requestId): array
    {
        return $this->download('/requests/' . $requestId . '/pdf');
    }

    public function downloadCompletionCertificate(string $requestId): array
    {
        return $this->download('/requests/' . $requestId . '/completioncertificate');
    }

    public function recallRequest(string $requestId): array
    {
        $response = $this->authenticated(function ($token) use ($requestId) {
            return Http::withHeaders($this->headers($token))
                ->timeout(30)
                ->post($this->url('/requests/' . $requestId . '/recall'));
        });

        return $this->json($response, 'recall signature request');
    }

    private function download(string $path): array
    {
        $response = $this->authenticated(function ($token) use ($path) {
            return Http::withHeaders($this->headers($token))->timeout(60)->get($this->url($path));
        });
        if (!$response->successful() || $response->body() === '') {
            throw $this->providerException($response, 'download signed evidence');
        }

        return ['body' => $response->body(), 'content_type' => strtolower((string) $response->header('Content-Type'))];
    }

    private function isTestingModeEnabled(): bool
    {
        $value = config('zoho_sign.testing', false);
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    private function authenticated(callable $request): Response
    {
        $response = $request($this->oauth->accessToken());
        if ($response->status() === 401) {
            $response = $request($this->oauth->accessToken(true));
        }

        return $response;
    }

    private function json(Response $response, string $operation): array
    {
        $payload = $response->json();
        if (!$response->successful() || !is_array($payload) || (isset($payload['code']) && (int) $payload['code'] !== 0) || (($payload['status'] ?? 'success') === 'failure')) {
            throw $this->providerException($response, $operation);
        }

        return $payload;
    }

    private function providerException(Response $response, string $operation): RuntimeException
    {
        $payload = $response->json();
        $message = is_array($payload) ? ($payload['message'] ?? $payload['error'] ?? null) : null;
        $message = Str::limit((string) ($message ?: 'provider error'), 300, '');

        if (stripos($message, 'Maximum limit for sending documents per day') !== false) {
            $message .= ' This limit belongs to the connected Zoho Sign organization (not the ERP .env client id alone).'
                . ' Disconnect Zoho Sign in Admin, clear config cache, Connect again while logged into the new Zoho account,'
                . ' and confirm that account has remaining daily envelope quota (or upgrade the Zoho Sign plan).';
        }

        return new RuntimeException('Unable to ' . $operation . ' with Zoho Sign (HTTP ' . $response->status() . '): ' . $message);
    }

    private function headers(string $token): array
    {
        return [
            'Authorization' => 'Zoho-oauthtoken ' . $token,
            'Accept' => 'application/json',
            'User-Agent' => 'Print247-Zoho-Sign/1.0',
        ];
    }

    private function url(string $path): string
    {
        return config('zoho_sign.api_url') . $path;
    }

    private function returnUrl(ArtworkSignatureAgreement $agreement): string
    {
        $route = $this->isV6($agreement)
            ? 'pdf.approval.v6.sign-return'
            : ($this->isV5($agreement)
                ? 'pdf.approval.v5.sign-return'
                : ($this->isV4($agreement) ? 'pdf.approval.v4.sign-return' : 'pdf.approval.v3.sign-return'));

        return route($route, [
            'serial' => $agreement->pdf->serial,
            'agreement' => $agreement->public_id,
        ]);
    }

    private function isV4(ArtworkSignatureAgreement $agreement): bool
    {
        return data_get($agreement->spec_snapshot, 'document_layout') === V4ProofAgreementDocument::LAYOUT_VERSION;
    }

    private function isV5(ArtworkSignatureAgreement $agreement): bool
    {
        return data_get($agreement->spec_snapshot, 'document_layout') === V5ProofAgreementDocument::LAYOUT_VERSION;
    }

    private function isV6(ArtworkSignatureAgreement $agreement): bool
    {
        return data_get($agreement->spec_snapshot, 'document_layout') === V6ProofAgreementDocument::LAYOUT_VERSION;
    }

    private function workflowVersion(ArtworkSignatureAgreement $agreement): string
    {
        return $this->isV6($agreement)
            ? 'V6'
            : ($this->isV5($agreement) ? 'V5' : ($this->isV4($agreement) ? 'V4' : 'V3'));
    }

    private function proofFilename(ArtworkSignatureAgreement $agreement): string
    {
        return $this->isV6($agreement)
            ? 'artwork-proof-v6-specification.pdf'
            : ($this->isV5($agreement)
                ? 'artwork-proof-v5-specification.pdf'
                : ($this->isV4($agreement) ? 'artwork-proof-v4-specification.pdf' : 'artwork-proof-v3.pdf'));
    }

    private function validatedPostSignHost(): string
    {
        $host = trim((string) config('zoho_sign.post_sign_host'));
        if (filter_var($host, FILTER_VALIDATE_URL) === false || strtolower((string) parse_url($host, PHP_URL_SCHEME)) !== 'https') {
            throw new RuntimeException('Post-sign host must be a valid HTTPS URL (set Post-sign host in Admin → Zoho Sign).');
        }

        return $host;
    }

    /**
     * Zoho Sign rejects request/note/name fields that contain quotes, angle brackets,
     * control characters, and some punctuation ("You have entered some invalid characters").
     */
    private function sanitizeZohoText(string $value, int $maxLength = 120): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = strtr($value, [
            "\u{00A0}" => ' ',
            "\u{2013}" => '-',
            "\u{2014}" => '-',
            "\u{2018}" => "'",
            "\u{2019}" => "'",
            "\u{201C}" => '',
            "\u{201D}" => '',
            "\u{2026}" => '...',
            '"' => '',
            '`' => '',
            '<' => '',
            '>' => '',
            '\\' => '-',
            '{' => '(',
            '}' => ')',
            '[' => '(',
            ']' => ')',
            '|' => '-',
            '^' => '',
            '~' => '-',
            '*' => '',
            '$' => '',
        ]);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        $value = preg_replace("/[^\p{L}\p{N}\s\.\,\_\-\(\)\/\:\;\'\&\#\@\+\=\%\!\?]/u", '', $value) ?? '';
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return Str::limit($value, $maxLength, '');
    }
}
