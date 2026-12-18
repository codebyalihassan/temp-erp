<div class="col-md-12">
    <h3 style="padding: 8px; border-radius: 7px; background-color: rgb(222, 222, 222);">Project Detail</h3>
</div>

<div class="col-md-12">
    <div class="row">
        <!-- Select Service -->
        <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Select Service</label>
            <select class="form-control shipping_service_select" disabled required>
                <option value="">Please Select</option>
                @foreach(@$ups_shipment_services as $service)
                    <option value="{{ @$service->id }}"
                            @if($service->id == $order_detail->ups_service) selected @endif
                            data-browse="{{ @$service->time }}">
                        {{ @$service->service }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Turnaround Time -->
        <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Turnaround Time</label>
            <input type="text" class="form-control turnaroundtime" value="{{ $order_detail->time }}" required>
        </div>
    </div>
</div>

<div class="col-md-12">
    <div class="row">
        <!-- Project Name -->
        <div class="col-md-6 col-xs-6 col-sm-6">
            <label>Project Name</label>
            <input type="text" class="form-control project_name" value="{{ $order_detail->job_name }}" readonly>
        </div>

        <!-- Number of SKU -->
        <div class="col-md-2 col-xs-2 col-sm-2">
            @php $oldsku_qty = @$order_detail->noofsku(); @endphp
            <label>Number of SKU</label>
            <input type="number" class="form-control no_of_sku"
                   value="{{ $order_detail->no_of_qty }}"
                   style="font-weight: bolder; color: {{ color_change($oldsku_qty, $order_detail->no_of_qty) }}"
                   title="{{ $order_detail->noofsku() }}" data-placement="right"
                   @if($enable == 1) @else disabled @endif>
        </div>

        <!-- Area -->
        <div class="col-md-3 col-xs-3 col-sm-3">
            <label>
                Area
                @if($order_detail->type == 1)
                    <br>Snap area = <span @if($order_detail->area >= $order_detail->area_calculate_check['sa'] * 0.95 && $order_detail->area <= $order_detail->area_calculate_check['sa'] * 1.05) @else style="color: red" @endif>
                        {{ round($order_detail->area_calculate_check['sa'], 2) }}
                    </span>
                @endif
                @if($order_detail->type == 1)
                    <br>Short Flap area = <span @if($order_detail->area >= $order_detail->area_calculate_check['sas'] * 0.95 && $order_detail->area <= $order_detail->area_calculate_check['sas'] * 1.05) @else style="color: red" @endif>
                        {{ round($order_detail->area_calculate_check['sas'], 2) }}
                    </span>
                @endif
            </label>
            <input type="number" class="form-control no_of_sku"
                   value="{{ round($order_detail->area, 2) }}"
                   title="Area: {{ @$order_detail->change_area() }}" data-placement="right"
                   style="color: {{ color_change($order_detail->area, $order_detail->change_area()) }}"
                   @if($enable == 1) @else disabled @endif>
        </div>

        <!-- View Image -->
        <div class="col-md-1 col-xs-1 col-sm-1">
            <label>View Image</label>
            <a href="" class="btn btn-success" id="#ok" data-toggle="modal" tabindex="-1"
               data-target="#dieline"
               data-id="{{ $order_detail->id }}"
               data-area="{{ $order_detail->area }}"
               data-file="{{ $order_detail->file }}"
               data-job_name="{{ $order_detail->job_name }}">
                <i class="voyager"></i> <span>View Dieline</span>
            </a>
        </div>

        <!-- Hidden Field -->
        <input type="hidden" value="{{ $order_detail->id }}" name="editid[]">
    </div>
</div>
