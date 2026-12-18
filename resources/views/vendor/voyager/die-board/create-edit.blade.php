@extends('voyager::master')
@php
    $access = new App\DieBoard();
    $accesmenu = @$view ? 'read' : (@$dieBoard->id ? 'edit' : 'add');
    $subCategoriesData = $subCategories->map(function ($sc) {
        $labels = json_decode((string) ($sc->dimension_name ?? '[]'), true);
        if (! is_array($labels)) {
            $labels = [];
        }
        return [
            'id' => (int) $sc->id,
            'name' => $sc->img_name ?? $sc->name ?? ('Product #' . $sc->id),
            'dimension_labels' => array_values($labels),
        ];
    })->values();
    $initialProducts = old('products');
    if ($initialProducts === null && isset($dieBoard) && $dieBoard && $dieBoard->id) {
        $initialProducts = $dieBoard->dieProducts->map(function ($dp) {
            return [
                'product_id' => (int) $dp->product_id,
                'dimensions' => array_values(is_array($dp->dimensions) ? $dp->dimensions : []),
                'ups' => (int) $dp->ups,
            ];
        })->values()->all();
    }
    if (! is_array($initialProducts) || count($initialProducts) === 0) {
        $initialProducts = [['product_id' => '', 'dimensions' => [], 'ups' => 1]];
    }
    $isViewMode = @$view == 1;
    $isEditMode = isset($dieBoard) && $dieBoard->id;
    $pageHeading = $isViewMode ? 'View die board' : ($isEditMode ? 'Edit die board' : 'Add die board');
@endphp

@can($accesmenu, $access)
    @section('page_title', $isEditMode ? 'Edit die board' : 'New die board')
    
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-8">
                    <div class="die-header-actions d-flex align-items-center" style="margin-top: 15px;">
                        <h1 class="page-title" style="margin: 0; padding: 0;">
                            <i class="voyager-edit"></i>
                            {{ $pageHeading }}
                        </h1>
                        <a href="{{ url('admin/die-boards') }}" class="btn btn-default" style="margin-left: 15px;">
                            <i class="voyager-angle-left"></i> <span>Return Back</span>
                        </a>
                        @if ($isViewMode)
                            @can('edit', $access)
                                <a href="{{ url('admin/die-boards/' . $dieBoard->id . '/edit') }}" class="btn btn-primary">
                                    <i class="voyager-edit"></i> <span>Edit</span>
                                </a>
                            @endcan
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <style>
            .die-board-form-panel {
                border: 0;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.05);
                background: #fff;
                margin-bottom: 30px;
            }
            .die-board-form-panel .panel-body {
                padding: 25px;
            }
            .die-board-form-panel .panel-footer {
                background: #fcfcfc;
                border-top: 1px solid #f0f0f0;
                padding: 20px 25px;
                border-bottom-left-radius: 12px;
                border-bottom-right-radius: 12px;
            }
            .section-label {
                font-size: 14px;
                font-weight: 700;
                color: #242d3e;
                margin-bottom: 20px;
                display: flex;
                align-items: center;
                border-bottom: 1px solid #f0f0f0;
                padding-bottom: 10px;
            }
            .section-label i {
                margin-right: 8px;
                color: #ff4d0a;
            }
            .form-label {
                font-size: 13px;
                color: #555;
                font-weight: 600;
                margin-bottom: 8px;
                display: block;
            }
            .form-control.solid {
                border-radius: 8px;
                border: 1px solid #e2e8f0;
                background: #fbfcfe;
                height: 42px;
                font-size: 13px;
                transition: all 0.2s;
            }
            .form-control.solid:focus {
                border-color: #ff4d0a;
                background: #fff;
                box-shadow: 0 0 0 3px rgba(255, 77, 10, 0.1);
            }
            .die-product-row {
                background: #f9fbff;
                border: 1px solid #eef2f8;
                border-radius: 10px;
                padding: 15px;
                margin-bottom: 15px;
                position: relative;
                transition: transform 0.2s;
            }
            .die-product-row:hover {
                background: #f6f9ff;
            }
            .die-product-add-another {
                background: #ff4d0a;
                border: 0;
                color: #fff;
                width: 32px;
                height: 32px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: all 0.2s;
            }
            .die-product-add-another:hover {
                transform: scale(1.1);
                background: #e64509;
            }
            .die-product-remove {
                background: #fff;
                border: 1px solid #ffd1d1;
                color: #ff4d4d;
                width: 32px;
                height: 32px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: all 0.2s;
            }
            .die-product-remove:hover {
                background: #ff4d4d;
                color: #fff;
            }
            .die-dimensions-flex {
                display: flex !important;
                align-items: center;
                flex-wrap: wrap;
                gap: 5px;
            }
            .die-dim-seg {
                display: block;
                margin-right: 10px;
            }
            .die-dim-input {
                width: 80px !important;
                text-align: center;
            }
            .die-preview-image {
                max-width: 100%;
                height: auto;
                border-radius: 12px;
                border: 1px solid #eee;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                margin-top: 10px;
            }
            .btn-primary.submit-btn {
                background: #ff4d0a;
                border-color: #ff4d0a;
                padding: 10px 25px;
                font-weight: 700;
                border-radius: 8px;
            }
            .btn-primary.submit-btn:hover {
                background: #e64509;
                border-color: #e64509;
            }
            .select2-container--default .select2-selection--single {
                border-radius: 8px;
                border: 1px solid #e2e8f0;
                height: 42px;
                background: #fbfcfe;
            }
            .select2-container--default .select2-selection--single .select2-selection__rendered {
                line-height: 42px;
                padding-left: 12px;
            }
            .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 40px;
            }
        </style>

        <div class="page-content edit-add container-fluid">
            @if ($errors->any())
                <div class="alert alert-danger" style="border-radius: 10px; margin-bottom: 25px;">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="dieBoardForm" class="form-edit-add"
                  action="{{ isset($dieBoard) && $dieBoard->id ? url('admin/die-boards/' . $dieBoard->id) : url('admin/die-boards') }}"
                  method="post">
                @csrf
                @if (isset($dieBoard) && $dieBoard->id)
                    @method('PUT')
                @endif

                <div class="panel die-board-form-panel">
                    <div class="panel-body">
                        <!-- Section: General Information -->
                        <div class="row">
                            <div class="col-12">
                                <h4 class="section-label"><i class="voyager-info-circled"></i> General Information</h4>
                            </div>
                            
                            <div class="col-md-6 col-lg-3">
                                <div class="form-group">
                                    <label class="form-label">Die Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control solid" name="name"
                                           placeholder="Enter die name"
                                           value="{{ old('name', isset($dieBoard) ? $dieBoard->name : '') }}"
                                           {{ $isViewMode ? 'readonly' : '' }} required>
                                </div>
                            </div>

                            <div class="col-md-6 col-lg-2">
                                <div class="form-group">
                                    <label class="form-label">Sheet Length (mm) <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control solid" name="sheet_length" placeholder="e.g. 1016"
                                           value="{{ old('sheet_length', isset($dieBoard) ? $dieBoard->sheet_length : '') }}"
                                           {{ $isViewMode ? 'readonly' : '' }} required>
                                </div>
                            </div>

                            <div class="col-md-6 col-lg-2">
                                <div class="form-group">
                                    <label class="form-label">Sheet Width (mm) <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control solid" name="sheet_width" placeholder="e.g. 712"
                                           value="{{ old('sheet_width', isset($dieBoard) ? $dieBoard->sheet_width : '') }}"
                                           {{ $isViewMode ? 'readonly' : '' }} required>
                                </div>
                            </div>

                            @if(isset($dieBoard) && $dieBoard->id)
                                <div class="col-md-6 col-lg-2">
                                    <div class="form-group">
                                        <label class="form-label">Status</label>
                                        <select name="status" class="form-control solid" {{ $isViewMode ? 'disabled' : '' }}>
                                            <option value="1" {{ old('status', $dieBoard->status) == 1 ? 'selected' : '' }}>Active</option>
                                            <option value="0" {{ old('status', $dieBoard->status) == 0 ? 'selected' : '' }}>Retired (InActive)</option>
                                        </select>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Section: Products & Upping -->
                        <div class="row" style="margin-top: 15px;">
                            <div class="col-12">
                                <h4 class="section-label"><i class="voyager-list"></i> Products & Upping</h4>
                            </div>
                            
                            <div class="col-12">
                                <div id="die-product-rows">
                                    <!-- Rows will be injected by JavaScript -->
                                </div>
                            </div>
                        </div>

                        <!-- Section: Reference Image -->
                        <div class="row" style="margin-top: 15px;">
                            <div class="col-12">
                                <h4 class="section-label"><i class="voyager-images"></i> Reference Image</h4>
                            </div>
                            
                            <div class="col-12">
                                @if (!$isViewMode)
                                    <div class="form-group fire" data-dir="die-boards">
                                        <label class="form-label">Upload Reference (Die Layout)</label>
                                        <p class="text-muted small mb-2">Select a file to upload to Firebase or manually paste a URL below.</p>
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <input type="file" class="form-control solid firebase-upload-file" accept="image/*" id="uploadDieBoardImage" style="padding: 6px;">
                                            </div>
                                            <div class="col-md-12 mt-3">
                                                <progress value="0" max="100" style="width: 100%; margin-bottom: 8px;" id="progressBar"></progress>
                                                <input type="text" class="form-control solid image-url-input" name="image"
                                                       placeholder="Paste image URL or wait for upload..."
                                                       value="{{ old('image', isset($dieBoard) ? $dieBoard->image : '') }}"
                                                       {{ !isset($dieBoard) || !$dieBoard->id ? 'required' : '' }}>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="form-group">
                                        <label class="form-label">Image URL</label>
                                        <input type="text" class="form-control solid" value="{{ $dieBoard->image }}" readonly>
                                    </div>
                                @endif

                                @if (isset($dieBoard) && $dieBoard->image)
                                    <div class="mt-4 text-center">
                                        <label class="form-label d-block text-left">Layout Preview</label>
                                        <div style="max-width: 500px; margin: 0 auto;">
                                            <img src="{{ $dieBoard->image }}" alt="Die reference" class="die-preview-image">
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if (!$isViewMode)
                        <div class="panel-footer text-right">
                            <a href="{{ url('admin/die-boards') }}" class="btn btn-default" style="margin-right: 10px;">Cancel</a>
                            <button type="submit" id="submitBtn" class="btn btn-primary submit-btn">
                                <i class="voyager-check"></i> {{ $isEditMode ? 'Update Die Board' : 'Save Die Board' }}
                            </button>
                        </div>
                    @endif
                </div>
            </form>
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    <script>
        (function ($) {
            var labelsUrl = "{{ url('admin/die-boards/subcategory-labels') }}";
            var subCategoriesData = @json($subCategoriesData);
            var initialProductRows = @json($initialProducts);
            var viewMode = {{ $isViewMode ? 'true' : 'false' }};

            function escapeHtml(s) {
                if (s === null || s === undefined) return '';
                return String(s)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function subCategoryById(id) {
                var n = parseInt(id, 10);
                for (var i = 0; i < subCategoriesData.length; i++) {
                    if (subCategoriesData[i].id === n) {
                        return subCategoriesData[i];
                    }
                }
                return null;
            }

            function buildProductSelectHtml(selectedId) {
                var html = '<option value="">Select a product type</option>';
                subCategoriesData.forEach(function (sc) {
                    var sel = (selectedId && parseInt(selectedId, 10) === sc.id) ? ' selected' : '';
                    html += '<option value="' + sc.id + '"' + sel + '>' + escapeHtml(sc.name) + '</option>';
                });
                return html;
            }

            function renderDimensionInputs($row, labels, values, readOnly) {
                var $wrap = $row.find('.die-product-dimensions');
                $wrap.empty();
                readOnly = !!readOnly;
                
                if (!labels || !labels.length) {
                    $wrap.append('<div class="text-muted small py-2">Select a product to enter dimensions...</div>');
                    return;
                }

                var $flex = $('<div class="die-dimensions-flex"></div>');
                labels.forEach(function (label, j) {
                    if (j > 0) {
                        $flex.append('<span class="mx-2 text-muted" style="margin-top: 20px;">×</span>');
                    }
                    var val = values && values[j] !== undefined && values[j] !== null ? values[j] : '';
                    var ro = readOnly ? ' readonly' : '';
                    var req = readOnly ? '' : ' required';
                    
                    var $seg = $('<div class="die-dim-seg"></div>');
                    $seg.append('<label class="form-label small mb-1">' + escapeHtml(label) + '</label>');
                    $seg.append('<input type="text" class="form-control solid die-dim-input" data-dim-index="' + j + '" value="' + escapeHtml(val) + '" placeholder="0" ' + ro + req + '>');
                    $flex.append($seg);
                });
                $wrap.append($flex);
            }

            function loadDimensionsForRow($row, values, readOnly) {
                var pid = $row.find('.die-product-select').val();
                var sc = subCategoryById(pid);
                if (sc && sc.dimension_labels && sc.dimension_labels.length) {
                    renderDimensionInputs($row, sc.dimension_labels, values || [], readOnly);
                    return;
                }
                if (pid) {
                    $.getJSON(labelsUrl + '/' + encodeURIComponent(pid), function (res) {
                        var labels = res.labels || [];
                        renderDimensionInputs($row, labels, values || [], readOnly);
                        reindexProductRows();
                    }).fail(function () {
                        renderDimensionInputs($row, [], [], readOnly);
                    });
                } else {
                    renderDimensionInputs($row, [], [], readOnly);
                }
            }

            function reindexProductRows() {
                $('#die-product-rows .die-product-row').each(function (i) {
                    var $row = $(this);
                    $row.find('.die-product-select').attr('name', 'products[' + i + '][product_id]');
                    $row.find('.die-product-ups').attr('name', 'products[' + i + '][ups]');
                    $row.find('.die-dim-input').each(function () {
                        var j = $(this).data('dim-index');
                        $(this).attr('name', 'products[' + i + '][dimensions][' + j + ']');
                    });
                });
                refreshRowActions();
            }

            function refreshRowActions() {
                var count = $('#die-product-rows .die-product-row').length;
                $('#die-product-rows .die-product-row').each(function (i) {
                    var $row = $(this);
                    var $add = $row.find('.die-product-add-another');
                    var $rem = $row.find('.die-product-remove');
                    
                    if (viewMode) {
                        $add.hide();
                        $rem.hide();
                        return;
                    }
                    
                    if (i === count - 1) {
                        $add.css('visibility', 'visible');
                    } else {
                        $add.css('visibility', 'hidden');
                    }
                    
                    if (count > 1) {
                        $rem.css('visibility', 'visible');
                    } else {
                        $rem.css('visibility', 'hidden');
                    }
                });
            }

            function addProductRow(data) {
                data = data || {};
                var ro = viewMode ? 'disabled' : '';
                var html = 
                    '<div class="die-product-row">' +
                        '<div class="row align-items-center">' +
                            '<div class="col-md-4">' +
                                '<label class="form-label small mb-1">Product Category <span class="text-danger">*</span></label>' +
                                '<select class="form-control solid die-product-select" ' + ro + ' required>' +
                                    buildProductSelectHtml(data.product_id) + 
                                '</select>' +
                            '</div>' +
                            '<div class="col-md-5">' +
                                '<div class="die-product-dimensions"></div>' +
                            '</div>' +
                            '<div class="col-md-2">' +
                                '<label class="form-label small mb-1">Total Ups <span class="text-danger">*</span></label>' +
                                '<input type="number" min="1" class="form-control solid die-product-ups" value="' + (data.ups || 1) + '" ' + (viewMode ? 'readonly' : '') + ' required>' +
                            '</div>' +
                            '<div class="col-md-1 d-flex gap-2" style="padding-top: 20px;">' +
                                '<button type="button" class="die-product-remove" title="Remove"><i class="voyager-trash"></i></button>' +
                                '<button type="button" class="die-product-add-another" title="Add another"><i class="voyager-plus"></i></button>' +
                            '</div>' +
                        '</div>' +
                    '</div>';
                
                var $row = $(html);
                $('#die-product-rows').append($row);
                
                if (typeof $.fn.select2 === 'function') {
                    $row.find('.die-product-select').select2({ width: '100%' });
                }
                
                loadDimensionsForRow($row, data.dimensions || [], viewMode);
                reindexProductRows();
            }

            $(document).ready(function () {
                $('#die-product-rows').empty();
                initialProductRows.forEach(function (row) {
                    addProductRow(row);
                });

                $(document).on('change', '.die-product-select', function () {
                    var $row = $(this).closest('.die-product-row');
                    loadDimensionsForRow($row, [], viewMode);
                    reindexProductRows();
                });

                $(document).on('click', '.die-product-add-another', function () {
                    addProductRow({ product_id: '', dimensions: [], ups: 1 });
                });

                $(document).on('click', '.die-product-remove', function () {
                    if ($('#die-product-rows .die-product-row').length > 1) {
                        $(this).closest('.die-product-row').remove();
                        reindexProductRows();
                    }
                });
            });
        })(jQuery);
    </script>
@stop
