<tr>
    <td>
        <p class="bg-gray"
            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
            Material:</p>
    </td>
    @php
    $material = @$order_detail->material->product_name;
    if(!$material){
        $material = @$materials[$order_detail->board_id] ?? '';
    }
    @endphp
    <td colspan="3"><input type="text"
            value="{{ @$material }}"
            class="form-control" id=""
            style="width:100%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;margin-left:10px;margin-top:-10px">
    </td>
</tr>
