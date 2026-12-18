
        <div class="col-md-12" >
            <div class="row">

                <div class="col-md-6 col-xs-6 col-sm-6">
                    <input type="text" class="form-control sku_name" required placeholder="Sku Name">
                </div>
                @for($i = 1; $i <= 3; $i++)
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text"  class="form-control sku_qty{{$i}} tiers" data-number="{{$i}}" required name="sku_qty{{$i}}[][]" placeholder="Tier {{$i}}">
                    </div>
                @endfor
            </div>
        </div>



