<div class="card-body" style="margin-top: 44px">
    @php
        $idall = $dt->main_invoices->pluck('id')->toArray();
        $detailid=\App\Models\InvoiceDetail::wherein('invoice_id',$idall)->pluck('id')->toArray();
        $urcustomerorder=\App\Models\UsCustomerOrder::wherein('invoice_detail_id',$detailid)->get();
//        dd($urcustomerorder);

    @endphp
    <div class="row">
        <div class="col-md-12">
            <h4>Order Form</h4>

            <table class="table table-bordered" >
                <thead>
                <tr>
                    <th>#</th>
                    <th>Order No</th>
                    <th>Invoice No.</th>
                    <th>Job Name</th>
                    <th>Order Date</th>
                    <th>Status</th>
                    <th>Country</th>
                    <th>Plan</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody id="acc_table">
                @if($urcustomerorder)
                    @foreach($urcustomerorder as $key21=>$singlecustomerorder)
                        <tr>
                            <td>{{$key21+1}}</td>
                            <td>{{$singlecustomerorder->order_ref}}</td>
                            <td>
                            @php
                                $inv_ref = @$singlecustomerorder->inv_detail->invoice_main->inv_ref;
                            @endphp
                                {{$inv_ref}}
                            </td>
                            <td>
                                @foreach($singlecustomerorder->order_takingDetail as $key=>$order_detail)
                                    @if($key < 2)
                                        {{($order_detail->job_name)}}
                                    @endif
                                @endforeach
                                @if(count($singlecustomerorder->order_takingDetail) > 1)
                                    etc...
                                @endif
                            </td>
                            <td>{{date('m-d-Y', strtotime(@$singlecustomerorder->job_date))}}</td>
                            <td>
                                @if($singlecustomerorder->new_status == 0)
                                    <span class="font-weight-bold text-danger">{{'Pending'}}</span>
                                @elseif($singlecustomerorder->new_status == 3 )
                                    <span
                                        class="font-weight-bold text-success">{{'Complete '}}</span>
                                @endif
                            </td>
                            <td>
                                @if($singlecustomerorder->country==1)
                                    <img class="imgclassmain" data-id="1" src="/images/pakistan.png"
                                         width="50px" height="30px"
                                         style="border: 1px solid black;">
                                @elseif($singlecustomerorder->country==2)
                                    <img class="imgclassmain" data-id="2" src="/images/china.png"
                                         width="50px" height="30px"
                                         style="border: 1px solid black;">
                                @elseif($singlecustomerorder->country==3)
                                    <img class="imgclassmain" data-id="3" src="/images/usa.png"
                                         width="50px" height="30px"
                                         style="border: 1px solid black;">
                                @endif
                            </td>
                            <td>{{@$singlecustomerorder->plan->plan_method}}</td>
                            <td class="no-sort no-click text-right" id="bread-actions">

                                <div class="dropdown">
                                    <button class="btn btn-primary dropdown-toggle" type="button"
                                            data-toggle="dropdown">Actions
                                        <span class="caret"></span></button>
                                    <ul class="dropdown-menu">
                                        <li>

                                            <a href='{{url("admin/customer-orders-view/".$singlecustomerorder->id)}}'
                                               style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                <i class="voyager-eye"></i> <span>View Order</span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href='{{url('admin/portal-complete-orders/pdf/'.$singlecustomerorder->id)}}'
                                               style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                <i class="voyager-eye"></i> <span>View PDF</span>
                                            </a>
                                        </li>
                                        @if($singlecustomerorder->plan_id)
                                            <li>
                                                <a href='{{url('admin/portal-complete-orders/'.$singlecustomerorder->id.'/view-images')}}'
                                                   style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                    <i class="voyager-eye"></i> <span>View Images</span>
                                                </a>
                                            </li>
                                        @endif
                                        @if($singlecustomerorder->plan_id)
{{--                                            @dd($singlecustomerorder->plan)--}}
                                            <li>
                                                <a href='{{url('admin/show_plan/'.$singlecustomerorder->plan->id.'?queryid='.$singlecustomerorder->plan->query_id)}}'
                                                   style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                    <i class="voyager-eye"></i> <span>Show Plan</span>
                                                </a>
                                            </li>
                                        @endif



                                    </ul>
                                </div>


                            </td>


                        </tr>

                    @endforeach
                @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
