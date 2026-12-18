<div class="dropdown">
    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
        <span class="caret"></span></button>
    <ul class="dropdown-menu">
        @if ($pdf->send_to_dieline != 7)
            @if ($pdf->send_to_dieline == 2 && checkUserRoles('admin', 'dieline'))
                {!! buttonDynamic(url("admin/pending-dielines/{$pdf->serial}/edit"), 'Add Die', '#0892bf', 'voyager-plus', '') !!}
            @endif
            @if (in_array($pdf->send_to_dieline, [3, 4]) && $pdf->approve_duplicate != 1 && checkUserRoles('admin', 'dieline'))
                {!! buttonDynamic(url("admin/die_pdf/{$pdf->serial}"), 'Add Die Pdf', 'blue', 'voyager-plus', '') !!}
            @endif
            @if (checkUserRoles('admin'))
                {!! buttonDynamic(url("admin/pending-dielines/{$pdf->serial}/edit"), 'Edit', '#0892bf', 'voyager-edit', '') !!}
            @endif
            {{--  @if ($pdf->send_to_dieline < 3)
                        @if (checkUserRoles('admin', 'sales'))
                            {!! buttonDynamic(url("admin/create-manual-design/{$pdf->serial}"), 'Create Manual Design', '#28a745', 'voyager-plus', '') !!}
                        @endif
                        @endif --}}
            @if (@$pdf->product != null)
                {!! buttonDynamic(url("admin/pending-dielines/{$pdf->serial}"), 'View Dieline', '#519d23', 'voyager-eye', '') !!}
            @endif
            @if ($pdf->send_to_dieline == 5 && checkUserRoles('admin', 'sales'))
                <li>
                    <button data-url='{{ url("admin/pdfs/{$pdf->serial}/approve") }}'
                        class="btn btn-success approveArtwork"
                        style="text-decoration: none;font-size: 12px;padding: 3px 20px;margin-top: 1px;margin-bottom: -4px;background: #2ea58a;margin-left: -1px;"
                        data-toggle="modal" data-target="#approvePdfModal">
                        <i class="voyager-eye"></i><span> Approve</span>
                    </button>
                </li>
            @endif

            @if (in_array($pdf->send_to_dieline, [3, 4, 5]) && checkUserRoles('admin', 'dieline'))
                @if ($pdf->dxf_file1 != null)
                    {!! buttonDynamic(
                        url("admin/download-dxf/{$pdf->serial}/1"),
                        'Download Die 1',
                        'red',
                        'voyager-download',
                        'target="_blank"',
                    ) !!}
                @endif
                @if ($pdf->dxf_file2 != null)
                    {!! buttonDynamic(
                        url("admin/download-dxf/{$pdf->serial}/2"),
                        'Download Die 2',
                        'red',
                        'voyager-download',
                        'target="_blank"',
                    ) !!}
                @endif
                @if ($pdf->dxf_file3 != null)
                    {!! buttonDynamic(
                        url("admin/download-dxf/{$pdf->serial}/3"),
                        'Download Die 3',
                        'red',
                        'voyager-download',
                        'target="_blank"',
                    ) !!}
                @endif
            @endif
        @endif
    </ul>
</div>
