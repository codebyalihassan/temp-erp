@extends('voyager::master')
@php  $customerset=App\Models\UsExhibitionLead::first(); @endphp
@can('read',$customerset)


@section('page_header')

    <h1 class="page-title">
        <i class=""></i> {{ __('voyager::generic.viewing') }}

        <a href="{{url('admin/us-exhibition-leads/'.$lead->exhibition_id)}}" class="btn btn-warning customBtn">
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
                <div class="panel panel-bordered" style="padding-bottom:0px;">
                    <!-- form start -->
                    <form action="{{url('admin/us-exhibition-leads/'.$lead->id.'/comment')}}" method="POST" enctype="multipart/form-data">
                        {{ csrf_field() }}
                    <div class="panel-body" style="padding-top:0;">
                        <legend>Exhibition Lead Data</legend>
                        <div class="row">
                            <div class="col-md-6">
                               @if($lead->front_picture && $lead->base64 == 'no')
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Front Picture:</label>
                                        <div >
                                        <img id="myImage" class="lightense" width="50%" height="200px" src="{{asset('images/front_picture/'.$lead->front_picture)}}">
                                        </div>
                                    </div>

                               @elseif($lead->front_picture && $lead->base64 == 'yes')
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Front Picture:</label>
                                        <div >
                                        <img id="myImage" class="lightense" width="50%" height="200px" src="{{$lead->front_picture}}">
                                        </div>
                                    </div>

                               @else
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Front Picture:</label>
                                        <h4>No Attachment Found</h4>
                                    </div>

                               @endif
                            </div>
                            <div class="col-md-6">
                                @if($lead->back_picture && $lead->base64 == 'no')
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Back Picture:</label>
                                        <div >
                                        <img id="myImage" class="lightense" width="50%" height="200px" src="{{asset('images/back_picture/'.$lead->back_picture)}}">
                                        </div>
                                    </div>

                                @elseif($lead->back_picture && $lead->base64 == 'yes')
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Back Picture:</label>
                                        <div >
                                        <img id="myImage" class="lightense" width="50%" height="200px" src="{{$lead->back_picture}}">
                                        </div>
                                    </div>

                                @else
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Back Picture:</label>
                                        <h4>No Attachment Found</h4>
                                    </div>

                                @endif
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Company Name:</label>
                                    <input type="text" required readonly class="form-control" value="{{$lead->company_name}}" name="company_name" placeholder="Enter Company Name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Contact Person Name:</label>
                                    <input type="text" required readonly class="form-control" value="{{$lead->contact_person_name}}" name="contact_person_name" placeholder="Contact Person Name">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Office Number:<a href="{{"tel:".$lead->office_number}}">Call now</a></label>
                                    <div class="input-group" >
                                        <span class="input-group-addon pointer" id="copyButton"><i class="fas fa-copy"></i></span>
                                        <input  type="text" id="copyTarget" class="form-control" readonly value="{{$lead->office_number}}" name="office_number" placeholder="Enter Office No">
                                    </div>
{{--                                    <input type="text" required class="form-control" value="{{$lead->office_number}}" name="office_number" placeholder="Enter Office No">--}}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Mobile Number:</label><a href="{{"tel:".$lead->mobile_number}}">Call now</a>
                                    <div class="input-group" >
                                        <span class="input-group-addon pointer" id="mobileButton"><i class="fas fa-copy"></i></span>
                                        <input type="text" id="mobileTarget"  class="form-control" readonly value="{{$lead->mobile_number}}" name="mobile_number" placeholder="Enter Mobile No">
                                    </div>

                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Email:</label>
                                    <div class="input-group" >
                                        <span class="input-group-addon pointer" id="emailButton"><i class="fas fa-copy"></i></span>
                                        <input type="text"  id="emailTarget" readonly class="form-control" value="{{$lead->email}}" name="email" placeholder="Enter Email">
                                    </div>

                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Website:</label>
                                    @if($lead->website)
                                    <a href="{{'//'.$lead->website}}" target="_blank">
                                    <input type="text" readonly class="form-control pointer" value="{{$lead->website}}" name="website" placeholder="Enter Website">
                                    </a>
                                    @else
                                        <input type="text" readonly class="form-control pointer" value="{{$lead->website}}" name="website" placeholder="Enter Website">
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Address:</label>
                                    <input type="text" readonly class="form-control" value="{{$lead->address}}" name="address" placeholder="Enter Address">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">City:</label>
                                    <input type="text" readonly class="form-control" value="{{$lead->city}}" name="city" placeholder="Enter City">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">ZipCode:</label>
                                    <input type="text" readonly class="form-control" value="{{$lead->zipcode}}" name="zipcode" placeholder="Enter Zipcode">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">State:</label>
                                    <input type="text" readonly class="form-control" value="{{$lead->state}}" name="state" placeholder="Enter State Name">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Interested In:</label>
                                    <div>
                                        @php
                                            $arr=json_decode($lead->interested_in);
                                            $comments=json_decode($lead->comments);
                                            if ($arr == null){
                                                $arr=[];

                                            }
                                            if ($comments == null){
                                                $comments=[];

                                            }
                                        @endphp
                                        <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" @if (in_array("mylar_bag", $arr)) checked @endif value="mylar_bag">Mylar Bag</label>
                                        <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" @if (in_array("labels", $arr)) checked @endif value="labels">Labels</label>
                                        <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" @if (in_array("display_box", $arr)) checked @endif value="display_box">Display Box</label>
                                        <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" @if (in_array("unit_box", $arr)) checked @endif value="unit_box">Unit Box</label>
                                        <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" @if (in_array("artwork_design", $arr)) checked @endif value="artwork_design">Artwork Design</label>
                                        <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" @if (in_array("others", $arr)) checked @endif value="others">Other</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Priority:</label>
                                    <div>
                                        <label class="radio-inline"><input type="radio" name="priority" @if($lead->priority == 'very_interested') checked @endif value="very_interested"><b>Very Interested</b></label>
                                        <label class="radio-inline"><input type="radio" name="priority" @if($lead->priority == 'moderate') checked @endif value="moderate"><b>Moderate</b></label>
                                        <label class="radio-inline"><input type="radio" name="priority" @if($lead->priority == 'rare') checked @endif value="rare"><b>Rare</b></label>
                                    </div>
                                </div>
                            </div>

                        </div>
                        <div class="row">

                            <div class="col-md-12">

                                <legend>Comments</legend>


                                    <div class="row">
                                        <div class="col-md-6">
                                            <table class="table table-striped table-bordered" id="myTableComment">
                                                <thead>
                                                <tr>
                                                    <th>Add Comments</th>
                                                    <th>Action</th>
                                                </tr>
                                                </thead>
                                                <tbody id="acc_table_comment">

                                                        @foreach(@$comments as $comment)
                                                            <tr>
                                                                <td>
                                                                <textarea type="text" rows="4" id="terms" class="form-control"
                                                                          name="comments[]" autocomplete="off"
                                                                          placeholder="Enter Comments">{{@$comment}}</textarea>
                                                                </td>
                                                                <td>

                                                                </td>
                                                            </tr>
                                                        @endforeach

                                                        <tr>
                                                            <td>
                                                                <textarea type="text" rows="4" id="terms"  class="form-control"
                                                                       name="comments[]" autocomplete="off"
                                                                          placeholder="Enter Comments"></textarea>
                                                            </td>
                                                            <td>
{{--                                                                @if(count($comments) > 0)--}}
{{--                                                                    <button type="button" value="1"--}}
{{--                                                                      class="btn btn-danger pull-right btnDeleteComment"><i class="voyager-trash"></i></button>--}}
{{--                                                                @else--}}
                                                                <button type="button" id="add_comment" value="1"
                                                                        class="btn btn-success pull-right"><i
                                                                            class="voyager-plus"></i></button>
{{--                                                                @endif--}}
                                                            </td>
                                                        </tr>




                                                </tbody>
                                            </table>
                                        </div>
                                    </div>





                            </div>

                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <input type="submit" value="save and close" class="btn btn-info ">
                            </div>
                        </div>
                    </div><!-- panel-body -->
                    </form>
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

    <script>
        // $(document).ready(function () {
        //     $('.side-body').multilingual();
        // });
        window.addEventListener('load', function () {
            var el = document.querySelectorAll('img.lightense');
            Lightense(el);
            // $(document).find('.lightense-backdrop').remove()

        }, false);

        $("#add_comment").click(function(){

            var btn_val=  parseInt($('#add_comment').val());
            // alert(btn_val)

            // alert('a')
            $("#acc_table_comment").append("  <tr>\n" +
                "                                                            <td>\n" +
                "                                                                <textarea type=\"text\" rows=\"4\" id=\"terms\" class=\"form-control\" name=\"comments[]\" autocomplete=\"off\" placeholder=\"Enter Comments\"></textarea>\n" +
                "                                                            </td>\n" +
                "                                                            <td>\n" +
                "                                                                <button type=\"button\" value=\"1\" class=\"btn btn-danger pull-right btnDeleteComment\"><i class=\"voyager-trash\"></i></button>\n" +
                "                                                            </td>\n" +
                "                                                        </tr>");
            var selectorParant = $('select').select2();
            $('.acc_table_comment').append(selectorParant);
        });

        $("#myTableComment").on('click', '.btnDeleteComment', function () {

            $(this).closest('tr').remove();

        });
        document.getElementById("copyButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("copyTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });
        document.getElementById("mobileButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("mobileTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });
        document.getElementById("emailButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("emailTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });

        function copyToClipboard(elem) {
            // create hidden text element, if it doesn't already exist
            var targetId = "_hiddenCopyText_";
            var isInput = elem.tagName === "INPUT" || elem.tagName === "TEXTAREA";
            var origSelectionStart, origSelectionEnd;
            if (isInput) {
                // can just use the original source element for the selection and copy
                target = elem;
                origSelectionStart = elem.selectionStart;
                origSelectionEnd = elem.selectionEnd;
            } else {
                // must use a temporary form element for the selection and copy
                target = document.getElementById(targetId);
                if (!target) {
                    var target = document.createElement("textarea");
                    target.style.position = "absolute";
                    target.style.left = "-9999px";
                    target.style.top = "0";
                    target.id = targetId;
                    document.body.appendChild(target);
                }
                target.textContent = elem.textContent;
            }
            // select the content
            var currentFocus = document.activeElement;
            target.focus();
            target.setSelectionRange(0, target.value.length);

            // copy the selection
            var succeed;
            try {
                succeed = document.execCommand("copy");
            } catch(e) {
                succeed = false;
            }
            // restore original focus
            if (currentFocus && typeof currentFocus.focus === "function") {
                currentFocus.focus();
            }

            if (isInput) {
                // restore prior selection
                elem.setSelectionRange(origSelectionStart, origSelectionEnd);
            } else {
                // clear temporary content
                target.textContent = "";
            }
            return succeed;
        }

        $('#myImage').on('click',function(){

            setTimeout(function(){
                console.log($(document).find('.lightense-wrap').length)
                $(document).find('.lightense-wrap div').empty()
                $(document).find('.lightense-wrap')
            }, 500);
        })
        $('#myImage').on('mouseleave',function(){
            $(this).closest('.lightense-wrap').find('div').hide()
        })
        $('#myImage').on('mouseenter',function(){
            $(this).closest('.lightense-wrap').find('div').css('display','block')
        })
    </script>


    <script>
        // var deleteFormAction;
        // $('.delete').on('click', function (e) {
        //     var form = $('#delete_form')[0];
        //
        //     if (!deleteFormAction) {
        //         // Save form action initial value
        //         deleteFormAction = form.action;
        //     }
        //
        //     form.action = deleteFormAction.match(/\/[0-9]+$/)
        //         ? deleteFormAction.replace(/([0-9]+$)/, $(this).data('id'))
        //         : deleteFormAction + '/' + $(this).data('id');
        //
        //     $('#delete_modal').modal('show');
        // });

    </script>
@stop
