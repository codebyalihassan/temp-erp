<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print247.us</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css"
        integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A=="
        crossorigin="anonymous" referrerpolicy="no-referrer">

    <style>
        .form-control-bottom {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 3px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            /*border-bottom: 0px;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control body {
            font-family: Arial, sans-serif;
        }

        table {
            width: 90%;
            margin: auto;
        }

        h2 {
            font-weight: 700;
            margin: 0;
        }

        h4 {
            margin: 0;
        }

        h5 {
            margin: 0;
        }

        h6 {
            margin: 0;
        }

        hr {
            border: none;
            border-top: 1px solid #000;
        }

        /* PDF page breaks (DomPDF / wkhtmltopdf) */
        tr.pdf-forced-page-break {
            page-break-before: always;
            break-before: page;
        }

        tr.pdf-forced-page-break td {
            height: 1px;
            padding: 0;
            border: none;
            font-size: 0;
            line-height: 0;
        }

        /* Project row: category / type / dimensions — alignment only */
        table.pdf-project-meta {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 11px;
        }

        table.pdf-project-meta td {
            vertical-align: top;
            padding: 6px 10px 8px 0;
        }

        table.pdf-project-meta td.pdf-proj-col-dim {
            padding-right: 0;
        }

        table.pdf-project-meta .pdf-proj-thumb {
            width: 100px;
            max-width: 100px;
            height: auto;
            display: block;
            margin: 0 auto 8px;
        }

        table.pdf-project-meta .pdf-proj-heading {
            font-weight: 700;
            margin: 0 0 4px 0;
            line-height: 1.2;
        }

        table.pdf-project-meta .pdf-proj-body {
            margin: 0;
            line-height: 1.4;
        }

        table.pdf-project-meta .pdf-proj-dim-inner span.bg-gray {
            display: inline-block;
            margin-bottom: 6px;
            vertical-align: top;
        }

        /* Multiple orders: Category once (compact row), Type + Dimensions per order row */
        .pdf-project-category-inline {
            display: table;
            width: 100%;
            margin: 0 0 8px;
        }

        .pdf-project-category-inline .pdf-project-category-cell {
            display: table-cell;
            vertical-align: middle;
            width: 120px;
            padding-right: 10px;
        }

        .pdf-project-category-inline .pdf-project-category-text {
            display: table-cell;
            vertical-align: middle;
        }

        .pdf-proj-thumb-mini {
            width: 52px;
            max-width: 52px;
            height: auto;
            display: block;
            margin: 0 auto;
        }

        table.pdf-project-meta.pdf-project-meta-stacked {
            table-layout: fixed;
        }

        table.pdf-project-meta.pdf-project-meta-stacked td.pdf-proj-type-cell {
            width: 34%;
            vertical-align: top;
        }

        table.pdf-project-meta.pdf-project-meta-stacked td.pdf-proj-col-dim {
            width: 66%;
            vertical-align: top;
        }

        /* table.pdf-project-meta.pdf-project-meta-stacked tbody tr:nth-child(n + 3) td {
            border-top: 1px solid #eceff1;
            padding-top: 10px;
        } */

        table.pdf-project-meta tr.border-top-custom {
            border-top: 1px solid #eceff1;
            padding-top: 10px;
        }

        table.pdf-project-meta .pdf-proj-type-inline {
            display: table;
            width: 100%;
        }

        table.pdf-project-meta .pdf-proj-type-inline .pdf-proj-type-img {
            display: table-cell;
            vertical-align: top;
            width: 68px;
            padding-right: 10px;
        }

        table.pdf-project-meta .pdf-proj-type-inline .pdf-proj-type-text {
            display: table-cell;
            vertical-align: top;
        }

        table.pdf-project-meta .pdf-proj-thumb-small {
            width: 64px;
            max-width: 64px;
            height: auto;
            display: block;
            margin: 0;
        }

        .pdf-source-link {
            display: inline-block;
            margin-top: 8px;
            padding: 7px 12px;
            width: auto;
            text-align: center;
            border-radius: 4px;
            font-weight: 700;
            background-color: #dff0d8;
            color: #337ab7 !important;
            text-decoration: none;
            font-size: 11px;
            line-height: 1.25;
        }

        table.pdf-project-meta td.pdf-proj-mini-meta-cell {
            padding: 8px 0 0px 0;
            vertical-align: top;
            /* border-top: 1px solid #eceff1; */
        }

        .pdf-proj-mini-meta-cell .pdf-proj-mini-meta {
            margin-top: 0;
        }

        /* Project / SKUs / qty — same typography as Type & Dimensions (no extra theme) */
        table.pdf-proj-meta-simple {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 11px;
        }

        table.pdf-proj-meta-simple td {
            vertical-align: top;
            padding: 0 14px 0 0;
        }

        table.pdf-proj-meta-simple td:last-child {
            padding-right: 0;
        }

        table.pdf-proj-meta-simple .pdf-proj-body {
            font-size: 12px;
        }

        /* Processing table (styles live here once — processing.blade.php is included per project) */
        label {
            font-size: 11px;
        }

        table.pdf-processing-inner {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 11px;
            margin: 0;
        }

        table.pdf-processing-inner td {
            vertical-align: top;
            /* padding: 5px 8px 6px 0; */
            line-height: 1.35;
        }

        table.pdf-processing-inner td p.bg-gray {
            margin-bottom: 3px;
        }

        table.pdf-processing-inner td.pdf-proc-label {
            width: 24%;
            max-width: 120px;
            text-align: center;
        }

        table.pdf-processing-inner tr>td:first-child {
            width: 24%;
            max-width: 120px;
            text-align: center;
            vertical-align: top;
        }

        table.pdf-processing-inner td.pdf-proc-value {
            vertical-align: middle;
        }

        table.pdf-processing-inner .pdf-proc-val {
            padding: 2px 0 4px 2px;
            line-height: 1.45;
            margin: 0;
        }

        table.pdf-processing-inner .bg-gray,
        table.pdf-processing-inner h6.bg-gray,
        table.pdf-processing-inner p.bg-gray {
            box-sizing: border-box;
        }

        .tablenew {
            margin-left: 0;
        }

        td {
            /* width: 10%; */
        }

        img {
            width: 100%;
            max-width: 150px;
        }

        select,
        input[type="text"] {
            width: 100%;
            height: 20px;

            margin-top: 10px;
            outline: none;
            border: 1px solid #ccc;
            gap: "30px"
                padding: 5px;
            border-radius: 5px;
        }


        .flex-container {
            display: flex;
            gap: 20px;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            align-items: center;
        }

        .flex-container p {
            margin: 0;
        }

        .flex-container>div {
            display: flex;
            align-items: center;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            gap: 20px;
        }

        .checkbox-label {
            display: flex;
            gap: 4px;
        }

        .checkbox-label p {
            margin: 0;
        }

        .checkbox-label input[type="checkbox"] {
            margin-top: 2px;
        }

        .section-heading {
            text-align: center;
            color: white;
            padding: 10px;
        }

        .section-heading h4 {
            margin: 0;
        }

        .section-heading-black {
            background-color: black;
            border-radius: 20px;
        }

        .section-heading-black h4 {
            color: white;
        }

        .bg-gray {
            background-color: rgb(218, 218, 218);
        }

        .flex-container {
            display: flex;
            gap: 20px;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            align-items: center;
        }

        .flex-container p {
            margin: 0;
        }

        .flex-container>div {
            display: flex;
            align-items: center;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            gap: 20px;
        }

        .checkbox-label {
            display: flex;
            gap: 4px;
        }

        .checkbox-label p {
            margin: 0;
        }

        .checkbox-label input[type="checkbox"] {
            margin-top: 2px;
        }

        .input-group {
            display: flex;
            gap: 20px;
        }

        span.bg-gray {
            display: inline-block;
            padding: 2px 5px;
            /*width: 120px;*/
            text-align: center;
            border-radius: 10px;
        }

        /* SKU / qty block: real table cells (not inputs) — PDF engines render inputs poorly */
        table.pdf-sku-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 4px 0 8px;
            font-size: 11px;
            line-height: 1.35;
        }

        table.pdf-sku-table th,
        table.pdf-sku-table td {
            border: 1px solid #bdbdbd;
            padding: 6px 8px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.pdf-sku-table thead th {
            background: #eceff1;
            color: #263238;
            font-weight: 600;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        table.pdf-sku-table thead th.pdf-sku-num {
            text-align: right;
        }

        table.pdf-sku-table .pdf-sku-id {
            width: 12%;
            text-align: left;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        table.pdf-sku-table thead th.pdf-sku-id {
            text-align: left;
        }

        table.pdf-sku-table .pdf-sku-desc {
            width: 52%;
        }

        table.pdf-sku-table .pdf-sku-num {
            width: 18%;
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        table.pdf-sku-table tbody tr.pdf-sku-total td {
            font-weight: 700;
            background: #f5f5f5;
            border-top: 2px solid #9e9e9e;
        }

        table.pdf-sku-table tbody tr:not(.pdf-sku-total) td.pdf-sku-id,
        table.pdf-sku-table tbody tr:not(.pdf-sku-total) td.pdf-sku-num {
            vertical-align: middle;
        }

        /* One <tr> per order_sku_id: stacked lines, each tinted with that placed object’s plan_color */
        table.pdf-sku-table tbody tr.pdf-sku-group-row td.pdf-sku-stacked {
            vertical-align: top;
            white-space: normal;
        }

        table.pdf-sku-table tbody tr.pdf-sku-group-row td.pdf-sku-desc-group {
            vertical-align: middle;
        }

        table.pdf-sku-table .pdf-sku-plan-line {
            display: block;
            padding: 4px 6px;
            margin: 0 0 4px;
            border-radius: 2px;
            line-height: 1.4;
            box-sizing: border-box;
        }

        table.pdf-sku-table .pdf-sku-plan-line:last-child {
            margin-bottom: 0;
        }

        table.pdf-sku-table tbody tr.pdf-sku-group-row td.pdf-sku-num .pdf-sku-plan-line {
            text-align: right;
        }

        /* Press / Size / Copies / Wastage — table cells, not inputs (avoids fixed 20px height clipping) */
        table.pdf-meta-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 4px 0 6px;
            font-size: 11px;
            line-height: 1.4;
        }

        table.pdf-meta-table th,
        table.pdf-meta-table td {
            border: 1px solid #bdbdbd;
            padding: 6px 8px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.pdf-meta-table thead th {
            background: #eceff1;
            color: #263238;
            font-weight: 600;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            text-align: left;
        }

        table.pdf-meta-table .pdf-meta-col-press {
            width: 24%;
        }

        table.pdf-meta-table .pdf-meta-col-size {
            width: 18%;
        }

        table.pdf-meta-table .pdf-meta-col-ups {
            width: 12%;
            text-align: center;
        }

        table.pdf-meta-table thead th.pdf-meta-col-ups {
            text-align: center;
        }

        table.pdf-meta-table .pdf-meta-col-copies {
            width: 12%;
            text-align: center;
        }

        table.pdf-meta-table thead th.pdf-meta-col-copies {
            text-align: center;
        }

        table.pdf-meta-table .pdf-meta-col-wastage {
            width: 17%;
        }

        table.pdf-meta-table tbody td {
            min-height: 1.2em;
        }

        /* Form Summary — all forms in one table (5 columns) */
        .pdf-form-summary-wrap {
            margin-top: 4px;
        }

        .pdf-form-summary-heading {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #37474f;
            margin: 0 0 8px;
            padding: 0 2px;
        }

        table.pdf-meta-table.pdf-form-summary .pdf-meta-col-form {
            width: 11%;
            text-align: center;
        }

        table.pdf-meta-table.pdf-form-summary thead th.pdf-meta-col-form {
            text-align: center;
        }

        table.pdf-meta-table.pdf-form-summary .pdf-meta-col-press {
            width: 22%;
        }

        table.pdf-meta-table.pdf-form-summary .pdf-meta-col-size {
            width: 30%;
        }

        table.pdf-meta-table.pdf-form-summary .pdf-meta-col-ups {
            width: 14%;
        }

        table.pdf-meta-table.pdf-form-summary .pdf-meta-col-copies {
            width: 23%;
        }

        /* Project summary row (under Processing Detail) */
        table.pdf-project-summary-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 2px 0 4px;
            font-size: 11px;
            line-height: 1.35;
        }

        table.pdf-project-summary-table th,
        table.pdf-project-summary-table td {
            border: 1px solid #bdbdbd;
            padding: 6px 8px;
            vertical-align: middle;
            word-wrap: break-word;
        }

        table.pdf-project-summary-table thead th {
            background: #eceff1;
            color: #263238;
            font-weight: 600;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            text-align: left;
        }

        table.pdf-project-summary-table .pps-num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            width: 14%;
        }

        table.pdf-project-summary-table thead th.pps-num {
            text-align: right;
        }

        table.pdf-project-summary-table .pps-name {
            width: 34%;
        }

        /* Layout preview image — framed to match SKU / meta tables */
        .pdf-layout-preview {
            margin-top: 12px;
            border: 1px solid #b0bec5;
            border-radius: 10px;
            overflow: hidden;
            background: #eceff1;
        }

        .pdf-layout-preview-caption {
            padding: 8px 12px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: #263238;
            background: linear-gradient(180deg, #eceff1 0%, #dfe4e8 100%);
            border-bottom: 1px solid #b0bec5;
        }

        .pdf-layout-preview-inner {
            padding: 14px 16px 16px;
            text-align: center;
            background: #fff;
        }

        .pdf-layout-preview-img {
            width: 100%;
            max-width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            background: #fafafa;
        }
    </style>
</head>

<body cz-shortcut-listen="true">


    <div style="margin-top: 8px; color: transparent">8778</div>
    <table>


        <!-- FIRST HEADING -->
        <tbody>
            <tr style="margin-top: -30px">
                <td colspan="4">
                    <h2>Order Form</h2>
                    <h5>Order #11678-2026-05</h5>
                </td>
                <td>
                    <img style="height:50px;margin-left: 11px"
                        src="https://erp.print247.us/storage/business_companies/1766428454-logo_Print247.jpeg"
                        alt="scan Image">
                </td>
            </tr>
            <tr>
                <td colspan="5">
                    <hr>
                </td>
            </tr>


            <!-- FIRST SELECT OPTION SECTIONS -->
            <tr>
                <td colspan="1">
                    <h6>Date</h6>
                    <input
                        style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;padding-right: 20px"
                        type="text" value="05-01-2026">
                </td>
                <td colspan="2" style="padding: 0 5px 0 5px">
                    <h6>Representative</h6>
                    <input type="text" value="Liza John"
                        style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                        name="" id="">
                </td>
                <td colspan="2" style="padding: 0 5px 0 5px">
                    <h6>Company Name</h6>
                    <input type="text" value="J&amp;S Wholesale"
                        style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                        name="" id="">
                </td>
            </tr>


            <!-- PROJECT 1 HEADING -->
            <tr class="section-heading section-heading-black">
                <td colspan="5">
                    <h4 style="padding: 10px 0px; ">Project Details</h4>
                </td>
            </tr>
            <!-- PROJECT DATA: Category once; Type + Dimensions per order (1…n) -->
            <tr>
                <td colspan="5" style="padding: 10px 4px 0px; vertical-align: top;">
                    <div class="pdf-project-category-inline">
                        <div class="pdf-project-category-cell">
                            <img class="pdf-proj-thumb-mini" src="https://erp.print247.us/img/img/box1.jpg" alt="">
                        </div>
                        <div class="pdf-project-category-text">
                            <p class="pdf-proj-heading" style="margin-bottom: 2px;">Category:</p>
                            <p class="pdf-proj-body" style="margin:0;">Boxes</p>
                        </div>
                    </div>
                    <table class="pdf-project-meta pdf-project-meta-stacked" cellpadding="0" cellspacing="0"
                        width="100%">
                        <tbody>
                            <tr>
                                <td class="pdf-proj-type-cell">
                                    <div class="pdf-proj-type-inline">
                                        <div class="pdf-proj-type-img">
                                            <img class="pdf-proj-thumb-small"
                                                src="https://erp.print247.us/storage/1684262727straight%20tuck%20box-05-05.jpg"
                                                alt="">
                                        </div>
                                        <div class="pdf-proj-type-text">
                                            <p class="pdf-proj-heading">Type:</p>
                                            <p class="pdf-proj-body">
                                                Straight Tuck Box
                                            </p>
                                            <a class="pdf-source-link"
                                                href="https://erp.print247.us/generate-pdf-link?token=4c2d5e205df46d27caedb1c85097964b7e332172bfb320d5d9cd28eda80966389f7483d550496d55069de93fb59c5c2df3dd2fe735b777c3498c3eb62816d0210ac2273f29fc4405d376a88063cad73a136459b0c6edead0e329650b9f7dfcbeda86b76e2a583db77d895792e1d46df5"
                                                target="_blank">Source file</a>
                                        </div>
                                    </div>
                                </td>

                                <td class="pdf-proj-col-dim">
                                    <p class="pdf-proj-heading">Dimensions:</p>
                                    <div class="pdf-proj-dim-inner">
                                        <span class="bg-gray"
                                            style="padding: 2px 5px; width: 160px; text-align: center; border-radius: 10px;">L:
                                            2.008 Inch
                                            (51.00 mm)
                                        </span>
                                        <span class="bg-gray"
                                            style="padding: 2px 5px; width: 160px; text-align: center; border-radius: 10px;">W:
                                            0.798 Inch
                                            (20.27 mm)
                                        </span>
                                        <span class="bg-gray"
                                            style="padding: 2px 5px; width: 160px; text-align: center; border-radius: 10px;">H:
                                            3.701 Inch
                                            (94.01 mm)
                                        </span>
                                    </div>
                                </td>
                            </tr>
                            <tr class="pdf-proj-mini-meta-tr">
                                <td colspan="2" class="pdf-proj-mini-meta-cell">
                                    <div class="pdf-proj-mini-meta">
                                        <table class="pdf-proj-meta-simple" cellpadding="0" cellspacing="0">
                                            <tbody>
                                                <tr>
                                                    <td style="width: 46%;">
                                                        <p class="pdf-proj-heading">Project:</p>
                                                        <p class="pdf-proj-body">Tokyo 2ml Tuck Box</p>
                                                    </td>
                                                    <td style="width: 18%;">
                                                        <p class="pdf-proj-heading">No. of SKUs:</p>
                                                        <p class="pdf-proj-body">9</p>
                                                    </td>
                                                    <td style="width: 36%;">
                                                        <p class="pdf-proj-heading">Required qty:</p>
                                                        <p class="pdf-proj-body">
                                                            22,500</p>
                                                    </td>
                                                    <td style="width: 36%;">
                                                        <p class="pdf-proj-heading">Order qty:</p>
                                                        <p class="pdf-proj-body">
                                                            22,950</p>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td colspan="5" style="padding: 8px 4px 0; vertical-align: top;">
                    <table class="tablenew pdf-processing-inner" cellpadding="0" cellspacing="0" width="100%">
                        <tbody>
                            <tr>
                                <td colspan="1">
                                    <p class="bg-gray"
                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                                        Material:</p>
                                </td>
                                <td colspan="4" class="pdf-proc-value"><input type="text" value="18 PT White Card Board"
                                        class="form-control" id=""
                                        style="width:100%;box-sizing:border-box;padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.5; border-radius: 0.2rem; margin:0;">
                                </td>
                            </tr>
                            <tr>
                                <td colspan="1">
                                    <p class="bg-gray"
                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                                        Processing Colors:</p>
                                </td>
                                <td colspan="4">
                                    <div class="pdf-proc-val" style="font-weight: bold;">
                                        CMYK 4/0
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="1">
                                    <p class="bg-gray"
                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                                        Finishes:</p>
                                </td>
                                <td colspan="4">
                                    <div class="pdf-proc-val" style="font-weight: bold;">
                                        Matte Finish, Spot UV
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="1">
                                    <p class="bg-gray"
                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                                        Extra Finishes:</p>
                                </td>
                                <td colspan="4">
                                    <div class="pdf-proc-val" style="font-weight: bold;">
                                        Embossing, Diff for All Sku SpotUv
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="1">
                                    <p class="bg-gray"
                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                                        Standard Process:</p>
                                </td>
                                <td colspan="4">
                                    <div class="pdf-proc-val" style="font-weight: bold;">
                                        Die Cutting, Straight Line Gluing
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="1">
                                    <p class="bg-gray"
                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                                        Die:</p>
                                </td>
                                <td colspan="4">
                                    <div class="pdf-proc-val" style="font-weight: bold; min-height: 16px;">
                                        New die — Group 1016x712:::2:2.008|0.798|3.701:27 — 1 product
                                        Die Recommended</div>
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </td>
            </tr>

            <tr>
                <td colspan="5" style="padding: 10px 0 8px; vertical-align: top;">
                    <div class="pdf-form-summary-wrap">
                        <table class="pdf-meta-table pdf-form-summary" cellpadding="0" cellspacing="0" width="100%">
                            <thead>
                                <tr>
                                    <th colspan="6" class="pdf-meta-col-form"
                                        style="background-color: #fdfeff;font-weight: bold;">Job Details</th>
                                </tr>
                                <tr>
                                    <th class="pdf-meta-col-form">Form</th>
                                    <th class="pdf-meta-col-size">Size</th>
                                    <th class="pdf-meta-col-ups">No. of Ups</th>
                                    <th class="pdf-meta-col-copies">Req. Sheets</th>
                                    <th class="pdf-meta-col-copies">Wastage</th>
                                    <th class="pdf-meta-col-copies">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="pdf-meta-col-form">Form 1</td>
                                    <td class="pdf-meta-col-size">1016mm x 712mm</td>
                                    <td class="pdf-meta-col-ups">27</td>
                                    <td class="pdf-meta-col-copies">851</td>
                                    <td class="pdf-meta-col-wastage"></td>
                                    <td class="pdf-meta-col-wastage"></td>
                                </tr>
                                <tr>
                                    <td class="pdf-meta-col-form"><b>Total</b></td>
                                    <td class="pdf-meta-col-size"></td>
                                    <td class="pdf-meta-col-ups">27</td>
                                    <td class="pdf-meta-col-copies">851</td>
                                    <td class="pdf-meta-col-wastage"></td>
                                    <td class="pdf-meta-col-wastage"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </td>
            </tr>
            <tr class="pdf-forced-page-break">
                <td colspan="5">&nbsp;</td>
            </tr>

            <!-- PROJECT DETAIL -->
            <tr class="section-heading section-heading-black">
                <td colspan="5">
                    <h4 style="padding: 10px 0px; ">Form 1</h4>
                </td>
            </tr>



            <tr>
                <td colspan="1">
                    <div style="height: 10px;"></div>
                </td>
            </tr>
            <!-- Press / Size / No. of Ups / Copies / Wastage: nested table (inputs had height:20px and clipped wrapped size) -->
            <tr>
                <td colspan="5" style="padding: 2px 0;">
                    <table class="pdf-meta-table" cellpadding="0" cellspacing="0">
                        <thead>
                            <tr>
                                <th class="pdf-meta-col-size">Size</th>
                                <th class="pdf-meta-col-ups">Material</th>
                                <th class="pdf-meta-col-ups">No. of Ups</th>
                                <th class="pdf-meta-col-copies">Required Sheets</th>
                                <th class="pdf-meta-col-wastage">Wastage</th>
                                <th class="pdf-meta-col-wastage">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="pdf-meta-col-size">1016mm x 712mm</td>
                                <td class="pdf-meta-col-ups">18 PT White Card Board</td>
                                <td class="pdf-meta-col-ups">27</td>
                                <td class="pdf-meta-col-copies">851</td>
                                <td class="pdf-meta-col-wastage"></td>
                                <td class="pdf-meta-col-wastage"></td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>



            <tr>
                <td colspan="1">
                    <div style="height: 10px;"></div>
                </td>
            </tr>
            <!-- SKU / qty: nested table (avoids input styling in PDF) -->
            <tr>
                <td colspan="5" style="padding: 2px 0 8px;">
                    <table class="pdf-sku-table" cellpadding="0" cellspacing="0">
                        <thead>
                            <tr>
                                <th class="pdf-sku-id">ID</th>
                                <th class="pdf-sku-desc">Sku Name</th>
                                <th class="pdf-sku-num">Ups on Sheet</th>
                                <th class="pdf-sku-num">Required Qty</th>
                                <th class="pdf-sku-num">Output Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="pdf-sku-group-row">
                                <td class="pdf-sku-id pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">26322_1</span>
                                </td>
                                <td class="pdf-sku-desc pdf-sku-desc-group">
                                    Tokyo 2ml Tuck Box - Jetpack Fuel</td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">3</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2550</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2553</span>
                                </td>
                            </tr>
                            <tr class="pdf-sku-group-row">
                                <td class="pdf-sku-id pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">26322_2</span>
                                </td>
                                <td class="pdf-sku-desc pdf-sku-desc-group">
                                    Tokyo 2ml Tuck Box - Strawberry Mochi</td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">3</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2550</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2553</span>
                                </td>
                            </tr>
                            <tr class="pdf-sku-group-row">
                                <td class="pdf-sku-id pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">26322_3</span>
                                </td>
                                <td class="pdf-sku-desc pdf-sku-desc-group">
                                    Tokyo 2ml Tuck Box - Treasure Chest</td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">3</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2550</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2553</span>
                                </td>
                            </tr>
                            <tr class="pdf-sku-group-row">
                                <td class="pdf-sku-id pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">26322_4</span>
                                </td>
                                <td class="pdf-sku-desc pdf-sku-desc-group">
                                    Tokyo 2ml Tuck Box - Sharingan</td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">3</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2550</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2553</span>
                                </td>
                            </tr>
                            <tr class="pdf-sku-group-row">
                                <td class="pdf-sku-id pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">26322_5</span>
                                </td>
                                <td class="pdf-sku-desc pdf-sku-desc-group">
                                    Tokyo 2ml Tuck Box - Lemon Sake</td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">3</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2550</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2553</span>
                                </td>
                            </tr>
                            <tr class="pdf-sku-group-row">
                                <td class="pdf-sku-id pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">26322_6</span>
                                </td>
                                <td class="pdf-sku-desc pdf-sku-desc-group">
                                    Tokyo 2ml Tuck Box - Fountain of Youth</td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">3</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2550</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2553</span>
                                </td>
                            </tr>
                            <tr class="pdf-sku-group-row">
                                <td class="pdf-sku-id pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">26322_7</span>
                                </td>
                                <td class="pdf-sku-desc pdf-sku-desc-group">
                                    Tokyo 2ml Tuck Box - Crystal Ball</td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">3</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2550</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2553</span>
                                </td>
                            </tr>
                            <tr class="pdf-sku-group-row">
                                <td class="pdf-sku-id pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">26322_8</span>
                                </td>
                                <td class="pdf-sku-desc pdf-sku-desc-group">
                                    Tokyo 2ml Tuck Box - Rising Sun Kick</td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">3</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2550</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2553</span>
                                </td>
                            </tr>
                            <tr class="pdf-sku-group-row">
                                <td class="pdf-sku-id pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">26322_9</span>
                                </td>
                                <td class="pdf-sku-desc pdf-sku-desc-group">
                                    Tokyo 2ml Tuck Box - Secret Sauce</td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">3</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2550</span>
                                </td>
                                <td class="pdf-sku-num pdf-sku-stacked">
                                    <span class="pdf-sku-plan-line">2553</span>
                                </td>
                            </tr>
                            <tr class="pdf-sku-total">
                                <td class="pdf-sku-id">&nbsp;</td>
                                <td class="pdf-sku-desc">Total</td>
                                <td class="pdf-sku-num">27</td>
                                <td class="pdf-sku-num">22950
                                </td>
                                <td class="pdf-sku-num">22977
                                </td>

                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>


            <tr>
                <td colspan="5" style="padding-top: 4px;">
                    <div class="pdf-layout-preview">
                        <div class="pdf-layout-preview-caption">Layout preview — Form 1</div>
                        <div class="pdf-layout-preview-inner">
                            <img class="pdf-layout-preview-img"
                                src="https://firebasestorage.googleapis.com/v0/b/print247-8124b.appspot.com/o/combinations%2Fups%2F18%2Flayout_60309_69f4b9a3d05622.65656908.PNG?alt=media&amp;token=77c1-a492-9206-aefe-07cd"
                                alt="Layout preview for form 1">
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</body>

</html>