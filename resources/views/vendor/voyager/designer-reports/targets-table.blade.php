<div class="ot-card">
    <div class="ot-card-head">
        <div>
            <h3>Designer targets</h3>
            <p>
                Edit each designer’s <strong>name</strong> (text) and <strong>monthly target</strong>.
                Saved values are used on the <strong>Commission</strong> tab and Excel export.
                Default target is 40 (65 for Hammad Ameen &amp; Shahzaib Siddique) until you save.
                Scratch / new design orders count as <strong>3</strong> toward achieved.
            </p>
        </div>
        <div style="display:flex; flex-direction:column; align-items:flex-end; gap:0.75rem;">
            <div class="ot-legend">
                <span class="ot-legend-item ot-type-target">Target</span>
                <span class="ot-legend-item ot-type-eligible">Achieved</span>
                <span class="ot-legend-item ot-type-management">Management · no target</span>
            </div>
            <button type="button" class="refresh-btn" id="save-targets-btn" onclick="saveDesignerTargets()" style="background:linear-gradient(135deg,#059669 0%,#047857 100%); box-shadow:0 2px 4px rgba(5,150,105,0.2);">
                Save Targets
            </button>
        </div>
    </div>

    <div class="ot-table-scroll">
        <table class="order-type-table" id="designer-targets-table">
            <thead>
                <tr>
                    <th class="ot-col-designer">Name</th>
                    <th class="ot-type-target">Monthly Target</th>
                    <th class="ot-type-target">{{ $periodLabel }} Target</th>
                    <th class="ot-col-total">Orders</th>
                    <th class="ot-type-eligible">Achieved</th>
                    <th class="ot-type-amount">Remaining</th>
                    <th class="ot-col-progress">Progress</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr data-user-id="{{ $row['id'] }}" data-is-management="{{ $row['is_management'] ? 1 : 0 }}">
                        <td class="ot-col-designer">
                            <div class="ot-designer">
                                <span class="ot-avatar">{{ strtoupper(mb_substr($row['name'], 0, 1)) }}</span>
                                <div style="flex:1; min-width:140px;">
                                    <input type="text"
                                        class="ot-name-input"
                                        data-user-id="{{ $row['id'] }}"
                                        value="{{ $row['name'] }}"
                                        placeholder="Designer name">
                                    @if (!empty($row['alias']) && strcasecmp($row['alias'], $row['name']) !== 0)
                                        <div style="font-size:0.72rem;color:#94a3b8;font-weight:500;margin-top:0.2rem;">{{ $row['alias'] }}</div>
                                    @endif
                                </div>
                                @if ($row['is_management'])
                                    <span class="ot-mgmt-badge" title="Management: no target, only QCs they completed">Management</span>
                                @endif
                            </div>
                        </td>
                        <td class="ot-type-target">
                            @if ($row['is_management'])
                                <span class="ot-count target is-mgmt">—</span>
                            @else
                                <input type="number"
                                    min="0"
                                    step="1"
                                    class="ot-target-input"
                                    data-user-id="{{ $row['id'] }}"
                                    value="{{ $row['monthly_target'] }}"
                                    oninput="recalcTargetRow(this)">
                            @endif
                        </td>
                        <td class="ot-type-target">
                            <span class="ot-count target period-target {{ is_null($row['target']) ? 'is-mgmt' : '' }}">{{ $row['target'] ?? '—' }}</span>
                        </td>
                        <td class="ot-col-total">
                            <span class="ot-count total {{ $row['total'] ? 'has-value' : 'is-zero' }}">{{ $row['total'] }}</span>
                        </td>
                        <td class="ot-type-eligible">
                            <span class="ot-count achieved-count {{ $row['achieved'] ? 'has-value' : 'is-zero' }}" data-achieved="{{ $row['achieved'] }}">{{ $row['achieved'] }}</span>
                        </td>
                        <td class="ot-type-amount">
                            <span class="ot-count remaining-count {{ !is_null($row['remaining']) && $row['remaining'] ? 'has-value' : 'is-zero' }}">{{ $row['remaining'] ?? '—' }}</span>
                        </td>
                        <td class="ot-col-progress">
                            @if (is_null($row['progress']))
                                <span class="ot-count target is-mgmt">—</span>
                            @else
                                <span class="ot-progress">
                                    <span class="ot-progress-fill {{ $row['progress'] >= 100 ? 'complete' : '' }}" style="width: {{ $row['progress'] }}%"></span>
                                </span>
                                <span class="ot-progress-text {{ $row['progress'] >= 100 ? 'is-complete' : '' }}">{{ $row['progress'] }}%</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="ot-empty">No designers found for this period.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (count($rows))
                <tfoot>
                    <tr>
                        <td class="ot-col-designer">All designers</td>
                        <td>
                            <span class="ot-count target" id="grand-monthly-target">{{ $grandMonthlyTarget }}</span>
                        </td>
                        <td>
                            <span class="ot-count target" id="grand-period-target">{{ $grandTarget }}</span>
                        </td>
                        <td>
                            <span class="ot-count total has-value">{{ $grandOrders }}</span>
                        </td>
                        <td>
                            <span class="ot-count total has-value">{{ $grandAchieved }}</span>
                        </td>
                        <td>
                            <span class="ot-count total has-value" id="grand-remaining">{{ $grandRemaining }}</span>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
