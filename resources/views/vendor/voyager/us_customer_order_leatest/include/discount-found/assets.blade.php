@if (empty($discountFoundAssetsRendered))
    @php
        view()->share('discountFoundAssetsRendered', true);
    @endphp

    <style>
        .discount-found-row td {
            background: linear-gradient(180deg, #fff7ed 0%, #ffedd5 100%) !important;
            padding: 12px 8px !important;
            border-top: 1px solid #fdba74 !important;
        }

        .discount-found-label {
            display: flex;
            justify-content: end;
            align-items: center;
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            color: #c2410c;
        }

        .discount-found-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            max-width: 100%;
            padding: 8px 10px;
            border: 1px solid #fb923c;
            border-radius: 8px;
            background: linear-gradient(180deg, #fff 0%, #fff7ed 100%);
            color: #c2410c;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.2;
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(194, 65, 12, 0.12);
            transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }

        .discount-found-btn:hover {
            background: linear-gradient(180deg, #ffedd5 0%, #fed7aa 100%);
            box-shadow: 0 2px 8px rgba(194, 65, 12, 0.18);
            transform: translateY(-1px);
            color: #9a3412;
        }

        .discount-found-btn i {
            font-size: 13px;
        }

        .discount-found-empty {
            color: #b45309;
            opacity: 0.45;
            font-weight: 600;
        }

        .df-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 10050;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(28, 25, 23, 0.55);
            backdrop-filter: blur(2px);
        }

        .df-modal-overlay.is-open {
            display: flex;
        }

        .df-modal {
            width: 100%;
            max-width: 420px;
            background: #fffaf5;
            border-radius: 16px;
            border: 1px solid #fed7aa;
            box-shadow: 0 20px 50px rgba(28, 25, 23, 0.28);
            overflow: hidden;
            animation: dfModalIn 0.18s ease-out;
        }

        @keyframes dfModalIn {
            from {
                opacity: 0;
                transform: translateY(8px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .df-modal__header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 18px;
            background: linear-gradient(135deg, #ea580c 0%, #c2410c 100%);
            color: #fff;
        }

        .df-modal__header h4 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 0.01em;
        }

        .df-modal__header small {
            display: block;
            margin-top: 3px;
            font-size: 12px;
            opacity: 0.9;
            font-weight: 500;
        }

        .df-modal__close {
            border: 0;
            background: rgba(255, 255, 255, 0.18);
            color: #fff;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            font-size: 20px;
            line-height: 1;
            cursor: pointer;
        }

        .df-modal__close:hover {
            background: rgba(255, 255, 255, 0.28);
        }

        .df-modal__body {
            padding: 18px;
        }

        .df-summary {
            margin: 0;
            padding: 0;
            list-style: none;
            border-radius: 12px;
            border: 1px solid #ffedd5;
            overflow: hidden;
            background: #fff;
        }

        .df-summary li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            padding: 13px 16px;
            border-bottom: 1px solid #ffedd5;
            font-size: 14px;
        }

        .df-summary li:last-child {
            border-bottom: 0;
        }

        .df-summary__label {
            color: #78716c;
            font-weight: 600;
        }

        .df-summary__value {
            color: #1c1917;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .df-summary__value.is-discount {
            color: #dc2626;
        }

        .df-summary li.is-total {
            background: #ecfdf5;
            border-top: 2px solid #a7f3d0;
        }

        .df-summary li.is-total .df-summary__label,
        .df-summary li.is-total .df-summary__value {
            color: #047857;
            font-size: 15px;
        }
    </style>

    <script>
        (function () {
            if (window.__discountFoundModalBound) {
                return;
            }
            window.__discountFoundModalBound = true;

            function money(value) {
                var n = parseFloat(value);
                if (isNaN(n)) {
                    n = 0;
                }
                return '$' + n.toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function ensureModal() {
                var overlay = document.getElementById('discount-found-modal-overlay');
                if (overlay) {
                    return overlay;
                }

                overlay = document.createElement('div');
                overlay.id = 'discount-found-modal-overlay';
                overlay.className = 'df-modal-overlay';
                overlay.innerHTML =
                    '<div class="df-modal" role="dialog" aria-modal="true" aria-labelledby="df-modal-title">' +
                    '  <div class="df-modal__header">' +
                    '    <div>' +
                    '      <h4 id="df-modal-title">Discount Summary</h4>' +
                    '      <small id="df-modal-inv-ref"></small>' +
                    '    </div>' +
                    '    <button type="button" class="df-modal__close" aria-label="Close">&times;</button>' +
                    '  </div>' +
                    '  <div class="df-modal__body">' +
                    '    <ul class="df-summary">' +
                    '      <li><span class="df-summary__label">Invoice Total</span><span class="df-summary__value" data-df="invoice_total"></span></li>' +
                    '      <li data-df-row="shipping"><span class="df-summary__label">Shipping</span><span class="df-summary__value" data-df="shipping"></span></li>' +
                    '      <li><span class="df-summary__label">Discount</span><span class="df-summary__value is-discount" data-df="discount"></span></li>' +
                    '      <li class="is-total"><span class="df-summary__label">Total</span><span class="df-summary__value" data-df="total"></span></li>' +
                    '    </ul>' +
                    '  </div>' +
                    '</div>';

                document.body.appendChild(overlay);

                overlay.addEventListener('click', function (e) {
                    if (e.target === overlay) {
                        closeModal();
                    }
                });
                overlay.querySelector('.df-modal__close').addEventListener('click', closeModal);
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        closeModal();
                    }
                });

                return overlay;
            }

            function openModal(btn) {
                var overlay = ensureModal();
                var shipping = parseFloat(btn.getAttribute('data-shipping') || '0') || 0;

                overlay.querySelector('#df-modal-inv-ref').textContent =
                    'Invoice ' + (btn.getAttribute('data-inv-ref') || '');
                overlay.querySelector('[data-df="invoice_total"]').textContent =
                    money(btn.getAttribute('data-invoice-total'));
                overlay.querySelector('[data-df="shipping"]').textContent = money(shipping);
                overlay.querySelector('[data-df="discount"]').textContent =
                    '-' + money(btn.getAttribute('data-discount'));
                overlay.querySelector('[data-df="total"]').textContent =
                    money(btn.getAttribute('data-total'));

                var shippingRow = overlay.querySelector('[data-df-row="shipping"]');
                if (shippingRow) {
                    shippingRow.style.display = shipping > 0 ? 'flex' : 'none';
                }

                overlay.classList.add('is-open');
            }

            function closeModal() {
                var overlay = document.getElementById('discount-found-modal-overlay');
                if (overlay) {
                    overlay.classList.remove('is-open');
                }
            }

            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.discount-found-btn');
                if (!btn) {
                    return;
                }
                e.preventDefault();
                openModal(btn);
            });
        })();
    </script>
@endif
