@php
    $m29Method = null;
    foreach ($order_taking->plans as $m29Plan) {
        if ((int) $m29Plan->machine_id !== 29 || (int) $m29Plan->processing_type === 291) {
            continue;
        }
        if (!empty($priceCalculation[$m29Plan->plan_method])) {
            $m29Method = $m29Plan->plan_method;
            break;
        }
    }
    $m29Rows = [1 => null, 2 => null, 3 => null];
    if ($m29Method) {
        $m29OrderNo = $order_detail->order_no;
        foreach ([1, 2, 3] as $m29Tier) {
            $m29Line = $priceCalculation[$m29Method][$m29Tier]['individual'][$m29OrderNo]
                ?? $priceCalculation[$m29Method][$m29Tier]['individual'][(string) $m29OrderNo]
                ?? null;
            if (!$m29Line) {
                continue;
            }
            $m29Base = (float) ($m29Line['main_total'] ?? 0);
            $m29Qty = (float) ($m29Line['qty'] ?? 0);
            if ($m29Qty <= 0) {
                $m29Qty = (float) ($qty[$m29Tier - 1] ?? 0);
            }
            $m29Premium = $m29Base + (($m29Base / 100) * (float) getPercentageOfPrice($m29Base, 0));
            $m29Unit = $m29Qty > 0 ? round($m29Premium / $m29Qty, 3) : 0;
            $m29Calculated = round((float) ($order_detail->{'actual_cost' . $m29Tier} ?? 0), 3);
            $m29Rows[$m29Tier] = [
                'product' => $m29Qty > 0 ? round($m29Base / $m29Qty, 3) : 0,
                'unit' => $m29Unit,
                'total' => round($m29Premium, 0),
                'id' => $priceCalculation[$m29Method][$m29Tier]['id'] ?? null,
                'calculated' => $m29Calculated,
                'cheaper' => $m29Calculated > 0 && $m29Unit > 0 && $m29Unit < $m29Calculated,
            ];
        }
    }
@endphp
@if(checkUserRoles('admin') && $m29Method && count(array_filter($m29Rows)))
    @foreach(['product' => 'ColorWing Folding Product Cost:', 'unit' => 'ColorWing Folding Unit Cost:', 'total' => 'ColorWing Folding Total Price:'] as $m29Field => $m29Label)
        <tr>
            <td style="background: #eda6b9 !important;">
                <div class="col-md-12">
                    <div class="row">
                        <div class="col-md-6 col-xs-6 col-sm-6">
                            <h3 class="@if($m29Field === 'unit') colorwing-folding-unit-label @endif @if($m29Field === 'unit' && collect($m29Rows)->contains(function ($row) { return !empty($row['cheaper']); })) colorwing-cheaper @endif"
                                style="display: flex;justify-content: end;font-size: 20px;">{{ $m29Label }}</h3>
                        </div>
                        @foreach([1, 2, 3] as $m29Tier)
                            <div class="col-md-2 col-xs-2 col-sm-2" style="display: flex; align-items: center; gap: 6px;">
                                <input type="text"
                                       class="form-control @if($m29Field === 'unit') colorwing-folding-unit @endif @if($m29Field === 'unit' && !empty($m29Rows[$m29Tier]['cheaper'])) colorwing-cheaper @endif"
                                       readonly
                                       @if($m29Field === 'unit')
                                           data-tier="{{ $m29Tier }}"
                                           data-calculated="{{ $m29Rows[$m29Tier]['calculated'] ?? 0 }}"
                                       @endif
                                       value="{{ $m29Rows[$m29Tier][$m29Field] ?? 0 }}"
                                       placeholder="Tier {{ $m29Tier }}">
                                @if($m29Field === 'product' && !empty($m29Rows[$m29Tier]['id']))
                                    <a style="text-decoration: none; height: 34px; background-color: grey; flex: 0 0 auto;"
                                       target="_blank" class="btn btn-success"
                                       title="Open ColorWing Folding plan, Tier {{ $m29Tier }}"
                                       href="{{ url('admin/show_plan') }}/{{ $m29Rows[$m29Tier]['id'] }}">
                                        <i class="voyager-eye"></i>
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </td>
        </tr>
    @endforeach
@endif
@once
    <style>
        @keyframes colorwingLabelTextBlink {
            0%, 100% { color: #15803d; }
            50% { color: #86efac; }
        }
        input.colorwing-folding-unit.colorwing-cheaper {
            background-color: #fff !important;
            color: #15803d !important;
            font-weight: 900 !important;
            animation: colorwingLabelTextBlink 0.8s ease-in-out infinite;
        }
        h3.colorwing-folding-unit-label.colorwing-cheaper {
            background: transparent !important;
            color: #15803d !important;
            font-weight: 900 !important;
            animation: colorwingLabelTextBlink 0.8s ease-in-out infinite;
        }
    </style>
    <script>
        (function () {
            function markColorWingCheaper() {
                var projects = {};
                document.querySelectorAll('.colorwing-folding-unit').forEach(function (colorwing) {
                    var tier = colorwing.getAttribute('data-tier');
                    var project = colorwing.closest('tr.count') || document;
                    var calc = project.querySelector('.calculated-unit-price[data-number="' + tier + '"]');
                    var calcVal = calc && String(calc.value).trim() !== ''
                        ? parseFloat(calc.value)
                        : parseFloat(colorwing.getAttribute('data-calculated'));
                    var colorwingVal = parseFloat(colorwing.value);
                    var cheaper = isFinite(calcVal) && calcVal > 0 && isFinite(colorwingVal) && colorwingVal > 0 && colorwingVal < calcVal;
                    colorwing.classList.toggle('colorwing-cheaper', cheaper);
                    var key = project.id || 'page';
                    if (!projects[key]) {
                        projects[key] = { el: project, cheaper: false };
                    }
                    if (cheaper) {
                        projects[key].cheaper = true;
                    }
                });
                Object.keys(projects).forEach(function (key) {
                    var label = projects[key].el.querySelector('.colorwing-folding-unit-label');
                    if (label) {
                        label.classList.toggle('colorwing-cheaper', projects[key].cheaper);
                    }
                });
            }
            document.addEventListener('DOMContentLoaded', markColorWingCheaper);
            document.addEventListener('change', function (e) {
                if (e.target && e.target.classList && e.target.classList.contains('calculated-unit-price')) {
                    markColorWingCheaper();
                }
            });
        })();
    </script>
@endonce
