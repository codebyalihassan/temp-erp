<div class="row">
    <div class="col-md-6 col-sm-6">
        <label>Filter By Status</label>
        <select class="form-control" onchange="handelTabs(this)">
            @foreach($statuses as $statusKey => $records)
                @if($statusKey !== "")
                <option @if($statusKey == "all") selected
                        @endif data-id="{{$type}}_{{$statusKey}}">
                    {{ucwords(str_replace("_"," ",$statusKey))}}
                </option>
                @endif
            @endforeach
        </select>
    </div>
</div>