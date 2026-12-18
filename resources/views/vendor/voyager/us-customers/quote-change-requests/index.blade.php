@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <p class="page-title"><i class="voyager-params"></i> Quote Change Requests</p>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        @if(session('message'))
                            <div class="alert alert-{{ session('alert-type', 'info') }} alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                {{ session('message') }}
                            </div>
                        @endif

                        <ul class="nav nav-tabs" style="margin-bottom: 16px;">
                            @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                                <li class="{{ $status === $key ? 'active' : '' }}">
                                    <a href="{{ url('admin/quote-change-requests') }}?status={{ $key }}">
                                        {{ $label }}
                                        <span class="badge">{{ $counts[$key] ?? 0 }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        <table class="table table-striped table-bordered">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Quote / RFQ</th>
                                <th>Source</th>
                                <th>Submitted by</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($requests as $req)
                                <tr>
                                    <td>{{ $req->id }}</td>
                                    <td>
                                        <a href="{{ url('admin/us-customer-order-latests/' . $req->query_id) }}">
                                            {{ $req->queryRecord->order_ref ?? ('RFQ #' . $req->query_id) }}
                                        </a>
                                        <br>
                                        <small>{{ optional(optional($req->queryRecord)->customer)->company_name }}</small>
                                    </td>
                                    <td>{{ ucfirst($req->source_type) }} #{{ $req->source_id }}</td>
                                    <td>{{ $req->submittedByUser->name ?? '—' }}</td>
                                    <td>{{ optional($req->created_at)->format('d M Y H:i') }}</td>
                                    <td>{{ ucfirst($req->status) }}</td>
                                    <td class="text-right">
                                        <a href="{{ url('admin/quote-change-requests/' . $req->id) }}" class="btn btn-sm btn-default">View</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center">No {{ $status }} requests.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                        {{ $requests->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
