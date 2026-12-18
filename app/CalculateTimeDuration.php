<?php

namespace App;

use Carbon\Carbon;

trait CalculateTimeDuration
{
    function calculateTime($dates)
    {
//        dd($dates);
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
//        dd($start, $end);
        $start_datetime = Carbon::parse($start);
        $end_datetime = Carbon::parse($end);

        $startYear = $start_datetime->format('Y');
        $startMonth = $start_datetime->format('m');

        $endYear = $end_datetime->format('Y');
        $endMonth = $end_datetime->format('m');
        $skip_dates = [];
        if(!($startYear == $endYear && $startMonth == $endMonth)){
            $calenderHoliday = CalendarHoliday::whereBetween('month',[$startMonth,$endMonth])->whereBetween('year',[$startYear,$endYear])->get();
            foreach($calenderHoliday as $calender){
                if($calender->holidays_dates){
                    $holiday_dates = json_decode($calender->holidays_dates);
                    foreach($holiday_dates as $day){
                        $month = $calender->month < 10 ? '0'.$calender->month : $calender->month;
                        $day = $day < 10 ? '0'.$day : $day;
                        $date = $calender->year.'-'.$month.'-'.$day;
                        $skip_dates[] = $date;
                    }
                }
            }
        }else{
            $calenderHoliday = CalendarHoliday::where('month',$startMonth)->where('year',$startYear)->first();
            if($calenderHoliday && $calenderHoliday->holidays_dates){
                $arr = json_decode($calenderHoliday->holidays_dates);
                foreach ($arr as $day) {
                    $date = $startYear.'-'.$startMonth.'-'.$day;
                    $skip_dates[] = $date;
                }
            }
        }
        $working_hours = 0;
        $iteration = 0;
        $start_day_total = date('Y-m-d',strtotime($start_datetime));
        $end_day_total = date('Y-m-d',strtotime($end_datetime));
        $total_days = Carbon::parse($start_day_total)->diffInDays(Carbon::parse($end_day_total));
//        dd($total_days);
        while (date('Y-m-d',strtotime($start_datetime)) <= date('Y-m-d',strtotime($end_datetime))) {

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
//            dump($start_datetime);
        }
        return $working_hours;
    }
}
