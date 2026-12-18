@once
    <style>
        .rfq-linked-quote {
            margin: 0;
            padding: 8px 10px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #0aacff;
            border-radius: 8px;
        }
        .rfq-linked-quote__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }
        .rfq-linked-quote__head label {
            margin: 0;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
        }
        .rfq-linked-quote__head label small {
            margin-left: 4px;
            font-size: 10px;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
        }
        .rfq-linked-quote__count {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            white-space: nowrap;
        }
        .rfq-linked-quote .select2-container {
            width: 100% !important;
        }
        .rfq-linked-quote .select2-container--default .select2-selection--multiple {
            min-height: 34px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #f8fafc;
            padding: 2px 4px;
        }
        .rfq-linked-quote .select2-container--default.select2-container--focus .select2-selection--multiple {
            border-color: #0aacff;
            box-shadow: 0 0 0 2px rgba(10, 172, 255, .12);
        }
        .rfq-linked-quote .select2-container--default .select2-selection--multiple .select2-selection__choice {
            margin: 2px;
            padding: 1px 6px;
            background: #e8f6ff;
            border: 1px solid #b6e4ff;
            border-radius: 999px;
            color: #0f4c75;
            font-size: 12px;
            line-height: 1.4;
        }
        .rfq-linked-quote .select2-search__field {
            margin-top: 2px !important;
            min-width: 140px !important;
            font-size: 12px !important;
        }
        .linked-quote-select:not(.select2-hidden-accessible) {
            display: block;
            width: 100%;
            min-height: 34px;
            padding: 4px 6px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #f8fafc;
            font-size: 12px;
        }
        .linked-quote-option {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 1px 0;
            font-size: 12px;
            line-height: 1.3;
        }
        .linked-quote-option__ref {
            flex: 0 0 auto;
            color: #0788c9;
            font-weight: 700;
            font-size: 11px;
        }
        .linked-quote-option__label {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #334155;
        }
        .linked-quote-option__locked {
            flex: 0 0 auto;
            color: #94a3b8;
            font-size: 10px;
        }
        .rfq-linked-quote__empty {
            margin: 0;
            padding: 8px 10px;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            background: #f8fafc;
            color: #94a3b8;
            font-size: 12px;
        }
        .rfq-linked-quote__child-notice {
            display: flex;
            align-items: center;
            gap: 7px;
            margin: 0;
            padding: 8px 10px;
            border: 1px solid #bae6fd;
            border-radius: 6px;
            background: #f0f9ff;
            color: #0369a1;
            font-size: 12px;
        }
        .rfq-linked-selected {
            display: none;
            margin-top: 8px;
        }
        .rfq-linked-selected.is-visible {
            display: block;
        }
        .rfq-linked-selected__list {
            display: flex;
            flex-direction: column;
            gap: 4px;
            max-height: 160px;
            overflow: auto;
        }
        .rfq-linked-selected__row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 72px 28px;
            gap: 6px;
            align-items: center;
            padding: 5px 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        .rfq-linked-selected__meta {
            min-width: 0;
        }
        .rfq-linked-selected__name {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 12px;
            font-weight: 600;
            color: #0f172a;
        }
        .rfq-linked-selected__quote {
            display: block;
            margin-top: 1px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 10px;
            color: #64748b;
        }
        .rfq-linked-selected__count {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .rfq-linked-selected__count span {
            font-size: 10px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
        }
        .rfq-linked-selected__count input {
            width: 100%;
            height: 28px;
            padding: 0 6px;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            background: #fff;
            font-size: 12px;
            font-weight: 600;
            color: #0f172a;
        }
        .rfq-linked-selected__count input:focus {
            border-color: #0aacff;
            outline: none;
            box-shadow: 0 0 0 2px rgba(10, 172, 255, .12);
        }
        .rfq-linked-selected__remove {
            width: 28px;
            height: 28px;
            border: 1px solid #fecaca;
            border-radius: 5px;
            background: #fff;
            color: #dc2626;
            font-size: 16px;
            line-height: 1;
            cursor: pointer;
        }
        .rfq-linked-selected__remove:hover {
            background: #fef2f2;
        }
        @media (max-width: 991px) {
            .project-category-with-links__row {
                flex-direction: column !important;
                padding-left: 16px !important;
                padding-right: 16px !important;
            }
            .project-category-with-links__right {
                max-width: none !important;
                width: 100%;
            }
        }
        @media (max-width: 767px) {
            .rfq-linked-quote {
                margin-left: 0;
                margin-right: 0;
            }
            .rfq-linked-selected__row {
                grid-template-columns: minmax(0, 1fr) 28px;
            }
            .rfq-linked-selected__count {
                grid-column: 1 / -1;
            }
        }
    </style>
@endonce

@php
    $linkableQuoteGroups = $linkableQuoteGroups ?? [];
    $currentDetailId = isset($currentDetailId) ? (int) $currentDetailId : 0;
    $currentLinkedParentId = isset($currentLinkedParentId) ? (int) $currentLinkedParentId : 0;
    $currentLinkedParent = $currentLinkedParent ?? null;
    $currentLinkedParentLabel = 'detail #' . $currentLinkedParentId;
    if ($currentLinkedParentId && $currentLinkedParent) {
        $parentQuote = $currentLinkedParent->main;
        $parentPosition = 0;
        if ($parentQuote) {
            $parentIndex = $parentQuote->order_Detail
                ->sortBy('id')
                ->values()
                ->search(function ($detail) use ($currentLinkedParentId) {
                    return (int) $detail->id === $currentLinkedParentId;
                });
            $parentPosition = $parentIndex === false ? 0 : $parentIndex + 1;
        }
        $parentQuoteRef = $parentQuote ? trim((string) $parentQuote->order_ref) : '';
        $parentJobName = trim((string) $currentLinkedParent->job_name);
        $currentLinkedParentLabel = implode(' - ', array_filter([
            $parentQuoteRef,
            $parentPosition ? 'P' . $parentPosition : '',
            $parentJobName !== '' ? $parentJobName : 'Project line #' . $currentLinkedParentId,
        ]));
    }
    $linkedProjectIndex = isset($linkedProjectIndex) ? (int) $linkedProjectIndex : 0;
    $currentQuoteRef = trim((string) ($currentQuoteRef ?? ''));
    $currentProjectLabel = trim((string) ($currentProjectLabel ?? ''));
    $currentLinkParentLabel = implode(' - ', array_filter([$currentQuoteRef, $currentProjectLabel]));
    $selectedLinkedItems = $selectedLinkedItems ?? [];
    $selectedLinkedMap = [];
    foreach ($selectedLinkedItems as $item) {
        $selectedLinkedMap[(int) $item['id']] = (int) $item['count'];
    }
    $linkedLineCount = collect($linkableQuoteGroups)->sum(function ($group) {
        return count($group['details'] ?? []);
    });
@endphp

<div class="rfq-linked-quote" data-project-index="" data-link-parent-label="{{ $currentLinkParentLabel }}">
    <div class="rfq-linked-quote__head">
        <label>
            <span class="rfq-linked-quote__title">{{ $currentLinkedParentId ? 'Linked child' : 'Linked quotes' }}</span>
            <small class="rfq-linked-quote__mode">{{ $currentLinkedParentId ? 'read only' : 'optional' }}</small>
        </label>
        @if (!$currentLinkedParentId)
            <span class="rfq-linked-quote__count rfq-linked-quote__stat--selected">{{ count($selectedLinkedItems) }} selected</span>
        @endif
    </div>

    <p class="rfq-linked-quote__child-notice rfq-linked-quote__dynamic-child-notice" style="display: none;">
        <i class="voyager-link" aria-hidden="true"></i>
        <span></span>
    </p>

    @if ($currentLinkedParentId)
        <p class="rfq-linked-quote__child-notice">
            <i class="voyager-link" aria-hidden="true"></i>
            This project is linked to <strong>{{ $currentLinkedParentLabel }}</strong>.
            Its suggested price is set to 0 — pricing applies on that parent project's Set Price.
        </p>
    @elseif ($linkedLineCount)
        <select class="linked-quote-select" multiple="multiple" aria-label="Linked quote lines" data-detail-id="{{ $currentDetailId }}" data-placeholder="Search by quote reference or project...">
            @foreach ($linkableQuoteGroups as $group)
                @foreach ($group['details'] as $detail)
                    @php
                        $detailId = (int) $detail['id'];
                        $isSelected = array_key_exists($detailId, $selectedLinkedMap);
                        $ownedHere = $currentDetailId > 0 && (int) $detail['owner_id'] === $currentDetailId;
                        $isDisabled = !empty($detail['taken']) && !$ownedHere && !$isSelected;
                    @endphp
                    @if ($detailId !== $currentDetailId)
                        <option value="{{ $detailId }}"
                            data-quote-id="{{ $group['quote_id'] }}"
                            data-quote-ref="{{ $group['quote_ref'] }}"
                            data-label="{{ $detail['label'] }}"
                            data-taken="{{ !empty($detail['taken']) ? 1 : 0 }}"
                            data-owner="{{ (int) $detail['owner_id'] }}"
                            data-qty1="{{ $detail['qty1'] ?? 0 }}"
                            data-qty2="{{ $detail['qty2'] ?? 0 }}"
                            data-qty3="{{ $detail['qty3'] ?? 0 }}"
                            @if ($isSelected) selected @endif
                            @if ($isDisabled) disabled @endif>
                            {{ $group['quote_ref'] }} - {{ $detail['label'] }}@if ($isDisabled) (linked)@endif
                        </option>
                    @endif
                @endforeach
            @endforeach
        </select>
    @else
        <p class="rfq-linked-quote__empty">No eligible quote lines for this customer.</p>
    @endif

    <div class="rfq-linked-selected {{ !$currentLinkedParentId && count($selectedLinkedItems) ? 'is-visible' : '' }}">
        <div class="rfq-linked-selected__list">
            @foreach ($selectedLinkedItems as $item)
                @php
                    $detailId = (int) $item['id'];
                    $label = 'Line #' . $detailId;
                    $quoteRef = '';
                    foreach ($linkableQuoteGroups as $group) {
                        foreach ($group['details'] as $detail) {
                            if ((int) $detail['id'] === $detailId) {
                                $label = $detail['label'];
                                $quoteRef = $group['quote_ref'];
                                break 2;
                            }
                        }
                    }
                @endphp
                @php
                    $rowQty1 = 0;
                    $rowQty2 = 0;
                    $rowQty3 = 0;
                    foreach ($linkableQuoteGroups as $group) {
                        foreach ($group['details'] as $detail) {
                            if ((int) $detail['id'] === $detailId) {
                                $rowQty1 = (float) ($detail['qty1'] ?? 0);
                                $rowQty2 = (float) ($detail['qty2'] ?? 0);
                                $rowQty3 = (float) ($detail['qty3'] ?? 0);
                                break 2;
                            }
                        }
                    }
                @endphp
                <div class="rfq-linked-selected__row" data-id="{{ $detailId }}"
                     data-qty1="{{ $rowQty1 }}" data-qty2="{{ $rowQty2 }}" data-qty3="{{ $rowQty3 }}">
                    <div class="rfq-linked-selected__meta">
                        <span class="rfq-linked-selected__name">{{ $label }}</span>
                        <span class="rfq-linked-selected__quote">{{ $quoteRef }}</span>
                    </div>
                    <div class="rfq-linked-selected__count">
                        <span>Qty</span>
                        <input type="number" min="1" max="999999" step="1" class="linked-quote-count"
                            name="linked_children[{{ $linkedProjectIndex }}][{{ $detailId }}]"
                            data-child-id="{{ $detailId }}" value="{{ max(1, (int) $item['count']) }}">
                    </div>
                    <button type="button" class="rfq-linked-selected__remove" title="Remove">&times;</button>
                </div>
            @endforeach
        </div>
    </div>
</div>

