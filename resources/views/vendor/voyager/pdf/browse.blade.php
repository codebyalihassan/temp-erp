@extends('voyager::master')

@php  $expensehead=new App\Pdf(); @endphp
@can('browse',$expensehead)
    @section('page_title','Share & Approve')
    @section('page_header')
        <style>
            .table {
                min-height: 10vh;
            }

            .progress-bar {
                position: relative;
                width: 150px;
                height: 18px;
                background-color: #5c5f60;
                border-radius: 5px;
                overflow: hidden;
            }

            .progress-bar-fill {
                height: 100%;
                width: 0%;
                transition: width 0.5s ease-in-out;
            }

            .progress-bar-text {
                position: absolute;
                width: 100%;
                top: 0;
                text-align: center;
                line-height: 18px;
                color: #fff;
                font-weight: bold;
            }

            .tooltips {
                position: relative;
                color: red;
                font-weight: bold;
                font-style: italic;
            }

            .tooltips .tooltiptext {
                visibility: hidden;
                width: 400px;
                background-color: #555;
                color: #fff;
                text-align: center;
                border-radius: 6px;
                padding: 5px 0;
                position: absolute;
                z-index: 1;
                top: 100%;
                right: 50%;
                margin-left: -60px;
            }

            .tooltips:hover .tooltiptext {
                visibility: visible;
            }

            .custom-loader {
                position: relative;
            }

            .loader {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                border: 6px solid #22a7f0;
                border-top: 6px solid #262d33;
                border-radius: 50%;
                width: 60px;
                height: 60px;
                animation: spin 1s linear infinite;
            }

            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }
                100% {
                    transform: rotate(360deg);
                }
            }

            .fileVersionBtn {
                background-color: #f44336;
                color: white;
                padding: 12px 24px;
                border: none;
                border-radius: 4px;
                font-size: 16px;
                cursor: pointer;
                transition: background-color 0.3s ease;
            }

            .tab-link {
                color: #333;
                font-weight: bold;
                text-decoration: none;
                padding: 10px;
                border-radius: 5px;
            }

            .tab-link .badge {
                background-color: #ccc;
                color: #fff;
                padding: 2px 5px;
                margin-left: 5px;
            }

            .filter-select {
                color: #38b0f1;
                font-weight: bold;
                width: 154px;
                height: 36px;
            }

            .modal-header {
                display: flex;
                justify-content: space-between;
            }

            .modal-footer {
                justify-content: flex-end;
            }
            .start-button {
                background: linear-gradient(45deg, #4CAF50, #66BB6A);
            }

            .start-button:hover {
                background: linear-gradient(45deg, #66BB6A, #81C784);
            }

            .hold-button {
                background: linear-gradient(45deg, #FF9800, #FFB74D);
            }

            .hold-button:hover {
                background: linear-gradient(45deg, #FFB74D, #FFCC02);
            }

            .resume-button {
                background: linear-gradient(45deg, #2196F3, #64B5F6);
            }

            .resume-button:hover {
                background: linear-gradient(45deg, #64B5F6, #90CAF9);
            }

            .complete-button {
                background: linear-gradient(45deg, #9C27B0, #BA68C8);
            }

            .complete-button:hover {
                background: linear-gradient(45deg, #BA68C8, #CE93D8);
            }

            /* Compact Button Row */
            .compact-buttons {
                display: flex;
                justify-content: center;
                gap: 5px;
                /*flex-wrap: wrap;*/
            }

            .compact-button {
                padding: 8px 12px;
                border: none;
                border-radius: 50px;
                font-size: 0.9rem;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.3s ease;
                color: white;
            }

            .compact-button:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            }

            /* Beautiful Status Badges */
            .status-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 6px 14px;
                border-radius: 20px;
                font-size: 12px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
                transition: all 0.3s ease;
                min-width: 80px;
            }

            .status-badge:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            }

            .status-badge.status-pending {
                background: linear-gradient(135deg, #ffa726 0%, #fb8c00 100%);
                color: #fff;
            }

            .status-badge.status-approved {
                background: linear-gradient(135deg, #66bb6a 0%, #43a047 100%);
                color: #fff;
            }

            .status-badge.status-rejected {
                background: linear-gradient(135deg, #ef5350 0%, #e53935 100%);
                color: #fff;
            }

            .status-badge.status-canceled {
                background: linear-gradient(135deg, #78909c 0%, #546e7a 100%);
                color: #fff;
            }

            .status-badge.status-revision {
                background: linear-gradient(135deg, #ab47bc 0%, #8e24aa 100%);
                color: #fff;
                cursor: pointer;
            }

            .status-badge.status-working {
                background: linear-gradient(135deg, #007bff 0%, #22A7F0 100%);
                color: #fff;
                animation: pulse 2s infinite;
            }

            @keyframes pulse {
                0%, 100% {
                    opacity: 1;
                }
                50% {
                    opacity: 0.8;
                }
            }

            .status-badge i {
                margin-right: 6px;
                font-size: 11px;
            }

            /* Beautiful Status Dropdown */
            .status-action-dropdown {
                margin-top: 10px;
                width: 100%;
            }

            .status-action-dropdown select.changestatus {
                width: 100%;
                padding: 8px 12px;
                border: 2px solid #e0e0e0;
                border-radius: 8px;
                background: linear-gradient(to bottom, #ffffff 0%, #f9f9f9 100%);
                color: #333;
                font-size: 13px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.3s ease;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            }

            .status-action-dropdown select.changestatus:hover {
                border-color: #007bff;
                box-shadow: 0 4px 8px rgba(0, 123, 255, 0.15);
                transform: translateY(-1px);
            }

            .status-action-dropdown select.changestatus:focus {
                outline: none;
                border-color: #007bff;
                box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
            }

            .status-action-dropdown select.changestatus option {
                padding: 10px;
                background: #fff;
                color: #333;
            }

            /* Status Column Container */
            .status-column {
                padding: 12px 8px;
                vertical-align: middle;
            }

            .status-wrapper {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 8px;
            }

            /* Tooltip Enhancement */
            .tooltips {
                cursor: pointer;
            }

            .tooltips .tooltiptext {
                visibility: hidden;
                width: 350px;
                height: fit-content;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: #fff;
                text-align: left;
                border-radius: 8px;
                padding: 12px 16px;
                position: absolute;
                z-index: 1000;
                bottom: 125%;
                left: 50%;
                margin-left: -175px;
                opacity: 0;
                transition: opacity 0.3s, visibility 0.3s;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            }

            .tooltips .tooltiptext::after {
                content: "";
                position: absolute;
                top: 100%;
                left: 50%;
            margin-left: -5px;
                border-width: 5px;
                border-style: solid;
                border-color: #764ba2 transparent transparent transparent;
            }

            .tooltips:hover .tooltiptext {
                visibility: visible;
                opacity: 1;
            }
            .data-tab-heading.active>a:hover {
                cursor: pointer !important;
            }
        </style>

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-upload"></i>
                        Share & Approve
                    </p>
                    @if(checkUserRoles("admin","sales"))
                        <a href="{{url('admin/pdfs/create')}}" class="btn btn-success btn-add-new"
                           style="box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25);">
                            <i class="voyager-plus"></i> <span>Dieline Request</span>
                        </a>
                    @endif
                    
                    @if(checkUserRoles("admin","sales","design-manager"))
                        <a href="{{url('admin/pending-designs/create')}}" class="btn btn-success btn-add-new"
                           style="box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25);">
                            <i class="voyager-plus"></i> <span>Design Request</span>
                        </a>
                    @endif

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

                    @if ($message = Session::get('danger'))
                        <div class="alert alert-danger alert-block" style="opacity: 0.7">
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
                    <div class="panel panel-bordered" style="border-radius: 10px">
                        <input type="hidden" name="startDate" id="startDate" value="{{@$datefilter}}"
                               class="date-picker"/>
                        <div class="panel-body">
                            <ul class="nav nav-tabs" id="myTab"
                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px; border-radius: 25px; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                                @foreach($tabData as $key => $singletab)
                                    <li class="data-tab-heading" data-browse="{{$key}}" style="margin-right: 10px;">
                                        <a data-toggle="tab" href="#{{$key}}"
                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            {{$singletab}}
                                            <span
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"></span>
                                        </a>
                                    </li>
                                @endforeach
                                <li>
                                    <select id="date_filter" class="filter-select" onchange="getTabData()">
                                        @foreach(array_keys(dateFilters()) as $filter)
                                            <option
                                                value="{{$filter}}" {{ request('date_filter') === $filter ? 'selected' : '' }}>
                                                {{ucwords(str_replace("_"," ",$filter))}}
                                            </option>
                                        @endforeach
                                    </select>
                                </li>
                            </ul>

                            <div id="loader-container" class="custom-loader"></div>
                            <div class="tab-content" style="margin-top: 10px; border-radius: 5px"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Approve Artwork Modal -->
        <div class="modal fade" id="approvePdfModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title alert alert-success">Approve Artwork</h4>
                    </div>
                    <form id="approvePdfModalForm" method="post">
                        @csrf
                        <div class="modal-body d-flex justify-content-end gap-10">
                            <div id="fire" class="fire" data-dir="pdfs">
                                <div class="col-md-6">
                                    <label for="name" class="font-weight-bold">Proof: <span
                                            class="color">*</span></label>
                                </div>
                                <div class="col-sm-12 d-flex position-relative">
                                    <input type="file" accept="image/*" class="imageInput firebase-upload-file" />
                                    <!-- Paste input field (like WhatsApp) -->
                                    <input type="text" class="form-control file-text-input"
                                        placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                        autocomplete="off">
                                    <progress style="width: 100%; margin-top: 5px;" value="0" max="100" id="progressBar"></progress>
                                    <input type="hidden" name="proof" class="image-url-input"/>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer d-flex justify-content-end gap-10">
                            <button type="submit" class="btn btn-success">Approve</button>
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Download File Modal -->
        <div class="modal fade" id="downloadFileModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span>
                        </button>
                        <h4 class="modal-title alert alert-danger">Download File Version</h4>
                    </div>
                    <div class="modal-body">
                        <div id="downloadButtonsV"></div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-10">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revision Modal -->
        <div class="modal fade" id="revisionModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span>
                        </button>
                        <h4 class="modal-title alert alert-warning">Revision</h4>
                    </div>
                    <form method="post">
                        @csrf
                        <div class="modal-body">
                            <div class="form-group">
                                <label>Comment</label>
                                <textarea class="form-control" name="revision"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer d-flex justify-content-end gap-10">
                            <button type="submit" class="btn btn-warning">Revision</button>
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Spell Check Logs Modal -->
        <div class="modal fade" id="spellCheckLogsModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header" style="background-color: #17a2b8; color: white;">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: white;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title">
                            <i class="voyager-eye"></i> Spell Check Logs - <span id="modal-artwork-serial"></span>
                        </h4>
                    </div>
                    <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                        <div id="spell-logs-loader" class="text-center" style="display: none;">
                            <i class="fa fa-spinner fa-spin fa-3x"></i>
                            <p>Loading logs...</p>
                        </div>
                        <div id="spell-logs-content">
                            <!-- Logs will be loaded here -->
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="#" id="spell-checker-link" class="btn btn-success" target="_blank">
                            <i class="voyager-play"></i> Run Spell Check
                        </a>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        @include('vendor.voyager.models.change-designer')

        @include('vendor.voyager.pdf.change-password-modal')

    @endsection
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>

        // Handle Spell Check Logs Modal
        $(document).on('click', '.view-spell-logs', function() {
            const artworkId = $(this).data('artwork-id');
            const artworkSerial = $(this).data('artwork-serial');
            
            console.log('Loading spell check logs for:', { artworkId, artworkSerial });
            
            $('#modal-artwork-serial').text(artworkSerial);
            $('#spell-checker-link').attr('href', `/admin/spell-checkers?artwork_ref=${artworkSerial}&id=${artworkId}`);
            
            // Show loader
            $('#spell-logs-loader').show();
            $('#spell-logs-content').html('');
            
            const ajaxUrl = `/admin/pdfs/${artworkId}/spell-check-logs`;
            console.log('AJAX URL:', ajaxUrl);
            
            // Load logs via AJAX
            $.ajax({
                url: ajaxUrl,
                type: 'GET',
                data: {
                    artwork_id: artworkId,
                    artwork_ref: artworkSerial
                },
                success: function(response) {
                    console.log('Spell check logs response:', response);
                    $('#spell-logs-loader').hide();
                    if (response.success) {
                        if (response.logs && response.logs.length > 0) {
                        let html = `
                            <div class="alert alert-info">
                                <strong>Total Spell Checks:</strong> ${response.total_count}
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead style="background-color: #17a2b8; color: white;">
                                        <tr>
                                            <th>#</th>
                                            <th>Date & Time</th>
                                            <th>Status</th>
                                            <th>Words</th>
                                            <th>Spell Errors</th>
                                            <th>Grammar Errors</th>
                                            <th>Sentences</th>
                                            <th>User</th>
                                            <th>IP Address</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                        `;
                        
                        response.logs.forEach(function(log, index) {
                            const statusBadge = log.status === 'success' 
                                ? '<span class="badge badge-success">Success</span>' 
                                : '<span class="badge badge-danger">Error</span>';
                            
                            const userInfo = log.user ? log.user.name : 'Guest';
                            const extractedTextPreview = log.extracted_text 
                                ? (log.extracted_text.length > 50 ? log.extracted_text.substring(0, 50) + '...' : log.extracted_text)
                                : 'N/A';
                            
                            html += `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>${log.created_at_formatted}</td>
                                    <td>${statusBadge}</td>
                                    <td>${log.words_count || 0}</td>
                                    <td><span class="badge badge-warning">${log.spell_errors_count || 0}</span></td>
                                    <td><span class="badge badge-danger">${log.grammar_errors_count || 0}</span></td>
                                    <td>${log.sentences_count || 0}</td>
                                    <td>${userInfo}</td>
                                    <td><small>${log.ip_address || 'N/A'}</small></td>
                                    <td>
                                        <a href="/admin/pdfs/spell-check-logs/${log.id}/details" 
                                           class="btn btn-sm btn-info" 
                                           target="_blank">
                                            <i class="voyager-eye"></i> Details
                                        </a>
                                    </td>
                                </tr>
                            `;
                        });
                        
                        html += `
                                    </tbody>
                                </table>
                            </div>
                        `;
                        
                            $('#spell-logs-content').html(html);
                        } else {
                            $('#spell-logs-content').html(`
                                <div class="alert alert-warning text-center">
                                    <i class="voyager-info-circled"></i> No spell check logs found for this artwork.
                                    ${response.message ? '<br><small>' + response.message + '</small>' : ''}
                                </div>
                            `);
                        }
                    } else {
                        $('#spell-logs-content').html(`
                            <div class="alert alert-danger text-center">
                                <i class="voyager-error"></i> ${response.message || 'Error loading logs. Please try again.'}
                            </div>
                        `);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Spell check logs error:', { xhr, status, error, response: xhr.responseJSON });
                    $('#spell-logs-loader').hide();
                    let errorMessage = 'Error loading logs. Please try again.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.status === 404) {
                        errorMessage = 'Route not found. Please check if the route is properly configured.';
                    } else if (xhr.status === 500) {
                        errorMessage = 'Server error. Please check server logs.';
                    }
                    $('#spell-logs-content').html(`
                        <div class="alert alert-danger text-center">
                            <i class="voyager-error"></i> ${errorMessage}
                            <br><small>Status: ${xhr.status} | Error: ${error}</small>
                            ${xhr.responseJSON && xhr.responseJSON.message ? '<br><small>Details: ' + xhr.responseJSON.message + '</small>' : ''}
                        </div>
                    `);
                }
            });
        });

        $(document).on('change', '.changestatus', handleChangeStatus);
        $(document).ready(setupCheckboxes);
        $(document).ready(setupDeleteCustom);
        $(document).on('click', '.compact-button', function (e) {
            const button = e.currentTarget
            const icon = button.querySelector('i');
            const originalClass = icon.className;
            icon.className = 'fas fa-spinner fa-spin';
            const serial = button.closest("tr").getAttribute("data-serial")
            console.log("serial", serial)
            const status = button.title.toLowerCase()
            console.log("status",status)
            $.ajax({
                url: `/admin/pdfs/${serial}/change-job-status/${status}`,
                type: 'post',
                success: function (response) {
                    console.log("response", response)
                    if (response.status === "success") {
                        toastr.success(response.message)
                    } else {
                        toastr.error(response.message)
                    }
                    getTabData()
                },
                error: function () {
                }
            })
            setTimeout(() => {
                icon.className = originalClass;
            }, 1000);
        });

        function handleChangeStatus() {
            const selection = $(this).find('option:selected');


            const request = $(selection).attr("data-request")
            const isRequestFor = request === "1" ? 1 : 0
            var resourceId = selection.data('id');
            var newStatus = $(this).val();

            if (newStatus === "") {
                alert("Please Select Status");
            } else {
                let goOn
                let comments = ""
                const askReason = this.classList.contains("ask-reason")
                if (askReason) {
                    comments = prompt("Enter Reason")
                    goOn = comments !== null
                } else {
                    goOn = confirm("Are you sure you want to proceed?")
                }
                let data = {status: newStatus, isRequestFor: isRequestFor, comments: comments}
                const design_status = selection.data('design_status');
                if(design_status){
                    data = {...data,design_status:design_status}
                }
                if (goOn) {
                    $.ajax({
                        url: `/admin/pdfs/${resourceId}/change-status`,
                        type: 'post',
                        data: data,
                        success: function (response) {
                            console.log("response", response)
                            if (response.status === "success") {
                                toastr.success(response.message)
                            } else {
                                toastr.error(response.message)
                            }
                            getTabData()
                        },
                        error: function () {
                        }
                    });
                }
            }

        }

        function setupCheckboxes() {
            $('.all').click(toggleCheckboxes('.designermain', show1));
            $('.all2').click(toggleCheckboxes('.salesmain', show2));
            $('.check_status').click(function () {
                $('.all').prop('checked', false);
                show1();
            });
            $('.check_status2').click(function () {
                $('.all').prop('checked', false);
                show2();
            });
        }

        function toggleCheckboxes(targetClass, callback) {
            return function () {
                var thischeck = $(this).prop('checked');
                $(targetClass).prop('checked', thischeck);
                callback();
            };
        }

        function setupDeleteCustom() {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        }

        function show1() {
            $('.check_status2').prop('checked', false);
            toggleVisibility('.check_status', '.tab-pane', 'show');
        }

        function show2() {
            $('.check_status').prop('checked', false);
            toggleVisibility('.check_status2', '.tab-pane', 'show');
        }

        function toggleVisibility(checkboxClass, targetClass, action) {
            $(checkboxClass).each(function () {
                var thischeck = $(this).prop('checked');
                var name = $(this).attr('name').replace(' ', '');
                $(this).closest(targetClass).find('.' + name).toggle(thischeck);
                console.log(action + " " + name);
            });
        }

        function myFunction(copyText) {
            console.log(copyText);
            var $temp = $("<input>");
            $("body").append($temp);
            $temp.val(copyText).select();
            document.execCommand("copy");
            $temp.remove();
            toastr.success('Copied to clip board');
        }

        var current_tab;

        $(document).ready(function () {
            getTabData('progress');
            current_tab = 'progress';
        });

        function getTabData(tab_data = null) {
            showLoader();
            const dataTabHeadings = document.querySelectorAll(".data-tab-heading");
            if (tab_data) {
                setActiveTab(tab_data, dataTabHeadings);
            } else {
                tab_data = getActiveTab(dataTabHeadings)
            }
            console.log("tab_data", tab_data)

            const urlParams = new URLSearchParams(window.location.search);
            let paramsArray = [];
            urlParams.forEach((value, key) => {
                paramsArray.push(`${key}=${encodeURIComponent(value)}`);
            });
            let url = `${baseURL}/admin/pdfs/get/tab-data`;
            if (paramsArray.length > 0) {
                url += '?' + paramsArray.join('&');
            }

            const dateFilter = document.getElementById("date_filter").value;

            $.ajax({
                type: 'POST',
                url: url,
                data: {tab_data: tab_data, date_filter: dateFilter},
                success: function (response) {
                    updateTabCounts(response?.counts);
                    updateTabContent(response.html);
                },
                error: function (error) {
                    console.error('Error:', error);
                },
                complete: function () {
                    hideLoader();
                    $('.data-tab-heading').css('pointer-events', 'auto');
                }
            });
        }

        function setActiveTab(tab_data, dataTabHeadings) {
            dataTabHeadings.forEach((dataTabHeading) => {
                const browse = dataTabHeading.getAttribute("data-browse");
                if (browse === tab_data) {
                    dataTabHeading.classList.add("active");
                } else {
                    dataTabHeading.classList.remove("active");
                }
            });
        }

        function getActiveTab(dataTabHeadings) {
            let tab_data;
            dataTabHeadings.forEach((dataTabHeading) => {
                if (dataTabHeading.classList.contains("active")) {
                    tab_data = dataTabHeading.getAttribute("data-browse")
                    return true
                }
            });
            return tab_data
        }

        function updateTabCounts(counts) {
            for (let key in counts) {
                if (counts.hasOwnProperty(key)) {
                    const element = document.querySelector(`[data-browse="${key}"]`);
                    const span = element.querySelector("span");
                    span.textContent = counts[key];
                }
            }
        }

        function updateTabContent(html) {
            let content_tab = $('.tab-content');
            content_tab.html(html);
            content_tab.find('div.tab-pane').addClass('active');
        }

        $(document).on('click', '.data-tab-heading', function () {
            if (!$(this).hasClass('die-line')) {
                let tab_data = $(this).attr('data-browse');
                // if (tab_data != current_tab) {
                    getTabData(tab_data);
                    $('.data-tab-heading').css('pointer-events', 'none');
                    $('.tab-content').html('');
                    current_tab = tab_data;
                // }
            }
        });

        $(document).on('click', '.approveArtwork', function () {
            const url = $(this).data("url");
            $("#approvePdfModalForm").attr('action', url);
        });

        function showLoader() {
            $("#loader-container").css('height', '60px');
            var loaderHtml = '<div class="loader"></div>';
            $("#loader-container").append(loaderHtml);
        }

        function hideLoader() {
            $("#loader-container").css('height', '0px');
            $("#loader-container").empty();
        }
    </script>
    @include('vendor.voyager.pdf.change-password-script')
@stop
