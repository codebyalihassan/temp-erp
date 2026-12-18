{{--
    Price-calculator page fix for global customer summary modal.
    Include from both:
      - us_customer_order_leatest/query/price_calculator.blade.php
      - us_customer_order_leatest/price_calculator.blade.php

    @include('vendor.voyager.partials.customer-summary-modal-price-calculator-fix')
--}}
@once
<style>
    /* Customer summary modal: full-screen, above overlays, clickable (price calculator pages) */
    #customer-summary-modal,
    #customer-summary-modal.in,
    #customer-summary-modal.show {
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
        z-index: 200000 !important;
    }
    #customer-summary-modal.modal.fade .modal-dialog,
    #customer-summary-modal .modal-dialog {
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
        z-index: 200001 !important;
    }
    #customer-summary-modal .modal-content {
        width: 100% !important;
        max-width: 100% !important;
        height: 100% !important;
        margin: 0 !important;
        border-radius: 0 !important;
        background: #fff !important;
        pointer-events: auto !important;
        opacity: 1 !important;
        position: relative !important;
        z-index: 200001 !important;
    }
    #customer-summary-modal .modal-header {
        position: relative !important;
        z-index: 200010 !important;
        pointer-events: auto !important;
        opacity: 1 !important;
    }
    #customer-summary-modal .modal-header .close,
    #customer-summary-modal .modal-header button {
        position: relative !important;
        z-index: 200011 !important;
        pointer-events: auto !important;
        cursor: pointer !important;
        opacity: 1 !important;
    }
    #customer-summary-modal .modal-body {
        position: relative !important;
        z-index: 200002 !important;
        width: 100% !important;
        max-width: 100% !important;
        height: calc(100vh - 80px) !important;
        max-height: calc(100vh - 80px) !important;
        margin: 0 !important;
        border-radius: 0 !important;
        background: #fff !important;
        pointer-events: auto !important;
        opacity: 1 !important;
    }
    #customer-summary-modal .modal-body iframe {
        position: relative !important;
        z-index: 1 !important;
        pointer-events: auto !important;
    }
    body.customer-summary-open .modal-backdrop {
        display: none !important;
        z-index: 1 !important;
        pointer-events: none !important;
    }
</style>

<script>
(function () {
    if (window.__customerSummaryPriceCalcFixBound) {
        return;
    }
    window.__customerSummaryPriceCalcFixBound = true;

    function pinCustomerSummaryModal() {
        var $modal = $('#customer-summary-modal');
        if (!$modal.length) {
            return;
        }

        $('body').addClass('customer-summary-open');
        $('.modal-backdrop').remove();

        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo(document.body);
        } else {
            document.body.appendChild($modal[0]);
        }

        $modal
            .addClass('in show')
            .css({
                display: 'block',
                position: 'fixed',
                top: 0,
                left: 0,
                right: 0,
                bottom: 0,
                width: '100vw',
                height: '100vh',
                margin: 0,
                padding: 0,
                transform: 'none',
                opacity: 1,
                pointerEvents: 'auto',
                zIndex: 200000
            });

        $modal.find('.modal-dialog').css({
            position: 'fixed',
            top: 0,
            left: 0,
            width: '100vw',
            maxWidth: '100vw',
            height: '100vh',
            margin: 0,
            padding: 0,
            transform: 'none',
            zIndex: 200001,
            pointerEvents: 'auto',
            opacity: 1
        });

        $modal.find('.modal-header, .modal-header .close').css({
            pointerEvents: 'auto',
            opacity: 1,
            zIndex: 200010
        });
    }

    function closeCustomerSummaryModal(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }

        var $modal = $('#customer-summary-modal');
        if (!$modal.length) {
            return false;
        }

        try {
            if (typeof $modal.modal === 'function') {
                $modal.modal('hide');
            }
        } catch (err) {}

        $modal.removeClass('in show').hide().attr('aria-hidden', 'true');
        $modal.find('#summary-content-container').empty();
        $('.modal-backdrop').remove();
        $('body').removeClass('customer-summary-open modal-open').css('overflow', 'auto');
        return false;
    }

    function releaseCustomerSummaryModal() {
        $('body').removeClass('customer-summary-open');
        $('.modal-backdrop').remove();
        $('body').css('overflow', 'auto');
    }

    function bindWhenReady(attempt) {
        if (typeof jQuery === 'undefined') {
            if ((attempt || 0) < 80) {
                setTimeout(function () { bindWhenReady((attempt || 0) + 1); }, 50);
            }
            return;
        }

        var $ = jQuery;

        $(document).on('click', '.open-customer-summary, .view-summary-btn', function () {
            setTimeout(pinCustomerSummaryModal, 0);
            setTimeout(pinCustomerSummaryModal, 50);
            setTimeout(pinCustomerSummaryModal, 150);
        });

        $(document).on('click', '#customer-summary-modal .close, #customer-summary-modal [data-dismiss="modal"]', closeCustomerSummaryModal);
        $(document).on('shown.bs.modal', '#customer-summary-modal', pinCustomerSummaryModal);
        $(document).on('hidden.bs.modal', '#customer-summary-modal', releaseCustomerSummaryModal);

        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && $('#customer-summary-modal').is(':visible')) {
                closeCustomerSummaryModal(e);
            }
        });
    }

    bindWhenReady(0);
})();
</script>
@endonce
