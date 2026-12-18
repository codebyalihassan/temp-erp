
    <div class="rfq-status-line">
    @if($queryStatusOrder == 1)
        <div class="rfq-status-stack">
            <div class="rfq-status rfq-status--blue">
                @if($addDie)
                    <a class="rfq-status__icon" href="{{ url("admin/$breadPrefix/dieline/$queryId/edit") }}" title="Dieline">
                        <i class="voyager-ticket"></i>
                    </a>
                @else
                    <span class="rfq-status__icon"><i class="voyager-ticket"></i></span>
                @endif
                <span class="rfq-status__label">Pending Dieline</span>
            </div>
            @if($viewPlans && in_array($query->processing, [1, 2, 3]))
                <a class="rfq-status {{ $isProcessingComplete ? 'rfq-status--green' : 'rfq-status--red' }}" target="_blank" href="{{ url('admin/query-plans/'.$queryId) }}">
                    <span class="rfq-status__icon"><i class="fa fa-tasks"></i></span>
                    <span class="rfq-status__label">{{ $queryProcessingStatus }}</span>
                </a>
                @if($approvePlanImages && $isProcessingComplete)
                    <a class="rfq-status rfq-status--purple"
                       data-toggle="modal"
                       data-target="#viewQueryImagesModal"
                       data-approve-url="{{ url("admin/query-plans/$queryId/approve") }}"
                       onclick="viewQueryImages(this)"
                       data-url="{{ url("admin/$breadPrefix/$queryId/view-images") }}">
                        <span class="rfq-status__icon"><i class="fa fa-image"></i></span>
                        <span class="rfq-status__label">Images</span>
                    </a>
                @endif
            @endif
            @if($query->weight_calculate == 0)
                @if($calculateWeight)
                    <a class="rfq-status rfq-status--amber" href="{{ url("admin/$breadPrefix/$queryId/calculate-weight") }}">
                        <span class="rfq-status__icon"><i class="fa fa-balance-scale"></i></span>
                        <span class="rfq-status__label">Pending For Weight</span>
                    </a>
                @else
                    <div class="rfq-status rfq-status--amber">
                        <span class="rfq-status__icon"><i class="fa fa-balance-scale"></i></span>
                        <span class="rfq-status__label">Pending For Weight</span>
                    </div>
                @endif
            @endif
        </div>
    @elseif($queryStatusOrder == 2)
        @php
            $managerOpensPricing = $calculatePrice && (@$tab_data == "pendingManager" || @$tab == "pending_manager");
        @endphp
        @if($managerOpensPricing)
        <div class="rfq-status rfq-status--amber rfq-status--split">
            <a class="rfq-status__icon rfq-status__calc-newtab"
               href="{{ url($pricingUrl) }}"
               target="_blank"
               rel="noopener noreferrer"
               title="Open pricing in new tab">
                <i class="fa fa-calculator"></i>
            </a>
            <a class="rfq-status__label rfq-status__rest" href="{{ url($pricingUrl) }}" title="Open pricing">
                Manager Approval
                @if(@$query->tags == 1)
                    <span class="rfq-status__tag">Reprint</span>
                @endif
            </a>
        </div>
        @else
        <div class="rfq-status rfq-status--amber">
            <span class="rfq-status__icon"><i class="fa fa-calculator"></i></span>
            <span class="rfq-status__label">
                Manager Approval
                @if(@$query->tags == 1)
                    <span class="rfq-status__tag">Reprint</span>
                @endif
            </span>
        </div>
        @endif
        {{--
        @if($calculatePrice && (@$tab_data == "pendingManager" || @$tab == "pending_manager"))
            <a class="rfq-mgr__quick" href="javascript:void(0);" onclick="openPricingModal('{{ url($pricingUrl) }}?iframe=1')">
                Quick View
            </a>
        @endif
        --}}
    @elseif($queryStatusOrder == 3)
        <div class="rfq-status rfq-status--amber">
            @if($calculatePrice)
                <a class="rfq-status__icon" href="{{ url($pricingUrl) }}" title="Open pricing">
                    <i class="fa fa-calculator"></i>
                </a>
            @else
                <span class="rfq-status__icon"><i class="fa fa-calculator"></i></span>
            @endif
            <span class="rfq-status__label">CEO Approval</span>
        </div>
    @elseif($queryStatusOrder == 4)
        <div class="rfq-status rfq-status--teal">
            @if($viewQuote)
                <a class="rfq-status__icon" href="{{ url("admin/$breadPrefix/$queryId/quote") }}" title="Quote">
                    <i class="voyager-tv"></i>
                </a>
            @else
                <span class="rfq-status__icon"><i class="voyager-tv"></i></span>
            @endif
            <span class="rfq-status__label">Quote Created</span>
        </div>
    @elseif($queryStatusOrder == 5)
        <div class="rfq-status rfq-status--green">
            @if($isAdmin || $isSale)
                <a class="rfq-status__icon" href="{{ url("admin/us-estimate-invoice?id=$queryId") }}" title="Estimate">
                    <i class="fas fa-list"></i>
                </a>
            @else
                <span class="rfq-status__icon"><i class="fas fa-list"></i></span>
            @endif
            @if(isset($pendingEstimateInvoiceMap) && isset($pendingEstimateInvoiceMap[$queryId]) && @$tab_data == "pendingEstimateApproval")
                <a class="rfq-status__icon rfq-status__icon--amber" href="{{ url('admin/us-estimate-invoice/shipping-calculate-view/'.$pendingEstimateInvoiceMap[$queryId].'?return_to_order=1') }}" title="Shipping">
                    <i class="fa fa-calculator"></i>
                </a>
            @endif
            <span class="rfq-status__label">Estimate</span>
        </div>
    @elseif($queryStatusOrder == 0)
        <div class="rfq-status rfq-status--created">
            <span class="rfq-status__icon"><i class="fas fa-check"></i></span>
            <span class="rfq-status__label">Created</span>
        </div>
    @elseif($queryStatusOrder == 6)
        <div class="rfq-status rfq-status--red">
            <span class="rfq-status__icon"><i class="voyager-x"></i></span>
            <span class="rfq-status__label">Cancel</span>
        </div>
    @endif

    @if(checkUserRoles("it_department") && $queryStatusOrder > 3 && $queryStatusOrder != 6)
    @php
        $sharePricingWhatsappUsers = sharePricingWhatsappUsers();
        $sharePricingAjaxUrl = url("admin/us-customer-order-latests/$queryId/get-pricing-info");
    @endphp
    <div class="share-pricing-dropdown-wrap share-pricing-ui share-pricing-ajax-wrap">
        <button type="button"
                class="sp-trigger-btn sp-trigger-btn--icon share-pricing-ajax-toggle-btn"
                aria-expanded="false"
                aria-haspopup="true"
                data-pricing-url="{{ $sharePricingAjaxUrl }}"
                title="Share all projects pricing on WhatsApp">
            <i class="fas fa-share-alt" aria-hidden="true"></i>
            <span class="sp-label">Share</span>
            <span class="caret sp-chevron" aria-hidden="true"></span>
        </button>
        <ul class="list-unstyled share-pricing-menu-panel sp-menu share-pricing-ajax-menu">
            @foreach($sharePricingWhatsappUsers as $u)
                @php
                    $parts = preg_split('/\s+/', trim($u['name'] ?? ''));
                    $initials = '';
                    foreach (array_slice($parts, 0, 2) as $w) {
                        if ($w !== '') {
                            $initials .= strtoupper(substr($w, 0, 1));
                        }
                    }
                    if ($initials === '' && ($parts[0] ?? '') !== '') {
                        $initials = strtoupper(substr($parts[0], 0, 2));
                    }
                    if ($initials === '') {
                        $initials = '?';
                    }
                @endphp
                <li>
                    <a href="#" class="share-pricing-ajax-user sp-contact" data-number="{{ $u['number'] }}">
                        <span class="sp-avatar {{ $loop->index % 2 === 1 ? 'sp-avatar--alt' : '' }}" aria-hidden="true">{{ $initials }}</span>
                        <span class="sp-name">{{ $u['name'] }}</span>
                        <span class="sp-send-hint">Send</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
</div>
