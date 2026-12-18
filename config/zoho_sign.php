<?php

/**
 * Zoho Sign defaults. Runtime values are managed in Admin → Zoho Sign
 * (zoho_sign_settings + active zoho_sign_client_profiles) and applied at boot.
 */
return [
    'enabled' => false,
    'testing' => false,
    'client_id' => null,
    'client_secret' => null,
    'redirect_uri' => rtrim((string) env('APP_URL'), '/') . '/admin/integrations/zoho-sign/callback',
    'accounts_url' => 'https://accounts.zoho.com',
    'api_url' => 'https://sign.zoho.com/api/v1',
    'scopes' => 'ZohoSign.documents.CREATE,ZohoSign.documents.READ,ZohoSign.documents.UPDATE',
    'webhook_secret' => null,
    'post_sign_host' => rtrim((string) env('APP_URL'), '/'),
    'queue_connection' => 'zoho_sign_database',
    'queue' => 'zoho-sign',
    'expiration_days' => 7,
    'reminder_period' => 2,
    'source_max_bytes' => 26214400,
    // Place a mandatory Zoho signature field on every Final Specification page.
    'sign_every_page' => true,
    // Require Zoho recipient OTP verification before signing (email OTP by default).
    'require_otp' => false,
    'verification_type' => 'EMAIL',
    'v3_pdf' => [
        'chrome_binary' => 'chromium',
        'pdftoppm_binary' => 'pdftoppm',
        'no_sandbox' => false,
    ],
    'v4_pdf' => [
        'chrome_binary' => 'chromium',
        'pdftoppm_binary' => 'pdftoppm',
        'pdftocairo_binary' => 'pdftocairo',
        'ghostscript_binary' => 'gs',
        'python_binary' => 'python3',
        'no_sandbox' => false,
        'separate_artwork' => false,
        'force_raster' => false,
    ],
    'source_allowed_hosts' => [],
    'signature_field' => [
        'page_no' => 0,
        'x' => 255,
        'y' => 705,
        'width' => 185,
        'height' => 68,
    ],
    'v4_signature_field' => [
        // Inset inside the green guide box (4,349,72,42 mm) so Zoho scales the signature inside it.
        'page_no' => 0,
        'x' => 18,
        'y' => 999,
        'width' => 190,
        'height' => 105,
    ],
    // Same paper size / coords as Final Spec signature so Zoho fields land in the boxes.
    'certificate_signature_field' => [
        'page_no' => 0,
        'x' => 18,
        'y' => 999,
        'width' => 190,
        'height' => 105,
    ],
    // PDF points ≈ mm * 2.8346; checkbox square is drawn at 5mm, 340mm (4.2mm).
    'v6_terms_checkbox_field' => [
        'page_no' => 0,
        'x' => 14,
        'y' => 964,
        'width' => 14,
        'height' => 14,
    ],
    'terms_url' => 'https://print247.us/terms-and-conditions',
    // When true, the V6 Terms & Conditions checkbox is pre-checked in Zoho Sign.
    'terms_auto_check' => false,
];
