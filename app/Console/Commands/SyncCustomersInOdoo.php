<?php

namespace App\Console\Commands;


use App\EmployeProfile;
use App\Exhibition;
use App\ExhibitionDetail;
use App\Http\Controllers\OdooController;
use App\Models\Customer;
use App\Models\HrmAttendance;
use App\Models\OrderPrint247;
use App\Models\UsCustomerOrderLatestDetails;
use App\RateLog;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Illuminate\Console\Command;
use Swift_SmtpTransport;
use Swift_Mailer;
use Swift_Message;

use Carbon\Carbon;
class SyncCustomersInOdoo extends Command
{
    use Whatsapp;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:sync-customers';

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
        $customers = Customer::whereNull('odoo_id')->where('type','usa')->get();
        if($customers){
            $conn = OdooController::connection();
            if($conn){
                $states = [
                    'AL' => 9,
                    'AK' => 10,
                    'AZ' => 11,
                    'AR' => 12,
                    'CA' => 13,
                    'CO' => 14,
                    'CT' => 15,
                    'DE' => 16,
                    'DC' => 17,
                    'FL' => 18,
                    'GA' => 19,
                    'HI' => 20,
                    'ID' => 21,
                    'IL' => 22,
                    'IN' => 23,
                    'IA' => 24,
                    'KS' => 25,
                    'KY' => 26,
                    'LA' => 27,
                    'ME' => 28,
                    'MT' => 29,
                    'NE' => 30,
                    'NV' => 31,
                    'NH' => 32,
                    'NJ' => 33,
                    'NM' => 34,
                    'NY' => 35,
                    'NC' => 36,
                    'ND' => 37,
                    'OH' => 38,
                    'OK' => 39,
                    'OR' => 40,
                    'MD' => 41,
                    'MA' => 42,
                    'MI' => 43,
                    'MN' => 44,
                    'MS' => 45,
                    'MO' => 46,
                    'PA' => 47,
                    'RI' => 48,
                    'SC' => 49,
                    'SD' => 50,
                    'TN' => 51,
                    'TX' => 52,
                    'UT' => 53,
                    'VT' => 54,
                    'VA' => 55,
                    'WA' => 56,
                    'WV' => 57,
                    'WI' => 58,
                    'WY' => 59,
                    'AS' => 60,
                    'FM' => 61,
                    'GU' => 62,
                    'MH' => 63,
                    'MP' => 64,
                    'PW' => 65,
                    'PR' => 66,
                    'VI' => 67,
                    'AA' => 68,
                    'AE' => 69,
                    'AP' => 70,
                ];
                $data = [];
                foreach($customers as $key => $customer){
                    $data[$key] = ['name' => $customer->company_name, 'email' => $customer->email,'company_id'=>1,'phone'=>$customer->phone,'street'=>$customer->address,'zip'=>$customer->zipcode,'city'=>$customer->city,'country_id'=>233,'customer_rank'=>1];
                    if(!empty($customer->state)){
                        $data[$key]['state_id'] = $states[$customer->state];
                    }
                }
//                dd($customers);
                $response = OdooController::create_res_partner($data);
                $ids = json_decode($response);
                foreach($customers as $key => $customer){
                    $customer->odoo_id = $ids[$key];
                    $customer->save();
                }
            }
        }
    }
}
