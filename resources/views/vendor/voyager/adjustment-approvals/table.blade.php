<table class="table table-hover">
    <thead>
        <tr>
            <th>Representative</th>
            <th>Company Name</th>
            <th>Invoice No</th>
            <th>Total Amount</th>
            <th>Adjustment Type</th>
            <th>Amount</th>
            <th>Total After Adjustment</th>
            <th>Waiting On</th>
            <th>Comments</th>
            <th>Status</th>
            <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($approvals as $approval)
            <tr @if(@$approval->invoice->status == 1) style="background-color: #f8d7da;" @endif>
                <td>
                    @if (@$approval->invoice->sale_person_name)
                        @php $profile_color_and_icon = $approval->invoice->sale_person_name->profile_color_and_icon; @endphp
                        <div class="main-profile" style="display: flex;flex-direction: column;justify-content: center;">
                            <div class="profile-name-icon" title="{{ $profile_color_and_icon['complete_name'] }}"
                                style="background-color: {{ $profile_color_and_icon['color'] }};">
                                {{ $profile_color_and_icon['name'] }}</div>
                            <div style="font-size: 12px">
                                {{ $profile_color_and_icon['complete_name'] }}
                            </div>
                        </div>
                    @endif
                </td>
                <td>{{ @$approval->invoice->customer->company_name }}</td>
                <td>
                    {{ @$approval->invoice->inv_ref }}
                    @if(@$approval->invoice->status == 1)
                        <br><span class="badge badge-danger">Canceled</span>
                    @endif
                </td>
                <td>{{ number_format(@$approval->total, 2) }}</td>
                <td>{{ $approval->typeLabel() }}</td>
                <td>
                    @php
                        $disc = $approval->discountAmount();
                        $ship = $approval->shipmentAmount();
                    @endphp
                    @if($disc > 0)
                        <div style="color:#e74c3c;font-weight:600;">-{{ number_format($disc, 2) }}</div>
                    @endif
                    @if($ship > 0)
                        <div style="color:#27ae60;font-weight:600;">+{{ number_format($ship, 2) }}</div>
                    @endif
                    @if($disc <= 0 && $ship <= 0)
                        {{ number_format(@$approval->amount, 2) }}
                    @endif
                </td>
                <td>{{ number_format(@$approval->remaining, 2) }}</td>
                <td>
                    @if((int) $approval->status === \App\InvoiceAdjustment::STATUS_PENDING)
                        <span style="font-weight:600;color:#0d6efd;">{{ $approval->currentRoleLabel() }}</span>
                    @else
                        —
                    @endif
                </td>
                <td>
                    @php
                        $comments = $approval->comments;
                        $max = strlen($comments) > 30;
                    @endphp
                    <span @if ($max) title="{{ $comments }}" @endif>{{ $max ? substr($comments, 0, 30) . '...' : $comments }}</span>
                    @if(!empty($approval->attachment))
                        <br>
                        <a href="{{ $approval->attachment }}" target="_blank" style="font-size: 12px;">
                            <i class="voyager-paperclip"></i> Attachment
                        </a>
                    @endif
                </td>
                <td>
                    @php
                        $statuses = ['Pending', 'Rejected', 'Approved'];
                        $colors = ['#f39c12', 'red', 'green'];
                        $statusFound = array_key_exists($approval->status, $statuses);
                    @endphp
                    <span @if ($statusFound) style="font-weight: bold;color: {{ $colors[$approval->status] }}" @endif>{{ $statusFound ? $statuses[$approval->status] : '' }}</span>
                </td>
                <td class="no-sort no-click text-right" id="bread-actions">
                    <div style="gap: 10px;">
                        {{-- <button class="btn btn-info viewAdjustmentDetails" type="button" data-id="{{ $approval->id }}"
                            data-toggle="modal" data-target="#adjustmentDetailsModal">View</button> --}}
                        <a class="btn btn-info" href="{{ url('admin/invoice-adjustments/' . $approval->id) }}" target="_blank" rel="noopener" title="Open full page">
                            View</a>
                    </div>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
