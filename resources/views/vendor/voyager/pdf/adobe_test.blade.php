@extends('voyager::master')
@php  $customerset=new App\Pdf(); @endphp
@can('add',$customerset)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .color{
            color: red;
        }
    </style>
    <script src="https://documentservices.adobe.com/view-sdk/viewer.js"></script>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Add Pdf
    </p>

@stop

@section('content')
    <div style="height: 100% !important;">
        <div id="adobe-dc-view"></div>
    </div>

    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <!-- form start -->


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

    <script src="https://documentservices.adobe.com/view-sdk/viewer.js"></script>
    <script type="text/javascript">
        document.addEventListener("adobe_dc_view_sdk.ready", function(){
            var adobeDCView = new AdobeDC.View({clientId: "9332731e30b04603bd003ec39e1c5db6", divId: "adobe-dc-view"});
            adobeDCView.previewFile({
                content:{location: {url: "https://erp.print247.us/storage/test_pdf/test.pdf"}},
                metaData:{fileName: "Bodea Brochure.pdf"}
            }, { embedMode: "FULL_WINDOW", defaultViewMode: "FIT_PAGE", showAnnotationTools: true, showDownloadPDF: true });
        });
    </script>


@stop
