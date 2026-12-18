<?php

namespace App\Http\Controllers;

use App\LogsPdf;
use App\Pdf;
use App\QueryDirection;
use App\Jobs\ReconcileArtworkSignatureAgreement;
use App\Models\ArtworkSignatureAgreement;
use App\Services\ArtworkProofService;
use App\Services\ZohoSign\ArtworkSignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class ArtworkProofV4Controller extends ArtworkProofController
{
    private ArtworkProofService $v4Proofs;
    private ArtworkSignatureService $signatures;

    public function __construct(ArtworkProofService $proofs, ArtworkSignatureService $signatures)
    {
        parent::__construct($proofs);
        $this->v4Proofs = $proofs;
        $this->signatures = $signatures;
    }

    public function show(Request $request, $serial = null)
    {
        $data = $this->v4Proofs->findForPublicReview($serial, $request);

        if (!$data) {
            return response()->view('test.artwork-proof-unavailable', [
                'title' => 'Artwork unavailable',
                'message' => "We couldn't find a proof for this approval link. Please check the link or contact your Print247 representative.",
            ], 404);
        }

        $data->loadMissing(['invoice_detail' => function ($query) {
            $query->select('id', 'pdf_id', 'type', 'query_detail_id');
        }]);

        $proof = $this->v4Proofs->present(
            $data,
            (bool) setting('admin.artwork_server_1'),
            (bool) setting('admin.artwork_server_2')
        );
        $proof = $this->useV4DownloadRoutes($proof);
        $proof['specifications'] = $this->v4Specifications($proof['specifications'], $data);
        $proof['access_authorized'] = !$this->signatures->enabled()
            || $this->customerAccessAuthorized($request, (string) $data->serial);
        $proof['can_act'] = $proof['can_act'] && $proof['access_authorized'];
        $selectedDirection = $this->selectedDirection($data);
        $directionOptions = $selectedDirection ? $this->directionOptions($selectedDirection) : collect();
        $signature = $this->signatures->presentation($data, $this->signatureLayout());
        $user = Auth::user();

        return view('test.spec_sheet_v4', compact(
            'data',
            'proof',
            'user',
            'selectedDirection',
            'directionOptions',
            'signature'
        ));
    }

    public function approveArtwork(Request $request, $serial)
    {
        if (!$this->signatures->enabled()) {
            return $this->approveWithoutSignature($request, $serial);
        }

        if (!$this->customerAccessAuthorized($request, (string) $serial)) {
            return response()->json([
                'status' => 'error',
                'message' => 'This approval link is not authorized or has expired. Please open the latest secure link from Print247.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'acknowledgement' => 'accepted',
            'color_acknowledgement' => 'accepted',
        ], [
            'acknowledgement.accepted' => 'Please confirm that you reviewed the artwork and specifications.',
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

        try {
            $result = $this->signatures->start($pdf, $request, $this->signatureLayout());
            if ($result['already_signed']) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'This artwork has already been signed and approved.',
                    'reload' => true,
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Opening the secure Zoho Sign page.',
                'signing_required' => true,
                'redirect_url' => $result['sign_url'],
                'agreement_id' => $result['agreement']->public_id,
            ]);
        } catch (Throwable $exception) {
            report($exception);
            $message = $this->safeSigningFailureMessage($exception);
            $errorReference = substr(hash('sha256', get_class($exception) . '|' . $exception->getMessage()), 0, 12);
            return response()->json([
                'status' => 'error',
                'message' => $message . ' Error reference: ' . $errorReference,
                'error_reference' => $errorReference,
                'code_version' => 'artwork-approval-v4-2026-09-25.3',
            ], 503)->header('X-Artwork-Proof-Version', 'v4-2026-09-25.3');
        }
    }

    private function safeSigningFailureMessage(Throwable $exception): string
    {
        $message = trim(preg_replace('/\s+/', ' ', $exception->getMessage()));
        $safePrefixes = [
            'This proof', 'The customer account', 'The artwork changed', 'This signature request',
            'V4 PDF library is not installed', 'The artwork is not a valid PDF',
            'The artwork pages could not be rendered', 'Unable to create signature request with Zoho Sign',
            'Unable to submit signature request with Zoho Sign', 'Unable to generate embedded signing URL with Zoho Sign',
            'Zoho Sign ', 'ZOHO_SIGN_',
        ];
        if (Str::startsWith($message, $safePrefixes)) {
            return Str::limit($message, 500, '');
        }

        if (stripos($message, 'permission denied') !== false || stripos($message, 'not writable') !== false) {
            return 'V4 could not write its temporary signing files. The server storage permissions must be corrected.';
        }
        if (stripos($message, 'timed out') !== false || stripos($message, 'timeout') !== false) {
            return 'The V4 signing request timed out while contacting the artwork source or Zoho Sign. Please retry once.';
        }

        return 'V4 signing failed (' . class_basename($exception) . '). Check the Laravel log using the error reference shown below.';
    }

    public function requestChanges(Request $request, $serial)
    {
        if ($this->signatures->enabled() && !$this->customerAccessAuthorized($request, (string) $serial)) {
            return response()->json([
                'status' => 'error',
                'message' => 'This approval link is not authorized or has expired. Please open the latest secure link from Print247.',
            ], 403);
        }

        $response = $this->requestV4Changes($request, $serial);
        $payload = method_exists($response, 'getData') ? $response->getData(true) : [];
        if ($response->getStatusCode() === 200 && ($payload['status'] ?? null) === 'success') {
            $pdfId = Pdf::where('serial', $serial)->latest('id')->value('id');
            if ($pdfId) {
                $this->signatures->supersedeActiveForPdf((int) $pdfId);
            }
        }

        return $response;
    }

    private function approveWithoutSignature(Request $request, string $serial)
    {
        $validator = Validator::make($request->all(), [
            'approved_by' => 'required|string|max:191',
            'email' => 'required|email:rfc|max:191',
            'acknowledgement' => 'accepted',
            'color_acknowledgement' => 'accepted',
        ], [
            'approved_by.required' => 'Please enter the name of the person approving this artwork.',
            'email.required' => 'Please enter your email address.',
            'acknowledgement.accepted' => 'Please confirm that you reviewed the artwork and specifications.',
            'color_acknowledgement.accepted' => 'Please acknowledge the on-screen color limitation.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($request, $serial) {
                $pdf = Pdf::where('serial', $serial)->latest('id')->lockForUpdate()->first();
                if (!$pdf) {
                    return ['code' => 404, 'message' => 'Artwork not found.'];
                }

                if ((int) $pdf->ap_status >= 1) {
                    return [
                        'code' => 200,
                        'message' => 'This artwork has already been approved.',
                        'already_processed' => true,
                        'action' => $this->v4LogPayload($this->latestV4CustomerLog($pdf->id, 'approve')),
                    ];
                }

                if (!$this->signatures->isReadyForApproval($pdf)) {
                    return ['code' => 409, 'message' => 'This proof is not currently available for approval.'];
                }

                $log = $this->newV4CustomerLog($request, $pdf, 'approve');
                $pdf->ap_status = 1;
                $pdf->save();

                return [
                    'code' => 200,
                    'message' => 'Artwork approved successfully.',
                    'already_processed' => false,
                    'action' => $this->v4LogPayload($log),
                ];
            });

            return response()->json(
                array_merge(['status' => $result['code'] === 200 ? 'success' : 'error'], $result),
                $result['code']
            );
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'error',
                'message' => 'We could not record your approval. Please try again or contact your Print247 representative.',
            ], 500);
        }
    }

    private function requestV4Changes(Request $request, string $serial)
    {
        $validator = Validator::make($request->all(), [
            'requested_by' => 'required|string|max:191',
            'email' => 'required|email:rfc|max:191',
            'category' => 'nullable|in:text,color,graphics,position,barcode,production,other',
            'comments' => 'required|string|max:5000',
        ], [
            'requested_by.required' => 'Please enter the name of the person requesting changes.',
            'email.required' => 'Please enter your email address.',
            'comments.required' => 'Please describe the changes required.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($request, $serial) {
                $pdf = Pdf::where('serial', $serial)->latest('id')->lockForUpdate()->first();
                if (!$pdf) {
                    return ['code' => 404, 'message' => 'Artwork not found.'];
                }

                if ((int) $pdf->ap_status >= 1) {
                    return ['code' => 409, 'message' => 'Approved artwork can no longer be changed from this link.'];
                }

                if ((int) $pdf->status === 3) {
                    return [
                        'code' => 200,
                        'message' => 'Changes have already been requested for this proof.',
                        'already_processed' => true,
                        'action' => $this->v4LogPayload($this->latestV4CustomerLog($pdf->id, 'revision')),
                    ];
                }

                if (!$this->signatures->isReadyForApproval($pdf)) {
                    return ['code' => 409, 'message' => 'This proof is not currently accepting change requests.'];
                }

                $log = $this->newV4CustomerLog(
                    $request,
                    $pdf,
                    'revision',
                    trim((string) $request->input('comments')),
                    $request->input('category')
                );
                $pdf->status = 3;
                $pdf->save();

                return [
                    'code' => 200,
                    'message' => 'Your change request has been submitted.',
                    'already_processed' => false,
                    'action' => $this->v4LogPayload($log),
                ];
            });

            return response()->json(
                array_merge(['status' => $result['code'] === 200 ? 'success' : 'error'], $result),
                $result['code']
            );
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'error',
                'message' => 'We could not submit your change request. Please try again or contact your Print247 representative.',
            ], 500);
        }
    }

    public function signatureStatus($serial, $agreement)
    {
        $record = $this->agreementForPublicRoute($serial, $agreement);

        return response()->json([
            'status' => 'success',
            'agreement_status' => $record->status,
            'approved' => $record->status === ArtworkSignatureAgreement::SIGNED,
            'terminal' => $record->isTerminal(),
            'message' => $this->signatureStatusMessage($record->status),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function signReturn($serial, $agreement)
    {
        $record = $this->agreementForPublicRoute($serial, $agreement);
        if (!$record->isTerminal()) {
            ReconcileArtworkSignatureAgreement::dispatch($record->id)
                ->onConnection(config('zoho_sign.queue_connection'))
                ->onQueue(config('zoho_sign.queue'));
        }

        return redirect()->route($this->showRoute(), [
            'serial' => $serial,
            'signing' => 'returned',
            'agreement' => $record->public_id,
        ]);
    }

    public function signatureDownload($serial, $agreement, $type)
    {
        $record = $this->agreementForPublicRoute($serial, $agreement);
        abort_unless($record->status === ArtworkSignatureAgreement::SIGNED, 404);

        $path = $type === 'certificate' ? $record->completion_certificate_path : $record->signed_document_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        $extension = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';
        $name = $type === 'certificate' ? 'Zoho Sign Completion Certificate.pdf' : 'Signed Artwork Approval.' . $extension;

        return Storage::disk('local')->download($path, $name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function adminLink($id)
    {
        abort_unless(Auth::check() && checkUserRoles('developer'), 403);
        $pdf = Pdf::findOrFail($id);

        return redirect()->route('pdf.approval.v4.secure', [
            'serial' => $pdf->serial,
            'token' => $this->generateToken($pdf->serial),
        ]);
    }

    public function generatePdfToken(Request $request)
    {
        $id = $this->decodeLongSafeToken((string) $request->token);
        $pdf = Pdf::find($id);
        if (!$pdf) {
            abort(404, 'PDF not found');
        }

        return redirect()->route($this->secureRoute(), [
            'serial' => $pdf->serial,
            'token' => $this->generateToken($pdf->serial),
        ]);
    }

    private function useV4DownloadRoutes(array $proof): array
    {
        foreach ($proof['downloads'] as &$download) {
            $path = (string) parse_url($download['url'], PHP_URL_PATH);
            if (substr($path, -strlen('/pdf/approve-v2/source/file')) !== '/pdf/approve-v2/source/file') {
                continue;
            }

            parse_str((string) parse_url($download['url'], PHP_URL_QUERY), $query);
            $download['url'] = route('pdf.approval.v4.file', $query);
        }
        unset($download);

        return $proof;
    }

    protected function signatureLayout(): string
    {
        return \App\Services\ZohoSign\V4ProofAgreementDocument::LAYOUT_VERSION;
    }

    protected function showRoute(): string
    {
        return 'pdf.approval.v4.show';
    }

    protected function secureRoute(): string
    {
        return 'pdf.approval.v4.secure';
    }

    private function v4Specifications(array $specifications, Pdf $pdf): array
    {
        $baseLabels = [
            'Size',
            'Product / style',
            'Quantity',
            'Material',
            'Printing / colors',
            'Finish',
            'Label type',
        ];

        $rows = collect($specifications)
            ->whereIn('label', $baseLabels)
            ->values()
            ->all();

        if ((int) $pdf->product_type === 3) {
            $rows = array_merge($rows, [
                $this->specificationRow('Direction', $this->selectedDirection($pdf)),
                $this->specificationRow('Core Dia', $pdf->core_dia),
                $this->specificationRow('No of label per roll', $pdf->no_of_label_per_roll),
                $this->specificationRow('Maximum roll dia', $pdf->maximum_roll_dia),
            ]);
        }

        if ((int) $pdf->product === 52) {
            $rows = array_merge($rows, [
                $this->specificationRow('Outer Diameter', $pdf->outer_diameter),
                $this->specificationRow('Core Diameter', $pdf->core_diameter),
                $this->specificationRow('Ups on Roll', $pdf->ups_on_roll),
                $this->specificationRow('Eye Mark', $this->humanise($pdf->eye_mark)),
                $this->specificationRow('Roll Direction', $this->firstValue([$pdf->roll_direction, $pdf->direction])),
            ]);
        }

        if ((int) optional($pdf->invoice_detail)->type === 2) {
            $rows[] = $this->specificationRow('Microns', $this->mylarMicrons($pdf));
        }

        return $rows;
    }

    private function directionOptions(string $selectedDirection)
    {
        $selected = $this->normaliseDirection($selectedDirection);

        return QueryDirection::query()
            ->whereNotNull('img')
            ->orderBy('id')
            ->get(['id', 'name', 'name2', 'value', 'value2', 'tag', 'img'])
            ->map(function (QueryDirection $direction) use ($selected) {
                $aliases = collect([
                    $direction->id,
                    $direction->name,
                    $direction->name2,
                    $direction->value,
                    $direction->value2,
                ])->filter(function ($value) {
                    return $this->hasValue($value);
                })->map(function ($value) {
                    return $this->normaliseDirection((string) $value);
                });

                return [
                    'label' => $direction->name ?: $direction->value ?: $direction->name2,
                    'tag' => $direction->tag,
                    'image' => asset('storage/' . ltrim((string) $direction->img, '/')),
                    'selected' => $aliases->contains($selected),
                ];
            });
    }

    private function specificationRow(string $label, $value): array
    {
        return [
            'label' => $label,
            'value' => $this->hasValue($value) ? $value : 'Not provided',
        ];
    }

    private function mylarMicrons(Pdf $pdf): ?string
    {
        $microns = $pdf->thickness_micron;
        $invoiceDetail = $pdf->invoice_detail;

        if (!$this->hasValue($microns) && $invoiceDetail) {
            $invoiceJson = DB::table($invoiceDetail->getTable())
                ->where('id', $invoiceDetail->getKey())
                ->value('json');
            $invoiceSnapshot = json_decode((string) $invoiceJson, true);

            if (is_array($invoiceSnapshot)) {
                $microns = $invoiceSnapshot['thickness_micro']
                    ?? $invoiceSnapshot['thickness_micron']
                    ?? null;
            }
        }

        if (!$this->hasValue($microns) && $invoiceDetail && $this->hasValue($invoiceDetail->query_detail_id)) {
            $microns = DB::table('us_customer_order_latest_details')
                ->where('id', $invoiceDetail->query_detail_id)
                ->value('thickness_micro');
        }

        if (!$this->hasValue($microns) || !is_scalar($microns)) {
            return null;
        }

        $microns = trim((string) $microns);

        return stripos($microns, 'micron') === false
            ? $microns . ' microns'
            : $microns;
    }

    private function firstValue(array $values)
    {
        foreach ($values as $value) {
            if ($this->hasValue($value)) {
                return $value;
            }
        }

        return null;
    }

    private function hasValue($value): bool
    {
        if ($value === null || is_bool($value) || !is_scalar($value)) {
            return false;
        }

        if (!is_string($value)) {
            return true;
        }

        $value = trim($value);

        return $value !== '' && strcasecmp($value, 'null') !== 0;
    }

    private function selectedDirection(Pdf $pdf)
    {
        return (int) $pdf->product === 52
            ? $this->firstValue([$pdf->roll_direction, $pdf->direction])
            : $this->firstValue([$pdf->direction, $pdf->roll_direction]);
    }

    private function normaliseDirection(string $value): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', $value)));
    }

    private function humanise($value)
    {
        if (!$this->hasValue($value)) {
            return null;
        }

        return ucwords(str_replace(['_', '-'], ' ', (string) $value));
    }

    private function agreementForPublicRoute(string $serial, string $publicId): ArtworkSignatureAgreement
    {
        $record = ArtworkSignatureAgreement::where('public_id', $publicId)
            ->whereHas('pdf', function ($query) use ($serial) {
                $query->where('serial', $serial);
            })
            ->first();
        abort_unless($record, 404);
        if ($this->signatureLayout() === \App\Services\ZohoSign\V4ProofAgreementDocument::LAYOUT_VERSION) {
            abort_unless(data_get($record->spec_snapshot, 'document_layout') === $this->signatureLayout(), 404);
        }

        return $record;
    }

    private function signatureStatusMessage(string $status): string
    {
        $messages = [
            ArtworkSignatureAgreement::PENDING => 'Preparing the signature request.',
            ArtworkSignatureAgreement::CREATING => 'Preparing the signature request.',
            ArtworkSignatureAgreement::OUT_FOR_SIGNATURE => 'Waiting for the signed document to be verified.',
            ArtworkSignatureAgreement::SIGNED => 'The artwork signature was verified and approval is complete.',
            ArtworkSignatureAgreement::DECLINED => 'The signature request was declined.',
            ArtworkSignatureAgreement::CANCELLED => 'The signature request was cancelled.',
            ArtworkSignatureAgreement::EXPIRED => 'The signature request expired.',
            ArtworkSignatureAgreement::FAILED => 'The signature request could not be completed. Please try again or contact support.',
            ArtworkSignatureAgreement::SUPERSEDED => 'A newer proof or change request replaced this signature request.',
            ArtworkSignatureAgreement::SIGNED_SUPERSEDED => 'The signed request belongs to an older proof and did not approve the current artwork.',
        ];

        return $messages[$status] ?? 'Signature status is being verified.';
    }

    private function newV4CustomerLog(
        Request $request,
        Pdf $pdf,
        string $status,
        ?string $description = null,
        ?string $category = null
    ): LogsPdf {
        $log = new LogsPdf();
        $log->pdf_id = $pdf->id;
        $log->user_id = Auth::id();
        $log->user_type = 'Customer';
        $log->status = $status;
        $log->actor_name = trim((string) ($request->input('approved_by') ?: $request->input('requested_by')));
        $log->actor_email = strtolower(trim((string) $request->input('email')));
        $log->ip_address = $request->ip();
        $log->user_agent = Str::limit((string) $request->userAgent(), 500, '');
        $log->description = $description;
        $log->request_category = $category;
        $log->save();

        return $log;
    }

    private function latestV4CustomerLog(int $pdfId, string $status): ?LogsPdf
    {
        return LogsPdf::where('pdf_id', $pdfId)
            ->where('status', $status)
            ->where(function ($query) {
                $query->whereIn('user_type', ['Customer', 'Guest'])
                    ->orWhereNull('user_id');
            })
            ->latest('id')
            ->first();
    }

    private function v4LogPayload(?LogsPdf $log): ?array
    {
        if (!$log) {
            return null;
        }

        $categories = [
            'text' => 'Text / spelling',
            'color' => 'Color',
            'graphics' => 'Image / graphics',
            'position' => 'Size / position',
            'barcode' => 'Barcode / QR code',
            'production' => 'Production specification',
            'other' => 'Other',
        ];

        return [
            'actor' => $log->actor_name ?: 'Customer',
            'date' => $log->created_at ? $log->created_at->format('M j, Y \a\t g:i A T') : null,
            'date_iso' => $log->created_at ? $log->created_at->toIso8601String() : null,
            'description' => $log->description,
            'category' => $log->request_category && isset($categories[$log->request_category])
                ? $categories[$log->request_category]
                : null,
        ];
    }

    private function customerAccessAuthorized(Request $request, string $serial): bool
    {
        if (Auth::check()) {
            return true;
        }

        $expiresAt = (int) $request->session()->get(
            'artwork_proof_access.' . hash('sha256', $serial),
            0
        );

        return $expiresAt >= time();
    }
}
