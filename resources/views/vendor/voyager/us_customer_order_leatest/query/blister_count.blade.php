@if ($key == 'Extra Finishes')
    @php $blisterCountName = $subcategory->id == 47 ? 'blister_count' : 'mold_count'; @endphp
    @if ($subcategory->id == 47 || $subcategory->id == 166)
        <div class="checkbox parentdiv" style="display: flex; align-items: center; margin-bottom: 5px;">
            @php
                $oldBlisterCt = $lastVersion->$blisterCountName ?? 0;
                $blisterColor =
                    $oldBlisterCt && $oldBlisterCt != $order_detail->$blisterCountName
                        ? ($oldBlisterCt > $order_detail->$blisterCountName
                            ? 'green'
                            : 'red')
                        : null;
            @endphp
            <label @if ($oldBlisterCt) title="{{ $oldBlisterCt }}CT" @endif
                style="margin-right: 10px; @if ($blisterColor) color: {{ $blisterColor }} @endif">Blister
                Count</label>
            <select class="form-control select2" name="{{ $blisterCountName }}[]"
                @if (@$createOrEditPage) required @else disabled @endif
                style="width: auto; margin-top: -7px; margin-left: 10px;">
                <option value="">Select Option</option>
                @for ($i = 1; $i <= 30; $i++)
                    <option value="{{ $i }}" @if (@$order_detail->$blisterCountName == $i) selected @endif>
                        {{ $i }}CT</option>
                @endfor
            </select>
        </div>
    @endif
@endif
