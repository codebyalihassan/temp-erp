@php
    include base_path('resources/views/vendor/voyager/us_customer_order_leatest/single-query-custom.php');
@endphp
@if ($isCommercial || $queryType)

    <style>
        .newbtnstyle {
            text-decoration: none !important;
            color: white !important;
            font-size: 12px !important;
            padding: 5px 7px !important;
        }
    </style>



    <tr id="myTable" data-query-id="{{ $queryId }}" data-type="{{ $isCommercial ? '/commercial' : '' }}"
        style="{{ $isCommercial ? 'background-color: #c5e2ff;' : '' }} {{ @$query->customer->company_id == 2 ? 'background-color: #eaeaea !important;' : '' }}  {{ @$query->p_id != null && checkUserRoles('developer') ? 'background-color: #f3b9b9 !important;' : '' }}"
        class="{{ $isCommercial ? 'tooltipp' : '' }} rfq" title="{{ $isCommercial ? 'This is Commercial Order' : '' }}">


        <td class="ribbon-parent">
            @php
                $ribbbonTags = getTagsFromQuery($query,true);
            @endphp
            @if ($ribbbonTags)
                @foreach ($ribbbonTags as $tag => $name)
                    <span style="display: none">{{ $name }}</span>
                    @php
                        $ribbonClass = '';
                        switch (strtolower($name)) {
                            case 'ecommerce':
                                $ribbonClass = 'ribbon-ecommerce';
                                break;
                            case 'trade show':
                                $ribbonClass = 'ribbon-tradeshow';
                                break;
                            case 'revive customer':
                                $ribbonClass = 'ribbon-revive-customer';
                                break;
                            case 'reprint':
                                $ribbonClass = 'ribbon-reprint';
                                break;
                            case 'canada':
                                $ribbonClass = 'ribbon-canada';
                                break;
                            case 'colorwing':
                                $ribbonClass = 'ribbon-colorwing';
                                break;
                            case 'quote change request':
                                $ribbonClass = 'ribbon-quote-change';
                                break;
                            default:
                                $ribbonClass = '';
                        }
                    @endphp
                    <div class="ribbon_A {{ $ribbonClass }}"><span>{{ $tag }}</span></div>
                @endforeach
            @endif

            <span style="display:none;">{{ @$query->quote_by_name->name }}</span>
            {!! getUserProfileIcon($query->sale_represent) !!}
        </td>
        <td>
            @if (@$roleAccess['admin'] && @$query->project)
                <a style="font-weight: bold;width: 122px;text-decoration: none" target="_blank"
                    href="{{ url("admin/projects/{$query->project->serial}") }}">{{ $query->project->project_no }}
                </a>
            @else
                <p style="font-weight: bold;width: 122px">{{ @$query->project->project_no }} </p>
            @endif
                @if(checkUserRoles('developer') && @$query->estimate_status != 0)
                    <br>

                    Inv No. {{ @$query->estimate_status }}
                    <br>
                @endif
            @if (
                @$statusTags &&
                    @$statusTags[$query->status_name] &&
                    in_array(@$tab_data, ['pendingManager', 'pendingSup']) &&
                    checkUserRoles('admin'))
                <span
                    class="query-tag-style badge badge-{{ @$statusTags[$query->status_name] }}">{{ ucFirst($query->status_name) }}</span>
            @endif
            @if (@$query->linkedSupervisorQuote && checkUserRoles('admin'))
                <span class="badge query-tag-style badge-warning" title="Linked Pending Supervisor quote">
                    Linked: {{ $query->linkedSupervisorQuote->order_ref }}
                </span>
            @endif
            @php
                $tag_namesPricing = json_decode($query->tag_names);
            @endphp
            @if (is_array($tag_namesPricing) && @$quoteTags && checkUserRoles('admin'))
                @foreach ($tag_namesPricing as $tagPricing)
                    @if (@$quoteTags[$tagPricing])
                        <span data-quote="{{ $query->order_ref }}" data-id="{{ $query->id }}"
                            class="query-tag-style badge {{ @$quoteTags[$tagPricing]->class }}"
                            style="background-color:{{ $quoteTags[$tagPricing]->color }}">{{ $quoteTags[$tagPricing]->name }}</span>
                    @endif
                @endforeach
            @endif
            @php
                $qcrTagName = getQuoteChangeRequestTagName();
            @endphp
            @if (is_array($tag_namesPricing) && in_array($qcrTagName, $tag_namesPricing, true) && (!checkUserRoles('admin') || empty(@$quoteTags[$qcrTagName])))
                <span class="query-tag-style badge" style="background-color:#e67e22">{{ $qcrTagName }}</span>
            @endif
            @php
                $additinalTagsCategory = json_decode($query->additional_tags);
            @endphp
            @if (is_array($additinalTagsCategory) && checkUserRoles('developer'))
                @foreach (additionalTagsQuery('with_colors') as $__tag => $__tag_color)
                    @if (in_array($__tag, $additinalTagsCategory))
                        <span class="badge query-tag-style"
                            style="background-color:{{ $__tag_color }}">{{ $__tag }}</span>
                    @endif
                @endforeach
            @endif
        </td>
        <td>
            @if (checkUserRoles('it_department'))
                <a href="javascript:void(0);" class="query-modal-button"
                    onclick="openModalWithID({{ $query->id }});" style="text-decoration: none; cursor: pointer;">
                    <p class="query-ref" style="font-weight: bold;">{{ @$query->order_ref }} </p>
                </a>
            @else
                <p class="query-ref" style="font-weight: bold;">{{ @$query->order_ref }} </p>
            @endif
            @include('vendor.voyager.us_customer_order_leatest.include.invoice-payment-tag')
            <p>
                {!! $query->all_flags !!}
            </p>
        </td>

        <td>
            <span data-id="{{ @$query->customer->id }}"
                class="company_name">{{ @$query->customer->company_name }}</span>
            @if (@$query->leadSource && checkUserRoles('admin'))
                @php
                    $leadSourceColor = trim((string) ($query->leadSource->colour_code ?? ''));
                    if ($leadSourceColor !== '' && $leadSourceColor[0] !== '#') {
                        $leadSourceColor = '#' . $leadSourceColor;
                    }
                    if ($leadSourceColor === '') {
                        $leadSourceColor = '#64748b';
                    }
                    $leadSourceName = $query->leadSource->display_value
                        ?: ($query->leadSource->actual_value ?: $query->lead_source);
                @endphp
                <br>
                <span class="badge query-tag-style"
                    style="background-color:{{ $leadSourceColor }}">{{ $leadSourceName }}</span>
            @endif
        </td>
        <td width="200px">
            {!! $jobName !!}
        </td>
        @if (\Illuminate\Support\Facades\Auth::user()->show_query_dimensions)
            <td>
                <div style="display: flex;flex-direction: column;">
                    @if (@$query->all_dimensions_and_area && is_array($query->all_dimensions_and_area))
                        @foreach ($query->all_dimensions_and_area as $all_dimensions)
                            <span style="white-space: nowrap;">{!! $all_dimensions !!}</span>
                        @endforeach
                    @endif
                </div>
            </td>
        @endif
        <td>
            @php
                $dateColumnValue = !empty($dateCheckCreatedAt) ? $query->created_at : $query->updated_at;
            @endphp
            <span class="font-weight-bold">{{ optional($dateColumnValue)->format('m-d-y H:i:s') }}</span>
        </td>

        <td>
            @include('vendor.voyager.us_customer_order_leatest.status-button')
        </td>
        <td class="rfq-type">
            @if ($fileType)
                <span style="color: {{ $fileType->color }};">{{ $fileType->name }}</span>
            @endif
        </td>
        @if (is_dev())
            <td style="display: flex; gap:5px;align-items: center" data-id="{{ $queryId }}"
                data-project_id="{{ $query->project_id }}">
                @if ($query->customer_id)
                    @php $projects = array_key_exists($query->customer_id,$customersProjects) ? $customersProjects[$query->customer_id] : []; @endphp

                    <select class="select-project project-things" onchange="showHideProjectSaveBtn(this)">
                        @if (!in_array($query->project_id, array_keys($projects)))
                            <option value=""></option>
                        @endif
                        @foreach ($projects as $project_id => $project_name)
                            <option value="{{ $project_id }}" @if ($query->project_id == $project_id) selected @endif>
                                {{ $project_name }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-success btn-sm project-things hide"
                        onclick="updateProjectId(this)">
                        Save
                    </button>
                @endif
            </td>
        @endif
        <td>{{ @$query->querytag->name }}
            @if (!empty($hasComments))
                <i class="fa-solid fa-bell bell {{ $unreedComments ? 'bell-unread' : 'bell-read' }}"
                    data-query-id="{{ $query->id }}"
                    data-unread-count="{{ (int) $unreedComments }}"
                    title="{{ $unreedComments ? ($unreedComments . ' unread comment(s)') : 'View comments' }}"></i>
            @endif
        </td>
        <td>@include('vendor.voyager.us_customer_order_leatest.change-status-options')
        </td>
        <td class="no-sort no-click text-right" id="bread-actions"
            style="display:flex;align-items:flex-start;justify-content:flex-end;gap:4px;flex-wrap:wrap">

            {{--
            @if (!$isCommercial && auth()->user()->id==54 && $query->status_name=="updated" && $query->status_order==2 && $query->order_Detail[0]->type>1)
                @php
                    $priceDir = isset($queryPriceDirections) ? ($queryPriceDirections[$queryId] ?? 'same') : 'same';
                    if ($priceDir === 'higher' || $priceDir === 'mixed') {
                        $btnBg = '#c9302c';
                    } elseif ($priceDir === 'lower') {
                        $btnBg = '#1a7f37';
                    } else {
                        $btnBg = '#555555';
                    }
                @endphp
                <button type="button" class="btn btn-sm query-project-changes-btn"
                    title="Post-quote changes by line (P1, P2…) | dir:{{ $priceDir }}"
                    data-id="{{ $queryId }}"
                    data-order-ref="{{ $query->order_ref }}"
                    data-toggle="modal"
                    data-target="#queryProjectChangesModal"
                    style="padding:4px 8px;margin-bottom:0;background:{{ $btnBg }};border-color:{{ $btnBg }};color:#fff">
                    <i class="fa fa-calculator"></i>
                </button>
            @endif
            --}}
            @include('vendor.voyager.us_customer_order_leatest.action-buttons')
        </td>
    </tr>
@endif
