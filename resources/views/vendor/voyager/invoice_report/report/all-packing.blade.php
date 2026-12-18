<div class="panel panel-bordered">
    <div class="panel-body">
        <div class="row" style="display:flex; justify-content: start">

            @foreach($packing_list as $packing)
            <div class="col-md-3">
                <button data-url="{{route('get-invoice-data',['id'=>$packing->id,'type'=>'packing-detail'])}}" class="btn btn-primary packing-detail">{{"PL-".sprintf('%04d',$packing->ref_no).date('-Y-m', strtotime($packing->date))}}</button>
            </div>
            @endforeach
        </div>
        <div id="packing-detail-body"></div>
    </div>
</div>
