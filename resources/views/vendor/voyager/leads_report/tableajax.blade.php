
<table id="example" class="table table-hover tablemain">
    <thead>
    @include('vendor.voyager.leads_report.tableheader')

    </thead>
    <tbody class="appendbody">
    {{--                                        @dd($leads);--}}
    @if(count($leads)>0)
        @foreach($leads as $dt)
            @include('vendor.voyager.leads_report.table')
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
