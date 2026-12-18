<div class="dropdown">
    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
        <span class="caret"></span></button>
    <ul class="dropdown-menu">
        <li>
            <a href='{{ url('admin/customer-orders-view/' . $order_taking->id) }}'
                style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                <span>View Order</span>
            </a>
        </li>
        <li>
            <a class="view-shipment-address" data-order-id="{{ $order_taking->id }}"
                style="cursor: pointer; text-decoration: none;background: teal;color:white; font-size: 12px;padding: 5px 7px">
                <span>Shipment Address</span>
            </a>
        </li>
        @if (
            checkUserRoles('developer')
            // || (
            //     checkUserRoles('sales', 'bd')
            //     && hasRecordAccess($order_taking->sale_rep, $order_taking->customer)
            // )
        )
            <li>
                <button type="button"
                    class="add-multiple-shipment-addresses"
                    data-order-id="{{ $order_taking->id }}"
                    data-order-no="{{ $order_taking->order_ref }}"
                    data-customer-id="{{ $order_taking->customer_id }}"
                    data-shipping-id="{{ $order_taking->shipping_id }}"
                    style="cursor: pointer; text-decoration: none;background: #0d9488;color:white; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width:100%;text-align:left;">
                    <span>Add Multiple Shipment Options</span>
                </button>
            </li>
        @endif
        @if ($tab != 'pending')
            <li>
                <a href='{{ url('admin/portal-complete-orders/pdf/' . $order_taking->id) }}' class="view-pdf-order"
                    data-order-id="{{ $order_taking->id }}"
                    style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                    <span>View PDF</span>
                </a>
            </li>
        @endif

        @if (checkUserRoles('admin') ||
                ($tab == 'pending' && hasRecordAccess($order_taking->sale_rep, $order_taking->customer)))
            {{-- <li>
                <a style="cursor: pointer; text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px"
                   href="{{url("/admin/change-address/order/{$order_taking->id}")}}">
                    <i class="voyager-eye"></i>
                    <span>Change Address</span>
                </a>
            </li> --}}
        @endif
        @if (checkUserRoles('admin', 'sales', 'bd') && !in_array($order_taking->id, $pending_approval_ids_for_addressChange) && $order_taking->ship_status == 0 && hasRecordAccess($order_taking->sale_rep, $order_taking->customer))
            <li>
                <button class="request-address-change" data-ship="{{ $order_taking->shipping_id }}"
                    data-customer="{{ $order_taking->customer_id }}" data-id="{{ $order_taking->id }}"
                    style="cursor: pointer; text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px;">
                    Address Change
                </button>
            </li>
        @endif
        @if (checkUserRoles('admin'))
            @if ($tab == 'completed' || $tab == 'complete')
                <li>
                    <a class="sendtopending" data-browse="{{ $order_taking->id }}"
                        style="cursor: pointer; text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                        <span>Reverse Order</span>
                    </a>
                </li>
            @endif
            {{-- <li>
                <a class="ReverseToQC" data-browse="{{ $order_taking->id }}"
                    style="cursor: pointer; text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                    <span>Reverse To QC</span>
                </a>
            </li> --}}

        @endif
        {{--                                                        @if ($order_taking->id == 4978) --}}
        {{--                                                        @dd($order_taking->new_status2) --}}
        {{--                                                        @endif --}}
        {{-- @if($order_taking->ref_order_id == 13458 && auth()->user()->id == 43)
                @dd(43,$order_taking,$hasAccountHold,$nothingIsPending,$order_taking->shipment_status);
                @endif --}}
        @if (checkUserRoles('admin', 'accountant', 'send-production-order') && $order_taking->new_status == 0)

            @if ($order_taking->change_shipment == 1 && $order_taking->invoice_type == 0 && (!$nfcOrder || $nfcFileAttached))
                {{-- Without Payment override: allowed even on Account Hold --}}
                @if ($order_taking->without_payment_status == 1 && @$order_taking->qc_approve == 2)
                    <li>
                        <a href='{{ url("admin/customer-orders/send_for_production/{$order_taking->id}/edit") }}'
                            style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                            <span>Send for Production</span>
                        </a>
                    </li>
                @elseif(empty($hasAccountHold) && $nothingIsPending && $order_taking->shipment_status == 1)
                
                {{-- @if($order_taking->ref_order_id == 13458 && auth()->user()->id == 43) --}}
                {{-- @dd(43,empty($hasAccountHold) && $nothingIsPending && $order_taking->shipment_status == 1); --}}
                {{-- @endif --}}
                    <li>
                        <a href='{{ url("admin/customer-orders/send_for_production/{$order_taking->id}/edit") }}'
                            style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                            <span>Send for Production</span>
                        </a>
                    </li>
                @endif
            @endif
        @endif
        @if (
            $order_taking->new_status == 0
            && $order_taking->without_payment_status == 0
            && $order_taking->invoice_type == 0
            && $order_taking->qc_approve == 2
            && (
                checkUserRoles('admin', 'send-production-order', 'supervisor')
                || (checkUserRoles('sales', 'bd') && hasRecordAccess($order_taking->sale_rep, $order_taking->customer))
            )
        )
            @if (!in_array($order_taking->id, $pending_approval_ids_for_without_payment ?? []))
                <li>
                    <button type="button" class="request-proceed-without-payment-btn"
                        data-id="{{ $order_taking->id }}"
                        data-order-ref="{{ $order_taking->order_ref }}"
                        data-customer-name="{{ @$order_taking->customer->company_name }}"
                        style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: left;white-space: nowrap;">
                        Request Deferred Payment
                    </button>
                </li>
            @endif
        @endif
        @if ($order_taking->plan_id && !checkUserRoles('assistant-sales-manager'))
            <li>
                <a href='{{ url('admin/portal-complete-orders/' . $order_taking->id . '/view-images') }}'
                    style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                    <span>View Images</span>
                </a>
            </li>
        @endif
        @if (checkUserRoles('admin') &&
                $tab == 'pending' &&
                $order_taking->change_shipment == 0 &&
                $order_taking->invoice_type == 0)
            {{-- @if (!checkUserRoles('sales') || $order_taking->sale_represent->user_id == $user->id)
                <li>
                    <a href='{{ url("admin/change_address/{$order_taking->id}/edit") }}'
                        style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                        <span>Edit Address</span>
                    </a>
                </li>
            @endif --}}
        @endif

        @if (checkUserRoles('logistic', 'admin') && $order_taking->is_delivered && $tab != 'pending')
            <li>
                <a target="_blank"
                    style="cursor: pointer; text-decoration: none;background: cornflowerblue;color:white; font-size: 12px;padding: 5px 7px"
                    href="{{ url('/admin/portal-complete-orders/' . $order_taking->id) }}">
                    <i class="voyager-file-text"></i>
                    <span>Order Summary</span>
                </a>
            </li>
        @endif
        @if (checkUserRoles('it_department') && $type == 2 && $order_taking->country == 3 && $order_taking->color_wing_order_id == null)
            <li>
                <button onclick="sendOrderInColorWing(this,'{{ $order_taking->id }}')"
                    style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                    <i class="voyager-edit"></i>
                    <span>Send To Color Wing</span>
                </button>
            </li>
        @endif
        @if (
            checkUserRoles('create_combination', 'developer') &&
                $type == 1 &&
                (int) $order_taking->facility_id === 4 &&
                $order_taking->color_wing_order_id == null
        )
            <li>
                <button type="button" class="send-order-to-westcott-btn"
                    data-order-id="{{ $order_taking->id }}"
                    style="text-decoration: none;color: white;background: #0d6efd; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                    <i class="voyager-upload"></i>
                    Send to Westcott
                </button>
            </li>
        @endif
        @if (
            checkUserRoles('create_combination', 'developer') &&
                $type == 1 &&
                (int) $order_taking->facility_id === 3 &&
                $order_taking->color_wing_order_id == null
        )
            <li>
                <button type="button" class="send-order-to-colorwing-folding-btn"
                    data-order-id="{{ $order_taking->id }}"
                    style="text-decoration: none;color: white;background: #6610f2; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                    <i class="voyager-upload"></i>
                    Send to Colorwing
                </button>
            </li>
        @endif
        @if (checkUserRoles('developer') && $order_taking->country == 2 && $order_taking->production_flow_system_id == null && $order_taking->new_status == 3)
            <li>
                <button onclick="sendOrderToChinaProduction(this,'{{ $order_taking->id }}')"
                    style="text-decoration: none;color: white;background: #e64a19; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                    <i class="voyager-edit"></i>
                    Send To China Production
                </button>
            </li>
        @endif

        @if (checkUserRoles('it_department') && $nfcOrder)
            @if ($order_taking->new_status == 0 || checkUserRoles("developer"))
                <li>
                    <button class="attach-nfc-file" data-order-id="{{ $order_taking->id }}"
                        data-order-ref="{{ $order_taking->order_ref }}"
                        style="text-decoration: none;color: white;background: #4a05fa; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                        <span>Attach NFC File</span>
                    </button>
                </li>
            @endif
{{--            @if ($order_taking->inward_links == null)--}}
                <li>
                    <button type="button" data-order="{{ $order_taking->order_ref }}"
                        data-links="{{ $order_taking->inward_links }}" data-id="{{ $order_taking->id }}"
                        class="inward-links"
                        style="text-decoration: none;color: white;background: #59d209; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                        <span>Inward Links</span>
                    </button>
                </li>
{{--            @endif--}}

        @endif
        {{-- @if (checkUserRoles('it_department', 'supervisor') &&
                @$order_taking->invoice->payment_status != 2 &&
                $order_taking->customer->terms != 1)
            <li>
                <button type="button" data-toggle="modal" data-target="#approveByManagerModal"
                    onclick="handleApproveByManager('{{ $order_taking->id }}')"
                    style="text-decoration: none;color: white;background: #0f8c76; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                    <span>Show Shipment Tag</span>
                </button>
            </li>
        @endif --}}
        
        @php
            $verificationStatuses = $order_taking->invoice->customer_payment_status_detail->map(function($payment){
                return @$payment->paymentHead->is_verified ?? false;
            })->unique();
            $verified = $verificationStatuses->count() == 1 && $verificationStatuses->first() == true;
            $invoice = $order_taking->invoice;
            $customer = $order_taking->customer;
            // $shipmentAlreadyApproved = (int) $order_taking->approve_by_manager === 1
            //     || ($invoice && $verified && ((int) $invoice->payment_status === 2 || (float) $invoice->total == 0))
            //     || ($customer && (int) $customer->terms === 1);

            $shipmentAlreadyApproved = (int) $order_taking->approve_by_manager === 1
            // || ($invoice && $verified && ((int) $invoice->payment_status === 2 || (float) $invoice->total == 0))
            || ($customer && (int) $customer->terms === 1);
        @endphp
        @if (!$shipmentAlreadyApproved && checkUserRoles('admin','supervisor','logistic-manager') && $order_taking->new_status == 3)
            <li>
                <button type="button" class="request-approve-shipment-btn"
                    data-id="{{ $order_taking->id }}"
                    data-order-ref="{{ $order_taking->order_ref }}"
                    style="text-decoration: none;color: white;background: #0f8c76; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                        <span>Approve Shipment</span>
                </button>
            </li>
        @endif
        @if (checkUserRoles('it_department', 'design-manager', 'logistic') &&
                $type != 1 &&
                !in_array($order_taking->id, $pending_approval_ids_for_flag_change) &&
                $order_taking->color_wing_order_id == null)
            <li>
                <button type="button" data-country="country-{{ $order_taking->country }}"
                    data-id="{{ $order_taking->id }}" onclick="handleRequestFlagChange(this)"
                    style="text-decoration: none;color: white;background: #59d209; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                    <span>Request Flag Change</span>
                </button>
            </li>
        @endif

        @if (checkUserRoles('developer') && $type == 1 && $order_taking->siblings_count == $order_taking->approved_orders_count && $order_taking->combination_id == null)
            <li>
                <button type="button" class="create-combination-btn" data-order-id="{{ $order_taking->id }}"
                    style="text-decoration: none;color: white;background: #6f42c1; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                    <span>Create Combination</span>
                </button>
            </li>
        @endif
        @if (checkUserRoles('developer') && (int) $order_taking->is_delivered !== 1)
            <li>
                <button type="button" class="mark-as-delivered-btn" data-order-id="{{ $order_taking->id }}"
                    style="text-decoration: none;color: white;background: #198754;font-size: 12px;padding: 5px 7px;border:none;border-radius:4px;width:100%;text-align:left;">
                    <span>Mark as Delivered</span>
                </button>
            </li>
        @endif
        @if (checkUserRoles('logistic', 'accountant', 'admin') && empty($order_taking->odoo_id_new))
            <li>
                <button type="button" class="send-to-odoo-btn" data-order-id="{{ $order_taking->id }}"
                    style="text-decoration: none;color: white;background: #117a8b; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                    <span>Send to Odoo</span>
                </button>
            </li>
        @endif
        {{-- @if (
            $order_taking->sent_to_we_chat == 0 &&
                checkUserRoles('admin', 'logistic') &&
                $order_taking->job_date > '2026-01-01')
            <li>
                <button type="button" data-id="{{ $order_taking->id }}" class="send-to-we-chat-btn"
                    style="text-decoration: none;color: white;background: #28a745; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                    <span>Sent to We Chat</span>
                </button>
            </li>
        @endif --}}


        @if (checkUserRoles('admin', 'sales', 'bd') && $order_taking->showReverseButton)
            <li>
                <button type="button" data-order="{{ $order_taking->order_ref }}" data-id="{{ $order_taking->id }}"
                    data-approvedorders="{{ $order_taking->approved_orders_count - 1 }}" class="reverse-order"
                    style="text-decoration: none;color: white;background: #b509ef; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                    <span>Reverse Order</span>
                </button>
            </li>
        @endif
        @php
            $pendingHoldIds = $pending_approval_ids_for_hold ?? [];
            $pendingUnholdIds = $pending_approval_ids_for_unhold ?? [];
        @endphp
        @if (
            $tab != 'pending'
            && checkUserRoles('admin', 'sales', 'bd')
            && (int) $order_taking->ship_status === 0
            && empty($order_taking->on_hold)
            && empty($order_taking->has_packing_list)
            && (checkUserRoles('admin') || hasRecordAccess($order_taking->sale_rep, $order_taking->customer))
        )
            <li>
                @if (in_array($order_taking->id, $pendingHoldIds))
                    <button type="button" disabled
                        style="text-decoration: none;color: white;background: #9a3412; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;opacity:.75;">
                        <span>Hold Requested</span>
                    </button>
                @else
                    <button type="button" data-order="{{ $order_taking->order_ref }}" data-id="{{ $order_taking->id }}"
                        class="request-hold-order"
                        style="text-decoration: none;color: white;background: #ea580c; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                        <span>Hold</span>
                    </button>
                @endif
            </li>
        @endif
        @if (
            $tab != 'pending'
            && checkUserRoles('admin', 'sales', 'bd')
            && !empty($order_taking->on_hold)
            && (checkUserRoles('admin') || hasRecordAccess($order_taking->sale_rep, $order_taking->customer))
        )
            <li>
                @if (in_array($order_taking->id, $pendingUnholdIds))
                    <button type="button" disabled
                        style="text-decoration: none;color: white;background: #166534; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;opacity:.75;">
                        <span>Unhold Requested</span>
                    </button>
                @else
                    <button type="button" data-order="{{ $order_taking->order_ref }}" data-id="{{ $order_taking->id }}"
                        class="request-unhold-order"
                        style="text-decoration: none;color: white;background: #16a34a; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                        <span>Unhold</span>
                    </button>
                @endif
            </li>
        @endif
        @php
            $pendingProdNotShipIds = $pending_approval_ids_for_prod_not_ship ?? [];
        @endphp
        @if (
            $tab != 'pending'
            && checkUserRoles('admin', 'sales', 'bd')
            && (int) $order_taking->ship_status === 0
            && empty($order_taking->on_hold)
            && empty($order_taking->production_not_ship)
            && empty($order_taking->has_packing_list)
            && (checkUserRoles('admin') || hasRecordAccess($order_taking->sale_rep, $order_taking->customer))
        )
            <li>
                @if (in_array($order_taking->id, $pendingProdNotShipIds))
                    <button type="button" disabled
                        style="text-decoration: none;color: white;background: #7c2d12; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;opacity:.75;">
                        <span>Produced – No Shipment Requested</span>
                    </button>
                @else
                    <button type="button" data-order="{{ $order_taking->order_ref }}" data-id="{{ $order_taking->id }}"
                        class="request-production-not-ship"
                        style="text-decoration: none;color: white;background: #9a3412; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                        <span>Produced – No Shipment</span>
                    </button>
                @endif
            </li>
        @endif
        @if (checkUserRoles('admin') && $order_taking->ship_status == 0 && $order_taking->combination_id == null && $order_taking->color_wing_order_id == null)
            <li>
                <button type="button" data-order="{{ $order_taking->order_ref }}" data-id="{{ $order_taking->id }}"
                    class="enable-reverse"
                    style="text-decoration: none;color: white;background: #b509ef; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                    <span>Enable Reverse</span>
                </button>
            </li>
        @endif

    </ul>

</div>
