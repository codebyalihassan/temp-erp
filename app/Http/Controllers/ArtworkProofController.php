<?php

namespace App\Http\Controllers;

use App\LogsPdf;
use App\Pdf;
use App\Services\ArtworkProofService;
use App\Traits\GenerateEncodedToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class ArtworkProofController extends Controller
{
    use GenerateEncodedToken;

    private ArtworkProofService $proofs;

    public function __construct(ArtworkProofService $proofs)
    {
        $this->proofs = $proofs;
    }

    public function show(Request $request, $serial = null)
    {
        $data = $this->proofs->findForPublicReview($serial, $request);

        if (!$data) {
            return response()->view('test.artwork-proof-unavailable', [
                'title' => 'Artwork unavailable',
                'message' => "We couldn't find a proof for this approval link. Please check the link or contact your Print247 representative.",
            ], 404);
        }

        $proof = $this->proofs->present(
            $data,
            (bool) setting('admin.artwork_server_1'),
            (bool) setting('admin.artwork_server_2')
        );
        $user = Auth::user();

        return view('test.spec_sheet_v2', compact('data', 'proof', 'user'));
    }

    public function approveArtwork(Request $request, $serial)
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
                    $existing = $this->latestCustomerLog($pdf->id, 'approve');
                    return [
                        'code' => 200,
                        'message' => 'This artwork has already been approved.',
                        'already_processed' => true,
                        'action' => $this->logPayload($existing),
                    ];
                }

                if ((int) $pdf->status !== 1) {
                    return [
                        'code' => 409,
                        'message' => 'This proof is not currently available for approval.',
                    ];
                }

                $log = $this->newCustomerLog($request, $pdf, 'approve');
                $pdf->ap_status = 1;
                $pdf->save();

                return [
                    'code' => 200,
                    'message' => 'Artwork approved successfully.',
                    'already_processed' => false,
                    'action' => $this->logPayload($log),
                ];
            });

            return response()->json(array_merge(['status' => $result['code'] === 200 ? 'success' : 'error'], $result), $result['code']);
        } catch (Throwable $exception) {
            report($exception);
            return response()->json([
                'status' => 'error',
                'message' => 'We could not record your approval. Please try again or contact your Print247 representative.',
            ], 500);
        }
    }

    public function requestChanges(Request $request, $serial)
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
                $pdf = Pdf::where('serial', $serial)->lockForUpdate()->first();
                if (!$pdf) {
                    return ['code' => 404, 'message' => 'Artwork not found.'];
                }

                if ((int) $pdf->ap_status >= 1) {
                    return ['code' => 409, 'message' => 'Approved artwork can no longer be changed from this link.'];
                }

                if ((int) $pdf->status === 3) {
                    $existing = $this->latestCustomerLog($pdf->id, 'revision');
                    return [
                        'code' => 200,
                        'message' => 'Changes have already been requested for this proof.',
                        'already_processed' => true,
                        'action' => $this->logPayload($existing),
                    ];
                }

                if ((int) $pdf->status !== 1) {
                    return [
                        'code' => 409,
                        'message' => 'This proof is not currently accepting change requests.',
                    ];
                }

                $log = $this->newCustomerLog(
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
                    'action' => $this->logPayload($log),
                ];
            });

            return response()->json(array_merge(['status' => $result['code'] === 200 ? 'success' : 'error'], $result), $result['code']);
        } catch (Throwable $exception) {
            report($exception);
            return response()->json([
                'status' => 'error',
                'message' => 'We could not submit your change request. Please try again or contact your Print247 representative.',
            ], 500);
        }
    }

    public function downloadPDF($serial)
    {
        $data = Pdf::where('serial', $serial)->latest('id')->first();
        if (!$data) {
            return response()->view('test.artwork-proof-unavailable', [
                'title' => 'Artwork unavailable',
                'message' => "We couldn't find the requested proof.",
            ], 404);
        }

        $pdfUrl = $data->b_artwork_file ?: $data->file;
        if (!$this->proofs->isSafeRemoteUrl($pdfUrl)) {
            return response()->view('test.artwork-proof-unavailable', [
                'title' => 'Artwork unavailable',
                'message' => "We couldn't load this proof. Please contact your Print247 representative.",
            ], 404);
        }

        $baseName = Str::ascii($data->name ?: 'Artwork Proof');
        $baseName = trim((string) preg_replace('/[^a-zA-Z0-9 _-]+/', '', $baseName));
        $fileName = ($baseName ?: 'Artwork Proof') . '.pdf';

        try {
            $response = Http::withHeaders(['User-Agent' => 'Print247 Artwork Proof Portal'])
                ->withOptions(['verify' => false, 'allow_redirects' => true])
                ->timeout(45)
                ->get($pdfUrl);

            if (!$response->successful()) {
                throw new \RuntimeException('Remote artwork request failed.');
            }

            return response($response->body(), 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"')
                ->header('X-Content-Type-Options', 'nosniff');
        } catch (Throwable $exception) {
            report($exception);
            return response()->view('test.artwork-proof-unavailable', [
                'title' => 'Download unavailable',
                'message' => "We couldn't download this proof right now. Please try again or contact your Print247 representative.",
            ], 502);
        }
    }

    public function getFile(Request $request)
    {
        $validator = Validator::make($request->query(), [
            'serial' => 'required|string|max:100',
            'link' => 'required|string|max:2048',
            'sName' => 'required|in:pos,imp,imp1,imp3',
        ]);

        if ($validator->fails()) {
            abort(404);
        }

        $pdf = Pdf::with('usCustomerOrder')
            ->where('serial', $request->query('serial'))
            ->latest('id')
            ->first();
        if (!$pdf || !$this->proofs->sourceFileBelongsTo($pdf, (string) $request->query('link'), (string) $request->query('sName'))) {
            abort(404);
        }

        $query = http_build_query([
            'link' => $request->query('link'),
            'sName' => $request->query('sName'),
        ]);

        return redirect('http://upload.print247.us/test.html?' . $query);
    }

    public function adminLink($id)
    {
        abort_unless(Auth::check() && checkUserRoles('developer'), 403);
        $pdf = Pdf::findOrFail($id);

        return redirect()->route('pdf.approval.v2.secure', [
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

        return redirect()->route('pdf.approval.v2.secure', [
            'serial' => $pdf->serial,
            'token' => $this->generateToken($pdf->serial),
        ]);
    }

    private function newCustomerLog(
        Request $request,
        Pdf $pdf,
        string $status,
        ?string $description = null,
        ?string $category = null
    ): LogsPdf
    {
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

    private function latestCustomerLog(int $pdfId, string $status): ?LogsPdf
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

    private function logPayload(?LogsPdf $log): ?array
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
}
