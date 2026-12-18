@extends('voyager::master')

@php  $queryaccount=new App\PendingForDispach(); @endphp
@can('browse',$queryaccount)

    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Pending For Dispach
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
{{--@dd($orders);--}}
        <div class="container-fluid">

            <div class="page-content browse container-fluid">
                {{--@include('voyager::alerts')--}}
                <div class="row">
                    <div class="col-md-12">

                        <div class="panel panel-bordered">
                            <div class="panel-body">


                                <div class="table-responsive">
                                    <table id="example" class="table table-hover">
                                        <thead>
                                        <tr>
                                            <th style="width: 85px;">Order No</th>
                                            <th style="width: 85px;">Invoice No</th>
                                            <th>Job Name</th>
                                            <th>Company Name</th>
                                            <th>Sale Representative</th>
                                            <th>Order Date</th>
                                            <th>Status</th>
                                            <th>Country</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                            <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @if(count($orders)>0)
                                            @foreach($orders as $orders)
                                                <tr>
                                                    <td>
                                                        <p style="font-weight: bold">{{sprintf('%04d',@$orders->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime(@$orders->job_date))}}</p>
                                                    </td>
                                                    <td>
                                                            <?php
                                                            $inv_ref = @$orders->inv_detail->invoice_main->inv_ref;
                                                            $arr = explode('-', $inv_ref);
                                                            $invoice_id = @$arr[0];
                                                            ?>
                                                        @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('invoice-report'))
                                                            <a target="_blank"
                                                               href="{{url('/admin/invoice-reports')."/$invoice_id"}}"
                                                               style="font-weight: bold;text-decoration: none">{{$inv_ref}}</a>

                                                        @else
                                                            <p style="font-weight: bold">{{$inv_ref}}</p>

                                                        @endif
                                                    </td>
                                                    <td>
                                                        @foreach($orders->order_takingDetail as $key=>$order_detail)
                                                            @if($key < 2)
                                                                {{(@$order_detail->job_name)}}
                                                            @endif
                                                        @endforeach
                                                        @if(count($orders->order_takingDetail) > 1)
                                                            etc...
                                                        @endif
                                                    </td>
                                                    <td>
                                                        {{@$orders->customer->company_name}}
                                                    </td>

                                                    <td>
                                                        {{@$orders->sale_represent->representative_name}}
                                                    </td>
                                                    <td>
                                                    <span
                                                        class="font-weight-bold">{{date('m-d-Y', strtotime(@$orders->job_date))}}</span>
                                                    </td>
                                                    <td>
                                                        @if($orders->new_status == 0)
                                                            <span
                                                                class="font-weight-bold text-danger">{{'Pending'}}</span>
                                                        @elseif($orders->new_status == 1)
                                                            <span
                                                                class="font-weight-bold text-danger">{{'Pending for Approval'}}</span>
                                                        @elseif($orders->new_status == 2)
                                                            <span
                                                                class="font-weight-bold text-success">{{'Approved'}}</span>
                                                        @elseif($orders->new_status == 3 )
                                                            <span
                                                                class="font-weight-bold text-success">{{'Invoice Post'}}</span>
                                                        @elseif($orders->new_status == 4 )
                                                            <span
                                                                class="font-weight-bold text-success">{{'Complete Order'}}</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($orders->country==1)
                                                            <img class="imgclassmain" data-id="1"
                                                                 src="/images/pakistan.png"
                                                                 width="50px" height="30px"
                                                                 style="border: 1px solid black;">
                                                        @elseif($orders->country==2)
                                                            <img class="imgclassmain" data-id="2"
                                                                 src="/images/china.png"
                                                                 width="50px" height="30px"
                                                                 style="border: 1px solid black;">
                                                        @elseif($orders->country==3)
                                                            <img class="imgclassmain" data-id="3" src="/images/usa.png"
                                                                 width="50px" height="30px"
                                                                 style="border: 1px solid black;">
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @php
                                                            $detail=json_decode(@$orders->order_takingDetail[0]->invoice_detail->json);
                                                        @endphp
                                                        {{--                                                @dd($detail);--}}
                                                        @if(@$detail->type == 2)
                                                            <span
                                                                class="font-weight-bold text-danger">{{'Mylor Bag'}}</span>
                                                        @elseif(@$detail->type == 1)
                                                            <span
                                                                class="font-weight-bold text-success">{{'Folding Carton'}}</span>
                                                        @elseif(@$detail->type == 3)
                                                            <span
                                                                class="font-weight-bold text-success">{{'Label'}}</span>
                                                        @elseif(@$detail->type == 4)
                                                            <span
                                                                class="font-weight-bold text-success">{{'Rigid Box'}}</span>
                                                        @endif
                                                    </td>
                                                    <td class="status"
                                                        style="font-weight: bold;color: {{$orders->is_approve === 0 ? "red" : "green"}}">{{$orders->is_approve === 0 ? "Pending" : "Approved"}}</td>
                                                    <td class="no-sort no-click text-right" id="bread-actions">
                                                        <div class="dropdown">
                                                            <button class="btn btn-primary dropdown-toggle"
                                                                    type="button"
                                                                    data-toggle="dropdown">Actions
                                                                <span class="caret"></span></button>
                                                            <ul class="dropdown-menu">
                                                                <li>

                                                                    <a href='{{url("admin/customer-orders/".$orders->id)}}'
                                                                       style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                                        <i class="voyager-eye"></i>
                                                                        <span>View Order</span>
                                                                    </a>
                                                                </li>
                                                                @if($orders->is_approve === 0)
                                                                    <li>
                                                                        <a class="approve-order"
                                                                           id="approve-{{$orders->id}}"
                                                                           data-id="{{$orders->id}}"
                                                                           style="cursor: pointer;text-decoration: none;background: cornflowerblue;color:white; font-size: 12px;padding: 5px 7px">
                                                                            <i class="voyager-eye"></i>
                                                                            <span>Approve</span>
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
                                <div class="modal fade" id="approveModal">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <button type="button" class="close" data-dismiss="modal"
                                                        aria-label="Close">
                                                    <span aria-hidden="true"></span></button>
                                                <h4 class="modal-title alert alert-warning"
                                                    style="text-align: center;margin-bottom: 0px">

                                                    <strong style="font-weight: bold">Note!</strong> Are you sure you
                                                    want
                                                    to Send This Bill For Approval.

                                                </h4>
                                            </div>
                                            <div class="modal-body">
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default pull-left"
                                                            data-dismiss="modal">Close
                                                    </button>
                                                    <button type="button" id="approve" name="close" value="Yes I'm Sure"
                                                            class="btn btn-primary">Approve
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
                <input type="hidden" id="order-id">
                @endsection
                @endcan
                @section('javascript')
                    <script>
                        $(document).ready(function () {
                            $('#example').DataTable({
                                "order": false,
                                "pageLength": 25
                            });
                        });

                        $(document).on("click", ".approve-order", function () {
                            $("#order-id").val($(this).data("id"))
                            $("#approveModal").modal("show")

                        })

                        $(document).on("click", "#approve", function () {
                            const id = $("#order-id").val()
                            const approveButton = $(`#approve-${id}`);
                            const li = approveButton.parent()
                            const tr = approveButton.parents("tr")
                            const statusColumn = tr.find(".status")
                            $.ajax({
                                url: `/admin/pending-for-dispaches/${id}`,
                                type: 'PUT',
                                dataType: 'json',
                                data: {
                                    _token: csrfToken,
                                },
                                success: function (response) {
                                    if (response.status) {
                                        $("#approveModal").modal("hide")
                                        li.remove();
                                        statusColumn.text("Approved")
                                        statusColumn.css({"color": "green"})
                                        toastr.success(response.message)
                                    } else {
                                        toastr.error(response.message)
                                    }
                                },
                                error: function (jqXHR, textStatus, errorThrown) {
                                    console.error('AJAX Error:', textStatus, errorThrown);
                                }
                            });
                        })
                    </script>
    @stop
