@extends('voyager::master')
@php  $customerset=App\Models\UsCustomerOrderImg::first(); @endphp
@can('read',$customerset)


@section('page_header')

    <h1 class="page-title">
        <i class=""></i> {{ __('voyager::generic.viewing') }}

        <a href="{{url('admin/us-customer-order-img/')}}" class="btn btn-warning customBtn">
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

                <div class="panel panel-bordered" style="padding-bottom:5px;">
                    <!-- form start -->
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">Image</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        <img class="img-responsive"
                             src="{{asset('storage/'.$us->name)}}">
                    </div><!-- panel-body -->
                    <hr style="margin:0;">
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">Img Name</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        <p>{{$us->img_name}}</p>
                    </div><!-- panel-body -->
                    <hr style="margin:0;">
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">No Of Dimensions</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        <p>{{$us->dimension}}</p>
                    </div><!-- panel-body -->

                    <hr style="margin:0;">
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">Pasting</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        <p>{{$us->pasting}}</p>
                    </div><!-- panel-body -->
                    <hr style="margin:0;">
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">File Type</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        <p>{{$us->filetype->name}}</p>




                    </div><!-- panel-body -->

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
