@extends('voyager::master')
@php $access = new App\DieBoard(); @endphp
@can('browse', $access)
    @section('page_title', 'Die boards')
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <div class="die-board-header-actions">
                        <p class="page-title">
                            <i class="voyager-people"></i>
                            Die boards
                        </p>
                        @can('add', $access)
                            <a href="{{ url('admin/die-boards/create') }}" class="btn btn-success btn-add-new">
                                <i class="voyager-plus"></i> <span>Add New</span>
                            </a>
                        @endcan
                    </div>
                </div>
                <div class="col-md-6" style="margin-bottom: 0px">
                    @if(session('success'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
                            </button>
                            <strong>{{ session('success') }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @stop
    @section('content')
        <style>
            .die-board-header-actions .btn {
                margin-right: 8px;
            }
            .die-board-header-actions .btn:last-child {
                margin-right: 0;
            }
            .die-board-panel {
                border: 1px solid #e6edf7;
                border-radius: 12px;
                overflow: hidden;
            }
            .die-board-panel .panel-body {
                padding: 18px 18px 12px;
            }
            .die-board-table thead th {
                background: #f6f9ff;
                border-bottom: 1px solid #dde6f4 !important;
                font-weight: 700;
                color: #2a3550;
            }
            .die-board-table tbody tr td {
                vertical-align: middle !important;
                border-color: #edf2fb !important;
            }
            .die-name {
                font-weight: 700;
                color: #24324a;
            }
            .die-size-badge {
                display: inline-block;
                padding: 4px 10px;
                border-radius: 20px;
                background: #eef4ff;
                color: #274b8a;
                font-weight: 600;
                font-size: 12px;
                white-space: nowrap;
            }
            .die-products-list {
                margin: 0;
                padding-left: 18px;
            }
            .die-products-list li {
                margin-bottom: 4px;
                font-size: 12px;
                color: #3a4863;
            }
            .die-products-list li:last-child {
                margin-bottom: 0;
            }
            .die-actions {
                display: flex;
                justify-content: flex-end;
                gap: 6px;
                flex-wrap: wrap;
            }
            .die-empty-note {
                font-size: 12px;
                color: #8893a7;
            }
            .die-product-cell {
                max-width: 28rem;
            }
            .die-action-btn {
                width: 38px;
                height: 38px;
                padding: 0;
                border-radius: 50%;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
        </style>

        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered die-board-panel">
                        <div class="panel-body">
                            <div class="table-responsive">
                                <div id="example5_wrapper" class="dataTables_wrapper no-footer">
                                    <table id="sortableTable" class="table die-board-table display mb-2 dataTablesCard job-table table-responsive-xl card-table">
                                        <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Products / dimensions / ups</th>
                                            <th>Sheet Size</th>
                                            <th>Status</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @forelse($dieBoards as $board)
                                            @php
                                                $lines = $board->dieProducts ?? collect();
                                                $productDetailLines = [];
                                                foreach ($lines as $dp) {
                                                    $pname = optional($dp->orderSubCategory)->img_name ?? optional($dp->orderSubCategory)->name ?? '—';
                                                    $vals = is_array($dp->dimensions) ? $dp->dimensions : [];
                                                    $dimStr = $vals !== [] ? implode(' × ', $vals) : '—';
                                                    $ups = (string) $dp->ups;
                                                    $productDetailLines[] = e($pname) . ' — ' . e($dimStr) . ' — ' . e($ups) . ' ups';
                                                }
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div class="die-name">{{ $board->name ?? '—' }}</div>
                                                </td>
                                                <td class="small text-wrap die-product-cell">
                                                    @if(count($productDetailLines) > 0)
                                                        <ul class="die-products-list">
                                                            @foreach($productDetailLines as $line)
                                                                <li>{!! $line !!}</li>
                                                            @endforeach
                                                        </ul>
                                                    @else
                                                        <span class="die-empty-note">No products linked</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($board->sheet_length || $board->sheet_width)
                                                        <span class="die-size-badge">{{ $board->sheet_length }} × {{ $board->sheet_width }}</span>
                                                    @else
                                                        <span class="die-empty-note">Not set</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($board->status == 1)
                                                        <span class="text-success" style="font-weight: 600;">Active</span>
                                                    @else
                                                        <span class="text-secondary" style="font-weight: 600;">InActive</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="die-actions">
                                                        @can('read', $board)
                                                            <a href="{{ url('admin/die-boards/' . $board->id) }}" class="btn btn-info light mr-2 die-action-btn">
                                                                <i class="fa fa-eye"></i>
                                                            </a>
                                                        @endcan
                                                        @can('edit', $board)
                                                            <a href="{{ url('admin/die-boards/' . $board->id . '/edit') }}" class="btn btn-primary light mr-2 die-action-btn">
                                                                <i class="fa fa-pencil"></i>
                                                            </a>
                                                        @endcan
                                                        @can('delete', $access)
                                                            <form action="{{ url('admin/die-boards/' . $board->id) }}" method="POST" style="display:inline;">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-danger light mr-2 die-action-btn" onclick="return confirm('Are you sure you want to delete this die board?');">
                                                                    <i class="fa fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        @endcan
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-4">
                                                    <span class="die-empty-note">No die boards found.</span>
                                                </td>
                                            </tr>
                                        @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                @if(method_exists($dieBoards, 'links'))
                                    <div class="mt-3 d-flex justify-content-end">
                                        {{ $dieBoards->links() }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
@section('javascript')
@stop
