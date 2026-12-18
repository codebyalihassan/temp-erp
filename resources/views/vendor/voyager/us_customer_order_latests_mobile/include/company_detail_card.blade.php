@php
    $companyDisplayName = '';
    foreach ($customers as $customer) {
        if (@$order_taking->customer_id == $customer->id) {
            $companyDisplayName = $customer->company_name;
            break;
        }
    }
    $saleRepDisplayName = '';
    foreach ($sale_represents as $sale_represent) {
        if (@$order_taking->sale_representative_id == $sale_represent->id) {
            $saleRepDisplayName = $sale_represent->name;
            break;
        }
    }
    $jobDateDisplay = @$order_taking->job_date
        ? date('m/d/Y', strtotime($order_taking->job_date))
        : '';
@endphp

{{-- Mobile-only company detail layout --}}
<div class="row company-detail-meta" style="display:flex;align-items:flex-start;margin:0;">
    <div class="col-md-4 col-xs-4 col-sm-4">
        <label>Company Name</label>
        <p class="company-detail-plain-text" style="margin:0;font-weight:400;color:#000;">
            {{ $companyDisplayName ?: 'N/A' }}
        </p>
        <select class="form-control customer_id" required name="customer_id" style="display:none !important;">
            @foreach ($customers as $customer)
                @if (@$order_taking->customer_id == $customer->id)
                    <option value="{{ $customer->id }}" selected>{{ $customer->company_name }}</option>
                @endif
            @endforeach
        </select>
    </div>
    <div class="col-md-3 col-xs-3 col-sm-3">
        <label>Sale Representive</label>
        <p class="company-detail-plain-text" style="margin:0;font-weight:400;color:#000;">
            {{ $saleRepDisplayName ?: 'N/A' }}
        </p>
        <select class="form-control" name="sale_representative_id" style="display:none !important;">
            @foreach ($sale_represents as $sale_represent)
                @if (@$order_taking->sale_representative_id == $sale_represent->id || checkUserRoles('admin'))
                    <option @if (@$order_taking->sale_representative_id == $sale_represent->id) selected @endif
                        value="{{ $sale_represent->id }}">{{ $sale_represent->name }}</option>
                @endif
            @endforeach
        </select>
    </div>
    <div class="col-md-2 col-xs-2 col-sm-2" style="display:none !important;">
        <label>Date</label>
        <p class="company-detail-plain-text" style="margin:0;font-weight:400;color:#000;">
            {{ $jobDateDisplay }}
        </p>
        <input type="hidden" name="job_date" value="{{ @$order_taking->job_date }}">
    </div>
    <div class="col-md-3 col-xs-3 col-sm-3" style="display: none">
        <label>Splitable</label>
        <select class="form-control select2" required name="split"
            style="background-color: #F7F7F9 !important">
            <option value="1" @if (@$order_taking->split == 1) selected @endif>Splitable</option>
            <option value="0" @if (@$order_taking->split == 0) selected @endif>Not Splitable</option>
        </select>
    </div>
</div>

@if (Auth()->user()->hasRole('admin') || checkUserRoles('admin'))
    <div class="row company-detail-actions"
        style="display:flex;align-items:flex-start;gap:12px;margin:8px 0 0;flex-wrap:nowrap;">
        @if (Auth()->user()->hasRole('admin'))
            @php
                $query = $order_taking;
            @endphp
            <div class="col-md-6 col-xs-6 col-sm-6 company-detail-action-item"
                style="flex:1;min-width:0;padding-left:0;padding-right:0;">
                <label>Change Status</label>
                <select class="form-control changestatus" name="changestatus"
                    style="width: 100%; color: #000; background-color: #f8f9fa; border-color: #ced4da;">
                    <option value="">Please Select</option>
                    @if (checkUserRoles('admin', 'supervisor', 'sales'))
                        @if ($query->status_order != 6)
                            @if (checkUserRoles('admin', 'supervisor'))
                                @if ($query->status_order > 0)
                                    <option data-id="{{ $query->id }}" value="0"
                                        style="color: #000; background-color: #fff;">Return to Rep
                                    </option>
                                @endif
                                @if ($query->status_order > 1)
                                    <option data-id="{{ $query->id }}" value="1"
                                        style="color: #000; background-color: #fff;">Return to Dieline
                                    </option>
                                @endif
                            @endif
                            @if (checkUserRoles('admin', 'supervisor') || $query->status_order == 0)
                                <option data-id="{{ $query->id }}" value="6"
                                    style="color: #000; background-color: #fff;">Cancel
                                </option>
                            @endif
                            @if ($query->status_order == 2)
                                @if (auth()->user()->id == 17 || auth()->user()->id == 54)
                                    <option data-id="{{ $query->id }}" value="3"
                                        style="color: #000; background-color: #fff;">Send to Pending Supervisor
                                    </option>
                                @endif
                            @endif
                            @if ($query->status_order > 2)
                                <option data-id="{{ $query->id }}" value="2"
                                    style="color: #000; background-color: #fff;">Request Price Revision
                                </option>
                                <option data-id="{{ $query->id }}" value="2" data-reload="1"
                                    style="color: #000; background-color: #fff;">Request Price Revision & Reload
                                </option>
                            @endif
                        @else
                            @if (checkUserRoles('admin'))
                                <option data-id="{{ $query->id }}" value="0"
                                    style="color: #000; background-color: #fff;">Return to Rep
                                </option>
                                <option data-id="{{ $query->id }}" value="1"
                                    style="color: #000; background-color: #fff;">Return to Dieline
                                </option>
                            @endif
                        @endif
                    @endif
                </select>
            </div>
            @if (strpos(request()->url(), 'calculate_price'))
                @if (checkUserRoles('it_department'))
                    @php $deleteProject = json_decode($order_taking->delete_details()); @endphp
                    @if (count($deleteProject) > 0)
                        <div class="col-md-3 col-xs-3 col-sm-3" style="flex:0 0 auto;">
                            <a id="showButton" style="margin-left: 0;" class="btn btn-primary btn-sm">
                                <span class="voyager-eye"></span>Show Delete Project
                            </a>
                        </div>
                    @endif
                @endif
            @endif
        @endif

        @if (checkUserRoles('admin') && in_array((int) @$order_taking->status_order, [2, 3], true))
            @php
                $supervisorLinkableQuotes = @$supervisorLinkableQuotes ?? \App\Models\UsCustomerOrderLastest::query()
                    ->where('customer_id', @$order_taking->customer_id)
                    ->whereIn('status_order', [2, 3])
                    ->where('id', '!=', @$order_taking->id)
                    ->orderByDesc('id')
                    ->get(['id', 'ref_order_id', 'job_date', 'linked_supervisor_quote_id']);
                if (!@$order_taking->relationLoaded('linkedSupervisorQuote') && @$order_taking->linked_supervisor_quote_id) {
                    $order_taking->load('linkedSupervisorQuote');
                }
            @endphp
            <div class="col-md-6 col-xs-6 col-sm-6 company-detail-action-item"
                style="flex:1;min-width:0;padding-left:0;padding-right:0;">
                <label>Link Quote</label>
                <select class="form-control linked-supervisor-quote-select"
                    id="linked_supervisor_quote_id_{{ @$order_taking->id }}"
                    data-quote-id="{{ @$order_taking->id }}"
                    data-previous-value="{{ @$order_taking->linked_supervisor_quote_id }}">
                    <option value="">Please Select</option>
                    @if (@$supervisorLinkableQuotes)
                        @foreach ($supervisorLinkableQuotes as $linkableQuote)
                            <option @if ((int) @$order_taking->linked_supervisor_quote_id === (int) $linkableQuote->id) selected @endif
                                value="{{ $linkableQuote->id }}">
                                {{ $linkableQuote->order_ref }}
                                @if ($linkableQuote->linked_supervisor_quote_id && (int) $linkableQuote->linked_supervisor_quote_id !== (int) @$order_taking->id)
                                    (linked to another quote)
                                @endif
                            </option>
                        @endforeach
                    @endif
                </select>
                <small class="linked-supervisor-quote-status text-muted"
                    id="linked_supervisor_quote_status_{{ @$order_taking->id }}">
                    @if (@$order_taking->linkedSupervisorQuote)
                        Currently linked with
                        <a target="_blank"
                            href="{{ url('admin/us-customer-order-latests/' . $order_taking->linkedSupervisorQuote->id) }}">
                            {{ $order_taking->linkedSupervisorQuote->order_ref }}
                        </a>
                    @else
                        Select a quote to link instantly (AJAX)
                    @endif
                </small>
            </div>
        @elseif (checkUserRoles('admin') && @$order_taking->linked_supervisor_quote_id)
            @php
                if (!@$order_taking->relationLoaded('linkedSupervisorQuote')) {
                    $order_taking->load('linkedSupervisorQuote');
                }
            @endphp
            <div class="col-md-6 col-xs-6 col-sm-6 company-detail-action-item"
                style="flex:1;min-width:0;padding-left:0;padding-right:0;">
                <label>Linked Quote</label>
                <p style="font-weight: bold; margin-top: 8px;">
                    <a target="_blank"
                        href="{{ url('admin/us-customer-order-latests/' . @$order_taking->linkedSupervisorQuote->id) }}">
                        {{ @$order_taking->linkedSupervisorQuote->order_ref }}
                    </a>
                </p>
            </div>
        @endif
    </div>
@endif

@php
    $allTags = @$order_taking->additional_tags ? json_decode(@$order_taking->additional_tags) ?? [] : [];
@endphp
@if (count($allTags) > 0)
    <div class="row company-detail-tags" style="margin-top: 8px;margin-bottom:0;">
        <div class="col-md-1 col-xs-1 col-sm-1">
            <label>Tags</label>
        </div>
        <div class="col-md-11 col-xs-11 col-sm-11">
            <div style="display:flex;gap:5px;flex-wrap:wrap;">
                @foreach (additionalTagsQuery('all_tags_with_colors') as $tag => $color)
                    @if (in_array($tag, $allTags))
                        <span class="badge query-tag-style"
                            style="background-color:{{ $color }};">{{ $tag }}</span>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
@endif
