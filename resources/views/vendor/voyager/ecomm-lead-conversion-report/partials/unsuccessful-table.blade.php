<div class="table-responsive">
    <table class="table table-striped table-bordered table-hover">
        <thead>
        <tr>
            <th>#</th>
            <th>Lead Name</th>
            <th>Lead Owner</th>
            <th>Phone</th>
            <th>Email</th>
            <th>Lead Source</th>
            <th>Lead Created Time</th>
            <th>Status</th>
        </tr>
        </thead>
        <tbody>
        @forelse($rows as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $row['lead_name'] }}</td>
                <td>{{ $row['lead_owner'] }}</td>
                <td>{{ $row['lead_phone'] }}</td>
                <td>{{ $row['lead_email'] }}</td>
                <td>{{ $row['lead_source'] }}</td>
                <td>{{ $row['lead_created_time'] }}</td>
                <td><span class="label label-danger">Unsuccessful</span></td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="text-center text-muted">{{ $emptyMessage ?? 'No unsuccessful leads found.' }}</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
