<div class="tab-heading">
    <div><h5 style="font-weight:600; color:black; padding-top:8px;" id="folder-name">{{ucfirst($folder)}}</h5></div>
    <div class="pageBtn">
        <div class="btn-group" role="group" aria-label="Basic example">
            <?php $numFrom = $numTo = $total = 0; ?>

            @if($mails->total() > 0)
                    <?php
                    $firstPage = 1;
                    $currentPage = $mails->currentPage();
                    $lastPage = $mails->lastPage();
                    $total = $mails->total();
                    $numFrom = ($currentPage - 1) * 10 + 1;
                    if ($mails->total() < 10) {
                        $numTo = $total;
                    } else {
                        $numTo = $currentPage * 10;
                        if ($numTo > $total) {
                            $numTo = $total;
                        }
                    }
                    function pageButtonTag($num, $active = '', $text = null): string
                    {
                        if (!$text) {
                            $text = $num;
                        }
                        return '<button type="button" class="btn btn-secondary btn-sm page ' . $active . '"
                            id="page-' . $num . '">' . $text . '</button>';
                    }
                    ?>
                <input type="hidden" id="lastPage" value="{{$lastPage}}">
                {!! pageButtonTag(1,'','First') !!}
                @if($currentPage > 1)
                    @if($currentPage == $lastPage && $currentPage-2 >= 1)
                        {!! pageButtonTag($currentPage-2) !!}
                    @endif
                    {!! pageButtonTag($currentPage-1) !!}
                    {!! pageButtonTag($currentPage,'active') !!}
                    @if($lastPage > $currentPage)
                        {!! pageButtonTag($currentPage+1) !!}
                    @endif
                @elseif($currentPage == 1)
                    {!! pageButtonTag($currentPage,'active') !!}
                    @for($i = 1; $i < 3; $i++)
                        @if($lastPage > $i)
                            {!! pageButtonTag($i+1) !!}
                        @endif
                    @endfor
                @endif
                {!! pageButtonTag($lastPage,'','Last') !!}
            @endif
        </div>
    </div>
</div>
<div class="filter">
    <div>
        <input id="check-all" name="check-all" type="checkbox">
    </div>
    <div><h5>Showing {{$numFrom}} to {{$numTo}} of {{$total}}</h5>
    </div>
</div>
<div id="main-listings" class="main-listings">
    @forelse($mails as $mail)
        @include('vendor.voyager.emails.listing')
    @empty
        <div style="margin-top: 20px;text-align: center;font-size: large;font-weight: 500;">
            Empty Folder
        </div>
    @endforelse
</div>

