@php
    include(base_path('resources/views/vendor/voyager/us_customer_order_leatest/single-query-custom.php'));
    $jobTitle = implode(', ', $query->order_Detail->pluck($column)->filter()->toArray());
    $statusTones = [
        1 => 'die',
        2 => 'manager',
        3 => 'ceo',
        4 => 'quote',
        5 => 'estimate',
        6 => 'cancel',
    ];
    $queryStatusOrder = (int) $queryStatusOrder;
    $statusTone = $statusTones[$queryStatusOrder] ?? 'created';
    if (!empty($isMobileApp)) {
        $pricingUrl = url('us-customer-order-latests-mobile/calculate-price/' . $queryId);
    } else {
        $pricingUrl = url($pricingUrl);
    }
    $salesName = 'Unassigned';
    $salesInitials = '—';
    $salesColor = '#94a3b8';
    try {
        if ($query->sale_represent) {
            $profile = $query->sale_represent->profile_color_and_icon;
            $salesName = $profile['complete_name'] ?? ($query->sale_represent->name ?? 'Unassigned');
            $salesInitials = $profile['name'] ?? '—';
            $salesColor = $profile['color'] ?? '#94a3b8';
        }
    } catch (\Throwable $e) {
        $salesName = optional($query->sale_represent)->name ?: 'Unassigned';
    }
    $customerName = optional($query->customer)->company_name ?: '—';
    $categoryName = $fileType ? data_get($fileType, 'name') : null;
    $categoryColor = $fileType ? (data_get($fileType, 'color') ?: '#0f766e') : '#0f766e';

    $statusLabels = [
        -3 => 'Created',
        0 => 'Created',
        1 => 'Dieline',
        2 => 'Manager',
        3 => 'CEO',
        4 => 'Quote',
        5 => 'Estimate',
        6 => 'Cancel',
    ];
    $statusLabel = $statusLabels[$queryStatusOrder] ?? 'Status';
    $statusPillClass = [
        1 => 'rfq-status-pill--die',
        2 => 'rfq-status-pill--warn',
        3 => 'rfq-status-pill--warn',
        4 => 'rfq-status-pill--quote',
        5 => 'rfq-status-pill--ok',
        6 => 'rfq-status-pill--cancel',
        0 => 'rfq-status-pill--ok',
        -3 => 'rfq-status-pill--ok',
    ][$queryStatusOrder] ?? '';
@endphp
<tr id="myTable"
    data-type="{{ $query->is_commercial ? '/commercial' : '' }}"
    class="rfq-row {{ $query->is_commercial ? 'is-commercial' : '' }}">
    <td>
        <article class="rfq-card rfq-card--{{ $statusTone }} {{ $query->is_commercial ? 'rfq-card--commercial' : '' }}">
            <div class="rfq-card__main">
                <div class="rfq-avatar" style="background-color: {{ $salesColor }};" title="{{ $salesName }}">
                    {{ $salesInitials }}
                </div>
                <div class="rfq-card__content">
                    <div class="rfq-card__row1">
                        <div class="rfq-card__identity">
                            <span class="rfq-person-name">{{ $salesName }}</span>
                            <span class="rfq-query-mini">{{ @$query->order_ref }}</span>
                        </div>
                        <div class="rfq-card__status">
                            @if(!empty($calculatePrice) && in_array($queryStatusOrder, [2, 3], true))
                                <a href="{{ $pricingUrl }}" class="rfq-calc-btn rfq-open-calc" title="Calculate Price" aria-label="Calculate Price">
                                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="4" y="2" width="16" height="20" rx="2"></rect>
                                        <line x1="8" y1="6" x2="16" y2="6"></line>
                                        <line x1="8" y1="10" x2="10" y2="10"></line>
                                        <line x1="14" y1="10" x2="16" y2="10"></line>
                                        <line x1="8" y1="14" x2="10" y2="14"></line>
                                        <line x1="14" y1="14" x2="16" y2="14"></line>
                                        <line x1="8" y1="18" x2="10" y2="18"></line>
                                        <line x1="14" y1="18" x2="16" y2="18"></line>
                                    </svg>
                                </a>
                            @endif
                            <span class="rfq-status-pill {{ $statusPillClass }}"><strong>{{ $statusLabel }}</strong></span>
                        </div>
                    </div>
                    <div class="rfq-card__meta">
                        <span class="rfq-card__customer"><span class="rfq-k">CN</span> {{ $customerName }}</span>
                    </div>
                    <div class="rfq-card__job"><span class="rfq-k">JB</span> {{ $jobTitle ?: '—' }}</div>
                    @if($categoryName)
                        <div class="rfq-card__category-wrap">
                            <span class="rfq-card__category" style="color: {{ $categoryColor }}; border-color: {{ $categoryColor }};">{{ $categoryName }}</span>
                        </div>
                    @endif
                </div>
            </div>
            <footer class="rfq-card__footer">
                <div class="rfq-card__status-change">
                    @if(checkUserRoles('admin', 'supervisor', 'sales'))
                        @include('vendor.voyager.us_customer_order_latests_mobile.change-status-options')
                    @else
                        @include('vendor.voyager.us_customer_order_leatest.change-status-options')
                    @endif
                </div>
                <div class="rfq-card__actions">
                    <div class="dropdown rfq-actions-dd">
                        <button class="btn btn-primary dropdown-toggle rfq-actions-btn" type="button" data-toggle="dropdown">
                            Actions <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-right rfq-actions-menu">
                            @if(!empty($viewQuote) && $queryStatusOrder > 3)
                                <li><a href="{{ url("admin/$breadPrefix/$queryId/quote") }}">View Quote</a></li>
                            @endif
                            @if(!empty($calculatePrice) && in_array($queryStatusOrder, [2, 3]))
                                <li><a href="{{ $pricingUrl }}" class="rfq-open-calc">Calculate Price</a></li>
                            @endif
                            @if(!empty($viewPlans) && !empty($havePlans))
                                <li><a target="_blank" href="{{ url("admin/query-plans/$queryId") }}">View Plans</a></li>
                            @endif
                        </ul>
                    </div>
                </div>
            </footer>
        </article>
    </td>
</tr>
