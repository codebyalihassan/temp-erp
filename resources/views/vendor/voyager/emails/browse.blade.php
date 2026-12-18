@extends('voyager::master')
@php  $landing=new App\Email(); @endphp
@can('browse',$landing)
    @section('page_header')
        <link rel="stylesheet" href="{{asset('email/style.css')}}">

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>Emails
                    </p>
                </div>
                <div class="col-md-6" style="margin-bottom: 0px">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
                            </button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <div class="compose-header">
                                <div class="compose-button">
                                    <button class="compose" data-toggle="modal" data-target="#composeModal">
                                        Compose +
                                    </button>
                                </div>
                                <div class="header-btn">
                                    <div class="refresh">
                                        <i class="voyager-refresh"></i>
                                        <button class="button" id="refresh">Refresh</button>
                                    </div>
                                    <div>
                                        <button class="deletes" id="delete">Delete</button>

                                    </div>
                                    <div>
                                        <button class="restore" class="hide" id="restore">Restore</button>
                                    </div>
                                </div>
                            </div>
                            <div class="body-tabs">
                                <div class="side-menu-tabs">
                                    @foreach($folders as $key => $val)
                                        <div class="side-menu-single-tab @if($key == 'inbox') active @endif"
                                             style="display:flex; align-items:center">
                                            <i style="font-size:18px;" class="{{$val['icon']}}"></i>
                                            <button id="folder-{{$key}}" class="folder" data-count="{{$val['count']}}"
                                                    data-name="{{$key}}">{{ucfirst($key)}}
                                                ({{$val['count']}})
                                            </button>

                                        </div>
                                    @endforeach
                                </div>
                                <div id="email-listing-tab"></div>
                                <div id="email-view-tab"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="composeModal" role="dialog">
            <div class="modal-dialog modal-lg">

                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header" style="background-color:#22a7f0;color:#fff;">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title" style="text-align: left">Compose</h4>
                    </div>

                    <form id="composeForm" action="{{url('/admin/emails')}}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <input type="hidden" name="from_id" value="{{$email_user->id}}">
                            <input type="hidden" id="user_id" name="user_id" value="{{$email_user->user_id}}">
                            <div class="row">
                                <div class="col-md-4">
                                    <label for="">To: <span style="color: red">*</span></label>
                                    <select name="to_ids[]" class="select2" multiple required>
                                        <option value="">--Please Select--</option>
                                        @foreach($contacts as $contact)
                                            <option value="{{$contact->id}}">{{$contact->email}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="">Cc: </label>
                                    <select name="cc_ids[]" class="select2" multiple>
                                        <option value="">--Please Select--</option>
                                        @foreach($contacts as $contact)
                                            <option value="{{$contact->id}}">{{$contact->email}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="">Bcc: </label>
                                    <select name="bcc_ids[]" class="select2" multiple>
                                        <option value="">--Please Select--</option>
                                        @foreach($contacts as $contact)
                                            <option value="{{$contact->id}}">{{$contact->email}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="">Subject: </label>
                                    <input name="subject" class="form-control" required>
                                </div>
                                <div class="col-md-4" id="fire">
                                    <label class="font-weight-bold col-md-5">Attachments: </label>
                                    <div class="progress col-md-6 prog_set">
                                        <div class="progress-bar" role="progressbar"
                                             aria-valuemin="0" aria-valuemax="100" id="progress">
                                        </div>
                                    </div>
                                    <input id="po_attachment" type="file" multiple onclick="fget(this)" max="1"
                                           class="form-control" name="">
                                    <input type="hidden" name="attachments" id="fileURL" class="fileURL">
                                </div>
                                <div class="col-md-12">
                                    <textarea name="body" id="summary" cols="30" rows="10"></textarea>
                                </div>
                            </div>

                        </div>
                        <div class="modal-footer">
                            <button type="submit" id="form-submit-btn" class="btn btn-default pull-right"
                                    style="background-color:#22a7f0 ; color:#fff; border-color:#22a7f0;">Submit
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@if(1)
    @section('javascript')
        @else
            @section('javascript1')
                @endif

                <script src="{{asset('firebasejs/email/fget.js')}}"></script>
                <script src="{{asset('email/custom.js')}}"></script>

                <script>
                    $(document).ready(function () {
                        $('#summary').summernote({
                            placeholder: "Write short description.....",
                            tabsize: 2,
                            height: 100,
                            toolbar: [
                                ["style", ["style"]],
                                ["font", ["bold", "underline"]],
                                // ["fontname", ["fontname"]],
                                ["color", ["color"]],
                                ["para", ["ul", "ol", "paragraph"]],
                                //["table", ["table"]],
                                ["insert", ["link", "picture"]],
                                ["view", ["fullscreen"]]
                            ],
                        });

                        appendEmailsList('inbox', 1)
                    });

                    $(document).on('click', '.listings', function () {
                        let id = $(this).data('id');
                        $(this).find('h5').css('font-weight', '500')
                        $(this).find('h6').css('font-weight', '500')
                        $(this).find('.time').css('font-weight', '500')
                        $(this).find('.description').css('font-weight', '400')
                        $.ajax({
                            url: '/admin/emails/' + id,
                            method: 'GET',
                            success: function (response) {
                                emailViewTab.empty()
                                emailViewTab.append(response)
                            },
                            error: function (xhr, status, error) {
                                console.error(error);
                            }
                        });
                    })
                    $(document).on('click', '.deleteBtn', function () {
                        let id = $(this).data('id');
                        let ids = [parseInt(id)];
                        deleteOrRestoreMails('delete',ids);
                    })
                </script>
            @stop
