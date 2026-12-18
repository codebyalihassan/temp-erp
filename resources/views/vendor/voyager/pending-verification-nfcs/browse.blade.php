@extends('voyager::master')
{{--@dd('as')--}}
@php  $access = new \App\PendingVerificationNfc();@endphp
@can('browse',$access)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')
        <style>
            /* Table cell styling */
            td {
                padding: 8px 12px;
                vertical-align: middle;
                font-family: Arial, sans-serif;
                font-size: 14px;
            }

            /* Order ref */
            .order-ref {
                font-weight: 500;
                color: #333;
            }

            /* Status text styles */
            .status {
                font-weight: bold;
                text-align: center;
            }
            .status.Verified {
                color: #0f9d58; /* green */
            }
            .status.Pending {
                color: #d93025; /* red */
            }

            /* User name */
            .user-name {
                color: #555;
            }

            /* Dropdown styling */
            .status-change {
                padding: 6px 10px;
                font-size: 14px;
                border-radius: 6px;
                border: 1px solid #ccc;
                background-color: #fff;
                cursor: pointer;
                transition: border-color 0.2s ease, box-shadow 0.2s ease;
            }
            .status-change:focus {
                border-color: #3b82f6; /* blue */
                box-shadow: 0 0 0 2px rgba(59,130,246,0.3);
                outline: none;
            }

            /* No action symbol */
            .no-action {
                color: #aaa;
                font-style: italic;
            }

        </style>
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Pending Verification Nfc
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
    @stop

    @section('content')
        {{--    @dd('as');--}}
        <div class="page-content browse container-fluid">
            {{--@include('voyager::alerts')--}}
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <ul class="nav nav-tabs" id="myTab"
                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                @foreach($data as $status => $records)
                                    <li class="{{$status == "Pending" ? "active" : ""}}"
                                        style="margin-right: 10px;">
                                        <a data-toggle="tab" href="#{{$status}}"
                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            {{$status}}
                                            <span
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">({{$records->count()}})</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="tab-content">
                                @foreach($data as $status => $records)
                                    <div id="{{$status}}"
                                         class="tab-pane fade in {{$status == "Pending" ? "active" : ""}}">
                                        <div class="table-responsive">
                                            <table class="table table-hover tablemain"
                                                   style="width: 100% !important;">
                                                <thead>
                                                <tr>
                                                    <th>
                                                        Order No
                                                    </th>
                                                    <th>
                                                        Status
                                                    </th>
                                                    <th>
                                                        Verified By
                                                    </th>
                                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @foreach($records as $record)
                                                    <tr>
                                                        <!-- Order Ref -->
                                                        <td class="order-ref">
                                                            {{ $record->usCustomerOrder->order_ref }}
                                                        </td>

                                                        <!-- Status -->
                                                        <td class="status {{$record->status}}">
                                                            {{ $record->status }}
                                                        </td>

                                                        <!-- User -->
                                                        <td class="user-name">
                                                            {{ @$record->user->name }}
                                                        </td>

                                                        <!-- Status Change Dropdown -->
                                                        <td>
                                                            @if($record->status == 'Pending')
                                                                <select class="status-change" data-id="{{ $record->id }}">
                                                                    <option value="">Please Select</option>
                                                                    <option>Verified</option>
                                                                </select>
                                                            @else
                                                                <span class="no-action">—</span>
                                                            @endif
                                                        </td>
                                                    </tr>


{{--                                                    <tr>--}}
{{--                                                        <td>--}}
{{--                                                            {{$record->usCustomerOrder->order_ref}}--}}
{{--                                                        </td>--}}
{{--                                                        <td class="status" style="font-weight: bold;color: @if($record->status == 'Verified') green @else red @endif">--}}
{{--                                                            {{$record->status}}--}}
{{--                                                        </td>--}}
{{--                                                        <td>--}}
{{--                                                            {{@$record->user->name}}--}}
{{--                                                        </td>--}}
{{--                                                        <td>--}}
{{--                                                            @if($record->status == 'Pending')--}}
{{--                                                            <select class="status-change" data-id="{{$record->id}}">--}}
{{--                                                                <option value="">Please Select</option>--}}
{{--                                                                <option>Verified</option>--}}
{{--                                                            </select>--}}
{{--                                                            @endif--}}
{{--                                                        </td>--}}
{{--                                                    </tr>--}}
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
@section('javascript')
    <script>
        $(document).ready(function () {
            $('.tablemain').DataTable({
                // "order": false
                "order": [[0, "desc"]],
                "pageLength": 100
                // "order": [[ 1, "asc" ]]
            });

            $(document).on('change', '.status-change', function () {
                let docId = $(this).data('id');      // Get document ID
                let newStatus = $(this).val();       // Get new status value

                $.ajax({
                    url: '/admin/pending-verification-nfcs',           // Laravel route
                    type: 'POST',                    // HTTP method
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'), // CSRF for Laravel
                        id: docId,
                        status: newStatus
                    },
                    success: function (response) {
                        if(response.status === 'success'){
                            toastr.success(response.message)
                            location.reload()
                        }else{
                            toastr.error(response.message)
                        }
                    },
                    error: function (xhr) {
                        alert('Error updating status ❌');
                        console.log(xhr.responseText);
                    }
                });
            });

        });
    </script>

@stop
