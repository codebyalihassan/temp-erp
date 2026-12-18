@extends('voyager::master')
@php  $customerset=new App\HrmLeaveApplication(); @endphp
@can('add',$customerset)
    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            @if(!@$read){{@$leave ? "Edit" : "Add New"}}@endif Leave Application
        </p>
    @stop
    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        @if(!@$read)
                        <form action="{{url('admin/hrm-leave-applications'.(@$leave ? '/'.$leave->id : ''))}}" method="POST"
                              enctype="multipart/form-data">
                            @csrf
                            {{@$leave ? method_field('PUT') : ''}}
                            @endif
                            <div class="panel-body">
                                <legend class="" style="">Leave Application</legend>
                                @if($mainUser->hasRole('admin') || $mainUser->hasRole('logistic-manager') )
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Employee:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" required name="user_id"
                                        @if(@$read) disabled @endif>
                                            <option readonly value="">Select One</option>
                                            @foreach($users as $user)
                                                <option value="{{$user->id}}"   {{@$leave->user_id == $user->id ? "selected" : "" }} >{{"{$user->name} || {$user->real_name}"}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                @else
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Employee:<span
                                                    class="color">*</span></label>
                                            <select class="form-control select2" required name="user_id" @if(@$read) disabled @endif>
                                                    <option value="{{$mainUser->id}}"   >{{"{$mainUser->name} || {$mainUser->real_name}"}}</option>
                                            </select>
                                        </div>
                                    </div>

                                    @endif
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Leave Type:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" required name="type" @if(@$read) disabled @endif>
                                            <option readonly value="">Select One</option>
                                            @foreach($leaveTypes as $type)
                                                <option value="{{$type}}" {{@$leave->type == $type ? "selected" : "" }} >{{ucfirst($type)}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Date From:<span
                                                class="color">*</span></label>
                                        <input type="date" class="form-control" id="from" required name="from" value="{!! @$leave->from ?? '' !!}" @if(@$read) disabled @endif/>
                                    </div>
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Date To:<span
                                                class="color">*</span></label>
                                        <input type="date" class="form-control" required id="to" name="to" value="{!! @$leave->to ?? '' !!}" @if(@$read) disabled @endif/>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Reason:<span
                                                class="color">*</span></label>
                                        <textarea rows="5" class="form-control" required name="reason" @if(@$read) disabled @endif> {!! @$leave->reason ?? '' !!}</textarea>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Total Days:<span id="totalDays" style="margin-left: 20px;font-weight: bold;font-size: 17px">{{@$leave->total_days ?? "" }}</span></label>
                                    </div>
                                </div>
                                @if(!@$read)
                                <div class="col-md-6 fire   " id="fire" data-dir="leave-applications">
                                    <label class="font-weight-bold col-md-5">Attachment: </label>
                                    <div class="progress col-md-6 prog_set">
                                        <progress value='0' max='100' style="width: 100%; margin-top: 0px;"
                                                                                  id='progressBar'></progress>
                                    </div>
                                    <input id="po_attachment" type="file" multiple max="1"
                                           class="form-control firebase-upload-file" name="">
                                    <!-- Paste input field (like WhatsApp) -->
                                    <input type="text" class="form-control file-text-input"
                                        placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                        autocomplete="off">
                                    <input type="hidden" name="attachment" id="fileURL" class="image-url-input">
                                </div>
                                @endif
                                @if(@$leave->file)
                                <div class="col-md-6" >
                                    <label class="font-weight-bold col-md-5">Attachment: </label>

                                    <img src="{{$leave->file}}" alt="">
                                </div>
                                @endif

                                @if(!@$read)
                                <div class="panel-footer">
                                    <div class="col-md-12">
                                        <button type="submit"
                                                class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                                    </div>
                                </div>
                                    @endif
                            </div>
                            @if(!@$read)
                        </form>
                        @endif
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
        const currentUrl = window.location.href;
        const leaveId = currentUrl.includes("/edit") ? parseInt(currentUrl.match(/\/(\d+)\/edit/)[1]) : null;
        const fromInput = document.getElementById("from")
        const toInput = document.getElementById("to")
        const totalDaysSpan = document.getElementById("totalDays")
        const approveButton = document.getElementById("approve");
        document.addEventListener("change",function (event){
            if(event.target === fromInput || event.target === toInput){
                const from = fromInput.value;
                const to = toInput.value;
                if(from && to){
                    totalDaysSpan.textContent = totalDaysBetweenDates(fromInput.value,toInput.value)
                }
            }
            if(event.target === approveButton){
                updateStatus(1);
            }
        })
        function totalDaysBetweenDates(from,to){
            let fromDate = new Date(from);
            let toDate = new Date(to);
            let timeDifference = toDate.getTime() - fromDate.getTime();
            return 1 + Math.ceil(timeDifference / (1000 * 3600 * 24));
        }

        function updateStatus(status){
            const url = `/admin/hrm-leave-applications/${leaveId}/update-status`
            let data = {
                _token: csrfToken,
                status: status
            }
            const xhr = new XMLHttpRequest();
            xhr.open("POST", url, true);
            xhr.setRequestHeader("Content-Type", "application/json");
            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200) {
                        const response = JSON.parse(xhr.responseText);
                        if (response.status === 'success') {
                        } else {
                            toastr.error(response.message);
                        }
                    } else {
                        console.error("Error:", xhr.status, xhr.statusText);
                    }
                }
            };
            xhr.onerror = function (error) {
                console.error("Network error:", error);
            };
            xhr.send(JSON.stringify(data));
        }

    </script>
@stop
