
@php
$company_id = @$packing_list->customer->company_id ?? 1;
$company = \App\Models\BusinessCompany::find($company_id);
$logoImagePath = Storage::disk('public')->url($company->logo);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <title>{{ucfirst($company->domain)}}</title>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <link rel="icon" href="{{asset('images/icon247.png')}}" type="image/gif" >
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.0/css/bootstrap.min.css">


</head>
<body>

<style>

    .container-fluid {
        width: 650px;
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
            <img src="{{$logoImagePath}}" style="max-width: 72%">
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


        <div class="col-md-5 col-sm-5 col-xs-5">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Ship To:</label>
                <h4>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->company_name : $packing_list->customer->company_name}}</h4>
            </div>
            <div class="form-group">
            <ul>
                    <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->name : $packing_list->customer->name}}</li>
                    <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->company_name : $packing_list->customer->company_name}}</li>
                    <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->address : $packing_list->customer->address}}</li>
                    <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->city : $packing_list->customer->city}} {{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->state : $packing_list->customer->state}} {{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->zipcode : $packing_list->customer->zipcode}}</li>
                    <li>{{$packing_list->customer_ship_to ? $packing_list->customer_ship_to->phone_no : $packing_list->customer->phone_no}}</li>
                </ul>
            </div>
        </div>

        <div class="col-md-4 col-sm-4 col-xs-4">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Tracking ID:</label>
                <div>
                    @if($packing_list->extra!=1)

                    <ol>

                        @foreach($packing_list->us_shipment as $shipment)
                            @php
                            $trackingnumber=str_replace(" ", "", $shipment->tracking_number);
                            $carrierLabel=trackCarrierLabel($trackingnumber);
                            $trackinglink=trackCarrierUrl($trackingnumber);

                            @endphp




                            <li>
                                <a href="{{$trackinglink}}">{{$trackingnumber}}</a>
                                @if($carrierLabel)
                                    <div style="font-size: 11px; margin-top: 2px;">{{ $carrierLabel }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-3 col-xs-3">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Packing List#:</label>


                <h4>{{$packing_list->packing_ref}}</h4>

            </div>
            <div class="form-group">
                <label class="font-weight-bold" for="name">Date:</label>
                <h4>{{date('m-d-Y',strtotime($packing_list->date))}}</h4>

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
$product=[];
@endphp

                        @foreach ($packing_list->packingDetail as $key=>$dt){
                    @php
                        $qty=$qty+($dt->qtytotal*$dt->no_of_ctn);
                        $weight=$weight+($dt->wt_per_ctn*$dt->no_of_ctn);
                        $qtyall=json_decode($dt->qty);
                        $commodity=json_decode($dt->commodity);
                    @endphp
                    <tr>
                        <td>{{$key+1}}</td>
                        <td>
                            <ol style="padding-left: 20px">
                                @if(@$_REQUEST['dev']==1)
                                    @foreach($dt->skus as $singlesku)
                                        <li>{{$singlesku->sku->id_ref}}  || {{$singlesku->qty}}</li>
                                    @endforeach
{{--                                    @foreach($dt->skus as $singlesku)--}}
{{--                                        <li>{{$singlesku->sku->id_ref}} || {{$singlesku->sku->name}}  || {{$singlesku->qty}}  </li>--}}
{{--                                    @endforeach--}}


                                @else
{{--                                @foreach($dt->newproduct as $key7=>$single)--}}
{{--                                    @php--}}

{{--                                    @endphp--}}



{{--                                  <li>{{$single}}</li>--}}
{{--                                @endforeach--}}
{{--                                @dd($dt)--}}
{{--                                    @foreach($commodity as $key7=>$single)--}}
{{--                                        @php--}}
{{--                                            $product[]=str_replace("-"," ",$single);--}}
{{--                                        @endphp--}}
{{--                                @endforeach--}}
                                    @foreach($dt->skus as $singlesku)
                                        <li>{{$singlesku->sku->id}} - {{$singlesku->sku->name}}  || {{$singlesku->qty}}  </li>
                                    @endforeach


                                @endif
                            </ol>
                            Total Accumulated Quantity Per Shipping Carton= {{$dt->qtytotal}}

                        </td>
                        <td>{{$dt->no_of_ctn}}</td>
                        <td>
                            <ol style="padding-left: 20px">

                            @foreach($qtyall as $key7=>$singleqty)
                                <li>{{$singleqty*$dt->no_of_ctn}}</li>
                            @endforeach
                            </ol>
                        </td>
                        <td>{{number_format($dt->wt_per_ctn,1)}} KGs <br> {{number_format($dt->wt_per_ctn*2.205,1)}} LBs</td>
                        <td>{{$dt->dimsL}} * {{$dt->dimsW}} * {{$dt->dimsH}}</td>

                    </tr>
                    @endforeach
{{--                    @dd($product)--}}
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
    <h3>Summary:</h3>

    @if(@$_REQUEST['dev']==1)
        @foreach($summary2 as $keyorder=>$product)
            @php
            $product=array_values($product);
            @endphp

{{--            @dd($product)--}}
            <ol>
                <b style="margin-left: -20px;">Order No:{{$keyorder}}</b>
                <br>
                <b style="margin-left: -20px;">Job Name:{{$product[0]['job_name']}}</b>
                @foreach($product as $keyname=>$dt)
                    <li>{{$dt['name']}}   || {{$dt['qty']}}</li>
                @endforeach
            </ol>

        @endforeach
    @else
        @foreach($summary2 as $keyorder=>$product)
            @php
                $product=array_values($product);
            @endphp

            {{--            @dd($product)--}}
            <ol>
                <b style="margin-left: -20px;">Order No:{{$keyorder}}</b>
                <br>
                <b style="margin-left: -20px;">Job Name:{{$product[0]['job_name']}}</b>
                @foreach($product as $keyname=>$dt)
                    <li>{{$dt['sku_name']}}   || {{$dt['qty']}}</li>
                @endforeach
            </ol>

        @endforeach
    @endif
    <br>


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



