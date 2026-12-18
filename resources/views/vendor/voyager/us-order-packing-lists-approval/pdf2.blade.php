<!DOCTYPE html>
<html lang="en">
<head>
    <title>Print247.us</title>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <link rel="icon" href="{{asset('images/icon247.png')}}" type="image/gif" >
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.0/css/bootstrap.min.css">


</head>
<body>

<style>

    .container-fluid {
        width: 800px;
        padding-right: 10px;
        padding-left: 10px;
        margin-right: 0px;
        margin-left: 0px;
    }.table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th, .table>thead>tr>td, .table>thead>tr>th {
         padding: 8px;
         line-height: 1.42857143;
         vertical-align: top;
         border-top: none;
     }

    .row>[class*=col-] {
        margin-bottom: 0px!important;
    }.table>thead>tr>th {
         border-color: #eaeaea;
         /*background: #0a568c;*/
         background-color:  rgb(10, 86, 140)!important;-webkit-print-color-adjust: exact;
         color: white!important;
         color: white;
     }b, optgroup, strong {
          font-weight: bold;
      }hr {
           margin-top: 0px;
           margin-bottom: 0px;
           border: 0;
           border-top: 1px solid #000;
       }ul{
            padding-left: 0;
            list-style: none;
        }.form-group {
             margin-bottom: 0px;
         }.h4, .h5, .h6, h4, h5, h6 {
              margin-top: 0;
              margin-bottom: 3px;
          }
</style>
{{--@dd('as');--}}
<div class=" container-fluid">

    <div class="row">
        <div class="col-md-6 col-sm-6 col-xs-6">
            <img src="{{asset('images/newlogo.jpeg')}}" style="max-width: 72%">
        </div>
        <div class="col-md-6 col-sm-6 col-xs-6">
            <h1 class="pull-right" style="">Packing List</h1>

        </div>
    </div>
    <div class="row">
        <div class="col-md-12 col-sm-12 col-xs-12">
            <hr>
        </div>
    </div>
    <div class="row">

        <div class="col-md-3 col-sm-3 col-xs-3">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Company Name:</label>
                <h4>{{$packing_list->customer->company_name}}</h4>
            </div>
        </div>
        <div class="col-md-3 col-sm-3 col-xs-3">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Ship To:</label>
                <h4>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->company_name : $packing_list->customer->company_name}}</h4>
            </div>
        </div>

        <div class="col-md-3 col-sm-3 col-xs-3">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Packing List#:</label>


                <h4>{{$packing_list->packing_ref}}</h4>

            </div>
        </div>
        <div class="col-md-3 col-sm-3 col-xs-3">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Date:</label>
                <h4>{{date('d-m-y',strtotime($packing_list->date))}}</h4>

            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-3 col-sm-3 col-xs-3">

            <ul>
                <li>{{$packing_list->customer->name}}</li>
                <li>{{$packing_list->customer->company_name}}</li>
                <li>{{$packing_list->customer->address}}</li>
                <li>{{$packing_list->customer->city." ".$packing_list->customer->state." ".$packing_list->customer->zipcode}}</li>
                <li>{{$packing_list->customer->phone_no}}</li>

            </ul>
        </div>
        <div class="col-md-3 col-sm-3 col-xs-3">
            <ul>
                <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->name : $packing_list->customer->name}}</li>
                <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->company_name : $packing_list->customer->company_name}}</li>
                <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->address : $packing_list->customer->address}}</li>
                <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->city : $packing_list->customer->city}} {{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->state : $packing_list->customer->state}} {{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->zipcode : $packing_list->customer->zipcode}}</li>
                <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->phone_no : $packing_list->customer->phone_no}}</li>
            </ul>

        </div>
        <div class="col-md-3 col-sm-3 col-xs-3">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Tracking ID:</label>
                <div>
                    @php
                        echo DNS1D::getBarcodeHTML($packing_list->packing_ref  , "C128",0.9,30) ;
                    @endphp
                </div>
            </div>
            <div class="form-group">
                <label class="font-weight-bold" for="name">WayBill Number:</label>
                <div>
                    <h4>{{$packing_list->waybill_no}}</h4>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-3 col-xs-3">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Ship Via:</label>
                <div>
                    <h4>{{$packing_list->ship_via}}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 col-sm-12 col-xs-12">
            <table class="table table-striped table-bordered">
                <thead>
                <tr>
                    <th width="20px">Ctn#</th>
                    <th width="200px">Commodity</th>
                    <th width="20px">No of Ctn</th>
                    <th width="30px">Qty</th>
                    <th width="50px">Wt per Ctn</th>
                    <th width="80px">Dims</th>

                </tr>
                </thead>
                <tbody>

                    <tr>
@php
$qty=0;
$weight=0;
@endphp
                        @foreach ($packing_list->packingDetail as $key=>$dt){
                    @php
                        $qty=$qty+($dt->qtytotal*$dt->no_of_ctn);
                        $weight=$weight+$dt->wt_per_ctn;
                    @endphp
                    <tr>
                        <td>{{$key+1}}</td>
                        <td>
                            <ol style="padding-left: 20px">
                                @foreach($dt->newproduct as $key7=>$single)
                                  <li>{{$single}}</li>
                                @endforeach
                            </ol>

                        </td>
                        <td>{{$dt->no_of_ctn}}</td>
                        <td>{{$dt->qtytotal}}</td>
                        <td>{{number_format($dt->wt_per_ctn,1)}} KGs <br> {{number_format($dt->wt_per_ctn*2.205,1)}} LBs</td>
                        <td>{{$dt->dimsL}} * {{$dt->dimsW}} * {{$dt->dimsH}}</td>

                    </tr>
                    @endforeach
                    <tr>

                    <td>

                    </td>
                    <td style="text-align: center;">
                        <h3>Total</h3>
                    </td>

                    <td>

                        {{$total_ctn}}
                    </td>

                    <td>
                        {{$qty}}
                    </td>
                    <td>

                        {{number_format($weight,1)}} KGs <br> {{number_format($weight*2.205,1)}} LBs
                    </td>

                    <td>


                    </td>


                </tr>
                </tbody>
            </table>
        </div>
    </div>


    <div class="row">
        <div class="col-md-12 col-sm-12 col-xs-12">
            <hr style="color: black">
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 col-sm-12 col-xs-12">
{{--            <h4 style="text-align: center">Total Chargeable Weight : {{$packing_list->chargable_weight}}</h4>--}}
        </div>
    </div>


</div>




</body>
</html>
{{--@dd('as');--}}

{{--@dd('as');--}}


{{-- Single delete modal --}}



