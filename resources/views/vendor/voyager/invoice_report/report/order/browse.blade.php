<div class="panel panel-bordered">
    <div class="panel-body">
        <a href="" class="not-redirect"><h3>Order Details</h3></a>
        <div class="row" style="display:flex; justify-content: start">
            <div class="col-md-6">
                <div style="padding: 10px;display: flex;">
                    <table class="detail-table" style="width:100%">
                        <tr>
                            <th>Status:</th>
                            @if($order->new_status == 3)
                                <th style="color: green">Production</th>
                            @else
                                <th style="color: red">Pending</th>
                            @endif
                        </tr>
                        <tr>
                            <th>Order No:</th>
                            <th>{{sprintf('%04d',@$order->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime(@$order->job_date))}}</th>
                        </tr>
                        <tr>
                            <th>Order Date:</th>
                            <th>{{date('m-d-Y', strtotime(@$order->job_date))}}</th>
                        </tr>
                        <tr>
                            <th>Company Name:</th>
                            <th>{{@$order->customer->company_name}}</th>
                        </tr>
                        <tr>
                            <th>SalesPerson:</th>
                            <th>{{@$order->sale_represent->representative_name}}</th>
                        </tr>
                        <tr>
                            <th>Type:</th>
                            <th>@php
                                    $detail=json_decode($order->order_takingDetail[0]->invoice_detail->json);
                                @endphp
                                @if($detail->type == 2)
                                    <span class="font-weight-bold text-danger">{{'Mylor Bag'}}</span>
                                @elseif($detail->type == 1)
                                    <span class="font-weight-bold text-success">{{'Folding Carton'}}</span>
                                @elseif($detail->type == 3)
                                    <span class="font-weight-bold text-success">{{'Label'}}</span>
                                @elseif($detail->type == 4)
                                    <span class="font-weight-bold text-success">{{'Rigid Box'}}</span>
                                @endif</th>
                        </tr>
                        <tr>
                            <th>Country:</th>
                            <th> @if($order->country==1)
                                    <img class="imgclassmain" data-id="1" src="/images/pakistan.png" width="50px"
                                         height="30px" style="border: 1px solid black;">
                                @elseif($order->country==2)
                                    <img class="imgclassmain" data-id="2" src="/images/china.png" width="50px"
                                         height="30px"
                                         style="border: 1px solid black;">
                                @elseif($order->country==3)
                                    <img class="imgclassmain" data-id="3" src="/images/usa.png" width="50px"
                                         height="30px"
                                         style="border: 1px solid black;">
                                    @endif</h5></th>
                        </tr>
                    </table>
                </div>

            </div>
            <div class="col-md-6">
                <div style="padding: 10px;display: flex;">
                    <table class="detail-table" style="width:100%">
                        <tr>
                            <th>Delivery Time:</th>
                            <th>{{$deliveryTime['data']}}</th>
                        </tr>
                    </table>
                </div>

            </div>
        </div>

        <?php
        $inv_detail = $order->inv_detail;
//        dd($inv_detail);
        $order_detail = json_decode($inv_detail->json);
        $sku1 = json_decode($order_detail->sku_qty1);
        $sku2 = json_decode($order_detail->sku_qty2);
        $sku3 = json_decode($order_detail->sku_qty3);

        $actualQty = [$sku1,$sku2,$sku3];
        $tier = 0;

        if($inv_detail->unit_quantity == array_sum($sku2)){
            $tier = 1;
        }elseif($inv_detail->unit_quantity == array_sum($sku3)){
            $tier = 2;
        }
        $sku_name = json_decode($order_detail->sku_name);
        $project_name = $order_detail->job_name;
        $no_of_sku = $order_detail->no_of_qty;
        ?>

        <a href="" class="not-redirect"><h3>Project Details</h3></a>
        <div class="row">
            <div class="col-md-2">Project Name</div>
            <div class="col-md-4" style="font-weight: 600">{{$order_detail->job_name}}</div>
            <div class="col-md-2">Number of Sku</div>
            <div class="col-md-4" style="font-weight: 600">{{$order_detail->no_of_qty}}</div>
        </div>
        <div class="table-responsive">
            <table id="example" class="table table-hover tablemain">
                <thead>
                <tr>
                    <th>Sku Name</th>
                    <th>Quantity</th>
                </tr>
                </thead>
                <tbody>
                @foreach($sku_name as $key => $sku)
                    <tr>
                        <td>{{$sku}}</td>
                        <td>{{$actualQty[$tier][$key]}}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <th>Total</th>
                    <th>{{array_sum($actualQty[$tier])}}</th>
                </tr>
                </tfoot>
            </table>
        </div>
        @include('vendor.voyager.invoice_report.report.activity')
    </div>
</div>
