<tr id="myTable">
    <td>
       {{$customer_order->sale_represent->name}}
    </td>
    <td>

        <p style="font-weight: bold;width: 122px">{{sprintf('%04d',@$customer_order->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime(@$customer_order->job_date))}}</p>
    </td>
    @php
    $sum=0;
    foreach ($customer_order->order_Detail as $check){
        $sum=$sum+array_sum(json_decode($check->sku_qty1));
    }
//    dd($sum);
    @endphp

{{--    @dd($customer_order->order_Detail)--}}




    <td>
        {{--@dd($customer_order->order_takingDetail);--}}





        @php
            $type="";
                $string="";
                      foreach($customer_order->order_Detail as $key=>$order_detail){
                    if($key < 2){
                        $string=$string." ".$order_detail->job_name;


                    }
    //                dd($order_detail->usOrderdelImg->img_name);
                    $type=$type.", ".@$order_detail->usOrderdelImg->img_name;

             }
                if(count($customer_order->order_Detail) > 1){
                        $string=$string." etc..";
               }
                 $maxLength = 40; // Maximum number of characters to display

                $truncatedString = substr($string, 0, $maxLength);
        @endphp

        {{$truncatedString}}
        <p style="display: none">{{$type}}</p>

    </td>
    <td>

        <p style="font-weight: bold;width: 122px">{{$sum}}</p>
    </td>

    <td>
        {{@$customer_order->customer->company_name}}
    </td>



    <td>
        <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$customer_order->job_date))}}</span>
    </td>




    <td>
        {{--                                                @if($customer_order->status_order == 1)--}}
        {{--                                                    <span class="font-weight-bold text-danger">{{'Pending Dieline'}}</span>--}}
        {{--                                                @elseif($customer_order->status_order == 2  )--}}
        {{--                                                    <span class="font-weight-bold text-danger">{{'Pending Supervisor'}}</span>--}}
        {{--                                                @elseif($customer_order->status_order == 3)--}}
        {{--                                                    <span class="font-weight-bold text-danger">{{'Pending Supervisor'}}</span>--}}
        {{--                                                @elseif($customer_order->status_order == 4 )--}}
        {{--                                                    <span class="font-weight-bold text-info">{{'Quote Created'}}</span>--}}
        {{--                                                @elseif($customer_order->status_order == 5 )--}}
        {{--                                                    <span class="font-weight-bold text-info">{{'Estimate Invoice Created'}}</span>--}}
        {{--                                                    @elseif($customer_order->status_order == 0)--}}
        {{--                                                    <span class="font-weight-bold text-danger">{{'Created'}}</span>--}}
        {{--                                                    @elseif($customer_order->status_order == 6)--}}
        {{--                                                    <span class="font-weight-bold text-danger">{{'Cancel'}}</span>--}}

        {{--                                                @endif--}}
        <div style="display: flex">
            @if($customer_order->status_order == 1)
                <a  style="text-decoration: none;color: white;background: #007bff; font-size: 12px;padding: 5px 7px">
                    <i class="voyager-ticket"></i>
                </a>
                <span class="font-weight-bold" style="color: #007bff;margin-top: 2px"><strong>&nbsp;{{ 'Pending Dieline' }}</strong></span>
            @elseif($customer_order->status_order == 2)
                @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('manager'))
                    {{--                @if(Auth::user()->hasRole('admin'))--}}

                    @if(@$mobile == 1)
                        <a href='{{url("admin/us-customer-order-latests/calculate_price/mobile/{$customer_order->id}/edit")}}' style="text-decoration: none;color: white;background: #ffc107; font-size: 12px;padding: 5px 7px">
                            <i class="fa fa-calculator"></i>
                        </a>
                    @else
                        <a href='{{url("admin/us-customer-order-latests/calculate_price/web/{$customer_order->id}/edit")}}' style="text-decoration: none;color: white;background: #ffc107; font-size: 12px;padding: 5px 7px">
                            <i class="fa fa-calculator"></i>
                        </a>
                    @endif

                @endif
                <span class="font-weight-bold" style="color: #ffc107;margin-top: 2px"><strong>&nbsp;{{ 'Pending Manager' }}</strong></span>

            @elseif($customer_order->status_order == 3)
                @if(Auth::user()->hasRole('admin') )
                    {{--                @if(Auth::user()->hasRole('admin'))--}}

                    @if(@$mobile == 1)
                        <a href='{{url("admin/us-customer-order-latests/calculate_price/mobile/{$customer_order->id}/edit")}}' style="text-decoration: none;color: white;background: #ffc107; font-size: 12px;padding: 5px 7px">
                            <i class="fa fa-calculator"></i>
                        </a>
                    @else
                        <a href='{{url("admin/us-customer-order-latests/calculate_price/web/{$customer_order->id}/edit")}}' style="text-decoration: none;color: white;background: #ffc107; font-size: 12px;padding: 5px 7px">
                            <i class="fa fa-calculator"></i>
                        </a>
                    @endif

                @endif
                <span class="font-weight-bold" style="color: #ffc107;"><strong>{{ ' Pending Ceo' }}</strong></span>
            @elseif($customer_order->status_order == 4)
                @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('sales'))

                    <a href='{{url("admin/us-customer-order-latests/{$customer_order->id}/quote")}}' style="text-decoration: none;color: white;background: #17a2b8; font-size: 12px;padding: 5px 7px">
                        <i class="voyager-tv"></i>
                    </a>
                @endif


                <span class="font-weight-bold" style="color: #17a2b8;margin-top: 2px"><strong>&nbsp;{{ 'Unsuccessfull Query' }}</strong></span>
            @elseif($customer_order->status_order == 5)
                @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('sales'))
                    <a href='{{url("admin/us-estimate-invoice?id=".$customer_order->id)}}' style="text-decoration: none;color: white;background: #28a745; font-size: 12px;padding: 5px 7px">
                        <i class="fas fa-list"></i>
                    </a>
                @endif

                <span class="font-weight-bold" style="color: #28a745;margin-top: 2px"><strong>&nbsp;{{ 'Successfull Query' }}</strong></span>
            @elseif($customer_order->status_order == 0)

                <a  style="text-decoration: none;color: white;background: green; font-size: 12px;padding: 5px 7px">
                    <i class="fas fa-check"></i>                                                        </a>
                <span class="font-weight-bold" style="color: #dc3545;"><strong>&nbsp;{{ 'Created' }}</strong></span>
            @elseif($customer_order->status_order == 6)

                <a  style="text-decoration: none;color: white;background: #dc3545; font-size: 12px;padding: 5px 7px">
                    <i class="voyager-x"></i>
                </a>


                <span class="font-weight-bold" style="color: #dc3545;"><strong>&nbsp;{{ 'Cancel' }}</strong></span>
            @endif
        </div>

    </td>


    <td class="no-sort no-click text-right" id="bread-actions">


        @if($customer_order->status_order!=6)

            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                    <span class="caret"></span></button>
                <ul class="dropdown-menu">

                    <li>

                        <a target="_blank" href='{{url("admin/us-customer-order-latests/".$customer_order->id)}}' style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                            <i class="voyager-eye"></i> <span>View Order</span>
                        </a>

                    </li>


                </ul>
            </div>
        @else
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                    <span class="caret"></span></button>
                <ul class="dropdown-menu">
                </ul>
            </div>

        @endif

    </td>
</tr>
