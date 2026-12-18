<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Storage;

class OrderFormService
{

    public function syncOrderFormDetailColumnSave($order_taking_details,$queryDetail)
    {





                 $order_taking_details->barrier_material=@$queryDetail->barrier_material;
                $order_taking_details->detail_type=@$queryDetail->type;
                $order_taking_details->color=@$queryDetail->color;
                $order_taking_details->shipping=@$queryDetail->shipping;
                $order_taking_details->ups_service=@$queryDetail->ups_service;
                $order_taking_details->thickness_micro=@$queryDetail->thickness_micro;
                $order_taking_details->thickness_mil=@$queryDetail->thickness_mil;
                $order_taking_details->direction=@$queryDetail->direction;
                $order_taking_details->core_dia=@$queryDetail->core_dia;
                $order_taking_details->no_of_label_per_roll=@$queryDetail->no_of_label_per_roll;
                $order_taking_details->maximum_roll_dia=@$queryDetail->maximum_roll_dia;
                $order_taking_details->hanghole=@$queryDetail->hanghole;
                $order_taking_details->hole=@$queryDetail->hole;
                $order_taking_details->tear_notch=@$queryDetail->tear_notch;
                $order_taking_details->printing_process=@$queryDetail->first;
                $order_taking_details->standard_process=@$queryDetail->pasting;
                $order_taking_details->lamination=@$queryDetail->glass;
                $order_taking_details->extra_finishes=@$queryDetail->extra_finishes;
                $order_taking_details->zipper=@$queryDetail->zipper;
                $order_taking_details->area=@$queryDetail->area;
                $order_taking_details->cad_pdf_id=@$queryDetail->pdf_id;
                $order_taking_details->previous_order_ref=@$queryDetail->previous_order_ref;




    }


}
