@extends('voyager::master')

{{--@php  $customerset=App\Customer::first(); @endphp--}}
{{--@can('browse',$customerset)--}}

@section('page_header')
    <style>
        .odoo_id_input {
            border: none;
            outline: none;
            padding: 8px;
            border-radius: 4px;
            transition: border 0.3s ease;
        }

        .odoo_id_input:focus {
            border: 1px solid black;
            box-shadow: 0 0 5px rgba(0, 0, 0, 0.5);
            background-color: #f9f9f9;
        }

        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none; /* Remove default appearance */
            margin: 0; /* Remove margin */
        }

        /* Hide the up and down buttons for input type number in Firefox */
        input[type="number"] {
            -moz-appearance: textfield; /* Change appearance to textfield */
        }

        .odoo-things {
            height: 40px;
            margin-top: 0;
        }
    </style>
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    Vendors
                </p>

                <a href="{{url('admin/vendors/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                </a>
{{--                <a href="{{url('admin/supplier_data_insert?id=1')}}" class="btn btn-success btn-add-new">--}}
{{--                    <i class="voyager-plus"></i> <span>Opening Balance</span>--}}
{{--                </a>--}}
            </div>
            <div class="col-md-6" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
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
        <div class="row" >
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">
                        {{--@if ($isServerSide)--}}
                        {{--<form method="get" class="form-search">--}}
                        {{--<div id="search-input">--}}
                        {{--<select id="search_key" name="key">--}}
                        {{--@foreach($searchable as $key)--}}
                        {{--<option value=""></option>--}}
                        {{--@endforeach--}}
                        {{--</select>--}}
                        {{--<select id="filter" name="filter">--}}
                        {{--<option value="contains" >contains</option>--}}
                        {{--<option value="equals" >=</option>--}}
                        {{--</select>--}}
                        {{--<div class="input-group col-md-12">--}}
                        {{--<input type="text" class="form-control" placeholder="" name="s" value="">--}}
                        {{--<span class="input-group-btn">--}}
                        {{--<button class="btn btn-info btn-lg" type="submit">--}}
                        {{--<i class="voyager-search"></i>--}}
                        {{--</button>--}}
                        {{--</span>--}}
                        {{--</div>--}}
                        {{--</div>--}}
                        {{--</form>--}}
                        <style>
                            .dataTables_wrapper .dataTables_filter input{


                            }
                        </style>

                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>

                                    <th>
                                        <input type="checkbox" class="select_all">
                                    </th>
                                    <th>
                                        Id
                                    </th>
                                    <th>
                                        Supplier Name
                                    </th>

                                    <th>
                                        Company Name
                                    </th>
                                    <th>
                                        Phone No
                                    </th>
                                    <th>
                                        Email
                                    </th>
                                    <th>
                                        City
                                    </th>
                                    @if(is_dev())
                                    <th>
                                        Odoo Id
                                    </th>
                                    @endif
                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($vendors)>0)
                                    @foreach($vendors as $vendor)
                                        <tr id="myTable" data-odoo-id="{{$vendor->odoo_id}}" data-id="{{$vendor->id}}">
                                            <td>  <input type="checkbox" name="row_id" id="checkbox" value=""></td>
                                            <td>
                                                <span class="font-weight-bold">{{$vendor->id}} </span>
                                            </td>

                                            <td>
                                                <span class="font-weight-bold">{{$vendor->f_name}} </span>
                                            </td>


                                            <td>
                                                <span class="font-weight-bold">{{$vendor->vendor_company}} </span>
                                            </td>
                                            <td>


                                                <span class="font-weight-bold">{{$vendor->mobile_no}} </span>

                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{$vendor->email}} </span>
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{$vendor->city}} </span>
                                            </td>
                                            @if(is_dev())
                                                <td style="display: flex; gap:5px;align-items: center">
                                                    <input class="odoo_id_input odoo-things" type="number" oninput="showHideOdooIdSave(this)" value="{{$vendor->odoo_id}}">
                                                    <button type="button" class="btn btn-success btn-sm hide odoo-things" onclick="updateOdooId(this)">Save
                                                    </button>
                                                </td>
                                            @endif

                                            <td class="no-sort no-click text-right" id="bread-actions">
                                                <div class="btn-toolbar">
                                                        <a href='{{url("admin/vendors/{$vendor->id}")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                            <i class="voyager-eye"></i> <span>view </span>
                                                        </a>
                                                    <a href='{{url("admin/vendors/{$vendor->id}/edit")}}'
                                                       class="btn btn-primary pull-right des"
                                                       style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                        <i class="voyager-edit"></i> <span>Edit </span>
                                                    </a>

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
            </div>
        </div>
    </div>
@stop
@section('javascript')


    <script>
        $(document).ready(function () {
            $('#example').DataTable({
                "order": false,
                "pageLength": 25
//                "order": [[ 3, "desc" ]]
            })
        });

        function updateOdooId(button) {
            const td = button.closest("td");
            const tr = button.closest("tr");
            const input = td.querySelector("input");
            const actualVal = tr.getAttribute("data-odoo-id");
            const vendor_id = tr.getAttribute("data-id");
            if (input.value === actualVal) {
                toastr.error("Odoo Id is Same as Previous Odoo Id")
            } else {
                const newValue = input.value
                $.ajax({
                    url: `${baseURL}/admin/vendors/${vendor_id}/update-odoo-id/${newValue}`,
                    type: 'POST',
                    success: function (response) {
                        if (response.status) {
                            tr.setAttribute("data-odoo-id", newValue)
                            button.classList.add("hide")
                            toastr.success(response.message)
                        } else {
                            toastr.error(response.message)
                        }
                        console.log('Success:', response);
                    },
                    error: function (xhr, status, error) {
                        console.error('Error:', error);
                    }
                });

            }
        }

        function showHideOdooIdSave(input) {
            const td = input.closest("td");
            const tr = input.closest("tr");
            const button = td.querySelector("button");
            const actualVal = tr.getAttribute("data-odoo-id");
            if (input.value === actualVal) {
                button.classList.add("hide")
            } else {
                button.classList.remove("hide")
            }
        }
    </script>


@stop
