{{-- Folding carton: save shipment service, then full calculate_price reload --}}
<script>
(function () {
    if (window.__foldingShipmentReloadBound) {
        return;
    }
    window.__foldingShipmentReloadBound = true;

    function getFoldingQueryId() {
        return $('#_query_id').val() || $('#query_id').val() || '';
    }

    function syncShippingSelects(shipmentId, exceptSelect) {
        document.querySelectorAll('select.shipping_service_select').forEach(function (select) {
            if (select === exceptSelect) {
                return;
            }
            select.value = shipmentId;
            if (typeof updateTurnaroundSelect === 'function') {
                updateTurnaroundSelect(select, false);
            }
        });
    }

    $(document).on('change', '.shipping_service_select', function (e) {
        var select = e.target;
        var shipmentId = select.value;
        var queryId = getFoldingQueryId();
        var fileType = select.getAttribute('data-type');

        if (String(fileType) !== '1') {
            return;
        }
        if (!queryId || !shipmentId) {
            return;
        }

        syncShippingSelects(shipmentId, select);

        if (typeof showCustomLoaderMaster === 'function') {
            showCustomLoaderMaster();
        }

        $.ajax({
            url: '/admin/us-customer-order-latests/' + queryId + '/reload-folding-sku-pricing/' + shipmentId,
            type: 'GET',
            timeout: 60000,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function (response) {
                if (response && response.status === 'success') {
                    window.location.reload();
                    return;
                }
                if (typeof hideCustomLoaderMaster === 'function') {
                    hideCustomLoaderMaster();
                }
                if (typeof toastr !== 'undefined') {
                    toastr.error((response && response.message) || 'Failed to save shipment.');
                }
            },
            error: function (xhr, status) {
                console.error('Folding shipment save AJAX error:', status, xhr && xhr.responseText);
                try {
                    if (typeof hideCustomLoaderMaster === 'function') {
                        hideCustomLoaderMaster();
                    }
                } catch (err) {}
                var errorMessage = 'An error occurred while saving shipment.';
                if (status === 'timeout') {
                    errorMessage = 'Request timed out. Please try again.';
                } else if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                if (typeof toastr !== 'undefined') {
                    toastr.error(errorMessage);
                }
            }
        });
    });
})();
</script>
