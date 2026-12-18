@extends('voyager::master')

@php  $customerset=new App\WebsiteQuery(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Website Query
                    </p>

                    <a href="{{url('admin/website-queries/create')}}" class="btn btn-success btn-add-new">
                        <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                    </a>
{{--                    @if(Auth::user()->hasRole('admin'))--}}
{{--                        <a target="_blank" href="{{route('customer_assign_sale_report')}}"--}}
{{--                           class="btn btn-info btn-add-new">--}}
{{--                            <i class="voyager-info-circled"></i> <span>Customer to Sales Person Report</span>--}}
{{--                        </a>--}}
{{--                    @endif--}}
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
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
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
                                <table id="example" class="table table-hover">
                                    <thead>
                                    <tr>




                                        <th>
                                            Name
                                        </th>
                                        <th>
                                           Email
                                        </th>
                                        <th>
                                            Phone Number
                                        </th>
                                        <th>
                                           Exhibition Name
                                        </th>


                                        <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($leads as $singlelead)
                                        <tr>
                                            <td>{{$singlelead->name}}</td>
                                            <td>{{$singlelead->email}}</td>
                                            <td>{{$singlelead->phone_number}}</td>
                                            <td>{{$singlelead->head->name}}</td>
                                            <td class="no-sort no-click text-right" id="bread-actions">
                                            <a href='{{url("admin/all-exhibitions/{$singlelead->id}/edit")}}'
                                               class="btn btn-warning pull-right des"
                                               style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                <i class="voyager-eye"></i> <span>View</span>
                                            </a>
                                            </td></tr>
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

            @stop
