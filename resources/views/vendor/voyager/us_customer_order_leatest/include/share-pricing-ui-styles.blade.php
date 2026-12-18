@once
    <style>
        /* Shared Share Pricing UI styles (main + per-project + browse/ajax). Keep in one place. */

        /* ===== Common resets ===== */
        .share-pricing-ui,
        .share-pricing-ui .sp-trigger-btn,
        .share-pricing-ui .sp-menu,
        .share-pricing-ui .sp-contact,
        .share-project-pricing-ui,
        .share-project-pricing-ui .spp-trigger-btn,
        .share-project-pricing-ui .spp-menu,
        .share-project-pricing-ui .spp-contact {
            line-height: normal !important;
        }

        /* ===== Main Share Pricing (sp-*) ===== */
        .share-pricing-ui {
            position: relative;
            display: inline-block;
            vertical-align: middle;
        }

        .share-pricing-ui .sp-trigger-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 0;
            padding: 8px 18px 8px 16px;
            border: none;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.03em;
            color: #fff !important;
            text-shadow: 0 1px 1px rgba(0, 0, 0, 0.12);
            background: linear-gradient(135deg, #0f766e 0%, #059669 42%, #16a34a 100%);
            box-shadow:
                0 2px 4px rgba(5, 150, 105, 0.25),
                0 10px 24px rgba(5, 150, 105, 0.32),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
        }

        .share-pricing-ui .sp-trigger-btn::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.18) 0%, transparent 48%);
            pointer-events: none;
        }

        .share-pricing-ui .sp-trigger-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            filter: brightness(1.04);
            box-shadow:
                0 4px 8px rgba(5, 150, 105, 0.3),
                0 14px 30px rgba(5, 150, 105, 0.38),
                inset 0 1px 0 rgba(255, 255, 255, 0.22);
        }

        .share-pricing-ui .sp-trigger-btn:active:not(:disabled) {
            transform: translateY(0);
        }

        .share-pricing-ui .sp-trigger-btn:disabled {
            cursor: wait;
            opacity: 0.88;
        }

        /* Icon-only variant (for status button list) */
        .share-pricing-ui .sp-trigger-btn--icon {
            padding: 6px 10px;
            gap: 0;
        }

        .share-pricing-ui .sp-trigger-btn--icon .sp-label {
            display: none;
        }

        .share-pricing-ui .sp-chevron {
            display: inline-block;
            font-size: 9px;
            opacity: 0.9;
            transition: transform 0.2s ease;
        }

        .share-pricing-ui .sp-trigger-btn[aria-expanded="true"] .sp-chevron {
            transform: rotate(180deg);
        }

        .share-pricing-ui .sp-menu {
            display: none;
            position: absolute;
            top: calc(100% + 8px);
            left: 0;
            z-index: 10050;
            min-width: 280px;
            margin: 0;
            padding: 0;
            list-style: none;
            border-radius: 16px;
            overflow: hidden;
            background: #fff;
            border: 1px solid rgba(15, 23, 42, 0.08);
            box-shadow:
                0 4px 6px -1px rgba(0, 0, 0, 0.06),
                0 20px 40px -12px rgba(15, 23, 42, 0.18),
                0 0 0 1px rgba(255, 255, 255, 0.6) inset;
        }

        .share-pricing-ui .sp-menu::before {
            content: '';
            display: block;
            height: 3px;
            background: linear-gradient(90deg, #25d366, #128c7e, #075e54);
        }

        .share-pricing-ui .sp-menu-head {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 14px 10px;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            border-bottom: 1px solid rgba(15, 23, 42, 0.06);
        }

        .share-pricing-ui .sp-menu-head-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(145deg, #25d366, #128c7e);
            color: #fff;
            box-shadow: 0 4px 10px rgba(37, 211, 102, 0.35);
        }

        .share-pricing-ui .sp-menu-head-title {
            margin: 0;
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.01em;
        }

        .share-pricing-ui .sp-menu-head-sub {
            margin: 2px 0 0;
            font-size: 11px;
            font-weight: 500;
            color: #64748b;
        }

        .share-pricing-ui .sp-contact {
            display: flex !important;
            align-items: center;
            gap: 12px;
            padding: 11px 14px !important;
            margin: 0 !important;
            clear: none !important;
            font-weight: 600 !important;
            color: #1e293b !important;
            text-decoration: none !important;
            border-left: 3px solid transparent;
            transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .share-pricing-ui .sp-contact:hover,
        .share-pricing-ui .sp-contact:focus {
            background: linear-gradient(90deg, rgba(37, 211, 102, 0.08) 0%, rgba(37, 211, 102, 0.02) 100%) !important;
            border-left-color: #25d366 !important;
            color: #0f172a !important;
            outline: none;
        }

        .share-pricing-ui .sp-avatar {
            flex-shrink: 0;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 800;
            color: #fff;
            letter-spacing: 0.02em;
            background: linear-gradient(145deg, #6366f1, #4f46e5);
            box-shadow: 0 2px 8px rgba(79, 70, 229, 0.35);
        }

        .share-pricing-ui .sp-avatar--alt {
            background: linear-gradient(145deg, #0ea5e9, #0284c7);
            box-shadow: 0 2px 8px rgba(14, 165, 233, 0.35);
        }

        .share-pricing-ui .sp-name {
            flex: 1;
            min-width: 0;
            font-size: 13px;
            line-height: 1.35;
        }

        .share-pricing-ui .sp-send-hint {
            flex-shrink: 0;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #94a3b8;
            opacity: 0;
            transform: translateX(4px);
            transition: opacity 0.15s ease, transform 0.15s ease, color 0.15s ease;
        }

        .share-pricing-ui .sp-contact:hover .sp-send-hint {
            opacity: 1;
            transform: translateX(0);
            color: #25d366;
        }

        /* ===== Per-project Share (spp-*) ===== */
        .share-project-pricing-ui {
            position: relative;
            display: inline-block;
            vertical-align: middle;
            margin-left: 8px;
        }

        .share-project-pricing-ui .spp-trigger-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 0;
            padding: 7px 16px 7px 14px;
            border: none;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: 0.03em;
            color: #fff !important;
            text-shadow: 0 1px 1px rgba(0, 0, 0, 0.12);
            background: linear-gradient(135deg, #0f766e 0%, #059669 42%, #16a34a 100%);
            box-shadow:
                0 2px 4px rgba(5, 150, 105, 0.25),
                0 8px 20px rgba(5, 150, 105, 0.28),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
        }

        .share-project-pricing-ui .spp-trigger-btn::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.18) 0%, transparent 48%);
            pointer-events: none;
        }

        .share-project-pricing-ui .spp-trigger-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            filter: brightness(1.04);
            box-shadow:
                0 4px 8px rgba(5, 150, 105, 0.3),
                0 12px 28px rgba(5, 150, 105, 0.35),
                inset 0 1px 0 rgba(255, 255, 255, 0.22);
        }

        .share-project-pricing-ui .spp-trigger-btn:active:not(:disabled) {
            transform: translateY(0);
        }

        .share-project-pricing-ui .spp-trigger-btn:disabled {
            cursor: wait;
            opacity: 0.88;
        }

        .share-project-pricing-ui .spp-chevron {
            display: inline-block;
            font-size: 9px;
            opacity: 0.9;
            transition: transform 0.2s ease;
        }

        .share-project-pricing-ui .spp-trigger-btn[aria-expanded="true"] .spp-chevron {
            transform: rotate(180deg);
        }

        .share-project-pricing-ui .spp-menu {
            display: none;
            position: absolute;
            top: calc(100% + 8px);
            left: 0;
            z-index: 10600;
            min-width: 258px;
            margin: 0;
            padding: 0;
            list-style: none;
            border-radius: 16px;
            overflow: hidden;
            background: #fff;
            border: 1px solid rgba(15, 23, 42, 0.08);
            box-shadow:
                0 4px 6px -1px rgba(0, 0, 0, 0.06),
                0 20px 40px -12px rgba(15, 23, 42, 0.18),
                0 0 0 1px rgba(255, 255, 255, 0.6) inset;
        }

        .share-project-pricing-ui .spp-menu::before {
            content: '';
            display: block;
            height: 3px;
            background: linear-gradient(90deg, #25d366, #128c7e, #075e54);
        }

        .share-project-pricing-ui .spp-menu-head {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 14px 10px;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            border-bottom: 1px solid rgba(15, 23, 42, 0.06);
        }

        .share-project-pricing-ui .spp-menu-head-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(145deg, #25d366, #128c7e);
            color: #fff;
            box-shadow: 0 4px 10px rgba(37, 211, 102, 0.35);
        }

        .share-project-pricing-ui .spp-menu-head-title {
            margin: 0;
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.01em;
        }

        .share-project-pricing-ui .spp-menu-head-sub {
            margin: 2px 0 0;
            font-size: 11px;
            font-weight: 500;
            color: #64748b;
        }

        .share-project-pricing-ui .spp-contact {
            display: flex !important;
            align-items: center;
            gap: 12px;
            padding: 11px 14px !important;
            margin: 0 !important;
            clear: none !important;
            font-weight: 500 !important;
            color: #1e293b !important;
            text-decoration: none !important;
            border-left: 3px solid transparent;
            transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .share-project-pricing-ui .spp-contact:hover,
        .share-project-pricing-ui .spp-contact:focus {
            background: linear-gradient(90deg, rgba(37, 211, 102, 0.08) 0%, rgba(37, 211, 102, 0.02) 100%) !important;
            border-left-color: #25d366 !important;
            color: #0f172a !important;
            outline: none;
        }

        .share-project-pricing-ui .spp-avatar {
            flex-shrink: 0;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            color: #fff;
            letter-spacing: 0.02em;
            background: linear-gradient(145deg, #6366f1, #4f46e5);
            box-shadow: 0 2px 8px rgba(79, 70, 229, 0.35);
        }

        .share-project-pricing-ui .spp-avatar--alt {
            background: linear-gradient(145deg, #0ea5e9, #0284c7);
            box-shadow: 0 2px 8px rgba(14, 165, 233, 0.35);
        }

        .share-project-pricing-ui .spp-name {
            flex: 1;
            min-width: 0;
            font-size: 13px;
            line-height: 1.35;
        }

        .share-project-pricing-ui .spp-send-hint {
            flex-shrink: 0;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #94a3b8;
            opacity: 0;
            transform: translateX(4px);
            transition: opacity 0.15s ease, transform 0.15s ease, color 0.15s ease;
        }

        .share-project-pricing-ui .spp-contact:hover .spp-send-hint {
            opacity: 1;
            transform: translateX(0);
            color: #25d366;
        }
    </style>
@endonce

