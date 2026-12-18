@extends('voyager::master')
@php  $customerset=App\Models\WhatsappGroup::first(); @endphp
@can('add',$customerset)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .color{
            color: red;
        }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Add New WhatsApp Group
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-2">

            </div>
            <div class="col-md-8">

                <div class="panel panel-bordered">
                    <!-- form start -->

                        <div class="panel-body">
                        {{--<div class="alert alert-danger">--}}
                        {{--<ul>--}}
                        {{--<li></li>--}}
                        {{--</ul>--}}
                        {{--</div>--}}
                        <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Group Info</legend>
                            {{--<div class="row">--}}

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Display Name:<span class="color">*</span></label>
                                    <input type="text" disabled required class="form-control" name="display_name" value="{{$group->display_name}}" placeholder="Enter Group Name">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Group Name:<span class="color">*</span></label>
                                    <input type="text" disabled required class="form-control" name="name" value="{{$group->name}}" placeholder="Enter Group Name">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Description<span class="color">*</span></label>
                                    <input type="text" disabled required class="form-control" name="description" value="{{$group->description}}" placeholder="Enter Description">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">STATUS<span class="color">*</span></label>
                                    @if($group->is_active == 1)
                                        <h4>Active</h4>
                                    @else
                                        <h4>InActive</h4>
                                    @endif

                                </div>
                            </div>

                            <table class="table table-striped" id="myTable">
                                <thead>

                                <tr>
                                    <th style="width: 450px;">Contacts</th>
                                    <th>Number</th>
                                    <th>Approval</th>
                                </tr>

                                </thead>
                                <tbody id="acc_table">

                                @foreach($group->groupDetails as $detail)
                                    <tr>

                                        <td>
                                            <div class="form-group" >

                                                <select disabled class="form-control select2 board" required name="contact_id[]">
                                                    <option readonly value="">Select One</option>
                                                    @foreach($whatsapp as $number)

                                                        <option @if($detail->contact_id == $number->id) selected @endif value="{{$number->id}}">{{$number->name}}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                        </td>

                                        <td>

                                           <input type="text" class="form-control" readonly value="{{($detail->number->mobile_no)}}">
                                        </td>

                                        <td>
                                            @if($detail->approval_right == 1)
                                                <h5 class="text-success">Yes</h5>
                                            @else
                                                <h5 class="text-danger">No</h5>
                                            @endif

                                            {{--                                        <button type="button" id="btn1" value="1" class="btn btn-success pull-right ">Add Contact</button>--}}
                                        </td>


                                    </tr>@endforeach

                                {{--                                <tr>--}}

                                {{--                                    <td>--}}
                                {{--                                        <div class="form-group" >--}}

                                {{--                                            <select class="form-control select2 board" required name="contact_id[]">--}}
                                {{--                                                <option readonly value="">Select One</option>--}}
                                {{--                                                @foreach($whatsapp as $number)--}}
                                {{--                                                    <option value="{{$number->id}}">{{$number->contact_name}}</option>--}}
                                {{--                                                @endforeach--}}
                                {{--                                            </select>--}}
                                {{--                                        </div>--}}

                                {{--                                    </td>--}}

                                {{--                                    <td>--}}
                                {{--                                        <input type="checkbox" name="approval_right[]" >--}}
                                {{--                                    </td>--}}

                                {{--                                    <td>--}}
                                {{--                                        <button type="button" id="" value="1" class="btn btn-danger  btnDelete"><i class="voyager-trash"></i> </button>--}}
                                {{--                                    </td>--}}


                                {{--                                </tr>--}}







                                </tbody>
                            </table>

                            {{--</div>--}}


                        </div><!-- panel-body -->

{{--                        <div class="panel-footer">--}}
{{--                            <button type="submit" class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>--}}
{{--                        </div>--}}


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

    {{--<div class="modal fade modal-danger" id="confirm_delete_modal">--}}
    {{--<div class="modal-dialog">--}}
    {{--<div class="modal-content">--}}

    {{--<div class="modal-header">--}}
    {{--<button type="button" class="close" data-dismiss="modal"--}}
    {{--aria-hidden="true">&times;</button>--}}
    {{--<h4 class="modal-title"><i class="voyager-warning"></i> {{ __('voyager::generic.are_you_sure') }}</h4>--}}
    {{--</div>--}}

    {{--<div class="modal-body">--}}
    {{--<h4>{{ __('voyager::generic.are_you_sure_delete') }} '<span class="confirm_delete_name"></span>'</h4>--}}
    {{--</div>--}}

    {{--<div class="modal-footer">--}}
    {{--<button type="button" class="btn btn-default" data-dismiss="modal">{{ __('voyager::generic.cancel') }}</button>--}}
    {{--<button type="button" class="btn btn-danger" id="confirm_delete">{{ __('voyager::generic.delete_confirm') }}</button>--}}
    {{--</div>--}}
    {{--</div>--}}
    {{--</div>--}}
    {{--</div>--}}
    <!-- End Delete File Modal -->
@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')

    <script>



        $("form").submit(function () {

            var this_master = $(this);

            this_master.find('input[type="checkbox"]').each( function () {
                var checkbox_this = $(this);


                if(checkbox_this.is(":checked") == true) {
                    checkbox_this.attr('value','1');
                } else {
                    checkbox_this.prop('checked',true);
                    //DONT' ITS JUST CHECK THE CHECKBOX TO SUBMIT FORM DATA
                    checkbox_this.attr('value','0');
                }
            });
        });


        $("#myTable").on('click', '.btnDelete', function () {

            $(this).closest('tr').remove();


            // $('.btnDelete').click(function() {
            //     $(this).parent('div').remove();
        });

        $("#btn1").click(function(){

            var btn_val=  parseInt($('#btn1').val());
            // alert(btn_val)

            // alert('a')
            $("#acc_table").append("<tr>\n" +
                "\n" +
                "                                            <td>\n" +
                "                                                        <div class=\"form-group\" >\n" +
                "\n" +
                "                                                            <select class=\"form-control select2 board\" required name=\"contact_id[]\">\n" +
                "                                                                <option readonly value=\"\">Select One</option>\n" +
                "                                                                @foreach($whatsapp as $number)\n" +
                "                                                                    <option value=\"{{$number->id}}\">{{$number->name}}</option>\n" +
                "                                                                @endforeach\n" +
                "                                                            </select>\n" +
                "                                                        </div>\n" +
                "\n" +
                "                                               </td>\n" +
                "\n" +
                "                                            <td>\n" +
                "                                                <input type=\"checkbox\" name=\"approval_right[]\" >\n" +
                "                                            </td>\n" +
                "\n" +
                "                                            <td>\n" +
                "                                                <button type=\"button\" id=\"\" value=\"1\" class=\"btn btn-danger  btnDelete\"><i class=\"voyager-trash\"></i> </button> \n" +
                "                                            </td>\n" +
                "\n" +
                "\n" +
                "                                        </tr>");
            var selectorParant = $('select').select2();
            $('.acc_table').append(selectorParant);
        });
    </script>


@stop
