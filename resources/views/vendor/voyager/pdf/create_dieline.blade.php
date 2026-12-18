@extends('voyager::master')
@php  $customerset=new App\Pdf(); @endphp
@can('add',$customerset)
    @section('css')
        <style>
            .color {
                color: red;
            }
        </style>
    @stop
    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add Dieline
        </p>
    @stop
    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <form action="{{url('admin/pdfs')}}" method="POST" enctype="multipart/form-data">

                            {{ csrf_field() }}
                            <div class="panel-body">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Customer Name:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" name="customer_id" required>
                                            <option value="">Select Customer</option>
                                            @foreach($customers as $user)
                                                <option value="{{$user->id}}">{{$user->company_name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">job Name:<span class="color">*</span></label>
                                        <input type="text" class="form-control" required name="name">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">CAD #:</label>
                                        <input type="text" class="form-control" name="size">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Type:<span
                                                class="color">*</span></label>
                                        <input type="text" class="form-control" required name="style">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name"> Design Type:<span
                                                class="color">*</span></label>
                                        <select  class="form-control select2 " name="design_type" required>
                                            <option selected value="Dieline">Dieline</option>

                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6 ">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Designer:<span class="color">*</span></label>
                                        <select required class="form-control select2" name="designer_name2">
                                            <option value="">Please Select</option>
                                            @foreach($dieLineUsers as $user)
                                                <option value="{{$user->id}}">{{$user->name}}</option>
                                            @endforeach

                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Design Attributes:<span
                                                class="color">*</span></label>
                                        <textarea rows="5" name="design_attribute" class="form-control">
                                 </textarea>
                                    </div>
                                </div>


                                {{--</div>--}}


                            </div><!-- panel-body -->

                            <div class="panel-footer">
                                <button type="submit" name="status" value="save" class="btn btn-primary save">
                                    {{ __('voyager::generic.save') }}
                                </button>

                            </div>

                        </form>

                        {{--<iframe id="form_target" name="form_target" style="display:none"></iframe>--}}
                        {{--<form id="my_form" action="{{ route('voyager.upload') }}" target="form_target" method="post"--}}
                        {{--enctype="multipart/form-data" style="width:0;height:0;overflow:hidden">--}}
                        {{--<input name="image" id="upload_file" type="file"--}}
                        {{--onchange="$('#my_form').submit();this.value='';">--}}
                        {{--<input type="hidden" name="type_slug" id="type_slug" value="">--}}
                        {{--{{ csrf_field() }}--}}
                        {{--</form>--}}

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
        $('.design_type').on('change', function () {
            var selection = $(this).find('option:selected');

            var x = $(this).val();
            if (x == "Design") {
                $(".talha").css("display", "none");
                $(".talha").attr("disable", true);
                $(".all").css("display", "block");
                $(".all").attr("disable", false);

            } else {
                console.log("hide");
                $(".all").css("display", "none");
                $(".talha").css("display", "block");
                $(".all").attr("disable", true);
                $(".talha").attr("disable", false);


            }
        });

    </script>

@stop
