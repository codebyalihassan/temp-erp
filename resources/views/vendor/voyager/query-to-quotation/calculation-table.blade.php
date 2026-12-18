@php
    $selected_tier = @$calculationData["selected_tier"] ?? [1,2,3];
    
@endphp

<table class="tables" style="margin-top: 22px;margin-left:44px;" border="1" >

    @if(count($selected_tier) > 1)
    <tr>
        <td style="padding: 10px; color: black">Tier's:</td>
        @foreach($selected_tier as $tier_key => $i)
            <td class="copy-detail" data-tier="{{ $i }}" style="padding: 10px; color: black; cursor: pointer">
                <center>Tier {{ $tier_key + 1 }}</center>
            </td>
        @endforeach
    </tr>
    @endif

    <tr>
        <td style="padding: 10px; color: black">Quantities:</td>
        @foreach($calculationData["quantities"] as $i => $row)
        @if(!in_array($i+1,$selected_tier)) @continue; @endif
            <td style="{{ colorStyle($row['current'],@$row['previous']) }}" @if(checkUserRoles("admin") && @$row['previous']) title="Prev: {{ $row['previous'] }}" @endif>
                <center>{{ $row['current'] }}</center>
            </td>
        @endforeach
    </tr>

    @php $_text = ""; @endphp
    @if(checkUserRoles("it_department") && isAjaxRequest())
        <tr>
            <td style="padding: 10px; color: black">Cal Cost:</td>
            @foreach($calculationData["calculatedUnitPrices"] as $i => $row)
            @if(!in_array($i+1,$selected_tier)) @continue; @endif

                <td style="{{ colorStyle($row['current'],@$row['previous']) }}" @if(@$row['previous']) title="Prev: {{ @$row['previous'] }}" @endif>
                    <center>{{ $row['current'] }}</center>
                </td>
            @endforeach
        </tr>
        @if(@$calculationData["is_referral"] || @$calculationData["is_credit"])
            <tr>
                <td style="padding: 10px; color: black">Unit Cost:</td>
                @foreach($calculationData["suggestedUnitPrice"] as $i => $row)
                @if(!in_array($i+1,$selected_tier)) @continue; @endif

                    <td style="{{ colorStyle($row['current'],@$row['previous']) }}" @if(checkUserRoles("admin") && @$row['previous']) title="Prev: {{ $row['previous'] }}" @endif>
                        <center>{{ $row['current'] }}</center>
                    </td>
                @endforeach
            </tr>
            @php $_text = "After ".($calculationData["is_referral"] ? "Ref" : "Credit");
 @endphp
            @if(@$calculationData["is_referral"] && @$calculationData["is_credit"])
                @php $_text = "After Credit"; @endphp
                <tr>
                    <td style="padding: 10px; color: black">Unit Cost After Ref:</td>
                    @foreach($calculationData["suggestedUnitPrice"] as $i => $row)
                    @if(!in_array($i+1,$selected_tier)) @continue; @endif

                        @php
                            $current = $row['current'] + ($calculationData["referralUniPrice"][$i]["current"] ?? 0);
                            $previous = $row['previous'] + ($calculationData["referralUniPrice"][$i]["previous"] ?? 0);
                        @endphp
                        <td style="{{ colorStyle($current,@$previous) }}" @if(checkUserRoles("admin") && @$previous) title="Prev: {{ $previous }}" @endif>
                            <center>{{ $current }}</center>
                        </td>
                    @endforeach
                </tr>
            @endif
        @endif
    @endif

    <tr>
        <td style="padding: 10px; color: black">Unit Cost {{$_text}} :</td>
        @foreach($calculationData["finalUnitPrices"] as $i => $row)
        @if(!in_array($i+1,$selected_tier)) @continue; @endif

            <td style="{{ colorStyle($row['current'],@$row['previous']) }}" @if(checkUserRoles("admin") && @$row['previous']) title="Prev: {{ $row['previous'] }}" @endif>
                <center>{{ $row['current'] }}@if(@$calculationData['has_linked_quote']) (Set Price) @endif</center>
            </td>
        @endforeach
    </tr>
    <tr>
        <td style="padding: 10px; background: lightgrey; color: black">Estimate Price:</td>

        @foreach($calculationData["estimateTotals"] as $i => $row)
        @if(!in_array($i+1,$selected_tier)) @continue; @endif

            @php
            $estimateStyle = colorStyle($row['current'], @$row['previous']);

if (@$_REQUEST['version'] && checkUserRoles('admin')) {
    $thisselecttier = $i + 1;

    if ($estimateTierForDetail == $thisselecttier) {
        $estimateStyle .= ';background:#bff6bf !important';
    }
}

            @endphp
            <td style="background: lightgrey; {{ $estimateStyle }}"
                @if(checkUserRoles("admin") && @$row['previous']) title="Prev: {{ $row['previous'] }}" @endif>
                <center>{{ $row['current'] }}  @if(@$order_taking->customer->country_id==3) (USD)@endif</center>
            </td>
        @endforeach
    </tr>
    @if(@$_REQUEST["wps"] && @$calculationData["wps"])
    <tr>
        <td style="padding: 10px; background: lightgrey; color: black">Product Cost Per Kg:</td>

        @foreach($calculationData["wps"] as $i => $row)
        @if(!in_array($i+1,$selected_tier)) @continue; @endif

            <td style="background: lightgrey; {{ colorStyle($row['current'],@$row['previous']) }}"
                @if(checkUserRoles("admin") && @$row['previous']) title="Prev: {{ $row['previous'] }}" @endif>
                <center>{{ $row['current'] }}</center>
            </td>
        @endforeach
    </tr>
        @endif
        @if (request()->is('admin/quote-version/*'))

        <tr>
        <td style="padding: 10px; background: lightgrey; color: black">Per K:</td>

        @foreach($finalCostPerKg as $i => $row)
        @if(!in_array($i+1,$selected_tier)) @continue; @endif

            <td style="background: lightgrey">
                <center>{{ round($row)}}</center>
            </td>
        @endforeach
    </tr>
    @endif
</table>
