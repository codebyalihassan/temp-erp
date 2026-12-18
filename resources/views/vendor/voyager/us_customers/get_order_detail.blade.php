<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Document</title>
</head>
<body>
<h3 style="">Packing List Detail</h3>


<table class="table table-responsive table-striped">
    <thead>
    <tr>
        <th>Packing Ref#</th>
        <th>Ship to</th>
        <th>Date</th>
        <th>Tracking No.</th>
    </tr>
    </thead>
    <tbody>
    @if(count($us_order_packing_list)>0)
        @foreach($us_order_packing_list as $packing_list)

            <tr>
                <td>{{@$packing_list->packing_ref}}</td>
                <td>{{@$packing_list->customer_ship_to->address.', '.@$packing_list->customer_ship_to->city.', '.@$packing_list->customer_ship_to->state}}</td>
                <td>{{@$packing_list->date}}</td>

                @if(isset($packing_list->us_shipment_tracking))
                    <td class="tracking-info" data-browse="{{@$packing_list->us_shipment_tracking->id}}"
                        style="color: #3e8a0d !important; cursor: pointer">{{@$packing_list->us_shipment_tracking->tracking_number}}</td>
                @else
                    <td style="color: #e31237 !important;">No Tracking Number found</td>
                @endif

            </tr>
        @endforeach
    @else
        <tr>
            <td colspan="4">No Data Found!</td>
        </tr>
    @endif
    </tbody>
</table>
{{--@dd($us_order_packing_list)--}}
</body>
</html>
