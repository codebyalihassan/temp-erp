@php
if(isset($item))
    {
        $number=trim($item_key);
        $number=(int)$number+1;

    }else{
    $number=1;
    }


 @endphp

<tr>
    <td style="display: none">

        <input type="number"  name="detail_item_id[]" value="{{@$item->id}}" class="form-control item_id">
    </td>
    <td>
        <input type="number" readonly value="{{@$number}}"
               class="form-control serial">
    </td>
    <td>
{{--        @dd($sku_names)--}}
        <div class="slt2">
{{--            @dd($sku_names)--}}
            <select class="form-control product_id" name="product_id[]">
                <option value="">--Please Select--</option>

                @if(isset($sku_names))
                    @foreach($sku_names as $sku)
                        <option data-qty="{{$sku->qty}}" @if($sku->id==@$item->product_id) selected @endif value="{{@$sku->id}}" >{{$sku->ComponentName}} {{@$sku->name}}</option>
                    @endforeach
                @endif
            </select>
        </div>
    </td>

    <td>
        <input type="number" name="qty[]" value="{{@$item->qty}}" @if(!@$first) readonly @endif class="form-control qty">
    </td>
    <td>
        <input type="number" name="ups[]"  value="{{@$item->ups}}" class="form-control ups">
    </td>
    <td>
        @if(@$first)
            <button type="button" id="btn1"  class="btn btn-success pull-right add-product">+</button>

        @else
            <button type="button" id="" value="1" class="btn btn-danger  btnDelete"><i class="voyager-trash"></i>
            </button>
        @endif
    </td>
</tr>


