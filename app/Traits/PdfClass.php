<?php

namespace App\Traits;
//use App\CalculateTimeDuration;

trait DesignerTimeCalculate
{
    use CalculateTimeDuration;

    public function designer_time_calculate($data)
    {
        $dates = $data->designer_time->pluck('status', 'created_at')->toArray();
        if ($dates) {
            $dates = array_keys($dates);
        }
        $check = count($dates) % 2;
        if ($check != 0) {
            $current_date = date('Y-m-d H:i:s');
            $dates[] = $current_date;
        }

        $interval = $this->calculateTime($dates);

        return $interval;


    }

    public function approve_time_calculate($data)
    {
        $dates = [date('Y-m-d H:i:s',strtotime($data->created_at)),date('Y-m-d H:i:s')];
        if($data->approve){
            $dates = [date('Y-m-d H:i:s',strtotime($data->created_at)),date('Y-m-d H:i:s',strtotime($data->approve->created_at))];
        }

        $interval = $this->calculateTime($dates);

        return $interval;


    }
}

class PdfClass
{
    use DesignerTimeCalculate;
}
