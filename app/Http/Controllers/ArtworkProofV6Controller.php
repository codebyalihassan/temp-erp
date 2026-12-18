<?php

namespace App\Http\Controllers;

use App\Jobs\ReconcileArtworkSignatureAgreement;
use App\Models\ArtworkSignatureAgreement;
use App\Pdf;
use App\Services\ArtworkProofService;
use App\Services\ZohoSign\ArtworkSignatureService;
use App\Services\ZohoSign\V6ProofAgreementDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ArtworkProofV6Controller extends ArtworkProofV4Controller
{
    private ArtworkSignatureService $v6Signatures;

    public function __construct(ArtworkProofService $proofs, ArtworkSignatureService $signatures)
    {
        parent::__construct($proofs, $signatures);
        $this->v6Signatures = $signatures;
    }

    public function show(Request $request, $serial = null)
    {
        if ($request->hasValidSignature() && $serial) {
            $this->grantTemporaryAccess($request, (string) $serial);
        }

        $view = parent::show($request, $serial);
        if (!$view instanceof View) {
            return $view;
        }

        $data = $view->getData();
        $data['proof']['artwork_url'] = $this->v6Url($data['proof']['artwork_url'] ?? null);
        foreach ($data['proof']['downloads'] ?? [] as &$download) {
            $download['url'] = $this->v6Url($download['url'] ?? null);
        }
        unset($download);

        if ((int) $data['data']->ap_status < 2 && $this->v6Signatures->isReadyForApproval($data['data'])) {
            $data['proof']['status'] = ['key' => 'awaiting', 'label' => 'Awaiting Approval', 'tone' => 'warning'];
            $data['proof']['can_act'] = !empty($data['proof']['access_authorized']);
        }
        if (!empty($data['signature']['enabled'])) {
            $data['signature']['can_approve'] = !empty($data['signature']['connected'])
                && trim((string) data_get($data, 'signature.signer.name')) !== '';
        }

        return response()->view('test.spec_sheet_v6', $data)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function approveArtwork(Request $request, $serial)
    {
        if (!$this->accessAuthorized($request, (string) $serial)) {
            return response()->json([
                'status' => 'error',
                'message' => 'This V6 approval link has expired. Open a new link from the admin artwork table.',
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
        $this->authorizeStaffRecord($request, $pdf, (string) $serial);

        $defaultSigner = $this->v6Signatures->signerFor($pdf);
        $signer = [
            'name' => $defaultSigner['name'],
            'email' => strtolower(trim((string) $request->input('email'))),
        ];

        try {
            $result = $this->v6Signatures->start($pdf, $request, $this->signatureLayout(), $signer);
            if ($result['already_signed']) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'This artwork has already been signed and approved.',
                    'reload' => true,
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Zoho Sign accepted the request and will email the signing invitation to ' . $signer['email'] . '.',
                'invitation_sent' => true,
                'delivery_channel' => 'zoho_sign',
                'agreement_id' => $result['agreement']->public_id,
            ]);
        } catch (Throwable $exception) {
            $reference = substr(hash('sha256', get_class($exception) . '|' . $exception->getMessage()), 0, 12);
            Log::channel('zoho-sign')->error('Artwork approval V6 submission failed.', [
                'error_reference' => $reference,
                'pdf_id' => $pdf->id,
                'exception' => $exception,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $this->safeFailureMessage($exception) . ' Error reference: ' . $reference,
                'error_reference' => $reference,
                'code_version' => 'v6-zoho-email-2026-09-26.1',
            ], 503);
        }
    }

    public function requestChanges(Request $request, $serial)
    {
        if (!$this->accessAuthorized($request, (string) $serial)) {
            return response()->json(['status' => 'error', 'message' => 'This V6 approval link has expired.'], 403);
        }
        $pdf = Pdf::where('serial', $serial)->latest('id')->first();
        $this->authorizeStaffRecord($request, $pdf, (string) $serial);

        return parent::requestChanges($request, $serial);
    }

    public function downloadPDF($serial)
    {
        $request = request();
        abort_unless($this->accessAuthorized($request, (string) $serial), 403, 'This V6 approval link has expired.');
        $pdf = Pdf::where('serial', $serial)->latest('id')->first();
        $this->authorizeStaffRecord($request, $pdf, (string) $serial);

        return parent::downloadPDF($serial);
    }

    public function getFile(Request $request)
    {
        $serial = (string) $request->query('serial');
        abort_unless($serial !== '' && $this->accessAuthorized($request, $serial), 403, 'This V6 approval link has expired.');
        $pdf = Pdf::where('serial', $serial)->latest('id')->first();
        $this->authorizeStaffRecord($request, $pdf, $serial);

        return parent::getFile($request);
    }

    public function adminLink($id)
    {
        abort_unless(Auth::check() && checkUserRoles('admin', 'sales'), 403);
        $pdf = Pdf::findOrFail($id);
        abort_unless($this->v6Signatures->isReadyForApproval($pdf) && (int) $pdf->ap_status < 2, 409, 'This artwork is not ready for customer approval.');
        if (checkUserRoles('sales')) {
            abort_unless(hasRecordEditAccess($pdf->user_id, optional($pdf->customer)), 403);
        }

        return redirect()->to(URL::temporarySignedRoute(
            'pdf.approval.v6.secure',
            now()->addMinutes(30),
            ['serial' => $pdf->serial]
        ));
    }

    public function signatureStatus($serial, $agreement)
    {
        $record = $this->v6Agreement($serial, $agreement);

        return response()->json([
            'status' => 'success',
            'agreement_status' => $record->status,
            'provider_status' => $record->provider_status,
            'approved' => $record->status === ArtworkSignatureAgreement::SIGNED,
            'terminal' => $record->isTerminal(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function signReturn($serial, $agreement)
    {
        $record = $this->v6Agreement($serial, $agreement);
        if (!$record->isTerminal()) {
            ReconcileArtworkSignatureAgreement::dispatch($record->id)
                ->onConnection(config('zoho_sign.queue_connection'))
                ->onQueue(config('zoho_sign.queue'));
        }

        return response()->view('test.artwork-proof-unavailable', [
            'title' => 'Signature received',
            'message' => 'Thank you. Print247 is verifying the completed signing request. You may close this page.',
            'closeTab' => true,
        ]);
    }

    public function signatureDownload($serial, $agreement, $type)
    {
        abort_unless(Auth::check() && checkUserRoles('admin', 'sales'), 403);
        $record = $this->v6Agreement($serial, $agreement);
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
        return V6ProofAgreementDocument::LAYOUT_VERSION;
    }

    protected function showRoute(): string
    {
        return 'pdf.approval.v6.secure';
    }

    private function authorizeStaffRecord(Request $request, ?Pdf $pdf, string $serial): void
    {
        if (!Auth::check() || $this->hasSessionGrant($request, $serial)) {
            return;
        }
        abort_unless($pdf && checkUserRoles('admin', 'sales'), 403);
        if (checkUserRoles('sales')) {
            abort_unless(hasRecordEditAccess($pdf->user_id, optional($pdf->customer)), 403);
        }
    }

    private function grantTemporaryAccess(Request $request, string $serial): void
    {
        $expiresAt = min((int) $request->query('expires', 0), time() + 1800);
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

    private function v6Agreement(string $serial, string $publicId): ArtworkSignatureAgreement
    {
        $record = ArtworkSignatureAgreement::where('public_id', $publicId)
            ->where('spec_snapshot->document_layout', V6ProofAgreementDocument::LAYOUT_VERSION)
            ->whereHas('pdf', function ($query) use ($serial) {
                $query->where('serial', $serial);
            })->first();
        abort_unless($record, 404);

        return $record;
    }

    private function safeFailureMessage(Throwable $exception): string
    {
        $message = trim(preg_replace('/\s+/', ' ', $exception->getMessage()));
        if (Str::startsWith($message, [
            'This proof', 'The customer account', 'The artwork changed', 'This signature request',
            'Unable to', 'Zoho Sign', 'ZOHO_SIGN_',
        ])) {
            return Str::limit($message, 500, '');
        }

        return 'V6 could not submit the secure signing request (' . class_basename($exception) . ').';
    }

    private function v6Url(?string $url): ?string
    {
        return $url === null ? null : str_replace('/pdf/approve-v4/', '/pdf/approve-v6/', $url);
    }
}
