@extends('voyager::master')

@php  $access = new App\ColorWingProductsSynchronization(); @endphp
@can('browse',$access)
    @section('page_header')
        <div id="page-header" style="margin-bottom: 0px">
            <p class="page-title">
                <i class="voyager-news"></i>
                ColorWing Products Synchronization
            </p>
        </div>
        <div id="status-message" class="col-md-5" style="margin-bottom: 0px">
            @if ($message = Session::get('info'))
                <div class="alert alert-success alert-block" style="opacity: 0.7">
                    <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                    </button>
                    <strong>{{ $message }}</strong>
                </div>
            @endif
        </div>
    @endsection
    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <form method="get" action="{{ url()->current() }}" class="form-inline" style="margin-bottom: 15px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                    <label for="sync_status" style="margin: 0; font-weight: 600;">Sync status</label>
                                    <select name="sync_status" id="sync_status" class="form-control" onchange="this.form.submit()">
                                        <option value="all" @if(($syncStatus ?? 'all') === 'all') selected @endif>All</option>
                                        <option value="synced" @if(($syncStatus ?? 'all') === 'synced') selected @endif>Synced</option>
                                        <option value="non_synced" @if(($syncStatus ?? 'all') === 'non_synced') selected @endif>Non synced</option>
                                    </select>
                                </form>

                                @if(empty($typeIds))
                                    <div class="alert alert-info" style="margin-bottom: 0;">
                                        No products found for the selected sync status.
                                    </div>
                                @else
                                    @php
                                        $firstType = (string) ($typeIds[0] ?? '');
                                    @endphp
                                    <ul class="nav nav-tabs" id="myTab"
                                        style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                        @foreach($typeIds as $type)
                                            @php
                                                $materialCount = count($materialsByType[$type] ?? []);
                                                $finishCount = count($finishesByType[$type] ?? []);
                                            @endphp
                                            <li class="{{ (string) $type === $firstType ? 'active' : '' }}"
                                                style="margin-right: 10px;">
                                                <a data-toggle="tab" href="#type_{{$type}}"
                                                   style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                    {{ $types[$type]->name ?? ('Type '.$type) }}
                                                    {{-- <span class="badge" style="margin-left: 4px; background:#0f766e;">M {{ $materialCount }}</span>
                                                    <span class="badge" style="margin-left: 2px; background:#1d4ed8;">F {{ $finishCount }}</span> --}}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <div class="tab-content">
                                        @foreach($typeIds as $type)
                                            @php
                                                $materials = $materialsByType[$type] ?? [];
                                                $finishes = $finishesByType[$type] ?? [];
                                                $isFirstType = (string) $type === $firstType;
                                            @endphp
                                            <div id="type_{{$type}}"
                                                 class="tab-pane fade in {{ $isFirstType ? 'active' : '' }}">

                                                <ul class="nav nav-tabs" id="subTab_{{$type}}"
                                                    style="display: flex; justify-content: center; background-color: #f8fafc; padding: 8px; margin-top: 12px; border-bottom: 1px solid #e2e8f0;">
                                                    <li class="active" style="margin-right: 10px;">
                                                        <a data-toggle="tab" href="#type_{{$type}}_materials"
                                                           style="color: #065f46; font-weight: bold; text-decoration: none; padding: 8px 14px; border-radius: 5px;">
                                                            Materials
                                                            <span class="badge" style="margin-left: 4px; background:#0f766e;">{{ count($materials) }}</span>
                                                        </a>
                                                    </li>
                                                    <li style="margin-right: 10px;">
                                                        <a data-toggle="tab" href="#type_{{$type}}_finishes"
                                                           style="color: #1e3a8a; font-weight: bold; text-decoration: none; padding: 8px 14px; border-radius: 5px;">
                                                            Finishes
                                                            <span class="badge" style="margin-left: 4px; background:#1d4ed8;">{{ count($finishes) }}</span>
                                                        </a>
                                                    </li>
                                                </ul>

                                                <div class="tab-content">
                                                    <div id="type_{{$type}}_materials"
                                                         class="tab-pane fade in active">
                                                        <div class="panel panel-default" style="margin-top: 12px; border-top: 0;">
                                                            <div class="panel-body" style="padding: 0;">
                                                                <div class="table-responsive">
                                                                    <table class="table table-hover data-table" style="width: 100% !important; margin-bottom: 0;">
                                                                        <thead>
                                                                        <tr>
                                                                            <th>ERP Material Name</th>
                                                                            <th>ColorWing Material</th>
                                                                        </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                        @forelse($materials as $material)
                                                                            <tr>
                                                                                <td @if(empty($material["color_wing_ref_id"])) style="color: red;" @endif>{{ $material["name"] }}</td>
                                                                                <td>
                                                                                    <select data-id="{{ $material["id"] }}"
                                                                                            data-finish_type="material"
                                                                                            class="select2"
                                                                                            onchange="handleProductChange(this)">
                                                                                        <option value="">Please Select</option>
                                                                                        @foreach(($types[$type]->material ?? []) as $product)
                                                                                            <option
                                                                                                @if(($material["color_wing_ref_id"] ?? null) == ($product["id"] ?? null)) selected @endif
                                                                                                value="{{ $product["id"] }}">{{ $product["name"] }}</option>
                                                                                        @endforeach
                                                                                    </select>
                                                                                </td>
                                                                            </tr>
                                                                        @empty
                                                                            <tr>
                                                                                <td colspan="2" class="text-muted">No materials for this type.</td>
                                                                            </tr>
                                                                        @endforelse
                                                                        </tbody>
                                                                    </table>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div id="type_{{$type}}_finishes"
                                                         class="tab-pane fade">
                                                        <div class="panel panel-default" style="margin-top: 12px; border-top: 0;">
                                                            <div class="panel-body" style="padding: 0;">
                                                                <div class="table-responsive">
                                                                    <table class="table table-hover data-table" style="width: 100% !important; margin-bottom: 0;">
                                                                        <thead>
                                                                        <tr>
                                                                            <th>ERP Finish Name</th>
                                                                            <th>ColorWing Finish</th>
                                                                        </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                        @forelse($finishes as $finish)
                                                                            <tr>
                                                                                <td @if(empty($finish["color_wing_ref_id"])) style="color: red;" @endif>{{ $finish["name"] }}</td>
                                                                                <td>
                                                                                    <select data-id="{{ $finish["id"] }}"
                                                                                            data-finish_type="finish"
                                                                                            class="select2"
                                                                                            onchange="handleProductChange(this)">
                                                                                        <option value="">Please Select</option>
                                                                                        @foreach(($types[$type]->finish ?? []) as $product)
                                                                                            <option
                                                                                                @if(($finish["color_wing_ref_id"] ?? null) == ($product["id"] ?? null)) selected @endif
                                                                                                value="{{ $product["id"] }}">{{ $product["name"] }}</option>
                                                                                        @endforeach
                                                                                    </select>
                                                                                </td>
                                                                            </tr>
                                                                        @empty
                                                                            <tr>
                                                                                <td colspan="2" class="text-muted">No finishes for this type.</td>
                                                                            </tr>
                                                                        @endforelse
                                                                        </tbody>
                                                                    </table>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
@endcan
@section('javascript')
    <script>
        $(document).ready(function () {
            $('.data-table').each(function () {
                if ($.fn.DataTable.isDataTable(this)) {
                    return;
                }
                $(this).DataTable({
                    pageLength: 100,
                    columnDefs: [
                        {
                            targets: 1,
                            searchable: false
                        }
                    ]
                });
            });

            $('a[data-toggle="tab"]').on('shown.bs.tab', function () {
                $($.fn.dataTable.tables(true)).DataTable().columns.adjust();
            });
        });

        function handleProductChange(selectBox) {
            const productId = selectBox.value
            const type = selectBox.getAttribute("data-finish_type")
            const id = selectBox.getAttribute("data-id")
            $.ajax({
                url: `/admin/color-wing-products-synchronizations/${id}`,
                type: 'PUT',
                data: {color_wing_ref_id: productId, type: type},
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                success: function (response) {
                    if (response.status) {
                        toastr.success(response.message)
                    } else {
                        toastr.error(response.message)
                    }
                },
                error: function (xhr, status, error) {
                    toastr.error("Some error in Request")
                }
            });
        }
    </script>

@stop
