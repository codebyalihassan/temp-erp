{{-- Sales-only: remind about Quote Created quotes without a tag (last 2 months) --}}
<style>
    #untaggedQuoteReminderModal .modal-dialog {
        width: 640px;
        max-width: calc(100% - 32px);
        margin: 60px auto;
    }
    #untaggedQuoteReminderModal .modal-content {
        border: 0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 22px 60px rgba(15, 23, 42, 0.3);
    }
    #untaggedQuoteReminderModal .uqr-header {
        position: relative;
        padding: 28px 56px 24px 28px;
        background: linear-gradient(135deg, #0f766e 0%, #115e59 55%, #134e4a 100%);
        color: #fff;
    }
    #untaggedQuoteReminderModal .uqr-header .close {
        position: absolute;
        top: 14px;
        right: 16px;
        color: #fff;
        opacity: 0.85;
        text-shadow: none;
        font-size: 32px;
        font-weight: 400;
        line-height: 1;
    }
    #untaggedQuoteReminderModal .uqr-header .close:hover {
        opacity: 1;
        color: #fff;
    }
    #untaggedQuoteReminderModal .uqr-eyebrow {
        display: inline-block;
        margin: 0 0 10px;
        padding: 4px 12px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.16);
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    #untaggedQuoteReminderModal .uqr-title {
        margin: 0;
        font-size: 26px;
        font-weight: 700;
        line-height: 1.25;
        color: #fff;
    }
    #untaggedQuoteReminderModal .uqr-body {
        padding: 28px 28px 10px;
        background: #f8fafc;
    }
    #untaggedQuoteReminderModal .uqr-card {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 22px;
        border-radius: 14px;
        background: #fff;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    #untaggedQuoteReminderModal .uqr-count {
        flex: 0 0 auto;
        min-width: 88px;
        height: 88px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 14px;
        background: #fff7ed;
        border: 1px solid #fed7aa;
        color: #c2410c;
        font-size: 36px;
        font-weight: 800;
        line-height: 1;
    }
    #untaggedQuoteReminderModal .uqr-copy {
        margin: 0;
        color: #334155;
        font-size: 16px;
        line-height: 1.5;
    }
    #untaggedQuoteReminderModal .uqr-copy strong {
        display: block;
        margin-bottom: 6px;
        color: #0f172a;
        font-size: 17px;
    }
    #untaggedQuoteReminderModal .uqr-hint {
        margin: 14px 2px 0;
        color: #64748b;
        font-size: 13px;
    }
    #untaggedQuoteReminderModal .uqr-footer {
        padding: 18px 28px 24px;
        background: #f8fafc;
        border-top: 0;
        text-align: right;
    }
    #untaggedQuoteReminderModal .uqr-btn-close {
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #475569;
        border-radius: 8px;
        padding: 10px 18px;
        font-size: 14px;
        font-weight: 600;
    }
    #untaggedQuoteReminderModal .uqr-btn-close:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    #untaggedQuoteReminderModal .uqr-btn-update {
        margin-left: 10px;
        border: 0;
        background: #0f766e;
        color: #fff;
        border-radius: 8px;
        padding: 10px 20px;
        font-size: 14px;
        font-weight: 700;
        box-shadow: 0 8px 16px rgba(15, 118, 110, 0.25);
    }
    #untaggedQuoteReminderModal .uqr-btn-update:hover,
    #untaggedQuoteReminderModal .uqr-btn-update:focus {
        background: #0d9488;
        color: #fff;
    }
</style>

<div class="modal fade" id="untaggedQuoteReminderModal" tabindex="-1" role="dialog"
    aria-labelledby="untaggedQuoteReminderLabel" aria-hidden="true" data-backdrop="true" data-keyboard="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="uqr-header">
                <button type="button" class="close untagged-quote-reminder-close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <div class="uqr-eyebrow">Sales reminder</div>
                <h4 class="uqr-title" id="untaggedQuoteReminderLabel">Pending Quote Tags</h4>
            </div>
            <div class="modal-body uqr-body">
                <div class="uqr-card">
                    <div class="uqr-count" id="untaggedQuoteReminderCount">0</div>
                    <p class="uqr-copy">
                        <strong>Quotes without a tag or status update</strong>
                        Quotes from the last 2 months are still pending in the Quote Created list. Please update them.
                    </p>
                </div>
                <p class="uqr-hint">Update now will take you to the Quote Created tab.</p>
            </div>
            <div class="modal-footer uqr-footer">
                <button type="button" class="btn uqr-btn-close untagged-quote-reminder-close" data-dismiss="modal">Close</button>
                <button type="button" class="btn uqr-btn-update" id="untaggedQuoteReminderUpdateBtn">Update now</button>
            </div>
        </div>
    </div>
</div>


<script>
    (function() {
        if (window.__untaggedQuoteReminderInit) {
            return;
        }
        window.__untaggedQuoteReminderInit = true;

        var COUNT_URL = @json(url('admin/us-customer-order-latests/get/untagged-quotes-count'));
        var RFQ_URL = @json(url('admin/us-customer-order-latests'));
        var INTERVAL_MS = 15 * 60 * 1000;
        var STORAGE_KEY = 'untaggedQuoteReminderLastShownAt';
        var FETCH_KEY = 'untaggedQuoteReminderLastFetchedAt';
        var $modal = $('#untaggedQuoteReminderModal');

        function formatNow() {
            var d = new Date();
            var pad = function(n) { return n < 10 ? '0' + n : String(n); };
            return pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
        }

        function nextAllowedAt(ts) {
            var d = new Date(ts + INTERVAL_MS);
            var pad = function(n) { return n < 10 ? '0' + n : String(n); };
            return pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
        }

        function getLastShownAt() {
            try {
                return parseInt(localStorage.getItem(STORAGE_KEY) || '0', 10) || 0;
            } catch (e) {
                return 0;
            }
        }

        function markShownNow() {
            try {
                localStorage.setItem(STORAGE_KEY, String(Date.now()));
            } catch (e) {}
        }

        function getLastFetchedAt() {
            try {
                return parseInt(localStorage.getItem(FETCH_KEY) || '0', 10) || 0;
            } catch (e) {
                return 0;
            }
        }

        function markFetchedAt(ts) {
            try {
                localStorage.setItem(FETCH_KEY, String(ts));
            } catch (e) {}
        }

        function msUntilNextFetch() {
            var last = getLastFetchedAt();
            if (!last) {
                return 0;
            }
            var remaining = INTERVAL_MS - (Date.now() - last);
            return remaining > 0 ? remaining : 0;
        }

        function canShowNow() {
            var last = getLastShownAt();
            if (!last) {
                return true;
            }
            return (Date.now() - last) >= INTERVAL_MS;
        }

        function isModalOpen() {
            return $modal.hasClass('in') || $modal.hasClass('show');
        }

        function hideReminder() {
            $modal.modal('hide');
        }

        function showReminder(count) {
            if (!count || count < 1) {
                console.log('[UntaggedQuoteReminder] ' + formatNow() + ' | modal skipped (count is 0)');
                return;
            }
            if (!canShowNow()) {
                console.log('[UntaggedQuoteReminder] ' + formatNow() + ' | modal skipped (cooldown until ~' + nextAllowedAt(getLastShownAt()) + ')');
                return;
            }
            if (isModalOpen()) {
                $('#untaggedQuoteReminderCount').text(count);
                return;
            }
            $('#untaggedQuoteReminderCount').text(count);
            markShownNow();
            console.log('[UntaggedQuoteReminder] ' + formatNow() + ' | opening modal for count ' + count + ' | next allowed ~' + nextAllowedAt(Date.now()));
            $modal.modal({
                backdrop: true,
                keyboard: true,
                show: true
            });
        }

        function fetchAndRemind() {
            var wait = msUntilNextFetch();
            if (wait > 0) {
                console.log('[UntaggedQuoteReminder] ' + formatNow() + ' | count request skipped (next ~' + nextAllowedAt(getLastFetchedAt()) + ')');
                return;
            }
            markFetchedAt(Date.now());
            console.log('[UntaggedQuoteReminder] check at ' + formatNow());
            $.ajax({
                url: COUNT_URL,
                method: 'GET',
                dataType: 'json',
                cache: false,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
                .done(function(response) {
                    var count = (response && response.status === 'success')
                        ? (parseInt(response.count, 10) || 0)
                        : 0;
                    console.log('[UntaggedQuoteReminder] ' + formatNow() + ' | pending count: ' + count);
                    showReminder(count);
                })
                .fail(function(xhr) {
                    markFetchedAt(Date.now() - INTERVAL_MS + (2 * 60 * 1000));
                    console.log('[UntaggedQuoteReminder] ' + formatNow() + ' | count request failed', xhr.status);
                });
        }

        $(document).on('click', '.untagged-quote-reminder-close', function(e) {
            e.preventDefault();
            markShownNow();
            hideReminder();
        });

        $modal.on('hide.bs.modal', function() {
            markShownNow();
        });

        $('#untaggedQuoteReminderUpdateBtn').on('click', function() {
            markShownNow();
            try {
                localStorage.setItem('us-customer-order-latests_tab', 'quoteCreated');
            } catch (e) {}
            window.location.href = RFQ_URL;
        });

        $(function() {
            var wait = msUntilNextFetch();
            console.log('[UntaggedQuoteReminder] started at ' + formatNow() + ' | next count request in ' + Math.round(wait / 1000) + 's');
            setTimeout(function tick() {
                fetchAndRemind();
                setTimeout(tick, INTERVAL_MS);
            }, wait);
        });
    })();
</script>
