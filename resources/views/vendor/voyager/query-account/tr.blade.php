@if (isset($invoice) && $invoice)
    <tr class="@if ($isParent) parent-invoice-row @elseif($hasParent) child-invoice-row @endif"
        @if ($hasParent) data-parent-id="{{ @$hasParent->id }}" @endif
        @if ($isParent) data-has-children="true" @endif>

        <td class="ribbon-parent"
            style="display: flex;justify-content: center; position: relative; padding-left: @if ($hasParent || $isParent) 30px @else 10px @endif !important;">
            @if ($hasParent)
                <span style="display: none">{{ @$hasParent->inv_ref }}</span>
            @endif
            @if ($isParent)
                <div style="position: absolute; left: 8px; top: 50%; transform: translateY(-50%); z-index: 1;">
                    <i class="voyager-list"
                        style="color: #6366f1; font-size: 18px; font-weight: bold; background: white; padding: 5px; border-radius: 50%; box-shadow: 0 2px 8px rgba(99, 102, 241, 0.4);"
                        title="Parent Invoice (Has {{ $isParent }} child{{ $isParent > 1 ? 'ren' : '' }})"></i>
                </div>
            @endif
            @php
                $rePrintTag = isset($invoice) && $invoice && isset($invoice->tags) ? $invoice->tags == 1 : false;
                $ribbbonTags = [];
                if ($rePrintTag) {
                    $ribbbonTags['Reprint'] = 'Reprint';
                }
                $isManuallyPaid = $invoice->customer_payment_status_detail
                    ->groupBy('payment_head_id')
                    ->map(function ($payments, $paymentHeadId) {
                        return $payments->first()->paymentHead->manually_paid;
                    })
                    ->filter()
                    ->isNotEmpty();
            @endphp
            @if ($ribbbonTags)
                @foreach ($ribbbonTags as $tag => $name)
                    <span style="display: none">{{ $name }}</span>
                    <div class="ribbon_A"><span>{{ $tag }}</span></div>
                @endforeach
            @endif

            <span style="display:none;">{{ @$query->quote_by_name->name }}</span>
            {!! getUserProfileIcon($invoice->sale_person_name) !!}
        </td>




        <td>
            <div style="display: flex; align-items: center;">
                <p style="font-weight: bold; margin: 0;">
                    {{ @$invoice->inv_ref }}
                    @if ($invoice->manual_cancel_tag == 1)
                        <br>
                        <span style="color: red;">Manual Canceled</span>
                    @else
                        @if ($invoice->status == 1)
                            <br>
                            <span style="color: red;">Cancelled</span>
                        @endif
                    @endif
                    @if ($isManuallyPaid)
                        <br>
                        <span style="color: green;">Manually Paid</span>
                    @endif
                </p>
            </div>
        </td>
        <td>
            @if (checkUserRoles('admin') && @$invoice->querymain->project)
                <a style="font-weight: bold;width: 122px;text-decoration: none" target="_blank"
                    href="{{ url("admin/projects/{$invoice->querymain->project->serial}") }}">{{ $invoice->querymain->project->project_no }}
                </a>
            @else
                <p style="font-weight: bold;width: 122px">{{ @$invoice->querymain->project->project_no }} </p>
            @endif
        </td>
        <td>
            @if ($invoice->po_num == 'manual')
                <p style="font-weight: bold">Manual Invoice</p>
            @elseif($invoice->po_num == 'merge')
                <p style="font-weight: bold">Merge Invoice</p>
            @else
                @if (checkUserRoles('admin') && @$invoice->querymain)
                    <a style="font-weight: bold;width: 122px;text-decoration: none" target="_blank"
                        href="{{ url("admin/us-customer-order-latests/{$invoice->po_num}") }}">{{ $invoice->querymain->order_ref }}
                    </a><br>
                @else
                    <p style="font-weight: bold;width: 122px">{{ @$invoice->querymain->order_ref }} </p>
                @endif
                @if (@$invoice->all_flags)
                    {!! @$invoice->all_flags !!}
                @endif
            @endif
        </td>
        <td>
            <p>
               {!! $invoice->estimate_detail->pluck('heading')->implode('<br>') !!}
            </p>

        </td>

        <td>
            {{ @$invoice->customer->company_name }}
        </td>

        <td>
            @if (checkUserRoles('admin', 'supervisor', 'sales', 'accountant'))
                {{ @$invoice->customer_ship_to->state }}
            @else
                ......
            @endif
        </td>
        <td>
            @if (checkUserRoles('admin', 'supervisor', 'sales', 'accountant'))
                {{ @$invoice->customer->currency->code }} {{ number_format(@$invoice->total) }}
            @else
                ......
            @endif
        </td>
        <td>
            @if (checkUserRoles('admin', 'supervisor', 'sales', 'accountant'))
                {{ @$invoice->customer->currency->code }}
                {{ number_format(@$invoice->customer_payment_status_detail->sum('amount')) }}
            @else
                ......
            @endif
        </td>
        <td>
            <span class="font-weight-bold">{{ date('m-d-Y', strtotime(@$invoice->date)) }}</span>
        </td>

        <td>
            @if (is_numeric($invoice->po_num))
                @foreach ($invoice->estimate_detail as $detail)
                    @if (@$detail->order && @$detail->order->new_status == 3)
                        <span style="display: none;">Green Color</span>
                        <span class="dot green"></span>
                    @elseif(@$detail->pdf_main)
                        <span style="display: none;">Yellow Color</span>
                        <span class="dot yellow"></span>
                    @else
                        <span style="display: none;">Red Color</span>
                        <span class="dot red"></span>
                    @endif
                    @if(@$detail->order)
                        &nbsp;<span style="font-weight:bold;color: {{$detail->order->country == 2 ? 'red' : 'blue'}};">{{ @$detail->order->ref_order_id }}</span>
                    @endif
                    <br>
                @endforeach
            @endif
        </td>
        @php
            $statusHTML = '';
            $color = 'black';
            $verificationStatuses = $invoice->customer_payment_status_detail
                ->map(function ($payment) {
                    return @$payment->paymentHead->is_verified ?? false;
                })
                ->unique();
            $verified = $verificationStatuses->count() == 1 && $verificationStatuses->first() == true;
            if (!$isParent && $invoice->total > 0) {
                if ($invoice->payment_status == 0) {
                    $result = 'Not Paid';
                    $color = '#ff002f';
                } elseif ($invoice->payment_status == 1) {
                    $result = 'Partially Paid';
                    $color = '#ffac00';
                } elseif ($invoice->payment_status == 2) {
                    $result = 'Fully Paid';
                    $color = '#115400';
                }
                $statusHTML =
                    '<span style="background-color: ' .
                    $color .
                    '; color: white; padding: 4px 8px; border-radius: 4px;">' .
                    $result .
                    '</span>';
                //add unverified status if not verified
                if (!$verified && in_array($invoice->payment_status, [1, 2])) {
                    $statusHTML .=
                        '<br><br><span style="background-color: #b76e00; color: white; padding: 4px 8px; border-radius: 4px;">Unverified</span>';
                }
            }
            $odooStatus =
                $invoice->odoo_status == 2 ? " / <span style='color: red; font-weight: bolder'>Deleted</span>" : '';
            $odooHTML = $invoice->odoo_id ?? "<span style='color: red; font-weight: bolder'>Not Posted</span>";
            if (
                !$invoice->odoo_id &&
                $invoice->production_orders_count == $invoice->total_orders_count &&
                $invoice->last_production_time
            ) {
                $odooHTML .= '<br>' . date('m-d-Y', strtotime(@$invoice->last_production_time));
            }
            if (checkUserRoles('admin')) {
                $odooHTML .= $odooStatus;
            }
        @endphp
        @if (checkUserRoles('admin', 'accountant'))
            <td>{!! $odooHTML !!}</td>
        @endif
        <td>{!! $statusHTML !!}</td>
        <td class="no-sort no-click text-right" id="bread-actions">
            @include('vendor.voyager.query-account.button')
        </td>
    </tr>
@endif
