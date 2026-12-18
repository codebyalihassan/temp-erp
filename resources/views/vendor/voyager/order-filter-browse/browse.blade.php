@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-search"></i>
                    Orders Filter Browse
                </p>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .ofb-panel .form-group { margin-bottom: 12px; }
        .ofb-panel label { font-weight: 600; display: block; margin-bottom: 4px; }
        .ofb-loader {
            position: absolute;
            inset: 0;
            z-index: 20;
            background: rgba(255, 255, 255, 0.75);
            display: none;
            align-items: center;
            justify-content: center;
            min-height: 180px;
        }
        .ofb-loader.active { display: flex; }
        .ofb-spinner {
            width: 36px;
            height: 36px;
            margin: 0 auto 10px;
            border: 4px solid #dbe3ef;
            border-top-color: #22a7f0;
            border-radius: 50%;
            animation: ofb-spin 0.7s linear infinite;
        }
        @keyframes ofb-spin { to { transform: rotate(360deg); } }
        .ofb-size-row {
            display: flex;
            gap: 8px;
            align-items: center;
            margin-bottom: 8px;
        }
        .ofb-size-row .select2-container,
        .ofb-size-row .form-control {
            flex: 1;
            min-width: 0;
        }
        .ofb-size-row .btn-remove-size {
            flex: 0 0 auto;
        }
        #ofb-table td, #ofb-table th {
            white-space: nowrap;
            vertical-align: middle;
        }
        #ofb-table td.ofb-wrap {
            white-space: normal;
            min-width: 140px;
        }
        .ofb-hint { color: #888; font-size: 12px; margin-top: 2px; }
        .select2-container { width: 100% !important; }
    </style>
@stop

@section('content')
    <div class="page-content browse container-fluid ofb-panel">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <form id="ofb-filter-form" onsubmit="return false;">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Category</label>
                                        <select id="ofb-category" class="form-control">
                                            <option value="">Select category</option>
                                            @foreach($categories as $category)
                                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Product</label>
                                        <select id="ofb-products" class="form-control" multiple disabled></select>
                                        <div class="ofb-hint">Depends on category</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Material</label>
                                        <select id="ofb-materials" class="form-control" multiple disabled></select>
                                        <div class="ofb-hint">Depends on category</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Finishes</label>
                                        <select id="ofb-finishes" class="form-control" multiple disabled></select>
                                        <div class="ofb-hint">Depends on category</div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Microns</label>
                                        <select id="ofb-microns" class="form-control" multiple disabled></select>
                                        <div class="ofb-hint">Common micron values</div>
                                    </div>
                                </div>
                                <div class="col-md-9">
                                    <div class="form-group">
                                        <label>
                                            By Size
                                            <button type="button" id="ofb-add-size" class="btn btn-xs btn-primary" style="margin-left: 8px;" disabled>
                                                + Add size
                                            </button>
                                        </label>
                                        <div id="ofb-size-rows"></div>
                                        <div class="ofb-hint">Each row = size type + size value. Multiple rows allowed.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="row" style="margin-top: 4px;">
                                <div class="col-md-12">
                                    <button type="button" id="ofb-search" class="btn btn-primary" disabled>
                                        <i class="voyager-search"></i> Search Orders
                                    </button>
                                    <button type="button" id="ofb-reset" class="btn btn-default">Reset</button>
                                    <span id="ofb-result-count" class="text-muted" style="margin-left: 12px;"></span>
                                </div>
                            </div>
                        </form>

                        <hr>

                        <div class="table-responsive" style="position: relative;">
                            <div id="ofb-loader" class="ofb-loader">
                                <div style="text-align:center;font-weight:600;color:#555;">
                                    <div class="ofb-spinner"></div>
                                    <div>Loading orders...</div>
                                </div>
                            </div>
                            <table id="ofb-table" class="table table-hover table-striped table-bordered" style="width:100%;">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Job Name</th>
                                        <th>Customer</th>
                                        <th>Product</th>
                                        <th>Material</th>
                                        <th>Micron</th>
                                        <th>Size</th>
                                        <th>Finishes</th>
                                        <th>Status</th>
                                        <th>Sale Rep</th>
                                        <th>Created</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        $(function () {
            var defaultSizeTypes = @json($defaultSizeTypes);
            var currentSizeTypes = defaultSizeTypes.slice();
            var table = null;
            var sizeTypeCanonicalMap = {
                w: 'width',
                width: 'width',
                h: 'height',
                height: 'height',
                l: 'length',
                length: 'length',
                g: 'gusset',
                gusset: 'gusset',
                guzzet: 'gusset',
                d: 'diameter',
                dia: 'diameter',
                diameter: 'diameter',
                depth: 'depth',
                thickness: 'thickness'
            };

            function canonicalizeSizeType(type) {
                var key = String(type || '').toLowerCase().trim();
                if (!key) {
                    return '';
                }
                return sizeTypeCanonicalMap[key] || key;
            }

            function uniqueCanonicalTypes(types) {
                var seen = {};
                var out = [];
                (types || []).forEach(function (type) {
                    var label = canonicalizeSizeType(type);
                    if (!label || seen[label]) {
                        return;
                    }
                    seen[label] = true;
                    out.push(label);
                });
                return out.sort();
            }

            function initSelect2($el, placeholder, multiple) {
                if ($el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
                $el.select2({
                    placeholder: placeholder,
                    allowClear: true,
                    width: '100%',
                    multiple: !!multiple
                });
            }

            function setOptions($el, items, valueKey, labelKey) {
                valueKey = valueKey || 'id';
                labelKey = labelKey || 'name';
                var html = '';
                (items || []).forEach(function (item) {
                    html += '<option value="' + item[valueKey] + '">' + $('<div>').text(item[labelKey]).html() + '</option>';
                });
                $el.html(html).trigger('change');
            }

            function setMicronOptions(microns) {
                var html = '';
                (microns || []).forEach(function (micron) {
                    html += '<option value="' + micron + '">' + micron + '</option>';
                });
                $('#ofb-microns').html(html).trigger('change');
            }

            function showLoader() { $('#ofb-loader').addClass('active'); }
            function hideLoader() { $('#ofb-loader').removeClass('active'); }

            function clearDependentFilters() {
                ['#ofb-products', '#ofb-materials', '#ofb-finishes', '#ofb-microns'].forEach(function (sel) {
                    $(sel).prop('disabled', true).html('').trigger('change');
                });
                $('#ofb-add-size').prop('disabled', true);
                $('#ofb-search').prop('disabled', true);
                $('#ofb-size-rows').empty();
                currentSizeTypes = uniqueCanonicalTypes(defaultSizeTypes);
            }

            function sizeTypeOptionsHtml(selected) {
                var selectedCanon = canonicalizeSizeType(selected);
                var html = '<option value="">Size type</option>';
                currentSizeTypes.forEach(function (type) {
                    html += '<option value="' + type + '"' + (selectedCanon === type ? ' selected' : '') + '>' + type + '</option>';
                });
                return html;
            }

            function addSizeRow(prefill) {
                prefill = prefill || {};
                var $row = $('<div class="ofb-size-row"></div>');
                var $type = $('<select class="form-control ofb-size-type"></select>').html(sizeTypeOptionsHtml(prefill.type || ''));
                var $value = $('<input type="text" class="form-control ofb-size-value" placeholder="Size value" value="' + (prefill.value || '') + '">');
                var $remove = $('<button type="button" class="btn btn-danger btn-sm btn-remove-size">&times;</button>');
                $row.append($type, $value, $remove);
                $('#ofb-size-rows').append($row);
                initSelect2($type, 'Size type', false);
                if (prefill.type) {
                    $type.val(canonicalizeSizeType(prefill.type)).trigger('change');
                }
            }

            function refreshSizeTypeSelects() {
                $('#ofb-size-rows .ofb-size-type').each(function () {
                    var current = canonicalizeSizeType($(this).val());
                    $(this).html(sizeTypeOptionsHtml(current));
                    if ($(this).hasClass('select2-hidden-accessible')) {
                        $(this).trigger('change.select2');
                    }
                });
            }

            function collectSizes() {
                var sizes = [];
                $('#ofb-size-rows .ofb-size-row').each(function () {
                    var type = canonicalizeSizeType($(this).find('.ofb-size-type').val());
                    var value = $.trim($(this).find('.ofb-size-value').val() || '');
                    if (type && value !== '') {
                        sizes.push({ type: type, value: value });
                    }
                });
                return sizes;
            }

            function loadCategoryOptions(categoryId) {
                clearDependentFilters();
                if (!categoryId) {
                    return;
                }
                showLoader();
                $.get("{{ url('admin/order-filter-browse/options') }}", { category_id: categoryId })
                    .done(function (res) {
                        if (!res.success) {
                            toastr.error(res.message || 'Failed to load options');
                            return;
                        }
                        setOptions($('#ofb-products'), res.products);
                        setOptions($('#ofb-materials'), res.materials);
                        setOptions($('#ofb-finishes'), res.finishes);
                        setMicronOptions(res.microns);

                        ['#ofb-products', '#ofb-materials', '#ofb-finishes', '#ofb-microns'].forEach(function (sel) {
                            $(sel).prop('disabled', false);
                        });
                        $('#ofb-add-size').prop('disabled', false);
                        $('#ofb-search').prop('disabled', false);

                        currentSizeTypes = uniqueCanonicalTypes(defaultSizeTypes.concat(res.size_types || []));
                        if ($('#ofb-size-rows .ofb-size-row').length === 0) {
                            addSizeRow();
                        } else {
                            refreshSizeTypeSelects();
                        }
                    })
                    .fail(function () {
                        toastr.error('Failed to load category options');
                    })
                    .always(hideLoader);
            }

            function searchOrders() {
                var categoryId = $('#ofb-category').val();
                if (!categoryId) {
                    toastr.warning('Please select a category first');
                    return;
                }

                showLoader();
                $.ajax({
                    url: "{{ url('admin/order-filter-browse/data') }}",
                    method: 'GET',
                    data: {
                        category_id: categoryId,
                        product_ids: $('#ofb-products').val() || [],
                        material_ids: $('#ofb-materials').val() || [],
                        finish_ids: $('#ofb-finishes').val() || [],
                        microns: $('#ofb-microns').val() || [],
                        sizes: collectSizes()
                    }
                }).done(function (res) {
                    if (!res.success) {
                        toastr.error(res.message || 'Search failed');
                        return;
                    }
                    var rows = res.data || [];
                    $('#ofb-result-count').text(rows.length + ' result(s)');
                    if (table) {
                        table.clear().destroy();
                        $('#ofb-table tbody').empty();
                    }
                    var bodyHtml = '';
                    rows.forEach(function (row) {
                        bodyHtml += '<tr>' +
                            '<td><a href="' + row.view_url + '" target="_blank">' + $('<div>').text(row.order_ref || '').html() + '</a></td>' +
                            '<td class="ofb-wrap">' + $('<div>').text(row.job_name || '').html() + '</td>' +
                            '<td class="ofb-wrap">' + $('<div>').text(row.customer || '').html() + '</td>' +
                            '<td class="ofb-wrap">' + $('<div>').text(row.product || '').html() + '</td>' +
                            '<td class="ofb-wrap">' + $('<div>').text(row.material || '').html() + '</td>' +
                            '<td>' + $('<div>').text(row.micron || '').html() + '</td>' +
                            '<td class="ofb-wrap">' + $('<div>').text(row.dimension || '').html() + '</td>' +
                            '<td class="ofb-wrap">' + $('<div>').text(row.finishes || '').html() + '</td>' +
                            '<td>' + $('<div>').text(row.status || '').html() + '</td>' +
                            '<td>' + $('<div>').text(row.sale_rep || '').html() + '</td>' +
                            '<td>' + $('<div>').text(row.created_at || '').html() + '</td>' +
                            '<td><a class="btn btn-sm btn-primary" href="' + row.view_url + '" target="_blank">Open</a></td>' +
                            '</tr>';
                    });
                    $('#ofb-table tbody').html(bodyHtml);
                    table = $('#ofb-table').DataTable({
                        pageLength: 25,
                        order: [[10, 'desc']],
                        autoWidth: false
                    });
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to search orders';
                    toastr.error(msg);
                }).always(hideLoader);
            }

            initSelect2($('#ofb-category'), 'Select category', false);
            initSelect2($('#ofb-products'), 'Select products', true);
            initSelect2($('#ofb-materials'), 'Select materials', true);
            initSelect2($('#ofb-finishes'), 'Select finishes', true);
            initSelect2($('#ofb-microns'), 'Select microns', true);

            $('#ofb-category').on('change', function () {
                loadCategoryOptions($(this).val());
            });

            $('#ofb-add-size').on('click', function () {
                addSizeRow();
            });

            $(document).on('click', '.btn-remove-size', function () {
                $(this).closest('.ofb-size-row').remove();
            });

            $('#ofb-search').on('click', searchOrders);

            $('#ofb-reset').on('click', function () {
                $('#ofb-category').val('').trigger('change');
                clearDependentFilters();
                $('#ofb-result-count').text('');
                if (table) {
                    table.clear().destroy();
                    table = null;
                }
                $('#ofb-table tbody').empty();
            });
        });
    </script>
@stop
