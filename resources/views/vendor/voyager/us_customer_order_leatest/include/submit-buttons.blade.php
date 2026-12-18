<input type="hidden" id="_comments" name="_comments">
<input type="hidden" id="UserPhoneNumber" value="{{ $order_taking->sale_represent->whatsapp }}">
<input type="hidden" id="QuoteRef" value="{{ $order_taking->order_ref }}">
<div class="form-group">
    <input type="checkbox" name="discuss_with_ceo" @if($order_taking->status_order == 3 || ($order_taking->status_order > 3 && $order_taking->discuss_with_ceo == 1)) checked @endif id="discuss_with_ceo">
    <label for="discuss_with_ceo">Discuss with CEO</label>
</div>
@if (@$order_taking->status_order < 4)
    <div class="col-md-12" id="pricing-submit-area">
        <button value="4" name="thisstatus" type="submit" class="btn btn-primary save"
            data-confirmation="Are you sure you want to create the quote?" @if (!isset($_REQUEST['iframe'])) data-close-window="true" @endif>
            Create Quote
        </button>
        @if (checkUserRoles('it_department') && $order_taking->status_order == 2)
            <button value="3" name="thisstatus" type="submit"
                data-confirmation="Are you sure you want to send to Pending Ceo?" class="btn btn-primary save">Send to
                Pending Ceo
            </button>
        @endif
    </div>
@else
    @if (in_array(@$order_taking->status_order, [4, 5]) && checkUserRoles('it_department') && (string) (@$_REQUEST['update_quote'] ?? '') === '2')
        <input type="hidden" name="reverse_and_update" value="1">
        <div class="col-md-12">
            <div class="row" id="pricing-submit-area" style="justify-content: center; align-items: center;">
                <div class="col-md-2">
                    <div class="checkbox" style="margin-bottom: 8px;">
                        <label style="font-weight: normal; cursor: pointer; display: flex; align-items: start;">
                            <input type="checkbox" name="reverse_invoices" value="1"
                                style="margin-right: 8px; transform: scale(1.2);">
                            <span style="color: #9b59b6;">Reverse Invoices
                            </span>
                        </label>
                    </div>
                    <button value="4" name="thisstatus" type="submit" class="btn btn-primary save btn-block"
                        data-confirmation="Are you sure you want to update the quote & reverse Invoice (If Exist)?">
                        <i class="voyager-refresh"></i> Update Quote
                    </button>
                </div>
                <div class="col-md-10">
                    <table class="table table-bordered table-hover" style="margin-bottom: 0;">
                        <thead style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                            <tr>
                                <th colspan="2"
                                    style="width: 20%; text-align: center; font-weight: 600; padding: 12px;">
                                    <i class="voyager-check"></i> Status
                                </th>
                            </tr>
                        </thead>
                        @php
                            $quoteStatus = $order_taking->status_order == 4 ? 'Quote Created' : 'Estimate Created';
                            $estimateStatus = $invoiceStatus = $artworkStatus = $orderStatus = '--';
                            $estimate = DB::table('us_estimate_invoice')
                                ->where('po_num', $order_taking->id)
                                ->orderBy('id', 'DESC')
                                ->first();
                            if ($estimate) {
                                switch ($estimate->status) {
                                    case 0:
                                        $estimateStatus = 'Pending';
                                        break;
                                    case 1:
                                        $estimateStatus = 'Cancelled';
                                        break;
                                    case 2:
                                        $estimateStatus = 'Approved';
                                        break;
                                    default:
                                        $estimateStatus = '--';
                                        break;
                                }
                                $invoice = DB::table('invoices')
                                    ->where('po_num', $order_taking->id)
                                    ->orderBy('id', 'DESC')
                                    ->first();
                                if ($invoice) {
                                    $invoiceStatus = $invoice->status == 2 ? 'Created' : 'Cancelled';
                                    $payment = DB::table('us_customer_account_payment_status_detail')
                                        ->where('invoice_id', $invoice->id)
                                        ->first();
                                    if ($payment) {
                                        $invoiceStatus = 'Approved';
                                    }

                                    $artworks = DB::table('pdfs')->where('invoice_id', $invoice->id)->get();
                                    if ($artworks->count() > 0) {
                                        $artworkStatusArr = [];
                                        foreach ($artworks as $artwork) {
                                            $_status_artwork = '';
                                            if ($artwork->status == 1) {
                                                $_status_artwork = 'In QC';
                                                if ($artwork->ap_status == 2) {
                                                    $_status_artwork = 'QC Approved';
                                                }
                                            } else {
                                                $_status_artwork = 'In Progress';
                                            }
                                            $artworkStatusArr[] = $_status_artwork;
                                        }
                                        $artworkStatus = implode(', ', $artworkStatusArr);
                                        $orders = DB::table('us_customer_order')
                                            ->whereIn('pdf_id', $artworks->pluck('id')->toArray())
                                            ->get();
                                        $orderStatusArr = [];
                                        foreach ($orders as $order) {
                                            if ($order->new_status == 0) {
                                                $orderStatusArr[] = 'Pending';
                                            } elseif ($order->new_status == 3) {
                                                $orderStatusArr[] = 'In Production';
                                            }
                                        }
                                        $orderStatus = implode(', ', $orderStatusArr);
                                    }
                                }
                            }
                        @endphp
                        <tbody>
                            <tr style="background-color: #f8f9fa;">
                                <td style="padding: 10px; vertical-align: middle;">
                                    <i class="voyager-quote" style="color: #3498db;"></i>
                                    <strong style="color: #3498db; margin-left: 8px;">Quote</strong>
                                </td>
                                <td style="text-align: center; vertical-align: middle;">
                                    <span class="badge"
                                        style="background-color: #3498db; font-size: 11px; padding: 5px 10px;">{{ $quoteStatus }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; vertical-align: middle;">
                                    <i class="voyager-file-text" style="color: #9b59b6;"></i>
                                    <strong style="color: #9b59b6; margin-left: 8px;">Estimate</strong>
                                </td>
                                <td style="text-align: center; vertical-align: middle;">
                                    <span class="badge"
                                        style="background-color: #9b59b6; font-size: 11px; padding: 5px 10px;">{{ $estimateStatus }}</span>
                                </td>
                            </tr>
                            <tr style="background-color: #f8f9fa;">
                                <td style="padding: 10px; vertical-align: middle;">
                                    <i class="voyager-dollar" style="color: #2ecc71;"></i>
                                    <strong style="color: #2ecc71; margin-left: 8px;">Invoice</strong>
                                </td>
                                <td style="text-align: center; vertical-align: middle;">
                                    <span class="badge"
                                        style="background-color: #2ecc71; font-size: 11px; padding: 5px 10px;">{{ $invoiceStatus }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; vertical-align: middle;">
                                    <i class="voyager-paint-bucket" style="color: #e74c3c;"></i>
                                    <strong style="color: #e74c3c; margin-left: 8px;">Artwork</strong>
                                </td>
                                <td style="text-align: center; vertical-align: middle;">
                                    <span class="badge"
                                        style="background-color: #e74c3c; font-size: 11px; padding: 5px 10px;">{{ $artworkStatus }}</span>
                                </td>
                            </tr>
                            <tr style="background-color: #f8f9fa;">
                                <td style="padding: 10px; vertical-align: middle;">
                                    <i class="voyager-bag" style="color: #f39c12;"></i>
                                    <strong style="color: #f39c12; margin-left: 8px;">Order</strong>
                                </td>
                                <td style="text-align: center; vertical-align: middle;">
                                    <span class="badge"
                                        style="background-color: #f39c12; font-size: 11px; padding: 5px 10px;">{{ $orderStatus }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endif
<script>
(function () {
    if (window.location.hash.replace(/^#/, '') !== 'pricing-submit-area') {
        return;
    }
    function scrollPricingSubmit() {
        var el = document.getElementById('pricing-submit-area');
        if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { setTimeout(scrollPricingSubmit, 500); });
    } else {
        setTimeout(scrollPricingSubmit, 500);
    }
})();
</script>
