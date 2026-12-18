@extends('voyager::master')

@php $customerset = App\Models\UsCustomer::first() ?? new App\Models\UsCustomer(); @endphp
@can('browse', $customerset)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    E-comm Role Conversion History
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Jab bhi sale rep e-comm role pe convert / remove ho, yahan save hota hai.
                    Reports isi table se nikalte hain — static Max Carter / Paul Smith checks nahi.
                </p>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        @if (session('message'))
            <div class="alert alert-{{ session('alert-type', 'info') }}">{{ session('message') }}</div>
        @endif

        <div class="row">
            <div class="col-md-5">
                <div class="panel panel-bordered">
                    <div class="panel-heading"><strong>Convert Role</strong></div>
                    <div class="panel-body">
                        <form method="post" action="{{ route('admin.ecom-role-conversion.convert') }}">
                            @csrf
                            <div class="form-group">
                                <label>User / Sale Rep</label>
                                <select name="user_id" class="form-control select2" required style="width:100%;">
                                    <option value="">Select user</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}">
                                            {{ $user->name }} (#{{ $user->id }})
                                            @if (in_array((int) $user->id, $liveEcomIds, true)) — live e_com_user @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Action</label>
                                <select name="action" class="form-control" required>
                                    <option value="assign">Convert TO e-comm</option>
                                    <option value="remove">Convert FROM e-comm (end period)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Effective At</label>
                                <input type="datetime-local" name="effective_at" class="form-control"
                                       value="{{ date('Y-m-d\TH:i') }}">
                                <small class="text-muted">September report ke liye pehle se e-comm thay to start date Sep 1 set karein.</small>
                            </div>
                            <div class="form-group">
                                <label>Notes</label>
                                <input type="text" name="notes" class="form-control" maxlength="255" placeholder="optional">
                            </div>
                            <button type="submit" class="btn btn-primary">Save Conversion</button>
                        </form>
                    </div>
                </div>

                <div class="panel panel-bordered">
                    <div class="panel-heading"><strong>Sync from live <code>e_com_user</code> role</strong></div>
                    <div class="panel-body">
                        <form method="post" action="{{ route('admin.ecom-role-conversion.sync') }}">
                            @csrf
                            <div class="form-group">
                                <label>Default start for newly opened periods</label>
                                <input type="datetime-local" name="default_start_at" class="form-control"
                                       value="2026-09-01T00:00">
                            </div>
                            <button type="submit" class="btn btn-warning"
                                    onclick="return confirm('Sync open/close periods from current e_com_user role?')">
                                Sync Now
                            </button>
                            <p class="text-muted" style="margin-top:10px; font-size:12px; margin-bottom:0;">
                                Live role wale users ka open period banayega; jin ka role nahi un ka period band karega.
                                Static name lists use nahi hoti.
                            </p>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="panel panel-bordered">
                    <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center;">
                        <strong>Saved Periods</strong>
                        <form method="get" action="{{ route('admin.ecom-role-conversion.index') }}" class="form-inline">
                            <select name="status" class="form-control input-sm" onchange="this.form.submit()">
                                <option value="active" @if ($status === 'active') selected @endif>Active only</option>
                                <option value="ended" @if ($status === 'ended') selected @endif>Ended only</option>
                                <option value="all" @if ($status === 'all') selected @endif>All</option>
                            </select>
                        </form>
                    </div>
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="ecom-role-periods-table">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>User</th>
                                    <th>Started</th>
                                    <th>Ended</th>
                                    <th>Source</th>
                                    <th>By</th>
                                    <th>Notes</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse ($periods as $i => $period)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ optional($period->user)->name ?? ('#'.$period->user_id) }}</td>
                                        <td>{{ optional($period->started_at)->format('Y-m-d H:i') }}</td>
                                        <td>
                                            @if ($period->ended_at)
                                                {{ $period->ended_at->format('Y-m-d H:i') }}
                                            @else
                                                <span class="label label-success">Active</span>
                                            @endif
                                        </td>
                                        <td>{{ $period->source }}</td>
                                        <td>{{ optional($period->changer)->name ?? '—' }}</td>
                                        <td>{{ $period->notes ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            No periods yet. Use Sync or Convert Role.
                                        </td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                        <p class="text-muted" style="font-size:12px; margin-bottom:0;">
                            First-time quotation / e-comm reports: user is e-comm for a month if
                            <code>started_at &lt; month_end</code> and (<code>ended_at</code> is null or <code>&gt; month_start</code>).
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    @parent
    <script>
        $(function () {
            if ($.fn.select2) {
                $('.select2').select2();
            }
            if ($.fn.DataTable && $('#ecom-role-periods-table tbody tr').length && !$('#ecom-role-periods-table tbody td.text-muted').length) {
                $('#ecom-role-periods-table').DataTable({
                    pageLength: 25,
                    order: [[2, 'desc']],
                });
            }
        });
    </script>
@stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
