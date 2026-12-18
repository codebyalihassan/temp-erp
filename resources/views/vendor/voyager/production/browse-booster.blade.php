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
                0% {
                    transform: rotate(0deg);
                }

                100% {
                    transform: rotate(360deg);
                }
            }

            .loading-spinner {
                display: inline-block;
                animation: spin 1s linear infinite;
            }

            .loading-spinner i {
                font-size: 24px;
                color: #007bff;
            }

            .task-status {
                display: flex;
                justify-content: center;
                align-items: center;
            }

            .task-status i {
                font-size: 27px;
                font-weight: bold;

            }

            .task-status .task-completed {
                color: #2ecc71;
                cursor: default;

            }

            .task-action {
                transition: transform 0.25s ease, color 0.25s ease;
                color: red;
                cursor: pointer;
            }

            /* Hover */
            .task-action:hover {
                transform: scale(1.15);
            }

            /* Loading spinner */
            .task-loading {
                animation: spin 0.8s linear infinite;
                color: #0d6efd;
            }

            /* Animations */
            @keyframes spin {
                from {
                    transform: rotate(0deg);
                }

                to {
                    transform: rotate(360deg);
                }
            }
            /* QR Code Column */
            .qr-code-card {
                width: 118px;
                margin: 0 auto;
                padding: 10px 10px 8px;
                background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
                transition: box-shadow 0.2s ease, transform 0.2s ease, border-color 0.2s ease;
            }

            .qr-code-card:hover {
                border-color: #cbd5e1;
                box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
                transform: translateY(-1px);
            }

            .qr-code-card__preview {
                position: relative;
                display: flex;
                align-items: center;
                justify-content: center;
                width: 96px;
                height: 96px;
                margin: 0 auto;
                padding: 8px;
                background: #fff;
                border: 1px solid #eef2f7;
                border-radius: 10px;
                cursor: pointer;
                overflow: hidden;
            }

            .qr-code-card__preview img {
                display: block;
                width: 80px !important;
                height: 80px !important;
                max-width: 80px !important;
                image-rendering: pixelated;
            }

            .qr-code-card__zoom {
                position: absolute;
                inset: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                background: rgba(15, 23, 42, 0.45);
                color: #fff;
                font-size: 18px;
                opacity: 0;
                transition: opacity 0.2s ease;
            }

            .qr-code-card__preview:hover .qr-code-card__zoom {
                opacity: 1;
            }

            .qr-code-card__meta {
                margin-top: 8px;
                font-size: 10px;
                line-height: 1.2;
                font-weight: 600;
                color: #64748b;
                text-align: center;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .qr-code-card__actions {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                margin-top: 8px;
            }

            .qr-code-card__btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 28px;
                height: 28px;
                padding: 0;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                background: #fff;
                color: #475569;
                font-size: 12px;
                line-height: 1;
                text-decoration: none !important;
                transition: all 0.15s ease;
            }

            .qr-code-card__btn:hover {
                color: #0f172a;
                border-color: #cbd5e1;
                background: #f8fafc;
                transform: translateY(-1px);
            }

            .qr-code-card__btn.copy-qr-btn:hover {
                color: #1d4ed8;
                border-color: #bfdbfe;
                background: #eff6ff;
            }

            .qr-code-card__btn.download-qr-svg-btn:hover {
                color: #047857;
                border-color: #a7f3d0;
                background: #ecfdf5;
            }

            .qr-code-card__btn.qr-open-link-btn:hover {
                color: #7c3aed;
                border-color: #ddd6fe;
                background: #f5f3ff;
            }

            .request-qr-wrap {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 4px;
            }

            .request-qr-btn {
                white-space: nowrap;
                font-size: 11px;
                padding: 4px 8px;
            }

            .request-qr-badge {
                display: inline-block;
                font-size: 11px;
                padding: 4px 8px;
                border-radius: 4px;
                background: #fef3c7;
                color: #92400e;
                border: 1px solid #fcd34d;
                white-space: nowrap;
            }

            /* QR Preview Modal */
            #qrPreviewModal .modal-dialog {
                width: 420px;
                max-width: calc(100vw - 24px);
            }

            #qrPreviewModal .modal-content {
                border-radius: 16px;
                overflow: hidden;
                box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);
                border: none;
            }

            #qrPreviewModal .modal-header {
                background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
                border-bottom: 1px solid #e2e8f0;
                padding: 16px 20px;
            }

            #qrPreviewModal .modal-title {
                font-size: 16px;
                font-weight: 700;
                color: #0f172a;
            }

            #qrPreviewModal .modal-body {
                padding: 28px 24px 24px;
                display: flex;
                flex-direction: column;
                align-items: center;
                background: #fff;
            }

            .qr-preview-container {
                padding: 18px;
                background: #fff;
                border-radius: 16px;
                box-shadow: inset 0 0 0 1px #e2e8f0, 0 10px 30px rgba(15, 23, 42, 0.06);
                margin-bottom: 20px;
            }

            .qr-preview-container img {
                width: 260px;
                height: 260px;
                display: block;
                image-rendering: pixelated;
            }

            .qr-modal-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                width: 100%;
                justify-content: center;
            }

            .qr-modal-actions .btn {
                min-width: 108px;
                padding: 10px 16px;
                border-radius: 10px;
                font-weight: 600;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                transition: all 0.2s ease;
            }

            .qr-modal-actions .btn:hover {
                transform: translateY(-1px);
                box-shadow: 0 6px 16px rgba(15, 23, 42, 0.12);
            }

            table.dataTable td .qr-code-card {
                vertical-align: middle;
            }
        </style>

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <i class="voyager-upload"></i>
                        File Approved
                        @if(checkUserRoles('it_department','design-manager'))
                        <button type="button" id="printProductionBtn" class="btn btn-default btn-sm" style="margin-left: 10px;">
                            <i class="voyager-printer"></i> Print
                        </button>
                        @endif
                        @if (checkUserRoles('admin', 'design-manager'))
                            <a href="{{ route('admin.colorwing-material-stock') }}" class="btn btn-default btn-sm" title="ColorWing Material Stock">
                                <i class="voyager-list"></i> ColorWing Material Stock
                            </a>
                        @endif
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
                        <div class="panel-body" style="padding-top: 5px;padding-bottom: 5px;">
                            @include('vendor.voyager.filters')
                        </div>
                        <div class="panel-body">
                            <ul class="nav nav-tabs" id="myTab"
                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                                @foreach ($tabs as $key => $tab)
                                    <li class="tab-filter" data-tab="{{ $key }}" style="margin-right: 10px;">
                                        <a data-toggle="tab" href="#pak{{ $key }}"
                                            style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">{{ $tab }}
                                            <span class="counter"
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"></span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="table-responsive">
                                <table id="customersTable" class="table table-hover">
                                    <thead>
                                        <tr>
                                            @foreach ($columns as $key => $column)
                                                <th data-key="{{ $key }}">
                                                    {{ $column }}
                                                </th>
                                            @endforeach
                                            <th data-key="actions" class="actions text-right">
                                                {{ __('voyager::generic.actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="custom-style-select"></tbody>

                                </table>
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
                            {{-- <div class="form-group">
                                <label style="cursor: pointer;">
                                    <input type="checkbox" name="delete_type[]" value="server" id="deleteServer">
                                    Server File
                                </label>
                            </div> --}}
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

                        <hr style="margin: 20px 0;">

                        <div id="skuRollSection" style="display: none;">
                            <h5 style="font-weight: 700; margin-bottom: 12px;">SKU Roll Details</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered table-condensed" id="skuRollTable">
                                    <thead>
                                        <tr>
                                            <th>SKU Name</th>
                                            <th style="width: 130px;">No. of Rolls</th>
                                            <th style="width: 130px;">Running Meter</th>
                                            <th style="width: 130px;">Web Width</th>
                                        </tr>
                                    </thead>
                                    <tbody id="skuRollTableBody">
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">Open upload to load SKU details.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <hr id="skuRollSectionDivider" style="margin: 20px 0; display: none;">

                        <div class="form-group" style="margin-bottom: 10px;">
                            <label style="font-weight: normal; cursor: pointer; margin-bottom: 0;">
                                <input type="checkbox" id="attachColorwingArtwork" value="1" style="margin-right: 6px;">
                                Attach another artwork for Colorwing
                            </label>
                        </div>

                        <div id="colorwingArtworkSection" style="display: none;">
                            <div class="fire" data-dir="productions"
                                data-options='{"disableSubmitBtn": true, "disableToastr": false}'>
                                <div class="form-group">
                                    <label for="colorwingArtworkFileInput">Colorwing Artwork File (PDF):</label>
                                    <input type="file" class="form-control" id="colorwingArtworkFileInput"
                                        accept=".pdf,application/pdf">
                                    <small class="form-text text-muted">Only PDF files are allowed.</small>
                                </div>
                                <div class="form-group" style="display: none;">
                                    <input type="range" class="form-control" id="progressBar" min="0" max="100"
                                        value="0" style="width: 100%;">
                                </div>
                                <div class="form-group" style="display: none;">
                                    <input type="hidden" class="image-url-input" id="colorwingArtworkUrlInput">
                                </div>
                                <div id="colorwingArtworkFileName" class="text-muted small"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-success" id="startFirebaseUpload">Upload to Firebase</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Colorwing Design File Modal -->
        <div class="modal fade" id="colorwingDesignFileModal" role="dialog">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Update Colorwing Design File</h4>
                    </div>
                    <div class="modal-body">
                        <div class="fire" data-dir="productions"
                            data-options='{"disableSubmitBtn": true, "disableToastr": false}'>
                            <div class="form-group">
                                <label for="colorwingDesignFileInput">Colorwing Design File (PDF):</label>
                                <input type="file" class="form-control" id="colorwingDesignFileInput"
                                    accept=".pdf,application/pdf">
                                <small class="form-text text-muted">Only PDF files are allowed.</small>
                            </div>
                            <div class="form-group" style="display: none;">
                                <input type="range" class="form-control" id="progressBar" min="0" max="100"
                                    value="0" style="width: 100%;">
                            </div>
                            <div class="form-group" style="display: none;">
                                <input type="hidden" class="image-url-input" id="colorwingDesignFileUrlInput">
                            </div>
                            <div id="colorwingDesignFileName" class="text-muted small"></div>
                        </div>
                        <div id="colorwingDesignUploadStatus" class="mt-2"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-success" id="startColorwingDesignUpload">Upload Design File</button>
                    </div>
                </div>
            </div>
        </div>

        <input type="hidden" id="productionUrl" value="{{ url('admin/productions') }}">

        <!-- Assign Mold Stock Modal -->
        <div class="modal fade" id="assignMoldStockModal" role="dialog">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Assign Mold Stock</h4>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted" style="margin-bottom: 20px;">Choose how mold stock should be handled for this order.</p>
                        <div id="moldStockChoiceButtons" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px;">
                            <button type="button" class="btn btn-default" id="moldStockUseFromStockBtn" style="flex: 1; min-width: 180px;">
                                Use from Stock
                            </button>
                            <button type="button" class="btn btn-default" id="moldStockDontUseBtn" style="flex: 1; min-width: 180px;">
                                Don't use from Stock
                            </button>
                        </div>

                        <div id="moldStockUseStep" style="display: none;">
                            <div class="form-group">
                                <label for="moldStockMoldSelect">Select Mold <span id="moldStockBlisterCountLabel"></span></label>
                                <select id="moldStockMoldSelect" class="form-control"></select>
                            </div>
                            <div id="moldStockNoMoldsAlert" class="alert alert-warning" style="display: none; margin-bottom: 15px;"></div>
                            <div id="moldStockInsufficientAlert" class="alert alert-danger" style="display: none; margin-bottom: 15px;"></div>
                            <div class="alert alert-info" style="margin-bottom: 15px;">
                                Available mold stock: <strong id="moldStockAvailableQty">0</strong>
                                &nbsp;|&nbsp;
                                Required for order: <strong id="moldStockRequiredQty">0</strong>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-condensed">
                                    <thead>
                                        <tr>
                                            <th>SKU Name</th>
                                            <th style="width: 120px;">Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody id="moldStockSkuTableBody">
                                        <tr>
                                            <td colspan="2" class="text-center text-muted">Loading...</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th class="text-right">Total Qty</th>
                                            <th id="moldStockTotalQty">0</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div class="form-group" style="margin-top: 15px;">
                                <label for="moldStockConfirmText" id="moldStockConfirmTextLabel">Enter confirmation text</label>
                                <input type="text" class="form-control" id="moldStockConfirmText"
                                    placeholder="Enter confirmation text" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-success" id="moldStockSubmitBtn" disabled>Submit</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Strip Details Modal -->
        <div class="modal fade" id="addStripDetailsModal" role="dialog">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">
                            Strip Details —
                            <span id="stripDetailsOrderNo"></span>
                        </h4>
                    </div>
                    <form id="addStripDetailsForm">
                        <div class="modal-body">
                            <input type="hidden" id="stripDetailsPdfId" value="">

                            <div class="form-group">
                                <label>Strip Size <span class="text-danger">*</span></label>
                                <div class="row">
                                    <div class="col-xs-5">
                                        <input type="number" step="0.01" min="0.01" class="form-control"
                                            id="stripLength" name="strip_length" placeholder="Length" required>
                                    </div>
                                    <div class="col-xs-2 text-center" style="padding-top: 8px; font-weight: 700;">X</div>
                                    <div class="col-xs-5">
                                        <input type="number" step="0.01" min="0.01" class="form-control"
                                            id="stripWidth" name="strip_width" placeholder="Width" required>
                                    </div>
                                </div>
                                <small class="text-muted">Length × Width</small>
                            </div>

                            <div class="form-group">
                                <label for="noOfStrips">No. of Strips <span class="text-danger">*</span></label>
                                <input type="number" min="1" step="1" class="form-control"
                                    id="noOfStrips" name="no_of_strips" placeholder="Enter number of strips" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-success" id="stripDetailsSubmitBtn">Save Strip Details</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Reverse QC Modal -->
        <div class="modal fade" id="reverseQcModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="reverseQcModalLabel">Reverse QC for <span id="reverseQcOrderRef"></span>
                        </h4>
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

        <div class="modal fade" id="colorwingRouteModal" tabindex="-1" role="dialog" aria-labelledby="colorwingRouteModalLabel">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="colorwingRouteModalLabel">Send to Colorwing?</h4>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="colorwingRoutePdfId" value="">
                        <p style="margin-bottom: 8px;"><strong>Order:</strong> <span id="colorwingRouteOrderRef"></span></p>
                        <p style="margin-bottom: 8px;"><strong>Job:</strong> <span id="colorwingRouteJob"></span></p>
                        <p style="margin-bottom: 0;"><strong>Customer:</strong> <span id="colorwingRouteCustomer"></span></p>
                        <p style="margin-top: 14px;">Yes sends one message to the Colorwing group. When logistics sends this order to production, the USA flag and Colorwing facility are applied and the order is sent to Colorwing.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" id="colorwingRouteNoBtn">No</button>
                        <button type="button" class="btn btn-success" id="colorwingRouteYesBtn" style="background-color: #0f766e;">Yes, Colorwing</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Approve Re-Order Info Modal -->
        <div class="modal fade" id="reorderApprovalModal" tabindex="-1" role="dialog" aria-labelledby="reorderApprovalModalLabel">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="reorderApprovalModalLabel">Approve Re-Order Info</h4>
                    </div>
                    <form id="reorderApprovalForm">
                        @csrf
                        <div class="modal-body">
                            <input type="hidden" id="reorderApprovalPdfId" name="pdf_id" value="">

                            <div class="form-group">
                                <label for="reorderApprovalOrderRef">Order No:</label>
                                <input type="text" class="form-control" id="reorderApprovalOrderRef" readonly
                                    style="background-color: #e9ecef; cursor: not-allowed;">
                            </div>

                            <div class="form-group">
                                <label for="reorderApprovalJobName">Job Name:</label>
                                <input type="text" class="form-control" id="reorderApprovalJobName" readonly
                                    style="background-color: #e9ecef; cursor: not-allowed;">
                            </div>

                            <div class="form-group">
                                <label for="reorderApprovalOldOrderNo">Old Order No:</label>
                                <input type="text" class="form-control" id="reorderApprovalOldOrderNo" readonly
                                    style="background-color: #e9ecef; cursor: not-allowed;">
                            </div>

                            <div class="form-group">
                                <label for="reorderApprovalRemarks">Re-Order Remarks:</label>
                                <textarea class="form-control" id="reorderApprovalRemarks" rows="4" readonly
                                    style="background-color: #e9ecef; cursor: not-allowed;"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-success" id="approveReorderBtn">Approve</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Re-Order Info Modal -->
        <div class="modal fade" id="reorderInfoModal" tabindex="-1" role="dialog" aria-labelledby="reorderInfoModalLabel">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="reorderInfoModalLabel">Re-Order Info</h4>
                    </div>
                    <form id="reorderInfoForm">
                        @csrf
                        <div class="modal-body">
                            <input type="hidden" id="reorderOrderId" name="order_id" value="">
                            
                            <div class="form-group">
                                <label for="reorderOldOrderNo">Old Order No:</label>
                                <input type="text" class="form-control" id="reorderOldOrderNo" readonly style="background-color: #e9ecef; cursor: not-allowed;">
                            </div>
                            
                            <div class="form-group">
                                <label for="reorderRemarks">Re-Order Remarks:</label>
                                <textarea class="form-control" id="reorderRemarks" name="remarks" rows="4" placeholder="Enter Re-Order Remarks..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary" id="saveReorderRemarksBtn">Save Changes</button>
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

        <!-- QR Preview Modal -->
        <div class="modal fade" id="qrPreviewModal" tabindex="-1" role="dialog" aria-labelledby="qrPreviewModalLabel">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="qrPreviewModalLabel">QR Code Preview - <span id="modal-order-no"></span></h4>
                    </div>
                    <div class="modal-body">
                        <div class="qr-preview-container">
                            <div id="modal-qr-image"></div>
                        </div>
                        <div class="qr-modal-actions">
                            <button type="button" class="btn btn-primary modal-copy-qr">
                                <i class="fas fa-copy"></i> Copy
                            </button>
                            <button type="button" class="btn btn-info modal-download-png">
                                <i class="fas fa-image"></i> PNG
                            </button>
                            <button type="button" class="btn btn-success modal-download-svg">
                                <i class="fas fa-file-code"></i> SVG
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('vendor.voyager.pdf.keyword-scan')
        @include('vendor.voyager.pdf.change-password-modal')
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')



    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>

    <script>
        const activeTabKey = getUrlPrefix() + '_tab';

        let dataTable;

        const printColumns = [
            { key: 'representative', label: 'Representative' },
            { key: 'customer', label: 'Customer' },
            { key: 'job', label: 'Job' },
            { key: 'designer', label: 'Designer' },
            { key: 'created_at', label: 'Created At' },
            { key: 'approved_at', label: 'Approved At' },
            { key: 'comments', label: 'Comments' },
        ];

        function stripHtml(html) {
            if (html == null || html === '') return '';
            const tmp = document.createElement('div');
            tmp.innerHTML = html;
            return (tmp.textContent || tmp.innerText || '').trim();
        }

        function getProductionTableAjaxParams() {
            const urlParams = new URLSearchParams(window.location.search);
            const params = {
                tab: localStorage.getItem(activeTabKey) || $('.tab-filter.active').data('tab') || 'all',
                date_filter: localStorage.getItem(activeTabKey + 'date_filter') || $('#date_filter').val() || '',
                customer_filter: localStorage.getItem(activeTabKey + 'customer_filter') || $('#customer_filter')?.val() || 'all',
                sale_rep_filter: localStorage.getItem(activeTabKey + 'representative_filter') || $('#representative_filter')?.val() || 'all',
                designer_filter: localStorage.getItem(activeTabKey + 'designer_filter') || $('#designer_filter')?.val() || 'all',
                product_filter: localStorage.getItem(activeTabKey + 'products_filter') || $('#products_filter')?.val() || 'all',
                type_filter: localStorage.getItem(activeTabKey + 'type_filter') || $('#type_filter')?.val() || 'all',
                hide_testing: localStorage.getItem(activeTabKey + 'hide_testing_filter') || '0',
                start: 0,
                length: 99999,
                draw: 1,
                for_print: 1,
                'search[value]': '',
            };
            if (params.date_filter === 'custom') {
                params.from_date = localStorage.getItem(activeTabKey + 'custom_from_date');
                params.to_date = localStorage.getItem(activeTabKey + 'custom_to_date');
            }
            urlParams.forEach((value, key) => {
                params[key] = value;
            });
            if (dataTable) {
                const searchVal = dataTable.search();
                if (searchVal && searchVal.trim().length >= 3) {
                    params['search[value]'] = searchVal.trim();
                }
            }
            const searchWithRefNo = document.getElementById('ref_no_search');
            if (searchWithRefNo && searchWithRefNo.value.trim().length > 0) {
                params['search[value]'] = searchWithRefNo.value.trim();
                params.searchWithRefNo = 1;
            }
            return params;
        }

        function printProductionTable() {
            const $btn = $('#printProductionBtn');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Loading...');

            const urlParams = new URLSearchParams(window.location.search);
            $.ajax({
                url: '/admin/productions/get/table-data?' + urlParams.toString(),
                type: 'GET',
                data: getProductionTableAjaxParams(),
                success: function(json) {
                    const colWidths = {
                        representative: '9%',
                        customer: '14%',
                        job: '20%',
                        designer: '8%',
                        created_at: '10%',
                        approved_at: '10%',
                        comments: '29%',
                    };
                    let colgroup = '<colgroup>';
                    printColumns.forEach(col => {
                        colgroup += '<col style="width:' + (colWidths[col.key] || '10%') + '">';
                    });
                    colgroup += '</colgroup>';

                    let tableHtml = '<table class="print-table">' + colgroup + '<thead><tr>';
                    printColumns.forEach(col => {
                        tableHtml += '<th class="col-' + col.key + '">' + col.label + '</th>';
                    });
                    tableHtml += '</tr></thead><tbody>';
                    (json.data || []).forEach(row => {
                        tableHtml += '<tr>';
                        printColumns.forEach(col => {
                            const raw = row[col.key] != null ? String(row[col.key]) : '';
                            const cell = raw.indexOf('<') !== -1 ? stripHtml(raw) : raw;
                            tableHtml += '<td class="col-' + col.key + '">' + $('<div>').text(cell).html() + '</td>';
                        });
                        tableHtml += '</tr>';
                    });
                    tableHtml += '</tbody></table>';

                    const printStyles = [
                        '@page{size:landscape;margin:6mm}',
                        '*{box-sizing:border-box}',
                        'body{font-family:Arial,Helvetica,sans-serif;margin:0;padding:6px 8px;color:#111;font-size:8px}',
                        'h2{margin:0 0 4px;font-size:11px;font-weight:700}',
                        'table.print-table{border-collapse:collapse;width:100%;table-layout:fixed}',
                        'th,td{border:1px solid #999;padding:2px 4px;font-size:7.5px;line-height:1.15;vertical-align:top;text-align:left;overflow:hidden;word-wrap:break-word;word-break:break-word}',
                        'th{background:#e8e8e8;font-weight:700;font-size:7px;white-space:nowrap;padding:3px 4px}',
                        'td.col-created_at,td.col-approved_at,th.col-created_at,th.col-approved_at{font-size:7px;white-space:nowrap;font-variant-numeric:tabular-nums;color:#333}',
                        'td.col-job{font-weight:500}',
                        'td.col-comments{font-size:7px}',
                        'tbody tr:nth-child(even){background:#f5f5f5}',
                        '@media print{body{padding:0}h2{margin-bottom:3px}thead{display:table-header-group}tr{page-break-inside:avoid}}',
                    ].join('');

                    const printWin = window.open('', '_blank');
                    printWin.document.write(
                        '<!DOCTYPE html><html><head><title>File Approved</title>' +
                        '<style>' + printStyles + '</style>' +
                        '</head><body><h2>File Approved</h2>' + tableHtml + '</body></html>'
                    );
                    printWin.document.close();
                    setTimeout(function() {
                        printWin.focus();
                        printWin.print();
                        printWin.close();
                    }, 300);
                },
                error: function() {
                    alert('Failed to load data for printing.');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        }

        $(document).ready(function() {
            console.log('Document ready, starting initialization...');
            $('#printProductionBtn').on('click', printProductionTable);
            try {
                // Initialize everything
                initializeDataTable();
            } catch (error) {
                console.error('Error during initialization:', error);
                console.error('Error stack:', error.stack);
            }
        });
        // Function to show error row in table
        function showErrorRow(xhr, error, thrown) {
            // Stop DataTables processing
            if (typeof dataTable !== 'undefined' && dataTable) {
                dataTable.processing = false;
            }

            // Re-enable all tabs on error
            $(".tab-filter").removeClass("disabled").css({
                'pointer-events': 'auto',
                'opacity': '1',
                'cursor': 'pointer'
            });

            // Clear tbody first
            const tbody = $('#customersTable tbody');
            tbody.empty();

            // Show error row in table
            let errorMessage = 'Unknown error occurred';
            if (!xhr || xhr.status === 0) {
                errorMessage = 'Network error. Please check your connection.';
            } else if (xhr.status >= 400 && xhr.status < 500) {
                errorMessage = `Client Error ${xhr.status}: ${xhr.statusText || error || 'Bad Request'}`;
            } else if (xhr.status >= 500) {
                errorMessage = `Server Error ${xhr.status}: ${xhr.statusText || error || 'Internal Server Error'}`;
            } else {
                errorMessage = `Error ${xhr.status}: ${xhr.statusText || error || thrown || 'Unknown error'}`;
            }

            // Get column count dynamically
            const columnCount = $('#customersTable thead th').length;

            const errorRow = `<tr class="error-row" style="background-color: #f8d7da !important;">
        <td colspan="${columnCount}" style="text-align: center; padding: 20px; color: #dc3545; background-color: #f8d7da; border: 1px solid #f5c6cb;">
            <i class="voyager-warning" style="font-size: 24px; margin-right: 10px;"></i>
            <strong>Error loading data:</strong> ${errorMessage}
            <br>
            <small style="color: #721c24; margin-top: 5px; display: block;">
                Please try refreshing the page or contact support if the issue persists.
            </small>
        </td>
    </tr>`;

            tbody.html(errorRow);
        }

        // Initialize DataTable
        function initializeDataTable() {
            console.log('Starting DataTable initialization...');

            const urlParams = new URLSearchParams(window.location.search);
            const urlParamsArray = [];
            urlParams.forEach((value, key) => {
                urlParamsArray.push(`${key}=${value}`);
            });
            const url = `/admin/productions/get/table-data?${urlParams.toString()}`;
            console.log("url", url);

            console.log('Getting columns...');
            const columns = getDataTableColumns();
            
            // Inject QR Code renderer for developers
            function escapeQrAttr(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;')
                    .replace(/</g, '&lt;');
            }

            columns.forEach(col => {
                if (col.data === 'qr_code') {
                    col.render = function(data, type, row) {
                        if (data && data.data) {
                            try {
                                const qr = qrcode(0, 'H');
                                qr.addData(data.data);
                                qr.make();
                                const imgTag = qr.createImgTag(4, 2);
                                const serialLabel = data.serial ? ('#' + data.serial) : (data.order_no || 'QR');
                                const safeContent = escapeQrAttr(data.data);
                                const safeSerial = escapeQrAttr(data.serial || '');
                                const safeOrderNo = escapeQrAttr(data.order_no || '');

                                return `<div class="qr-code-card qr-code-container"
                                            data-content="${safeContent}"
                                            data-serial="${safeSerial}"
                                            data-order-no="${safeOrderNo}">
                                        <div class="qr-code-card__preview qr-preview-trigger" title="Click to preview">
                                            ${imgTag}
                                            <span class="qr-code-card__zoom"><i class="fas fa-search-plus"></i></span>
                                        </div>
                                        <div class="qr-code-card__meta" title="${safeOrderNo || safeSerial}">${serialLabel}</div>
                                        <div class="qr-code-card__actions">
                                            <button type="button" class="qr-code-card__btn copy-qr-btn" title="Copy image">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                            <button type="button" class="qr-code-card__btn download-qr-svg-btn" title="Download SVG">
                                                <i class="fas fa-download"></i>
                                            </button>
                                            <a href="${safeContent}" target="_blank" rel="noopener noreferrer"
                                               class="qr-code-card__btn qr-open-link-btn" title="Open QR link">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </div>
                                    </div>`;
                            } catch (e) {
                                console.error('QR Generation Error:', e);
                                return '<span class="text-danger">Error</span>';
                            }
                        }

                        if (data && data.view_qrs && data.view_url) {
                            const safeViewUrl = escapeQrAttr(data.view_url);
                            return `<div class="request-qr-wrap">
                                        <a href="${safeViewUrl}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn btn-xs btn-info view-qrs-btn"
                                           title="View QRs"
                                           style="background-color: #00bcd4; font-size: 10px; padding: 2px 6px; line-height: 1.3;">
                                            <i class="fas fa-qrcode"></i> View QRs
                                        </a>
                                    </div>`;
                        }

                        if (data && data.request && data.artwork_id) {
                            if (parseInt(data.need_qr, 10) === 1) {
                                return `<div class="request-qr-wrap">
                                            <span class="request-qr-badge" title="QR already requested">
                                                <i class="fas fa-check"></i> Requested
                                            </span>
                                        </div>`;
                            }

                            return `<div class="request-qr-wrap">
                                        <button type="button"
                                                class="btn btn-sm btn-warning request-qr-btn"
                                                data-id="${escapeQrAttr(data.artwork_id)}"
                                                title="Request QR for this job">
                                            <i class="fas fa-qrcode"></i> Request QR
                                        </button>
                                    </div>`;
                        }

                        return '<span class="text-muted">-</span>';
                    };
                }
            });

            console.log('Columns:', columns);

            console.log('About to create DataTable...');
            try {
                dataTable = $('#customersTable').DataTable({
                    processing: true,
                    serverSide: true, // Enable server-side processing for pagination
                    searchDelay: 0, // We handle delay manually in custom handler
                    ajax: {
                        url: url,
                        type: 'GET',
                        data: function(d) {
                            // Get the current active tab dynamically each time
                            d.tab = localStorage.getItem(activeTabKey) || $('.tab-filter.active').data('tab') ||
                                'all';

                            // Get filter values from localStorage, fallback to input values if not in localStorage
                            d.date_filter = localStorage.getItem(activeTabKey + 'date_filter') || $(
                                '#date_filter').val() || '';
                            if (d.date_filter === 'custom') {
                                d.from_date = localStorage.getItem(activeTabKey + 'custom_from_date');
                                d.to_date = localStorage.getItem(activeTabKey + 'custom_to_date');
                            }
                            d.customer_filter = localStorage.getItem(activeTabKey + 'customer_filter') || $(
                                '#customer_filter')?.val() || 'all';
                            d.sale_rep_filter = localStorage.getItem(activeTabKey + 'representative_filter') ||
                                $('#representative_filter')?.val() || 'all';
                            d.designer_filter = localStorage.getItem(activeTabKey + 'designer_filter') ||
                                $('#designer_filter')?.val() || 'all';
                            d.product_filter = localStorage.getItem(activeTabKey + 'products_filter') ||
                                $('#products_filter')?.val() || 'all';
                            d.type_filter = localStorage.getItem(activeTabKey + 'type_filter') ||
                                $('#type_filter')?.val() || 'all';
                            d.hide_testing = localStorage.getItem(activeTabKey + 'hide_testing_filter') || '0';

                            // Prevent search if length < 3
                            if (d.search && d.search.value && d.search.value.trim().length < 3) {
                                d.search.value = '';
                            }
                            const searchWithRefNo = document.getElementById("ref_no_search");
                            if (searchWithRefNo && searchWithRefNo.value.trim().length > 0) {
                                d.search.value = searchWithRefNo.value;
                                d.searchWithRefNo = 1;
                            }
                        },
                        dataSrc: function(json) {
                            // This handles successful responses
                            if (json && json.data) {
                                return json.data;
                            }
                            return [];
                        },
                        xhr: function() {
                            const xhr = new window.XMLHttpRequest();
                            const originalXhr = xhr;
                            xhr.addEventListener('readystatechange', function() {
                                if (xhr.readyState === 4 && xhr.status !== 200) {
                                    setTimeout(function() {
                                        showErrorRow(originalXhr);
                                    }, 100);
                                }
                            });
                            return xhr;
                        },
                        error: function(xhr, error, thrown) {
                            console.error('DataTable AJAX Error:', error, thrown);
                            console.error('Response:', xhr.responseText);
                            console.error('Status:', xhr.status);
                            setTimeout(function() {
                                showErrorRow(xhr, error, thrown);
                            }, 100);
                        }
                    },

                    columns: columns, // Use the stored columns variable
                    order: [
                        [0, 'desc']
                    ],
                    pageLength: 25,
                    lengthMenu: [
                        [10, 25, 50, 100],
                        [10, 25, 50, 100]
                    ],
                    language: {
                        processing: '<div class="spinner-border spinner-border-sm" role="status"></div> Processing...',
                        emptyTable: "No Designs found",
                        info: "Showing _START_ to _END_ of _TOTAL_ Designs",
                        infoEmpty: "Showing 0 to 0 of 0 Designs",
                        infoFiltered: "(filtered from _MAX_ total Designs)",
                        lengthMenu: "Show _MENU_ Designs per page",
                        search: "Search:",
                        zeroRecords: "No matching Designs found"
                    },
                    columnDefs: [
                        {
                            targets: '_all',
                            createdCell: function(td, cellData, rowData, row, col) {
                                // Add key as class for easier targeting
                                const columns = $(this).DataTable().settings().init().columns;
                                if (columns[col] && columns[col].data) {
                                    $(td).addClass('col-' + columns[col].data);
                                }
                            }
                        }
                    ],
                    // Clear table when processing starts
                    preDrawCallback: function(settings) {
                        // Clear table when processing starts
                        if (settings.bProcessing || settings.ajax) {
                            $('#customersTable tbody').empty();
                        }
                    },
                    drawCallback: function(settings) {
                        // Re-enable all tabs after data is loaded
                        $(".tab-filter").removeClass("disabled").css({
                            'pointer-events': 'auto',
                            'opacity': '1',
                            'cursor': 'pointer'
                        });
                        const activeTab = localStorage.getItem(activeTabKey) ?? 'all';
                        $('.tab-filter').each(function(index, element) {
                            const tabName = $(element).data("tab");
                            if (tabName == activeTab) {
                                $(element).addClass("active");
                            } else {
                                $(element).removeClass("active");
                            }
                        });
                        // Reinitialize tooltips and other Bootstrap components
                        $('[data-bs-toggle="tooltip"]').tooltip();

                        // Debug: Log the data structure
                        console.log('DataTable settings:', settings);
                        if (settings.json && settings.json.data) {
                            const overAllCounts = settings.json.overAllCounts;
                            $(".tab-filter").each(function(index, tab) {
                                const tabData = $(tab).data("tab");
                                const count = overAllCounts[tabData] ?? 0;
                                $(tab).find("span.counter").text(count);
                            });
                        }
                    }
                });

                // Completely disable DataTable's default search input handling
                // We'll handle search manually to prevent double requests
                const searchInput = $('.dataTables_filter input').unbind(); // Unbind all events
                let searchTimeout;

                // Custom search handler - completely override DataTable's default
                searchInput.on('keyup', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();

                    const searchValue = $(this).val().trim();

                    clearTimeout(searchTimeout);

                    // If search term is less than 3 characters, don't perform search
                    if (searchValue.length > 0 && searchValue.length < 3) {
                        // Clear the DataTable search if one exists, but don't trigger new search
                        if (dataTable && dataTable.search() !== '') {
                            dataTable.search('').draw(false);
                        }
                        return false;
                    }

                    // If search term is 3 or more characters, perform search after a short delay
                    if (searchValue.length >= 3) {
                        searchTimeout = setTimeout(function() {
                            if (dataTable && dataTable.search() !== searchValue) {
                                dataTable.search(searchValue).draw();
                            }
                        }, 1000); // 500ms delay for debouncing
                    } else if (searchValue.length === 0) {
                        // If search is cleared, immediately clear the DataTable search
                        if (dataTable && dataTable.search() !== '') {
                            dataTable.search('').draw();
                        }
                    }

                    return false;
                });

                // Prevent DataTable's search event if length < 3
                $('#customersTable').off('search.dt').on('search.dt', function(e, settings) {
                    const searchValue = dataTable.search();
                    if (searchValue && searchValue.trim().length > 0 && searchValue.trim().length < 3) {
                        e.preventDefault();
                        e.stopPropagation();
                        dataTable.search('').draw(false);
                        return false;
                    }
                });

                console.log('DataTable created successfully');
            } catch (error) {
                console.error('Error creating DataTable:', error);
                console.error('Error stack:', error.stack);
            }
        }
        // Refresh DataTable
        function refreshTable() {
            if (dataTable) {
                dataTable.ajax.reload();
            }
        }

        $(document).on("click", ".tab-filter", function() {
            localStorage.setItem(activeTabKey, $(this).data("tab"));
            $(".tab-filter").addClass("disabled").css({
                'pointer-events': 'none',
                'opacity': '0.6',
                'cursor': 'not-allowed'
            });
            const searchWithRefNo = document.getElementById("ref_no_search");
            if (searchWithRefNo) {
                searchWithRefNo.value = "";
            }
            refreshTable();
        });






























































        $(document).on('click', '.copyLink', function() {
            const dataAction = $(this).data('action');
            navigator.clipboard.writeText(dataAction)
                .then(function() {
                    console.log('data-action copied successfully!');
                })
                .catch(function(error) {
                    console.error('Failed to copy data-action:', error);
                });
        });



        $(document).on('click', '.complete-task', function(e) {
            if (confirm("Are you sure you want to Complete Task?")) {
                let completeTaslElement = e.target
                if (!completeTaslElement.classList.contains('complete-task')) {
                    completeTaslElement = completeTaslElement.closest('.complete-task');

                }
                const id = completeTaslElement.dataset.id;
                const $icon = $(completeTaslElement.querySelector('i'));
                $icon
                    .removeClass('fa-arrow-up')
                    .addClass('fa-circle-notch task-loading')
                    .data('state', 'loading');
                $.ajax({
                    url: '/admin/productions/' + id + '/status',
                    type: 'post',
                    success: function(response) {
                        $icon
                            .removeClass('fa-circle-notch task-loading')
                            .addClass('fa-check-circle task-completed')
                            .data('state', 'completed')
                            .off('click');
                        completeTaslElement.classList.remove('complete-task');
                        refreshTable();
                    },
                    error: function(xhr, status, error) {
                        console.log("error", error)
                        $icon
                            .removeClass('fa-circle-notch task-loading')
                            .addClass('fa-arrow-up')
                            .data('state', 'pending');
                    }
                })
            }
        });

        $(document).on('click', '.mark-colorwing-route-btn', function() {
            var button = $(this);
            $('#colorwingRoutePdfId').val(button.data('id'));
            $('#colorwingRouteOrderRef').text(button.data('order-ref') || '');
            $('#colorwingRouteJob').text(button.data('job') || '');
            $('#colorwingRouteCustomer').text(button.data('customer') || '');
            $('#colorwingRouteModal').modal('show');
        });

        function submitColorwingRoute(go) {
            var id = $('#colorwingRoutePdfId').val();
            var yesBtn = $('#colorwingRouteYesBtn');
            var noBtn = $('#colorwingRouteNoBtn');
            yesBtn.prop('disabled', true);
            noBtn.prop('disabled', true);
            $.ajax({
                url: '/admin/productions/' + id + '/colorwing-route',
                type: 'post',
                data: {
                    _token: '{{ csrf_token() }}',
                    go: go
                },
                success: function(response) {
                    $('#colorwingRouteModal').modal('hide');
                    toastr.success(response.message || 'Saved.');
                    refreshTable();
                },
                error: function(xhr) {
                    var message = 'Could not save the Colorwing decision.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    toastr.error(message);
                },
                complete: function() {
                    yesBtn.prop('disabled', false);
                    noBtn.prop('disabled', false);
                }
            });
        }

        $('#colorwingRouteYesBtn').on('click', function() {
            submitColorwingRoute(1);
        });
        $('#colorwingRouteNoBtn').on('click', function() {
            submitColorwingRoute(0);
        });

        $(document).on('click', '.clear-colorwing-pending-btn', function() {
            var button = $(this);
            var orderRef = button.data('order-ref') || 'this order';
            if (!confirm('Clear ' + orderRef + ' from Colorwing pending?')) {
                return;
            }
            button.prop('disabled', true);
            $.ajax({
                url: '/admin/productions/' + button.data('id') + '/clear-colorwing-pending',
                type: 'post',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    toastr.success(response.message || 'Cleared.');
                    refreshTable();
                },
                error: function(xhr) {
                    var message = 'Could not clear this order.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    toastr.error(message);
                    button.prop('disabled', false);
                }
            });
        });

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

        // Firebase Upload Functionality using existing uploadFileToFireBase function
        let currentProductionId = null;
        let currentProductionProduct = null;
        let currentColorwingDesignProductionId = null;
        const SKU_ROLL_PRODUCT_ID = 256;

        function requiresSkuRollDetails() {
            return parseInt(currentProductionProduct, 10) === SKU_ROLL_PRODUCT_ID;
        }

        function loadSkuRollDetails() {
            if (!requiresSkuRollDetails() || !currentProductionId) {
                $('#skuRollSection, #skuRollSectionDivider').hide();
                return;
            }

            $('#skuRollSection, #skuRollSectionDivider').show();
            $('#skuRollTableBody').html(
                '<tr><td colspan="4" class="text-center text-muted">Loading SKU details...</td></tr>'
            );

            $.ajax({
                url: '/admin/productions/' + currentProductionId + '/order-sku-roll-details',
                type: 'GET',
                success: function(response) {
                    if (!response.success) {
                        $('#skuRollTableBody').html(
                            '<tr><td colspan="4" class="text-center text-muted">' +
                            (response.message || 'No SKU details found.') + '</td></tr>'
                        );
                        return;
                    }
                    renderSkuRollTable(response.skus || []);
                },
                error: function() {
                    $('#skuRollTableBody').html(
                        '<tr><td colspan="4" class="text-center text-danger">Failed to load SKU details.</td></tr>'
                    );
                }
            });
        }

        function renderSkuRollTable(skus) {
            if (!requiresSkuRollDetails()) {
                return;
            }

            if (!skus || skus.length === 0) {
                $('#skuRollTableBody').html(
                    '<tr><td colspan="4" class="text-center text-muted">No SKUs found for this order.</td></tr>'
                );
                return;
            }

            const savedWebWidth = skus.find(function(sku) {
                return sku.web_width !== null && sku.web_width !== undefined && sku.web_width !== '';
            });
            const webWidthVal = savedWebWidth ? savedWebWidth.web_width : '';

            let html = '';
            skus.forEach(function(sku, index) {
                const skuName = $('<div>').text(sku.name || '').html();
                const rollsVal = sku.no_of_rolls != null ? sku.no_of_rolls : '';
                const meterVal = sku.running_meter != null ? sku.running_meter : '';
                const isFirst = index === 0;
                const widthVal = sku.web_width != null && sku.web_width !== '' ? sku.web_width : webWidthVal;
                const widthReadonly = isFirst ? '' : 'readonly';

                html += `
                    <tr data-sku-id="${sku.id}">
                        <td>
                            <input type="text" class="form-control input-sm" value="${skuName}" readonly>
                        </td>
                        <td>
                            <input type="number" step="any" min="0" class="form-control input-sm sku-no-of-rolls" required
                                value="${rollsVal}" placeholder="Rolls">
                        </td>
                        <td>
                            <input type="number" step="any" min="0" class="form-control input-sm sku-running-meter" required
                                value="${meterVal}" placeholder="Meter">
                        </td>
                        <td>
                            <input type="number" step="any" min="0" class="form-control input-sm sku-web-width" ${widthReadonly} required
                                value="${widthVal}" placeholder="Web width">
                        </td>
                    </tr>
                `;
            });
            $('#skuRollTableBody').html(html);
        }

        function syncSkuWebWidthFromFirst() {
            const firstVal = $('#skuRollTableBody tr[data-sku-id]').first().find('.sku-web-width').val();
            $('#skuRollTableBody tr[data-sku-id]').not(':first').find('.sku-web-width').val(firstVal);
        }

        $(document).on('input', '#skuRollTableBody tr:first-child .sku-web-width', function() {
            syncSkuWebWidthFromFirst();
        });

        function collectSkuRollPayload() {
            if (!requiresSkuRollDetails() || $('#skuRollTableBody tr[data-sku-id]').length === 0) {
                return {};
            }

            const skus = [];
            $('#skuRollTableBody tr[data-sku-id]').each(function() {
                skus.push({
                    id: $(this).data('sku-id'),
                    no_of_rolls: $(this).find('.sku-no-of-rolls').val(),
                    running_meter: $(this).find('.sku-running-meter').val()
                });
            });

            return {
                web_width: $('#skuRollTableBody tr[data-sku-id]').first().find('.sku-web-width').val(),
                skus: skus
            };
        }

        function validateSkuRollDetails() {
            if (!requiresSkuRollDetails() || $('#skuRollTableBody tr[data-sku-id]').length === 0) {
                return true;
            }

            const webWidth = $('#skuRollTableBody tr[data-sku-id]').first().find('.sku-web-width').val();
            if (webWidth === '' || webWidth === null || webWidth === undefined) {
                toastr.error('Web width is required.');
                return false;
            }

            let isValid = true;
            $('#skuRollTableBody tr[data-sku-id]').each(function() {
                const rolls = $(this).find('.sku-no-of-rolls').val();
                const meter = $(this).find('.sku-running-meter').val();
                if (rolls === '' || meter === '') {
                    isValid = false;
                }
            });

            if (!isValid) {
                toastr.error('No. of rolls and running meter are required for each SKU.');
            }
            return isValid;
        }

        $(document).on('click', '.upload-colorwing-design-file', function() {
            currentColorwingDesignProductionId = $(this).data('id');
            $('#colorwingDesignFileInput').val('');
            $('#colorwingDesignFileName').empty();
            $('#colorwingDesignFileUrlInput').val('');
            $('#colorwingDesignUploadStatus').empty();
            $('#colorwingDesignFileModal .fire').find('#progressBar').val(0);
            $('#colorwingDesignFileModal').modal('show');
        });

        $(document).on('click', '.sync-colorwing-design-skus-file', function() {
            const $btn = $(this);
            const productionId = $btn.data('id');
            const colorWingOrderId = $btn.data('color-wing-order-id');

            if (!productionId) {
                toastr.error('Production record not found.');
                return;
            }
            if (!colorWingOrderId) {
                toastr.error('This order is not linked to Colorwing yet.');
                return;
            }
            if (!confirm('Sync design/SKU file with Colorwing order #' + colorWingOrderId + '?')) {
                return;
            }

            $btn.prop('disabled', true).text('Syncing...');
            $.ajax({
                url: '/admin/productions/' + productionId + '/sync-colorwing-design-skus-file',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                }
            }).done(function(response) {
                if (response && response.success) {
                    toastr.success(response.message || 'Synced with Colorwing successfully.');
                } else {
                    toastr.error((response && response.message) || 'Sync failed.');
                }
            }).fail(function(xhr) {
                const message = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Error syncing with Colorwing.';
                toastr.error(message);
            }).always(function() {
                $btn.prop('disabled', false).text('Sync with Colorwing');
            });
        });

        $('#colorwingDesignFileInput').on('change', function() {
            const file = this.files && this.files[0];
            if (!file) {
                $('#colorwingDesignFileName').empty();
                return;
            }
            const ext = file.name.split('.').pop().toLowerCase();
            if (ext !== 'pdf') {
                toastr.error('Only PDF files are allowed for Colorwing design file.');
                $(this).val('');
                $('#colorwingDesignFileName').empty();
                return;
            }
            const fileSize = (file.size / 1024 / 1024).toFixed(2);
            $('#colorwingDesignFileName').html('<strong>' + file.name + '</strong> (' + fileSize + ' MB)');
        });

        $('#startColorwingDesignUpload').on('click', function() {
            const fileInput = document.getElementById('colorwingDesignFileInput');
            if (!fileInput.files || fileInput.files.length === 0) {
                toastr.error('Please select a PDF file for Colorwing design file.');
                return;
            }
            const ext = fileInput.files[0].name.split('.').pop().toLowerCase();
            if (ext !== 'pdf') {
                toastr.error('Colorwing design file must be a PDF.');
                return;
            }

            const uploadButton = $(this);
            uploadButton.prop('disabled', true).text('Uploading...');
            $('#colorwingDesignUploadStatus').html('<div class="alert alert-info">Uploading design file...</div>');

            uploadFileToFireBase(fileInput)
                .then(function(urls) {
                    const designFileUrl = Array.isArray(urls) ? urls[0] : urls;
                    return $.ajax({
                        url: '/admin/productions/' + currentColorwingDesignProductionId + '/save-colorwing-design-file',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            design_file_url: designFileUrl
                        }
                    });
                })
                .then(function(response) {
                    $('#colorwingDesignUploadStatus').html(
                        '<div class="alert alert-success">Colorwing design file saved successfully!</div>');
                    uploadButton.prop('disabled', false).text('Upload Design File');
                    setTimeout(function() {
                        $('#colorwingDesignFileModal').modal('hide');
                        refreshTable();
                    }, 1500);
                })
                .catch(function(error) {
                    console.error('Colorwing design file upload error:', error);
                    $('#colorwingDesignUploadStatus').html(
                        '<div class="alert alert-danger">Error uploading design file. Please try again.</div>');
                    uploadButton.prop('disabled', false).text('Upload Design File');
                });
        });

        // Handle button click to open modal
        $(document).on('click', '.upload-server-cloud', function() {
            currentProductionId = $(this).data('id');
            currentProductionProduct = $(this).data('product');
            $('#firebaseFileInput').val('');
            $('#fileList').empty();
            $('#uploadProgressContainer').hide();
            $('#uploadedFiles').empty();
            $('#uploadStatus').empty();
            $('#firebaseUploadModal .fire').first().find('#progressBar').val(0);
            $('#firebaseUrlInput').val('');
            $('#attachColorwingArtwork').prop('checked', false);
            $('#colorwingArtworkSection').hide();
            $('#colorwingArtworkFileInput').val('');
            $('#colorwingArtworkFileName').empty();
            $('#colorwingArtworkUrlInput').val('');
            $('#colorwingArtworkSection').find('#progressBar').val(0);
            $('#firebaseUploadModal').modal('show');
            loadSkuRollDetails();
        });

        $('#attachColorwingArtwork').on('change', function() {
            if ($(this).is(':checked')) {
                $('#colorwingArtworkSection').slideDown(200);
            } else {
                $('#colorwingArtworkSection').slideUp(200);
                $('#colorwingArtworkFileInput').val('');
                $('#colorwingArtworkFileName').empty();
            }
        });

        $('#colorwingArtworkFileInput').on('change', function() {
            const file = this.files && this.files[0];
            if (!file) {
                $('#colorwingArtworkFileName').empty();
                return;
            }
            const ext = file.name.split('.').pop().toLowerCase();
            if (ext !== 'pdf') {
                toastr.error('Only PDF files are allowed for Colorwing artwork.');
                $(this).val('');
                $('#colorwingArtworkFileName').empty();
                return;
            }
            const fileSize = (file.size / 1024 / 1024).toFixed(2);
            $('#colorwingArtworkFileName').html('<strong>' + file.name + '</strong> (' + fileSize + ' MB)');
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
            const $mainProgressBar = $('#firebaseUploadModal .fire').first().find('#progressBar');
            progressInterval = setInterval(function() {
                const progress = parseInt($mainProgressBar.val()) || 0;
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
            const attachColorwing = $('#attachColorwingArtwork').is(':checked');
            const colorwingFileInput = document.getElementById('colorwingArtworkFileInput');

            if (!fileInput.files || fileInput.files.length === 0) {
                toastr.error('Please select at least one file to upload.');
                return;
            }

            if (attachColorwing) {
                if (!colorwingFileInput.files || colorwingFileInput.files.length === 0) {
                    toastr.error('Please select a PDF file for Colorwing artwork.');
                    return;
                }
                const colorwingExt = colorwingFileInput.files[0].name.split('.').pop().toLowerCase();
                if (colorwingExt !== 'pdf') {
                    toastr.error('Colorwing artwork must be a PDF file.');
                    return;
                }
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

            if (!validateSkuRollDetails()) {
                return;
            }

            const uploadButton = $(this);
            uploadButton.prop('disabled', true).text('Uploading...');
            $('#uploadStatus').html('<div class="alert alert-info">Starting upload...</div>');

            const startUploadFlow = function() {
                startProgressMonitoring();

                uploadFileToFireBase(fileInput)
                .then(function(urls) {
                    const urlArray = Array.isArray(urls) ? urls : [urls];

                    if (!attachColorwing) {
                        return { urlArray: urlArray, artworkUrl: null };
                    }

                    $('#uploadStatus').html(
                        '<div class="alert alert-info">Source files uploaded. Uploading Colorwing artwork PDF...</div>'
                    );
                    return uploadFileToFireBase(colorwingFileInput).then(function(artworkUrls) {
                        const artworkUrl = Array.isArray(artworkUrls) ? artworkUrls[0] : artworkUrls;
                        return { urlArray: urlArray, artworkUrl: artworkUrl };
                    });
                })
                .then(function(result) {
                    stopProgressMonitoring();
                    $('#uploadProgressBarDisplay').css('width', '100%').text('100%');

                    const urlArray = result.urlArray;
                    const artworkUrl = result.artworkUrl;

                    let linksHtml =
                        '<div class="alert alert-success"><h5>Uploaded Files:</h5><ul class="list-group">';
                    files.forEach((file, index) => {
                        const url = urlArray[index] || urlArray[0];
                        linksHtml += `<li class="list-group-item">
                            <strong>${file.name}</strong><br>
                            <a href="${url}" target="_blank" class="btn btn-sm btn-primary mt-1">Download</a>
                        </li>`;
                    });
                    if (artworkUrl) {
                        const colorwingName = colorwingFileInput.files[0].name;
                        linksHtml += `<li class="list-group-item">
                            <strong>${colorwingName}</strong> <span class="label label-info">Colorwing Artwork</span><br>
                            <a href="${artworkUrl}" target="_blank" class="btn btn-sm btn-primary mt-1">Download</a>
                        </li>`;
                    }
                    linksHtml += '</ul></div>';
                    $('#uploadedFiles').html(linksHtml);
                    $('#uploadStatus').html(
                        '<div class="alert alert-success">All files uploaded successfully!</div>');

                    sendUrlsToServer(urlArray, artworkUrl);

                    uploadButton.prop('disabled', false).text('Upload to Firebase');
                })
                .catch(function(error) {
                    stopProgressMonitoring();
                    console.error('Upload error:', error);
                    $('#uploadStatus').html('<div class="alert alert-danger">Error uploading files: ' + (error
                        .message || 'Unknown error') + '</div>');
                    uploadButton.prop('disabled', false).text('Upload to Firebase');
                });
            };

            startUploadFlow();
        });

        // Handle remove production files button click
        $(document).on('click', '.remove-production-files', function() {
            const productionId = $(this).data('id');
            $('#removeProductionId').val(productionId);
            $('#deleteServer').prop('checked', false);
            $('#deleteCloud').prop('checked', false);
            $('#removeProductionFilesModal').modal('show');
        });

        // Create Combination (Folding Carton only) for admin/create_combination
        window.__createCombinationFromProduction = function(el) {
            try {
                const $button = $(el);
                const orderId = $button.data('order-id');
                if (!orderId) {
                    alert('Order not found for this row');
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
                            alert(response.message || 'Combination created successfully');
                            if (typeof dataTable !== 'undefined' && dataTable) {
                                dataTable.ajax.reload(null, false);
                            } else if (typeof refreshTable === 'function') {
                                refreshTable();
                            }
                        } else {
                            alert((response && response.message) ? response.message : 'Could not create combination');
                            $button.prop('disabled', false).text('Create Combination');
                        }
                    },
                    error: function(xhr) {
                        let msg = 'An error occurred while creating the combination';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        alert(msg);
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
            return window.__createCombinationFromProduction(this);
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
        function sendUrlsToServer(urls, artworkUrl) {
            const skuPayload = collectSkuRollPayload();
            $.ajax({
                url: '/admin/productions/' + currentProductionId + '/save-firebase-urls',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    urls: urls,
                    production_id: currentProductionId,
                    attach_colorwing_artwork: artworkUrl ? 1 : 0,
                    artwork_url: artworkUrl || '',
                    web_width: skuPayload.web_width || '',
                    skus:   skuPayload.skus || []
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
                    const msg = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'Files uploaded but there was an error saving to database.';
                    $('#uploadStatus').html(
                        '<div class="alert alert-warning">' + msg + ' URLs: ' + urls.join(', ') + '</div>');
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        toastr.error(xhr.responseJSON.message);
                    }
                }
            });
        }


        var currentAssignMoldStockPdfId = null;
        var moldStockTotalQty = 0;
        var moldStockAvailableQty = 0;
        var moldStockCanUseStock = false;
        var moldStockConfirmPhrase = '';
        var moldStockMode = null;
        var moldStockMolds = [];
        var moldStockSelectedMoldId = null;

        function applyMoldStockMoldSelection(moldId) {
            var mold = moldStockMolds.find(function(item) {
                return String(item.id) === String(moldId);
            });

            if (!mold) {
                moldStockSelectedMoldId = null;
                moldStockAvailableQty = 0;
                moldStockCanUseStock = false;
                $('#moldStockAvailableQty').text('0');
                $('#moldStockInsufficientAlert')
                    .text('Please select a valid mold.')
                    .show();
                $('#moldStockConfirmText').val('').prop('disabled', true);
                updateMoldStockSubmitState();
                return;
            }

            moldStockSelectedMoldId = mold.id;
            moldStockAvailableQty = parseFloat(mold.available_qty) || 0;
            moldStockCanUseStock = moldStockAvailableQty >= moldStockTotalQty;

            $('#moldStockAvailableQty').text(moldStockAvailableQty);
            $('#moldStockRequiredQty').text(moldStockTotalQty);

            if (!moldStockCanUseStock) {
                $('#moldStockInsufficientAlert')
                    .text('Insufficient mold stock. Available (' + moldStockAvailableQty + ') is less than required order quantity (' + moldStockTotalQty + '). You cannot use stock for this order.')
                    .show();
                $('#moldStockConfirmText').val('').prop('disabled', true);
                $('#moldStockConfirmTextLabel').text('Stock unavailable — confirmation disabled');
            } else {
                $('#moldStockInsufficientAlert').hide().text('');
                $('#moldStockConfirmText').prop('disabled', false);
                $('#moldStockConfirmTextLabel').text('Enter: ' + moldStockConfirmPhrase);
                $('#moldStockConfirmText').attr('placeholder', moldStockConfirmPhrase);
            }

            updateMoldStockSubmitState();
        }

        function renderMoldStockMoldOptions(molds, selectedMoldId) {
            if (!molds.length) {
                $('#moldStockMoldSelect').html('<option value="">No molds available</option>').prop('disabled', true);
                $('#moldStockNoMoldsAlert')
                    .text('No active mold profiles found for this blister count.')
                    .show();
                moldStockSelectedMoldId = null;
                moldStockAvailableQty = 0;
                moldStockCanUseStock = false;
                $('#moldStockAvailableQty').text('0');
                $('#moldStockInsufficientAlert').hide().text('');
                $('#moldStockConfirmText').val('').prop('disabled', true);
                updateMoldStockSubmitState();
                return;
            }

            $('#moldStockNoMoldsAlert').hide().text('');
            var options = '';
            molds.forEach(function(mold) {
                options += '<option value="' + mold.id + '">' + mold.label + ' — Available: ' + mold.available_qty + '</option>';
            });

            $('#moldStockMoldSelect').html(options).prop('disabled', false);
            var defaultMoldId = selectedMoldId || molds[0].id;
            $('#moldStockMoldSelect').val(defaultMoldId);
            applyMoldStockMoldSelection(defaultMoldId);
        }

        function setMoldStockActiveButton(active) {
            var $useBtn = $('#moldStockUseFromStockBtn');
            var $dontUseBtn = $('#moldStockDontUseBtn');

            $useBtn.removeClass('btn-success btn-default');
            $dontUseBtn.removeClass('btn-success btn-default');

            if (active === 'use') {
                $useBtn.addClass('btn-success');
                $dontUseBtn.addClass('btn-default');
            } else if (active === 'dont') {
                $dontUseBtn.addClass('btn-success');
                $useBtn.addClass('btn-default');
            } else {
                $useBtn.addClass('btn-default');
                $dontUseBtn.addClass('btn-default');
            }
        }

        function updateMoldStockSubmitState() {
            var canSubmit = false;

            if (moldStockMode === 0) {
                canSubmit = true;
            } else if (moldStockMode === 1) {
                canSubmit = moldStockSelectedMoldId &&
                    moldStockCanUseStock &&
                    $('#moldStockConfirmText').val().trim() === moldStockConfirmPhrase;
            }

            $('#moldStockSubmitBtn').prop('disabled', !canSubmit);
        }

        function resetMoldStockModal() {
            moldStockMode = null;
            moldStockTotalQty = 0;
            moldStockAvailableQty = 0;
            moldStockCanUseStock = false;
            moldStockConfirmPhrase = '';
            moldStockMolds = [];
            moldStockSelectedMoldId = null;

            $('#moldStockUseStep').hide();
            $('#moldStockInsufficientAlert').hide().text('');
            $('#moldStockNoMoldsAlert').hide().text('');
            $('#moldStockMoldSelect').html('').prop('disabled', true);
            $('#moldStockBlisterCountLabel').text('');
            $('#moldStockConfirmText').val('').prop('disabled', false);
            $('#moldStockSkuTableBody').html(
                '<tr><td colspan="2" class="text-center text-muted">Loading...</td></tr>'
            );
            $('#moldStockTotalQty').text('0');
            $('#moldStockAvailableQty').text('0');
            $('#moldStockRequiredQty').text('0');
            $('#moldStockConfirmTextLabel').text('Enter confirmation text');

            setMoldStockActiveButton(null);
            $('#moldStockUseFromStockBtn, #moldStockDontUseBtn').prop('disabled', true);
            $('#moldStockSubmitBtn').prop('disabled', true);
        }

        function loadMoldStockSkus() {
            if (!currentAssignMoldStockPdfId) {
                return;
            }

            $('#moldStockSkuTableBody').html(
                '<tr><td colspan="3" class="text-center text-muted">Loading...</td></tr>'
            );
            $('#moldStockInsufficientAlert').hide().text('');

            $.ajax({
                url: '/admin/productions/' + currentAssignMoldStockPdfId + '/mold-stock-skus',
                type: 'GET',
                success: function(response) {
                    if (!response.success) {
                        toastr.error(response.message || 'Unable to load SKU details');
                        moldStockMode = null;
                        setMoldStockActiveButton(null);
                        $('#moldStockUseStep').hide();
                        $('#moldStockSubmitBtn').prop('disabled', true);
                        return;
                    }

                    moldStockTotalQty = parseFloat(response.total_qty) || 0;
                    moldStockConfirmPhrase = response.confirm_phrase || (moldStockTotalQty + ' quantity use from stock');
                    moldStockMolds = response.molds || [];
                    var rows = '';

                    if (response.skus && response.skus.length) {
                        response.skus.forEach(function(sku) {
                            rows += '<tr>' +
                                '<td>' + (sku.name || '-') + '</td>' +
                                '<td>' + (sku.qty != null ? sku.qty : '-') + '</td>' +
                                '</tr>';
                        });
                    } else {
                        rows = '<tr><td colspan="2" class="text-center text-muted">No SKUs found</td></tr>';
                    }

                    $('#moldStockSkuTableBody').html(rows);
                    $('#moldStockTotalQty').text(moldStockTotalQty);
                    $('#moldStockRequiredQty').text(moldStockTotalQty);
                    $('#moldStockBlisterCountLabel').text(response.mold_count ? '(' + response.mold_count + 'CT)' : '');
                    renderMoldStockMoldOptions(moldStockMolds, response.selected_mold_id);
                },
                error: function(xhr) {
                    var message = 'Unable to load SKU details';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    toastr.error(message);
                    moldStockMode = null;
                    setMoldStockActiveButton(null);
                    $('#moldStockUseStep').hide();
                    $('#moldStockSubmitBtn').prop('disabled', true);
                }
            });
        }

        function assignMoldStockRequest(useStock, confirmText) {
            if (!currentAssignMoldStockPdfId) {
                return;
            }

            var payload = {
                use_stock: useStock,
                _token: '{{ csrf_token() }}'
            };

            if (useStock === 1) {
                payload.confirm_text = confirmText;
                payload.mold_id = moldStockSelectedMoldId;
            }

            $('#moldStockSubmitBtn').prop('disabled', true);

            $.ajax({
                url: '/admin/productions/' + currentAssignMoldStockPdfId + '/assign-mold-stock',
                type: 'POST',
                data: payload,
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message || 'Mold stock saved successfully');
                        $('#assignMoldStockModal').modal('hide');
                        refreshTable();
                    } else {
                        toastr.error(response.message || 'Unable to save mold stock');
                        updateMoldStockSubmitState();
                    }
                },
                error: function(xhr) {
                    var message = 'Unable to save mold stock';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    toastr.error(message);
                    updateMoldStockSubmitState();
                }
            });
        }

        $(document).on('click', '.assign-mold-stock-btn', function() {
            currentAssignMoldStockPdfId = $(this).data('id');
            resetMoldStockModal();
            $('#assignMoldStockModal').modal('show');
        });

        var currentStripDetailsPdfId = null;

        function resetStripDetailsModal() {
            $('#stripDetailsPdfId').val('');
            $('#stripDetailsOrderNo').text('');
            $('#stripLength').val('');
            $('#stripWidth').val('');
            $('#noOfStrips').val('');
            $('#stripDetailsSubmitBtn').prop('disabled', false).text('Save Strip Details');
        }

        function loadStripDetails(pdfId) {
            $.ajax({
                url: '/admin/productions/' + pdfId + '/strip-details',
                type: 'GET',
                success: function(response) {
                    if (!response.success) {
                        toastr.error(response.message || 'Unable to load strip details');
                        return;
                    }

                    if (response.order_no) {
                        $('#stripDetailsOrderNo').text(response.order_no);
                    }
                    if (response.strip_length !== null && response.strip_length !== undefined) {
                        $('#stripLength').val(response.strip_length);
                    }
                    if (response.strip_width !== null && response.strip_width !== undefined) {
                        $('#stripWidth').val(response.strip_width);
                    }
                    if (response.no_of_strips !== null && response.no_of_strips !== undefined) {
                        $('#noOfStrips').val(response.no_of_strips);
                    }
                },
                error: function(xhr) {
                    var message = 'Unable to load strip details';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    toastr.error(message);
                }
            });
        }

        $(document).on('click', '.add-strip-details-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();

            currentStripDetailsPdfId = $(this).data('id');
            resetStripDetailsModal();
            $('#stripDetailsPdfId').val(currentStripDetailsPdfId);
            $('#stripDetailsOrderNo').text($(this).data('order-no') || '');
            $('#addStripDetailsModal').modal('show');
            loadStripDetails(currentStripDetailsPdfId);
        });

        $(document).on('hidden.bs.modal', '#addStripDetailsModal', function() {
            currentStripDetailsPdfId = null;
            resetStripDetailsModal();
        });

        $(document).on('submit', '#addStripDetailsForm', function(e) {
            e.preventDefault();

            if (!currentStripDetailsPdfId) {
                toastr.error('Production record not found');
                return;
            }

            var payload = {
                strip_length: $('#stripLength').val(),
                strip_width: $('#stripWidth').val(),
                no_of_strips: $('#noOfStrips').val(),
                _token: '{{ csrf_token() }}'
            };

            $('#stripDetailsSubmitBtn').prop('disabled', true).text('Saving...');

            $.ajax({
                url: '/admin/productions/' + currentStripDetailsPdfId + '/strip-details',
                type: 'POST',
                data: payload,
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message || 'Strip details saved successfully');
                        $('#addStripDetailsModal').modal('hide');
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        }
                    } else {
                        toastr.error(response.message || 'Unable to save strip details');
                        $('#stripDetailsSubmitBtn').prop('disabled', false).text('Save Strip Details');
                    }
                },
                error: function(xhr) {
                    var message = 'Unable to save strip details';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    toastr.error(message);
                    $('#stripDetailsSubmitBtn').prop('disabled', false).text('Save Strip Details');
                }
            });
        });

        $(document).on('shown.bs.modal', '#assignMoldStockModal', function() {
            $('#moldStockUseFromStockBtn, #moldStockDontUseBtn').prop('disabled', false);
        });

        $(document).on('hidden.bs.modal', '#assignMoldStockModal', function() {
            currentAssignMoldStockPdfId = null;
            resetMoldStockModal();
        });

        $(document).on('click', '#moldStockDontUseBtn', function() {
            if ($(this).prop('disabled')) {
                return;
            }

            moldStockMode = 0;
            setMoldStockActiveButton('dont');
            $('#moldStockUseStep').hide();
            $('#moldStockConfirmText').val('');
            updateMoldStockSubmitState();
        });

        $(document).on('click', '#moldStockUseFromStockBtn', function() {
            if (!currentAssignMoldStockPdfId || $(this).prop('disabled')) {
                return;
            }

            moldStockMode = 1;
            setMoldStockActiveButton('use');
            $('#moldStockUseStep').show();
            $('#moldStockConfirmText').val('');
            $('#moldStockSubmitBtn').prop('disabled', true);
            loadMoldStockSkus();
        });

        $(document).on('change', '#moldStockMoldSelect', function() {
            applyMoldStockMoldSelection($(this).val());
        });

        $(document).on('input', '#moldStockConfirmText', function() {
            updateMoldStockSubmitState();
        });

        $(document).on('click', '#moldStockSubmitBtn', function() {
            if ($(this).prop('disabled')) {
                return;
            }

            if (moldStockMode === 0) {
                assignMoldStockRequest(0);
                return;
            }

            if (moldStockMode === 1) {
                if (!moldStockSelectedMoldId) {
                    toastr.error('Please select a mold.');
                    return;
                }

                if (!moldStockCanUseStock) {
                    toastr.error('Insufficient mold stock. Available (' + moldStockAvailableQty + ') is less than required (' + moldStockTotalQty + ').');
                    return;
                }

                var confirmText = $('#moldStockConfirmText').val().trim();

                if (confirmText !== moldStockConfirmPhrase) {
                    toastr.error('Confirmation text must be: ' + moldStockConfirmPhrase);
                    return;
                }

                assignMoldStockRequest(1, confirmText);
            }
        });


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
                    if (response.status === 'success') {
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
            $('#qcLogsContent').html(
                '<div class="text-center"><i class="fa fa-spinner fa-spin fa-3x"></i><p>Loading...</p></div>');
            $('#qcLogsModal').modal('show');

            // Fetch logs via AJAX
            $.ajax({
                url: '/admin/productions/qc-logs/' + artworkId,
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        var logsHtml = '<table class="table table-bordered table-striped">';
                        logsHtml +=
                            '<thead><tr><th>Date</th><th>User</th><th>Comments</th><th>Faults</th></tr></thead><tbody>';

                        if (response.logs && response.logs.length > 0) {
                            response.logs.forEach(function(log) {
                                logsHtml += '<tr>';
                                logsHtml += '<td>' + log.created_at + '</td>';
                                logsHtml += '<td>' + log.user_name + '</td>';
                                logsHtml += '<td>' + log.comments + '</td>';
                                logsHtml += '<td>' + log.faults + '</td>';
                                logsHtml += '</tr>';
                            });
                        } else {
                            logsHtml +=
                                '<tr><td colspan="4" class="text-center">No logs found</td></tr>';
                        }

                        logsHtml += '</tbody></table>';
                        $('#qcLogsContent').html(logsHtml);
                    } else {
                        $('#qcLogsContent').html('<div class="alert alert-danger">' + (response
                            .message || 'Error loading logs') + '</div>');
                    }
                },
                error: function(xhr) {
                    $('#qcLogsContent').html(
                        '<div class="alert alert-danger">Error loading logs</div>');
                }
            });
        });



        $('#qcLogsModal').on('hidden.bs.modal', function() {
            $('#qcLogsContent').html(
                '<div class="text-center"><i class="fa fa-spinner fa-spin fa-3x"></i><p>Loading...</p></div>');
        });

        // Copy QR Code to Clipboard as Image
        // $(document).on('click', '.copy-qr-btn', function(e) {
        //     e.preventDefault();
        //     const $btn = $(this);
        //     const $container = $btn.closest('.qr-code-container');
        //     const data = $container.data('content');
            
        //     if (!data) return;

        //     const originalHtml = $btn.html();
        //     $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

        //     try {
        //         const qr = qrcode(0, 'H');
        //         qr.addData(data);
        //         qr.make();
                
        //         // Create a temporary canvas to draw the QR code
        //         const cellSize = 10;
        //         const margin = 20;
        //         const count = qr.getModuleCount();
        //         const size = count * cellSize + margin * 2;
                
        //         const canvas = document.createElement('canvas');
        //         canvas.width = size;
        //         canvas.height = size;
        //         const ctx = canvas.getContext('2d');
                
        //         // White background
        //         ctx.fillStyle = '#ffffff';
        //         ctx.fillRect(0, 0, size, size);
                
        //         // Black modules
        //         ctx.fillStyle = '#000000';
        //         for (let row = 0; row < count; row++) {
        //             for (let col = 0; col < count; col++) {
        //                 if (qr.isDark(row, col)) {
        //                     ctx.fillRect(col * cellSize + margin, row * cellSize + margin, cellSize, cellSize);
        //                 }
        //             }
        //         }
                
        //         canvas.toBlob(function(blob) {
        //             if (!blob) {
        //                 toastr.error('Failed to generate image blob');
        //                 $btn.prop('disabled', false).html(originalHtml);
        //                 return;
        //             }

        //             try {
        //                 const item = new ClipboardItem({ "image/png": blob });
        //                 navigator.clipboard.write([item]).then(function() {
        //                     toastr.success('QR Code image copied!');
        //                     $btn.prop('disabled', false).html('<i class="fas fa-check"></i> Copied');
        //                     setTimeout(() => {
        //                         $btn.html(originalHtml);
        //                     }, 2000);
        //                 }).catch(function(err) {
        //                     console.error('Clipboard Error:', err);
        //                     toastr.error('Failed to copy. Ensure you are on HTTPS.');
        //                     $btn.prop('disabled', false).html(originalHtml);
        //                 });
        //             } catch (clipErr) {
        //                 console.error('ClipboardItem Error:', clipErr);
        //                 toastr.error('Clipboard API not supported in this browser.');
        //                 $btn.prop('disabled', false).html(originalHtml);
        //             }
        //         }, 'image/png');
        //     } catch (err) {
        //         console.error('QR Copy Error:', err);
        //         toastr.error('Error generating QR image');
        //         $btn.prop('disabled', false).html(originalHtml);
        //     }
        // });

        // QR Table/Dropdown Button Handlers
        $(document).on('click', '.copy-qr-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const $container = $(this).closest('.qr-code-container');
            copyQrToClipboard($container.data('content'), $(this));
        });

        $(document).on('click', '.download-qr-svg-btn, .download-qr-svg-btn-action', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const $btn = $(this);
            const $container = $btn.closest('.qr-code-container');
            const content = $btn.data('content') || $container.data('content');
            const serial = $btn.data('serial') || $container.data('serial');
            const orderNo = $btn.data('order-no') || $container.data('order-no');
            if (content) {
                downloadQrAsSvg(content, orderNo || serial || 'Code');
            }
        });

        $(document).on('click', '.qr-open-link-btn', function(e) {
            e.stopPropagation();
        });

        // QR Preview Modal Logic
        let currentModalQrData = null;
        $(document).on('click', '.qr-preview-trigger', function() {
            const $container = $(this).closest('.qr-code-container');
            const data = $container.data('content');
            const orderNo = $container.data('order-no');
            const serial = $container.data('serial');

            if (!data) return;

            currentModalQrData = {
                content: data,
                orderNo: orderNo,
                serial: serial
            };

            $('#modal-order-no').text(orderNo || 'Order');
            
            // Generate larger QR for modal
            const qr = qrcode(0, 'H');
            qr.addData(data);
            qr.make();
            const imgTag = qr.createImgTag(8, 10); // Larger cell size
            $('#modal-qr-image').html(imgTag);

            $('#qrPreviewModal').modal('show');
        });

        $('.modal-copy-qr').on('click', function() {
            if (!currentModalQrData) return;
            copyQrToClipboard(currentModalQrData.content, $(this));
        });

        $('.modal-download-png').on('click', function() {
            if (!currentModalQrData) return;
            downloadQrAsImage(currentModalQrData.content, currentModalQrData.orderNo || currentModalQrData.serial, 'png');
        });

        $('.modal-download-svg').on('click', function() {
            if (!currentModalQrData) return;
            downloadQrAsSvg(currentModalQrData.content, currentModalQrData.orderNo || currentModalQrData.serial);
        });

        function copyQrToClipboard(data, $btn) {
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

            try {
                const qr = qrcode(0, 'H');
                qr.addData(data);
                qr.make();
                
                const cellSize = 10;
                const margin = 20;
                const count = qr.getModuleCount();
                const size = count * cellSize + margin * 2;
                
                const canvas = document.createElement('canvas');
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d');
                
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, size, size);
                ctx.fillStyle = '#000000';
                for (let row = 0; row < count; row++) {
                    for (let col = 0; col < count; col++) {
                        if (qr.isDark(row, col)) {
                            ctx.fillRect(col * cellSize + margin, row * cellSize + margin, cellSize, cellSize);
                        }
                    }
                }
                
                canvas.toBlob(function(blob) {
                    if (!blob) {
                        toastr.error('Failed to generate image');
                        $btn.prop('disabled', false).html(originalHtml);
                        return;
                    }

                    try {
                        const item = new ClipboardItem({ "image/png": blob });
                        navigator.clipboard.write([item]).then(function() {
                            toastr.success('QR Code image copied!');
                            $btn.prop('disabled', false).html('<i class="fas fa-check"></i> Copied');
                            setTimeout(() => { $btn.html(originalHtml); }, 2000);
                        }).catch(function(err) {
                            toastr.error('Failed to copy. Ensure HTTPS.');
                            $btn.prop('disabled', false).html(originalHtml);
                        });
                    } catch (e) {
                        toastr.error('Clipboard API not supported.');
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                }, 'image/png');
            } catch (err) {
                toastr.error('Error generating image');
                $btn.prop('disabled', false).html(originalHtml);
            }
        }

        function downloadQrAsImage(data, filename, type) {
            try {
                const qr = qrcode(0, 'H');
                qr.addData(data);
                qr.make();
                
                const cellSize = 10;
                const margin = 20;
                const count = qr.getModuleCount();
                const size = count * cellSize + margin * 2;
                
                const canvas = document.createElement('canvas');
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d');
                
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, size, size);
                ctx.fillStyle = '#000000';
                for (let row = 0; row < count; row++) {
                    for (let col = 0; col < count; col++) {
                        if (qr.isDark(row, col)) {
                            ctx.fillRect(col * cellSize + margin, row * cellSize + margin, cellSize, cellSize);
                        }
                    }
                }
                
                const link = document.createElement('a');
                link.download = `QR_${filename}.${type}`;
                link.href = canvas.toDataURL(`image/${type}`);
                link.click();
                toastr.success(`${type.toUpperCase()} Downloaded`);
            } catch (err) {
                toastr.error(`Error generating ${type}`);
            }
        }

        function downloadQrAsSvg(data, filename) {
            try {
                const qr = qrcode(0, 'H');
                qr.addData(data);
                qr.make();
                const svgTag = qr.createSvgTag(5, 10);
                
                const blob = new Blob([svgTag], {type: 'image/svg+xml'});
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = `QR_${filename}.svg`;
                link.click();
                URL.revokeObjectURL(url);
                toastr.success('SVG Downloaded');
            } catch (err) {
                toastr.error('Error generating SVG');
            }
        }

        $(document).on('click', '.request-qr-btn', function() {
            var $btn = $(this);
            var pdfId = $btn.data('id');

            if (!pdfId) {
                toastr.error('Production record not found');
                return;
            }

            if (!confirm('Request QR for this job?')) {
                return;
            }

            var originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Requesting...');

            $.ajax({
                url: '/admin/productions/' + pdfId + '/request-qr',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message || 'QR requested successfully');
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        } else {
                            $btn.replaceWith(
                                '<span class="request-qr-badge"><i class="fas fa-check"></i> Requested</span>'
                            );
                        }
                    } else {
                        toastr.error(response.message || 'Unable to request QR');
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                },
                error: function(xhr) {
                    var message = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Unable to request QR';
                    toastr.error(message);
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });

        // Approve Re-Order Info Modal
        $(document).on('click', '.verify-qr-btn', function() {
            var $btn = $(this);
            var pdfId = $btn.data('id');
            var orderRef = $btn.data('order-ref') || '';

            if (!pdfId) {
                toastr.error('Production record not found');
                return;
            }

            var confirmMsg = orderRef
                ? 'Are you sure you want to verify QRs for order ' + orderRef + '?'
                : 'Are you sure you want to verify these QRs?';

            if (!confirm(confirmMsg)) {
                return;
            }

            var originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Verifying...');

            $.ajax({
                url: '/admin/productions/' + pdfId + '/verify-qr',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message || 'QRs verified successfully');
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        }
                    } else {
                        toastr.error(response.message || 'Unable to verify QRs');
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                },
                error: function(xhr) {
                    var message = 'Unable to verify QRs';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    toastr.error(message);
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });

        $(document).on('click', '.approve-reorder-btn', function() {
            var $btn = $(this);
            var oldOrderRef = $btn.data('old-order-ref');
            var oldOrderNo = $btn.data('old-order-no');

            $('#reorderApprovalPdfId').val($btn.data('pdf-id'));
            $('#reorderApprovalOrderRef').val($btn.data('order-ref') || '');
            $('#reorderApprovalJobName').val($btn.data('job-name') || '');
            $('#reorderApprovalOldOrderNo').val(oldOrderRef || oldOrderNo || '');
            $('#reorderApprovalRemarks').val($btn.data('remarks') || '');

            $('#reorderApprovalModal').modal('show');
        });

        $(document).on('submit', '#reorderApprovalForm', function(e) {
            e.preventDefault();
            var pdfId = $('#reorderApprovalPdfId').val();
            var submitBtn = $('#approveReorderBtn');

            submitBtn.prop('disabled', true).text('Approving...');

            $.ajax({
                url: '/admin/productions/approve-reorder/' + pdfId,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.status === 'success') {
                        if (window.toastr) {
                            toastr.success(response.message || 'Re-order info approved successfully');
                        } else {
                            alert(response.message || 'Re-order info approved successfully');
                        }
                        $('#reorderApprovalModal').modal('hide');
                        refreshTable();
                    } else {
                        if (window.toastr) {
                            toastr.error(response.message || 'An error occurred');
                        } else {
                            alert(response.message || 'An error occurred');
                        }
                    }
                },
                error: function(xhr) {
                    var errorMsg = 'An error occurred';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    if (window.toastr) {
                        toastr.error(errorMsg);
                    } else {
                        alert(errorMsg);
                    }
                },
                complete: function() {
                    submitBtn.prop('disabled', false).text('Approve');
                }
            });
        });

        // Re-Order Info Modal event handlers
        $(document).on('click', '.reorder-info-btn', function() {
            var orderId = $(this).data('id');
            var oldOrderNo = $(this).data('old-order-no');
            var remarks = $(this).data('remarks');

            $('#reorderOrderId').val(orderId);
            $('#reorderOldOrderNo').val(oldOrderNo);
            $('#reorderRemarks').val(remarks);

            $('#reorderInfoModal').modal('show');
        });

        $(document).on('submit', '#reorderInfoForm', function(e) {
            e.preventDefault();
            var orderId = $('#reorderOrderId').val();
            var remarks = $('#reorderRemarks').val();
            var submitBtn = $('#saveReorderRemarksBtn');

            submitBtn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: '/admin/productions/update-reorder-remarks/' + orderId,
                type: 'POST',
                data: {
                    remarks: remarks,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.status === 'success') {
                        if (window.toastr) {
                            toastr.success(response.message || 'Remarks updated successfully');
                        } else {
                            alert(response.message || 'Remarks updated successfully');
                        }
                        $('#reorderInfoModal').modal('hide');
                        refreshTable();
                    } else {
                        if (window.toastr) {
                            toastr.error(response.message || 'An error occurred');
                        } else {
                            alert(response.message || 'An error occurred');
                        }
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'An error occurred';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    if (window.toastr) {
                        toastr.error(errorMsg);
                    } else {
                        alert(errorMsg);
                    }
                },
                complete: function() {
                    submitBtn.prop('disabled', false).text('Save Changes');
                }
            });
        });
    </script>

    @include('vendor.voyager.pdf.change-password-script')
@stop
