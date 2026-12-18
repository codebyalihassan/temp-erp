<?php

namespace App\Services\ZohoSign;

/**
 * V5 intentionally preserves the locked V4 proof rendering. Workflow and
 * delivery behavior are versioned separately in the V5 controller/services.
 */
class V5ProofAgreementDocument extends V4ProofAgreementDocument
{
    public const LAYOUT_VERSION = 'v5-v4-locked-emailjs-2026-09-26';
}
