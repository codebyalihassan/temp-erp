@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-check"></i>
                    Colorwing Pending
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
                        @if (session('message'))
                            <div class="alert alert-{{ session('alert-type') === 'error' ? 'danger' : 'success' }}">
                                {{ session('message') }}
                            </div>
                        @endif

                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Job</th>
                                    <th>Colorwing</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($orders as $order)
                                    <tr>
                                        <td>{{ $order->order_ref }}</td>
                                        <td>{{ @$order->customer->company_name }}</td>
                                        <td>{{ @$order->shareApprove->name }}</td>
                                        <td>{{ $order->color_wing_order_id ?: '—' }}</td>
                                        <td>
                                            {{ $order->colorwing_auto_status === 'sent' ? 'Sent to Colorwing' : 'Colorwing send failed' }}
                                            @if (!empty($order->colorwing_auto_message))
                                                <div style="font-size: 12px; color: #666;">{{ $order->colorwing_auto_message }}</div>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <form method="post" action="{{ url('admin/productions/' . $order->pdf_id . '/clear-colorwing-pending') }}"
                                                onsubmit="return confirm('Clear {{ $order->order_ref }} from Colorwing pending?');">
                                                @csrf
                                                <button type="submit" class="btn btn-warning btn-sm">Clear</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6">No Colorwing orders are waiting.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
