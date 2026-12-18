@foreach($weeklyPos as $weeklyPo)
    <tr>
        <td>{{ $weeklyPo->ref_no }}</td>
        <td>
            {{ date('M d, Y', strtotime($weeklyPo->date)) }} 
        </td>
        <td>
            <strong>${{ number_format($weeklyPo->total ?? 0, 2) }}</strong>
        </td>
        <td class="text-right">
            <a href="/admin/invoice-weekly-pos/{{ $weeklyPo->id }}/pdf" target="_blank" class="btn btn-sm btn-success">
                <i class="voyager-file-text"></i> View P.O
            </a>
            <button type="button" class="btn btn-sm btn-primary view-details-btn" data-id="{{ $weeklyPo->id }}">
                <i class="voyager-eye"></i> View
            </button>
        </td>
    </tr>
@endforeach

@if($weeklyPos->isEmpty())
    <tr>
        <td colspan="5" class="text-center">No records found</td>
    </tr>
@endif

