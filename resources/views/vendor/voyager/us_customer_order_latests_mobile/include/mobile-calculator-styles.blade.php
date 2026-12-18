{{--
  Mobile-only Calculate Price styles.
  Included ONLY from us_customer_order_latests_mobile/calculate-price*.blade.php
  — never loaded on desktop calculate-price views.
--}}
<style>
    :root {
        --rfq-bg: #eef2f6;
        --rfq-card: #ffffff;
        --rfq-ink: #1a2332;
        --rfq-muted: #64748b;
        --rfq-line: #e2e8f0;
        --rfq-accent: #1f6f8b;
        --rfq-accent-soft: #e8f4f8;
        --rfq-radius: 12px;
        --rfq-touch: 44px;
        --rfq-pad: 12px;
    }

    /* ========== Shell / containment ========== */
    html, body {
        overflow-x: hidden !important;
        width: 100% !important;
        max-width: 100vw !important;
        background: var(--rfq-bg) !important;
        -webkit-text-size-adjust: 100%;
    }

    body.voyager {
        padding-top: 0 !important;
        background: var(--rfq-bg) !important;
    }

    .container-main,
    .page-content,
    .listing-container,
    #main_body {
        overflow-x: hidden !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
    }

    .container-main *,
    #main_body * {
        box-sizing: border-box !important;
    }

    img,
    video,
    iframe,
    svg,
    canvas {
        max-width: 100% !important;
        height: auto;
    }

    /* Hide Voyager chrome — true mobile app shell */
    .side-menu,
    .fadetoblack,
    .hamburger,
    #hamburger,
    .navbar-header .hamburger,
    nav.navbar .navbar-nav,
    .navbar .dropdown,
    .navbarSearch,
    .navbar-top .navbar-nav,
    .detail-container,
    .sidebarchat,
    #sidebarChat,
    .listing-container > .col-md-1,
    .navbar.navbar-default,
    nav.navbar.navbar-top,
    .navbar-fixed-top,
    .navbar-header,
    .page-content header,
    .content-header,
    .page-title {
        display: none !important;
    }

    .app-container,
    .app-container.expanded,
    .content-container,
    .side-body,
    .container-fluid,
    .page-content,
    .container-main {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        float: none !important;
        left: 0 !important;
    }

    .page-content.edit-add,
    .container-main {
        padding: 10px 12px 16px !important;
        max-width: 720px !important;
        margin: 0 auto !important;
    }

    .listing-container {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
    }

    .listing-container .col-md-10,
    .listing-container [class*="col-md-"] {
        width: 100% !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .panel.panel-bordered {
        border: none !important;
        box-shadow: none !important;
        background: transparent !important;
        margin: 0 !important;
    }

    .panel-body#main_body,
    #main_body {
        background: transparent !important;
        padding: 0 !important;
        width: 100% !important;
    }

    #main_body table.fulltable {
        table-layout: fixed !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        border: none !important;
        background: transparent !important;
    }

    /* ========== Hero / Header ========== */
    .mobile-calc-hero {
        background: linear-gradient(135deg, #163a4f 0%, #1f6f8b 55%, #2a8fa8 100%);
        border-radius: 16px;
        padding: 14px 16px;
        color: #fff;
        margin-bottom: 12px;
        box-shadow: 0 10px 24px rgba(22, 58, 79, 0.22);
        width: 100%;
    }

    .mobile-calc-hero__top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
    }

    .mobile-calc-hero__title {
        margin: 0;
        font-size: 1.1rem;
        font-weight: 700;
        line-height: 1.3;
        color: #fff;
        height: auto !important;
    }

    .mobile-calc-hero__ref {
        opacity: 0.9;
        font-size: 0.8rem;
        margin-top: 4px;
        word-break: break-word;
    }

    .mobile-calc-hero__actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 8px;
    }

    .mobile-calc-hero__actions .btn {
        margin: 0 !important;
        padding: 10px 14px !important;
        font-size: 12px !important;
        min-height: var(--rfq-touch) !important;
        border-radius: 10px !important;
        font-weight: 600;
        border: none !important;
        flex: 1 1 auto;
    }

    .mobile-calc-back {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        color: #fff !important;
        background: rgba(255,255,255,0.16);
        border: 1px solid rgba(255,255,255,0.28);
        border-radius: 999px;
        padding: 8px 14px;
        min-height: 36px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none !important;
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* ========== Cards ========== */
    .mobile-calc-card,
    .table.fulltable > tbody > tr.count > td,
    .company-detail-wrap,
    .logs-mobile-wrap {
        background: var(--rfq-card);
        border: 1px solid var(--rfq-line);
        border-radius: 14px;
        box-shadow: 0 3px 12px rgba(26, 35, 50, 0.06);
        overflow: hidden;
        margin-bottom: 12px;
        width: 100%;
    }

    .table.fulltable > tbody > tr.count {
        display: block;
        margin-bottom: 12px;
        border: none !important;
        background: transparent !important;
        width: 100%;
    }

    .table.fulltable > tbody > tr.count > td {
        display: block;
        width: 100% !important;
        padding: 0 !important;
        border: none !important;
        overflow: hidden;
    }

    /* ========== Project header ========== */
    .MuiBox-root.css-1opm0co,
    .mobile-project-header {
        margin: 0 !important;
        padding: 14px !important;
        padding-right: 40px !important;
        background: linear-gradient(180deg, #f7fafc 0%, #fff 100%) !important;
        border-bottom: 1px solid var(--rfq-line);
        border-radius: 0 !important;
        overflow: visible !important;
        position: relative !important;
        width: 100% !important;
    }

    .MuiBox-root.css-70qvj9,
    .mobile-project-header__row {
        height: auto !important;
        width: 100% !important;
        display: block !important;
        gap: 0 !important;
    }

    .mobile-project-header__main {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .MuiBox-root.css-70qvj9 h5,
    .mobile-project-header__title {
        font-size: 17px !important;
        font-weight: 700 !important;
        margin: 0 !important;
        padding: 0 !important;
        margin-left: 0 !important;
        width: 100%;
        color: var(--rfq-ink) !important;
        line-height: 1.3 !important;
    }

    .mobile-project-header__actions {
        display: grid !important;
        grid-template-columns: 1fr !important;
        gap: 8px !important;
        width: 100% !important;
    }

    .mobile-project-header__actions > * {
        width: 100% !important;
        min-width: 0 !important;
        margin: 0 !important;
    }

    .mobile-project-header__actions .btn,
    .mobile-project-header__actions .version-btn,
    .mobile-project-header__actions .old-quote-btn,
    .mobile-project-header__actions .share-project-pricing-toggle-btn,
    .mobile-project-header__actions .spp-trigger-btn,
    .mobile-project-header__actions a.btn,
    .mobile-project-header__actions button.btn {
        width: 100% !important;
        min-height: var(--rfq-touch) !important;
        height: auto !important;
        padding: 10px 12px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        border-radius: 10px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        box-shadow: none !important;
        margin: 0 !important;
    }

    .mobile-project-header__actions .share-project-pricing-wrap,
    .mobile-project-header__actions .share-pricing-dropdown-wrap,
    .mobile-project-header__actions .share-project-pricing-ui {
        width: 100% !important;
        position: relative !important;
        display: block !important;
    }

    .mobile-project-header__dev,
    .mobile-project-header__row > h3,
    .MuiBox-root.css-70qvj9 > h3,
    #main_body .MuiBox-root.css-70qvj9 > div > h3 {
        display: none !important;
    }

    #main_body .collapse-project {
        position: absolute !important;
        top: 10px !important;
        right: 10px !important;
        font-size: 18px !important;
        padding: 8px !important;
        min-width: var(--rfq-touch);
        min-height: var(--rfq-touch);
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        color: var(--rfq-muted) !important;
        z-index: 2 !important;
    }

    /* ========== Category / Project image ========== */
    #main_body .main_boxes.hide-on-collapse,
    #main_body .main2.hide-on-collapse {
        display: flex !important;
        flex-direction: column !important;
        gap: 10px !important;
        margin: 0 !important;
        padding: 12px !important;
        width: 100% !important;
        overflow: hidden !important;
    }

    #main_body .main_boxes .sub_selected,
    #main_body .main2 .sub_selected,
    #main_body .sub_main_boxes2 {
        width: 100% !important;
    }

    #main_body .main_boxes .sub_selected > div,
    #main_body .main2 .sub_selected > div,
    #main_body .sub_main_boxes2 .sub_selected > div {
        display: flex !important;
        flex-direction: column !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        gap: 8px !important;
    }

    #main_body .main_boxes .sub_selected > div > .opacity > div,
    #main_body .main2 .sub_selected > div > .opacity > div,
    #main_body .sub_main_boxes2 .sub_selected > div > .opacity > div {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 12px !important;
        width: 100% !important;
        padding: 10px 12px !important;
        margin: 0 !important;
        background: #f8fafc !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: var(--rfq-radius) !important;
    }

    #main_body .main_boxes img.gotomain,
    #main_body .main2 img.gotomain,
    #main_body .sub_main_boxes2 img.gotomain {
        width: 84px !important;
        height: 60px !important;
        object-fit: cover !important;
        border-radius: 8px !important;
        flex-shrink: 0 !important;
    }

    #main_body .main_boxes .headings,
    #main_body .main2 .headings,
    #main_body .sub_main_boxes2 .headings {
        min-width: 0 !important;
        flex: 1 1 auto !important;
    }

    #main_body .main_boxes .headings p,
    #main_body .main2 .headings p,
    #main_body .sub_main_boxes2 .headings p {
        margin: 0 0 2px !important;
        font-size: 11px !important;
        color: var(--rfq-muted) !important;
        font-weight: 600 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
    }

    #main_body .main_boxes .headings span,
    #main_body .main2 .headings span,
    #main_body .sub_main_boxes2 .headings span,
    #main_body .product-name {
        font-size: 14px !important;
        font-weight: 700 !important;
        color: var(--rfq-ink) !important;
        word-break: break-word !important;
    }

    #main_body .sub_main_boxes2.newOp,
    #main_body .main_boxes .row {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    /* ========== Dimensions ========== */
    /* Keep project image above dims; dims take full width */
    #main_body .sub_main_boxes2.newOp > div[style*="display: flex"],
    #main_body .sub_main_boxes2.newOp > div[style*="align-items"] {
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        width: 100% !important;
        gap: 8px !important;
    }

    #main_body .dimension_append {
        display: flex !important;
        flex-direction: column !important;
        flex-wrap: nowrap !important;
        gap: 6px !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 8px 0 0 !important;
        margin-left: 0 !important;
        margin-top: 8px !important;
        padding: 0 !important;
    }

    /* Each L/W/H row: Inch + mm on ONE line */
    #main_body .dimension_append > div {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: stretch !important;
        gap: 6px !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
    }

    #main_body .dimension_append .MuiBox-root.css-2ghe9d,
    #main_body .dimension_append .css-2ghe9d {
        flex: 1 1 0 !important;
        width: auto !important;
        min-width: 0 !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 8px 10px !important;
        height: auto !important;
        min-height: 36px !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        background: #eef2f6 !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: 8px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        justify-content: center !important;
    }

    #main_body .dimension_append .form-group {
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
        width: 100% !important;
    }

    #main_body .dimension_append .form-group h4 {
        width: 100% !important;
        padding: 8px 12px !important;
        font-size: 13px !important;
    }

    #main_body .dimension_append select.form-control {
        width: 100% !important;
        margin-left: 0 !important;
        min-height: var(--rfq-touch) !important;
    }

    /* ========== Customer / Quote information ========== */
    #main_body > .mobile-calc-card .row,
    #main_body .mobile-calc-card .row {
        margin-left: 0 !important;
        margin-right: 0 !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
        width: 100% !important;
        align-items: stretch !important;
    }

    #main_body > .mobile-calc-card [class*="col-md-"],
    #main_body > .mobile-calc-card [class*="col-sm-"],
    #main_body > .mobile-calc-card [class*="col-lg-"],
    #main_body > .mobile-calc-card [class*="col-xs-"],
    #main_body .mobile-calc-card [class*="col-"],
    #main_body > .col-md-12[style*="margin-bottom"] {
        width: 100% !important;
        float: none !important;
        padding-left: 4px !important;
        padding-right: 4px !important;
        margin-bottom: 0 !important;
    }

    #main_body > .mobile-calc-card .row.company-detail-actions,
    #main_body .mobile-calc-card .row.company-detail-actions {
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: flex-start !important;
        gap: 10px !important;
        margin-top: 4px !important;
        margin-bottom: 0 !important;
    }

    #main_body > .mobile-calc-card .row.company-detail-actions .company-detail-action-item,
    #main_body .mobile-calc-card .row.company-detail-actions .company-detail-action-item,
    #main_body > .mobile-calc-card .row.company-detail-actions [class*="col-"],
    #main_body .mobile-calc-card .row.company-detail-actions [class*="col-"] {
        width: 50% !important;
        flex: 1 1 0 !important;
        min-width: 0 !important;
        float: none !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin-bottom: 0 !important;
    }

    /* Compact Change Status + Link Quote selects */
    #main_body .mobile-calc-card .row.company-detail-actions label {
        font-size: 10px !important;
        margin-bottom: 2px !important;
        line-height: 1.2 !important;
    }

    #main_body .mobile-calc-card .row.company-detail-actions select.form-control,
    #main_body .mobile-calc-card .row.company-detail-actions select.changestatus,
    #main_body .mobile-calc-card .row.company-detail-actions select.linked-supervisor-quote-select {
        height: 30px !important;
        min-height: 30px !important;
        max-height: 30px !important;
        font-size: 11px !important;
        padding: 2px 6px !important;
        border-radius: 6px !important;
        line-height: 1.2 !important;
    }

    #main_body .mobile-calc-card .row.company-detail-actions .select2-container,
    #main_body .mobile-calc-card .row.company-detail-actions .select2-container .select2-selection--single {
        height: 30px !important;
        min-height: 30px !important;
        max-height: 30px !important;
    }

    #main_body .mobile-calc-card .row.company-detail-actions .select2-container .select2-selection--single {
        padding: 0 6px !important;
        border-radius: 6px !important;
        display: flex !important;
        align-items: center !important;
    }

    #main_body .mobile-calc-card .row.company-detail-actions .select2-selection__rendered {
        font-size: 11px !important;
        line-height: 28px !important;
        padding: 0 !important;
    }

    #main_body .mobile-calc-card .row.company-detail-actions .select2-selection__arrow {
        height: 28px !important;
    }

    #main_body .mobile-calc-card .row.company-detail-actions .linked-supervisor-quote-status,
    #main_body .mobile-calc-card .row.company-detail-actions small {
        font-size: 9px !important;
        line-height: 1.2 !important;
        margin-top: 2px !important;
        display: block !important;
    }

    #main_body > .mobile-calc-card .row.company-detail-meta,
    #main_body .mobile-calc-card .row.company-detail-meta,
    #main_body > .mobile-calc-card .row.company-detail-tags,
    #main_body .mobile-calc-card .row.company-detail-tags {
        margin-top: 0 !important;
        margin-bottom: 0 !important;
        gap: 6px !important;
    }

    /* Company Name + Sale Rep on one row (Date below) */
    #main_body > .mobile-calc-card .row.company-detail-meta,
    #main_body .mobile-calc-card .row.company-detail-meta {
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: flex-start !important;
        gap: 10px !important;
    }

    #main_body > .mobile-calc-card .row.company-detail-meta > [class*="col-"],
    #main_body .mobile-calc-card .row.company-detail-meta > [class*="col-"] {
        float: none !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin-bottom: 0 !important;
        min-width: 0 !important;
    }

    #main_body > .mobile-calc-card .row.company-detail-meta > [class*="col-"]:nth-child(1),
    #main_body .mobile-calc-card .row.company-detail-meta > [class*="col-"]:nth-child(1),
    #main_body > .mobile-calc-card .row.company-detail-meta > [class*="col-"]:nth-child(2),
    #main_body .mobile-calc-card .row.company-detail-meta > [class*="col-"]:nth-child(2) {
        width: calc(50% - 5px) !important;
        flex: 1 1 0 !important;
        max-width: calc(50% - 5px) !important;
    }

    #main_body > .mobile-calc-card .row.company-detail-meta > [class*="col-"]:nth-child(3),
    #main_body .mobile-calc-card .row.company-detail-meta > [class*="col-"]:nth-child(3),
    #main_body > .mobile-calc-card .row.company-detail-meta > [class*="col-"]:nth-child(4),
    #main_body .mobile-calc-card .row.company-detail-meta > [class*="col-"]:nth-child(4) {
        display: none !important;
    }

    #main_body .mobile-calc-card .company-detail-plain-text {
        margin: 0 !important;
        font-size: 14px !important;
        font-weight: 400 !important;
        color: var(--rfq-ink) !important;
        line-height: 1.35 !important;
    }

    #main_body .mobile-calc-card .company-detail-meta .select2-container,
    #main_body .mobile-calc-card .company-detail-meta select.customer_id,
    #main_body .mobile-calc-card .company-detail-meta select[name="sale_representative_id"],
    #main_body .mobile-calc-card .company-detail-meta input[type="date"] {
        display: none !important;
    }

    #main_body .mobile-calc-card {
        padding: 8px 10px !important;
    }

    #main_body .mobile-calc-card label {
        display: block !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        color: var(--rfq-muted) !important;
        margin-bottom: 2px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.02em !important;
    }

    #main_body .mobile-calc-card .form-control,
    #main_body .mobile-calc-card select,
    #main_body .mobile-calc-card .select2-container {
        width: 100% !important;
        min-height: var(--rfq-touch) !important;
    }

    #main_body .mobile-calc-card .select2-container .select2-selection--single {
        min-height: var(--rfq-touch) !important;
        height: var(--rfq-touch) !important;
        display: flex !important;
        align-items: center !important;
        border-radius: 10px !important;
        padding: 4px 8px !important;
    }

    #main_body .mobile-calc-card .btn {
        min-height: var(--rfq-touch) !important;
        width: 100% !important;
        margin-left: 0 !important;
    }

    #main_body .mobile-calc-card .switch {
        display: none !important;
    }

    /* ========== Pricing table — ONE summary card (not per-row cards) ========== */
    #main_body table.asad {
        width: 100% !important;
        max-width: 100% !important;
        display: block !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
        margin: 0 0 14px !important;
        background: var(--rfq-card) !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: 14px !important;
        box-shadow: 0 3px 12px rgba(26, 35, 50, 0.06) !important;
        overflow: hidden !important;
        padding: 0 !important;
    }

    #main_body table.asad thead,
    #main_body table.asad tbody,
    #main_body table.asad tfoot {
        display: block !important;
        width: 100% !important;
    }

    /* Individual rows = sections inside the card, NOT separate cards */
    #main_body table.asad tr,
    #main_body table.asad tr.usa-pricing-row,
    #main_body table.asad tr.china-pricing-row,
    #main_body table.asad tr.suggested,
    #main_body table.asad tr.hide-on-collapse,
    #main_body table.asad tr.countsku {
        display: block !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        background: transparent !important;
        border: none !important;
        border-bottom: 1px solid #eef2f6 !important;
        border-radius: 0 !important;
        overflow: visible !important;
        box-shadow: none !important;
        position: relative;
    }

    #main_body table.asad tr:last-child,
    #main_body table.asad tbody tr:last-child {
        border-bottom: none !important;
    }

    #main_body table.asad thead tr {
        border-bottom: none !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    #main_body table.asad td,
    #main_body table.asad th,
    #main_body .usa-pricing-row td,
    #main_body .china-pricing-row td,
    #main_body tr.suggested td,
    #main_body tr.hide-on-collapse td {
        display: block !important;
        width: 100% !important;
        padding: 0 !important;
        border: none !important;
        background: transparent !important;
    }

    /* CSS Grid: label full-width, then equal T1 | T2 | T3 */
    #main_body table.asad .row,
    #main_body .usa-pricing-row .row,
    #main_body .china-pricing-row .row,
    #main_body tr.suggested .row,
    #main_body tr.hide-on-collapse .row,
    #main_body .appendsku .row {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        gap: 6px !important;
        margin: 0 !important;
        width: 100% !important;
        padding: 10px !important;
        align-items: stretch !important;
        flex-direction: unset !important;
        flex-wrap: unset !important;
    }

    #main_body table.asad .col-md-12,
    #main_body .usa-pricing-row .col-md-12,
    #main_body .china-pricing-row .col-md-12,
    #main_body tr.suggested .col-md-12,
    #main_body tr.hide-on-collapse .col-md-12 {
        display: block !important;
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
        float: none !important;
        grid-column: 1 / -1 !important;
    }

    /* Label / SKU name — full width on top (incl. typo class col-md-6-xs-6) */
    #main_body table.asad .row > .col-md-6,
    #main_body table.asad .row > .col-sm-6,
    #main_body table.asad .row > .col-xs-6,
    #main_body table.asad .row > [class*="col-md-6"],
    #main_body table.asad .row > [class*="col-sm-6"],
    #main_body table.asad .row > [class*="col-xs-6"],
    #main_body .usa-pricing-row .row > [class*="col-md-6"],
    #main_body .usa-pricing-row .row > .col-sm-6,
    #main_body .china-pricing-row .row > [class*="col-md-6"],
    #main_body .china-pricing-row .row > .col-sm-6,
    #main_body tr.suggested .row > [class*="col-md-6"],
    #main_body tr.suggested .row > .col-sm-6,
    #main_body tr.hide-on-collapse .row > [class*="col-md-6"],
    #main_body tr.hide-on-collapse .row > .col-sm-6,
    #main_body .appendsku .row > .col-md-6,
    #main_body .appendsku .row > .col-sm-6,
    #main_body .appendsku .row > .col-xs-6,
    #main_body table.asad .row > *:not([class*="col-md-2"]):not([class*="col-xs-2"]):not([class*="col-sm-2"]) {
        grid-column: 1 / -1 !important;
        width: 100% !important;
        max-width: 100% !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 0 2px !important;
    }

    /* Tier cells — one per grid column, never wrap */
    #main_body table.asad .row > .col-md-2,
    #main_body table.asad .row > .col-sm-2,
    #main_body table.asad .row > .col-xs-2,
    #main_body .usa-pricing-row .row > .col-md-2,
    #main_body .usa-pricing-row .row > .col-xs-2,
    #main_body .china-pricing-row .row > .col-md-2,
    #main_body .china-pricing-row .row > .col-xs-2,
    #main_body tr.suggested .row > .col-md-2,
    #main_body tr.suggested .row > .col-xs-2,
    #main_body tr.hide-on-collapse .row > .col-md-2,
    #main_body tr.hide-on-collapse .row > .col-xs-2,
    #main_body .appendsku .row > .col-md-2,
    #main_body .appendsku .row > .col-xs-2 {
        width: auto !important;
        max-width: none !important;
        min-width: 0 !important;
        float: none !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 4px !important;
        background: linear-gradient(180deg, #f8fbfd 0%, #eef4f8 100%) !important;
        border: 1px solid #dbe5ee !important;
        border-radius: 10px !important;
        padding: 6px 5px 8px !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.8);
        position: relative !important;
        overflow: hidden !important;
    }

    /* Other col sizes inside pricing rows */
    #main_body table.asad .row > [class*="col-md-1"],
    #main_body table.asad .row > [class*="col-xs-1"],
    #main_body table.asad .row > [class*="col-md-3"],
    #main_body table.asad .row > [class*="col-md-4"] {
        grid-column: 1 / -1 !important;
        width: 100% !important;
        float: none !important;
        padding: 0 !important;
    }

    /* Auto T1 / T2 / T3 badges via nth-of-type among tier cells.
       Structure: col-md-6 then three col-md-2 → children 2,3,4 */
    #main_body table.asad .row > .col-md-2::before,
    #main_body table.asad .row > .col-xs-2::before,
    #main_body .usa-pricing-row .row > .col-md-2::before,
    #main_body .usa-pricing-row .row > .col-xs-2::before,
    #main_body .china-pricing-row .row > .col-md-2::before,
    #main_body .china-pricing-row .row > .col-xs-2::before,
    #main_body tr.suggested .row > .col-md-2::before,
    #main_body tr.suggested .row > .col-xs-2::before,
    #main_body tr.hide-on-collapse .row > .col-md-2::before,
    #main_body tr.hide-on-collapse .row > .col-xs-2::before,
    #main_body .appendsku .row > .col-md-2::before,
    #main_body .appendsku .row > .col-xs-2::before {
        display: block;
        text-align: center;
        font-size: 10px;
        font-weight: 800;
        color: #1f6f8b;
        letter-spacing: 0.06em;
        line-height: 1.2;
        margin-bottom: 2px;
    }

    #main_body table.asad .row > .col-md-2:nth-child(2)::before,
    #main_body table.asad .row > .col-xs-2:nth-child(2)::before,
    #main_body .usa-pricing-row .row > .col-md-2:nth-child(2)::before,
    #main_body .china-pricing-row .row > .col-md-2:nth-child(2)::before,
    #main_body tr.suggested .row > .col-md-2:nth-child(2)::before,
    #main_body tr.hide-on-collapse .row > .col-md-2:nth-child(2)::before,
    #main_body .appendsku .row > .col-md-2:nth-child(2)::before,
    #main_body .usa-pricing-row .row > .col-xs-2:nth-child(2)::before,
    #main_body .china-pricing-row .row > .col-xs-2:nth-child(2)::before,
    #main_body tr.suggested .row > .col-xs-2:nth-child(2)::before,
    #main_body tr.hide-on-collapse .row > .col-xs-2:nth-child(2)::before,
    #main_body .appendsku .row > .col-xs-2:nth-child(2)::before {
        content: 'T1';
    }

    #main_body table.asad .row > .col-md-2:nth-child(3)::before,
    #main_body table.asad .row > .col-xs-2:nth-child(3)::before,
    #main_body .usa-pricing-row .row > .col-md-2:nth-child(3)::before,
    #main_body .china-pricing-row .row > .col-md-2:nth-child(3)::before,
    #main_body tr.suggested .row > .col-md-2:nth-child(3)::before,
    #main_body tr.hide-on-collapse .row > .col-md-2:nth-child(3)::before,
    #main_body .appendsku .row > .col-md-2:nth-child(3)::before,
    #main_body .usa-pricing-row .row > .col-xs-2:nth-child(3)::before,
    #main_body .china-pricing-row .row > .col-xs-2:nth-child(3)::before,
    #main_body tr.suggested .row > .col-xs-2:nth-child(3)::before,
    #main_body tr.hide-on-collapse .row > .col-xs-2:nth-child(3)::before,
    #main_body .appendsku .row > .col-xs-2:nth-child(3)::before {
        content: 'T2';
    }

    #main_body table.asad .row > .col-md-2:nth-child(4)::before,
    #main_body table.asad .row > .col-xs-2:nth-child(4)::before,
    #main_body .usa-pricing-row .row > .col-md-2:nth-child(4)::before,
    #main_body .china-pricing-row .row > .col-md-2:nth-child(4)::before,
    #main_body tr.suggested .row > .col-md-2:nth-child(4)::before,
    #main_body tr.hide-on-collapse .row > .col-md-2:nth-child(4)::before,
    #main_body .appendsku .row > .col-md-2:nth-child(4)::before,
    #main_body .usa-pricing-row .row > .col-xs-2:nth-child(4)::before,
    #main_body .china-pricing-row .row > .col-xs-2:nth-child(4)::before,
    #main_body tr.suggested .row > .col-xs-2:nth-child(4)::before,
    #main_body tr.hide-on-collapse .row > .col-xs-2:nth-child(4)::before,
    #main_body .appendsku .row > .col-xs-2:nth-child(4)::before {
        content: 'T3';
    }

    /* thead: dark bar — Sku Name on top, then T1 | T2 | T3 */
    #main_body table.asad thead {
        display: block !important;
        width: 100% !important;
        margin-bottom: 8px;
    }

    #main_body table.asad thead tr,
    #main_body table.asad thead th {
        display: block !important;
        width: 100% !important;
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
        overflow: visible !important;
    }

    /* ========== thead = ONE teal section (plans + SKU/Tier) ========== */
    #main_body table.asad thead {
        display: block !important;
        width: 100% !important;
        background: linear-gradient(135deg, #163a4f 0%, #1f6f8b 100%) !important;
        border-radius: 12px !important;
        padding: 6px !important;
        margin: 0 0 4px !important;
        box-shadow: 0 4px 12px rgba(22, 58, 79, 0.18) !important;
        overflow: hidden !important;
    }

    #main_body table.asad thead tr,
    #main_body table.asad thead tr.hide-on-collapse {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
    }

    #main_body table.asad thead th {
        display: block !important;
        width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
        border: none !important;
        background: transparent !important;
    }

    #main_body table.asad thead .col-md-12 {
        display: block !important;
        width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
        float: none !important;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
    }

    #main_body table.asad thead .row {
        background: transparent !important;
        border-radius: 0 !important;
        padding: 4px 2px !important;
        gap: 4px !important;
        box-shadow: none !important;
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        justify-content: flex-start !important;
        margin: 0 !important;
        width: 100% !important;
        float: none !important;
        grid-template-columns: none !important;
    }

    /* Kill Bootstrap clearfix so 3 plans sit in one row */
    #main_body table.asad thead .row::before,
    #main_body table.asad thead .row::after {
        display: none !important;
        content: none !important;
    }

    #main_body table.asad thead .row > [class*="col-"] {
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        padding: 2px !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        justify-content: center !important;
        gap: 2px !important;
        min-width: 0 !important;
        overflow: visible !important;
        float: none !important;
        width: auto !important;
        max-width: none !important;
        margin: 0 !important;
        flex: 1 1 0 !important;
        grid-column: auto !important;
    }

    /* Plan selects row: only 3 equal columns (share btn col already hidden) */
    #main_body table.asad thead tr:first-child .row {
        flex-wrap: nowrap !important;
    }

    #main_body table.asad thead tr:first-child .row > .col-md-2,
    #main_body table.asad thead tr:first-child .row > .col-xs-2,
    #main_body table.asad thead tr:first-child .row > .col-sm-2,
    #main_body table.asad thead tr:first-child .row > [class*="col-md-2"] {
        flex: 1 1 0 !important;
        min-width: 0 !important;
    }

    #main_body table.asad thead tr:first-child select.form-control,
    #main_body table.asad thead tr:first-child select.plan,
    #main_body table.asad thead tr:first-child .plan {
        width: 100% !important;
        height: 26px !important;
        min-height: 26px !important;
        max-height: 26px !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        padding: 0 4px !important;
        border-radius: 999px !important;
        background: #fff !important;
        color: #163a4f !important;
        border: none !important;
        margin: 0 !important;
        line-height: 1.1 !important;
    }

    /* Second row: SKU NAME full width, then Tier 1|2|3 */
    #main_body table.asad thead tr.hide-on-collapse .row,
    #main_body table.asad thead tr:last-child .row {
        flex-wrap: wrap !important;
        padding-top: 2px !important;
        border-top: 1px solid rgba(255, 255, 255, 0.15) !important;
        margin-top: 2px !important;
    }

    #main_body table.asad thead .row > .col-md-6,
    #main_body table.asad thead .row > .col-xs-6,
    #main_body table.asad thead .row > .col-sm-6,
    #main_body table.asad thead .row > [class*="col-md-6"],
    #main_body table.asad thead .row > [class*="col-xs-6"],
    #main_body table.asad thead .row > [class*="col-sm-6"] {
        flex: 1 1 100% !important;
        width: 100% !important;
        max-width: 100% !important;
        align-items: flex-start !important;
    }

    #main_body table.asad thead .row > .col-md-2,
    #main_body table.asad thead .row > .col-xs-2,
    #main_body table.asad thead .row > .col-sm-2 {
        flex: 1 1 0 !important;
        width: auto !important;
    }

    #main_body table.asad thead .row label,
    #main_body table.asad thead .row .tier-label {
        color: #ffffff !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.04em !important;
        text-align: center !important;
        margin: 0 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        max-width: 100% !important;
        display: block !important;
    }

    #main_body table.asad thead .row > .col-md-6 label,
    #main_body table.asad thead .row > [class*="col-md-6"] label {
        text-align: left !important;
        font-size: 11px !important;
    }

    #main_body table.asad thead .row > .col-md-2::before,
    #main_body table.asad thead .row > .col-xs-2::before {
        content: none !important;
        display: none !important;
    }

    /* Hide top single share/breakdown eye (above plan selects) */
    #main_body table.asad thead .share-pricing-totals-modal-btn,
    #main_body table.asad thead .row > .col-md-6:has(.share-pricing-totals-modal-btn),
    #main_body table.asad thead .row > [class*="col-md-6"]:has(.share-pricing-totals-modal-btn),
    #main_body table.asad thead .row > .col-xs-6:has(.share-pricing-totals-modal-btn) {
        display: none !important;
        flex: 0 0 0 !important;
        width: 0 !important;
        height: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        overflow: hidden !important;
    }

    /* Hide history icons only — keep plan eye links visible */
    #main_body table.asad thead .tier-history-icon {
        display: none !important;
    }

    /* Tier label + eye on one line */
    #main_body table.asad thead .row:has(a[class*="plan-link"]) > .col-md-2,
    #main_body table.asad thead .row:has(a[class*="plan-link"]) > .col-xs-2,
    #main_body table.asad thead .row:has(a[class*="plan-link"]) > .col-sm-2,
    #main_body table.asad thead .row:has(a[class*="plan-link"]) > [class*="col-md-2"] {
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px !important;
        overflow: visible !important;
    }

    #main_body table.asad thead .row:has(a[class*="plan-link"]) label {
        display: inline-block !important;
        width: auto !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        line-height: 1.2 !important;
    }

    /* T1/T2/T3 plan eye icons — compact, beside tier label */
    #main_body table.asad thead .plan-link1,
    #main_body table.asad thead .plan-link2,
    #main_body table.asad thead .plan-link3,
    #main_body table.asad thead a[class*="plan-link"] {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 16px !important;
        height: 16px !important;
        min-width: 16px !important;
        min-height: 16px !important;
        max-width: 16px !important;
        max-height: 16px !important;
        margin: 0 !important;
        padding: 0 !important;
        border-radius: 4px !important;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        color: #fff !important;
        text-decoration: none !important;
        line-height: 1 !important;
        float: none !important;
        position: relative !important;
        z-index: 2 !important;
        flex: 0 0 auto !important;
    }

    #main_body table.asad thead a[class*="plan-link"] i,
    #main_body table.asad thead a[class*="plan-link"] .voyager-eye {
        font-size: 12px !important;
        color: #fff !important;
        line-height: 1 !important;
        margin: 0 !important;
    }

    #main_body table.asad thead .row > .col-md-2,
    #main_body table.asad thead .row > .col-xs-2,
    #main_body table.asad thead .row > .col-sm-2 {
        overflow: visible !important;
    }

    /* Hide Product / Calculated / Suggested / Total Cost summary in thead */
    #main_body table.asad thead [class*="project_product_cost"],
    #main_body table.asad thead [class*="project_calculated_cost"],
    #main_body table.asad thead [class*="project_suggested_cost"],
    #main_body table.asad thead [class*="plan_total_cost"] {
        display: none !important;
    }

    /* Nested wrappers inside tier cells */
    #main_body table.asad .row > .col-md-2 .mobile-tooltip-wrapper,
    #main_body table.asad .row > .col-xs-2 .mobile-tooltip-wrapper,
    #main_body table.asad .row > .col-md-2 .tags-div,
    #main_body table.asad .row > .col-xs-2 .tags-div,
    #main_body table.asad .row > .col-md-2 .calculated-main-div,
    #main_body table.asad .row > .col-xs-2 > div {
        display: flex !important;
        flex-direction: column !important;
        gap: 2px !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        min-width: 0 !important;
    }

    #main_body table.asad .exwork-tag,
    #main_body table.asad .tags-div > span {
        font-size: 9px !important;
        line-height: 1.1 !important;
        padding: 2px 4px !important;
        border-radius: 4px !important;
        text-align: center;
    }

    #main_body table.asad .mobile-tooltip {
        /* Always show old values as compact chips (no hover needed on mobile) */
        display: block !important;
        position: static !important;
        top: auto !important;
        left: auto !important;
        transform: none !important;
        background: #fef2f2 !important;
        color: #b91c1c !important;
        border: 1px solid #fecaca !important;
        font-size: 9px !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
        padding: 2px 5px !important;
        border-radius: 4px !important;
        white-space: normal !important;
        word-break: break-word !important;
        box-shadow: none !important;
        margin: 0 0 3px !important;
        text-align: center !important;
        pointer-events: auto !important;
        z-index: 1 !important;
        order: -1 !important;
    }

    #main_body table.asad .mobile-tooltip::after {
        display: none !important;
    }

    #main_body table.asad .mobile-tooltip-wrapper {
        position: relative !important;
        overflow: visible !important;
    }

    #main_body table.asad .mobile-tooltip-trigger {
        cursor: pointer !important;
    }

    /* Prev-version chips / eye buttons inside tier cells — keep compact */
    #main_body table.asad .row > .col-md-2 .btn-sm,
    #main_body table.asad .row > .col-xs-2 .btn-sm,
    #main_body table.asad .row > .col-md-2 a.btn:not([class*="plan-link"]),
    #main_body table.asad .row > .col-xs-2 a.btn:not([class*="plan-link"]) {
        width: 100% !important;
        min-height: 28px !important;
        height: auto !important;
        padding: 2px 4px !important;
        font-size: 10px !important;
        margin: 2px 0 0 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
    }

    /* Never stretch thead plan eyes to full cell width */
    #main_body table.asad thead .row > .col-md-2 a[class*="plan-link"],
    #main_body table.asad thead .row > .col-xs-2 a[class*="plan-link"],
    #main_body table.asad thead a.btn[class*="plan-link"] {
        width: 16px !important;
        min-width: 16px !important;
        max-width: 16px !important;
        height: 16px !important;
        min-height: 16px !important;
        max-height: 16px !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    #main_body table.asad .row > .col-md-2 div[style*="font-size:12px"],
    #main_body table.asad .row > .col-xs-2 div[style*="font-size:12px"] {
        flex-wrap: wrap !important;
        font-size: 10px !important;
        gap: 2px !important;
        justify-content: center !important;
    }

    /* Pricing inputs — compact, centered, never overflow */
    #main_body table.asad input.form-control,
    #main_body .usa-pricing-row input.form-control,
    #main_body .china-pricing-row input.form-control,
    #main_body tr.suggested input.form-control,
    #main_body tr.hide-on-collapse input.form-control,
    #main_body .appendsku input.form-control,
    #main_body table.asad select.form-control,
    #main_body table.asad input[type="number"],
    #main_body table.asad input[type="text"] {
        height: 36px !important;
        min-height: 36px !important;
        max-height: 40px !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        padding: 4px 4px !important;
        width: 100% !important;
        max-width: 100% !important;
        text-align: center;
        border-radius: 8px !important;
        margin: 0 !important;
        border: 1px solid #cfd9e3 !important;
        box-shadow: none !important;
        line-height: 1.2 !important;
        background-clip: padding-box;
    }

    #main_body table.asad input.form-control:focus,
    #main_body tr.suggested input.form-control:focus,
    #main_body tr.hide-on-collapse input.form-control:focus {
        border-color: #1f6f8b !important;
        box-shadow: 0 0 0 2px rgba(31, 111, 139, 0.15) !important;
        outline: none !important;
    }

    /* Section headings inside summary card — small uppercase */
    #main_body table.asad h3,
    #main_body .usa-pricing-row h3,
    #main_body .china-pricing-row h3,
    #main_body tr.suggested h3,
    #main_body tr.hide-on-collapse h3 {
        font-size: 11px !important;
        font-weight: 800 !important;
        margin: 0 !important;
        padding: 0 0 3px !important;
        justify-content: flex-start !important;
        text-align: left !important;
        line-height: 1.2;
        white-space: normal;
        color: #475569 !important;
        border-bottom: none !important;
        width: 100%;
        display: flex !important;
        align-items: center !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
    }

    /* Total Quantity heading — clean left-aligned section title */
    #main_body table.asad h3[data-tooltip-group="total-qty"],
    #main_body table.asad h3.mobile-tooltip-trigger[data-tooltip-group="total-qty"] {
        justify-content: flex-start !important;
        text-align: left !important;
        font-size: 0 !important;
        line-height: 0 !important;
        padding: 2px 0 8px !important;
        border: none !important;
        margin: 0 !important;
        width: 100% !important;
        cursor: default !important;
    }

    #main_body table.asad h3[data-tooltip-group="total-qty"]::before {
        content: 'Total Quantity';
        font-size: 11px !important;
        font-weight: 800 !important;
        line-height: 1.2 !important;
        color: #14506b !important;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        display: block;
        width: 100%;
    }

    /* Total Qty band inside the single card (not its own card) */
    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) {
        background: linear-gradient(180deg, #eef8fb 0%, #f7fbfd 100%) !important;
        border: none !important;
        border-bottom: 1px solid #d7ebf2 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        margin: 0 !important;
    }

    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .row > .col-md-2,
    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .row > .col-xs-2 {
        background: #ffffff !important;
        border-color: #bfe0ea !important;
    }

    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) input.form-control {
        font-weight: 800 !important;
        color: #14506b !important;
        background: #ffffff !important;
    }

    #main_body table.asad input[style*="aquamarine"],
    #main_body table.asad input.sugested-main-price,
    #main_body table.asad input.suggested-unit-price {
        background-color: #b8f5e0 !important;
        border-color: #7ed9bd !important;
    }

    #main_body table.asad input[style*="yellow"],
    #main_body table.asad input[style*="#ffff"],
    #main_body tr[style*="ffff9c"] input.form-control {
        background-color: #ffe566 !important;
        border-color: #e6c84a !important;
    }

    #main_body table.asad .comparison,
    #main_body tr.suggested .comparison {
        flex: 0 0 auto;
        font-size: 11px !important;
        line-height: 1;
        text-align: center;
        order: -1;
        margin: 0 !important;
    }

    /* ========== Alerts ========== */
    .alert-container {
        position: relative !important;
        left: auto !important;
        top: auto !important;
        transform: none !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 0 10px !important;
        z-index: 1 !important;
    }

    .alert-container .alert {
        padding: 10px 12px !important;
        animation: none !important;
        border-radius: 10px !important;
        text-align: center;
    }

    .alert-container .alert h4 {
        margin: 0 !important;
        font-size: 13px !important;
    }

    /* ========== Logs Detail — mobile card list (all subpages) ========== */
    .logs-mobile-wrap {
        display: block !important;
        width: 100% !important;
        max-width: 100% !important;
        overflow: hidden !important;
        margin: 0 0 14px !important;
        background: var(--rfq-card) !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: 14px !important;
        box-shadow: 0 3px 12px rgba(26, 35, 50, 0.06) !important;
        -webkit-overflow-scrolling: touch;
    }

    .logs-mobile-wrap > h2,
    .logs-mobile-toggle {
        font-size: 14px !important;
        font-weight: 800 !important;
        margin: 0 !important;
        padding: 12px 14px !important;
        border: none !important;
        border-bottom: 1px solid var(--rfq-line) !important;
        background: linear-gradient(180deg, #f7fafc 0%, #eef3f7 100%) !important;
        color: var(--rfq-ink) !important;
        letter-spacing: 0.02em;
        width: 100% !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        text-align: left !important;
        cursor: pointer !important;
        -webkit-tap-highlight-color: transparent;
    }

    .logs-mobile-wrap.is-collapsed .logs-mobile-toggle {
        border-bottom: none !important;
    }

    .logs-mobile-chevron {
        width: 10px;
        height: 10px;
        border-right: 2px solid var(--rfq-muted, #64748b);
        border-bottom: 2px solid var(--rfq-muted, #64748b);
        transform: rotate(45deg);
        transition: transform 0.2s ease;
        flex-shrink: 0;
        margin-left: 10px;
    }

    .logs-mobile-wrap.is-collapsed .logs-mobile-chevron {
        transform: rotate(-45deg);
    }

    .logs-mobile-body[hidden] {
        display: none !important;
    }

    .logs-mobile-wrap .table,
    .logs-mobile-wrap table {
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100% !important;
        margin: 0 !important;
        border: none !important;
        background: transparent !important;
    }

    .logs-mobile-wrap thead {
        display: none !important;
    }

    .logs-mobile-wrap tbody {
        display: block !important;
        width: 100% !important;
        padding: 10px !important;
    }

    .logs-mobile-wrap tbody tr {
        display: grid !important;
        grid-template-columns: 44px 1fr !important;
        grid-template-areas:
            "avatar to"
            "avatar from"
            "avatar time" !important;
        gap: 4px 10px !important;
        width: 100% !important;
        margin: 0 0 8px !important;
        padding: 12px !important;
        background: #f8fafc !important;
        border: 1px solid #e8eef3 !important;
        border-radius: 12px !important;
        box-shadow: none !important;
    }

    .logs-mobile-wrap tbody tr:last-child {
        margin-bottom: 0 !important;
    }

    .logs-mobile-wrap tbody td {
        display: block !important;
        width: auto !important;
        max-width: 100% !important;
        border: none !important;
        background: transparent !important;
        padding: 0 !important;
        font-size: 13px !important;
        line-height: 1.35 !important;
        color: var(--rfq-ink) !important;
        word-break: break-word !important;
        white-space: normal !important;
    }

    .logs-mobile-wrap tbody td:nth-child(1) {
        grid-area: avatar;
        align-self: start;
    }

    .logs-mobile-wrap tbody td:nth-child(2) {
        grid-area: to;
    }

    .logs-mobile-wrap tbody td:nth-child(3) {
        grid-area: from;
    }

    .logs-mobile-wrap tbody td:nth-child(4) {
        grid-area: time;
        font-weight: 700 !important;
        color: var(--rfq-accent) !important;
    }

    .logs-mobile-wrap tbody td:nth-child(2)::before {
        content: 'To: ';
        font-weight: 700;
        color: var(--rfq-muted);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .logs-mobile-wrap tbody td:nth-child(3)::before {
        content: 'From: ';
        font-weight: 700;
        color: var(--rfq-muted);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .logs-mobile-wrap tbody td:nth-child(4)::before {
        content: 'Time: ';
        font-weight: 700;
        color: var(--rfq-muted);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .logs-mobile-wrap tbody td img,
    .logs-mobile-wrap tbody td .user-avatar,
    .logs-mobile-wrap tbody td [class*="avatar"],
    .logs-mobile-wrap tbody td span {
        max-width: 40px !important;
    }

    .table-responsive-mobile,
    .price_calulate_sku,
    .sku-table-wrap {
        display: block;
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        margin-bottom: 10px;
    }

    /* Don't force min-width on main pricing tables */
    #main_body .table.fulltable > thead,
    #main_body .table.fulltable > tbody,
    #main_body table.asad > thead,
    #main_body table.asad > tbody {
        min-width: 0 !important;
    }

    /* ========== Forms / inputs / selects (global touch targets) ========== */
    #main_body input.form-control,
    #main_body select.form-control,
    #main_body textarea.form-control,
    #main_body .select2-container .select2-selection--single {
        font-size: 14px !important;
        min-height: var(--rfq-touch) !important;
        border-radius: 10px !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    #main_body textarea.form-control {
        min-height: 88px !important;
        height: auto !important;
    }

    #main_body .btn {
        min-height: var(--rfq-touch) !important;
        font-weight: 600;
        border-radius: 10px !important;
        padding: 10px 14px !important;
    }

    #main_body .select2-container {
        width: 100% !important;
        max-width: 100% !important;
    }

    #main_body .select2-container .select2-selection--single {
        height: var(--rfq-touch) !important;
        display: flex !important;
        align-items: center !important;
    }

    #main_body .select2-container .select2-selection__rendered {
        line-height: 1.3 !important;
        padding-left: 8px !important;
    }

    #main_body .select2-container .select2-selection__arrow {
        height: 100% !important;
        top: 0 !important;
    }

    img[src="/img/qr.png"] {
        height: 34px !important;
        width: auto !important;
    }

    /* ========== Submit actions — normal flow (NOT fixed) ========== */
    .mobile-pricing-sticky-actions {
        position: relative !important;
        left: auto !important;
        right: auto !important;
        bottom: auto !important;
        z-index: 1 !important;
        background: #fff !important;
        backdrop-filter: none !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: 12px !important;
        padding: 10px !important;
        box-shadow: 0 2px 8px rgba(26, 35, 50, 0.06) !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 10px 0 16px !important;
    }

    .mobile-pricing-sticky-actions #pricing-submit-area,
    .mobile-pricing-sticky-actions .col-md-12#pricing-submit-area {
        width: 100% !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: stretch !important;
        gap: 8px !important;
    }

    .mobile-pricing-sticky-actions .col-md-12:not(#pricing-submit-area),
    .mobile-pricing-sticky-actions .col-md-2,
    .mobile-pricing-sticky-actions .col-md-10,
    .mobile-pricing-sticky-actions .row {
        width: 100% !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
    }

    .mobile-pricing-sticky-actions #pricing-submit-area > .btn,
    .mobile-pricing-sticky-actions #pricing-submit-area > button {
        flex: 1 1 0 !important;
        width: auto !important;
        min-width: 0 !important;
        margin: 0 !important;
        min-height: 40px !important;
        font-size: 12px !important;
        line-height: 1.2 !important;
        white-space: normal !important;
        padding: 8px 6px !important;
    }

    .mobile-pricing-sticky-actions .btn {
        width: 100% !important;
        margin: 0 !important;
        min-height: 40px !important;
        font-size: 14px !important;
    }

    .mobile-pricing-sticky-actions #pricing-submit-area > .btn,
    .mobile-pricing-sticky-actions #pricing-submit-area > button {
        width: auto !important;
    }

    /* ========== Material / Finishing / Processing ========== */
    #main_body .processing_data_section,
    #main_body .col-md-12:has(> h3) {
        width: 100% !important;
        float: none !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin: 0 0 10px !important;
    }

    #main_body > .col-md-12,
    #main_body .processing_data_section > .col-md-12,
    #main_body tr.count .col-md-12 {
        width: 100% !important;
        float: none !important;
        padding-left: 10px !important;
        padding-right: 10px !important;
        margin-bottom: 10px !important;
    }

    #main_body h3 {
        font-size: 14px !important;
        font-weight: 700 !important;
        padding: 10px 12px !important;
        margin: 0 0 10px !important;
        border-radius: 10px !important;
        background: #e8eef3 !important;
        color: var(--rfq-ink) !important;
        line-height: 1.35 !important;
        width: 100% !important;
    }

    /* Pricing summary card headings — small, no gray pill */
    #main_body table.asad h3 {
        background: transparent !important;
        border-radius: 0 !important;
        padding: 0 0 3px !important;
        margin: 0 !important;
        box-shadow: none !important;
        justify-content: flex-start !important;
        text-align: left !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
        color: #475569 !important;
        line-height: 1.2 !important;
    }

    #main_body table.asad h3[data-tooltip-group="total-qty"],
    #main_body table.asad h3.mobile-tooltip-trigger[data-tooltip-group="total-qty"] {
        font-size: 0 !important;
        line-height: 0 !important;
        padding: 2px 0 8px !important;
        background: transparent !important;
        min-height: 0 !important;
        height: auto !important;
    }

    #main_body table.asad h3[data-tooltip-group="total-qty"]::before {
        content: 'Total Quantity';
        font-size: 11px !important;
        font-weight: 800 !important;
        line-height: 1.2 !important;
        color: #14506b !important;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        display: block;
        width: 100%;
    }

    #main_body .processing_data_section .hide-on-collapse,
    #main_body .processing_data_section .hide-on-collapse > .row {
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        display: block !important;
    }

    #main_body .processing_data_section .hide-on-collapse > .row > [class*="col-"],
    #main_body .processing_data_section [class*="col-md-6"],
    #main_body .processing_data_section [class*="col-xs-6"],
    #main_body .processing_data_section [class*="col-sm-6"],
    #main_body .processing_data_section [class*="col-md-12"] {
        width: 100% !important;
        float: none !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin: 0 0 12px !important;
    }

    #main_body .processing_data_section .form-group,
    #main_body .processing_data_section .form-group[style*="display: flex"],
    #main_body .processing_data_section .form-group.roll {
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 8px !important;
        width: 100% !important;
        margin-bottom: 12px !important;
    }

    #main_body .processing_data_section .form-group > div {
        width: 100% !important;
    }

    #main_body .processing_data_section .form-group h4,
    #main_body .processing_data_section h4[style*="220px"],
    #main_body .processing_data_section h4[style*="background-color"] {
        width: 100% !important;
        height: auto !important;
        min-height: 40px !important;
        margin: 0 !important;
        padding: 10px 12px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        border-radius: 10px !important;
        background: #eef2f6 !important;
        color: var(--rfq-ink) !important;
        display: flex !important;
        align-items: center !important;
    }

    #main_body .processing_data_section select.form-control,
    #main_body .processing_data_section .materialDropdown,
    #main_body .processing_data_section .board_id {
        width: 100% !important;
        margin: 0 !important;
        min-height: var(--rfq-touch) !important;
        font-size: 14px !important;
        border-radius: 10px !important;
    }

    #main_body .processing_data_section .form-group > div[style*="display: flex"] {
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
        width: 100% !important;
    }

    #main_body .processing_data_section .parentdivmain {
        width: 100% !important;
        margin: 0 !important;
        padding: 10px 12px !important;
        background: #fff !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: var(--rfq-radius) !important;
        text-align: left !important;
    }

    #main_body .processing_data_section .checkbox.parentdiv,
    #main_body .processing_data_section .checkbox {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 8px !important;
        width: 100% !important;
        margin: 0 0 8px !important;
        padding: 8px 0 !important;
        border-bottom: 1px solid #f1f5f9;
        min-height: var(--rfq-touch);
    }

    #main_body .processing_data_section .checkbox.parentdiv:last-child,
    #main_body .processing_data_section .checkbox:last-child {
        border-bottom: none !important;
        margin-bottom: 0 !important;
    }

    #main_body .processing_data_section .checkbox label {
        font-size: 13px !important;
        font-weight: 500 !important;
        margin: 0 !important;
        line-height: 1.35 !important;
        color: var(--rfq-ink) !important;
        display: flex !important;
        align-items: flex-start !important;
        gap: 8px !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
        word-break: break-word !important;
    }

    #main_body .processing_data_section .checkbox input[type="checkbox"],
    #main_body .processing_data_section .checkbox input[type="radio"] {
        width: 20px !important;
        height: 20px !important;
        min-width: 20px !important;
        margin: 1px 0 0 !important;
        flex-shrink: 0 !important;
    }

    #main_body .processing_data_section .checkbox select.form-control,
    #main_body .processing_data_section .checkbox .spout-mylor,
    #main_body .processing_data_section .checkbox .input_new {
        width: 100% !important;
        margin: 4px 0 0 !important;
        min-height: 40px !important;
        font-size: 13px !important;
    }

    #main_body .processing_data_section .showtick,
    #main_body .processing_data_section .showticklabel {
        margin-top: 0 !important;
        margin-left: 0 !important;
    }

    #main_body .processing_data_section .main_cat {
        text-align: center;
    }

    #main_body .processing_data_section .main_cat img.labelmaintype {
        width: 96px !important;
        height: 96px !important;
        object-fit: cover !important;
    }

    #main_body .processing_data_section .row[style*="justify-content: center"] {
        flex-wrap: wrap !important;
        justify-content: flex-start !important;
        gap: 10px !important;
    }

    /* ========== Project Detail (Select Service, Turnaround, etc.) ========== */
    #main_body .hide-on-collapse > .row {
        margin-left: 0 !important;
        margin-right: 0 !important;
    }

    #main_body .hide-on-collapse > .row > [class*="col-"] {
        padding-left: 12px !important;
        padding-right: 12px !important;
    }

    /* Stack Project Detail fields — NEVER touch pricing/SKU tier rows OR Service+Turnaround */
    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) {
        display: flex !important;
        flex-direction: column !important;
        gap: 10px !important;
        margin: 0 !important;
        width: 100% !important;
    }

    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) > [class*="col-md-"],
    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) > [class*="col-xs-"],
    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) > [class*="col-sm-"] {
        width: 100% !important;
        float: none !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin: 0 !important;
    }

    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) label {
        display: block !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        color: var(--rfq-muted) !important;
        margin-bottom: 4px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.02em !important;
    }

    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) .form-control,
    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) select,
    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) input {
        width: 100% !important;
        min-height: var(--rfq-touch) !important;
        font-size: 14px !important;
        border-radius: 10px !important;
        margin: 0 !important;
    }

    /* Kill Bootstrap float widths inside pricing — grid owns the layout */
    #main_body table.asad .row > [class*="col-"],
    #main_body .appendsku .row > [class*="col-"],
    #main_body .usa-pricing-row .row > [class*="col-"],
    #main_body .china-pricing-row .row > [class*="col-"] {
        float: none !important;
        position: relative !important;
        left: auto !important;
        right: auto !important;
    }

    /* ========== FORCE: Sku Name / Total Qty → then T1 | T2 | T3 ========== */
    #main_body table.asad .row,
    #main_body table.asad thead .row,
    #main_body table.asad tbody .row,
    #main_body table.asad .appendsku .row,
    #main_body .appendsku .row,
    #main_body .usa-pricing-row .row,
    #main_body .china-pricing-row .row,
    #main_body tr.suggested .row,
    #main_body tr.hide-on-collapse .row,
    #main_body .col-md-12 > table.asad .row,
    #main_body table.asad .col-md-12 > .row {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        grid-auto-rows: auto !important;
        gap: 6px !important;
        margin: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        padding: 10px !important;
        float: none !important;
        flex-direction: unset !important;
        flex-wrap: unset !important;
        align-items: stretch !important;
    }

    #main_body table.asad .row > [class*="col-md-6"],
    #main_body table.asad .row > [class*="col-sm-6"],
    #main_body table.asad .row > [class*="col-xs-6"],
    #main_body table.asad .row > .col-md-6,
    #main_body table.asad .row > .col-sm-6,
    #main_body table.asad .row > .col-xs-6,
    #main_body .appendsku .row > [class*="col-md-6"],
    #main_body .appendsku .row > [class*="col-sm-6"],
    #main_body .appendsku .row > [class*="col-xs-6"],
    #main_body table.asad .row > h3,
    #main_body table.asad .row > *:not([class*="col-md-2"]):not([class*="col-xs-2"]):not([class*="col-sm-2"]) {
        grid-column: 1 / -1 !important;
        width: 100% !important;
        max-width: 100% !important;
        float: none !important;
        clear: both !important;
        padding: 0 !important;
        margin: 0 0 4px !important;
    }

    #main_body table.asad .row > .col-md-2,
    #main_body table.asad .row > .col-sm-2,
    #main_body table.asad .row > .col-xs-2,
    #main_body table.asad .row > [class*="col-md-2"],
    #main_body table.asad .row > [class*="col-xs-2"],
    #main_body table.asad .row > [class*="col-sm-2"],
    #main_body .appendsku .row > .col-md-2,
    #main_body .appendsku .row > .col-xs-2,
    #main_body .usa-pricing-row .row > .col-md-2,
    #main_body .usa-pricing-row .row > .col-xs-2,
    #main_body .china-pricing-row .row > .col-md-2,
    #main_body .china-pricing-row .row > .col-xs-2,
    #main_body tr.suggested .row > .col-md-2,
    #main_body tr.suggested .row > .col-xs-2 {
        grid-column: auto !important;
        width: auto !important;
        max-width: none !important;
        min-width: 0 !important;
        float: none !important;
        clear: none !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        justify-content: flex-start !important;
        gap: 4px !important;
        background: linear-gradient(180deg, #f8fbfd 0%, #eef4f8 100%) !important;
        border: 1px solid #dbe5ee !important;
        border-radius: 10px !important;
        padding: 6px 5px 8px !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.8);
        position: relative !important;
        overflow: hidden !important;
        margin: 0 !important;
    }

    /* ========== Modals ========== */
    #quoteViewModal.quote-view-fullscreen,
    #quoteViewModal {
        z-index: 2000 !important;
        padding: 0 !important;
    }

    #quoteViewModal .modal-dialog {
        width: 100% !important;
        max-width: 100% !important;
        height: 100% !important;
        margin: 0 !important;
        position: fixed !important;
        inset: 0 !important;
        transform: none !important;
    }

    #quoteViewModal .modal-content {
        height: 100% !important;
        max-height: 100% !important;
        border-radius: 0 !important;
        border: none !important;
    }

    #quoteViewModalBody {
        overflow: auto;
        -webkit-overflow-scrolling: touch;
        flex: 1;
        background: #eef2f6;
        width: 100% !important;
    }

    .modal .modal-dialog {
        width: calc(100% - 24px) !important;
        max-width: 100% !important;
        margin: 12px auto !important;
    }

    .modal .modal-content {
        border-radius: 14px !important;
        overflow: hidden;
    }

    .modal .modal-header,
    .modal .modal-body,
    .modal .modal-footer {
        padding: 14px 16px !important;
    }

    .modal .modal-footer {
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
    }

    .modal .modal-footer .btn {
        width: 100% !important;
        margin: 0 !important;
        min-height: var(--rfq-touch) !important;
    }

    #iframeModal .modal-dialog,
    #projectMaterialsModal .modal-dialog,
    #dieline .modal-dialog {
        width: calc(100% - 16px) !important;
        max-width: 100% !important;
        margin: 8px auto !important;
        left: auto !important;
        top: auto !important;
        transform: none !important;
        position: relative !important;
        height: auto !important;
        min-width: 0 !important;
    }

    #iframeModal .modal-content {
        height: auto !important;
        max-height: 90vh !important;
    }

    #iframeModal .modal-body {
        height: 70vh !important;
        padding: 8px !important;
    }

    .custom-modal {
        width: calc(100% - 32px) !important;
        max-width: 420px !important;
        margin: 16px !important;
    }

    .custom-modal-footer {
        flex-direction: column !important;
    }

    .custom-modal-btn {
        width: 100% !important;
        min-height: var(--rfq-touch) !important;
    }

    /* ========== Special requirements / tags / reprint ========== */
    #main_body .special-requirement-wrap,
    #main_body [class*="tag-input"],
    #main_body .reprint-fields {
        width: 100% !important;
        padding: 0 4px !important;
        margin-bottom: 12px !important;
    }

    /* ========== Project card inner padding ========== */
    .table.fulltable > tbody > tr.count > td > *:not(.MuiBox-root) {
        padding-left: 10px;
        padding-right: 10px;
    }

    .table.fulltable > tbody > tr.count > td > .MuiBox-root + * {
        padding-top: 10px;
    }

    /* ========== Narrow phones (320–360) ========== */
    @media (max-width: 360px) {
        .page-content.edit-add,
        .container-main {
            padding-left: 8px !important;
            padding-right: 8px !important;
        }

        #main_body table.asad .row {
            gap: 4px !important;
            padding: 6px 8px !important;
        }

        #main_body table.asad input.form-control,
        #main_body .appendsku input.form-control {
            font-size: 11px !important;
            height: 32px !important;
            min-height: 32px !important;
            padding: 2px !important;
        }

        .mobile-calc-hero__title {
            font-size: 1rem;
        }

        #main_body table.asad thead .row label {
            font-size: 10px !important;
        }
    }

    /* ========== Larger phones / small tablets up to 768 ========== */
    @media (min-width: 414px) and (max-width: 768px) {
        .mobile-project-header__actions {
            grid-template-columns: 1fr 1fr !important;
        }

        .mobile-calc-hero__actions .btn {
            flex: 0 1 auto;
        }

        /* Project meta: 2-col compact grid on wider phones — skip Service+Turnaround */
        #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            flex-direction: unset !important;
            gap: 8px !important;
        }

        #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) > [class*="col-md-6"],
        #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) > [class*="col-xs-6"] {
            grid-column: 1 / -1 !important;
        }
    }

    /* =========================================================
       COMPACT SUMMARY PASS — tighten all 4 screenshot sections
       ========================================================= */

    /* --- 1) Pricing tiers (Printing Machine / Startup / Shipment) --- */
    #main_body table.asad .row,
    #main_body table.asad thead .row,
    #main_body table.asad tbody .row,
    #main_body .appendsku .row,
    #main_body .usa-pricing-row .row,
    #main_body .china-pricing-row .row,
    #main_body tr.suggested .row,
    #main_body .col-md-12 > table.asad .row {
        gap: 3px !important;
        padding: 2px 4px !important;
    }

    #main_body table.asad tr,
    #main_body table.asad tr.usa-pricing-row,
    #main_body table.asad tr.china-pricing-row,
    #main_body table.asad tr.suggested {
        border-bottom: 1px solid #f1f5f9 !important;
    }

    #main_body table.asad h3 {
        font-size: 11px !important;
        font-weight: 800 !important;
        padding: 0 0 3px !important;
        margin: 0 !important;
        min-height: 0 !important;
        line-height: 1.2 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
        color: #475569 !important;
    }

    /* Hide repeated T1/T2/T3 badges after the first pricing header band —
       keep badges only; headings stay small */
    #main_body table.asad tbody tr:not(:has(h3[data-tooltip-group="total-qty"])) .row > .col-md-2::before,
    #main_body table.asad tbody tr:not(:has(h3[data-tooltip-group="total-qty"])) .row > .col-xs-2::before {
        font-size: 8px !important;
        opacity: 0.75;
    }

    #main_body table.asad .row > .col-md-2,
    #main_body table.asad .row > .col-xs-2,
    #main_body table.asad .row > .col-sm-2,
    #main_body .appendsku .row > .col-md-2,
    #main_body .appendsku .row > .col-xs-2 {
        padding: 4px 4px 5px !important;
        gap: 2px !important;
        border-radius: 8px !important;
        box-shadow: none !important;
    }

    #main_body table.asad .row > .col-md-2::before,
    #main_body table.asad .row > .col-xs-2::before {
        font-size: 8px !important;
        margin-bottom: 0 !important;
    }

    #main_body table.asad input.form-control,
    #main_body table.asad select.form-control,
    #main_body .appendsku input.form-control,
    #main_body .usa-pricing-row input.form-control,
    #main_body .china-pricing-row input.form-control {
        height: 32px !important;
        min-height: 32px !important;
        max-height: 34px !important;
        font-size: 11px !important;
        padding: 2px 3px !important;
        border-radius: 6px !important;
    }

    #main_body table.asad thead .row {
        padding: 8px !important;
        gap: 4px !important;
        border-radius: 0 !important;
        box-shadow: none !important;
    }

    /* Soft Total Quantity band — keep heading small */
    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) {
        background: #f3f9fb !important;
    }

    #main_body table.asad h3[data-tooltip-group="total-qty"]::before {
        font-size: 11px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
    }

    /* --- Finishing / Color — label ON TOP, options below (fix broken side-by-side) --- */
    #main_body .processing_data_section .col-md-6,
    #main_body .processing_data_section .col-xs-6,
    #main_body .processing_data_section .col-sm-6,
    #main_body .col-md-6:has(.parentdivmain),
    #main_body .col-xs-6:has(.parentdivmain) {
        width: 100% !important;
        max-width: 100% !important;
        float: none !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin: 0 0 10px !important;
    }

    /* h4 + options wrapper — ALWAYS stack vertically */
    #main_body .processing_data_section .form-group > div[style*="display: flex"],
    #main_body .form-group > div[style*="display: flex"]:has(> h4):has(.parentdivmain),
    #main_body .form-group > div[style*="display: flex"]:has(> .parentdivmain) {
        display: flex !important;
        flex-direction: column !important;
        flex-wrap: nowrap !important;
        align-items: stretch !important;
        gap: 6px !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        background: transparent !important;
        border: none !important;
        grid-template-columns: none !important;
    }

    #main_body .processing_data_section .form-group h4,
    #main_body .processing_data_section h4[style*="220px"],
    #main_body .processing_data_section h4[style*="background-color"],
    #main_body .form-group > div[style*="display: flex"] > h4 {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        height: auto !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 8px 10px !important;
        font-size: 12px !important;
        font-weight: 800 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.02em !important;
        border-radius: 8px !important;
        background: #eef2f6 !important;
        color: #334155 !important;
        display: block !important;
        line-height: 1.3 !important;
        flex: none !important;
    }

    /* Options container — clean 2-column chip grid */
    #main_body .processing_data_section .parentdivmain,
    #main_body .form-group .parentdivmain,
    #main_body .row.parentdivmain {
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        gap: 6px !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        margin-left: 0 !important;
        padding: 8px !important;
        background: #fff !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: 10px !important;
        float: none !important;
        text-align: left !important;
    }

    /* Each option = one horizontal chip: [✓] Label */
    #main_body .processing_data_section .checkbox.parentdiv,
    #main_body .processing_data_section .checkbox,
    #main_body .parentdivmain > .checkbox,
    #main_body .parentdivmain > .checkbox.parentdiv {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        justify-content: flex-start !important;
        gap: 6px !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 8px 10px !important;
        min-height: 40px !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 8px !important;
        background: #f8fafc !important;
        box-sizing: border-box !important;
        overflow: hidden !important;
        float: none !important;
        position: relative !important;
    }

    /* Label contains input+text — keep on ONE line */
    #main_body .processing_data_section .checkbox > label,
    #main_body .parentdivmain .checkbox > label,
    #main_body .parentdivmain2 > label {
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: flex-start !important;
        gap: 8px !important;
        width: auto !important;
        max-width: 100% !important;
        min-width: 0 !important;
        flex: 1 1 auto !important;
        margin: 0 !important;
        padding: 0 !important;
        padding-left: 0 !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        line-height: 1.25 !important;
        color: var(--rfq-ink) !important;
        text-transform: none !important;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: anywhere !important;
        order: 0 !important;
        position: relative !important;
    }

    /* Kill Bootstrap absolute checkbox positioning */
    #main_body .processing_data_section .checkbox,
    #main_body .parentdivmain .checkbox {
        padding-left: 10px !important;
    }

    #main_body .processing_data_section .checkbox label::before,
    #main_body .processing_data_section .checkbox label::after,
    #main_body .parentdivmain .checkbox label::before,
    #main_body .parentdivmain .checkbox label::after {
        display: none !important;
        content: none !important;
    }

    /* Checkbox size — compact, never giant */
    #main_body .processing_data_section .checkbox input[type="checkbox"],
    #main_body .processing_data_section .checkbox input[type="radio"],
    #main_body .processing_data_section .checkbox input.radiocheckbox,
    #main_body .processing_data_section .checkbox input.all_finishing,
    #main_body .parentdivmain .checkbox input[type="checkbox"],
    #main_body .parentdivmain .checkbox input[type="radio"],
    #main_body .parentdivmain2 input[type="checkbox"],
    #main_body .parentdivmain2 input[type="radio"] {
        width: 18px !important;
        height: 18px !important;
        min-width: 18px !important;
        min-height: 18px !important;
        max-width: 18px !important;
        max-height: 18px !important;
        margin: 0 !important;
        padding: 0 !important;
        flex-shrink: 0 !important;
        order: 0 !important;
        position: static !important;
        float: none !important;
        display: inline-block !important;
        vertical-align: middle !important;
        accent-color: #1f6f8b;
    }

    /* Hang Hole children (EURO / ROUND) — only when visible */
    #main_body .processing_data_section .children.parentdivmain2[style*="display: flex"],
    #main_body .processing_data_section .children.parentdivmain2[style*="display:flex"],
    #main_body .parentdivmain .children.parentdivmain2[style*="display: flex"],
    #main_body .parentdivmain .children.parentdivmain2[style*="display:flex"],
    #main_body .checkbox .parentdivmain2[style*="display: flex"],
    #main_body .checkbox .parentdivmain2[style*="display:flex"] {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: stretch !important;
        gap: 6px !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 6px 0 0 !important;
        margin-left: 0 !important;
        padding: 0 !important;
        flex: 0 0 100% !important;
        order: 10 !important;
        background: transparent !important;
        border: none !important;
    }

    #main_body .processing_data_section .children.parentdivmain2[style*="display: none"],
    #main_body .processing_data_section .children.parentdivmain2[style*="display:none"],
    #main_body .checkbox .parentdivmain2[style*="display: none"],
    #main_body .checkbox .parentdivmain2[style*="display:none"] {
        display: none !important;
    }

    #main_body .parentdivmain2 > label {
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 6px !important;
        flex: 1 1 calc(50% - 6px) !important;
        min-width: 100px !important;
        padding: 6px 8px !important;
        background: #fff !important;
        border: 1px solid #dbe5ee !important;
        border-radius: 6px !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        margin: 0 !important;
    }

    /* Parent option that has children → full width so EURO/ROUND fit cleanly */
    #main_body .parentdivmain > .checkbox:has(.parentdivmain2),
    #main_body .parentdivmain > .checkbox:has(.children),
    #main_body .parentdivmain > .checkbox:has(select),
    #main_body .parentdivmain > .checkbox:has(.input_new),
    #main_body .parentdivmain > .checkbox:has(.spout-mylor),
    #main_body .processing_data_section .checkbox:has(.parentdivmain2),
    #main_body .processing_data_section .checkbox:has(select),
    #main_body .processing_data_section .checkbox:has(.input_new),
    #main_body .processing_data_section .checkbox:has(.spout-mylor) {
        grid-column: 1 / -1 !important;
    }

    #main_body .processing_data_section .checkbox select.form-control,
    #main_body .processing_data_section .checkbox .spout-mylor,
    #main_body .processing_data_section .checkbox .input_new,
    #main_body .parentdivmain .checkbox select.form-control,
    #main_body .parentdivmain .checkbox .spout-mylor,
    #main_body .parentdivmain .checkbox .input_new {
        width: 100% !important;
        max-width: 100% !important;
        min-height: 34px !important;
        font-size: 12px !important;
        margin: 4px 0 0 !important;
        margin-left: 0 !important;
        flex: 0 0 100% !important;
        order: 5 !important;
    }

    #main_body .processing_data_section .form-group {
        gap: 6px !important;
        margin-bottom: 8px !important;
    }

    #main_body .processing_data_section .showtick,
    #main_body .processing_data_section .showticklabel {
        margin-top: 0 !important;
        margin-left: 0 !important;
        display: none !important;
    }

    #main_body .processing_data_section .checkenable {
        font-size: 11px !important;
        width: 100% !important;
        order: 6 !important;
    }

    /* Checked chip highlight */
    #main_body .parentdivmain > .checkbox:has(input:checked),
    #main_body .processing_data_section .checkbox:has(> label > input:checked) {
        background: #e8f4f8 !important;
        border-color: #9fd0e0 !important;
    }

    /* Selected / Added finishes → green */
    #main_body .parentdivmain > .checkbox.finishing-chip-selected,
    #main_body .parentdivmain > .checkbox:has(> label.green-color),
    #main_body .parentdivmain > .checkbox:has(> label > input:checked):not(.finishing-chip-removed),
    #main_body .processing_data_section .checkbox.finishing-chip-selected,
    #main_body .processing_data_section .checkbox:has(> label.green-color),
    #main_body .processing_data_section .checkbox:has(> label > input:checked):not(.finishing-chip-removed) {
        background: #e8f8ef !important;
        border-color: #86efac !important;
        box-shadow: inset 0 0 0 1px rgba(22, 163, 74, 0.15) !important;
    }

    #main_body .parentdivmain > .checkbox.finishing-chip-selected > label,
    #main_body .parentdivmain > .checkbox:has(> label.green-color) > label,
    #main_body .parentdivmain > .checkbox:has(> label > input:checked):not(.finishing-chip-removed) > label,
    #main_body .processing_data_section .checkbox.finishing-chip-selected > label,
    #main_body .green-color {
        color: #15803d !important;
        font-weight: 700 !important;
    }

    /* Mobile finishing summary card (replaces material + finishing checkbox UI) */
    #main_body .mobile-finishing-summary {
        display: block !important;
        width: 100% !important;
        margin: 0 0 10px !important;
        padding: 10px 12px !important;
        background: linear-gradient(180deg, #ecfdf5 0%, #f0fdf4 100%) !important;
        border: 1px solid #86efac !important;
        border-radius: 10px !important;
        box-sizing: border-box !important;
    }

    #main_body .mobile-finishing-summary__meta,
    #main_body .mobile-finishing-summary__block {
        display: block !important;
        margin: 0 0 8px !important;
    }

    #main_body .mobile-finishing-summary__meta:last-child,
    #main_body .mobile-finishing-summary__block:last-child {
        margin-bottom: 0 !important;
    }

    #main_body .mobile-finishing-summary__label {
        display: block !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.04em !important;
        color: #166534 !important;
        margin: 0 0 3px !important;
    }

    #main_body .mobile-finishing-summary__text {
        display: block !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        line-height: 1.4 !important;
        color: #14532d !important;
        word-break: break-word !important;
    }

    #main_body .mobile-finishing-summary__added {
        display: none;
        margin-top: 8px !important;
        padding-top: 8px !important;
        border-top: 1px dashed #86efac !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        line-height: 1.35 !important;
        color: #15803d !important;
        word-break: break-word !important;
    }

    #main_body .mobile-finishing-summary__removed {
        display: none;
        margin-top: 8px !important;
        padding-top: 8px !important;
        border-top: 1px dashed #fca5a5 !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        line-height: 1.35 !important;
        color: #b91c1c !important;
        word-break: break-word !important;
    }

    #main_body .mobile-finishing-summary__prev-material,
    #main_body .mobile-finishing-summary__prev-thickness {
        display: none;
        margin-top: 4px !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        color: #b91c1c !important;
        word-break: break-word !important;
    }

    #main_body .mobile-finishing-summary__added.is-visible,
    #main_body .mobile-finishing-summary__removed.is-visible,
    #main_body .mobile-finishing-summary__prev-material.is-visible,
    #main_body .mobile-finishing-summary__prev-thickness.is-visible {
        display: block !important;
    }

    #main_body .mobile-finishing-summary.is-empty {
        background: #f8fafc !important;
        border-color: #e2e8f0 !important;
    }

    #main_body .mobile-finishing-summary.is-empty .mobile-finishing-summary__label {
        color: var(--rfq-muted) !important;
    }

    #main_body .mobile-finishing-summary.is-empty .mobile-finishing-summary__text {
        color: var(--rfq-muted) !important;
        font-weight: 600 !important;
        font-style: italic !important;
    }

    /* Server-rendered change-finish banner (mobile calc only) */
    html.mobile-price-calc #main_body .mobile-finish-changes,
    body.mobile-price-calc #main_body .mobile-finish-changes {
        display: block !important;
        width: 100% !important;
        margin: 0 0 8px !important;
        padding: 8px 10px !important;
        border-radius: 8px !important;
        border: 1px solid #fde68a !important;
        background: #fffbeb !important;
        box-sizing: border-box !important;
    }

    html.mobile-price-calc #main_body .mobile-finish-changes__row {
        display: block !important;
        margin: 0 0 6px !important;
        font-size: 12px !important;
        line-height: 1.35 !important;
        word-break: break-word !important;
    }

    html.mobile-price-calc #main_body .mobile-finish-changes__row:last-child {
        margin-bottom: 0 !important;
    }

    html.mobile-price-calc #main_body .mobile-finish-changes__row strong {
        display: inline-block !important;
        margin-right: 6px !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
        color: #92400e !important;
    }

    html.mobile-price-calc #main_body .mobile-finish-changes__added span,
    html.mobile-price-calc #main_body .mobile-finish-changes__new {
        color: #15803d !important;
        font-weight: 700 !important;
    }

    html.mobile-price-calc #main_body .mobile-finish-changes__removed span,
    html.mobile-price-calc #main_body .mobile-finish-changes__old {
        color: #b91c1c !important;
        font-weight: 700 !important;
    }

    html:not(.mobile-price-calc) #main_body .mobile-finish-changes,
    body:not(.mobile-price-calc) #main_body .mobile-finish-changes {
        display: none !important;
    }

    /* Hide material dropdown + finishing checkboxes + thickness controls (summary replaces them) */
    #main_body .processing_data_section .form-group:has(.materialDropdown),
    #main_body .processing_data_section .form-group:has(select[readonly]),
    #main_body .processing_data_section .col-md-12:has(.materialDropdown),
    #main_body .processing_data_section .col-md-12:has(select[readonly]),
    #main_body .processing_data_section .form-group:has(.parentdivmain),
    #main_body .processing_data_section .col-md-6:has(.parentdivmain),
    #main_body .processing_data_section .col-xs-6:has(.parentdivmain),
    #main_body .processing_data_section .col-sm-6:has(.parentdivmain),
    #main_body .processing_data_section .col-md-6:has(.micron_dropdown),
    #main_body .processing_data_section .col-xs-6:has(.micron_dropdown),
    #main_body .processing_data_section .col-sm-6:has(.micron_dropdown),
    #main_body .processing_data_section .finishing-removed-title {
        display: none !important;
    }

    /* Removed section title + chips */
    #main_body .finishing-removed-title {
        grid-column: 1 / -1 !important;
        width: 100% !important;
        margin: 8px 0 2px !important;
        padding: 6px 8px !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.04em !important;
        color: #b91c1c !important;
        background: #fef2f2 !important;
        border: 1px solid #fecaca !important;
        border-radius: 6px !important;
    }

    #main_body .parentdivmain > .checkbox.finishing-chip-removed,
    #main_body .processing_data_section .checkbox.finishing-chip-removed,
    #main_body .parentdivmain > .checkbox:has(> label.red-color) {
        background: #fff5f5 !important;
        border-color: #f5c2c2 !important;
        opacity: 0.95;
    }

    #main_body .parentdivmain > .checkbox.finishing-chip-removed > label,
    #main_body .red-color {
        color: #b91c1c !important;
        font-weight: 600 !important;
    }

    /* --- Pricing tiers — denser, less nested chrome --- */
    #main_body table.asad .row,
    #main_body table.asad thead .row,
    #main_body table.asad tbody .row,
    #main_body .appendsku .row,
    #main_body .col-md-12 > table.asad .row {
        gap: 3px !important;
        padding: 2px 4px !important;
    }

    #main_body table.asad tr {
        border-bottom: 1px solid #f1f5f9 !important;
    }

    #main_body table.asad h3 {
        font-size: 10px !important;
        padding: 0 0 2px !important;
        margin: 0 !important;
        letter-spacing: 0.04em !important;
    }

    #main_body table.asad h3[data-tooltip-group="total-qty"]::before {
        font-size: 10px !important;
    }

    /* Flatten tier cells — less box-in-box */
    #main_body table.asad .row > .col-md-2,
    #main_body table.asad .row > .col-xs-2,
    #main_body table.asad .row > .col-sm-2,
    #main_body .appendsku .row > .col-md-2,
    #main_body .appendsku .row > .col-xs-2 {
        padding: 2px !important;
        gap: 1px !important;
        border-radius: 6px !important;
        background: #f8fafc !important;
        border: 1px solid #e8eef3 !important;
        box-shadow: none !important;
    }

    #main_body table.asad .row > .col-md-2::before,
    #main_body table.asad .row > .col-xs-2::before {
        font-size: 8px !important;
        margin: 0 !important;
        line-height: 1 !important;
        padding: 1px 0 !important;
    }

    #main_body table.asad input.form-control,
    #main_body table.asad select.form-control,
    #main_body .appendsku input.form-control {
        height: 30px !important;
        min-height: 30px !important;
        max-height: 30px !important;
        font-size: 11px !important;
        padding: 2px !important;
        border-radius: 5px !important;
    }

    /* --- Logs compact (avatar cut-off + empty TO) --- */
    .logs-mobile-wrap tbody tr {
        padding: 6px 8px !important;
        gap: 4px 8px !important;
        margin-bottom: 4px !important;
        min-height: 0 !important;
    }

    .logs-mobile-wrap tbody td:nth-child(1) {
        overflow: visible !important;
        width: 32px !important;
        max-width: 32px !important;
    }

    .logs-mobile-wrap tbody td:nth-child(1) * {
        max-width: 32px !important;
    }

    .logs-mobile-wrap tbody td:nth-child(2):empty,
    .logs-mobile-wrap tbody td:nth-child(2):blank {
        display: none !important;
    }

    /* Hide TO row when value is empty/whitespace */
    .logs-mobile-wrap tbody td:nth-child(2) {
        font-size: 11px !important;
    }

    /* --- 2) Project detail fields (shipment / turnaround / name / sku / area) --- */
    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) {
        gap: 8px !important;
        padding: 10px !important;
        background: #fff !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: 12px !important;
        margin: 0 0 10px !important;
        box-shadow: 0 2px 8px rgba(26, 35, 50, 0.04) !important;
    }

    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) > [class*="col-"] {
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin: 0 !important;
    }

    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) label {
        font-size: 10px !important;
        margin-bottom: 3px !important;
        letter-spacing: 0.03em !important;
    }

    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) .form-control,
    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) select,
    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) input {
        min-height: 40px !important;
        font-size: 13px !important;
        padding: 8px 10px !important;
    }

    /* Project Name full width; Sku / Area / CAD (or LayFlat) on one row */
    #main_body .col-md-12 > .row:has(> .col-md-6):has(> .col-md-2):has(> .project_name),
    #main_body .col-md-12 > .row:has(input.project_name) {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        gap: 8px !important;
        padding: 10px !important;
        background: #fff !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: 12px !important;
        margin: 0 0 10px !important;
        flex-direction: unset !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) > .col-md-6,
    #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-md-6"] {
        grid-column: 1 / -1 !important;
        width: 100% !important;
        float: none !important;
        padding: 0 !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) > .col-md-2,
    #main_body .col-md-12 > .row:has(input.project_name) > .col-xs-2,
    #main_body .col-md-12 > .row:has(input.project_name) > .col-md-1,
    #main_body .col-md-12 > .row:has(input.project_name) > .col-xs-1,
    #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-md-2"],
    #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-xs-2"],
    #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-md-1"] {
        width: auto !important;
        max-width: none !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
        grid-column: auto !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) label {
        display: block !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        color: var(--rfq-muted) !important;
        text-transform: uppercase !important;
        margin-bottom: 3px !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) .form-control,
    #main_body .col-md-12 > .row:has(input.project_name) input {
        width: 100% !important;
        min-height: 38px !important;
        height: 38px !important;
        font-size: 13px !important;
        padding: 6px 8px !important;
        border-radius: 8px !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) label br {
        display: none !important;
    }

    /* Shipping service select — full width, compact */
    #main_body select.shipping_service_select,
    #main_body select.shipping_charges_select,
    #main_body .shipping_service_select,
    #main_body select[class*="shipping"] {
        width: 100% !important;
        min-height: 40px !important;
        font-size: 13px !important;
        border-radius: 10px !important;
        margin-bottom: 0 !important;
    }

    /* Select Service + Turnaround on one flex line (mobile) */
    #main_body .col-md-12 > .row:has(select.shipping_service_select) {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: flex-start !important;
        gap: 8px !important;
        padding: 10px !important;
        background: #fff !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: 12px !important;
        margin: 0 0 10px !important;
        box-shadow: 0 2px 8px rgba(26, 35, 50, 0.04) !important;
    }

    #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-md-3"],
    #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-xs-4"],
    #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-md-6"],
    #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-xs-6"] {
        flex: 1 1 0 !important;
        width: auto !important;
        max-width: none !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
        min-width: 0 !important;
    }

    #main_body .col-md-12 > .row:has(select.shipping_service_select) label {
        display: block !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        color: var(--rfq-muted) !important;
        text-transform: uppercase !important;
        margin-bottom: 3px !important;
        letter-spacing: 0.03em !important;
    }

    #main_body .col-md-12 > .row:has(select.shipping_service_select) .form-control,
    #main_body .col-md-12 > .row:has(select.shipping_service_select) select {
        width: 100% !important;
        min-height: 40px !important;
        font-size: 12px !important;
        padding: 6px 8px !important;
        border-radius: 10px !important;
    }

    /* Hide Snap area / Short Flap area on mobile — exact classes only */
    #main_body .col-md-12 > .row:has(select.shipping_service_select) > .col-md-2.col-xs-2,
    #main_body .col-md-12 > .row:has(select.shipping_service_select) > .col-md-2.col-sm-2,
    #main_body .col-md-12 > .row:has(select.shipping_service_select) > div.col-md-2 {
        display: none !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) > .col-md-2,
    #main_body .col-md-12 > .row:has(input.project_name) > .col-xs-2,
    #main_body .col-md-12 > .row:has(input.project_name) > .col-md-1,
    #main_body .col-md-12 > .row:has(input.project_name) > .col-xs-1,
    #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-md-2"],
    #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-xs-2"],
    #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-md-1"],
    #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-xs-1"] {
        min-width: 0 !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) .btn,
    #main_body .col-md-12 > .row:has(input.project_name) a.btn {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 100% !important;
        min-height: 38px !important;
        height: 38px !important;
        padding: 4px 6px !important;
        font-size: 11px !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
        border-radius: 8px !important;
        margin: 0 !important;
    }

    /* --- 3) Category + Project + Dimensions — one tight card --- */
    #main_body .main_boxes.hide-on-collapse,
    #main_body .main2.hide-on-collapse {
        gap: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: 12px 12px 0 0 !important;
        border-bottom: none !important;
        overflow: hidden !important;
        background: #fff !important;
    }

    #main_body .main_boxes .sub_selected > div > .opacity > div,
    #main_body .main2 .sub_selected > div > .opacity > div,
    #main_body .sub_main_boxes2 .sub_selected > div > .opacity > div {
        gap: 8px !important;
        padding: 8px 10px !important;
        background: transparent !important;
        border: none !important;
        border-radius: 0 !important;
        border-bottom: 1px solid #eef2f6 !important;
    }

    #main_body .main_boxes img.gotomain,
    #main_body .main2 img.gotomain,
    #main_body .sub_main_boxes2 img.gotomain {
        width: 52px !important;
        height: 40px !important;
        border-radius: 6px !important;
    }

    #main_body .main_boxes .headings p,
    #main_body .main2 .headings p,
    #main_body .sub_main_boxes2 .headings p {
        margin: 0 !important;
        font-size: 9px !important;
        line-height: 1.15 !important;
    }

    #main_body .main_boxes .headings span,
    #main_body .main2 .headings span,
    #main_body .sub_main_boxes2 .headings span,
    #main_body .product-name {
        font-size: 13px !important;
        line-height: 1.2 !important;
    }

    #main_body .sub_main_boxes2.newOp,
    #main_body .main_boxes .row {
        display: flex !important;
        flex-direction: column !important;
        margin: 0 0 10px !important;
        padding: 0 !important;
        gap: 0 !important;
        border: 1px solid var(--rfq-line) !important;
        border-radius: 0 0 12px 12px !important;
        border-top: none !important;
        overflow: hidden !important;
        background: #fff !important;
        box-shadow: 0 2px 8px rgba(26, 35, 50, 0.05) !important;
        align-items: stretch !important;
        justify-content: flex-start !important;
    }

    #main_body .dimension_append {
        gap: 4px !important;
        margin: 0 !important;
        margin-left: 0 !important;
        margin-top: 0 !important;
        padding: 8px 10px !important;
        background: #f8fafc !important;
        flex-direction: column !important;
        flex-wrap: nowrap !important;
    }

    #main_body .dimension_append > div {
        gap: 4px !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        width: 100% !important;
    }

    #main_body .dimension_append .MuiBox-root.css-2ghe9d,
    #main_body .dimension_append .css-2ghe9d {
        flex: 1 1 0 !important;
        width: auto !important;
        min-width: 0 !important;
        padding: 3px 7px !important;
        font-size: 10px !important;
        border-radius: 5px !important;
        background: #fff !important;
        line-height: 1.2 !important;
        margin: 0 !important;
    }

    /* Kill huge negative/positive inline margins on dims */
    #main_body .dimension_append[style],
    #main_body .dimension_append {
        margin-top: 0 !important;
        margin-left: 0 !important;
    }

    /* --- 4) Logs Detail — single compact card list --- */
    .logs-mobile-wrap {
        margin-bottom: 10px !important;
        overflow: hidden !important;
    }

    .logs-mobile-wrap > h2,
    .logs-mobile-toggle {
        padding: 10px 12px !important;
        font-size: 13px !important;
    }

    .logs-mobile-wrap tbody {
        padding: 8px !important;
        display: block !important;
    }

    .logs-mobile-wrap tbody tr {
        display: grid !important;
        grid-template-columns: 36px 1fr !important;
        grid-template-areas:
            "avatar meta" !important;
        gap: 6px 8px !important;
        margin: 0 0 6px !important;
        padding: 8px !important;
        border-radius: 10px !important;
        background: #f8fafc !important;
        border: 1px solid #e8eef3 !important;
        align-items: start !important;
    }

    .logs-mobile-wrap tbody tr:last-child {
        margin-bottom: 0 !important;
    }

    .logs-mobile-wrap tbody td {
        font-size: 12px !important;
        line-height: 1.3 !important;
        padding: 0 !important;
        border: none !important;
        background: transparent !important;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: anywhere !important;
    }

    .logs-mobile-wrap tbody td:nth-child(1) {
        grid-area: avatar !important;
        grid-row: 1 / 2 !important;
        width: 36px !important;
        max-width: 36px !important;
        overflow: hidden !important;
        text-align: center !important;
    }

    /* Hide broken multi-line name under avatar — keep only icon circle */
    .logs-mobile-wrap tbody td:nth-child(1) * {
        max-width: 36px !important;
        font-size: 10px !important;
        line-height: 1.1 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    .logs-mobile-wrap tbody td:nth-child(1) br {
        display: none !important;
    }

    .logs-mobile-wrap tbody td:nth-child(2),
    .logs-mobile-wrap tbody td:nth-child(3),
    .logs-mobile-wrap tbody td:nth-child(4) {
        grid-column: 2 !important;
        grid-area: unset !important;
    }

    .logs-mobile-wrap tbody td:nth-child(2) {
        grid-row: 1 !important;
    }

    .logs-mobile-wrap tbody td:nth-child(3) {
        grid-row: 2 !important;
    }

    .logs-mobile-wrap tbody td:nth-child(4) {
        grid-row: 3 !important;
        font-weight: 700 !important;
        color: var(--rfq-accent) !important;
        font-size: 11px !important;
    }

    /* Avatar spans all meta rows */
    .logs-mobile-wrap tbody tr {
        grid-template-rows: auto auto auto !important;
    }

    .logs-mobile-wrap tbody td:nth-child(1) {
        grid-row: 1 / 4 !important;
        align-self: center !important;
    }

    .logs-mobile-wrap tbody td:nth-child(2)::before,
    .logs-mobile-wrap tbody td:nth-child(3)::before,
    .logs-mobile-wrap tbody td:nth-child(4)::before {
        font-size: 9px !important;
        margin-right: 4px;
    }

    /* Reduce project card inner padding waste */
    .table.fulltable > tbody > tr.count > td > *:not(.MuiBox-root) {
        padding-left: 6px;
        padding-right: 6px;
    }

    .table.fulltable > tbody > tr.count > td > .MuiBox-root + * {
        padding-top: 4px;
    }

    .mobile-project-header,
    .MuiBox-root.css-1opm0co {
        padding: 8px 10px !important;
        padding-right: 34px !important;
    }

    .mobile-project-header__main {
        gap: 6px !important;
    }

    /* =========================================================
       FULL-SCREEN DENSITY PASS — margin / padding / font
       Use full viewport, tighter rhythm, readable type
       ========================================================= */
    html, body, body.voyager, body.mobile-price-calc {
        font-size: 13px !important;
        line-height: 1.35 !important;
    }

    .page-content.edit-add,
    .container-main {
        padding: 6px 8px 16px !important;
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
    }

    .mobile-calc-hero {
        padding: 10px 12px !important;
        margin-bottom: 8px !important;
        border-radius: 12px !important;
    }

    .mobile-calc-hero__title {
        font-size: 15px !important;
        line-height: 1.25 !important;
    }

    .mobile-calc-hero__ref {
        font-size: 11px !important;
    }

    .mobile-calc-hero__actions {
        gap: 6px !important;
        margin-top: 6px !important;
    }

    .mobile-calc-hero__actions .btn {
        min-height: 36px !important;
        padding: 6px 10px !important;
        font-size: 11px !important;
    }

    .mobile-calc-back {
        padding: 6px 10px !important;
        font-size: 11px !important;
        min-height: 32px !important;
    }

    .mobile-calc-card,
    .table.fulltable > tbody > tr.count > td,
    .company-detail-wrap,
    .logs-mobile-wrap {
        margin-bottom: 8px !important;
        border-radius: 10px !important;
    }

    .table.fulltable > tbody > tr.count {
        margin-bottom: 8px !important;
    }

    .mobile-project-header__title,
    .MuiBox-root.css-70qvj9 h5 {
        font-size: 15px !important;
    }

    .mobile-project-header__actions .btn,
    .mobile-project-header__actions a.btn,
    .mobile-project-header__actions button.btn {
        min-height: 38px !important;
        padding: 8px 10px !important;
        font-size: 12px !important;
    }

    /* Global form controls — denser but still tappable */
    #main_body label {
        font-size: 11px !important;
        margin-bottom: 3px !important;
        line-height: 1.2 !important;
    }

    #main_body input.form-control,
    #main_body select.form-control,
    #main_body textarea.form-control,
    #main_body .select2-container .select2-selection--single {
        min-height: 38px !important;
        height: 38px !important;
        font-size: 13px !important;
        padding: 6px 8px !important;
        border-radius: 8px !important;
    }

    /* Keep Change Status / Link Quote selects compact (override global 38px) */
    #main_body .mobile-calc-card .row.company-detail-actions select.form-control,
    #main_body .mobile-calc-card .row.company-detail-actions select.changestatus,
    #main_body .mobile-calc-card .row.company-detail-actions select.linked-supervisor-quote-select,
    #main_body .mobile-calc-card .row.company-detail-actions .select2-container .select2-selection--single {
        height: 30px !important;
        min-height: 30px !important;
        max-height: 30px !important;
        font-size: 11px !important;
        padding: 2px 6px !important;
        border-radius: 6px !important;
    }

    #main_body textarea.form-control {
        height: auto !important;
        min-height: 72px !important;
    }

    #main_body .btn {
        min-height: 38px !important;
        padding: 8px 12px !important;
        font-size: 12px !important;
    }

    #main_body h3:not(table.asad h3) {
        font-size: 12px !important;
        padding: 7px 10px !important;
        margin: 0 0 6px !important;
        border-radius: 8px !important;
        line-height: 1.25 !important;
    }

    #main_body table.asad {
        margin-bottom: 4px !important;
        border-radius: 10px !important;
    }

    /* Pricing tiers — ultra-tight vertical + horizontal spacing */
    #main_body table.asad .row,
    #main_body table.asad thead .row,
    #main_body table.asad tbody .row,
    #main_body .appendsku .row,
    #main_body .usa-pricing-row .row,
    #main_body .china-pricing-row .row,
    #main_body tr.suggested .row,
    #main_body tr.hide-on-collapse .row,
    #main_body .col-md-12 > table.asad .row {
        gap: 3px !important;
        padding: 2px 4px !important;
        margin: 0 !important;
    }

    #main_body table.asad h3,
    #main_body .usa-pricing-row h3,
    #main_body .china-pricing-row h3,
    #main_body tr.suggested h3,
    #main_body tr.hide-on-collapse h3 {
        font-size: 10px !important;
        padding: 0 !important;
        margin: 0 !important;
        min-height: 0 !important;
        line-height: 1.15 !important;
    }

    #main_body table.asad h3[data-tooltip-group="total-qty"],
    #main_body table.asad h3.mobile-tooltip-trigger[data-tooltip-group="total-qty"] {
        padding: 0 !important;
        margin: 0 !important;
    }

    #main_body table.asad h3[data-tooltip-group="total-qty"]::before {
        font-size: 10px !important;
        line-height: 1.15 !important;
    }

    #main_body table.asad .row > [class*="col-md-6"],
    #main_body table.asad .row > [class*="col-xs-6"],
    #main_body table.asad .row > [class*="col-sm-6"],
    #main_body table.asad .row > *:not([class*="col-md-2"]):not([class*="col-xs-2"]):not([class*="col-sm-2"]) {
        margin: 0 !important;
        padding: 0 !important;
    }

    #main_body table.asad input.form-control,
    #main_body table.asad select.form-control,
    #main_body .appendsku input.form-control,
    #main_body .usa-pricing-row input.form-control,
    #main_body .china-pricing-row input.form-control {
        height: 28px !important;
        min-height: 28px !important;
        max-height: 28px !important;
        font-size: 11px !important;
        padding: 1px 2px !important;
        margin: 0 !important;
    }

    #main_body table.asad .row > .col-md-2,
    #main_body table.asad .row > .col-xs-2,
    #main_body table.asad .row > .col-sm-2,
    #main_body .appendsku .row > .col-md-2,
    #main_body .appendsku .row > .col-xs-2,
    #main_body .usa-pricing-row .row > .col-md-2,
    #main_body .usa-pricing-row .row > .col-xs-2,
    #main_body .china-pricing-row .row > .col-md-2,
    #main_body .china-pricing-row .row > .col-xs-2 {
        padding: 1px 2px !important;
        gap: 0 !important;
        margin: 0 !important;
        border-radius: 5px !important;
    }

    #main_body table.asad .row > .col-md-2::before,
    #main_body table.asad .row > .col-xs-2::before {
        font-size: 8px !important;
        margin: 0 !important;
        padding: 0 !important;
        line-height: 1 !important;
    }

    #main_body table.asad tr,
    #main_body table.asad tr.usa-pricing-row,
    #main_body table.asad tr.china-pricing-row,
    #main_body table.asad tr.suggested,
    #main_body table.asad tr.hide-on-collapse {
        margin: 0 !important;
        padding: 0 !important;
    }

    #main_body table.asad hr,
    #main_body hr {
        margin: 2px 0 !important;
    }

    #main_body .mobile-calc-card {
        padding: 8px !important;
    }

    #main_body .mobile-calc-card .row {
        gap: 8px !important;
    }

    /* Category / project denser */
    #main_body .main_boxes .sub_selected > div > .opacity > div,
    #main_body .main2 .sub_selected > div > .opacity > div,
    #main_body .sub_main_boxes2 .sub_selected > div > .opacity > div {
        padding: 6px 8px !important;
        gap: 8px !important;
    }

    #main_body .main_boxes img.gotomain,
    #main_body .main2 img.gotomain,
    #main_body .sub_main_boxes2 img.gotomain {
        width: 48px !important;
        height: 36px !important;
    }

    #main_body .main_boxes .headings span,
    #main_body .main2 .headings span,
    #main_body .sub_main_boxes2 .headings span,
    #main_body .product-name {
        font-size: 12px !important;
    }

    #main_body .dimension_append {
        padding: 6px 8px !important;
        gap: 3px !important;
        flex-direction: column !important;
    }

    #main_body .dimension_append > div {
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        gap: 4px !important;
        width: 100% !important;
    }

    #main_body .dimension_append .MuiBox-root.css-2ghe9d,
    #main_body .dimension_append .css-2ghe9d {
        flex: 1 1 0 !important;
        width: auto !important;
        min-width: 0 !important;
        padding: 2px 6px !important;
        font-size: 10px !important;
        margin: 0 !important;
    }

    /* Finishing denser */
    #main_body .processing_data_section .form-group {
        margin-bottom: 6px !important;
        gap: 4px !important;
    }

    #main_body .processing_data_section .form-group h4,
    #main_body .form-group > div[style*="display: flex"] > h4 {
        padding: 6px 8px !important;
        font-size: 11px !important;
        border-radius: 6px !important;
    }

    #main_body .processing_data_section .parentdivmain,
    #main_body .row.parentdivmain {
        gap: 5px !important;
        padding: 6px !important;
        border-radius: 8px !important;
    }

    #main_body .parentdivmain > .checkbox,
    #main_body .processing_data_section .checkbox.parentdiv {
        padding: 6px 8px !important;
        min-height: 36px !important;
        border-radius: 6px !important;
    }

    #main_body .processing_data_section .checkbox > label,
    #main_body .parentdivmain .checkbox > label {
        font-size: 11px !important;
        gap: 6px !important;
    }

    #main_body .processing_data_section .checkbox input[type="checkbox"],
    #main_body .parentdivmain .checkbox input[type="checkbox"],
    #main_body .parentdivmain2 input[type="checkbox"] {
        width: 16px !important;
        height: 16px !important;
        min-width: 16px !important;
        min-height: 16px !important;
        max-width: 16px !important;
        max-height: 16px !important;
    }

    /* Project meta fields denser */
    #main_body .col-md-12 > .row:has(input.project_name),
    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) {
        gap: 6px !important;
        padding: 8px !important;
        margin-bottom: 8px !important;
        border-radius: 10px !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) label,
    #main_body .col-md-12 > .row:not(.usa-pricing-row):not(.china-pricing-row):not(:has(> .col-md-2)):not(:has(> .col-xs-2)):not(:has(select.shipping_service_select)):not(.mobile-service-turnaround-row) label {
        font-size: 10px !important;
        margin-bottom: 2px !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) .form-control,
    #main_body .col-md-12 > .row:has(input.project_name) input {
        min-height: 36px !important;
        height: 36px !important;
        font-size: 12px !important;
        padding: 5px 8px !important;
    }

    /* Logs denser */
    .logs-mobile-wrap {
        margin-bottom: 8px !important;
    }

    .logs-mobile-wrap > h2,
    .logs-mobile-toggle {
        padding: 8px 10px !important;
        font-size: 12px !important;
    }

    .logs-mobile-wrap tbody {
        padding: 6px !important;
    }

    .logs-mobile-wrap tbody tr {
        padding: 6px !important;
        margin-bottom: 4px !important;
        gap: 4px 6px !important;
        border-radius: 8px !important;
    }

    .logs-mobile-wrap tbody td {
        font-size: 11px !important;
    }

    /* Submit actions denser — still in document flow */
    .mobile-pricing-sticky-actions {
        position: relative !important;
        bottom: auto !important;
        left: auto !important;
        right: auto !important;
        padding: 10px !important;
        margin: 10px 0 16px !important;
    }

    .mobile-pricing-sticky-actions .btn {
        min-height: 40px !important;
        font-size: 13px !important;
        margin: 0 !important;
    }

    .mobile-pricing-sticky-actions #pricing-submit-area,
    .mobile-pricing-sticky-actions .row {
        gap: 6px !important;
    }

    .mobile-pricing-sticky-actions #pricing-submit-area {
        flex-direction: row !important;
        flex-wrap: nowrap !important;
    }

    .mobile-pricing-sticky-actions #pricing-submit-area > .btn,
    .mobile-pricing-sticky-actions #pricing-submit-area > button {
        flex: 1 1 0 !important;
        width: auto !important;
        min-width: 0 !important;
        font-size: 12px !important;
    }

    /* Kill leftover large Bootstrap gaps */
    #main_body .row {
        margin-left: 0 !important;
        margin-right: 0 !important;
    }

    #main_body [class*="col-md-"],
    #main_body [class*="col-xs-"],
    #main_body [class*="col-sm-"] {
        margin-bottom: 0 !important;
    }

    #main_body hr {
        margin: 2px 0 !important;
    }

    #main_body .alert-container {
        margin: 0 0 8px !important;
    }

    #main_body .alert-container .alert {
        padding: 8px 10px !important;
    }

    #main_body .alert-container .alert h4 {
        font-size: 12px !important;
    }

    @media (max-width: 360px) {
        .page-content.edit-add,
        .container-main {
            padding-left: 6px !important;
            padding-right: 6px !important;
        }

        #main_body table.asad .row {
            gap: 2px !important;
            padding: 3px 4px !important;
        }

        #main_body .processing_data_section .parentdivmain,
        #main_body .row.parentdivmain {
            grid-template-columns: 1fr !important;
        }
    }

    /* =========================================================
       LOGS AVATAR FIX + BUTTON SIZE FIX
       ========================================================= */

    /* Logs row: avatar column + meta */
    .logs-mobile-wrap tbody tr {
        display: grid !important;
        grid-template-columns: 42px 1fr !important;
        grid-template-rows: auto auto auto !important;
        gap: 2px 10px !important;
        align-items: center !important;
        padding: 8px 10px !important;
        margin: 0 0 6px !important;
    }

    .logs-mobile-wrap tbody td:nth-child(1) {
        grid-column: 1 !important;
        grid-row: 1 / 4 !important;
        width: 42px !important;
        max-width: 42px !important;
        min-width: 42px !important;
        overflow: visible !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 !important;
        align-self: center !important;
    }

    /* Reset bad "all children max-width" rules */
    .logs-mobile-wrap tbody td:nth-child(1) *,
    .logs-mobile-wrap tbody td:nth-child(1) span,
    .logs-mobile-wrap tbody td img,
    .logs-mobile-wrap tbody td .user-avatar,
    .logs-mobile-wrap tbody td [class*="avatar"] {
        max-width: none !important;
        width: auto !important;
        white-space: normal !important;
        overflow: visible !important;
        text-overflow: unset !important;
        font-size: inherit !important;
    }

    /* Outer flex wrapper from getUserProfileIcon */
    .logs-mobile-wrap tbody td:nth-child(1) > div {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 0 !important;
        width: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .logs-mobile-wrap .user-profile {
        display: inline-flex !important;
        margin: 0 !important;
        padding: 0 !important;
        line-height: 0 !important;
    }

    /* Proper circular avatar */
    .logs-mobile-wrap .profile-name-icon {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        min-height: 36px !important;
        max-width: 36px !important;
        max-height: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
        border-radius: 50% !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        line-height: 36px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        color: #fff !important;
        overflow: hidden !important;
        flex-shrink: 0 !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.15);
    }

    /* Hide long name under avatar (use title tooltip instead) */
    .logs-mobile-wrap .agent-name {
        display: none !important;
    }

    /* Hide WhatsApp action buttons that appear on avatar click — too large on mobile logs */
    .logs-mobile-wrap .user-profile-actions,
    .logs-mobile-wrap .user-profile-chat-btn,
    .logs-mobile-wrap .user-profile-call-btn {
        display: none !important;
    }

    .logs-mobile-wrap tbody td:nth-child(2),
    .logs-mobile-wrap tbody td:nth-child(3),
    .logs-mobile-wrap tbody td:nth-child(4) {
        grid-column: 2 !important;
        width: auto !important;
        max-width: 100% !important;
        font-size: 12px !important;
        line-height: 1.35 !important;
    }

    .logs-mobile-wrap tbody td:nth-child(2) { grid-row: 1 !important; }
    .logs-mobile-wrap tbody td:nth-child(3) { grid-row: 2 !important; }
    .logs-mobile-wrap tbody td:nth-child(4) {
        grid-row: 3 !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        color: var(--rfq-accent) !important;
    }

    /* ---- Buttons: stop oversized look ---- */
    #main_body .btn,
    .mobile-calc-hero__actions .btn,
    .mobile-project-header__actions .btn,
    .mobile-project-header__actions a.btn,
    .mobile-project-header__actions button.btn {
        min-height: 34px !important;
        height: auto !important;
        padding: 6px 10px !important;
        font-size: 12px !important;
        line-height: 1.2 !important;
        border-radius: 8px !important;
    }

    #main_body .btn-sm,
    #main_body .btn.btn-sm,
    #main_body a.btn-sm,
    #main_body table.asad .btn-sm,
    #main_body table.asad a.btn {
        min-height: 26px !important;
        height: auto !important;
        padding: 2px 6px !important;
        font-size: 10px !important;
        line-height: 1.2 !important;
    }

    .mobile-pricing-sticky-actions .btn {
        min-height: 40px !important;
        font-size: 13px !important;
        padding: 8px 12px !important;
    }

    /* Profile popup action buttons anywhere on mobile calc */
    body.mobile-price-calc .user-profile-actions .btn,
    body.mobile-price-calc .user-profile-chat-btn,
    body.mobile-price-calc .user-profile-call-btn,
    #main_body .user-profile-actions .btn,
    #main_body .user-profile-chat-btn,
    #main_body .user-profile-call-btn {
        min-height: 28px !important;
        height: 28px !important;
        width: 28px !important;
        padding: 0 !important;
        font-size: 12px !important;
        border-radius: 50% !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    body.mobile-price-calc .profile-name-icon {
        width: 36px !important;
        height: 36px !important;
        margin: 0 !important;
        font-size: 12px !important;
    }

    /* =========================================================
       ULTRA-COMPRESS — pricing tiers + material/special blocks
       ========================================================= */

    /* Pricing: tighter rows / cells / inputs */
    #main_body table.asad {
        margin-bottom: 8px !important;
        border-radius: 10px !important;
    }

    #main_body table.asad .row,
    #main_body table.asad thead .row,
    #main_body table.asad tbody .row,
    #main_body .appendsku .row,
    #main_body tr.suggested .row,
    #main_body tr.ai-suggestion-row .row {
        gap: 3px !important;
        padding: 3px 5px !important;
    }

    #main_body table.asad h3,
    #main_body tr.suggested h3,
    #main_body tr.ai-suggestion-row h3 {
        font-size: 9px !important;
        line-height: 1.15 !important;
        padding: 0 !important;
        margin: 0 0 1px !important;
        letter-spacing: 0.02em !important;
    }

    #main_body table.asad .row > .col-md-2,
    #main_body table.asad .row > .col-xs-2,
    #main_body table.asad .row > .col-sm-2,
    #main_body .appendsku .row > .col-md-2,
    #main_body .appendsku .row > .col-xs-2,
    #main_body tr.suggested .row > .col-md-2,
    #main_body tr.ai-suggestion-row .row > .col-md-2 {
        padding: 1px 2px 2px !important;
        gap: 0 !important;
        border-radius: 5px !important;
        min-height: 0 !important;
    }

    #main_body table.asad .row > .col-md-2::before,
    #main_body table.asad .row > .col-xs-2::before {
        font-size: 7px !important;
        letter-spacing: 0.04em !important;
        padding: 0 !important;
        margin: 0 !important;
        line-height: 1 !important;
    }

    #main_body table.asad input.form-control,
    #main_body table.asad select.form-control,
    #main_body .appendsku input.form-control,
    #main_body tr.suggested input.form-control {
        height: 26px !important;
        min-height: 26px !important;
        max-height: 26px !important;
        font-size: 11px !important;
        padding: 1px 2px !important;
        border-radius: 4px !important;
        line-height: 1.1 !important;
    }

    /* Suggested row: shrink comparison arrows */
    #main_body tr.suggested .comparison {
        font-size: 12px !important;
        margin-right: 2px !important;
    }

    #main_body tr.suggested .ai-predict-tiers-btn {
        font-size: 9px !important;
        padding: 1px 5px !important;
        margin-left: 4px !important;
        line-height: 1.2 !important;
        vertical-align: middle !important;
    }

    /* AI suggestion compact */
    #main_body tr.ai-suggestion-row td {
        padding: 0 !important;
    }

    #main_body tr.ai-suggestion-row .ai-tier-price {
        font-size: 11px !important;
        padding: 4px 2px !important;
        min-height: 26px !important;
        line-height: 1.1 !important;
        border-radius: 4px !important;
    }

    #main_body tr.ai-suggestion-row .ai-tier-total {
        margin-top: 1px !important;
        font-size: 9px !important;
        line-height: 1.1 !important;
    }

    #main_body tr.ai-suggestion-row .ai-meta {
        font-size: 9px !important;
        margin-left: 3px !important;
        display: inline !important;
    }

    /* Selected Tiers stay visible — checkboxes needed; don't hide the row */
    #main_body table.asad tr.hide-on-collapse:has(.tier-checkbox-wrapper),
    #main_body table.asad tr.hide-on-collapse:has(input.tier-checkbox-cascade) {
        display: table-row !important;
        visibility: visible !important;
    }

    /* Extra space under qty prev-match / tooltips */
    #main_body table.asad .mobile-tooltip-wrapper > div[style*="margin-top"],
    #main_body table.asad .row > .col-md-2 > div[style*="font-size:12px"] {
        margin-top: 1px !important;
        font-size: 9px !important;
        gap: 2px !important;
    }

    #main_body table.asad .btn-sm {
        font-size: 9px !important;
        padding: 0 4px !important;
        min-height: 18px !important;
        height: 18px !important;
        line-height: 16px !important;
    }

    /* ---- Material / Finishing / Special / Tags ---- */
    #main_body .col-md-12 > h3[style*="rgb(222"],
    #main_body .col-md-12 > h3[style*="222, 222, 222"],
    #main_body h3[style*="background-color: rgb(222"] {
        margin: 0 0 6px !important;
        padding: 5px 8px !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        line-height: 1.2 !important;
        border-radius: 6px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
    }

    #main_body .col-md-12[style*="margin-bottom: 20px"]:has(> h3) {
        margin-bottom: 6px !important;
    }

    /* Finishing summary tighter */
    #main_body .mobile-finishing-summary {
        margin: 0 0 6px !important;
        padding: 6px 8px !important;
        border-radius: 8px !important;
    }

    #main_body .mobile-finishing-summary__meta,
    #main_body .mobile-finishing-summary__block {
        margin: 0 0 4px !important;
    }

    #main_body .mobile-finishing-summary__label {
        font-size: 9px !important;
        margin: 0 0 1px !important;
    }

    #main_body .mobile-finishing-summary__text {
        font-size: 11px !important;
        line-height: 1.25 !important;
    }

    #main_body .mobile-finishing-summary__added,
    #main_body .mobile-finishing-summary__removed {
        margin-top: 4px !important;
        padding-top: 4px !important;
        font-size: 11px !important;
    }

    #main_body .mobile-finishing-summary__added.is-visible,
    #main_body .mobile-finishing-summary__removed.is-visible,
    #main_body .mobile-finishing-summary__prev-material.is-visible,
    #main_body .mobile-finishing-summary__prev-thickness.is-visible {
        display: block !important;
    }
    #main_body .mobile-finishing-summary {
        display: grid !important;
        grid-template-columns: 1fr !important;
        gap: 4px 8px !important;
    }

    #main_body .mobile-finishing-summary.has-thickness {
        grid-template-columns: 1fr 1fr !important;
    }

    #main_body .mobile-finishing-summary__thickness-wrap[hidden],
    #main_body .mobile-finishing-summary:not(.has-thickness) .mobile-finishing-summary__thickness-wrap {
        display: none !important;
    }

    #main_body .mobile-finishing-summary__block,
    #main_body .mobile-finishing-summary__added,
    #main_body .mobile-finishing-summary__removed,
    #main_body .mobile-finishing-summary:not(.has-thickness) .mobile-finishing-summary__material-wrap {
        grid-column: 1 / -1 !important;
    }

    /* Project attachments — always visible & tappable on mobile */
    #main_body .project-attachments-wrap,
    #main_body .processing_data_section .project-attachments-wrap,
    .table.fulltable > tbody > tr.count > td .project-attachments-wrap {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        width: 100% !important;
        max-width: 100% !important;
        float: none !important;
        margin: 8px 0 10px !important;
        padding: 0 !important;
        position: relative !important;
        left: auto !important;
        overflow: visible !important;
        pointer-events: auto !important;
        z-index: 5 !important;
    }

    #main_body .project-attachments-card {
        padding: 10px !important;
        border-radius: 10px !important;
        box-shadow: none !important;
        border: 1px solid #e2e8f0 !important;
        background: #fff !important;
        overflow: visible !important;
    }

    #main_body .project-attachments-toggle {
        gap: 6px !important;
        min-height: 44px !important;
        padding: 6px 2px !important;
        pointer-events: auto !important;
        touch-action: manipulation !important;
    }

    #main_body .project-attachments-toggle-left {
        gap: 6px !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
    }

    #main_body .project-attachments-toggle-title {
        font-size: 13px !important;
        font-weight: 700 !important;
    }

    #main_body .project-attachments-count,
    #main_body .project-attachments-new-badge {
        font-size: 10px !important;
        padding: 2px 7px !important;
    }

    #main_body .project-attachments-body {
        display: block !important;
        margin-top: 8px !important;
        overflow: visible !important;
        max-height: none !important;
        height: auto !important;
    }

    #main_body .project-attachments-wrap.is-collapsed .project-attachments-body {
        display: none !important;
    }

    #main_body .project-attachments-wrap.is-expanded .project-attachments-body {
        display: block !important;
    }

    #main_body .project-attachments-subtitle {
        margin: 0 0 8px !important;
        font-size: 11px !important;
    }

    #main_body .project-attachments-grid {
        display: grid !important;
        grid-template-columns: 1fr !important;
        gap: 10px !important;
        width: 100% !important;
        overflow: visible !important;
    }

    #main_body .project-attachment-item {
        min-height: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        overflow: visible !important;
        pointer-events: auto !important;
        cursor: pointer !important;
    }

    #main_body .project-attachment-preview {
        height: 140px !important;
        min-height: 140px !important;
    }

    #main_body .project-attachment-preview img {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        max-width: none !important;
    }

    #main_body .project-attachment-actions {
        display: flex !important;
        gap: 8px !important;
        padding: 0 12px 12px !important;
        pointer-events: auto !important;
    }

    #main_body .project-attachment-view,
    #main_body .project-attachment-remove {
        min-height: 40px !important;
        min-width: 72px !important;
        padding: 8px 12px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        border-radius: 8px !important;
        pointer-events: auto !important;
        touch-action: manipulation !important;
    }

    /* Preview modal above mobile chrome */
    #projectAttachmentPreviewModal,
    #projectAttachmentPreviewModal.project-attachment-preview-modal {
        z-index: 10060 !important;
        padding: 0 !important;
    }

    #projectAttachmentPreviewModal .modal-dialog {
        width: calc(100% - 16px) !important;
        max-width: 100% !important;
        margin: 12px auto !important;
        position: relative !important;
        left: auto !important;
        top: auto !important;
        transform: none !important;
        display: block !important;
    }

    #projectAttachmentPreviewModal .project-attachment-preview-body {
        min-height: 220px !important;
        max-height: 70vh !important;
        overflow: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    body.modal-open .modal-backdrop {
        z-index: 10050 !important;
    }

    /* Special requirement */
    #main_body textarea[name="special_requirement[]"],
    #main_body textarea.form-control[name*="special_requirement"] {
        min-height: 48px !important;
        height: 48px !important;
        max-height: 72px !important;
        padding: 6px 8px !important;
        font-size: 12px !important;
        line-height: 1.3 !important;
        margin-bottom: 6px !important;
        resize: vertical !important;
    }

    #main_body .col-md-12.col-xs-12.col-sm-12.hide-on-collapse:has(textarea[name="special_requirement[]"]) {
        margin-bottom: 4px !important;
        padding: 0 !important;
    }

    /* "I have read..." compact */
    #main_body .col-md-12:has(#ack_special_requirements_read) {
        margin: 4px 0 6px !important;
        padding: 4px 8px !important;
        border-radius: 6px !important;
    }

    #main_body .col-md-12:has(#ack_special_requirements_read) label {
        font-size: 11px !important;
        gap: 6px !important;
        margin: 0 !important;
        line-height: 1.25 !important;
    }

    #main_body .col-md-12:has(#ack_special_requirements_read) input[type="checkbox"] {
        transform: scale(1) !important;
        margin-top: 1px !important;
    }

    /* Quote Manager + Tag */
    #main_body .col-md-12:has(input[name="manager_comment"]),
    #main_body .col-md-12:has(label):has(+ input[name="manager_comment"]),
    #main_body label + input[name="manager_comment"],
    #main_body [class*="tag-input"],
    #main_body .tag-input-wrapper,
    #main_body .special-requirement-wrap {
        margin-bottom: 6px !important;
        padding: 0 2px !important;
    }

    #main_body label:has(+ input[name="manager_comment"]),
    #main_body .col-md-12 > label {
        font-size: 10px !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
        margin: 0 0 2px !important;
        color: #64748b !important;
    }

    #main_body input[name="manager_comment"],
    #main_body [class*="tag-input"] input,
    #main_body .tag-input input,
    #main_body input[placeholder*="tag" i] {
        height: 32px !important;
        min-height: 32px !important;
        font-size: 12px !important;
        padding: 4px 8px !important;
        margin-bottom: 0 !important;
    }

    /* Compact sticky revision comment banner */
    #firstRevisionComment {
        margin-top: 6px !important;
        padding: 4px 8px !important;
        border-radius: 6px !important;
        border-width: 1px !important;
        box-shadow: none !important;
        position: relative !important;
        top: auto !important;
        z-index: 1 !important;
    }

    #firstRevisionComment .table,
    #firstRevisionComment table {
        margin: 0 !important;
        width: 100% !important;
    }

    #firstRevisionComment td {
        font-size: 11px !important;
        font-weight: 600 !important;
        padding: 2px 4px !important;
        line-height: 1.25 !important;
        vertical-align: top !important;
        border: none !important;
    }

    #firstRevisionComment td:last-child {
        font-size: 10px !important;
        white-space: nowrap !important;
        text-align: right !important;
        width: 1% !important;
        color: #64748b !important;
    }

    #revisionCommentsPanel {
        margin-top: 6px !important;
        padding: 6px 8px !important;
    }

    #revisionCommentsPanel td {
        font-size: 11px !important;
        padding: 2px 4px !important;
        line-height: 1.25 !important;
    }

    #main_body .col-md-12[style*="margin-bottom: 5%"] {
        margin-bottom: 8px !important;
    }

    /* Hide single-SKU wise qty rows (keep Total Qty) — values still in DOM for submit */
    #main_body table.asad tr:has(input.sku_name),
    #main_body table.asad tr.countsku:has(input.sku_name),
    #main_body .appendsku > tr:has(input.sku_name),
    #main_body table.asad tr:has(input.sku_qty1),
    #main_body table.asad tr:has(input[class*="sku_qty"]) {
        display: none !important;
        height: 0 !important;
        max-height: 0 !important;
        overflow: hidden !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        visibility: hidden !important;
    }

    /* Pricing/shipment detail rows — collapsed by default; expand via toggle */
    html.mobile-pricing-details-collapsed #main_body table.asad tr.mobile-pricing-detail-row,
    body.mobile-pricing-details-collapsed #main_body table.asad tr.mobile-pricing-detail-row,
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.weight_single),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.shipment_weight),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.shipment-cost-unit),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.shipment-cost-per-kg),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.total_shipment_cost),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.product_cost_new),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.product_cost_per_kg),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.total_product_cost),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.extra_price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.premium_percentage),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.premium_amount),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final-cost),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.old-suggested-unit-price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.old-final-cost),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.old-total-price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.referral_unitprice),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.referral_totalprice),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_unit_price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_total_price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.credit_unit_price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.credit_charge_total),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_unit_price_with_credit),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_total_price_with_credit),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(select.percentagemain),
    html.mobile-pricing-details-collapsed #main_body table.asad tr.usa-pricing-row,
    html.mobile-pricing-details-collapsed #main_body table.asad tr.china-pricing-row,
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.weight_single),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.shipment_weight),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.shipment-cost-unit),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.shipment-cost-per-kg),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.total_shipment_cost),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.product_cost_new),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.product_cost_per_kg),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.total_product_cost),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.extra_price),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.premium_percentage),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.premium_amount),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final-cost),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.old-suggested-unit-price),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.old-final-cost),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.old-total-price),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.referral_unitprice),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.referral_totalprice),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_unit_price),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_total_price),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.credit_unit_price),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.credit_charge_total),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_unit_price_with_credit),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_total_price_with_credit),
    body.mobile-pricing-details-collapsed #main_body table.asad tr:has(select.percentagemain),
    body.mobile-pricing-details-collapsed #main_body table.asad tr.usa-pricing-row,
    body.mobile-pricing-details-collapsed #main_body table.asad tr.china-pricing-row {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        max-height: 0 !important;
        overflow: hidden !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
    }

    .mobile-pricing-details-toggle {
        display: flex !important;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        margin: 8px 0 10px;
        padding: 10px 12px;
        border: 1px solid #c5d5de;
        border-radius: 10px;
        background: #f3f8fb;
        color: #1f6f8b;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        cursor: pointer;
        -webkit-tap-highlight-color: transparent;
    }

    .mobile-pricing-details-toggle:active {
        background: #e8f4f8;
    }

    .mobile-pricing-details-toggle__chevron {
        display: inline-block;
        transition: transform 0.2s ease;
        font-size: 12px;
    }

    html:not(.mobile-pricing-details-collapsed) .mobile-pricing-details-toggle__chevron,
    body:not(.mobile-pricing-details-collapsed) .mobile-pricing-details-toggle__chevron {
        transform: rotate(180deg);
    }

    /* =========================================================
       ULTRA-DENSE SUMMARY — fit ~7 rows where ~3 fit today
       ========================================================= */
    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]),
    #main_body table.asad tr:has(input.total-unit-price),
    #main_body table.asad tr:has(input.calculated-unit-price),
    #main_body table.asad tr.suggested:has(input.suggested-unit-price),
    #main_body table.asad tr:has(input.total-price),
    #main_body table.asad tr.ai-suggestion-row,
    #main_body table.asad tr.mobile-pricing-details-toggle-row {
        margin: 0 !important;
        padding: 0 !important;
        border-bottom: 1px solid #eef2f6 !important;
        background: transparent !important;
    }

    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .row,
    #main_body table.asad tr:has(input.total-unit-price) .row,
    #main_body table.asad tr:has(input.calculated-unit-price) .row,
    #main_body table.asad tr.suggested:has(input.suggested-unit-price) .row,
    #main_body table.asad tr:has(input.total-price) .row,
    #main_body table.asad tr.ai-suggestion-row .row {
        gap: 2px !important;
        padding: 1px 3px 2px !important;
        margin: 0 !important;
        align-items: start !important;
        line-height: 1.1 !important;
    }

    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) h3,
    #main_body table.asad tr:has(input.total-unit-price) h3,
    #main_body table.asad tr:has(input.calculated-unit-price) h3,
    #main_body table.asad tr.suggested:has(input.suggested-unit-price) h3,
    #main_body table.asad tr:has(input.total-price) h3,
    #main_body table.asad tr.ai-suggestion-row h3,
    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .row > [class*="col-md-6"],
    #main_body table.asad tr:has(input.total-unit-price) .row > [class*="col-md-6"],
    #main_body table.asad tr:has(input.calculated-unit-price) .row > [class*="col-md-6"],
    #main_body table.asad tr.suggested .row > [class*="col-md-6"],
    #main_body table.asad tr:has(input.total-price) .row > [class*="col-md-6"] {
        font-size: 8px !important;
        line-height: 1.1 !important;
        margin: 0 !important;
        padding: 0 !important;
        min-height: 0 !important;
        letter-spacing: 0.02em !important;
    }

    #main_body table.asad h3[data-tooltip-group="total-qty"],
    #main_body table.asad h3.mobile-tooltip-trigger[data-tooltip-group="total-qty"] {
        padding: 0 !important;
        margin: 0 !important;
        font-size: 0 !important;
        line-height: 0 !important;
        min-height: 0 !important;
    }

    #main_body table.asad h3[data-tooltip-group="total-qty"]::before {
        font-size: 8px !important;
        line-height: 1.1 !important;
        font-weight: 800 !important;
    }

    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .row > .col-md-2,
    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .row > .col-xs-2,
    #main_body table.asad tr:has(input.total-unit-price) .row > .col-md-2,
    #main_body table.asad tr:has(input.total-unit-price) .row > .col-xs-2,
    #main_body table.asad tr:has(input.calculated-unit-price) .row > .col-md-2,
    #main_body table.asad tr:has(input.calculated-unit-price) .row > .col-xs-2,
    #main_body table.asad tr.suggested:has(input.suggested-unit-price) .row > .col-md-2,
    #main_body table.asad tr.suggested:has(input.suggested-unit-price) .row > .col-xs-2,
    #main_body table.asad tr:has(input.total-price) .row > .col-md-2,
    #main_body table.asad tr:has(input.total-price) .row > .col-xs-2,
    #main_body table.asad tr.ai-suggestion-row .row > .col-md-2,
    #main_body table.asad tr.ai-suggestion-row .row > .col-xs-2,
    #main_body table.asad tr.suggested .parentSingle,
    #main_body table.asad tr.suggested .suggested-parent-div {
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        padding: 1px 2px 2px !important;
        gap: 1px !important;
        margin: 0 !important;
        justify-content: flex-start !important;
        align-items: stretch !important;
        align-self: start !important;
        border-radius: 4px !important;
        background: #f8fafc !important;
        border: 1px solid #e8eef3 !important;
        box-shadow: none !important;
        overflow: visible !important;
        line-height: 1.1 !important;
    }

    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .row > .col-md-2::before,
    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .row > .col-xs-2::before,
    #main_body table.asad tr:has(input.total-unit-price) .row > .col-md-2::before,
    #main_body table.asad tr:has(input.total-unit-price) .row > .col-xs-2::before,
    #main_body table.asad tr:has(input.calculated-unit-price) .row > .col-md-2::before,
    #main_body table.asad tr:has(input.calculated-unit-price) .row > .col-xs-2::before,
    #main_body table.asad tr.suggested:has(input.suggested-unit-price) .row > .col-md-2::before,
    #main_body table.asad tr.suggested:has(input.suggested-unit-price) .row > .col-xs-2::before,
    #main_body table.asad tr:has(input.total-price) .row > .col-md-2::before,
    #main_body table.asad tr:has(input.total-price) .row > .col-xs-2::before,
    #main_body table.asad tr.ai-suggestion-row .row > .col-md-2::before {
        font-size: 7px !important;
        line-height: 1 !important;
        margin: 0 !important;
        padding: 0 !important;
        opacity: 0.8;
        letter-spacing: 0.03em !important;
    }

    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) input.form-control,
    #main_body table.asad tr:has(input.total-unit-price) input.form-control,
    #main_body table.asad tr:has(input.calculated-unit-price) input.form-control,
    #main_body table.asad tr.suggested:has(input.suggested-unit-price) input.form-control,
    #main_body table.asad tr:has(input.total-price) input.form-control,
    #main_body table.asad tr.ai-suggestion-row input.form-control,
    #main_body table.asad tr.suggested input.suggested-unit-price {
        height: 22px !important;
        min-height: 22px !important;
        max-height: 22px !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        padding: 0 3px !important;
        margin: 0 !important;
        line-height: 1.1 !important;
        border-radius: 4px !important;
        width: 100% !important;
    }

    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .mobile-tooltip-wrapper,
    #main_body table.asad tr:has(input.calculated-unit-price) .mobile-tooltip-wrapper,
    #main_body table.asad tr.suggested .mobile-tooltip-wrapper,
    #main_body table.asad tr:has(input.calculated-unit-price) .calculated-main-div,
    #main_body table.asad tr.suggested .parentSingle > div,
    #main_body table.asad tr.suggested .suggested-parent-div > div {
        display: flex !important;
        flex-direction: column !important;
        gap: 1px !important;
        margin: 0 !important;
        padding: 0 !important;
        min-height: 0 !important;
        height: auto !important;
        width: 100% !important;
        line-height: 1.1 !important;
    }

    /* Qty / calculated change chips — single compact line */
    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .mobile-tooltip,
    #main_body table.asad tr:has(input.calculated-unit-price) .mobile-tooltip,
    #main_body table.asad tr.suggested .mobile-tooltip {
        margin: 0 !important;
        padding: 0 3px !important;
        font-size: 8px !important;
        line-height: 1.15 !important;
        border-radius: 3px !important;
        min-height: 0 !important;
    }

    /* Hide duplicate calculated chip (same value shown in input) when space-critical */
    #main_body table.asad tr:has(input.calculated-unit-price) .mobile-tooltip {
        display: none !important;
    }

    /* Suggested: Ex Work + arrow + input tight */
    #main_body table.asad tr.suggested .parentSingle,
    #main_body table.asad tr.suggested .suggested-parent-div {
        align-items: stretch !important;
    }

    #main_body table.asad tr.suggested .parentSingle > div[style*="display: flex"],
    #main_body table.asad tr.suggested .suggested-parent-div div[style*="display: flex"] {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 2px !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        min-height: 0 !important;
    }

    #main_body table.asad tr.suggested .comparison {
        font-size: 9px !important;
        margin: 0 !important;
        line-height: 1 !important;
        flex: 0 0 auto !important;
    }

    #main_body table.asad tr.suggested span[style*="font-weight: bold"],
    #main_body table.asad tr.suggested span[style*="font-weight:bold"] {
        font-size: 7px !important;
        line-height: 1 !important;
        display: block !important;
        margin: 0 !important;
        text-align: center !important;
    }

    #main_body table.asad tr.suggested img[src*="images/"],
    #main_body table.asad tr.suggested img[alt] {
        width: 12px !important;
        height: auto !important;
        max-height: 9px !important;
        margin: 0 auto !important;
        display: block !important;
    }

    #main_body table.asad tr.suggested .ai-predict-tiers-btn {
        font-size: 8px !important;
        padding: 0 5px !important;
        margin-left: 3px !important;
        min-height: 16px !important;
        height: 16px !important;
        line-height: 1 !important;
        border-radius: 4px !important;
        vertical-align: middle !important;
    }

    #main_body table.asad tr.ai-suggestion-row .ai-tier-price {
        font-size: 11px !important;
        padding: 1px 3px !important;
        min-height: 20px !important;
        height: 20px !important;
        margin: 0 !important;
        border-radius: 4px !important;
        line-height: 1.1 !important;
    }

    #main_body table.asad tr.ai-suggestion-row .ai-tier-total {
        font-size: 8px !important;
        margin: 0 !important;
        line-height: 1.1 !important;
        padding: 0 !important;
    }

    #main_body table.asad tr.ai-suggestion-row .ai-meta {
        font-size: 7px !important;
        margin-left: 2px !important;
        line-height: 1.1 !important;
    }

    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .mobile-tooltip-wrapper > div[style*="margin-top"],
    #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .mobile-tooltip-wrapper > div[style*="font-size:12px"] {
        margin-top: 0 !important;
        font-size: 8px !important;
        gap: 1px !important;
        line-height: 1.1 !important;
    }

    .mobile-pricing-details-toggle {
        margin: 1px 0 2px !important;
        padding: 3px 8px !important;
        font-size: 9px !important;
        font-weight: 800 !important;
        line-height: 1.1 !important;
        border-radius: 5px !important;
        min-height: 22px !important;
        height: 22px !important;
        gap: 4px !important;
    }

    .mobile-pricing-details-toggle__chevron {
        font-size: 8px !important;
    }

    #main_body table.asad tr.mobile-pricing-details-toggle-row td {
        padding: 0 3px !important;
    }

    /* Small Select T1/T2/T3 buttons under Total Unit Price */
    #main_body table.asad tr:has(input.total-unit-price) .mobile-tier-select-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 100% !important;
        min-height: 16px !important;
        height: 16px !important;
        margin: 1px 0 0 !important;
        padding: 0 4px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 999px !important;
        background: #fff !important;
        color: #475569 !important;
        font-size: 8px !important;
        font-weight: 800 !important;
        letter-spacing: 0.02em !important;
        text-transform: uppercase !important;
        line-height: 1 !important;
        cursor: pointer !important;
        -webkit-tap-highlight-color: transparent;
        box-shadow: none !important;
    }

    #main_body table.asad tr:has(input.total-unit-price) .mobile-tier-select-btn.is-active {
        background: #1f6f8b !important;
        border-color: #1f6f8b !important;
        color: #fff !important;
    }

    #main_body table.asad tr:has(input.total-unit-price) .mobile-tier-select-btn:active {
        transform: scale(0.98);
    }

    /* Collapse leftover span/tooltip chrome in calculated cells */
    #main_body table.asad tr:has(input.calculated-unit-price) .tooltip,
    #main_body table.asad tr:has(input.calculated-unit-price) span.tooltip {
        display: none !important;
    }

    /* =========================================================
       PROJECT HEADER BUTTONS — smaller + cleaner chips
       ========================================================= */
    #main_body .MuiBox-root.css-1opm0co,
    #main_body .mobile-project-header {
        padding: 8px 10px !important;
        padding-right: 36px !important;
        margin: 0 0 6px !important;
    }

    #main_body .MuiBox-root.css-70qvj9,
    #main_body .mobile-project-header__row {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: flex-start !important;
        gap: 6px !important;
        height: auto !important;
    }

    #main_body .MuiBox-root.css-70qvj9 > h5,
    #main_body .mobile-project-header__title {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 5px !important;
        width: calc(100% - 28px) !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        font-size: 14px !important;
        font-weight: 800 !important;
        line-height: 1.25 !important;
        color: #1a2332 !important;
    }

    #main_body .MuiBox-root.css-70qvj9 > h5 .btn,
    #main_body .MuiBox-root.css-70qvj9 > h5 a.btn,
    #main_body .MuiBox-root.css-70qvj9 > h5 button.btn,
    #main_body .MuiBox-root.css-1opm0co .btn,
    #main_body .MuiBox-root.css-1opm0co a.btn,
    #main_body .MuiBox-root.css-1opm0co button.btn,
    #main_body .MuiBox-root.css-1opm0co .version-btn,
    #main_body .MuiBox-root.css-1opm0co .old-quote-btn,
    #main_body .MuiBox-root.css-1opm0co .spp-trigger-btn,
    #main_body .MuiBox-root.css-1opm0co .share-project-pricing-toggle-btn {
        width: auto !important;
        min-width: 0 !important;
        min-height: 26px !important;
        height: 26px !important;
        max-height: 26px !important;
        padding: 0 8px !important;
        margin: 0 !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        line-height: 1 !important;
        border-radius: 999px !important;
        border: none !important;
        box-shadow: none !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px !important;
        white-space: nowrap !important;
        vertical-align: middle !important;
        float: none !important;
    }

    #main_body .MuiBox-root.css-1opm0co .btn .voyager-eye,
    #main_body .MuiBox-root.css-1opm0co .btn i,
    #main_body .MuiBox-root.css-1opm0co .btn .fa,
    #main_body .MuiBox-root.css-1opm0co .btn .fas,
    #main_body .MuiBox-root.css-1opm0co .btn .far {
        font-size: 10px !important;
        margin: 0 !important;
        line-height: 1 !important;
    }

    #main_body .MuiBox-root.css-1opm0co .btn-info,
    #main_body .MuiBox-root.css-1opm0co a.btn-info,
    #main_body .MuiBox-root.css-1opm0co .version-btn {
        background: #3b82f6 !important;
        color: #fff !important;
    }

    #main_body .MuiBox-root.css-1opm0co .btn-primary,
    #main_body .MuiBox-root.css-1opm0co a.btn-primary,
    #main_body .MuiBox-root.css-1opm0co .chat-btn {
        background: #2563eb !important;
        color: #fff !important;
    }

    #main_body .MuiBox-root.css-1opm0co .version-btn.last-version {
        background: #1d4ed8 !important;
        box-shadow: inset 0 0 0 1px rgba(255,255,255,0.25) !important;
    }

    #main_body .MuiBox-root.css-1opm0co .spp-trigger-btn,
    #main_body .MuiBox-root.css-1opm0co .share-project-pricing-toggle-btn,
    #main_body .MuiBox-root.css-1opm0co .btn-success,
    #main_body .MuiBox-root.css-1opm0co a.btn-success {
        background: linear-gradient(180deg, #22c55e 0%, #16a34a 100%) !important;
        color: #fff !important;
        padding: 0 10px !important;
        min-height: 28px !important;
        height: 28px !important;
        max-height: 28px !important;
        font-size: 11px !important;
        box-shadow: 0 1px 3px rgba(22, 163, 74, 0.28) !important;
    }

    #main_body .MuiBox-root.css-1opm0co .share-project-pricing-wrap,
    #main_body .MuiBox-root.css-1opm0co .share-pricing-dropdown-wrap,
    #main_body .MuiBox-root.css-1opm0co .share-project-pricing-ui {
        display: inline-flex !important;
        width: auto !important;
        margin: 0 !important;
        vertical-align: middle !important;
        position: relative !important;
    }

    #main_body .MuiBox-root.css-1opm0co .collapse-project {
        top: 6px !important;
        right: 6px !important;
        min-width: 28px !important;
        min-height: 28px !important;
        padding: 4px !important;
        font-size: 14px !important;
    }

    /* =========================================================
       PROJECT META COMPRESS — category / dims / project detail
       ========================================================= */
    #main_body .main_boxes.hide-on-collapse,
    #main_body .main2.hide-on-collapse,
    #main_body .main_boxes.opacity,
    #main_body .main2.opacity {
        gap: 4px !important;
        padding: 6px !important;
        margin: 0 0 6px !important;
    }

    #main_body .main_boxes .sub_selected > div > .opacity > div,
    #main_body .main2 .sub_selected > div > .opacity > div,
    #main_body .sub_main_boxes2 .sub_selected > div > .opacity > div {
        gap: 8px !important;
        padding: 5px 8px !important;
        border-radius: 8px !important;
        min-height: 0 !important;
    }

    #main_body .main_boxes img.gotomain,
    #main_body .main2 img.gotomain,
    #main_body .sub_main_boxes2 img.gotomain {
        width: 44px !important;
        height: 34px !important;
        border-radius: 5px !important;
    }

    #main_body .main_boxes .headings p,
    #main_body .main2 .headings p,
    #main_body .sub_main_boxes2 .headings p {
        font-size: 9px !important;
        margin: 0 !important;
        line-height: 1.1 !important;
    }

    #main_body .main_boxes .headings span,
    #main_body .main2 .headings span,
    #main_body .sub_main_boxes2 .headings span,
    #main_body .product-name {
        font-size: 12px !important;
        line-height: 1.2 !important;
    }

    #main_body .sub_main_boxes2.newOp > div[style*="display: flex"],
    #main_body .sub_main_boxes2.newOp > div[style*="align-items"] {
        gap: 4px !important;
    }

    #main_body .dimension_append {
        gap: 3px !important;
        margin: 0 !important;
        padding: 4px 6px !important;
        background: #f8fafc !important;
        border-radius: 0 0 8px 8px !important;
    }

    #main_body .dimension_append > div {
        gap: 3px !important;
        margin: 0 !important;
    }

    #main_body .dimension_append .MuiBox-root.css-2ghe9d,
    #main_body .dimension_append .css-2ghe9d,
    #main_body .dimension_append .MuiBox-root,
    #main_body .dimension_append [class*="css-"] {
        padding: 2px 6px !important;
        min-height: 0 !important;
        height: auto !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
        border-radius: 5px !important;
        margin: 0 !important;
        background: #fff !important;
        border: 1px solid #e2e8f0 !important;
    }

    /* Project Detail heading */
    #main_body .col-md-12.hide-on-collapse > h3,
    #main_body .col-md-12 > h3[style*="rgb(222"],
    #main_body .col-md-12 > h3[style*="222, 222, 222"],
    #main_body h3[style*="background-color: rgb(222"] {
        margin: 0 0 4px !important;
        padding: 5px 8px !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        line-height: 1.2 !important;
        border-radius: 6px !important;
        letter-spacing: 0.03em !important;
        text-transform: uppercase !important;
    }

    /* Service / Turnaround / Project Name / SKU / Area card */
    #main_body .col-md-12.hide-on-collapse > .row,
    #main_body .col-md-12 > .row:has(select.shipping_service_select),
    #main_body .col-md-12 > .row:has(input.project_name),
    #main_body .col-md-12 > .row:has(input.no_of_sku) {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: flex-end !important;
        gap: 5px !important;
        padding: 6px !important;
        margin: 0 0 5px !important;
        background: #fff !important;
        border: 1px solid #e8eef3 !important;
        border-radius: 8px !important;
        float: none !important;
        width: 100% !important;
    }

    /* Kill Bootstrap clearfix so flex children stay in order */
    #main_body .col-md-12.hide-on-collapse > .row::before,
    #main_body .col-md-12.hide-on-collapse > .row::after,
    #main_body .col-md-12 > .row:has(select.shipping_service_select)::before,
    #main_body .col-md-12 > .row:has(select.shipping_service_select)::after,
    #main_body .col-md-12 > .row:has(input.project_name)::before,
    #main_body .col-md-12 > .row:has(input.project_name)::after {
        display: none !important;
        content: none !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) {
        flex-wrap: wrap !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) > .col-md-6,
    #main_body .col-md-12 > .row:has(input.project_name) > .col-md-6.col-xs-6,
    #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-md-6"] {
        flex: 1 1 100% !important;
        width: 100% !important;
        max-width: 100% !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) > .col-md-2,
    #main_body .col-md-12 > .row:has(input.no_of_sku) > [class*="col-"] {
        flex: 1 1 0 !important;
        width: auto !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
        min-width: 0 !important;
    }

    /* Shipping: Service | Turnaround equal halves */
    #main_body .col-md-12 > .row:has(select.shipping_service_select) {
        flex-wrap: nowrap !important;
    }

    #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-md-3"],
    #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-xs-4"] {
        flex: 1 1 0 !important;
        width: auto !important;
        max-width: none !important;
        float: none !important;
        min-width: 0 !important;
    }

    #main_body .col-md-12.hide-on-collapse > .row > [class*="col-"],
    #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-"],
    #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-"] {
        width: auto !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
        min-width: 0 !important;
        max-width: none !important;
    }

    #main_body .col-md-12 > .row:has(select.shipping_service_select) > .col-md-2.col-xs-2,
    #main_body .col-md-12 > .row:has(select.shipping_service_select) > div.col-md-2 {
        display: none !important; /* hide snap/short flap area on mobile summary */
    }

    #main_body label,
    #main_body .col-md-12 > .row label,
    #main_body .col-md-12.hide-on-collapse label {
        font-size: 9px !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
        color: #64748b !important;
        margin: 0 0 2px !important;
        padding: 0 !important;
        line-height: 1.15 !important;
        display: block !important;
    }

    #main_body .col-md-12 > .row:has(select.shipping_service_select) .form-control,
    #main_body .col-md-12 > .row:has(input.project_name) .form-control,
    #main_body .col-md-12 > .row:has(input.project_name) input,
    #main_body .col-md-12 > .row:has(select.shipping_service_select) select,
    #main_body .col-md-12.hide-on-collapse .form-control,
    #main_body .col-md-12.hide-on-collapse select.form-control,
    #main_body .col-md-12.hide-on-collapse input.form-control {
        height: 30px !important;
        min-height: 30px !important;
        max-height: 30px !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        padding: 2px 7px !important;
        margin: 0 !important;
        border-radius: 6px !important;
        line-height: 1.15 !important;
        width: 100% !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) .btn,
    #main_body .col-md-12 > .row:has(input.project_name) a.btn,
    #main_body .col-md-12.hide-on-collapse a.btn-success,
    #main_body .col-md-12.hide-on-collapse .btn-success,
    #main_body a[href*="cad"],
    #main_body .btn.view-cad,
    #main_body .col-md-12 .btn-success.btn-sm {
        min-height: 28px !important;
        height: 28px !important;
        padding: 0 10px !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        border-radius: 999px !important;
        margin: 14px 0 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        white-space: nowrap !important;
        box-shadow: 0 1px 3px rgba(22, 163, 74, 0.25) !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) .mobile-tooltip-wrapper,
    #main_body .col-md-12.hide-on-collapse .mobile-tooltip-wrapper {
        gap: 2px !important;
        margin: 0 !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) .mobile-tooltip,
    #main_body .col-md-12.hide-on-collapse .mobile-tooltip {
        padding: 1px 4px !important;
        font-size: 9px !important;
        margin: 0 !important;
    }

    #main_body .col-md-12.hide-on-collapse > .row > [class*="col-"] > div[style*="margin-top:8px"],
    #main_body .col-md-12 > .row:has(select.shipping_service_select) div[style*="Previous shipment"] {
        margin-top: 2px !important;
        font-size: 9px !important;
        line-height: 1.2 !important;
    }

    /* =========================================================
       PROJECT DETAIL + THEAD ULTRA-DENSE
       ========================================================= */
    #main_body .col-md-12.hide-on-collapse > h3,
    #main_body .col-md-12 > h3[style*="rgb(222"],
    #main_body .col-md-12 > h3[style*="222, 222, 222"],
    #main_body h3[style*="background-color: rgb(222"] {
        margin: 0 0 2px !important;
        padding: 3px 6px !important;
        font-size: 9px !important;
        line-height: 1.1 !important;
        border-radius: 4px !important;
    }

    #main_body .col-md-12.hide-on-collapse > .row,
    #main_body .col-md-12 > .row:has(select.shipping_service_select),
    #main_body .col-md-12 > .row:has(input.project_name),
    #main_body .col-md-12 > .row:has(input.no_of_sku) {
        gap: 3px !important;
        padding: 4px !important;
        margin: 0 0 3px !important;
        border-radius: 6px !important;
    }

    #main_body .col-md-12 > .row:has(select.shipping_service_select) label,
    #main_body .col-md-12 > .row:has(input.project_name) label,
    #main_body .col-md-12.hide-on-collapse label {
        font-size: 8px !important;
        margin: 0 0 1px !important;
        line-height: 1.1 !important;
        min-height: 0 !important;
    }

    #main_body .col-md-12 > .row:has(select.shipping_service_select) .form-control,
    #main_body .col-md-12 > .row:has(input.project_name) .form-control,
    #main_body .col-md-12 > .row:has(input.project_name) input,
    #main_body .col-md-12 > .row:has(select.shipping_service_select) select,
    #main_body .col-md-12.hide-on-collapse .form-control,
    #main_body .col-md-12.hide-on-collapse select.form-control,
    #main_body .col-md-12.hide-on-collapse input.form-control,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) .form-control,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) .form-control,
    html.mobile-price-calc #main_body select.shipping_service_select {
        height: 24px !important;
        min-height: 24px !important;
        max-height: 24px !important;
        font-size: 11px !important;
        padding: 0 5px !important;
        border-radius: 4px !important;
        line-height: 1.1 !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) .btn,
    #main_body .col-md-12 > .row:has(input.project_name) a.btn,
    #main_body .col-md-12.hide-on-collapse a.btn-success,
    #main_body .col-md-12.hide-on-collapse .btn-success,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) a.btn-success {
        min-height: 24px !important;
        height: 24px !important;
        max-height: 24px !important;
        padding: 0 8px !important;
        font-size: 9px !important;
        margin: 10px 0 0 !important;
        border-radius: 999px !important;
        line-height: 1 !important;
    }

    #main_body .col-md-12 > .row:has(input.project_name) .mobile-tooltip {
        display: none !important;
    }

    /* thead: ONE section — plans + SKU/Tier (no separate cards) */
    #main_body table.asad thead {
        margin-bottom: 2px !important;
        background: linear-gradient(135deg, #163a4f 0%, #1f6f8b 100%) !important;
        border-radius: 10px !important;
        padding: 5px !important;
        box-shadow: 0 3px 10px rgba(22, 58, 79, 0.16) !important;
    }

    #main_body table.asad thead tr,
    #main_body table.asad thead th {
        background: transparent !important;
        border: none !important;
        margin: 0 !important;
        padding: 0 !important;
        box-shadow: none !important;
    }

    #main_body table.asad thead .row {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        padding: 3px 2px !important;
        gap: 3px !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        margin: 0 !important;
        background: transparent !important;
    }

    #main_body table.asad thead .row::before,
    #main_body table.asad thead .row::after {
        display: none !important;
        content: none !important;
    }

    #main_body table.asad thead tr.hide-on-collapse .row,
    #main_body table.asad thead tr:last-child .row {
        flex-wrap: wrap !important;
        border-top: 1px solid rgba(255, 255, 255, 0.15) !important;
        margin-top: 2px !important;
        padding-top: 3px !important;
    }

    #main_body table.asad thead .row > [class*="col-"] {
        padding: 0 !important;
        gap: 1px !important;
        min-height: 0 !important;
        flex: 1 1 0 !important;
        float: none !important;
        background: transparent !important;
        border: none !important;
    }

    #main_body table.asad thead .row > [class*="col-md-6"],
    #main_body table.asad thead .row > .col-md-6,
    #main_body table.asad thead .row > .col-xs-6 {
        flex: 1 1 100% !important;
        width: 100% !important;
    }

    #main_body table.asad thead .row label,
    #main_body table.asad thead .row .tier-label {
        font-size: 8px !important;
        line-height: 1.1 !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    #main_body table.asad thead .row > .col-md-6 label,
    #main_body table.asad thead .row > [class*="col-md-6"] label {
        font-size: 8px !important;
    }

    #main_body table.asad thead select.form-control,
    #main_body table.asad thead select.plan,
    #main_body table.asad thead .plan {
        height: 22px !important;
        min-height: 22px !important;
        max-height: 22px !important;
        font-size: 9px !important;
        padding: 0 4px !important;
        margin: 0 !important;
        border-radius: 999px !important;
        line-height: 1.1 !important;
        width: 100% !important;
        background: #fff !important;
        color: #163a4f !important;
    }

    #main_body table.asad thead .share-pricing-totals-modal-btn,
    #main_body table.asad thead .btn-default.btn-sm,
    #main_body table.asad thead .row > .col-md-6:has(.share-pricing-totals-modal-btn),
    #main_body table.asad thead .row > [class*="col-md-6"]:has(.share-pricing-totals-modal-btn) {
        display: none !important;
        flex: 0 0 0 !important;
        width: 0 !important;
        height: 0 !important;
        overflow: hidden !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    #main_body table.asad thead .row:has(a[class*="plan-link"]) > .col-md-2,
    #main_body table.asad thead .row:has(a[class*="plan-link"]) > .col-xs-2,
    #main_body table.asad thead .row:has(a[class*="plan-link"]) > [class*="col-md-2"] {
        flex-direction: row !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 3px !important;
    }

    #main_body table.asad thead .row:has(a[class*="plan-link"]) label {
        display: inline-block !important;
        width: auto !important;
        margin: 0 !important;
    }

    #main_body table.asad thead .plan-link1,
    #main_body table.asad thead .plan-link2,
    #main_body table.asad thead .plan-link3,
    #main_body table.asad thead a[class*="plan-link"] {
        width: 14px !important;
        height: 14px !important;
        min-width: 14px !important;
        min-height: 14px !important;
        max-width: 14px !important;
        max-height: 14px !important;
        margin: 0 !important;
        padding: 0 !important;
        border-radius: 3px !important;
        background: transparent !important;
        border: none !important;
        flex: 0 0 auto !important;
    }

    #main_body table.asad thead a[class*="plan-link"] i,
    #main_body table.asad thead a[class*="plan-link"] .voyager-eye {
        font-size: 11px !important;
    }

    #main_body table.asad thead .row > .col-md-6[style*="display: flex"],
    #main_body table.asad thead .row > [class*="col-md-6"][style*="display: flex"] {
        padding-top: 0 !important;
        min-height: 0 !important;
        align-items: center !important;
    }

    /* =========================================================
       SERVICE + TURNAROUND — proper side-by-side flex (fix stagger)
       Bootstrap .row ::before/::after clearfix become flex/grid items
       and push Service to top-right / Turnaround to bottom-left — kill them.
       ========================================================= */
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select)::before,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select)::after,
    html.mobile-price-calc #main_body .col-md-12.hide-on-collapse > .row:has(select.shipping_service_select)::before,
    html.mobile-price-calc #main_body .col-md-12.hide-on-collapse > .row:has(select.shipping_service_select)::after,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name)::before,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name)::after,
    body.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select)::before,
    body.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select)::after,
    body.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name)::before,
    body.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name)::after {
        display: none !important;
        content: none !important;
        width: 0 !important;
        height: 0 !important;
        flex: none !important;
    }

    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select),
    html.mobile-price-calc #main_body .col-md-12.hide-on-collapse > .row:has(select.shipping_service_select),
    body.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: stretch !important;
        justify-content: flex-start !important;
        gap: 6px !important;
        padding: 6px !important;
        margin: 0 0 4px !important;
        background: #fff !important;
        border: 1px solid #e8eef3 !important;
        border-radius: 8px !important;
        width: 100% !important;
        max-width: 100% !important;
        float: none !important;
        clear: both !important;
        grid-template-columns: none !important;
        grid-template-rows: none !important;
    }

    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-"],
    body.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-"] {
        float: none !important;
        clear: none !important;
        position: relative !important;
        left: auto !important;
        right: auto !important;
        width: auto !important;
        max-width: none !important;
        min-width: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        flex: 1 1 0 !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 2px !important;
        grid-column: auto !important;
        order: 0 !important;
    }

    /* Only hide Snap / Short Flap — do NOT use [class*="col-md-2"] (too broad) */
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > .col-md-2.col-xs-2,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > div.col-md-2,
    body.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > .col-md-2.col-xs-2,
    body.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > div.col-md-2 {
        display: none !important;
        flex: 0 0 0 !important;
        width: 0 !important;
        height: 0 !important;
        overflow: hidden !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
    }

    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) label {
        display: block !important;
        width: 100% !important;
        margin: 0 0 2px !important;
        font-size: 8px !important;
        line-height: 1.1 !important;
    }

    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) .form-control,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) select {
        width: 100% !important;
        max-width: 100% !important;
        flex: 0 0 auto !important;
        height: 28px !important;
        min-height: 28px !important;
        max-height: 28px !important;
        margin: 0 !important;
    }

    /* Project Name row — Project Name full width; SKU | Area | View CAD */
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: flex-end !important;
        gap: 4px 6px !important;
        padding: 6px !important;
        margin: 0 0 4px !important;
        float: none !important;
        width: 100% !important;
    }

    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-md-6"],
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) > .col-md-6,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) > .col-xs-6 {
        flex: 1 1 100% !important;
        width: 100% !important;
        max-width: 100% !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-md-2"],
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-xs-2"],
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) > [class*="col-md-1"] {
        flex: 1 1 0 !important;
        width: auto !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
        min-width: 0 !important;
    }

    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) a.btn-success,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) .btn-success {
        margin-top: 0 !important;
        align-self: flex-end !important;
    }

    /* Hide Quote No / Unit Price sibling suggestion tables — force win over later CSS */
    html.mobile-price-calc #main_body .showDiv,
    html.mobile-price-calc #main_body .showdiv1,
    html.mobile-price-calc #main_body .showdiv2,
    html.mobile-price-calc #main_body .showdiv3,
    body.mobile-price-calc #main_body .showDiv,
    body.mobile-price-calc #main_body .showdiv1,
    body.mobile-price-calc #main_body .showdiv2,
    body.mobile-price-calc #main_body .showdiv3,
    html.mobile-price-calc #main_body .parentSingle .table.table-bordered,
    body.mobile-price-calc #main_body .parentSingle .table.table-bordered,
    html.mobile-price-calc #main_body .suggested-parent-div .table.table-bordered,
    body.mobile-price-calc #main_body .suggested-parent-div .table.table-bordered {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        max-height: 0 !important;
        overflow: hidden !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        font-size: 0 !important;
        line-height: 0 !important;
    }

    /* =========================================================
       KILL empty gaps between Qty ↔ Unit Price ↔ Calculated
       (detail rows were still taking space via display:block)
       ========================================================= */
    html.mobile-pricing-details-collapsed #main_body table.asad tr.mobile-pricing-detail-row,
    html.mobile-price-calc.mobile-pricing-details-collapsed #main_body table.asad tr.mobile-pricing-detail-row,
    body.mobile-pricing-details-collapsed #main_body table.asad tr.mobile-pricing-detail-row,
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.weight_single),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.shipment_weight),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.shipment-cost-unit),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.shipment-cost-per-kg),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.total_shipment_cost),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.product_cost_new),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.product_cost_per_kg),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.total_product_cost),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.extra_price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.premium_percentage),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.premium_amount),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final-cost),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.old-suggested-unit-price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.old-final-cost),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.old-total-price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.referral_unitprice),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.referral_totalprice),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_unit_price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_total_price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.credit_unit_price),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.credit_charge_total),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_unit_price_with_credit),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.final_total_price_with_credit),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(select.percentagemain),
    html.mobile-pricing-details-collapsed #main_body table.asad tr.usa-pricing-row,
    html.mobile-pricing-details-collapsed #main_body table.asad tr.china-pricing-row {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        max-height: 0 !important;
        min-height: 0 !important;
        line-height: 0 !important;
        font-size: 0 !important;
        overflow: hidden !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 none !important;
        border-bottom: 0 none !important;
        position: absolute !important;
        left: -9999px !important;
        pointer-events: none !important;
    }

    /* Selected Tiers must stay visible even when pricing details are collapsed */
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(.tier-checkbox-wrapper),
    html.mobile-pricing-details-collapsed #main_body table.asad tr:has(input.tier-checkbox-cascade),
    html.mobile-pricing-details-collapsed #main_body table.asad tr.hide-on-collapse:has(.tier-checkbox-wrapper),
    html.mobile-pricing-details-collapsed #main_body table.asad tr.hide-on-collapse:has(input.tier-checkbox-cascade) {
        display: table-row !important;
        visibility: visible !important;
        height: auto !important;
        max-height: none !important;
        min-height: 0 !important;
        line-height: normal !important;
        font-size: inherit !important;
        overflow: visible !important;
        margin: 0 !important;
        padding: 0 !important;
        position: static !important;
        left: auto !important;
        pointer-events: auto !important;
    }

    html.mobile-pricing-details-collapsed #main_body table.asad tr.mobile-pricing-detail-row td,
    html.mobile-pricing-details-collapsed #main_body table.asad tr.mobile-pricing-detail-row .row,
    html.mobile-pricing-details-collapsed #main_body table.asad tr.mobile-pricing-detail-row > td {
        display: none !important;
        height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
    }

    /* Summary rows flush — no white band between sections */
    html.mobile-price-calc #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]),
    html.mobile-price-calc #main_body table.asad tr:has(input.total-unit-price),
    html.mobile-price-calc #main_body table.asad tr:has(input.calculated-unit-price),
    html.mobile-price-calc #main_body table.asad tr.suggested:has(input.suggested-unit-price),
    html.mobile-price-calc #main_body table.asad tr:has(input.total-price) {
        margin: 0 !important;
        padding: 0 !important;
        border-bottom: 1px solid #eef2f6 !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .row,
    html.mobile-price-calc #main_body table.asad tr:has(input.total-unit-price) .row,
    html.mobile-price-calc #main_body table.asad tr:has(input.calculated-unit-price) .row,
    html.mobile-price-calc #main_body table.asad tr.suggested:has(input.suggested-unit-price) .row,
    html.mobile-price-calc #main_body table.asad tr:has(input.total-price) .row {
        padding: 1px 3px !important;
        margin: 0 !important;
        gap: 2px !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.total-unit-price) .mobile-tier-select-btn {
        margin: 1px 0 0 !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .mobile-tooltip-wrapper > div[style*="margin-top"],
    html.mobile-price-calc #main_body table.asad tr:has(h3[data-tooltip-group="total-qty"]) .mobile-tooltip-wrapper > div[style*="font-size:12px"] {
        display: none !important;
    }

    html.mobile-price-calc #main_body table.asad hr {
        display: none !important;
        height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
    }

    /* =========================================================
       ULTRA COMPRESS — less scroll on mobile price calculator
       (must stay last)
       ========================================================= */

    html.mobile-price-calc {
        --rfq-pad: 6px;
        --rfq-touch: 30px;
    }

    html.mobile-price-calc .page-content.edit-add,
    html.mobile-price-calc .container-main {
        padding: 6px 8px 72px !important;
        max-width: 720px !important;
    }

    /* Hero */
    html.mobile-price-calc .mobile-calc-hero {
        padding: 8px 10px !important;
        margin-bottom: 6px !important;
        border-radius: 10px !important;
        box-shadow: 0 4px 12px rgba(22, 58, 79, 0.16) !important;
    }

    html.mobile-price-calc .mobile-calc-hero__top {
        margin-bottom: 6px !important;
        gap: 6px !important;
    }

    html.mobile-price-calc .mobile-calc-hero__title {
        font-size: 0.95rem !important;
        line-height: 1.2 !important;
    }

    html.mobile-price-calc .mobile-calc-hero__ref {
        font-size: 0.7rem !important;
        margin-top: 1px !important;
    }

    html.mobile-price-calc .mobile-calc-back {
        padding: 4px 10px !important;
        min-height: 28px !important;
        font-size: 11px !important;
    }

    html.mobile-price-calc .mobile-calc-hero__actions {
        display: flex !important;
        gap: 4px !important;
        margin-top: 0 !important;
    }

    html.mobile-price-calc .mobile-calc-hero__actions .btn {
        flex: 1 1 100% !important;
        min-height: 28px !important;
        height: 28px !important;
        padding: 0 10px !important;
        font-size: 11px !important;
        border-radius: 7px !important;
        line-height: 1 !important;
    }

    /* Cards / logs / company */
    html.mobile-price-calc .mobile-calc-card,
    html.mobile-price-calc .company-detail-wrap,
    html.mobile-price-calc .logs-mobile-wrap,
    html.mobile-price-calc .table.fulltable > tbody > tr.count > td {
        margin-bottom: 6px !important;
        border-radius: 10px !important;
        box-shadow: 0 1px 4px rgba(26, 35, 50, 0.05) !important;
    }

    html.mobile-price-calc .logs-mobile-toggle,
    html.mobile-price-calc .logs-mobile-wrap > h2 {
        padding: 7px 10px !important;
        font-size: 12px !important;
        min-height: 0 !important;
    }

    html.mobile-price-calc #main_body .mobile-calc-card,
    html.mobile-price-calc #main_body .company-detail-wrap {
        padding: 8px !important;
    }

    html.mobile-price-calc #main_body .mobile-calc-card .row,
    html.mobile-price-calc #main_body .company-detail-wrap .row {
        gap: 4px !important;
        margin: 0 !important;
    }

    html.mobile-price-calc #main_body .mobile-calc-card label,
    html.mobile-price-calc #main_body .company-detail-wrap label {
        font-size: 9px !important;
        margin-bottom: 1px !important;
        line-height: 1.1 !important;
    }

    html.mobile-price-calc #main_body .mobile-calc-card .company-detail-plain-text,
    html.mobile-price-calc #main_body .company-detail-wrap .company-detail-plain-text,
    html.mobile-price-calc #main_body .company-detail-plain-text,
    html.mobile-price-calc #main_body .company-detail-meta .company-detail-plain-text,
    html.mobile-price-calc #main_body .company-detail-meta p {
        font-size: 12px !important;
        font-weight: 400 !important;
        line-height: 1.2 !important;
        margin: 0 !important;
    }

    html.mobile-price-calc #main_body .company-detail-meta label {
        font-weight: 600 !important; /* labels can stay medium; values stay normal */
    }

    /* =========================================================
       Service + Turnaround — HARD flex row (class-based, wins all)
       ========================================================= */
    html.mobile-price-calc #main_body .mobile-service-turnaround-row,
    html.mobile-price-calc #main_body .col-md-12 > .row.mobile-service-turnaround-row,
    html.mobile-price-calc #main_body .row.mobile-service-turnaround-row {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: stretch !important;
        gap: 6px !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 0 4px !important;
        padding: 6px !important;
        background: #fff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 8px !important;
        float: none !important;
        clear: both !important;
        grid-template-columns: none !important;
    }

    html.mobile-price-calc #main_body .mobile-service-turnaround-row::before,
    html.mobile-price-calc #main_body .mobile-service-turnaround-row::after {
        display: none !important;
        content: none !important;
    }

    html.mobile-price-calc #main_body .mobile-service-turnaround-row > [class*="col-"],
    html.mobile-price-calc #main_body .mobile-service-turnaround-row > .col-md-6,
    html.mobile-price-calc #main_body .mobile-service-turnaround-row > .col-xs-6,
    html.mobile-price-calc #main_body .mobile-service-turnaround-row > .col-md-3,
    html.mobile-price-calc #main_body .mobile-service-turnaround-row > .col-xs-4 {
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 0 !important;
        width: 50% !important;
        max-width: 50% !important;
        min-width: 0 !important;
        float: none !important;
        clear: none !important;
        padding: 0 !important;
        margin: 0 !important;
        position: relative !important;
        left: auto !important;
        right: auto !important;
        grid-column: auto !important;
    }

    html.mobile-price-calc #main_body .mobile-service-turnaround-row > .col-md-2,
    html.mobile-price-calc #main_body .mobile-service-turnaround-row > .col-xs-2 {
        display: none !important;
        flex: 0 0 0 !important;
        width: 0 !important;
        max-width: 0 !important;
    }

    html.mobile-price-calc #main_body .mobile-service-turnaround-row label {
        display: block !important;
        font-size: 8px !important;
        font-weight: 700 !important;
        margin: 0 0 2px !important;
        line-height: 1.1 !important;
    }

    html.mobile-price-calc #main_body .mobile-service-turnaround-row select,
    html.mobile-price-calc #main_body .mobile-service-turnaround-row .form-control,
    html.mobile-price-calc #main_body .mobile-service-turnaround-row .shipping_service_select,
    html.mobile-price-calc #main_body .mobile-service-turnaround-row .turnaroundtime {
        width: 100% !important;
        min-height: 28px !important;
        height: 28px !important;
        max-height: 28px !important;
        font-size: 10px !important;
        padding: 2px 6px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
    }

    html.mobile-price-calc #main_body .mobile-calc-card .row.company-detail-actions select.form-control,
    html.mobile-price-calc #main_body .mobile-calc-card .row.company-detail-actions select.changestatus,
    html.mobile-price-calc #main_body .mobile-calc-card .row.company-detail-actions select.linked-supervisor-quote-select,
    html.mobile-price-calc #main_body .mobile-calc-card .row.company-detail-actions .select2-container .select2-selection--single {
        height: 28px !important;
        min-height: 28px !important;
        max-height: 28px !important;
        font-size: 11px !important;
        padding: 2px 6px !important;
    }

    html.mobile-price-calc #main_body .mobile-calc-card .row.company-detail-actions .linked-supervisor-quote-status,
    html.mobile-price-calc #main_body .mobile-calc-card .row.company-detail-actions small {
        display: none !important; /* hide AJAX hint to save space */
    }

    /* Project header: Share + Chat on ONE compact row */
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co,
    html.mobile-price-calc #main_body .mobile-project-header {
        padding: 6px 8px !important;
        padding-right: 32px !important;
        margin: 0 0 4px !important;
    }

    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .MuiBox-root.css-70qvj9,
    html.mobile-price-calc #main_body .mobile-project-header__row {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 4px 6px !important;
        width: 100% !important;
    }

    html.mobile-price-calc #main_body .MuiBox-root.css-70qvj9 > h5,
    html.mobile-price-calc #main_body .mobile-project-header__title {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 5px !important;
        width: 100% !important;
        max-width: 100% !important;
        font-size: 13px !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co a.btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co button.btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .share-project-pricing-toggle-btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .spp-trigger-btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .chat-btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .version-btn {
        width: auto !important;
        flex: 1 1 0 !important;
        min-width: 0 !important;
        min-height: 28px !important;
        height: 28px !important;
        max-height: 28px !important;
        padding: 0 8px !important;
        font-size: 11px !important;
        border-radius: 999px !important;
        justify-content: center !important;
        line-height: 1 !important;
    }

    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .share-project-pricing-wrap,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .share-pricing-dropdown-wrap,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .share-project-pricing-ui {
        display: inline-flex !important;
        flex: 1 1 0 !important;
        width: auto !important;
        min-width: 0 !important;
    }

    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .share-project-pricing-wrap .btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .share-project-pricing-ui .btn {
        width: 100% !important;
    }

    /* Category / Project rows — tighter */
    html.mobile-price-calc #main_body .main_boxes.hide-on-collapse,
    html.mobile-price-calc #main_body .main2.hide-on-collapse,
    html.mobile-price-calc #main_body .main_boxes.opacity,
    html.mobile-price-calc #main_body .main2.opacity {
        gap: 0 !important;
        padding: 0 !important;
        margin: 0 0 4px !important;
    }

    html.mobile-price-calc #main_body .main_boxes .sub_selected > div,
    html.mobile-price-calc #main_body .main2 .sub_selected > div,
    html.mobile-price-calc #main_body .sub_main_boxes2 .sub_selected > div {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
    }

    html.mobile-price-calc #main_body .main_boxes .sub_selected > div > .opacity > div,
    html.mobile-price-calc #main_body .main2 .sub_selected > div > .opacity > div,
    html.mobile-price-calc #main_body .sub_main_boxes2 .sub_selected > div > .opacity > div {
        gap: 6px !important;
        padding: 4px 6px !important;
        border-radius: 6px !important;
        min-height: 0 !important;
    }

    html.mobile-price-calc #main_body .main_boxes img.gotomain,
    html.mobile-price-calc #main_body .main2 img.gotomain,
    html.mobile-price-calc #main_body .sub_main_boxes2 img.gotomain {
        width: 36px !important;
        height: 28px !important;
        border-radius: 4px !important;
    }

    html.mobile-price-calc #main_body .main_boxes .headings p,
    html.mobile-price-calc #main_body .main2 .headings p,
    html.mobile-price-calc #main_body .sub_main_boxes2 .headings p {
        font-size: 8px !important;
        margin: 0 !important;
        line-height: 1.1 !important;
    }

    html.mobile-price-calc #main_body .main_boxes .headings span,
    html.mobile-price-calc #main_body .main2 .headings span,
    html.mobile-price-calc #main_body .sub_main_boxes2 .headings span,
    html.mobile-price-calc #main_body .product-name {
        font-size: 11px !important;
        line-height: 1.15 !important;
    }

    html.mobile-price-calc #main_body .sub_main_boxes2.newOp,
    html.mobile-price-calc #main_body .main_boxes .row {
        margin: 0 0 4px !important;
        border-radius: 0 0 8px 8px !important;
    }

    html.mobile-price-calc #main_body .sub_main_boxes2.newOp > div[style*="display: flex"],
    html.mobile-price-calc #main_body .sub_main_boxes2.newOp > div[style*="align-items"] {
        display: flex !important;
        flex-direction: column !important;
        gap: 2px !important;
        overflow: hidden !important;
    }

    /* Dimensions — dense 2-col chips, tiny height */
    html.mobile-price-calc #main_body .dimension_append,
    html.mobile-price-calc #main_body .dimension_append[style] {
        display: flex !important;
        flex-direction: column !important;
        gap: 2px !important;
        padding: 4px !important;
        margin: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        overflow: hidden !important;
        background: #f8fafc !important;
    }

    html.mobile-price-calc #main_body .dimension_append > div,
    html.mobile-price-calc #main_body .dimension_append > div[style] {
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        gap: 2px !important;
        width: 100% !important;
        margin: 0 !important;
    }

    html.mobile-price-calc #main_body .dimension_append > div > .MuiBox-root:only-child,
    html.mobile-price-calc #main_body .dimension_append > div > .css-2ghe9d:only-child {
        grid-column: 1 / -1 !important;
    }

    html.mobile-price-calc #main_body .dimension_append .MuiBox-root,
    html.mobile-price-calc #main_body .dimension_append .css-2ghe9d,
    html.mobile-price-calc #main_body .dimension_append [class*="css-"],
    html.mobile-price-calc #main_body .dimension_append .MuiBox-root[style],
    html.mobile-price-calc #main_body .dimension_append .css-2ghe9d[style] {
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100% !important;
        min-height: 0 !important;
        height: auto !important;
        margin: 0 !important;
        padding: 2px 4px !important;
        font-size: 9px !important;
        font-weight: 700 !important;
        line-height: 1.15 !important;
        border-radius: 4px !important;
        background: #fff !important;
        border: 1px solid #e2e8f0 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    /* Project Detail heading */
    html.mobile-price-calc #main_body .col-md-12.hide-on-collapse > h3,
    html.mobile-price-calc #main_body .col-md-12 > h3[style*="rgb(222"],
    html.mobile-price-calc #main_body h3[style*="background-color: rgb(222"] {
        margin: 0 0 3px !important;
        padding: 3px 6px !important;
        font-size: 9px !important;
        line-height: 1.1 !important;
        border-radius: 4px !important;
    }

    /* Service + Turnaround: side-by-side, compact (no full-width stack) */
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select),
    html.mobile-price-calc #main_body .col-md-12.hide-on-collapse > .row:has(select.shipping_service_select),
    html.mobile-price-calc #main_body .hide-on-collapse > .row:has(select.shipping_service_select),
    html.mobile-price-calc #main_body .row:has(select.shipping_service_select) {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: stretch !important;
        gap: 6px !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 0 4px !important;
        padding: 6px !important;
        background: #fff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 8px !important;
        overflow: visible !important;
        visibility: visible !important;
        height: auto !important;
        opacity: 1 !important;
        float: none !important;
        clear: both !important;
    }

    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select)::before,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select)::after,
    html.mobile-price-calc #main_body .row:has(select.shipping_service_select)::before,
    html.mobile-price-calc #main_body .row:has(select.shipping_service_select)::after {
        display: none !important;
        content: none !important;
    }

    /* Force BOTH columns to sit in one flex row (overrides width:100% stack rules) */
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > .col-md-6,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > .col-xs-6,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > .col-md-3,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > .col-xs-4,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-md-6"],
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-xs-6"],
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-md-3"],
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) > [class*="col-xs-4"],
    html.mobile-price-calc #main_body .row:has(select.shipping_service_select) > *:has(select.shipping_service_select),
    html.mobile-price-calc #main_body .row:has(select.shipping_service_select) > *:has(select.turnaroundtime),
    html.mobile-price-calc #main_body .row:has(select.shipping_service_select) > *:has(input.turnaroundtime),
    html.mobile-price-calc #main_body .row:has(select.shipping_service_select) > *:has(.turnaroundtime) {
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 0 !important;
        width: 50% !important;
        max-width: 50% !important;
        min-width: 0 !important;
        height: auto !important;
        overflow: visible !important;
        visibility: visible !important;
        opacity: 1 !important;
        float: none !important;
        clear: none !important;
        padding: 0 !important;
        margin: 0 !important;
        position: relative !important;
        left: auto !important;
        right: auto !important;
    }

    html.mobile-price-calc #main_body .row:has(select.shipping_service_select) label {
        display: block !important;
        font-size: 8px !important;
        font-weight: 700 !important;
        margin: 0 0 2px !important;
        line-height: 1.1 !important;
        color: #64748b !important;
        text-transform: uppercase !important;
    }

    html.mobile-price-calc #main_body select.shipping_service_select,
    html.mobile-price-calc #main_body select.turnaroundtime,
    html.mobile-price-calc #main_body input.turnaroundtime,
    html.mobile-price-calc #main_body .turnaroundtime {
        display: block !important;
        width: 100% !important;
        min-height: 28px !important;
        height: 28px !important;
        max-height: 28px !important;
        font-size: 10px !important;
        font-weight: 600 !important;
        padding: 2px 6px !important;
        margin: 0 !important;
        border-radius: 6px !important;
        visibility: visible !important;
        opacity: 1 !important;
        line-height: 1.2 !important;
        box-sizing: border-box !important;
    }

    /* Hide Snap / Short Flap only */
    html.mobile-price-calc #main_body .row:has(select.shipping_service_select) > .col-md-2.col-xs-2,
    html.mobile-price-calc #main_body .row:has(select.shipping_service_select) > .col-md-2.col-sm-2,
    html.mobile-price-calc #main_body .row:has(select.shipping_service_select) > div.col-md-2 {
        display: none !important;
        flex: 0 0 0 !important;
        width: 0 !important;
        max-width: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        overflow: hidden !important;
    }

    /* Project Name / SKU / Area row — denser */
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name),
    html.mobile-price-calc #main_body .col-md-12.hide-on-collapse > .row:has(input.project_name) {
        gap: 4px !important;
        padding: 6px !important;
        margin: 0 0 4px !important;
        border-radius: 8px !important;
    }

    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) label,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(select.shipping_service_select) label,
    html.mobile-price-calc #main_body .col-md-12.hide-on-collapse label {
        font-size: 8px !important;
        margin: 0 0 1px !important;
    }

    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) .form-control,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) input,
    html.mobile-price-calc #main_body .col-md-12.hide-on-collapse .form-control,
    html.mobile-price-calc #main_body .col-md-12.hide-on-collapse input.form-control,
    html.mobile-price-calc #main_body .col-md-12.hide-on-collapse select.form-control {
        height: 28px !important;
        min-height: 28px !important;
        max-height: 28px !important;
        font-size: 11px !important;
        padding: 2px 6px !important;
        border-radius: 6px !important;
    }

    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) .btn,
    html.mobile-price-calc #main_body .col-md-12 > .row:has(input.project_name) a.btn,
    html.mobile-price-calc #main_body .col-md-12.hide-on-collapse a.btn-success {
        min-height: 28px !important;
        height: 28px !important;
        padding: 0 6px !important;
        font-size: 9px !important;
        border-radius: 6px !important;
    }

    /* FAB */
    html.mobile-price-calc #waFabWrap,
    html.mobile-price-calc .wa-fab-wrap {
        bottom: 12px !important;
        right: 10px !important;
        z-index: 40 !important;
        transform: scale(0.8);
        transform-origin: bottom right;
    }

    /* Generic section gap kill */
    html.mobile-price-calc #main_body > hr {
        display: none !important;
        margin: 0 !important;
    }

    html.mobile-price-calc #main_body .table.fulltable > tbody > tr.count {
        margin-bottom: 6px !important;
    }

    /* =========================================================
       Project header actions: hide Share + Chat; show Quote V1/V2
       ========================================================= */
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .share-project-pricing-wrap,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .share-pricing-dropdown-wrap,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .share-project-pricing-ui,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .share-project-pricing-toggle-btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .spp-trigger-btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .chat-btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co a.chat-btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .btn-primary.chat-btn,
    html.mobile-price-calc #main_body .mobile-project-header__actions .share-project-pricing-wrap,
    html.mobile-price-calc #main_body .mobile-project-header__actions .share-project-pricing-ui,
    html.mobile-price-calc #main_body .mobile-project-header__actions .share-project-pricing-toggle-btn,
    html.mobile-price-calc #main_body .mobile-project-header__actions .spp-trigger-btn,
    html.mobile-price-calc #main_body .mobile-project-header__actions .chat-btn,
    html.mobile-price-calc #main_body h5 .share-project-pricing-wrap,
    html.mobile-price-calc #main_body h5 .share-project-pricing-ui,
    html.mobile-price-calc #main_body h5 .share-project-pricing-toggle-btn,
    html.mobile-price-calc #main_body h5 .spp-trigger-btn,
    html.mobile-price-calc #main_body h5 .chat-btn,
    html.mobile-price-calc #main_body h5 a.chat-btn {
        display: none !important;
        visibility: hidden !important;
        width: 0 !important;
        height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: hidden !important;
        pointer-events: none !important;
    }

    /* Quote V1 / V2 — keep visible & compact */
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .version-btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co a.version-btn,
    html.mobile-price-calc #main_body .mobile-project-header__actions .version-btn,
    html.mobile-price-calc #main_body h5 .version-btn,
    html.mobile-price-calc #main_body h5 a.version-btn {
        display: inline-flex !important;
        visibility: visible !important;
        align-items: center !important;
        justify-content: center !important;
        flex: 0 0 auto !important;
        width: auto !important;
        min-width: 36px !important;
        max-width: none !important;
        min-height: 26px !important;
        height: 26px !important;
        max-height: 26px !important;
        padding: 0 8px !important;
        margin: 0 4px 0 0 !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        line-height: 1 !important;
        border-radius: 999px !important;
        opacity: 1 !important;
        pointer-events: auto !important;
        overflow: visible !important;
        white-space: nowrap !important;
    }

    /* Old Quote — smaller chip */
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .old-quote-btn,
    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co button.old-quote-btn,
    html.mobile-price-calc #main_body .mobile-project-header__actions .old-quote-btn,
    html.mobile-price-calc #main_body h5 .old-quote-btn,
    html.mobile-price-calc #main_body h5 button.old-quote-btn,
    html.mobile-price-calc #main_body .dropdown .old-quote-btn {
        display: inline-flex !important;
        visibility: visible !important;
        align-items: center !important;
        justify-content: center !important;
        flex: 0 0 auto !important;
        width: auto !important;
        min-width: 0 !important;
        max-width: none !important;
        min-height: 20px !important;
        height: 20px !important;
        max-height: 20px !important;
        padding: 0 6px !important;
        margin: 0 3px 0 0 !important;
        font-size: 9px !important;
        font-weight: 700 !important;
        line-height: 1 !important;
        border-radius: 999px !important;
        opacity: 1 !important;
        pointer-events: auto !important;
        overflow: hidden !important;
        white-space: nowrap !important;
    }

    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .dropdown:has(.old-quote-btn),
    html.mobile-price-calc #main_body h5 .dropdown:has(.old-quote-btn),
    html.mobile-price-calc #main_body .mobile-project-header__actions .dropdown:has(.old-quote-btn) {
        display: inline-flex !important;
        vertical-align: middle !important;
        margin: 0 !important;
    }

    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .version-btn .voyager-eye,
    html.mobile-price-calc #main_body h5 .version-btn .voyager-eye {
        font-size: 11px !important;
        margin-right: 3px !important;
    }

    html.mobile-price-calc #main_body .MuiBox-root.css-1opm0co .old-quote-btn .voyager-eye,
    html.mobile-price-calc #main_body h5 .old-quote-btn .voyager-eye,
    html.mobile-price-calc #main_body .old-quote-btn .voyager-eye,
    html.mobile-price-calc #main_body .old-quote-btn .caret,
    html.mobile-price-calc #main_body .old-quote-btn .dpropen {
        font-size: 8px !important;
        margin-right: 2px !important;
        margin-left: 2px !important;
        border-top-width: 5px !important;
        border-left-width: 4px !important;
        border-right-width: 4px !important;
    }

    /* Project header actions row — only quote chips remain */
    html.mobile-price-calc #main_body .mobile-project-header__actions,
    html.mobile-price-calc #main_body .MuiBox-root.css-70qvj9 > h5,
    html.mobile-price-calc #main_body .mobile-project-header__title {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 4px !important;
    }

    /* =========================================================
       Hide USA pricing reason alerts
       ========================================================= */
    html.mobile-price-calc #main_body table.asad tr:has(td[style*="fff3cd"]),
    html.mobile-price-calc #main_body table.asad tr:has(td[style*="#fff3cd"]),
    html.mobile-price-calc #main_body table.asad tr:has(td[style*="ffc107"]),
    html.mobile-price-calc #main_body table.asad tr.mobile-usa-reason-row,
    html.mobile-price-calc #main_body .alert.alert-warning:has(ul),
    html.mobile-price-calc #main_body table.asad td[style*="fff3cd"],
    html.mobile-price-calc #main_body table.asad td[style*="#fff3cd"] {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        max-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 none !important;
        overflow: hidden !important;
        pointer-events: none !important;
    }

    /* =========================================================
       Selected Tiers — compact pill row (fixed + compressed)
       ========================================================= */
    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper),
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade),
    html.mobile-price-calc #main_body table.asad tr.hide-on-collapse:has(.tier-checkbox-wrapper),
    html.mobile-price-calc #main_body table.asad tr.hide-on-collapse:has(input.tier-checkbox-cascade) {
        display: table-row !important;
        visibility: visible !important;
        height: auto !important;
        max-height: none !important;
        overflow: visible !important;
        position: static !important;
        left: auto !important;
        pointer-events: auto !important;
        background: transparent !important;
        border: 0 none !important;
        margin: 0 0 4px !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) > td,
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade) > td {
        padding: 4px !important;
        background: #f1f5f9 !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 8px !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) .col-md-12,
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade) .col-md-12 {
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
        float: none !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) .row,
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade) .row {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        justify-content: flex-start !important;
        gap: 4px !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    /* Label column — tight, don't steal width from chips */
    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) .col-md-6-xs-6,
    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) .col-sm-6,
    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) [class*="col-md-6"],
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade) .col-md-6-xs-6,
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade) .col-sm-6,
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade) [class*="col-md-6"] {
        flex: 0 0 52px !important;
        width: 52px !important;
        max-width: 52px !important;
        min-width: 52px !important;
        padding: 0 !important;
        margin: 0 !important;
        float: none !important;
        overflow: hidden !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) h3,
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade) h3 {
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        letter-spacing: normal !important;
        text-transform: uppercase !important;
        color: #475569 !important;
        line-height: 1.2 !important;
        white-space: normal !important;
        text-align: left !important;
        justify-content: flex-start !important;
        font-stretch: normal !important;
        transform: none !important;
        -webkit-text-size-adjust: 100% !important;
    }

    html.mobile-price-calc #main_body table.asad .tier-checkbox-wrapper,
    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) .col-md-2,
    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) .col-xs-2,
    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) .col-sm-2,
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade) .col-md-2,
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade) .col-xs-2 {
        flex: 1 1 0 !important;
        width: auto !important;
        max-width: none !important;
        min-width: 0 !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
        background: transparent !important;
        border: 0 none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        overflow: visible !important;
        display: flex !important;
        align-items: center !important;
        justify-content: stretch !important;
    }

    /* Kill auto T1/T2/T3 ::before badges on Selected Tiers chips */
    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) .row > .col-md-2::before,
    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) .row > .col-xs-2::before,
    html.mobile-price-calc #main_body table.asad tr:has(.tier-checkbox-wrapper) .tier-checkbox-wrapper::before,
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade) .row > .col-md-2::before,
    html.mobile-price-calc #main_body table.asad tr:has(input.tier-checkbox-cascade) .row > .col-xs-2::before {
        content: none !important;
        display: none !important;
        margin: 0 !important;
        padding: 0 !important;
        height: 0 !important;
        font-size: 0 !important;
    }

    html.mobile-price-calc #main_body table.asad .tier-checkbox-container {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 100% !important;
        margin: 0 !important;
        position: relative !important;
        cursor: pointer !important;
        -webkit-tap-highlight-color: transparent;
    }

    html.mobile-price-calc #main_body table.asad .tier-checkbox-cascade {
        position: absolute !important;
        opacity: 0 !important;
        width: 1px !important;
        height: 1px !important;
        margin: 0 !important;
        /* keep inside label hit-area; label click still toggles */
        pointer-events: none !important;
    }

    html.mobile-price-calc #main_body table.asad .tier-checkbox-label {
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px !important;
        width: 100% !important;
        min-width: 0 !important;
        min-height: 26px !important;
        height: 26px !important;
        max-height: 26px !important;
        padding: 0 8px !important;
        border-radius: 999px !important;
        border: 1.5px solid #cbd5e1 !important;
        background: #fff !important;
        color: #1e293b !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06) !important;
        overflow: hidden !important;
        position: relative !important;
        transform: none !important;
        font-stretch: normal !important;
        -webkit-text-size-adjust: 100% !important;
        box-sizing: border-box !important;
    }

    /* Kill desktop centered tick (master.css) that overlaps T1/T2 text */
    html.mobile-price-calc #main_body table.asad .tier-checkbox-label::after,
    html.mobile-price-calc #main_body table.asad .tier-checkbox-cascade:checked + .tier-checkbox-label::after {
        content: none !important;
        display: none !important;
        background: none !important;
        width: 0 !important;
        height: 0 !important;
    }

    /* Tick slot always reserved — checked/unchecked size stays same */
    html.mobile-price-calc #main_body table.asad .tier-checkbox-label::before {
        content: '' !important;
        display: inline-block !important;
        width: 11px !important;
        height: 11px !important;
        flex: 0 0 11px !important;
        position: static !important;
        left: auto !important;
        top: auto !important;
        transform: none !important;
        margin: 0 !important;
        opacity: 0 !important;
        visibility: hidden !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='11' height='11' viewBox='0 0 24 24'%3E%3Cpath fill='white' d='M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z'/%3E%3C/svg%3E") !important;
        background-size: contain !important;
        background-position: center !important;
        background-repeat: no-repeat !important;
    }

    html.mobile-price-calc #main_body table.asad .tier-checkbox-cascade:checked + .tier-checkbox-label::before {
        display: inline-block !important;
        opacity: 1 !important;
        visibility: visible !important;
    }

    html.mobile-price-calc #main_body table.asad .tier-checkbox-label-text {
        display: inline-block !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        letter-spacing: 0.02em !important;
        line-height: 1.2 !important;
        color: inherit !important;
        white-space: nowrap !important;
        position: relative !important;
        z-index: 1 !important;
        font-stretch: normal !important;
        transform: none !important;
        -webkit-text-size-adjust: 100% !important;
        text-rendering: optimizeLegibility !important;
    }

    html.mobile-price-calc #main_body table.asad .tier-checkbox-cascade:checked + .tier-checkbox-label {
        background: linear-gradient(180deg, #1f6f8b 0%, #155e75 100%) !important;
        border-color: #155e75 !important;
        color: #fff !important;
        box-shadow: 0 2px 5px rgba(31, 111, 139, 0.3) !important;
        min-height: 26px !important;
        height: 26px !important;
        max-height: 26px !important;
        padding: 0 8px !important;
    }

    html.mobile-price-calc #main_body table.asad .tier-checkbox-container:active .tier-checkbox-label {
        transform: scale(0.97);
    }

    /* Ensure whole pill is tappable */
    html.mobile-price-calc #main_body table.asad .tier-checkbox-container,
    html.mobile-price-calc #main_body table.asad .tier-checkbox-label,
    html.mobile-price-calc #main_body table.asad .tier-checkbox-label-text {
        cursor: pointer !important;
        -webkit-tap-highlight-color: transparent;
        user-select: none !important;
    }

    /* =========================================================
       Production Country — compact flag chips (no T1/T2 badges)
       ========================================================= */
    html.mobile-price-calc #main_body table.asad tr.suggested .col-md-2 > img[src*="images/"],
    html.mobile-price-calc #main_body table.asad tr.suggested .col-xs-2 > img[src*="images/"],
    html.mobile-price-calc #main_body table.asad tr.suggested img[alt="USA"],
    html.mobile-price-calc #main_body table.asad tr.suggested img[alt="CHINA"],
    html.mobile-price-calc #main_body table.asad tr.suggested img[src*="/images/"] {
        display: block !important;
        width: 24px !important;
        height: 16px !important;
        object-fit: cover !important;
        margin: 3px auto 0 !important;
        border-radius: 3px !important;
        border: 1px solid rgba(15, 23, 42, 0.12) !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.1) !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.country) > td {
        padding: 4px !important;
        background: #f1f5f9 !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 8px !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.country) .col-md-12 {
        width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
        float: none !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.country) .row {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        gap: 4px !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.country) [class*="col-md-6"],
    html.mobile-price-calc #main_body table.asad tr:has(input.country) .col-md-6-xs-6,
    html.mobile-price-calc #main_body table.asad tr:has(input.country) .col-sm-6 {
        flex: 0 0 58px !important;
        width: 58px !important;
        max-width: 58px !important;
        min-width: 58px !important;
        padding: 0 !important;
        margin: 0 !important;
        float: none !important;
        overflow: hidden !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.country) h3 {
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
        font-size: 9px !important;
        font-weight: 800 !important;
        letter-spacing: 0.02em !important;
        text-transform: uppercase !important;
        color: #64748b !important;
        line-height: 1.15 !important;
        white-space: normal !important;
        text-align: left !important;
        justify-content: flex-start !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.country) .col-md-2,
    html.mobile-price-calc #main_body table.asad tr:has(input.country) .col-xs-2,
    html.mobile-price-calc #main_body table.asad tr:has(input.country) .col-sm-2 {
        flex: 1 1 0 !important;
        width: auto !important;
        max-width: none !important;
        min-width: 0 !important;
        float: none !important;
        padding: 0 !important;
        margin: 0 !important;
        background: transparent !important;
        border: 0 none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        overflow: visible !important;
    }

    /* Remove false T1/T2 badges above country flags */
    html.mobile-price-calc #main_body table.asad tr:has(input.country) .row > .col-md-2::before,
    html.mobile-price-calc #main_body table.asad tr:has(input.country) .row > .col-xs-2::before,
    html.mobile-price-calc #main_body table.asad tr:has(input.country) .row > .col-sm-2::before {
        content: none !important;
        display: none !important;
        margin: 0 !important;
        height: 0 !important;
        font-size: 0 !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.country) label {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        width: 100% !important;
        min-height: 34px !important;
        height: 34px !important;
        max-height: 34px !important;
        margin: 0 !important;
        padding: 0 8px !important;
        border-radius: 8px !important;
        border: 1.5px solid #cbd5e1 !important;
        background: #fff !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05) !important;
        cursor: pointer !important;
        -webkit-tap-highlight-color: transparent;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.country) input.country {
        width: 15px !important;
        height: 15px !important;
        min-width: 15px !important;
        margin: 0 !important;
        flex: 0 0 auto !important;
        accent-color: #1f6f8b !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.country) label img,
    html.mobile-price-calc #main_body table.asad tr:has(input.country) img.flagchina {
        width: 36px !important;
        height: 22px !important;
        max-width: 36px !important;
        object-fit: cover !important;
        margin: 0 !important;
        border-radius: 3px !important;
        border: 1px solid rgba(15, 23, 42, 0.12) !important;
        box-shadow: none !important;
        flex: 0 0 auto !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.country) label:has(input.country:checked) {
        border-color: #1f6f8b !important;
        background: #e8f4f8 !important;
        box-shadow: 0 0 0 2px rgba(31, 111, 139, 0.16) !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.country) label:active {
        transform: scale(0.98);
    }

    /* Total Price row — tighter under Selected Tiers */
    html.mobile-price-calc #main_body table.asad tr:has(input.total-price) > td,
    html.mobile-price-calc #main_body table.asad tr:has(h3[data-tooltip-group="total-price"]) > td {
        padding-top: 2px !important;
    }

    html.mobile-price-calc #main_body table.asad tr:has(input.total-price) h3,
    html.mobile-price-calc #main_body table.asad tr:has(h3[data-tooltip-group="total-price"]) h3 {
        font-size: 12px !important;
        font-weight: 700 !important;
        letter-spacing: normal !important;
        line-height: 1.25 !important;
        padding: 0 !important;
        margin: 0 !important;
        font-stretch: normal !important;
        transform: none !important;
        -webkit-text-size-adjust: 100% !important;
    }

    /* =========================================================
       Hide Startup Charges + Shipment cost rows (always)
       ========================================================= */
    html.mobile-price-calc #main_body table.asad tr.shipment-cost-unit-tr,
    html.mobile-price-calc #main_body table.asad tr:has(input.shipment-per-unit-1),
    html.mobile-price-calc #main_body table.asad tr:has(input.shipment-per-unit-2),
    html.mobile-price-calc #main_body table.asad tr:has(input.shipment-cost),
    html.mobile-price-calc #main_body table.asad tr:has(input.shipment-cost-unit),
    html.mobile-price-calc #main_body table.asad tr:has(input.shipment-cost-per-kg),
    html.mobile-price-calc #main_body table.asad tr:has(input.total_shipment_cost),
    html.mobile-price-calc #main_body table.asad tr:has(input.shipment_weight),
    html.mobile-price-calc #main_body table.asad tr.mobile-hide-startup-row,
    html.mobile-price-calc #main_body table.asad tr.mobile-hide-shipment-row {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        max-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 none !important;
        overflow: hidden !important;
        pointer-events: none !important;
    }

    /* =========================================================
       Create Quote + Send to CEO — side-by-side flex
       ========================================================= */
    html.mobile-price-calc .mobile-pricing-sticky-actions {
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
        padding: 8px !important;
    }

    html.mobile-price-calc .mobile-pricing-sticky-actions .form-group {
        width: 100% !important;
        margin: 0 !important;
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 6px !important;
    }

    html.mobile-price-calc .mobile-pricing-sticky-actions #pricing-submit-area {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: stretch !important;
        justify-content: space-between !important;
        gap: 8px !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        float: none !important;
    }

    html.mobile-price-calc .mobile-pricing-sticky-actions #pricing-submit-area > .btn,
    html.mobile-price-calc .mobile-pricing-sticky-actions #pricing-submit-area > button.save {
        flex: 1 1 0 !important;
        width: auto !important;
        max-width: none !important;
        min-width: 0 !important;
        margin: 0 !important;
        min-height: 38px !important;
        height: auto !important;
        padding: 8px 6px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
        white-space: normal !important;
        text-align: center !important;
        border-radius: 8px !important;
    }
</style>
<script>
    document.documentElement.classList.add('mobile-price-calc');
    document.documentElement.classList.add('mobile-pricing-details-collapsed');
    document.addEventListener('DOMContentLoaded', function () {
        document.body.classList.add('mobile-price-calc');
        document.body.classList.add('mobile-pricing-details-collapsed');

        // Create Quote + Send to CEO side-by-side
        (function flexSubmitButtons() {
            var area = document.getElementById('pricing-submit-area');
            if (!area) return;
            area.style.setProperty('display', 'flex', 'important');
            area.style.setProperty('flex-direction', 'row', 'important');
            area.style.setProperty('flex-wrap', 'nowrap', 'important');
            area.style.setProperty('align-items', 'stretch', 'important');
            area.style.setProperty('gap', '8px', 'important');
            area.style.setProperty('width', '100%', 'important');
            area.querySelectorAll('button, .btn').forEach(function (btn) {
                btn.style.setProperty('flex', '1 1 0', 'important');
                btn.style.setProperty('width', 'auto', 'important');
                btn.style.setProperty('min-width', '0', 'important');
                btn.style.setProperty('margin', '0', 'important');
            });
        })();

        // Hide Share Project + Chat; keep Quote V1/V2 (Q1/Q2) visible
        (function tuneProjectHeaderActions() {
            var hideSel = [
                '#main_body .share-project-pricing-wrap',
                '#main_body .share-pricing-dropdown-wrap',
                '#main_body .share-project-pricing-ui',
                '#main_body .share-project-pricing-toggle-btn',
                '#main_body .spp-trigger-btn',
                '#main_body .chat-btn',
                '#main_body a.chat-btn'
            ].join(',');
            document.querySelectorAll(hideSel).forEach(function (el) {
                el.style.setProperty('display', 'none', 'important');
                el.style.setProperty('visibility', 'hidden', 'important');
                el.style.setProperty('pointer-events', 'none', 'important');
            });
            document.querySelectorAll('#main_body .version-btn, #main_body a.version-btn, #main_body .old-quote-btn').forEach(function (btn) {
                btn.style.setProperty('display', 'inline-flex', 'important');
                btn.style.setProperty('visibility', 'visible', 'important');
                btn.style.setProperty('opacity', '1', 'important');
                btn.style.setProperty('pointer-events', 'auto', 'important');
                // Short label: "Quote V1" → "Q1"
                if (btn.classList.contains('version-btn') && !btn.dataset.qLabelSet) {
                    var m = (btn.textContent || '').match(/V\s*(\d+)/i);
                    if (m) {
                        var eye = btn.querySelector('.voyager-eye');
                        btn.textContent = '';
                        if (eye) btn.appendChild(eye);
                        btn.appendChild(document.createTextNode(' Q' + m[1]));
                        btn.dataset.qLabelSet = '1';
                    }
                }
                // Short label: "Old Quote" → "Old" + keep caret
                if (btn.classList.contains('old-quote-btn') && !btn.dataset.oldLabelSet) {
                    var eye2 = btn.querySelector('.voyager-eye');
                    var caret = btn.querySelector('.caret, .dpropen');
                    btn.textContent = '';
                    if (eye2) btn.appendChild(eye2);
                    btn.appendChild(document.createTextNode(' Old'));
                    if (caret) btn.appendChild(caret);
                    btn.dataset.oldLabelSet = '1';
                    btn.style.setProperty('height', '20px', 'important');
                    btn.style.setProperty('min-height', '20px', 'important');
                    btn.style.setProperty('max-height', '20px', 'important');
                    btn.style.setProperty('font-size', '9px', 'important');
                    btn.style.setProperty('padding', '0 6px', 'important');
                }
            });
        })();

        // Hide USA pricing "reason" yellow alerts
        (function hideUsaReasonAlerts() {
            document.querySelectorAll('#main_body table.asad td').forEach(function (td) {
                var bg = (td.getAttribute('style') || '').toLowerCase();
                var text = (td.textContent || '').toLowerCase();
                var isReason = bg.indexOf('fff3cd') !== -1
                    || bg.indexOf('ffc107') !== -1
                    || text.indexOf('usa price not available') !== -1
                    || (td.querySelector('ul') && text.indexOf('usa') !== -1 && text.length < 800);
                if (!isReason) return;
                var tr = td.closest('tr');
                if (!tr) return;
                tr.classList.add('mobile-usa-reason-row');
                tr.style.setProperty('display', 'none', 'important');
            });
            document.querySelectorAll('#main_body .alert.alert-warning').forEach(function (el) {
                var t = (el.textContent || '').toLowerCase();
                if (t.indexOf('usa') !== -1 || el.querySelector('ul')) {
                    el.style.setProperty('display', 'none', 'important');
                }
            });
        })();

        // Hide Startup Charges + Shipment rows (label-based + class-based)
        (function hideStartupAndShipmentRows() {
            document.querySelectorAll('#main_body table.asad tr').forEach(function (tr) {
                var h3 = tr.querySelector('h3');
                var label = ((h3 && h3.textContent) || '').toLowerCase().replace(/\s+/g, ' ');
                var isStartup = label.indexOf('startup') !== -1;
                var isShipment = label.indexOf('shipment') !== -1
                    || tr.classList.contains('shipment-cost-unit-tr')
                    || !!tr.querySelector('input.shipment-cost, input.shipment-per-unit-1, input.shipment-cost-unit, input.shipment-cost-per-kg, input.total_shipment_cost, input.shipment_weight');
                if (!isStartup && !isShipment) return;
                tr.classList.add(isStartup ? 'mobile-hide-startup-row' : 'mobile-hide-shipment-row');
                tr.style.setProperty('display', 'none', 'important');
            });
        })();

        // Selected Tiers: short labels T1/T2/T3 + force chip layout
        document.querySelectorAll('#main_body .tier-checkbox-label-text').forEach(function (el) {
            var m = (el.textContent || '').match(/(\d+)/);
            if (m) el.textContent = 'T' + m[1];
        });
        document.querySelectorAll('#main_body table.asad tr:has(.tier-checkbox-wrapper), #main_body table.asad tr:has(input.tier-checkbox-cascade)').forEach(function (tr) {
            var h3 = tr.querySelector('h3');
            if (h3) h3.textContent = 'Tiers';
            var row = tr.querySelector('.row');
            if (row) {
                row.style.setProperty('display', 'flex', 'important');
                row.style.setProperty('flex-wrap', 'nowrap', 'important');
                row.style.setProperty('align-items', 'center', 'important');
                row.style.setProperty('gap', '4px', 'important');
            }
            tr.querySelectorAll('.tier-checkbox-wrapper, .col-md-2, .col-xs-2').forEach(function (col) {
                if (!col.querySelector('.tier-checkbox-cascade')) return;
                col.style.setProperty('flex', '1 1 0', 'important');
                col.style.setProperty('min-width', '0', 'important');
                col.style.setProperty('padding', '0', 'important');
                col.style.setProperty('overflow', 'visible', 'important');
            });
            tr.querySelectorAll('.tier-checkbox-label').forEach(function (lab) {
                lab.style.setProperty('display', 'inline-flex', 'important');
                lab.style.setProperty('width', '100%', 'important');
                lab.style.setProperty('height', '26px', 'important');
                lab.style.setProperty('min-height', '26px', 'important');
                lab.style.setProperty('max-height', '26px', 'important');
                lab.style.setProperty('padding', '0 8px', 'important');
                lab.style.setProperty('gap', '4px', 'important');
                lab.style.setProperty('visibility', 'visible', 'important');
                lab.style.setProperty('opacity', '1', 'important');
                lab.style.setProperty('transform', 'none', 'important');
            });
            tr.querySelectorAll('.tier-checkbox-label-text').forEach(function (txt) {
                txt.style.setProperty('font-size', '11px', 'important');
                txt.style.setProperty('font-weight', '700', 'important');
                txt.style.setProperty('letter-spacing', '0.02em', 'important');
                txt.style.setProperty('line-height', '1.2', 'important');
                txt.style.setProperty('transform', 'none', 'important');
                txt.style.setProperty('display', 'inline-block', 'important');
            });
        });

        // Production Country: compact row, strip T badges via class
        document.querySelectorAll('#main_body table.asad tr:has(input.country)').forEach(function (tr) {
            tr.classList.add('mobile-prod-country-row');
            var h3 = tr.querySelector('h3');
            if (h3) h3.textContent = 'Country';
            var row = tr.querySelector('.row');
            if (row) {
                row.style.setProperty('display', 'flex', 'important');
                row.style.setProperty('flex-wrap', 'nowrap', 'important');
                row.style.setProperty('align-items', 'center', 'important');
                row.style.setProperty('gap', '4px', 'important');
            }
            tr.querySelectorAll('label').forEach(function (lab) {
                lab.style.setProperty('display', 'flex', 'important');
                lab.style.setProperty('flex-direction', 'row', 'important');
                lab.style.setProperty('align-items', 'center', 'important');
                lab.style.setProperty('height', '34px', 'important');
                lab.style.setProperty('min-height', '34px', 'important');
            });
        });

        // Strip desktop inline widths/margins that blow out dimension chips on mobile
        document.querySelectorAll('#main_body .dimension_append').forEach(function (wrap) {
            wrap.style.display = 'flex';
            wrap.style.flexDirection = 'column';
            wrap.style.width = '100%';
            wrap.style.maxWidth = '100%';
            wrap.style.marginTop = '0';
            wrap.style.marginLeft = '0';
            wrap.querySelectorAll('.MuiBox-root, .css-2ghe9d, [class*="css-"]').forEach(function (chip) {
                chip.style.width = '100%';
                chip.style.minWidth = '0';
                chip.style.maxWidth = '100%';
                chip.style.marginLeft = '0';
                chip.style.marginTop = '0';
            });
            wrap.querySelectorAll(':scope > div').forEach(function (row) {
                row.style.display = 'grid';
                row.style.width = '100%';
                row.style.maxWidth = '100%';
                row.style.margin = '0';
            });
        });

        // Ensure Select Service + Turnaround Time are side-by-side on mobile
        document.querySelectorAll('#main_body select.shipping_service_select').forEach(function (sel) {
            var row = sel.closest('.row');
            if (!row) return;
            row.classList.add('mobile-service-turnaround-row');
            row.classList.remove('hide');
            row.style.setProperty('display', 'flex', 'important');
            row.style.setProperty('flex-direction', 'row', 'important');
            row.style.setProperty('flex-wrap', 'nowrap', 'important');
            row.style.setProperty('align-items', 'stretch', 'important');
            row.style.setProperty('gap', '6px', 'important');
            row.style.setProperty('width', '100%', 'important');
            row.style.setProperty('padding', '6px', 'important');
            row.style.setProperty('margin', '0 0 4px 0', 'important');
            var parent = row.parentElement;
            if (parent) {
                parent.classList.remove('hide');
                parent.style.removeProperty('display');
            }
            Array.prototype.forEach.call(row.children, function (col) {
                if (!col || col.nodeType !== 1) return;
                var isService = !!col.querySelector('select.shipping_service_select');
                var isTurnaround = !!col.querySelector('select.turnaroundtime, input.turnaroundtime, .turnaroundtime');
                if (col.classList.contains('col-md-2') && !isService && !isTurnaround) {
                    col.style.setProperty('display', 'none', 'important');
                    return;
                }
                if (isService || isTurnaround) {
                    col.style.setProperty('display', 'flex', 'important');
                    col.style.setProperty('flex-direction', 'column', 'important');
                    col.style.setProperty('flex', '1 1 0', 'important');
                    col.style.setProperty('width', '50%', 'important');
                    col.style.setProperty('max-width', '50%', 'important');
                    col.style.setProperty('min-width', '0', 'important');
                    col.style.setProperty('float', 'none', 'important');
                    col.style.setProperty('padding', '0', 'important');
                    col.style.setProperty('margin', '0', 'important');
                }
            });
            row.querySelectorAll('select.shipping_service_select, select.turnaroundtime, input.turnaroundtime, .turnaroundtime').forEach(function (field) {
                field.style.setProperty('display', 'block', 'important');
                field.style.setProperty('width', '100%', 'important');
                field.style.setProperty('min-height', '28px', 'important');
                field.style.setProperty('height', '28px', 'important');
                field.style.setProperty('max-height', '28px', 'important');
                field.style.setProperty('font-size', '10px', 'important');
                field.style.setProperty('padding', '2px 6px', 'important');
            });
        });

        // Remove bold from company / sale rep values (was font-weight 600)
        document.querySelectorAll('#main_body .company-detail-plain-text, #main_body .company-detail-meta p').forEach(function (el) {
            el.style.setProperty('font-weight', '400', 'important');
        });

        // Hard-remove Quote No / Unit Price blocks (CSS alone was being overridden)
        document.querySelectorAll('#main_body .showDiv, #main_body .showdiv1, #main_body .showdiv2, #main_body .showdiv3').forEach(function (el) {
            el.remove();
        });
        document.querySelectorAll('#main_body .parentSingle .table.table-bordered, #main_body .suggested-parent-div .table.table-bordered').forEach(function (el) {
            var thText = (el.textContent || '').replace(/\s+/g, ' ');
            if (thText.indexOf('Quote No') !== -1 || thText.indexOf('Unit Price') !== -1) {
                el.remove();
            }
        });

        markMobilePricingDetailRows();
        injectMobilePricingDetailsToggles();
        injectMobileTierSelectButtons();

        refreshAllMobileFinishingUI();
        document.addEventListener('change', function (e) {
            var t = e.target;
            if (!t || !t.matches) return;
            if (t.matches('#main_body .parentdivmain input[type="checkbox"], #main_body .parentdivmain input[type="radio"], #main_body .parentdivmain2 input[type="checkbox"], #main_body .materialDropdown, #main_body .micron_dropdown, #main_body .mil')) {
                refreshAllMobileFinishingUI();
            }
        });
    });


    var MOBILE_PRICING_DETAIL_SELECTORS = [
        'input.weight_single',
        'input.shipment_weight',
        'input.shipment-cost-unit',
        'input.shipment-cost-per-kg',
        'input.total_shipment_cost',
        'input.product_cost_new',
        'input.product_cost_per_kg',
        'input.total_product_cost',
        'input.extra_price',
        'input.premium_percentage',
        'input.premium_amount',
        'input.final-cost',
        'input.old-suggested-unit-price',
        'input.old-final-cost',
        'input.old-total-price',
        'input.referral_unitprice',
        'input.referral_totalprice',
        'input.final_unit_price',
        'input.final_total_price',
        'input.credit_unit_price',
        'input.credit_charge_total',
        'input.final_unit_price_with_credit',
        'input.final_total_price_with_credit',
        'select.percentagemain'
    ];

    function markMobilePricingDetailRows() {
        document.querySelectorAll('#main_body table.asad tr').forEach(function (tr) {
            if (tr.classList.contains('usa-pricing-row') || tr.classList.contains('china-pricing-row')) {
                tr.classList.add('mobile-pricing-detail-row');
                return;
            }
            for (var i = 0; i < MOBILE_PRICING_DETAIL_SELECTORS.length; i++) {
                if (tr.querySelector(MOBILE_PRICING_DETAIL_SELECTORS[i])) {
                    tr.classList.add('mobile-pricing-detail-row');
                    return;
                }
            }
        });
        applyMobilePricingDetailsVisibility();
    }

    function applyMobilePricingDetailsVisibility() {
        var collapsed = document.documentElement.classList.contains('mobile-pricing-details-collapsed');
        document.querySelectorAll('#main_body table.asad tr.mobile-pricing-detail-row').forEach(function (tr) {
            // Never collapse the Selected Tiers row itself
            if (tr.querySelector('.tier-checkbox-wrapper, input.tier-checkbox-cascade')) {
                tr.style.removeProperty('display');
                tr.style.removeProperty('height');
                tr.style.removeProperty('margin');
                tr.style.removeProperty('padding');
                tr.style.removeProperty('border');
                return;
            }
            if (collapsed) {
                tr.style.setProperty('display', 'none', 'important');
                tr.style.setProperty('height', '0', 'important');
                tr.style.setProperty('margin', '0', 'important');
                tr.style.setProperty('padding', '0', 'important');
                tr.style.setProperty('border', 'none', 'important');
            } else {
                tr.style.removeProperty('display');
                tr.style.removeProperty('height');
                tr.style.removeProperty('margin');
                tr.style.removeProperty('padding');
                tr.style.removeProperty('border');
            }
        });
    }

    function injectMobilePricingDetailsToggles() {
        // Keep only ONE show/hide control per project table, ABOVE Selected Tiers
        document.querySelectorAll('#main_body .mobile-pricing-details-toggle-row').forEach(function (el) {
            el.remove();
        });

        document.querySelectorAll('#main_body table.asad').forEach(function (table) {
            var hasDetails = !!table.querySelector('tr.mobile-pricing-detail-row')
                || !!table.querySelector('tr:has(input.weight_single)')
                || !!table.querySelector('tr:has(input.referral_unitprice)')
                || !!table.querySelector('tr:has(input.credit_unit_price)')
                || !!table.querySelector('tr:has(input.credit_charge_total)');
            if (!hasDetails) return;

            // Prefer Selected Tiers row; fallback to Total Qty
            var tierRow = table.querySelector('tr:has(.tier-checkbox-wrapper), tr:has(input.tier-checkbox-cascade)');
            var qtyRow = table.querySelector('tr:has(h3[data-tooltip-group="total-qty"])');
            var anchorRow = tierRow || qtyRow;
            if (!anchorRow || !anchorRow.parentNode) return;

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mobile-pricing-details-toggle';
            var expanded = !document.documentElement.classList.contains('mobile-pricing-details-collapsed');
            btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            btn.innerHTML = '<span class="mobile-pricing-details-toggle__label">'
                + (expanded ? 'Hide pricing details' : 'Show pricing details')
                + '</span><span class="mobile-pricing-details-toggle__chevron">▼</span>';

            var wrap = document.createElement('tr');
            wrap.className = 'mobile-pricing-details-toggle-row';
            var td = document.createElement('td');
            td.appendChild(btn);
            wrap.appendChild(td);

            // Place toggle immediately BEFORE Selected Tiers
            anchorRow.parentNode.insertBefore(wrap, anchorRow);

            btn.addEventListener('click', function () {
                var collapsed = document.documentElement.classList.toggle('mobile-pricing-details-collapsed');
                document.body.classList.toggle('mobile-pricing-details-collapsed', collapsed);
                var isExpanded = !collapsed;
                document.querySelectorAll('#main_body .mobile-pricing-details-toggle').forEach(function (b) {
                    b.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
                    var label = b.querySelector('.mobile-pricing-details-toggle__label');
                    if (label) label.textContent = isExpanded ? 'Hide pricing details' : 'Show pricing details';
                });
                applyMobilePricingDetailsVisibility();
            });
        });

        applyMobilePricingDetailsVisibility();
    }

    function injectMobileTierSelectButtons() {
        document.querySelectorAll('#main_body table.asad').forEach(function (table) {
            var priceRow = table.querySelector('tr:has(input.total-unit-price)');
            if (!priceRow) return;

            var cells = priceRow.querySelectorAll('.row > .col-md-2, .row > .col-xs-2, .row > .col-sm-2');
            cells.forEach(function (cell, index) {
                if (cell.querySelector('.mobile-tier-select-btn')) return;
                if (!cell.querySelector('input.total-unit-price')) return;

                var tier = index + 1;
                var checkbox = table.querySelector(
                    'input.tier-checkbox-cascade[data-tier="' + tier + '"], input.tier-checkbox-cascade[value="' + tier + '"]'
                );

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'mobile-tier-select-btn';
                btn.setAttribute('data-tier', String(tier));
                btn.setAttribute('aria-pressed', checkbox && checkbox.checked ? 'true' : 'false');
                if (checkbox && checkbox.checked) btn.classList.add('is-active');
                btn.textContent = checkbox && checkbox.checked ? ('T' + tier + ' ✓') : ('T' + tier);

                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (!checkbox) return;
                    checkbox.checked = !checkbox.checked;
                    checkbox.dispatchEvent(new Event('change', { bubbles: true }));
                    btn.classList.toggle('is-active', checkbox.checked);
                    btn.setAttribute('aria-pressed', checkbox.checked ? 'true' : 'false');
                    btn.textContent = checkbox.checked ? ('T' + tier + ' ✓') : ('T' + tier);
                });

                cell.appendChild(btn);
            });
        });
    }

    function refreshAllMobileFinishingUI() {
        document.querySelectorAll('#main_body .processing_data_section').forEach(function (section) {
            updateMobileFinishingSummary(section);
        });
    }

    function ensureMobileFinishingSummary(section) {
        if (!section) return null;
        var el = section.querySelector(':scope > .mobile-finishing-summary');
        if (!el) {
            el = document.createElement('div');
            el.className = 'mobile-finishing-summary is-empty';
            el.innerHTML =
                '<div class="mobile-finishing-summary__meta mobile-finishing-summary__material-wrap">' +
                    '<span class="mobile-finishing-summary__label">Material</span>' +
                    '<span class="mobile-finishing-summary__material mobile-finishing-summary__text">—</span>' +
                    '<span class="mobile-finishing-summary__prev-material"></span>' +
                '</div>' +
                '<div class="mobile-finishing-summary__meta mobile-finishing-summary__thickness-wrap" hidden>' +
                    '<span class="mobile-finishing-summary__label">Thickness</span>' +
                    '<span class="mobile-finishing-summary__thickness mobile-finishing-summary__text">—</span>' +
                    '<span class="mobile-finishing-summary__prev-thickness"></span>' +
                '</div>' +
                '<div class="mobile-finishing-summary__block">' +
                    '<span class="mobile-finishing-summary__label">Selected Finishing</span>' +
                    '<span class="mobile-finishing-summary__text">No finishing selected</span>' +
                '</div>' +
                '<span class="mobile-finishing-summary__added"></span>' +
                '<span class="mobile-finishing-summary__removed"></span>';
            section.insertBefore(el, section.firstChild);
        }
        // Keep change-finish banner above the summary when present
        var changeBanner = section.querySelector(':scope > .mobile-finish-changes');
        if (changeBanner && el && changeBanner.nextElementSibling !== el) {
            section.insertBefore(changeBanner, el);
        }
        if (!el.querySelector('.mobile-finishing-summary__prev-thickness')) {
            var tw = el.querySelector('.mobile-finishing-summary__thickness-wrap');
            if (tw) {
                var prevT = document.createElement('span');
                prevT.className = 'mobile-finishing-summary__prev-thickness';
                tw.appendChild(prevT);
            }
        }
        return el;
    }

    function getDirectLabelText(label) {
        if (!label) return '';
        var parts = [];
        label.childNodes.forEach(function (n) {
            if (n.nodeType === 3) {
                parts.push(n.textContent);
            }
        });
        var text = parts.join('').replace(/\s+/g, ' ').trim();
        if (text) return text;
        return String(label.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function formatFinishingLabel(raw) {
        var text = String(raw || '').replace(/\s+/g, ' ').trim();
        if (!text) return '';
        var lower = text.toLowerCase();
        if (lower.indexOf('zipper') !== -1 && text.indexOf('(Zipper)') === -1) {
            text = text + '(Zipper)';
        }
        return text;
    }

    function buildChipLabel(box) {
        var label = box.querySelector(':scope > label');
        if (!label) return '';
        var raw = getDirectLabelText(label);
        var extras = [];
        box.querySelectorAll(':scope > .parentdivmain2 label').forEach(function (cl) {
            var ci = cl.querySelector('input[type="checkbox"], input[type="radio"]');
            if (ci && ci.checked) {
                var ct = getDirectLabelText(cl);
                if (ct) extras.push(ct);
            }
        });
        var valueInput = box.querySelector(':scope > .input_new.show, :scope > input.input_new:not(.hide)');
        if (valueInput && String(valueInput.value || '').trim() !== '') {
            extras.push(String(valueInput.value).trim());
        }
        var formatted = formatFinishingLabel(raw);
        if (!formatted) return '';
        if (extras.length) {
            formatted = formatted + ' (' + extras.join(', ') + ')';
        }
        return formatted;
    }

    function updateMobileFinishingSummary(section) {
        var summary = ensureMobileFinishingSummary(section);
        if (!summary) return;

        var materialEl = summary.querySelector('.mobile-finishing-summary__material');
        var prevMaterialEl = summary.querySelector('.mobile-finishing-summary__prev-material');
        var thicknessEl = summary.querySelector('.mobile-finishing-summary__thickness');
        var prevThicknessEl = summary.querySelector('.mobile-finishing-summary__prev-thickness');
        var textEl = summary.querySelector('.mobile-finishing-summary__block .mobile-finishing-summary__text');
        var addedEl = summary.querySelector('.mobile-finishing-summary__added');
        var removedEl = summary.querySelector('.mobile-finishing-summary__removed');

        // Server payload: finishes_changed + changed_finishings + material/thickness
        var changeData = {};
        try {
            changeData = JSON.parse(section.getAttribute('data-mobile-changes') || '{}') || {};
        } catch (e) {
            changeData = {};
        }
        var serverAdded = Array.isArray(changeData.add) ? changeData.add.slice() : [];
        var serverRemoved = Array.isArray(changeData.remove) ? changeData.remove.slice() : [];

        // Material
        var materialSelect = section.querySelector('.materialDropdown, select.board_id');
        var materialText = '—';
        if (materialSelect) {
            var opt = materialSelect.options[materialSelect.selectedIndex];
            if (opt && String(opt.text || '').trim()) {
                materialText = String(opt.text).replace(/\s+/g, ' ').trim();
            }
        }
        materialEl.textContent = materialText;

        // Previous / removed material
        var prevText = '';
        if (changeData.prev_material) {
            prevText = String(changeData.prev_material).replace(/\s+/g, ' ').trim();
        } else {
            var prevSelect = section.querySelector('select[readonly]');
            if (prevSelect) {
                var prevOpt = prevSelect.options[prevSelect.selectedIndex] || prevSelect.options[0];
                prevText = prevOpt ? String(prevOpt.text || '').replace(/\s+/g, ' ').trim() : '';
            }
        }
        if (prevText) {
            prevMaterialEl.classList.add('is-visible');
            prevMaterialEl.style.display = 'block';
            prevMaterialEl.textContent = 'Previous Material: ' + prevText;
            materialEl.style.color = '#15803d';
        } else {
            prevMaterialEl.classList.remove('is-visible');
            prevMaterialEl.style.display = 'none';
            prevMaterialEl.textContent = '';
            materialEl.style.color = '';
        }

        // Thickness — only for Mylor Bag (has .micron_dropdown)
        var thicknessWrap = summary.querySelector('.mobile-finishing-summary__thickness-wrap');
        if (!thicknessWrap && thicknessEl) {
            thicknessWrap = thicknessEl.closest('.mobile-finishing-summary__meta') || thicknessEl.parentElement;
            if (thicknessWrap) {
                thicknessWrap.classList.add('mobile-finishing-summary__thickness-wrap');
            }
        }
        var micronSelect = section.querySelector('.micron_dropdown, select.micro');
        var milInput = section.querySelector('input.mil');
        var isMylarBag = !!micronSelect;

        if (thicknessWrap) {
            if (isMylarBag) {
                thicknessWrap.hidden = false;
                thicknessWrap.style.display = '';
                summary.classList.add('has-thickness');
            } else {
                thicknessWrap.hidden = true;
                thicknessWrap.style.display = 'none';
                summary.classList.remove('has-thickness');
            }
        }

        if (isMylarBag && thicknessEl) {
            var micron = '';
            var mil = '';
            var mOpt = micronSelect.options[micronSelect.selectedIndex];
            if (mOpt && String(mOpt.value || '').trim() !== '') {
                micron = String(mOpt.text || mOpt.value).replace(/\s+/g, ' ').trim();
            }
            if (milInput && String(milInput.value || '').trim() !== '') {
                mil = String(milInput.value).replace(/\s+/g, ' ').trim();
            }
            if (micron || mil) {
                thicknessEl.textContent = [micron ? (micron + ' Micron') : '', mil ? (mil + ' Mil') : '']
                    .filter(Boolean)
                    .join(' / ');
            } else {
                thicknessEl.textContent = '—';
            }

            if (prevThicknessEl) {
                var oldTh = parseInt(changeData.old_thickness, 10) || 0;
                var currTh = parseInt(changeData.curr_thickness, 10) || 0;
                if (changeData.thickness_changed && oldTh) {
                    prevThicknessEl.classList.add('is-visible');
                    prevThicknessEl.style.display = 'block';
                    prevThicknessEl.textContent = 'Previous Thickness: ' + oldTh + ' Micron';
                    thicknessEl.style.color = '#15803d';
                } else {
                    prevThicknessEl.classList.remove('is-visible');
                    prevThicknessEl.style.display = 'none';
                    prevThicknessEl.textContent = '';
                    thicknessEl.style.color = '';
                }
            }
        } else if (thicknessEl) {
            thicknessEl.textContent = '';
            if (prevThicknessEl) {
                prevThicknessEl.classList.remove('is-visible');
                prevThicknessEl.style.display = 'none';
                prevThicknessEl.textContent = '';
            }
        }

        // Finishes: selected (current) / added (green) / removed (red)
        var selected = [];
        var added = serverAdded.slice();
        var removed = serverRemoved.slice();
        var seenSelected = {};
        var seenAdded = {};
        var seenRemoved = {};
        added.forEach(function (n) { seenAdded[String(n)] = true; });
        removed.forEach(function (n) { seenRemoved[String(n)] = true; });

        section.querySelectorAll('.parentdivmain > .checkbox').forEach(function (box) {
            var label = box.querySelector(':scope > label');
            var input = label ? label.querySelector('input[type="checkbox"], input[type="radio"]') : null;
            var isGreen = !!(label && label.classList.contains('green-color'));
            var isRed = !!(label && label.classList.contains('red-color'));
            var isChecked = !!(input && input.checked);
            var formatted = buildChipLabel(box);
            if (!formatted) return;

            if (isGreen && !seenAdded[formatted]) {
                seenAdded[formatted] = true;
                added.push(formatted);
            }
            if (isRed && !seenRemoved[formatted]) {
                seenRemoved[formatted] = true;
                removed.push(formatted);
            }

            if (isChecked && !isRed && !seenSelected[formatted]) {
                seenSelected[formatted] = true;
                selected.push(formatted);
            }
        });

        var thicknessText = thicknessEl ? String(thicknessEl.textContent || '') : '';
        if (selected.length || added.length || removed.length || materialText !== '—' || (thicknessText && thicknessText !== '—') || prevText) {
            summary.classList.remove('is-empty');
        } else {
            summary.classList.add('is-empty');
        }

        textEl.textContent = selected.length ? selected.join(' + ') : 'No finishing selected';

        if (added.length) {
            addedEl.classList.add('is-visible');
            addedEl.style.display = 'block';
            addedEl.textContent = 'Added: ' + added.join(' + ');
        } else {
            addedEl.classList.remove('is-visible');
            addedEl.style.display = 'none';
            addedEl.textContent = '';
        }

        if (removed.length) {
            removedEl.classList.add('is-visible');
            removedEl.style.display = 'block';
            removedEl.textContent = 'Removed: ' + removed.join(' + ');
        } else {
            removedEl.classList.remove('is-visible');
            removedEl.style.display = 'none';
            removedEl.textContent = '';
        }
    }

    document.addEventListener('click', function (e) {
        var toggle = e.target.closest('.logs-mobile-toggle');
        if (!toggle) return;

        var wrap = toggle.closest('.logs-mobile-wrap');
        if (!wrap) return;

        var body = wrap.querySelector('.logs-mobile-body');
        if (!body) return;

        var isCollapsed = wrap.classList.toggle('is-collapsed');
        if (isCollapsed) {
            body.setAttribute('hidden', '');
            toggle.setAttribute('aria-expanded', 'false');
        } else {
            body.removeAttribute('hidden');
            toggle.setAttribute('aria-expanded', 'true');
        }
    });
</script>
