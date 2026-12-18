@extends('voyager::master')
@php  @$jobcardss=App\Models\UsOrderPackingList::first(); @endphp
@can('read',@$jobcardss)
    @php
        $company_id = @$packing_list->customer->company_id ?? 1;
        $company = \App\Models\BusinessCompany::find($company_id);
        $logoImagePath = Storage::disk('public')->url($company->logo);
    @endphp

    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #334155;
            background: #f4f4f7;
        }

        .packing-list-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 30px;
            background: #fff;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
        }

        .header-stripe {
            height: 8px;
            background-color: #0f172a;
            width: 100%;
            margin-bottom: 25px;
        }

        .corp-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }

        .corp-brand img {
            max-width: 300px;
            height: auto;
        }

        .doc-title {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
            text-align: right;
        }

        .corp-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #94a3b8;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .val {
            font-size: 12px;
            color: #0f172a;
            line-height: 1.6;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 25px;
        }

        .tracking-container {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .tracking-list {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            color: #334155;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .data-table th {
            background: #f8fafc;
            padding: 12px 10px;
            font-size: 11px;
            text-align: left;
            text-transform: uppercase;
            color: #475569;
            border-top: 1px solid #e2e8f0;
            border-bottom: 2px solid #e2e8f0;
        }

        .data-table td {
            padding: 14px 10px;
            font-size: 12px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }

        .metrics-table {
            width: 100%;
            margin-top: 30px;
            border-top: 2px solid #0f172a;
            padding-top: 15px;
        }

        .summary-box {
            margin-top: 25px;
            padding: 15px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background-color: #ffffff;
        }

        .summary-title {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            color: #1e293b;
            margin-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 8px;
        }

        .summary-item {
            margin-bottom: 6px;
            display: flex;
            align-items: flex-start;
            border-bottom: 1px dashed #f1f5f9;
            padding-bottom: 4px;
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .summary-bullet {
            margin-right: 12px;
            font-weight: 800;
            color: #64748b;
            min-width: 15px;
        }

        .summary-sku {
            font-weight: 700;
            color: #0f172a;
            margin-right: 5px;
        }
    </style>

    @section('page_header')
        <P class="page-title" id="page-title1">
            <i class=""></i>
            {{ __('voyager::generic.viewing') }} Us Order Packing List
        </P>
    @stop

    @section('content')
        <div class="page-content read container">
            <div class="col-md-1"></div>

            <div class="col-md-10">
                <div class="packing-list-container">
                    <div class="header-stripe"></div>
                    
                    <!-- Header -->
                    <div class="corp-header">
                        <div class="corp-brand">
                            <img src="{{ $logoImagePath }}" alt="Logo">
                        </div>
                        <div style="text-align: right;">
                            <div class="doc-title">PACKING LIST</div>
                            <div class="val"><b>{{ $packing_list->packing_ref }}</b></div>
                            <div class="val" style="font-size: 11px; color: #64748b;">{{ date('M d, Y', strtotime($packing_list->date)) }}</div>
                        </div>
                    </div>

                    <!-- Info Grid -->
                    <div class="info-grid">
                        <div>
                            <div class="corp-label">Ship To</div>
                            <div class="val" style="font-size: 15px; font-weight: 700; color:#0f172a;">
                                {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->company_name : $packing_list->customer->company_name }}
                            </div>
                            <div class="val" style="font-size: 13px; color:#334155; line-height: 1.5;">
                                {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->name : $packing_list->customer->name }}<br />
                                {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->company_name : $packing_list->customer->company_name }}<br />
                                {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->address : $packing_list->customer->address }}<br />
                                {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->city : $packing_list->customer->city }},
                                {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->state : $packing_list->customer->state }}
                                {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->zipcode : $packing_list->customer->zipcode }}<br />
                                @if($packing_list->customer_ship_to ? $packing_list->customer_ship_to->phone_no : $packing_list->customer->phone_no)
                                    T: {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->phone_no : $packing_list->customer->phone_no }}
                                @endif
                            </div>
                        </div>
                        <div style="word-wrap: break-word; overflow-wrap: break-word;text-align: end;">
                            <div class="corp-label">Orders</div>
                            @foreach($orders as $order)
                                <div class="val" style="font-size: 12px; margin-bottom: 4px; word-wrap: break-word;">
                                    {{ $order->order_ref }}</div>
                            @endforeach
                        </div>
                    </div>

                 
                    <!-- Tracking Section -->
                    @if(count($trackings) > 0)
                        <div class="tracking-container">
                            <div class="corp-label">Master Tracking Identifiers (Carrier)</div>
                            <div class="tracking-list">
                                @php
                                    $trackingIndex = 0;
                                @endphp
                                @foreach($trackings as $index => $trackingnumber)
                                    @php
                                        $trackingnumber = str_replace(' ', '', $trackingnumber);
                                        $trackingIndex++;
                                        $trackinglink = trackCarrierUrl($trackingnumber);
                                    @endphp
                                    <span>{{ $trackingIndex }}. <a href="{{ $trackinglink }}" style="text-decoration: none" target="_blank">{{ $trackingnumber }}</a></span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Data Table -->
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 50px;">Item</th>
                                <th>Commodity / Description</th>
                                <th style="text-align: center;">Ctns</th>
                                <th style="text-align: center;">Qty</th>
                                <th style="text-align: right;">Weight / Dims</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($commudities as $key => $commudity)
                                <tr>
                                    <td>{{ str_pad($key + 1, 2, '0', STR_PAD_LEFT) }}</td>
                                    <td style="word-wrap: break-word; overflow-wrap: break-word;">
                                            @foreach($commudity["skus"] as $sku)
                                                <div style="font-weight: 700; font-size: 11px; margin-bottom: 2px;">
                                                    {{ $sku["name"] }}
                                                </div>
                                                <div style="font-size: 10px; margin-bottom: 6px; line-height: 1.3;">
                                                    {{ $sku["qty"] }}
                                                </div>
                                            @endforeach
                                        <div style="font-size: 9px; color: #64748b; margin-top: 4px;">Acc. Qty Per Shipping Carton:
                                            {{ $commudity["singleCtnQty"] }}</div>
                                    </td>
                                    <td style="text-align: center;">{{ $commudity["no_of_ctn"] }}</td>
                                    <td style="text-align: center;">{{ number_format($commudity["singleCtnQty"] * $commudity["no_of_ctn"], 0) }}</td>
                                    <td style="text-align: right; font-size: 10px; line-height: 1.4;">
                                        <b>{{ number_format($commudity["wt_per_ctn"], 1) }} KGs</b><br />
                                        ({{ number_format($commudity["wt_per_ctn"] * 2.205, 1) }} LBs)<br />
                                        <span style="font-family: monospace; font-size: 9px;">{{ $commudity["dimensions"] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <!-- Summary Metrics -->
                    <table class="metrics-table">
                        <tr>
                            <td width="33%">
                                <div class="corp-label">Total Volume</div>
                                <div style="font-size: 16px; font-weight: bold;">{{ $totalNoOfCtn }} Cartons</div>
                            </td>
                            <td width="34%" style="text-align: center;">
                                <div class="corp-label">Total Qty</div>
                                <div style="font-size: 16px; font-weight: bold;">{{ number_format($totalQty, 0) }} Units</div>
                            </td>
                            <td width="33%" style="text-align: right;">
                                <div class="corp-label">Consolidated Gross Weight</div>
                                <div style="font-size: 16px; font-weight: bold;">{{ number_format($totalWeight, 1) }} KGs</div>
                                <div style="font-size: 16px; font-weight: bold;">{{ number_format($totalWeight * 2.205, 1) }} LBs</div>
                            </td>
                        </tr>
                    </table>

                    <!-- Order Summary Section -->
                    @if(isset($summary) && count($summary) > 0)
                    @php
                        $summaryIndex = 1;
                    @endphp
                        <div class="summary-box">
                            <div class="summary-title">Consolidated Order Summary</div>
                            <div style="font-size: 11px; line-height: 1.8; color: #334155;">
                                @foreach($summary as $orderRef => $orderDetail)
                                    <div style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                                        <div style="font-weight: 800; font-size: 11px; color: #1e293b; margin-bottom: 6px;">Order
                                            No: {{ $orderRef }}</div>
                                        <div style="font-weight: 700; font-size: 10px; color: #64748b; margin-bottom: 8px;">Job
                                            Name: {{ $orderDetail['name'] ?? 'N/A' }}</div>
                                        @foreach($orderDetail['skus'] as $sku)
                                            <div class="summary-item">
                                                <span class="summary-bullet">{{ $summaryIndex }}.</span>
                                                <span>
                                                        {{ $sku['name'] }} || <b>{{ number_format($sku['qty'], 0) }} Units
                                                            Total</b>
                                                </span>
                                            </div>
                                            @php
                                                $summaryIndex++;
                                            @endphp
                                        @endforeach
                                    </div>
                                @endforeach
                                <div
                                    style="margin-top: 15px; padding-top: 5px; border-top: 1px solid #f1f5f9; font-weight: 600; font-size: 10px; color: #94a3b8;">
                                    TOTAL UNITS FOR SHIPMENT #{{ $packing_list->packing_ref }}:
                                    {{ number_format($totalQty, 0) }} PCS
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
