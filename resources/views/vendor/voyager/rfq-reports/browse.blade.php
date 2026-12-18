@extends('voyager::master')
@php $queryaccount = new App\RfqReport(); @endphp
@can('browse', $queryaccount)

@section('style')
@stop

@section('page_header')
@stop

@section('content')
<style>
    /* ── Layout ── */
    body { overflow-y: hidden; }

    .rfq-wrap {
        display: flex;
        height: calc(100vh - 110px);
        gap: 0;
    }

    /* ── Left sidebar ── */
    .rfq-sidebar {
        width: 280px;
        min-width: 260px;
        max-width: 300px;
        height: 100%;
        overflow-y: auto;
        overflow-x: hidden;
        background: #f8f9fa;
        border-right: 1px solid #dee2e6;
        padding: 12px 10px 20px;
        flex-shrink: 0;
    }

    /* ── Right preview pane ── */
    .rfq-preview {
        flex: 1;
        height: 100%;
        overflow: auto;
        position: relative;
        background: #fff;
    }
    .rfq-preview object,
    .rfq-preview iframe {
        width: 100%;
        height: 100%;
        border: none;
        display: block;
    }

    /* ── Filter card ── */
    .filter-card {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 8px;
        margin-bottom: 10px;
    }
    .filter-card .filter-title {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .5px;
        color: #6c757d;
        margin-bottom: 6px;
    }
    .filter-card .form-control {
        font-size: 12px;
        height: 28px;
        padding: 3px 7px;
    }
    .type-radios,
    .module-radios {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        margin-bottom: 5px;
    }
    .type-radios label,
    .module-radios label {
        display: flex;
        align-items: center;
        gap: 3px;
        font-size: 11px;
        font-weight: 500;
        color: #495057;
        cursor: pointer;
        margin: 0;
    }
    .btn-filter {
        width: 100%;
        background: #495057;
        color: #fff;
        border: none;
        border-radius: 5px;
        padding: 4px 0;
        font-size: 12px;
        font-weight: 600;
        margin-top: 4px;
        cursor: pointer;
        transition: background .2s;
    }
    .btn-filter:hover { background: #343a40; }

    /* ── Section headings ── */
    .section-heading {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .5px;
        color: #6c757d;
        margin: 14px 0 6px;
        padding-bottom: 4px;
        border-bottom: 1px solid #dee2e6;
    }
    .section-heading.clickable {
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .section-heading.clickable:hover { color: #343a40; }

    /* ── Pill buttons ── */
    .pill-group {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-bottom: 4px;
    }
    .pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none !important;
        border: 1px solid transparent;
        transition: opacity .15s, box-shadow .15s;
        line-height: 1.5;
    }
    .pill:hover { opacity: .85; box-shadow: 0 2px 6px rgba(0,0,0,.12); }

    /* long-text pills (e.g. artwork serials) wrap inside, fill full width */
    .pill-wrap {
        display: flex;
        align-items: flex-start;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none !important;
        border: 1px solid transparent;
        white-space: normal;
        word-break: break-word;
        width: 100%;
        box-sizing: border-box;
        line-height: 1.4;
        transition: opacity .15s, box-shadow .15s;
    }
    .pill-wrap:hover { opacity: .85; box-shadow: 0 2px 6px rgba(0,0,0,.12); }
    .pill-wrap i { margin-top: 2px; flex-shrink: 0; }

    .pill-default  { background: #e9ecef; color: #343a40; border-color: #ced4da; }
    .pill-blue     { background: #cce5ff; color: #004085; border-color: #b8daff; }
    .pill-green    { background: #d4edda; color: #155724; border-color: #c3e6cb; }
    .pill-orange   { background: #fff3cd; color: #856404; border-color: #ffeeba; }
    .pill-red      { background: #f8d7da; color: #721c24; border-color: #f5c6cb; }
    .pill-teal     { background: #d1ecf1; color: #0c5460; border-color: #bee5eb; }
    .pill-ship     { background: #e2d9f3; color: #4a235a; border-color: #d2b4de; }

    /* ── Invoice list ── */
    .inv-list { list-style: none; padding: 0; margin: 0 0 4px; }
    .inv-list li {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        gap: 5px;
        padding: 5px 0;
        border-bottom: 1px dashed #e9ecef;
        overflow: hidden;
    }
    .inv-list li:last-child { border-bottom: none; }

    /* ── Order row ── */
    .order-row {
        display: flex;
        flex-direction: column;
        gap: 4px;
        padding: 7px 8px;
        border-radius: 7px;
        background: #fff;
        border: 1px solid #e9ecef;
        margin-bottom: 6px;
    }
    .order-row-top {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .order-row-bottom {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
        padding-left: 2px;
    }
    .order-row .pill {
        flex-shrink: 0;
        white-space: nowrap;
    }
    .order-row .badge-status,
    .order-row .badge-pay {
        flex-shrink: 0;
        white-space: nowrap;
    }
    .order-row .odoo-id {
        font-size: 10px;
        color: #adb5bd;
        flex-shrink: 0;
        white-space: nowrap;
    }

    /* status badges */
    .badge-status {
        font-size: 10px;
        padding: 2px 7px;
        border-radius: 10px;
        font-weight: 600;
    }
    .badge-pending  { background: #e9ecef; color: #495057; }
    .badge-cancel   { background: #f8d7da; color: #721c24; }
    .badge-approved { background: #d4edda; color: #155724; }

    /* payment badge */
    .badge-pay {
        font-size: 10px;
        padding: 2px 7px;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
    }

    /* ── Shipment tag button ── */
    .btn-ship-tag {
        font-size: 11px;
        padding: 2px 8px;
        border-radius: 4px;
        border: none;
        background: #0f8c76;
        color: #fff;
        cursor: pointer;
        white-space: nowrap;
    }

    /* ── Scrollbar ── */
    .rfq-sidebar::-webkit-scrollbar { width: 4px; }
    .rfq-sidebar::-webkit-scrollbar-track { background: transparent; }
    .rfq-sidebar::-webkit-scrollbar-thumb { background: #ced4da; border-radius: 4px; }

    /* ── Payment modal ── */
    .payment-card { transition: transform .2s; }
    .payment-card:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,.1); }
    .payment-amount { font-size: 18px; font-weight: bold; color: #28a745; }
    .payment-date   { color: #6c757d; font-size: 12px; }
</style>

<div class="page-content container-fluid" style="padding: 10px 15px;">
    <div class="rfq-wrap">

        {{-- ════════════════ LEFT SIDEBAR ════════════════ --}}
        <div class="rfq-sidebar">

            {{-- Filter Card --}}
            <div class="filter-card">
                <div class="filter-title"><i class="fa fa-filter"></i> Search</div>
                <form action="/admin/rfq-reports" method="get">
                    @csrf
                    <div style="margin-bottom:5px">
                        <div style="font-size:11px;font-weight:600;color:#495057;margin-bottom:3px;">
                            Record No
                        </div>
                        <div class="type-radios">
                            <label>
                                <input type="radio" name="type" value="ref"
                                    @if(!$type || $type=='ref') checked @endif> Ref
                            </label>
                            <label>
                                <input type="radio" name="type" value="id"
                                    @if($type=='id') checked @endif> ID
                            </label>
                        </div>
                        <input type="text" value="{{ $recordid }}" class="form-control" name="record_id"
                               placeholder="Enter record no…">
                    </div>

                    <div style="margin-bottom:5px">
                        <div style="font-size:11px;font-weight:600;color:#495057;margin-bottom:3px;">Module</div>
                        <div class="module-radios">
                            <label><input type="radio" required name="module" value="1" @if($module==1) checked @endif> Quote</label>
                            <label><input type="radio" required name="module" value="2" @if($module==2) checked @endif> Estimate</label>
                            <label><input type="radio" required name="module" value="3" @if($module==3) checked @endif> Invoice</label>
                            <label><input type="radio" required name="module" value="4" @if($module==4) checked @endif> Artwork</label>
                            <label><input type="radio" required name="module" value="5" @if($module==5) checked @endif> Orders</label>
                        </div>
                    </div>

                    <button class="btn-filter" type="submit">
                        <i class="fa fa-search"></i> Filter
                    </button>
                </form>
            </div>

            {{-- ── Query ── --}}
            <div class="section-heading">
                <i class="fa fa-file-text-o"></i>
                Query
                @if(@$quote) <span style="color:#343a40">({{ $quote->order_ref }})</span> @endif
            </div>
            @if(@$quote)
                <div class="pill-group">
                    <a class="pill pill-default fetch-data1" data-linktype="html"
                       data-url="{{ url('admin/projects/query-view-order-HTML/' . $quote->id) }}">
                        <i class="fa fa-eye"></i> Query
                    </a>
                    <a class="pill pill-blue fetch-data1" data-linktype="iframe"
                       data-url="{{ url('admin/us-customer-order-latests/' . $quote->id . '/quote?iframe=1') }}">
                        <i class="fa fa-file"></i> Quote
                    </a>
                    <a class="pill pill-teal fetch-data1" data-linktype="iframe"
                       data-url="{{ 'https://erp.print247.us/admin/us-customer-order-latests/calculate_price/web/' . $quote->id . '/edit?iframe=1' }}">
                        <i class="fa fa-calculator"></i> Calc Price
                    </a>
                </div>
            @else
                <p style="font-size:12px;color:#adb5bd;margin:0 0 6px">—</p>
            @endif

            {{-- ── Estimate Invoice ── --}}
            <div class="section-heading"><i class="fa fa-file-invoice"></i> Estimate Invoice</div>
            @if(!empty($estimate_invoice))
                @foreach($estimate_invoice as $ei)
                    <div class="pill-group" style="margin-bottom:5px;">
                        <a class="pill pill-orange fetch-data1" data-linktype="pdf"
                           data-url="{{ url('/admin/us-estimate-invoice/' . $ei->id) }}">
                            <i class="fa fa-file-pdf-o"></i> {{ $ei->id }}
                        </a>
                        @if($ei->exwork == 1 || $ei->exwork == 2)
                            <a class="pill pill-ship fetch-data1" data-linktype="iframe"
                               data-url="{{ url('admin/us-estimate-invoice/shipping-calculate-view/' . $ei->id.'?hide=1') }}"
                               title="Shipment Price for #{{ $ei->id }}">
                                <i class="fa fa-truck"></i> Ship Price
                            </a>
                        @endif
                    </div>
                @endforeach
            @else
                <p style="font-size:12px;color:#adb5bd;margin:0 0 6px">—</p>
            @endif

            {{-- ── Invoice ── --}}
            <div class="section-heading"><i class="fa fa-file-text"></i> Invoice</div>
            @if(!empty($invoice))
                <ul class="inv-list">
                    @foreach($invoice as $si)
                        <li>
                            <a class="pill pill-default fetch-data1" data-linktype="pdf"
                               data-url="{{ url('/admin/query-account/' . $si->id) }}">
                                <i class="fa fa-file-pdf-o"></i> #{{ $si->id }}
                            </a>
                            @if($si->status == 0)
                                <span class="badge-status badge-pending">Pending</span>
                            @elseif($si->status == 1)
                                <span class="badge-status badge-cancel">Cancelled</span>
                            @elseif($si->status == 2)
                                <span class="badge-status badge-approved">Approved</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p style="font-size:12px;color:#adb5bd;margin:0 0 6px">—</p>
            @endif

            {{-- ── Share & Approve ── --}}
            <div class="section-heading"><i class="fa fa-share-alt"></i> Share &amp; Approve</div>
            @if(!empty($invoice))
                @foreach($invoice as $si)
                @if($si->pdfs->isEmpty())
                    @continue
                @endif
                    <div class="order-row">
                        <div class="order-row-top">
                            <span style="font-size:11px;font-weight:700;color:#495057;">Invoice #{{ $si->id }}</span>
                        </div>
                        <div class="order-row-bottom" style="flex-direction:column;align-items:stretch;gap:4px;">
                            @foreach($si->estimate_detail as $eid)
                                @if(isset($eid->pdf_main))
                                    <a class="pill-wrap pill-teal fetch-data1" data-linktype="pdf"
                                       data-url="https://erp.print247.us/admin/pdfs/{{ $eid->pdf_main->serial }}/preview">
                                        <i class="fa fa-image"></i> {{ $eid->pdf_main->name }}
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @else
                <p style="font-size:12px;color:#adb5bd;margin:0 0 6px">—</p>
            @endif

            {{-- ── Orders ── --}}
            @php $orderid = []; @endphp
            <div class="section-heading clickable orders-heading"
                 title="Click to view shipment tags"
                 data-ids="{{ json_encode($orderIds) }}">
                <i class="fa fa-shopping-cart"></i> Orders
                @if(count($orderIds) > 0)
                    <span style="background:#6c757d;color:#fff;border-radius:10px;font-size:10px;padding:1px 6px;">
                        {{ count($orderIds) }}
                    </span>
                @endif
            </div>
            @if(!empty($invoice))
                @foreach($invoice as $si)
                @if($si->orders->isEmpty())
                    @continue
                @endif
                    <div style="font-size:11px;font-weight:700;color:#495057;margin-bottom:3px;">
                        Invoice #{{ $si->id }}
                    </div>
                    <div style="margin-bottom:8px;">
                        @foreach($si->estimate_detail as $eid)
                            @if(isset($eid->order))
                                @php
                                    $orderid[] = $eid->order->id;
                                    if ($si->payment_status == 0) {
                                        $payLabel = 'Not Paid';
                                        $payBg    = '#f8d7da';
                                        $payColor = '#721c24';
                                        $payClass = '';
                                    } elseif ($si->payment_status == 1) {
                                        $payLabel = 'Partial Paid';
                                        $payBg    = '#fff3cd';
                                        $payColor = '#856404';
                                        $payClass = 'fetch-payment';
                                    } else {
                                        $payLabel = 'Fully Paid';
                                        $payBg    = '#d4edda';
                                        $payColor = '#155724';
                                        $payClass = 'fetch-payment';
                                    }
                                @endphp
                                <div class="order-row">
                                    <div class="order-row-top">
                                        <a class="pill pill-default fetch-data1" data-linktype="pdf"
                                           data-url="{{ url('admin/portal-complete-orders/pdf/' . $eid->order->id) }}">
                                            <i class="fa fa-cube"></i> {{ $eid->order->order_ref }}
                                        </a>
                                        {{-- Ship status --}}
                                        @if($eid->order->ship_status == 0 && $eid->order->new_status == 3)
                                            <span class="badge-status badge-pending">In Production</span>
                                        @elseif($eid->order->ship_status == 1)
                                            <span class="badge-status badge-cancel">Partial Delivered</span>
                                        @elseif($eid->order->ship_status >= 2)
                                            <span class="badge-status badge-approved">Delivered</span>
                                        @elseif($eid->invoice_main->status == 1)
                                            <span class="badge-status badge-cancel">Cancelled</span>
                                        @else
                                            <span class="badge-status badge-pending">Pending</span>
                                        @endif
                                    </div>
                                    <div class="order-row-bottom">
                                        {{-- Payment badge --}}
                                        <span class="badge-pay {{ $payClass }}"
                                              data-id="{{ $si->id }}"
                                              style="background:{{ $payBg }};color:{{ $payColor }};">
                                            {{ $payLabel }}
                                        </span>
                                        @if($si->odoo_id)
                                            <span class="badge-pay odoo-id" style="color: #155724;background: #d4edda">{{ $si->odoo_id }}</span>
                                        @endif
                                        @php
                                            $countries = [
                                                1 => 'Pakistan',
                                                2 => 'China',
                                                3 => 'USA'
                                            ];
                                        @endphp

                                        @if($eid->order->country)
                                            <span class="badge-pay " style="color: #155724;background: #d4edda">{{ $countries[$eid->order->country] ?? 'Unknown' }}</span>
                                        @endif
                                        @if(checkUserRoles('it_department','supervisor') &&
                                            @$eid->invoice_main->payment_status != 2 &&
                                            $eid->invoice_main->customer->terms != 1 &&
                                            $eid->invoice_main->status == 2)
                                            <span class="btn-ship-tag"
                                                  role="button"
                                                  tabindex="0"
                                                  data-toggle="modal"
                                                  data-target="#approveByManagerModal"
                                                  onclick="handleApproveByManager('{{ $eid->order->id }}')"
                                                  style="cursor: pointer; display: inline-flex; align-items: center;">
    <i class="fa fa-tag"></i>Show Ship Tag
</span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            @else
                <p style="font-size:12px;color:#adb5bd;margin:0 0 6px">—</p>
            @endif

            {{-- ── Packing List ── --}}
            @php
                $allpackinglist = [];
                foreach ($orderid as $singleorder) {
                    $pl = \App\Models\UsOrderPackingList::where('order_id','like','%'.$singleorder.'%')->pluck('id');
                    $allpackinglist = array_merge($allpackinglist, $pl->toArray());
                }
                $allpackinglistdetail = !empty($allpackinglist)
                    ? \App\Models\UsOrderPackingList::whereIn('id', $allpackinglist)->get()
                    : collect();
            @endphp

            <div class="section-heading"><i class="fa fa-archive"></i> Packing List</div>
            @if($allpackinglistdetail->isNotEmpty())
                <div class="pill-group">
                    @foreach($allpackinglistdetail as $pl)
                        <a class="pill pill-default fetch-data1" data-linktype="pdf"
                           data-url="{{ url('/admin/us-order-packing-lists/' . $pl->id . '/download_pdf') }}">
                            <i class="fa fa-box"></i> {{ $pl->packing_ref }}
                        </a>
                    @endforeach
                </div>
            @else
                <p style="font-size:12px;color:#adb5bd;margin:0 0 6px">—</p>
            @endif

        </div>{{-- /rfq-sidebar --}}

        {{-- ════════════════ RIGHT PREVIEW ════════════════ --}}
        <div class="rfq-preview" id="appendHTML">
            @if($openurltype == 'html')
                <object type="text/html" data="{{ $openurl }}"></object>
            @elseif($openurltype == 'pdf')
                <object data="{{ $openurl }}" type="application/pdf">
                    <p style="padding:20px;">Your browser does not support PDFs.
                        <a href="{{ $openurl }}">Download PDF</a>.
                    </p>
                </object>
            @else
                <div style="display:flex;align-items:center;justify-content:center;height:100%;color:#adb5bd;flex-direction:column;gap:10px;">
                    <i class="fa fa-search" style="font-size:48px;"></i>
                    <p style="font-size:16px;margin:0;">Search a record to preview</p>
                </div>
            @endif
        </div>

    </div>{{-- /rfq-wrap --}}
</div>

{{-- ════ Approve Modal ════ --}}
<div class="modal fade" id="approveByManagerModal" style="display:none;">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><strong>Approve Order</strong></h4>
            </div>
            <form id="approveByManageForm" method="post">
                <div class="modal-body">
                    @csrf
                    <div class="form-group">
                        <label>Comments</label>
                        <textarea class="form-control" name="approval_comments" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-warning">Approve</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ════ Payment Details Modal ════ --}}
<div class="modal fade" id="paymentDetailsModal" style="display:none;">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><strong>Payment Details</strong></h4>
            </div>
            <div class="modal-body">
                <div id="paymentDataContainer">
                    <div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading…</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- ════ Shipment Tag Modal ════ --}}
<div class="modal fade" id="shipmentTagModal" style="display:none;">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><strong>Shipment Tags</strong></h4>
            </div>
            <div class="modal-body">
                <div id="shipmentTagDataContainer">
                    <div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading…</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@stop

@section('javascript')
<script>
    /* ── Approve modal ── */
    function handleApproveByManager(id) {
        $("#approveByManageForm").attr("action", `${baseURL}/admin/customer-order-view/${id}/approve-by-manager`);
    }

    /* ── Pill / fetch-data1 click ── */
    $(document).on("click", ".fetch-data1", async function (e) {
        e.preventDefault();
        $("#appendHTML").empty();
        const type = $(this).data("linktype");
        const url  = $(this).data("url");

        if (type === "pdf") {
            $("#appendHTML").html(makePdfViewHTML(url));
        } else if (type === "iframe") {
            $("#appendHTML").html(
                `<iframe src="${url}" style="width:100%;height:100%;border:none;"
                         sandbox="allow-same-origin allow-scripts allow-forms"></iframe>`
            );
        } else {
            await $.get(url).then(response => $("#appendHTML").html(response));
        }
    });

    function makePdfViewHTML(url) {
        return `<object data="${url}" type="application/pdf" style="width:100%;height:100%;display:block;">
                    <p style="padding:20px;">Unable to display PDF. <a href="${url}">Download</a> instead.</p>
                </object>`;
    }

    /* ── Payment badge click ── */
    $(document).on("click", ".fetch-payment", function () {
        const id = $(this).data("id");
        $("#paymentDetailsModal").modal("show");
        $("#paymentDataContainer").html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading…</div>');
        $.get(`${baseURL}/admin/rfq-reports/payment-data/${id}`)
            .done(displayPaymentData)
            .fail(() => $("#paymentDataContainer").html('<div class="alert alert-danger">Error loading payment data</div>'));
    });

    function displayPaymentData(payments) {
        if (!payments.length) {
            $("#paymentDataContainer").html('<div class="alert alert-info">No payment data found</div>');
            return;
        }
        let html = '<div class="row">';
        payments.forEach(p => {
            html += `
                <div class="col-md-6 col-lg-4" style="margin-bottom:20px;">
                    <div class="payment-card" style="border:1px solid #ddd;border-radius:6px;padding:15px;">
                        <div class="text-center">
                            <img src="${p.image}" alt="Payment Proof"
                                 style="max-width:100%;max-height:200px;border-radius:5px;margin-bottom:10px;"
                                 onerror="this.src='${baseURL}/assets/images/no_image.jpg'">
                        </div>
                        <div class="text-center">
                            <div class="payment-amount">$${parseFloat(p.amount).toFixed(2)}</div>
                            <div class="payment-date">${new Date(p.created_at).toLocaleDateString()}</div>
                        </div>
                    </div>
                </div>`;
        });
        html += '</div>';
        $("#paymentDataContainer").html(html);
    }

    /* ── Orders heading → shipment tags ── */
    $(document).on("click", ".orders-heading", function () {
        const ids = $(this).data("ids");
        if (!ids || !ids.length) return;
        $("#shipmentTagDataContainer").html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading…</div>');
        $("#shipmentTagModal").modal("show");
        $.ajax({
            url: `${baseURL}/admin/get-orders-shipment-tags`,
            type: "POST",
            data: { ids },
            success(response) {
                if (response.status) $("#shipmentTagDataContainer").html(response.html);
            }
        });
    });

    $("#shipmentTagModal").on("hidden.bs.modal", function () {
        $("#shipmentTagDataContainer").html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading…</div>');
    });
</script>
@endsection

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
