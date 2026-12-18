@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-brush"></i>
                    Order Finishes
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
                                <label for="order_ref_select">Select Order Ref</label>
                                <select id="order_ref_select" class="form-control select2" style="width: 100%;">
                                    <option value="">Search or select order ref...</option>
                                    @foreach($orders as $order)
                                        <option value="{{ $order->id }}"
                                            @if($selectedOrderId == $order->id) selected @endif>
                                            {{ $order->order_ref }}
                                            @if($order->customer)
                                                — {{ $order->customer->company_name }}
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div id="order-info" class="row" style="margin-top: 20px; @if(!$selectedOrder) display: none; @endif">
                            <div class="col-md-12">
                                <div class="alert alert-info" style="margin-bottom: 0;">
                                    <strong>Order Ref:</strong> <span id="info-order-ref">{{ optional($selectedOrder)->order_ref }}</span>
                                    &nbsp;|&nbsp;
                                    <strong>Customer:</strong> <span id="info-customer">{{ optional(optional($selectedOrder)->customer)->company_name }}</span>
                                </div>
                            </div>
                        </div>

                        <div id="finishes-container" style="margin-top: 20px;">
                            @if($selectedOrder)
                                @include('vendor.voyager.us-customer-order-finishes.partials.finishes-list', ['finishes' => $finishes])
                            @else
                                <div class="alert alert-warning text-center" id="no-order-selected">
                                    Please select an order ref to view finishes.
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
            $('#order_ref_select').select2({
                placeholder: 'Search or select order ref...',
                allowClear: true,
                ajax: {
                    url: '{{ url('admin/us-customer-order-finishes/search-orders') }}',
                    dataType: 'json',
                    delay: 300,
                    data: function (params) {
                        return { q: params.term || '' };
                    },
                    processResults: function (data) {
                        return {
                            results: (data.orders || []).map(function (order) {
                                var label = order.order_ref;
                                if (order.customer) {
                                    label += ' — ' + order.customer;
                                }
                                return { id: order.id, text: label };
                            })
                        };
                    }
                }
            });

            $('#order_ref_select').on('change', function () {
                var orderId = $(this).val();

                if (!orderId) {
                    $('#order-info').hide();
                    $('#finishes-container').html(
                        '<div class="alert alert-warning text-center">Please select an order ref to view finishes.</div>'
                    );
                    return;
                }

                $('#finishes-container').html(
                    '<div class="text-center" style="padding: 30px;"><i class="voyager-refresh"></i> Loading finishes...</div>'
                );

                $.get('{{ url('admin/us-customer-order-finishes') }}/' + orderId + '/finishes', function (response) {
                    if (response.status !== 'success') {
                        $('#finishes-container').html(
                            '<div class="alert alert-danger text-center">Failed to load finishes.</div>'
                        );
                        return;
                    }

                    $('#info-order-ref').text(response.order.order_ref);
                    $('#info-customer').text(response.order.customer || '—');
                    $('#order-info').show();

                    var html = '';
                    if (!response.finishes || response.finishes.length === 0) {
                        html = '<div class="alert alert-warning text-center">No finishes found for this order.</div>';
                    } else {
                        html = '<div class="row">';
                        response.finishes.forEach(function (group) {
                            html += '<div class="col-md-4" style="margin-bottom: 15px;">';
                            html += '<div class="panel panel-bordered">';
                            html += '<div class="panel-heading"><strong>' + group.attribute + '</strong></div>';
                            html += '<div class="panel-body"><ul style="margin: 0; padding-left: 18px;">';
                            group.finishes.forEach(function (finish) {
                                html += '<li>' + finish.name + ' <small class="text-muted">(ID: ' + finish.id + ')</small></li>';
                            });
                            html += '</ul></div></div></div>';
                        });
                        html += '</div>';
                    }

                    $('#finishes-container').html(html);
                }).fail(function () {
                    $('#finishes-container').html(
                        '<div class="alert alert-danger text-center">Failed to load finishes.</div>'
                    );
                });
            });
        });
    </script>
@stop
