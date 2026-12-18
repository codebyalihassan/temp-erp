@extends('voyager::master')
@php  $customerset=App\CustomerProduct::first(); @endphp
@can('edit',$customerset)
@section('css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .color{
            color: red;
        }.row>[class*=col-] {
             margin-bottom: 5px;
         }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
       Edit Customer Product
    </p>
    <a href="{{url('admin/us-customers')}}" class="btn btn-success">Return Back</a>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form role="form" class="form-edit-add" action="{{url('admin/customer-products/'.$cus_product->id)}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        {{method_field('PUT')}}
                        <div class="panel-body">
                        {{--<div class="alert alert-danger">--}}
                        {{--<ul>--}}
                        {{--<li></li>--}}
                        {{--</ul>--}}
                        {{--</div>--}}
                        <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Customer Product</legend>
                            {{--<div class="row">--}}
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Customer Name:<span class="color">*</span></label>
                                    <select class="form-control select2" required name="cus_id" >
                                        <option readonly value="">Select One</option>
                                        @foreach($customer as $cur)
                                            <option value="{{$cur->id}}" @if($cur->id==$cus_product->customer_id) selected @endif>{{$cur->company_name}}   </option>
                                        @endforeach
                                    </select>                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Product Name:<span class="color">*</span></label>
                                   <input type="text" value="{{$cus_product->product}}" name="product" class="form-control">
                                                     </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Stain:<span class="color">*</span></label>
                                    <input type="text" value="{{$cus_product->c1}}" name="c1" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Flavour:<span class="color">*</span></label>
                                    <input type="text" value="{{$cus_product->c2}}" name="c2" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Type:<span class="color">*</span></label>
                                    <input type="text" value="{{$cus_product->c3}}" name="c3" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Image:<span class="color">*</span></label>
                                    <input type="file" value="{{$cus_product->image}}" name="image" class="form-control">
                                </div>
                            </div>


                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <hr>
                            </div>
                        </div>




                        </div><!-- panel-body -->



                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                        </div>
                    </form>

                    <iframe id="form_target" name="form_target" style="display:none"></iframe>
                    <form id="my_form" action="{{ route('voyager.upload') }}" target="form_target" method="post"
                          enctype="multipart/form-data" style="width:0;height:0;overflow:hidden">
                        <input name="image" id="upload_file" type="file"
                               onchange="$('#my_form').submit();this.value='';">
                        <input type="hidden" name="type_slug" id="type_slug" value="">
                        {{ csrf_field() }}
                    </form>

                </div>
            </div>
        </div>
    </div>

    <div class="modal fade modal-danger" id="confirm_delete_modal">
        <div class="modal-dialog">
            <div class="modal-content">

                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"
                            aria-hidden="true">&times;</button>
                    <h4 class="modal-title"><i class="voyager-warning"></i> {{ __('voyager::generic.are_you_sure') }}</h4>
                </div>

                <div class="modal-body">
                    <h4>{{ __('voyager::generic.are_you_sure_delete') }} '<span class="confirm_delete_name"></span>'</h4>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('voyager::generic.cancel') }}</button>
                    <button type="button" class="btn btn-danger" id="confirm_delete">{{ __('voyager::generic.delete_confirm') }}</button>
                </div>
            </div>
        </div>
    </div>
    <!-- End Delete File Modal -->
@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script>
        jQuery('form').submit(function(){
            $(this).find(':submit').attr( 'disabled','disabled' );
        });
    </script>

@stop
