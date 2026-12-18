@extends('voyager::master')
@php  $customerset=App\Models\PaymentTransaction::first(); @endphp
@can('read',$customerset)


@section('page_header')

    <h1 class="page-title">
        <i class=""></i> {{ __('voyager::generic.viewing') }}

        <a href="{{url('admin/payment-transactions/')}}" class="btn btn-warning customBtn">
            <span class="voyager-list"></span>&nbsp;
            {{ __('voyager::generic.return_to_list') }}
        </a>

    </h1>
    <style>
        .row>[class*=col-] {
            margin-bottom: 0px;
        }
        .front_img{
            width:200px;
            height:200px;
            background-size: cover;
            background-position: center;

        }
        .back_img{
            width:200px;
            height:200px;
            background-position: center;
            background-size: cover;

        }.pointer {cursor: pointer;}
        .form-control {
            color: #000000;
        }
    </style>

@stop

@section('content')
    <div class="page-content read container-fluid">
        <div class="row">
            <div class="col-md-12">
{{--@dd($transaction)--}}
                <div class="panel panel-bordered" style="padding-bottom:5px;">
                    <!-- form start -->
              <!-- panel-body -->
                    <hr style="margin:0;">
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title"> Refrence Number</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        <p>{{@$transaction->reference_number}}</p>
                    </div><!-- panel-body -->
                    <hr style="margin:0;">
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">Customer Name</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        <p>{{@$transaction->customer->company_name}}</p>
                    </div><!-- panel-body -->

                    <hr style="margin:0;">
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">  Account Holder Name</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        <p>{{@$transaction->account->account_holder}}</p>
                    </div><!-- panel-body -->
                    <hr style="margin:0;">
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title"> Transaction Type</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        <p>{{@$transaction->transaction_type}}</p>
                    </div><!-- panel-body -->
                    <hr style="margin:0;">
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">Amount</h3>
                    </div>
                    <div class="panel-body" style="padding-top:0;">
                        <p>{{@$transaction->amount}} {{@$transaction->customer->currency->currency}}</p>
                    </div>
                    <hr style="margin:0;">
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">Date</h3>
                    </div>
                    <div class="panel-body" style="padding-top:0;">
                        <p>{{@$transaction->created_at}}</p>
                    </div>
                    <hr style="margin:0;">
                    @if(@$transaction->invoice !=null)
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">Invoice Number</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        <p> {{@$transaction->invoice->inv_ref}} !! Total Amount  {{@$transaction->invoice->total}}$</p>
                    </div><!-- panel-body -->
                    @endif
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">Image</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        <img class="img-responsive"
                             src="{{$transaction->proof}}">
                    </div>
                </div>
            </div>
        </div>
    </div>



{{-- Single delete modal --}}
@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')



@stop
