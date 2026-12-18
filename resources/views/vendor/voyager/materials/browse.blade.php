@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-list"></i>
                    Materials
                </p>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .materials-loader {
            position: absolute;
            inset: 0;
            z-index: 20;
            background: rgba(255, 255, 255, 0.75);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 180px;
        }
        .materials-loader-box {
            text-align: center;
            color: #555;
            font-weight: 600;
        }
        .materials-spinner {
            width: 36px;
            height: 36px;
            margin: 0 auto 10px;
            border: 4px solid #dbe3ef;
            border-top-color: #22a7f0;
            border-radius: 50%;
            animation: materials-spin 0.7s linear infinite;
        }
        @keyframes materials-spin {
            to { transform: rotate(360deg); }
        }
        #filter-tag {
            min-width: 280px;
        }
    </style>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <form id="materials-filter-form" class="form-inline" style="margin-bottom: 16px;" onsubmit="return false;">
                            <label>Type</label>
                            <select name="type" id="filter-type" class="form-control materials-filter" style="min-width: 200px; margin: 0 12px 8px 6px;">
                                <option value="">All types</option>
                                @foreach($fileTypes as $fileType)
                                    <option value="{{ $fileType->id }}">{{ $fileType->name }}</option>
                                @endforeach
                            </select>

                            <label>Status</label>
                            <select name="active" id="filter-active" class="form-control materials-filter" style="min-width: 120px; margin: 0 12px 8px 6px;">
                                <option value="">All</option>
                                <option selected value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>

                            <label>Tag</label>
                            <select name="tag[]" id="filter-tag" class="form-control" multiple="multiple" style="min-width: 280px; margin: 0 12px 8px 6px;">
                                @foreach($tags as $tag)
                                    <option value="{{ $tag }}">{{ $tag }}</option>
                                @endforeach
                            </select>
                        </form>

                        <div class="table-responsive" style="position: relative;">
                            <div id="materials-loader" class="materials-loader">
                                <div class="materials-loader-box">
                                    <div class="materials-spinner"></div>
                                    <div>Loading materials...</div>
                                </div>
                            </div>
                            <table id="materials-table" class="table table-hover table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Type</th>
                                        <th>Gram</th>
                                        <th>Tags</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="material-tags-modal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Tags — <span id="material-tags-title"></span></h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="material-tags-id">
                    <label>Select tags</label>
                    <select id="material-tag-select" class="form-control" multiple="multiple">
                        @foreach($tags as $tag)
                            <option value="{{ $tag }}">{{ $tag }}</option>
                        @endforeach
                    </select>
                    <p class="text-muted" style="margin-top: 8px;">A material can have one or more tags.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="save-material-tags">Save</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        $(function () {
            function showLoader() {
                $('#materials-loader').show();
            }
            function hideLoader() {
                $('#materials-loader').hide();
            }

            var table = $('#materials-table').DataTable({
                pageLength: 50,
                order: [[1, 'asc']],
                processing: true,
                language: {
                    processing: 'Loading materials...'
                },
                ajax: {
                    url: '{{ route('admin.materials.data') }}',
                    data: function (d) {
                        d.type = $('#filter-type').val();
                        d.active = $('#filter-active').val();
                        d.tag = $('#filter-tag').val();
                    }
                },
                columns: [
                    { data: 'id' },
                    { data: 'name' },
                    { data: 'type' },
                    { data: 'gram' },
                    { data: 'tags', orderable: false },
                    { data: 'status' },
                    { data: 'edit', orderable: false, searchable: false }
                ]
            });

            $('#materials-table')
                .on('preXhr.dt', showLoader)
                .on('xhr.dt error.dt', hideLoader);

            $('.materials-filter').on('change', function () {
                table.ajax.reload();
            });

            if ($.fn.select2) {
                $('#filter-tag').select2({
                    tags: false,
                    width: '280px',
                    placeholder: 'All tags',
                    allowClear: true
                }).on('change', function () {
                    table.ajax.reload();
                });

                $('#material-tag-select').select2({
                    tags: false,
                    width: '100%',
                    placeholder: 'Select tags',
                    dropdownParent: $('#material-tags-modal')
                });
            }

            $(document).on('click', '.material-tags-btn', function () {
                var id = $(this).data('id');
                var name = $(this).data('name');
                var row = table.row($(this).closest('tr')).data() || {};
                var selected = row.tag_names || [];

                $('#material-tags-id').val(id);
                $('#material-tags-title').text(name);
                $('#material-tag-select').val(selected).trigger('change');
                $('#material-tags-modal').modal('show');
            });

            $('#save-material-tags').on('click', function () {
                var id = $('#material-tags-id').val();
                var tags = $('#material-tag-select').val() || [];
                var $btn = $(this);
                $btn.prop('disabled', true);

                $.ajax({
                    url: '{{ url('admin/materials') }}/' + id + '/tags',
                    method: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        tags: tags
                    },
                    success: function () {
                        $('#material-tags-modal').modal('hide');
                        table.ajax.reload(null, false);
                    },
                    complete: function () {
                        $btn.prop('disabled', false);
                    }
                });
            });
        });
    </script>
@stop
