@extends('voyager::master')
@php $access = new App\PaymentTerm(); @endphp
@can('browse', $access)
    @section('page_title', 'Payment Terms')
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <div class="payment-term-header-actions">
                        <p class="page-title">
                            <i class="voyager-credit-card"></i>
                            Payment Terms
                        </p>
                        @can('add', $access)
                            <a href="{{ url('admin/payment-terms/create') }}" class="btn btn-success btn-add-new">
                                <i class="voyager-plus"></i> <span>Add New</span>
                            </a>
                        @endcan
                    </div>
                </div>
                <div class="col-md-6" style="margin-bottom: 0px">
                    @if(session('success'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                            <strong>{{ session('success') }}</strong>
                        </div>
                    @endif
                    @if(session('message'))
                        <div class="alert alert-{{ session('alert-type', 'info') }} alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                            <strong>{{ session('message') }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @stop
    @section('content')
        <style>
            .payment-term-header-actions .btn { margin-right: 8px; }
            .payment-term-panel {
                border: 1px solid #e6edf7;
                border-radius: 12px;
                overflow: hidden;
            }
            .payment-term-panel .panel-body { padding: 18px 18px 12px; }
            .payment-term-table thead th {
                background: #f6f9ff;
                border-bottom: 1px solid #dde6f4 !important;
                font-weight: 700;
                color: #2a3550;
            }
            .payment-term-table tbody tr td {
                vertical-align: middle !important;
                border-color: #edf2fb !important;
            }
            .pt-name { font-weight: 700; color: #24324a; }
            .pt-badge {
                display: inline-block;
                padding: 4px 10px;
                border-radius: 20px;
                background: #eef4ff;
                color: #274b8a;
                font-weight: 600;
                font-size: 12px;
                white-space: nowrap;
            }
            .pt-actions {
                display: flex;
                justify-content: flex-end;
                gap: 6px;
                flex-wrap: wrap;
            }
            .pt-action-btn {
                width: 38px;
                height: 38px;
                padding: 0;
                border-radius: 50%;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            .pt-empty-note { font-size: 12px; color: #8893a7; }
        </style>

        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered payment-term-panel">
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table id="sortableTable" class="table payment-term-table display mb-2">
                                    <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Display Name</th>
                                        <th>Credit</th>
                                        <th>Before Prod</th>
                                        <th>Before Ship</th>
                                        <th>After Ship</th>
                                        <th>After Delivered</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($paymentTerms as $term)
                                        @php $sched = $term->scheduleForDisplay(); @endphp
                                        <tr>
                                            <td>{{ $term->id }}</td>
                                            <td><div class="pt-name">{{ $term->name }}</div></td>
                                            <td>
                                                @if(trim((string) ($term->customer_display_name ?? '')) !== '')
                                                    <div class="pt-name" style="font-weight:600;color:#274b8a;">{{ $term->customer_display_name }}</div>
                                                @else
                                                    <span class="pt-empty-note">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if(!empty($sched['due_days']))
                                                    <span class="pt-badge">{{ $sched['due_days'] }} days</span>
                                                @else
                                                    <span class="pt-empty-note">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if(!empty($sched['before_production_any']))
                                                    Any pay
                                                @elseif($sched['before_production_percent'] !== null)
                                                    {{ rtrim(rtrim(number_format($sched['before_production_percent'], 2, '.', ''), '0'), '.') }}%
                                                @else
                                                    <span class="pt-empty-note">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($sched['before_shipment_percent'] !== null)
                                                    {{ rtrim(rtrim(number_format($sched['before_shipment_percent'], 2, '.', ''), '0'), '.') }}%
                                                @else
                                                    <span class="pt-empty-note">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if(!empty($sched['after_ship_credit_days']))
                                                    <span class="pt-badge">{{ $sched['after_ship_credit_days'] }} days</span>
                                                @else
                                                    <span class="pt-empty-note">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if(!empty($sched['after_delivered']))
                                                    {{ !empty($sched['deliver_days']) ? $sched['deliver_days'] . ' days' : 'Yes' }}
                                                @else
                                                    <span class="pt-empty-note">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($term->status == 1)
                                                    <span class="text-success" style="font-weight: 600;">Active</span>
                                                @else
                                                    <span class="text-secondary" style="font-weight: 600;">InActive</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="pt-actions">
                                                    @can('read', $term)
                                                        <a href="{{ url('admin/payment-terms/' . $term->id) }}" class="btn btn-info light pt-action-btn">
                                                            <i class="fa fa-eye"></i>
                                                        </a>
                                                    @endcan
                                                    @can('edit', $term)
                                                        <a href="{{ url('admin/payment-terms/' . $term->id . '/edit') }}" class="btn btn-primary light pt-action-btn">
                                                            <i class="fa fa-pencil"></i>
                                                        </a>
                                                    @endcan
                                                    @can('delete', $access)
                                                        @if(!in_array((int) $term->id, [1, 2, 3, 4], true))
                                                            <form action="{{ url('admin/payment-terms/' . $term->id) }}" method="POST" style="display:inline;">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-danger light pt-action-btn" onclick="return confirm('Delete this payment term?');">
                                                                    <i class="fa fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="11" class="text-center py-4">
                                                <span class="pt-empty-note">No payment terms found.</span>
                                            </td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                                @if(method_exists($paymentTerms, 'links'))
                                    <div class="mt-3 d-flex justify-content-end">
                                        {{ $paymentTerms->links() }}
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
