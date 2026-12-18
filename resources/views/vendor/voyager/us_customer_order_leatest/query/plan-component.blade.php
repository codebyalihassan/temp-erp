<div class=" form2">
{{--    <h4 style="margin: 0; padding: 5px 0px 5px 10px; border-top: 1px solid black; border-left: 1px solid black; border-right: 1px solid black;">--}}
{{--        Form {{$key + 1}}</h4>--}}
    <table style="border: 1px solid black;">

        <tr>
            <th><b>Form {{$key + 1}}</b></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
        </tr>
        @if(@$headers)
        <tr>
            <th>Name</th>
            <th>Ups</th>
            <th>Quantity</th>
            <th>Area usage</th>
            <th>Unit Price</th>
            <th>Total Price</th>
        </tr>
        @endif
        @foreach($layout->Components as $component)
            <tr>
                <td>{{$component->job_name}}</td>
                <td>{{$component->Ups}}</td>
                <td>{{$component->ProducedCopies }}/{{$component->RequiredCopies }}</td>
                <td>{{$component->AreaUsage}} %</td>
                <td>${{number_format($component->unit_cost,2) }}</td>
                <td>${{number_format($component->total_cost,2) }}</td>
            </tr>
        @endforeach
    </table>
</div>
