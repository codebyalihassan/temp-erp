<?php

namespace App\Traits;


use App\FinishingOption;
use App\Models\UsShipmentTracking;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;
use TheSeer\Tokenizer\Exception;
use \SoapClient;
use \SoapHeader;

trait PlanCalculate
{




    public function getAllFinish($layout)
    {
        $finishall = [];
        $x = 0;
        foreach ($layout->placedObjects as $singleplaceobject) {
            foreach ($singleplaceobject->query_detail->all_finishing as $singlefinish) {
                $finishall[$x++] = $singlefinish->finishing_id;
            }
        }
        $finishall = array_unique($finishall);








        return $finishall;
    }


}
