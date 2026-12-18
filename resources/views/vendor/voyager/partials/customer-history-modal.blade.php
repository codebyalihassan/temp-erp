{{--
    Global Customer History / Conversations modal (developer role only; loaded from Voyager master).

    Usage — any tag, any page (developer only):
      <button class="open-customer-history"
        data-customer_zoho_id="6374..."
        data-customer_name="Acme"
        data-quote-id="12345">Conversations</button>

    data-customer_zoho_id = customers.zoho_ref_id
    data-quote-id = current ERP quote/query id (POST body; quote + projects forwarded upstream)
    Also accepts: data-customer-zoho-id / data-customer_name / data-customer-name / data-quote_id
--}}
@once
<style>
    .open-customer-history {
        cursor: pointer !important;
        pointer-events: auto !important;
        position: relative;
        z-index: 100;
    }
    /* Own overlay — price calculator / master hide .modal-backdrop globally */
    #customer-history-modal {
        z-index: 100050 !important;
        padding: 0 !important;
        position: fixed !important;
        top: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        left: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        margin: 0 !important;
        overflow-x: hidden !important;
        overflow-y: auto !important;
        background: rgba(15, 23, 42, 0.55) !important;
        -webkit-overflow-scrolling: touch;
    }
    #customer-history-modal.fade {
        opacity: 0;
        transition: opacity .15s linear;
    }
    #customer-history-modal.fade.in,
    #customer-history-modal.fade.show,
    #customer-history-modal.in,
    #customer-history-modal.show {
        display: block !important;
        opacity: 1 !important;
    }
    #customer-history-modal:not(.in):not(.show) {
        display: none !important;
        pointer-events: none !important;
    }
    #customer-history-modal .modal-dialog {
        position: relative !important;
        width: 96vw !important;
        max-width: 1180px !important;
        margin: 24px auto !important;
        left: auto !important;
        right: auto !important;
        top: auto !important;
        transform: none !important;
        float: none !important;
    }
    #customer-history-modal .modal-content {
        border: 0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 22px 60px rgba(15, 23, 42, 0.32);
        min-height: 420px;
    }
    #customer-history-modal .modal-header {
        background: linear-gradient(135deg, #0f766e 0%, #115e59 55%, #0e4f4a 100%);
        color: #fff;
        border: 0;
        padding: 16px 20px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }
    #customer-history-modal .modal-title {
        flex: 1;
        min-width: 0;
    }
    #customer-history-modal .ch-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
    #customer-history-modal .ch-reload-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, .16);
        border: 1px solid rgba(255, 255, 255, .4);
        color: #fff;
        border-radius: 8px;
        padding: 5px 10px;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.2;
        cursor: pointer;
    }
    #customer-history-modal .ch-reload-btn:hover {
        background: rgba(255, 255, 255, .28);
        color: #fff;
    }
    #customer-history-modal .ch-reload-icon {
        display: inline-block;
        transform-origin: center;
    }
    #customer-history-modal .ch-reload-btn.is-loading .ch-reload-icon {
        animation: ch-spin .8s linear infinite;
    }
    #customer-history-modal .modal-header .close {
        color: #fff;
        opacity: 1;
        text-shadow: none;
        font-size: 28px;
        float: none;
        margin: 0;
        line-height: 1;
        padding: 0;
    }
    #customer-history-modal .modal-title small {
        display: block;
        font-size: 12px;
        font-weight: 500;
        opacity: .85;
        margin-top: 2px;
    }
    #customer-history-modal .modal-body {
        padding: 0;
        background: #f1f5f9;
        max-height: calc(100vh - 120px);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    #customer-history-modal .ch-summary {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        padding: 12px 16px;
        background: #fff;
        border-bottom: 1px solid #e2e8f0;
    }
    #customer-history-modal .ch-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 999px;
        background: #ecfeff;
        color: #115e59;
        font-size: 12px;
        font-weight: 600;
    }
    #customer-history-modal .ch-chip.warm { background: #fff7ed; color: #c2410c; }
    #customer-history-modal .ch-chip.hot { background: #fef2f2; color: #b91c1c; }
    #customer-history-modal .ch-chip.cold { background: #eff6ff; color: #1d4ed8; }
    #customer-history-modal .ch-chip.positive { background: #ecfdf5; color: #047857; }
    #customer-history-modal .ch-chip.negative { background: #fef2f2; color: #b91c1c; }
    #customer-history-modal .ch-chip.neutral { background: #f1f5f9; color: #475569; }
    #customer-history-modal .ch-tabs {
        display: flex;
        gap: 0;
        background: #fff;
        border-bottom: 1px solid #e2e8f0;
        padding: 0 12px;
    }
    #customer-history-modal .ch-tab {
        border: 0;
        background: transparent;
        color: #64748b;
        font-weight: 700;
        font-size: 13px;
        padding: 12px 14px;
        border-bottom: 3px solid transparent;
        cursor: pointer;
    }
    #customer-history-modal .ch-tab.active {
        color: #0f766e;
        border-bottom-color: #0f766e;
    }
    #customer-history-modal .ch-panel {
        display: none;
        overflow-y: auto;
        flex: 1;
        padding: 14px 16px 20px;
        min-height: 320px;
    }
    #customer-history-modal .ch-panel.active { display: block; }
    #customer-history-modal .ch-panel[data-panel="conversations"] {
        background-color: #efeae2;
        background-image: radial-gradient(rgba(17, 27, 33, 0.045) 1px, transparent 1px);
        background-size: 16px 16px;
    }
    #customer-history-modal .ch-filters {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 0 0 12px;
        position: sticky;
        top: 0;
        background: #efeae2;
        z-index: 2;
    }
    #customer-history-modal .ch-filter-btn {
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #334155;
        border-radius: 8px;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
    #customer-history-modal .ch-filter-btn.active {
        background: #0f766e;
        border-color: #0f766e;
        color: #fff;
    }
    #customer-history-modal .ch-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    #customer-history-modal .ch-card h5 {
        margin: 0 0 8px;
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    #customer-history-modal .ch-card p,
    #customer-history-modal .ch-card li {
        font-size: 13px;
        color: #334155;
        line-height: 1.5;
    }
    #customer-history-modal .ch-card ul {
        margin: 0;
        padding-left: 18px;
    }
    #customer-history-modal .ch-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 12px;
    }
    /* Avoid HTML tables here — price calculator sets global td styles that overlap columns. */
    #customer-history-modal .ch-compare-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    #customer-history-modal .ch-compare-row {
        display: grid !important;
        grid-template-columns: 140px 1fr 1fr 120px;
        gap: 10px 14px;
        align-items: start;
        padding: 12px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fff !important;
        position: relative !important;
        float: none !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    #customer-history-modal .ch-compare-row > div {
        position: static !important;
        float: none !important;
        display: block !important;
        width: auto !important;
        max-width: 100% !important;
        min-width: 0 !important;
        background: transparent !important;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: anywhere !important;
        line-height: 1.45 !important;
        color: #334155;
        font-size: 12px;
    }
    #customer-history-modal .ch-compare-label {
        display: block;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: #94a3b8;
        margin-bottom: 4px;
    }
    #customer-history-modal .ch-compare-item {
        font-weight: 800 !important;
        color: #0f172a !important;
        font-size: 13px !important;
    }
    #customer-history-modal .ch-compare-status {
        text-align: right;
    }
    @media (max-width: 900px) {
        #customer-history-modal .ch-compare-row {
            grid-template-columns: 1fr;
        }
        #customer-history-modal .ch-compare-status {
            text-align: left;
        }
    }
    #customer-history-modal .ch-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }
    #customer-history-modal .ch-badge.match { background: #dcfce7; color: #166534; }
    #customer-history-modal .ch-badge.mismatch { background: #fee2e2; color: #991b1b; }
    #customer-history-modal .ch-badge.not_discussed,
    #customer-history-modal .ch-badge.not_in_quote { background: #fef3c7; color: #92400e; }
    #customer-history-modal .ch-followup {
        background: linear-gradient(180deg, #fffbeb 0%, #fff 100%);
        border-color: #fcd34d;
    }
    #customer-history-modal .ch-followup-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }
    #customer-history-modal .ch-followup-actions .btn {
        font-size: 12px;
        font-weight: 700;
    }
    #customer-history-modal .ch-pre {
        white-space: pre-wrap;
        word-break: break-word;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px;
        font-size: 12px;
        color: #334155;
        margin: 8px 0 0;
    }
    #customer-history-modal .ch-chat {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }
    #customer-history-modal .ch-bubble-row {
        display: flex;
        width: 100%;
    }
    #customer-history-modal .ch-bubble-row.inbound { justify-content: flex-start; }
    #customer-history-modal .ch-bubble-row.outbound { justify-content: flex-end; }
    #customer-history-modal .ch-bubble {
        max-width: min(720px, 88%);
        border-radius: 14px;
        padding: 10px 12px;
        border: 1px solid #e2e8f0;
        background: #fff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    #customer-history-modal .ch-bubble-row.outbound .ch-bubble {
        background: #ecfdf5;
        border-color: #a7f3d0;
    }
    #customer-history-modal .ch-bubble-row.inbound .ch-bubble {
        background: #fff;
        border-color: #e2e8f0;
    }
    #customer-history-modal .ch-bubble-meta {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        align-items: center;
        margin-bottom: 4px;
        font-size: 11px;
        color: #64748b;
        font-weight: 600;
    }
    #customer-history-modal .ch-type {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .02em;
        color: #fff;
    }
    #customer-history-modal .ch-type.call { background: #2563eb; }
    #customer-history-modal .ch-type.email { background: #7c3aed; }
    #customer-history-modal .ch-type.whatsapp { background: #16a34a; }
    #customer-history-modal .ch-type.sms { background: #0891b2; }
    #customer-history-modal .ch-type.note { background: #64748b; }
    #customer-history-modal .ch-type.salesiq { background: #0f766e; }
    #customer-history-modal .ch-type.other { background: #475569; }
    #customer-history-modal .ch-session {
        width: 100%;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    #customer-history-modal .ch-session-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 10px 14px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        font-size: 12px;
        color: #475569;
    }
    #customer-history-modal .ch-session-head strong { color: #0f172a; }
    #customer-history-modal .ch-route {
        padding: 8px 14px 0;
        font-size: 11px;
        color: #64748b;
    }
    #customer-history-modal .ch-thread {
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding: 12px 14px 14px;
    }
    #customer-history-modal .ch-turn {
        max-width: 92%;
        border-radius: 10px;
        padding: 8px 10px;
        border: 1px solid #e2e8f0;
        background: #fff;
    }
    #customer-history-modal .ch-turn.visitor { background: #f8fafc; align-self: flex-start; }
    #customer-history-modal .ch-turn.rep { background: #ecfdf5; border-color: #a7f3d0; align-self: flex-end; }
    #customer-history-modal .ch-turn.ai { background: #eff6ff; border-color: #bfdbfe; align-self: flex-start; }
    #customer-history-modal .ch-turn.system {
        align-self: center;
        max-width: 100%;
        background: transparent;
        border: 0;
        padding: 2px 8px;
        text-align: center;
        font-size: 11px;
        color: #64748b;
        font-style: italic;
    }
    #customer-history-modal .ch-turn-who {
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 3px;
    }
    #customer-history-modal .ch-turn.rep .ch-turn-who { color: #047857; }
    #customer-history-modal .ch-turn.ai .ch-turn-who { color: #1d4ed8; }
    #customer-history-modal .ch-turn-text {
        font-size: 13px;
        line-height: 1.5;
        color: #1e293b;
        white-space: pre-wrap;
        word-break: break-word;
    }
    #customer-history-modal .ch-fields {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 6px 12px;
        margin: 8px 0 0;
    }
    #customer-history-modal .ch-fields > div {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 6px 8px;
    }
    #customer-history-modal .ch-fields dt {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #64748b;
        margin: 0;
    }
    #customer-history-modal .ch-fields dd {
        margin: 2px 0 0;
        font-size: 13px;
        color: #0f172a;
        word-break: break-word;
    }
    #customer-history-modal .ch-mail { max-width: 100%; width: 100%; }
    #customer-history-modal .ch-mail .ch-content { font-size: 13.5px; line-height: 1.55; }
    #customer-history-modal .ch-subject {
        font-weight: 700;
        color: #0f172a;
        margin: 2px 0 4px;
        font-size: 12px;
    }
    #customer-history-modal .ch-content {
        font-size: 13px;
        color: #1e293b;
        white-space: pre-wrap;
        word-break: break-word;
        line-height: 1.45;
    }
    #customer-history-modal .ch-media {
        margin-top: 8px;
    }
    #customer-history-modal .ch-media img {
        max-width: 100%;
        max-height: 260px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }
    #customer-history-modal .ch-media a {
        font-size: 12px;
        font-weight: 700;
        color: #0f766e;
    }
    #customer-history-modal .ch-doc {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 220px;
        max-width: 280px;
        padding: 8px 10px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.72);
        text-decoration: none;
        color: #111b21;
        box-shadow: inset 0 0 0 1px rgba(17, 27, 33, 0.06);
    }
    #customer-history-modal .ch-doc-badge {
        flex: 0 0 auto;
        min-width: 36px;
        padding: 8px 4px;
        border-radius: 6px;
        background: #e53935;
        color: #fff;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .04em;
        text-align: center;
    }
    #customer-history-modal .ch-doc-name {
        min-width: 0;
        font-size: 13px;
        font-weight: 600;
        color: #111b21;
        word-break: break-all;
        line-height: 1.3;
    }
    #customer-history-modal .ch-wa-row {
        display: flex;
        width: 100%;
        margin: 1px 0;
    }
    #customer-history-modal .ch-wa-row.inbound { justify-content: flex-start; }
    #customer-history-modal .ch-wa-row.outbound { justify-content: flex-end; }
    #customer-history-modal .ch-wa-bubble {
        position: relative;
        max-width: min(420px, 82%);
        padding: 6px 8px 4px;
        border-radius: 8px;
        background: #fff;
        color: #111b21;
        box-shadow: 0 1px 0.5px rgba(11, 20, 26, 0.13);
        font-size: 14.2px;
        line-height: 1.35;
    }
    #customer-history-modal .ch-wa-row.outbound .ch-wa-bubble {
        background: #d9fdd3;
        border-top-right-radius: 0;
    }
    #customer-history-modal .ch-wa-row.inbound .ch-wa-bubble {
        border-top-left-radius: 0;
    }
    #customer-history-modal .ch-wa-row.outbound .ch-wa-bubble:after,
    #customer-history-modal .ch-wa-row.inbound .ch-wa-bubble:before {
        content: "";
        position: absolute;
        top: 0;
        width: 0;
        height: 0;
        border-style: solid;
    }
    #customer-history-modal .ch-wa-row.outbound .ch-wa-bubble:after {
        right: -8px;
        border-width: 0 0 10px 8px;
        border-color: transparent transparent transparent #d9fdd3;
    }
    #customer-history-modal .ch-wa-row.inbound .ch-wa-bubble:before {
        left: -8px;
        border-width: 0 8px 10px 0;
        border-color: transparent #fff transparent transparent;
    }
    #customer-history-modal .ch-wa-name {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 2px 8px;
        color: #027d53;
        font-size: 12.5px;
        font-weight: 700;
        padding: 0 4px 2px;
    }
    #customer-history-modal .ch-wa-phone {
        font-size: 11.5px;
        font-weight: 600;
        color: #667781;
    }
    #customer-history-modal .ch-wa-text {
        white-space: pre-wrap;
        word-break: break-word;
        padding: 1px 4px 0;
    }
    #customer-history-modal .ch-wa-foot {
        display: flex;
        justify-content: flex-end;
        margin-top: 2px;
        padding: 0 2px;
    }
    #customer-history-modal .ch-wa-time {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 11px;
        color: #667781;
        white-space: nowrap;
    }
    #customer-history-modal .ch-wa-ticks { letter-spacing: -2px; color: #8696a0; font-size: 12px; }
    #customer-history-modal .ch-wa-ticks.read { color: #53bdeb; }
    #customer-history-modal .ch-wa-ticks.fail { color: #e53935; letter-spacing: 0; font-weight: 800; }
    #customer-history-modal .ch-wa-photo-bubble { padding: 3px; }
    #customer-history-modal .ch-wa-photo { display: block; position: relative; }
    #customer-history-modal .ch-wa-photo img {
        display: block;
        width: auto;
        max-width: 320px;
        max-height: 360px;
        border-radius: 6px;
        background: #f0f2f5;
    }
    #customer-history-modal .ch-wa-photo-bubble .ch-wa-foot {
        position: absolute;
        right: 8px;
        bottom: 8px;
        margin: 0;
        padding: 1px 6px;
        border-radius: 8px;
        background: rgba(11, 20, 26, 0.45);
    }
    #customer-history-modal .ch-wa-photo-bubble .ch-wa-time,
    #customer-history-modal .ch-wa-photo-bubble .ch-wa-ticks { color: #fff; }
    #customer-history-modal .ch-wa-video {
        display: block;
        width: 280px;
        max-width: 100%;
        border-radius: 6px;
        background: #111;
    }
    #customer-history-modal .ch-wa-voice {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 230px;
        padding: 2px 2px 0;
    }
    #customer-history-modal .ch-wa-play {
        flex: 0 0 auto;
        width: 38px;
        height: 38px;
        border: 0;
        border-radius: 50%;
        background: #111b21;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
    }
    #customer-history-modal .ch-wa-wave {
        flex: 1;
        height: 24px;
        background-image:
            linear-gradient(#54656f, #54656f), linear-gradient(#54656f, #54656f),
            linear-gradient(#54656f, #54656f), linear-gradient(#54656f, #54656f),
            linear-gradient(#54656f, #54656f), linear-gradient(#54656f, #54656f),
            linear-gradient(#54656f, #54656f), linear-gradient(#54656f, #54656f);
        background-repeat: repeat-x;
        background-size: 3px 35%, 3px 70%, 3px 100%, 3px 50%, 3px 85%, 3px 40%, 3px 95%, 3px 60%;
        background-position: 0 100%, 7px 100%, 14px 100%, 21px 100%, 28px 100%, 35px 100%, 42px 100%, 49px 100%;
    }
    #customer-history-modal .ch-wa-dur {
        font-size: 12px;
        color: #667781;
        min-width: 34px;
    }
    #customer-history-modal .ch-wa-audio-el { display: none; }
    #customer-history-modal .ch-wa-call {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 240px;
        padding: 4px 2px 2px;
    }
    #customer-history-modal .ch-wa-call-icon {
        flex: 0 0 auto;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #fff;
        color: #111b21;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 1px 2px rgba(11, 20, 26, 0.12);
    }
    #customer-history-modal .ch-wa-call-copy {
        display: flex;
        flex-direction: column;
        flex: 1;
        min-width: 0;
    }
    #customer-history-modal .ch-wa-call-copy strong {
        font-size: 14.5px;
        font-weight: 600;
        color: #111b21;
    }
    #customer-history-modal .ch-wa-call-copy small {
        color: #667781;
        font-size: 12.5px;
    }
    #customer-history-modal .ch-wa-call .ch-wa-time { align-self: flex-end; }
    #customer-history-modal .ch-day {
        align-self: center;
        margin: 14px auto 8px;
        padding: 5px 12px;
        border-radius: 8px;
        background: #fff;
        color: #54656f;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0;
        box-shadow: 0 1px 0.5px rgba(11, 20, 26, 0.13);
    }
    #customer-history-modal .ch-empty,
    #customer-history-modal .ch-loading,
    #customer-history-modal .ch-error {
        text-align: center;
        padding: 64px 24px;
        color: #64748b;
        font-size: 14px;
        line-height: 1.5;
        min-height: 280px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    #customer-history-modal .ch-error { color: #b91c1c; }
    #customer-history-modal .ch-error-title {
        font-size: 16px;
        font-weight: 800;
        color: #991b1b;
    }
    #customer-history-modal .ch-error-detail {
        max-width: 640px;
        font-size: 12px;
        color: #64748b;
        word-break: break-word;
    }
    #customer-history-modal .ch-spinner {
        width: 34px;
        height: 34px;
        border: 3px solid #99f6e4;
        border-top-color: #0f766e;
        border-radius: 50%;
        animation: ch-spin .8s linear infinite;
    }
    @keyframes ch-spin { to { transform: rotate(360deg); } }
    @media print {
        .open-customer-history,
        #customer-history-modal { display: none !important; }
    }
</style>

<div class="modal fade" id="customer-history-modal" tabindex="-1" role="dialog" aria-labelledby="customerHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="customerHistoryModalLabel" style="margin:0;font-weight:700;">
                    <i class="voyager-chat"></i>
                    <span id="customer-history-name">Customer</span> — Customer 360
                    <small id="customer-history-subtitle">Conversations & AI analysis</small>
                </h4>
                <div class="ch-header-actions">
                    <button type="button" class="ch-reload-btn" id="customer-history-reload" title="Fetch Customer 360 again" aria-label="Reload">
                        <svg class="ch-reload-icon" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M17.65 6.35A7.95 7.95 0 0 0 12 4a8 8 0 1 0 7.75 10h-2.1A6 6 0 1 1 12 6a5.99 5.99 0 0 1 4.22 1.78L13 11h7V4l-2.35 2.35z"/></svg>
                        Reload
                    </button>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
            <div class="modal-body">
                <div id="customer-history-summary" class="ch-summary" style="display:none;"></div>
                <div id="customer-history-tabs" class="ch-tabs" style="display:none;">
                    <button type="button" class="ch-tab active" data-panel="insights">AI Insights</button>
                    <button type="button" class="ch-tab" data-panel="conversations">Conversations</button>
                </div>
                <div id="customer-history-insights" class="ch-panel" data-panel="insights"></div>
                <div id="customer-history-conversations" class="ch-panel" data-panel="conversations">
                    <div id="customer-history-filters" class="ch-filters" style="display:none;"></div>
                    <div id="customer-history-timeline" class="ch-chat">
                        <div class="ch-loading">Loading conversations…</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__customerHistoryModalBound) {
        return;
    }

    var historyApiUrl = @json(url('admin/customer-360'));
    var activeFilter = 'all';
    var activePanel = 'insights';
    var currentTimeline = [];
    var currentPayload = null;
    var historyRequest = null;
    var historyRequestSeq = 0;

    function bindCustomerHistoryModal($) {
        if (window.__customerHistoryModalBound) {
            return;
        }
        window.__customerHistoryModalBound = true;

        function readZohoId($el) {
            return $el.attr('data-customer_zoho_id')
                || $el.attr('data-customer-zoho-id')
                || $el.data('customer_zoho_id')
                || $el.data('customer-zoho-id')
                || $el.data('customerZohoId')
                || null;
        }

        function readCustomerName($el) {
            return $el.attr('data-customer_name')
                || $el.attr('data-customer-name')
                || $el.data('customer_name')
                || $el.data('customer-name')
                || $el.data('customerName')
                || 'Customer';
        }

        function readQuoteId($el) {
            return $el.attr('data-quote-id')
                || $el.attr('data-quote_id')
                || $el.data('quote-id')
                || $el.data('quote_id')
                || $el.data('quoteId')
                || null;
        }

        function escapeHtml(str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function parseTime(value) {
            if (value == null || value === '') return 0;
            if (typeof value === 'number' || (typeof value === 'string' && /^\d{10,13}$/.test(value.trim()))) {
                var n = Number(value);
                if (!isFinite(n) || n <= 0) return 0;
                if (n < 100000000000) n *= 1000;
                return n;
            }
            var str = String(value).trim();
            var d = new Date(str);
            var t = d.getTime();
            if (!isNaN(t)) return t;

            // "2026-12-15 10:30:25" (no T) fails on some browsers.
            var iso = str.replace(/^(\d{4}-\d{2}-\d{2})\s+(\d)/, '$1T$2');
            t = new Date(iso).getTime();
            if (!isNaN(t)) return t;

            // "15-12-2026 10:30 PM", "15/12/2026 22:30:10" (day first).
            var m = str.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})(?:[,\s]+(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(am|pm)?)?/i);
            if (m) {
                var hour = m[4] ? parseInt(m[4], 10) : 0;
                if (m[7]) {
                    var pm = m[7].toLowerCase() === 'pm';
                    if (pm && hour < 12) hour += 12;
                    if (!pm && hour === 12) hour = 0;
                }
                var made = new Date(parseInt(m[3], 10), parseInt(m[2], 10) - 1, parseInt(m[1], 10), hour, m[5] ? parseInt(m[5], 10) : 0, m[6] ? parseInt(m[6], 10) : 0).getTime();
                if (!isNaN(made)) return made;
            }
            return 0;
        }

        function formatDate(value) {
            var t = parseTime(value);
            if (!t) return value ? String(value) : '';
            return new Date(t).toLocaleString();
        }

        function formatTimeShort(value) {
            var t = parseTime(value);
            if (!t) return '';
            return new Date(t).toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
        }

        function formatDay(value) {
            var t = parseTime(value);
            if (!t) return '';
            var date = new Date(t);
            var now = new Date();
            var start = function (d) { return new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime(); };
            var diff = Math.round((start(now) - start(date)) / 86400000);
            if (diff === 0) return 'Today';
            if (diff === 1) return 'Yesterday';
            return date.toLocaleDateString(undefined, { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' });
        }

        function formatMmSs(seconds) {
            seconds = Math.max(0, Math.round(Number(seconds) || 0));
            var mins = Math.floor(seconds / 60);
            var secs = seconds % 60;
            return mins + ':' + (secs < 10 ? '0' : '') + secs;
        }

        function clockLabel(label) {
            label = String(label || '').trim();
            if (/^\d+:\d{2}$/.test(label)) return label;
            var seconds = label.match(/^(\d+(?:\.\d+)?)\s*(?:seconds?|secs?)$/i);
            if (seconds) return formatMmSs(Number(seconds[1]));
            var minutes = label.match(/^(\d+(?:\.\d+)?)\s*(?:minutes?|mins?)$/i);
            if (minutes) return formatMmSs(Number(minutes[1]) * 60);
            return label;
        }

        function rawChannel(item) {
            var raw = item && (item.channel || item.type || item.kind || (item.metadata && item.metadata.channel));
            if (raw && typeof raw === 'object') {
                raw = raw.name || raw.label || raw.type || raw.channel || '';
            }
            return raw;
        }

        function normalizeType(item) {
            var t = String(rawChannel(item) || 'other').toLowerCase();
            if (t.indexOf('whats') !== -1) return 'whatsapp';
            if (t.indexOf('mail') !== -1) return 'email';
            if (t.indexOf('salesiq') !== -1 || t.indexOf('sales_iq') !== -1 || t.indexOf('sales iq') !== -1) return 'salesiq';
            if (t.indexOf('call') !== -1 || t.indexOf('phone') !== -1) return 'call';
            if (t.indexOf('sms') !== -1 || t === 'text') return 'sms';
            if (t.indexOf('note') !== -1) return 'note';
            return t || 'other';
        }

        function typeLabel(type) {
            var map = {
                whatsapp: 'WhatsApp',
                email: 'Email',
                salesiq: 'SalesIQ',
                sms: 'SMS',
                call: 'Call',
                note: 'Note'
            };
            if (map[type]) return map[type];
            return String(type || 'Other').replace(/[_-]+/g, ' ').replace(/\b\w/g, function (c) {
                return c.toUpperCase();
            });
        }

        function itemDirection(item) {
            return String((item && item.direction) || '').toLowerCase();
        }

        function itemSubject(item) {
            return (item && (item.subject || item.title || item.topic)) || '';
        }

        // Live chat sometimes sends the picture itself as raw base64 text. Never show it as text.
        var BASE64_BLOB_RE = /(?:data:[a-z]+\/[a-z0-9.+-]+;base64,)?[A-Za-z0-9+\/]{200,}={0,2}/g;

        function inlineImageFromText(text) {
            var m = String(text || '').match(/(?:data:image\/[a-z0-9.+-]+;base64,)?([A-Za-z0-9+\/]{200,}={0,2})/);
            if (!m) return '';
            if (/^data:image\//i.test(m[0])) return m[0];
            var b64 = m[1];
            var mime = '';
            if (b64.indexOf('/9j/') === 0) mime = 'image/jpeg';
            else if (b64.indexOf('iVBOR') === 0) mime = 'image/png';
            else if (b64.indexOf('R0lGOD') === 0) mime = 'image/gif';
            else if (b64.indexOf('UklGR') === 0) mime = 'image/webp';
            return mime ? ('data:' + mime + ';base64,' + b64) : '';
        }

        function stripBase64Blobs(text) {
            return String(text || '').replace(BASE64_BLOB_RE, '').replace(/[ \t]+\n/g, '\n').trim();
        }

        function rawItemContent(item) {
            if (!item) return '';
            if (typeof item.text === 'string' && item.text) return item.text;
            if (typeof item.content === 'string' && item.content) return item.content;
            if (typeof item.body === 'string' && item.body) return item.body;
            if (typeof item.summary === 'string' && item.summary) return item.summary;
            var meta = item.metadata || {};
            if (typeof meta.transcript === 'string' && meta.transcript) return meta.transcript;
            if (typeof meta.summary === 'string' && meta.summary) return meta.summary;
            if (item.aiAnalysis && typeof item.aiAnalysis.summary === 'string') return item.aiAnalysis.summary;
            if (typeof item.title === 'string') return item.title;
            return '';
        }

        function itemContent(item) {
            return stripBase64Blobs(rawItemContent(item));
        }

        function looksLikeConversation(item) {
            if (!item || typeof item !== 'object' || Array.isArray(item)) return false;
            var keys = ['text', 'content', 'body', 'transcript', 'subject', 'title', 'channel', 'direction', 'type', 'kind'];
            for (var i = 0; i < keys.length; i++) {
                if (typeof item[keys[i]] === 'string' && item[keys[i]]) return true;
            }
            var meta = item.metadata || {};
            return !!(meta.transcript || meta.summary || meta.from || meta.subject);
        }

        function flattenConversations(node, channel, depth) {
            if (depth > 5 || node == null || node === '') return [];
            if (typeof node === 'string') {
                try {
                    var decoded = JSON.parse(node);
                    return flattenConversations(decoded, channel, depth + 1);
                } catch (e) {
                    return [];
                }
            }
            if (Array.isArray(node)) {
                var out = [];
                node.forEach(function (item) {
                    if (!item || typeof item !== 'object') return;
                    var nested = null;
                    ['messages', 'items', 'thread', 'turns', 'conversations'].some(function (key) {
                        if (Array.isArray(item[key]) && item[key].length) {
                            nested = item[key];
                            return true;
                        }
                        return false;
                    });
                    if (nested) {
                        var childChannel = channel;
                        ['channel', 'type', 'kind'].some(function (key) {
                            if (typeof item[key] === 'string' && item[key]) {
                                childChannel = item[key];
                                return true;
                            }
                            return false;
                        });
                        flattenConversations(nested, childChannel, depth + 1).forEach(function (child) {
                            out.push(child);
                        });
                        return;
                    }
                    if (channel && !item.channel && !item.type && !item.kind) item.channel = channel;
                    out.push(item);
                });
                return out;
            }
            if (typeof node !== 'object') return [];
            var wrapped = null;
            ['items', 'messages', 'records', 'data', 'conversations', 'timeline'].some(function (key) {
                if (node[key] && (Array.isArray(node[key]) || typeof node[key] === 'object')) {
                    var flat = flattenConversations(node[key], channel, depth + 1);
                    if (flat.length) {
                        wrapped = flat;
                        return true;
                    }
                }
                return false;
            });
            if (wrapped) return wrapped;
            if (looksLikeConversation(node)) {
                if (channel && !node.channel && !node.type && !node.kind) node.channel = channel;
                return [node];
            }
            var grouped = [];
            Object.keys(node).forEach(function (key) {
                var value = node[key];
                if (!value || typeof value !== 'object') return;
                flattenConversations(value, key, depth + 1).forEach(function (child) {
                    grouped.push(child);
                });
            });
            return grouped;
        }

        function collectConversations(data) {
            if (!data || typeof data !== 'object') return [];
            var primary = flattenConversations(data.conversations, null, 0);
            if (primary.length) return primary;
            var keys = ['timeline', 'messages', 'history', 'interactions', 'activities', 'threads', 'chats'];
            for (var i = 0; i < keys.length; i++) {
                var list = flattenConversations(data[keys[i]], null, 0);
                if (list.length) return list;
            }
            var wraps = ['data', 'result'];
            for (var w = 0; w < wraps.length; w++) {
                var box = data[wraps[w]];
                if (!box || typeof box !== 'object') continue;
                var innerKeys = ['conversations', 'timeline', 'messages', 'history'];
                for (var k = 0; k < innerKeys.length; k++) {
                    var inner = flattenConversations(box[innerKeys[k]], null, 0);
                    if (inner.length) return inner;
                }
            }
            return [];
        }

        function itemTimestamp(item) {
            if (!item) return '';
            var meta = item.metadata || {};
            var email = item.email || item.mail || {};
            var known = item.at || item.timestamp || item.created_at || item.receivedTime || item.received_at
                || item.sentTime || item.sent_at || item.sentAt || item.date || item.time
                || meta.receivedTime || meta.sentTime || meta.timestamp || meta.at || meta.date
                || email.receivedTime || email.sentTime || email.date || '';
            if (known && parseTime(known)) return known;

            // Emails can carry the time under another name. Take the first time-like field that parses.
            var TIME_KEY = /(time|date|(^|_)at$|At$|sent|received|created|updated)/i;
            var holders = [item, meta, email, item.whatsapp || {}, item.aiAnalysis || {}];
            for (var h = 0; h < holders.length; h++) {
                var box = holders[h];
                if (!box || typeof box !== 'object') continue;
                var keys = Object.keys(box);
                for (var k = 0; k < keys.length; k++) {
                    var v = box[keys[k]];
                    if ((typeof v === 'string' || typeof v === 'number') && v !== '' && TIME_KEY.test(keys[k]) && parseTime(v)) {
                        return v;
                    }
                }
            }
            return known;
        }

        // Oldest first. Items with no usable time stay next to the item before them, never jump to the top.
        function sortByTime(list) {
            var carry = 0;
            var rows = list.map(function (item, index) {
                var t = parseTime(itemTimestamp(item));
                if (t) carry = t;
                return { item: item, index: index, time: t || carry };
            });
            rows.sort(function (a, b) {
                return (a.time - b.time) || (a.index - b.index);
            });
            return rows.map(function (row) { return row.item; });
        }

        // ---- Split one email that quotes older emails into separate emails ----
        var EMAIL_QUOTE_RES = [
            // Gmail / Apple Mail:  On Fri, 4 Dec 2026 at 14:14, Zack Morris <a@b.com> wrote:
            { re: /(?:^|\n)[ \t]*On\s+((?:[^\n]|\n(?!\n)){5,260}?)\s+wrote:[ \t]*(?=\n|$)/gi, kind: 'on' },
            // Outlook:  -----Original Message-----
            { re: /(?:^|\n)[ \t]*-{2,}\s*Original Message\s*-{2,}[ \t]*(?=\n|$)/gi, kind: 'orig' },
            // Outlook:  From: X \n Sent: Y
            { re: /(?:^|\n)[ \t]*From:[ \t]*([^\n]+)\n[ \t]*(?:Sent|Date):[ \t]*([^\n]+)(?=\n)/gi, kind: 'from' }
        ];

        function quoteHeaders(text) {
            var found = [];
            EMAIL_QUOTE_RES.forEach(function (def) {
                def.re.lastIndex = 0;
                var m;
                while ((m = def.re.exec(text)) !== null) {
                    found.push({ start: m.index, end: m.index + m[0].length, kind: def.kind, m: m });
                    if (m[0].length === 0) def.re.lastIndex++;
                }
            });
            found.sort(function (a, b) { return a.start - b.start; });
            // Drop headers that overlap an earlier one.
            var out = [];
            found.forEach(function (h) {
                if (!out.length || h.start >= out[out.length - 1].end) out.push(h);
            });
            return out;
        }

        function parseQuoteSender(raw) {
            var s = String(raw || '').replace(/\s+/g, ' ').trim();
            var mail = s.match(/<([^>\s]+@[^>\s]+)>/) || s.match(/([\w.+-]+@[\w.-]+\.\w+)/);
            var email = mail ? mail[1] : '';
            var name = s;
            var m = s.match(/(?:,|\bat\b[^,]*,)\s*([^,<]+?)\s*(?:<[^>]*>)?\s*$/);
            if (m) name = m[1];
            name = name.replace(/<[^>]*>/g, '').replace(/^["']|["']$/g, '').trim();
            return { name: name, email: email };
        }

        function parseQuoteTime(raw) {
            var s = String(raw || '').replace(/\s+/g, ' ');
            var cut = s.search(/,\s*[^,<]+\s*<|,\s*[^,]+$/);
            var datePart = cut > 0 ? s.slice(0, cut) : s;
            datePart = datePart.replace(/^[A-Za-z]{3,9},?\s+/, '').replace(/,?\s+at\s+/i, ' ').replace(/\s+/g, ' ').trim();
            var t = parseTime(datePart);
            if (!t) t = parseTime(s);
            return t;
        }

        function cleanQuotedBody(text) {
            return String(text || '').split('\n').map(function (line) {
                return line.replace(/^\s*(?:>\s?)+/, '');
            }).join('\n').trim();
        }

        function normBody(text) {
            return String(text || '').replace(/\s+/g, ' ').trim().toLowerCase().slice(0, 80);
        }

        function expandEmailThreads(list) {
            var originals = {};
            var staged = [];
            list.forEach(function (item) {
                if (normalizeType(item) !== 'email') { staged.push({ item: item }); return; }
                var content = String(itemContent(item) || '');
                var heads = quoteHeaders(content);
                if (!heads.length) { staged.push({ item: item }); return; }
                var own = content.slice(0, heads[0].start).trim();
                staged.push({ item: item, own: own || content, heads: heads, content: content });
                originals[normBody(own || content)] = true;
            });

            var seen = {};
            var out = [];
            staged.forEach(function (row, rowIndex) {
                if (!row.heads) { out.push(row.item); return; }
                var item = row.item;
                var parentTime = parseTime(itemTimestamp(item));
                var parent = Object.assign({}, item, { text: row.own, content: row.own, body: row.own });
                out.push(parent);
                row.heads.forEach(function (h, i) {
                    var next = row.heads[i + 1];
                    var body = cleanQuotedBody(row.content.slice(h.end, next ? next.start : row.content.length));
                    if (!body) return;
                    var key = normBody(body);
                    if (originals[key] || seen[key]) return;
                    seen[key] = true;

                    var senderRaw = h.kind === 'on' ? h.m[1] : (h.kind === 'from' ? h.m[1] : '');
                    var sender = h.kind === 'from' ? parseQuoteSender(h.m[1]) : parseQuoteSender(senderRaw);
                    var t = h.kind === 'from' ? parseTime(h.m[2]) : (h.kind === 'on' ? parseQuoteTime(senderRaw) : 0);
                    if (!t) t = Math.max(parentTime - (i + 1) * 1000, 1);
                    var fromLabel = sender.name && sender.email ? (sender.name + ' <' + sender.email + '>') : (sender.email || sender.name || '');
                    var outbound = /@print247\.us$/i.test(sender.email || '');
                    var part = Object.assign({}, item, {
                        text: body, content: body, body: body,
                        from: fromLabel || item.from,
                        to: item.from || item.to,
                        direction: outbound ? 'outbound' : 'inbound',
                        at: new Date(t).toISOString(),
                        _quoted: true
                    });
                    delete part.timestamp; delete part.created_at; delete part.receivedTime; delete part.received_at;
                    delete part.sentTime; delete part.sent_at; delete part.sentAt; delete part.date; delete part.time;
                    part.metadata = Object.assign({}, item.metadata || {});
                    ['receivedTime', 'sentTime', 'timestamp', 'at', 'date'].forEach(function (k) { delete part.metadata[k]; });
                    if (part.email && typeof part.email === 'object') {
                        part.email = Object.assign({}, part.email);
                        ['receivedTime', 'sentTime', 'date'].forEach(function (k) { delete part.email[k]; });
                    }
                    out.push(part);
                });
            });
            return out;
        }

        function listHtml(items) {
            if (!Array.isArray(items) || !items.length) {
                return '<p style="margin:0;color:#94a3b8;">None</p>';
            }
            return '<ul>' + items.map(function (item) {
                return '<li>' + escapeHtml(item) + '</li>';
            }).join('') + '</ul>';
        }

        function scrollConversationToLatest() {
            var panel = document.getElementById('customer-history-conversations');
            if (!panel) return;
            panel.scrollTop = panel.scrollHeight;
        }

        function setActivePanel(panel) {
            activePanel = panel === 'conversations' ? 'conversations' : 'insights';
            $('#customer-history-tabs .ch-tab').removeClass('active');
            $('#customer-history-tabs .ch-tab[data-panel="' + activePanel + '"]').addClass('active');
            $('#customer-history-modal .ch-panel').removeClass('active');
            $('#customer-history-modal .ch-panel[data-panel="' + activePanel + '"]').addClass('active');
            if (activePanel === 'conversations') {
                scrollConversationToLatest();
                setTimeout(scrollConversationToLatest, 0);
            }
        }

        function renderSummary(data) {
            var summary = (data && data.summary) || {};
            var analysis = (data && data.analysis) || {};
            var quote = (data && data.quote) || {};
            var convSummary = summary.conversations || {};
            var chips = [
                ['Timeline', summary.timeline],
                ['WhatsApp', convSummary.whatsapp],
                ['Quotes', summary.estimates],
                ['Invoices', summary.invoices],
                ['Payments', summary.payments],
                ['Projects', summary.projects]
            ];
            var html = '';
            if (quote.order_ref) {
                html += '<span class="ch-chip"><strong>Quote</strong> ' + escapeHtml(quote.order_ref) + '</span>';
            }
            if (analysis.deal_temperature) {
                html += '<span class="ch-chip ' + escapeHtml(String(analysis.deal_temperature).toLowerCase()) + '"><strong>Deal</strong> ' + escapeHtml(analysis.deal_temperature) + '</span>';
            }
            if (analysis.sentiment) {
                html += '<span class="ch-chip ' + escapeHtml(String(analysis.sentiment).toLowerCase()) + '"><strong>Sentiment</strong> ' + escapeHtml(analysis.sentiment) + '</span>';
            }
            html += chips.map(function (c) {
                if (c[1] == null || c[1] === '') return '';
                return '<span class="ch-chip"><strong>' + escapeHtml(c[0]) + '</strong> ' + escapeHtml(c[1]) + '</span>';
            }).join('');
            if (summary.last_activity_at) {
                html += '<span class="ch-chip">Last activity: ' + escapeHtml(formatDate(summary.last_activity_at)) + '</span>';
            }
            if (analysis.last_contact && analysis.last_contact.at) {
                html += '<span class="ch-chip">Last contact: ' + escapeHtml(formatDate(analysis.last_contact.at))
                    + (analysis.last_contact.by ? ' · ' + escapeHtml(analysis.last_contact.by) : '')
                    + (analysis.last_contact.channel ? ' · ' + escapeHtml(analysis.last_contact.channel) : '')
                    + '</span>';
            }
            var $box = $('#customer-history-summary');
            if (html) {
                $box.html(html).show();
            } else {
                $box.hide().empty();
            }
        }

        function renderInsights(data) {
            var analysis = (data && data.analysis) || {};
            var $box = $('#customer-history-insights');

            if (!analysis || analysis.available === false) {
                $box.html('<div class="ch-empty">No AI analysis available for this customer yet.</div>');
                return;
            }

            var compareRows = Array.isArray(analysis.quote_vs_discussion) ? analysis.quote_vs_discussion : [];
            var compareHtml = '';
            if (compareRows.length) {
                compareHtml = '<div class="ch-card"><h5>Quote vs Discussion</h5><div class="ch-compare-list">'
                    + compareRows.map(function (row) {
                        var status = String(row.status || 'other').toLowerCase().replace(/\s+/g, '_');
                        return '<div class="ch-compare-row">'
                            + '<div><span class="ch-compare-label">Item</span><div class="ch-compare-item">' + escapeHtml(row.item || '') + '</div></div>'
                            + '<div><span class="ch-compare-label">Discussed</span><div>' + escapeHtml(row.discussed || '—') + '</div></div>'
                            + '<div><span class="ch-compare-label">Quoted</span><div>' + escapeHtml(row.quoted || '—') + '</div></div>'
                            + '<div class="ch-compare-status"><span class="ch-compare-label">Status</span><span class="ch-badge ' + escapeHtml(status) + '">' + escapeHtml(row.status || '') + '</span></div>'
                            + '</div>';
                    }).join('')
                    + '</div></div>';
            }

            var follow = analysis.follow_up || {};
            var followHtml = '';
            if (follow && (follow.needed || follow.email || follow.whatsapp || follow.reason)) {
                followHtml = '<div class="ch-card ch-followup">'
                    + '<h5>Suggested Follow-up'
                    + (follow.urgency ? ' <span class="ch-badge mismatch">' + escapeHtml(follow.urgency) + '</span>' : '')
                    + '</h5>'
                    + (follow.reason ? '<p style="margin:0 0 8px;">' + escapeHtml(follow.reason) + '</p>' : '')
                    + (follow.email && follow.email.subject ? '<div><strong>Email subject:</strong> ' + escapeHtml(follow.email.subject) + '</div>' : '')
                    + (follow.email && follow.email.body ? '<pre class="ch-pre" id="ch-followup-email">' + escapeHtml(follow.email.body) + '</pre>' : '')
                    + (follow.whatsapp ? '<div style="margin-top:8px;"><strong>WhatsApp:</strong></div><pre class="ch-pre" id="ch-followup-whatsapp">' + escapeHtml(follow.whatsapp) + '</pre>' : '')
                    + '<div class="ch-followup-actions">'
                    + (follow.email && follow.email.body ? '<button type="button" class="btn btn-sm btn-primary ch-copy-btn" data-target="ch-followup-email">Copy Email</button>' : '')
                    + (follow.whatsapp ? '<button type="button" class="btn btn-sm btn-success ch-copy-btn" data-target="ch-followup-whatsapp">Copy WhatsApp</button>' : '')
                    + '</div></div>';
            }

            var html = ''
                + '<div class="ch-card"><h5>Summary</h5><p style="margin:0;">' + escapeHtml(analysis.summary || 'No summary') + '</p>'
                + (analysis.rep_follow_up ? '<p style="margin:10px 0 0;color:#64748b;"><strong>Rep follow-up:</strong> ' + escapeHtml(analysis.rep_follow_up) + '</p>' : '')
                + '</div>'
                + followHtml
                + '<div class="ch-grid">'
                + '<div class="ch-card"><h5>Customer Needs</h5>' + listHtml(analysis.customer_needs) + '</div>'
                + '<div class="ch-card"><h5>Customer Concerns</h5>' + listHtml(analysis.customer_concerns) + '</div>'
                + '<div class="ch-card"><h5>Open Questions</h5>' + listHtml(analysis.open_questions) + '</div>'
                + '<div class="ch-card"><h5>Next Steps</h5>' + listHtml(analysis.next_steps) + '</div>'
                + '<div class="ch-card"><h5>Specs Discussed</h5>' + listHtml(analysis.specs_discussed) + '</div>'
                + '<div class="ch-card"><h5>Prices Discussed</h5>' + listHtml(analysis.prices_discussed) + '</div>'
                + '<div class="ch-card"><h5>Rep Commitments</h5>' + listHtml(analysis.rep_commitments) + '</div>'
                + '<div class="ch-card"><h5>Risks</h5>' + listHtml(analysis.risks) + '</div>'
                + '</div>'
                + compareHtml;

            $box.html(html);
        }

        function renderFilters(items) {
            var counts = { all: items.length };
            items.forEach(function (item) {
                var t = normalizeType(item);
                counts[t] = (counts[t] || 0) + 1;
            });
            var order = ['all', 'whatsapp', 'email', 'salesiq', 'call', 'sms', 'note'];
            Object.keys(counts).forEach(function (k) {
                if (order.indexOf(k) === -1) order.push(k);
            });
            var html = order.filter(function (k) { return counts[k]; }).map(function (k) {
                var label = k === 'all' ? 'All' : typeLabel(k);
                var active = activeFilter === k ? ' active' : '';
                return '<button type="button" class="ch-filter-btn' + active + '" data-filter="' + escapeHtml(k) + '">'
                    + escapeHtml(label) + ' (' + counts[k] + ')</button>';
            }).join('');
            var $filters = $('#customer-history-filters');
            if (html) {
                $filters.html(html).show();
            } else {
                $filters.hide().empty();
            }
        }

        function attachmentUrl(item) {
            var url = item.recording_url || (item.metadata && item.metadata.recordingUrl) || '';
            if (url) return String(url);
            var inlineImage = inlineImageFromText(rawItemContent(item));
            if (inlineImage) return inlineImage;
            var text = itemContent(item);
            var match = String(text || '').match(/https?:\/\/\S+/i);
            if (!match) return '';
            var kind = String((item.whatsapp && item.whatsapp.kind) || '').toLowerCase();
            var found = match[0].replace(/[)\].,>]+$/, '');
            if (kind === 'document' || kind === 'image' || kind === 'audio' || kind === 'voice' || /^\[(document|image|audio|video|voice|sticker)\]/i.test(text)) {
                return found;
            }
            if (/\.(pdf|doc|docx|xls|xlsx|csv|ppt|pptx|txt|zip|jpg|jpeg|png|gif|webp|mp3|ogg|wav|m4a)(\?|$)/i.test(found)) {
                return found;
            }
            return '';
        }

        function fileNameFromUrl(url) {
            var path = String(url || '').split('?')[0].split('#')[0];
            var name = path.split('/').pop() || 'document';
            try { name = decodeURIComponent(name); } catch (e) {}
            return name || 'document';
        }

        function contentWithoutMedia(content, url) {
            var lines = String(content || '').split('\n').filter(function (line) {
                var text = line.trim();
                if (!text) return false;
                var stripped = text.replace(/^\[(document|image|audio|video|voice|sticker|ptt)\]\s*/i, '').trim();
                if (url && (text === url || stripped === url)) return false;
                if (/^\[(document|image|audio|video|voice|sticker|ptt)\]\s*https?:\/\/\S+$/i.test(text)) return false;
                if (/^https?:\/\/\S+$/i.test(text) && url && text.indexOf(url) === 0) return false;
                return true;
            });
            return lines.join('\n').trim();
        }

        function mediaHtml(item) {
            var url = attachmentUrl(item);
            if (!url) return '';
            var kind = String((item.whatsapp && item.whatsapp.kind) || '').toLowerCase();
            var lower = String(url).toLowerCase();
            if (kind === 'image' || /\.(jpg|jpeg|png|gif|webp)(\?|$)/i.test(lower)) {
                return '<div class="ch-media"><a href="' + escapeHtml(url) + '" target="_blank" rel="noopener"><img src="' + escapeHtml(url) + '" alt="attachment"></a></div>';
            }
            if (kind === 'document' || /\.(pdf|doc|docx|xls|xlsx|csv|ppt|pptx|txt|zip)(\?|$)/i.test(lower)) {
                var ext = (fileNameFromUrl(url).split('.').pop() || 'file').slice(0, 4).toUpperCase();
                return '<div class="ch-media"><a class="ch-doc" href="' + escapeHtml(url) + '" target="_blank" rel="noopener">'
                    + '<span class="ch-doc-badge">' + escapeHtml(ext) + '</span>'
                    + '<span class="ch-doc-name">' + escapeHtml(fileNameFromUrl(url)) + '</span>'
                    + '</a></div>';
            }
            var label = kind === 'audio' || kind === 'voice' ? 'Open recording' : 'Open attachment';
            return '<div class="ch-media"><a href="' + escapeHtml(url) + '" target="_blank" rel="noopener">' + escapeHtml(label) + '</a></div>';
        }

        var SPEAKER_RE = /^(visitor|customer|client|ai|bot|assistant|system|rep|agent|operator)\s*:\s*(.*)$/i;

        function roleKind(role) {
            role = String(role || '').toLowerCase();
            if (role === 'visitor' || role === 'customer' || role === 'client') return 'visitor';
            if (role === 'rep' || role === 'agent' || role === 'operator') return 'rep';
            if (role === 'ai' || role === 'bot' || role === 'assistant') return 'ai';
            if (role === 'system') return 'system';
            return 'other';
        }

        function roleLabel(role) {
            var map = {
                visitor: 'Visitor', customer: 'Customer', client: 'Customer',
                ai: 'AI', bot: 'AI', assistant: 'AI', system: 'System',
                rep: 'Rep', agent: 'Agent', operator: 'Rep'
            };
            return map[String(role || '').toLowerCase()] || role;
        }

        function breakJammedLabels(text) {
            var raw = String(text || '').replace(/\r\n/g, '\n').trim();
            if (!raw || raw.indexOf('\n') !== -1) return raw;
            if ((raw.match(/:/g) || []).length < 3) return raw;
            return raw.replace(/\s+(?=[A-Z][^:\n]{1,80}:)/g, '\n');
        }

        function fieldsOrText(text) {
            var lines = String(text || '').split('\n').map(function (l) { return l.trim(); }).filter(Boolean);
            var pairs = [];
            var prose = [];
            lines.forEach(function (line) {
                var m = line.match(/^([^:]{2,80}):\s*(.*)$/);
                if (m) pairs.push(m);
                else prose.push(line);
            });
            if (pairs.length < 2) {
                return '<div class="ch-turn-text">' + escapeHtml(lines.join('\n')) + '</div>';
            }
            var html = prose.length ? '<div class="ch-turn-text">' + escapeHtml(prose.join('\n')) + '</div>' : '';
            html += '<dl class="ch-fields">' + pairs.map(function (m) {
                return '<div><dt>' + escapeHtml(m[1]) + '</dt><dd>' + escapeHtml(m[2] || '—') + '</dd></div>';
            }).join('') + '</dl>';
            return html;
        }

        function threadHtml(text) {
            var raw = breakJammedLabels(text);
            var lines = raw.split('\n');
            var turns = [];
            var preamble = [];
            var current = null;
            lines.forEach(function (line) {
                var m = line.match(SPEAKER_RE);
                if (m) {
                    if (current) turns.push(current);
                    current = { role: m[1].toLowerCase(), text: m[2] };
                } else if (current) {
                    current.text += '\n' + line;
                } else if (line.trim()) {
                    preamble.push(line);
                }
            });
            if (current) turns.push(current);
            if (!turns.length) {
                return '<div class="ch-content">' + fieldsOrText(raw).replace('ch-turn-text', 'ch-content') + '</div>';
            }
            var html = '';
            var pre = preamble.join('\n').trim();
            var firstFlat = ((turns[0] && turns[0].text) || '').replace(/\s+/g, ' ').trim();
            var preFlat = pre.replace(/\s+/g, ' ');
            if (pre && (!firstFlat || preFlat.indexOf(firstFlat.slice(0, 48)) === -1)) {
                html += fieldsOrText(pre);
            }
            html += turns.map(function (turn) {
                var kind = roleKind(turn.role);
                var body = String(turn.text || '').trim();
                if (kind === 'system') {
                    return '<div class="ch-turn system"><span>' + escapeHtml(body) + '</span></div>';
                }
                var inner = (body.match(/:/g) || []).length >= 3
                    ? fieldsOrText(breakJammedLabels(body))
                    : '<div class="ch-turn-text">' + escapeHtml(body) + '</div>';
                return '<div class="ch-turn ' + kind + '"><div class="ch-turn-who">' + escapeHtml(roleLabel(turn.role)) + '</div>' + inner + '</div>';
            }).join('');
            return '<div class="ch-thread">' + html + '</div>';
        }

        function looksLikeTranscript(text) {
            return (String(text || '').match(/^(visitor|customer|ai|bot|system|rep|agent)\s*:/gim) || []).length >= 2;
        }

        function waStatus(item) {
            return String((item.whatsapp && item.whatsapp.status) || item.status || '').toLowerCase();
        }

        function ticksHtml(item, outbound) {
            if (!outbound) return '';
            var status = waStatus(item);
            if (/fail|error|undeliver/.test(status)) return '<span class="ch-wa-ticks fail">!</span>';
            var read = /read|played|seen/.test(status);
            var delivered = read || /deliver|sent/.test(status);
            if (!status) return '<span class="ch-wa-ticks">✓</span>';
            return '<span class="ch-wa-ticks' + (read ? ' read' : '') + '">' + (delivered ? '✓✓' : '✓') + '</span>';
        }

        function waTimeHtml(item, outbound) {
            return '<span class="ch-wa-time">' + escapeHtml(formatTimeShort(itemTimestamp(item))) + ticksHtml(item, outbound) + '</span>';
        }

        function waKind(item, url) {
            var kind = String((item.whatsapp && item.whatsapp.kind) || '').toLowerCase();
            var text = String(itemContent(item) || '');
            if (kind.indexOf('call') !== -1 || /^(missed\s+)?(voice|video)\s+call\b/i.test(text.trim())) return 'call';
            if (kind === 'sticker') return 'sticker';
            if (/^data:image\//i.test(url) || /^\[image\]/i.test(text.trim())) return 'image';
            if (kind === 'image' || /\.(jpg|jpeg|png|gif|webp)(\?|$)/i.test(url)) return 'image';
            if (kind === 'video' || /\.(mp4|webm|mov|3gp)(\?|$)/i.test(url)) return 'video';
            if (kind === 'audio' || kind === 'voice' || kind === 'ptt' || /\.(mp3|ogg|opus|wav|m4a|aac)(\?|$)/i.test(url)) return 'audio';
            if (kind === 'document' || /\.(pdf|doc|docx|xls|xlsx|csv|ppt|pptx|txt|zip)(\?|$)/i.test(url)) return 'document';
            return 'text';
        }

        function durationLabel(item) {
            var wa = item.whatsapp || {};
            var meta = item.metadata || {};
            var raw = wa.duration != null ? wa.duration
                : (wa.callDuration != null ? wa.callDuration
                : (meta.duration != null ? meta.duration
                : (meta.callDuration != null ? meta.callDuration : item.duration)));
            if (typeof raw === 'number' && isFinite(raw)) {
                var seconds = raw > 10000 ? Math.round(raw / 1000) : Math.round(raw);
                if (seconds < 60) return seconds + (seconds === 1 ? ' second' : ' seconds');
                var minutes = Math.round(seconds / 60);
                if (seconds % 60 === 0) return minutes + (minutes === 1 ? ' minute' : ' minutes');
                return formatMmSs(seconds);
            }
            if (typeof raw === 'string' && raw.trim() && !/^https?:/i.test(raw.trim())) return raw.trim();
            var match = String(itemContent(item) || '').match(/(\d+\s*(?:hours?|minutes?|seconds?|mins?|secs?)|\d+:\d{2})/i);
            return match ? match[1] : '';
        }

        function looksLikePhone(value) {
            var text = String(value || '').trim();
            if (!text) return false;
            var digits = text.replace(/\D+/g, '');
            return digits.length >= 8 && digits.length <= 15 && /^[+\d\s().-]+$/.test(text);
        }

        function cleanPhone(value) {
            var text = String(value || '').trim();
            var digits = text.replace(/\D+/g, '');
            return text.charAt(0) === '+' ? '+' + digits : digits;
        }

        function waIdentity(item) {
            var meta = item.metadata || {};
            var wa = item.whatsapp || {};
            var from = String(item.from || meta.from || '').trim();
            var to = String(item.to || meta.to || '').trim();
            var outbound = isOutbound(item);
            var name = '';
            var phone = '';

            function takeName(value) {
                value = String(value || '').trim();
                if (!value || looksLikePhone(value) || /^https?:/i.test(value)) return;
                if (!name) name = value;
            }
            function takePhone(value) {
                if (!looksLikePhone(value) || phone) return;
                phone = cleanPhone(value);
            }

            takeName(wa.name || wa.pushName || wa.notifyName || wa.contactName || meta.pushName || meta.name || meta.senderName);
            takePhone(wa.phone || wa.number || wa.waId || meta.phone || meta.waId || item.phone);
            takeName(from);
            takePhone(outbound ? to : from);
            takePhone(outbound ? from : to);
            if (!name) takeName(to);

            return { name: name, phone: phone };
        }

        function waHead(item) {
            var id = waIdentity(item);
            var outbound = isOutbound(item);
            if (!outbound) {
                if (!id.phone) return '';
                return '<div class="ch-wa-name"><span class="ch-wa-phone">' + escapeHtml(id.phone) + '</span></div>';
            }
            if (!id.name && !id.phone) return '';
            return '<div class="ch-wa-name">'
                + (id.name ? '<span class="ch-wa-who">' + escapeHtml(id.name) + '</span>' : '')
                + (id.phone ? '<span class="ch-wa-phone">' + escapeHtml(id.phone) + '</span>' : '')
                + '</div>';
        }

        function phoneIcon() {
            return '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.2.2 2.5.6 3.6.1.4 0 .8-.3 1L6.6 10.8z"/></svg>';
        }

        function playIcon() {
            return '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>';
        }

        function isOutbound(item) {
            var dir = itemDirection(item);
            return dir.indexOf('out') !== -1 || dir === 'sent' || dir === 'send';
        }

        // Every place an image could be: main url, raw base64 in the text, or any image-like field on the item.
        function normalizeImageSrc(value) {
            var v = String(value || '').trim();
            if (!v) return '';
            if (/^data:image\//i.test(v) || /^https?:\/\//i.test(v) || v.charAt(0) === '/') return v;
            return inlineImageFromText(v);
        }

        function collectImageSources(node, key, out, depth) {
            if (node == null || depth > 4) return;
            if (typeof node === 'string') {
                if (node.length > 200 && !/\s/.test(node.slice(0, 200))) {
                    var inline = inlineImageFromText(node);
                    if (inline) { out.push(inline); return; }
                }
                if (/^https?:\/\//i.test(node)) {
                    if (/\.(jpg|jpeg|png|gif|webp)(\?|#|$)/i.test(node) || /(image|photo|picture|media|thumb|attachment|file)/i.test(key)) {
                        out.push(node);
                    }
                }
                return;
            }
            if (Array.isArray(node)) {
                node.forEach(function (child) { collectImageSources(child, key, out, depth + 1); });
                return;
            }
            if (typeof node === 'object') {
                Object.keys(node).forEach(function (k) { collectImageSources(node[k], k, out, depth + 1); });
            }
        }

        function imageSources(item, url) {
            var out = [];
            var primary = normalizeImageSrc(url);
            if (primary) out.push(primary);
            var inlineText = inlineImageFromText(rawItemContent(item));
            if (inlineText) out.push(inlineText);
            collectImageSources(item, '', out, 0);
            var seen = {};
            return out.filter(function (src) {
                if (!src || seen[src]) return false;
                seen[src] = true;
                return true;
            });
        }

        // <img> errors do not bubble, so listen in the capture phase.
        document.addEventListener('error', function (e) {
            var img = e.target;
            if (!img || img.tagName !== 'IMG' || !img.hasAttribute('data-ch-sources')) return;
            var rest = [];
            try { rest = JSON.parse(img.getAttribute('data-ch-sources') || '[]'); } catch (err) {}
            if (rest.length) {
                var next = rest.shift();
                img.setAttribute('data-ch-sources', JSON.stringify(rest));
                img.src = next;
                return;
            }
            var wrap = img.parentNode;
            var shown = String(img.getAttribute('src') || '').slice(0, 160);
            if (wrap) {
                wrap.removeAttribute('href');
                wrap.innerHTML = '<span class="ch-wa-text" title="' + escapeHtml(shown) + '" style="color:#b91c1c;font-size:12px;">Image could not be loaded</span>';
            }
        }, true);

        function whatsappHtml(item) {
            var outbound = isOutbound(item);
            var url = attachmentUrl(item);
            var kind = waKind(item, url);
            var content = itemContent(item);
            if (url) content = contentWithoutMedia(content, url);
            if (kind === 'call') content = '';
            if (kind === 'image' || kind === 'sticker') content = content.replace(/^\[(image|sticker)\]\s*/i, '');
            var head = waHead(item);
            var inner = head;
            var time = waTimeHtml(item, outbound);

            if (kind === 'call') {
                var blob = String((item.whatsapp && item.whatsapp.kind) || '') + ' ' + itemContent(item) + ' ' + waStatus(item);
                var title = /video/i.test(blob) ? 'Video call' : 'Voice call';
                if (/missed/i.test(blob)) title = 'Missed ' + title.toLowerCase();
                var length = durationLabel(item);
                inner += '<div class="ch-wa-call"><span class="ch-wa-call-icon">' + phoneIcon() + '</span>'
                    + '<span class="ch-wa-call-copy"><strong>' + escapeHtml(title) + '</strong>'
                    + (length ? '<small>' + escapeHtml(length) + '</small>' : '')
                    + '</span>' + time + '</div>';
            } else {
                if (kind === 'image' || kind === 'sticker') {
                    var sources = imageSources(item, url);
                    if (sources.length) {
                        var first = sources[0];
                        var isData = /^data:/i.test(first);
                        var imgTag = '<img src="' + escapeHtml(first) + '" alt="Photo" data-ch-sources="' + escapeHtml(JSON.stringify(sources.slice(1))) + '">';
                        inner += isData
                            ? '<span class="ch-wa-photo">' + imgTag + '</span>'
                            : '<a class="ch-wa-photo" href="' + escapeHtml(first) + '" target="_blank" rel="noopener">' + imgTag + '</a>';
                    }
                } else if (kind === 'video' && url) {
                    inner += '<video class="ch-wa-video" controls preload="metadata" src="' + escapeHtml(url) + '"></video>';
                } else if (kind === 'audio' && url) {
                    var voiceLength = clockLabel(durationLabel(item));
                    inner += '<div class="ch-wa-voice"><button type="button" class="ch-wa-play" aria-label="Play voice note">' + playIcon() + '</button>'
                        + '<span class="ch-wa-wave" aria-hidden="true"></span>'
                        + '<span class="ch-wa-dur">' + escapeHtml(voiceLength || '0:00') + '</span>'
                        + '<audio class="ch-wa-audio-el" preload="metadata" src="' + escapeHtml(url) + '"></audio></div>';
                } else if (kind === 'document' && url) {
                    var ext = (fileNameFromUrl(url).split('.').pop() || 'file').slice(0, 4).toUpperCase();
                    var badge = ext === 'PDF' ? '#e53935' : (ext === 'XLS' || ext === 'XLSX' || ext === 'CSV' ? '#1d6f42' : '#54656f');
                    inner += '<a class="ch-doc" href="' + escapeHtml(url) + '" target="_blank" rel="noopener">'
                        + '<span class="ch-doc-badge" style="background:' + badge + '">' + escapeHtml(ext) + '</span>'
                        + '<span class="ch-doc-name">' + escapeHtml(fileNameFromUrl(url)) + '</span></a>';
                }
                if (content) inner += '<div class="ch-wa-text">' + escapeHtml(content) + '</div>';
                inner += '<div class="ch-wa-foot">' + time + '</div>';
            }

            var photoOnly = (kind === 'image' || kind === 'sticker') && url && !content && !head;
            return '<div class="ch-wa-row ' + (outbound ? 'outbound' : 'inbound') + '"><div class="ch-wa-bubble' + (photoOnly ? ' ch-wa-photo-bubble' : '') + '">' + inner + '</div></div>';
        }

        function renderTimeline(items) {
            var filtered = items;
            if (activeFilter && activeFilter !== 'all') {
                filtered = items.filter(function (item) {
                    return normalizeType(item) === activeFilter;
                });
            }
            filtered = sortByTime(filtered);
            var $tl = $('#customer-history-timeline');
            if (!filtered.length) {
                var emptyText = (!items.length || activeFilter === 'all')
                    ? 'No conversations returned for this customer.'
                    : 'No conversations found for this filter.';
                $tl.html('<div class="ch-empty">' + escapeHtml(emptyText) + '</div>');
                return;
            }
            var prevDay = '';
            var html = filtered.map(function (item) {
                var type = normalizeType(item);
                var day = formatDay(itemTimestamp(item));
                var dayHtml = '';
                if (day && day !== prevDay) {
                    prevDay = day;
                    dayHtml = '<div class="ch-day">' + escapeHtml(day) + '</div>';
                }
                var dir = itemDirection(item);
                var rowClass = isOutbound(item) ? 'outbound' : 'inbound';
                var from = item.from || (item.metadata && item.metadata.from) || '';
                var to = item.to || (item.metadata && item.metadata.to) || '';
                var who = rowClass === 'outbound'
                    ? (from || 'Rep')
                    : (from || to || 'Customer');
                var bits = [];
                if (from && to) bits.push(from + ' → ' + to);
                else if (dir) bits.push(dir);
                if (item.sentiment) bits.push(item.sentiment);
                if (item.whatsapp && item.whatsapp.kind) bits.push(item.whatsapp.kind);
                if (item.whatsapp && item.whatsapp.status) bits.push(item.whatsapp.status);
                if (type === 'whatsapp') {
                    return dayHtml + whatsappHtml(item);
                }
                var content = itemContent(item);
                var attached = attachmentUrl(item);
                if (attached) content = contentWithoutMedia(content, attached);
                var useThread = type === 'salesiq' || looksLikeTranscript(content);
                var bodyHtml = useThread
                    ? threadHtml(content)
                    : (content ? '<div class="ch-content">' + escapeHtml(content) + '</div>' : '');
                var shellClass = type === 'email' ? 'ch-bubble ch-mail' : 'ch-bubble';
                var wrap = useThread
                    ? '<div class="ch-session" data-type="' + escapeHtml(type) + '">'
                        + '<div class="ch-session-head"><span><span class="ch-type ' + escapeHtml(type) + '">' + escapeHtml(typeLabel(type)) + '</span> <strong>' + escapeHtml(who) + '</strong></span><span>' + escapeHtml(formatDate(itemTimestamp(item))) + '</span></div>'
                        + (bits.length ? '<div class="ch-route">' + escapeHtml(bits.join(' · ')) + '</div>' : '')
                        + bodyHtml
                        + mediaHtml(item)
                        + '</div>'
                    : '<div class="ch-bubble-row ' + rowClass + '"><div class="' + shellClass + '" data-type="' + escapeHtml(type) + '">'
                        + '<div class="ch-bubble-meta"><span><span class="ch-type ' + escapeHtml(type) + '">' + escapeHtml(typeLabel(type)) + '</span> ' + escapeHtml(who) + '</span><span>' + escapeHtml(formatDate(itemTimestamp(item))) + '</span></div>'
                        + (itemSubject(item) ? '<div class="ch-subject">' + escapeHtml(itemSubject(item)) + '</div>' : '')
                        + (bits.length ? '<div class="ch-route" style="padding:0 0 6px;">' + escapeHtml(bits.join(' · ')) + '</div>' : '')
                        + bodyHtml
                        + mediaHtml(item)
                        + '</div></div>';
                return dayHtml + wrap;
            }).join('');
            $tl.html('<div class="ch-chat">' + html + '</div>');
            $tl.find('audio.ch-wa-audio-el').each(function () {
                this.addEventListener('loadedmetadata', function () {
                    if (!isFinite(this.duration)) return;
                    var label = this.parentNode && this.parentNode.querySelector('.ch-wa-dur');
                    if (label) label.textContent = formatMmSs(this.duration);
                });
            });
            if (activePanel === 'conversations') {
                scrollConversationToLatest();
                setTimeout(scrollConversationToLatest, 0);
            }
        }

        function setReloadLoading(loading) {
            $('#customer-history-reload').toggleClass('is-loading', !!loading);
        }

        function loadingHtml(label) {
            return '<div class="ch-loading"><div class="ch-spinner"></div><div>' + escapeHtml(label || 'Loading Customer 360…') + '</div><div style="font-size:12px;color:#94a3b8;">This can take up to 2 minutes for AI analysis.</div></div>';
        }

        function errorHtml(title, detail) {
            return '<div class="ch-error">'
                + '<div class="ch-error-title">' + escapeHtml(title || 'Unable to load Customer 360') + '</div>'
                + (detail ? '<div class="ch-error-detail">' + escapeHtml(detail) + '</div>' : '')
                + '<button type="button" class="btn btn-sm btn-primary ch-retry-btn" style="margin-top:8px;">Retry</button>'
                + '</div>';
        }

        function openCustomerHistoryModal(zohoId, customerName, quoteId, refresh) {
            var $modal = $('#customer-history-modal');
            if (!$modal.length || !zohoId) {
                return;
            }

            var sendSig = String(zohoId) + ':' + String(quoteId || '') + ':' + (refresh ? '1' : '0');
            var nowMs = Date.now();
            if (window.__chSendSig === sendSig && nowMs - (window.__chSendAt || 0) < 1500) {
                return;
            }
            window.__chSendSig = sendSig;
            window.__chSendAt = nowMs;

            window.__chLastOpen = {
                zohoId: zohoId,
                customerName: customerName || 'Customer',
                quoteId: quoteId || null
            };

            activeFilter = 'all';
            activePanel = 'insights';
            currentTimeline = [];
            currentPayload = null;
            $('#customer-history-name').text(customerName || 'Customer');
            $('#customer-history-subtitle').text(quoteId ? ('Quote #' + quoteId + ' · Conversations & AI analysis') : 'Conversations & AI analysis');
            $('#customer-history-summary').hide().empty();
            $('#customer-history-tabs').show();
            $('#customer-history-filters').hide().empty();
            $('#customer-history-timeline').html(loadingHtml(refresh ? 'Fetching Customer 360…' : 'Loading conversations…'));
            $('#customer-history-insights').html(loadingHtml(refresh ? 'Fetching Customer 360…' : 'Loading AI insights…'));
            setActivePanel('insights');

            var requestSeq = ++historyRequestSeq;
            if (historyRequest && historyRequest.abort) {
                historyRequest.abort();
                historyRequest = null;
            }
            setReloadLoading(true);

            // Always move to <body> so price-calculator transforms/overflow cannot trap it.
            if ($modal.parent()[0] !== document.body) {
                $modal.appendTo(document.body);
            }

            if (typeof $modal.modal === 'function') {
                $modal.modal({
                    backdrop: false,
                    keyboard: true,
                    show: true
                });
            } else {
                $modal.addClass('in show').css('display', 'block');
            }

            var csrf = $('meta[name="csrf-token"]').attr('content') || '';
            var requestData = {
                zoho_id: zohoId,
                quote_id: quoteId || null,
                refresh: !!refresh
            };

            historyRequest = $.ajax({
                url: historyApiUrl,
                method: 'POST',
                contentType: 'application/json',
                dataType: 'json',
                data: JSON.stringify(requestData),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json'
                },
                timeout: 125000
            }).done(function (data) {
                if (requestSeq !== historyRequestSeq) return;
                if (!data || data.success === false) {
                    var msg = (data && (data.message || data.error)) || 'Unable to load customer history.';
                    $('#customer-history-insights').html(errorHtml('Customer 360 failed', msg));
                    $('#customer-history-timeline').html(errorHtml('Customer 360 failed', msg));
                    return;
                }

                currentPayload = data;
                currentTimeline = sortByTime(expandEmailThreads(collectConversations(data)));
                var hasAnalysis = data.analysis && (data.analysis.summary || data.analysis.available === true || (data.analysis.customer_needs && data.analysis.customer_needs.length));
                if (data.pending && !currentTimeline.length && !hasAnalysis) {
                    var pendingMsg = data.message || 'The analysis is sent to the ERP webhook when ready.';
                    $('#customer-history-insights').html('<div class="ch-empty">' + escapeHtml(pendingMsg) + '</div>');
                    $('#customer-history-timeline').html('<div class="ch-empty">' + escapeHtml(pendingMsg) + '</div>');
                    $('#customer-history-tabs').show();
                    setActivePanel('insights');
                    return;
                }
                renderSummary(data);
                renderInsights(data);
                renderFilters(currentTimeline);
                renderTimeline(currentTimeline);
                $('#customer-history-tabs').show();
                setActivePanel(data.analysis && data.analysis.available !== false ? 'insights' : 'conversations');
            }).fail(function (xhr, textStatus) {
                if (requestSeq !== historyRequestSeq || textStatus === 'abort') return;
                var msg = 'Failed to load customer history.';
                var title = 'Request failed';
                try {
                    var json = xhr.responseJSON;
                    if (json && (json.message || json.error)) {
                        msg = json.message || json.error;
                    } else if (textStatus === 'timeout' || (msg && String(msg).indexOf('timed out') !== -1)) {
                        title = 'Timed out';
                        msg = 'Customer 360 took too long (AI analysis). Please retry.';
                    } else if (xhr.status === 404) {
                        title = 'Not found';
                        msg = 'No Zoho record found for this customer yet.';
                    } else if (xhr.responseText && /cURL error 28|Operation timed out/i.test(xhr.responseText)) {
                        title = 'Timed out';
                        msg = 'Upstream Customer 360 API timed out. Please retry in a moment.';
                    }
                } catch (e) {}
                $('#customer-history-insights').html(errorHtml(title, msg));
                $('#customer-history-timeline').html(errorHtml(title, msg));
                $('#customer-history-tabs').show();
                setActivePanel('insights');
            }).always(function (_, textStatus) {
                if (requestSeq !== historyRequestSeq) return;
                setReloadLoading(false);
                historyRequest = null;
            });
        }

        window.openCustomerHistoryModal = openCustomerHistoryModal;

        $(document).on('click', '.open-customer-history', function (e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            var $el = $(this);
            var zohoId = readZohoId($el);
            var name = readCustomerName($el);
            var quoteId = readQuoteId($el);
            if (!zohoId) {
                console.warn('open-customer-history: missing data-customer_zoho_id');
                if (window.toastr) {
                    toastr.error('Customer Zoho id is missing.');
                } else {
                    alert('Customer Zoho id is missing.');
                }
                return false;
            }
            openCustomerHistoryModal(
                String(zohoId).replace(/\D+/g, ''),
                name,
                quoteId ? String(quoteId) : null
            );
            return false;
        });

        $(document).on('click', '#customer-history-tabs .ch-tab', function () {
            setActivePanel($(this).data('panel'));
        });

        $(document).on('click', '#customer-history-filters .ch-filter-btn', function () {
            activeFilter = String($(this).attr('data-filter') || 'all');
            $('#customer-history-filters .ch-filter-btn').removeClass('active');
            $(this).addClass('active');
            renderTimeline(currentTimeline);
        });

        $(document).on('click', '#customer-history-modal .ch-wa-play', function () {
            var audio = this.parentNode ? this.parentNode.querySelector('audio') : null;
            if (!audio) return;
            var shouldPause = !audio.paused;
            $('#customer-history-modal audio.ch-wa-audio-el').each(function () {
                if (this !== audio) this.pause();
            });
            if (shouldPause) audio.pause();
            else audio.play();
        });

        $(document).on('play pause ended', '#customer-history-modal audio.ch-wa-audio-el', function () {
            var button = this.parentNode ? this.parentNode.querySelector('.ch-wa-play') : null;
            if (!button) return;
            button.innerHTML = this.paused
                ? '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>'
                : '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>';
        });

        $(document).on('click', '#customer-history-modal .ch-retry-btn, #customer-history-reload', function (e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            var last = window.__chLastOpen;
            if (!last || !last.zohoId) return;
            openCustomerHistoryModal(last.zohoId, last.customerName, last.quoteId, true);
        });

        $(document).on('click', '#customer-history-modal .ch-copy-btn', function () {
            var targetId = $(this).data('target');
            var el = document.getElementById(targetId);
            if (!el) return;
            var text = el.textContent || '';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    if (window.toastr) toastr.success('Copied');
                });
            } else {
                var range = document.createRange();
                range.selectNodeContents(el);
                var sel = window.getSelection();
                sel.removeAllRanges();
                sel.addRange(range);
                try { document.execCommand('copy'); } catch (e) {}
                sel.removeAllRanges();
            }
        });

        $(document).on('click', '#customer-history-modal .close, #customer-history-modal [data-dismiss="modal"]', function () {
            var $modal = $('#customer-history-modal');
            if (typeof $modal.modal === 'function') {
                $modal.modal('hide');
            } else {
                $modal.removeClass('in show').hide();
            }
        });

        // Click dimmed overlay (outside dialog) to close — backdrop is disabled globally on this app.
        $(document).on('mousedown', '#customer-history-modal', function (e) {
            if (e.target === this) {
                var $modal = $(this);
                if (typeof $modal.modal === 'function') {
                    $modal.modal('hide');
                } else {
                    $modal.removeClass('in show').hide();
                }
            }
        });
    }

    function waitForJQuery(attempt) {
        if (typeof jQuery !== 'undefined') {
            bindCustomerHistoryModal(jQuery);
            return;
        }
        if ((attempt || 0) < 80) {
            setTimeout(function () {
                waitForJQuery((attempt || 0) + 1);
            }, 50);
        }
    }

    waitForJQuery(0);
})();
</script>
@endonce
