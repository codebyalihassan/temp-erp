<tr id="myTable">
    <td>
        <p style="font-weight: bold">{{@$invoice->inv_ref}}</p>
    </td>
    <td>
        @if($invoice->po_num=="manual")
            <p style="font-weight: bold">Manual Invoice</p>

        @else

            <p style="font-weight: bold">{{@$invoice->querymain->order_ref}}</p>
        @endif
    </td>
    <td>
        <p @if(@$invoice->complete_job!=1 && @$completedata==1)  style="color:red;font-weight: bolder" @endif >
            @foreach($invoice->estimate_detail as $key=>$detail)
                @if($key < 2)
                    {{(@$detail->heading)}}
                @endif
            @endforeach
            @if(count($invoice->estimate_detail) > 1)
                etc...
            @endif
        </p>

    </td>

    <td>

        {{@$invoice->customer->company_name}}
    </td>
    <td>
        {{$invoice->customer->currency->code}} {{number_format(@$invoice->total,2)}}
    </td>
    <td>


        {{$invoice->customer->currency->code}} {{number_format(@$invoice->customer_payment_status_detail->sum('amount'),2)}}
    </td>

    <td>
        {{@$invoice->sale_person}}
    </td>
    <td>
                                                    <span
                                                        class="font-weight-bold">{{date('m-d-Y', strtotime(@$invoice->date))}}</span>
    </td>

    @if(@$completedata==1)
        <td>
            {{$invoice->total_complete}}

        </td>
    @else
        <td>
            @if($invoice->status==0)

                <select class="form-control changestatus"
                        name="changestatus"
                        style="width: 200px; color: #000; background-color: #f8f9fa; border-color: #ced4da;">
                    <option value="">Please Select</option>


                    <option data-id="{{$invoice->id}}" value="1"
                            style="color: #000; background-color: #fff;">
                        Cancel
                    </option>
                    <option data-id="{{$invoice->id}}" value="2"
                            style="color: #000; background-color: #fff;">
                        Approve
                    </option>

                </select>
            @else
                <div>
                    @if($invoice->status == 1)
                        <span class="font-weight-bold"
                              style="color: #dc3545;"><strong
                                style="font-weight: bolder"><center>{{ 'Cancelled' }}</center></strong></span>
                    @elseif($invoice->status == 2)
                        <span class="font-weight-bold"
                              style="color: #17a2b8;"><strong
                                style="font-weight: bolder"><center>{{ 'Approved' }}</center></strong></span>
                    @endif
                </div>

            @endif


        </td>
        <td>
            @if($invoice->po_num=="manual")

            @else
                {{$invoice->work_order}}
            @endif
        </td>
    @endif

    @php
        $equal = false;
        $a = explode('/', $invoice->work_order);
        if((int)$a[0] - (int)$a[1] == 0){
            $equal = true;
        }
        $result = 'Not Paid';
        $color = '#ff002f';
        if(isset($invoice->customer_payment_status_detail[0])){
            $payment_status = $invoice->customer_payment_status_detail;
            if(in_array($payment_status[0]->payment_status,[1,2])){
                $result = 'Fully Paid';
                $color = '#115400';
                if($payment_status[0]->payment_status == 1 && $invoice->total != $payment_status->sum('amount')){
                    $result='Partially Paid';
                    $color = '#ffac00';
                }
            }
        }
        $result1='<span style="background-color: '.$color.'; color: white; padding: 4px 8px; border-radius: 4px;">'.$result.'</span>';
    @endphp
    <td>
        {!!  $result1 !!}

    </td>


    <td class="no-sort no-click text-right" id="bread-actions">
        <a href='{{url("admin/invoice-reports/".$invoice->id)}}' class="btn btn-primary"
           style="text-decoration: none;">
            <span>Report</span>
        </a>

    </td>
</tr>
