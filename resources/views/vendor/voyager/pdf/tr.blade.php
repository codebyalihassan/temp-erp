@php
    $order = $dt->usCustomerOrder;
    $orderSendInProduction = $order && $order->new_status == 3;
@endphp

<tr style="background-color: #f1f1f1" data-serial="{{ $dt->serial }}">
    <td>
        @if (@$dt->sale->name)
            @php $profile_color_and_icon = $dt->sale->profile_color_and_icon; @endphp
            <div class="main-profile"
                style="display: flex;flex-direction: column;justify-content: center;align-items: center">
                <div class="profile-name-icon" title="{{ $profile_color_and_icon['complete_name'] }}"
                    style="background-color: {{ $profile_color_and_icon['color'] }};">
                    {{ @$profile_color_and_icon['name'] }}</div>
                <div style="font-size: 12px">
                    {{ $profile_color_and_icon['complete_name'] }}
                </div>
            </div>
        @endif
    </td>
    <td class="serial" style="text-align: center;">
        <button type="button" class="btn btn-sm copy-serial-btn" data-serial="{{ $dt->serial }}"
            title="Click to copy serial">
            Copy
        </button>
        <span style="display:none;">{{ $dt->serial }}</span>
    </td>
    <td>
        {{ $dt->invoice_detail->invoice_main->inv_ref ?? $dt->invoice_id }}
    </td>
    <td>{{ @$order->order_ref }}</td>
    <td>
        {{ @$dt->customer->company_name }}
    </td>

    <td>
        {{ @$dt->name }}
    </td>
    <td>
        {{ @$dt->designer->name }}
    </td>
    <td>
        @if ($dt->design_type == 'Design')
            <span style="color: green; font-weight: bold; font-style: italic;"> Artwork @if ($dt->is_approve == 0)
                    <span1 style="color: red">/ Tayyab Approval Pending </span1>
                @endif
            </span>
        @elseif($dt->design_type == 'Design_Manual')
            <span style="color: green; font-weight: bold; font-style: italic;"> Design_Manual @if ($tab == 'progress')
                    @if ($dt->design_status == 0)
                        <span style="color:blue;">Created</span>
                    @elseif($dt->is_approve == 0)
                        <span1 style="color: red">/ Tayyab Approval Pending </span1>
                    @endif
                @endif
            </span>
        @else
            <span style="color: red; font-weight: bold; font-style: italic;"> {{ @$dt->design_type }}</span>
        @endif
    </td>
    <td>

        @if ($dt->file != null)
            @if ($dt->status == 0 && $dt->design_type == 'Design' && $dt->sale_rep_approvel != 1)
                <span style="color: red; font-weight: bold; font-style: italic;">Sale Rep Approval Req!</span>
                <br>
            @endif
            @if (
                $dt->status == 1 ||
                    $dt->sale_rep_approvel == 1 ||
                    ($user->hasRole('admin') || $dt->design_type == 'Dieline' || $dt->design_type == 'Design_Manual'))
                <a type="button" class="btn btn-primary pull-left"
                    style="font-size: 14px; padding: 6px 10px; border-radius: 8px; background-color: #007bff; color: #fff; border: none; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.2);text-decoration: none"
                    href="{{ url("admin/pdfs/{$dt->serial}/preview") }}" target="_blank">
                    <i class="voyager-eye"></i> Preview
                </a>
            @endif
        @endif
    </td>
    <td style="font-weight: bold;">
        @if ($dt->design_type == 'Design')
            @if (@$dt->invoice_detail->expected_country)
                {{ strtoupper($dt->invoice_detail->expected_country) }}
            @endif
        @endif
    </td>
    <td class="us_date">
        {{ date('m-d-Y H:i:s', strtotime($dt->created_at)) }}
    </td>
    @if ($tab == 'approve')
        <td class="us_date">
            @if ($dt->status == 1 && @$dt->approve)
                {{ date('m-d-Y H:i:s', strtotime($dt->approve->created_at)) }}
            @endif
        </td>
    @endif

    @php
        // Get spell check count for this artwork
        $spellCheckCount = \App\ArtworkRequestLog::where('artwork_id', $dt->id)
            ->orWhere('artwork_ref', $dt->serial)
            ->count();
    @endphp
    <td style="text-align: center;">
        @if ($spellCheckCount > 0)
            <span class="badge badge-warning"
                style="background-color: #ffc107; color: #000; font-size: 14px; padding: 5px 10px;">
                {{ $spellCheckCount }}
            </span>
        @else
            <span style="color: #999;">0</span>
        @endif
    </td>

    <td class="status-column">
        <div class="status-wrapper">
            @php
                $isWorking =
                    $tab == 'progress' &&
                    $dt->designerPdfLogLast &&
                    in_array($dt->designerPdfLogLast->status, ['start', 'resume']);
            @endphp
            @if ($isWorking)
                <span class="status-badge status-working">Working
                </span>
            @endif
            @if (!$isWorking && $dt->status == 0)
                <span class="status-badge status-pending">Pending
                </span>
            @elseif($dt->status == 1)
                <span class="status-badge status-approved">Approved
                </span>
            @elseif($dt->status == 2)
                <span class="status-badge status-rejected">Rejected
                </span>
            @elseif($dt->status == 4)
                <span class="status-badge status-canceled">Canceled
                </span>
            @elseif($dt->status == 3)
                <span class="status-badge status-revision tooltips">Revision
                    <span class="tooltiptext">
                        <strong>{{ date('Y-m-d H:i', strtotime(@$dt->lastRevisionLog->created_at)) }}</strong><br>
                        {{ strlen(@$dt->lastRevisionLog->description ?? '') ? $dt->lastRevisionLog->description : 'Revision made without any comments.' }}
                    </span>
                </span>
            @endif

            @if (!$orderSendInProduction && $canReverse)
                @php
                    $enableReverseOption = checkUserRoles('admin','sales') && $dt->status == 1 && $dt->ap_status != 2 && !in_array($dt->id, $pending_approval_ids) && $dt->design_type == 'Design';
                    $returnToRep =
                        $dt->design_type == 'Design_Manual' &&
                        $dt->design_status == 1 &&
                        (checkUserRoles('admin') || $dt->user_id == $user->id);
                    $canCancel =
                        (checkUserRoles('admin') || $dt->user_id == $user->id) && $dt->design_type == 'Design_Manual';
                @endphp
                @if (
                    ($enableReverseOption || $returnToRep || $canCancel || checkUserRoles('admin')) &&
                        (checkUserRoles('it_department') || $dt->status != 4))
                    <div class="status-action-dropdown">
                        <select class="form-control changestatus @if ($isSale) ask-reason @endif"
                            name="changestatus">
                            <option value="">Select Action</option>
                            @if ($enableReverseOption)
                                <option data-id="{{ $dt->id }}" value="3"
                                    @if ($isSale) data-request="1" @endif  data-design_status="1">Reverse</option>
                            @endif
                            @if (checkUserRoles('admin') && $dt->status != 1 && $dt->design_type == 'Design')
                                <option data-id="{{ $dt->id }}" value="99"
                                    @if ($isSale) data-request="1" @endif>Reverse Sku Name</option>
                            @endif
                            @if ($canCancel)
                                <option data-id="{{ $dt->id }}" value="4">Cancel</option>
                            @endif
                            @if ($returnToRep)
                                <option data-id="{{ $dt->id }}" value="3">Return To Rep</option>
                            @endif
                        </select>
                    </div>
                @endif
            @endif
        </div>
    </td>
    @php
        $currentPdfLastActivity = $dt->designerPdfLogLast;
    @endphp
    @if (checkUserRoles('admin') || (checkUserRoles('Designer') && $tab == 'progress'))
        @php
            $isApprove = $dt->status == 1;
            $approvalTime = $isApprove ? @$dt->approve->created_at : null;
            $calculate_approve_time = calculateApproveTime(@$dt->created_at, $approvalTime, $isApprove);
        @endphp
        @if (checkUserRoles('Designer'))
            <td>
                @if (
                    $tab == 'progress' &&
                        (($dt->status == 0 && $dt->file == null) || $dt->status == 3) &&
                        $dt->designer_name == $user->id)
                    <div class="compact-buttons">
                        @if ($designerLastActivity == null)
                            <button class="compact-button start-button" title="Start">
                                <i class="fas fa-play"></i>
                            </button>
                        @else
                            @if ($designerLastActivity->status == 'start' || $designerLastActivity->status == 'resume')
                                @if ($dt->id == $designerLastActivity->pdf_id)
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
            </td>
        @else
            <td>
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
                        {{ secondsToHms(calculateTimeOfDesignerPdfLogs($dt->designerPdfLogsAsc->pluck('status', 'created_at')->toArray())) }}
                    </div>
                </div>

            </td>
        @endif
    @endif
    <td class="no-sort no-click text-right" id="bread-actions">
        <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                <span class="caret"></span></button>
            <ul class="dropdown-menu">
                @if (!checkUserRoles('sales') || $dt->user_id == $user->id)
                    @php
                        $new1 = $dt->detail_id ? '?new=1' : '';
                        $fileCount = $dt->file_versions;
                    @endphp

                    @if ($dt->design_type == 'Design_Manual')
                        {!! buttonDynamic(url("admin/pending-designs/{$dt->serial}"), 'View', 'red', 'voyager-eye', '') !!}
                    @endif
                    @if (checkUserRoles('admin', 'Designer'))
                        <li>
                            <button type="button" class="btn btn-sm btn-info view-spell-logs"
                                style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;"
                                data-artwork-id="{{ $dt->id }}" data-artwork-serial="{{ $dt->serial }}"
                                data-toggle="modal" data-target="#spellCheckLogsModal" data-html="true">
                                <i class="voyager-eye"></i> Spell Checker
                            </button>
                        </li>
                        <li>
                            <a href="{{ url('admin/spell-checkers?artwork_ref=' . $dt->serial . '&id=' . $dt->id) }}"
                                class="btn btn-sm btn-success"
                                style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;">
                                <i class="voyager-play"></i> Run Spell Check
                            </a>
                        </li>
                    @endif

                    @if ($dt->status != 1 && $dt->status != 4)
                        @if (checkUserRoles('admin', 'Designer'))
                            @if ($tab == 'progress' && $dt->designer_name == $user->id)
                                {!! buttonDynamic(url("admin/pdfs/{$dt->serial}/edit"), 'Add File', 'darkgray', 'voyager-plus', '') !!}
                            @endif
                            @if (checkUserRoles('admin'))
                                {!! buttonDynamic(url("admin/pdfs/{$dt->serial}/edit"), 'Edit', 'blue', 'voyager-edit', '') !!}
                            @endif
                        @endif

                        @if (
                            ($dt->status == 0 || $dt->status == 3) &&
                                $dt->design_status == 0 &&
                                checkUserRoles('sales') &&
                                $dt->design_type == 'Design_Manual')
                            {!! buttonDynamic(url("admin/pdfs/{$dt->serial}/edit"), 'Edit', 'blue', 'voyager-edit', '') !!}
                        @endif
                        @if ($dt->file != null && $dt->status == 0 && $tab == 'pending' && checkUserRoles('admin', 'sales'))
                            @if (
                                $user->hasRole('admin') ||
                                    $dt->design_type == 'Design_Manual' ||
                                    (@$dt->sale_rep_approvel == 1 || $dt->design_type == 'Dieline'))
                                <li>
                                    <button data-url='{{ url("admin/pdfs/{$dt->serial}/approve") }}'
                                        class="btn btn-success  approveArtwork"
                                        style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;"
                                        data-toggle="modal" data-target="#approvePdfModal">
                                        <i class="voyager-eye"></i><span> Approve</span>
                                    </button>
                                </li>
                            @endif
                        @endif
                    @endif
                    @if ($fileCount)
                        <button data-count="{{ $fileCount }}" class="btn btn-danger downloadButton"
                            style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 94%;margin: 1px;margin-left: 6px;text-align: justify;"
                            data-toggle="modal" data-target="#downloadFileModal" onclick="handelDownloadFile(this)">
                            Download
                        </button>
                    @endif
                    @if ($dt->ap_status != 2 && $dt->status != 2 && checkUserRoles('admin', 'sales') && $dt->design_type != 'Design_Manual')
                        <button class="btn btn-warning"
                            style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 94%;margin: 1px;margin-left: 6px;text-align: justify;"
                            data-toggle="modal" data-target="#revisionModal" onclick="handelRevisionModal(this)">
                            Revision
                        </button>
                    @endif
                    @if (
                        $dt->invoice_type == 0 &&
                            $dt->design_type == 'Design' &&
                            (checkUserRoles('admin', 'sales') && @$dt->sale_rep_approvel != 1 && $dt->file && !$dt->status))
                        <a href='{{ url("admin/pdfs/{$dt->serial}/approve/sku_names") }}'
                            class="btn btn-primary  des"
                            style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 94%;margin: 1px;margin-left: 6px;text-align: justify;">
                            <i class="voyager-edit"></i><span>Approve SKU Names</span>
                        </a>
                    @endif
                    @if ($dt->serial == 'CEAIA6912359458BDE6L3469G354920251110')
                        @php
                            // ddWithUserId(43,$currentPdfLastActivity);
                        @endphp
                    @endif
                    @if (checkUserRoles('admin', 'design-manager') &&
                            (!$currentPdfLastActivity || !in_array($currentPdfLastActivity->status, ['start', 'resume'])))
                        <button type="button" data-serial="{{ $dt->serial }}"
                            data-designer="{{ $dt->designer_name }}" class="btn btn-primary change-designer"
                            data-toggle="modal" data-target="#changeDesignerModal"
                            style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 94%;margin: 1px;margin-left: 6px;text-align: justify;">
                            <i class="voyager-edit"></i><span>Change Designer</span>
                        </button>
                    @endif
                    @if (checkUserRoles('admin'))
                        <li>
                            <button type="button" class="btn btn-sm btn-info copy-pdf-password"
                                data-pdf-id="{{ $dt->id }}" data-pdf-serial="{{ $dt->serial }}"
                                style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;">
                                <i class="voyager-copy"></i> Copy Password
                            </button>
                        </li>
                        <li>
                            <button type="button" class="btn btn-sm btn-warning change-pdf-password"
                                data-pdf-id="{{ $dt->id }}" data-pdf-serial="{{ $dt->serial }}"
                                data-toggle="modal" data-target="#changePdfPasswordModal"
                                style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;">
                                <i class="voyager-lock"></i> Change Password
                            </button>
                        </li>
                    @endif
                @endif
            </ul>
        </div>
    </td>

</tr>
