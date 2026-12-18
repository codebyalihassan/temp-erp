<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Order Form {{ @$data->order_ref }}</title>
    <style>
        @page { size: letter; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #d9e1e6; color: #16303a; font-family: Arial, Helvetica, sans-serif; }
        .toolbar { position: sticky; top: 0; z-index: 9; background: #102833; padding: 8px 16px; }
        .toolbar a, .toolbar button { background: #fff; color: #102833; border: 0; border-radius: 4px; padding: 6px 10px; font-weight: 700; margin-right: 6px; text-decoration: none; cursor: pointer; }
        .page { width: 816px; min-height: 1056px; margin: 16px auto; background: #fff; display: flex; flex-direction: column; page-break-after: always; }
        .lime { height: 7px; background: #c6ef46; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .head { background: #102833; color: #fff; padding: 16px 28px 14px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .kicker { color: #c6ef46; font-size: 11px; font-weight: 800; letter-spacing: .4px; text-transform: uppercase; }
        .head h1 { margin: 4px 0 0; font-size: 26px; }
        .head p { margin: 4px 0 0; color: #d5e0e6; font-size: 13px; }
        .body { padding: 16px 24px 10px; }
        h2 { margin: 0 0 8px; font-size: 14px; color: #102833; }
        .panel { border: 1px solid #d5e0e6; border-radius: 8px; padding: 10px 12px 8px; margin-bottom: 12px; }
        .row { display: flex; gap: 10px; margin-bottom: 8px; align-items: flex-end; }
        .f { flex: 1; min-width: 0; }
        label { display: block; font-size: 10px; color: #4d616a; margin-bottom: 3px; }
        .box { background: #e7eef2; border-radius: 4px; min-height: 26px; padding: 5px 8px; font-size: 12px; font-weight: 700; line-height: 1.35; overflow-wrap: anywhere; }
        .dims { display: flex; flex-wrap: wrap; gap: 6px; }
        .dims span { background: #e7eef2; border-radius: 8px; padding: 4px 8px; font-size: 12px; font-weight: 700; }
        .sku { display: flex; gap: 8px; margin-bottom: 6px; }
        .sku .name { flex: 2; }
        .foot { margin: auto 24px 12px; border-top: 1px solid #d5dee3; padding-top: 8px; display: flex; justify-content: space-between; font-size: 11px; color: #60727b; }
        .foot b { color: #1f8a4c; }
        .processing-detail input, .processing-detail .form-control { background: #e7eef2 !important; border: 0 !important; border-radius: 4px !important; font-weight: 700; }
        @media print { body { background: #fff; } .toolbar { display: none; } .page { margin: 0; } * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; } .head { background: #102833 !important; color: #fff !important; } }
    </style>
</head>
<body>
<div class="toolbar">
    <a href="/admin/portal-complete-orders">Back</a>
    <button type="button" onclick="window.print()">Print</button>
</div>
@foreach ($invoice->estimate_detail as $key11 => $dt)
    @if ($dt->id == $pdf->detail_id)
        @php
            $order_detail = $dt->MainRfqQueryDetail;
            $filetype = \App\Models\FileType::find($order_detail->type);
            $category = $order_detail->type == 1 ? 'Boxes' : ($order_detail->type == 2 ? 'Myler Bag' : @$filetype->name);
            $dimension = json_decode(data_get($order_detail, 'us_orderdel_img.dimension_name'));
            $imgName = data_get($order_detail, 'us_orderdel_img.img_name');
            $value = json_decode($order_detail->dimension);
            $sku1 = json_decode($order_detail->sku_qty1);
            $sku2 = json_decode($order_detail->sku_qty2);
            $sku3 = json_decode($order_detail->sku_qty3);
            $sku_name = json_decode($order_detail->sku_name);
            $updated_sku = json_decode($data->sku_qty);
            $customerQty = is_array($sku1) ? array_sum($sku1) : 0;
            if ($dt->unit_quantity == (is_array($sku2) ? array_sum($sku2) : null)) { $customerQty = array_sum($sku2); }
            if ($dt->unit_quantity == (is_array($sku3) ? array_sum($sku3) : null)) { $customerQty = array_sum($sku3); }
            $orderQty = is_array($updated_sku) ? array_sum($updated_sku) : 0;
        @endphp
        <section class="page">
            <div class="lime"></div>
            <div class="head">
                <div class="kicker">Production order</div>
                <h1>Order Form</h1>
                <p>Order #{{ @$data->order_ref }}</p>
            </div>
            <div class="body">
                <div class="panel">
                    <h2>Order details</h2>
                    <div class="row">
                        <div class="f"><label>Date</label><div class="box">{{ date('m-d-Y', strtotime($data->job_date)) }}</div></div>
                        <div class="f"><label>Representative</label><div class="box">{{ @$data->sale_represent->name }}</div></div>
                        <div class="f"><label>Company name</label><div class="box">{{ @$data->customer->company_name }}</div></div>
                    </div>
                </div>
                <div class="panel">
                    <h2>Project</h2>
                    <div class="row">
                        <div class="f"><label>Category</label><div class="box">{{ $category }}</div></div>
                        <div class="f"><label>Type</label><div class="box">{{ $imgName }}</div></div>
                    </div>
                    <div class="dims">
                        @if ($dimension)
                            @foreach ($dimension as $keydem => $dt1)
                                <span>{{ $dt1 }}: {{ @$value[$keydem] }} Inch ({{ @$value[$keydem] * 25.4 }} mm)</span>
                            @endforeach
                        @endif
                    </div>
                </div>
                <div class="panel">
                    <h2>Project detail</h2>
                    <div class="row">
                        <div class="f"><label>Project name</label><div class="box">{{ $order_detail->job_name }}</div></div>
                        <div class="f" style="flex:0.4"><label>Number of SKU</label><div class="box">{{ $order_detail->no_of_qty }}</div></div>
                    </div>
                    <label>SKU name</label>
                    @foreach ((array) $sku_name as $keysku => $dt1)
                        @php
                            $tierQty = $sku1[$keysku] ?? '';
                            if ($dt->unit_quantity == (is_array($sku2) ? array_sum($sku2) : null)) { $tierQty = $sku2[$keysku] ?? ''; }
                            if ($dt->unit_quantity == (is_array($sku3) ? array_sum($sku3) : null)) { $tierQty = $sku3[$keysku] ?? ''; }
                        @endphp
                        <div class="sku">
                            <div class="box name">{{ $sku_name[$keysku] }}</div>
                            <div class="box" style="flex:0.5">{{ $tierQty }}</div>
                            <div class="box" style="flex:0.5">{{ @$updated_sku[$keysku] }}</div>
                        </div>
                    @endforeach
                    <div class="row">
                        <div class="f"><label>Total qty · customer</label><div class="box">{{ $customerQty }}</div></div>
                        <div class="f"><label>Total qty · order</label><div class="box">{{ $orderQty }}</div></div>
                        <div class="f"><label>Expected weight (unit {{ round(@$single_weight, 2) }})</label><div class="box">{{ round(($orderQty * (@$single_weight ?? 1)) / 1000, 0) }} kg</div></div>
                    </div>
                </div>
                <div class="panel">
                    <h2>Processing detail</h2>
                    @php $enable = 1; @endphp
                    <table class="processing-detail" style="width:100%">
                        @include('vendor.voyager.portal_customer_order.pdfs.v1.processing_read')
                    </table>
                </div>
                @if (@$data->special_requirement)
                    <div class="panel">
                        <h2>Special requirement</h2>
                        <div class="box">{{ $data->special_requirement }}</div>
                    </div>
                @endif
            </div>
            <div class="foot"><span><b>Print247.us</b> &nbsp; Order form</span><span>{{ @$data->order_ref }}</span></div>
        </section>
    @endif
@endforeach
</body>
</html>
