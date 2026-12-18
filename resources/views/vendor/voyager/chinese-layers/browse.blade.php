@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-layers"></i>
                    Chinese Layer Details
                </p>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <label for="chinese_layer_select">Select Chinese Layer</label>
                                <select id="chinese_layer_select" class="form-control select2" style="width: 100%;">
                                    <option value="">Select Chinese Layer...</option>
                                    @foreach($layers as $layer)
                                        <option value="{{ $layer->id }}"
                                            @if($selectedLayerId == $layer->id) selected @endif>
                                            {{ $layer->display_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div id="layer-info" class="row" style="margin-top: 20px; @if(!$selectedLayer) display: none; @endif">
                            <div class="col-md-12">
                                <div class="alert alert-info" style="margin-bottom: 0;">
                                    <strong>Selected Layer:</strong>
                                    <span id="info-layer-name">{{ optional($selectedLayer)->display_name }}</span>
                                    &nbsp;|&nbsp;
                                    <strong>Total Details:</strong>
                                    <span id="info-detail-count">{{ $details->count() }}</span>
                                </div>
                            </div>
                        </div>

                        <div id="details-container" style="margin-top: 20px;">
                            @if($selectedLayer)
                                @include('vendor.voyager.chinese-layers.partials.details-list', ['details' => $details])
                            @else
                                <div class="alert alert-warning text-center" id="no-layer-selected">
                                    Please select a Chinese layer to view its details.
                                </div>
                            @endif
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
            $('#chinese_layer_select').select2({
                placeholder: 'Select Chinese Layer...',
                allowClear: true,
            });

            $('#chinese_layer_select').on('change', function () {
                var layerId = $(this).val();

                if (!layerId) {
                    $('#layer-info').hide();
                    $('#details-container').html(
                        '<div class="alert alert-warning text-center">Please select a Chinese layer to view its details.</div>'
                    );
                    return;
                }

                $('#details-container').html(
                    '<div class="text-center" style="padding: 30px;"><i class="voyager-refresh"></i> Loading layer details...</div>'
                );

                $.get('{{ url('admin/chinese-layers') }}/' + layerId + '/details', function (response) {
                    if (response.status !== 'success') {
                        $('#details-container').html(
                            '<div class="alert alert-danger text-center">Failed to load layer details.</div>'
                        );
                        return;
                    }

                    $('#info-layer-name').text(response.layer.name || ('Layer #' + response.layer.id));
                    $('#info-detail-count').text((response.details || []).length);
                    $('#layer-info').show();

                    var details = response.details || [];
                    var html = '';

                    if (!details.length) {
                        html = '<div class="alert alert-warning text-center">No layer details found for this Chinese layer.</div>';
                    } else {
                        html = '<div class="table-responsive"><table class="table table-bordered table-striped">';
                        html += '<thead><tr><th>#</th><th>Chinese ID</th><th>Chinese Name</th><th>Thickness</th><th>Layer ID</th></tr></thead><tbody>';

                        details.forEach(function (detail, index) {
                            html += '<tr>';
                            html += '<td>' + (index + 1) + '</td>';
                            html += '<td>' + (detail.chinese_id ?? '—') + '</td>';
                            html += '<td>' + (detail.chinese_name ?? '—') + '</td>';
                            html += '<td>' + (detail.thickness ?? '—') + '</td>';
                            html += '<td>' + (detail.layer_id ?? '—') + '</td>';
                            html += '</tr>';
                        });

                        html += '</tbody></table></div>';
                    }

                    $('#details-container').html(html);
                }).fail(function () {
                    $('#details-container').html(
                        '<div class="alert alert-danger text-center">Failed to load layer details.</div>'
                    );
                });
            });
        });
    </script>
@stop
