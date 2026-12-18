{{-- Mobile app status badge only (no Quick View / Share) --}}
@if($queryStatusOrder == 1)
    <a @if($addDie) href='{{ url("admin/$breadPrefix/dieline/$queryId/edit") }}' @endif
       class="rfq-status-icon" style="text-decoration: none;color: white;background: #2563eb;">
        <i class="voyager-ticket"></i>
    </a>
    <span class="rfq-status-pill rfq-status-pill--die">
        <strong>Dieline</strong>
    </span>
    @if($viewPlans && in_array($query->processing, [1, 2, 3]))
        <a target="_blank" href="{{ url('admin/query-plans/' . $queryId) }}">
            <span class="rfq-status-pill" style="color: @if($isProcessingComplete) #059669 @else #dc2626 @endif; border-color: currentColor; background: #fff;">
                <strong>{{ $queryProcessingStatus }}</strong>
            </span>
        </a>
    @endif
    @if($query->weight_calculate == 0)
        <a style="text-decoration: none"
           @if($calculateWeight) href="{{ url("admin/$breadPrefix/$queryId/calculate-weight") }}" @endif>
            <span class="rfq-status-pill rfq-status-pill--warn">
                <strong>Weight</strong>
            </span>
        </a>
    @endif
@elseif($queryStatusOrder == 2)
    <div class="pricing-button">
        @if($calculatePrice && (@$tab_data == 'pendingManager' || @$tab == 'pending_manager'))
            <a href='{{ url($pricingUrl) }}'
               class="rfq-status-icon" style="text-decoration: none;color: white;background: #f59e0b;">
                <i class="fa fa-calculator"></i>
            </a>
        @endif
        <span class="rfq-status-pill rfq-status-pill--warn">
            <strong>Manager{{ @$query->tags == 1 ? ' · R' : '' }}</strong>
        </span>
    </div>
@elseif($queryStatusOrder == 3)
    @if($calculatePrice)
        <a href='{{ url($pricingUrl) }}'
           class="rfq-status-icon" style="text-decoration: none;color: white;background: #f59e0b;">
            <i class="fa fa-calculator"></i>
        </a>
    @endif
    <span class="rfq-status-pill rfq-status-pill--warn"><strong>CEO</strong></span>
@elseif($queryStatusOrder == 4)
    @if($viewQuote)
        <a href='{{ url("admin/$breadPrefix/$queryId/quote") }}'
           class="rfq-status-icon" style="text-decoration: none;color: white;background: #0891b2;">
            <i class="voyager-tv"></i>
        </a>
    @endif
    <span class="rfq-status-pill rfq-status-pill--quote"><strong>Quote</strong></span>
@elseif($queryStatusOrder == 5)
    @if($isAdmin || $isSale)
        <a href='{{ url("admin/us-estimate-invoice?id=$queryId") }}'
           class="rfq-status-icon" style="text-decoration: none;color: white;background: #059669;">
            <i class="fas fa-list"></i>
        </a>
    @endif
    @if(isset($pendingEstimateInvoiceMap) && isset($pendingEstimateInvoiceMap[$queryId]) && @$tab_data == 'pendingEstimateApproval')
        <a href='{{ url('admin/us-estimate-invoice/shipping-calculate-view/' . $pendingEstimateInvoiceMap[$queryId] . '?return_to_order=1') }}'
           class="rfq-status-icon" style="text-decoration: none;color: white;background: #f59e0b;margin-left: 2px;">
            <i class="fa fa-calculator"></i>
        </a>
    @endif
    <span class="rfq-status-pill rfq-status-pill--ok"><strong>Estimate</strong></span>
@elseif($queryStatusOrder == 0)
    <a class="rfq-status-icon" style="text-decoration: none;color: white;background: #059669;">
        <i class="fas fa-check"></i>
    </a>
    <span class="rfq-status-pill rfq-status-pill--ok"><strong>Created</strong></span>
@elseif($queryStatusOrder == 6)
    <a class="rfq-status-icon" style="text-decoration: none;color: white;background: #dc2626;">
        <i class="voyager-x"></i>
    </a>
    <span class="rfq-status-pill rfq-status-pill--cancel"><strong>Cancel</strong></span>
@elseif($queryStatusOrder == -3)
    <span class="rfq-status-pill rfq-status-pill--ok"><strong>Created</strong></span>
@else
    <span class="rfq-status-pill"><strong>{{ $statusNames[$queryStatusOrder] ?? 'Status' }}</strong></span>
@endif
