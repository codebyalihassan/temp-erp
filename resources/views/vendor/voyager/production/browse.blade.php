@extends('voyager::master')

@php  $expensehead=new App\Production(); @endphp
@can('browse', $expensehead)

    @section('page_header')
        <style>
            .table {
                min-height: 20vh;
            }

            .tooltips {
                position: relative;
                /*display: inline-block;*/
                /*border-bottom: 1px dotted black;*/
                color: red;
                font-weight: bold;
                font-style: italic;
            }

            .tooltips-no {
                position: relative;
                /*display: inline-block;*/
                /*border-bottom: 1px dotted black;*/
                color: #3e8a0d;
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
                padding: 5px;

                /* Position the tooltip */
                position: absolute;
                z-index: 1;
                top: 100%;
                right: 50%;
                margin-left: -60px;
            }

            .tooltips:hover .tooltiptext {
                visibility: visible;
            }

            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }

            .loading-spinner {
                display: inline-block;
                animation: spin 1s linear infinite;
            }

            .loading-spinner i {
                font-size: 24px;
                color: #007bff;
            }

        </style>

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <i class="voyager-upload"></i>
                        File Approved
                        <button type="button" class="btn btn-sm btn-primary" onclick="refreshTable()" title="Refresh Table">
                            <i class="voyager-refresh"></i> Refresh
                        </button>
                        <button type="button" class="btn btn-sm btn-warning" onclick="refreshTable('pending_source')" title="Pending Source Files">
                            Pending Server Files
                        </button>
                        <button type="button" class="btn btn-sm btn-info" onclick="refreshTable('pending_cloud')" title="Pending Cloud Files">
                            Pending Cloud Files
                        </button>
                        <button type="button" class="btn btn-sm btn-success" onclick="refreshTable('pending_completion')" title="Pending Completion">
                            Pending Completion
                        </button>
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
                        @endif @if ($message = Session::get('info'))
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
            {{-- @include('voyager::alerts') --}}
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <ul class="nav nav-tabs"
                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                                <li>
                                    <select id="date_filter" style="color: #38b0f1;font-weight: bold;width: 250px;height: 36px;"
                                        onchange="refreshTable()">
                                        @foreach (array_keys(dateFilters()) as $filter)
                                            <option value="{{ $filter }}"
                                                {{ request('date_filter') == $filter ? 'selected' : '' }}>
                                                {{ ucwords(str_replace('_', ' ', $filter)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </li>
                            </ul>

                            <div class="table-responsive" id="tableContainer">
                                <div class="text-center" style="padding: 20px;">
                                    <div class="loading-spinner">
                                        <i class="voyager-refresh"></i>
                                    </div>
                                    <p style="margin-top: 10px;">Loading table data...</p>
                                </div>
                            </div>


                        </div>

                    </div>
                </div>
            </div>
        </div>
        </div>
        <input type="hidden" id="admincheck" value="{{ Auth::user()->hasRole('admin') }}">
        <input type="hidden" id="user_id" value="{{ Auth::user()->id }}">
        <!-- Modal -->
        <div class="modal fade" id="fileUploadModal" role="dialog">
            <div class="modal-dialog modal-lg">

                <!-- Modal content-->
                <div class="modal-content">

                    <form id="uploadFileForm" method="post">
                        @csrf
                        <div class="modal-header">
                            {{--                    <button type="button" class="close" data-dismiss="modal">&times;</button> --}}
                            <h4 class="modal-title">Upload File</h4>
                        </div>
                        <div class="modal-body">
                            <div class="col-md-12" id="fire">
                                <label class="font-weight-bold col-md-5">File: </label>
                                <div class="progress  col-md-6 prog_set" id="">
                                    <div class="progress-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                                        id="progress0">
                                    </div>
                                </div>
                                <input id="po_attachment" type="file" onclick="fget(this, ok)" max="1"
                                    class="form-control" name="">
                                <input type="hidden" name="file" id="upic0" class="upic" required>
                                <input type="hidden" name="type" value="2">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-success">Submit</button>
                        </div>

                    </form>
                </div>

            </div>
        </div>

        <div class="modal fade" id="upload_server" role="dialog">
            <div class="modal-dialog modal-lg">

                <!-- Modal content-->
                <div class="modal-content" id="upload_server_content">


                </div>

            </div>
        </div>

        <!-- Remove Production Files Modal -->
        <div class="modal fade" id="removeProductionFilesModal" role="dialog">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Remove Production Files</h4>
                    </div>
                    <div class="modal-body">
                        <p>What would you like to delete?</p>
                        <form id="removeProductionFilesForm">
                            <div class="form-group">
                                <label style="cursor: pointer;">
                                    <input type="checkbox" name="delete_type[]" value="server" id="deleteServer">
                                    Server File
                                </label>
                            </div>
                            <div class="form-group">
                                <label style="cursor: pointer;">
                                    <input type="checkbox" name="delete_type[]" value="cloud" id="deleteCloud">
                                    Cloud Files (Firebase)
                                </label>
                            </div>
                            <input type="hidden" id="removeProductionId" name="production_id" value="">
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" id="confirmRemoveFiles">Remove</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Firebase Upload Modal -->
        <div class="modal fade" id="firebaseUploadModal" role="dialog">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Upload Artwork to Cloud (Firebase)</h4>
                    </div>
                    <div class="modal-body">
                        <div class="fire" data-dir="cloud-source-files"
                            data-options='{"disableSubmitBtn": false, "disableToastr": false}'>
                            <div class="form-group">
                                <label for="firebaseFileInput">Select File(s):</label>
                                <input type="file" class="form-control" id="firebaseFileInput" multiple
                                    accept=".zip,.rar,.7z,.tar,.gz,.bz2">
                                <small class="form-text text-muted">Allowed formats: ZIP, RAR, 7Z, TAR, GZ, BZ2</small>
                            </div>
                            <div class="form-group" style="display: none;">
                                <input type="range" class="form-control" id="progressBar" min="0" max="100"
                                    value="0" style="width: 100%;">
                            </div>
                            <div class="form-group" style="display: none;">
                                <input type="hidden" class="image-url-input" id="firebaseUrlInput">
                            </div>
                            <div id="fileList" class="mb-3"></div>
                            <div id="uploadProgressContainer" style="display: none;">
                                <label>Upload Progress:</label>
                                <div class="progress">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                                        style="width: 0%" id="uploadProgressBarDisplay">
                                        0%
                                    </div>
                                </div>
                                <div id="uploadStatus" class="mt-2"></div>
                            </div>
                            <div id="uploadedFiles" class="mt-3"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-success" id="startFirebaseUpload">Upload to Firebase</button>
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" id="productionUrl" value="{{ url('admin/productions') }}">

        <!-- Reverse QC Modal -->
<div class="modal fade" id="reverseQcModal" >
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="reverseQcModalLabel">Reverse QC for <span id="reverseQcOrderRef"></span></h4>
            </div>
            <form id="reverseQcForm">
                <div class="modal-body">
                    <input type="hidden" id="artworkId" name="artwork_id" value="">
                    
                    <div class="form-group">
                        <label for="comments">Comments:</label>
                        <input type="text" class="form-control" id="comments" name="comments" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Fault:</label>
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="fault" value="agent"> Agent
                            </label>
                        </div>
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="fault" value="customer"> Customer
                            </label>
                        </div>
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="fault" value="designer"> Designer
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- QC Reverse Logs Modal -->
<div class="modal fade" id="qcLogsModal" tabindex="-1" role="dialog" aria-labelledby="qcLogsModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="qcLogsModalLabel">QC Reverse Logs</h4>
            </div>
            <div class="modal-body">
                <div id="qcLogsContent">
                    <div class="text-center">
                        <i class="fa fa-spinner fa-spin fa-3x"></i>
                        <p>Loading...</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

    @include('vendor.voyager.pdf.change-password-modal')
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')



    <script>
        const productionUrl = document.getElementById("productionUrl").value

        // Refresh table function
        function refreshTable(filter = null) {
            const tableContainer = $('#tableContainer');
            tableContainer.html('<div class="text-center" style="padding: 20px;"><div class="loading-spinner"><i class="voyager-refresh"></i></div><p style="margin-top: 10px;">Loading table data...</p></div>');

            const dateFilters = $('#date_filter').val();
            const ajaxData = {
                date_filter: dateFilters
            };

            // Add filter parameter if provided
            if (filter) {
                ajaxData.filter = filter;
            }

            $.ajax({
                url: '/admin/productions/get/table-data',
                type: 'GET',
                data: ajaxData,
                success: function(response) {
                    tableContainer.html(response);
                    // Reinitialize DataTable if it exists
                    if ($.fn.DataTable.isDataTable('#example')) {
                        $('#example').DataTable().destroy();
                    }
                    $('#example').DataTable({
                        "order": false,
                        "pageLength": 25
                    });
                },
                error: function(xhr, status, error) {
                    tableContainer.html('<div class="alert alert-danger">Error loading table data. Please try again.</div>');
                    console.error('Error loading table:', error);
                }
            });
        }

        // Refresh button click handler
        $('#refreshTableBtn').on('click', function() {
            refreshTable();
        });

        // Load table on document ready
        $(document).ready(function() {
            refreshTable();
        });

        $('.copyLink').click(function() {
            const dataAction = $(this).data('action');
            navigator.clipboard.writeText(dataAction)
                .then(function() {
                    console.log('data-action copied successfully!');
                })
                .catch(function(error) {
                    console.error('Failed to copy data-action:', error);
                });
        });



        $(document).on('change', '.changestatus', function() {
            var selection = $(this).find('option:selected');

            // var pasting = selection.data('pasting');
            var resourceId = selection.data('id');
            var newStatus = $(this).val();
            if (newStatus == "") {
                alert("Please Select Status");
            } else {
                if (confirm("Are you sure you want to Approved?")) {
                    $.ajax({
                        url: '/admin/productions/' + resourceId + '/status',
                        type: 'post',
                        data: {
                            status: newStatus,
                        },
                        success: function(response) {
                            refreshTable();
                        },
                        error: function(xhr, status, error) {
                            console.log("error", error)
                        }
                    });
                } else {
                    $(this).val("");
                    console.log("Cancel clicked");
                }
            }


        });

        $(document).ready(function() {
            $('.all').click(function() {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    $('.designermain').prop('checked', true)

                } else {
                    $('.designermain').prop('checked', false)
                }
                show1();

            });
            $('.all2').click(function() {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    $('.salesmain').prop('checked', true)
                } else {
                    $('.salesmain').prop('checked', false)
                }
                show2();


            })
            $('.check_status').click(function() {
                $('.all').prop('checked', false)
                show1();

                console.log('ok check');
            });
            $('.check_status2').click(function() {
                $('.all').prop('checked', false)
                show2();


            })
        });
        $(document).ready(function() {
            $('.deleteCustom').click(function() {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })

        function show1() {
            $('.check_status2').prop('checked', false);
            $('.check_status').each(function(index) {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).show();
                    console.log("show " + name)

                } else {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).hide();
                    console.log("hide " + name)
                }
            });
        }

        function show2() {
            $('.check_status').prop('checked', false);
            $('.check_status2').each(function(index) {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).show();
                    console.log("show " + name)

                } else {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).hide();
                    console.log("hide " + name)
                }
            });
        }

        $(document).on('click', '.file_upload_btn', function() {
            var id = $(this).data('id');
            var url = "/admin/pdf/upload-file/" + id;
            $('#uploadFileForm').attr('action', url);
            $('#fileUploadModal').modal();
        })

        $(document).on('click', '.upload-server', function() {
            // let encryptedID;
            var is_admin = $('#admincheck').val();
            var user_id = $('#user_id').val();
            var ap_status = $(this).attr('data-action')

            var id = $(this).data('id');
            var randomPrefix = generateRandomNumber();
            var modifiedID = randomPrefix.toString() + id.toString() + randomPrefix.toString();
            var encryptedID = encryptNumber(parseInt(modifiedID));
            console.log(encryptedID)
            if (is_admin == 1) {
                encryptedID = encryptedID + '7689'
            } else {
                // encryptedID=encryptedID+'5148'
                encryptedID = encryptedID + '7689'
            }
            console.log(encryptedID)
            encryptedID = encryptedID + '-' + user_id

            var url = 'http://upload.print247.us?token=' + encryptedID;

            // Replace "https://" with "http://"
            url = url.replace("https://", "http://");

            window.open(url, '_blank');
        });

        function generateRandomNumber() {
            return Math.floor(1000 + Math.random() * 9000);
        }


        function encryptNumber(number) {
            return number * 66;
        }
        $(document).ready(function() {
            $('.table').DataTable({
                // "order": false,
                "order": [
                    [0, "desc"]
                ],
                "pageLength": 25
                // "order": [[ 1, "asc" ]]
            });
        });

        // Firebase Upload Functionality using existing uploadFileToFireBase function
        let currentProductionId = null;

        // Handle button click to open modal
        $(document).on('click', '.upload-server-cloud', function() {
            currentProductionId = $(this).data('id');
            $('#firebaseFileInput').val('');
            $('#fileList').empty();
            $('#uploadProgressContainer').hide();
            $('#uploadedFiles').empty();
            $('#uploadStatus').empty();
            $('#progressBar').val(0);
            $('#firebaseUrlInput').val('');
            $('#firebaseUploadModal').modal('show');
        });

        // Handle file selection - show file list
        $('#firebaseFileInput').on('change', function() {
            const files = Array.from(this.files);
            if (files.length === 0) {
                $('#fileList').empty();
                return;
            }

            let fileListHtml = '<div class="list-group">';
            files.forEach((file, index) => {
                const fileSize = (file.size / 1024 / 1024).toFixed(2);
                const fileExtension = file.name.split('.').pop().toLowerCase();
                const allowedExtensions = ['zip', 'rar', '7z', 'tar', 'gz', 'bz2'];
                const isValid = allowedExtensions.indexOf(fileExtension) !== -1;

                fileListHtml += `
                    <div class="list-group-item ${!isValid ? 'list-group-item-danger' : ''}">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong>${file.name}</strong>
                                <small class="text-muted"> (${fileSize} MB)</small>
                                ${!isValid ? '<br><small class="text-danger">Invalid file type. Allowed: ' + allowedExtensions.join(', ') + '</small>' : ''}
                            </div>
                        </div>
                    </div>
                `;
            });
            fileListHtml += '</div>';
            $('#fileList').html(fileListHtml);
        });

        // Monitor progress bar and update display
        let progressInterval = null;

        function startProgressMonitoring() {
            $('#uploadProgressContainer').show();
            progressInterval = setInterval(function() {
                const progress = parseInt($('#progressBar').val()) || 0;
                $('#uploadProgressBarDisplay').css('width', progress + '%').text(progress + '%');
            }, 100);
        }

        function stopProgressMonitoring() {
            if (progressInterval) {
                clearInterval(progressInterval);
                progressInterval = null;
            }
        }

        // Upload files to Firebase using existing function
        $('#startFirebaseUpload').on('click', function() {
            const fileInput = document.getElementById('firebaseFileInput');

            if (!fileInput.files || fileInput.files.length === 0) {
                toastr.error('Please select at least one file to upload.');
                return;
            }

            // Validate file types
            const files = Array.from(fileInput.files);
            const allowedExtensions = ['zip', 'rar', '7z', 'tar', 'gz', 'bz2'];
            const invalidFiles = files.filter(file => {
                const ext = file.name.split('.').pop().toLowerCase();
                return allowedExtensions.indexOf(ext) === -1;
            });

            if (invalidFiles.length > 0) {
                toastr.error('Invalid file type(s). Only ' + allowedExtensions.join(', ') + ' are allowed.');
                return;
            }

            const uploadButton = $(this);
            uploadButton.prop('disabled', true).text('Uploading...');
            $('#uploadStatus').html('<div class="alert alert-info">Starting upload...</div>');
            startProgressMonitoring();

            // Use existing uploadFileToFireBase function
            uploadFileToFireBase(fileInput)
                .then(function(urls) {
                    stopProgressMonitoring();
                    $('#uploadProgressBarDisplay').css('width', '100%').text('100%');

                    // Handle single URL or array of URLs
                    const urlArray = Array.isArray(urls) ? urls : [urls];

                    // Display success message and download links
                    let linksHtml =
                        '<div class="alert alert-success"><h5>Uploaded Files:</h5><ul class="list-group">';
                    files.forEach((file, index) => {
                        const url = urlArray[index] || urlArray[0];
                        linksHtml += `<li class="list-group-item">
                            <strong>${file.name}</strong><br>
                            <a href="${url}" target="_blank" class="btn btn-sm btn-primary mt-1">Download</a>
                        </li>`;
                    });
                    linksHtml += '</ul></div>';
                    $('#uploadedFiles').html(linksHtml);
                    $('#uploadStatus').html(
                        '<div class="alert alert-success">All files uploaded successfully!</div>');

                    // Send URLs to server
                    sendUrlsToServer(urlArray);

                    uploadButton.prop('disabled', false).text('Upload to Firebase');
                })
                .catch(function(error) {
                    stopProgressMonitoring();
                    console.error('Upload error:', error);
                    $('#uploadStatus').html('<div class="alert alert-danger">Error uploading files: ' + (error
                        .message || 'Unknown error') + '</div>');
                    uploadButton.prop('disabled', false).text('Upload to Firebase');
                });
        });

        // Handle remove production files button click
        $(document).on('click', '.remove-production-files', function() {
            const productionId = $(this).data('id');
            $('#removeProductionId').val(productionId);
            $('#deleteServer').prop('checked', false);
            $('#deleteCloud').prop('checked', false);
            $('#removeProductionFilesModal').modal('show');
        });

        // Confirm remove production files
        $('#confirmRemoveFiles').on('click', function() {
            const deleteTypes = [];
            if ($('#deleteServer').is(':checked')) {
                deleteTypes.push('server');
            }
            if ($('#deleteCloud').is(':checked')) {
                deleteTypes.push('cloud');
            }

            if (deleteTypes.length === 0) {
                alert('Please select at least one file type to delete.');
                return;
            }

            const productionId = $('#removeProductionId').val();
            const button = $(this);
            button.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: '/admin/productions/' + productionId + '/remove-production-files',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    delete_type: deleteTypes,
                    production_id: productionId
                },
                success: function(response) {
                    $('#removeProductionFilesModal').modal('hide');
                    toastr.success('Files removed successfully!');
                    refreshTable();
                },
                error: function(xhr, status, error) {
                    console.error('Error removing files:', error);
                    toastr.error('Error removing files. Please try again.');
                },
                complete: function() {
                    button.prop('disabled', false).text('Delete');
                }
            });
        });

        // Send download URLs to server
        function sendUrlsToServer(urls) {
            $.ajax({
                url: '/admin/productions/' + currentProductionId + '/save-firebase-urls',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    urls: urls,
                    production_id: currentProductionId
                },
                success: function(response) {
                    console.log('URLs saved successfully:', response);
                    $('#uploadStatus').html(
                        '<div class="alert alert-success">Files uploaded and saved successfully!</div>');
                    setTimeout(function() {
                        $('#firebaseUploadModal').modal('hide');
                        refreshTable();
                    }, 2000);
                },
                error: function(xhr, status, error) {
                    console.error('Error saving URLs:', error);
                    $('#uploadStatus').html(
                        '<div class="alert alert-warning">Files uploaded but there was an error saving to database. URLs: ' +
                        urls.join(', ') + '</div>');
                }
            });
        }


         // Open modal on Reverse QC button click
        $(document).on('click', '.reverse-qc-btn', function() {
            var artworkId = $(this).data('id');
            $('#artworkId').val(artworkId);
            const orderRef = $(this).data('order');
            $('#reverseQcOrderRef').text(orderRef);
            $('#reverseQcModal').modal('show');
        });

        // Handle form submission
        $(document).on('submit', '#reverseQcForm', function(e) {
            e.preventDefault();
            
            var artworkId = $('#artworkId').val();
            var comments = $('#comments').val();
            var faults = [];
            
            // Get all checked fault checkboxes
            $('input[name="fault"]:checked').each(function() {
                faults.push($(this).val());
            });
            
            // Validate at least one fault is selected
            if (faults.length === 0) {
                alert('Please select at least one fault option');
                return;
            }
            
            // Send AJAX request
            $.ajax({
                url: '/admin/productions/reverse-qc/' + artworkId,
                type: 'POST',
                data: {
                    comments: comments,
                    faults: faults,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if(response.status === 'success') {
                        toastr.success(response.message || 'QC reversed successfully');
                        $('#reverseQcModal').modal('hide');
                        $('#reverseQcForm')[0].reset();
                        refreshTable();
                    } else {
                        toastr.error(response.message || 'An error occurred');
                    }
                },
                error: function(xhr, status, error) {
                    toastr.error('An error occurred: ' + error);
                }
            });
        });

        // Reset form when modal is closed
        $(document).on('hidden.bs.modal', '#reverseQcModal', function() {
            $('#reverseQcForm')[0].reset();
        });


        $(document).on('click', '.view-qc-logs-btn', function() {
            var artworkId = $(this).data('id');
            var serial = $(this).data('serial');
            var _order = $(this).data('order');
            
            $('#qcLogsModalLabel').text('QC Reverse Logs - ' + _order);
            $('#qcLogsContent').html('<div class="text-center"><i class="fa fa-spinner fa-spin fa-3x"></i><p>Loading...</p></div>');
            $('#qcLogsModal').modal('show');
            
            // Fetch logs via AJAX
            $.ajax({
                url: '/admin/productions/qc-logs/' + artworkId,
                type: 'GET',
                success: function(response) {
                    if(response.success) {
                        var logsHtml = '<table class="table table-bordered table-striped">';
                        logsHtml += '<thead><tr><th>Date</th><th>User</th><th>Comments</th><th>Faults</th></tr></thead><tbody>';
                        
                        if(response.logs && response.logs.length > 0) {
                            response.logs.forEach(function(log) {
                                logsHtml += '<tr>';
                                logsHtml += '<td>' + log.created_at + '</td>';
                                logsHtml += '<td>' + log.user_name + '</td>';
                                logsHtml += '<td>' + log.comments + '</td>';
                                logsHtml += '<td>' + log.faults + '</td>';
                                logsHtml += '</tr>';
                            });
                        } else {
                            logsHtml += '<tr><td colspan="4" class="text-center">No logs found</td></tr>';
                        }
                        
                        logsHtml += '</tbody></table>';
                        $('#qcLogsContent').html(logsHtml);
                    } else {
                        $('#qcLogsContent').html('<div class="alert alert-danger">' + (response.message || 'Error loading logs') + '</div>');
                    }
                },
                error: function(xhr) {
                    $('#qcLogsContent').html('<div class="alert alert-danger">Error loading logs</div>');
                }
            });
        });


        
        $('#qcLogsModal').on('hidden.bs.modal', function() {
            $('#qcLogsContent').html('<div class="text-center"><i class="fa fa-spinner fa-spin fa-3x"></i><p>Loading...</p></div>');
        });

        // Create Combination (Folding Carton only) for admin/create_combination
        window.__createCombinationFromProduction = function(el) {
            try {
                var $button = $(el);
                var orderId = $button.data('order-id');

                if (!orderId) {
                    if (window.toastr) {
                        toastr.error('Order not found for this row');
                    } else {
                        alert('Order not found for this row');
                    }
                    return false;
                }
                if (!confirm('Create combination for this order?')) {
                    return false;
                }

                $button.prop('disabled', true).text('Creating...');

                $.ajax({
                    url: '/admin/portal-complete-orders/' + orderId + '/create-combination',
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response && response.status === 'success') {
                            if (window.toastr) {
                                toastr.success(response.message || 'Combination created successfully');
                            } else {
                                alert(response.message || 'Combination created successfully');
                            }
                            refreshTable();
                        } else {
                            var errMsg = (response && response.message) ? response.message : 'Could not create combination';
                            if (window.toastr) {
                                toastr.error(errMsg);
                            } else {
                                alert(errMsg);
                            }
                            $button.prop('disabled', false).text('Create Combination');
                        }
                    },
                    error: function(xhr) {
                        var msg = 'An error occurred while creating the combination';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        if (window.toastr) {
                            toastr.error(msg);
                        } else {
                            alert(msg);
                        }
                        $button.prop('disabled', false).text('Create Combination');
                    }
                });
                return false;
            } catch (e) {
                alert('Create Combination JS error: ' + (e && e.message ? e.message : e));
                return false;
            }
        };

        $(document).on('click', '.create-combination-btn', function(e) {
            e.preventDefault();
            var orderId = $(this).data('order-id');
            var $button = $(this);

            if (!orderId) {
                if (window.toastr) {
                    toastr.error('Order not found for this row');
                } else {
                    alert('Order not found for this row');
                }
                return;
            }
            if (!confirm('Create combination for this order?')) {
                return;
            }

            $button.prop('disabled', true).text('Creating...');

            $.ajax({
                url: '/admin/portal-complete-orders/' + orderId + '/create-combination',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response && response.status === 'success') {
                        if (window.toastr) {
                            toastr.success(response.message || 'Combination created successfully');
                        } else {
                            alert(response.message || 'Combination created successfully');
                        }
                        refreshTable();
                    } else {
                        var errMsg = (response && response.message) ? response.message : 'Could not create combination';
                        if (window.toastr) {
                            toastr.error(errMsg);
                        } else {
                            alert(errMsg);
                        }
                        $button.prop('disabled', false).text('Create Combination');
                    }
                },
                error: function(xhr) {
                    var msg = 'An error occurred while creating the combination';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    if (window.toastr) {
                        toastr.error(msg);
                    } else {
                        alert(msg);
                    }
                    $button.prop('disabled', false).text('Create Combination');
                }
            });
        });

        $(document).on('click', '.send-order-to-colorwing-folding-btn', function(e) {
            e.preventDefault();
            var orderId = $(this).data('order-id');
            var $button = $(this);
            var originalText = $button.text();

            if (!orderId) {
                if (window.toastr) {
                    toastr.error('Order not found for this row');
                } else {
                    alert('Order not found for this row');
                }
                return;
            }
            if (!confirm('Send this Westcott folding carton order to Colorwing Folding?')) {
                return;
            }

            $button.prop('disabled', true).text('Sending...');

            $.ajax({
                url: '/admin/combinations/' + orderId + '/send-order-to-colorwing',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response && response.status === 'success') {
                        if (window.toastr) {
                            toastr.success(response.message || 'Order sent to Colorwing Folding');
                        } else {
                            alert(response.message || 'Order sent to Colorwing Folding');
                        }
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        }
                    } else {
                        var errMsg = (response && response.message) ? response.message : 'Could not send order';
                        if (window.toastr) {
                            toastr.error(errMsg);
                        } else {
                            alert(errMsg);
                        }
                        $button.prop('disabled', false).text(originalText);
                    }
                },
                error: function(xhr) {
                    var msg = 'An error occurred while sending order to Colorwing Folding';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    if (window.toastr) {
                        toastr.error(msg);
                    } else {
                        alert(msg);
                    }
                    $button.prop('disabled', false).text(originalText);
                }
            });
        });

    </script>

@include('vendor.voyager.pdf.change-password-script')
@stop
