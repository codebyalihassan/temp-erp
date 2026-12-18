@php

    $type = 0;
    $materialName = "";
    $nfcFileAttached = $order_taking->nfc_file != null;
    $nfcOrder = false;
    $detailJson = null;
    if(isset($order_taking->inv_detail->json)){
        $detailJson=json_decode($order_taking->inv_detail->json,true);
        $materialName = @$detailJson["material"] && @$detailJson["material"]["product_name"] ? $detailJson["material"]["product_name"] : "";
        $type = array_key_exists("type",$detailJson) ? $detailJson["type"] : 0;
        $nfcOrder = @$detailJson["image"] == 180;
    }
    if(!$nfcOrder){
        $finishIds = @$detailJson["all_finishing"] ? array_column($detailJson["all_finishing"],"finishing_id") : [];
        $nfcOrder = array_intersect($finishIds, $nfcFinishIds);
    }
    $typeFound = @$types[$type];
    $linkedQuotePendingProduction = @$order_taking->linked_quote_not_in_production;
    $exportJobName = implode(', ', $order_taking->order_takingDetail->pluck('job_name')->toArray());
    $statusOrder = getOrderStatus($order_taking);
    $paymentStatus = getOrderPaymentStatus($order_taking);
    $exportStatus = trim(strip_tags($statusOrder));
    $ship_date = $order_taking->packingLists->map(function($packingList){
        return optional($packingList->resolveFirstShipment())->ship_date;
    })->filter()->first();
    $packedQty = 0;
    if(checkUserRoles('developer')){
        $packedQty = $order_taking->packingLists->map(function($packingList) use ($order_taking) {
            return @$packingList->packingDetail->map(function($detail) use ($order_taking) {
                return @$detail->skus->whereIn('sku_id', $order_taking->sku_name_all->pluck('id'))->map(function($sku) use ($order_taking) {
                    return @$sku->qty * @$sku->no_of_ctn;
                })->sum();
            })->sum();
        })->sum();
    }
    
@endphp
<tr data-export-order-no="{{ $order_taking->order_ref }}"
    data-export-date="{{ date('m-d-Y', strtotime($order_taking->job_date)) }}"
    data-export-job-name="{{ $exportJobName }}"
    data-export-company="{{ @$order_taking->customer->company_name }}"
    data-export-country="{{ ucfirst($countries[$order_taking->country] ?? (string) $order_taking->country) }}"
    data-export-status="{{ $exportStatus }}"
    @if($linkedQuotePendingProduction) class="linked-quote-pending-production" style="background-color: #fff3cd;" title="Linked quote {{ $linkedQuotePendingProduction['quote_ref'] }} is not yet in Production" @endif>
    <td>
        @if(@$order_taking->invoice->odoo_id == null)
            <span style="display: none;">I Love You Corneal</span>
        @endif
        {!! getUserProfileIcon($order_taking->sale_represent) !!}
    </td>
    <td>
        @if(checkUserRoles("admin"))
            <a href="{{url("admin/customer-orders-view/".$order_taking->id)}}"
               style="text-decoration: none;font-weight: bold">{{$order_taking->order_ref}}</a>
            @if($linkedQuotePendingProduction)
                <span class="badge badge-warning" style="margin-left: 4px;"
                      title="Linked quote {{ $linkedQuotePendingProduction['quote_ref'] }} is not yet in Production">
                    Linked Pending: {{ $linkedQuotePendingProduction['quote_ref'] }}
                </span>
            @endif
        @else
            <p style="font-weight: bold">{{$order_taking->order_ref}}</p>
        @endif
    </td>
    <td>
        @php
            $invoice = @$order_taking->invoice;
            $query = @$invoice->querymain;
            $project = @$query->project;
            $inv_ref = @$invoice->inv_ref;
            $inv_id = @$invoice->id;
        @endphp
        @if(checkUserRoles("it_department") && $project)
            <a style="font-weight: bold;width: 122px;text-decoration: none" target="_blank"
               href="{{url("admin/projects/{$project->serial}")}}">{{$project->project_no}} </a>
        @else
            <p style="font-weight: bold;width: 122px">{{@$project->project_no}} </p>
        @endif
    </td>
    <td>
        @if(checkUserRoles("it_department") && $query)
            <a style="font-weight: bold;width: 122px;text-decoration: none" target="_blank"
               href="{{url("admin/us-customer-order-latests/calculate_price/web/{$invoice->po_num}/edit")}}">{{$query->order_ref}} </a>
        @else
            <p style="font-weight: bold;width: 122px">{{@$query->order_ref}} </p>
        @endif
    </td>

    <td>
        @if(checkUserRoles('admin','invoice-report') && $inv_id)
            <a target="_blank"
               href="{{url("/admin/invoice-reports/$inv_id")}}"
               style="font-weight: bold;text-decoration: none">{{$inv_ref}}</a>

        @else
            <p style="font-weight: bold">{{$inv_ref}}</p>

        @endif
    </td>
    <td class="serial" style="text-align: center;">
        <button type="button"
                class="btn btn-sm copy-serial-btn"
                data-serial="{{@$order_taking->shareApprove->serial}}"
                title="Click to copy serial">
            Copy
        </button>
        <span style="display:none;">{{@$order_taking->shareApprove->serial}}</span>
    </td>

    <td>

        @php
            $project_names = $exportJobName;
            $project_names = strlen($project_names) > 20 ? substr($project_names, 0, 20) . "..." : $project_names;
        @endphp
        {{$project_names}}

    </td>
    @if (checkUserRoles('developer'))
        <td>
            @php
                $dimensions = implode(' x ',json_decode((string) $order_taking->dimension, true));                    
            @endphp
                <div style="white-space: nowrap;">{{ trim($dimensions)}}</div>
        </td>
        <td>
            @php
                $skuQuantities = json_decode((string) $order_taking->sku_qty, true);
                $totalQuantity = is_array($skuQuantities)
                    ? array_sum(array_map('floatval', $skuQuantities))
                    : 0;
            @endphp
            {{ abs($totalQuantity - round($totalQuantity)) < 0.0001
                ? number_format($totalQuantity, 0)
                : number_format($totalQuantity, 2) }}
                @if($packedQty)
                    <br>
                    <span class="font-weight-bold" style="color: green;">
                        {{ number_format($packedQty, 0) }}
                    </span>
                @endif
        </td>
    @endif
    <td>
        {{@$order_taking->customer->company_name}}
    </td>
    <td>
        @if(@$typeFound->type == 1)
            {{@$order_taking->inv_detail->plan_name ?? @$order_taking->plan->plan_method}}
        @endif
    </td>
    <td>
    <span class="font-weight-bold">
        {{date('m-d-Y', strtotime(@$order_taking->job_date))}}
    </span>
    @if($ship_date)
        <br>
        <span class="font-weight-bold" style="color: green;">
            {{date('m-d-Y', strtotime($ship_date))}}
        </span>
    @endif
    </td>
    <td>
        @php
            $fullStatus = $statusOrder." ".$paymentStatus;
            $hasAccountHold = strpos((string) $paymentStatus, 'Account Hold') !== false;
            // Account Hold blocks normal Send for Production; Without Payment path still allowed
            $nothingIsPending = !$hasAccountHold && strpos($fullStatus, "Pending") === false;
            if($order_taking->invoice && $order_taking->invoice->customer_payment_status_detail){
                // $verified = 
                // ddWithUserId(43,$order_taking->invoice->customer_payment_status_detail,$paymentStatus);
            }
        @endphp
        <div class="toolmain">{!! $statusOrder !!}
            <span class="tooltiptext">{{ $paymentStatus }}</span>
        </div>
        @if($hasAccountHold)
            <div style="margin-top:4px;">
                <span style="background-color:#b00020;color:#fff;padding:2px 6px;border-radius:4px;font-size:11px;font-weight:bold;">Account Hold</span>
            </div>
        @endif
        @if(!empty($order_taking->on_hold))
            <div style="margin-top:4px;">
                <span style="background-color:#c2410c;color:#fff;padding:2px 6px;border-radius:4px;font-size:11px;font-weight:bold;">On Hold</span>
                @if(!empty($order_taking->hold_reason))
                    <div class="toolmain" style="margin-top:2px;font-size:11px;color:#9a3412;">
                        {{ \Illuminate\Support\Str::limit($order_taking->hold_reason, 60) }}
                        <span class="tooltiptext">{{ $order_taking->hold_reason }}</span>
                    </div>
                @endif
            </div>
        @endif
        @if(!empty($order_taking->production_not_ship))
            <div style="margin-top:4px;">
                <span style="background-color:#7c2d12;color:#fff;padding:2px 6px;border-radius:4px;font-size:11px;font-weight:bold;">Produced – No Shipment</span>
            </div>
        @endif
        @if($nfcOrder )
            <span style="color:blue;font-weight: bold;"> / NFC
            @if(!$nfcFileAttached)
                    File Pending
                @endif
            </span>
        @endif
    </td>
    @if($tab == "pending")
        <td>
            @if($order_taking->shipment_status == 0)
                <div class="toolmain" style="color: red;font-weight: bolder">
                    Pending
                </div>
            @else
                @if($order_taking->change_shipment == 1)
                    <div class="toolmain"
                         style="color: green;font-weight: bolder">Not Changing
                        Required
                    </div>
                @elseif($order_taking->change_shipment == 0)
                    <div class="toolmain"
                         style="color: red;font-weight: bolder"> Changing
                        Required
                    </div>
                @endif
            @endif
        </td>

    @else
        <td>
            @if(array_key_exists($order_taking->country,$countries))
                <img class="imgclassmain{{ checkUserRoles('developer') ? ' order-flag-btn' : '' }}"
                     @if(checkUserRoles('developer'))
                         data-order-id="{{ $order_taking->id }}"
                         data-country="{{ (int) $order_taking->country }}"
                         title="Change order flag"
                         style="border: 1px solid black; cursor: pointer;"
                     @else
                         style="border: 1px solid black;"
                     @endif
                     data-id="1"
                     src="/images/{{$countries[$order_taking->country]}}.png"
                     width="50px" height="30px">
                     <span style="display: none;">{{$countries[$order_taking->country]}}</span>
                     @if(!empty($order_taking->secondary_facility))
                         <div style="font-size:10px;font-weight:700;color:#0f766e;line-height:1;margin-top:2px;">ColorWing</div>
                     @endif
            @else
                {{$order_taking->country}}
            @endif
        </td>
        @if(checkUserRoles('facility-select-on-order','admin','developer'))
            <td>
                @php
                    $isUsaOrder = (int) $order_taking->country === 3;
                    $facilityRegion = $isUsaOrder ? 'usa' : 'china';
                    static $facilityCache = [];
                    if (!array_key_exists($facilityRegion, $facilityCache)) {
                        $facilityCache[$facilityRegion] = \App\Models\Facility::query()
                            ->where('region', $facilityRegion)
                            ->where('is_active', 1)
                            ->orderBy('sort_order')
                            ->pluck('name', 'id')
                            ->toArray();
                    }
                    $facilityOptions = $facilityCache[$facilityRegion];
                    if (empty($facilityOptions)) {
                        $facilityOptions = [];
                    }
                @endphp
                @if(empty($order_taking->country))
                    <span class="text-danger small" style="font-weight: 600;">Country required</span>
                @elseif($order_taking->is_delivered == 0 || checkUserRoles('developer'))
                    @php
                        $facilityName = @$order_taking->facility->name ?: 'Select Facility';
                    @endphp
                    <div class="custom-style-select">
                        <div class="designer-editable facility-editable"
                             data-order-id="{{ $order_taking->id }}"
                             data-facility-id="{{ (int) $order_taking->facility_id }}">
                            <span class="designer-display facility-display" title="Click to change facility">
                                <span class="designer-name-text facility-name-text">{{ $facilityName }}</span>
                            </span>
                            <select class="designer-select facility-select" style="display:none;"
                                    data-order-id="{{ $order_taking->id }}"
                                    data-prev="{{ (int) $order_taking->facility_id }}">
                                <option value="">Select Facility</option>
                                @foreach ($facilityOptions as $facilityValue => $facilityLabel)
                                    <option value="{{ $facilityValue }}" {{ (int) $order_taking->facility_id === (int) $facilityValue ? 'selected' : '' }}>
                                        {{ $facilityLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @elseif(@$order_taking->facility)
                    <span>{{ @$order_taking->facility->name }}</span>
                @endif
            </td>
        @else

        @endif
    @endif

    <td>
        @if($typeFound && @$typeFound->name)
        <span class="font-weight-bold" style="color:{{$typeFound->color}};">
                    {{$typeFound->name}}</span>
                    @endif
    </td>
    @php
        $weight=0;
        if($detailJson){
             try {
                weight_calculate_single_detail($detailJson);
            } catch (Exception $e) {
                $weight=444222444;
            }
            if(@$weight==444222444){
                $weight=0;
            }else{
                $wps = @$detailJson->wps;
                $weight2 = @$detailJson->weight;
                $weight=round(((array_sum(json_decode($order_taking->sku_qty) ?? []) * ($weight2 ?? 1)) / 1000), 0);
            }
        }
    @endphp


    <td><span style="font-weight: 800">
        @if(isset($weight) && $weight != 0)
                {{ $weight }} KG
        @else
                ..
        @endif
                                         </span></td>
    <td>
        @if($order_taking->approve_by_manager)
            <span class="tooltips">
                {{@$order_taking->approveByUser->name}}
                <span class="tooltiptext">
                    <span style="color: #38b0f1;">{{ $order_taking->approval_comments }}</span>
                </span>
            </span>

        @endif
    </td>
    <td>
        @if(!empty($order_taking->odoo_id_new))
            <span style="font-weight: 700; color: #0f766e;">{{ $order_taking->odoo_id_new }}</span>
        @else
            <span style="color: #b91c1c; font-weight: 600;">Not Sent</span>
            @if(checkUserRoles('logistic', 'accountant', 'admin'))
                <div style="margin-top: 6px;">
                    <button type="button"
                            class="btn btn-sm send-to-odoo-btn"
                            data-order-id="{{ $order_taking->id }}"
                            style="background:#117a8b;color:#fff;border:none;padding:3px 8px;font-size:11px;">
                        Send to Odoo
                    </button>
                </div>
            @endif
        @endif
    </td>
    <td class="no-sort no-click text-right" id="bread-actions">
        @include('vendor.voyager.portal_customer_order.action-buttons')
    </td>
</tr>
