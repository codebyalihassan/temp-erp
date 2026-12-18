<?php


namespace App\Traits;


use App\ExhibitionDetail;
use App\User;
use App\WhatsapiDashboard;
use App\WhatsappApiMessage;
use App\WhatsappGroup;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;

trait Customer_Lead
{
    protected function synCustomerWithLead($customer_id = null)
    {
        $customers = DB::table('customers')
            ->selectRaw("
        id,phone_no,mobile,whatsapp, LOWER(email) as email,
        REPLACE(REPLACE(REPLACE(REPLACE(phone_no, '(', ''), ')', ''), ' ', ''), '-', '') as phone_no_simple,
        REPLACE(REPLACE(REPLACE(REPLACE(mobile, '(', ''), ')', ''), ' ', ''), '-', '') as mobile_simple,
        REPLACE(REPLACE(REPLACE(REPLACE(whatsapp, '(', ''), ')', ''), ' ', ''), '-', '') as whatsapp_simple
    ")
            ->where(function ($query) {
                $query->whereNotNull('email')
                    ->orWhereNotNull('phone_no')
                    ->orWhereNotNull('mobile')
                    ->orWhereNotNull('whatsapp');
            });
        if ($customer_id) {
            $customers = $customers->where("id", $customer_id);
        }
        $customers = $customers->get();

        foreach ($customers as $customer) {

            if (!empty($customer->email) || !empty($customer->phone_no) || !empty($customer->mobile) || !empty($customer->whatsapp)) {
                $lead = DB::table("exhibition_details")->select("id", "email", "phone_number", "mobile_no", "whatsApp_no");
                if (!empty($customer->email)) {
                    $lead = $lead->whereRaw("LOWER(email) = ? ", $customer->email);
                }
                $numbers = [$customer->phone_no, $customer->mobile, $customer->whatsapp,$customer->phone_no_simple, $customer->mobile_simple, $customer->whatsapp_simple];
                foreach ($numbers as $number) {
                    if (!empty($number)) {
                        $lead = $lead->orWhere("phone_number", "like", "%{$number}%")
                            ->orWhere("mobile_no", "like", "%{$number}%")
                            ->orWhere("whatsApp_no", "like", "%{$number}%");
                    }
                }
                $lead = $lead->first();
                if ($lead) {
                    DB::table('customers')->where("id", $customer->id)->update(["exhibition_detail_id" => $lead->id]);
                    DB::table('exhibition_details')->where("id", $lead->id)->update(["customer_id" => $customer->id]);
//                    dd($lead, $customer);
                }
            }
        }
    }

    protected function getPreviousLeads()
    {
        $data = json_decode('');
        foreach ($data as $item){
            $detail = DB::table("exhibition_details")->where("p_id",37)->where("email",$item->q_email)->first();
            if(!$detail){
                $detail = [
                    "p_id" => 37,
                    "name" => "Website Lead",
                    "email" => $item->q_email,
                    "phone_number" => $item->q_phone,
                    "f_name" => "Website",
                    "l_name" => "Lead",
                    "assign_id" => 58,
                    "user_id" => 58
                ];
                ExhibitionDetail::create($detail);
            }
        }
    }

}
