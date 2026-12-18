<?php

namespace App\Services\ZohoSign;

use App\LogsPdf;
use App\Jobs\RecallSupersededZohoRequest;
use App\Models\ArtworkSignatureAgreement;
use App\Pdf;
use Barryvdh\DomPDF\Facade\Pdf as DomPdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ArtworkSignatureService
{
    private ArtworkSourceDocument $sourceDocuments;
    private V3ProofAgreementDocument $v3AgreementDocuments;
    private V4ProofAgreementDocument $v4AgreementDocuments;
    private V5ProofAgreementDocument $v5AgreementDocuments;
    private V6ProofAgreementDocument $v6AgreementDocuments;
    private ZohoSignClient $client;
    private ZohoSignOAuthService $oauth;

    public function __construct(
        ArtworkSourceDocument $sourceDocuments,
        V3ProofAgreementDocument $v3AgreementDocuments,
        ZohoSignClient $client,
        ZohoSignOAuthService $oauth,
        V4ProofAgreementDocument $v4AgreementDocuments,
        V5ProofAgreementDocument $v5AgreementDocuments,
        V6ProofAgreementDocument $v6AgreementDocuments
    ) {
        $this->sourceDocuments = $sourceDocuments;
        $this->v3AgreementDocuments = $v3AgreementDocuments;
        $this->v4AgreementDocuments = $v4AgreementDocuments;
        $this->v5AgreementDocuments = $v5AgreementDocuments;
        $this->v6AgreementDocuments = $v6AgreementDocuments;
        $this->client = $client;
        $this->oauth = $oauth;
    }

    public function enabled(): bool
    {
        return (bool) config('zoho_sign.enabled');
    }

    public function connected(): bool
    {
        return $this->enabled() && $this->oauth->isConnected();
    }

    public function signerFor(Pdf $pdf): array
    {
        $pdf->loadMissing(['customer.contact_first']);
        $customer = $pdf->customer;
        $contact = $customer ? $customer->contact_first : null;
        $email = strtolower(trim((string) ($customer->email ?? '')));
        $name = trim((string) ($customer->name ?? ''));
        if ($name === '') {
            $name = trim((string) ($customer->company_name ?? ''));
        }
        $contactName = $contact
            ? trim((string) (($contact->f_name ?? '') . ' ' . ($contact->l_name ?? '')))
            : '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) && $contact) {
            $email = strtolower(trim((string) $contact->email));
        }
        if ($name === '' && $contactName !== '') {
            $name = $contactName;
        }
        // dd($name,$email,$pdf);

        return [
            'name' => $name,
            'email' => $email,
            'valid' => $name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
        ];
    }

    public function start(
        Pdf $pdf,
        Request $request,
        string $layout = V3ProofAgreementDocument::LAYOUT_VERSION,
        ?array $signerOverride = null
    ): array
    {
        if (!$this->enabled()) {
            throw new RuntimeException('Zoho Sign approval is not enabled.');
        }
        if (!$this->oauth->isConnected()) {
            throw new RuntimeException('Zoho Sign is not connected. Please contact Print247 support.');
        }
        if (!$this->isReadyForApproval($pdf) || !$this->approvalStatusAllowsSigning($pdf, $layout)) {
            throw new RuntimeException('This proof is not currently available for signature.');
        }

        $pdf = $this->loadSnapshotRelations($pdf);
        $signer = $signerOverride ?: $this->signerFor($pdf);
        $signer['name'] = trim((string) ($signer['name'] ?? ''));
        $signer['email'] = strtolower(trim((string) ($signer['email'] ?? '')));
        $signer['valid'] = $signer['name'] !== '' && filter_var($signer['email'], FILTER_VALIDATE_EMAIL) !== false;
        if (!$signer['valid']) {
            throw new RuntimeException('The customer account does not have a valid signer name and email address. Please contact your Print247 representative.');
        }
        $this->supersedeOlderAgreements($pdf, $layout, $signer);

        $sourceUrl = trim((string) ($pdf->b_artwork_file ?: $pdf->file));
        $version = max(0, (int) $pdf->file_versions);
        $sourcePdf = $this->sourceDocuments->download($sourceUrl);
        $sourceHash = hash('sha256', $sourcePdf);
        $snapshot = $this->snapshot($pdf, $layout, $signer);
        $snapshotHash = $this->hashSnapshot($snapshot);
        $agreementKey = hash('sha256', implode('|', [$pdf->id, $version, $sourceUrl, $sourceHash, $snapshotHash, 'zoho_sign']));

        $agreement = $this->prepareAgreement(
            $pdf,
            $version,
            $sourceUrl,
            $sourceHash,
            $snapshot,
            $snapshotHash,
            $agreementKey,
            $signer,
            $request
        );

        if ($agreement->status === ArtworkSignatureAgreement::SIGNED) {
            return ['agreement' => $agreement, 'sign_url' => null, 'already_signed' => true];
        }
        if (in_array($agreement->status, [
            ArtworkSignatureAgreement::DECLINED,
            ArtworkSignatureAgreement::CANCELLED,
            ArtworkSignatureAgreement::EXPIRED,
            ArtworkSignatureAgreement::SUPERSEDED,
            ArtworkSignatureAgreement::SIGNED_SUPERSEDED,
        ], true)) {
            throw new RuntimeException('This signature request is no longer active. Reload the current proof or contact your Print247 representative.');
        }
        return Cache::lock('artwork-signature-start:' . $agreementKey, 120)->block(12, function () use ($agreement, $pdf, $sourcePdf, $layout) {
            $agreement->refresh()->load('pdf');
            if ($agreement->status === ArtworkSignatureAgreement::SIGNED) {
                return ['agreement' => $agreement, 'sign_url' => null, 'already_signed' => true];
            }
            if ($agreement->status === ArtworkSignatureAgreement::FAILED && $agreement->provider_request_id) {
                try {
                    $agreement = $this->sync($agreement);
                    if ($agreement->status === ArtworkSignatureAgreement::OUT_FOR_SIGNATURE
                        && $agreement->provider_action_id) {
                        return $this->activeSigningResult($agreement, $layout);
                    }
                } catch (Throwable $exception) {
                    if (!$this->isInvalidProviderRequestException($exception)) {
                        throw $exception;
                    }
                    // Stale request from a previous Zoho org / deleted draft — start clean.
                    $this->clearProviderIdentity($agreement);
                }
            }
            if ($agreement->isTerminal() && $agreement->status !== ArtworkSignatureAgreement::FAILED) {
                throw new RuntimeException('This signature request is no longer active. Reload the current proof or contact your Print247 representative.');
            }
            if ($agreement->status === ArtworkSignatureAgreement::OUT_FOR_SIGNATURE && $agreement->provider_request_id && $agreement->provider_action_id) {
                return $this->activeSigningResult($agreement, $layout);
            }

            try {
                if ($agreement->status === ArtworkSignatureAgreement::FAILED && $agreement->provider_request_id) {
                    try {
                        $signatureDocumentId = $this->signatureDocumentId($agreement, $layout);
                        if (!$agreement->provider_action_id || !$signatureDocumentId) {
                            throw new RuntimeException('Zoho Sign returned an incomplete request identity.');
                        }

                        $submitted = $this->client->submitRequest(
                            $agreement,
                            $signatureDocumentId,
                            $this->certificateDocumentId($agreement, $layout)
                        );
                        $submittedRequest = $submitted['requests'] ?? [];
                        $agreement->status = ArtworkSignatureAgreement::OUT_FOR_SIGNATURE;
                        $agreement->provider_status = $submittedRequest['request_status'] ?? 'inprogress';
                        $agreement->provider_payload = $submitted;
                        $agreement->failure_code = null;
                        $agreement->failure_message = null;
                        $agreement->submitted_at = now();
                        $agreement->save();

                        return $this->activeSigningResult($agreement, $layout);
                    } catch (Throwable $exception) {
                        if (!$this->isInvalidProviderRequestException($exception)) {
                            throw $exception;
                        }
                        $this->clearProviderIdentity($agreement);
                        // Fall through and create a brand-new Zoho request.
                    }
                }

                $agreement->status = ArtworkSignatureAgreement::CREATING;
                $agreement->failure_code = null;
                $agreement->failure_message = null;
                $agreement->save();

                $separateArtworkPdf = null;
                if (in_array($layout, [
                    V4ProofAgreementDocument::LAYOUT_VERSION,
                    V5ProofAgreementDocument::LAYOUT_VERSION,
                    V6ProofAgreementDocument::LAYOUT_VERSION,
                ], true)) {
                    $package = $layout === V6ProofAgreementDocument::LAYOUT_VERSION
                        ? $this->v6AgreementDocuments->renderForSigning($pdf, $sourcePdf)
                        : ($layout === V5ProofAgreementDocument::LAYOUT_VERSION
                            ? $this->v5AgreementDocuments->renderForSigning($pdf, $sourcePdf)
                            : $this->v4AgreementDocuments->renderForSigning($pdf, $sourcePdf));
                    $agreementPdf = $package['agreement_pdf'];
                    $separateArtworkPdf = $package['artwork_pdf'];
                    $snapshot = $agreement->spec_snapshot ?: [];
                    $snapshot['agreement_page_count'] = max(1, (int) ($package['page_count'] ?? 1));
                    $snapshot['sign_every_page'] = (bool) config('zoho_sign.sign_every_page', true);
                    // Approval certificate PDF always has identity + evidence pages.
                    $snapshot['certificate_page_count'] = 2;
                    $agreement->spec_snapshot = $snapshot;
                } else {
                    $agreementPdf = $this->v3AgreementDocuments->render($pdf, $sourcePdf);
                }
                if ($agreementPdf === '' || strncmp($agreementPdf, '%PDF-', 5) !== 0) {
                    throw new RuntimeException('The proof sheet could not be generated as a PDF for Zoho Sign.');
                }

                Storage::disk('local')->put($agreement->source_path, $agreementPdf);
                $certificatePdf = $this->certificatePdf($agreement);
                Storage::disk('local')->put($agreement->approval_certificate_path, $certificatePdf);

                $created = $this->client->createRequest($agreement, $agreementPdf, $certificatePdf, $separateArtworkPdf);
                $providerRequest = $created['requests'] ?? [];
                $agreement->provider_request_id = $providerRequest['request_id'] ?? null;
                $agreement->provider_action_id = $providerRequest['actions'][0]['action_id'] ?? null;
                $agreement->provider_document_ids = $providerRequest['document_ids'] ?? [];
                $agreement->provider_status = $providerRequest['request_status'] ?? 'draft';
                $agreement->provider_payload = $created;
                $agreement->save();

                $documents = $agreement->provider_document_ids ?: [];
                $certificateDocument = end($documents);
                $certificateDocumentId = is_array($certificateDocument) ? ($certificateDocument['document_id'] ?? null) : null;
                $proofDocument = reset($documents);
                $proofDocumentId = is_array($proofDocument) ? ($proofDocument['document_id'] ?? null) : null;
                $signatureDocumentId = in_array($layout, [
                    V4ProofAgreementDocument::LAYOUT_VERSION,
                    V5ProofAgreementDocument::LAYOUT_VERSION,
                    V6ProofAgreementDocument::LAYOUT_VERSION,
                ], true)
                    ? $proofDocumentId
                    : $certificateDocumentId;
                if (!$agreement->provider_request_id || !$agreement->provider_action_id || !$signatureDocumentId) {
                    throw new RuntimeException('Zoho Sign returned an incomplete request identity.');
                }

                $submitted = $this->client->submitRequest(
                    $agreement,
                    $signatureDocumentId,
                    in_array($layout, [
                        V4ProofAgreementDocument::LAYOUT_VERSION,
                        V5ProofAgreementDocument::LAYOUT_VERSION,
                        V6ProofAgreementDocument::LAYOUT_VERSION,
                    ], true) ? $certificateDocumentId : null
                );
                $submittedRequest = $submitted['requests'] ?? [];
                $agreement = DB::transaction(function () use ($agreement, $submitted, $submittedRequest, $layout) {
                    $locked = ArtworkSignatureAgreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();
                    $currentPdf = Pdf::withoutGlobalScopes()->whereKey($locked->pdf_id)->lockForUpdate()->firstOrFail();
                    $stillCurrent = !$currentPdf->trashed()
                        && $this->isReadyForApproval($currentPdf)
                        && $this->approvalStatusAllowsSigning($currentPdf, $layout)
                        && max(0, (int) $currentPdf->file_versions) === (int) $locked->proof_version
                        && trim((string) ($currentPdf->b_artwork_file ?: $currentPdf->file)) === $locked->source_url;

                    $locked->status = $locked->status === ArtworkSignatureAgreement::SUPERSEDED || !$stillCurrent
                        ? ArtworkSignatureAgreement::SUPERSEDED
                        : ArtworkSignatureAgreement::OUT_FOR_SIGNATURE;
                    $locked->provider_status = $submittedRequest['request_status'] ?? 'inprogress';
                    $locked->provider_payload = $submitted;
                    $locked->submitted_at = now();
                    $locked->save();

                    return $locked;
                });

                if ($agreement->status === ArtworkSignatureAgreement::SUPERSEDED) {
                    throw new RuntimeException('The artwork changed while the signature request was being submitted. Please reload and review the latest proof.');
                }

                return $this->activeSigningResult($agreement, $layout);
            } catch (Throwable $exception) {
                $agreement->refresh();
                if (in_array($agreement->status, [
                    ArtworkSignatureAgreement::PENDING,
                    ArtworkSignatureAgreement::CREATING,
                    ArtworkSignatureAgreement::FAILED,
                ], true)) {
                    $agreement->status = ArtworkSignatureAgreement::FAILED;
                    $agreement->retry_count = (int) $agreement->retry_count + 1;
                    $agreement->failure_code = class_basename($exception);
                    $agreement->failure_message = Str::limit($exception->getMessage(), 1000, '');
                    $agreement->save();
                }
                throw $exception;
            }
        });
    }

    public function presentation(Pdf $pdf, string $layout = V3ProofAgreementDocument::LAYOUT_VERSION): array
    {
        $version = max(0, (int) $pdf->file_versions);
        $agreements = ArtworkSignatureAgreement::where('pdf_id', $pdf->id)
            ->where('proof_version', $version);
        if (in_array($layout, [
            V4ProofAgreementDocument::LAYOUT_VERSION,
            V5ProofAgreementDocument::LAYOUT_VERSION,
            V6ProofAgreementDocument::LAYOUT_VERSION,
        ], true)) {
            $agreements->where('spec_snapshot->document_layout', $layout);
        } else {
            $agreements->where(function ($query) use ($layout) {
                $query->where('spec_snapshot->document_layout', $layout)
                    ->orWhereNull('spec_snapshot->document_layout');
            });
        }
        $agreement = $agreements->latest('id')->first();
        $signer = $this->signerFor($pdf);
        $connected = $this->connected();

        $data = [
            'enabled' => $this->enabled(),
            'connected' => $connected,
            'signer' => $signer,
            'status' => $agreement ? $agreement->status : null,
            'public_id' => $agreement ? $agreement->public_id : null,
            'signed_at' => $agreement ? $agreement->signed_at : null,
            'can_approve' => !$this->enabled() || ($connected && $signer['valid']),
            'downloads' => [],
        ];

        if ($agreement && $agreement->status === ArtworkSignatureAgreement::SIGNED) {
            if ($layout !== V6ProofAgreementDocument::LAYOUT_VERSION && $agreement->signed_document_path) {
                $data['downloads'][] = [
                    'label' => 'Signed approval package',
                    'url' => route($this->signatureRouteFor($layout, 'signature-download'), [$pdf->serial, $agreement->public_id, 'signed']),
                ];
            }
            if ($agreement->completion_certificate_path) {
                $data['downloads'][] = [
                    'label' => 'Zoho completion certificate',
                    'url' => route($this->signatureRouteFor($layout, 'signature-download'), [$pdf->serial, $agreement->public_id, 'certificate']),
                ];
            }
        }

        return $data;
    }

    public function syncByProviderRequestId(string $requestId): ?ArtworkSignatureAgreement
    {
        $agreement = ArtworkSignatureAgreement::where('provider_request_id', $requestId)
            ->where('spec_snapshot->document_layout', V6ProofAgreementDocument::LAYOUT_VERSION)
            ->first();
        return $agreement ? $this->sync($agreement) : null;
    }

    public function recordWebhookReceipt(string $requestId, ?string $eventType = null): ?ArtworkSignatureAgreement
    {
        $requestId = trim($requestId);
        $agreement = ArtworkSignatureAgreement::where('provider_request_id', $requestId)
            ->where('spec_snapshot->document_layout', V6ProofAgreementDocument::LAYOUT_VERSION)
            ->first();
        if ($agreement) {
            $agreement->last_webhook_at = now();
            if ($eventType === 'viewed' && !$agreement->viewed_at) {
                $agreement->viewed_at = now();
            }
            if (in_array($eventType, ['signed', 'completed'], true) && !$agreement->signed_at) {
                $agreement->signed_at = now();
            }
            $agreement->save();
        }

        return $agreement;
    }

    public function sync(ArtworkSignatureAgreement $agreement): ArtworkSignatureAgreement
    {
        if (!$agreement->provider_request_id || in_array($agreement->status, [ArtworkSignatureAgreement::SIGNED, ArtworkSignatureAgreement::SIGNED_SUPERSEDED], true)) {
            return $agreement;
        }

        $details = $this->client->requestDetails($agreement->provider_request_id);
        $providerRequest = $details['requests'] ?? [];
        $providerStatus = strtolower((string) ($providerRequest['request_status'] ?? ''));
        $agreement->provider_status = $providerStatus ?: $agreement->provider_status;
        $agreement->provider_payload = $details;
        if (in_array($providerStatus, ['viewed'], true) && !$agreement->viewed_at) {
            $agreement->viewed_at = now();
        }

        if (in_array($providerStatus, ['declined'], true)) {
            $agreement->status = ArtworkSignatureAgreement::DECLINED;
            $agreement->declined_at = now();
            $agreement->decline_reason = Str::limit((string) (
                data_get($providerRequest, 'decline_reason')
                ?: data_get($providerRequest, 'actions.0.comments')
            ), 2000, '');
            $agreement->save();
            return $agreement;
        }
        if (in_array($providerStatus, ['expired'], true)) {
            $agreement->status = ArtworkSignatureAgreement::EXPIRED;
            $agreement->expired_at = now();
            $agreement->save();
            return $agreement;
        }
        if (in_array($providerStatus, ['recalled', 'cancelled'], true)) {
            $agreement->status = ArtworkSignatureAgreement::CANCELLED;
            $agreement->cancelled_at = now();
            $agreement->save();
            return $agreement;
        }
        $completionStatuses = $this->completionStatusesFor($agreement);
        if (!in_array($providerStatus, $completionStatuses, true)) {
            if ($providerStatus === 'signed' && !$agreement->signed_at) {
                $agreement->signed_at = now();
            }
            if (!$this->matchesCurrentDatabaseRevision($agreement)) {
                $this->markSuperseded($agreement);
                return $agreement->fresh();
            }
            if ($agreement->status !== ArtworkSignatureAgreement::SUPERSEDED
                && !($agreement->status === ArtworkSignatureAgreement::FAILED
                    && in_array($providerStatus, ['', 'draft'], true))) {
                $agreement->status = ArtworkSignatureAgreement::OUT_FOR_SIGNATURE;
                $agreement->failure_code = null;
                $agreement->failure_message = null;
            }
            $agreement->save();
            return $agreement;
        }

        $this->assertExpectedSigner($agreement, $providerRequest);
        $signedDocument = $this->client->downloadSignedDocument($agreement->provider_request_id);
        $completionCertificate = $this->client->downloadCompletionCertificate($agreement->provider_request_id);
        $base = dirname($agreement->source_path);
        $signedExtension = strpos($signedDocument['content_type'], 'zip') !== false ? 'zip' : 'pdf';
        $signedPath = $base . '/signed-package.' . $signedExtension;
        $completionPath = $base . '/zoho-completion-certificate.pdf';
        Storage::disk('local')->put($signedPath, $signedDocument['body']);
        Storage::disk('local')->put($completionPath, $completionCertificate['body']);

        $currentPdf = $this->loadSnapshotRelations(Pdf::withoutGlobalScopes()->findOrFail($agreement->pdf_id));
        $currentUrl = trim((string) ($currentPdf->b_artwork_file ?: $currentPdf->file));
        $latestPdfId = Pdf::withoutGlobalScopes()
            ->where('serial', $currentPdf->serial)
            ->latest('id')
            ->value('id');
        $isCurrent = !$currentPdf->trashed()
            && (int) $latestPdfId === (int) $currentPdf->id
            && $this->isReadyForApproval($currentPdf)
            && $this->approvalStatusAllowsSigning($currentPdf, $this->agreementLayout($agreement))
            && max(0, (int) $currentPdf->file_versions) === (int) $agreement->proof_version
            && hash_equals($agreement->snapshot_sha256, $this->hashSnapshot($this->snapshotForAgreement($currentPdf, $agreement)))
            && hash_equals(hash('sha256', $currentUrl), hash('sha256', $agreement->source_url));

        if ($isCurrent) {
            $currentBytes = $this->sourceDocuments->download($currentUrl);
            $isCurrent = hash_equals($agreement->source_sha256, hash('sha256', $currentBytes));
        }

        return DB::transaction(function () use ($agreement, $isCurrent, $signedPath, $completionPath, $details) {
            $lockedAgreement = ArtworkSignatureAgreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();
            if (in_array($lockedAgreement->status, [ArtworkSignatureAgreement::SIGNED, ArtworkSignatureAgreement::SIGNED_SUPERSEDED], true)) {
                return $lockedAgreement;
            }

            $pdf = Pdf::withoutGlobalScopes()->whereKey($lockedAgreement->pdf_id)->lockForUpdate()->firstOrFail();
            $latestPdfId = Pdf::withoutGlobalScopes()
                ->where('serial', $pdf->serial)
                ->latest('id')
                ->lockForUpdate()
                ->value('id');
            $pdf = $this->loadSnapshotRelations($pdf);
            $currentUrl = trim((string) ($pdf->b_artwork_file ?: $pdf->file));
            $isCurrent = $isCurrent
                && $lockedAgreement->status !== ArtworkSignatureAgreement::SUPERSEDED
                && !$pdf->trashed()
                && (int) $latestPdfId === (int) $pdf->id
                && $this->isReadyForApproval($pdf)
                && $this->approvalStatusAllowsSigning($pdf, $this->agreementLayout($lockedAgreement))
                && max(0, (int) $pdf->file_versions) === (int) $lockedAgreement->proof_version
                && hash_equals($lockedAgreement->snapshot_sha256, $this->hashSnapshot($this->snapshotForAgreement($pdf, $lockedAgreement)))
                && hash_equals(hash('sha256', $currentUrl), hash('sha256', $lockedAgreement->source_url));
            $lockedAgreement->provider_status = 'completed';
            $lockedAgreement->provider_payload = $details;
            $lockedAgreement->signed_document_path = $signedPath;
            $lockedAgreement->completion_certificate_path = $completionPath;
            $lockedAgreement->signed_at = $lockedAgreement->signed_at ?: now();
            $lockedAgreement->completed_at = $lockedAgreement->completed_at ?: now();

            if (!$isCurrent) {
                $lockedAgreement->status = ArtworkSignatureAgreement::SIGNED_SUPERSEDED;
                $lockedAgreement->save();
                return $lockedAgreement;
            }

            $lockedAgreement->status = ArtworkSignatureAgreement::SIGNED;
            if (!$lockedAgreement->approval_log_id) {
                $log = new LogsPdf();
                $log->pdf_id = $pdf->id;
                $log->user_id = null;
                $log->user_type = 'Customer';
                $log->status = 'approve';
                $log->actor_name = $lockedAgreement->signer_name;
                $log->actor_email = $lockedAgreement->signer_email;
                $log->ip_address = $lockedAgreement->initiated_ip;
                $log->user_agent = $lockedAgreement->initiated_user_agent;
                $log->description = 'Approved through Zoho Sign request ' . $lockedAgreement->provider_request_id
                    . '; artwork SHA-256 ' . $lockedAgreement->source_sha256;
                $log->save();
                $lockedAgreement->approval_log_id = $log->id;
            }
            $lockedAgreement->save();

            $targetApprovalStatus = $this->approvalStatusTarget($this->agreementLayout($lockedAgreement));
            if ((int) $pdf->ap_status < $targetApprovalStatus) {
                $pdf->ap_status = $targetApprovalStatus;
                $pdf->save();
            }

            return $lockedAgreement;
        });
    }

    public function supersedeActiveForPdf(int $pdfId): void
    {
        $agreements = ArtworkSignatureAgreement::where('pdf_id', $pdfId)
            ->whereIn('status', $this->activeStatuses())
            ->get();

        foreach ($agreements as $agreement) {
            $this->markSuperseded($agreement);
        }
    }

    private function prepareAgreement(
        Pdf $pdf,
        int $version,
        string $sourceUrl,
        string $sourceHash,
        array $snapshot,
        string $snapshotHash,
        string $agreementKey,
        array $signer,
        Request $request
    ): ArtworkSignatureAgreement {
        try {
            return DB::transaction(function () use ($pdf, $version, $sourceUrl, $sourceHash, $snapshot, $snapshotHash, $agreementKey, $signer, $request) {
                $current = Pdf::withoutGlobalScopes()->whereKey($pdf->id)->lockForUpdate()->firstOrFail();
                $latestPdfId = Pdf::withoutGlobalScopes()
                    ->where('serial', $current->serial)
                    ->latest('id')
                    ->lockForUpdate()
                    ->value('id');
                $layout = (string) data_get($snapshot, 'document_layout', V3ProofAgreementDocument::LAYOUT_VERSION);
                if (!$this->isReadyForApproval($current) || !$this->approvalStatusAllowsSigning($current, $layout)
                    || (int) $latestPdfId !== (int) $current->id
                    || max(0, (int) $current->file_versions) !== $version
                    || trim((string) ($current->b_artwork_file ?: $current->file)) !== $sourceUrl) {
                    throw new RuntimeException('The artwork changed while the signature request was being prepared. Please reload and review the latest proof.');
                }

                $existing = ArtworkSignatureAgreement::where('agreement_key', $agreementKey)->first();
                if ($existing) {
                    return $existing;
                }

                $agreement = new ArtworkSignatureAgreement();
                $agreement->agreement_key = $agreementKey;
                $agreement->pdf_id = $pdf->id;
                $agreement->proof_version = $version;
                $agreement->provider = 'zoho_sign';
                $agreement->status = ArtworkSignatureAgreement::PENDING;
                $agreement->source_url = $sourceUrl;
                $agreement->source_sha256 = $sourceHash;
                $agreement->snapshot_sha256 = $snapshotHash;
                $agreement->spec_snapshot = $snapshot;
                $agreement->signer_name = $signer['name'];
                $agreement->signer_email = $signer['email'];
                $agreement->initiated_ip = $request->ip();
                $agreement->initiated_user_agent = Str::limit((string) $request->userAgent(), 500, '');
                $agreement->source_path = 'artwork-signatures/pending/source.pdf';
                $agreement->approval_certificate_path = 'artwork-signatures/pending/approval-certificate.pdf';
                $agreement->save();

                $base = 'artwork-signatures/' . $pdf->id . '/' . $agreement->public_id;
                $agreement->source_path = $base . '/source.pdf';
                $agreement->approval_certificate_path = $base . '/approval-certificate.pdf';
                $agreement->save();

                return $agreement;
            });
        } catch (QueryException $exception) {
            $existing = ArtworkSignatureAgreement::where('agreement_key', $agreementKey)->first();
            if ($existing) {
                return $existing;
            }
            throw $exception;
        }
    }

    private function certificatePdf(ArtworkSignatureAgreement $agreement): string
    {
        $signatureField = config('zoho_sign.certificate_signature_field', config('zoho_sign.v4_signature_field'));
        $pdf = DomPdf::loadView('test.artwork-signature-certificate', [
            'agreement' => $agreement,
            'snapshot' => $agreement->spec_snapshot,
            'widePage' => $this->usesWideCertificatePage($agreement),
            'signEveryPage' => (bool) config('zoho_sign.sign_every_page', true),
            'signatureField' => [
                'x' => (int) ($signatureField['x'] ?? 15),
                'y' => (int) ($signatureField['y'] ?? 1035),
                'width' => (int) ($signatureField['width'] ?? 190),
                'height' => (int) ($signatureField['height'] ?? 62),
            ],
            'pageWidthPt' => V4ProofAgreementDocument::PAGE_WIDTH_MM * (72 / 25.4),
            'pageHeightPt' => V4ProofAgreementDocument::PAGE_HEIGHT_MM * (72 / 25.4),
        ]);

        if ($this->usesWideCertificatePage($agreement)) {
            // Match V4/V5/V6 artwork page size so Zoho Sign shows equal page widths.
            $mmToPt = 72 / 25.4;
            $pdf->setPaper([
                0,
                0,
                V4ProofAgreementDocument::PAGE_WIDTH_MM * $mmToPt,
                V4ProofAgreementDocument::PAGE_HEIGHT_MM * $mmToPt,
            ]);
        } else {
            $pdf->setPaper('a4');
        }

        return $pdf->output();
    }

    private function usesWideCertificatePage(ArtworkSignatureAgreement $agreement): bool
    {
        return in_array($this->agreementLayout($agreement), [
            V4ProofAgreementDocument::LAYOUT_VERSION,
            V5ProofAgreementDocument::LAYOUT_VERSION,
            V6ProofAgreementDocument::LAYOUT_VERSION,
        ], true);
    }

    private function signatureDocumentId(ArtworkSignatureAgreement $agreement, string $layout): ?string
    {
        $documents = $agreement->provider_document_ids ?: [];
        $document = in_array($layout, [
            V4ProofAgreementDocument::LAYOUT_VERSION,
            V5ProofAgreementDocument::LAYOUT_VERSION,
            V6ProofAgreementDocument::LAYOUT_VERSION,
        ], true)
            ? reset($documents)
            : end($documents);

        return is_array($document) && !empty($document['document_id'])
            ? (string) $document['document_id']
            : null;
    }

    private function certificateDocumentId(ArtworkSignatureAgreement $agreement, string $layout): ?string
    {
        if (!in_array($layout, [
            V4ProofAgreementDocument::LAYOUT_VERSION,
            V5ProofAgreementDocument::LAYOUT_VERSION,
            V6ProofAgreementDocument::LAYOUT_VERSION,
        ], true)) {
            return null;
        }

        $documents = $agreement->provider_document_ids ?: [];
        $document = end($documents);

        return is_array($document) && !empty($document['document_id'])
            ? (string) $document['document_id']
            : null;
    }

    private function activeSigningResult(ArtworkSignatureAgreement $agreement, string $layout): array
    {
        return [
            'agreement' => $agreement,
            'sign_url' => $layout === V6ProofAgreementDocument::LAYOUT_VERSION
                ? null
                : $this->client->embeddedSigningUrl($agreement),
            'already_signed' => false,
            'delivery_channel' => $layout === V6ProofAgreementDocument::LAYOUT_VERSION
                ? 'zoho_sign'
                : 'embedded',
        ];
    }

    private function loadSnapshotRelations(Pdf $pdf): Pdf
    {
        return $pdf->loadMissing([
            'customer.contact_first',
            'usCustomerOrder',
            'material',
            'file_type',
            'flimRollDirection',
            'invoice_detail',
        ]);
    }

    private function snapshot(Pdf $pdf, string $layout = V3ProofAgreementDocument::LAYOUT_VERSION, ?array $signer = null): array
    {
        $fields = [
            'name', 'size', 'style', 'quantity', 'stock', 'printing', 'finishing', 'product', 'product_type',
            'material_id', 'label_type', 'direction', 'roll_direction', 'core_dia', 'core_diameter',
            'outer_diameter', 'maximum_roll_dia', 'no_of_label_per_roll', 'ups_on_roll', 'eye_mark',
            'thickness_micron', 'thickness_mill', 'dimension', 'cad_no',
        ];
        $values = [];
        foreach ($fields as $field) {
            $values[$field] = $pdf->getAttribute($field);
        }

        $invoiceDetail = $pdf->invoice_detail;
        $invoiceSnapshot = null;
        $queryThickness = null;
        if ($invoiceDetail) {
            $invoiceSnapshot = DB::table($invoiceDetail->getTable())->where('id', $invoiceDetail->id)->value('json');
            if ($invoiceDetail->query_detail_id) {
                $queryThickness = DB::table('us_customer_order_latest_details')->where('id', $invoiceDetail->query_detail_id)->value('thickness_micro');
            }
        }

        $snapshot = [
            'pdf_id' => $pdf->id,
            'document_layout' => $layout,
            'serial' => $pdf->serial,
            'proof_version' => max(0, (int) $pdf->file_versions),
            'order_reference' => optional($pdf->usCustomerOrder)->order_ref,
            'fields' => $values,
            'related_labels' => [
                'material' => optional($pdf->material)->name,
                'file_type' => optional($pdf->file_type)->name,
                'film_roll_direction' => optional($pdf->flimRollDirection)->name2 ?: optional($pdf->flimRollDirection)->name,
            ],
            'invoice_detail' => $invoiceDetail ? [
                'id' => $invoiceDetail->id,
                'type' => $invoiceDetail->type,
                'query_detail_id' => $invoiceDetail->query_detail_id,
                'json' => $invoiceSnapshot,
                'query_thickness_micro' => $queryThickness,
            ] : null,
            'customer' => [
                'id' => optional($pdf->customer)->id,
                'name' => optional($pdf->customer)->name,
                'company_name' => optional($pdf->customer)->company_name,
                'email' => optional($pdf->customer)->email,
            ],
            'acknowledgements' => [
                'artwork_and_specifications_reviewed' => true,
                'screen_color_limitation_accepted' => true,
            ],
        ];
        if (in_array($layout, [
            V5ProofAgreementDocument::LAYOUT_VERSION,
            V6ProofAgreementDocument::LAYOUT_VERSION,
        ], true) && $signer) {
            $snapshot['selected_signer'] = [
                'name' => trim((string) ($signer['name'] ?? '')),
                'email' => strtolower(trim((string) ($signer['email'] ?? ''))),
            ];
            $snapshot['delivery'] = [
                'channel' => $layout === V6ProofAgreementDocument::LAYOUT_VERSION ? 'zoho_sign' : 'emailjs',
                'recipient_verification' => 'EMAIL',
            ];
        }

        return $snapshot;
    }

    private function snapshotForAgreement(Pdf $pdf, ArtworkSignatureAgreement $agreement): array
    {
        $layout = $this->agreementLayout($agreement);
        $signer = in_array($layout, [
            V5ProofAgreementDocument::LAYOUT_VERSION,
            V6ProofAgreementDocument::LAYOUT_VERSION,
        ], true) ? [
            'name' => $agreement->signer_name,
            'email' => $agreement->signer_email,
        ] : null;

        return $this->snapshot($pdf, $layout, $signer);
    }

    private function signatureRouteFor(string $layout, string $suffix): string
    {
        if ($layout === V6ProofAgreementDocument::LAYOUT_VERSION) {
            return 'pdf.approval.v6.' . $suffix;
        }
        if ($layout === V5ProofAgreementDocument::LAYOUT_VERSION) {
            return 'pdf.approval.v5.' . $suffix;
        }
        if ($layout === V4ProofAgreementDocument::LAYOUT_VERSION) {
            return 'pdf.approval.v4.' . $suffix;
        }

        return 'pdf.approval.v3.' . $suffix;
    }

    private function hashSnapshot(array $snapshot): string
    {
        $this->sortRecursive($snapshot);
        return hash('sha256', json_encode($snapshot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function agreementLayout(ArtworkSignatureAgreement $agreement): string
    {
        return (string) data_get($agreement->spec_snapshot, 'document_layout', V3ProofAgreementDocument::LAYOUT_VERSION);
    }

    private function completionStatusesFor(ArtworkSignatureAgreement $agreement): array
    {
        return $this->agreementLayout($agreement) === V6ProofAgreementDocument::LAYOUT_VERSION
            ? ['completed']
            : ['completed', 'signed'];
    }

    private function sortRecursive(array &$value): void
    {
        foreach ($value as &$item) {
            if (is_array($item)) {
                $this->sortRecursive($item);
            }
        }
        unset($item);
        if (array_keys($value) !== range(0, count($value) - 1)) {
            ksort($value);
        }
    }

    private function assertExpectedSigner(ArtworkSignatureAgreement $agreement, array $providerRequest): void
    {
        $providerRequestId = trim((string) ($providerRequest['request_id'] ?? ''));
        if ($providerRequestId !== '' && !hash_equals($agreement->provider_request_id, $providerRequestId)) {
            throw new RuntimeException('Zoho Sign completion did not match the expected request.');
        }

        $actions = $providerRequest['actions'] ?? [];
        foreach ($actions as $action) {
            if (($action['action_id'] ?? null) === $agreement->provider_action_id) {
                $providerEmail = strtolower(trim((string) ($action['recipient_email'] ?? '')));
                $actionType = strtoupper(trim((string) ($action['action_type'] ?? '')));
                $actionStatus = strtoupper(trim((string) ($action['action_status'] ?? '')));
                if ($providerEmail
                    && hash_equals($agreement->signer_email, $providerEmail)
                    && ($actionType === '' || $actionType === 'SIGN')
                    && ($actionStatus === '' || $actionStatus === 'SIGNED')) {
                    return;
                }
            }
        }

        throw new RuntimeException('Zoho Sign completion did not match the expected signer.');
    }

    private function supersedeOlderAgreements(Pdf $pdf, string $layout, ?array $signer = null): void
    {
        $sourceUrl = trim((string) ($pdf->b_artwork_file ?: $pdf->file));
        $agreements = ArtworkSignatureAgreement::whereHas('pdf', function ($query) use ($pdf) {
                $query->withoutGlobalScopes()->where('serial', $pdf->serial);
            })
            ->whereIn('status', $this->activeStatuses())
            ->where(function ($query) use ($pdf, $sourceUrl, $layout, $signer) {
                $query->where('pdf_id', '!=', $pdf->id)
                    ->orWhere('proof_version', '!=', max(0, (int) $pdf->file_versions))
                    ->orWhere('source_url', '!=', $sourceUrl)
                    ->orWhereNull('spec_snapshot->document_layout')
                    ->orWhere('spec_snapshot->document_layout', '!=', $layout);
                if (in_array($layout, [
                    V5ProofAgreementDocument::LAYOUT_VERSION,
                    V6ProofAgreementDocument::LAYOUT_VERSION,
                ], true) && !empty($signer['email'])) {
                    $query->orWhere('signer_email', '!=', strtolower(trim((string) $signer['email'])));
                }
            })
            ->get();

        foreach ($agreements as $agreement) {
            $this->markSuperseded($agreement);
        }
    }

    private function matchesCurrentDatabaseRevision(ArtworkSignatureAgreement $agreement): bool
    {
        $pdf = Pdf::withoutGlobalScopes()->find($agreement->pdf_id);
        if (!$pdf || $pdf->trashed() || !$this->isReadyForApproval($pdf)
            || !$this->approvalStatusAllowsSigning($pdf, $this->agreementLayout($agreement))) {
            return false;
        }

        $latestPdfId = Pdf::withoutGlobalScopes()
            ->where('serial', $pdf->serial)
            ->latest('id')
            ->value('id');

        return (int) $latestPdfId === (int) $pdf->id
            && max(0, (int) $pdf->file_versions) === (int) $agreement->proof_version
            && trim((string) ($pdf->b_artwork_file ?: $pdf->file)) === $agreement->source_url;
    }

    /**
     * V3 artwork approval is available only after sales approval while the
     * current artwork file is still pending customer approval.
     */
    public function isReadyForApproval(Pdf $pdf): bool
    {
        return (int) $pdf->status === 0
            && $pdf->sale_rep_approvel === 1
            && !empty($pdf->file);
    }

    private function approvalStatusAllowsSigning(Pdf $pdf, string $layout): bool
    {
        return (int) $pdf->ap_status < $this->approvalStatusTarget($layout);
    }

    private function approvalStatusTarget(string $layout): int
    {
        return in_array($layout, [
            V5ProofAgreementDocument::LAYOUT_VERSION,
            V6ProofAgreementDocument::LAYOUT_VERSION,
        ], true) ? 2 : 1;
    }

    private function clearProviderIdentity(ArtworkSignatureAgreement $agreement): void
    {
        $agreement->provider_request_id = null;
        $agreement->provider_action_id = null;
        $agreement->provider_document_ids = [];
        $agreement->provider_status = null;
        $agreement->provider_payload = null;
        $agreement->status = ArtworkSignatureAgreement::FAILED;
        $agreement->failure_code = 'StaleProviderRequest';
        $agreement->failure_message = 'Previous Zoho request ID was invalid; a new request will be created.';
        $agreement->save();
    }

    private function isInvalidProviderRequestException(Throwable $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return strpos($message, 'invalid request id') !== false
            || strpos($message, 'invalid request_id') !== false
            || (strpos($message, 'retrieve signature request') !== false && strpos($message, 'http 400') !== false);
    }

    private function markSuperseded(ArtworkSignatureAgreement $agreement): void
    {
        $updated = ArtworkSignatureAgreement::whereKey($agreement->id)
            ->whereIn('status', $this->activeStatuses())
            ->update([
                'status' => ArtworkSignatureAgreement::SUPERSEDED,
                'updated_at' => now(),
            ]);

        if (!$updated || !$agreement->provider_request_id) {
            return;
        }

        try {
            RecallSupersededZohoRequest::dispatch($agreement->id)
                ->onConnection(config('zoho_sign.queue_connection'))
                ->onQueue(config('zoho_sign.queue'));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function activeStatuses(): array
    {
        return [
            ArtworkSignatureAgreement::PENDING,
            ArtworkSignatureAgreement::CREATING,
            ArtworkSignatureAgreement::OUT_FOR_SIGNATURE,
            ArtworkSignatureAgreement::FAILED,
        ];
    }
}
