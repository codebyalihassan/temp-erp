@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-key"></i>
                    Partner API keys
                </p>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-heading" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <h4 class="panel-title" style="margin: 0;">Records</h4>
                        <a href="{{ url('admin/partner-api-keys/create') }}" class="btn btn-primary btn-add-new">
                            <i class="voyager-plus"></i> <span>Add new</span>
                        </a>
                    </div>
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Domain</th>
                                        <th>App name</th>
                                        <th>App key</th>
                                        <th>API key</th>
                                        <th>Created</th>
                                        <th class="actions text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($keys as $row)
                                        <tr>
                                            <td>{{ $row->id }}</td>
                                            <td>{{ \Illuminate\Support\Str::limit($row->domain, 48) }}</td>
                                            <td>{{ $row->app_name }}</td>
                                            <td>
                                                @if ($row->app_key)
                                                    <code class="copy-key"
                                                        data-copy="{{ e($row->app_key) }}"
                                                        title="Click to copy"
                                                        style="font-size: 11px; cursor: pointer; border-bottom: 1px dashed #999; padding-bottom: 1px;">{{ \Illuminate\Support\Str::limit($row->app_key, 24) }}</code>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>
                                                <code class="copy-key"
                                                    data-copy="{{ e($row->api_key) }}"
                                                    title="Click to copy"
                                                    style="font-size: 11px; cursor: pointer; border-bottom: 1px dashed #999; padding-bottom: 1px;">{{ \Illuminate\Support\Str::limit($row->api_key, 20) }}…</code>
                                            </td>
                                            <td>{{ $row->created_at->format('Y-m-d H:i') }}</td>
                                            <td class="no-sort no-click bread-actions text-right">
                                                <form action="{{ url('admin/partner-api-keys/'.$row->id) }}" method="post" style="display:inline;" onsubmit="return confirm('Remove this partner API key?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger pull-right delete" title="Delete">
                                                        <i class="voyager-trash"></i> <span class="hidden-xs hidden-sm">Delete</span>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">No partner API keys yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div style="margin-top: 12px;">
                            {{ $keys->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        (function () {
            function copyText(text) {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    return navigator.clipboard.writeText(text);
                }
                return new Promise(function (resolve, reject) {
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.position = 'fixed';
                    ta.style.left = '-9999px';
                    document.body.appendChild(ta);
                    ta.select();
                    try {
                        document.execCommand('copy');
                        resolve();
                    } catch (e) {
                        reject(e);
                    }
                    document.body.removeChild(ta);
                });
            }

            function flashCopied(el) {
                var prevTitle = el.getAttribute('title') || '';
                el.setAttribute('title', 'Copied!');
                el.style.color = '#5cb85c';
                setTimeout(function () {
                    el.setAttribute('title', prevTitle || 'Click to copy');
                    el.style.color = '';
                }, 1500);
            }

            document.querySelectorAll('.copy-key').forEach(function (el) {
                el.addEventListener('click', function (e) {
                    e.preventDefault();
                    var text = el.getAttribute('data-copy');
                    if (!text) return;
                    copyText(text).then(function () {
                        flashCopied(el);
                    }).catch(function () {
                        alert('Could not copy. Select and copy manually.');
                    });
                });
            });
        })();
    </script>
@stop
