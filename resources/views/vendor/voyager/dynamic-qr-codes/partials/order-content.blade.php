<input type="hidden" id="current-customer-id" value="{{ $order->customer_id }}">
<input type="hidden" id="current-order-id" value="{{ $order->ref_order_id ?? $order->id }}">
<input type="hidden" id="current-real-id" value="{{ $order->id }}">
<input type="hidden" id="current-serial" value="{{ $order->serial }}">
<input type="hidden" id="current-order-ref" value="{{ $order->order_ref }}">

<div class="row">
    <div class="col-md-12">
        <!-- Detailed Order Information -->
        <div class="panel panel-bordered" style="border-radius: 15px; overflow: hidden; box-shadow: 0 4px 25px rgba(0,0,0,0.06); margin-bottom: 15px; border: none; border-top: 5px solid #3b82f6;">
            <div class="panel-body" style="padding: 20px 25px;">
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <i class="voyager-list" style="font-size: 20px; color: #3b82f6; margin-right: 12px;"></i>
                    <h3 style="margin: 0; font-size: 18px; font-weight: 800; color: #1e293b;">Order Details</h3>
                </div>

                <div class="detail-grid">
                    <!-- Left Column -->
                    <div class="detail-card">
                        <div class="detail-card-icon"><i class="voyager-hash"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">Order No</span>
                            <span class="detail-card-value">{{ $order->order_ref }}</span>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="detail-card-icon" style="background: #fdf2f8; color: #ec4899;"><i class="voyager-folder"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">Project No</span>
                            <span class="detail-card-value">{{ $order->project_no }}</span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <div class="detail-card-icon" style="background: #f0fdf4; color: #22c55e;"><i class="voyager-smile"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">Customer Name</span>
                            <span class="detail-card-value">{{ $order->customer_name }}</span>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="detail-card-icon" style="background: #f0f9ff; color: #0ea5e9;"><i class="voyager-person"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">Customer ID</span>
                            <span class="detail-card-value">{{ $order->customer_id }}</span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <div class="detail-card-icon" style="background: #faf5ff; color: #a855f7;"><i class="voyager-documentation"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">Job Name</span>
                            <span class="detail-card-value">{{ $order->job_name }}</span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <div class="detail-card-icon" style="background: #faf5ff; color: #a855f7;"><i class="voyager-documentation"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">Product</span>
                            <span class="detail-card-value">{{ $order->product }}</span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <div class="detail-card-icon" style="background: #f5f3ff; color: #8b5cf6;"><i class="voyager-box"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">Material</span>
                            <span class="detail-card-value">{{ $order->material }}</span>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="detail-card-icon" style="background: #f0fdfa; color: #14b8a6;"><i class="voyager-edit"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">Dimensions</span>
                            <span class="detail-card-value">{{ $order->dimensions ?? 'N/A' }}</span>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="detail-card-icon" style="background: #fffbeb; color: #f59e0b;"><i class="voyager-settings"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">Finishing</span>
                            <span class="detail-card-value">{{ $order->finishing }}</span>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="detail-card-icon" style="background: #ecfdf5; color: #10b981;"><i class="voyager-lightbulb"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">Extra Finishes</span>
                            <span class="detail-card-value">{{ $order->extra_finishes ?: 'None' }}</span>
                        </div>
                    </div>


                    <div class="detail-card">
                        <div class="detail-card-icon" style="background: #fff7ed; color: #f97316;"><i class="voyager-watch"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">Turnaround Time</span>
                            <span class="detail-card-value">{{ $order->turnaround_time }}</span>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="detail-card-icon" style="background: #fef2f2; color: #ef4444;"><i class="voyager-categories"></i></div>
                        <div class="detail-card-info">
                            <span class="detail-card-label">No of SKUs</span>
                            <span class="detail-card-value">{{ $order->noOfSku }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- QR Generator Card -->
        <div class="panel panel-bordered"
            style="border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: none;">
            <div class="panel-body" style="padding: 30px;">
                <div class="qr-header" style="display: flex; align-items: center; margin-bottom: 30px;">
                    <div class="qr-icon"
                        style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 15px; border-radius: 12px; margin-right: 20px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);">
                        <i class="voyager-paper-plane" style="font-size: 28px;"></i>
                    </div>
                    <div>
                        <h4 style="margin: 0; font-weight: 800; color: #1e293b; font-size: 20px;">QR Code Generator
                        </h4>
                        <p style="margin: 5px 0 0; color: #64748b; font-size: 14px;" id="qr-subtitle">
                            @if ($existingQrs->count() > 0)
                                <i class="voyager-check-circle" style="color: #10b981;"></i> QR codes have already
                                been generated for this order.
                            @else
                                Select the type of QR code you want to generate for this order.
                            @endif
                        </p>
                    </div>
                </div>

                @if ($existingQrs->count() > 0)
                    @php
                        $skuWiseQrs = $existingQrs->filter(function ($qr) {
                            return !empty($qr->sku_id);
                        });
                        $isSkuWise = $skuWiseQrs->count() > 0;
                    @endphp
                    <div id="generated-view">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; gap: 12px; flex-wrap: wrap;">
                            <h5 style="font-weight: 700; color: #334155; margin: 0; border-left: 4px solid #10b981; padding-left: 10px;">
                                Generated QR Codes
                            </h5>
                            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                @if ($isSkuWise && checkUserRoles("developer"))
                                    <button type="button" id="download-all-sku-qr-btn"
                                        class="btn btn-primary btn-sm"
                                        data-order-ref="{{ $order->order_ref }}"
                                        style="border-radius: 8px; font-weight: 700; background: #3b82f6; border: none; padding: 8px 15px;">
                                        <i class="voyager-download"></i> DOWNLOAD ALL (ZIP)
                                    </button>
                                @endif
                                @if(checkUserRoles("developer") && @$_REQUEST['destroy'] == 1)
                                <button id="delete-qrs-btn" class="btn btn-danger btn-sm" style="border-radius: 8px; font-weight: 700; background: #ef4444; border: none; padding: 8px 15px;">
                                    <i class="voyager-trash"></i> DELETE & REGENERATE
                                </button>
                                @endif
                            </div>
                        </div>
                        <div class="row">
                            @foreach ($existingQrs as $qr)
                                @php
                                    $skuName = @$qr->sku->name ?? 'N/A';
                                    $zipFileName = !empty($qr->sku_id)
                                        ? ($qr->sku_id . ' - ' . $skuName . '.png')
                                        : null;
                                @endphp
                                <div class="col-md-4">
                                    <div class="qr-card"
                                        data-sku-id="{{ $qr->sku_id }}"
                                        data-sku-name="{{ $skuName }}"
                                        data-zip-filename="{{ $zipFileName }}"
                                        style="background: white; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; margin-bottom: 25px; transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
                                        <div
                                            style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                                            <p
                                                style="font-weight: 700; margin: 0; color: #1e293b; font-size: 15px;">
                                                @if ($qr->sku_id)
                                                    <span style="color: #3b82f6;">SKU:</span> {{ $qr->sku_id }} - {{ $skuName }}
                                                @else
                                                    <span style="color: #10b981;">Order Level</span>
                                                @endif
                                            </p>
                                            <span class="badge"
                                                style="background: #f1f5f9; color: #475569; font-weight: 600; text-transform: uppercase; font-size: 10px;">{{ $qr->qr_type }}</span>
                                        </div>
                                        <div class="qr-display-container"
                                            style="background: #f8fafc; padding: 20px; border-radius: 12px; display: flex; justify-content: center; align-items: center; border: 1px dashed #cbd5e1;">
                                            <div class="qr-display" id="qr-{{ $qr->id }}"></div>
                                        </div>
                                        @php
                                            $qrUrl = qrRedirectDomain()."/qrcode/{$qr->customer_id}/{$qr->encrypted_order_id}" . ($qr->encrypted_sku_id ? "/{$qr->encrypted_sku_id}" : "");
                                            $qrFilename = "Qr_{$qr->encrypted_order_id}" . ($qr->encrypted_sku_id ? "_{$qr->encrypted_sku_id}" : "");
                                        @endphp
                                        <div style="margin-top: 15px; font-size: 11px; word-break: break-all; color: #64748b; background: #f1f5f9; padding: 10px; border-radius: 8px; font-family: monospace;">
                                            {{ $qrUrl }}
                                        </div>
                                        <div style="display: flex; gap: 5px; margin-top: 15px;">
                                            <button class="btn btn-sm btn-primary download-qr"
                                                data-target="qr-{{ $qr->id }}"
                                                data-filename="{{ $qrFilename }}.png"
                                                style="flex: 1; border-radius: 8px; font-weight: 600; background: #3b82f6; border: none; padding: 8px; font-size: 12px;">
                                                <i class="voyager-download"></i> PNG
                                            </button>
                                            <button class="btn btn-sm btn-info download-svg"
                                                data-content="{{ $qrUrl }}"
                                                data-filename="{{ $qrFilename }}.svg"
                                                style="flex: 1; border-radius: 8px; font-weight: 600; background: #0ea5e9; border: none; padding: 8px; font-size: 12px;">
                                                <i class="voyager-download"></i> SVG
                                            </button>
                                            <button class="btn btn-sm btn-success copy-qr"
                                                data-target="qr-{{ $qr->id }}"
                                                style="flex: 1; border-radius: 8px; font-weight: 600; background: #10b981; border: none; padding: 8px; font-size: 12px;">
                                                <i class="voyager-copy"></i> Copy
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    @if(checkUserRoles("developer"))
                    <div class="qr-tabs" style="display: flex; background: #f1f5f9; border-radius: 12px; padding: 6px; margin-bottom: 30px; border: 1px solid #e2e8f0;">
                        <button class="btn qr-tab-btn active" data-target="order-qr" style="flex: 1; border: none; border-radius: 8px; padding: 10px; font-weight: 700; transition: all 0.2s;">Order Wise QR</button>
                        <button class="btn qr-tab-btn" data-target="sku-qr" style="flex: 1; border: none; border-radius: 8px; padding: 10px; font-weight: 700; transition: all 0.2s; background: transparent; color: #64748b;">SKU Wise QR</button>
                    </div>

                    <div id="order-qr-panel" class="tab-panel">
                        <div class="row">
                            <div class="col-md-10 col-md-offset-1 col-lg-8 col-lg-offset-2">
                                <div class="form-section" style="background: #ffffff; padding: 45px; border-radius: 24px; border: 1px solid #e2e8f0; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 10px 10px -5px rgba(0, 0, 0, 0.02); margin-top: 10px;">
                                    <div style="text-align: center; margin-bottom: 40px;">
                                        <h5 style="font-weight: 800; color: #1e293b; margin-bottom: 10px; font-size: 18px;">What would you like to encode?</h5>
                                        <p style="color: #64748b; font-size: 14px; margin-bottom: 30px;">Select a content type and provide the details below.</p>
                                        
                                        <div class="type-selector" style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
                                            <div class="type-option">
                                                <button type="button" class="btn type-btn active" data-type="link" style="width: 150px; height: 120px; border-radius: 20px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; transition: all 0.3s ease;">
                                                    <div class="icon-circle" style="background: rgba(59, 130, 246, 0.1); width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                        <i class="voyager-link" style="font-size: 20px;"></i>
                                                    </div>
                                                    <span style="font-weight: 700; font-size: 14px;">Website URL</span>
                                                </button>
                                            </div>
                                            <div class="type-option">
                                                <button type="button" class="btn type-btn" data-type="text" style="width: 150px; height: 120px; border-radius: 20px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; transition: all 0.3s ease;">
                                                    <div class="icon-circle" style="background: rgba(100, 116, 139, 0.1); width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                        <i class="voyager-character" style="font-size: 20px;"></i>
                                                    </div>
                                                    <span style="font-weight: 700; font-size: 14px;">Plain Text</span>
                                                </button>
                                            </div>
                                            <div class="type-option">
                                                <button type="button" class="btn type-btn" data-type="attachment" style="width: 150px; height: 120px; border-radius: 20px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; transition: all 0.3s ease;">
                                                    <div class="icon-circle" style="background: rgba(100, 116, 139, 0.1); width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                        <i class="voyager-upload" style="font-size: 20px;"></i>
                                                    </div>
                                                    <span style="font-weight: 700; font-size: 14px;">Attachment</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="input-section" style="border-top: 2px dashed #f1f5f9; padding-top: 40px;">
                                        <div class="form-group" style="margin-bottom: 0;">
                                            <label for="order-qr-data" id="data-label" style="display: block; font-weight: 800; color: #1e293b; margin-bottom: 15px; font-size: 15px;">Target Website Address</label>

                                            <div id="order-qr-text-group">
                                                <div class="input-group-premium" style="position: relative;">
                                                    <span style="position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 20px; z-index: 10;">
                                                        <i class="voyager-world" id="input-icon"></i>
                                                    </span>
                                                    <input type="text" class="form-control" id="order-qr-data" placeholder="https://www.yourstore.com" style="height: 65px; border-radius: 18px; border: 2px solid #f1f5f9; background: #f8fafc; padding: 0 25px 0 60px; font-size: 16px; transition: all 0.3s; width: 100%; box-shadow: none;">
                                                </div>
                                                <div style="margin-top: 15px; display: flex; align-items: center; gap: 8px; color: #64748b; font-size: 13px;">
                                                    <i class="voyager-info-circled" style="font-size: 14px; color: #3b82f6;"></i>
                                                    <span id="order-qr-help-text">This URL will be dynamically generated into your QR code.</span>
                                                </div>
                                            </div>

                                            <div id="order-qr-attachment-group" style="display: none;">
                                                <div class="fire qr-attachment-fire" data-dir="dynamic-qr-attachments">
                                                    <div class="qr-attachment-dropzone">
                                                        <i class="voyager-upload" style="font-size: 28px; color: #3b82f6; margin-bottom: 10px;"></i>
                                                        <p style="margin: 0 0 12px; font-weight: 700; color: #1e293b;">Upload attachment to Firebase</p>
                                                        <p style="margin: 0 0 16px; color: #64748b; font-size: 13px;">PDF, image, or document — the Firebase link will be encoded in the QR.</p>
                                                        <input type="file" id="order-qr-file" class="qr-attachment-file">
                                                        <input type="hidden" class="image-url-input" id="order-qr-attachment-url">
                                                        <div id="order-qr-attachment-status" class="qr-attachment-status"></div>
                                                        <progress id="progressBar" value="0" max="100" style="width: 100%; margin-top: 12px; display: none;"></progress>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="sku-qr-panel" class="tab-panel" style="display: none;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: #f8fafc; padding: 15px 20px; border-radius: 12px; border: 1px solid #e2e8f0;">
                            <div>
                                <h5 style="font-weight: 800; color: #1e293b; margin: 0;">SKU Configuration</h5>
                                <p style="margin: 3px 0 0; color: #64748b; font-size: 13px;">Configure QR codes for each product variant.</p>
                            </div>
                            <div class="checkbox-wrapper">
                                <label style="display: flex; align-items: center; cursor: pointer; user-select: none;">
                                    <input type="checkbox" id="same-for-all" checked style="width: 18px; height: 18px; margin-right: 10px; cursor: pointer;">
                                    <span style="font-weight: 700; color: #334155; font-size: 14px;">Same for all SKUs</span>
                                </label>
                            </div>
                        </div>
                        <div class="table-responsive" style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden;">
                            <table class="table table-hover" style="margin-bottom: 0;">
                                <thead style="background: #f1f5f9;">
                                    <tr>
                                        <th style="border-bottom: none; color: #475569; font-weight: 700; padding: 15px;">ID</th>
                                        <th style="border-bottom: none; color: #475569; font-weight: 700; padding: 15px;">SKU Name</th>
                                        <th style="border-bottom: none; color: #475569; font-weight: 700; padding: 15px;">Qty</th>
                                        <th style="border-bottom: none; color: #475569; font-weight: 700; padding: 15px;">Type</th>
                                        <th style="border-bottom: none; color: #475569; font-weight: 700; padding: 15px;">Content</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($order->skus as $sku)
                                        <tr class="sku-row" data-sku-id="{{ $sku->id }}">
                                            <td style="vertical-align: middle; padding: 15px; font-weight: 600; color: #64748b;">#{{ $sku->id }}</td>
                                            <td style="vertical-align: middle; padding: 15px; font-weight: 700; color: #1e293b;">{{ $sku->name }}</td>
                                            <td style="vertical-align: middle; padding: 15px;"><span class="badge" style="background: #e2e8f0; color: #475569; font-weight: 700;">{{ $sku->qty }}</span></td>
                                            <td style="vertical-align: middle; padding: 15px;">
                                                <select class="form-control sku-type" style="height: 40px; border-radius: 8px; border: 1px solid #cbd5e1;">
                                                    <option value="link">Link</option>
                                                    <option value="text">Text</option>
                                                    <option value="attachment">Attachment</option>
                                                </select>
                                            </td>
                                            <td style="vertical-align: middle; padding: 15px;" class="sku-content-cell">
                                                <input type="text" class="form-control sku-data-input" placeholder="https://..." style="height: 40px; border-radius: 8px; border: 1px solid #cbd5e1;">
                                                <div class="fire sku-attachment-uploader" data-dir="dynamic-qr-attachments" style="display: none;">
                                                    <input type="file" class="form-control qr-attachment-file sku-attachment-file" style="height: auto; padding: 8px; border-radius: 8px; border: 1px solid #cbd5e1;">
                                                    <input type="hidden" class="image-url-input sku-attachment-url">
                                                    <div class="sku-attachment-status qr-attachment-status"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div style="margin-top: 30px; border-top: 1px solid #f1f5f9; padding-top: 30px; display: flex; justify-content: flex-end;">
                        <button id="generate-btn" class="btn btn-primary" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); border: none; padding: 15px 40px; font-weight: 800; border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3); font-size: 16px; transition: all 0.3s; display: flex; align-items: center; gap: 10px;">
                            <i class="voyager-paper-plane"></i> GENERATE NOW
                        </button>
                    </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
