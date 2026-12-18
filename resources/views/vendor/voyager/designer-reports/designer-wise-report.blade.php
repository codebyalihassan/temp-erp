@extends('voyager::master')
@php  $access = new App\DesignerReport(); @endphp
@can('browse',$access)
    @section('page_header')
        <p style="display: none;" class="page-title">Designer Reports</p>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
    
            body {
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
                min-height: 100vh;
                padding: 24px;
                color: #334155;
                margin: 0;
            }
    
            .reports-container {
                background: #ffffff;
                border-radius: 12px;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
                overflow: hidden;
                border: 1px solid #e2e8f0;
                backdrop-filter: blur(10px);
            }
    
            .table-header {
                display: grid;
                /* Updated grid columns for designer report headers */
                grid-template-columns: 40px 1fr 150px 150px 100px 100px 120px 120px;
                background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
                color: #ffffff;
                border-bottom: 2px solid #2563eb;
                padding: 16px;
                font-family: 'Inter', sans-serif;
                font-weight: 600;
                font-size: 13px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .mini-header {
                display: grid;
                grid-template-columns: 40px 1fr 150px 120px;
                background: linear-gradient(135deg, #64748b 0%, #475569 100%);
                color: #ffffff;
                border-bottom: 1px solid #cbd5e1;
                padding: 12px 16px;
                font-family: 'Inter', sans-serif;
                font-weight: 500;
                font-size: 11px;
                text-transform: uppercase;
                letter-spacing: 0.3px;
            }

            /* Beautiful Header Styling */
            .beautiful-header {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border-radius: 16px;
                margin-bottom: 32px;
                box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
                overflow: hidden;
                position: relative;
            }

            .beautiful-header::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
                opacity: 0.3;
            }

            .header-content {
                display: grid;
                grid-template-columns: auto 1fr auto;
                align-items: center;
                gap: 32px;
                padding: 40px;
                position: relative;
                z-index: 1;
            }

            .header-icon {
                color: rgba(255, 255, 255, 0.9);
                background: rgba(255, 255, 255, 0.1);
                border-radius: 16px;
                padding: 16px;
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.2);
            }

            .header-text {
                color: #ffffff;
            }

            .header-title {
                font-size: 32px;
                font-weight: 800;
                margin: 0 0 8px 0;
                font-family: 'Inter', sans-serif;
                text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                letter-spacing: -0.5px;
            }

            .header-subtitle {
                font-size: 16px;
                margin: 0;
                opacity: 0.9;
                font-weight: 400;
                line-height: 1.5;
            }

            .header-stats {
                display: flex;
                gap: 24px;
                align-items: center;
            }

            .stat-item {
                text-align: center;
                background: rgba(255, 255, 255, 0.1);
                border-radius: 12px;
                padding: 20px 16px;
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.2);
                min-width: 100px;
                transition: all 0.3s ease;
                animation: fadeInUp 0.6s ease forwards;
                opacity: 0;
                transform: translateY(20px);
            }

            .stat-item:nth-child(1) { animation-delay: 0.1s; }
            .stat-item:nth-child(2) { animation-delay: 0.2s; }
            .stat-item:nth-child(3) { animation-delay: 0.3s; }

            .stat-item:hover {
                background: rgba(255, 255, 255, 0.15);
                transform: translateY(-2px);
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            }

            .stat-number {
                font-size: 28px;
                font-weight: 800;
                color: #ffffff;
                margin-bottom: 4px;
                font-family: 'JetBrains Mono', monospace;
            }

            .stat-label {
                font-size: 12px;
                color: rgba(255, 255, 255, 0.8);
                font-weight: 500;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            /* Responsive header */
            @media (max-width: 1024px) {
                .header-content {
                    grid-template-columns: 1fr;
                    gap: 24px;
                    text-align: center;
                }

                .header-stats {
                    justify-content: center;
                    flex-wrap: wrap;
                }

                .stat-item {
                    min-width: 80px;
                    padding: 16px 12px;
                }
            }

            @media (max-width: 768px) {
                .beautiful-header {
                    margin: 16px;
                    border-radius: 12px;
                }

                .header-content {
                    padding: 24px 20px;
                }

                .header-title {
                    font-size: 24px;
                }

                .header-subtitle {
                    font-size: 14px;
                }

                .header-stats {
                    gap: 16px;
                }

                .stat-item {
                    min-width: 70px;
                    padding: 12px 8px;
                }

                .stat-number {
                    font-size: 20px;
                }

                .stat-label {
                    font-size: 10px;
                }
            }
    
            /* Designer level styling - top level hierarchy */
            .designer-row {
                display: grid;
                grid-template-columns: 40px 1fr 150px 120px;
                align-items: center;
                padding: 24px 16px;
                border-bottom: 3px solid #1e40af;
                cursor: pointer;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
                position: relative;
                overflow: hidden;
            }
    
            .designer-row:hover {
                background: linear-gradient(135deg, #bfdbfe 0%, #93c5fd 100%);
                transform: translateX(4px);
                box-shadow: 0 6px 16px rgba(30, 64, 175, 0.3);
            }
    
            .designer-toggle {
                width: 28px;
                height: 28px;
                border: none;
                background: #1e40af;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
                color: #ffffff;
                border-radius: 8px;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                box-shadow: 0 4px 8px rgba(30, 64, 175, 0.4);
            }
    
            .designer-name {
                font-family: 'Inter', sans-serif;
                font-weight: 700;
                color: #1e40af;
                font-size: 20px;
            }
    
            .designer-details {
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.5s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.4s ease;
                opacity: 0;
            }
    
            .designer-details.expanded {
                max-height: 8000px;
                opacity: 1;
            }
    
            /* Year level styling - second level hierarchy */
            .year-row {
                display: grid;
                grid-template-columns: 40px 1fr 150px 120px;
                align-items: center;
                padding: 20px 16px 20px 40px;
                border-bottom: 2px solid #3b82f6;
                cursor: pointer;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
                position: relative;
                overflow: hidden;
            }
    
            .year-row:hover {
                background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%);
                transform: translateX(4px);
                box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);
            }
    
            .year-toggle {
                width: 24px;
                height: 24px;
                border: none;
                background: #3b82f6;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 12px;
                color: #ffffff;
                border-radius: 6px;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                box-shadow: 0 3px 6px rgba(59, 130, 246, 0.4);
            }
    
            .year-name {
                font-family: 'Inter', sans-serif;
                font-weight: 700;
                color: #1e40af;
                font-size: 18px;
            }
    
            .year-details {
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.5s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.4s ease;
                opacity: 0;
            }
    
            .year-details.expanded {
                max-height: 6000px;
                opacity: 1;
            }
    
            /* Month level styling - third level hierarchy */
            .month-row {
                display: grid;
                grid-template-columns: 40px 1fr 150px 120px;
                align-items: center;
                padding: 16px 16px 16px 64px;
                border-bottom: 1px solid #e2e8f0;
                cursor: pointer;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                background: #ffffff;
                position: relative;
                overflow: hidden;
            }
    
            .month-row:hover {
                background: #f1f5f9;
                transform: translateX(4px);
                box-shadow: 0 2px 8px rgba(59, 130, 246, 0.15);
            }
    
            .month-toggle {
                width: 20px;
                height: 20px;
                border: none;
                background: #3b82f6;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 10px;
                color: #ffffff;
                border-radius: 50%;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                box-shadow: 0 2px 4px rgba(59, 130, 246, 0.3);
            }
    
            .month-name {
                font-family: 'Inter', sans-serif;
                font-weight: 600;
                color: #1e293b;
                font-size: 15px;
            }
    
            .month-details {
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease;
                opacity: 0;
            }
    
            .month-details.expanded {
                max-height: 4000px;
                opacity: 1;
            }
    
            /* Day level styling - fourth level hierarchy */
            .day-row {
                display: grid;
                grid-template-columns: 40px 1fr 150px 120px;
                align-items: center;
                padding: 12px 16px 12px 88px;
                border-bottom: 1px solid #f1f5f9;
                cursor: pointer;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                background: #fafbfc;
                position: relative;
                overflow: hidden;
            }
    
            .day-row:hover {
                background: #f8fafc;
                transform: translateX(2px);
                box-shadow: 0 1px 4px rgba(59, 130, 246, 0.1);
            }
    
            .day-toggle {
                width: 16px;
                height: 16px;
                border: none;
                background: #6366f1;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 8px;
                color: #ffffff;
                border-radius: 50%;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                box-shadow: 0 1px 2px rgba(99, 102, 241, 0.3);
            }
    
            .day-name {
                font-family: 'Inter', sans-serif;
                font-weight: 500;
                color: #475569;
                font-size: 14px;
            }
    
            .day-details {
                max-height: 0;
                overflow: hidden;
                background: #f8fafc;
                transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease;
                opacity: 0;
            }
    
            .day-details.expanded {
                max-height: 2000px;
                opacity: 1;
            }
    
            /* Individual record styling - actual data rows */
            .record-row {
                display: grid;
                grid-template-columns: 40px 1fr 150px 150px 100px 100px 120px 120px;
                align-items: center;
                padding: 12px 16px 12px 112px;
                border-bottom: 1px solid #e2e8f0;
                font-size: 13px;
                transition: all 0.2s ease;
                position: relative;
                background: #ffffff;
            }
    
            .record-row:hover {
                background: linear-gradient(90deg, #f1f5f9, #ffffff);
                transform: translateX(2px);
            }
    
            .toggle-button::before {
                content: '›';
                transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                font-weight: bold;
            }
    
            .toggle-button.expanded::before {
                transform: rotate(90deg);
            }
    
            .toggle-button.expanded {
                background: #1d4ed8;
            }
    
            .time-tracked, .artwork-count {
                text-align: right;
                font-weight: 600;
                color: #2563eb;
                font-family: 'JetBrains Mono', monospace;
            }
    
            .status-badge {
                padding: 4px 8px;
                border-radius: 12px;
                font-size: 10px;
                font-weight: 600;
                text-align: center;
                transition: all 0.2s ease;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
    
            .status-active {
                background: linear-gradient(135deg, #10b981, #059669);
                color: #ffffff;
                box-shadow: 0 1px 2px rgba(16, 185, 129, 0.3);
            }
    
            .status-completed {
                background: linear-gradient(135deg, #3b82f6, #1d4ed8);
                color: #ffffff;
                box-shadow: 0 1px 2px rgba(59, 130, 246, 0.3);
            }
    
                    .status-pending {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #ffffff;
            box-shadow: 0 1px 2px rgba(245, 158, 11, 0.3);
        }

        .status-on-hold {
            background: linear-gradient(135deg, #6b7280, #4b5563);
            color: #ffffff;
            box-shadow: 0 1px 2px rgba(107, 114, 128, 0.3);
        }

        .status-unknown {
            background: linear-gradient(135deg, #9ca3af, #6b7280);
            color: #ffffff;
            box-shadow: 0 1px 2px rgba(156, 163, 175, 0.3);
        }
    
            .checkbox {
                width: 16px;
                height: 16px;
                accent-color: #3b82f6;
                cursor: pointer;
            }
    
            @keyframes slideIn {
                from {
                    opacity: 0;
                    transform: translateY(-10px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
    
            .record-row {
                animation: slideIn 0.3s ease forwards;
            }
    
            @media (max-width: 768px) {
                .reports-container {
                    margin: 12px;
                    border-radius: 8px;
                }
                
                .table-header,
                .record-row {
                    font-size: 11px;
                    padding: 8px 12px;
                }
            }
        </style>
    @stop
    @section('content')
    
    <!-- Beautiful Header Section -->
    <div class="beautiful-header">
        <div class="header-content">
            <div class="header-icon">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2L2 7L12 12L22 7L12 2Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M2 17L12 22L22 17" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M2 12L12 17L22 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="header-text">
                <h1 class="header-title">Designer Performance Reports</h1>
                <p class="header-subtitle">Track productivity, completed artworks, and time management across all designers</p>
            </div>
            <div class="header-stats">
                <div class="stat-item">
                    <div class="stat-number">{{ count($designers) }}</div>
                    <div class="stat-label">Active Designers</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">{{ array_sum(array_column($designers, 'completed_artworks')) }}</div>
                    <div class="stat-label">Total Artworks</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">{{ number_format(array_sum(array_column($designers, 'total_time')), 1) }}</div>
                    <div class="stat-label">Total Hours</div>
                </div>
            </div>
        </div>
    </div>

    <div class="reports-container">
        <!-- Updated table header for designer reports -->
        <div class="table-header">
            <div></div>
            <div>Designer</div>
            <div>Customer</div>
            <div>Job Name</div>
            <div>Preview</div>
            <div>Status</div>
            <div>Completed Artworks</div>
            <div>Time Tracked</div>
        </div>

        <!-- Mini header for hierarchy levels -->
        <div class="mini-header">
            <div></div>
            <div>Name</div>
            <div>Completed Artworks</div>
            <div>Time Tracked</div>
        </div>

        @if(count($designers) > 0)
        @foreach($designers as $designer)
        <!-- Designer Level - {{ $designer['name'] }} -->
        <div class="designer-section">
            <div class="designer-row" onclick="toggleDesigner('designer-{{ $designer['id'] }}')">
                <button class="designer-toggle toggle-button" id="designer-{{ $designer['id'] }}-toggle"></button>
                <div class="designer-name">{{ $designer['name'] }}</div>
                <div class="artwork-count">{{ $designer['completed_artworks'] }} artworks</div>
                <div class="time-tracked">{{ number_format($designer['total_time'], 1) }} hours</div>
            </div>
            <div class="designer-details" id="designer-{{ $designer['id'] }}-details">
                
                @foreach($designer['years'] as $year)
                <!-- Year Level - {{ $year['name'] }} -->
                <div class="year-section">
                    <div class="year-row" onclick="toggleYear('year-{{ $designer['id'] }}-{{ $year['name'] }}')">
                        <button class="year-toggle toggle-button" id="year-{{ $designer['id'] }}-{{ $year['name'] }}-toggle"></button>
                        <div class="year-name">{{ $year['name'] }}</div>
                        <div class="artwork-count">{{ $year['completed_artworks'] }} artworks</div>
                        <div class="time-tracked">{{ number_format($year['total_time'], 1) }} hours</div>
                    </div>
                    <div class="year-details" id="year-{{ $designer['id'] }}-{{ $year['name'] }}-details">
                        
                        @foreach($year['months'] as $month)
                        <!-- Month Level - {{ $month['name'] }} -->
                        <div class="month-section">
                            <div class="month-row" onclick="toggleMonth('month-{{ $designer['id'] }}-{{ $year['name'] }}-{{ $month['name'] }}')">
                                <button class="month-toggle toggle-button" id="month-{{ $designer['id'] }}-{{ $year['name'] }}-{{ $month['name'] }}-toggle"></button>
                                <div class="month-name">{{ $month['name'] }}</div>
                                <div class="artwork-count">{{ $month['completed_artworks'] }} artworks</div>
                                <div class="time-tracked">{{ number_format($month['total_time'], 1) }} hours</div>
                            </div>
                            <div class="month-details" id="month-{{ $designer['id'] }}-{{ $year['name'] }}-{{ $month['name'] }}-details">
                                
                                @foreach($month['days'] as $day)
                                <!-- Day Level - {{ $day['name'] }} -->
                                <div class="day-section">
                                    <div class="day-row" onclick="toggleDay('day-{{ $designer['id'] }}-{{ $year['name'] }}-{{ $month['name'] }}-{{ $day['name'] }}')">
                                        <button class="day-toggle toggle-button" id="day-{{ $designer['id'] }}-{{ $year['name'] }}-{{ $month['name'] }}-{{ $day['name'] }}-toggle"></button>
                                        <div class="day-name">{{ $day['name'] }}</div>
                                        <div class="artwork-count">{{ $day['completed_artworks'] }} artworks</div>
                                        <div class="time-tracked">{{ number_format($day['total_time'], 1) }} hours</div>
                                    </div>
                                    <div class="day-details" id="day-{{ $designer['id'] }}-{{ $year['name'] }}-{{ $month['name'] }}-{{ $day['name'] }}-details">
                                        
                                        @foreach($day['artworks'] as $artwork)
                                        <!-- Individual Records -->
                                        <div class="record-row">
                                            <div></div>
                                            <div>{{ $designer['name'] }}</div>
                                            <div>{{ $artwork['customer'] }}</div>
                                            <div>{{ $artwork['name'] }}</div>
                                            <div>{{ $artwork['preview'] }}</div>
                                            <div><span class="status-badge status-{{ strtolower($artwork['status']) }}">{{ $artwork['status'] }}</span></div>
                                            <div></div>
                                            <div class="time-tracked">{{ number_format($artwork['time_tracked'], 1) }} hours</div>
                                        </div>
                                        @endforeach
                                        
                                    </div>
                                </div>
                                @endforeach

                            </div>
                        </div>
                        @endforeach

                    </div>
                </div>
                @endforeach

            </div>
        </div>
        @endforeach
        @else
        <div style="text-align: center; padding: 50px; color: #64748b; font-size: 18px;">
            <p>No designers with completed artworks found.</p>
            <p>Designers will appear here once they complete their first artwork.</p>
        </div>
        @endif

    </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
<script>
    function toggleDesigner(designerId) {
        const details = document.getElementById(designerId + '-details');
        const toggle = document.getElementById(designerId + '-toggle');
        
        if (details.classList.contains('expanded')) {
            details.classList.remove('expanded');
            toggle.classList.remove('expanded');
        } else {
            details.classList.add('expanded');
            toggle.classList.add('expanded');
        }
    }

    function toggleYear(yearId) {
        const details = document.getElementById(yearId + '-details');
        const toggle = document.getElementById(yearId + '-toggle');
        
        if (details.classList.contains('expanded')) {
            details.classList.remove('expanded');
            toggle.classList.remove('expanded');
        } else {
            details.classList.add('expanded');
            toggle.classList.add('expanded');
        }
    }

    function toggleMonth(monthId) {
        const details = document.getElementById(monthId + '-details');
        const toggle = document.getElementById(monthId + '-toggle');
        
        if (details.classList.contains('expanded')) {
            details.classList.remove('expanded');
            toggle.classList.remove('expanded');
        } else {
            details.classList.add('expanded');
            toggle.classList.add('expanded');
        }
    }

    function toggleDay(dayId) {
        const details = document.getElementById(dayId + '-details');
        const toggle = document.getElementById(dayId + '-toggle');
        
        if (details.classList.contains('expanded')) {
            details.classList.remove('expanded');
            toggle.classList.remove('expanded');
        } else {
            details.classList.add('expanded');
            toggle.classList.add('expanded');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const allRows = document.querySelectorAll('.designer-row, .year-row, .month-row, .day-row');
        allRows.forEach(row => {
            row.addEventListener('click', function() {
                setTimeout(() => {
                    this.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }, 200);
            });
        });
    });
</script>
@stop
