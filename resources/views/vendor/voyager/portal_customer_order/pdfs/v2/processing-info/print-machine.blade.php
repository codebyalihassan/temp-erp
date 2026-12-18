@if (@$order_detail->type == 2 && @$order_detail->print_machine == 'gravure')
    <tr>
        <td colspan="1">
            <h6 class="bg-gray"
                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                Recommended:</p>
        </td>
        <td colspan="3"><input type="text" value="Production With Plates" class="form-control" id=""
                style="width:140%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;margin-left:10px;margin-top:-10px">
        </td>
    </tr>
@endif
