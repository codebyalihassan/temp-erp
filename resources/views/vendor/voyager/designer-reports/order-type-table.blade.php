<div class="ot-card">
    <div class="ot-card-head">
        <div>
            <h3>Approved designs by type</h3>
            <p>Counts from artwork <strong>approved at</strong> in the selected period.</p>
        </div>
        <div class="ot-legend">
            @foreach ($orderTypes as $type)
                <span class="ot-legend-item ot-type-{{ \Illuminate\Support\Str::slug($type) }}">{{ $type }}</span>
            @endforeach
        </div>
    </div>

    <div class="ot-table-scroll">
        <table class="order-type-table">
            <thead>
                <tr>
                    <th class="ot-col-designer">Designer</th>
                    @foreach ($orderTypes as $type)
                        <th class="ot-type-{{ \Illuminate\Support\Str::slug($type) }}">{{ $type }}</th>
                    @endforeach
                    <th class="ot-col-total">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="ot-col-designer">
                            <div class="ot-designer">
                                <span class="ot-avatar">{{ strtoupper(mb_substr($row['name'], 0, 1)) }}</span>
                                <span class="ot-designer-name">{{ $row['name'] }}</span>
                            </div>
                        </td>
                        @foreach ($orderTypes as $type)
                            @php $count = $row['counts'][$type]; @endphp
                            <td class="ot-type-{{ \Illuminate\Support\Str::slug($type) }}">
                                <span class="ot-count {{ $count ? 'has-value' : 'is-zero' }}">{{ $count }}</span>
                            </td>
                        @endforeach
                        <td class="ot-col-total">
                            <span class="ot-count total {{ $row['total'] ? 'has-value' : 'is-zero' }}">{{ $row['total'] }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($orderTypes) + 2 }}">
                            <div class="ot-empty">No designers found for this period.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (count($rows))
                <tfoot>
                    <tr>
                        <td class="ot-col-designer">All designers</td>
                        @foreach ($orderTypes as $type)
                            <td>
                                <span class="ot-count total has-value">{{ $totals[$type] }}</span>
                            </td>
                        @endforeach
                        <td>
                            <span class="ot-count total has-value">{{ $grandTotal }}</span>
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
