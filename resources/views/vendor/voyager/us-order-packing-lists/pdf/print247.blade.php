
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
            <h1 class="pull-right" style="">Packing List..</h1>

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
                    @if(count($trackings) > 0)

                    <ol>

                        @foreach($trackings as $tracking)
                            @php
                            $trackingnumber=str_replace(" ", "", $tracking);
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
                    @foreach ($commudities as $key => $detail)
                    <tr>
                        <td>{{$key+1}}</td>
                        <td>
                            <ol style="padding-left: 20px">
                                    @foreach($detail['skus'] as $singlesku)
                                        <li>{{$singlesku['name']}}  || {{$singlesku['qty']}}  </li>
                                    @endforeach
                            </ol>
                            Total Accumulated Quantity Per Shipping Carton= {{$detail['singleCtnQty']}}

                        </td>
                        <td>{{$detail['no_of_ctn']}}</td>
                        <td>
                            <ol style="padding-left: 20px">

                            @foreach($detail['skus'] as $singlesku)
                                <li>{{$singlesku['qty']*$detail['no_of_ctn']}}</li>
                            @endforeach
                            </ol>
                        </td>
                        <td>{{number_format($detail['wt_per_ctn'],1)}} KGs <br> {{number_format($detail['wt_per_ctn']*2.205,1)}} LBs</td>
                        <td>{{$detail['dimensions']}}</td>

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

                        {{$totalNoOfCtn}}
                    </td>

                    <td>
                        {{$totalQty}}
                    </td>
                    <td>

                        {{number_format($totalWeight,1)}} KGs <br> {{number_format($totalWeight*2.205,1)}} LBs
                    </td>

                    <td>


                    </td>


                </tr>
                </tbody>
            </table>
        </div>
    </div>
    <h3>Summary:</h3>
    @if(count($summary) > 0)

        @foreach($summary as $order_ref=>$order_detail)
            <ol>
                <b style="margin-left: -20px;">Order No:{{$order_ref}}</b>
                <br>
                <b style="margin-left: -20px;">Job Name:{{$order_detail['name']}}</b>
                @foreach($order_detail['skus'] as $sku)
                    <li>{{$sku['name']}}   || {{$sku['qty']}}</li>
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
        </div>
    </div>
</div>
</body>
</html>