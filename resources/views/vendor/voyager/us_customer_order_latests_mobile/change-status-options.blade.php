@php
    $statusQueryId = $queryId ?? $query->id;
    $statusOrder = (int) ($queryStatusOrder ?? $query->status_order);
@endphp
<div class="rfq-status-picker">
    <button type="button" class="rfq-status-picker__btn" aria-haspopup="listbox" aria-expanded="false">
        <span class="rfq-status-picker__label">Please Select</span>
        <span class="rfq-status-picker__caret" aria-hidden="true"></span>
    </button>
    <ul class="rfq-status-picker__menu" role="listbox" hidden>
        <li role="option" class="is-selected" data-value="" aria-selected="true">Please Select</li>
        @if(checkUserRoles('admin', 'supervisor', 'sales'))
            @if($statusOrder != 6)
                @if(checkUserRoles('admin', 'supervisor'))
                    @if($statusOrder > 0)
                        <li role="option" data-value="0" data-id="{{ $statusQueryId }}"
                            @if(!empty($isSale)) data-request="1" @endif>
                            Return to Rep
                        </li>
                        <li role="option" data-value="70" data-id="{{ $statusQueryId }}"
                            @if(!empty($isSale)) data-request="1" @endif>
                            Return to Rep & Cad Reverse
                        </li>
                    @endif
                    @if($statusOrder > 1)
                        <li role="option" data-value="1" data-id="{{ $statusQueryId }}">
                            Return to Dieline
                        </li>
                    @endif
                @endif
                @if(checkUserRoles('admin', 'supervisor') || $statusOrder == 0)
                    <li role="option" data-value="6" data-id="{{ $statusQueryId }}"
                        @if(!empty($isSale)) data-request="1" @endif>
                        Cancel
                    </li>
                @endif
                @if($statusOrder == 2 && (auth()->id() == 17 || auth()->id() == 54 || checkUserRoles('it_department')))
                    <li role="option" data-value="3" data-id="{{ $statusQueryId }}">
                        Send to Pending Supervisor
                    </li>
                @endif
                @if($statusOrder > 2)
                    <li role="option" data-value="2" data-id="{{ $statusQueryId }}" data-ask-comments="1">
                        Request Price Revision
                    </li>
                    <li role="option" data-value="2" data-id="{{ $statusQueryId }}" data-reload="1" data-ask-comments="1">
                        Request Price Revision & Reload
                    </li>
                @endif
            @else
                @if(checkUserRoles('admin'))
                    <li role="option" data-value="0" data-id="{{ $statusQueryId }}">Return to Rep</li>
                    <li role="option" data-value="1" data-id="{{ $statusQueryId }}">Return to Dieline</li>
                @endif
            @endif
        @endif
    </ul>
    <select class="form-control @if(!empty($isCommercial)) commercial-order @endif changestatus"
            name="changestatus"
            aria-label="Change status"
            tabindex="-1"
            aria-hidden="true">
        <option value="">Please Select</option>
        @if(checkUserRoles('admin', 'supervisor', 'sales'))
            @if($statusOrder != 6)
                @if(checkUserRoles('admin', 'supervisor'))
                    @if($statusOrder > 0)
                        <option data-id="{{ $statusQueryId }}" value="0"
                                @if(!empty($isSale)) data-request="1" @endif>
                            Return to Rep
                        </option>
                        <option data-id="{{ $statusQueryId }}" value="70"
                                @if(!empty($isSale)) data-request="1" @endif>
                            Return to Rep & Cad Reverse
                        </option>
                    @endif
                    @if($statusOrder > 1)
                        <option data-id="{{ $statusQueryId }}" value="1">
                            Return to Dieline
                        </option>
                    @endif
                @endif
                @if(checkUserRoles('admin', 'supervisor') || $statusOrder == 0)
                    <option data-id="{{ $statusQueryId }}" value="6"
                            @if(!empty($isSale)) data-request="1" @endif>
                        Cancel
                    </option>
                @endif
                @if($statusOrder == 2 && (auth()->id() == 17 || auth()->id() == 54 || checkUserRoles('it_department')))
                    <option data-id="{{ $statusQueryId }}" value="3">
                        Send to Pending Supervisor
                    </option>
                @endif
                @if($statusOrder > 2)
                    <option data-id="{{ $statusQueryId }}" value="2" data-ask-comments="1">
                        Request Price Revision
                    </option>
                    <option data-id="{{ $statusQueryId }}" value="2" data-reload="1" data-ask-comments="1">
                        Request Price Revision & Reload
                    </option>
                @endif
            @else
                @if(checkUserRoles('admin'))
                    <option data-id="{{ $statusQueryId }}" value="0">Return to Rep</option>
                    <option data-id="{{ $statusQueryId }}" value="1">Return to Dieline</option>
                @endif
            @endif
        @endif
    </select>
</div>
