<a href="" class="not-redirect"><h3>Packing Details</h3></a>
<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        <table class="table table-striped table-bordered">
            <thead>
            <tr>
                <th width="20px">Ctn#</th>
                <th width="200px">Commodity</th>
                <th width="20px">No of Ctn</th>
                <th width="30px">Qty</th>
            </tr>
            </thead>
            <tbody>
            <tr>
            <?php
            if (@$order) {
                $orderSkuName = json_decode($order->sku_name);
                foreach ($orderSkuName as $sku) {
                    $newArr[] = preg_replace('/\s+/', ' ', str_replace('-', ' ', $sku));
                }
                $orderSkuName = $newArr;
            }
            $qty = 0;
            $weight = 0;


            ?>
            @foreach ($packing_list->packingDetail as $key=>$dt)
                    <?php
                    $qty = $qty + ($dt->qtytotal * $dt->no_of_ctn);
                    $weight = $weight + ($dt->wt_per_ctn * $dt->no_of_ctn);
                    $qtyall = json_decode($dt->qty);
                    $commodity = json_decode($dt->commodity);
                    ?>
                <tr>
                    <td>{{$key+1}}</td>
                    <td>
                        <ol style="padding-left: 20px">
                                <?php
                                $boldKeys = [];
                                ?>
                            @foreach($commodity as $key1 => $single)
                                    <?php
                                    $single = preg_replace('/\s+/', ' ', str_replace('-', ' ', $single));
                                    $style = '';
                                    if (@$order && in_array($single, $orderSkuName)) {
                                        $style = "font-weight: bold";
                                        $boldKeys[] = $key1;
                                    }

                                    ?>
                                <li><span
                                        style="{{$style}}">{{str_replace("-"," ",$single . " || " . $qtyall[$key1])}}</span>
                                </li>
                            @endforeach
                        </ol>
                        Total Qty= {{$dt->qtytotal}}
                    </td>
                    <td>{{$dt->no_of_ctn}}</td>
                    <td>
                        <ol style="padding-left: 20px">
                            @foreach($qtyall as $key1 => $singleqty)
                                <li><span
                                        @if(in_array($key1,$boldKeys))style="font-weight: bold" @endif>{{$singleqty*$dt->no_of_ctn}}</span>
                                </li>
                            @endforeach
                        </ol>
                    </td>
                </tr>
            @endforeach
            <tr>
                <td></td>
                <th style="text-align: center;"><h3>Total</h3></th>
                <th>{{$packing_list->packing_detail_sum_no_of_ctn}}</th>
                <th>{{$qty}}</th>
            </tr>
            </tbody>
        </table>
    </div>
</div>
