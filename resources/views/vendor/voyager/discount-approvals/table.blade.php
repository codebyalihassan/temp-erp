<table class="table table-hover">
    <thead>
        <tr>
            <th>
                Representative
            </th>
            <th>
                Company Name
            </th>
            <th>
                Invoice No
            </th>
            <th>Total Amount</th>
            <th>Discount Amount</th>
            <th>Total After Discount</th>
            <th>
                Comments
            </th>
            <th>
                Status
            </th>
            @if (checkUserRoles('admin'))
                <th class="actions text-right">{{ __('voyager::generic.actions') }}
                </th>
            @endif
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
                <td>
                    {{ @$approval->invoice->customer->company_name }}
                </td>
                <td>
                    {{ @$approval->invoice->inv_ref }}
                    @if(@$approval->invoice->status == 1)
                    <br>
                        <span class="badge badge-danger">Canceled</span>
                    @endif
                </td>
                <td>
                    {{ number_format(@$approval->total, 2) }}
                </td>
                <td>
                    {{ number_format(@$approval->discount_amount, 2) }}
                </td>
                <td>
                    {{ number_format(@$approval->remaining, 2) }}
                </td>
                <td>
                    @php
                        $comments = $approval->comments;
                        $max = strlen($comments) > 30;

                    @endphp
                    <span
                        @if ($max) title="{{ $comments }}" @endif>{{ $max ? substr($comments, 0, 30) . '...' : $comments }}</span>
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
                    <span
                        @if ($statusFound) style="font-weight: bold;color: {{ $colors[$approval->status] }}" @endif>{{ $statusFound ? $statuses[$approval->status] : '' }}</span>
                </td>
                <td class="no-sort no-click text-right" id="bread-actions">
                    <div style="gap: 10px;">
                        <button class="btn btn-info viewDiscountDetails" type="button" data-id="{{ $approval->id }}"
                            data-toggle="modal" data-target="#discountDetailsModal">View</button>
                    </div>

                </td>
            </tr>
        @endforeach
    </tbody>
</table>
