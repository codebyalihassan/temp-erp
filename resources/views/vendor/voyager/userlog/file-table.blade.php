<table class="log-table table-responsive ">
    <thead>
    <tr>

        <th>IP</th>
        <th>Auth ID</th>
        <th>Date Time</th>
        <th>Request Method</th>
        <th>URL</th>
{{--        <th>Parameter Value</th>--}}
{{--        <th>Query Parameter Value</th>--}}
{{--        <th>Input Parameter Value</th>--}}
        <th>Request Data</th>
        <th>File</th>
        <th>User Agent</th>
    </tr>
    </thead>
    <tbody>
    <!-- Loop through each line of the log file content -->
    @foreach($log_file_content as $key=> $log_line)
        @if(!$key==0)

            @php

                $fields = explode('-', $log_line);

                         $log_data = [
                                        'ip' => @$fields[0],
                                        'auth_id' => @$fields[1],
                                        'datetime' => @$fields[2]. '-' .@$fields[3] . '-' . @$fields[4],
                                        'request_method' => @$fields[5],
                                        'url' => @$fields[6],
                                        'requested_data' => @$fields[10],
                                        'files' => @$fields[11],
                                        'useragent' => @$fields[12]
                                    ];


            @endphp

            <tr>

                <td>{{ trim(@$log_data['ip']) }}</td>
                <td>{{ trim(@$log_data['auth_id']) }}</td>
                <td>{{ trim(@$log_data['datetime']) }}</td>
                <td>{{ trim(@$log_data['request_method']) }}</td>
                <td>{{ trim(@$log_data['url']) }}</td>
{{--                <td>{{ trim(@$log_data['url']) }}</td>--}}
{{--                <td>{{ trim(@$log_data['url']) }}</td>--}}
{{--                <td>{{ trim(@$log_data['url']) }}</td>--}}
                <td>{{ trim(@$log_data['requested_data']) }}</td>
                <td>{{ trim(@$log_data['files']) }}</td>
                <td>{{ trim(@$log_data['useragent']) }}</td>


            </tr>
        @endif
    @endforeach
    </tbody>
</table>

