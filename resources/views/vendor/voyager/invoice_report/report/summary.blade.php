<div class="panel panel-bordered">
    <div class="panel-body">
        <a href="" class="not-redirect"><h3>Summary</h3></a>
        <div class="row" style="display:flex; justify-content: start">
            <div class="col-md-6">
                <?php
                $equal = false;
                $a = explode('/', $invoice->work_order);
                if ((int)$a[0] - (int)$a[1] == 0) {
                    $equal = true;
                }
                $result = 'Not Paid';
                $color = '#ff002f';
                if (isset($invoice->customer_payment_status_detail[0])) {
                    $payment_status = $invoice->customer_payment_status_detail;
                    if (in_array($payment_status[0]->payment_status, [1, 2])) {
                        $result = 'Fully Paid';
                        $color = '#115400';
                        if ($payment_status[0]->payment_status == 1 && $invoice->total != $payment_status->sum('amount')) {
                            $result = 'Partially Paid';
                            $color = '#ffac00';
                        }
                    }
                }
                $pay_status = '<span style="background-color: ' . $color . '; color: white; padding: 4px 8px; border-radius: 4px;">' . $result . '</span>';
                // ddWithUserId(43,$pay_status);
                ?>
                <div style="padding: 10px;display: flex;">
                    <table class="detail-table" style="width:100%">
                        <tr>
                            <th>Status:</th>
                            @if($invoice->status == 2)
                                <th style="color: green">Approved</th>
                            @else
                                <th style="color: red">Cancelled</th>
                            @endif
                        </tr>
                        <tr>
                            <th>Invoice price:</th>
                            <th>{{$invoice->customer->currency->code}} {{number_format(@$invoice->total,2)}}</th>
                        </tr>
                        <tr>
                            <th>Paid Amount:</th>
                            <th>{{$invoice->customer->currency->code}} {{number_format(@$invoice->customer_payment_status_detail->sum('amount'),2)}}</th>
                        </tr>
                        <tr>
                            <th>Work Order:</th>
                            <th>{{$invoice->work_order}}</th>
                        </tr>
                        <tr>
                            <th>Payment Status:</th>
                            <th>{!! $pay_status !!}</th>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div style="padding: 10px;display: flex;">
                    <table class="detail-table" style="width:100%">
                        <tr>
                            <th>Delivery:</th>
                            <th>{{$percentage}}</th>
                        </tr>
                        <tr>
                            <th>Delivery Time:</th>
                            <th>{{$estimateDeliveryDate}}</th>
                        </tr>
                    </table>
                </div>

            </div>
        </div>
        <div class="table-responsive">
            <table id="example" class="table table-hover tablemain">
                <thead>
                <tr>
                    <th>#</th>
                    <th>DESCRIPTION</th>
                    <th>QTY</th>
                    <th>UNIT PRICE</th>
                    <th>TOTAL</th>
                </tr>
                </thead>
                <tbody>
                @foreach($invoice->estimate_detail as $key=> $detail)
                    <tr>
                        <td>{{$key+1}}</td>
                        <td><p class="bold" style="margin-bottom: 0px;">@php print_r($detail->heading) @endphp</p>
                            <p style="margin-left: 10px;margin-bottom: 0px;"> @php print_r($detail->detail) @endphp</p>
                        </td>
                        <td>{{($detail->unit_quantity)}}</td>
                        <td>{{($detail->unit_price)}}</td>
                        <td>{{$invoice->customer->currency->symbol}} {{($detail->line_total)}}</td>
                    </tr>
                @endforeach
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>Sub Total</td>
                    <td>{{$invoice->customer->currency->symbol}} {{$invoice->sub_total}}</td>
                </tr>
                @if($invoice->tax > 0)
                    <tr>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td>Shipping Charges</td>
                        <td>{{$invoice->customer->currency->symbol}} {{$invoice->tax}}</td>
                    </tr>
                @endif
                @if($invoice->discount_amount > 0)
                    <tr>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td>Discount</td>
                        <td>{{$invoice->customer->currency->symbol}} {{$invoice->discount_amount}}</td>
                    </tr>
                @endif
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>Total</td>
                    <td>{{$invoice->customer->currency->symbol}} {{$invoice->total}}</td>
                </tr>
                </tbody>
            </table>
        </div>
        @include('vendor.voyager.invoice_report.report.activity')
    </div>
</div>
