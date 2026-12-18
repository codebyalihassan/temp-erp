<tr id="myTable">
    <td>
        <center >
            <img class="" src="{{asset('/storage/'.@$customer_order->sale_represent->avatar)}}"  height="50px" style="border-radius: 50px">

        </center>
    </td>
    <td>

        <p style="font-weight: bold;width: 122px">{{sprintf('%04d',@$customer_order->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime(@$customer_order->job_date))}}</p>
    </td>




    <td>
        {{--@dd($customer_order->order_takingDetail);--}}





        @php
            $string="";
                  foreach($customer_order->order_Detail as $key=>$order_detail){
                if($key < 2){
                    $string=$string." ".$order_detail->job_name;
                }
         }
            if(count($customer_order->order_Detail) > 1){
                    $string=$string." etc..";
           }
             $maxLength = 40; // Maximum number of characters to display

            $truncatedString = substr($string, 0, $maxLength);
        @endphp

        {{$truncatedString}}

    </td>

    <td>
        {{@$customer_order->customer->company_name}}
    </td>



    <td>
        <span class="font-weight-bold">{{date('d-m-Y', strtotime(@$customer_order->job_date))}}</span>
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
                @if(Auth::user()->hasRole('admin'))

                    <a href='{{url("admin/us-customer-order-latests/calculate_price/{$customer_order->id}/edit")}}' style="text-decoration: none;color: white;background: #ffc107; font-size: 12px;padding: 5px 7px">
                        <i class="fa fa-calculator"></i>
                    </a>
                @endif
                <span class="font-weight-bold" style="color: #ffc107;margin-top: 2px"><strong>&nbsp;{{ 'Pending Supervisor' }}</strong></span>

            @elseif($customer_order->status_order == 3)
                <span class="font-weight-bold" style="color: #ffc107;"><strong>{{ 'Pending Supervisor' }}</strong></span>
            @elseif($customer_order->status_order == 4)
                @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('sales'))

                    <a href='{{url("admin/us-customer-order-latests/{$customer_order->id}/quote")}}' style="text-decoration: none;color: white;background: #17a2b8; font-size: 12px;padding: 5px 7px">
                        <i class="voyager-tv"></i>
                    </a>
                @endif


                <span class="font-weight-bold" style="color: #17a2b8;margin-top: 2px"><strong>&nbsp;{{ 'Quote Created' }}</strong></span>
            @elseif($customer_order->status_order == 5)
                @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('sales'))
                    <a href='{{url("admin/us-estimate-invoice?id=".$customer_order->id)}}' style="text-decoration: none;color: white;background: #28a745; font-size: 12px;padding: 5px 7px">
                        <i class="fas fa-list"></i>
                    </a>
                @endif

                <span class="font-weight-bold" style="color: #28a745;margin-top: 2px"><strong>&nbsp;{{ 'Estimate Invoice Created' }}</strong></span>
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
    <td>
        {{--                                               <select class="form-control changestatus" name="changestatus" style="width: 200px">--}}
        {{--                                                   <option value="">Please Select</option>--}}

        {{--                                               @if($customer_order->status_order > 0)--}}
        {{--                                                       @if(Auth::user()->hasRole('dieline') || Auth::user()->hasRole('admin'))--}}
        {{--                                                       <option data-id="{{$customer_order->id}}" value="0">Return to Rep</option>--}}
        {{--                                                       @endif--}}
        {{--                                                   @endif--}}

        {{--                                                   @if(Auth::user()->hasRole('admin'))--}}
        {{--                                                   @if($customer_order->status_order > 1)--}}
        {{--                                                   <option data-id="{{$customer_order->id}}" value="1">Return to Dieline</option>--}}
        {{--                                                   @endif--}}
        {{--                                                   @endif--}}
        {{--                                                   @if(Auth::user()->hasRole('sales') || Auth::user()->hasRole('admin'))--}}

        {{--                                                   @if($customer_order->status_order > 2)--}}
        {{--                                                   <option data-id="{{$customer_order->id}}" value="2">Request Price Revision</option>--}}
        {{--                                                   @endif--}}
        {{--                                                   @endif--}}
        {{--                                               </select>--}}
        @if($customer_order->status_order!=6)

            <select class="form-control changestatus" name="changestatus" style="width: 160px; color: #000; background-color: #f8f9fa; border-color: #ced4da;">
                <option value="">Please Select</option>

                @if($customer_order->status_order > 0)
                    @if(Auth::user()->hasRole('dieline') || Auth::user()->hasRole('admin'))
                        <option data-id="{{$customer_order->id}}" value="0" style="color: #000; background-color: #fff;">Return to Rep</option>
                    @endif
                @endif

                @if(Auth::user()->hasRole('admin'))
                    @if($customer_order->status_order > 1)
                        <option data-id="{{$customer_order->id}}" value="1" style="color: #000; background-color: #fff;">Return to Dieline</option>
                    @endif
                    <option data-id="{{$customer_order->id}}" value="6" style="color: #000; background-color: #fff;">Cancel</option>

                @endif
                @if(Auth::user()->hasRole('sales'))

                    @if($customer_order->status_order < 1)
                        <option data-id="{{$customer_order->id}}" value="6" style="color: #000; background-color: #fff;">Cancel</option>
                    @endif

                @endif
                @if(Auth::user()->hasRole('sales') || Auth::user()->hasRole('admin'))
                    @if($customer_order->status_order > 2)
                        <option data-id="{{$customer_order->id}}" value="2" style="color: #000; background-color: #fff;">Request Price Revision</option>
                    @endif
                @endif
            </select>
        @else
            <select disabled class="form-control changestatus" name="changestatus" style="width: 160px; color: #000; background-color: #f8f9fa; border-color: #ced4da;">
                <option value="">Please Select</option>

            </select>


        @endif
    </td>

    {{--                                            @dd($customer_order->dylasis_status);--}}
    {{--@php--}}
    {{--    if($customer_order->dylasis_status!='0'){--}}
    {{--$img=array();--}}
    {{--$area=array();--}}
    {{--foreach ($customer_order->order_Detail as $data){--}}
    {{--$img[]=$data->file;--}}
    {{--$area[]=$data->area;--}}
    {{--}--}}
    {{--}--}}

    {{--@endphp--}}




    <td class="no-sort no-click text-right" id="bread-actions">


        @if($customer_order->status_order!=6)

            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                    <span class="caret"></span></button>
                <ul class="dropdown-menu">

                    <li>

                        <a href='{{url("admin/us-customer-order-latests/".$customer_order->id)}}' style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                            <i class="voyager-eye"></i> <span>View Order</span>
                        </a>

                    </li>
                    @if($customer_order->status_order>=4)

                        <li>

                            <a href='{{url("admin/us-customer-order-latests/".$customer_order->id."/quote")}}' style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                <i class="voyager-eye"></i> <span>View Quote</span>
                            </a>
                        </li>

                    @endif
                    @if(Auth::user()->hasRole('sales'))
                        @if($customer_order->status_order==0)
                        <li>
                            <a href='{{url("admin/us-customer-order-latests/{$customer_order->id}/edit")}}' style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                                <i class="voyager-edit"></i> <span>Edit Order Form</span>
                            </a>
                        </li>
                        @endif
                    @endif
                    @if( Auth::user()->hasRole('admin'))
                        <li>
                            <a href='{{url("admin/us-customer-order-latests/{$customer_order->id}/edit")}}' style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                                <i class="voyager-edit"></i> <span>Edit Order Form</span>
                            </a>
                        </li>
                    @endif
                    <li>

                        @if($customer_order->status_order==1)
                            @if(Auth::user()->hasRole('dieline') || Auth::user()->hasRole('admin'))

                                <a href='{{url("admin/us-customer-order-latests/dieline/{$customer_order->id}/edit")}}' style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                                    <i class="voyager-edit"></i> <span>Add Dieline</span>
                                </a>
                            @endif
                        @else


                        @endif
                        @if($customer_order->status_order==2)
                            @if(Auth::user()->hasRole('admin'))

                                <a href='{{url("admin/us-customer-order-latests/calculate_price/{$customer_order->id}/edit")}}' style="text-decoration: none;color: white;background: blue; font-size: 12px;padding: 5px 7px">
                                    <i class="voyager-edit"></i> <span>Calculate Price</span>
                                </a>

                                <a href="" class="btn btn-success" id="ok" data-toggle="modal" tabindex="-1"
                                   data-target="#dieline" data-id="{{$customer_order->id}}" data-img="{{$customer_order->order_Detail}}">
                                    <i class="voyager"></i>  <span>View Dieline</span>
                                </a>
                            @endif
                        @endif
                        @if($customer_order->status_order==4)
                            @if(Auth::user()->hasRole('admin'))

                                <a href='{{url("admin/show_price/{$customer_order->id}")}}' style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                                    <i class="voyager-edit"></i> <span>View Prices</span>
                                </a>
                            @endif
                        @endif
                        {{--                                                            @if($customer_order->status_order==3)--}}
                        {{--                                                                <a href='{{url("admin/us-customer-order-latests/calculate_price_ceo/{$customer_order->id}/edit")}}' style="text-decoration: none;color: white;background: blue; font-size: 12px;padding: 5px 7px">--}}
                        {{--                                                                    <i class="voyager-edit"></i> <span>Calculate Price</span>--}}
                        {{--                                                                </a>--}}
                        {{--                                                            @endif--}}

                        @if($customer_order->status_order>=4 && !$customer_order->blocksCreateEstimateInvoice())
                            {{--                                                                    @if(Auth::user()->hasRole('sales') || Auth::user()->hasRole('admin'))--}}
                            {{--                                                                    @if(Auth::user()->hasRole('admin'))--}}

                            <a href='{{url("admin/estimate_invoice/{$customer_order->id}/create")}}' style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px;margin-top: -7px">
                                <i class="voyager-create"></i>Create Estimate Invoice <span></span>
                            </a>


                            {{--                                                                    @endif--}}
                        @endif


                    </li>
                    {{--                                                        <li>--}}
                    {{--                                                                @if(@$customer_order->order_quotation->status == 1 && $customer_order->quotation_status == 1)--}}
                    {{--                                                                    <a href='{{url("admin/crm-quotations/{$customer_order->order_quotation->id}/download_pdf")}}' style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f96868;font-size: 12px;">--}}
                    {{--                                                                        <i class="voyager-eye"></i> <span>Download Pdf</span>--}}
                    {{--                                                                    </a>--}}
                    {{--                                                                @endif--}}
                    {{--                                                        </li>--}}
                    {{--                                                        <li>--}}


                    {{--                                                                @if(@$customer_order->order_quotation->status == 1 && $customer_order->quotation_status == 1 && @$customer_order->order_quotation->type == 'quote')--}}
                    {{--                                                                    <a href=""  style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #2c2df9;font-size: 12px;" data-email="{{@$customer_order->sale_represent->email}}" data-customer_email="{{@$customer_order->customer->email}}" data-id="{{@$customer_order->order_quotation->id}}" data-ref_no="{{'CQ-'}}{{sprintf('%04d',$customer_order->order_quotation->quotation_ref_no)}}" id="saveandclose" data-toggle="modal"--}}
                    {{--                                                                            data-target="#closeform" >--}}
                    {{--                                                                        <i class="voyager-eye"></i>  <span>Send Email</span>--}}
                    {{--                                                                    </a>--}}

                    {{--                                                                @endif--}}
                    {{--                                                                @if(@$customer_order->order_quotation->status == 1 && $customer_order->quotation_status == 1 && @$customer_order->order_quotation->type == 'proforma')--}}
                    {{--                                                                    <a href=""  style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #2c2df9;font-size: 12px;" data-email="{{@$customer_order->sale_represent->email}}" data-customer_email="{{@$customer_order->customer->email}}" data-id="{{@$customer_order->order_quotation->id}}" data-ref_no="{{'PI-'}}{{sprintf('%04d',$customer_order->order_quotation->quotation_ref_no)}}" id="saveandclose" data-toggle="modal"--}}
                    {{--                                                                            data-target="#proforma_invoice" >--}}
                    {{--                                                                        <i class="voyager-eye"></i>  <span>Send Email</span>--}}
                    {{--                                                                    </a>--}}

                    {{--                                                                @endif--}}
                    {{--                                                        </li>--}}

                    @if( Auth::user()->hasRole('us_customer_order_delete'))

                        <li>

                            <a href="" style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f9212a;font-size: 12px;" id="ok" data-toggle="modal"
                               data-target="#del" data-id="{{$customer_order->id}}" data-ref_no="{{sprintf('%04d',@$customer_order->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime(@$customer_order->job_date))}}" >
                                <i class="voyager-trash"></i>  <span>Delete </span>
                            </a>

                        </li>
                    @endif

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
