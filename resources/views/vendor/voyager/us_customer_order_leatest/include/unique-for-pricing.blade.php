<style>
    .tier-history-icon {
        display: inline-flex;
        align-items: center;
        margin-right: 6px;
        min-width: 14px;
        vertical-align: middle;
    }

    .tier-history-loading {
        font-size: 12px;
        color: #94a3b8;
    }

    .tier-history-indicators {
        display: none;
        align-items: center;
        gap: 4px;
        flex-wrap: wrap;
    }

    .tier-history-badge {
        display: none;
        align-items: center;
        justify-content: center;
        min-width: 18px;
        height: 18px;
        padding: 0 4px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 900;
        line-height: 1;
        cursor: default;
    }

    .tier-history-badge i,
    .tier-history-badge span {
        font-weight: 900;
    }

    .tier-history-approved {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #86efac;
    }

    .tier-history-up {
        background: #f0fdf4;
        color: #16a34a;
        border: 1px solid #86efac;
    }

    .tier-history-down {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fca5a5;
    }

    .tier-history-equal {
        background: #f0fdf4;
        color: #16a34a;
        border: 1px solid #86efac;
        font-size: 12px;
    }

    #addTurnaroundModal .modal-dialog {
        width: 680px !important;
        max-width: 92vw;
        margin: 0 !important;
        position: fixed !important;
        left: 50% !important;
        top: 50% !important;
        right: auto !important;
        transform: translate(-50%, -50%) !important;
    }
</style>

@if(checkUserRoles('admin'))
<div class="modal fade" id="addTurnaroundModal" tabindex="-1" role="dialog" aria-labelledby="addTurnaroundModalLabel">
    <div class="modal-dialog" role="document" style="width: 680px; max-width: 92vw; margin: 0; position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);">
        <div class="modal-content" style="border: none; border-radius: 8px; overflow: hidden;">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 1;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="addTurnaroundModalLabel">Add Turnaround Time</h4>
            </div>
            <form id="addTurnaroundForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Shipment Service</label>
                        <select class="form-control" id="addTurnaroundService" required>
                            <option value="">Please Select</option>
                            @foreach ($ups_shipment_services ?? [] as $service)
                                <option value="{{ $service->id }}">{{ $service->service }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-xs-4">
                            <div class="form-group">
                                <label>From</label>
                                <input type="number" min="1" step="1" class="form-control" id="addTurnaroundFrom" required>
                            </div>
                        </div>
                        <div class="col-xs-4">
                            <div class="form-group">
                                <label>To</label>
                                <input type="number" min="1" step="1" class="form-control" id="addTurnaroundTo" required>
                            </div>
                        </div>
                        <div class="col-xs-4">
                            <div class="form-group">
                                <label>Term</label>
                                <select class="form-control" id="addTurnaroundTerm" required>
                                    <option value="Business Days">Business Days</option>
                                    <option value="Weeks">Weeks</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="addTurnaroundSubmit">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
<script>
    window.canAddTurnaroundTime = @json(checkUserRoles('admin'));
    const turnaroundTimesByService = @json($turnaround_times_by_service ?? []);
    const upsServiceTimes = @json(
        collect($ups_shipment_services ?? [])->mapWithKeys(function ($service) {
            return [$service->id => ['time' => $service->time, 'time2' => $service->time2]];
        })
    );

    function getTurnaroundOptions(serviceId, type) {
        const service = upsServiceTimes[serviceId] || upsServiceTimes[String(serviceId)];
        if (!service) {
            return [];
        }

        let defaultTime = service.time;
        if (String(serviceId) === '9' && String(type) === '4' && service.time2) {
            defaultTime = service.time2;
        }

        const tableTimes = turnaroundTimesByService[serviceId]
            || turnaroundTimesByService[String(serviceId)]
            || [];

        return [...new Set([defaultTime, ...tableTimes].filter(Boolean))];
    }

    window.updateTurnaroundSelect = function(shipmentSelect, preserveCurrent = false) {
        const TR = shipmentSelect.closest('tr.count');
        if (!TR) {
            return;
        }

        const type = shipmentSelect.getAttribute('data-type');
        const serviceId = shipmentSelect.value;
        const timeTag = TR.querySelector('.turnaroundtime');
        if (!timeTag || timeTag.tagName !== 'SELECT' || !serviceId) {
            return;
        }

        const options = getTurnaroundOptions(serviceId, type);
        const currentValue = timeTag.value;

        timeTag.innerHTML = '';
        options.forEach((opt) => {
            timeTag.appendChild(new Option(opt, opt));
        });
        if (window.canAddTurnaroundTime) {
            timeTag.appendChild(new Option('Add more', '__add_more__'));
        }

        if (!options.length) {
            return;
        }

        if (preserveCurrent && options.includes(currentValue)) {
            timeTag.value = currentValue;
        } else {
            timeTag.value = options[0];
        }
    };

    const ADD_TURNAROUND = '__add_more__';

    $(document).on('focus', '.turnaroundtime', function () {
        if (this.value !== ADD_TURNAROUND) {
            $(this).data('prev', this.value);
        }
    });

    $(document).on('change', '.turnaroundtime', function () {
        if (this.value !== ADD_TURNAROUND) {
            $(this).data('prev', this.value);
            return;
        }
        const previous = $(this).data('prev') || '';
        const shipmentSelect = this.closest('tr.count')
            ? this.closest('tr.count').querySelector('.shipping_service_select')
            : null;
        const serviceId = shipmentSelect ? shipmentSelect.value : '';
        this.value = previous;
        if (!serviceId) {
            if (window.toastr) {
                toastr.error('Select a shipment service first.');
            }
            return;
        }
        var $modal = $('#addTurnaroundModal');
        if (!$modal.parent().is('body')) {
            $modal.appendTo('body');
        }
        $('#addTurnaroundService').val(serviceId);
        $('#addTurnaroundFrom').val('');
        $('#addTurnaroundTo').val('');
        $('#addTurnaroundTerm').val('Business Days');
        $('#addTurnaroundModal').data('target-select', this).modal('show');
    });

    $('#addTurnaroundForm').on('submit', function (e) {
        e.preventDefault();
        const from = parseInt($('#addTurnaroundFrom').val(), 10);
        const to = parseInt($('#addTurnaroundTo').val(), 10);
        if (!from || !to || to <= from) {
            toastr.error('From must be less than To.');
            return;
        }
        const $btn = $('#addTurnaroundSubmit');
        $btn.prop('disabled', true);
        $.ajax({
            url: @json(url('admin/us-customer-order-latests/turnaround-times')),
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                shipment_service_id: $('#addTurnaroundService').val(),
                from: from,
                to: to,
                term: $('#addTurnaroundTerm').val()
            },
            success: function (res) {
                const text = res.data.text;
                const serviceId = String(res.data.shipment_service_id);
                if (!turnaroundTimesByService[serviceId]) {
                    turnaroundTimesByService[serviceId] = [];
                }
                if (turnaroundTimesByService[serviceId].indexOf(text) === -1) {
                    turnaroundTimesByService[serviceId].push(text);
                }
                document.querySelectorAll('tr.count').forEach(function (row) {
                    const ship = row.querySelector('.shipping_service_select');
                    const time = row.querySelector('.turnaroundtime');
                    if (!ship || !time || String(ship.value) !== serviceId) {
                        return;
                    }
                    if (![...time.options].some(function (opt) { return opt.value === text; })) {
                        const addMore = [...time.options].find(function (opt) { return opt.value === ADD_TURNAROUND; });
                        const option = new Option(text, text);
                        if (addMore) {
                            time.insertBefore(option, addMore);
                        } else {
                            time.appendChild(option);
                        }
                    }
                });
                const target = $('#addTurnaroundModal').data('target-select');
                if (target) {
                    target.value = text;
                    $(target).data('prev', text);
                }
                $('#addTurnaroundModal').modal('hide');
                toastr.success(res.message || 'Turnaround time saved.');
            },
            error: function (xhr) {
                const msg = (xhr.responseJSON && (xhr.responseJSON.message || (xhr.responseJSON.errors && Object.values(xhr.responseJSON.errors)[0][0])))
                    || 'Could not save turnaround time.';
                toastr.error(msg);
            },
            complete: function () {
                $btn.prop('disabled', false);
            }
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.shipping_service_select').forEach(function(select) {
            if (select.value) {
                updateTurnaroundSelect(select, true);
            }
        });
    });

    const historyPanel = document.getElementById("history-panel")
    const productHistoryPanel = document.getElementById("product-history-panel")


    let clickCount = 0;
    let clickTimer = null;
    let suppressSingleClick = false;

    // detect double and triple click
    $(document).on("dblclick", function(e) {
        console.log("double clicked");
        if (e.target.classList.contains("total-price-label") || e.target.closest(".total-price-label")) {
            const TR = e.target.closest("tr.count");
            if (TR) {
                const lastVersion = TR.querySelector("a.last-version");
                showDetails(lastVersion);
            }

        }
    });


    // detect double and triple click
    $(document).on("click", function(e) {
        clickCount++;

        if (clickCount === 3) {
            suppressSingleClick = true;
            const TR = e.target.closest("tr.count");
            if (TR) {
                const img = TR.querySelector("img.product");
                if (img) {
                    toggleProductHistoryPanel(img);
                }
            }

            clickCount = 0;
            clearTimeout(clickTimer);

            // Reset suppress flag after a short delay
            setTimeout(() => {
                suppressSingleClick = false;
            }, 300);
            return;
        }

        clearTimeout(clickTimer);
        clickTimer = setTimeout(() => {
            clickCount = 0;
        }, 300);
    });





    $(document).on("click", "body", function(e) {
        if (suppressSingleClick) {
            return; // ❌ stop single click if triple
        }
        console.log("body clicked", e.target);
        const calculatedMainDivs = document.querySelectorAll(".calculated-main-div")
        calculatedMainDivs.forEach((calculatedMainDiv) => {
            if (!calculatedMainDiv.contains(e.target)) {
                const tooltips = calculatedMainDiv.querySelectorAll(".tooltip");
                tooltips.forEach((tooltip) => {
                    if (tooltip) {
                        tooltip.classList.add("hide");
                    }
                });
            }
        })
        let bodyWidth = 100

        //check if e.target is not equal to img.gitmain
        if (e.target.classList.contains("gotomain") ||
            e.target.classList.contains("history-button") ||
            e.target.classList.contains("version-btn") ||
            e.target.classList.contains("old-quote-btn") ||
            e.target.classList.contains("close-icon") ||
            e.target.classList.contains("chat-btn") ||
            e.target.classList.contains("nestedTableModal") ||
            e.target.closest(".nestedTableModal") ||
            e.target.closest("form.pricingForm") ||
            e.target.classList.contains("pricingForm") ||
            e.target.classList.contains("query-modal-button") ||
            e.target.classList.contains("quote-version-diff-btn") || 
            e.target.classList.contains("quoteVersionDiffModal") ||
            e.target.closest(".quoteVersionDiffModal") ||
            e.target.closest(".ai-predict-tiers-btn") ||
            e.target.closest(".china-predict-pouch-btn") ||
            e.target.closest(".project-attachments-wrap") ||
            e.target.closest("#projectAttachmentPreviewModal") ||
            e.target.closest(".modal-backdrop")
        ) {
            console.log("closing body");
            return;
        }


        //check if click is not in div#product-history-panel
        //also check e.target is not the button have attribute onclick="toggleHistoryPanel(this)"
        if (!e.target.closest("#product-history-panel")) {
            if (productHistoryPanel.classList.contains("active")) {
                productHistoryPanel.classList.toggle("active");
            }
        }
        //check if click is not in div#product-history-panel
        if (!e.target.closest("#history-panel")) {
            console.log("closing history panel");
            if (historyPanel.classList.contains("active")) {
                historyPanel.classList.toggle("active");
            }
        } else {
            if (!e.target.classList.contains("close-btn")) {
                bodyWidth = 75
            }
        }

        if (!e.target.closest(".detail-container")) {
            document.querySelectorAll(".container-expanded").forEach((cont) => {
                cont.classList.remove('container-expanded');
            })
        } else {
            bodyWidth = 65
        }
        console.log("reducing body width", bodyWidth);
        $('.panel-bordered').css('width', bodyWidth + '%');
        if (bodyWidth == 100) {
            $('#nestedTableModal').modal('hide');
        }

    });






    // Cascading tier selection: When a tier is checked/unchecked in a project,
    // it will affect ONLY projects below (not above)
    $(document).on("change", ".tier-checkbox-cascade", function(e) {
        // Skip if this is a programmatic change (to prevent infinite loops)
        if ($(this).data('cascading')) {
            $(this).data('cascading', false);
            return;
        }

        const checkbox = $(this);
        const isChecked = checkbox.is(':checked');
        const tierValue = checkbox.data('tier');
        const currentProjectRow = checkbox.closest('tr.count');

        // Find all project rows
        const allProjectRows = $('tr.count');
        const currentIndex = allProjectRows.index(currentProjectRow);

        // Safety check: ensure we have a valid index
        if (currentIndex === -1) {
            console.warn('Could not find current project row index');
            return;
        }

        // IMPORTANT: Only get projects AFTER (below) the current one
        // slice(currentIndex + 1) means: start from (currentIndex + 1) to the end
        // This ensures we NEVER affect projects above (index < currentIndex)
        // Projects above are: slice(0, currentIndex) - these are NOT touched
        const projectsBelow = allProjectRows.slice(currentIndex + 1);

        // Apply the change to all projects BELOW only (never above)
        projectsBelow.each(function() {
            const projectRow = $(this);
            // Find the checkbox with the same tier in this project
            const tierCheckbox = projectRow.find(`.tier-checkbox-cascade[data-tier="${tierValue}"]`);

            if (tierCheckbox.length && tierCheckbox.is(':checked') !== isChecked) {
                // Mark as cascading to prevent recursive triggers
                tierCheckbox.data('cascading', true);
                // Set the checkbox state (this will trigger change event, but cascading flag prevents recursion)
                tierCheckbox.prop('checked', isChecked);
                if (typeof window.syncTierProductionCountryRequirement === 'function') {
                    window.syncTierProductionCountryRequirement(tierCheckbox.get(0));
                }
                // Reset the flag after a brief moment
                setTimeout(function() {
                    tierCheckbox.data('cascading', false);
                }, 10);
            }
        });
    });


    function toggleProductHistoryPanel(element = null) {
        const isShow = productHistoryPanel.classList.contains("active");
        if (!isShow) {
            updateProductHistoryData(element)
        } else {
            const historyData = productHistoryPanel.querySelector(".history-data")
            const table = historyData.querySelector(".data-table")

            if (table && $.fn.DataTable.isDataTable(table)) {
                $(table).DataTable().clear().destroy();
            }
            table.innerHTML = ""

            historyData.innerHTML = "<div class='spinner'></div>"
            // also set local storage as empty
            localStorage.setItem("productHistoryTableHTML", "")
        }
        productHistoryPanel.classList.toggle("active");
    }

    function toggleHistoryPanel(element = null) {
        console.log("history pannel clicked");
        //check if its show or hide
        const isShow = document.getElementById("history-panel").classList.contains("active");
        if (!isShow && element) {
            $('.panel-bordered').css('width', '75%');

            console.log("showing")
            console.log("requesting")
            if (!customerRecordFetched) {
                const queryId = element.getAttribute('data-id');
                if (queryId) {
                    $.get(`/admin/get-customer-history-from-query/${queryId}`).then((response) => {
                        historyPanel.querySelector(".history-data").innerHTML = response.html
                        $(historyPanel).find(".data-table").each(function () {
                            if ($.fn.DataTable.isDataTable(this)) {
                                $(this).DataTable().destroy();
                            }
                            $(this).DataTable({
                                order: false,
                                paging: true,
                                pageLength: 10,
                                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                                autoWidth: false
                            });
                        });
                        console.log("fetched customer history")
                    })
                }
            }
            // customerRecordFetched = true
        } else {
            $('.panel-bordered').css('width', '100%');

            console.log("hiding")
        }
        console.log("historyPanel", historyPanel)
        historyPanel.classList.toggle("active");
    }



    function updateProductHistoryData(element) {
        const queryDetailId = element.getAttribute('data-id');
        const historyData = productHistoryPanel.querySelector(".history-data")
        historyData.innerHTML = "<div class='spinner'></div>"
        if (queryDetailId) {
            const type = element.getAttribute('data-type');
            let typeParam = type ? `?type=${type}` : '';
            const productDataTypes = productHistoryPanel.querySelectorAll(".product-data-type")
            productDataTypes.forEach((productDataType) => {
                productDataType.checked = productDataType.id === element.id
            })
            const params = new URLSearchParams(window.location.search);
            const newParam = params.get('new');
            if(newParam && newParam == 1){
                typeParam = typeParam ? `${typeParam}&new=1` : '?new=1';
            }
            $.get(`/admin/get-product-history-from-query-detail/${queryDetailId}${typeParam}`).then((response) => {
                historyData.innerHTML = response.html
                const productHistoryTableInStorage = productHistoryPanel.querySelector(".data-table");
                if (productHistoryTableInStorage) {
                    localStorage.setItem(
                        "productHistoryTableHTML",
                        productHistoryTableInStorage.outerHTML
                    );
                }
                const dt = $(productHistoryPanel).find(".data-table").DataTable({
                    order: [1, 'desc'],
                    lengthMenu: [10]
                });
                const nearestCb = historyData.querySelector("#check-nearest");
                if (nearestCb && nearestCb.checked && typeof sortProductHistoryTbodyByNearest === "function") {
                    dt.destroy();
                    const tbl = historyData.querySelector(".data-table");
                    sortProductHistoryTbodyByNearest(tbl);
                    $(tbl).DataTable({
                        order: false,
                        lengthMenu: [10]
                    });
                }
            })
        } else {
            alert("Detail Id Not found")
        }
    }

    function handelTabs(selectElement) {
        const selectedOption = selectElement.options[selectElement.selectedIndex]
        const tab_id = selectedOption.getAttribute("data-id")
        const container = selectElement.closest(".container-main")
        const tabContent = container.querySelector(".tab-content")
        const tabs = tabContent.querySelectorAll(".tab-pane")
        tabs.forEach((tab) => {
            if (tab.id === tab_id) {
                if (!tab.classList.contains("active")) {
                    tab.classList.add("active")
                }
            } else {
                if (tab.classList.contains("active")) {
                    tab.classList.remove("active")
                }
            }
        })
    }



    function shouldOpenQuoteInModal() {
        // ONLY mobile price calculator — desktop must keep the side detail panel
        const deviceInput = document.getElementById('_price_calc_device');
        if (deviceInput && String(deviceInput.value).toLowerCase() === 'mobile') {
            return true;
        }
        if (document.body.classList.contains('mobile-price-calc') || document.documentElement.classList.contains('mobile-price-calc')) {
            return true;
        }
        return false;
    }

    function ensureQuoteViewModal() {
        let modal = document.getElementById('quoteViewModal');
        if (modal && !modal.classList.contains('quote-view-fullscreen')) {
            modal.remove();
            const oldCss = document.getElementById('quoteViewFullscreenCss');
            if (oldCss) oldCss.remove();
            modal = null;
        }
        if (modal) {
            return modal;
        }

        const modalHtml = `
            <div id="quoteViewModal" class="modal fade quote-view-fullscreen" tabindex="-1" role="dialog" aria-labelledby="quoteViewModalLabel">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                            <h4 class="modal-title" id="quoteViewModalLabel">Quote View</h4>
                        </div>
                        <div class="modal-body" id="quoteViewModalBody">
                            <div id="quoteViewModalLoader" class="quote-view-loader">
                                <i class="glyphicon glyphicon-refresh glyphicon-spin"></i> Loading...
                            </div>
                            <iframe id="quoteViewFrame" title="Quote View" src="about:blank"></iframe>
                        </div>
                    </div>
                </div>
            </div>
            <style id="quoteViewFullscreenCss">
                #quoteViewModal.quote-view-fullscreen {
                    z-index: 2000 !important;
                    padding: 0 !important;
                }
                #quoteViewModal.quote-view-fullscreen .modal-dialog {
                    width: 100vw !important;
                    max-width: 100vw !important;
                    height: 100% !important;
                    min-height: 100vh !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    position: fixed !important;
                    left: 0 !important;
                    top: 0 !important;
                    right: 0 !important;
                    bottom: 0 !important;
                    transform: none !important;
                }
                #quoteViewModal.quote-view-fullscreen .modal-content {
                    width: 100% !important;
                    height: 100% !important;
                    min-height: 100vh !important;
                    max-height: none !important;
                    border: none !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                    display: flex !important;
                    flex-direction: column !important;
                }
                #quoteViewModal.quote-view-fullscreen .modal-header {
                    flex-shrink: 0 !important;
                    background: linear-gradient(135deg, #163a4f 0%, #1f6f8b 100%) !important;
                    border: none !important;
                    color: #fff !important;
                    padding: 12px 14px !important;
                }
                #quoteViewModal.quote-view-fullscreen .modal-title {
                    color: #fff !important;
                    font-weight: 700 !important;
                    font-size: 16px !important;
                }
                #quoteViewModal.quote-view-fullscreen .modal-header .close {
                    color: #fff !important;
                    opacity: 0.95 !important;
                    text-shadow: none !important;
                    font-size: 28px !important;
                    font-weight: 400 !important;
                }
                #quoteViewModal.quote-view-fullscreen .modal-body {
                    position: relative !important;
                    flex: 1 1 auto !important;
                    height: calc(100vh - 52px) !important;
                    min-height: 0 !important;
                    overflow: hidden !important;
                    padding: 0 !important;
                    background: #eef2f6 !important;
                    width: 100% !important;
                }
                #quoteViewModalLoader.quote-view-loader {
                    position: absolute;
                    inset: 0;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 2;
                    color: #64748b;
                    background: #eef2f6;
                }
                #quoteViewFrame {
                    position: absolute;
                    inset: 0;
                    width: 100%;
                    height: 100%;
                    border: 0;
                    display: block;
                    background: #eef2f6;
                }
                body.modal-open .modal-backdrop.in,
                body.modal-open .modal-backdrop.show {
                    display: block !important;
                    z-index: 1990 !important;
                    opacity: 0.55 !important;
                }
            </style>`;
        document.body.insertAdjacentHTML('beforeend', modalHtml);

        $('#quoteViewModal').on('hidden.bs.modal', function () {
            const frame = document.getElementById('quoteViewFrame');
            if (frame) {
                frame.src = 'about:blank';
            }
        });

        return document.getElementById('quoteViewModal');
    }

    async function openQuoteViewModal(html) {
        const modal = ensureQuoteViewModal();
        const loader = document.getElementById('quoteViewModalLoader');
        const frame = document.getElementById('quoteViewFrame');
        const body = document.getElementById('quoteViewModalBody');

        if (loader) loader.style.display = 'flex';

        const writeIntoFrame = (contentHtml) => {
            try {
                const doc = frame.contentDocument || frame.contentWindow.document;
                doc.open();
                doc.write('<!DOCTYPE html><html><head><meta charset="utf-8">');
                doc.write('<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">');
                doc.write('<base href="' + window.location.origin + '/">');
                doc.write('</head><body style="margin:0;padding:0;background:#eef2f6;">');
                doc.write(contentHtml || '<div style="padding:24px;text-align:center;color:#b91c1c;">Unable to load quote view.</div>');
                doc.write('</body></html>');
                doc.close();
            } catch (e) {
                console.error(e);
                body.innerHTML = contentHtml || '';
            }
            if (loader) loader.style.display = 'none';
        };

        writeIntoFrame(html);
        $(modal).modal({
            backdrop: true,
            keyboard: true,
            show: true
        });
    }

    async function showDetails(button, linkType = null) {
        const url = button && button.getAttribute("data-action");
        console.log("url11111", url);
        if (!url) {
            return;
        }

        // Mobile calculator only → fullscreen modal
        if (shouldOpenQuoteInModal()) {
            const fetchUrl = url.includes('?') ? url + '&embed=1' : url + '?embed=1';
            const html = linkType === "pdf" ? makePdfViewHTML(url) : await getHTMLOfDetail(fetchUrl);
            await openQuoteViewModal(html);
            return;
        }

        // Desktop / original path → side detail panel (unchanged behavior)
        $('.panel-bordered').css('width', '65%');

        let html;
        if (linkType === "pdf") {
            html = makePdfViewHTML(url);
        } else {
            html = await getHTMLOfDetail(url);
        }

        const container = button.closest(".container-main");
        const detailContent = container && container.querySelector('.detail-content');
        if (!container || !detailContent) {
            return;
        }
        container.classList.add('container-expanded');
        detailContent.innerHTML = html;
        updateSelectBoxes(detailContent);
    }

    function hideDetails(button) {
        $('.panel-bordered').css('width', '100%');
        document.querySelectorAll(".container-expanded").forEach((cont) => {
            cont.classList.remove('container-expanded');
        });
        const quoteModal = document.getElementById('quoteViewModal');
        if (quoteModal && ($(quoteModal).hasClass('in') || $(quoteModal).hasClass('show'))) {
            $(quoteModal).modal('hide');
        }
    }

    async function getHTMLOfDetail(url) {
        try {
            return await $.get(url);
        } catch (error) {
            console.error("Error fetching data:", error);
            return null;
        }
    }

    function updateSelectBoxes(container) {
        const selectBoxes = container.querySelectorAll("select")
        selectBoxes.forEach((select) => {
            $(select).select2()
        })
    }

    function makePdfViewHTML(url) {
        return `<div style="width: 100%"><object data="${url}" type="application/pdf"><p>Unable to display PDF file. <a href="${url}">Download</a> instead.</p></object></div>`

    }

    $(document).on('change', '.shipping_service_select', function() {
        const TR = $(this).closest("tr.count");
        const type = $(this).attr('data-type');
        const selectedOption = $(this).find(":selected");
        const TargetTRId = TR.data("id");
        const serviceId = selectedOption.val();
        const shipmentSelects = document.querySelectorAll('tr.count .shipping_service_select');

        shipmentSelects.forEach((shipmentSelect) => {
            const row = shipmentSelect.closest('tr.count');
            const rowId = row ? row.getAttribute('data-id') : null;
            if (rowId == TargetTRId || type == 4) {
                updateTurnaroundSelect(shipmentSelect, false);
            }
        });
    });

    // Total Qty tier inputs: use capture phase so we run before any handler that might stop propagation
    document.addEventListener('click', function(e) {
        if (e.target.closest('.ai-predict-tiers-btn') || e.target.closest('.china-predict-pouch-btn')) {
            return;
        }

        const fadeEl = e.target.closest('.fade-highlight');
        if (!fadeEl) {
            return;
        }

        const TR = fadeEl.closest("tr.count");
        if (TR) {
            const img = TR.querySelector("img.product");
            if (img) {
                toggleProductHistoryPanel(img);
            }
        }
    }, true);

    function escapeQuoteVersionHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function splitFinishesList(value) {
        return String(value ?? '')
            .split(',')
            .map(function(item) { return item.trim(); })
            .filter(Boolean);
    }

    function renderQuoteVersionListDiff(prevValue, currValue) {
        const prevItems = splitFinishesList(prevValue);
        const currItems = splitFinishesList(currValue);
        const prevSet = new Set(prevItems);
        const currSet = new Set(currItems);
        const parts = [];

        prevItems.forEach(function(item) {
            if (!currSet.has(item)) {
                parts.push('<span class="diff-removed">' + escapeQuoteVersionHtml(item) + '</span>');
            }
        });

        currItems.forEach(function(item) {
            if (!prevSet.has(item)) {
                parts.push('<span class="diff-added">' + escapeQuoteVersionHtml(item) + '</span>');
            } else {
                parts.push(escapeQuoteVersionHtml(item));
            }
        });

        return parts.length ? parts.join(', ') : escapeQuoteVersionHtml(currValue);
    }

    function renderQuoteVersionFieldDiff(prevValue, currValue, isList) {
        const prev = String(prevValue ?? '');
        const curr = String(currValue ?? '');

        if (!prev) {
            return curr ? '<span class="diff-added">' + escapeQuoteVersionHtml(curr) + '</span>' : '';
        }

        if (prev === curr) {
            return escapeQuoteVersionHtml(curr);
        }

        if (isList) {
            return renderQuoteVersionListDiff(prev, curr);
        }

        return '<span class="diff-removed">' + escapeQuoteVersionHtml(prev) + '</span> ' +
            '<span class="diff-added">' + escapeQuoteVersionHtml(curr) + '</span>';
    }

    function buildQuoteVersionDiffTable(versions, tier) {
        const qtyKey = 'qty_t' + tier;
        const priceKey = 'price_t' + tier;
        let html = '<div class="table-responsive"><table class="table table-bordered quote-version-diff-table">';
        html += '<thead><tr><th>Version</th><th>Dimensions</th><th>SKU</th><th>Qty</th><th>Price</th><th>Material</th><th>Finishes</th></tr></thead><tbody>';

        versions.forEach(function(row, index) {
            const prev = index > 0 ? versions[index - 1] : null;
            const qty = row[qtyKey] ?? row.qty_t1 ?? '';
            const price = row[priceKey] ?? row.price_t1 ?? '';

            html += '<tr>';
            html += '<td>V' + row.version + '</td>';
            html += '<td>' + (prev
                ? renderQuoteVersionFieldDiff(prev.dimensions, row.dimensions, false)
                : escapeQuoteVersionHtml(row.dimensions)) + '</td>';
            html += '<td>' + (prev
                ? renderQuoteVersionFieldDiff(prev.sku, row.sku, false)
                : escapeQuoteVersionHtml(row.sku)) + '</td>';
            html += '<td>' + (prev
                ? renderQuoteVersionFieldDiff(prev[qtyKey], qty, false)
                : escapeQuoteVersionHtml(qty)) + '</td>';
            html += '<td>' + (prev
                ? renderQuoteVersionFieldDiff(prev[priceKey], price, false)
                : escapeQuoteVersionHtml(price)) + '</td>';
            html += '<td>' + (prev
                ? renderQuoteVersionFieldDiff(prev.material, row.material, false)
                : escapeQuoteVersionHtml(row.material)) + '</td>';
            html += '<td>' + (prev
                ? renderQuoteVersionFieldDiff(prev.finishes, row.finishes, true)
                : escapeQuoteVersionHtml(row.finishes)) + '</td>';
            html += '</tr>';
        });

        html += '</tbody></table></div>';
        html += '<p class="text-muted" style="font-size:11px;margin-top:8px;">' +
            '<span class="diff-added" style="padding:1px 4px;">Blue</span> = added &nbsp; ' +
            '<span class="diff-removed" style="padding:1px 4px;">Red</span> = removed (compared to previous version). ' +
            'Qty and price use tier T' + tier + '.</p>';

        return html;
    }

    $(document).on('click', '.quote-version-diff-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();

        const queryDetailId = $(this).data('query-detail-id');
        const tier = $(this).data('tier') || 1;
        const modalBody = document.getElementById('quoteVersionDiffModalBody');

        if (!queryDetailId || !modalBody) {
            return;
        }

        modalBody.innerHTML = '<div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Loading...</div>';
        $('#quoteVersionDiffModal').modal('show');

        $.get('/admin/get-quote-version-history/' + queryDetailId)
            .done(function(response) {
                if (response.status !== 'success' || !response.versions || !response.versions.length) {
                    modalBody.innerHTML = '<div class="alert alert-warning">No version history found.</div>';
                    return;
                }
                modalBody.innerHTML = buildQuoteVersionDiffTable(response.versions, tier);
            })
            .fail(function(xhr) {
                const message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Failed to load version history.';
                modalBody.innerHTML = '<div class="alert alert-danger">' + escapeQuoteVersionHtml(message) + '</div>';
            });
    });

    function applyQueryHistoryIcons(details) {
        document.querySelectorAll('.tier-history-icon').forEach(function(el) {
            const detailId = String(el.getAttribute('data-detailid') || '');
            const tier = String(el.getAttribute('data-number') || '');
            const detail = details[detailId] || details[parseInt(detailId, 10)];
            const loading = el.querySelector('.tier-history-loading');
            const indicators = el.querySelector('.tier-history-indicators');
            const approvedBadge = el.querySelector('.tier-history-approved');
            const upArrow = el.querySelector('.tier-history-up');
            const downArrow = el.querySelector('.tier-history-down');
            const equalMark = el.querySelector('.tier-history-equal');
            const matches = detail && detail.qty_matches
                ? (detail.qty_matches[tier] || detail.qty_matches[parseInt(tier, 10)])
                : null;

            if (loading) {
                loading.style.display = 'none';
            }

            [approvedBadge, upArrow, downArrow, equalMark].forEach(function(badge) {
                if (badge) {
                    badge.style.display = 'none';
                }
            });

            const hasHistory = detail
                && detail.same_product_found
                && matches
                && (matches.qtyEqual || matches.qtyUp || matches.qtyDown || matches.anyApproved);

            if (!hasHistory || !indicators) {
                el.style.display = 'none';
                return;
            }

            const hints = [];

            if (matches.anyApproved && approvedBadge) {
                hints.push('Same quantity approved and paid in history');
                approvedBadge.style.display = 'inline-flex';
            }
            if (matches.qtyEqual && equalMark) {
                hints.push('Exact quantity match in history');
                equalMark.style.display = 'inline-flex';
            }
            if (matches.qtyUp && upArrow) {
                hints.push('Higher quantity found in history');
                upArrow.style.display = 'inline-flex';
            }
            if (matches.qtyDown && downArrow) {
                hints.push('Lower quantity found in history');
                downArrow.style.display = 'inline-flex';
            }

            if (hints.length) {
                indicators.title = hints.join(' • ');
                indicators.style.display = 'inline-flex';
                return;
            }

            el.style.display = 'none';
        });
    }

    function loadQueryHistoryFoundAsync() {
        const queryIdInput = document.getElementById('_query_id');
        const queryId = queryIdInput ? queryIdInput.value : null;
        console.log("queryId",queryId)

        if (!document.querySelector('.tier-history-icon')) {
            console.log("no tier-history-icon found")
            return;
        }

        if (!queryId) {
            document.querySelectorAll('.tier-history-icon').forEach(function(el) {
                el.style.display = 'none';
            });
            return;
        }

        const fetchHistory = function() {
            console.log("fetchHistory", queryId)
            $.get('/admin/us-customer-order-latests/' + queryId + '/query-history-found')
                .done(function(response) {
                    if (response && response.success) {
                        applyQueryHistoryIcons(response.details || {});
                    } else {
                        applyQueryHistoryIcons({});
                    }
                })
                .fail(function() {
                    document.querySelectorAll('.tier-history-icon').forEach(function(el) {
                        const loading = el.querySelector('.tier-history-loading');
                        if (loading) {
                            loading.style.display = 'none';
                        }
                        el.style.display = 'none';
                    });
                });
        };

        if ('requestIdleCallback' in window) {
            requestIdleCallback(fetchHistory, { timeout: 2500 });
        } else {
            setTimeout(fetchHistory, 0);
        }
    }

    document.addEventListener('DOMContentLoaded', loadQueryHistoryFoundAsync);

    @if(checkUserRoles('admin'))
    document.addEventListener('dblclick', function(e) {
        const img = e.target.closest('img.china, img.usa');
        if (!img) {
            return;
        }
        e.preventDefault();
        const wrap = img.closest('.plan-flag') || img.parentElement;
        const tierBox = img.closest('.suggested-parent-div');
        if (!wrap || !tierBox) {
            return;
        }
        let select = wrap.querySelector('.secondary-facility-select');
        if (select) {
            select.focus();
            return;
        }
        select = document.createElement('select');
        select.className = 'secondary-facility-select';
        select.style.cssText = 'font-size:11px;height:24px;padding:0 2px;max-width:110px;';
        const current = tierBox.getAttribute('data-secondary') || '';
        [['', 'Please select'], ['colorwing', 'ColorWing']].forEach(function(option) {
            const el = document.createElement('option');
            el.value = option[0];
            el.textContent = option[1];
            if (option[0] === current) {
                el.selected = true;
            }
            select.appendChild(el);
        });
        wrap.appendChild(select);
        select.addEventListener('change', function() {
            const value = select.value;
            const hidden = tierBox.querySelector('.secondary-facility-input');
            if (hidden) {
                hidden.value = value;
            }
            tierBox.setAttribute('data-secondary', value);
            tierBox.setAttribute('data-secondary-manual', '1');
            tierBox.removeAttribute('data-secondary-auto');
            let label = wrap.querySelector('.secondary-facility-label');
            if (value === 'colorwing') {
                if (!label) {
                    label = document.createElement('span');
                    label.className = 'secondary-facility-label';
                    label.style.cssText = 'font-size:10px;font-weight:700;color:#0f766e;line-height:1;';
                    wrap.appendChild(label);
                }
                label.textContent = 'ColorWing';
            } else if (label) {
                label.remove();
            }
        });
        select.focus();
    });
    @endif
</script>
