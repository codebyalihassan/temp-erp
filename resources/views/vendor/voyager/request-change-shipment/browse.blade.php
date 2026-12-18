@extends('voyager::master')

@php  $access=new App\RequestChangeShipment(); @endphp
@can('browse',$access)
    @section('page_title','Request Change Shipment')
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Request Change Shipment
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
                {{--@include('voyager::alerts')--}}
                <div class="row">
                    <div class="col-md-12">

                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <ul class="nav nav-tabs" id="myTab"
                                    style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                    @foreach($data as $status => $requestChangeShipments)
                                        <li class="{{$status == "pending" ? "active" : ""}}"
                                            style="margin-right: 10px;">
                                            <a data-toggle="tab" href="#{{$status}}"
                                               style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                {{ucfirst($status)}}
                                                <span
                                                    style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">({{$requestChangeShipments->count()}})</span>
                                            </a>
                                        </li>
                                    @endforeach
                                    <select id="date_filter"
                                            style="color: #38b0f1;font-weight: bold;width: 154px;height: 36px;"
                                            onchange="filterByDate()">
                                        @foreach(array_keys(dateFilters()) as $filter)
                                            <option
                                                value="{{$filter}}" {{ request('date_filter') == $filter ? 'selected' : '' }}>
                                                {{ucwords(str_replace("_"," ",$filter))}}
                                            </option>
                                        @endforeach
                                    </select>

                                </ul>

                                <div class="tab-content">

                                    @foreach($data as $status => $requestChangeShipments)
                                        <div id="{{$status}}"
                                             class="tab-pane fade in {{$status == "pending" ? "active" : ""}}">
                                            <div class="table-responsive">
                                                <table class="table table-hover tablemain"
                                                       style="width: 100% !important;">
                                                    <thead>
                                                    <tr>
                                                        <th style="width: 85px;">
                                                            Invoice No
                                                        </th>
                                                        <th style="width: 85px;">
                                                            Project No
                                                        </th>
                                                        <th style="width: 85px;">
                                                            Query Ref
                                                        </th>
                                                        <th>
                                                            Name
                                                        </th>
                                                        <th>
                                                            Company Name
                                                        </th>
                                                        <th>
                                                            State
                                                        </th>

                                                        <th>
                                                            Invoice Price/Invoice
                                                        </th>
                                                        <th>
                                                            Amount Paid
                                                        </th>
                                                        <th>
                                                            Sale Representative
                                                        </th>
                                                        <th>
                                                            Order Date
                                                        </th>
                                                        <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                                    </tr>

                                                    </thead>
                                                    <tbody>
                                                    @foreach($requestChangeShipments as $requestChangeShipment)
                                                        <tr>

                                                            <td>
                                                                <p style="font-weight: bold">{{@$requestChangeShipment->invoice->inv_ref}}</p>
                                                            </td>
                                                            <td>
                                                                @if(checkUserRoles("admin") && @$requestChangeShipment->invoice->querymain->project)
                                                                    <a style="font-weight: bold;width: 122px;text-decoration: none"
                                                                       target="_blank"
                                                                       href="{{url("admin/projects/{$requestChangeShipment->invoice->querymain->project->serial}")}}">{{$requestChangeShipment->invoice->querymain->project->project_no}} </a>
                                                                @else
                                                                    <p style="font-weight: bold;width: 122px">{{@$requestChangeShipment->invoice->querymain->project->project_no}} </p>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if($requestChangeShipment->invoice->po_num=="manual")
                                                                    <p style="font-weight: bold">Manual Invoice</p>
                                                                @elseif($requestChangeShipment->invoice->po_num=="merge")
                                                                    <p style="font-weight: bold">Merge Invoice</p>
                                                                @else
                                                                    @if(checkUserRoles("admin") && @$requestChangeShipment->invoice->querymain)
                                                                        <a style="font-weight: bold;width: 122px;text-decoration: none"
                                                                           target="_blank"
                                                                           href="{{url("admin/us-customer-order-latests/{$requestChangeShipment->invoice->po_num}")}}">{{$requestChangeShipment->invoice->querymain->order_ref}} </a>
                                                                    @else
                                                                        <p style="font-weight: bold;width: 122px">{{@$requestChangeShipment->invoice->querymain->order_ref}} </p>
                                                                    @endif
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <p @if(!$requestChangeShipment->invoice->complete_job && $status == "complete")  style="color:red;font-weight: bolder" @endif >
                                                                    @foreach($requestChangeShipment->invoice->estimate_detail as $key=>$detail)
                                                                        @if($key < 2)
                                                                            {{(@$detail->heading)}}
                                                                        @endif
                                                                    @endforeach
                                                                    @if(count($requestChangeShipment->invoice->estimate_detail) > 1)
                                                                        etc...
                                                                    @endif
                                                                </p>

                                                            </td>

                                                            <td>
                                                                {{@$requestChangeShipment->invoice->customer->company_name}}
                                                            </td>

                                                            <td>
                                                                @if(checkUserRoles('admin','supervisor','sales','accountant'))
                                                                    {{@$requestChangeShipment->invoice->customer_ship_to->state}}
                                                                @else
                                                                    ......
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if(checkUserRoles('admin','supervisor','sales','accountant'))
                                                                    {{$requestChangeShipment->invoice->customer->currency->code}} {{number_format(@$requestChangeShipment->invoice->total,2)}}
                                                                @else
                                                                    ......
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if(checkUserRoles('admin','supervisor','sales','accountant'))
                                                                    {{$requestChangeShipment->invoice->customer->currency->code}} {{number_format(@$requestChangeShipment->invoice->customer_payment_status_detail->sum('amount'),2)}}
                                                                @else
                                                                    ......
                                                                @endif
                                                            </td>

                                                            <td>
                                                                {{@$requestChangeShipment->invoice->sale_person}}
                                                            </td>
                                                            <td>
                                                    <span
                                                        class="font-weight-bold">{{date('m-d-Y', strtotime(@$requestChangeShipment->invoice->date))}}</span>
                                                            </td>


                                                            <td class="no-sort no-click text-right" id="bread-actions">
                                                                <div class="dropdown">
                                                                    <button class="btn btn-primary dropdown-toggle"
                                                                            type="button" data-toggle="dropdown">Actions
                                                                        <span class="caret"></span></button>
                                                                    <ul class="dropdown-menu">

                                                                        {!! buttonDynamic(url("admin/request-change-shipments/$requestChangeShipment->id"), 'View', 'darkgray','voyager-eye') !!}


                                                                        @if($requestChangeShipment->status == 0)
                                                                        <button class="btn btn-danger " onclick="handleRejectRequestChangeShipment('{{$requestChangeShipment->id}}')">
                                                                            <span>Reject</span>
                                                                        </button>
                                                                        @endif
                                                                    </ul>
                                                                </div>


                                                            </td>
                                                        </tr>

                                                    @endforeach
                                                    </tbody>
                                                </table>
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
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section("javascript")
    <script>
        $('.tablemain').DataTable({
            "order": false,
            "pageLength": 25
//                "order": [[ 3, "desc" ]]
        })
    </script>
@endsection
