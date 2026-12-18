<?php

namespace App\Http\Controllers;

use App\Models\ArtworkKeywordScan;
use App\Models\CliqUser;
use App\Pdf;
use App\Services\ArtworkKeywordScanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ArtworkKeywordScanController extends Controller
{
    /**
     * POST /admin/artwork-keyword-scan/{id}
     * Manual (re)scan. The artwork URL is read from the proof record, never from the request.
     */
    public function scan(Request $request, $id, ArtworkKeywordScanService $service)
    {
        // Same URL as Re-scan. Flagged click posts ?ack=1 so it is not a separate route.
        if ($request->boolean('ack')) {
            return $this->acknowledgeFlag($id);
        }

        if (!checkUserRoles('admin')) {
            return response()->json(['success' => false, 'message' => 'Only admins can run keyword scans.'], 403);
        }

        // Let the progress poll read the database while this OCR request is still running.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $pdf = Pdf::with(['usCustomerOrder', 'customer', 'sale'])->findOrFail($id);

        try {
            $refresh = $request->boolean('refresh');
            $record = $service->scanAndStore($pdf, $refresh);
            // Served from cache right after scanAndStore, so this costs no extra OCR.
            $result = $service->scanPdf($pdf);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            \Log::error('Artwork keyword scan failed', ['pdf_id' => $pdf->id, 'error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => 'OCR scan failed: ' . $e->getMessage()], 500);
        }

        if (count($result['matches']) > 0) {
            $this->storeClickerAndSend($pdf, $record, $refresh);
        }

        return response()->json([
            'success' => true,
            'status' => ArtworkKeywordScan::COMPLETED,
            'serial' => $pdf->serial,
            'found' => count($result['matches']) > 0,
            'result' => $result,
        ]);
    }

    /**
     * GET /admin/artwork-keyword-scan/{id}/report
     * The stored report created automatically after sales-rep approval (shown to QC).
     */
    public function report($id)
    {
        if (!checkUserRoles('admin', 'artwork_qc', 'developer', 'production')) {
            return response()->json(['success' => false, 'message' => 'You are not allowed to view this report.'], 403);
        }

        $pdf = Pdf::withoutGlobalScopes()->findOrFail($id);
        $scan = ArtworkKeywordScan::tableReady() ? ArtworkKeywordScan::where('pdf_id', $pdf->id)->first() : null;

        if (!$scan) {
            return response()->json(['success' => true, 'status' => 'none', 'serial' => $pdf->serial]);
        }

        return response()->json([
            'success' => true,
            'status' => $scan->status,
            'serial' => $pdf->serial,
            'found' => (bool) $scan->has_matches,
            'error' => $scan->error,
            'progress' => ArtworkKeywordScanService::progressFromResult($scan->result),
            'result' => $scan->status === ArtworkKeywordScan::COMPLETED ? $scan->result_array : null,
        ]);
    }

    /**
     * GET /admin/artwork-keyword-scan/{id}/progress
     * Page count and flag state while a scan is still running.
     */
    public function progress($id)
    {
        if (!checkUserRoles('admin', 'artwork_qc', 'developer', 'production')) {
            return response()->json(['success' => false, 'message' => 'You are not allowed to view this report.'], 403);
        }

        $scan = ArtworkKeywordScan::tableReady()
            ? ArtworkKeywordScan::where('pdf_id', $id)->first()
            : null;
        $progress = $scan ? ArtworkKeywordScanService::progressFromResult($scan->result) : null;
        $done = $scan && $scan->status === ArtworkKeywordScan::COMPLETED;
        $keywords = $done
            ? array_values(array_filter(array_map('trim', explode(',', (string) $scan->matched_keywords))))
            : ($progress['keywords'] ?? []);

        return response()->json([
            'success' => true,
            'status' => $scan ? $scan->status : 'none',
            'pages_read' => $progress['pages_read'] ?? 0,
            'total_pages' => $progress['total_pages'] ?? null,
            'flagged' => $done ? (bool) $scan->has_matches : (bool) ($progress['flagged'] ?? false),
            'keywords' => $keywords,
        ]);
    }

    /**
     * POST /admin/artwork-keyword-scan/{id}/flag-click
     * First click on a Flagged badge sends one Cliq message and stores the clicker's Cliq name.
     */
    public function acknowledgeFlag($id)
    {
        if (!checkUserRoles('admin', 'artwork_qc', 'developer', 'production')) {
            return response()->json(['success' => false, 'message' => 'You are not allowed to do this.'], 403);
        }

        if (!ArtworkKeywordScan::tableReady()) {
            return response()->json(['success' => false, 'message' => 'Keyword scan is not ready.'], 422);
        }

        $pdf = Pdf::withoutGlobalScopes()->with(['usCustomerOrder', 'customer', 'sale'])->findOrFail($id);
        $scan = ArtworkKeywordScan::where('pdf_id', $pdf->id)->first();

        if (!$scan || !$scan->has_matches || $scan->status !== ArtworkKeywordScan::COMPLETED) {
            return response()->json(['success' => true, 'sent' => false]);
        }

        if ($scan->flag_clicked_at) {
            return response()->json([
                'success' => true,
                'sent' => false,
                'name' => $scan->flag_clicked_name,
            ]);
        }

        $user = Auth::user();
        $name = $this->cliqName($user);

        $claimed = ArtworkKeywordScan::where('id', $scan->id)
            ->whereNull('flag_clicked_at')
            ->update([
                'flag_clicked_by' => $user ? $user->id : null,
                'flag_clicked_name' => $name !== '' ? mb_substr($name, 0, 191) : null,
                'flag_clicked_at' => now(),
            ]);

        if (!$claimed) {
            $scan->refresh();

            return response()->json([
                'success' => true,
                'sent' => false,
                'name' => $scan->flag_clicked_name,
            ]);
        }

        $this->sendFlagCliq($pdf, $scan, $name, $user ? $user->id : null, false);

        return response()->json([
            'success' => true,
            'sent' => true,
            'name' => $name,
        ]);
    }

    /**
     * Re-scan that still finds a keyword sends the channel message again and keeps this clicker's Cliq name.
     */
    private function storeClickerAndSend(Pdf $pdf, ArtworkKeywordScan $scan, bool $rescan): void
    {
        $user = Auth::user();
        $name = $this->cliqName($user);

        if ($scan->exists) {
            $scan->flag_clicked_by = $user ? $user->id : null;
            $scan->flag_clicked_name = $name !== '' ? mb_substr($name, 0, 191) : null;
            $scan->flag_clicked_at = now();
            $scan->save();
        }

        $this->sendFlagCliq($pdf, $scan, $name, $user ? $user->id : null, $rescan);
    }

    private function cliqName($user): string
    {
        if (!$user) {
            return '';
        }

        $cliq = CliqUser::where('user_id', $user->id)->first();
        $name = trim((string) ($cliq->display_name ?? ''));
        if ($name === '') {
            $name = trim((string) ($cliq->name ?? ''));
        }
        if ($name === '') {
            $name = trim((string) $user->name);
        }

        return $name;
    }

    private function sendFlagCliq(Pdf $pdf, ArtworkKeywordScan $scan, string $clickerName, ?int $clickerId, bool $rescan): void
    {
        app(ArtworkKeywordScanService::class)->sendFlagMessage($pdf, $scan, $clickerName, $clickerId, $rescan, false);
    }
}
