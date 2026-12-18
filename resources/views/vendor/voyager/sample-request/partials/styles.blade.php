<style>
    .sr-page-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 4px;
    }
    .sr-page-header .page-title { margin: 0; }
    .sr-header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .sr-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border-radius: 6px;
        padding: 8px 14px;
        font-weight: 600;
        font-size: 13px;
        text-decoration: none !important;
        border: 1px solid transparent;
        cursor: pointer;
        transition: all 0.15s ease;
        line-height: 1.2;
    }
    .sr-btn-primary {
        background: #22a7f0;
        color: #fff !important;
        box-shadow: 0 2px 6px rgba(34, 167, 240, 0.35);
    }
    .sr-btn-primary:hover { background: #1b8fd0; color: #fff !important; }
    .sr-btn-secondary {
        background: #fff;
        color: #374151 !important;
        border-color: #e5e7eb;
    }
    .sr-btn-secondary:hover { background: #f3f4f6; }
    .sr-btn-success {
        background: #ecfdf5;
        color: #047857 !important;
        border-color: #a7f3d0;
    }
    .sr-btn-success:hover { background: #d1fae5; }
    .sr-btn-warning {
        background: #fff7ed;
        color: #c2410c !important;
        border-color: #fed7aa;
    }
    .sr-btn-warning:hover { background: #ffedd5; }
    .sr-btn-info {
        background: #eff6ff;
        color: #1d4ed8 !important;
        border-color: #bfdbfe;
    }
    .sr-btn-info:hover { background: #dbeafe; }
    .sr-btn-danger {
        background: #fef2f2;
        color: #b91c1c !important;
        border-color: #fecaca;
        padding: 4px 8px;
        font-size: 12px;
    }
    .sr-btn-danger:hover { background: #fee2e2; }

    .sr-form-wrap {
        max-width: 980px;
        margin: 0 auto;
    }
    .sr-card {
        background: #fff;
        border: none;
        border-radius: 12px;
        box-shadow: 0 2px 14px rgba(0, 0, 0, 0.06);
        overflow: hidden;
    }
    .sr-card-head {
        padding: 18px 22px;
        border-bottom: 1px solid #eef1f5;
        background: linear-gradient(180deg, #fafbfc 0%, #fff 100%);
    }
    .sr-card-head h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #111827;
    }
    .sr-card-head p {
        margin: 4px 0 0;
        color: #6b7280;
        font-size: 13px;
    }
    .sr-card-body {
        padding: 22px;
    }
    .sr-card-foot {
        padding: 16px 22px;
        border-top: 1px solid #eef1f5;
        background: #fafbfc;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }
    .sr-field {
        margin-bottom: 18px;
    }
    .sr-field:last-child { margin-bottom: 0; }
    .sr-label {
        display: block;
        font-weight: 700;
        font-size: 13px;
        color: #111827;
        margin-bottom: 7px;
    }
    .sr-label .req { color: #dc2626; }
    .sr-label .opt {
        color: #9ca3af;
        font-weight: 500;
        font-size: 12px;
    }
    .sr-help {
        display: block;
        margin-top: 6px;
        color: #6b7280;
        font-size: 12px;
    }
    .sr-error {
        display: block;
        margin-top: 6px;
        color: #dc2626;
        font-size: 12px;
    }
    .sr-card .form-control,
    .sr-card .select2-container .select2-selection--single {
        border-radius: 8px !important;
        border-color: #e5e7eb !important;
        min-height: 40px;
        box-shadow: none !important;
    }
    .sr-card textarea.form-control {
        min-height: 110px;
        resize: vertical;
    }
    .sr-card .select2-container { width: 100% !important; }
    .sr-card .select2-container .select2-selection--single {
        display: flex;
        align-items: center;
        padding-top: 4px;
        padding-bottom: 4px;
    }
    .sr-upload-box {
        border: 1px dashed #d1d5db;
        border-radius: 10px;
        padding: 14px;
        background: #f9fafb;
    }
    .sr-upload-box .prog_set {
        display: none;
        border: none !important;
        background: #e5e7eb;
        border-radius: 999px;
        overflow: hidden;
        height: 12px;
        margin: 0 0 8px !important;
        position: relative;
    }
    .sr-upload-box .prog_set.is-active {
        display: block;
    }
    .sr-upload-box progress,
    .sr-upload-box #progressBar {
        display: block;
        width: 100% !important;
        height: 12px !important;
        margin: 0 !important;
        border: none;
        border-radius: 999px;
        overflow: hidden;
        background: #e5e7eb;
    }
    .sr-upload-box #progressBar::-webkit-progress-bar {
        background-color: #e5e7eb;
        border-radius: 999px;
    }
    .sr-upload-box #progressBar::-webkit-progress-value {
        background: linear-gradient(90deg, #22a7f0 0%, #1d4ed8 100%);
        border-radius: 999px;
    }
    .sr-upload-box #progressBar::-moz-progress-bar {
        background: linear-gradient(90deg, #22a7f0 0%, #1d4ed8 100%);
        border-radius: 999px;
    }
    .sr-upload-status {
        display: none;
        margin-bottom: 10px;
        font-size: 12px;
        font-weight: 600;
        color: #1d4ed8;
    }
    .sr-upload-status.is-active {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .sr-btn-primary:disabled,
    .sr-btn-primary[disabled] {
        opacity: 0.55;
        cursor: not-allowed;
        box-shadow: none;
        pointer-events: none;
    }
    .sr-file-list {
        list-style: none;
        padding: 0;
        margin: 12px 0 0;
    }
    .sr-file-list li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        background: #fff;
        border: 1px solid #eef1f5;
        border-radius: 8px;
        margin-bottom: 8px;
    }
    .sr-file-list li:last-child { margin-bottom: 0; }
    .sr-file-meta {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #374151;
        font-size: 13px;
        font-weight: 600;
    }
    .sr-file-meta i { color: #8b5cf6; }
    .sr-file-meta a {
        color: #22a7f0;
        font-weight: 600;
        text-decoration: none;
    }

    .sr-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.02em;
        white-space: nowrap;
    }
    .sr-badge::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }
    .sr-badge-pending { background: #fff7ed; color: #c2410c; }
    .sr-badge-designer { background: #eff6ff; color: #1d4ed8; }
    .sr-badge-done { background: #ecfdf5; color: #047857; }

    .sr-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    @media (max-width: 767px) {
        .sr-detail-grid { grid-template-columns: 1fr; }
    }
    .sr-detail-item {
        background: #f9fafb;
        border: 1px solid #eef1f5;
        border-radius: 10px;
        padding: 14px;
    }
    .sr-detail-item .k {
        display: block;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #6b7280;
        font-weight: 700;
        margin-bottom: 6px;
    }
    .sr-detail-item .v {
        color: #111827;
        font-size: 14px;
        font-weight: 600;
        word-break: break-word;
    }
    .sr-comments-box {
        margin-top: 14px;
        background: #fff;
        border: 1px solid #eef1f5;
        border-radius: 10px;
        padding: 14px;
        white-space: pre-wrap;
        color: #374151;
        min-height: 72px;
        line-height: 1.5;
    }
    .sr-locked-note {
        color: #6b7280;
        font-size: 13px;
        font-style: italic;
    }

    .sr-cad-detail-panel {
        margin-top: 14px;
    }
    .sr-cad-detail-card {
        border: 1px solid #e8edf3;
        border-radius: 12px;
        background: linear-gradient(180deg, #fbfcfe 0%, #fff 55%);
        overflow: hidden;
        box-shadow: 0 1px 8px rgba(15, 23, 42, 0.04);
    }
    .sr-cad-detail-card.loading {
        padding: 18px;
        color: #6b7280;
        font-size: 13px;
    }
    .sr-cad-detail-head {
        padding: 16px 18px;
        border-bottom: 1px solid #eef1f5;
        display: flex;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        align-items: flex-start;
    }
    .sr-cad-detail-head h4 {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
        color: #111827;
    }
    .sr-cad-detail-head p {
        margin: 4px 0 0;
        color: #6b7280;
        font-size: 12px;
    }
    .sr-cad-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        justify-content: flex-end;
    }
    .sr-cad-chip {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 11px;
        font-weight: 700;
    }
    .sr-cad-chip.muted {
        background: #f3f4f6;
        color: #4b5563;
        font-weight: 600;
    }
    .sr-cad-detail-body {
        padding: 16px 18px 18px;
        display: grid;
        gap: 16px;
    }
    .sr-cad-category {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px;
        border: 1px solid #eef1f5;
        border-radius: 10px;
        background: #fff;
    }
    .sr-cad-category.empty {
        display: block;
    }
    .sr-cad-category-img {
        width: 88px;
        height: 72px;
        border-radius: 8px;
        overflow: hidden;
        background: #f3f4f6;
        border: 1px solid #e5e7eb;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .sr-cad-category-img img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
    }
    .sr-cad-category-img.placeholder {
        color: #9ca3af;
        font-size: 22px;
    }
    .sr-cad-category-name {
        font-size: 15px;
        font-weight: 700;
        line-height: 1.3;
    }
    .sr-cad-category-sub {
        margin-top: 4px;
        font-size: 12px;
        color: #6b7280;
        font-weight: 500;
    }
    .sr-cad-section-title {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #6b7280;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .sr-cad-section-title span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        background: #22a7f0;
        color: #fff;
        font-size: 11px;
    }
    .sr-cad-job-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 8px;
        max-height: 220px;
        overflow: auto;
        padding-right: 2px;
    }
    .sr-cad-job-item {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        padding: 10px 12px;
        border-radius: 10px;
        background: #fff;
        border: 1px solid #eef1f5;
    }
    .sr-cad-job-item i {
        color: #22a7f0;
        margin-top: 2px;
    }
    .sr-cad-job-name {
        font-size: 13px;
        font-weight: 700;
        color: #111827;
        line-height: 1.35;
    }
    .sr-cad-job-meta {
        margin-top: 3px;
        font-size: 11px;
        color: #6b7280;
        font-weight: 500;
    }
    .sr-cad-empty {
        margin: 0;
        color: #9ca3af;
        font-size: 13px;
        font-style: italic;
    }
    .sr-cad-dxf-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 12px;
    }
    .sr-cad-dxf-card {
        background: #fff;
        border: 1px solid #eef1f5;
        border-radius: 10px;
        padding: 12px;
    }
    .sr-cad-dxf-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
    }
    .sr-cad-dxf-head strong {
        font-size: 13px;
        color: #111827;
    }
    .sr-cad-dxf-viewer {
        min-height: 140px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fafbfc;
        border-radius: 8px;
        overflow: auto;
        border: 1px dashed #e5e7eb;
    }
    .sr-cad-dxf-viewer canvas {
        max-width: 100%;
        height: auto !important;
    }
    .sr-cad-dxf-error {
        color: #b91c1c;
        font-size: 12px;
        padding: 12px;
    }

    .sr-print-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    @media (max-width: 575px) {
        .sr-print-options { grid-template-columns: 1fr; }
    }
    .sr-print-option {
        position: relative;
        margin: 0;
        cursor: pointer;
    }
    .sr-print-option input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .sr-print-option span {
        display: flex;
        align-items: center;
        gap: 8px;
        min-height: 44px;
        padding: 10px 14px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #fff;
        color: #374151;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.15s ease;
    }
    .sr-print-option span i { color: #9ca3af; }
    .sr-print-option input:checked + span {
        border-color: #93c5fd;
        background: #eff6ff;
        color: #1d4ed8;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
    }
    .sr-print-option input:checked + span i { color: #2563eb; }
    .sr-print-option.is-disabled {
        cursor: default;
        opacity: 0.95;
    }
    .sr-print-option.is-disabled span {
        pointer-events: none;
    }
    .select2-container--default.select2-container--disabled .select2-selection--single {
        background: #f9fafb !important;
        cursor: not-allowed;
    }
    .sr-badge-print {
        background: #eff6ff;
        color: #1d4ed8;
    }
    .sr-badge-print-off {
        background: #f3f4f6;
        color: #4b5563;
    }

    .sr-comments-timeline {
        display: grid;
        gap: 10px;
    }
    .sr-comment-item {
        border: 1px solid #eef1f5;
        border-radius: 10px;
        background: #fff;
        padding: 12px 14px;
    }
    .sr-comment-item.is-revision {
        border-color: #fed7aa;
        background: #fff7ed;
    }
    .sr-comment-item.is-open {
        border-color: #bfdbfe;
        background: #eff6ff;
    }
    .sr-comment-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 8px;
    }
    .sr-comment-type {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #6b7280;
    }
    .sr-comment-item.is-revision .sr-comment-type { color: #c2410c; }
    .sr-comment-lock {
        font-size: 11px;
        font-weight: 700;
        color: #6b7280;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .sr-comment-lock.open { color: #1d4ed8; }
    .sr-comment-body {
        white-space: pre-wrap;
        color: #111827;
        font-size: 13px;
        line-height: 1.45;
        font-weight: 500;
    }
    .sr-comment-meta {
        margin-top: 8px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        color: #9ca3af;
        font-size: 11px;
    }
    .sr-locked-comments-note {
        margin: 0 0 8px;
        color: #6b7280;
        font-size: 12px;
    }
</style>
