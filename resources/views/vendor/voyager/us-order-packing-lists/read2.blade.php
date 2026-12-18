@extends('voyager::master')
@php  @$jobcardss=App\Models\UsOrderPackingList::first(); @endphp
@can('read',@$jobcardss)
    <style>
        table td {
            border-color: black !important;
            border: 1px solid black;
        }
        table tr {
            border-color: black !important;
            border: 1px solid black;
        }
        table th {
            border-color: black;
        }
        table{
            color: black !important;
        }
        body{
            color: black !important;

        }
        p{
            color: black !important;

        }
        .collapse{
            visibility: visible !important;
        }
    </style>

    @section('page_header')
        <P class="page-title" id="page-title1">
            <i class=""></i>
            {{ __('voyager::generic.viewing') }} Us Order Packing List
        </P>

    @stop

    @section('content')
        @php
            $company_id = @$packing_list->customer->company_id ?? 1;
            $company = \App\Models\BusinessCompany::find($company_id);
            $logoImagePath = Storage::disk('public')->url($company->logo);
        @endphp

        <div class="page-content read container">
            <div class="col-md-1"></div>

            <div class="col-md-10">
                <div class="panel">
                    <div class="panel-body">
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
                                                        $trackinglink=trackCarrierUrl($trackingnumber);

                                                    @endphp
                                                    <li><a href="{{$trackinglink}}">{{$trackingnumber}}</a> </li>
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

                                        @foreach ($packing_list->packingDetail as $key=>$dt)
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
                                                @else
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
                        <div class="row"  style="margin-left: 3%">

                        <h3 style="font-weight: 700">Summary:</h3>


                            @foreach($summary2 as $keyorder=>$product)
                                @php
                                    $product=array_values($product);
                                @endphp
                                   <ol>
                                    <b style="margin-left: -20px;font-weight: 700">Order No:{{$keyorder}}</b>
                                    <br>
                                    <b style="margin-left: -20px;">Job Name:{{$product[0]['job_name']}}</b>
                                    @foreach($product as $keyname=>$dt)
                                        <li>{{$dt['sku_name']}}   || {{$dt['qty']}}</li>
                                    @endforeach
                                </ol>

                            @endforeach
                        <br>


                        <div class="row">
                            <div class="col-md-12 col-sm-12 col-xs-12">
                                <hr style="color: black">
                            </div>
                        </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>


    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
