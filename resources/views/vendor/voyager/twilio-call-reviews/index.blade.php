@extends('voyager::master')

@php  $queryaccount=new App\TwilioCallReview(); @endphp
@can('browse',$queryaccount)
    <style>
        .loader {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 2s linear infinite;
            position: absolute;
            top: 70%;
            left: 50%;
            margin: -20px 0 0 -20px;
            display: none;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }

        .dataTables_filter input {
            width: 200px;
            border-color: rgb(30, 30, 158);
            margin-bottom: 0px;
        }

        .table > tbody > tr > td, .table > tbody > tr > th, .table > tfoot > tr > td, .table > tfoot > tr > th, .table > thead > tr > td, .table > thead > tr > th {
            vertical-align: middle !important;
        }
    </style>
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Leads Report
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
    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-2">
                        <label>Sale Representative</label>
                        <select class="form-control select2 user_id" name="user_id">
                            <option value="">-- Please Select --</option>
                            @foreach($users as $user)
                                <option @if(@$_REQUEST['user_id']==$user->id) selected
                                        @endif value="{{$user->id}}">{{$user->name}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <button type="submit" class="btn btn-info filter" style="margin-top: 30px">Filter</button>
                    </div>
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <div id="loader" class="loader"></div>
                                <div class="table-responsive appendlead">
                                    <table id="example" class="table table-hover tablemain"></table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @endsection
                @endcan
                @section('javascript')
                    <script>
                        $(document).ready(function () {
                            let urlParams = new URLSearchParams(window.location.search);
                            let userId = urlParams.get("user_id");
                            appendTable(userId)
                            $(".filter").click(function () {
                                var user_id = $(".user_id  option:selected").val();
                                var currentUrl = window.location.href;
                                url = currentUrl.split('?')[0];
                                var newUrl = url + "?user_id=" + user_id;
                                history.pushState(null, null, newUrl);
                                console.log(user_id)
                                appendTable(user_id)
                            });

                            $('body').on('click', '.update-review', function () {
                                let saveBtn = $(this)
                                let id = saveBtn.data('id');
                                let tr = saveBtn.parent().parent();
                                let select = tr.find('select[name="review"]')
                                if (select.val() === '') {
                                    toastr.error("Select at least one review first");
                                    return;
                                }
                                let comments = tr.find('textarea[name="comments"]')
                                let csrfToken = $('meta[name="csrf-token"]').attr('content');
                                let data = {
                                    'status': select.val(),
                                    'comments': comments.val(),
                                    '_token': csrfToken
                                };
                                $.ajax({
                                    type: 'PUT',
                                    url: '/admin/twilio-call-reviews/' + id,
                                    data: data,
                                    success: function (response) {
                                        select.attr('disabled', true)
                                        let td = comments.parent();
                                        td.empty()
                                        td.text(comments.val())
                                        saveBtn.remove()
                                    },
                                    error: function (xhr) {
                                        console.log(xhr.responseText);
                                    }
                                });
                            })
                        });

                        function appendTable(userId) {
                            if (userId) {
                                userId = parseInt(userId)
                                if (Number.isInteger(userId)) {
                                    $(".appendlead").empty();
                                    var settings = {
                                        "url": "/admin/twilio-call-reviews/" + userId,
                                        "method": "GET",
                                        "timeout": 0,
                                        "headers": {
                                            "Cookie": "XSRF-TOKEN=eyJpdiI6InlVd2VjR3MvVkpWU3hUY2FmRlpXSUE9PSIsInZhbHVlIjoiWTE5UzZXV25xNXJGRW9NZDFhRWkzYjlVcmg1T0lFcXBFaStRQzI5ZVlIU0h4YnZkYWZqdmlEN09yQlJBL2xtL0ZoT0dVOVZaU3VNNDRLRHhUaHN3cmwzcGZWQTlZY3RzNlBMUE5ZaWl1K3NWQWJ3cjdFRWhyeUUrYXMzVFRCY3kiLCJtYWMiOiJiMDYwN2Y0YTQ4ZDk3ZmJiYzZjOTc0YWQzYWE0MDI4Mzk2YjljNDAyMjY2ZWFiNjA4ODc5Yzk3YTBmY2I0M2M0IiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6InZ3TWY2Z0JhK1RyZTVpNzFLcWh5S0E9PSIsInZhbHVlIjoidlpoL1VKQmZyUmhpZDJVZ0x4eFo3d25ISUhyN1ZaanA3TUpzU2ErNndjYUIvNDJQemRlaThCYjBaVGljSU9Vdy92by9pWGVxSmF4NVkxb1hGbkY1UVdVcTdac1pCNk41NHdCNUdqdTh3K29pOFZFczByMnVYWWhVWnJaR05MMjQiLCJtYWMiOiJiOWVlNzg2NDZmMWVkYjlhZjgxZjZkNzFiZDk0YjNiNTk0YThmOWQyNDVlMmFiNTZlNjkyMGEyOGRiM2ZkMWJjIiwidGFnIjoiIn0%3D"
                                        },
                                    };
                                    $("#loader").show();
                                    $.ajax(settings).done(function (response) {
                                        $(".appendlead").html(response);
                                        $("#loader").hide();
                                    });
                                }
                            }
                        }

                    </script>

    @stop
