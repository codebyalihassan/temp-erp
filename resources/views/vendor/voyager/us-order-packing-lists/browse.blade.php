@extends('voyager::master')
@php  $outward=new App\Models\UsOrderPackingList(); @endphp
@can('browse',$outward)
    @section('page_header')


        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-8" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-double-left"></i>
                        Us Order Packing List
                    </p>
                    @if(Auth::user()->hasPermission('add_us_order_packing_lists'))
                        <a href="{{url('admin/us-order-packing-lists/create')}}" class="btn btn-success btn-add-new">
                            <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('calculator_us_order_packing_lists'))

                        <button type="button" class="btn btn-danger " data-toggle="modal"
                                data-target="#edit">
                            <i class="fas fa-check-circle"></i><span>Calculator</span>
                        </button>
                    @endif


                    <div class="modal fade" id="edit" style="display: none;">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">×</span></button>
                                    <h4 class="modal-title alert alert-danger" style="margin-bottom: 0px">Update
                                        Price</h4>
                                </div>
                                <div class="modal-body">

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">RUNNING METER PER ROLL:</label>
                                                <input type="number" step="any"
                                                       class="form-control running_meter_per_roll">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">NO OF LABEL PER ROLL:</label>
                                                <input type="number" step="any"
                                                       class="form-control no_of_labels_per_roll">
                                            </div>
                                        </div>
                                    </div>


                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default pull-left" data-dismiss="modal">
                                            Close
                                        </button>

                                    </div>

                                </div>

                            </div>
                            <!-- /.modal-content -->
                        </div>
                        <!-- /.modal-dialog -->
                    </div>
                </div>
                <div class="col-md-4" style="margin-bottom: 0px">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
                            </button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif

                    @if ($message = Session::get('danger'))
                        <div class="alert alert-danger alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
                            </button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>


            {{--@include('voyager::partials.bulk-delete')--}}

            {{--<a href="" class="btn btn-primary">--}}
            {{--<i class="voyager-list"></i> <span>{{ __('voyager::bread.order') }}</span>--}}
            {{--</a>--}}

            {{--@include('voyager::multilingual.language-selector')--}}
        </div>
    @stop

    @section('content')

        <div class="page-content browse container-fluid">
            {{--@include('voyager::alerts')--}}
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">

                    <div class="panel panel-bordered">
                        <div class="panel-body">

                            <style>
                                .dataTables_wrapper .dataTables_filter input {


                                }
                            </style>

                            <ul class="nav nav-tabs" id="myTab"
                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                                <li class="active" style="margin-right: 10px;"><a data-toggle="tab" href="#pak"
                                            style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">Pak
                                        Order Packing List <span
                                            style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">{{count(@$pak)}}</span></a>
                                </li>
                                <li style="margin-right: 10px;"><a data-toggle="tab" href="#china"
                                            style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">China
                                        Order Packing List <span
                                            style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">{{count(@$china)}}</span></a>
                                </li>
                                <li style="margin-right: 10px;"><a data-toggle="tab" href="#usa"
                                            style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">Usa
                                        Order Packing List <span
                                            style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">{{count(@$usa)}}</span></a>
                                </li>
                                <li>
                                    <select id="date_filter"
                                            data-url="{{url("admin/us-order-packing-lists")}}"
                                            style="color: #38b0f1;font-weight: bold;width: 154px;height: 36px;"
                                            onchange="filterByDate(this)">
                                        @foreach(array_keys(dateFilters()) as $filter)
                                        <option
                                            value="{{$filter}}"  @if($filter==$date_this_filter) selected @endif>
                                            {{ucwords(str_replace("_"," ",$filter))}}
                                        </option>
                                        @endforeach
                                    </select>
                                </li>

                            </ul>
                            {{--                        @dd($pak,$china,'asdasda')--}}
                            <div class="tab-content">
                                <div id="pak" class="tab-pane fade in active">
                                    <div class="table-responsive">
                                        <table id="example" class="table table-hover">
                                            <thead>
                                            @include('vendor.voyager.us-order-packing-lists.table-head')
                                            </thead>
                                            <tbody>
                                            @if(count($pak)>0)
                                                @foreach($pak as $item)
                                                    @include('vendor.voyager.us-order-packing-lists.body')
                                                @endforeach
                                            @endif
                                            </tbody>

                                        </table>
                                    </div>
                                </div>

                                <div id="china" class="tab-pane fade ">
                                    <div class="table-responsive">
                                        <table id="example1" class="table table-hover">
                                            <thead>
                                            @include('vendor.voyager.us-order-packing-lists.table-head')
                                            </thead>
                                            <tbody>
                                            @if(count($china)>0)
                                                @foreach($china as $item)
                                                    @include('vendor.voyager.us-order-packing-lists.body')
                                                @endforeach
                                            @endif


                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div id="usa" class="tab-pane fade in">
                                    <div class="table-responsive">
                                        <table id="example-usa" class="table table-hover">
                                            <thead>
                                            @include('vendor.voyager.us-order-packing-lists.table-head')
                                            </thead>
                                            <tbody>
                                            @if(count($usa)>0)
                                                @foreach($usa as $item)
                                                    @include('vendor.voyager.us-order-packing-lists.body')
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
            </div>
        </div>
        <div class="modal fade" id="closeform" style="display: none;">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">

                            <strong style="font-weight: bold">Note!</strong> .

                        </h4>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-12" style="margin-bottom: 4px"><h4 class="text-center">SHARE PDF ON
                                    WHATSPP</h4></div>
                        </div>
                        <form action="{{url('admin/us-order-packing-lists/share_on_whatsapp/share')}}" method="post"
                              enctype="multipart/form-data">
                            {{csrf_field()}}
                            {{method_field('post')}}
                            <input type="hidden" id="order_id" name="order_id" value="">
                            <div class="row">
                                <div class="col-md-12 number">

                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                                </button>
                                <input type="submit" id="save" name="close" value="Send Email" class="btn btn-primary">
                            </div>
                        </form>
                    </div>

                </div>
                <!-- /.modal-content -->
            </div>
            <!-- /.modal-dialog -->
        </div>
        <div class="modal fade" id="del" style="display: none;">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">

                            <strong style="font-weight: bold">Note!</strong> Are you sure you want to Send This Bill For
                            Approval.

                        </h4>
                    </div>
                    <div class="modal-body">
                        <form action="{{url('admin/us-order-packing-lists/destroy')}}" method="post"
                              enctype="multipart/form-data">
                            {{csrf_field()}}
                            {{method_field('delete')}}
                            <input type="hidden" id="order_id" name="order_taking_id" value="">
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                                </button>
                                <input type="submit" id="save" name="close" value="yes Delete it."
                                       class="btn btn-danger">
                            </div>
                        </form>
                    </div>

                </div>
                <!-- /.modal-content -->
            </div>
            <!-- /.modal-dialog -->
        </div>
        @if($user->hasRole('admin') && isset($_REQUEST["dev"]) && $_REQUEST["dev"] == 1)
        <div class="modal fade" id="del-scanning">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">
                            <strong style="font-weight: bold">Note!</strong> Are you sure you want to Delete the Scanning
                        </h4>
                    </div>
                    <div class="modal-body">
                        <form id="del-scanning-form" method="post" enctype="multipart/form-data">
                            {{csrf_field()}}
                            {{method_field('delete')}}
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                                </button>
                                <input type="submit" id="save" name="close" value="yes Delete it."
                                       class="btn btn-danger">
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endif
        <div class="modal fade" id="delete">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal"
                                aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-danger"
                            style="text-align: center;margin-bottom: 0px">

                            <strong style="font-weight: bold">Note!</strong>
                            Are you sure to want to Delete this.

                        </h4>
                    </div>
                    <div class="modal-body">
                        <form action="{{url('admin/us-order-packing-list/delete')}}"
                              method="post"
                              enctype="multipart/form-data">
                            {{csrf_field()}}
                            {{method_field('delete')}}
                            <input type="hidden" id="packing_id" name="packing_id" value="">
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

        {{-- Single delete modal --}}
        {{--<div class="modal modal-danger fade" tabindex="-1" id="delete_modal" role="dialog">--}}
        {{--<div class="modal-dialog">--}}
        {{--<div class="modal-content">--}}
        {{--<div class="modal-header">--}}
        {{--<button type="button" class="close" data-dismiss="modal" aria-label="{{ __('voyager::generic.close') }}"><span aria-hidden="true">&times;</span></button>--}}
        {{--<h4 class="modal-title"><i class="voyager-trash"></i> ?</h4>--}}
        {{--</div>--}}
        {{--<div class="modal-footer">--}}
        {{--<form action="#" id="delete_form" method="POST">--}}
        {{--{{ method_field('DELETE') }}--}}
        {{--{{ csrf_field() }}--}}
        {{--<input type="submit" class="btn btn-danger pull-right delete-confirm" value="">--}}
        {{--</form>--}}
        {{--<button type="button" class="btn btn-default pull-right" data-dismiss="modal"></button>--}}
        {{--</div>--}}
        {{--</div><!-- /.modal-content -->--}}
        {{--</div><!-- /.modal-dialog -->--}}
        {{--</div><!-- /.modal -->--}}
    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>

    <script>
        $(document).ready(function () {
            $('#example').DataTable({
                // "order": false
                "order": [[1, "desc"]],
                "pageLength": 50
                // "order": [[ 1, "asc" ]]
            });
            $('#example1').DataTable({
                // "order": false
                "order": [[1, "desc"]],
                "pageLength": 50
                // "order": [[ 1, "asc" ]]
            });
            $('#example-usa').DataTable({
                // "order": false
                "order": [[1, "desc"]],
                "pageLength": 50
                // "order": [[ 1, "asc" ]]
            });
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });

            $('a[data-toggle="tab"]').on('show.bs.tab', function (e) {
                localStorage.setItem('activeTab', $(e.target).attr('href'));
            });
            var activeTab = localStorage.getItem('activeTab');
            if (activeTab) {
                $('#myTab a[href="' + activeTab + '"]').tab('show');
            }
        });
        $(document).on("click", ".delete-packing", function (e) {
            e.preventDefault()
            let id = $(this).data("id")
            console.log(id)
            $("#packing_id").val(id)
            $("#delete").modal('show')
        })
        $('#closeform').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var numbers = button.data('numbers'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Share this PDF on WhatApp ');
            modal.find('.modal-body #order_id').val(id);
            // console.log(numbers)
            $('.number').empty();
            $.each(numbers, function (index, value) {
                console.log(value)
                $('.number').append(`<div class="checkbox">` +
                    `<label><input type="checkbox" checked name="contact_id[]" value="${value.number.mobile_no}">${value.number.contact_name}</label>` +
                    `</div>`);
            });

            // modal.find('.modal-body #numbers').val(numbers);
        });
        $('#del').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Delete This  Order');
            modal.find('.modal-body #order_id').val(id);
            // modal.find('.modal-body #email').val(email);
            // modal.find('.modal-body #customer_email').val(customer_email);
        });

        $(document).on("click",".del-scanning-btn",function (){
            const id = $(this).attr("data-id")
            const url = `/admin/us-order-packing-lists/${id}/cartons`
            $("#del-scanning-form").attr("action",url)
            $("#del-scanning").modal("show")
        })
        function filterByDate(selectBox) {
            window.location.href = `${selectBox.getAttribute("data-url")}?date_filter=${selectBox.value}`;
        }
    </script>

@stop
