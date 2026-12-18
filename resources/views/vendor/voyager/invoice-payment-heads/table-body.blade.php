@foreach($paymentHeads as $payment)
    @php
        $showUnverifiedAlert = !$payment->is_verified
            && $payment->created_at
            && $payment->created_at->lte(now()->subHours(24));
        $customerFirstPayemntMonth = $payment;
        $isThisFirtPayment = date('Y-m',strtotime($customerFirstPayemntMonth->customer->first_payment_date)) == '2026-10';
        // $isThisFirtPayment = $customerFirstPayemntMonth->customer->first_payment_date == $customerFirstPayemntMonth->date;
    @endphp
    <tr class="{{ $showUnverifiedAlert ? 'payment-unverified-row' : '' }}" @if($isThisFirtPayment && checkUserRoles('developer')) style="background-color: #b3b3e2;" @endif>
        <td>
            {{$payment->payment_ref}}
            @if($showUnverifiedAlert)
                <div class="unverified-alert-chip"><i class="voyager-warning"></i> Needs verification</div>
            @endif
        </td>
        <td>{{date('m-d-Y',strtotime($payment->date))}}</td>
        <td>{{@$payment->customer->company_name}}</td>
        <td>{{ @$payment->users->name ?: '—' }}</td>
        <td>
            <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 5px;">
                {{-- @if(isset($payment->type))
                    <span class="label label-{{$payment->type == 'old' ? 'warning' : 'success'}}">
                        {{ucfirst($payment->type)}}
                    </span>
                @else
                    <span class="label label-info">New</span>
                @endif --}}
                @if($payment->is_verified)
                    @php
                        $verifiedHover = [];
                        if ($payment->verified_at) {
                            $verifiedHover[] = 'Verified at: ' . date('m-d-Y h:i A', strtotime($payment->verified_at));
                        }
                        if (@$payment->verifiedBy->name) {
                            $verifiedHover[] = 'Verified by: ' . $payment->verifiedBy->name;
                        }
                        $verifiedTitle = !empty($verifiedHover) ? implode(' | ', $verifiedHover) : 'Verified';
                    @endphp
                    <span title="{{ $verifiedTitle }}"
                          style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; background: #e8f8ef; color: #1e7e34; border: 1px solid #b7e4c7; cursor: help;">
                        <i class="voyager-check"></i> Verified
                    </span>
                @else
                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; background: #fff4e5; color: #b76e00; border: 1px solid #ffd8a8;">
                        <i class="voyager-warning"></i> Unverified
                    </span>
                @endif
            </div>
            @if ($payment->manually_paid == 1)
            <br>
            <span style="color: green;">Manually Paid</span>
        @endif
        <span style="display: none;">{{ $payment->total_amount }}</span>
        <span style="display: none;">{{ $payment->total_payment_used }}</span>
        </td>
        <td>${{number_format($payment->total_amount ?? 0, 2)}}</td>
        <td>${{number_format($payment->total_payment_used ?? 0, 2)}}</td>
        <td>
            @php
                $totalAmount = $payment->total_amount ?? 0;
                $usedAmount = $payment->total_payment_used ?? 0;
                $remaining = $totalAmount - $usedAmount;
            @endphp
            @php
                $class = $remaining > 0 ? 'text-success' : ($remaining < 0 ? 'text-danger' : 'text-dark');
            @endphp

            <strong class="{{ $class }}">
                ${{ number_format($remaining, 2) }}
                <span style="display: none;">{{ $payment->remaining }}</span>
            </strong>

        </td>
        <td class="col-invoices">
            @if($payment->paymentDetails && count($payment->paymentDetails) > 0)
                <div class="payment-invoices-wrap">
                    <table class="table table-condensed table-bordered payment-invoices-table">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th class="inv-amount-h">Amount</th>
                                <th class="inv-odoo-h">Odoo ID</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payment->paymentDetails as $detail)
                                <tr>
                                    <td class="inv-ref">
                                        {{ @$detail->invoice->short_ref }}
                                    </td>
                                    <td class="inv-amount">
                                        ${{ number_format($detail->amount ?? 0, 2) }}
                                    </td>
                                    <td class="inv-odoo">
                                        @if($detail->invoice && $detail->invoice->odoo_id)
                                            <span class="odoo-ok">{{ $detail->invoice->odoo_id }}</span>
                                        @else
                                            @if($tab == "pending_odoo_invoices")
                                                @if(@$detail->invoice->last_production_time && $detail->invoice->last_production_time <= now()->subHours(24))
                                                    <button type="button" class="btn btn-xs btn-warning send-to-odoo-pending" data-invoice-id="{{ $detail->invoice->id }}" data-invoice-ref="{{ $detail->invoice->invoice_number }}">
                                                        <i class="voyager-external"></i> Send
                                                    </button>
                                                @else
                                                    <span class="odoo-pending">Not In Production</span>
                                                @endif
                                            @else
                                                <span class="odoo-missing">Not Posted</span>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <span class="payment-invoices-empty">No invoices</span>
            @endif
        </td>
        <td class="actions text-right">
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                    <span class="caret"></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-right">
                    <li>
                        <button type="button" class="view-details"
                                data-id="{{ $payment->id }}"
                                data-payment-ref="{{ $payment->formatted_payment_ref }}"
                                data-date="{{ date('m-d-Y',strtotime($payment->date)) }}"
                                data-customer="{{ @$payment->customer->company_name }}"
                                data-type="{{ $payment->type ?? 'New' }}"
                                data-is-verified="{{ $payment->is_verified ? 1 : 0 }}"
                                data-total-amount="${{ number_format($payment->total_amount ?? 0, 2) }}"
                                data-remarks="{{ $payment->remarks }}"
                                data-attachment="{{ $payment->attachment }}"
                                style="text-decoration: none;color: white;background: #337ab7; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                            <i class="voyager-eye"></i>
                            <span>View</span>
                        </button>
                    </li>
                    <li>
                        <a href="{{ route('invoice-payment-heads.edit', $payment->id) }}"
                           style="text-decoration: none;color: white;background: #5cb85c; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify; display: block;">
                            <i class="voyager-edit"></i>
                            <span>Edit</span>
                        </a>
                    </li>
                    @if(checkUserRoles('admin','accountant') && !$payment->is_verified)
                    <li>
                        <button type="button" class="verify-payment"
                                data-id="{{ $payment->id }}"
                                data-payment-ref="{{ $payment->payment_ref }}"
                                style="text-decoration: none;color: white;background: #5bc0de; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                            <i class="voyager-check"></i>
                            <span>Verify</span>
                        </button>
                    </li>
                    @endif
                    @if(checkUserRoles('admin','accountant') && $payment->odoo_id == null)
                    <li>
                        <button type="button" class="sync-with-odoo"
                                data-id="{{ $payment->id }}"
                                data-payment-ref="{{ $payment->formatted_payment_ref }}"
                                style="text-decoration: none;color: white;background: #f0ad4e; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                            <i class="voyager-external"></i>
                            <span>Sync with Odoo</span>
                        </button>
                    </li>
                    @endif
                    @if(checkUserRoles('admin'))
                    <li>
                        <button type="button" class="delete-payment"
                                data-id="{{ $payment->id }}"
                                data-payment-ref="{{ $payment->formatted_payment_ref }}"
                                style="text-decoration: none;color: white;background: #d9534f; font-size: 12px;padding: 5px 7px; border:none;border-radius:4px;width: 100%;text-align: justify;">
                            <i class="voyager-trash"></i>
                            <span>Delete</span>
                        </button>
                    </li>
                    @endif
                </ul>
            </div>
        </td>
    </tr>
@endforeach