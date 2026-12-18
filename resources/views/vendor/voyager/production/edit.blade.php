@extends('voyager::master')
@php  $customerset=new App\Production(); @endphp
@can('add',$customerset)
    @section('css')
        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
        <style>
            .color {
                color: red;
            }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            @if($pdf->change_artwork_status==0)
          Create Request
            @elseif($pdf->change_artwork_status==2)
                Artwork Upload
            @endif
        </p>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-3">
                </div>

                <div class="col-md-6">
                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form action="{{url("admin/productions/{$pdf->serial}")}}" method="POST" enctype="multipart/form-data">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
                            {{method_field('PUT')}}

                            <div class="panel-body">
                                @if($pdf->change_artwork_status==0)
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Remarks:<span class="color">*</span></label>
                                            <input type="text" class="form-control"  required name="remarks">
                                        </div>
                                    </div>
                                @elseif($pdf->change_artwork_status==2)
                                    <div class="col-md-12 fire" id="fire" data-dir="productions">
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
                                {{--</div>--}}

                            </div>
                             <center>
                            <div class="panel-footer">
                                <button type="submit"
                                        class="btn btn-primary save">Submit</button>
                            </div>
                                </center>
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
