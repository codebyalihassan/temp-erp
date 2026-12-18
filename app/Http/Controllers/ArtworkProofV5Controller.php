<?php

namespace App\Http\Controllers;

use App\Jobs\ReconcileArtworkSignatureAgreement;
use App\Models\ArtworkSignatureAgreement;
use App\Pdf;
use App\Services\ArtworkProofService;
use App\Services\EmailJs\EmailJsService;
use App\Services\ZohoSign\ArtworkSignatureService;
use App\Services\ZohoSign\V5ProofAgreementDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ArtworkProofV5Controller extends ArtworkProofV4Controller
{
    private ArtworkSignatureService $v5Signatures;
    private EmailJsService $emailJs;

    public function __construct(
        ArtworkProofService $proofs,
        ArtworkSignatureService $signatures,
        EmailJsService $emailJs
    ) {
        parent::__construct($proofs, $signatures);
        $this->v5Signatures = $signatures;
        $this->emailJs = $emailJs;
    }

    public function show(Request $request, $serial = null)
    {
        if ($request->hasValidSignature() && $serial) {
            $this->grantTemporaryAccess($request, (string) $serial);
        }

        $response = parent::show($request, $serial);
        if (!$response instanceof View) {
            return $response;
        }

        $viewData = $response->getData();
        $viewData['proof']['artwork_url'] = $this->v5Url($viewData['proof']['artwork_url'] ?? null);
        foreach ($viewData['proof']['downloads'] ?? [] as &$download) {
            $download['url'] = $this->v5Url($download['url'] ?? null);
        }
        unset($download);
        if ((int) $viewData['data']->ap_status < 2 && $this->v5Signatures->isReadyForApproval($viewData['data'])) {
            $viewData['proof']['status'] = ['key' => 'awaiting', 'label' => 'Awaiting Approval', 'tone' => 'warning'];
            $viewData['proof']['can_act'] = !empty($viewData['proof']['access_authorized']);
        }
        if (!empty($viewData['signature']['enabled'])) {
            $viewData['signature']['can_approve'] = !empty($viewData['signature']['connected'])
                && trim((string) data_get($viewData, 'signature.signer.name')) !== '';
        }

        return response()->view('test.spec_sheet_v5', $viewData)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function approveArtwork(Request $request, $serial)
    {
        if (!$this->accessAuthorized($request, (string) $serial)) {
            return response()->json([
                'status' => 'error',
                'message' => 'This V5 approval link has expired. Open a new link from the admin artwork table.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'acknowledgement' => ['accepted'],
            'color_acknowledgement' => ['accepted'],
        ], [
            'email.required' => 'Please enter the customer email address.',
            'email.email' => 'Please enter a valid customer email address.',
            'acknowledgement.accepted' => 'Please confirm that the artwork and specifications were reviewed.',
            'color_acknowledgement.accepted' => 'Please acknowledge the on-screen color limitation.',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $pdf = Pdf::where('serial', $serial)->latest('id')->first();
        if (!$pdf) {
            return response()->json(['status' => 'error', 'message' => 'Artwork not found.'], 404);
        }
        if (Auth::check() && !$this->hasSessionGrant($request, (string) $serial)) {
            abort_unless(checkUserRoles('admin', 'sales'), 403);
            if (checkUserRoles('sales')) {
                abort_unless(hasRecordEditAccess($pdf->user_id, optional($pdf->customer)), 403);
            }
        }

        $defaultSigner = $this->v5Signatures->signerFor($pdf);
        $signer = [
            'name' => $defaultSigner['name'],
            'email' => strtolower(trim((string) $request->input('email'))),
        ];

        $phase = 'EmailJS configuration check';
        try {
            $this->emailJs->assertConfigured();
            $phase = 'Zoho Sign request creation';
            $result = $this->v5Signatures->start($pdf, $request, $this->signatureLayout(), $signer);
            if ($result['already_signed']) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'This artwork has already been signed and approved.',
                    'reload' => true,
                ]);
            }

            $phase = 'EmailJS invitation delivery';
            $this->emailJs->sendZohoSigningInvitation([
                'to_email' => $signer['email'],
                'to_name' => $signer['name'],
                'signing_url' => $result['sign_url'],
                'job_name' => (string) $pdf->name,
                'artwork_reference' => (string) $pdf->serial,
                'proof_version' => 'V' . max(1, (int) $pdf->file_versions),
            ]);
            $phase = 'delivery audit save';
            $agreement = $result['agreement'];
            $providerPayload = is_array($agreement->provider_payload) ? $agreement->provider_payload : [];
            $providerPayload['_print247_v5_delivery'] = [
                'channel' => 'emailjs',
                'sent_at' => now()->toIso8601String(),
                'recipient_sha256' => hash('sha256', $signer['email']),
                'initiated_by' => Auth::id(),
            ];
            $agreement->provider_payload = $providerPayload;
            $agreement->save();

            return response()->json([
                'status' => 'success',
                'message' => 'The secure Zoho Sign link was emailed to ' . $signer['email'] . '. Email verification is required before signing.',
                'invitation_sent' => true,
                'agreement_id' => $result['agreement']->public_id,
            ]);
        } catch (Throwable $exception) {
            $reference = substr(hash('sha256', get_class($exception) . '|' . $exception->getMessage()), 0, 12);
            Log::error('Artwork approval V5 signing failed.', [
                'error_reference' => $reference,
                'failure_phase' => $phase,
                'exception' => $exception,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $this->safeFailureMessage($exception, $phase) . ' Error reference: ' . $reference,
                'error_reference' => $reference,
                'failure_phase' => $phase,
                'code_version' => 'v5-emailjs-diagnostics-2026-09-26.1',
            ], 503);
        }
    }

    public function requestChanges(Request $request, $serial)
    {
        if (!$this->accessAuthorized($request, (string) $serial)) {
            return response()->json(['status' => 'error', 'message' => 'This V5 approval link has expired.'], 403);
        }
        $pdf = Pdf::where('serial', $serial)->latest('id')->first();
        if (Auth::check() && !$this->hasSessionGrant($request, (string) $serial)) {
            abort_unless($pdf && checkUserRoles('admin', 'sales'), 403);
            if (checkUserRoles('sales')) {
                abort_unless(hasRecordEditAccess($pdf->user_id, optional($pdf->customer)), 403);
            }
        }

        return parent::requestChanges($request, $serial);
    }

    public function downloadPDF($serial)
    {
        /** @var Request $request */
        $request = request();
        abort_unless($this->accessAuthorized($request, (string) $serial), 403, 'This V5 approval link has expired.');
        $pdf = Pdf::where('serial', $serial)->latest('id')->first();
        if (Auth::check() && !$this->hasSessionGrant($request, (string) $serial)) {
            abort_unless($pdf && checkUserRoles('admin', 'sales'), 403);
            if (checkUserRoles('sales')) {
                abort_unless(hasRecordEditAccess($pdf->user_id, optional($pdf->customer)), 403);
            }
        }

        return parent::downloadPDF($serial);
    }

    public function getFile(Request $request)
    {
        $serial = (string) $request->query('serial');
        abort_unless($serial !== '' && $this->accessAuthorized($request, $serial), 403, 'This V5 approval link has expired.');
        $pdf = Pdf::where('serial', $serial)->latest('id')->first();
        if (Auth::check() && !$this->hasSessionGrant($request, $serial)) {
            abort_unless($pdf && checkUserRoles('admin', 'sales'), 403);
            if (checkUserRoles('sales')) {
                abort_unless(hasRecordEditAccess($pdf->user_id, optional($pdf->customer)), 403);
            }
        }

        return parent::getFile($request);
    }

    public function adminLink($id)
    {
        abort_unless(Auth::check() && checkUserRoles('admin', 'sales', 'developer'), 403);
        $pdf = Pdf::findOrFail($id);
        abort_unless($this->v5Signatures->isReadyForApproval($pdf) && (int) $pdf->ap_status < 2, 409, 'This artwork is not ready for customer approval.');
        if (checkUserRoles('sales')) {
            abort_unless(hasRecordEditAccess($pdf->user_id, optional($pdf->customer)), 403);
        }

        return redirect()->to(URL::temporarySignedRoute(
            'pdf.approval.v5.secure',
            now()->addMinutes(30),
            ['serial' => $pdf->serial]
        ));
    }

    public function signatureStatus($serial, $agreement)
    {
        $record = $this->v5Agreement($serial, $agreement);

        return response()->json([
            'status' => 'success',
            'agreement_status' => $record->status,
            'approved' => $record->status === ArtworkSignatureAgreement::SIGNED,
            'terminal' => $record->isTerminal(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function signReturn($serial, $agreement)
    {
        $record = $this->v5Agreement($serial, $agreement);
        if (!$record->isTerminal()) {
            ReconcileArtworkSignatureAgreement::dispatch($record->id)
                ->onConnection(config('zoho_sign.queue_connection'))
                ->onQueue(config('zoho_sign.queue'));
        }

        return response()->view('test.artwork-proof-unavailable', [
            'title' => 'Signature received',
            'message' => 'Thank you. Print247 is verifying the signed document. You may close this page.',
            'closeTab' => true,
        ]);
    }

    public function signatureDownload($serial, $agreement, $type)
    {
        abort_unless(Auth::check() && checkUserRoles('admin', 'sales'), 403);
        $record = $this->v5Agreement($serial, $agreement);
        if (checkUserRoles('sales')) {
            abort_unless(hasRecordEditAccess($record->pdf->user_id, optional($record->pdf->customer)), 403);
        }
        abort_unless($record->status === ArtworkSignatureAgreement::SIGNED, 404);
        $path = $type === 'certificate' ? $record->completion_certificate_path : $record->signed_document_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download(
            $path,
            $type === 'certificate' ? 'Zoho Sign Completion Certificate.pdf' : 'Signed Artwork Approval.pdf',
            ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store, private']
        );
    }

    protected function signatureLayout(): string
    {
        return V5ProofAgreementDocument::LAYOUT_VERSION;
    }

    protected function showRoute(): string
    {
        return 'pdf.approval.v5.secure';
    }

    protected function secureRoute(): string
    {
        return 'pdf.approval.v5.secure';
    }

    private function grantTemporaryAccess(Request $request, string $serial): void
    {
        $signedExpiry = (int) $request->query('expires', 0);
        $expiresAt = min($signedExpiry, time() + 1800);
        if ($expiresAt > time()) {
            $request->session()->put('artwork_proof_access.' . hash('sha256', $serial), $expiresAt);
        }
    }

    private function accessAuthorized(Request $request, string $serial): bool
    {
        return $this->hasSessionGrant($request, $serial) || Auth::check();
    }

    private function hasSessionGrant(Request $request, string $serial): bool
    {
        return (int) $request->session()->get('artwork_proof_access.' . hash('sha256', $serial), 0) >= time();
    }

    private function v5Agreement(string $serial, string $publicId): ArtworkSignatureAgreement
    {
        $record = ArtworkSignatureAgreement::where('public_id', $publicId)
            ->where('spec_snapshot->document_layout', V5ProofAgreementDocument::LAYOUT_VERSION)
            ->whereHas('pdf', function ($query) use ($serial) {
                $query->where('serial', $serial);
            })->first();
        abort_unless($record, 404);

        return $record;
    }

    private function safeFailureMessage(Throwable $exception, string $phase): string
    {
        $message = $this->sanitiseFailureMessage($exception->getMessage());
        if (Str::startsWith($message, ['This proof', 'The customer account', 'The artwork changed', 'This signature request', 'EmailJS', 'Unable to', 'Zoho Sign', 'ZOHO_SIGN_'])) {
            return $phase . ': ' . Str::limit($message, 500, '');
        }

        if ($message === '') {
            $message = 'An empty error was returned by ' . class_basename($exception) . '.';
        }

        return $phase . ' failed (' . class_basename($exception) . '): ' . Str::limit($message, 500, '');
    }

    private function sanitiseFailureMessage(string $message): string
    {
        $message = trim(preg_replace('/\s+/', ' ', $message));
        $message = preg_replace('#(?:[A-Za-z]:[\\\\/]|/)(?:[^\s:]+[\\\\/])+[^\s:]+#', '[server path]', $message);
        $message = preg_replace('/((?:token|secret|authorization|accessToken)\s*[=:]\s*)[^\s,;]+/i', '$1[redacted]', $message);
        $message = preg_replace('/Zoho-oauthtoken\s+[^\s,;]+/i', 'Zoho-oauthtoken [redacted]', $message);

        return $message;
    }

    private function v5Url(?string $url): ?string
    {
        return $url === null ? null : str_replace('/pdf/approve-v4/', '/pdf/approve-v5/', $url);
    }
}
