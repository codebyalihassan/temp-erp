<div class="MuiBox-root css-1opm0co" style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
    <div class="MuiBox-root css-70qvj9" style="height: 50px;">
        <h5 style="font-size: 23px; padding: 10px; margin-left: -39px;">
            Projects {{ $key11 + 1 }}
            @if(!empty($order_detail->old_detail_id))
                <a onclick="showDetails(this)" data-action="{{ url('admin/projects/detail-quote-view-HTML/' . $order_detail->old_detail_id . '?version=old') }}" class="btn btn-primary btn-sm">
                    <span class="voyager-eye"></span> Old Quote
                </a>
            @endif

            @foreach($order_detail->priceversion() as $keyversion => $singleversion)
                @if(checkUserRoles('it_department') || auth()->id() === 18)
                    <a onclick="showDetails(this)" data-action="{{ url('admin/projects/detail-quote-view-HTML/' . $order_detail->id . '?version=' . $keyversion) }}" class="btn btn-primary btn-sm">
                        <span class="voyager-eye"></span> Quote V{{ $keyversion + 1 }}
                    </a>
                @endif
            @endforeach
{{--            @for ($keyversion = 0; $keyversion < $order_detail->getFileCount(); $keyversion++)--}}
{{--                @php--}}
{{--                    $ref_no = $order_detail->order_ref;--}}
{{--                    $detailid = $order_detail->id;--}}
{{--                    $filename = "{$ref_no}-{$detailid}-" . ($keyversion + 1) . ".html";--}}
{{--                    $url = asset("quote/{$ref_no}/{$filename}");--}}
{{--                @endphp--}}

{{--                <a href="{{ $url }}" target="_blank" class="btn btn-success btn-sm">--}}
{{--                    <span class="voyager-eye"></span> Quote New V{{ $keyversion + 1 }}--}}
{{--                </a>--}}
{{--            @endfor--}}



        </h5>
    </div>
</div>
