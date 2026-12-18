<?php

namespace App\Services\ZohoSign;

/**
 * V6 keeps the locked V4 proof rendering while Zoho Sign owns invitation
 * delivery and the verified completion lifecycle.
 */
class V6ProofAgreementDocument extends V4ProofAgreementDocument
{
    public const LAYOUT_VERSION = 'v6-v4-locked-zoho-email-2026-09-26';

    public const TERMS_URL = 'https://print247.us/terms-and-conditions';

    /**
     * Empty checkbox marker + linked terms text. Zoho Sign places a mandatory
     * interactive checkbox over the square during signing.
     */
    protected function drawTermsAcceptance(\TCPDF $document): void
    {
        $termsUrl = rtrim((string) config('zoho_sign.terms_url', self::TERMS_URL), '/');
        $document->SetDrawColor(33, 37, 41);
        $document->SetLineWidth(0.35);
        $document->Rect(5, 340, 4.2, 4.2);
        $document->SetTextColor(33, 37, 41);
        $document->SetFont('helvetica', '', 6.4);
        $document->writeHTMLCell(
            64,
            0,
            11,
            339.1,
            'I agree to the <a href="' . htmlspecialchars($termsUrl, ENT_QUOTES, 'UTF-8')
                . '" style="color:#1876af; text-decoration:underline;">Terms &amp; Conditions</a>.',
            0,
            1,
            false,
            true,
            'L',
            true
        );
    }
}
