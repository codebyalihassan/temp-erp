<?php

namespace App\Traits;

use App\CalendarHoliday;
use Carbon\Carbon;

trait CalculateTimeDuration
{
    function calculateTime($dates)
    {
        $count = count($dates);
        $working_hours = 0;
        for($i = 0; $i < $count; $i+=2){
            $start = $dates[$i];
            $end = $dates[$i+1];
            $time = $this->calculate($start,$end);
            $working_hours = $working_hours + $time;
        }
        $hours = floor($working_hours / 3600);
        $minutes = floor(($working_hours % 3600) / 60);

        $hours = $hours < 10 ? '0' . $hours : $hours;
        $minutes = $minutes < 10 ? '0' . $minutes : $minutes;

        return $hours . ':' . $minutes . ':00';
    }

    function calculate($start, $end)
    {
        $start_datetime = Carbon::parse($start);
        $end_datetime = Carbon::parse($end);

        $year = $start_datetime->format('Y');
        $month = $start_datetime->format('m');

        $calenderHoliday = CalendarHoliday::where('month',$month)->where('year',$year)->first();
        $skip_dates = [];
        if($calenderHoliday && $calenderHoliday->holidays_dates){
            $arr = json_decode($calenderHoliday->holidays_dates);
            foreach ($arr as $day) {
                $date = $year.'-'.$month.'-'.$day;
                $skip_dates[] = $date;
            }
        }
        $working_hours = 0;
        $iteration = 0;
        $total_days = $start_datetime->diffInDays($end_datetime);
        while ($start_datetime <= $end_datetime) {
            if (!in_array($start_datetime->dayOfWeek,[Carbon::SUNDAY]) && !in_array($start_datetime->format('Y-m-d'), $skip_dates)) {
                $office_start = $start_datetime->copy()->setHour(8)->setMinute(0)->setSecond(0);
                $office_end = $start_datetime->copy()->setHour(17)->setMinute(0)->setSecond(0);
                if ($iteration === 0) {
                    $office_start = ($start_datetime);
                }
                if ($iteration === $total_days) {
                    $office_end = $end_datetime;
                }
                $working_hours += $office_end->diffInSeconds($office_start);
            }
            $start_datetime->addDay();
            $iteration++;
        }
        return $working_hours;

    }
}
