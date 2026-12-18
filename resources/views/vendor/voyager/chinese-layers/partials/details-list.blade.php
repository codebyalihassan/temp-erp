@if($details->isEmpty())
    <div class="alert alert-warning text-center">
        No layer details found for this Chinese layer.
    </div>
@else
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Chinese ID</th>
                    <th>Chinese Name</th>
                    <th>Thickness</th>
                    <th>Layer ID</th>
                </tr>
            </thead>
            <tbody>
                @foreach($details as $index => $detail)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $detail->chinese_id }}</td>
                        <td>{{ $detail->chinese_name }}</td>
                        <td>{{ $detail->thickness }}</td>
                        <td>{{ $detail->layer_id }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
