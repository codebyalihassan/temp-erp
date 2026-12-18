<div class="modal-body" style="padding-top: 0">
    <div class="row">
        <div class="col-md-6">
            <h4 style="color: black !important;font-weight: bold"><u>Customer Details</u></h4>
            <h5>Customer Name : <span id="total_pices">{{@$carton->packing_list->customer->company_name}}</span></h5>
            <h5>Invoice No: <span id="total_pices">{{@$carton->packing_list->invoice_ref}}</span></h5>
            <h5>Packing List: <span id="total_pices">{{@$carton->packing_list->packing_ref}}</span></h5>
            <h5>Orders: <span id="total_pices">{{implode(", ",$carton->packing_list->order_ref)}}</span></h5>
        </div>
        <div class="col-md-6">
            <h4 style="color: black !important;font-weight: bold"><u>Delivery Details</u></h4>
            <h5>Delivery Address : <span id="status_address">{{$carton->address}}</span></h5>
            <h5>Total Weight : <span id="status"></span>{{$carton->weight}} </h5>
            <h5>Service Type : <span id="status_desp">{{$carton->service}}</span></h5>
            <h5>Pick up Date : <span id="status_remark">{{$carton->pickup_date}}</span></h5>
            <h5>Status: <span id="status_remark">{{$carton->status}}</span></h5>
            <h5>Delivery Date: <span id="status_remark">@if($carton->status == "Delivered")
                        {{date('Y-m-d',strtotime($carton->activities[0]->time))}}
                    @endif</span></h5>
        </div>
    </div>
    <div class="col-md-12">
        <h2>Carton Details</h2>
        <table class="table table-bordered">
            <thead>
            <tr>
                <th>#</th>
                <th>Items</th>
                <th>Qty</th>
            </tr>
            </thead>
            <tbody id="acc_table">
            @foreach($carton->items as $key => $item)
                <tr>
                    <td>{{$key+1}}</td>
                    <td>{{$item->item}}</td>
                    <td>{{$item->qty}}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="col-md-12">
        <h2>Shipment Tracking History</h2>

        <table class="table table-bordered">
            <thead>
            <tr>
                <th>#</th>
                <th>Address</th>
                <th>Description</th>
                <th>Time</th>
            </tr>
            </thead>
            <tbody id="acc_table">
            @foreach($carton->activities as $key => $activity)
                <tr>
                    <td>{{$key+1}}</td>
                    <td>{{$activity->address}}</td>
                    <td>{{$activity->status}}</td>
                    <td>{{$activity->time}}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="modal-footer"></div>
