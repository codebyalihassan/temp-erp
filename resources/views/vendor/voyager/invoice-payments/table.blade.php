<table id="example" class="table table-hover">
    <thead>
        <tr>
            <th>Payment ID</th>
            <th>Invoice</th>
            <th>Query</th>
            <th>Company</th>
            <th>Sale Rep</th>
            <th>Payment</th>
            <th>Created At</th>
            <th>Payment Date</th>
            <th>Month</th>
            <th style="text-align: center">Proof</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($payments as $payment)
            {{--                                            @php ddWithUserId(43,$payment);  @endphp --}}
            <tr class="payment-tr" id="{{ $payment->id }}">
                <input type="hidden" class="payment-month" value="{{ date('Y-m', strtotime($payment->created_at)) }}">
                <input type="hidden" class="payment-amount" value="{{ $payment->amount }}">

                <td>{{ $payment->id }}</td>
                <td style="font-weight: bold">{{ $payment->invoice . $payment->invoice_date }}</td>
                <td style="font-weight: bold">
                    {{ $payment->po_num == 'manual' ? 'Manual Invoice' : $payment->ref_order_id . $payment->job_date }}
                </td>
                <td>{{ $payment->company_name }}</td>
                <td>{{ $payment->sale_person }}</td>
                <td>
                    <span>${{ number_format($payment->amount) }}</span> &nbsp;
                </td>
                <td>{{ date('m-d-Y H:i:s', strtotime($payment->created_at)) }}</td>
                <td>{{ date('m-d-Y', strtotime($payment->payment_date)) }}</td>
                @if(checkUserRoles("admin"))
                <td class="month-cell" data-payment-id="{{ $payment->id }}">
                    <span class="month-display" style="cursor: pointer;">
                        {{ date('F Y', strtotime($payment->payment_date)) }}
                    </span>
                    <div class="month-edit" style="display: none;">
                        <input type="month" class="form-control month-input" 
                               value="{{ date('Y-m', strtotime($payment->created_at)) }}" 
                               style="display: inline-block; width: 150px; margin-right: 5px;">
                        <button class="btn btn-sm btn-success save-month-btn" style="padding: 4px 10px;">
                            <i class="fa fa-save"></i>
                        </button>
                        <button class="btn btn-sm btn-danger cancel-month-btn" style="padding: 4px 10px;">
                            <i class="fa fa-times"></i>
                        </button>
                    </div>
                </td>
                @else
                <td>{{ date('F Y', strtotime($payment->payment_date)) }}</td>
                @endif
                <td style="text-align: center">
                    <a style="text-decoration: none" href="" data-src="{{ $payment->image }}"
                        class="view_image"><i class="voyager-eye"></i></a>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
