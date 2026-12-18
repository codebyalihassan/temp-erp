@extends('voyager::master')

@php  $access = new App\Referral(); $permission = @$referral ? 'edit' : 'add'; $editUrl = @$referral ? "/$referral->id" : ""; @endphp
@can($permission,$access)

    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Referrals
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
                    <div class="col-md-12">
                        <div class="panel panel-bordered">

                                <form action="{{url("admin/referrals").$editUrl}}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    @if(@$referral)
                                        @method("PUT")
                                    @endif
                                    <div class="panel-body">
                                        @include("vendor.voyager.referrals.fields")
                            </div>
                                    <div class="panel-footer">
                                        <button type="submit" class="btn btn-primary save">Save</button>
                                    </div>
                                </form>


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


            $(document).on("change input", ".referral-id, .date-range", function () {
                loadTransactionTable()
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
                    url: "/admin/referral-payouts/data/filter",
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
