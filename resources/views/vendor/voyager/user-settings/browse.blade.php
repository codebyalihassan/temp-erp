@extends('voyager::master')

@if(auth()->check() && auth()->user()->hasRole('admin'))

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-8" style="margin-bottom: 0">
                <p class="page-title">
                    <i class="voyager-settings"></i>
                    User Settings
                </p>
                <p style="margin: 0 0 10px;">
                    Admin-only. Toggle settings for <strong>other users</strong>.
                    You <strong>cannot</strong> change your own settings on this page.
                </p>
            </div>
            <div class="col-md-4" style="margin-bottom: 0; text-align: right;">
                <a href="{{ route('admin.active-login-sessions') }}" class="btn btn-default btn-sm">
                    Active Login Sessions
                </a>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        @if (session('message'))
            <div class="alert alert-{{ session('alert-type', 'info') }}">
                {{ session('message') }}
            </div>
        @endif

        <div class="panel panel-bordered">
            <div class="panel-heading">
                <h3 class="panel-title" style="margin:0;">Users</h3>
            </div>
            <div class="panel-body">
                @if (empty($availableSettings))
                    <div class="alert alert-warning" style="margin:0;">
                        No toggleable setting columns found on <code>users</code>. Run the holy_screen SQL/migration first.
                    </div>
                @else
                    @php
                        $settingCount = count($availableSettings);
                        $toggleTargets = [];
                        for ($i = 0; $i < $settingCount; $i++) {
                            $toggleTargets[] = 3 + $i;
                        }
                    @endphp
                    <div class="table-responsive">
                        <table id="user-settings-table" class="table table-hover table-bordered" style="width:100%;margin:0;">
                            <thead>
                            <tr>
                                <th style="width:50px;">#</th>
                                <th>Name</th>
                                <th>Email</th>
                                @foreach($availableSettings as $field => $label)
                                    <th style="min-width:140px;">{{ $label }}</th>
                                @endforeach
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($users as $index => $u)
                                @php
                                    $isSelf = (int) $u->id === (int) $authId;
                                @endphp
                                <tr class="{{ $isSelf ? 'warning' : '' }}">
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        {{ $u->name }}
                                        @if ($isSelf)
                                            <span class="label label-warning" style="margin-left:6px;">You</span>
                                        @endif
                                    </td>
                                    <td>{{ $u->email }}</td>
                                    @foreach($availableSettings as $field => $label)
                                        @php $on = (int) ($u->{$field} ?? 0) === 1; @endphp
                                        <td>
                                            @if ($on)
                                                <span class="label label-success">On</span>
                                            @else
                                                <span class="label label-default">Off</span>
                                            @endif

                                            @if ($isSelf)
                                                <button type="button" class="btn btn-xs btn-default" disabled title="You cannot change your own settings">
                                                    Locked
                                                </button>
                                            @else
                                                <form action="{{ route('admin.user-settings.toggle') }}"
                                                      method="POST"
                                                      style="display:inline;margin-left:6px;"
                                                      onsubmit="return confirm('{{ $on ? 'Disable' : 'Enable' }} {{ addslashes($label) }} for {{ addslashes($u->email) }}?');">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $u->id }}">
                                                    <input type="hidden" name="field" value="{{ $field }}">
                                                    <button type="submit"
                                                            class="btn btn-xs {{ $on ? 'btn-warning' : 'btn-success' }}">
                                                        {{ $on ? 'Turn Off' : 'Turn On' }}
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 3 + $settingCount }}" class="text-center">No users found.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        $(function () {
            if (!$.fn.DataTable) {
                return;
            }

            var $table = $('#user-settings-table');
            if (!$table.length || {{ (int) $users->count() }} === 0) {
                return;
            }

            $table.DataTable({
                order: [[1, 'asc']],
                pageLength: 50,
                lengthMenu: [[25, 50, 100, -1], [25, 50, 100, 'All']],
                autoWidth: false,
                columnDefs: [
                    { orderable: false, targets: @json($toggleTargets ?? []) },
                    { width: '50px', targets: 0 }
                ]
            });
        });
    </script>
@stop

@else
    <script>window.location = '/admin';</script>
@endif
