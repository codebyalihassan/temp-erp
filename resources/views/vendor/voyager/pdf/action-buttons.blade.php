@php
    $currentPdfLastActivity = $pdf->designerPdfLogLast;
    $v6Agreement = $pdf->artworkSignatureAgreements()
        ->where('spec_snapshot->document_layout', App\Services\ZohoSign\V6ProofAgreementDocument::LAYOUT_VERSION)
        ->latest('id')
        ->first();
    $v6Active = $v6Agreement && in_array($v6Agreement->status, [
        App\Models\ArtworkSignatureAgreement::PENDING,
        App\Models\ArtworkSignatureAgreement::CREATING,
        App\Models\ArtworkSignatureAgreement::OUT_FOR_SIGNATURE,
    ], true);
@endphp
<div class="dropdown">
    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
        <span class="caret"></span></button>
    <ul class="dropdown-menu">
        @if (!checkUserRoles('sales') || hasRecordViewAccess($pdf->user_id,$pdf->customer))
            @php
                $new1 = $pdf->detail_id ? '?new=1' : '';
                $fileCount = $pdf->file_versions;
            @endphp

            @if ($pdf->design_type == 'Design_Manual')
                {!! buttonDynamic(url("admin/pending-designs/{$pdf->serial}"), 'View', 'red', 'voyager-eye', '') !!}
            @endif
            @if (checkUserRoles('admin', 'Designer'))
                <li>
                    <button type="button" class="btn btn-sm btn-info view-spell-logs"
                        style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;"
                        data-artwork-id="{{ $pdf->id }}" data-artwork-serial="{{ $pdf->serial }}"
                        data-toggle="modal" data-target="#spellCheckLogsModal" data-html="true">
                        <i class="voyager-eye"></i> Spell Checker
                    </button>
                </li>
                <li>
                    <a href="{{ url('admin/spell-checkers?artwork_ref=' . $pdf->serial . '&id=' . $pdf->id) }}"
                        class="btn btn-sm btn-success"
                        style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;">
                        <i class="voyager-play"></i> Run Spell Check
                    </a>
                </li>
            @endif
            @if (checkUserRoles('admin') && (!empty($pdf->b_artwork_file) || !empty($pdf->file)))
                <li>
                    <button type="button" class="btn btn-sm btn-warning kw-scan-btn"
                        style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;"
                        data-serial="{{ $pdf->serial }}"
                        data-artwork="{{ $pdf->b_artwork_file ?: $pdf->file }}"
                        data-url="{{ url('admin/artwork-keyword-scan/' . $pdf->id) }}">
                        <i class="voyager-search"></i> Scan Keywords
                    </button>
                </li>
            @endif
            @if (checkUserRoles('admin', 'developer') && !empty($pdf->file))
                <li>
                    <button type="button" class="btn btn-sm btn-success docuseal-send-proof"
                        style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;"
                        data-url="{{ route('admin.docuseal.proofs.send', $pdf->serial) }}"
                        data-email="{{ optional($pdf->customer)->email }}"
                        data-name="{{ optional($pdf->customer)->company_name ?: optional($pdf->customer)->name }}">
                        <i class="voyager-paper-plane"></i><span> Send Specs + Proof to DocuSeal</span>
                    </button>
                </li>
            @endif
            @if(checkUserRoles('admin') && $pdf->status == 1)
                <li>
                    <button type="button" class="btn btn-sm btn-info view_image"
                        style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;"
                        data-src="{{ $pdf->proof }}">
                        <i class="voyager-eye"></i> View Client Approval
                    </button>
                </li>
            @endif

            @if ($pdf->status != 1 && $pdf->status != 4)
                @if (checkUserRoles('admin') && (int) $pdf->status === 0 && (int) $pdf->sale_rep_approvel === 1 && !empty($pdf->file) && (int) $pdf->ap_status < 2)
                    <li>
                        <a href="{{ $v6Active ? route('admin.zoho-sign.status') : route('admin.pdfs.approve-v6', ['id' => $pdf->id]) }}" target="_blank" rel="noopener noreferrer"
                            class="btn btn-sm {{ $v6Active ? 'btn-info' : 'btn-success' }}"
                            style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;">
                            <i class="{{ $v6Active ? 'voyager-clock' : 'voyager-paper-plane' }}"></i>
                            <span>{{ $v6Active ? ' Zoho Sign: Awaiting Customer' : ' Send for Customer Approval (V6)' }}</span>
                        </a>
                    </li>
                    @if($v6Agreement && !$v6Active)
                        <li>
                            <a href="{{ route('admin.zoho-sign.status') }}" target="_blank" rel="noopener noreferrer"
                                class="btn btn-sm btn-default"
                                style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;">
                                <i class="voyager-info-circled"></i><span> Last Zoho Status: {{ str_replace('_', ' ', $v6Agreement->status) }}</span>
                            </a>
                        </li>
                    @endif
                @endif
                @if (checkUserRoles('developer') && (int) $pdf->status === 0 && (int) $pdf->sale_rep_approvel === 1 && !empty($pdf->file) && (int) $pdf->ap_status < 2)
                    @php
                        $developerAgreements = [
                            'V2' => [null, 'admin.pdfs.approve-v2'],
                            'V3' => [\App\Services\ZohoSign\V3ProofAgreementDocument::LAYOUT_VERSION, 'admin.pdfs.approve-v3'],
                            'V4' => [\App\Services\ZohoSign\V4ProofAgreementDocument::LAYOUT_VERSION, 'admin.pdfs.approve-v4'],
                            'V5' => [\App\Services\ZohoSign\V5ProofAgreementDocument::LAYOUT_VERSION, 'admin.pdfs.approve-v5'],
                        ];
                        $activeAgreementStatuses = [
                            App\Models\ArtworkSignatureAgreement::PENDING,
                            App\Models\ArtworkSignatureAgreement::CREATING,
                            App\Models\ArtworkSignatureAgreement::OUT_FOR_SIGNATURE,
                        ];
                    @endphp
                    @foreach ($developerAgreements as $versionLabel => [$layoutVersion, $routeName])
                        @php
                            $versionAgreement = $layoutVersion
                                ? $pdf->artworkSignatureAgreements()->where('spec_snapshot->document_layout', $layoutVersion)->latest('id')->first()
                                : null;
                            $versionActive = $versionAgreement && in_array($versionAgreement->status, $activeAgreementStatuses, true);
                        @endphp
                        <li>
                            <a href="{{ $versionActive ? route('admin.zoho-sign.status') : route($routeName, ['id' => $pdf->id]) }}" target="_blank" rel="noopener noreferrer"
                                class="btn btn-sm {{ $versionActive ? 'btn-info' : 'btn-success' }}"
                                style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;">
                                <i class="{{ $versionActive ? 'voyager-clock' : 'voyager-paper-plane' }}"></i>
                                <span>{{ $versionActive ? ' '.$versionLabel.' Zoho Sign: Awaiting Customer' : ' Send for Customer Approval ('.$versionLabel.')' }}</span>
                            </a>
                        </li>
                        @if($versionAgreement && !$versionActive)
                            <li>
                                <a href="{{ route('admin.zoho-sign.status') }}" target="_blank" rel="noopener noreferrer"
                                    class="btn btn-sm btn-default"
                                    style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;">
                                    <i class="voyager-info-circled"></i><span> {{ $versionLabel }} Last Zoho Status: {{ str_replace('_', ' ', $versionAgreement->status) }}</span>
                                </a>
                            </li>
                        @endif
                    @endforeach
                @endif
                @if (checkUserRoles('admin', 'Designer'))
                    @if ($tab == 'progress' && $pdf->designer_name == $user->id)
                        {!! buttonDynamic(url("admin/pdfs/{$pdf->serial}/edit"), 'Add File', 'darkgray', 'voyager-plus', '') !!}
                    @endif
                    @if (checkUserRoles('admin'))
                        {!! buttonDynamic(url("admin/pdfs/{$pdf->serial}/edit"), 'Edit', 'blue', 'voyager-edit', '') !!}
                    @endif
                @endif

                @if (
                    ($pdf->status == 0 || $pdf->status == 3) &&
                        $pdf->design_status == 0 &&
                        checkUserRoles('sales') &&
                        $pdf->design_type == 'Design_Manual')
                    {!! buttonDynamic(url("admin/pdfs/{$pdf->serial}/edit"), 'Edit', 'blue', 'voyager-edit', '') !!}
                @endif
                @if ($pdf->showApproveBtn)
                    <li>
                        <button data-url='{{ url("admin/pdfs/{$pdf->serial}/approve") }}'
                            class="btn btn-success  approveArtwork"
                            style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 100%;margin: 1px;margin-left: 1px;text-align: justify;"
                            data-toggle="modal" data-target="#approvePdfModal">
                            <i class="voyager-eye"></i><span> Approve</span>
                        </button>
                    </li>
                @endif
            @endif
            @if ($fileCount)
                <button data-count="{{ $fileCount }}" data-serial="{{ $pdf->serial }}" class="btn btn-danger downloadButton"
                    style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 94%;margin: 1px;margin-left: 6px;text-align: justify;"
                    data-toggle="modal" data-target="#downloadFileModal" onclick="handelDownloadFile(this)">
                    Download
                </button>
            @endif
            @if ($pdf->showRevisionButton)
                <button class="btn btn-warning"
                    style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 94%;margin: 1px;margin-left: 6px;text-align: justify;"
                    data-toggle="modal" data-target="#revisionModal" data-serial="{{ $pdf->serial }}" onclick="handelRevisionModal(this)">
                    Revision
                </button>
            @endif
            @if ($pdf->showApproveSkuNameBtn)
                <a href='{{ url("admin/pdfs/{$pdf->serial}/approve/sku_names") }}' class="btn btn-primary  des"
                    style="text-decoration: none;font-size: 12px;padding: 4px 7px;width: 94%;margin: 1px;margin-left: 6px;text-align: justify;">
                    <i class="voyager-edit"></i><span>Approve SKU Names</span>
                </a>
            @endif
        @endif
    </ul>
</div>
