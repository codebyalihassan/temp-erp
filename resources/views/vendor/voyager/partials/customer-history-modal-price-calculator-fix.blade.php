{{--
    Price-calculator page fix for global customer history modal.
    Include from both price_calculator blades (same as customer-summary fix).
    IMPORTANT: only force layout when .in/.show — never display:block on closed modal.
--}}
@once
<style>
    #customer-history-modal {
        display: none !important;
    }
    #customer-history-modal.in,
    #customer-history-modal.show {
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
        z-index: 200050 !important;
        overflow-y: auto !important;
        display: block !important;
        background: rgba(15, 23, 42, 0.45) !important;
    }
    #customer-history-modal.in .modal-dialog,
    #customer-history-modal.show .modal-dialog {
        position: relative !important;
        width: min(1100px, 96vw) !important;
        max-width: 1100px !important;
        margin: 24px auto !important;
        pointer-events: auto !important;
        z-index: 200051 !important;
        transform: none !important;
    }
    #customer-history-modal.in .modal-content,
    #customer-history-modal.in .modal-header,
    #customer-history-modal.in .modal-body,
    #customer-history-modal.show .modal-content,
    #customer-history-modal.show .modal-header,
    #customer-history-modal.show .modal-body {
        pointer-events: auto !important;
        opacity: 1 !important;
        position: relative !important;
        z-index: 200052 !important;
    }
    body.customer-history-open .modal-backdrop {
        display: none !important;
        pointer-events: none !important;
    }
</style>
<script>
(function () {
    if (window.__customerHistoryPriceCalcFixBound) {
        return;
    }
    window.__customerHistoryPriceCalcFixBound = true;

    function pinCustomerHistoryModal() {
        var $modal = $('#customer-history-modal');
        if (!$modal.length) {
            return;
        }
        $('body').addClass('customer-history-open');
        $('.modal-backdrop').remove();
        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo(document.body);
        }
        $modal.addClass('in show').css({
            display: 'block',
            zIndex: 200050,
            opacity: 1,
            pointerEvents: 'auto'
        });
    }

    function releaseCustomerHistoryModal() {
        var $modal = $('#customer-history-modal');
        $('body').removeClass('customer-history-open modal-open');
        $('.modal-backdrop').remove();
        $modal.removeClass('in show').attr('aria-hidden', 'true').css({
            display: 'none',
            pointerEvents: 'none'
        });
    }

    function closeCustomerHistoryModal(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        var $modal = $('#customer-history-modal');
        if (typeof $modal.modal === 'function') {
            $modal.modal('hide');
        } else {
            $modal.hide();
        }
        releaseCustomerHistoryModal();
    }

    $(document).on('shown.bs.modal', '#customer-history-modal', pinCustomerHistoryModal);
    $(document).on('hidden.bs.modal', '#customer-history-modal', releaseCustomerHistoryModal);
    $(document).on('click', '#customer-history-modal .close, #customer-history-modal [data-dismiss="modal"]', closeCustomerHistoryModal);
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $('#customer-history-modal').hasClass('in')) {
            closeCustomerHistoryModal(e);
        }
    });

    // Ensure closed on load (in case leftover state / CSS race).
    $(function () {
        releaseCustomerHistoryModal();
    });
})();
</script>
@endonce
