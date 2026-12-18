<style>
    #nestedTableModal.in {
        display: flex !important;
        justify-content: end !important;
        opacity: 1 !important;
        z-index: 1050 !important;
        top: 10% !important;
    }

    .customer-history-root {
        display: flex;
        flex-direction: column;
        height: 100%;
        min-height: 0;
    }

    .customer-history-root .customer-history-summary,
    .customer-history-root > .nav-tabs {
        flex-shrink: 0;
    }

    .customer-history-root > .tab-content {
        flex: 1 1 auto;
        min-height: 0;
        height: calc(90vh - 260px);
        max-height: calc(90vh - 260px);
        overflow: hidden;
    }

    .customer-history-root .tab-pane {
        height: 100%;
    }

    .customer-history-table-scroll {
        height: 100%;
        max-height: 100%;
        overflow-y: auto !important;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior: contain;
    }

    .customer-history-table-scroll .dataTables_wrapper {
        height: auto;
    }

    .customer-history-match-table {
        width: 100%;
        margin-top: 6px;
        border-collapse: collapse;
        background: #fafafa;
    }

    .customer-history-match-table td {
        border: 1px solid #e5e7eb;
        padding: 4px 6px;
        vertical-align: middle;
        font-size: 12px;
    }

    .customer-history-match-table td.match-product-name {
        width: 55%;
        color: #444;
        word-break: break-word;
    }

    .customer-history-match-table td.match-badges {
        width: 45%;
    }

    .customer-history-match-table .matches {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        flex-wrap: wrap;
        gap: 8px;
    }

    .customer-history-match-table .matches span {
        font-weight: 900;
        min-width: 14px;
        font-size: 12px;
    }

    .customer-history-match-table .matches span.m { color: #d936d1; }
    .customer-history-match-table .matches span.u { color: #007bff; }
    .customer-history-match-table .matches span.f { color: #28a745; }
    .customer-history-match-table .matches span.o { color: #10a8d6; }
    .customer-history-match-table .matches span.d { color: #dc3545; }
    .customer-history-match-table .matches span.g { color: #ff0084; }
</style>
<div class="customer-history-root">
    <div class="table-responsive customer-history-summary">
        <table class="table table-bordered">
            <tr>
                <th style="font-weight: bold">Quotes Created</th>
                <td>{{$data["all"]->count()}}</td>
            </tr>
            <tr>
                <th style="font-weight: bold">Approved Quotes</th>
                <td>{{$approvedQuotes->count()}}</td>
            </tr>
            <tr>
                <th style="font-weight: bold">Cancelled Quotes</th>
                <td>{{$cancelledQuotes->count()}}</td>
            </tr>
        </table>
    </div>
    <ul class="nav nav-tabs" id="myTab"
        style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
        @foreach($data as $key => $quotes)
        <li class="@if($key == "products") active @endif"
            style="margin-right: 10px;">
            <a data-toggle="tab" href="#__{{$key}}"
               style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">{{ucfirst($key)}}
                <span
                    style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">({{$quotes->count()}})</span>
            </a>
        </li>
        @endforeach
    </ul>
    <div class="tab-content">
        @foreach($data as $key => $quotes)
        <div id="__{{$key}}"
             class="tab-pane fade in @if($key == "products") active @endif">
            <div class="customer-history-table-scroll">
                <table class="table table-bordered data-table">
                    <thead>
                    <tr>
                        <th>Query</th>
                        <th>Job Name</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($quotes as $quote)
                        @php
                            $matchRows = collect($quote->history_match_rows ?? []);
                            $multipleFound = $matchRows->contains(function ($row) {
                                return !empty($row['multiple']);
                            });
                        @endphp
                        <tr>
                            <td>
                                <a class="query-modal-button" href="javascript:void(0);"
                                   onclick="openModalWithID({{ $quote->id }});"
                                   style="text-decoration: underline; cursor: pointer;@if($quote->status_order==6) color: red; @endif">
                                    {{ $quote->order_ref }}
                                </a>
                            </td>
                            <td>
                                {{ optional($quote->order_Detail->first())->job_name }}
                                @if($matchRows->isNotEmpty())
                                    <table class="customer-history-match-table">
                                        <tbody>
                                        @foreach($matchRows as $matchRow)
                                            <tr>
                                                <td class="match-product-name" title="{{ $matchRow['product_name'] }}">
                                                    {{ $matchRow['product_name'] }}
                                                </td>
                                                <td class="match-badges">
                                                    <div class="matches">
                                                        <span title="Material Match" class="m">{{ $matchRow['matches']['m'] ?? '' }}</span>
                                                        <span title="UV Match" class="u">{{ $matchRow['matches']['u'] ?? '' }}</span>
                                                        <span title="Finishing Match" class="f">{{ $matchRow['matches']['f'] ?? '' }}</span>
                                                        <span title="Other Finishing Match" class="o">{{ $matchRow['matches']['o'] ?? '' }}</span>
                                                        <span title="Different Finishings" class="d">{{ $matchRow['matches']['d'] ?? '' }}</span>
                                                        @if($multipleFound)
                                                            <span title="{{ ($matchRow['multiple'] ?? '') == 'G' ? 'Gang' : 'Multiple Projects' }}" class="g">{{ $matchRow['multiple'] ?? '' }}</span>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                @endif
                            </td>
                            <td>
                                <button class="search-item quote"
                                        style="padding: 5px; background-color: #3c8dbc; color: white"
                                        data-module="Quote" data-id="{{$quote->id}}"
                                        data-url="{{url("admin/us-customer-order-latests/{$quote->id}/quote?iframe=1")}}">
                                    View
                                </button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endforeach
    </div>
</div>
