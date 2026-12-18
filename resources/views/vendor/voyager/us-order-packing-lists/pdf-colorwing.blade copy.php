@php
    $company_id = @$packing_list->customer->company_id ?? 1;
    $company = \App\Models\BusinessCompany::find($company_id);
    $logoImagePath = Storage::disk('public')->url($company->logo);
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ ucfirst($company->name ?? 'Colorwing') }} - Packing List</title>
    <style>
        /* DomPDF Optimized CSS */
        @page {
            margin: 0cm;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11px;
            color: #334155;
            margin: 0;
            padding: 0;
            background: #ffffff;
            line-height: 1.4;
        }

        /* Container & Page Breaks */
        .wrapper {
            padding: 1.5cm;
            position: relative;
        }
        .page-break {
            page-break-after: always;
        }

        /* Tables for Layout (Required for DomPDF) */
        .layout-table {
            width: 100%;
            border: 0;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .layout-table td {
            vertical-align: top;
            padding: 0;
        }

        /* Header Styling */
        .header-stripe {
            height: 8px;
            background-color: #0f172a;
            width: 100%;
        }
        .brand-name {
            font-size: 24px;
            font-weight: bold;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: -1px;
        }
        .brand-subtext {
            font-size: 10px;
            color: #64748b;
            text-transform: uppercase;
        }
        .doc-title {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
            text-align: right;
        }

        /* Labels & Value styling */
        .label {
            font-size: 9px;
            text-transform: uppercase;
            color: #94a3b8;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .val {
            font-size: 12px;
            color: #0f172a;
        }

        /* Tracking ID Box */
        .tracking-container {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .tracking-table {
            width: 100%;
            font-family: 'Courier', monospace;
            font-size: 10px;
        }

        /* Main Data Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .data-table th {
            background-color: #f1f5f9;
            color: #475569;
            text-transform: uppercase;
            font-size: 9px;
            padding: 10px;
            text-align: left;
            border-bottom: 2px solid #e2e8f0;
        }
        .data-table td {
            padding: 12px 10px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }

        /* Footer Metrics */
        .metrics-table {
            width: 100%;
            margin-top: 30px;
            border-top: 2px solid #0f172a;
            padding-top: 10px;
        }

        /* Order Summary Section */
        .summary-box {
            margin-top: 20px;
            border: 1px solid #e2e8f0;
            padding: 15px;
            border-radius: 5px;
        }
        .summary-title {
            font-weight: bold;
            text-transform: uppercase;
            font-size: 11px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .summary-item {
            padding: 4px 0;
            border-bottom: 1px dashed #f1f5f9;
        }

        .summary-item:last-child { border-bottom: 0; }

        /* Forces the Summary to a new page if you want it isolated */
        .force-page-break { page-break-before: always; }


    </style>
</head>
<body>

    <div class="header-stripe"></div>
    <div class="wrapper">
        
        <!-- Header Table -->
        <table class="layout-table">
            <tr>
                <td width="60%">
                    <img src="{{ $logoImagePath }}" alt="Logo" style="max-width: 62%;">
                    {{-- <div class="brand-subtext">{{ $company->domain ?? 'COLORWING' }}</div> --}}
                </td>
                <td width="40%" style="text-align: right;">
                    <div class="doc-title">PACKING LIST</div>
                    <div class="val"><b>{{ $packing_list->packing_ref }}</b></div>
                    <div class="val" style="font-size: 11px; color: #64748b;">{{ date('M d, Y', strtotime($packing_list->date)) }}</div>
                </td>
            </tr>
        </table>

        <!-- Info Grid Table -->
        <table class="layout-table">
            <tr>
                <td width="50%">
                    <div class="label">Ship To</div>
                    <div class="val"><b>{{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->company_name : $packing_list->customer->company_name }}</b></div>
                    <div class="val">{{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->name : $packing_list->customer->name }}</div>
                    <div class="val">{{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->address : $packing_list->customer->address }}</div>
                    <div class="val">{{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->city : $packing_list->customer->city }}, {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->state : $packing_list->customer->state }} {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->zipcode : $packing_list->customer->zipcode }}</div>
                    @if($packing_list->customer_ship_to ? $packing_list->customer_ship_to->phone_no : $packing_list->customer->phone_no)
                        <div class="val">T: {{ $packing_list->customer_ship_to ? $packing_list->customer_ship_to->phone_no : $packing_list->customer->phone_no }}</div>
                    @endif
                </td>
                <td width="50%">
                    <div class="label">Reference Data</div>
                    @php
                        $orders = \App\Models\UsCustomerOrder::whereIn('id', json_decode($packing_list->order_id))->get();
                        $firstOrder = $orders->first();
                    @endphp
                    @if($firstOrder)
                        <div class="val"><b>Order No:</b> {{ $firstOrder->ref_order_id }}</div>
                        <div class="val"><b>Job:</b> {{ $firstOrder->order_takingDetail[0]->job_name ?? 'N/A' }}</div>
                    @endif
                </td>
            </tr>
        </table>

        <!-- Tracking Section -->
        @if($packing_list->extra != 1 && $packing_list->us_shipment && count($packing_list->us_shipment) > 0)
            <div class="tracking-container">
                <div class="label">Carrier Tracking Identifiers</div>
                <table class="tracking-table">
                    @php
                        $shipments = $packing_list->us_shipment->chunk(3);
                    @endphp
                    @foreach($shipments as $chunk)
                        <tr>
                            @foreach($chunk as $index => $shipment)
                                @php
                                    $trackingnumber = str_replace(' ', '', $shipment->tracking_number);
                                    $trackingIndex = ($loop->parent->index * 3) + $loop->index + 1;
                                @endphp
                                <td width="33%">{{ $trackingIndex }}. {{ $trackingnumber }}</td>
                            @endforeach
                            @if($chunk->count() < 3)
                                @for($i = $chunk->count(); $i < 3; $i++)
                                    <td width="33%"></td>
                                @endfor
                            @endif
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif

        <!-- Data Table -->
        <table class="data-table">
            <thead>
                <tr>
                    <th width="8%">Item</th>
                    <th width="52%">Description</th>
                    <th width="10%" style="text-align:center;">Ctns</th>
                    <th width="10%" style="text-align:center;">Qty</th>
                    <th width="20%" style="text-align:right;">Weight/Dims</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $qty = 0;
                    $weight = 0;
                    $qtyall = [];
                @endphp
                @foreach($packing_list->packingDetail as $key => $dt)
                    @php
                        $qtyall = json_decode($dt->qty);
                        $commodity = json_decode($dt->commodity);
                        if (!isset($dt->qtytotal) || $dt->qtytotal == null) {
                            $dt->qtytotal = array_sum($qtyall);
                        }
                        $qty = $qty + $dt->qtytotal * $dt->no_of_ctn;
                        $weight = $weight + $dt->wt_per_ctn * $dt->no_of_ctn;
                        $totalQtyForRow = $dt->qtytotal * $dt->no_of_ctn;
                    @endphp
                    <tr>
                        <td>{{ str_pad($key + 1, 2, '0', STR_PAD_LEFT) }}</td>
                        <td>
                            @if(@$_REQUEST['dev'] == 1)
                                @foreach($dt->skus as $singlesku)
                                    <div style="font-weight: 700; font-size: 11px; margin-bottom: 2px;">
                                        <b>SKU: {{ $singlesku->sku->id_ref }}</b>
                                    </div>
                                    <div style="font-size: 10px; margin-bottom: 6px; line-height: 1.3;">
                                        {{ $singlesku->sku->name }} || Qty: {{ $singlesku->qty }}
                                    </div>
                                @endforeach
                            @else
                                @foreach($dt->skus as $singlesku)
                                    <div style="font-weight: 700; font-size: 11px; margin-bottom: 2px;">
                                        <b>SKU: {{ $singlesku->sku->id }}</b>
                                    </div>
                                    <div style="font-size: 10px; margin-bottom: 6px; line-height: 1.3;">
                                        {{ $singlesku->sku->name }} || Qty: {{ $singlesku->qty }}
                                    </div>
                                @endforeach
                            @endif
                            <div style="font-size: 9px; color: #64748b; margin-top: 4px;">Qty/Ctn: {{ $dt->qtytotal }}</div>
                        </td>
                        <td style="text-align:center;">{{ $dt->no_of_ctn }}</td>
                        <td style="text-align:center;">{{ number_format($totalQtyForRow, 0) }}</td>
                        <td style="text-align:right; font-size: 10px; line-height: 1.4;">
                            <b>{{ number_format($dt->wt_per_ctn, 1) }} KGs</b><br />
                            ({{ number_format($dt->wt_per_ctn * 2.205, 1) }} LBs)<br />
                            <span style="font-family: monospace; font-size: 9px;">{{ $dt->dimsL }}*{{ $dt->dimsW }}*{{ $dt->dimsH }}</span>
                        </td>
                    </tr>
                @endforeach
                @foreach($packing_list->packingDetail as $key => $dt)
                    @php
                        $qtyall = json_decode($dt->qty);
                        $commodity = json_decode($dt->commodity);
                        if (!isset($dt->qtytotal) || $dt->qtytotal == null) {
                            $dt->qtytotal = array_sum($qtyall);
                        }
                        $qty = $qty + $dt->qtytotal * $dt->no_of_ctn;
                        $weight = $weight + $dt->wt_per_ctn * $dt->no_of_ctn;
                        $totalQtyForRow = $dt->qtytotal * $dt->no_of_ctn;
                    @endphp
                    <tr>
                        <td>{{ str_pad($key + 1, 2, '0', STR_PAD_LEFT) }}</td>
                        <td>
                            @if(@$_REQUEST['dev'] == 1)
                                @foreach($dt->skus as $singlesku)
                                    <div style="font-weight: 700; font-size: 11px; margin-bottom: 2px;">
                                        <b>SKU: {{ $singlesku->sku->id_ref }}</b>
                                    </div>
                                    <div style="font-size: 10px; margin-bottom: 6px; line-height: 1.3;">
                                        {{ $singlesku->sku->name }} || Qty: {{ $singlesku->qty }}
                                    </div>
                                @endforeach
                            @else
                                @foreach($dt->skus as $singlesku)
                                    <div style="font-weight: 700; font-size: 11px; margin-bottom: 2px;">
                                        <b>SKU: {{ $singlesku->sku->id }}</b>
                                    </div>
                                    <div style="font-size: 10px; margin-bottom: 6px; line-height: 1.3;">
                                        {{ $singlesku->sku->name }} || Qty: {{ $singlesku->qty }}
                                    </div>
                                @endforeach
                            @endif
                            <div style="font-size: 9px; color: #64748b; margin-top: 4px;">Qty/Ctn: {{ $dt->qtytotal }}</div>
                        </td>
                        <td style="text-align:center;">{{ $dt->no_of_ctn }}</td>
                        <td style="text-align:center;">{{ number_format($totalQtyForRow, 0) }}</td>
                        <td style="text-align:right; font-size: 10px; line-height: 1.4;">
                            <b>{{ number_format($dt->wt_per_ctn, 1) }} KGs</b><br />
                            ({{ number_format($dt->wt_per_ctn * 2.205, 1) }} LBs)<br />
                            <span style="font-family: monospace; font-size: 9px;">{{ $dt->dimsL }}*{{ $dt->dimsW }}*{{ $dt->dimsH }}</span>
                        </td>
                    </tr>
                @endforeach
                @foreach($packing_list->packingDetail as $key => $dt)
                    @php
                        $qtyall = json_decode($dt->qty);
                        $commodity = json_decode($dt->commodity);
                        if (!isset($dt->qtytotal) || $dt->qtytotal == null) {
                            $dt->qtytotal = array_sum($qtyall);
                        }
                        $qty = $qty + $dt->qtytotal * $dt->no_of_ctn;
                        $weight = $weight + $dt->wt_per_ctn * $dt->no_of_ctn;
                        $totalQtyForRow = $dt->qtytotal * $dt->no_of_ctn;
                    @endphp
                    <tr>
                        <td>{{ str_pad($key + 1, 2, '0', STR_PAD_LEFT) }}</td>
                        <td>
                            @if(@$_REQUEST['dev'] == 1)
                                @foreach($dt->skus as $singlesku)
                                    <div style="font-weight: 700; font-size: 11px; margin-bottom: 2px;">
                                        <b>SKU: {{ $singlesku->sku->id_ref }}</b>
                                    </div>
                                    <div style="font-size: 10px; margin-bottom: 6px; line-height: 1.3;">
                                        {{ $singlesku->sku->name }} || Qty: {{ $singlesku->qty }}
                                    </div>
                                @endforeach
                            @else
                                @foreach($dt->skus as $singlesku)
                                    <div style="font-weight: 700; font-size: 11px; margin-bottom: 2px;">
                                        <b>SKU: {{ $singlesku->sku->id }}</b>
                                    </div>
                                    <div style="font-size: 10px; margin-bottom: 6px; line-height: 1.3;">
                                        {{ $singlesku->sku->name }} || Qty: {{ $singlesku->qty }}
                                    </div>
                                @endforeach
                            @endif
                            <div style="font-size: 9px; color: #64748b; margin-top: 4px;">Qty/Ctn: {{ $dt->qtytotal }}</div>
                        </td>
                        <td style="text-align:center;">{{ $dt->no_of_ctn }}</td>
                        <td style="text-align:center;">{{ number_format($totalQtyForRow, 0) }}</td>
                        <td style="text-align:right; font-size: 10px; line-height: 1.4;">
                            <b>{{ number_format($dt->wt_per_ctn, 1) }} KGs</b><br />
                            ({{ number_format($dt->wt_per_ctn * 2.205, 1) }} LBs)<br />
                            <span style="font-family: monospace; font-size: 9px;">{{ $dt->dimsL }}*{{ $dt->dimsW }}*{{ $dt->dimsH }}</span>
                        </td>
                    </tr>
                @endforeach
                @foreach($packing_list->packingDetail as $key => $dt)
                    @php
                        $qtyall = json_decode($dt->qty);
                        $commodity = json_decode($dt->commodity);
                        if (!isset($dt->qtytotal) || $dt->qtytotal == null) {
                            $dt->qtytotal = array_sum($qtyall);
                        }
                        $qty = $qty + $dt->qtytotal * $dt->no_of_ctn;
                        $weight = $weight + $dt->wt_per_ctn * $dt->no_of_ctn;
                        $totalQtyForRow = $dt->qtytotal * $dt->no_of_ctn;
                    @endphp
                    <tr>
                        <td>{{ str_pad($key + 1, 2, '0', STR_PAD_LEFT) }}</td>
                        <td>
                            @if(@$_REQUEST['dev'] == 1)
                                @foreach($dt->skus as $singlesku)
                                    <div style="font-weight: 700; font-size: 11px; margin-bottom: 2px;">
                                        <b>SKU: {{ $singlesku->sku->id_ref }}</b>
                                    </div>
                                    <div style="font-size: 10px; margin-bottom: 6px; line-height: 1.3;">
                                        {{ $singlesku->sku->name }} || Qty: {{ $singlesku->qty }}
                                    </div>
                                @endforeach
                            @else
                                @foreach($dt->skus as $singlesku)
                                    <div style="font-weight: 700; font-size: 11px; margin-bottom: 2px;">
                                        <b>SKU: {{ $singlesku->sku->id }}</b>
                                    </div>
                                    <div style="font-size: 10px; margin-bottom: 6px; line-height: 1.3;">
                                        {{ $singlesku->sku->name }} || Qty: {{ $singlesku->qty }}
                                    </div>
                                @endforeach
                            @endif
                            <div style="font-size: 9px; color: #64748b; margin-top: 4px;">Qty/Ctn: {{ $dt->qtytotal }}</div>
                        </td>
                        <td style="text-align:center;">{{ $dt->no_of_ctn }}</td>
                        <td style="text-align:center;">{{ number_format($totalQtyForRow, 0) }}</td>
                        <td style="text-align:right; font-size: 10px; line-height: 1.4;">
                            <b>{{ number_format($dt->wt_per_ctn, 1) }} KGs</b><br />
                            ({{ number_format($dt->wt_per_ctn * 2.205, 1) }} LBs)<br />
                            <span style="font-family: monospace; font-size: 9px;">{{ $dt->dimsL }}*{{ $dt->dimsW }}*{{ $dt->dimsH }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Summary Metrics -->
        <table class="metrics-table">
            <tr>
                <td width="33%">
                    <div class="label">Total Volume</div>
                    <div style="font-size: 16px; font-weight: bold;">{{ $total_ctn }} Cartons</div>
                </td>
                <td width="34%" style="text-align: center;">
                    <div class="label">Total Qty</div>
                    <div style="font-size: 16px; font-weight: bold;">{{ number_format($qty, 0) }} Units</div>
                </td>
                <td width="33%" style="text-align: right;">
                    <div class="label">Consolidated Weight</div>
                    <div style="font-size: 16px; font-weight: bold;">{{ number_format($weight, 1) }} KGs / {{ number_format($weight * 2.205, 1) }} LBs</div>
                </td>
            </tr>
        </table>

        <!-- Order Summary Section -->
        @if(isset($summary2) && count($summary2) > 0)
            <div class="summary-box force-page-break">
                <div class="summary-title">Order Details Summary</div>
                @php
                    $summaryIndex = 1;
                    $totalUnits = 0;
                @endphp
                @foreach($summary2 as $keyorder => $product)
                    @php
                        $product = array_values($product);
                    @endphp
                    <div style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
                        <div style="font-weight: 800; font-size: 11px; color: #1e293b; margin-bottom: 6px;">Order No: {{ $keyorder }}</div>
                        <div style="font-weight: 700; font-size: 10px; color: #64748b; margin-bottom: 8px;">Job Name: {{ $product[0]['job_name'] ?? 'N/A' }}</div>
                        @foreach($product as $keyname => $dt)
                            @php
                                $totalUnits += $dt['qty'];
                            @endphp
                            <div class="summary-item">
                                <span style="font-weight:bold;">{{ $summaryIndex }}.</span>
                                <span>
                                    @if(@$_REQUEST['dev'] == 1)
                                        SKU: {{ $dt['name'] }} — <b>{{ number_format($dt['qty'], 0) }} Units</b>
                                    @else
                                        SKU: {{ $dt['sku_name'] }} — <b>{{ number_format($dt['qty'], 0) }} Units</b>
                                    @endif
                                </span>
                            </div>
                            @php
                                $summaryIndex++;
                            @endphp
                        @endforeach
                    </div>
                @endforeach
                <div style="margin-top: 10px; font-size: 9px; color: #94a3b8; text-align: right;">
                    TOTAL UNITS FOR SHIPMENT #{{ $packing_list->packing_ref }}: {{ number_format($totalUnits, 0) }} PCS
                </div>
            </div>
        @endif
    </div>

</body>
</html>
