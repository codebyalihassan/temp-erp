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
            Edit Dieline
        </p>

    @stop
    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <form action="{{url("admin/pdfs/{$pdf->serial}")}}" method="POST" enctype="multipart/form-data">
                            {{ csrf_field() }}
                            {{method_field('PUT')}}
                            <div class="panel-body">
                                @if((Auth::user()->hasRole('Designer')  || Auth::user()->hasRole('admin') ) && $pdf->status != 1 )
                                    <div class="col-md-6 fire   " id="fire" style="height: 10px;" data-dir="dieline">
                                        <label class="font-weight-bold col-md-5">File: </label>
                                        <div class="progress  col-md-6 prog_set" id="">
                                            <progress style="width: 100%; margin-top: 0px;" value="0" max="100" id="progressBar"></progress>
                                        </div>
                                        <input id="po_attachment" type="file" max="1"
                                               class="form-control firebase-upload-file" accept="application/pdf" name="" required>
                                        <!-- Paste input field (like WhatsApp) -->
                                        <input type="text" class="form-control file-text-input"
                                            placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                            autocomplete="off">
                                        <input type="hidden" name="file" id="upic0" class="image-url-input">
                                        <input type="hidden" name="type" value="2">
                                    </div>
                                @endif
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Customer Name:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" required name="customer_id" @if(Auth::user()->hasRole('Designer')) readonly @endif>
                                            <option value="">Select Customer</option>

                                            @foreach($customers as $user)
                                                <option value="{{$user->id}}" @if($pdf->customer_id == $user->id) selected @endif>{{$user->company_name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Job Name:<span class="color">*</span></label>
                                        <input type="text" class="form-control" value="{{$pdf->name}}" required name="name"
                                               @if(Auth::user()->hasRole('Designer')) readonly @endif>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">CAD #:<span
                                                class="color">*</span></label>
                                        <input type="text" class="form-control" required value="{{$pdf->size}}" name="size"
                                               @if(Auth::user()->hasRole('Designer')) readonly @endif>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Style:<span
                                                class="color">*</span></label>
                                        <input type="text" class="form-control" required value="{{$pdf->style}}" name="style"
                                               @if(Auth::user()->hasRole('Designer')) readonly @endif>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Design Attributes:<span
                                                class="color">*</span></label>
                                        <textarea rows="5" name="design_attribute" class="form-control" @if(Auth::user()->hasRole('Designer')) readonly @endif>
                                            {!! $pdf->design_attribute !!}
                                 </textarea>
                                    </div>
                                </div>
                                @if(Auth::user()->hasRole('Designer'))
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Design Attributes:<span
                                                    class="color">*</span></label>
                                            <textarea rows="5" name="design_attribute" class="form-control" readonly>
                                                {{$pdf->design_attribute}}
                                 </textarea>
                                        </div>
                                    </div>

                                @endif
                            </div>
                            <div class="panel-footer">
                                <button type="submit"
                                        class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                            </div>
                        </form>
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
