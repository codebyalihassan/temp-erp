<tr>
    <td colspan="1">
        <p class="bg-gray" style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
            Processing Colors:</p>
    </td>
    <td colspan="2">
        <div class="row" style="margin-left: 10px">
            @if (@$first)
                {{ implode(',', $first) }}
            @endif
        </div>
    </td>
</tr>
