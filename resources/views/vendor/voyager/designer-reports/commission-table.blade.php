<div class="ot-card">
    <div class="ot-card-head">
        <div>
            <h3>{{ $title }}</h3>
            <p>
                Order types shown raw ·
                <strong>Project</strong> = non-scratch ·
                <strong>Creative(1=3)</strong> = scratch × 3 ·
                commission <strong>PKR {{ number_format($commissionRate) }}</strong> per order above target
                (from <strong>Targets</strong> tab).<br>
                Team leads: <strong>PKR {{ number_format($managementRate) }} per QC</strong> they personally completed.
            </p>
        </div>
        <div class="ot-legend">
            @foreach ($orderTypes as $type)
                <span class="ot-legend-item ot-type-{{ \Illuminate\Support\Str::slug($type) }}">{{ $type }}</span>
            @endforeach
            <span class="ot-legend-item ot-type-re-order">Project</span>
            <span class="ot-legend-item ot-type-scratch">Creative × 3</span>
            <span class="ot-legend-item ot-type-commission">Balance</span>
            <span class="ot-legend-item ot-type-target">To be Done</span>
            <span class="ot-legend-item ot-type-eligible">extra done</span>
            <span class="ot-legend-item ot-type-amount">Commission</span>
            <span class="ot-legend-item ot-type-management">Team Leads · PKR {{ number_format($managementRate) }} / QC</span>
        </div>
    </div>

    <div class="ot-table-scroll">
        <table class="order-type-table" style="min-width: 1100px;">
            <thead>
                <tr>
                    <th class="ot-col-designer">Name</th>
                    @foreach ($orderTypes as $type)
                        <th class="ot-type-{{ \Illuminate\Support\Str::slug($type) }}">{{ $type }}</th>
                    @endforeach
                    <th class="ot-type-re-order">Project</th>
                    <th class="ot-type-scratch">Creative(1=3)</th>
                    <th class="ot-col-total">Total</th>
                    <th class="ot-type-date-change">Deduction(1=3)</th>
                    <th class="ot-type-commission">Balance</th>
                    <th class="ot-type-target">To be Done</th>
                    <th class="ot-type-eligible">extra done</th>
                    <th class="ot-type-amount">Commission</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($designerRows as $row)
                    <tr>
                        <td class="ot-col-designer">
                            <div class="ot-designer">
                                <span class="ot-avatar">{{ strtoupper(mb_substr($row['name'], 0, 1)) }}</span>
                                <span class="ot-designer-name">{{ $row['name'] }}</span>
                            </div>
                        </td>
                        @foreach ($orderTypes as $type)
                            @php $count = $row['counts'][$type] ?? 0; @endphp
                            <td class="ot-type-{{ \Illuminate\Support\Str::slug($type) }}">
                                <span class="ot-count {{ $count ? 'has-value' : 'is-zero' }}">{{ $count }}</span>
                            </td>
                        @endforeach
                        <td class="ot-type-re-order">
                            <span class="ot-count {{ $row['project'] ? 'has-value' : 'is-zero' }}">{{ $row['project'] }}</span>
                        </td>
                        <td class="ot-type-scratch">
                            <span class="ot-count {{ $row['creative'] ? 'has-value' : 'is-zero' }}">{{ $row['creative'] }}</span>
                        </td>
                        <td class="ot-col-total">
                            <span class="ot-count total {{ $row['total'] ? 'has-value' : 'is-zero' }}">{{ $row['total'] }}</span>
                        </td>
                        <td class="ot-type-date-change">
                            <span class="ot-count {{ $row['deduction'] ? 'has-value' : 'is-zero' }}">{{ $row['deduction'] }}</span>
                        </td>
                        <td class="ot-type-commission">
                            <span class="ot-count commission {{ $row['balance'] ? 'has-value' : 'is-zero' }}">{{ $row['balance'] }}</span>
                        </td>
                        <td class="ot-type-target">
                            <span class="ot-count target">{{ $row['target'] }}</span>
                        </td>
                        <td class="ot-type-eligible">
                            <span class="ot-count {{ $row['extra_done'] ? 'has-value' : 'is-zero' }}">{{ $row['extra_done'] }}</span>
                        </td>
                        <td class="ot-type-amount">
                            <span class="ot-count amount {{ $row['commission'] ? 'has-value' : 'is-zero' }}">{{ number_format($row['commission']) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($orderTypes) + 9 }}">
                            <div class="ot-empty">No designers found for this period.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (count($designerRows))
                @php
                    $sumProject = array_sum(array_column($designerRows, 'project'));
                    $sumCreative = array_sum(array_column($designerRows, 'creative'));
                    $sumTotal = array_sum(array_column($designerRows, 'total'));
                    $sumDeduction = array_sum(array_column($designerRows, 'deduction'));
                    $sumBalance = array_sum(array_column($designerRows, 'balance'));
                    $sumTarget = array_sum(array_column($designerRows, 'target'));
                    $sumExtra = array_sum(array_column($designerRows, 'extra_done'));
                @endphp
                <tfoot>
                    <tr>
                        <td class="ot-col-designer">All designers</td>
                        @foreach ($orderTypes as $type)
                            <td>
                                <span class="ot-count total has-value">{{ $typeTotals[$type] ?? 0 }}</span>
                            </td>
                        @endforeach
                        <td>
                            <span class="ot-count total has-value">{{ $sumProject }}</span>
                        </td>
                        <td>
                            <span class="ot-count total has-value">{{ $sumCreative }}</span>
                        </td>
                        <td>
                            <span class="ot-count total has-value">{{ $sumTotal }}</span>
                        </td>
                        <td>
                            <span class="ot-count total {{ $sumDeduction ? 'has-value' : 'is-zero' }}">{{ $sumDeduction }}</span>
                        </td>
                        <td>
                            <span class="ot-count total has-value">{{ $sumBalance }}</span>
                        </td>
                        <td>
                            <span class="ot-count target">{{ $sumTarget }}</span>
                        </td>
                        <td>
                            <span class="ot-count total {{ $sumExtra ? 'has-value' : 'is-zero' }}">{{ $sumExtra }}</span>
                        </td>
                        <td>
                            <span class="ot-count amount has-value">{{ number_format($designerTotalCommission) }}</span>
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <div class="ot-card-head" style="border-top: 1px solid #eef2f7; margin-top: 0;">
        <div>
            <h3>Team Leads Commission</h3>
            <p>PKR {{ number_format($managementRate) }} per QC they personally completed (Tyson Blake &amp; Ace Eli).</p>
        </div>
    </div>

    <div class="ot-table-scroll">
        <table class="order-type-table" style="min-width: 420px;">
            <thead>
                <tr>
                    <th class="ot-col-designer">Names</th>
                    <th class="ot-type-re-order">Project</th>
                    <th class="ot-type-amount">Commission</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($teamLeadRows as $row)
                    <tr>
                        <td class="ot-col-designer">
                            <div class="ot-designer">
                                <span class="ot-avatar">{{ strtoupper(mb_substr($row['name'], 0, 1)) }}</span>
                                <span class="ot-designer-name">{{ $row['name'] }}</span>
                                <span class="ot-mgmt-badge">Team Lead</span>
                            </div>
                        </td>
                        <td class="ot-type-re-order">
                            <span class="ot-count {{ $row['project'] ? 'has-value' : 'is-zero' }}">{{ $row['project'] }}</span>
                        </td>
                        <td class="ot-type-amount">
                            <span class="ot-count amount {{ $row['commission'] ? 'has-value' : 'is-zero' }}">{{ number_format($row['commission']) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">
                            <div class="ot-empty">No team leads found for this period.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (count($teamLeadRows))
                <tfoot>
                    <tr>
                        <td class="ot-col-designer"></td>
                        <td>Total</td>
                        <td>
                            <span class="ot-count amount has-value">{{ number_format($teamLeadTotalCommission) }}</span>
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
