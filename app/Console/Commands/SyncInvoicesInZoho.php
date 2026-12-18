<?php

namespace App\Console\Commands;


use App\EmployeProfile;
use App\Exhibition;
use App\ExhibitionDetail;
use App\Http\Controllers\OdooController;
use App\Models\Customer;
use App\Models\HrmAttendance;
use App\Models\Invoice;
use App\Models\OrderPrint247;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\RateLog;
use App\Services\Zoho\ZohoEstimateService;
use App\Services\Zoho\ZohoInvoiceService;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Illuminate\Console\Command;
use Swift_SmtpTransport;
use Swift_Mailer;
use Swift_Message;

use Carbon\Carbon;

class SyncInvoicesInZoho extends Command
{
    use Whatsapp;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:sync-zoho-invoices';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description HeadOfficeAbsentReport';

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
     * @return mixed
     */
    public function handle()
    {
        if (isDomainLive()) {
            // \Log::info('SyncInvoicesInZoho strat');

            // $manualInv = Invoice::where("po_num", "manual")->where("zoho_ref_id", null)->orderBy("id", "desc")->first();
            // if($manualInv){
            //     $zohoInvoiceService = new ZohoInvoiceService();
            //     $zohoInvoiceService->sendInvoicesToZohoInvoice($manualInv->id);
            // }



            $zohoInvoiceService = new ZohoInvoiceService();
            for ($i = 5; $i > 0; $i--) {
                $response = $zohoInvoiceService->updateInvoice();
                if ($response) {
                    sleep(2);
                } else {
                    break;
                }
            }
            // \Log::info('SyncInvoicesInZoho end');
        }
    }
}
