<?php

namespace App;

use App\Models\VendorPayment;
use App\Services\Odoo\ResPartnerService;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Vendor extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $table = 'vendors';

    protected static function boot()
    {
        parent::boot();

        static::created(function ($vendor) {
            if (isDomainLive()) {
                $data = [
                    'name' => $vendor->vendor_company,
                    'email' => $vendor->email,
                    'company_id' => 1,
                    'country_id' => 233,
                    'supplier_rank' => 1
                ];
                if (!empty($vendor->phone_no) || !empty($vendor->mobile_no)) {
                    $data['phone'] = $vendor->phone_no ?? $vendor->mobile_no;
                }
                if (!empty($vendor->street)) {
                    $data['street'] = $vendor->street;
                }
                if (!empty($vendor->postal_name)) {
                    $data['zip'] = $vendor->postal_name;
                }
                if (!empty($vendor->city)) {
                    $data['city'] = $vendor->city;
                }
                if (!empty($vendor->state)) {
                    $states = State::pluck("code", "name")->toArray();
                    $state = $vendor->state;
                    $statesCode = strlen($state) == 2 ? $state : (array_key_exists($state, $states) ? $states[$state] : "");
                    $states = getOdooStates();
                    if (array_key_exists($statesCode, $states)) {
                        $data['state_id'] = $states[$statesCode];
                    }
                }
                try {
                    $odooResPartner = new ResPartnerService();
                    $response = $odooResPartner->store($data);
                    if (array_key_exists("result", $response)) {
                        $odoo_id = $response["result"];
                        $vendor->odoo_id = $odoo_id;
                        $vendor->save();
                    }
                } catch (\Exception $e) {
                }
            }
        });
    }

}
