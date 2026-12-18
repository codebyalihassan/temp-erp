<div class="dropdown rfq-actions-dd">
    <button class="btn btn-primary dropdown-toggle rfq-actions-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        Actions <span class="caret"></span>
    </button>
    <ul class="dropdown-menu dropdown-menu-right rfq-actions-menu">
        @if(isset($pendingEstimateInvoiceMap) && isset($pendingEstimateInvoiceMap[$queryId]))
            <li>
                <a href="{{ url('admin/us-estimate-invoice/shipping-calculate-view/'.$pendingEstimateInvoiceMap[$queryId].'?return_to_order=1') }}">Set Shipment Rate</a>
            </li>
        @endif
        @if(!$isCommercial)
            @if($viewCads && $query->order_Detail->count() && $query->order_Detail[0]->pdf_id != null)
                <li>
                    <a href="{{ url("admin/pending-dielines?query=$queryId") }}">View Cad Dielines</a>
                </li>
            @endif
            @if($addDie && @$pass == 1 && $queryStatusOrder == 1)
                <li>
                    <a href="{{ url("admin/us-customer-order-latests/dieline/$queryId/edit") }}">Add Dieline</a>
                </li>
            @endif
            @if($reProcess && $query->id > 4000 && $queryType == 2 && $queryStatusOrder > 0)
                <li>
                    <button type="button" data-id="{{ $queryId }}" onclick="reprocessQuery(this)">Re-process</button>
                </li>
            @endif
            @if($havePlans && $viewPlans)
                <li>
                    <a target="_blank" href="{{ url("admin/query-plans/$queryId") }}">View Plans</a>
                </li>
            @endif
        @endif
        @if($queryStatusOrder != 6)
            @if($viewQuote && $queryStatusOrder > 3)
                <li>
                    <a href="{{ url("admin/$breadPrefix/$queryId/quote") }}">View Quote</a>
                </li>
            @endif
            @if((int) $queryStatusOrder === 4 && checkUserRoles('admin','sales') && $hasRecordAccess && \App\Models\QuoteChangeRequest::canStartForQuery($queryId))
                @php $qcrPending = \App\Models\QuoteChangeRequest::hasPendingForQuery($queryId); @endphp
                <li>
                    @if($qcrPending)
                        <a href="{{ url('admin/quote-change-requests') }}">Change request pending</a>
                    @else
                        <a href="{{ url('admin/quote-change-requests/create/' . $queryId) }}">Quote Change Request</a>
                    @endif
                </li>
            @endif
            @if(in_array($queryStatusOrder, [4, 5]) && $isAdmin)
                <li>
                    <a href="{{ url($pricingUrl) }}">View Prices</a>
                </li>
            @endif
            @if(@$pass == 1 && $queryStatusOrder > 3 && $createEstimate && $hasRecordAccess && !$query->blocksCreateEstimateInvoice())
                <li>
                    <a href="{{ url("admin/$breadPrefix/$queryId/estimate-invoice") }}"
                       @if(array_key_exists($queryId, $queries_for_pending_approval_with_status))
                           class="confirm-first"
                           data-status="{{ $queries_for_pending_approval_with_status[$queryId] }}"
                           data-id="{{ $pending_approval_ids[$queryId] }}"
                       @endif
                    >Create Estimate Invoices</a>
                </li>
            @endif
            @if($addTag && $queryStatusOrder == 4 && ($query->sale_representative_id == $user->id || @$isAdmin))
                <li>
                    <a href="javascript:void(0)" class="open-modal"
                       data-id="{{ $queryId }}"
                       data-comment="{{ $query->comment }}"
                       data-tag="{{ $query->tag }}"
                       data-toggle="modal"
                       data-target="#myModal">Add Tag</a>
                </li>
            @endif
            @if($addTag && !empty($query->tag) == 1 && ($query->sale_representative_id == $user->id || @$isAdmin || checkUserRoles('supervisor', 'excellence-manager')))
                <li>
                    <a href="javascript:void(0)" class="open-modal"
                       data-id="{{ $queryId }}"
                       data-comment="{{ $query->comment }}"
                       data-tag="{{ $query->tag }}"
                       data-tag-name="{{ @$query->querytag->name ?? '' }}"
                       data-image="{{ $query->tag_img }}"
                       data-toggle="modal"
                       data-target="#viewTagModal">View Tag</a>
                </li>
            @endif
        @endif
        @php
            $hasThirdPartyTag = @$query->tag_names && in_array(getThirdPartyTagName(), json_decode(@$query->tag_names));
        @endphp
        @if(checkUserRoles('it_department'))
            <li>
                <a href="javascript:void(0)" class="view-logs" data-id="{{ $queryId }}" data-toggle="modal" data-target="#viewLogModal">View logs</a>
            </li>
            @if(@$queryType == 10 && !$hasThirdPartyTag)
                <li>
                    <a href="javascript:void(0)" class="send-to-third-party" data-id="{{ $queryId }}">Send to Third Party</a>
                </li>
            @endif
        @endif
        @if(checkUserRoles('it_department', 'usa-sale-agent'))
            <li>
                <a href="javascript:void(0)" class="change-customer" data-id="{{ $queryId }}" data-toggle="modal" data-is-request="1" data-target="#changeCustomerModal">Change Customer Request</a>
            </li>
        @endif
        @if(checkUserRoles('it_department', 'third-party-prices') && $hasThirdPartyTag)
            <li>
                <a href="{{ url("admin/$breadPrefix/$queryId/other-prices") }}">Update Prices</a>
            </li>
        @endif
        @if(checkUserRoles('gravure-checking', 'admin') && $query->tag_names && in_array('Send for Gravure Checking', json_decode($query->tag_names)))
            <li>
                <a href="{{ url('/admin/us-customer-order-latests/' . $query->id . '/gravure-checking') }}">Check Gravure</a>
            </li>
        @endif
    </ul>
</div>
