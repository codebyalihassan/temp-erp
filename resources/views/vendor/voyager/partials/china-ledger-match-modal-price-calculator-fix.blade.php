{{--
    Price-calculator page fix for China Ledger match modal.
    Same pattern as customer-history-modal-price-calculator-fix:
    - only force layout when .in/.show
    - pin full-viewport shell
    - center dialog with translateX (beats Voyager sidebar margin-left)
--}}
@once
<style>
    #chinaLedgerMatchModal {
        display: none !important;
    }
    body #chinaLedgerMatchModal.in,
    body #chinaLedgerMatchModal.show,
    .app-container #chinaLedgerMatchModal.in,
    .app-container #chinaLedgerMatchModal.show {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100vw !important;
        max-width: 100vw !important;
        height: 100vh !important;
        margin: 0 !important;
        padding: 0 !important;
        transform: none !important;
        opacity: 1 !important;
        pointer-events: auto !important;
        z-index: 200060 !important;
        overflow-x: hidden !important;
        overflow-y: auto !important;
        display: block !important;
        background: rgba(15, 23, 42, 0.48) !important;
    }
    body #chinaLedgerMatchModal.in .modal-dialog,
    body #chinaLedgerMatchModal.show .modal-dialog,
    body #chinaLedgerMatchModal.in .china-ledger-match-dialog,
    body #chinaLedgerMatchModal.show .china-ledger-match-dialog,
    .app-container #chinaLedgerMatchModal.in .modal-dialog,
    .app-container #chinaLedgerMatchModal.show .modal-dialog {
        position: fixed !important;
        top: 18px !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: min(1120px, 96vw) !important;
        max-width: 96vw !important;
        margin: 0 !important;
        margin-left: 0 !important;
        transform: translateX(-50%) !important;
        -webkit-transform: translateX(-50%) !important;
        pointer-events: auto !important;
        z-index: 200061 !important;
    }
    body #chinaLedgerMatchModal.in .modal-content,
    body #chinaLedgerMatchModal.in .modal-header,
    body #chinaLedgerMatchModal.in .modal-body,
    body #chinaLedgerMatchModal.in .modal-footer,
    body #chinaLedgerMatchModal.show .modal-content,
    body #chinaLedgerMatchModal.show .modal-header,
    body #chinaLedgerMatchModal.show .modal-body,
    body #chinaLedgerMatchModal.show .modal-footer {
        pointer-events: auto !important;
        opacity: 1 !important;
        position: relative !important;
        z-index: 200062 !important;
        max-width: 100% !important;
    }
    body #chinaLedgerMatchModal .modal-content {
        border-radius: 16px;
        overflow: hidden;
        border: 1px solid #dbe4ee;
        box-shadow: 0 22px 48px rgba(15, 23, 42, 0.18);
        width: 100% !important;
        max-width: 100% !important;
        background: #f8fafc;
    }
    body #chinaLedgerMatchModal .modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 18px 14px;
        background: linear-gradient(120deg, #ecfeff 0%, #f8fafc 55%, #eff6ff 100%);
        border-bottom: 1px solid #e2e8f0;
    }
    body #chinaLedgerMatchModal .china-ledger-match-heading {
        min-width: 0;
        flex: 1;
    }
    body #chinaLedgerMatchModal .modal-title {
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    body #chinaLedgerMatchModal .china-ledger-match-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 10px;
        background: #0f766e;
        color: #fff;
        font-size: 14px;
        flex: 0 0 auto;
    }
    body #chinaLedgerMatchModal .china-ledger-match-subtitle {
        margin: 6px 0 0;
        color: #64748b;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.35;
    }
    body #chinaLedgerMatchModal .modal-header .close {
        margin: 0;
        opacity: 0.7;
        font-size: 26px;
        line-height: 1;
        text-shadow: none;
    }
    body #chinaLedgerMatchModal .modal-header .close:hover {
        opacity: 1;
    }
    body #chinaLedgerMatchModal .modal-body {
        max-height: calc(100vh - 150px);
        overflow: auto;
        padding: 16px 18px 10px;
        background: #f8fafc;
    }
    body #chinaLedgerMatchModal .china-ledger-match-section-label {
        display: inline-block;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #64748b;
    }
    body #chinaLedgerMatchModal .china-ledger-match-filters {
        margin-bottom: 12px;
        padding: 14px 14px 12px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    body #chinaLedgerMatchModal .china-ledger-match-filters-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 10px;
    }
    body #chinaLedgerMatchModal #china-ledger-match-search-btn {
        border: none;
        border-radius: 999px;
        padding: 7px 16px;
        font-weight: 700;
        background: #0f766e;
        box-shadow: 0 6px 14px rgba(15, 118, 110, 0.22);
    }
    body #chinaLedgerMatchModal #china-ledger-match-search-btn:hover,
    body #chinaLedgerMatchModal #china-ledger-match-search-btn:focus {
        background: #0d9488;
    }
    body #chinaLedgerMatchModal .china-ledger-match-flags {
        display: flex;
        flex-direction: row;
        flex-wrap: wrap;
        gap: 8px;
        align-items: flex-start;
        max-width: none;
    }
    body #chinaLedgerMatchModal .china-ledger-check {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        padding: 7px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        background: #f8fafc;
        font-weight: 600;
        color: #0f172a;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.15s ease, border-color 0.15s ease;
    }
    body #chinaLedgerMatchModal .china-ledger-check:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
    }
    body #chinaLedgerMatchModal .china-ledger-check input {
        margin: 0;
    }
    body #chinaLedgerMatchModal .china-ledger-check-sm {
        padding: 5px 10px;
        font-weight: 500;
        font-size: 12px;
        color: #334155;
        background: #fff;
    }
    body #chinaLedgerMatchModal .china-ledger-match-qty-tiers {
        display: flex;
        flex-direction: row;
        flex-wrap: wrap;
        gap: 6px;
        width: 100%;
        margin: 2px 0 0;
        padding: 8px 10px;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        background: #fff;
    }
    body #chinaLedgerMatchModal .china-ledger-match-qty-tiers.is-hidden {
        display: none !important;
    }
    body #chinaLedgerMatchModal .china-ledger-match-target {
        margin-bottom: 12px;
        padding: 12px 14px;
        border-radius: 12px;
        border: 1px solid #dbeafe;
        background: linear-gradient(180deg, #eff6ff 0%, #ffffff 100%);
        color: #334155;
        font-size: 12px;
        line-height: 1.5;
        word-break: break-word;
    }
    body #chinaLedgerMatchModal .china-ledger-match-target:empty {
        display: none;
    }
    body #chinaLedgerMatchModal .china-ledger-target-row {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
        margin-top: 6px;
    }
    body #chinaLedgerMatchModal .china-ledger-target-row:first-child {
        margin-top: 0;
    }
    body #chinaLedgerMatchModal .china-ledger-target-label {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-right: 2px;
    }
    body #chinaLedgerMatchModal .china-ledger-chip {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        background: #fff;
        border: 1px solid #cbd5e1;
        color: #0f172a;
        font-weight: 600;
        font-size: 11px;
    }
    body #chinaLedgerMatchModal .china-ledger-chip-qty {
        background: #ecfdf5;
        border-color: #a7f3d0;
        color: #065f46;
    }
    body #chinaLedgerMatchModal .china-ledger-match-flash {
        border-radius: 10px;
        margin-bottom: 12px;
    }
    body #chinaLedgerMatchModal .china-ledger-match-results-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
    }
    body #chinaLedgerMatchModal .china-ledger-match-count-badge {
        display: inline-flex;
        align-items: center;
        min-height: 22px;
        padding: 2px 10px;
        border-radius: 999px;
        background: #e2e8f0;
        color: #334155;
        font-size: 11px;
        font-weight: 700;
    }
    body #chinaLedgerMatchModal .china-ledger-match-count-badge:empty {
        display: none;
    }
    body #chinaLedgerMatchModal .china-ledger-match-table-wrap {
        max-height: 46vh;
        overflow: auto;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #fff;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.7);
    }
    body #chinaLedgerMatchModal #china-ledger-match-table {
        margin: 0;
        min-width: 980px;
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    body #chinaLedgerMatchModal #china-ledger-match-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #0f172a;
        color: #f8fafc;
        border: none;
        padding: 11px 12px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        white-space: nowrap;
    }
    body #chinaLedgerMatchModal #china-ledger-match-table tbody td {
        padding: 11px 12px;
        border-top: 1px solid #eef2f7;
        vertical-align: middle;
        color: #0f172a;
        font-size: 13px;
        background: #fff;
    }
    body #chinaLedgerMatchModal #china-ledger-match-table tbody tr:hover td {
        background: #f8fafc;
    }
    body #chinaLedgerMatchModal #china-ledger-match-table td.china-ledger-hit {
        background: #dcfce7 !important;
        font-weight: 700;
        color: #166534;
    }
    body #chinaLedgerMatchModal #china-ledger-match-table .china-ledger-finish-hit {
        background: #dcfce7;
        color: #166534;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px;
        display: inline-block;
        margin: 1px 2px;
        border: 1px solid #bbf7d0;
    }
    body #chinaLedgerMatchModal .china-ledger-empty {
        padding: 28px 12px !important;
        color: #94a3b8 !important;
        font-style: italic;
    }
    body #chinaLedgerMatchModal .china-ledger-match-loading {
        padding: 28px;
        text-align: center;
        color: #64748b;
        font-weight: 600;
    }
    body #chinaLedgerMatchModal .modal-footer {
        padding: 12px 18px;
        background: #fff;
        border-top: 1px solid #e2e8f0;
    }
    body #chinaLedgerMatchModal .modal-footer .btn {
        border-radius: 8px;
        font-weight: 600;
        min-width: 88px;
    }
    body.china-ledger-match-open .modal-backdrop {
        display: none !important;
        pointer-events: none !important;
    }
</style>
<script>
(function () {
    if (window.__chinaLedgerMatchPriceCalcFixBound) {
        return;
    }
    window.__chinaLedgerMatchPriceCalcFixBound = true;

    function pinChinaLedgerMatchModal() {
        var $modal = $('#chinaLedgerMatchModal');
        if (!$modal.length) {
            return;
        }
        $('body').addClass('china-ledger-match-open');
        $('.modal-backdrop').remove();
        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo(document.body);
        }
        $modal.addClass('in show').attr('aria-hidden', 'false').css({
            display: 'block',
            zIndex: 200060,
            opacity: 1,
            pointerEvents: 'auto',
            left: 0,
            right: 0,
            top: 0,
            bottom: 0,
            width: '100vw',
            maxWidth: '100vw',
            margin: 0,
            transform: 'none'
        });
        $modal.find('.modal-dialog').css({
            position: 'fixed',
            top: '18px',
            left: '50%',
            right: 'auto',
            margin: 0,
            marginLeft: 0,
            width: 'min(1120px, 96vw)',
            maxWidth: '96vw',
            transform: 'translateX(-50%)',
            WebkitTransform: 'translateX(-50%)'
        });
    }

    function releaseChinaLedgerMatchModal() {
        var $modal = $('#chinaLedgerMatchModal');
        $('body').removeClass('china-ledger-match-open modal-open');
        $('.modal-backdrop').remove();
        $modal.removeClass('in show').attr('aria-hidden', 'true').css({
            display: 'none',
            pointerEvents: 'none'
        });
        $modal.find('.modal-dialog').css({
            position: '',
            top: '',
            left: '',
            right: '',
            margin: '',
            marginLeft: '',
            width: '',
            maxWidth: '',
            transform: '',
            WebkitTransform: ''
        });
        $('body').css('overflow', 'auto');
    }

    function closeChinaLedgerMatchModal(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        var $modal = $('#chinaLedgerMatchModal');
        if (typeof $modal.modal === 'function') {
            $modal.modal('hide');
        } else {
            $modal.hide();
        }
        releaseChinaLedgerMatchModal();
    }

    $(document).on('shown.bs.modal', '#chinaLedgerMatchModal', pinChinaLedgerMatchModal);
    $(document).on('hidden.bs.modal', '#chinaLedgerMatchModal', releaseChinaLedgerMatchModal);
    $(document).on('click', '#chinaLedgerMatchModal .close, #chinaLedgerMatchModal [data-dismiss="modal"]', closeChinaLedgerMatchModal);
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $('#chinaLedgerMatchModal').hasClass('in')) {
            closeChinaLedgerMatchModal(e);
        }
    });

    $(function () {
        var $modal = $('#chinaLedgerMatchModal');
        if ($modal.length && $modal.parent()[0] !== document.body) {
            $modal.appendTo(document.body);
        }
        releaseChinaLedgerMatchModal();
    });

    window.pinChinaLedgerMatchModal = pinChinaLedgerMatchModal;
    window.releaseChinaLedgerMatchModal = releaseChinaLedgerMatchModal;
})();
</script>
@endonce
