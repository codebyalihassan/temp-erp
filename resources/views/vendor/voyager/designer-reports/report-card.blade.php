@foreach($designers as $designer)
    @php $idle = $designer["status"] == "idle"; @endphp
    <div class="employee-card @if($idle) idle-card @endif" data-status="{{$designer["status"]}}">
        <div class="employee-header">
            <div class="employee-header-with-status">
                <div class="employee-info">
                    <div class="avatar" style="background-color: {{$designer["color"]}}">
                        {{$designer["initials"]}}
                    </div>
                    <div>
                        <div class="employee-name">{{$designer["name"]}}</div>
                        <div class="employee-role">
                            <span class="icon">👤</span>
                            {{$designer["sub_name"]}}
                        </div>
                    </div>
                </div>
                <div class="status-indicator status-{{$designer["status"]}}">
                    <span class="icon">@if($idle)
                            ⏸️
                        @else
                            🟢
                        @endif</span>\{{ucfirst($designer["status"])}}
                </div>
            </div>
        </div>
        @if($idle)
            <div class="idle-status">
                <div class="idle-status-title">
                    <span class="icon">⏸️</span>
                    Currently Idle
                </div>
                <div class="idle-status-message">
                    No active job assignment. Available for new projects.
                </div>
                <div class="last-active-info">
                    <div class="last-active-label">
                        <span class="icon">🕒</span>
                        Last Active
                    </div>
                    <div class="last-active-value">{{$designer["lastActive"]}}</div>
                </div>
            </div>
        @else
            <div class="job-card">
                <div class="job-header">
                    <div class="job-title">
                        <span class="icon">💼</span>
                        Currently Working On
                    </div>
                </div>
                <div class="job-content">
                    <div class="job-detail">
                        <div class="job-label">Customer</div>
                        <div class="job-value">{{$designer["customer"]}}</div>
                    </div>
                    <div class="job-detail">
                        <div class="job-label">Job Name</div>
                        <div class="job-value">{{$designer["jobName"]}}</div>
                    </div>
                    <div class="job-grid">
                        <div class="job-detail">
                            <div class="job-label">Salesperson</div>
                            <div class="job-value">{{$designer["salesperson"]}}</div>
                        </div>
                        <div class="job-detail">
                            <div class="job-label">Start Date</div>
                            <div class="job-value">
                                <span class="icon">📅</span>
                                {{$designer["startDate"]}}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="stats-section">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-label">Tasks Completed</div>
                    <div class="stat-badge completed">
                        <span class="icon">✅</span>
                        {{$designer["tasksCompleted"]}} @if($designer["revisions"])({{$designer["revisions"]}})@endif
                    </div>
                </div>
{{--                <div class="stat-item">--}}
{{--                    <div class="stat-label">Revisions</div>--}}
{{--                    <div class="stat-badge revision">--}}
{{--                        <span class="icon">🔁</span>--}}
{{--                        {{$designer["revisions"]}}--}}
{{--                    </div>--}}
{{--                </div>--}}
                <div class="stat-item">
                    <div class="stat-label">Hours Tracked</div>
                    <div class="stat-badge time">
                        <span class="icon">⏰</span>
                        {{$designer["totalTime"]}} hours
                    </div>
                </div>
            </div>
        </div>
    </div>
@endforeach
