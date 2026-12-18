@extends('voyager::master')

@php  $access = new App\ReferralCommissionLog(); @endphp
@can('browse',$access)

    @section('page_header')

        <style>
            .customTransactionLoader {
                width: 100%;
                display: flex;
                justify-content: center;
            }

            .spinner {
                width: 56px;
                height: 56px;
                border-radius: 50%;
                background: conic-gradient(#0000 10%, #22A7F0);
                -webkit-mask: radial-gradient(farthest-side, #0000 calc(100% - 9px), #000 0);
                animation: spinner-zp9dbg 1s infinite linear;
            }

            @keyframes spinner-zp9dbg {
                to {
                    transform: rotate(1turn);
                }
            }
        </style>
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Referral Commission Logs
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

                <div class="panel panel-bordered">
                    <div class="panel-body " style="padding-bottom: 0">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Referrals</label>
                                    <select class="referral-id select2">
                                        <option value="all">All</option>
                                        @foreach($referrals as $referral)
                                            <option value="{{$referral->id}}">{{$referral->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Referrals</label>
                                    <input class="form-control date-range" value="{{$date}}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="button" class="btn btn-success btn-block" id="exportCommissionCsv">
                                        <i class="voyager-download"></i> Export CSV
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body transactionBody ">
                                <div class="customTransactionLoader">
                                    <div class="spinner"></div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
    @section('javascript')

        <script>
            const referralId = document.querySelector('.referral-id')
            const dateRange = document.querySelector('.date-range')
            const transactionBody = document.querySelector('.transactionBody')
            const exportCsvUrl = @json(url('admin/referral-commission-logs/export/csv'))


            $(document).on("change input", ".referral-id, .date-range", function () {
                loadTransactionTable()
            })
            $(document).on('click', '#exportCommissionCsv', function () {
                const params = new URLSearchParams({
                    referral_id: referralId.value,
                    date_range: dateRange.value
                })
                window.location = exportCsvUrl + '?' + params.toString()
            })
            $(document).ready(function () {
                loadTransactionTable()
            })

            function loadTransactionTable() {
                const customTransactionLoader = transactionBody.querySelector('.customTransactionLoader')
                customTransactionLoader.style.display = 'flex'
                transactionBody.querySelector('table')?.remove()
                $.ajax({
                    type: "POST",
                    headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
                    url: "/admin/referral-commission-logs/data/filter",
                    data: {
                        referral_id: referralId.value,
                        date_range: dateRange.value
                    },
                    success: function (response) {
                        if (response.status === "success") {
                            transactionBody.innerHTML = response.html
                            const table = transactionBody.querySelector('table')
                            $(table).DataTable()
                            customTransactionLoader.remove()
                        } else {
                            toastr.error(response.message)
                        }
                    }
                })

            }


        </script>

    @endsection
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
