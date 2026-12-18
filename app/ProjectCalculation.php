<?php

namespace App;

use App\Models\Country;
use App\Models\UsCustomerOrderLastest;
use App\Traits\order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;


class ProjectCalculation extends Model {

    protected $appends = ['total_weight', 'shipment_price', 'processing_time'];

    public function layouts()
    {
        return $this->hasMany(XmlLayout::class, 'project_id', 'id')->with('placedObjects');
    }

    public function plan()
    {
        return $this->hasOne(XmlPlan::class, 'id', 'plan_id');
    }

    public function quote()
    {
        return $this->belongsTo(UsCustomerOrderLastest::class, 'query_id')->with("order_Detail");
    }

    public function getTotalWeightAttribute()
    {
        $total_weight = 0;
        $layouts = $this->layouts;
        $newarray = [];
//        dd($layouts);
        foreach ($layouts as $layout) {

            $total_weight = $total_weight + $layout->weight_kg;
        }
//        ddWithUserId(54,$total_weight,$layouts);
//        ddWithUserId(54,$total_weight);
        return $total_weight;
    }

    public function getShipmentPriceAttribute()
    {
        $shipment_type = @$this->layouts[0]->placedObjects[0]->query_detail->ups_service;
        if ($shipment_type && $shipment_type != 5 && $shipment_type != 10) {

            $total_weight = $this->total_weight;
            $country = @$this->xml_machine->country;

            if ($country) {

                $shipmentRate = UpsShipmentService::find($shipment_type);
                if ($shipmentRate) {
                    $total_weight_new = $shipmentRate->unit == "lb" ? $total_weight * 2.20462 : $total_weight;
                } else {
                    $total_weight_new = $total_weight;
                }
                $total_weight_new = (int)$total_weight_new + 1;

                $queryshipmentcost = QueryShipmentCost::where('query_shipment_id', $shipment_type)->where("from", "<=", $total_weight_new)->where("to", ">=", $total_weight_new)->first();


                if ($country == 1) {
                    $rate = $queryshipmentcost->pak_total ?? 0;
                } elseif ($country == 2) {
                    $rate = $queryshipmentcost->china_total ?? 0;
                } elseif ($country == 3) {
                    $rate = $queryshipmentcost->usa_total ?? 0;
                } else {

                    $rate = 0;
                }
//        dd($queryshipmentcost);
                if($shipment_type ==9){
//                    dd($rate);
                    if (@$total_weight_new > 70) {
                        $rate *= $total_weight_new;
                        $rate = $rate * 2;
//                        dd($value_new,$countryRate);
                    }
                    $date = date('Y-m-d');

                    $fuelSubCharge = DhlFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first("rate");
                    if (!$fuelSubCharge) {
                        $fuelSubCharge = DhlFuelSubcharge::latest()->first();
                    }
                    $rate_fuel = $fuelSubCharge->rate;
                    $total = $rate + (($rate / 100) * $rate_fuel);
                   return  $total;
                }
                if ($shipment_type == 2) {
                    $rate *= $total_weight_new;
//                    dd($rate);
                    return $rate;

                } else {
                    if (@$queryshipmentcost->from >150) {
                        $rate *= $total_weight_new;
                    }
                }
//                if(Auth::user()->id == 43){
//                    dump($rate);
//                }
//dd($rate);

                $date = date('Y-m-d');
                $fuelSubCharge = UpsFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first("rate");
                if (!$fuelSubCharge) {
                    $fuelSubCharge = UpsFuelSubcharge::latest()->first();
                }
                $rate_fuel = $fuelSubCharge->rate;
                $fix_rate_misc = FixCharge::where('key_name', 'misc_charge')->first();
                $total_rate = rate_fuel($rate, $fix_rate_misc, $rate_fuel);
//                if(Auth::user()->id == 43){
//                    dd($shipmentRate,$shipment_type,$total_rate);
//                }
                return (int)$total_rate;
            } else {
                return 0;
            }
        }
        return 0;
    }


    public function xml_machine()
    {
        return $this->hasOne(XmlMachine::class, 'id', 'machine_id');
    }

    public function getProcessingTimeAttribute()
    {
        $endTime = date("Y-m-d H:i:s");
        if ($this->status == 5) {
            $endTime = $this->finish_time ?? $this->updated_at;
        }
        $startTime = $this->retry_start_time ?? $this->created_at;
        return getDifferenceInHours($startTime, $endTime);
    }
}
