<table id="example" class="table table-hover tablemain">
    <thead>
    <tr>


        <th style="width: 85px;">
            Invoice No
        </th>
        <th style="width: 85px;">
            Query Ref
        </th>
        <th>
            Name
        </th>
        <th>
            Company Name
        </th>
        <th>
            State
        </th>

        <th>
            Invoice Price/Invoice
        </th>
        <th>
            Amount Paid
        </th>


        <th>
            Sale Representative
        </th>
        <th>
            Order Date
        </th>

        @if(@$completedata==1)
            <th>
                Total Complete Details
            </th>

        @else
            <th>
                Status
            </th>
            <th>
                Work Order Status
            </th>
        @endif

        <th>
            Payment Status
        </th>

        {{--                                    <th>--}}
        {{--                                        Status--}}
        {{--                                    </th>--}}


        <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
    </tr>

    </thead>
    <tbody>
    {{--                                @dd($invoices);--}}
    @if(count($pending)>0)
        @foreach($pending as $invoice)
            {{--                                        @dd($quotaion)--}}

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

                    {{@$invoice->customer_ship_to->state}}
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
                        {{--            {{$invoice->work_order}}--}}
                        {{$invoice->total_complete}}

                    </td>
                @else
                    <td>
                        {{--@dd($invoice);--}}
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
                                            style="font-weight: bolder">{{ 'Approved' }}  </center></strong></span>
                                    @if(count($invoice->changing_required)>0)<strong class="font-weight-bold" style="color: red">Changing Required </strong> @endif
                                @endif
                            </div>

                        @endif


                    </td>
                    {{--    @dd($invoice->work_order)--}}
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

                {{--                    <td>
                                        @if($invoice->status==0)

                                        <span class="font-weight-bold" style="color:red">Open Invoice</span>
                                        @else
                                            <span class="font-weight-bold" style="color:green">Closed Invoice</span>

                                        @endif
                                    </td>--}}
                {{--                                            <td>--}}
                {{--                                                @if($invoice->inv_type == 'commercial')--}}
                {{--                                                    <span class="font-weight-bold text-success">{{'Commercial Invoice'}}</span>--}}
                {{--                                                @elseif(@$invoice->inv_type == 'estimate')--}}
                {{--                                                    <span class="font-weight-bold text-success">{{'Estimate Invoice'}}</span>--}}
                {{--                                                @endif--}}
                {{--                                            </td>--}}

                <td class="no-sort no-click text-right" id="bread-actions">






                    @if($invoice->status!=1)


                        <div class="dropdown">
                            <button class="btn btn-primary dropdown-toggle"
                                    type="button" data-toggle="dropdown">Actions
                                <span class="caret"></span></button>

                            <ul class="dropdown-menu">
                                {{--                                                        @if( Auth::user()->hasRole('us_estimate_invoice_view'))--}}
                                @if(Auth::user()->hasRole('admin')  || Auth::user()->hasRole('supervisor'))

                                    <li>

                                        <a href='{{url("admin/pending-for-approval/".$invoice->id."/edit")}}'
                                           style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                            <i class="voyager-eye"></i>
                                            <span>Edit Order</span>
                                        </a>

                                    </li>
                                @endif

                            </ul>
                        </div>
                    @endif
                </td>
            </tr>
        @endforeach
    @endif
    </tbody>
</table>
