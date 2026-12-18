<style>
    td{
        text-align: center;
    }
</style>

<table class="table table-hover ">
    <tbody>
@foreach($query->order_Detail as $key=>$singledetail)
@php
$wps=json_decode($singledetail->wps);
$weight=json_decode($singledetail->single_unit_weight);

@endphp
    <tr ><td colspan="4" style="text-align: center;font-weight: 800">Project {{$key+1}}</td> </tr>
    <tr ><td style="font-weight: 800">Name</td><td colspan="2">{{$singledetail->job_name}}</td><td style="font-weight: 800"> {{@$weight[0]}} g</td></tr>
     <tr ><td>#</td><td style="font-weight: 800">T1</td><td style="font-weight: 800">T2</td><td style="font-weight: 800">T3</td></tr>
     <tr ><td style="font-weight: 800">Qty</td><td>{{array_sum(json_decode($singledetail->sku_qty1))}}</td><td>{{array_sum(json_decode($singledetail->sku_qty2))}}</td><td>{{array_sum(json_decode($singledetail->sku_qty3))}}</td></tr>
     <tr ><td style="font-weight: 800">WPS</td><td>{{@$wps[0]}} kg</td><td>{{@$wps[1]}} kg</td><td>{{@$wps[2]}} kg</td></tr>
     <tr ><td style="font-weight: 800">Calculated</td><td>{{$singledetail->actual_cost1}}</td><td>{{$singledetail->actual_cost2}}</td><td>{{$singledetail->actual_cost3}}</td></tr>
     <tr ><td style="font-weight: 800">Suggested</td><td>{{$singledetail->unit_cost1}}</td><td>{{$singledetail->unit_cost2}}</td><td>{{$singledetail->unit_cost3}}</td></tr>
     <tr ><td style="font-weight: 800">Finishing</td><td colspan="3">{{implode(", ",$singledetail->all_finishing_name->pluck("name")->toArray())}}</td></tr>
@endforeach
    </tbody>
</table>
