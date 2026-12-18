{{--
    Global Customer Summary modal (loaded from Voyager master).

    Usage — any tag, any page:
      <button class="open-customer-summary" data-customer_id="123">View</button>
      <a href="#" class="open-customer-summary" data-customer_id="123" data-customer_name="Acme">Summary</a>
      <span class="open-customer-summary" data-customer_id="123">Open</span>

    Also accepts: data-customer-id / data-customer-name
    Legacy class still works: view-summary-btn
--}}
@once
<style>
    .open-customer-summary,
    .view-summary-btn {
        cursor: pointer !important;
        pointer-events: auto !important;
        z-index: 100 !important;
        position: relative;
    }
    #customer-summary-modal {
        z-index: 99999 !important;
        padding: 0 !important;
    }
    #customer-summary-modal .modal-dialog {
        z-index: 100000 !important;
        width: 100vw !important;
        max-width: 100vw !important;
        height: 100vh !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    #customer-summary-modal .modal-content {
        z-index: 100001 !important;
        width: 100vw !important;
        height: 100vh !important;
        min-height: 100vh !important;
        max-height: 100vh !important;
        margin: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
    }
    #customer-summary-modal .modal-body {
        width: 100% !important;
        overflow-y: auto;
        overflow-x: hidden;
        height: calc(100vh - 80px) !important;
        max-height: calc(100vh - 80px) !important;
    }
    body.modal-open {
        overflow: hidden !important;
        padding-right: 0 !important;
    }
    @media print {
        .open-customer-summary,
        .view-summary-btn,
        #customer-summary-modal {
            display: none !important;
        }
    }
</style>

<div class="modal fade" id="customer-summary-modal" tabindex="-1" role="dialog" aria-labelledby="customerSummaryModalLabel" aria-hidden="true" style="padding: 0 !important; overflow-y: hidden !important;">
    <div class="modal-dialog modal-fullscreen" role="document" style="width: 100vw !important; max-width: 100vw !important; height: 100vh !important; margin: 0 !important; padding: 0 !important;">
        <div class="modal-content" style="border-radius: 0 !important; border: none !important; box-shadow: none !important; width: 100vw !important; height: 100vh !important; min-height: 100vh !important; max-height: 100vh !important; margin: 0 !important;">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 0; padding: 20px 30px; border: none; width: 100%;">
                <h4 class="modal-title" id="customerSummaryModalLabel" style="color: #fff; font-weight: 700; font-size: 22px;">
                    <i class="voyager-person"></i> <span id="summary-customer-name"></span> - Customer Summary
                </h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 1; font-size: 28px; font-weight: 300; padding: 0; margin: 0; cursor: pointer;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="padding: 25px; width: 100%; height: calc(100vh - 80px) !important; max-height: calc(100vh - 80px) !important; overflow-y: auto; overflow-x: hidden;">
                <div id="summary-content-container"></div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__customerSummaryModalBound) {
        return;
    }

    var summaryBaseUrl = @json(url('admin/customer-reports'));

    function bindCustomerSummaryModal($) {
        if (window.__customerSummaryModalBound) {
            return;
        }
        window.__customerSummaryModalBound = true;

        function readFilter($btn, dataKey, selector) {
            var fromBtn = $btn.attr(dataKey) || $btn.data(dataKey.replace(/^data-/, '').replace(/-([a-z])/g, function (_, c) { return c.toUpperCase(); }));
            if (fromBtn) {
                return fromBtn;
            }
            var $el = $(selector);
            return $el.length ? $el.val() : '';
        }

        function buildSummaryUrl(customerId, $btn) {
            var params = [];
            var map = [
                ['date_filter', 'data-date-filter', '#date_filter'],
                ['from_date', 'data-from-date', '#from_date'],
                ['to_date', 'data-to-date', '#to_date'],
                ['sale_rep_filter', 'data-sale-rep-filter', '#sale_rep_filter'],
                ['top_filter', 'data-top-filter', '#top_filter'],
                ['engagement_from_date', 'data-engagement-from-date', '#engagement_from_date'],
                ['engagement_to_date', 'data-engagement-to-date', '#engagement_to_date']
            ];

            map.forEach(function (item) {
                var value = readFilter($btn, item[1], item[2]);
                if (value) {
                    params.push(item[0] + '=' + encodeURIComponent(value));
                }
            });

            var url = summaryBaseUrl + '/' + customerId + '/summary';
            return params.length ? (url + '?' + params.join('&')) : url;
        }

        function ensureFullscreen($modal) {
            $modal.find('.modal-dialog').css({
                width: '100vw',
                maxWidth: '100vw',
                height: '100vh',
                margin: 0,
                padding: 0
            });
            $modal.find('.modal-content').css({
                width: '100vw',
                height: '100vh',
                minHeight: '100vh',
                maxHeight: '100vh',
                margin: 0
            });
        }

        function openCustomerSummaryModal(customerId, customerName, $btn) {
            var $modal = $('#customer-summary-modal');
            if (!$modal.length || !customerId) {
                return;
            }

            $('#summary-customer-name').text(customerName || 'N/A');
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open').css('overflow', 'hidden');

            if (typeof $modal.modal === 'function') {
                $modal.modal('show');
                setTimeout(function () { ensureFullscreen($modal); }, 100);
            } else {
                $modal.css({
                    display: 'block',
                    zIndex: 99999,
                    opacity: 1,
                    position: 'fixed',
                    top: 0,
                    left: 0,
                    width: '100vw',
                    height: '100vh',
                    padding: 0,
                    margin: 0
                });
                ensureFullscreen($modal);
                $('body')
                    .append('<div class="modal-backdrop" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,.5);z-index:99998;"></div>')
                    .addClass('modal-open');
            }

            var summaryUrl = buildSummaryUrl(customerId, $btn || $());
            $('#summary-content-container').html(
                '<iframe src="' + summaryUrl + '" style="width:100%;height:calc(100vh - 80px);border:none;overflow:auto;"></iframe>'
            );
        }

        window.openCustomerSummaryModal = openCustomerSummaryModal;

        function readCustomerId($el) {
            return $el.attr('data-customer_id')
                || $el.attr('data-customer-id')
                || $el.data('customer_id')
                || $el.data('customer-id')
                || $el.data('customerId')
                || null;
        }

        function readCustomerName($el) {
            return $el.attr('data-customer_name')
                || $el.attr('data-customer-name')
                || $el.data('customer_name')
                || $el.data('customer-name')
                || $el.data('customerName')
                || 'N/A';
        }

        $(document).on('click', '.open-customer-summary, .view-summary-btn', function (e) {
            e.preventDefault();
            e.stopPropagation();

            var $el = $(this);
            var customerId = readCustomerId($el);
            var customerName = readCustomerName($el);

            if (!customerId) {
                console.warn('open-customer-summary: missing data-customer_id');
                return false;
            }

            openCustomerSummaryModal(customerId, customerName, $el);
            return false;
        });

        $(document).on('hidden.bs.modal', '#customer-summary-modal', function () {
            $('body').css('overflow', 'auto');
            $('#summary-content-container').empty();
        });

        $(document).on('click', '#customer-summary-modal .close, #customer-summary-modal [data-dismiss="modal"]', function () {
            var $modal = $('#customer-summary-modal');
            if (typeof $modal.modal === 'function') {
                $modal.modal('hide');
            } else {
                $modal.hide();
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open');
            }
            setTimeout(function () {
                $('body').css('overflow', 'auto');
            }, 300);
        });
    }

    function waitForJQuery(attempt) {
        if (typeof jQuery !== 'undefined') {
            bindCustomerSummaryModal(jQuery);
            return;
        }
        if ((attempt || 0) < 80) {
            setTimeout(function () {
                waitForJQuery((attempt || 0) + 1);
            }, 50);
        }
    }

    waitForJQuery(0);
})();
</script>
@endonce
