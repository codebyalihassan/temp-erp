@extends('voyager::master')
@php  @$jobcardss=App\Models\UsOrderPackingList::first(); @endphp
@can('read', @$jobcardss)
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

        table {
            color: black !important;
        }

        body {
            color: black !important;

        }

        p {
            color: black !important;

        }

        .collapse {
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
                                <img src="{{ $logoImagePath }}" style="max-width: 72%">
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
                                    <h4>{{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->company_name : $packing_list->customer->company_name }}
                                    </h4>
                                </div>
                                <div class="form-group">
                                    <ul>
                                        <li>{{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->name : $packing_list->customer->name }}
                                        </li>
                                        <li>{{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->company_name : $packing_list->customer->company_name }}
                                        </li>
                                        <li>{{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->address : $packing_list->customer->address }}
                                        </li>
                                        <li>{{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->city : $packing_list->customer->city }}
                                            {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->state : $packing_list->customer->state }}
                                            {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->zipcode : $packing_list->customer->zipcode }}
                                        </li>
                                        <li>{{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->phone_no : $packing_list->customer->phone_no }}
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div class="col-md-4 col-sm-4 col-xs-4">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Tracking ID:</label>
                                    <div>
                                        <ol>
                                            @foreach ($trackings as $tracking)
                                                @php
                                                    $trackingnumber = str_replace(' ', '', $tracking);
                                                    $carrierLabel = trackCarrierLabel($trackingnumber);
                                                    $trackinglink = trackCarrierUrl($trackingnumber);
                                                @endphp
                                                <li>
                                                    <a href="{{ $trackinglink }}">{{ $trackingnumber }}</a>
                                                    @if ($carrierLabel)
                                                        <div style="font-size: 11px; margin-top: 2px;">{{ $carrierLabel }}</div>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ol>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-3 col-xs-3">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Packing List#:</label>


                                    <h4>{{ $packing_list->packing_ref }}</h4>

                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Date:</label>
                                    <h4>{{ date('m-d-Y', strtotime($packing_list->date)) }}</h4>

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
                                                <td>{{ $detail['no_of_ctn'] }}</td>
                                                <td>
                                                    <ol style="padding-left: 20px">
                                                        @foreach ($detail['skus'] as $sku)
                                                            <li>{{ $sku['name'] }} || {{ $sku['qty'] }}</li>
                                                        @endforeach
                                                    </ol>
                                                    Total Accumulated Quantity Per Shipping Carton=
                                                    {{ $detail['singleCtnQty'] }}
                                                </td>
                                                <td>{{ $detail['no_of_ctn'] }}</td>
                                                <td>
                                                    <ol style="padding-left: 20px">
                                                        @foreach ($detail['skus'] as $sku)
                                                            <li>{{ $sku['qty'] * $detail['no_of_ctn'] }}</li>
                                                        @endforeach
                                                    </ol>
                                                </td>
                                                <td>{{ number_format($detail['wt_per_ctn'], 1) }} KGs <br>
                                                    {{ number_format($detail['wt_per_ctn'] * 2.205, 1) }} LBs</td>
                                                <td>{{ $detail['dimensions'] }}</td>

                                            </tr>
                                        @endforeach
                                        <tr>
                                            <td>
                                            </td>
                                            <td style="text-align: center;">
                                                <h3>Total</h3>
                                            </td>
                                            <td>
                                                {{ $totalNoOfCtn }}
                                            </td>
                                            <td>
                                                {{ $totalQty }}
                                            </td>
                                            <td>
                                                {{ number_format($totalWeight, 1) }} KGs <br>
                                                {{ number_format($totalWeight * 2.205, 1) }} LBs
                                            </td>
                                            <td>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="row" style="margin-left: 3%">

                            <h3 style="font-weight: 700">Summary:</h3>


                            @foreach ($summary as $orderRef => $orderDetail)
                                <ol>
                                    <b style="margin-left: -20px;font-weight: 700">Order No:{{ $orderRef }}</b>
                                    <br>
                                    <b style="margin-left: -20px;">Job Name:{{ $orderDetail['name'] }}</b>
                                    @foreach ($orderDetail['skus'] as $sku)
                                        <li>{{ $sku['name'] }} || {{ $sku['qty'] }}</li>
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
