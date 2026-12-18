@extends('voyager::master')

@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')

        <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css"/>
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Twilio Reports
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
        <style>
            h1 {
                text-align: center;
                margin-bottom: 20px;
            }

            .report-table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
                border: 1px solid #ddd;
                border-radius: 5px;
            }

            .report-table th,
            .report-table td {
                padding: 12px 15px;
                text-align: left;
            }

            .report-table th {
                width: 40%;
                background-color: #f2f2f2;
                font-weight: bold;
                border-bottom: 2px solid #ddd;
            }

            .report-table td {
                border-bottom: 1px solid #ddd;
            }

            /* Style the table rows */
            .report-table tr:nth-child(even) {
                background-color: #f9f9f9;
            }

            /* Add hover effect on rows */
            .report-table tr:hover {
                background-color: #f5f5f5;
            }
        </style>
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <div class="row">
                                <form action="">
                                    <div class="col-md-2">
                                        <label>Select User</label>
                                        <select class="select2 form-control" name="user_id" required>
                                            <option value="">Select Users</option>
                                            @foreach($users as $user)
                                                <option value="{{$user->user_id}}" data-id="{{$user->all_contacts}}" @if(request('user_id') == $user->user_id) selected @endif>{{$user->user->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label>Select Customer</label>
                                        <select class="select2 form-control" name="contact_id">
                                            @if(request('user_id'))
                                                <option value="">Select Customer</option>
                                                @foreach($contacts as $contact)
                                                    <option value="{{$contact->id}}" @if(request('contact_id') == $contact->id) selected @endif>{{$contact->name}}</option>
                                                @endforeach
                                            @else
                                                <option value="">Select User First</option>
                                            @endif
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label>Date Filter</label>
                                        <select class="select2 form-control" name="date" id="">
                                            <option value="">Select Date</option>
                                            <option value="today" @if(request('date') == 'today') selected @endif>Today</option>
                                            <option value="yesterday" @if(request('date') == 'yesterday') selected @endif>Yesterday</option>
                                            <option value="week" @if(request('date') == 'week') selected @endif>This Week</option>
                                            <option value="month" @if(request('date') == 'month') selected @endif>This Month</option>
                                            <option value="last_month" @if(request('date') == 'last_month') selected @endif>Last Month</option>
                                            <option value="year" @if(request('date') == 'year') selected @endif>This Year</option>
                                            <option value="custom" @if(request('date') == 'custom') selected @endif>Custom Select</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 date-range">
                                        <label>Date Range</label>
                                        <input type="text" class="form-control" name="datefilter" value="{{request('datefilter')}}"/>
                                    </div>
                                    <div class="col-md-1 form-group">
                                        <input style="margin-top: 23%" type="submit" class="btn btn-primary">
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @if($records)
                <div class="row">
                    <div class="col-md-12"><h1>Hello World</h1></div>
                <div class="col-md-6 col-md-offset-3">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <table class="report-table">
                                <tr>
                                    <th>User</th>
                                    <td style="border-top: 1px solid #ddd">{{$user_detail['user']}}</td>
                                </tr>
                                <tr>
                                    <th>Customer/s</th>
                                    <td>{{$user_detail['customer']}}</td>
                                </tr>
                                <tr>
                                    <th>Total Messages</th>
                                    <td>{{number_format($messages['total'])}}</td>
                                </tr>
                                <tr>
                                    <th>Incoming</th>
                                    <td>{{number_format($messages['inbound'])}}</td>
                                </tr>
                                <tr>
                                    <th>Outgoing</th>
                                    <td>{{number_format($messages['outbound'])}}</td>
                                </tr>
                                <tr>
                                    <th>Average Response Time</th>
                                    <td>{{gmdate('H:i:s', $messages['response_time'])}}</td>
                                </tr>
                                <tr>
                                    <th>Total Calls (Duration)</th>
                                    <td>{{number_format($calls['total'])}} ({{gmdate('H:i:s', $calls['duration'])}})</td>
                                </tr>
{{--                                @dd($duration)--}}
                                <tr>
                                    <th>Incoming (Duration)</th>
                                    <td>{{number_format($calls['inbound']['total'])}} ({{gmdate('H:i:s', $calls['inbound']['duration'])}})</td>
                                </tr>
                                <tr>
                                    <th>Outgoing (Duration)</th>
                                    <td>{{number_format($calls['outbound']['total'])}} ({{gmdate('H:i:s', $calls['outbound']['duration'])}})</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @else
                <div class="row">
                    <div class="col-md-6 col-md-offset-3">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <h3 class="text-center">No Record Found</h3>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>

    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <script>
        $(function () {

            $('input[name="datefilter"]').daterangepicker({
                autoUpdateInput: false,
                locale: {
                    cancelLabel: 'Clear'
                }
            });

            $('input[name="datefilter"]').on('apply.daterangepicker', function (ev, picker) {
                $(this).val(picker.startDate.format('MM/DD/YYYY') + ' - ' + picker.endDate.format('MM/DD/YYYY'));
            });

            $('input[name="datefilter"]').on('cancel.daterangepicker', function (ev, picker) {
                $(this).val('');
            });

        });
        $(document).ready(function () {
            $('select[name="user_id"]').change(function () {
                var user_id = $(this).find('option:selected').attr('data-id');
                var contacts = JSON.parse(user_id);
                if (contacts) {
                    $('select[name="contact_id"]').empty();
                    var options = '<option value="">Select Customer</option>';
                    $.each(contacts, function (key, value) {
                        options += '<option value="' + key + '">' + value + '</option>';
                    });
                    $('select[name="contact_id"]').append(options);
                }
            });
            $('.date-range').hide();
            const urlParams = new URLSearchParams(window.location.search);
            const date = urlParams.get('date');
            if(date == 'custom') {
                $('.date-range').show();
            }
            $('select[name="date"]').change(function () {
                var date = $(this).val();
                if(date == 'custom') {
                    $('input[name="datefilter"]').attr('required', 'required');
                    $('.date-range').show();
                } else {
                    $('input[name="datefilter"]').removeAttr('required');
                    $('.date-range').hide();
                }
            });
        });

    </script>
@stop
