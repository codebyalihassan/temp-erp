<div class="dropdown" style="display:flex;flex-direction:column">
    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown"
            style="margin-bottom:-10px; @if(@$isMobile) width: 85% !important; @endif">Actions
        <span class="caret"></span></button>
    <ul class="dropdown-menu" style="position: relative">
        <li>
            <a href='{{url("admin/$breadPrefix/$queryId")}}'
               style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                <i class="voyager-eye"></i> <span>View Order</span>
            </a>
        </li>
        @if(isset($pendingEstimateInvoiceMap) && isset($pendingEstimateInvoiceMap[$queryId]))
            <li>
                <a href='{{url("admin/us-estimate-invoice/shipping-calculate-view/".$pendingEstimateInvoiceMap[$queryId]."?return_to_order=1")}}'
                   style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                    <i class="voyager-eye"></i> <span>Set Shipment Rate</span>
                </a>
            </li>
        @endif
        @if(!$isCommercial)
            @if($viewCads && $query->order_Detail->count() && $query->order_Detail[0]->pdf_id!=null)
                <li>

                    <a href='{{url("admin/pending-dielines?query=$queryId")}}'
                       style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                        <i class="voyager-eye"></i> <span>View Cad Dielines</span>
                    </a>
                </li>
            @endif
            @if($addDie && @$pass==1 &&  $queryStatusOrder == 1)
                <li>
                    <a href='{{url("admin/us-customer-order-latests/dieline/$queryId/edit")}}'
                       style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                        <i class="voyager-edit"></i> <span>Add Dieline</span>
                    </a>
                </li>
            @endif
            @if($viewDie && $queryStatusOrder == 2)
                {{-- <li>
                    <a style=" height: 11px; padding: 5px; padding-bottom: 11px; padding-left: 10px; text-decoration: none; "
                       href="" class="btn btn-success" id="ok" data-toggle="modal"
                       tabindex="-1"
                       data-target="#dieline" data-id="{{$queryId}}"
                       data-img="{{@$query->dieline_files}}">
                        <i class="voyager-eye"></i> <span>View Dieline</span>
                    </a>
                </li> --}}
            @endif
            @if($reProcess && $query->id > 4000 && $queryType == 2 && $queryStatusOrder > 0)
                <li>
                        <button data-id="{{$queryId}}" onclick="reprocessQuery(this)"
                            style=" padding: 4px;text-align: start;margin: 0;width: -webkit-fill-available;"
                            type="submit" class="btn btn-primary"><i
                                class="voyager-refresh"></i> <span>Re-process</span>
                        </button>
                </li>
            @endif
            @if($havePlans && $viewPlans)
                <li>
                    <a target="_blank" href='{{url("admin/query-plans/$queryId")}}'
                       style="text-decoration: none;background: #b6c811;color:white; font-size: 12px;padding: 5px 7px">
                        <i class="voyager-eye"></i> <span>View Plans</span>
                    </a>

                </li>
            @endif
        @endif
        @if($queryStatusOrder != 6)
            @if($viewQuote && $queryStatusOrder > 3)
                <li>
                    <a href='{{url("admin/$breadPrefix/$queryId/quote")}}'
                       style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                        <i class="voyager-eye"></i> <span>View Quote</span>
                    </a>
                </li>

            @endif
            @if((int) $queryStatusOrder === 4 && checkUserRoles('admin','sales') && $hasRecordAccess && \App\Models\QuoteChangeRequest::canStartForQuery($queryId))
                @php $qcrPending = \App\Models\QuoteChangeRequest::hasPendingForQuery($queryId); @endphp
                <li>
                    @if($qcrPending)
                        <a href='{{ url("admin/quote-change-requests") }}'
                           style="text-decoration: none;background: #6c757d;color:white; font-size: 12px;padding: 5px 7px">
                            <i class="voyager-params"></i> <span>Change request pending</span>
                        </a>
                    @else
                        <a href='{{ url("admin/quote-change-requests/create/" . $queryId) }}'
                           style="text-decoration: none;background: #f0ad4e;color:white; font-size: 12px;padding: 5px 7px">
                            <i class="voyager-edit"></i> <span>Quote Change Request</span>
                        </a>
                    @endif
                </li>
            @endif
            @if($edit && ($isAdmin || ($pass && in_array($queryStatusOrder, [-3, 0]))))
                {!! buttonDynamic(url("admin/$breadPrefix/$queryId/edit"), 'Edit Order Form', '#2bd648', 'voyager-edit') !!}
            @endif
            @if(in_array($queryStatusOrder,[4,5]) && $isAdmin)
                <li>
                    <a href='{{url($pricingUrl)}}'
                       style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                        <i class="voyager-edit"></i> <span>View Prices</span>
                    </a>
                </li>
            @endif

            @php
                $isCustomerBdEditor = false;
                if ($hasRecordAccess && optional($query->customer)->bd_id && bdCanOperateBeforeProduction($query->customer)) {
                    $__bdUserIds = array_map('intval', array_merge(
                        [(int) auth()->id()],
                        auth()->user()->children->pluck('id')->all()
                    ));
                    $isCustomerBdEditor = in_array((int) $query->customer->bd_id, $__bdUserIds, true);
                }
                $canCreateEstimateButton = !empty($createEstimate) || $isCustomerBdEditor;
            @endphp
            @if(@$pass==1 && $queryStatusOrder > 3 && $canCreateEstimateButton && $hasRecordAccess && !$query->blocksCreateEstimateInvoice())
                @php $customerProfileMessage = customerInvoiceProfileMessage(optional($query)->customer); @endphp
                <li>
                    @if($customerProfileMessage)
                        <a @if($query->customer_id) href='{{ url("admin/us-customers/" . $query->customer_id . "/customer_edit") }}' @endif
                           title="{{ $customerProfileMessage }}"
                           style="text-decoration: none;color:white;background-color: #c0392b; font-size: 12px;padding: 5px 7px;">
                            <i class="voyager-warning"></i> <span>Fix Customer Info</span>
                        </a>
                    @else
                        <a href='{{url("admin/$breadPrefix/$queryId/estimate-invoice")}}'
                           @if(array_key_exists($queryId,$queries_for_pending_approval_with_status)) class="confirm-first"
                           data-status="{{$queries_for_pending_approval_with_status[$queryId]}}"
                           data-id="{{$pending_approval_ids[$queryId]}}" @endif
                           style="text-decoration: none;color:antiquewhite;background-color: #9e2d9e; font-size: 12px;padding: 5px 7px;">
                            <i class="voyager-create"></i>Create Estimate Invoices <span></span>
                        </a>
                    @endif
                </li>
            @endif



            @if($addTag && $queryStatusOrder == 4 && ($query->sale_representative_id == $user->id || @$isAdmin))

                <li>
                    <a style=" border:none;text-decoration: none;background: #22a7f0;color:white; font-size: 12px;padding: 5px 7px;text-align: left;"
                       type="button" class="btn btn-primary open-modal" data-id="{{$queryId}}"
                       data-comment="{{$query->comment}}" data-tag="{{$query->tag}}"
                       data-toggle="modal"
                       data-target="#myModal"><i class="voyager-create"></i>Add Tag</a></li>

            @endif

            @if($addTag && !empty($query->tag) == 1 && ($query->sale_representative_id == $user->id || @$isAdmin || checkUserRoles("supervisor","excellence-manager")))

                <li>
                    <a style=" border:none;text-decoration: none;background: #4ffd55;color:white; font-size: 12px;padding: 5px 7px;text-align: left;"
                       type="button" class="btn btn-primary open-modal" data-id="{{$queryId}}"
                       data-comment="{{$query->comment}}" data-tag="{{$query->tag}}" data-tag-name="{{@$query->querytag->name ?? ''}}" data-image="{{$query->tag_img}}"
                       data-toggle="modal"
                       data-target="#viewTagModal"><i class="voyager-create"></i>View Tag</a></li>

            @endif
        @endif
        @php
        $hasThirdPartyTag = @$query->tag_names && in_array(getThirdPartyTagName(), json_decode(@$query->tag_names));
        @endphp
        @if(checkUserRoles("it_department"))
        <li>
            <a
                style="border:none;text-decoration: none;background: peru;color:white; font-size: 12px;padding: 5px 7px;text-align: left;"
                type="button" class="btn btn-primary view-logs" data-id="{{$queryId}}"
                data-toggle="modal"
                data-target="#viewLogModal">View logs</a></li>
                @if(@$queryType == 10 && !$hasThirdPartyTag)
                <li>
                <a
                    style="border:none;text-decoration: none;background: rgb(63, 196, 205);color:white; font-size: 12px;padding: 5px 7px;text-align: left;"
                    type="button" class="btn btn-primary send-to-third-party" data-id="{{$queryId}}"
                    >Send to Third Party</a></li>
                    @endif
        @endif
          
        @if(checkUserRoles("it_department","usa-sale-agent"))
        <li>
            <a
                style="border:none;text-decoration: none;background: #196380;color:white; font-size: 12px;padding: 5px 7px;text-align: left;"
                type="button" class="btn btn-primary change-customer" data-id="{{$queryId}}"
                data-toggle="modal" data-is-request="1"
                data-target="#changeCustomerModal">Change Customer Request</a></li>
@endif
@if(checkUserRoles("it_department","third-party-prices") && $hasThirdPartyTag)
        <li>
            <a
                style="border:none;text-decoration: none;background: #4e50ae;color:white; font-size: 12px;padding: 5px 7px;text-align: left;"
                type="button" class="btn btn-primary" data-id="{{$queryId}}"
                href='{{url("admin/$breadPrefix/$queryId/other-prices")}}'
                >Update Prices</a></li>
@endif

@if (checkUserRoles('gravure-checking', 'admin') && $query->tag_names && in_array("Send for Gravure Checking", json_decode($query->tag_names)))
                <li>
                    <a href="{{ url('/admin/us-customer-order-latests/' . $query->id . '/gravure-checking') }}"
                        style="text-decoration: none;color: white;background: #4a05fa; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                        <span>Check Gravure</span>
                    </a>
                </li>
        @endif
          

    </ul>
</div>
