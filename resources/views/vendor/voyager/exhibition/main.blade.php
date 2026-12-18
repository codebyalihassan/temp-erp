<?php
$unasigned_count = $row->ex_visitors->where('assign_id',null)->count();
$representative_count = [];
$representativeCounts =[];
foreach ($row->ex_visitors as $visitor) {
    if ($visitor->assign_id!=null) {
        $representative = @$visitor->assign_names->name;
    } else {
        $representative = 'Not Assigned';
    }
    if (!isset($representativeCounts[$representative])) {
        $representativeCounts[$representative] = 0;
    }
    $representativeCounts[$representative]++;
}
?>
<div class="container-fluid bg-light">
    <div class="panel panel-default" style="border-radius: 10px;">

        <div class="panel-body" style="padding: 20px;">
            <div class="pull-right">
                <a type="button" href="{{url("admin/exhibitions/{$row->id}/edit")}}" class="btn btn-default" style="background-color: #ffffff; color: #2c343c;">Edit</a>
{{--                <button type="button"  class="btn btn-default" style="background-color: #ffffff; color: #2c343c;">Edit</button>--}}
            </div>
            <div class="row">

                <a href='{{url("admin/exhibitions/{$row->id}")}}'>
                <div class="col-xs-3 col-sm-2">
                    <img src="{{asset($row->logo)}}" alt="" class="img-responsive" style="width: 100%;">
                </div>
                </a>
                <div class="col-xs-9 col-sm-10">
                    <div class="row">
                        <div class="col-xs-12">
                            <h3> {{$row->name}}</h3>
                            <p> ({{($row->address)}})</p>
                            <p>Date Range:  {{($row->from)}} <span style="font-weight: 800">To</span> {{($row->end)}}</p>
                            <p>Total Leads: {{count(@$row->ex_visitors)}} </p>
                            <p>UnAssigned: {{@$unasigned_count}}</p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-12">
                            <div class="btn-group" role="group">
                                <h3> Sales Representative</h3>
                                @foreach($representativeCounts as $rep_key=> $representative)
                                    <button type="button" class="btn btn-default" style="background-color: #2c343c; color: #ffffff;"> {{$rep_key}} : {{$representative}}</button>
                                @endforeach


                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


{{--<div--}}
{{--    style="width: 100%;background: rgb(234, 234, 234);border: 1px solid grey;border-radius: 5px;height: 230px;margin-top: 20px;">--}}
{{--    <a href='{{url("admin/exhibitions/{$row->id}")}}' style="text-decoration: none">--}}
{{--        <div style="display: flex;position: absolute">--}}

{{--            <div style="width:44%;height: 150px;padding: 20px">--}}
{{--                <img src="{{asset($row->logo)}}" style="width: 80%;height: 80%;">--}}
{{--            </div>--}}
{{--            <div style="width: 60%">--}}
{{--                <h1 style="font-size: 24px;font-weight: 500;margin-top: 10px;text-transform: capitalize;">--}}
{{--                    {{$row->name}}--}}
{{--                </h1>--}}
{{--                <h3 style="margin-top: -9px;font-size: 14px;text-transform: capitalize">--}}
{{--                    ({{($row->address)}})--}}
{{--                </h3>--}}
{{--                <h1 style="font-size: 20px;font-weight: 400;margin-top: 10px;">--}}
{{--                    Date Range:--}}
{{--                </h1>--}}
{{--                <h3 style="margin-top: -9px;font-size: 14px;text-transform: capitalize">--}}
{{--                    {{($row->from)}} <span style="font-weight: 800">To</span> {{($row->end)}}--}}
{{--                </h3>--}}
{{--                <h1 style="font-size: 20px;font-weight: 400;margin-top: 10px;">--}}
{{--                    Total Leads: {{count(@$row->ex_visitors)}}--}}
{{--                </h1>--}}
{{--                <h1 style="font-size: 20px;font-weight: 400;margin-top: 10px;">--}}
{{--                    UnAssigned: {{count(@$unasigned_count)}}--}}

{{--                </h1>--}}

{{--            </div>--}}
{{--            <div style="width: 250px">--}}
{{--                <h2 style="margin-top:15px; margin-bottom:15px; font-size: 14px;text-transform: capitalize">--}}
{{--                    Sales Representative--}}
{{--                </h2>--}}
{{--                <span style="">--}}
{{--                    @foreach($representativeCounts as $rep_key=> $representative)--}}
{{--                        {{$rep_key}} : {{$representative}} <br>--}}
{{--                    @endforeach--}}
{{--                </span>--}}
{{--            </div>--}}
{{--        </div>--}}

{{--    </a>--}}

{{--    <div style="width: 10%;">--}}
{{--        <a href='{{url("admin/exhibitions/{$row->id}/edit")}}'--}}
{{--           style="position: absolute;  right: 30px; transform: translate(-50%,0%)">--}}
{{--            <button--}}
{{--                style="margin-right: 0%;margin-top:100%;background: #337ab7;border-color: #337ab7;color: white;font-weight: 500;box-shadow: none">--}}
{{--                Edit--}}
{{--            </button>--}}
{{--        </a>--}}
{{--    </div>--}}
{{--</div>--}}



