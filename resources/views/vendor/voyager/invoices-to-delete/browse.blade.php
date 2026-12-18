@extends('voyager::master')

@php  $queryaccount=new App\InvoicesToDelete(); @endphp
@can('browse',$queryaccount)

    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Invoice
                </p>
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    {{--@can('browse')--}}
    @section('content')

        <div class="container-fluid">

            <div class="page-content browse container-fluid">
                {{--@include('voyager::alerts')--}}
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <div class="tab-content">

                                    <div class="table-responsive">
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
                                                <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                            </tr>


                                            </thead>
                                            <tbody>
                                            @if(count($invoices)>0)
                                                @foreach($invoices as $invoice)
                                                    @if(Auth::user()->hasRole('admin') || (Auth::user()->hasRole('supervisor') && $invoice->delete_status == 1) || (Auth::user()->hasRole('accountant') && $invoice->delete_status == 2))
                                                        <tr>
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
                                                                                        style="font-weight: bolder">{{ 'Approved' }}  </center></strong></span>
                                                                                @if(count($invoice->changing_required)>0)
                                                                                    <strong class="font-weight-bold"
                                                                                            style="color: red">Changing
                                                                                        Required </strong>
                                                                                @endif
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

                                                            <td class="no-sort no-click text-right" id="bread-actions">

                                                                @if(count($invoice->changing_required) == 0 && $invoice->status!=1 && (Auth::user()->hasRole('admin') || Auth::user()->hasRole('supervisor') || Auth::user()->hasRole('accountant')))

                                                                    <div class="dropdown">
                                                                        <button class="btn btn-primary dropdown-toggle"
                                                                                type="button" data-toggle="dropdown">
                                                                            Actions
                                                                            <span class="caret"></span></button>

                                                                        <ul class="dropdown-menu">
                                                                            @if($invoice->po_num!="manual")

                                                                                <li>

                                                                                    <a href='{{url("admin/view_order2/".$invoice->id)}}'
                                                                                       style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                                                        <i class="voyager-eye"></i>
                                                                                        <span>View Order</span>
                                                                                    </a>

                                                                                </li>
                                                                            @endif

                                                                            <li>
                                                                                <a target="_blank"
                                                                                   href='{{url("admin/query-account/".@$invoice->id)}}'
                                                                                   style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                                                                    <i class="voyager-eye"></i> <span>View Invoice</span>
                                                                                </a>
                                                                            </li>
                                                                            @if(Auth::user()->hasRole('supervisor'))

                                                                                <li>

                                                                                    <button data-id="{{@$invoice->id}}"
                                                                                            class="request-to-delete"
                                                                                            style="text-decoration: none;background: red;color: white; font-size: 12px;padding: 5px 7px">
                                                                                        <i class="voyager-trash"></i>
                                                                                        <span>Approve Del Request</span>
                                                                                    </button>
                                                                                </li>
                                                                            @endif
                                                                            @if(!Auth::user()->hasRole('supervisor'))
                                                                                <li>

                                                                                    <a href=""
                                                                                       style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f9212a;font-size: 12px;"
                                                                                       id="ok" data-toggle="modal"
                                                                                       data-target="#del"
                                                                                       data-id="{{$invoice->id}}"
                                                                                       data-ref_no="{{$invoice->inv_ref}}">
                                                                                        <i class="voyager-trash"></i>
                                                                                        <span>Cancel </span>
                                                                                    </a>
                                                                                </li>

                                                                            @endif


                                                                        </ul>
                                                                    </div>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endif
                                                @endforeach
                                            @endif
                                            </tbody>
                                        </table>
                                    </div>

                                </div>

                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal fade" id="del" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true"></span></button>
                                <h4 class="modal-title alert alert-danger"
                                    style="text-align: center;margin-bottom: 0px">

                                    <strong style="font-weight: bold">Note!</strong> Are you sure you
                                    want
                                    to Send This Bill For Approval.

                                </h4>
                            </div>
                            <div class="modal-body">
                                <form action="{{url('admin/query-account/destroy')}}"
                                      method="post"
                                      enctype="multipart/form-data">
                                    {{csrf_field()}}
                                    {{method_field('delete')}}
                                    <input type="hidden" id="order_id" name="invoice_id" value="">
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default pull-left"
                                                data-dismiss="modal">Close
                                        </button>
                                        <input type="submit" id="save" name="close"
                                               value="yes Delete it."
                                               class="btn btn-danger">
                                    </div>
                                </form>
                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>


                @endsection
                @else
                    @include('vendor.voyager.errors.authenticate_error')
                @endcan
                @section('javascript')
                    <script>
                        $('#del').on('show.bs.modal', function (event) {
                            var button = $(event.relatedTarget);
                            var id = button.data('id');
                            var ref_no = button.data('ref_no');
                            var modal = $(this);
                            modal.find('.modal-title').text('Are you sure you want to Cancel This  Order ' + ref_no + '');
                            modal.find('.modal-body #order_id').val(id);
                        });
                    </script>
                    <script>
                        $(document).ready(function () {
                            invoice_table = $('.tablemain').DataTable({
                                "order": false,
                                "pageLength": 25
//                "order": [[ 3, "desc" ]]
                            });
                        });
                    </script>
                    <script>
                        const requestToDelete = document.querySelectorAll(".request-to-delete")
                        requestToDelete.forEach(function (element) {
                            element.addEventListener("click", function () {
                                if (confirm("Are you sure you want to proceed?")) {
                                    const id = element.getAttribute("data-id")
                                    const data = {
                                        id: id,
                                        _token: csrfToken
                                    }
                                    const xhr = new XMLHttpRequest();
                                    xhr.open("POST", `${baseURL}/admin/invoices-to-delete`, true);
                                    xhr.setRequestHeader("Content-Type", "application/json");
                                    xhr.onreadystatechange = function () {
                                        if (xhr.readyState === 4) {
                                            if (xhr.status === 200) {
                                                const response = JSON.parse(xhr.responseText);

                                                if (response.status === true) {
                                                    element.closest("tr").remove();
                                                    toastr.success(response.message);
                                                } else {
                                                    toastr.error(response.message);
                                                }
                                            } else {
                                                console.error("Error:", xhr.status, xhr.statusText);
                                            }
                                        }
                                    };
                                    xhr.onerror = function (error) {
                                        console.error("Network error:", error);
                                    };
                                    xhr.send(JSON.stringify(data));
                                } else {
                                    console.log("User canceled.");
                                }

                            })

                        })


                    </script>

    @stop
