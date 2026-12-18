<div class="status-wrapper">
    @php

    $order = $pdf->usCustomerOrder;
    $orderSendInProduction = $order && $order->new_status == 3;

        $isWorking =
            $tab == 'progress' &&
            $pdf->designerPdfLogLast &&
            in_array($pdf->designerPdfLogLast->status, ['start', 'resume']);
    @endphp
    @if ($isWorking)
        <span class="status-badge status-working">Working
        </span>
    @endif
    @if (!$isWorking && $pdf->status == 0)
        <span class="status-badge status-pending">Pending
        </span>
    @elseif($pdf->status == 1)
        <span class="status-badge status-approved">Approved
        </span>
    @elseif($pdf->status == 2)
        <span class="status-badge status-rejected">Rejected
        </span>
    @elseif($pdf->status == 4)
        <span class="status-badge status-canceled">Canceled
        </span>
    @elseif($pdf->status == 3)
        <span class="status-badge status-revision tooltips">Revision
            <span class="tooltiptext">
                <strong>{{ date('Y-m-d H:i', strtotime(@$pdf->lastRevisionLog->created_at)) }}</strong><br>
                {{ strlen(@$pdf->lastRevisionLog->description ?? '') ? $pdf->lastRevisionLog->description : 'Revision made without any comments.' }}
            </span>
        </span>
    @endif

    @if (!$orderSendInProduction && $canReverse)
        @php
            $enableReverseOption = checkUserRoles('admin','sales') &&
                $pdf->status == 1 &&
                $pdf->ap_status != 2 &&
                !in_array($pdf->id, $pending_approval_ids) && $pdf->design_type == 'Design';
            $returnToRep =
                $pdf->design_type == 'Design_Manual' &&
                $pdf->design_status == 1 &&
                (checkUserRoles('admin') || $pdf->user_id == $user->id);
            $canCancel = (checkUserRoles('admin') || $pdf->user_id == $user->id) && $pdf->design_type == 'Design_Manual';
        @endphp
        @if (
            ($enableReverseOption || $returnToRep || $canCancel || checkUserRoles('admin')) && (checkUserRoles('it_department') || $pdf->status != 4))
            <div class="status-action-dropdown">
                <select class="form-control changestatus @if ($isSale) ask-reason @endif"
                    name="changestatus">
                    <option value="">Select Action</option>
                    @if ($enableReverseOption)
                        <option data-id="{{ $pdf->id }}" value="3" data-design_status="1"
                            @if ($isSale) data-request="1" @endif>@if($isSale) Request for @endif Reverse</option>
                    @endif
                    @if (checkUserRoles('admin') && $pdf->status != 1 && $pdf->design_type == 'Design')
                        <option data-id="{{ $pdf->id }}" value="99"
                            @if ($isSale) data-request="1" @endif>Reverse Sku Name</option>
                    @endif
                    @if ($canCancel)
                        <option data-id="{{ $pdf->id }}" value="4">Cancel</option>
                    @endif
                    @if ($returnToRep)
                        <option data-id="{{ $pdf->id }}" value="3">Return To Rep</option>
                    @endif
                </select>
            </div>
        @endif
    @endif
    @if($pdf->ap_status == 2)
    <br>
    {!! getOrderStatus($order) !!}
    @endif
</div>
