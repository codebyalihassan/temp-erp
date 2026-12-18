@if (@$order_taking->logs_time)
    @php
        $showLogsTitle = $showLogsTitle ?? true;
        $showLogsTotal = $showLogsTotal ?? false;
        $totalTimeConsumed = null;
        if ($showLogsTotal) {
            $string = timeDifferenceForLogs($order_taking->created_at, date('Y-m-d H:i:s'));
            $parenPos = strpos($string, '(');
            $totalTimeConsumed = $parenPos !== false ? trim(substr($string, 0, $parenPos)) : trim($string);
        }
    @endphp
    <div class="logs-detail-section">
        @if ($showLogsTitle || $totalTimeConsumed)
            <div class="logs-detail-heading">
                @if ($showLogsTitle)
                    <h2>Logs Detail</h2>
                @else
                    <span></span>
                @endif
                @if ($totalTimeConsumed)
                    <span class="logs-detail-total">Total {{ $totalTimeConsumed }}</span>
                @endif
            </div>
        @endif
        <div class="logs-detail-card">
            <table class="table logs-detail-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>To</th>
                        <th>From</th>
                        <th>Time Consumed</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order_taking->logs_time as $log)
                        @php
                            $logUser = (object) [
                                'name' => @$log['complete_name'],
                                'color' => @$log['color'],
                                'whatsapp' => @$log['whatsapp'],
                            ];
                            $toStatus = trim((string) (@$log['old_values'] ?? ''));
                            $fromStatus = trim((string) (@$log['new_values'] ?? ''));
                            $actualDif = (string) (@$log['actual_dif'] ?? '');
                            $timeDuration = $actualDif;
                            $timeStamp = '';
                            if (preg_match('/^(.*?)\s*\((.*?)\)\s*$/', $actualDif, $timeParts)) {
                                $timeDuration = trim($timeParts[1]);
                                $timeStamp = trim($timeParts[2]);
                            }
                        @endphp
                        <tr>
                            <td class="logs-detail-user">
                                {!! getUserProfileIcon($logUser) !!}
                            </td>
                            <td class="logs-detail-status-cell">
                                @if ($toStatus !== '')
                                    <span class="log-status">{{ $toStatus }}</span>
                                @else
                                    <span class="log-status-empty">—</span>
                                @endif
                            </td>
                            <td class="logs-detail-status-cell">
                                @if ($fromStatus !== '')
                                    <span class="log-status log-status-from">{{ $fromStatus }}</span>
                                @else
                                    <span class="log-status-empty">—</span>
                                @endif
                            </td>
                            <td class="logs-detail-time-cell">
                                <div class="log-time">
                                    <span class="log-time-duration">{{ $timeDuration }}</span>
                                    @if ($timeStamp !== '')
                                        <span class="log-time-stamp">{{ $timeStamp }}</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
