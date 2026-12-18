@php
    $isMerge = $invoice->po_num == "merge";
    $isManual = $invoice->po_num == "manual";
    $haveOdooId = $invoice->odoo_id;
    $isInvoiceType0 = $invoice->invoice_type == 0;
    $isCanceled = $invoice->status == 1;
    $isDomainLive = isDomainLive();
    $isAdmin = checkUserRoles('admin');
    $isManager = checkUserRoles('manager');
    $isAccountant = checkUserRoles('accountant');
    $isSales = checkUserRoles('sales');
    $isInvoicesView = checkUserRoles('invoices_view');
    $odooTab = strpos($tab, "odoo") !== false;
    $isQueryInvoice = is_numeric($invoice->po_num);
@endphp
    <div class="dropdown">
        <button class="btn btn-primary dropdown-toggle"
                type="button" data-toggle="dropdown">Actions
            <span class="caret"></span></button>
        <ul class="dropdown-menu">

            @if(checkUserRoles('manager','admin','accountant','sales','invoices_view'))
                {!! buttonDynamic(url("admin/query-account/{$invoice->id}"), 'View Invoice', 'darkgray','voyager-eye','target="_blank"') !!}
            @endif
            @if($isParent)
                @if(checkUserRoles('admin','manager','accountant'))
                    <li>
                        <button data-toggle="modal" data-target="#approveMergeInvoiceModal"
                                data-id="{{$invoice->id}}"
                                style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px"
                                class="approve-merge-invoice">
                            <i class="voyager-eye"></i> <span>Approve</span>
                        </button>
                    </li>
                @endif
            @elseif($invoice->po_num=="manual")
            @else

                @if(!$isCanceled)
                    @if(checkUserRoles('admin','sales'))
                        {!! buttonDynamic(url("admin/commercial-invoice/order/{$invoice->id}"), 'View Order', '#10a91d','voyager-eye') !!}
                    @endif
                    @if(is_numeric($invoice->po_num) && checkUserRoles('admin','sales') && empty($invoice->p_id) && \App\Models\QuoteChangeRequest::canStartForQuery($invoice->po_num, $invoice))
                        @php
                        $qcrPending = \App\Models\QuoteChangeRequest::hasPendingForQuery($invoice->po_num);
                        $additionalParamforQuoteChangeRequest = '';
                        if($invoice->estimate_detail->first()->type > 4){
                            $additionalParamforQuoteChangeRequest = '?id=banner';
                        }
                        @endphp
                        <li>
                            @if($qcrPending)
                                <a href="{{ url('admin/quote-change-requests') }}"
                                   style="text-decoration: none;background: #6c757d;color:white; font-size: 12px;padding: 5px 7px">
                                    <i class="voyager-params"></i> <span>Change request pending</span>
                                </a>
                            @else
                                <a href="{{ url('admin/quote-change-requests/create/' . $invoice->po_num . $additionalParamforQuoteChangeRequest) }}"
                                   style="text-decoration: none;background: #f0ad4e;color:white; font-size: 12px;padding: 5px 7px">
                                    <i class="voyager-edit"></i> <span>Invoice Change Request</span>
                                </a>
                            @endif
                        </li>
                    @endif
                        @if(checkUserRoles('developer'))
                            {{-- {!! buttonDynamic(url("admin/commercial-invoice/changing/{$invoice->id}"), 'Edit Invoice New', '#10a91d','voyager-eye') !!} --}}
                        @endif
                    @if(checkUserRoles('admin','sales') && hasRecordEditAccess($invoice->sale_rep, optional($invoice)->customer) && !in_array($invoice->id,$pending_approval_ids))
                        {!! buttonDynamic(url("admin/create_work_order/{$invoice->id}"), 'Create Work Order', '#307b8d','voyager-edit') !!}
                    @endif
                    @if(checkUserRoles('admin','manager','accountant'))
                        @if($invoice->customer_payment_status_detail_count > 0 && $invoice->invoice_type == 0)
                            <li>
                                <button href=''
                                        id="check_payment_invoice_btn"
                                        data-action="{{$invoice->id}}"
                                        style="text-decoration: none;background: orangered;color:white;font-size: 12px;padding: 5px 7px;width: 70%;border: 1px solid orangered;">
                                    <span>Review Invoice</span>
                                </button>
                            </li>
                        @endif
                    @endif
                    @if(checkUserRoles('admin'))
                        @if($invoice->invoice_type == 0)
                            {!! buttonDynamic(url("/admin/invoice-reports/{$invoice->id}"), 'Report', 'yellowgreen','voyager-edit') !!}
                        @endif
                    @endif
                @endif
            @endif

            {{-- Cacle Invoice Buttons --}}
            @include('vendor.voyager.query-account.cancel-invoice-buttons')
            @if($isCanceled && checkUserRoles('developer') && !in_array($invoice->id, $pending_approval_ids ?? []))
                {{-- <li>
                    <button type="button"
                            class="request-cancel-to-accounts"
                            data-id="{{ $invoice->id }}"
                            onclick="handleRequestCancelToAccounts(this)"
                            style="text-decoration: none;padding: 5px 7px;color: white;background: #b45309;font-size: 12px;border: none;width: 100%;text-align: left;">
                        <i class="voyager-params"></i>
                        <span>Send Cancel to Accounts</span>
                    </button>
                </li> --}}
            @endif
            {{-- @if(checkUserRoles("admin","sales") && (!$haveOdooId || checkUserRoles("admin")) && $isQueryInvoice && $isInvoiceType0 && !in_array($invoice->id, $disCountRequestIds))
                <li>
                    <button type="button" 
                            data-toggle="modal" 
                            data-target="#discountFactorModal"
                            data-invoice-id="{{$invoice->id}}"
                            data-invoice-total="{{$invoice->total}}"
                            style="text-decoration: none;background: #6f42c1;color:white; font-size: 12px;padding: 5px 7px;width: 100%;border: 1px solid #6f42c1;text-align: left;">
                        <i class="voyager-edit"></i>
                        <span>Discount Factor</span>
                    </button>
                </li>
            @endif --}}
            @php
                $adjustmentMaxedInvoiceIds = $adjustmentMaxedInvoiceIds ?? [];
                $invoiceAdjustmentMeta = $invoiceAdjustmentMeta ?? [];
                $thisAdjustmentMeta = $invoiceAdjustmentMeta[$invoice->id] ?? ['count' => 0, 'types' => [], 'has_pending' => false, 'items' => []];
                $thisAdjustmentExistingTypes = '';
                $thisAdjustmentRemaining = !empty($thisAdjustmentMeta['has_pending']) ? 0 : 2;
                $thisAdjustmentItems = $thisAdjustmentMeta['items'] ?? [];
                // ddWithUserId(43,$thisAdjustmentItems);

                $canManageInvoiceAdjustments = (checkUserRoles("admin") || (checkUserRoles("sales") && hasRecordAccess($invoice->sale_rep, optional($invoice)->customer)))
                    && $isQueryInvoice
                    && $isInvoiceType0;
            @endphp
            @if($canManageInvoiceAdjustments && $thisAdjustmentRemaining > 0)
                <li>
                    <button type="button"
                            data-toggle="modal"
                            data-target="#invoiceAdjustmentsModal"
                            data-invoice-id="{{$invoice->id}}"
                            data-invoice-total="{{$invoice->total}}"
                            data-inv-ref="{{$invoice->inv_ref}}"
                            data-existing-types="{{ $thisAdjustmentExistingTypes }}"
                            data-remaining="{{ $thisAdjustmentRemaining }}"
                            style="text-decoration: none;background: #0d6efd;color:white; font-size: 12px;padding: 5px 7px;width: 100%;border: 1px solid #0d6efd;text-align: left;">
                        <i class="voyager-edit"></i>
                        <span>Invoice Adjustments</span>
                    </button>
                </li>
            @endif
            @if($canManageInvoiceAdjustments && count($thisAdjustmentItems) > 0)
                <li>
                    <button type="button"
                            data-toggle="modal"
                            data-target="#removeInvoiceAdjustmentsModal"
                            data-invoice-id="{{$invoice->id}}"
                            data-inv-ref="{{$invoice->inv_ref}}"
                            data-adjustments="{{ e(json_encode($thisAdjustmentItems)) }}"
                            style="text-decoration: none;background: #dc3545;color:white; font-size: 12px;padding: 5px 7px;width: 100%;border: 1px solid #dc3545;text-align: left;">
                        <i class="voyager-trash"></i>
                        <span>Remove Adjustment</span>
                    </button>
                </li>
            @endif
            @if($odooTab && $isInvoiceType0 && !$haveOdooId && !$isMerge && !$isCanceled && checkUserRoles('admin','accountant') && isDomainLive())
                <li>
                    <button type="button" 
                            data-toggle="modal" 
                            data-target="#odooNumberModal"
                            data-invoice-id="{{$invoice->id}}"
                            data-inv-ref="{{$invoice->inv_ref}}"
                            style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px;width: 100%;border: 1px solid orangered;text-align: left;">
                        <i class="voyager-edit"></i>
                        <span>Add Odoo Number</span>
                    </button>
                </li>    
                <li>
                    <form onsubmit="return confirm('Are you sure to send to Odoo?')"
                            action="{{url("admin/customer-invoice-in-oddo/".$invoice->id)}}"
                            method="post">
                        @csrf
                        <button type="submit"
                                style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                            <i class="voyager-eye"></i>
                            <span>Send To Odoo</span>
                        </button>
                    </form>
                </li>
            @endif
            @if(checkUserRoles('admin') && $invoice->production_orders_count != $invoice->total_orders_count && is_numeric($invoice->po_num))
                <li>
                    <button type="button" 
                            data-toggle="modal" 
                            data-target="#removeOrderModal"
                            data-invoice-id="{{$invoice->id}}"
                            data-inv-ref="{{$invoice->inv_ref}}"
                            class="remove-order-btn"
                            style="text-decoration: none;background: #dc3545;color:white; font-size: 12px;padding: 5px 7px;width: 100%;border: 1px solid #dc3545;text-align: left;">
                        <i class="voyager-trash"></i>
                        <span>Remove Order</span>
                    </button>
                </li>
            @endif
        </ul>
    </div>
