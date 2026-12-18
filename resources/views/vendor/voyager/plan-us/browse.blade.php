@extends('voyager::master')

@php  $customerset=new App\UsQuery(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Us Query
                    </p>



                </div>
                <div class="col-md-6" style="margin-bottom: 0px">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
                            </button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>


        </div>
        <style>
            .mainbtn{
                margin-bottom: -10px !important;
                float: left !important;
                margin-right: 5px;
                background: white !important;
                color: black !important;
                font-weight: 600 !important;
                border-radius: 100px !important;
                text-decoration:none !important;
                font-size: 11px !important;
                padding: 3px 8px !important;
            }
            .invbtn{
                margin-bottom: -10px !important;
                float: left !important;
                margin-right: 5px;
                background: #bef0fb !important;
                color: black !important;
                font-weight: 600 !important;
                border-radius: 100px !important;
                text-decoration:none !important;
                font-size: 11px !important;
                padding: 3px 8px !important;
            }
        </style>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <form action="https://erp.print247.us/admin/us-querys" method="post">
                @csrf
                <div class="row">
                    <div class="col-md-2">
                        <label>From Date</label>
                        <input type="date" class="form-control from_date" name="from_date" value="{{$startDate}}">
                    </div>
                    <div class="col-md-2">
                        <label>End Date</label>
                        <input type="date" class="form-control end_date" name="end_date" value="{{$endDate}}">
                    </div>
                    <div class="col-md-2">
                        <label>Select Type</label>
                       <select name="type" class="form-control" required>
                           <option @if($type=="all") selected @endif value="all">All</option>
                           <option @if($type=="pk") selected @endif value="pk">PK</option>
                           <option @if($type=="us") selected @endif value="us">US</option>
                       </select>
                    </div>


                    <div class="col-md-1">

                        <button type="submit" class="btn btn-info filter" style="margin-top: 30px">Filter</button>
                    </div>
                </div>
            </form>
            {{--@include('voyager::alerts')--}}
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <div class="panel-body">

                            <style>
                                .dataTables_wrapper .dataTables_filter input {


                                }
                            </style>

                            <div class="table-responsive">
                                <table id="example" class="table table-hover table-bordered" >
                                    <thead>
                                    <tr>
                                        <th>
                                           Query Ref
                                        </th>
                                        <th>
                                           Date
                                        </th>
                                        <th>
                                            Company Name
                                        </th>
                                        <th>
                                            Salerep
                                        </th>

                                        <th>
                                            Job Name
                                        </th>
                                         <th>
                                           Status
                                        </th>

                                        <th style="width: 55%">
                                           ....
                                        </th>

                                        <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($query as $key=>$dt)
                                        <tr>
                                            <td>{{$dt->order_ref}}</td>
                                            <td>{{$dt->job_date}}</td>
                                            <td>{{$dt->customer->company_name}}</td>
                                            <td>{{$dt->sale_represent->name}}</td>
                                            <td>
                                                    {{$dt->order_Detail[0]->job_name}}
                                            </td>
                                            <td>
                                                @if($dt->status_order==4)
                                                    Quote Created
                                                @elseif($dt->status_order==5)
                                                    Estimate Created
                                                @endif

                                            </td>
                                            <td style="max-width:500px">
                                                @php
                                                    $idallinv = $dt->main_invoices->pluck('id')->toArray();
                                                     $pdf=\App\Pdf::whereIn('invoice_id', $idallinv)->get();
                                                     $idall = $dt->main_invoices->pluck('id')->toArray();
                                                     $detailid=\App\Models\InvoiceDetail::wherein('invoice_id',$idall)->pluck('id')->toArray();
                                                     $urcustomerorder=\App\Models\UsCustomerOrder::wherein('invoice_detail_id',$detailid)->get();
                                                @endphp
                                                <div style="display: flex;flex-direction: column">
                                                <div>
                                                    <button class="btn btn-link btn btn-info mainbtn" data-toggle="collapse" data-target="#vieworder{{$key}}" aria-expanded="true" aria-controls="collapseOne">
                                                        View Query Order</button>
                                                    @if($dt->estimate_invoices->count()>0)
                                                        <button class="btn btn-info mainbtn" id="closeAll">Close All</button>

                                                        <button class="btn btn-link btn btn-info mainbtn" data-toggle="collapse" data-target="#estimateinvoice{{$key}}" aria-expanded="true" aria-controls="collapseOne">
                                                        View Estimate Invoice</button>
                                                    @endif
                                                    @if($dt->main_invoices->count()>0)
                                                    <button class="btn btn-link btn btn-info mainbtn" data-toggle="collapse" data-target="#maininvoice{{$key}}" aria-expanded="true" aria-controls="collapseOne">
                                                    View Invoice</button>
                                                    @endif
                                                    @if($pdf->count()>0)
                                                    <button class="btn btn-link btn btn-info mainbtn"  data-toggle="collapse" data-target="#pdf{{$key}}" aria-expanded="true" aria-controls="collapseOne">
                                                    View Share & prove</button>
                                                    @endif
                                                    @if($urcustomerorder->count()>0)
                                                     <button class="btn btn-link btn btn-info mainbtn"  data-toggle="collapse" data-target="#order_form{{$key}}" aria-expanded="true" aria-controls="collapseOne">
                                                    View Order From</button>
                                                     @endif

                                                </div>
                                                    <div id="vieworder{{$key}}" class="collapse "  aria-labelledby="heading{{$key}}"  data-parent="#accordion" style=" margin-top: 28px; border: 1px solid black; border-radius: 15px; ">
                                                        @include('vendor.voyager.plan-us.viewqueryorder')
                                                    </div>

                                                <div id="estimateinvoice{{$key}}" class="collapse "  aria-labelledby="heading{{$key}}"  data-parent="#accordion" style=" margin-top: 28px; border: 1px solid black; border-radius: 15px; ">
                                                       @include('vendor.voyager.plan-us.estimate_browse')
                                                </div>
                                                <div id="maininvoice{{$key}}" class="collapse " aria-labelledby="heading{{$key}}"  data-parent="#accordion" style=" margin-top: 28px; border: 1px solid black; border-radius: 15px; ">
                                                    @include('vendor.voyager.plan-us.invoice_browse')

                                                </div>
                                                    <div id="pdf{{$key}}" class="collapse " aria-labelledby="heading{{$key}}"  data-parent="#accordion" style=" margin-top: 28px; border: 1px solid black; border-radius: 15px; ">
                                                        @include('vendor.voyager.plan-us.pdf_browse')
                                                </div>
                                                </div>
                                                <div id="order_form{{$key}}" class="collapse " aria-labelledby="heading{{$key}}"  data-parent="#accordion" style=" margin-top: 28px; border: 1px solid black; border-radius: 15px; ">
                                                    @include('vendor.voyager.plan-us.order_browse')
                                                </div>



                            </div>

                                            </td>
                                            <td class="no-sort no-click text-right" id="bread-actions">


                                                @if($dt->status!=6)

                                                    <div class="dropdown">
                                                        <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                                                            <span class="caret"></span></button>
                                                        <ul class="dropdown-menu">

                                                            <li>

                                                                <a href='{{url("admin/us-customer-order-latests/".$dt->id)}}'
                                                                   style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>View Order</span>
                                                                </a>

                                                            </li>

                                                                <li>
                                                                    <a href='{{url("admin/us-customer-order-latests/".$dt->id."/quote")}}'
                                                                       style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                                                        <i class="voyager-eye"></i> <span>View Quote</span>
                                                                    </a>
                                                                </li>
                                                            <li>


                                                                        <a href='{{url("admin/show_price_us_plan/{$dt->id}")}}'
                                                                           style="text-decoration: none;color: white;background: #2bd648; font-size: 12px;padding: 5px 7px">
                                                                            <i class="voyager-edit"></i> <span>View Prices</span>
                                                                        </a>

                                                            </li>
                                                                <li>
                                                                    <a target="_blank" href='{{url("admin/query-plans/".$dt->id)}}'
                                                                       style="text-decoration: none;background: #b6c811;color:white; font-size: 12px;padding: 5px 7px">
                                                                        <i class="voyager-eye"></i> <span>View Plans</span>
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
                                    @endforeach

                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="dynamicmyModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header" style="color: white; background-color: gray;">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                                aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="dynamicmodalTitle"></h4>
                    </div>
                    <div class="modal-body" id="dynamicmodalBody">
                        <!-- Body content dynamically set using jQuery -->
                    </div>
                </div>
            </div>
        </div>
    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@if(1)
    @section('javascript')
        @else
            @section('javascript1')
                @endif
                <script>

                    $(document).ready(function () {

                        $(document).on('click', '.view_item', function () {
                            var id = $(this).attr('customer-id');

                            $.ajax({
                                url: public_var + '/admin/customer-products/' + id,
                                type: 'get',
                                success: function (response) {
                                    $('#acc_table tr').remove();
                                    var product_count = response.length
                                    if (product_count > 0) {
                                        for (var j = 0; j < product_count; j++) {
                                            $('#acc_table').append('<tr><td>' +
                                                response[j].id +
                                                '</td><td>' +
                                                response[j].item_name +
                                                '</td>' +
                                                '<td class="action "> <div> <input type="checkbox" style="float:left;" name="child_item[]" value=' + response[j].id + ' > <input type="radio" value=' + response[j].id + ' style="float:right;" name="parent_item"></div>  </td>' +
                                                '</tr>')
                                        }
                                    } else {
                                        $('#acc_table').append('<tr>' +
                                            '<td>' +
                                            '<h1>No Product Found</h1>' +
                                            '</td>' +

                                            '</tr>')
                                    }

                                }
                            })

                            $('#customerItem').modal('show');
                        })
                        $(document).on('click', '.updatecustomerstatus', function () {

                            var old_status = $(this).attr('data-browse');
                            var selected_status = $(this).attr('data-action');
                            if (old_status == selected_status) {
                                alert('Selected Status is already applied.')
                                return false;
                            }


                            var isConfirmed = confirm("Are you sure, you want to change customer status?");
                            if (isConfirmed) {

                                var customer_id = $(this).attr('data-id');


                                if (selected_status == 'active') {

                                    var get_sales_rep_url = "/admin/get/sale_reps/" + customer_id;


                                    $.ajax({
                                        type: 'GET',
                                        url: get_sales_rep_url,
                                        data: '',
                                        success: function (response) {

                                            $("#dynamicmodalTitle").text("Select sale Representative");
                                            $("#dynamicmodalBody").html(response);


                                            $("#dynamicmyModal").modal('show');

                                        },
                                        error: function (error) {

                                            console.error('Error:', error);
                                        }
                                    });


                                } else {
                                    var url = "/admin/change/dynamic/customer-status";
                                    var data = {
                                        customer_id: customer_id,
                                        selected_status: selected_status
                                    };

                                    fetch(url, {
                                        method: "POST",
                                        headers: {
                                            "Content-Type": "application/json",
                                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                                        },
                                        body: JSON.stringify(data)
                                    })
                                        .then(response => {
                                            console.log(response)
                                            if (response.status == 200) {
                                                // alert(response.message)
                                                alert('status changed successfully')
                                                window.location.reload();
                                            } else {
                                                alert('something went wrong')
                                                return false
                                            }
                                        })
                                        .then(data => {
                                            // table.ajax.reload();
                                        })
                                        .catch(error => {
                                            console.error(error);
                                        });
                                }

                            }


                        })

                        $('.deleteCustom').click(function () {
                            var id = $(this).attr('dataid');
                            $('#deleteid').val(id);
                            $('#myModal').modal('show');
                        });
                    })

                    $(document).on('click', '.sale-rep-checkbox', function () {

                        if ($(this).is(':checked')) {
                            $('.sale-rep-checkbox').prop('checked', false);
                            $(this).prop('checked', true);
                            $('.sale-rep-checkbox').prop('disabled', true);
                            $(this).prop('disabled', false);
                            $(this).closest('div.container').find('.sale-rep-submit').prop('disabled', false);

                        } else {
                            $('.sale-rep-checkbox').prop('disabled', false);
                            $(this).closest('div.container').find('.sale-rep-submit').prop('disabled', true);
                        }


                    })
                    $(document).on('click', '.sale-rep-submit', function () {
                        var isConfirmed = confirm("Are you sure, you want to change sale Rep. of customer?");
                        if (isConfirmed) {
                            change_rep_url = '/admin/cahnge/customer/rep';
                            var sale_rep_id = $('.sale-rep-checkbox:checked').val();
                            var customer_id = $('#customer_id').val();
                            console.log(sale_rep_id, customer_id)
                            var requestData = {
                                sale_rep_id: sale_rep_id,
                                customer_id: customer_id
                            };
                            $.ajax({
                                url: change_rep_url,
                                type: 'POST',
                                // headers: headers,
                                data: JSON.stringify(requestData), // Convert data to JSON string
                                contentType: 'application/json', // Set content type
                                success: function (response) {
                                    if (response.success) {
                                        $("#dynamicmyModal").modal('hide');
                                        alert(response.message);
                                        window.location.reload();
                                    }
                                    console.log('Success:', response);
                                },
                                error: function (xhr, status, error) {
                                    // Handle error response
                                    console.error('Error:', xhr, status, error);
                                }
                            });
                        }


                    })


                </script>
                <script type="text/javascript"
                        href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
                <script>

                    $(document).ready(function () {
                        $('#example').DataTable({
                            // "order": false
                            "order": [[7, "desc"]],
                            "pageLength": 25
                            // "order": [[ 1, "asc" ]]
                        });
                    });
                </script>
                <script>
                    document.getElementById('closeAll').addEventListener('click', function () {
                        // alert('as');
                        var collapses = document.querySelectorAll('.collapse');
                        collapses.forEach(function (collapse) {
                            collapse.classList.remove('in'); // Close all collapses
                        });
                    });
                    $('.collapse').on('show.bs.collapse', function() {
                        $('.collapse').not(this).collapse('hide');
                    });

                </script>

            @stop
