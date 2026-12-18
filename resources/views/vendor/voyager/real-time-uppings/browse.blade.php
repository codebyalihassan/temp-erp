@extends('voyager::master')

@section('page_title', 'Real Time Uppings')

@section('css')
    <style>
        .rtu-split-row {
            min-height: calc(100vh - 180px);
        }

        .rtu-panel {
            height: 100%;
            min-height: calc(100vh - 180px);
            display: flex;
            flex-direction: column;
            margin-bottom: 0;
        }

        .rtu-panel .panel-body {
            flex: 1;
            overflow: auto;
        }

        .rtu-response-panel .panel-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .rtu-response-status {
            font-size: 12px;
            font-weight: 600;
        }

        .rtu-response-status.success {
            color: #1a7f37;
        }

        .rtu-response-status.error {
            color: #c9302c;
        }

        .rtu-response-empty {
            color: #94a3b8;
            text-align: center;
            padding: 40px 20px;
        }

        #apiResponseContent {
            margin: 0;
            padding: 16px;
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 8px;
            font-size: 12px;
            line-height: 1.5;
            white-space: pre-wrap;
            word-break: break-word;
            max-height: 240px;
            overflow: auto;
        }

        #apiResponsePlans {
            display: none;
            margin-bottom: 16px;
        }

        .rtu-plan-wrap {
            margin-bottom: 28px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 16px;
        }

        .rtu-plan-press-title {
            font-size: 16px;
            font-weight: 800;
            margin: 0 0 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #0f172a;
        }

        .rtu-plan-press-title.pk { color: #065f46; }
        .rtu-plan-press-title.komori { color: #991b1b; }
        .rtu-upping-source {
            display: flex;
            gap: 18px;
            padding: 8px 0 4px;
        }
        .rtu-upping-source .radio-inline {
            margin: 0;
            font-weight: 600;
        }

        .rtu-calculated-summary tr.dct td.name { color: #1d4ed8; }

        .rtu-dct-candidates {
            margin: 0 0 16px;
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .rtu-dct-candidates th,
        .rtu-dct-candidates td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
        }
        .rtu-dct-candidates th {
            background: #1e3a8a;
            color: #fff;
        }

        .rtu-calculated-summary {
            background: #fff;
            border: 1px solid #0f172a;
            border-radius: 8px;
            margin-bottom: 16px;
            overflow: hidden;
        }

        .rtu-calculated-summary table {
            width: 100%;
            border-collapse: collapse;
        }

        .rtu-calculated-summary th,
        .rtu-calculated-summary td {
            padding: 10px 14px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }

        .rtu-calculated-summary th {
            background: #0f172a;
            color: #fff;
            font-weight: 700;
            font-size: 13px;
        }

        .rtu-calculated-summary tr:last-child td {
            border-bottom: none;
        }

        .rtu-calculated-summary td.name {
            font-weight: 700;
        }

        .rtu-calculated-summary tr.pk td.name { color: #065f46; }
        .rtu-calculated-summary tr.komori td.name { color: #991b1b; }

        .rtu-calculated-summary td.money {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .rtu-plan-form h1 {
            display: flex;
            justify-content: center;
            font-size: 28px;
            font-weight: 700;
            margin: 8px 0 16px;
            color: #111;
        }

        .rtu-main-tables {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .rtu-sheet-col {
            display: grid;
            gap: 10px;
        }

        .rtu-main-table1 {
            border: 1px solid #000;
            height: fit-content;
            background: #fff;
        }

        .rtu-main-table1 h4 {
            margin: 0;
            padding: 5px 0 5px 10px;
            border-bottom: 1px solid #000;
            font-size: 13px;
            font-weight: 700;
        }

        .rtu-main-table1 table {
            width: 100%;
            border-collapse: collapse;
        }

        .rtu-main-table1 th,
        .rtu-main-table1 td {
            padding: 3px 8px;
            font-size: 12px;
            font-weight: 400;
            text-align: left;
            vertical-align: top;
        }

        .rtu-main-table1 th {
            border-right: 1px solid #000;
            width: 45%;
        }

        .rtu-form2 h4 {
            margin: 0;
            padding: 5px 0 5px 10px;
            border-top: 1px solid #000;
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            font-size: 13px;
            font-weight: 700;
        }

        .rtu-form2 table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
        }

        .rtu-form2 th,
        .rtu-form2 td {
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 4px 6px;
            font-size: 11px;
            text-align: center;
            font-weight: 400;
        }

        .rtu-form2 th:last-child,
        .rtu-form2 td:last-child {
            border-right: none;
        }

        .rtu-plan-image {
            margin-top: 16px;
            text-align: center;
        }

        .rtu-plan-image img {
            max-width: 100%;
            max-height: 48vh;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        @media (max-width: 991px) {
            .rtu-main-tables {
                grid-template-columns: 1fr;
            }
        }

        .rtu-image-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
        }

        .rtu-image-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
        }

        .rtu-image-card img {
            width: 100%;
            height: 180px;
            object-fit: contain;
            background: #f8fafc;
            cursor: pointer;
        }

        .rtu-image-card .rtu-image-label {
            padding: 8px 10px;
            font-size: 11px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            word-break: break-all;
        }

        .rtu-json-toggle {
            margin-bottom: 10px;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
            user-select: none;
        }

        #apiResponseLoader {
            display: none;
            text-align: center;
            padding: 48px 24px;
        }

        .rtu-submit-spinner {
            width: 48px;
            height: 48px;
            border: 4px solid #e2e8f0;
            border-top-color: #22c55e;
            border-radius: 50%;
            animation: rtu-spin 0.9s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes rtu-spin {
            to { transform: rotate(360deg); }
        }

        #apiSubmitStatusText {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
        }

        #apiSubmitStatusStep {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 16px;
        }

        .rtu-submit-steps {
            list-style: none;
            padding: 0;
            margin: 0 auto;
            max-width: 280px;
            text-align: left;
        }

        .rtu-submit-steps li {
            font-size: 13px;
            color: #94a3b8;
            padding: 6px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .rtu-submit-steps li.active {
            color: #15803d;
            font-weight: 600;
        }

        .rtu-submit-steps li.done {
            color: #64748b;
        }

        .rtu-submit-steps li i {
            width: 14px;
            text-align: center;
        }

        .rtu-cad-search-panel {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 20px;
        }

        .rtu-cad-search-panel h4 {
            margin: 0 0 14px;
            font-size: 15px;
            font-weight: 700;
            color: #1e293b;
        }

        .rtu-cad-suggestions {
            display: none;
            max-height: 240px;
            overflow-y: auto;
            margin-top: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #fff;
        }

        .rtu-cad-suggestion {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .rtu-cad-suggestion:last-child {
            border-bottom: none;
        }

        .rtu-cad-suggestion:hover,
        .rtu-cad-suggestion.active {
            background: #f0fdf4;
        }

        .rtu-cad-suggestion-title {
            font-weight: 600;
            color: #0f172a;
            font-size: 13px;
        }

        .rtu-cad-suggestion-meta {
            font-size: 12px;
            color: #64748b;
            margin-top: 4px;
        }

        .rtu-cad-suggestion-corrected {
            color: #15803d;
            font-weight: 600;
        }

        .rtu-selected-cad {
            margin-top: 10px;
            font-size: 12px;
            color: #15803d;
            font-weight: 600;
        }

        .rtu-upload-divider {
            margin: 20px 0 16px;
            border-top: 1px dashed #cbd5e1;
            position: relative;
            text-align: center;
        }

        .rtu-upload-divider span {
            position: relative;
            top: -11px;
            background: #fff;
            padding: 0 12px;
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
        }

        .rtu-source-tabs {
            margin-bottom: 16px;
            border-bottom: 1px solid #e2e8f0;
        }

        .rtu-source-tabs .nav-tabs {
            border-bottom: none;
        }

        .rtu-source-tabs .nav-tabs > li > a {
            font-weight: 600;
            color: #64748b;
            border-radius: 8px 8px 0 0;
        }

        .rtu-source-tabs .nav-tabs > li.active > a {
            color: #15803d;
            border-bottom-color: #fff;
        }

        .rtu-tab-panel {
            padding-top: 4px;
        }

        .rtu-form-status {
            margin-top: 16px;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.5;
        }

        .rtu-form-status.info {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
        }

        .rtu-form-status.success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #15803d;
        }

        .rtu-form-status.warning {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #b45309;
        }

        .rtu-dimension-fields .input-group {
            margin-bottom: 10px;
        }

        .rtu-dimension-fields .input-group-addon {
            min-width: 52px;
            font-weight: 700;
        }

        .rtu-required-note {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 16px;
        }
    </style>
@stop

@section('page_header')
    <h1 class="page-title">
        <i class="voyager-upload"></i> Real Time Uppings
    </h1>
@stop

@section('content')
    <div class="page-content container-fluid">
        <div class="row rtu-split-row">
            <div class="col-md-6">
                <div class="panel panel-bordered rtu-panel">
                    <div class="panel-heading">
                        <h3 class="panel-title">New Upping</h3>
                    </div>
                    <form id="realTimeUppingForm" action="{{ url('admin/real-time-uppings') }}" method="POST">
                        @csrf
                        <input type="hidden" name="dxf_file" id="dxfFileInput" value="">
                        <input type="hidden" name="dxf_source" id="rtuDxfSource" value="">
                        <input type="hidden" name="pdf_id" id="rtuPdfId" value="">
                        <input type="hidden" name="cad_no" id="rtuCadNoHidden" value="">
                        <input type="hidden" name="dimension" id="rtuDimensionHidden" value="">
                        <input type="hidden" name="dimension_values" id="rtuDimensionValues" value="">
                        <div class="panel-body">
                            <p class="rtu-required-note">
                                <span class="text-danger">*</span> Product, quantity, no. of design, and one upping software are required.
                                Choose any one DXF method below.
                            </p>

                            <div class="form-group">
                                <label for="rtuProductSelect" class="font-weight-bold">Product <span class="text-danger">*</span></label>
                                <select id="rtuProductSelect" name="product_id" class="form-control select2" required>
                                    <option value="">Select folding carton product</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->img_name }}</option>
                                    @endforeach
                                </select>
                                <p class="help-block text-muted" style="margin-bottom: 0;">
                                    Product is required for every submission.
                                </p>
                            </div>

                            <div class="rtu-source-tabs">
                                <ul class="nav nav-tabs" role="tablist">
                                    <li role="presentation" class="active">
                                        <a href="#rtuTabCad" data-toggle="tab" role="tab">Existing CAD</a>
                                    </li>
                                    <li role="presentation">
                                        <a href="#rtuTabDimensions" data-toggle="tab" role="tab">New Dimensions</a>
                                    </li>
                                    <li role="presentation">
                                        <a href="#rtuTabUpload" data-toggle="tab" role="tab">Upload DXF</a>
                                    </li>
                                </ul>
                            </div>

                            <div class="tab-content rtu-tab-panel">
                                <div role="tabpanel" class="tab-pane active" id="rtuTabCad">
                                    <div class="rtu-cad-search-panel" style="margin-bottom: 0;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="rtuCadNoSelect" class="font-weight-bold">By CAD Number</label>
                                                    <select id="rtuCadNoSelect" class="form-control select2" disabled>
                                                        <option value="">Select product first</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="rtuDimensionSearch" class="font-weight-bold">By Existing Dimensions</label>
                                                    <input type="text" id="rtuDimensionSearch" class="form-control"
                                                        placeholder="e.g. 2x3x6" autocomplete="off">
                                                </div>
                                            </div>
                                        </div>
                                        <div id="rtuCadSuggestions" class="rtu-cad-suggestions"></div>
                                        <p class="help-block text-muted" style="margin-top: 10px; margin-bottom: 0;">
                                            CAD list is filtered by the product selected above. Entering 3x2x6 will still match 2x3x6.
                                        </p>
                                        <div id="rtuSelectedCadInfo" class="rtu-selected-cad" style="display: none;"></div>
                                    </div>
                                </div>

                                <div role="tabpanel" class="tab-pane" id="rtuTabDimensions">
                                    <div class="rtu-cad-search-panel" style="margin-bottom: 0;">
                                        <div class="form-group">
                                            <label for="rtuQuickDimension" class="font-weight-bold">Quick Entry</label>
                                            <input type="text" id="rtuQuickDimension" class="form-control"
                                                placeholder="e.g. 2 x 3 x 6" autocomplete="off">
                                            <p class="help-block text-muted" style="margin-bottom: 0;">
                                                Values are in inches, matching the product template.
                                            </p>
                                        </div>
                                        <div id="rtuDimensionFields" class="rtu-dimension-fields"></div>
                                        <p id="rtuDimensionProductHint" class="help-block text-muted">
                                            Select a product first to enter custom dimensions. DXF is generated when you submit.
                                        </p>
                                    </div>
                                </div>

                                <div role="tabpanel" class="tab-pane" id="rtuTabUpload">
                                    <div class="form-group" style="margin-bottom: 0;">
                                        <label class="font-weight-bold">Upload DXF File</label>
                                        <div class="col-md-12 fire file-type-parent"
                                            style="padding: 15px; border: 1px dashed #cbd5e1; border-radius: 8px;"
                                            data-dir="real-time-uppings/dxf">
                                            <div class="file-type"
                                                style="cursor: pointer; display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 5px;"
                                                onclick="handelUploadFile(this)">
                                                <img style="width: 80px; height: 80px;"
                                                    src="{{ asset('assets/icons/other.png') }}" alt="DXF">
                                                <label style="margin: 0; cursor: pointer;">Upload DXF File</label>
                                            </div>
                                            <div class="progress prog_set" id="dxfUploadProgressWrap"
                                                style="margin-top: 10px; display: none;">
                                                <progress style="width: 100%; height: 22px;" value="0" max="100"
                                                    id="progressBar"></progress>
                                            </div>
                                            <input style="display: none" type="file" class="firebase-upload-file"
                                                accept=".dxf,application/dxf,application/x-dxf">
                                            <input type="hidden" class="image-url-input">
                                            <p class="help-block text-muted" id="dxfFileName"
                                                style="margin-top: 10px; margin-bottom: 0;">
                                                Click above to select a .dxf file. It will upload automatically.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group" style="margin-top: 20px;">
                                <label for="rtuFinishingSelect" class="font-weight-bold">Finishing <span class="text-danger">*</span></label>
                                <select id="rtuFinishingSelect" name="finishing_ids[]" class="form-control select2" multiple required>
                                    @foreach ($finishes as $finish)
                                        <option value="{{ $finish->id }}"
                                            @if (in_array($finish->id, [22, 41])) selected @endif>
                                            {{ $finish->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="help-block text-muted" style="margin-bottom: 0;">
                                    Default: CMYK 4/0 + Die Cutting. Price uses selected finishes for PK SM &amp; Komori.
                                </p>
                            </div>

                            <div class="form-group" id="rtuPantoneWrap" style="display: none;">
                                <label for="rtuPantoneColors" class="font-weight-bold">Pantone Colors</label>
                                <input type="number" name="pantone_colors" id="rtuPantoneColors" class="form-control"
                                    min="1" max="12" value="1">
                            </div>

                            <div class="form-group">
                                <label for="rtuBoardSelect" class="font-weight-bold">Board / Material</label>
                                <select id="rtuBoardSelect" name="board_id" class="form-control select2">
                                    @foreach ($boards as $board)
                                        <option value="{{ $board->id }}" @if ($board->id == 123) selected @endif>
                                            {{ $board->product_name }}{{ $board->gram ? ' (' . $board->gram . 'g)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="font-weight-bold">Upping Software <span class="text-danger">*</span></label>
                                <div class="rtu-upping-source">
                                    <label class="radio-inline">
                                        <input type="radio" name="upping_source" value="imp" checked>
                                        IMP
                                    </label>
                                    <label class="radio-inline">
                                        <input type="radio" name="upping_source" value="dct">
                                        Die Cut Templates
                                    </label>
                                </div>
                                <p class="help-block text-muted" style="margin-bottom: 0;">
                                    One software at a time. Ups and price come only from the selected upping.
                                </p>
                            </div>

                            <div class="form-group">
                                <label for="quantity" class="font-weight-bold">Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" id="quantity" class="form-control" min="1" required
                                    placeholder="Enter quantity">
                            </div>

                            <div class="form-group">
                                <label for="no_of_design" class="font-weight-bold">No of Design <span class="text-danger">*</span></label>
                                <input type="number" name="no_of_design" id="no_of_design" class="form-control" min="1" required
                                    value="1" placeholder="Enter number of designs">
                            </div>

                            <div class="form-group">
                                <label for="no_of_ups" class="font-weight-bold">No of Ups</label>
                                <input type="number" name="no_of_ups" id="no_of_ups" class="form-control" min="1" readonly
                                    placeholder="Auto from selected upping software">
                                <p class="help-block text-muted" id="rtuUpsHint" style="margin-bottom: 0;">
                                    IMP selected: ups will come from IMP nesting.
                                </p>
                            </div>

                            <div id="rtuFormStatus" class="rtu-form-status info">
                                Select a product, then choose any DXF method above.
                            </div>
                        </div>
                        <div class="panel-footer text-right">
                            <button type="submit" class="btn btn-success" id="realTimeUppingSubmitBtn">
                                <i class="voyager-check"></i> Submit
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-md-6">
                <div class="panel panel-bordered rtu-panel rtu-response-panel">
                    <div class="panel-heading">
                        <h3 class="panel-title">API Response</h3>
                        <span class="rtu-response-status" id="apiResponseStatus">Waiting for submission</span>
                    </div>
                    <div class="panel-body">
                        <div class="rtu-response-empty" id="apiResponseEmpty">
                            Submit the form to see the API response here.
                        </div>
                        <div id="apiResponseSubmitting" style="display: none; text-align: center; padding: 48px 24px;">
                            <div class="rtu-submit-spinner"></div>
                            <div style="font-size: 16px; font-weight: 600; color: #1e293b; margin-top: 8px;">Submitting...</div>
                        </div>
                        <div id="apiResponseLoader">
                            <div class="rtu-submit-spinner"></div>
                            <div id="apiSubmitStatusText">Uploading DXF</div>
                            <div id="apiSubmitStatusStep">Step 1 of 5</div>
                            <ul class="rtu-submit-steps" id="apiSubmitStatusSteps">
                                <li data-step="0"><i class="fa fa-circle"></i> Uploading DXF</li>
                                <li data-step="1"><i class="fa fa-circle-o"></i> Making XML</li>
                                <li data-step="2"><i class="fa fa-circle-o"></i> Processing XML</li>
                                <li data-step="3"><i class="fa fa-circle-o"></i> Generating images</li>
                                <li data-step="4"><i class="fa fa-circle-o"></i> Responding</li>
                            </ul>
                        </div>
                        <div id="apiResponsePlans"></div>
                        <div class="rtu-json-toggle" id="apiResponseJsonToggle" style="display: none;">
                            <i class="fa fa-code"></i> Toggle raw JSON response
                        </div>
                        <pre id="apiResponseContent" style="display: none;"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        const rtuSearchCadsUrl = @json(url('admin/real-time-uppings/search/cads'));
        const rtuProducts = @json($rtuProducts);
        let rtuCadSearchTimer = null;
        let rtuSelectedCad = null;
        let rtuLastSuggestions = [];
        let rtuCadOptions = [];
        let rtuActiveDxfSource = '';

        function handelUploadFile(el) {
            const parent = el.closest('.file-type-parent');
            if (!parent) {
                return;
            }
            const fileInput = parent.querySelector('input.firebase-upload-file');
            if (fileInput) {
                fileInput.click();
            }
        }

        function setDxfFileValue(url, source) {
            $('#dxfFileInput').val(url || '');
            if (source) {
                rtuActiveDxfSource = source;
                $('#rtuDxfSource').val(source);
            }
            updateFormReadiness();
        }

        function clearDxfSelection() {
            setDxfFileValue('', '');
            $('#rtuPdfId').val('');
            $('#rtuCadNoHidden').val('');
            $('#rtuDimensionHidden').val('');
            $('#rtuSelectedCadInfo').hide().text('');
            $('#rtuCadSuggestions .rtu-cad-suggestion').removeClass('active');
        }

        function getSelectedProduct() {
            const productId = parseInt($('#rtuProductSelect').val(), 10);
            if (!productId) {
                return null;
            }
            return rtuProducts.find(function(product) {
                return parseInt(product.id, 10) === productId;
            }) || null;
        }

        function renderDimensionFields() {
            const product = getSelectedProduct();
            const $container = $('#rtuDimensionFields');
            const $hint = $('#rtuDimensionProductHint');

            $container.empty();
            $('#rtuQuickDimension').val('');
            $('#rtuDimensionValues').val('');

            if (!product) {
                $hint.text('Select a product first to enter custom dimensions. DXF is generated when you submit.').show();
                return;
            }

            if (!product.has_dieline) {
                $hint.text('This product has no dieline template. Use Existing CAD or Upload DXF instead.').show();
                return;
            }

            $hint.hide();

            const names = product.dimension_names.length
                ? product.dimension_names
                : Array.from({ length: product.dimension_count || 3 }, function(_, index) {
                    return 'D' + (index + 1);
                });

            names.forEach(function(name, index) {
                $container.append(
                    '<div class="input-group">' +
                    '<span class="input-group-addon">' + name + '</span>' +
                    '<input type="number" step="0.001" min="0.001" class="form-control rtu-dimension-input" ' +
                    'data-index="' + index + '" placeholder="Enter ' + name + ' (inches)">' +
                    '</div>'
                );
            });
        }

        function parseQuickDimensionInput(value) {
            return String(value || '')
                .split(/[xX×,\s]+/)
                .map(function(part) {
                    return $.trim(part);
                })
                .filter(function(part) {
                    return part !== '' && !isNaN(part);
                })
                .map(function(part) {
                    return parseFloat(part);
                });
        }

        function collectDimensionValues() {
            const values = [];
            let valid = true;

            $('#rtuDimensionFields .rtu-dimension-input').each(function() {
                const val = parseFloat($(this).val());
                if (isNaN(val) || val <= 0) {
                    valid = false;
                    return;
                }
                values.push(val);
            });

            if (!valid || !values.length) {
                return null;
            }

            return values;
        }

        function syncDimensionValuesHidden() {
            const values = collectDimensionValues();
            $('#rtuDimensionValues').val(values ? JSON.stringify(values) : '');
            return values;
        }

        function applyQuickDimensionToFields() {
            const product = getSelectedProduct();
            if (!product) {
                return;
            }

            const parts = parseQuickDimensionInput($('#rtuQuickDimension').val());
            const fieldCount = $('#rtuDimensionFields .rtu-dimension-input').length;
            if (!parts.length || !fieldCount) {
                return;
            }

            $('#rtuDimensionFields .rtu-dimension-input').each(function(index) {
                if (typeof parts[index] !== 'undefined') {
                    $(this).val(parts[index]);
                }
            });

            syncDimensionValuesHidden();
            updateFormReadiness();
        }

        function updateFormReadiness() {
            const productSelected = !!$('#rtuProductSelect').val();
            const quantity = parseInt($('#quantity').val(), 10);
            const noOfDesign = parseInt($('#no_of_design').val(), 10);
            const hasDxf = !!$.trim($('#dxfFileInput').val());
            const hasDimensionValues = !!syncDimensionValuesHidden();
            const $status = $('#rtuFormStatus');

            if (!productSelected) {
                $status.removeClass('success warning').addClass('info')
                    .text('Step 1: Select a product. Then use any DXF method above.');
                return;
            }

            if (!quantity || quantity < 1 || !noOfDesign || noOfDesign < 1) {
                $status.removeClass('success info').addClass('warning')
                    .text('Step 2: Enter quantity and no. of design. Ups will come from the selected upping software.');
                return;
            }

            if (hasDxf) {
                $status.removeClass('warning info').addClass('success')
                    .text('Ready to submit. DXF is set — click Submit.');
                return;
            }

            if (hasDimensionValues) {
                $status.removeClass('warning info').addClass('success')
                    .text('Ready to submit. DXF will be generated from your dimensions on submit.');
                return;
            }

            $status.removeClass('success info').addClass('warning')
                .text('Step 3: Select an existing CAD, enter new dimensions, or upload a DXF file.');
        }

        function initCadNoSelect2() {
            const $select = $('#rtuCadNoSelect');
            if ($select.hasClass('select2-hidden-accessible')) {
                $select.select2('destroy');
            }
            $select.select2({
                width: '100%',
                placeholder: $select.prop('disabled')
                    ? 'Select product first'
                    : 'Select CAD number',
                allowClear: true
            });
        }

        function resetCadNoSelect(placeholder) {
            const $select = $('#rtuCadNoSelect');
            rtuCadOptions = [];
            $select.empty().append(
                $('<option>', { value: '', text: placeholder || 'Select CAD number' })
            );
            $select.val('').prop('disabled', true);
            initCadNoSelect2();
        }

        function populateCadNoSelect(suggestions) {
            const $select = $('#rtuCadNoSelect');
            rtuCadOptions = suggestions || [];

            $select.empty().append(
                $('<option>', { value: '', text: rtuCadOptions.length ? 'Select CAD number' : 'No CADs found for this product' })
            );

            rtuCadOptions.forEach(function(cad) {
                $select.append(
                    $('<option>', {
                        value: cad.id,
                        text: cad.label
                    })
                );
            });

            $select.prop('disabled', !rtuCadOptions.length);
            initCadNoSelect2();
        }

        function loadCadsForProduct() {
            const productId = $('#rtuProductSelect').val();

            if (!productId) {
                resetCadNoSelect('Select product first');
                $('#rtuCadSuggestions').hide().empty();
                return;
            }

            resetCadNoSelect('Loading CADs...');

            $.get(rtuSearchCadsUrl, {
                product_id: productId,
                list_all: 1
            }).done(function(response) {
                populateCadNoSelect((response && response.suggestions) ? response.suggestions : []);
            }).fail(function() {
                resetCadNoSelect('Failed to load CADs');
            });
        }

        function clearCadSelection(keepSelectValue) {
            rtuSelectedCad = null;
            $('#rtuPdfId').val('');
            $('#rtuCadNoHidden').val('');
            $('#rtuDimensionHidden').val('');
            $('#rtuSelectedCadInfo').hide().text('');
            $('#rtuCadSuggestions .rtu-cad-suggestion').removeClass('active');
            if (!keepSelectValue) {
                $('#rtuCadNoSelect').val('').trigger('change.select2');
            }
        }

        function selectCadSuggestion(cad, syncSelect) {
            rtuSelectedCad = cad;
            setDxfFileValue(cad.dxf_url || '', 'cad_search');
            $('#realTimeUppingForm .image-url-input').val('');
            $('#rtuPdfId').val(cad.id || '');
            $('#rtuCadNoHidden').val(cad.cad_no || '');
            $('#rtuDimensionHidden').val(cad.dimension || '');

            let info = 'Selected CAD# ' + cad.cad_no + ' — DXF ready for submit.';
            if (cad.dimension_corrected) {
                info += ' Dimension corrected to ' + cad.dimension_corrected + '.';
            }
            $('#rtuSelectedCadInfo').text(info).show();
            $('#dxfFileName').text('Using CAD DXF.');

            $('#rtuCadSuggestions .rtu-cad-suggestion').removeClass('active');
            $('#rtuCadSuggestions .rtu-cad-suggestion[data-cad-id="' + cad.id + '"]').addClass('active');

            if (syncSelect !== false) {
                const optionExists = $('#rtuCadNoSelect option[value="' + cad.id + '"]').length > 0;
                if (optionExists) {
                    $('#rtuCadNoSelect').val(String(cad.id)).trigger('change.select2');
                }
            }
        }

        function renderCadSuggestions(suggestions) {
            const $container = $('#rtuCadSuggestions');
            rtuLastSuggestions = suggestions;

            if (!suggestions.length) {
                $container.hide().empty();
                return;
            }

            let html = '';
            suggestions.forEach(function(cad) {
                let meta = 'Dimension: ' + cad.dimension;
                if (cad.dimension_corrected) {
                    meta += ' <span class="rtu-cad-suggestion-corrected">(corrected from ' + cad.dimension_entered + ')</span>';
                }

                html += '<div class="rtu-cad-suggestion" data-cad-id="' + cad.id + '">' +
                    '<div class="rtu-cad-suggestion-title">' + cad.label + '</div>' +
                    '<div class="rtu-cad-suggestion-meta">' + meta + '</div>' +
                    '</div>';
            });

            $container.html(html).show();
        }

        function searchCadsByDimension() {
            const dimension = $.trim($('#rtuDimensionSearch').val());
            const productId = $('#rtuProductSelect').val();

            if (!productId || !dimension) {
                $('#rtuCadSuggestions').hide().empty();
                return;
            }

            $.get(rtuSearchCadsUrl, {
                dimension: dimension,
                product_id: productId
            }).done(function(response) {
                renderCadSuggestions((response && response.suggestions) ? response.suggestions : []);
            }).fail(function() {
                $('#rtuCadSuggestions').hide().empty();
            });
        }

        function scheduleCadSearch() {
            clearTimeout(rtuCadSearchTimer);
            rtuCadSearchTimer = setTimeout(searchCadsByDimension, 300);
        }

        $(document).on('change', '#rtuCadNoSelect', function() {
            const cadId = parseInt($(this).val(), 10);
            if (!cadId) {
                clearCadSelection(true);
                clearDxfSelection();
                updateFormReadiness();
                return;
            }

            const cad = rtuCadOptions.find(function(item) {
                return parseInt(item.id, 10) === cadId;
            });

            if (cad) {
                $('#rtuDimensionSearch').val('');
                $('#rtuCadSuggestions').hide().empty();
                selectCadSuggestion(cad, false);
            }
        });

        $(document).on('input', '#rtuDimensionSearch', function() {
            if (!$('#rtuProductSelect').val()) {
                toastr.info('Please select a product first.');
                return;
            }
            clearCadSelection();
            clearDxfSelection();
            $('#dxfFileName').text('Click above to select a .dxf file. It will upload automatically.');
            scheduleCadSearch();
        });

        $(document).on('change', '#rtuProductSelect', function() {
            clearCadSelection(true);
            clearDxfSelection();
            $('#rtuDimensionSearch').val('');
            $('#rtuCadSuggestions').hide().empty();
            renderDimensionFields();
            loadCadsForProduct();
            updateFormReadiness();
        });

        $(document).on('input', '#rtuQuickDimension', function() {
            applyQuickDimensionToFields();
        });

        $(document).on('input', '.rtu-dimension-input', function() {
            clearDxfSelection();
            syncDimensionValuesHidden();
            updateFormReadiness();
        });

        $(document).on('input', '#quantity, #no_of_design', function() {
            updateFormReadiness();
        });

        $('a[data-toggle="tab"]').on('shown.bs.tab', function() {
            updateFormReadiness();
        });

        $(document).on('click', '.rtu-cad-suggestion', function() {
            const cadId = parseInt($(this).data('cad-id'), 10);
            const cad = rtuLastSuggestions.find(function(item) {
                return parseInt(item.id, 10) === cadId;
            });

            if (cad) {
                selectCadSuggestion(cad, true);
            }
        });

        function setDxfUploadProgress($fire, value) {
            const progressEl = $fire.find('#progressBar')[0];
            if (!progressEl) {
                return;
            }
            progressEl.value = value;
            progressEl.setAttribute('value', value);
        }

        function showDxfUploadProgress($fire) {
            $fire.find('#dxfUploadProgressWrap').show();
            setDxfUploadProgress($fire, 0);
        }

        function getResponseImageUrls(payload) {
            if (payload.image_urls && payload.image_urls.length) {
                return payload.image_urls;
            }

            const apiData = payload.data || {};
            const paths = apiData.image_paths || payload.image_paths || [];

            if (!paths.length) {
                return [];
            }

            const base = window.location.origin;
            return paths.map(function(path) {
                const normalized = String(path).replace(/\\/g, '/');
                const match = normalized.match(/real_time_upping\/.+$/i);
                return match ? (base + '/' + match[0]) : null;
            }).filter(Boolean);
        }

        function renderResponseImages(imageUrls) {
            const $container = $('#apiResponseImages');

            if (!imageUrls.length) {
                $container.hide().empty();
                return;
            }

            let html = '<div class="rtu-image-grid">';
            imageUrls.forEach(function(url, index) {
                const fileName = url.split('/').pop();
                html += '<div class="rtu-image-card">' +
                    '<a href="' + url + '" target="_blank">' +
                    '<img src="' + url + '" alt="Form ' + (index + 1) + '">' +
                    '</a>' +
                    '<div class="rtu-image-label">' + fileName + '</div>' +
                    '</div>';
            });
            html += '</div>';

            $container.html(html).show();
        }

        function formatXmlNumber(value) {
            if (value === null || value === undefined || value === '') {
                return '-';
            }
            const num = parseFloat(value);
            if (isNaN(num)) {
                return value;
            }
            return Number.isInteger(num) ? String(num) : num.toFixed(2);
        }

        function renderPlacedObjects(details) {
            const $container = $('#apiResponsePlacedObjects');

            if (!details || !(details.layouts && details.layouts.length)) {
                $container.hide().empty();
                return;
            }

            let hasObjects = false;
            let html = '';

            details.layouts.forEach(function(layout, index) {
                if (!(layout.placed_objects && layout.placed_objects.length)) {
                    return;
                }

                hasObjects = true;
                html += '<div class="rtu-xml-layout">';
                html += '<div class="rtu-xml-layout-header">Placed Objects' +
                    (details.layouts.length > 1 ? ' — Layout ' + (index + 1) : '') + '</div>';
                html += '<div class="rtu-xml-layout-body">';
                html += '<table class="rtu-xml-table"><thead><tr>' +
                    '<th>SKU</th><th>UPS</th><th>Area %</th><th>Required</th><th>Produced</th><th>Size (W x H)</th>' +
                    '</tr></thead><tbody>';

                layout.placed_objects.forEach(function(obj) {
                    html += '<tr>' +
                        '<td>' + (obj.component_name || '-') + '</td>' +
                        '<td>' + (obj.ups || 0) + '</td>' +
                        '<td>' + (obj.area_usage || '-') + '</td>' +
                        '<td>' + (obj.required_copies || '-') + '</td>' +
                        '<td>' + (obj.produced_copies || '-') + '</td>' +
                        '<td>' + ([obj.width, obj.height].filter(Boolean).join(' x ') || '-') + '</td>' +
                        '</tr>';
                });

                html += '</tbody></table></div></div>';
            });

            if (!hasObjects) {
                $container.hide().empty();
                return;
            }

            $container.html(html).show();
        }

        function formatMoney(value) {
            const num = parseFloat(value);
            if (isNaN(num)) {
                return '-';
            }
            return '$' + num.toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 3
            });
        }

        function formatPlainNumber(value) {
            const num = parseFloat(value);
            if (isNaN(num)) {
                return value === 0 ? '0' : '-';
            }
            return num.toLocaleString(undefined, {
                maximumFractionDigits: 3
            });
        }

        function renderPlanImage(url, alt) {
            if (!url) {
                return '';
            }
            const isPdf = /\.pdf(\?|$)/i.test(url);
            if (isPdf) {
                return '<div class="rtu-plan-image">' +
                    '<embed src="' + url + '" type="application/pdf" width="100%" height="520">' +
                    '<div><a href="' + url + '" target="_blank">Open nesting PDF</a></div>' +
                    '</div>';
            }
            return '<div class="rtu-plan-image">' +
                '<a href="' + url + '" target="_blank">' +
                '<img src="' + url + '" alt="' + (alt || 'Nesting') + '">' +
                '</a></div>';
        }

        function renderPlanForm(form) {
            if (!form) {
                return '';
            }

            const sheet = form.sheet || {};
            let html = '<div class="rtu-plan-form">';
            html += '<h1>Form ' + (form.form_index || 1) + '</h1>';
            html += '<div class="rtu-main-tables">';

            html += '<div class="rtu-sheet-col">';
            html += '<div class="rtu-main-table1"><h4>Sheet</h4><table>';
            html += '<tr><th>Material</th><td>' + (sheet.material || '-') + '</td></tr>';
            html += '<tr><th>Size</th><td>' + (sheet.size || '-') + '</td></tr>';
            html += '<tr><th>Copies</th><td>' + (sheet.copies_display || '-') + '</td></tr>';
            html += '<tr><th>Press</th><td>' + (sheet.press || '-') + '</td></tr>';
            html += '</table></div>';

            html += '<div class="rtu-main-table1"><h4>Cost details</h4><table>';
            (form.cost_details || []).forEach(function(row) {
                const val = row.is_money ? formatMoney(row.value) : formatPlainNumber(row.value);
                html += '<tr><th>' + (row.name || '-') + '</th><td>' + val + '</td></tr>';
            });
            html += '</table></div>';
            html += '</div>';

            html += '<div class="rtu-form2">';
            html += '<h4>Form ' + (form.form_index || 1) + '</h4>';
            html += '<table><thead><tr>' +
                '<th>Name</th><th>Ups</th><th>Required Qty</th><th>Output Qty</th>' +
                '<th>Area usage</th><th>Unit Price</th><th>Total Price</th>' +
                '</tr></thead><tbody>';
            (form.components || []).forEach(function(comp) {
                html += '<tr>' +
                    '<td>' + (comp.name || '-') + '</td>' +
                    '<td>' + (comp.ups || 0) + '</td>' +
                    '<td>' + (comp.required_qty || 0) + '</td>' +
                    '<td>' + (comp.output_qty || 0) + '</td>' +
                    '<td>' + (comp.area_usage !== '' && comp.area_usage != null ? (comp.area_usage + ' %') : '-') + '</td>' +
                    '<td>' + formatMoney(comp.unit_price) + '</td>' +
                    '<td>' + formatMoney(comp.total_price) + '</td>' +
                    '</tr>';
            });
            html += '</tbody></table></div>';

            html += '</div>';

            html += renderPlanImage(form.image_url, 'Form ' + (form.form_index || 1));

            html += '</div>';
            return html;
        }

        function renderPlanBlock(title, className, price) {
            if (!price || !(price.forms && price.forms.length)) {
                return '';
            }

            let html = '<div class="rtu-plan-wrap">';
            html += '<div class="rtu-plan-press-title ' + className + '">' + title + '</div>';
            html += '<div class="rtu-price-meta" style="margin-top:-6px;margin-bottom:12px;">' +
                'Product: ' + formatMoney(price.product_total) +
                ' · Shipment: ' + formatMoney(price.shipment) +
                ' · Weight: ' + formatPlainNumber(price.shipment_weight) + ' kg' +
                ' · <strong>Total: ' + formatMoney(price.total) + '</strong>' +
                ' · Unit: ' + formatMoney(price.unit_price) +
                '</div>';
            price.forms.forEach(function(form) {
                html += renderPlanForm(form);
            });
            html += '</div>';
            return html;
        }

        function renderCalculatedSummary(pricing) {
            const pk = pricing.prices.pk_sm || null;
            const komori = pricing.prices.komori || null;
            if (!pk && !komori) {
                return '';
            }

            function row(className, label, price) {
                if (!price) {
                    return '';
                }
                const productTotal = price.total;
                const productUnit = price.unit_price;
                const calcTotal = (typeof price.calculated_total !== 'undefined')
                    ? price.calculated_total
                    : price.total;
                const calcUnit = (typeof price.calculated_unit !== 'undefined')
                    ? price.calculated_unit
                    : price.unit_price;

                return '<tr class="' + className + '">' +
                    '<td class="name">' + label + '</td>' +
                    '<td class="money">' + formatMoney(productTotal) + ' / ' + formatMoney(productUnit) + '</td>' +
                    '<td class="money">' + formatMoney(calcTotal) + ' / ' + formatMoney(calcUnit) + '</td>' +
                '</tr>';
            }

            return '<div class="rtu-calculated-summary">' +
                '<table>' +
                    '<thead><tr>' +
                        '<th>Name</th>' +
                        '<th>Product Price / Unit</th>' +
                        '<th>Calculated Price / Unit</th>' +
                    '</tr></thead>' +
                    '<tbody>' +
                        row('pk', 'PK SM', pk) +
                        row('komori', 'Komori', komori) +
                    '</tbody>' +
                '</table>' +
            '</div>';
        }

        function renderDctNestingMeta(dctNesting) {
            if (!dctNesting) {
                return;
            }

            const $container = $('#apiResponsePlans');
            let html = '';

            if (!dctNesting.success) {
                html += '<div class="alert alert-warning" style="margin-top:12px;">' +
                    (dctNesting.message || 'Die Cut Templates nesting was not available.') +
                    '</div>';
            } else {
                const candidates = dctNesting.candidates || [];
                if (candidates.length) {
                    html += '<div class="rtu-plan-wrap"><div class="rtu-plan-press-title dct">Die Cut Templates layouts compared</div>';
                    html += '<table class="rtu-dct-candidates"><thead><tr>' +
                        '<th>Sheet</th><th>Template</th><th>num_x x num_y</th><th>Ups</th><th>Efficiency</th>' +
                        '</tr></thead><tbody>';
                    candidates.forEach(function(row) {
                        const selected = dctNesting.template_id && row.template_id === dctNesting.template_id;
                        html += '<tr>' +
                            '<td>' + (row.sheet_label || '-') + '</td>' +
                            '<td>' + (selected ? '<strong>Selected </strong>' : '') + (row.template_id || '') + '</td>' +
                            '<td>' + (row.num_x || 0) + ' x ' + (row.num_y || 0) + '</td>' +
                            '<td>' + (row.ups || 0) + '</td>' +
                            '<td>' + (row.efficiency != null ? row.efficiency + '%' : '-') + '</td>' +
                            '</tr>';
                    });
                    html += '</tbody></table></div>';
                }

                if (dctNesting.preview_url || dctNesting.download_url) {
                    html += renderPlanImage(
                        dctNesting.preview_url || dctNesting.download_url,
                        'Die Cut Templates nesting'
                    );
                }
            }

            if (!html) {
                return;
            }

            if ($container.is(':visible') && $container.html()) {
                $container.append(html);
            } else {
                $container.html(html).show();
            }
        }

        function renderPlans(pricing) {
            const $container = $('#apiResponsePlans');

            if (!pricing || !pricing.success || !pricing.prices) {
                if (pricing && pricing.message) {
                    $container.html(
                        '<div class="alert alert-warning" style="margin:0;">' + pricing.message + '</div>'
                    ).show();
                    return;
                }
                $container.hide().empty();
                return;
            }

            const pk = pricing.prices.pk_sm || null;
            const komori = pricing.prices.komori || null;
            const hasPk = !!(pk && pk.forms && pk.forms.length);
            const hasKomori = !!(komori && komori.forms && komori.forms.length);

            if (!hasPk && !hasKomori) {
                $container.hide().empty();
                return;
            }

            let html = '';
            html += renderCalculatedSummary(pricing);
            html += renderPlanBlock(
                pricing.imp_source === 'diecuttemplates' ? 'PK SM Plan — Die Cut Templates' : 'PK SM Plan — IMP',
                'pk',
                pk
            );
            html += renderPlanBlock(
                pricing.imp_source === 'diecuttemplates' ? 'Komori Plan — Die Cut Templates' : 'Komori Plan — IMP',
                'komori',
                komori
            );

            $container.html(html).show();
        }

        function renderApiResponse(payload, isError) {
            $('#apiResponseLoader').hide();
            $('#apiResponseEmpty').hide();
            $('#apiResponseSubmitting').hide();

            const imageUrls = getResponseImageUrls(payload || {});
            const xmlDetails = (payload && payload.xml_details) ? payload.xml_details : null;
            const pricing = (payload && payload.pricing) ? payload.pricing : null;
            const dctNesting = (payload && payload.dct_nesting) ? payload.dct_nesting : null;
            const uppingSource = (payload && payload.upping_source) ? payload.upping_source : 'imp';
            const impUps = (payload && payload.no_of_ups)
                || (pricing && pricing.imp_ups)
                || (dctNesting && dctNesting.ups);
            if (impUps) {
                $('#no_of_ups').val(impUps);
            }

            // Attach images onto forms if backend missed them
            if (pricing && pricing.prices) {
                ['pk_sm', 'komori'].forEach(function(key) {
                    const price = pricing.prices[key];
                    if (!price || !price.forms) {
                        return;
                    }
                    price.forms.forEach(function(form, index) {
                        const dctImage = dctNesting && (dctNesting.preview_url || dctNesting.download_url);
                        if (uppingSource === 'dct' && dctImage) {
                            form.image_url = dctImage;
                        } else if (!form.image_url && imageUrls[index]) {
                            form.image_url = imageUrls[index];
                        } else if (!form.image_url && imageUrls[0]) {
                            form.image_url = imageUrls[0];
                        }
                    });
                });
            }

            renderPlans(pricing);
            if (uppingSource === 'dct') {
                renderDctNestingMeta(dctNesting);
            }

            $('#apiResponseJsonToggle').show();
            $('#apiResponseContent').hide().text(
                typeof payload === 'string' ? payload : JSON.stringify(payload, null, 2)
            );

            const $status = $('#apiResponseStatus');
            if (isError) {
                $status.removeClass('success').addClass('error').text('Request failed');
            } else if (payload && payload.success) {
                $status.removeClass('error').addClass('success').text('Success — plan ready');
            } else {
                $status.removeClass('success').addClass('error').text('Completed with errors');
            }
        }

        var submitStatusTimers = [];
        var submitStatusCompleteCallback = null;

        var IMP_SUBMIT_STATUS_STEPS = [
            { duration: 5000, label: 'Uploading DXF' },
            { duration: 5000, label: 'Making XML' },
            { duration: 5000, label: 'Processing XML' },
            { duration: 10000, label: 'Generating images' },
            { duration: 5000, label: 'Responding' }
        ];

        var DCT_SUBMIT_STATUS_STEPS = [
            { duration: 4000, label: 'Generating dieline' },
            { duration: 6000, label: 'Asking PK SM102 nesting' },
            { duration: 6000, label: 'Checking press sheet fit' },
            { duration: 8000, label: 'Creating DCT layout' },
            { duration: 4000, label: 'Calculating price' }
        ];

        var SUBMIT_STATUS_STEPS = IMP_SUBMIT_STATUS_STEPS.slice();

        function getSelectedUppingSource() {
            return $('input[name="upping_source"]:checked').val() === 'dct' ? 'dct' : 'imp';
        }

        function getSubmitStatusSteps() {
            return getSelectedUppingSource() === 'dct' ? DCT_SUBMIT_STATUS_STEPS : IMP_SUBMIT_STATUS_STEPS;
        }

        function rebuildSubmitStepsList() {
            SUBMIT_STATUS_STEPS = getSubmitStatusSteps();
            const $list = $('#apiSubmitStatusSteps');
            $list.empty();
            SUBMIT_STATUS_STEPS.forEach(function(step, index) {
                $list.append(
                    '<li data-step="' + index + '"><i class="fa ' +
                    (index === 0 ? 'fa-circle' : 'fa-circle-o') +
                    '"></i> ' + step.label + '</li>'
                );
            });
            $('#apiSubmitStatusText').text(SUBMIT_STATUS_STEPS[0].label);
            $('#apiSubmitStatusStep').text('Step 1 of ' + SUBMIT_STATUS_STEPS.length);
        }

        function clearSubmitStatusTimers() {
            submitStatusTimers.forEach(function(timer) {
                clearTimeout(timer);
            });
            submitStatusTimers = [];
        }

        function hideAllResponsePanels() {
            $('#apiResponseEmpty').hide();
            $('#apiResponseSubmitting').hide();
            $('#apiResponseLoader').hide();
            $('#apiResponsePlans').hide().empty();
            $('#apiResponseJsonToggle').hide();
            $('#apiResponseContent').hide();
        }

        function showSubmittingState() {
            hideAllResponsePanels();
            rebuildSubmitStepsList();
            $('#apiResponseSubmitting').hide();
            $('#apiResponseLoader').show();
            updateSubmitStatusUI(0);
            $('#apiResponseStatus').removeClass('success error').text(
                getSelectedUppingSource() === 'dct' ? 'Die Cut Templates upping...' : 'IMP upping...'
            );
        }

        function showImmediateError(payload) {
            clearSubmitStatusTimers();
            hideAllResponsePanels();
            renderApiResponse(payload, true);
            toastr.error((payload && payload.message) ? payload.message : 'Request failed');
        }

        function updateSubmitStatusUI(stepIndex) {
            const step = SUBMIT_STATUS_STEPS[stepIndex];
            if (!step) {
                return;
            }

            $('#apiSubmitStatusText').text(step.label);
            $('#apiSubmitStatusStep').text('Step ' + (stepIndex + 1) + ' of ' + SUBMIT_STATUS_STEPS.length);
            $('#apiResponseStatus').removeClass('success error').text(step.label + '...');

            $('#apiSubmitStatusSteps li').each(function() {
                const index = parseInt($(this).data('step'), 10);
                const $icon = $(this).find('i');

                $(this).removeClass('active done');
                if (index < stepIndex) {
                    $(this).addClass('done');
                    $icon.attr('class', 'fa fa-check');
                } else if (index === stepIndex) {
                    $(this).addClass('active');
                    $icon.attr('class', 'fa fa-spinner fa-spin');
                } else {
                    $icon.attr('class', 'fa fa-circle-o');
                }
            });
        }

        function startSubmitStatusProgress(onComplete) {
            clearSubmitStatusTimers();
            submitStatusCompleteCallback = typeof onComplete === 'function' ? onComplete : null;

            $('#apiResponseSubmitting').hide();
            $('#apiResponseLoader').show();
            updateSubmitStatusUI(0);

            var elapsed = SUBMIT_STATUS_STEPS[0].duration;
            for (var i = 1; i < SUBMIT_STATUS_STEPS.length; i++) {
                (function(stepIndex, delay) {
                    submitStatusTimers.push(setTimeout(function() {
                        updateSubmitStatusUI(stepIndex);
                    }, delay));
                })(i, elapsed);
                elapsed += SUBMIT_STATUS_STEPS[i].duration;
            }
        }

        $('#apiResponseJsonToggle').on('click', function() {
            $('#apiResponseContent').toggle();
        });

        var dxfUploadProgressTimer = null;

        $(document).on('change', '#realTimeUppingForm input.firebase-upload-file', function(e) {
            const $fire = $(this).closest('.fire');
            const file = e.target.files && e.target.files[0];

            if (!file) {
                return;
            }

            clearCadSelection();
            clearDxfSelection();
            $('#rtuDimensionSearch').val('');
            $('#rtuCadSuggestions').hide().empty();

            showDxfUploadProgress($fire);
            $('#dxfFileName').text('Uploading: ' + file.name);

            clearInterval(dxfUploadProgressTimer);
            dxfUploadProgressTimer = setInterval(function() {
                const $bar = $fire.find('#progressBar');
                const val = parseFloat($bar.val()) || parseFloat($bar.attr('value')) || 0;
                setDxfUploadProgress($fire, val);

                const uploadedUrl = $.trim($fire.find('.image-url-input').val());
                if (uploadedUrl) {
                    setDxfUploadProgress($fire, 100);
                    clearCadSelection();
                    setDxfFileValue(uploadedUrl, 'upload');
                    $('#dxfFileName').text('DXF uploaded successfully.');
                    clearInterval(dxfUploadProgressTimer);
                }
            }, 150);
        });

        function syncUploadedDxfToSubmitField() {
            const uploadedUrl = $.trim($('#realTimeUppingForm .image-url-input').val());
            if (uploadedUrl) {
                clearCadSelection();
                setDxfFileValue(uploadedUrl, 'upload');
            }
        }

        $(document).on('input change', '#realTimeUppingForm .image-url-input', function() {
            const $fire = $(this).closest('.fire');
            const url = $(this).val();

            if (url) {
                setDxfUploadProgress($fire, 100);
                clearInterval(dxfUploadProgressTimer);
                clearCadSelection();
                setDxfFileValue(url, 'upload');
                $('#dxfFileName').text('DXF uploaded successfully.');
            }
        });

        var rtuSubmitBtnOriginalHtml = $('#realTimeUppingSubmitBtn').html();

        function setSubmitButtonLoading(isLoading) {
            const $btn = $('#realTimeUppingSubmitBtn');
            if (isLoading) {
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Submitting...');
            } else {
                $btn.prop('disabled', false).html(rtuSubmitBtnOriginalHtml);
            }
        }

        $('#realTimeUppingForm').on('submit', function(e) {
            e.preventDefault();

            const $form = $(this);

            syncUploadedDxfToSubmitField();
            syncDimensionValuesHidden();
            updateFormReadiness();

            if (!$('#rtuProductSelect').val()) {
                toastr.error('Please select a product.');
                $('#rtuProductSelect').focus();
                return;
            }

            const finishingIds = $('#rtuFinishingSelect').val() || [];
            if (!finishingIds.length) {
                toastr.error('Please select at least one finishing.');
                $('#rtuFinishingSelect').select2('open');
                return;
            }

            if (!$('#quantity').val() || parseInt($('#quantity').val(), 10) < 1) {
                toastr.error('Please enter a valid quantity.');
                $('#quantity').focus();
                return;
            }

            if (!$('#no_of_design').val() || parseInt($('#no_of_design').val(), 10) < 1) {
                toastr.error('Please enter a valid number of designs.');
                $('#no_of_design').focus();
                return;
            }

            const hasDxf = !!$.trim($('#dxfFileInput').val());
            const hasDimensions = !!$('#rtuDimensionValues').val();

            if (!hasDxf && !hasDimensions) {
                toastr.error('Please select a CAD, enter new dimensions, or upload a DXF file.');
                return;
            }

            showSubmittingState();
            setSubmitButtonLoading(true);
            startSubmitStatusProgress(null);

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: $form.serialize(),
                success: function(response, textStatus, xhr) {
                    if (xhr.status === 200 && response && response.success) {
                        clearSubmitStatusTimers();
                        submitStatusCompleteCallback = null;
                        renderApiResponse(response, false);
                        toastr.success(response.message || 'Submitted successfully');
                        return;
                    }

                    showImmediateError(response || {
                        success: false,
                        message: 'Request failed.'
                    });
                },
                error: function(xhr) {
                    const payload = xhr.responseJSON || {
                        success: false,
                        message: xhr.statusText || 'Request failed',
                        http_code: xhr.status
                    };
                    showImmediateError(payload);
                },
                complete: function() {
                    setSubmitButtonLoading(false);
                }
            });
        });

        function syncPantoneVisibility() {
            const selected = $('#rtuFinishingSelect').val() || [];
            const hasPantone = selected.map(String).indexOf('24') !== -1;
            $('#rtuPantoneWrap').toggle(hasPantone);
        }

        $('#rtuFinishingSelect').select2({
            width: '100%',
            placeholder: 'Select finishing'
        });

        $('#rtuBoardSelect').select2({
            width: '100%',
            placeholder: 'Select board'
        });

        $(document).on('change', '#rtuFinishingSelect', syncPantoneVisibility);
        syncPantoneVisibility();

        function syncUppingSourceHint() {
            const source = $('input[name="upping_source"]:checked').val();
            if (source === 'dct') {
                $('#rtuUpsHint').text('Die Cut Templates selected: ups will come from DCT nesting on PK SM102 (max sheet 720 x 1030 mm).');
            } else {
                $('#rtuUpsHint').text('IMP selected: ups will come from IMP nesting.');
            }
        }
        $(document).on('change', 'input[name="upping_source"]', function() {
            syncUppingSourceHint();
            rebuildSubmitStepsList();
        });
        syncUppingSourceHint();

        initCadNoSelect2();
        resetCadNoSelect('Select product first');
        renderDimensionFields();
        updateFormReadiness();
    </script>
@stop
