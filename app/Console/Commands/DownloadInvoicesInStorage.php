<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DownloadInvoicesInStorage extends Command
{

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:download-invoices-in-storage';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description download-invoices-in-storage';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return void
     */

    public function handle()
    {
        \Log::info('start time: '.date('h:i:s'));
        $from = '2026-01-01';
        $to = '2026-05-31';
        $invoices = Invoice::withCommercialInvoiceRelations()
            ->whereBetween('date', [$from, $to])
            ->where('status', 2)
            ->where('payment_status', 2)
            ->where('download', 0)
            ->limit(300)
            ->get();
        foreach($invoices as $invoice){
            $hideSaleRep = true;
            $pdf = makeCommercialInvoicePdf($invoice, $hideSaleRep);
            $pdfFileName = 'Inv-' . $invoice->inv_ref . '.pdf';
            $invoiceDate = Carbon::parse($invoice->date);
            $relativeDir = 'custom-invoices/' . $invoiceDate->format('Y') . '/' . $invoiceDate->format('m');
            $directory = storage_path($relativeDir);
            File::ensureDirectoryExists($directory, 0755, true);
            $pdf->save($directory . DIRECTORY_SEPARATOR . $pdfFileName);
        }
        DB::table('invoices')->whereIn('id', $invoices->pluck('id'))->update(['download' => 1]);
        \Log::info('end time: '.date('h:i:s'));
    }
}
