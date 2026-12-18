@php
    $department = $department ?? '';
@endphp

@forelse(($user ?? collect()) as $index => $dt)
    @php
        $keybiotech = $dt->biotech_employee_id;
        $emp = ($keybiotech && isset($employee->$keybiotech)) ? $employee->$keybiotech : null;
        $isCeo = $department === 'ceo';
        $isHead = !$isCeo && $department !== 'other' && $index === 0;
        $linked = !empty($keybiotech) && $emp;
    @endphp
    <tr class="{{ ($isCeo || $isHead) ? 'bse-row-head' : '' }}" data-user-id="{{ $dt->id }}">
        <td>{{ $index + 1 }}</td>
        <td>
            <div class="bse-user-name">
                {{ $dt->name }}
                @if($isCeo)
                    <span class="bse-tag">CEO</span>
                @elseif($isHead)
                    <span class="bse-tag">Head</span>
                @endif
            </div>
            @if(!empty($dt->real_name))
                <div class="bse-user-real">{{ $dt->real_name }}</div>
            @endif
            <div class="bse-user-email">{{ $dt->email }}</div>
        </td>
        <td>
            @if($linked)
                <span class="bse-code">{{ $emp->emp_id ?? ($dt->emp_code ?? '—') }}</span>
            @else
                <span class="bse-muted">Not linked</span>
            @endif
        </td>
        <td>
            @if($linked)
                <span class="bse-emp-linked">
                    {{ trim(($emp->f_name ?? '') . ' ' . ($emp->l_name ?? '')) }}
                </span>
            @else
                <span class="bse-muted">Waiting for Biotech link…</span>
            @endif
        </td>
        <td class="text-right">
            <select class="form-control changestatus select2"
                    name="changestatus"
                    data-user-id="{{ $dt->id }}"
                    style="width: 100%; min-width: 220px;">
                <option value="">Please Select</option>
                <option value="0" data-code="0" @if(empty($dt->biotech_employee_id)) selected @endif>Not Confirm</option>
                @foreach($employee as $empOption)
                    @if(!is_object($empOption) || !isset($empOption->id))
                        @continue
                    @endif
                    <option value="{{ $empOption->id }}"
                            @if((string) $dt->biotech_employee_id === (string) $empOption->id) selected @endif
                            data-code="{{ $empOption->id }}">
                        {{ $empOption->emp_id }} || {{ $empOption->f_name }} {{ $empOption->l_name }}
                    </option>
                @endforeach
            </select>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="5" class="text-center bse-empty">No users in this department.</td>
    </tr>
@endforelse
