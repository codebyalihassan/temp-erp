<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\FileType;
use App\Models\InvoiceWeeklyPo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;

class InvoiceWeeklyPoController extends Controller
{
    public function index()
    {
        return view('vendor.voyager.invoice-weekly-po.browse');
    }

    public function getTableData(Request $request)
    {
        $weeklyPos = InvoiceWeeklyPo::with('details')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($weeklyPo) {
                $weeklyPo->total = $weeklyPo->details->sum('line_total');
                return $weeklyPo;
            });

        $html = view('vendor.voyager.invoice-weekly-po.table', compact('weeklyPos'))->render();

        return response()->json([
            'status' => 'success',
            'html' => $html,
        ]);
    }

    public function getDetails(Request $request, $id)
    {
        $typeColors = FileType::pluck('color', 'name')->toArray();
        $weeklyPo = InvoiceWeeklyPo::with([
            'details.invoice',
            'details.invoiceDetail'
        ])->findOrFail($id);

        // Group details directly by invoice_id
        $groupedDetails = $weeklyPo->details->groupBy('invoice_id');

        $html = view('vendor.voyager.invoice-weekly-po.details-modal', compact('weeklyPo', 'groupedDetails', 'typeColors'))->render();

        return response()->json([
            'status' => 'success',
            'html' => $html,
        ]);
    }

    public function showPdf($id)
    {
        $typeColors = FileType::pluck('color', 'name')->toArray();
        $weeklyPo = InvoiceWeeklyPo::with([
            'details.invoice.customer',
            'details.invoiceDetail'
        ])->findOrFail($id);

        // Group details directly by invoice_id
        $groupedDetails = $weeklyPo->details->groupBy('invoice_id');

        // Get company info from first invoice's customer, or default to company_id = 1
        $firstInvoice = $weeklyPo->details->first()->invoice;
        $company_id = @$firstInvoice->customer->company_id ?? 1;
        $company = \App\Models\BusinessCompany::find($company_id);
        if (@$_REQUEST['pdf'] == 1) {
            return view('vendor.voyager.invoice-weekly-po.pdf', compact('weeklyPo', 'groupedDetails', 'typeColors', 'company', 'company_id'));
        }

        $pdf = Pdf::loadView('vendor.voyager.invoice-weekly-po.pdf', compact('weeklyPo', 'groupedDetails', 'typeColors', 'company', 'company_id'));
        $pdf = Pdf::loadView('vendor.voyager.invoice-weekly-po.pdf', compact('weeklyPo', 'groupedDetails', 'typeColors', 'company', 'company_id'));

        return $pdf->stream("{$weeklyPo->ref_no}.pdf");
    }


    public function downloadPO($id)
    {
        $typeColors = FileType::pluck('color', 'name')->toArray();

        $weeklyPo = InvoiceWeeklyPo::with([
            'details.invoice.customer',
            'details.invoiceDetail'
        ])->findOrFail($id);

        $groupedDetails = $weeklyPo->details->groupBy('invoice_id');

        $firstInvoice = $weeklyPo->details->first()->invoice;
        $company_id = optional($firstInvoice->customer)->company_id ?? 1;
        $company = \App\Models\BusinessCompany::find($company_id);

        // If just preview (HTML)
        if (request('pdf') == 1) {
            return view(
                'vendor.voyager.invoice-weekly-po.pdf',
                compact('weeklyPo', 'groupedDetails', 'typeColors', 'company', 'company_id')
            );
        }

        // Generate PDF
        $pdf = Pdf::loadView(
            'vendor.voyager.invoice-weekly-po.pdf',
            compact('weeklyPo', 'groupedDetails', 'typeColors', 'company', 'company_id')
        );

        // Directory path
        $directory = storage_path('app/public/weekly-pos-'.date("Y"));
        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        // File path
        $fileName = "{$weeklyPo->ref_no}.pdf";
        $filePath = $directory . '/' . $fileName;

        // Save PDF
        $pdf->save($filePath);

        // Optional: also stream to browser
        return $pdf->stream($fileName);
    }

    public function downloadAll()
    {
        $typeColors = FileType::pluck('color', 'name')->toArray();
        
        // Get all weekly POs
        $weeklyPos = InvoiceWeeklyPo::with([
            'details.invoice.customer',
            'details.invoiceDetail'
        ])->orderBy('id', 'desc')->get();

        if ($weeklyPos->isEmpty()) {
            return redirect()->back()->with(['message' => 'No weekly POs found to download', 'alert-type' => 'error']);
        }

        // Create temporary directory for storing PDFs for zip
        $year = 2025;
        $tempDir = storage_path('app/public/temp-weekly-pos-' . time());
        if (!File::exists($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }

        // Generate PDFs for all weekly POs
        foreach ($weeklyPos as $weeklyPo) {
            if ($weeklyPo->details->isEmpty()) {
                continue; // Skip if no details
            }
            
            $groupedDetails = $weeklyPo->details->groupBy('invoice_id');
            
            $firstInvoice = $weeklyPo->details->first()->invoice;
            $company_id = optional($firstInvoice->customer)->company_id ?? 1;
            $company = \App\Models\BusinessCompany::find($company_id);

            // Generate PDF
            $pdf = Pdf::loadView(
                'vendor.voyager.invoice-weekly-po.pdf',
                compact('weeklyPo', 'groupedDetails', 'typeColors', 'company', 'company_id')
            );

            // Save PDF
            $fileName = "{$weeklyPo->ref_no}.pdf";
            $filePath = $tempDir . '/' . $fileName;
            $pdf->save($filePath);
        }

        // Check if we have any PDF files
        $files = File::files($tempDir);
        if (empty($files)) {
            File::deleteDirectory($tempDir);
            return redirect()->back()->with(['message' => 'No PDF files generated to zip', 'alert-type' => 'error']);
        }

        // Create ZIP file
        $zipFileName = "weekly-pos-{$year}.zip";
        $zipFilePath = storage_path('app/public/' . $zipFileName);

        $zip = new \ZipArchive();
        if ($zip->open($zipFilePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === TRUE) {
            // Add all PDF files to zip
            foreach ($files as $file) {
                $zip->addFile($file->getPathname(), $file->getFilename());
            }
            $zip->close();
            
            // Clean up temporary PDF files directory
            File::deleteDirectory($tempDir);
        } else {
            // Clean up temp directory even on failure
            File::deleteDirectory($tempDir);
            return redirect()->back()->with(['message' => 'Failed to create zip file', 'alert-type' => 'error']);
        }

        // Download the zip file
        if (File::exists($zipFilePath)) {
            return response()->download($zipFilePath, $zipFileName)->deleteFileAfterSend(true);
        } else {
            return redirect()->back()->with(['message' => 'Zip file not found', 'alert-type' => 'error']);
        }
    }
}
