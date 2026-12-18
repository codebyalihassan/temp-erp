@extends('voyager::master')

@php  $queryaccount=new App\QueryReport(); @endphp
@can('browse',$queryaccount)
    <style>
        .loader {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 2s linear infinite;
            position: absolute;
            top: 70%;
            left: 50%;
            margin: -20px 0 0 -20px;
            display: none;
        }

        .price-title{
            font-weight: bold;
            color: white;
            padding: 0px 2px 1px 2px;
            font-size: 10px;
            letter-spacing: 1px;
            text-transform: lowercase;
            border-radius: 4px;
            font-style: italic;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }
    </style>
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Query Report
                </p>

            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">


                                <ul class="nav nav-tabs" id="myTab"
                                    style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                                    @foreach($data as $type => $queries)
                                        @php
                                            $count = array_sum(array_map(function ($item){
                                                return count($item);
                                            },$queries));
                                            $typeString = strtolower(str_replace(" ","",$type));
                                        @endphp
                                        <li class="@if($typeString=="mylorbag") active @endif"
                                            style="margin-right: 10px;">
                                            <a data-toggle="tab" href="#{{$typeString}}"
                                               style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                {{$type}}<span
                                                    style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{$count}})</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="tab-content">
                                    @foreach($data as $type => $queries)
                                        @php
                                            $typeString = strtolower(str_replace(" ","",$type));
                                        @endphp
                                        <div id="{{$typeString}}"
                                             class="tab-pane @if($typeString=="mylorbag") active @endif fade in">
                                            <ul class="nav nav-tabs"
                                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                                @foreach($queries as $cat => $details)
                                                    <li class="@if($cat=="equal") active @endif"
                                                        style="margin-right: 10px;">
                                                        <a data-toggle="tab"
                                                           href="#{{$typeString.$cat}}"
                                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                            {{ucfirst($cat)}}<span
                                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{count($details)}})</span>
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            <div class="tab-content">
                                                @foreach($queries as $cat => $details)
                                                    <div id="{{$typeString.$cat}}"
                                                         class="tab-pane @if($cat=="equal") active @endif fade in">
                                                        <table class="table table-hover"
                                                               style="width: 100% !important;">
                                                            <thead>
                                                            <tr>
                                                                <th style="width: 85px;">
                                                                    Query Ref
                                                                </th>
                                                                <th style="width: 85px;">
                                                                    Invoice No
                                                                </th>
                                                                <th>
                                                                    Name
                                                                </th>
                                                                <th>
                                                                    Company Name
                                                                </th>
                                                                <th>
                                                                    Sale Representative
                                                                </th>
                                                                <th>
                                                                    Percent
                                                                </th>
                                                                <th>
                                                                    Prices
                                                                </th>
                                                                <th>
                                                                    Margin
                                                                </th>
                                                                <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                                            </tr>

                                                            </thead>
                                                            <tbody>
                                                            @php
                                                                $count = count($details);
                                                                $percentageAverage = array_sum(array_column($details,"percentage")) / $count;
    //                                                            dd($type,$cat,$percentageAverage,$count);
                                                                $amountAverage = array_sum(array_column($details,"margin")) / $count;
                                                                $marginSymbol = $cat == "up" ? "+" : ($cat == "low" ? "-" : "");
                                                                $color = $cat == "up" ? "green" : ($cat == "low" ? "red" : "#76838f");
                                                                @endphp
                                                            <tr style="background-color:black;color:white">
                                                                <td></td>
                                                                <td></td>
                                                                <td>Average</td>
                                                                <td>{{round($percentageAverage,2) }}%</td>
                                                                <td></td>
                                                                <td>@if($cat == "low") Discount @else Margin @endif </td>
                                                                <td>
                                                                    ${{number_format(array_sum(array_column($details,"margin")),2) }}
                                                                </td>
                                                                <td></td>
                                                                <td></td>
                                                            </tr>
                                                            @foreach($details as $detail)
                                                                <tr>
                                                                    <td>
                                                                        <p style="font-weight: bold">{{@$detail->invoice_main->querymain->order_ref}}</p>
                                                                    </td>
                                                                    <td>
                                                                        <p style="font-weight: bold">{{@$detail->invoice_main->inv_ref}}</p>
                                                                    </td>
                                                                    <td>
                                                                        <p style="font-weight: bolder">{{@$detail->heading}}</p>
                                                                    </td>

                                                                    <td>
                                                                        {{@$detail->invoice_main->customer->company_name}}
                                                                    </td>
                                                                    <td>
                                                                        {{@$detail->invoice_main->sale_person}}
                                                                    </td>
                                                                    <td>
                                                                        <span class="price-title" style="background-color: #2ecc71;">CP</span> {{$detail->calculated_unit_price}}
                                                                        <br>
                                                                        <span class="price-title" style="background-color: #f39c12;">SP</span> {{$detail->unit_price}}                                                                    </td>
                                                                    <td style="color: {{$color}}">
                                                                        {{round($detail->percentage,2) }}%
                                                                    </td>
                                                                    <td>
                                                                        ${{number_format($detail->margin,2) }}
                                                                    </td>
                                                                    <td class="no-sort no-click text-right"
                                                                        id="bread-actions">
                                                                        <div class="dropdown">
                                                                            <button
                                                                                class="btn btn-primary dropdown-toggle"
                                                                                type="button" data-toggle="dropdown">
                                                                                Actions
                                                                                <span class="caret"></span></button>
                                                                            <ul class="dropdown-menu">
                                                                                <li>
                                                                                    <a target="_blank"
                                                                                       href='{{url("admin/query-account/".@$detail->invoice_id)}}'
                                                                                       style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                                                                        <i class="voyager-eye"></i>
                                                                                        <span>View Invoice</span>
                                                                                    </a>
                                                                                </li>
                                                                                <li>
                                                                                    <a target="_blank"
                                                                                       href='{{url("admin/us-customer-order-latests/calculate_price/web")}}/{{$detail->invoice_main->po_num}}/edit'
                                                                                       style="text-decoration: none;background: #d84604;color: white; font-size: 12px;padding: 5px 7px">
                                                                                        <i class="voyager-eye"></i>
                                                                                        <span>View Prices</span>
                                                                                    </a>
                                                                                </li>
                                                                            </ul>
                                                                        </div>
                                                                    </td>
                                                                </tr>

                                                            @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
@endcan
@section('javascript')
    <script>

        $(document).ready(function () {
            $('.table').DataTable();
        });
    </script>

@stop
