@push('style')
    <style>
        .payment-table {
            margin: 20px;
            max-height: 300px; /* Adjust the height as needed */
            overflow-y: auto;
        }

        .payment-table table {
            width: 100%;
        }

        .payment-table th,
        .payment-table td {
            padding: 8px;
            text-align: left;
        }
    </style>
@endpush
<div class="container">
    <h2>Payment Details</h2>
    <h4 class="" style="background: #dbdbdc">Total Amount Remaining:
        <b>USD {{$invoice->total-$invoice->customer_payment_status_detail->sum('amount')}}</b></h4>
    @if($invoice->total>0)
        <form id="post_payment_status">

            <input type="hidden" id="invoice_modal_id" name="invoice_id" value="{{$invoice->id}}">
            <div class=" col-md-12">
                <div class="form-group">
                    <label for="paymentStatus">Amount:</label>
                    <input type="text" required min="0" max="{{$invoice->total}}"
                           value="{{$invoice->total-$invoice->customer_payment_status_detail->sum('amount')}}"
                           @if($invoice->total==0) disabled @endif class="form-control amount-number" name="amount">

                </div>
            </div>
            <div class=" col-md-12">
                <div class="form-group">
                    <label for="paymentStatus">Date:</label>
                    <input type="date" required value="{{date('Y-m-d')}}" 
                           class="form-control payment-date" name="payment_date" min="{{date('Y-m-01', strtotime('first day of last month'))}}">
                </div>
            </div>

            <div class="col-md-12" id="fire">
                <label class="font-weight-bold col-md-5">File: </label>
                <div class="progress  col-md-6 prog_set" id="">
                    <div class="progress-bar" role="progressbar"
                         aria-valuemin="0" aria-valuemax="100" id="progress0">
                    </div>
                </div>
                <input id="po_attachment" type="file" onclick="fget(this, ok)" max="1"
                       class="form-control" name="file" required>
                <input type="hidden" name="file" id="upic0" class="upic" required>

            </div>
            <div class="col-md-12" style="display: flex;      justify-content: center;      align-items: center;" id="">
                <button type="submit" class="btn btn-primary ">Submit</button>
            </div>
        </form>
    @endif
    @if(count($payment_detail)>0)
        <div class="row" style="margin-top: 5px">
            <h4>Payment History</h4>
            <div class="payment-table">
                <table class="table table-striped">
                    <thead>
                    <tr>
                        <th>Payment</th>
                        <th>Date</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($payment_detail as $rec)

                        <tr>
                            <td>USD {{@$rec->amount}}</td>
                            <td>{{@$rec->formatted_created_at}}</td>
                            <td>
                                @if(Auth::user()->hasRole('admin'))
                                    <button data-action="{{$rec->id}}" class="btn btn-sm btn-danger delete-payment ">
                                        Delete
                                    </button>
                                @endif

                            </td>


                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    @endif
</div>
@section('javascript')





@endsection
