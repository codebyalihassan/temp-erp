<div class="dropdown">
    <button class="btn dropdown-toggle" type="button" data-toggle="dropdown">Actions
        <span class="caret"></span></button>
    <ul class="dropdown-menu">
        <li>
            <a href='{{ url("admin/pdfs/{$artwork->serial}/view_order") }}' class="btn btn-success">View Order</a>
        </li>
        @if (checkUserRoles('design-manager', 'admin') &&
                @$artwork->usCustomerOrder &&
                !empty(@$artwork->usCustomerOrder->old_order_no))
            <li>
                <button type="button" class="btn btn-warning reorder-info-btn"
                    data-id="{{ $artwork->usCustomerOrder->id }}"
                    data-old-order-no="{{ $artwork->usCustomerOrder->old_order_no }}"
                    data-remarks="{{ $artwork->usCustomerOrder->duplicate_remarks }}"
                    style="background-color: #ffc107; color: #212529;">
                    Re-Order Info
                </button>
            </li>
        @endif
        <li>
            <button data-serial='{{ $artwork->serial }}' class="btn btn-danger pdfFileVersionBtn">Download Design
                File</button>
        </li>
        @if (checkUserRoles('developer'))
            <li>
                <a href='{{ url("admin/dynamic-qr-codes/{$artwork->serial}") }}' class="btn btn-info"
                    style="background-color: #00bcd4;">QR Generate</a>
            </li>
            {{-- @php
                $qrRecord = \App\DynamicQrCode::where('order_id', @$artwork->usCustomerOrder->ref_order_id)->first();
                $qrContent = null;
                if ($qrRecord) {
                    $encryptedSkuId = $qrRecord->encrypted_sku_id ? '/' . $qrRecord->encrypted_sku_id : '';
                    $qrContent =
                        "https://dynamic-qr-frontend-eight.vercel.app/qrcode/{$artwork->customer_id}/{$qrRecord->encrypted_order_id}" .
                        $encryptedSkuId;
                }
            @endphp
            @if ($qrRecord)
                <li>
                    <a href="javascript:void(0)" class="btn btn-success download-qr-svg-btn-action"
                        data-content="{{ $qrContent }}" data-serial="{{ $artwork->serial }}"
                        data-order-no="{{ @$artwork->usCustomerOrder->order_ref }}"
                        style="background-color: #28a745;">Download QR SVG</a>
                </li>
            @endif --}}
        @endif
        @if (checkUserRoles('admin', 'create_combination') &&
                @$artwork->usCustomerOrder &&
                @$artwork->usCustomerOrder->queryDetail->type == 1 &&
                empty(@$artwork->usCustomerOrder->combination_id))
            <li>
                <a href="javascript:void(0)" class="btn btn-success create-combination-btn"
                    data-order-id="{{ $artwork->usCustomerOrder->id }}"
                    onclick="return window.__createCombinationFromProduction ? window.__createCombinationFromProduction(this) : true;"
                    style="background-color:#6f42c1;">
                    Create Combination
                </a>
            </li>
        @endif
        @if (
            checkUserRoles('create_combination', 'developer') &&
                @$artwork->usCustomerOrder &&
                @$artwork->usCustomerOrder->queryDetail->type == 1 &&
                (int) @$artwork->usCustomerOrder->facility_id === 4 &&
                empty(@$artwork->usCustomerOrder->color_wing_order_id)
        )
            <li>
                <a href="javascript:void(0)" class="btn btn-success send-order-to-colorwing-folding-btn"
                    data-order-id="{{ $artwork->usCustomerOrder->id }}"
                    style="background-color:#0d6efd;">
                    Send to Colorwing Folding
                </a>
            </li>
        @endif
        @if (!checkUserRoles('manager'))
            @if ($artwork->ap_status < 2 || checkUserRoles('admin'))
                @if (!$artwork->cloud_source_file)
                    <li>
                        <button data-id="{{ $artwork->id }}" data-product="{{ $artwork->usCustomerOrder->image }}"
                            data-action="{{ @$artwork->ap_status }}"
                            style="background-color: #17a2b8;" class="btn btn-success upload-server-cloud">
                            Upload Artwork Cloud
                        </button>
                    </li>
                @endif
                {{-- @if (!$artwork->server_source_file)
                    <li>
                        <button data-id="{{ $artwork->id }}" data-action="{{ @$artwork->ap_status }}"
                            style="background-color: #17b8ab;" class="btn btn-success upload-server">
                            Upload Artwork Server
                        </button>
                    </li>
                @endif
                @if (checkUserRoles('admin') && $artwork->change_artwork_status == 0 && $artwork->ap_status != 2)
                    li>
                                            <a href='{{ url("admin/productions/{$artwork->serial}/edit") }}'
                                                class="btn btn-success" style="background-color: #144981;">
                                                Artwork Change Request
                                            </a>
                                        </li>
                @endif --}}
                @if ($artwork->cloud_source_file)
                    <li>
                        <button data-id="{{ $artwork->id }}" data-action="{{ @$artwork->ap_status }}"
                            style="background-color: #601481;" class="btn btn-success remove-production-files">
                            Remove Production File
                        </button>
                    </li>
                @endif
            @endif
            @if (checkUserRoles('design-manager', 'admin') &&
                    $artwork->ap_status == 2 &&
                    @$artwork->usCustomerOrder->new_status == 0)
                <li>
                    <button data-id="{{ $artwork->serial }}" data-order="{{ @$artwork->usCustomerOrder->order_ref }}"
                        data-action="{{ @$artwork->ap_status }}" style="background-color: #148169;"
                        class="btn btn-success reverse-qc-btn">
                        Reverse QC
                    </button>
                </li>
            @endif
            @if (checkUserRoles('design-manager', 'admin', 'qac') &&
                    (int) $artwork->ap_status === 2 &&
                    (int) @$artwork->usCustomerOrder->new_status === 0 &&
                    @$artwork->usCustomerOrder->colorwing_route === null)
                <li>
                    <button type="button" class="btn btn-success mark-colorwing-route-btn"
                        data-id="{{ $artwork->id }}"
                        data-order-ref="{{ @$artwork->usCustomerOrder->order_ref }}"
                        data-job="{{ $artwork->name }}"
                        data-customer="{{ @$artwork->customer->company_name }}"
                        style="background-color: #0f766e;">
                        Colorwing?
                    </button>
                </li>
            @endif
            @if ((int) @$artwork->usCustomerOrder->colorwing_route === 1)
                <li>
                    <span class="btn btn-success" style="background-color: #0f766e; opacity: 1; cursor: default;">
                        Going to Colorwing
                    </span>
                </li>
            @elseif (@$artwork->usCustomerOrder->colorwing_route !== null && (string) @$artwork->usCustomerOrder->colorwing_route === '0')
                <li>
                    <span class="btn btn-default" style="cursor: default;">Not Colorwing</span>
                </li>
            @endif
            @if (checkUserRoles('developer') &&
                    (int) @$artwork->usCustomerOrder->colorwing_dev_pending === 1 &&
                    empty($artwork->usCustomerOrder->colorwing_dev_cleared_at))
                <li>
                    <div style="padding: 6px 12px; font-size: 12px; max-width: 220px; white-space: normal;">
                        <strong>{{ @$artwork->usCustomerOrder->colorwing_auto_status === 'sent' ? 'Sent to Colorwing' : 'Colorwing send failed' }}</strong>
                        @if (!empty($artwork->usCustomerOrder->colorwing_auto_message))
                            <div>{{ $artwork->usCustomerOrder->colorwing_auto_message }}</div>
                        @endif
                    </div>
                    <button type="button" class="btn btn-warning clear-colorwing-pending-btn"
                        data-id="{{ $artwork->id }}"
                        data-order-ref="{{ @$artwork->usCustomerOrder->order_ref }}">
                        Clear
                    </button>
                </li>
            @endif
            @if (checkUserRoles('design-manager', 'admin') &&
                    $artwork->ap_status != 2 && !empty($artwork->cloud_source_file) && !$artwork->canComplete)
                <li>
                    <button type="button" style="background-color: #148169;"
                        class="btn btn-success approve-reorder-btn"
                        data-pdf-id="{{ $artwork->id }}"
                        data-order-ref="{{ @$artwork->usCustomerOrder->order_ref }}"
                        data-job-name="{{ $artwork->name }}"
                        data-old-order-no="{{ @$artwork->usCustomerOrder->old_order_no }}"
                        data-old-order-ref="{{ @$artwork->usCustomerOrder->oldOrder->order_ref }}"
                        data-remarks="{{ @$artwork->usCustomerOrder->duplicate_remarks }}">
                        Approve Re-Order Info
                    </button>
                </li>
            @endif
        @endif
        @if (checkUserRoles('developer') && (!empty($artwork->file) || !empty($artwork->cloud_source_file)))
            <li>
                <a href="{{ url("admin/productions/{$artwork->id}/compare-qrs") }}" target="_blank"
                    class="btn btn-primary" style="background: linear-gradient(135deg, #2563eb, #7c3aed); border: none;">
                    Compare QRs
                </a>
            </li>
        @endif
        @if (!empty($hasDynamicQrs) && checkUserRoles('developer'))
            <li>
                @if ((int) $artwork->qr_verify === 1)
                    <button type="button" class="btn btn-success" disabled
                        style="background-color: #16a34a; opacity: 1;">
                        <i class="voyager-check"></i> QRs Verified
                    </button>
                @else
                    <button type="button"
                        class="btn btn-warning verify-qr-btn"
                        data-id="{{ $artwork->id }}"
                        data-order-ref="{{ @$artwork->usCustomerOrder->order_ref }}"
                        style="background-color: #f59e0b; color: #111827;">
                        <i class="voyager-check"></i> Verify QRs
                    </button>
                @endif
            </li>
        @endif
        @if (($artwork->usCustomerOrder->image == 166 && checkUserRoles('design-manager', 'admin')) || checkUserRoles('developer'))
            <li>
                <button type="button" data-id="{{ $artwork->id }}"
                    class="btn btn-success assign-mold-stock-btn" style="background-color: #148169;">
                    Assign Mold Stock
                </button>
            </li>
        @endif
        @if (checkUserRoles('developer'))
            @php
                $hasStripDetails = !empty($artwork->strip_length) || !empty($artwork->strip_width) || !empty($artwork->no_of_strips);
            @endphp
            <li>
                <button type="button"
                    class="btn btn-success add-strip-details-btn"
                    data-id="{{ $artwork->id }}"
                    data-order-no="{{ @$artwork->usCustomerOrder->order_ref ?: $artwork->serial }}"
                    style="background-color: #0d9488;">
                    {{ $hasStripDetails ? 'Edit Strip Details' : 'Add Strip Details' }}
                </button>
            </li>
        @endif
        @if(checkUserRoles('admin','design-manager'))
        <li>
            <button data-id="{{ $artwork->id }}" data-action="{{ @$artwork->ap_status }}"
                style="background-color: #e67e22;" class="btn btn-success upload-colorwing-design-file">
                Update Colorwing Design File
            </button>
        </li>
        @endif
        @if (
            checkUserRoles('admin', 'design-manager') && $artwork->artwork
            && 
                @$artwork->usCustomerOrder &&
                !empty(@$artwork->usCustomerOrder->color_wing_order_id)
        )
            <li>
                <button type="button"
                    data-id="{{ $artwork->id }}"
                    data-color-wing-order-id="{{ $artwork->usCustomerOrder->color_wing_order_id }}"
                    style="background-color: #16a34a;"
                    class="btn btn-success sync-colorwing-design-skus-file">
                    Sync with Colorwing
                </button>
            </li>
        @endif
    </ul>
</div>
