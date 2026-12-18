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
{{--    @dd($baseprice)--}}
    <div class="page-content read container-fluid">
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered" style="padding-bottom:5px;">
                    <!-- form start -->
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">Range</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        {{$baseprice->start}}KG to {{$baseprice->end}}KG
                    </div><!-- panel-body -->
                    <hr style="margin:0;">
                    <div class="panel-heading" style="border-bottom:0;">
                        <h3 class="panel-title">Type</h3>
                    </div>

                    <div class="panel-body" style="padding-top:0;">
                        {{@$baseprice->fileType->name}}                    </div><!-- panel-body -->
                    <hr style="margin:0;">

                    <table id="example" class="table table-hover"  >
                        <thead>
                        <tr>
                            <th>
                                Name
                            </th>
                            <th>
                                Price
                            </th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $x=0;
                        ?>
                        @if(count($baseprice->basePrice)>0)
                            @foreach($baseprice->basePrice as $dt)
                                {{--{{dd($user)}}--}}
                                <tr id="myTable">
                                    <td>
                                        {{$dt->base_price_name}}
                                    </td>
                                    <td>
                                            <?php
                                            $x=$x+$dt->price;
                                            ?>
                                        {{@$dt->price}}
                                    </td>
                                </tr>
                            @endforeach
                            <tr id="myTable">
                                <td style="font-weight: 800">
                                    Total
                                </td>
                                <td style="font-weight: 800">
                                    {{@$x}}
                                </td>
                            </tr>
                        @endif
                        </tbody>
                    </table>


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
