<tr>
    <td colspan="1">
        <h6 class="bg-gray"
            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
            Extra Finishes:</p>
    </td>
    <td colspan="2">
        <div class="row" style="margin-left: 10px">
            @if (is_array($cut))
                {{ implode(',', $cut) }}
            @endif
            @if (is_array($bossing))
                {{ implode(',', $bossing) }}
            @endif
            @if (is_array($extra_finishes))
                {{ implode(',', $extra_finishes) }}
            @endif
        </div>
    </td>
</tr>