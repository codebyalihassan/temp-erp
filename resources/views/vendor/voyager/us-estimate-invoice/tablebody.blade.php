<tr id="myTable">
    <td style="display: none">
        @if ($invoice->invoice_type == 1)
            <span style="display: none">Commercial Order</span>
        @endif
        @if (isset($invoice->estimate_detail) && count($invoice->estimate_detail) > 0)
            @foreach ($invoice->estimate_detail as $detail)
                @if (strlen($detail->order_no) > 0)
                    {{ $detail->order_no }}
                    @if ($loop->remaining != 0)
                        ,
                    @endif
                @endif
            @endforeach
        @endif
    </td>
    <td>
        <p style="font-weight: bold;">{{ $invoice->inv_ref }}</p>
        @if (@$invoice->tags == 1)
            <p
                style="margin-top: 15px;background: #79a70a !important;width: 100%;padding: 4px;color: white;padding-left: 13px;border-radius: 28px;">
                {{ @$invoice->querytag->name }}
            <p>
        @endif
    </td>
    <td>
        @if ($invoice->invoice_type == 1)
            <p style="font-weight: bold">{{ @$invoice->sinalitequerymain->order_ref }}</p>
        @else
            <p style="font-weight: bold">{{ @$invoice->querymain->order_ref }}</p>
        @endif
    </td>
    <td>
        @foreach ($invoice->estimate_detail as $key => $detail)
            @if ($key < 2)
                {{ $detail->heading }}
            @endif
        @endforeach
        @if (count($invoice->estimate_detail) > 1)
            etc...
        @endif

    </td>
    <td>

        {{ @$invoice->customer->company_name }}
    </td>
    <td>
        {{ @$invoice->customer->currency->code }} {{ number_format(@$invoice->total, 2) }}
    </td>

    <td>
        {{ @$invoice->sale_person }}
    </td>
    <td>
        <span class="font-weight-bold">{{ date('m-d-Y', strtotime(@$invoice->date)) }}</span>
    </td>
    <td>
        @php
            $isExpire =
                $invoice->status == 0 && $invoice->querymain && $invoice->querymain->quote_date < $QuoteExpiryLimitDate;
        @endphp

        @if ($isExpire)
            <span style="color:red;font-weight: bolder">Quote Expired</span> / <br>
        @endif
        @if ($invoice->status == 0)
            @php $customerProfileMessage = customerInvoiceProfileMessage($invoice->customer ?? null); @endphp
            <select class="form-control changestatus" name="changestatus" data-id="{{ $invoice->id }}"
                style="width: 200px; color: #000; background-color: #f8f9fa; border-color: #ced4da;">
                <option value="">Please Select</option>
                <option value="1">Cancel</option>
                @if (($invoice->invoice_type == 1 || $invoice->is_shipment_address_complete) && !$isExpire && !$customerProfileMessage)
                    <option value="2">Approve</option>
                @endif
            </select>
            @if ($customerProfileMessage)
                <a href="{{ url('admin/us-customers/' . $invoice->customer_id . '/customer_edit') }}"
                    title="{{ $customerProfileMessage }}"
                    style="display:block;color:#c0392b;font-size:12px;margin-top:4px;max-width:200px;">
                    Customer info invalid. Fix customer.
                </a>
            @endif
        @else
            <div>
                @if ($invoice->status == 1)
                    <span class="font-weight-bold" style="color: #dc3545;"><strong style="font-weight: bolder">
                            <center>{{ 'Cancelled' }}</center>
                        </strong></span>
                @elseif($invoice->status == 2)
                    <span class="font-weight-bold" style="color: #17a2b8;"><strong style="font-weight: bolder">
                            <center>{{ 'Approved' }}</center>
                        </strong></span>
                @endif
            </div>
        @endif


    </td>
    <td>{{ @$invoice->shipmentService->service }}</td>



    <td class="no-sort no-click text-right" id="bread-actions">
        @if ($invoice->status != 1)

            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                    <span class="caret"></span></button>
                <ul class="dropdown-menu">
                    @if ($invoice->exwork == 1)
                        @if (auth()->user()->hasRole('admin'))
                            <li>

                                <a href='{{ url('admin/us-estimate-invoice/shipping-calculate-view/' . @$invoice->id) }}'
                                    style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                    <i class="voyager-eye"></i> <span>Shipping Rate</span>
                                </a>
                            </li>
                        @endif
                    @else
                        @if ($invoice->json != null)
                            <li>
                                <a href='{{ url('admin/us-estimate-invoice/order/' . $invoice->id) }}'
                                    style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                    <i class="voyager-eye"></i> <span>View Order</span>
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href='{{ url('admin/us-estimate-invoice/' . @$invoice->id) }}'
                                style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                <i class="voyager-eye"></i> <span>View Invoice</span>
                            </a>
                        </li>
                        @if (is_numeric($invoice->po_num) &&
                                $invoice->status != 1 &&
                                checkUserRoles('admin', 'sales') &&
                                (int) optional($invoice->querymain)->status_order === 4 &&
                                \App\Models\QuoteChangeRequest::canStartForQuery($invoice->po_num))
                            @php $qcrPending = \App\Models\QuoteChangeRequest::hasPendingForQuery($invoice->po_num); @endphp
                            <li>
                                @if ($qcrPending)
                                    <a href='{{ url('admin/quote-change-requests') }}'
                                        style="text-decoration: none;background: #6c757d;color:white; font-size: 12px;padding: 5px 7px">
                                        <i class="voyager-params"></i> <span>Change request pending</span>
                                    </a>
                                @else
                                    <a href='{{ url('admin/quote-change-requests/create/' . $invoice->po_num) }}'
                                        style="text-decoration: none;background: #f0ad4e;color:white; font-size: 12px;padding: 5px 7px">
                                        <i class="voyager-edit"></i> <span>Quote Change Request</span>
                                    </a>
                                @endif
                            </li>
                        @endif
                        <li>
                            <a href='{{ url("admin/us-estimate-invoice/{$invoice->id}/download_pdf") }}'
                                style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f96868;font-size: 12px;">
                                <i class="voyager-eye"></i> <span>Download Pdf</span>
                            </a>
                        </li>
                        @if($invoice->status == 0)
                        <li>
                            <a href='{{ url("admin/us-estimate-invoice/{$invoice->id}/confirm-shipment-address") }}'
                                style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: orangered;font-size: 12px;">
                                <i class="voyager-eye"></i> <span>Confirm Address</span>
                            </a>
                        </li>
                        @endif
                        <li>
                            @if ($invoice->exwork == 2)
                                <a href='{{ url('admin/us-estimate-invoice/shipping-calculate-view/' . @$invoice->id) }}'
                                    style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                    <i class="voyager-eye"></i> <span>Shipping Rate</span>
                                </a>
                            @endif
                        </li>

                    @endif
                </ul>
            </div>
        @endif
    </td>
</tr>
