<a href="" class="not-redirect"><h3>Cartons Scanned ({{$packing_list->cartons_count}}
        /{{$packing_list->packing_detail_sum_no_of_ctn}})</h3></a>
@if((int)$packing_list->cartons_count)
<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        <table class="table table-striped table-bordered">
            <thead>
            <tr>
                <th>Carton No</th>
                <th>Items</th>
                <th>Qty</th>
                <th>Tracking No</th>
                <th>Scanned At</th>
            </tr>
            </thead>
            <tbody>
            <?php
            $combinations = [];
            if (@$packing_list->packingDetail) {
                foreach (@$packing_list->packingDetail as $detail) {
                    $c = json_decode($detail->commodity);
                    $q = json_decode($detail->qty);
                    $items = [];
                    foreach ($c as $k => $v) {
                        $items[] = ['item' => $v, 'qty' => $q[$k]];
                    }
                    $combinations[$detail->id]['cartons'] = $detail->no_of_ctn;
                    $combinations[$detail->id]['items'] = $items;
                }
            }

            ?>
            @foreach($packing_list->cartons as $carton)
                    <?php
                    $detailID = $carton->detail_id;
                    $cartonNoInList = 0;
                    foreach ($combinations as $key => $val) {
                        if ($key <= $detailID) {
                            if ($key < $detailID) {
                                $cartonNoInList += (int)$val['cartons'];
                            } else {
                                $cartonNoInList += $carton->carton;
                            }
                        }
                    }
                    $itemsForCarton = $combinations[$detailID]['items'];
                    ?>

                <tr>
                    <td>{{$cartonNoInList}}</td>
                    <td>
                        @foreach($itemsForCarton as $val)
                            <span>{{$val['item']}}</span>
                            <br>
                        @endforeach
                    </td>
                    <td>
                        @foreach($itemsForCarton as $val)
                            <span>{{$val['qty']}}</span>
                            <br>
                        @endforeach
                    </td>
                    <td>{{$carton->tracking_id}}</td>
                    <td>{{date('Y-m-d H:i:s',strtotime($carton->created_at))}}</td>
                </tr>

            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
