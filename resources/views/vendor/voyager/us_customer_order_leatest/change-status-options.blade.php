
<select class="form-control @if($isCommercial) commercial-order @endif changestatus" name="changestatus"
style="width: 160px; color: #000; background-color: #f8f9fa; border-color: #ced4da;">
<option value="">Please Select</option>
@if(!$query->active_estimates_count && ($isAdmin || !in_array($queryId,$queries_for_pending_approval)))
    @if($returnToRep && $queryStatusOrder != 0 && ($isAdmin || $queryStatusOrder!=6))
        <option data-id="{{$queryId}}" value="0" @if($isSale) data-request="1"
                @endif data-ask-comments="1"
                style="color: #000; background-color: #fff;">@if($isSale)
            @endif Return to Rep
        </option>
        <option data-id="{{$queryId}}" value="70" @if($isSale) data-request="1"
                @endif data-ask-comments="1"
                style="color: #000; background-color: #fff;">@if($isSale)
            @endif Return to Rep & Cad Reverse
        </option>
    @endif
    @if(Auth::check() && Auth::user()->email === "david.parker@print247.us" && $queryStatusOrder == 4)
        <option data-id="{{$queryId}}" value="7"
                style="color: #000; background-color: #fff;">Revive Customer
        </option>
    @endif
    @if($queryStatusOrder!=6)
        @if($requestPriceRevision && $queryStatusOrder > 3 && (@$queryType > 4 || @$query->die_line_complete_status != ""))
            <option data-id="{{$queryId}}" value="2"  data-ask-comments="1"
                    style="color: #000; background-color: #fff;">Request Price
                Revision
            </option>
        @endif
        @if($returnToDieline && $queryStatusOrder > 1)
            <option data-id="{{$queryId}}" value="1" data-ask-comments="1"
                    style="color: #000; background-color: #fff;">Return To Die Line
            </option>
        @endif
        @if(checkUserRoles("it_department"))
            <option data-id="{{$queryId}}" value="3" data-ask-comments="1"
                    style="color: #000; background-color: #fff;">Send to CEO Approval
            </option>
        @endif
        @if($requestForCancel && in_array($queryStatusOrder,[0,1,2,3,4]))
            <option data-id="{{$queryId}}" value="6" data-ask-comments="1"
                    @if($isSale) data-request="1" @endif
                    style="color: #000; background-color: #fff;">@if($isSale)
                @endif Cancel
            </option>
        @endif
        @if($approveReprint && $queryStatusOrder == 2 && @$query->tags==1)
            <option data-id="{{$queryId}}" value="3" data-ask-comments="1"
                    style="color: #000; background-color: #fff;">Approve Reprint
            </option>
        @endif
    @endif
@endif
</select>
