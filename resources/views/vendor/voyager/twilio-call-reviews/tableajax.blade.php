
<table id="example" class="table table-hover tablemain">
    <thead>
    @include('vendor.voyager.twilio-call-reviews.tableheader')

    </thead>
    <tbody class="appendbody">
    {{--                                        @dd($leads);--}}
    @if(count($calls)>0)
        @foreach($calls as $call)
            @include('vendor.voyager.twilio-call-reviews.table')
        @endforeach
    @endif
    </tbody>
</table>
<script>
    $('.tablemain').DataTable({
        "order": false,
        "pageLength": 25,
//                "order": [[ 3, "desc" ]]
    });
</script>
