@extends('voyager::master')
@php  $access = new App\ImpUrl(); @endphp
@can('browse',$access)
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-link"></i>
                    Imp URLs
                </p>
                <a href="{{url('admin/imp-urls/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Add New</span>
                </a>
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('message'))
                    <div class="alert alert-{{ Session::get('alert-type', 'info') }} alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
        <style>
            .sortable-ghost {
                opacity: 0.4;
            }
            .sortable-drag {
                cursor: move;
            }
            .drag-handle {
                cursor: move;
                color: #999;
                margin-right: 10px;
                font-size: 16px;
            }
            .drag-handle:hover {
                color: #333;
        }
            .drag-handle::before {
                content: "☰";
                font-size: 18px;
            }
            tbody tr {
                cursor: move;
            }
        </style>
    @stop
    @section('content')
        <div class="panel panel-bordered">
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="imp-urls-table">
                        <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>URL</th>
                            <th>Sort Order</th>
                            <th>Created At</th>
                            <th>Updated At</th>
                            <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                        </tr>
                        </thead>
                        <tbody id="sortable-tbody">
                        @foreach($impUrls as $index => $impUrl)
                            <tr data-id="{{ $impUrl->id }}" data-sort-order="{{ $impUrl->sort_order }}">
                                <td>
                                    <span class="drag-handle" title="Drag to reorder"></span>
                                </td>
                                <td>{{ $impUrl->name }}</td>
                                <td>{{ $impUrl->sort_order }}</td>
                                <td>{{ $impUrl->created_at ? $impUrl->created_at->format('Y-m-d H:i:s') : 'N/A' }}</td>
                                <td>{{ $impUrl->updated_at ? $impUrl->updated_at->format('Y-m-d H:i:s') : 'N/A' }}</td>
                                <td style="display: flex;justify-content: end">
                                    @if(checkUserRoles('admin'))
                                        <a href="{{url("admin/imp-urls/{$impUrl->id}/edit")}}"
                                           title="Edit" class="btn btn-sm btn-primary" style="margin-right: 5px;">
                                            <i class="voyager-edit"></i> <span class="hidden-xs hidden-sm">Edit</span>
                                        </a>
                                        <form onsubmit="return confirm('Are you sure you want to delete this URL?')" 
                                              action="{{url("admin/imp-urls/{$impUrl->id}")}}" 
                                              method="post">
                                            @csrf
                                            @method("DELETE")
                                            <button type="submit" title="Delete" class="btn btn-sm btn-danger">
                                                <i class="voyager-trash"></i>
                                                <span class="hidden-xs hidden-sm">Delete</span>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <script>
        $(document).ready(function() {
            var tbody = document.getElementById('sortable-tbody');
            
            if (tbody) {
                var sortable = Sortable.create(tbody, {
                    handle: '.drag-handle',
                    animation: 150,
                    ghostClass: 'sortable-ghost',
                    dragClass: 'sortable-drag',
                    onEnd: function(evt) {
                        var items = [];
                        var rows = tbody.querySelectorAll('tr');
                        
                        rows.forEach(function(row, index) {
                            var id = row.getAttribute('data-id');
                            var sortOrder = index + 1; // Start from 1
                            items.push({
                                id: id,
                                sort_order: sortOrder
                            });
                        });
                        
                        // Update sort order via AJAX
                        $.ajax({
                            url: '{{ url("admin/imp-urls/update-sort-order") }}',
                            method: 'POST',
                            data: {
                                _token: '{{ csrf_token() }}',
                                items: items
                            },
                            success: function(response) {
                                if (response.success) {
                                    // Update sort_order display in table
                                    rows.forEach(function(row, index) {
                                        var sortOrderCell = row.querySelector('td:nth-child(3)');
                                        if (sortOrderCell) {
                                            sortOrderCell.textContent = index + 1;
                                        }
                                        row.setAttribute('data-sort-order', index + 1);
                                    });
                                    
                                    // Show success message
                                    if (typeof toastr !== 'undefined') {
                                        toastr.success('Sort order updated successfully');
                                    } else {
                                        alert('Sort order updated successfully');
                                    }
                                } else {
                                    // Reload page on error to restore original order
                                    location.reload();
                                }
                            },
                            error: function(xhr) {
                                console.error('Error updating sort order:', xhr);
                                // Reload page on error to restore original order
                                location.reload();
                            }
                        });
                    }
                });
            }
        });
    </script>
@endsection
