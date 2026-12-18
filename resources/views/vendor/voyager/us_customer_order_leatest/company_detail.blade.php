<style>
    body {
        color: black !important;
    }

    .heading {
        font: normal normal normal 18px/23px IBM Plex Sans;
        padding-left: 20px;
        color: #000000;
        border-color: black !important;
        border-right: 1px solid black !important;

    }

    .body {
        font: normal normal normal 18px/23px IBM Plex Sans;
        color: #787878;
        padding-left: 20px;
        border-color: black !important;
        border-right: 1px solid black !important;
    }

    .company-detail-panel {
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 14px 16px 12px;
        margin: 8px 0 16px;
        background: transparent;
    }

    .company-detail-toolbar {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        margin-bottom: 10px;
    }

    .company-detail-suggest {
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .company-detail-suggest h5 {
        margin: 0;
        font-size: 15px;
        font-weight: 650;
        color: #0f172a;
    }

    .company-detail-fields {
        display: flex;
        flex-wrap: wrap;
        gap: 12px 14px;
        align-items: flex-start;
    }

    .company-detail-field {
        flex: 1 1 180px;
        min-width: 160px;
    }

    .company-detail-field.company-detail-field--company {
        flex: 1.4 1 240px;
    }

    .company-detail-field.company-detail-field--date {
        flex: 0 1 170px;
    }

    .company-detail-field.company-detail-field--status,
    .company-detail-field.company-detail-field--link {
        flex: 1 1 190px;
    }

    .company-detail-label-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 6px;
        min-height: 24px;
    }

    .company-detail-panel label {
        margin: 0 0 6px;
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: 0.01em;
    }

    .company-detail-label-row label {
        margin: 0;
    }

    .company-detail-panel .form-control,
    .company-detail-panel select.form-control,
    .company-detail-panel input.form-control {
        height: 38px;
        font-size: 15px !important;
        color: #0f172a !important;
        border: 1px solid #94a3b8 !important;
        border-radius: 8px !important;
        box-shadow: none !important;
    }

    .company-detail-panel .select2-container .select2-selection--single {
        height: 38px !important;
        border: 1px solid #94a3b8 !important;
        border-radius: 8px !important;
        background: transparent !important;
    }

    .company-detail-panel .select2-container .select2-selection--single .select2-selection__rendered {
        line-height: 36px !important;
        font-size: 15px !important;
        color: #0f172a !important;
        padding-left: 10px !important;
    }

    .company-detail-panel .select2-container .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
    }

    .company-detail-conversations {
        background: #0f766e !important;
        border-color: #0f766e !important;
        color: #fff !important;
        padding: 3px 10px !important;
        font-size: 12px !important;
        font-weight: 650 !important;
        border-radius: 999px !important;
        line-height: 1.2 !important;
    }

    .company-detail-id {
        font-size: 12px;
        color: #64748b;
        font-weight: 600;
    }

    .company-detail-panel .changestatus {
        width: 100% !important;
    }

    .company-detail-panel .linked-supervisor-quote-status {
        display: block;
        margin-top: 4px;
        font-size: 12px;
        line-height: 1.3;
    }

    .company-detail-tags {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #cbd5e1;
    }

    .company-detail-tags > label {
        margin: 0;
        min-width: 44px;
    }

    .company-detail-tags-list {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        align-items: center;
    }

    .company-detail-tags .query-tag-style {
        font-size: 13px;
        padding: 5px 10px;
        border-radius: 999px;
        font-weight: 600;
    }
</style>




@if (@$enable == 1)
    @if (@$pricesplit == 1)
        @if (!empty($isMobileCalculator))
            @include('vendor.voyager.us_customer_order_latests_mobile.include.company_detail_card')
        @else
        <div class="company-detail-panel">
            @if (checkUserRoles('it_department'))
                <div class="company-detail-toolbar">
                    <div class="company-detail-suggest">
                        <h5>Suggest Prices</h5>
                        <label class="switch">
                            <input data-name="" type="checkbox" onchange="handleAdminSettingChange22(this)"
                                <?php echo isset($_GET['suggest']) && $_GET['suggest'] == '1' ? 'checked' : ''; ?>>
                            <span class="slider round"></span>
                        </label>
                    </div>
                </div>
            @endif

        <div class="company-detail-fields">
            {{-- @dd($order_taking->customer_id); --}}

            <div class="company-detail-field company-detail-field--company">
                <div class="company-detail-label-row">
                    <label style="cursor: pointer;" class="open-customer-summary"
                        data-customer_id="{{$order_taking->customer_id}}"
                        data-customer_name="{{ optional($order_taking->customer)->company_name }}">Company Name</label>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        @if(checkUserRoles('developer')) <span class="company-detail-id">{{$order_taking->customer_id}}</span> @endif
                        @php
                            $customerZohoId = preg_replace('/\D+/', '', (string) (optional($order_taking->customer)->zoho_ref_id ?? ''));
                        @endphp
                        @if (checkUserRoles('developer', 'it_department') && $customerZohoId !== '')
                            <button type="button"
                                class="btn btn-sm open-customer-history company-detail-conversations"
                                data-customer_zoho_id="{{ $customerZohoId }}"
                                data-customer_name="{{ optional($order_taking->customer)->company_name }}"
                                data-quote-id="{{ $order_taking->id }}"
                                title="Customer conversations / history">
                                <i class="voyager-chat"></i> Conversations
                            </button>
                        @endif
                    </div>
                </div>
                <select class="form-control select2 customer_id" required name="customer_id"
                    @if ($enable == 1) @else disabled @endif>
                    {{--                    <option readonly value="">Select One</option> --}}

                    @foreach ($customers as $customer)
                        @if (@$order_taking->customer_id == $customer->id)
                            <option value="{{ $customer->id }}">{{ $customer->company_name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="company-detail-field">
                <label>Sale Representative</label>
                <select class="form-control select2" name="sale_representative_id"
                    @if ($enable == 1) @else disabled @endif>
                    {{--                    <option readonly value="">Select One</option> --}}
                    @foreach ($sale_represents as $sale_represent)
                        @if (@$order_taking->sale_representative_id == $sale_represent->id || checkUserRoles('admin'))
                            <option @if (@$order_taking->sale_representative_id == $sale_represent->id) selected @endif value="{{ $sale_represent->id }}">
                                {{ $sale_represent->name }}</option>
                        @endif
                    @endforeach
                </select>

            </div>
            <div class="company-detail-field company-detail-field--date">
                <label>Date</label>
                <input type="date" value="{{ @$order_taking->job_date }}" name="job_date"
                    @if ($enable == 1) @else disabled @endif class="form-control">
            </div>
            <div class="company-detail-field" style="display: none">
                <label>Splitable</label>
                <select class="form-control select2" required name="split">
                    <option value="1" @if (@$order_taking->split == 1) selected @endif>Splitable</option>
                    <option value="0" @if (@$order_taking->split == 0) selected @endif>Not Splitable</option>
                </select>
            </div>
            @if (Auth()->user()->hasRole('admin'))
                @php
                    $query = $order_taking;
                @endphp
                <div class="company-detail-field company-detail-field--status">
                    <label>Change Status</label>
                    <select class="form-control changestatus" name="changestatus">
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
                                            style="color: #000; background-color: #fff;">Send to CEO Approval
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
                            <div class="company-detail-field">
                                <label>&nbsp;</label>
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
                <div class="company-detail-field company-detail-field--link">
                    <label>Link Quote</label>
                    <select class="form-control select2 linked-supervisor-quote-select"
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
                <div class="company-detail-field company-detail-field--link">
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

        @php
            $allTags = @$order_taking->additional_tags ? json_decode(@$order_taking->additional_tags) ?? [] : [];
            $leadSource = @$order_taking->leadSource;
        @endphp
        @if (count($allTags) > 0 || $leadSource)
            <div class="company-detail-tags">
                <label>Tags</label>
                <div class="company-detail-tags-list">
                    @foreach (additionalTagsQuery('all_tags_with_colors') as $tag => $color)
                        @if (in_array($tag, $allTags))
                            <span class="badge query-tag-style"
                                style="background-color:{{ $color }};">{{ $tag }}</span>
                        @endif
                    @endforeach
                    @if ($leadSource)
                        @php
                            $leadSourceColor = trim((string) ($leadSource->colour_code ?? ''));
                            if ($leadSourceColor !== '' && $leadSourceColor[0] !== '#') {
                                $leadSourceColor = '#' . $leadSourceColor;
                            }
                            if ($leadSourceColor === '') {
                                $leadSourceColor = '#64748b';
                            }
                            $leadSourceName = $leadSource->display_value
                                ?: ($leadSource->actual_value ?: $order_taking->lead_source);
                        @endphp
                        <span class="badge query-tag-style"
                            style="background-color:{{ $leadSourceColor }};">{{ $leadSourceName }}</span>
                    @endif
                </div>
            </div>
        @endif
        </div>
        @endif
    @else
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem;">
            <div class="form-group">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                    <label style="margin:0;">Company Name</label>
                    @php
                        $__customer = getCustomerFromOrderTaking($order_taking);
                        $customerZohoIdAlt = preg_replace('/\D+/', '', (string) (optional($__customer)->zoho_ref_id ?? ''));
                    @endphp
                    @if ($customerZohoIdAlt !== '' && checkUserRoles('developer', 'it_department'))
                        <button type="button"
                            class="btn btn-sm open-customer-history"
                            data-customer_zoho_id="{{ $customerZohoIdAlt }}"
                            data-customer_name="{{ optional($__customer)->company_name }}"
                            data-quote-id="{{ $order_taking->id }}"
                            title="Customer conversations / history"
                            style="background:#0f766e;border-color:#0f766e;color:#fff;padding:2px 8px;font-size:11px;font-weight:600;">
                            <i class="voyager-chat"></i> Conversations
                        </button>
                    @endif
                </div>
                <select class="form-control select2 customer_id" name="customer_id"
                    @if ($enable == 1) @else disabled @endif
                    style="background-color: #F7F7F9 !important">
                    {{--                    <option readonly value="">Select One</option> --}}
                    @foreach ($customers as $customer)
                        @if (@$order_taking->customer_id == $customer->id)
                            <option value="{{ $customer->id }}">{{ $customer->company_name }}
                                ({{ $customer->address }}
                                , {{ $customer->street }}, {{ $customer->city }}, {{ $customer->state }}
                                , {{ $customer->zipcode }})
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Sale Representative</label>
                <select class="form-control select2" name="sale_representative_id"
                    @if ($enable == 1) @else disabled @endif>
                    {{--                    <option readonly value="">Select One</option> --}}
                    @foreach ($sale_represents as $sale_represent)
                        @if (@$order_taking->sale_representative_id == $sale_represent->id || checkUserRoles('admin'))
                            <option @if (@$order_taking->sale_representative_id == $sale_represent->id) selected @endif
                                value="{{ $sale_represent->id }}">{{ $sale_represent->name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Date</label>
                <input type="date" value="{{ @$order_taking->job_date }}" name="job_date"
                    @if ($enable == 1) @else disabled @endif class="form-control">
            </div>
            <div class="form-group">
                <label>Query Project Name</label>
                <input type="text" class="form-control" id="query_project_name" name="query_project_name"
                    value="{{ @$order_taking->query_project_name }}" required>
            </div>
            <div class="form-group">
                <label>Tags</label>
                <select class="form-control " name="tags" id="tags"
                    @if ($enable == 1) @else disabled @endif>
                    @if (!checkUserRoles('admin') && @$order_taking->tags == 1)
                        readonly
                    @endif
                    <option value="">Please Select</option>
                    @foreach (queryTags() as $tag)
                        <option @if (@$order_taking->tags == $tag->id) selected @endif value="{{ $tag->id }}">
                            {{ $tag->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <div class="invoice-wrapper" @if (@$order_taking->ref_invoice != null) @else style="display: none" @endif>
                    <label>Invoices</label>
                    <select class="form-control select2 invoice-box" name="ref_invoice"
                        @if ($enable == 1) @else disabled @endif>
                        @if (!checkUserRoles('admin') && @$order_taking->tags == 1)
                            readonly
                        @endif
                        >
                        <option value="">Please Select</option>
                        @foreach (getCustomerInvoices(@$order_taking->customer_id) as $invoice)
                            <option @if (@$order_taking->ref_invoice == $invoice->id) selected @endif value="{{ $invoice->id }}">
                                {{ $invoice->inv_ref }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Quote Reference</label>
                <select class="form-control select2 " name="quote_ref_id">
                    <option value="">Please Select</option>
                    @if (@$quotesCreated)
                        @foreach ($quotesCreated as $quote)
                            <option @if ($order_taking->quote_ref_id == $quote->id) selected @endif value="{{ $quote->id }}">
                                {{ $quote->order_ref }}</option>
                        @endforeach
                    @endif
                </select>
            </div>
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
                <div class="form-group">
                    <label>Link Quote</label>
                    <select class="form-control select2 linked-supervisor-quote-select"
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
                <div class="form-group">
                    <label>Linked Quote</label>
                    <p class="form-control-static" style="font-weight: bold;">
                        <a target="_blank"
                            href="{{ url('admin/us-customer-order-latests/' . @$order_taking->linkedSupervisorQuote->id) }}">
                            {{ @$order_taking->linkedSupervisorQuote->order_ref }}
                        </a>
                    </p>
                </div>
            @endif
                @php $selectedTagsAdditional = @$order_taking->additional_tags ? (json_decode(@$order_taking->additional_tags) ?? []) : [];@endphp
                <div class="form-group">
                    <label>Category Tags</label>
                    <select class="form-control select2" multiple="multiple" name="additional_tags[]">
                        <option value="" disabled>Please Select</option>
                        @foreach (additionalTagsQuery() as $tag)
                            <option @if (in_array($tag, $selectedTagsAdditional)) selected @endif>{{ $tag }}</option>
                        @endforeach
                    </select>
                </div>
        </div>
    @endif
@endif

@if (@$enable == 0)
    <input type="hidden" class="form-control" id="query_project_name"
        value="{{ @$order_taking->query_project_name }}" required>
    <h3>Customer Order Form</h3>
    @if (@$data->order_ref)
        <h5> Order # {{ $data->order_ref }}</h5>
    @else
        <h5> Query # {{ $order_taking->order_ref }}</h5>
    @endif
    <hr>
    <h3>Company details</h3>
    <table style="width: 100%" class="table table-bordered">
        <tbody>
            <tr style="background: #ECECEC;height: 43px">
                <td class="heading">Company Name</td>
                <td class="heading">Sales Representative</td>
                <td class="heading">Job Date</td>
            </tr>
            <tr style="background: transparent; height: 43px">
                @php
                    $customer = $order_taking->customer ?? App\Models\Customer::find($order_taking->customer_id);

                    $saleRepresentName =
                        $order_taking->sale_represent->name ??
                        \App\Models\User::find(
                            @$order_taking->sale_representative_id ?? $order_taking->sale_represent_id,
                        )->name;
                    $order_taking_date = @$order_taking->job_date;
                @endphp

                <td class="body">{{ $customer->company_name ?? 'N/A' }}</td>
                <td class="body">{{ $saleRepresentName ?? 'N/A' }}</td>
                <td class="body">{{ $order_taking_date ? date('m-d-Y', strtotime($order_taking_date)) : '' }}</td>
            </tr>
            @php
                $allTags = @$order_taking->additional_tags ? json_decode(@$order_taking->additional_tags) ?? [] : [];
            @endphp
            <tr style="background: #ECECEC;height: 43px">
                <td class="heading">Project Name</td>
                <td class="heading">Reference Quote</td>
                <td class="heading">Ref Invoice (Reprint)</td>
            </tr>
            <tr style="background: transparent; height: 43px">
                <td class="body">{{ @$order_taking->query_project_name ?? '' }}</td>
                <td class="body">{{ @$order_taking->quoteRef ? @$order_taking->quoteRef->order_ref : '' }}</td>
                <td class="body">{{ @$order_taking->ref_invoice ?? '' }}</td>
            </tr>
            <tr style="background: #ECECEC;height: 43px">
                <td class="heading">Tags</td>
                <td colspan="2" class="body">
                    @foreach (additionalTagsQuery('all_tags_with_colors') as $tag => $color)
                        @if (in_array($tag, $allTags))
                            <span class="badge query-tag-style"
                                style="background-color:{{ $color }};">{{ $tag }}</span>
                        @endif
                    @endforeach
                </td>
            </tr>
        </tbody>
    </table>
@endif

<script>
    // Handle checkbox change event
    function handleAdminSettingChange22(checkbox) {
        const url = new URL(window.location.href);

        // Toggle the 'suggest' parameter in URL
        if (checkbox.checked) {
            url.searchParams.set('suggest', '1');
        } else {
            url.searchParams.delete('suggest');
        }

        window.history.pushState({}, '', url); // Update the URL without reloading
        window.location.reload();
    }
</script>
<script>
    $(document).on('change', '.changestatus', function() {
        let commercial_order = false;
        if ($(this).hasClass('commercial-order')) {
            commercial_order = true;
        }

        let current_tab = $(this).closest('div.panel-body').find('li.data-tab-heading.active').attr(
            'data-browse')
        var csrftoken = $('meta[name=csrf-token]').attr('content');
        var selection = $(this).find('option:selected');
        var name = $('#usernamelogin').val();
        // var pasting = selection.data('pasting');
        var resourceId = selection.data('id');
        var newStatus = $(this).val();

        if (newStatus == "") {
            alert("Please Select Status");
        } else {
            
        const comments = prompt("Please enter comments for this status change:");
            if (comments === null) {
                $(this).val(''); // Reset the select to its default value
                return;
            }
                // User clicked "OK"
                // Perform the desired action
                const selectedOption = selection[0]
                const isReload = parseInt(selectedOption.getAttribute("data-reload"))

                $.ajax({
                    url: '/admin/resource/' + resourceId + '/status',
                    type: 'post',
                    data: {
                        status: newStatus,
                        commercial_order: commercial_order,
                        comments: comments
                    },
                    headers: {
                        'X-CSRF-TOKEN': csrftoken // Include CSRF token in the headers
                    },
                    success: function(response) {
                        // Handle success response
                        @if (!empty($isMobileCalculator))
                            window.location.href = @json(url('us-customer-order-latests-mobile'));
                        @else
                        if (isReload === 1) {
                            window.location.reload()
                        } else {
                            window.location.href = @json(url('admin/us-customer-order-latests'));
                            // location.reload(true);
                            // getTabData(current_tab);

                        }
                        @endif
                    },
                    error: function(xhr, status, error) {
                        // Handle error response
                        // window.location.href = @json(url('admin/us-customer-order-latests'));
                        // location.reload(true);

                    }
                });
        }


    });
</script>
@push('javascript')
<script>
$(function () {
    $(document)
        .off('change.linkedSupervisorQuote', '.linked-supervisor-quote-select')
        .on('change.linkedSupervisorQuote', '.linked-supervisor-quote-select', function () {
            var $select = $(this);
            if ($select.data('skip-ajax') || $select.data('ajax-in-progress')) {
                return;
            }

            var quoteId = $select.attr('data-quote-id') || $select.data('quote-id');
            var linkedQuoteId = $select.val() || '';
            var previousValue = $select.attr('data-previous-value') || '';
            var $status = $('#linked_supervisor_quote_status_' + quoteId);
            var csrftoken = $('meta[name="csrf-token"]').attr('content');
            var linkUrl = @json(url('admin/us-customer-order-latests'));

            if (!quoteId || String(linkedQuoteId) === String(previousValue)) {
                return;
            }

            $select.data('ajax-in-progress', true);
            if ($status.length) {
                $status.text('Saving link...');
            }

            $.ajax({
                url: linkUrl + '/' + quoteId + '/link-supervisor-quote',
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: csrftoken,
                    linked_supervisor_quote_id: linkedQuoteId
                },
                headers: {
                    'X-CSRF-TOKEN': csrftoken
                },
                success: function (response) {
                    $select.attr('data-previous-value', linkedQuoteId || '');
                    if (response.linked_quote_id && response.linked_quote_ref) {
                        $status.html(
                            'Currently linked with <a target="_blank" href="' + linkUrl + '/' +
                            response.linked_quote_id + '">' + response.linked_quote_ref + '</a>'
                        );
                    } else {
                        $status.text('Select a quote to link instantly (AJAX)');
                    }
                    if (typeof toastr !== 'undefined') {
                        toastr.success(response.message || 'Linked successfully');
                    } else {
                        alert(response.message || 'Linked successfully');
                    }
                },
                error: function (xhr) {
                    var message = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Failed to link quote';
                    $select.data('skip-ajax', true);
                    $select.val(previousValue).trigger('change');
                    $select.data('skip-ajax', false);
                    if ($status.length) {
                        $status.text(message);
                    }
                    if (typeof toastr !== 'undefined') {
                        toastr.error(message);
                    } else {
                        alert(message);
                    }
                },
                complete: function () {
                    $select.data('ajax-in-progress', false);
                }
            });
        });
});
</script>
@endpush
@include('vendor.voyager.us_customer_order_leatest.query.deleteproject')
