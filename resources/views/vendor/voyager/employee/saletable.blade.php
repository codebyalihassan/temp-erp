<table class="table example" id="example">
    <thead>
    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Invoice No</th>
    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Company Name</th>
    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Order Date</th>

    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Revenue</th>
    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Status</th>
    </thead>
    <tbody>
    @foreach($data as $dt)
        {{--                            @dd($dt)--}}
        <tr>
            <td style="  color: black; font-weight: 500;" > {{$dt->inv_ref}}</td>
            <td style="  color: black; font-weight: 500;" > {{$dt->customer->company_name}}</td>
            <td style="  color: black; font-weight: 500;">{{date('m-d-Y',strtotime($dt->date))}}</td>

            <td style="  color: black; font-weight: 500;" >$ {{$dt->total}}</td>
            <td style="  color: black; font-weight: 500;"><span style=" margin-top: 4px; margin-left: 13px; position: absolute; ">Sale</span></td>
        </tr>
    @endforeach
    </tbody>
</table>
<script>
    $('#example').DataTable( {
        "order": false,
        "lengthChange": false,
        "info": false,


        "pageLength": 10,
        language: {
            searchPlaceholder: "Search records",
            search: "",
        },

        // "order": [[ 1, "asc" ]]
    } );
</script>
