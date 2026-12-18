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
use App\Services\Zoho\ZohoCustomerService;
use App\Services\Zoho\ZohoEstimateService;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Illuminate\Console\Command;
use Swift_SmtpTransport;
use Swift_Mailer;
use Swift_Message;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SyncCustomerInZoho extends Command
{
    use Whatsapp;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    //    use Whatsapp;

    protected $signature = 'command:sync-zoho-customer';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description SyncCustomerInZoho';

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

            $zohoCustomerService = new ZohoCustomerService();

            $customers = Customer::select('id', 'zoho_ref_id', 'first_payment_date', 'first_payment', 'sync_with_zoho')->whereNotNull('zoho_ref_id')->whereNotNull('first_payment_date')->where('sync_with_zoho', 0)->limit(100)->get();

            $data = [];
            foreach ($customers as $customer) {
                $data[] = [
                    'Customer_First_Payment' => $customer->first_payment,
                    'Customer_First_Payment_Date' => $customer->first_payment_date,
                    'id' => $customer->zoho_ref_id,
                ];
            }
            $zohoCustomerService->upsert($data);
            

            DB::table('customers')->whereIn('id', $customers->pluck('id'))->update(['sync_with_zoho' => 1]);
        }
    }
}
