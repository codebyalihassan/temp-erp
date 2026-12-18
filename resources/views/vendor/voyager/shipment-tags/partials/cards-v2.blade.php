@forelse($orders as $order)
    @include('vendor.voyager.shipment-tags.shipment-tag-v2', compact('order', 'logisticInfo'))
@empty
@endforelse

@if($po && $po->count())
    @foreach($po as $order)
        @php
            $shipTo = $order->customer_ship_tos;
            $address = $shipTo->address ?? '';
            if (!empty($shipTo->street)) {
                $address .= ', ' . $shipTo->street;
            }
            if (!empty($shipTo->city) && $shipTo->city != 'null') {
                $address .= ', ' . $shipTo->city;
            }
            if (!empty($shipTo->state)) {
                $address .= ', ' . $shipTo->state;
            }
            if (!empty($shipTo->zipcode)) {
                $address .= ', ' . $shipTo->zipcode;
            }
        @endphp
        <div class="col-md-3 order-detail">
            <div class="panel panel-bordered">
                <div class="panel-body">
                    <div style="display:flex; justify-content: space-between;">
                        <h4 class="order-no" style="font-weight: bold">{{ $order->po_ref }}</h4>
                        <div style="width: 20px;height: 20px;border-radius: 20px;background-color: black"></div>
                    </div>
                    <h5 class="name" style="height:40px;font-weight: bold">{{ optional($order->customer)->company_name }}</h5>
                    <h5 style="font-weight: bold">{{ optional($order->customer)->phone_no }}</h5>
                    <h5 class="shipment-name" style="font-weight: bold; height: 30px">
                        <spanp class="shipment-icon">s</spanp>{{ optional($shipTo)->company_name }}
                    </h5>
                    <div class="shipment-address-row">
                        <h6 class="shipment-address">{{ $address }}</h6>
                        <button type="button" class="btn btn-xs copy-address-btn" title="Copy address">
                            <i class="fa fa-copy"></i>
                        </button>
                    </div>
                    <input type="hidden" class="shipment-address-text" value="{{ $address }}">
                    <input type="hidden" class="shipmentAddress" value="1">
                    <input type="hidden" class="order-date" value="{{ $order->date }}">
                </div>
            </div>
        </div>
    @endforeach
@endif

@if($orders->isEmpty() && (!$po || $po->isEmpty()))
    <div class="col-md-12" style="text-align: center; padding: 48px 12px;">
        <h3 style="margin: 0; color: #64748b;">No Orders Found</h3>
    </div>
@endif
