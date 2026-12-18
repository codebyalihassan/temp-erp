@extends('voyager::master')

@php  $access = new App\PendingApproval; @endphp
@can('browse',$access)

    @section('page_header')
        <div class="container-fluid">
            <h1 class="page-title">
                <i class="voyager-shop"></i> Request For Approval
            </h1>
        </div>
    @stop


    @section('content')
        <style>
            .spinner {
                position: absolute;
                top: 50%;
                left: 50%;
                z-index: 2;
                width: 56px;
                height: 56px;
                border-radius: 50%;
                border: 9px solid;
                border-color: #dbdcef;
                border-right-color: #474bff;
                animation: spinner-d3wgkg 1s infinite linear;
                display: none;
            }

            .spinnerBlack {
                width: 100%;
                height: 100vh;
                background-color: black;
                z-index: 11;
                opacity: 0.31;
                position: absolute;
                display: none;
            }

            @keyframes spinner-d3wgkg {
                to {
                    transform: rotate(1turn);
                }
            }
        </style>




        <div class="page-content browse container-fluid">
            <div class="spinner"></div>
            <div class="spinnerBlack"></div>
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <form action="{{url("admin/pending-approvals")}}" method="post" id="requestForApprovalForm">
                            @csrf
                            <div class="panel-body">
                                <div class="form-group  col-md-4 ">
                                    <label class="control-label" for="name">Module</label>
                                    <select required class="form-control select2" name="module" id="module"
                                            onchange="handleModuleChange(this)">
                                        <option value="">Please Select</option>
                                        @foreach(modulesForApprovals() as $key => $module)
                                            <option value="{{$key}}">{{$module["name"]}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group  col-md-4 ">
                                    <label class="control-label" for="name">Module Ref</label>
                                    <select required class="form-control select2" id="module_id" name="module_id"
                                            onchange="handelModuleId(this)">
                                        <option value="">Select Module First</option>
                                    </select>
                                </div>
                                <div class="form-group  col-md-4 ">
                                    <label class="control-label" for="name">Change Status</label>
                                    <select required class="form-control select2" id="change_status" name="status_value"
                                            onchange="handelChangeStatus(this)">
                                        <option value="">Select Module Ref First</option>
                                    </select>
                                </div>
                                <input type="hidden" name="status_column" id="status_column">
                                <input type="hidden" name="module_ref_no" id="module_ref_no">
                                <input type="hidden" name="status_name" id="status_name">

                                <div class="form-group  col-md-12">
                                    <label class="control-label" for="name">Comments</label>
                                    <textarea class="form-control" name="comments" rows="3"
                                              placeholder="Describe Your Reason"></textarea>
                                </div>
                            </div>
                            <div class="panel-footer">
                                <button type="submit" class="btn btn-primary save">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" id="allModules" value="{{json_encode(array_keys(modulesForApprovals()))}}">
        @foreach($modulesRefs as $module => $refs)
            <input type="hidden" id="{{$module}}Refs" value="{{json_encode($refs)}}">
        @endforeach
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    <script>
        $(document).ready(function () {
            $(".table").DataTable({
                "order": false,
                "pageLength": 25
//                "order": [[ 3, "desc" ]]
            })
            hideSpinLoader()
        })
        const requestForApprovalForm = document.getElementById("requestForApprovalForm")
        const allModules = JSON.parse(document.getElementById("allModules").value)
        console.log("allModules",allModules)
        const module = requestForApprovalForm.querySelector("#module")
        const module_id = requestForApprovalForm.querySelector("#module_id")
        const module_ref_no = requestForApprovalForm.querySelector("#module_ref_no")
        const change_status = requestForApprovalForm.querySelector("#change_status")
        const status_column = requestForApprovalForm.querySelector("#status_column");
        const status_name = requestForApprovalForm.querySelector("#status_name");
        const spinner = document.querySelector(".spinner");
        const spinnerBlack = document.querySelector(".spinnerBlack");
        const refs = [];

        allModules.forEach((singleModule)=>{
            refs[singleModule] = JSON.parse(document.getElementById(`${singleModule}Refs`).value)
        })
        console.log("refs",refs)

        function handleModuleChange(selectBox) {
            showSpinLoader()
            const moduleValue = selectBox.value
            let options = ''
            if (moduleValue !== "") {
                const references = refs[moduleValue]
                Object.entries(references).forEach(([key, value]) => {
                    options = `<option value="${key}">${value}</option>${options}`
                });
                options = `<option value="">Please Select</option>${options}`
            } else {
                options = '<option value="">Select Module First</option'
            }
            module_id.innerHTML = options
            change_status.innerHTML = '<option value="">Select Module Ref First</option'
            applySelect2()
            hideSpinLoader()
        }

        async function handelModuleId(selectBox) {
            await showSpinLoader()
            const moduleValue = module.value;
            const module_idValue = selectBox.value
            if (module_idValue !== "") {
                await $.ajax({
                    url: `/admin/get-module-reference-available-statuses/${moduleValue}/${module_idValue}`,
                    type: 'POST',
                    data: {_token: csrfToken},
                    success: function (response) {
                        let options = `<option value="">Please Select</option>`
                        response.forEach((status) => {
                            options += `<option data-column="${status.column}" value="${status.value}">${status.name}</option>`
                        });
                        change_status.innerHTML = options
                        module_ref_no.value = selectBox.selectedOptions[0].textContent

                    },
                    error: function (xhr, status, error) {
                        console.error('Error:', error);
                    }
                });
            }else{
                change_status.innerHTML = '<option value="">Select Module Ref First</option'

            }
            applySelect2()
            hideSpinLoader()
        }

        function handelChangeStatus(selectBox) {
            const selectedOption = selectBox.selectedOptions[0];
            status_column.value = selectedOption.getAttribute("data-column")
            status_name.value = selectedOption.textContent
        }

        function showSpinLoader() {
            if (spinner) {
                spinner.style.display = "block";
            }
            if (spinnerBlack) {
                spinnerBlack.style.display = "block";
            }
            document.body.style.pointerEvents = "none";
        }

        function hideSpinLoader() {
            if (spinner) {
                spinner.style.display = "none";
            }
            if (spinnerBlack) {
                spinnerBlack.style.display = "none";
            }
            document.body.style.pointerEvents = "auto";
        }
        function applySelect2(){
            $(module_id).select2()
            $(change_status).select2()
        }

    </script>
@stop
