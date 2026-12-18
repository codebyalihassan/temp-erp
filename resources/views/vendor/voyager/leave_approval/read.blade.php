@extends('voyager::master')
@php  $customerset=new App\LeaveApproval(); @endphp
@can('add',$customerset)
    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Leave Application Approval
        </p>
    @stop
    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <legend class="" style="">Leave Application</legend>
                            @if($mainUser->hasRole('admin'))
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Employee:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" required name="user_id" disabled>
                                            <option readonly value="">Select One</option>
                                            @foreach($users as $user)
                                                <option
                                                    value="{{$user->id}}" {{@$leave->user_id == $user->id ? "selected" : "" }} >{{$user->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @else
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Employee:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" required name="user_id" disabled>
                                            <option value="{{$mainUser->id}}">{{$mainUser->real_name}}</option>
                                        </select>
                                    </div>
                                </div>

                            @endif
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Leave Type:<span
                                            class="color">*</span></label>
                                    <select class="form-control select2" required name="type" disabled>
                                        <option readonly value="">Select One</option>
                                        @foreach($leaveTypes as $type)
                                            <option
                                                value="{{$type}}" {{@$leave->type == $type ? "selected" : "" }} >{{ucfirst($type)}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Date From:<span
                                            class="color">*</span></label>
                                    <input type="date" readonly class="form-control" id="from" required name="from"
                                           value="{!! @$leave->from ?? '' !!}"/>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Date To:<span
                                            class="color">*</span></label>
                                    <input type="date" readonly class="form-control" required id="to" name="to"
                                           value="{!! @$leave->to ?? '' !!}"/>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Reason:<span
                                            class="color">*</span></label>
                                    <textarea rows="5" readonly class="form-control" required
                                              name="reason"> {!! @$leave->reason ?? '' !!}</textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Total Days:
                                        <span id="totalDays"
                                              style="margin-left: 20px;font-weight: bold;font-size: 17px">{{@$leave->total_days ?? "" }}</span></label>
                                </div>

                                @if($leave->status === 4)

                                    <h3>Paid Leaves</h3>
                                    <p>{{implode(",",json_decode($leave->paid_leaves))}}</p>
                                    <h3 style="color: green" class="font-weight-bold">Approved</h3>
                                @endif
                                @if($leave->status === 3)

                                    <h3 style="color: red" class="font-weight-bold">Rejected</h3>
                                @endif

                            </div>
                            <div class="col-md-6">
                                <img src="{{@$leave->attachment}}" style="width: 500px;height: 300px">
                            </div>
                        </div>
                        @if($showActionButtons)
                            <div class="panel-body">
                                <div class="row">
                                    @if($showPaidLeaves)
                                        <div class="col-md-12">
                                            <h3>Paid Leaves</h3>
                                            <div class="form-group">
                                                <input type="checkbox" id="check-all">
                                                <label class="font-weight-bold" for="check-all">All</label>
                                            </div>
                                            <div class="row">
                                                @foreach($leave->dates as $date)
                                                    <div class="col-md-2">
                                                        <div class="form-group">
                                                            <input type="checkbox" name="date[]" class="paid-leave"
                                                                   id="{{$date}}">
                                                            <label class="font-weight-bold"
                                                                   for="{{$date}}">{{{$date}}}</label>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                    <div class="col-md-12">
                                        <button class="btn btn-warning btn-sm" id="approve" style="cursor: pointer">
                                            Approve
                                        </button>
                                        <button class="btn btn-danger btn-sm" id="reject">Reject</button>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @if($showActionButtons)
            <div class="modal fade" id="statusUpdateModal">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <input type="hidden" id="statusUpdateURL"
                                   value="{{url("/admin/hrm-leave-applications/{$leave->id}/update-status")}}">
                            <button type="button" class="close" data-dismiss="modal"
                                    aria-label="Close">
                                <span aria-hidden="true"></span></button>
                            <h4 id="modalHeader" class="modal-title alert alert-danger"
                                style="text-align: center;margin-bottom: 0">
                                <strong style="font-weight: bold">Note!</strong> Are you sure you
                                want
                                to Send This Bill For Approval.
                            </h4>
                        </div>
                        <div class="modal-body">
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default pull-left"
                                        data-dismiss="modal">Close
                                </button>
                                <button type="button" id="saveButton" class="btn btn-danger">yes Delete it.</button>

                            </div>
                        </div>

                    </div>
                </div>
            </div>
        @endif
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
@section('javascript')
    <script>
        const statusUpdateURL = document.getElementById("statusUpdateURL").value;
        const approveButton = document.getElementById("approve");
        const rejectButton = document.getElementById("reject");
        const statusUpdateModal = document.getElementById("statusUpdateModal");
        const modalHeader = document.getElementById("modalHeader")
        const saveButton = document.getElementById("saveButton")
        const selectedDates = document.getElementsByName('date[]');
        const checkAll = document.getElementById("check-all");
        const paidLeaveCheckboxes = document.querySelectorAll('.paid-leave');
        let status = 0;
        document.addEventListener("click", function (event) {
            if (event.target === approveButton) {
                $("#statusUpdateModal").modal("show");
                modalHeader.classList.remove("alert-danger")
                modalHeader.classList.add("alert-warning")
                modalHeader.textContent = "Are You sure to want to Approve this Leave?"
                saveButton.classList.remove("btn-danger")
                saveButton.classList.add("btn-warning")
                saveButton.textContent = "Yes Approve it"
                status = 1
            }
            if (event.target === rejectButton) {
                $("#statusUpdateModal").modal("show");
                modalHeader.classList.remove("alert-warning")
                modalHeader.classList.add("alert-danger")
                modalHeader.textContent = "Are You sure to want to Reject this Leave?"
                saveButton.classList.remove("btn-warning")
                saveButton.classList.add("btn-danger")
                saveButton.textContent = "Yes Reject it"
                status = 0
            }
            if (event.target === saveButton) {
                updateStatus()
            }
            if (event.target === checkAll) {
                paidLeaveCheckboxes.forEach(function (checkbox) {
                    checkbox.checked = !checkbox.checked;
                });
            }

        })

        function updateStatus() {
            let data = {
                _token: csrfToken,
                status: status,
                paid_leaves: getSelectedLeaves()
            }
            const xhr = new XMLHttpRequest();
            xhr.open("POST", statusUpdateURL, true);
            xhr.setRequestHeader("Content-Type", "application/json");
            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200) {
                        const response = JSON.parse(xhr.responseText);
                        if (response.status) {
                            toastr.success(response.message);
                            location.reload()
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

        function getSelectedLeaves() {
            const selectedLeaves = []
            if (selectedDates) {
                selectedDates.forEach(function (checkbox) {
                    if (checkbox.checked) {
                        const dateLabel = checkbox.nextElementSibling;
                        const date = dateLabel.innerText.replace(':', '').trim();
                        selectedLeaves.push(date);
                    }
                });
            }
            return selectedLeaves;
        }

    </script>
@stop
