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
            @foreach($packing_list->cartons as $carton)
                <tr>
                    <td>{{$carton->carton_no}}</td>
                    <td>
                        @foreach($carton->items as $item)
                            <span>{{$item->item}}</span>
                            <br>
                        @endforeach
                    </td>
                    <td>
                        @foreach($carton->items as $item)
                            <span>{{$item->qty}}</span>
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
