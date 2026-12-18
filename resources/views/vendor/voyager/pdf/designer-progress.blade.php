@php
    $currentPdfLastActivity = $pdf->designerPdfLogLast;
@endphp
@if (checkUserRoles('admin') || (checkUserRoles('Designer') && $tab == 'progress'))
    @php
        $isApprove = $pdf->status == 1;
        $approvalTime = $isApprove ? @$pdf->approve->created_at : null;
        $calculate_approve_time = calculateApproveTime(@$pdf->created_at, $approvalTime, $isApprove);
    @endphp
    @if (checkUserRoles('Designer'))
            @if (
                $tab == 'progress' &&
                    (($pdf->status == 0 && $pdf->file == null) || $pdf->status == 3) &&
                    $pdf->designer_name == $user->id)
                <div class="compact-buttons" data-serial="{{ $pdf->serial }}">
                    @if ($designerLastActivity == null)
                        <button class="compact-button start-button" title="Start">
                            <i class="fas fa-play"></i>
                        </button>
                    @else
                        @if ($designerLastActivity->status == 'start' || $designerLastActivity->status == 'resume')
                            @if ($pdf->id == $designerLastActivity->pdf_id)
                                <button class="compact-button hold-button" title="Hold">
                                    <i class="fas fa-pause"></i>
                                </button>

                                <button class="compact-button complete-button" title="Complete">
                                    <i class="fas fa-check-circle"></i>
                                </button>
                            @endif
                        @elseif($designerLastActivity->status == 'hold' || $designerLastActivity->status == 'complete')
                            @if ($currentPdfLastActivity == null || $currentPdfLastActivity->status == 'complete')
                                <button class="compact-button start-button" title="Start">
                                    <i class="fas fa-play"></i>
                                </button>
                            @elseif($currentPdfLastActivity->status == 'hold')
                                <button class="compact-button resume-button" title="Resume">
                                    <i class="fas fa-play-circle"></i>
                                </button>
                            @endif
                        @endif
                    @endif
                </div>
            @endif
    @else
            <?php
            if (@$progress <= 25) {
                $color = '#4caf50';
            } elseif (@$progress <= 50) {
                $color = '#007bff';
            } elseif (@$progress <= 75) {
                $color = '#6f42c1';
            } elseif (@$progress < 100) {
                $color = '#ffc107';
            } else {
                $color = '#dc3545';
            }
            ?>
            <div class="progress-bar">
                <div class="progress-bar-fill"
                    style="width: {{ @$progress }}%; background-color: {{ $color }};"></div>

                <div class="progress-bar-text">{{ @$calculate_approve_time }}</div>
            </div>
            <div class="progress-bar" style="margin-top: 10px;">
                <div class="progress-bar-fill"
                    style="width: {{ @$progress }}%; background-color: {{ $color }};"></div>

                <div class="progress-bar-text">
                    {{ secondsToHms(calculateTimeOfDesignerPdfLogs($pdf->designerPdfLogsAsc->pluck('status', 'created_at')->toArray())) }}
                </div>
            </div>

    @endif
@endif