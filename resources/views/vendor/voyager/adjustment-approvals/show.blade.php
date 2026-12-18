@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <p class="page-title" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <i class="voyager-shop"></i> Invoice Adjustment #{{ $invoiceAdjustment->id }}
            <a href="{{ !empty($fromPendingApprovals) ? url('admin/pending-approvals') : route('voyager.invoice-adjustments.index') }}"
               class="btn btn-sm btn-default">
                <i class="voyager-angle-left"></i> Back
            </a>
        </p>
    </div>
@stop

@section('content')
    <div class="page-content container-fluid adjustment-show-page"
         id="adjustmentDetailsContent"
         data-page-mode="1"
         data-invoice-total="{{ $invoiceTotal }}"
         data-invoice-existing-discount="{{ $invoiceExistingDiscount }}"
         data-invoice-existing-shipping="{{ $invoiceExistingShipping }}"
         data-includes-discount="{{ $invoiceAdjustment->includesDiscount() ? 1 : 0 }}"
         data-includes-shipment="{{ $invoiceAdjustment->includesShipment() ? 1 : 0 }}"
         data-adjustment-type="{{ (int) $invoiceAdjustment->adjustment_type }}"
         data-discount-amount="{{ $discountAmount ?? 0 }}"
         data-shipment-amount="{{ $shipmentAmount ?? 0 }}"
         data-redirect-after="{{ !empty($fromPendingApprovals) ? url('admin/pending-approvals') : route('voyager.invoice-adjustments.index') }}">
        <div class="panel panel-bordered">
            <div class="panel-body" style="padding: 0;">
                <div class="row" style="margin: 0; min-height: 70vh;">
                    <div class="col-md-5" style="padding: 20px; border-right: 2px solid #e0e0e0; overflow-y: auto; max-height: 80vh;">
                        @include('vendor.voyager.adjustment-approvals.adjustment-details-modal')
                    </div>
                    <div class="col-md-7" id="invoicePreviewContainer" style="padding: 0; position: relative; background: #f8f9fa; min-height: 70vh;">
                        <div id="invoicePreviewPlaceholder" style="display: none;"></div>
                        <div id="invoiceIframeLoader" style="display: flex; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; z-index: 2;">
                            <div>
                                <i class="fa fa-spinner fa-spin" style="font-size: 32px; color: #007bff;"></i>
                                <p style="margin-top: 10px; color: #666;">Loading invoice...</p>
                            </div>
                        </div>
                        <iframe id="invoicePreviewIframe"
                                src="{{ url('admin/query-account/' . $invoice->id) }}"
                                style="width: 100%; height: 80vh; border: none; display: none;"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('vendor.voyager.adjustment-approvals.partials.adjustment-attachment-modal')
@stop

@section('javascript')
    <script>
        (function () {
            const iframe = $('#invoicePreviewIframe');
            iframe.on('load', function () {
                $('#invoiceIframeLoader').hide();
                iframe.show();
            });
            setTimeout(function () {
                if ($('#invoiceIframeLoader').is(':visible')) {
                    $('#invoiceIframeLoader').hide();
                    iframe.show();
                }
            }, 10000);
        })();
    </script>
    @include('vendor.voyager.adjustment-approvals.partials.adjustment-actions-js')
@stop
