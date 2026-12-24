<style>
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(16px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes pulseBadge {
        0%, 100% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.08); opacity: 0.85; }
    }

    /* --- KCODE OFFICIAL TYPOGRAPHY SYSTEM (29LT Zarid Sans AL) --- */
    @font-face {
        font-family: "29LT Zarid Sans AL";
        src: url("/fonts/29LTZaridSansAL-Regular.woff2") format("woff2"),
             url("{{ asset('fonts/29LTZaridSansAL-Regular.woff2') }}") format("woff2");
        font-weight: 400;
        font-style: normal;
        font-display: swap;
    }
    @font-face {
        font-family: "29LT Zarid Sans AL";
        src: url("/fonts/29LTZaridSansAL-Medium.woff") format("woff"),
             url("{{ asset('fonts/29LTZaridSansAL-Medium.woff') }}") format("woff");
        font-weight: 500;
        font-style: normal;
        font-display: swap;
    }
    @font-face {
        font-family: "29LT Zarid Sans AL";
        src: url("/fonts/29LTZaridSansAL-SemiBold.woff2") format("woff2"),
             url("{{ asset('fonts/29LTZaridSansAL-SemiBold.woff2') }}") format("woff2");
        font-weight: 600;
        font-style: normal;
        font-display: swap;
    }

    :root, html, body, body *, .fi-body, .fi-sidebar, .fi-topbar, .fi-main, .fi-section, .fi-ta, .fi-wi, input, select, textarea, button, span, div, a {
        --font-sans: "29LT Zarid Sans AL", system-ui, -apple-system, sans-serif !important;
        font-family: "29LT Zarid Sans AL", system-ui, -apple-system, sans-serif !important;
    }

    /* Headings & Main Buttons: SemiBold (600) */
    h1, h2, h3, h4, h5, h6, .fi-header-heading, .fi-section-header-heading, .fi-modal-heading, .fi-btn-primary, .fi-btn-action {
        font-weight: 600 !important;
    }

    /* Labels, Table Headers, Badges, Navigation: Medium (500) */
    th, .fi-ta-header-cell, label, .fi-sidebar-item-label, .fi-badge, .fi-stat-label, .fi-breadcrumbs-item {
        font-weight: 500 !important;
    }

    /* Table Body Cells, Inputs, Helper text: Regular (400) */
    td, .fi-ta-cell, input, select, textarea, p, .fi-help-text {
        font-weight: 400 !important;
    }

    /* --- KCODE OFFICIAL INLINE LOGO STYLING --- */
    .fi-logo-svg path {
        stroke: #2E1633;
        transition: stroke 0.2s ease;
    }
    .fi-logo-svg circle {
        fill: #93254E;
        transition: fill 0.2s ease;
    }
    .dark .fi-logo-svg path, html.dark .fi-logo-svg path {
        stroke: #F5F2ED !important;
    }
    .dark .fi-logo-svg circle, html.dark .fi-logo-svg circle {
        fill: #E28AAB !important;
    }

    /* --- KCODE OFFICIAL DESIGN SYSTEM COLOR PALETTE --- */
    :root {
        --kcode-primary: #2E1633;
        --kcode-primary-hover: #463351;
        --kcode-primary-pressed: #200F24;
        --kcode-secondary: #6B2F5F;
        --kcode-secondary-pressed: #E0D6DC;
        --kcode-canvas: #F5F2ED;
        --kcode-surface: #FBFAF7;
        --kcode-surface-warm: #EDE8E4;
        --kcode-surface-deep: #E5DEDA;
        --kcode-text-primary: #2E1633;
        --kcode-text-secondary: #5F565C;
        --text-muted: #7A7077;
        --kcode-berry: #93254E;
        --kcode-berry-light: #E28AAB;
        --kcode-border: #DCD5D2;
        --kcode-border-control: #85787F;
        --cta-bg: #2E1633;
        --cta-hover: #463351;
        --focus-ring: 2px solid #93254E;
        --success: #93254E;
        --error: #C0392B;
        --warning: #D4821A;
        --info: #3A7BD5;
        --navbar-bg: rgba(245, 242, 237, 0.94);
        --navbar-border: rgba(46, 22, 51, 0.08);
        --bg-overlay: rgba(46, 22, 51, 0.55);
    }

    html.dark {
        --kcode-primary: #5A2147;
        --kcode-primary-hover: #732A5B;
        --kcode-primary-pressed: #441735;
        --kcode-secondary: #9D407E;
        --kcode-secondary-pressed: #4A1E3C;
        --kcode-canvas: #170F1A;
        --kcode-surface: #231826;
        --kcode-surface-warm: #2D1F31;
        --kcode-surface-deep: #38273E;
        --kcode-text-primary: #F5F0F3;
        --kcode-text-secondary: #C2B5BF;
        --text-muted: #9A8A97;
        --kcode-on-primary: #FFFFFF;
        --kcode-on-dark: #FAF7F5;
        --kcode-berry-light: #E28AAB;
        --kcode-berry: #B32C5E;
        --kcode-border: #3D2A43;
        --kcode-border-control: #756377;
        --cta-bg: #B32C5E;
        --cta-hover: #E28AAB;
        --cta-text: #FFFFFF;
        --focus-ring: 2px solid #E28AAB;
        --success: #E28AAB;
        --error: #E05046;
        --warning: #D4901A;
        --info: #4A8BE0;
        --navbar-bg: rgba(23, 15, 26, 0.94);
        --navbar-border: rgba(255, 255, 255, 0.08);
        --bg-overlay: rgba(0, 0, 0, 0.75);
    }

    /* LIGHT MODE OVERRIDES */
    html:not(.dark) .fi-layout,
    html:not(.dark) body {
        background-color: var(--kcode-canvas) !important;
        color: var(--kcode-text-primary) !important;
    }
    html:not(.dark) .fi-sidebar {
        background-color: var(--kcode-surface) !important;
        border-left-color: var(--kcode-border) !important;
        border-right-color: var(--kcode-border) !important;
    }
    html:not(.dark) .fi-topbar {
        background-color: var(--navbar-bg) !important;
        border-bottom: 1px solid var(--navbar-border) !important;
        backdrop-filter: blur(8px);
    }
    html:not(.dark) .fi-wi-stats-overview-stat-card,
    html:not(.dark) .fi-wi-widget,
    html:not(.dark) .fi-section,
    html:not(.dark) .fi-ta-content {
        background-color: var(--kcode-surface) !important;
        border: 1px solid var(--kcode-border) !important;
        border-radius: 1.25rem !important;
        box-shadow: 0 6px 20px -3px rgba(46, 22, 51, 0.06) !important;
    }
    html:not(.dark) .fi-wi-stats-overview-stat-card:hover {
        border-color: var(--kcode-berry) !important;
        box-shadow: 0 14px 28px -6px rgba(147, 37, 78, 0.18), 0 0 15px rgba(147, 37, 78, 0.1) !important;
    }

    /* DARK MODE OVERRIDES */
    html.dark .fi-layout,
    html.dark body {
        background-color: var(--kcode-canvas) !important;
        color: var(--kcode-text-primary) !important;
    }
    html.dark .fi-sidebar {
        background-color: var(--kcode-surface) !important;
        border-left-color: var(--kcode-border) !important;
        border-right-color: var(--kcode-border) !important;
    }
    html.dark .fi-topbar {
        background-color: var(--navbar-bg) !important;
        border-bottom: 1px solid var(--navbar-border) !important;
        backdrop-filter: blur(8px);
    }
    html.dark .fi-wi-stats-overview-stat-card,
    html.dark .fi-wi-widget,
    html.dark .fi-section,
    html.dark .fi-ta-content {
        background-color: var(--kcode-surface) !important;
        border: 1px solid var(--kcode-border) !important;
        border-radius: 1.25rem !important;
        box-shadow: 0 8px 25px -4px rgba(0, 0, 0, 0.4) !important;
    }
    html.dark .fi-wi-stats-overview-stat-card:hover {
        border-color: var(--kcode-berry-light) !important;
        box-shadow: 0 14px 28px -6px rgba(226, 138, 171, 0.22), 0 0 20px rgba(226, 138, 171, 0.15) !important;
    }

    /* INPUT CONTROLS & BORDERS */
    html:not(.dark) input, html:not(.dark) select, html:not(.dark) textarea {
        border-color: var(--kcode-border-control) !important;
    }
    html.dark input, html.dark select, html.dark textarea {
        border-color: var(--kcode-border-control) !important;
    }

    /* Entrance Animation for Dashboard Cards */
    .fi-wi-stats-overview-stat-card,
    .fi-wi-widget,
    .fi-ta-content {
        animation: fadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) ease-out forwards !important;
    }
    
    /* Hover Animations for Stat Cards */
    .fi-wi-stats-overview-stat-card {
        transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
    }
    .fi-wi-stats-overview-stat-card:hover {
        transform: translateY(-6px) scale(1.015) !important;
    }
    .fi-wi-stats-overview-stat-card:hover .fi-icon-btn,
    .fi-wi-stats-overview-stat-card:hover svg {
        transform: scale(1.15) rotate(6deg) !important;
        transition: transform 0.3s ease !important;
    }

    /* Sidebar Items Hover & Active */
    .fi-sidebar-item-button {
        border-radius: 9999px !important;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
    }
    .fi-sidebar-item-button:hover {
        transform: translateX(5px) !important;
    }

    /* Table Row Smooth Highlight */
    .fi-ta-row {
        transition: all 0.2s ease !important;
    }
    html:not(.dark) .fi-ta-row:hover {
        background-color: var(--kcode-surface-warm) !important;
    }
    html.dark .fi-ta-row:hover {
        background-color: var(--kcode-surface-warm) !important;
    }

    /* Buttons Interactions & Full Pill Styling */
    .fi-btn {
        border-radius: 9999px !important;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
    }
    .fi-btn-primary {
        background-color: var(--cta-bg) !important;
        color: #ffffff !important;
    }
    .fi-btn-primary:hover {
        background-color: var(--cta-hover) !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 6px 16px -4px rgba(147, 37, 78, 0.35) !important;
    }
    .fi-btn:active {
        transform: translateY(0) scale(0.97) !important;
    }

    /* Focus Ring for Accessibility */
    *:focus-visible {
        outline: var(--focus-ring) !important;
    }

    /* Badges Soft Pulse & Pill Shapes */
    .fi-badge {
        border-radius: 9999px !important;
        transition: all 0.2s ease !important;
    }
    .fi-badge:hover {
        animation: pulseBadge 1.2s infinite ease-in-out !important;
    }

    /* --- OFFICIAL SOLID HEROICONS (MATCHING DASHBOARD STAT CARDS) --- */
    .fi-sidebar-item-icon,
    .fi-sidebar-item-button svg {
        width: 1.25rem !important;
        height: 1.25rem !important;
        color: #93254E !important;
        transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1), color 0.2s ease !important;
        vertical-align: middle !important;
    }
    .fi-sidebar-item:hover .fi-sidebar-item-icon,
    .fi-sidebar-item-button:hover svg {
        transform: scale(1.15) !important;
        color: #6B2F5F !important;
    }
    .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
    .fi-sidebar-item-button[aria-current="page"] svg {
        color: #2E1633 !important;
    }
    html.dark .fi-sidebar-item-icon,
    html.dark .fi-sidebar-item-button svg {
        color: #E28AAB !important;
    }
    html.dark .fi-sidebar-item:hover .fi-sidebar-item-icon,
    html.dark .fi-sidebar-item-button:hover svg {
        color: #FFFFFF !important;
        transform: scale(1.15) !important;
    }

    /* ======================================================== */
    /* --- KCODE AUTHENTICATION / LOGIN PAGE (VERCEL THEMED) --- */
    /* ======================================================== */
    .fi-simple-layout {
        background-color: var(--kcode-canvas) !important;
        color: var(--kcode-text-primary) !important;
        min-height: 100vh !important;
        direction: rtl !important;
    }

    html:not(.dark) .fi-simple-layout {
        background: radial-gradient(circle at 50% 12%, rgba(226, 138, 171, 0.08) 0%, transparent 60%),
                    var(--kcode-canvas) !important;
    }

    html.dark .fi-simple-layout {
        background: radial-gradient(circle at 50% 12%, rgba(147, 37, 78, 0.15) 0%, transparent 60%),
                    var(--kcode-canvas) !important;
    }

    /* Login Main Card */
    .fi-simple-main {
        background-color: #FFFFFF !important;
        border: 1px solid rgba(220, 213, 210, 0.7) !important;
        border-radius: 16px !important;
        box-shadow: 0 16px 45px -8px rgba(46, 22, 51, 0.08) !important;
        padding: 2.25rem 2.25rem !important;
        max-width: 480px !important;
        width: 100% !important;
        transition: all 0.3s ease !important;
    }

    html.dark .fi-simple-main {
        background-color: #231826 !important;
        border-color: rgba(255, 255, 255, 0.1) !important;
        box-shadow: 0 16px 45px -8px rgba(0, 0, 0, 0.6) !important;
    }

    /* Top Bar: User Avatar & KCODE Brand */
    .kcode-auth-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        margin-bottom: 1.25rem;
        direction: rtl;
    }

    .kcode-auth-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 1px solid #D9D3CE;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #2D162B;
        background: transparent;
    }

    html.dark .kcode-auth-avatar {
        border-color: rgba(255, 255, 255, 0.2);
        color: #EDE8E4;
    }

    .kcode-auth-brand-badge {
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }

    .kcode-auth-badge-text {
        color: #93254E;
        font-size: 0.85rem;
        font-weight: 600;
    }

    html.dark .kcode-auth-badge-text {
        color: #F38BA8;
    }

    .kcode-auth-badge-logo {
        font-size: 1.15rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        color: #2D162B;
    }

    html.dark .kcode-auth-badge-logo {
        color: #FFFFFF;
    }

    /* Heading and Subheading */
    .kcode-auth-heading-wrap {
        text-align: center;
        margin-top: 0.25rem;
    }

    .kcode-auth-title {
        font-size: 1.45rem !important;
        font-weight: 700 !important;
        color: #2D162B !important;
        margin: 0 !important;
        letter-spacing: -0.01em !important;
        text-align: center !important;
    }

    html.dark .kcode-auth-title {
        color: #FFFFFF !important;
    }

    .kcode-auth-sub-wrap {
        text-align: center;
        width: 100%;
    }

    .kcode-auth-subtext {
        font-size: 0.82rem !important;
        color: #736B69 !important;
        margin-top: 0.35rem !important;
        margin-bottom: 1.75rem !important;
        font-weight: 400 !important;
        text-align: center !important;
    }

    html.dark .kcode-auth-subtext {
        color: rgba(255, 255, 255, 0.6) !important;
    }

    /* Tabs Segment (ØªØ³Ø¬ÙŠÙ„ Ø§Ù„Ø¯Ø®ÙˆÙ„ / Ø¥Ù†Ø´Ø§Ø¡ Ø­Ø³Ø§Ø¨) */
    .kcode-auth-tabs {
        background: #F2ECE7;
        padding: 4px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        gap: 4px;
        margin-bottom: 1.25rem;
        width: 100%;
        box-sizing: border-box;
        direction: rtl;
    }

    html.dark .kcode-auth-tabs {
        background: rgba(255, 255, 255, 0.06);
    }

    .kcode-auth-tab {
        flex: 1;
        padding: 0.55rem 0.75rem;
        font-size: 0.85rem;
        border-radius: 6px;
        border: none;
        background: transparent;
        color: #7A7471;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        text-align: center;
    }

    .kcode-auth-tab.is-active {
        background: #FFFFFF;
        color: #2D162B;
        font-weight: 600;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
    }

    html.dark .kcode-auth-tab.is-active {
        background: #2C1929;
        color: #FFFFFF;
    }

    /* Form Labels */
    .fi-simple-main .fi-fo-field-label,
    .fi-simple-main .fi-fo-field-label-content {
        font-size: 0.85rem !important;
        font-weight: 600 !important;
        color: #2D162B !important;
        text-align: right !important;
    }

    html.dark .fi-simple-main .fi-fo-field-label,
    html.dark .fi-simple-main .fi-fo-field-label-content {
        color: #EDE8E4 !important;
    }

    .fi-simple-main .fi-fo-field-label-required-mark {
        display: none !important;
    }

    /* Inputs: Soft pastel background tint matching Vercel */
    .fi-simple-main .fi-input-wrp {
        background-color: #EDF2FE !important;
        border: 1px solid #DCD5D2 !important;
        border-radius: 8px !important;
        min-height: 46px !important;
        box-shadow: none !important;
        transition: all 0.2s ease !important;
    }

    html.dark .fi-simple-main .fi-input-wrp {
        background-color: #2D1F31 !important;
        border-color: rgba(255, 255, 255, 0.15) !important;
    }

    .fi-simple-main .fi-input-wrp:focus-within {
        border-color: #2D162B !important;
        box-shadow: 0 0 0 2px rgba(45, 22, 43, 0.12) !important;
    }

    html.dark .fi-simple-main .fi-input-wrp:focus-within {
        border-color: #FFFFFF !important;
        box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.2) !important;
    }

    .fi-simple-main .fi-input-wrp input {
        font-size: 0.88rem !important;
        color: #2D162B !important;
        background-color: transparent !important;
        padding: 0.65rem 0.85rem !important;
    }

    html.dark .fi-simple-main .fi-input-wrp input {
        color: #FFFFFF !important;
    }

    /* Password Eye Reveal Icon (Lucide Style) */
    .fi-simple-main .fi-input-wrp button,
    .fi-simple-main .fi-input-wrp .fi-icon-btn,
    .fi-simple-main .fi-input-wrp-suffix-action {
        color: #8C8480 !important;
        cursor: pointer !important;
        transition: color 0.2s ease !important;
    }

    .fi-simple-main .fi-input-wrp button:hover,
    .fi-simple-main .fi-input-wrp .fi-icon-btn:hover,
    .fi-simple-main .fi-input-wrp-suffix-action:hover {
        color: #2D162B !important;
    }

    html.dark .fi-simple-main .fi-input-wrp button:hover {
        color: #FFFFFF !important;
    }

    /* Checkbox & Labels */
    .fi-simple-main input[type="checkbox"] {
        accent-color: #93254E !important;
        width: 16px !important;
        height: 16px !important;
        border-radius: 4px !important;
        cursor: pointer !important;
    }

    .fi-simple-main .fi-checkbox-label,
    .fi-simple-main label {
        color: #736B69 !important;
        font-size: 0.82rem !important;
    }

    html.dark .fi-simple-main label {
        color: rgba(255, 255, 255, 0.6) !important;
    }

    /* Submit Button (Vercel Style) */
    .fi-simple-main button[type="submit"],
    .fi-simple-main .fi-btn-primary,
    .fi-simple-main .kcode-auth-submit-btn {
        background: #2D162B !important;
        color: #FFFFFF !important;
        border: none !important;
        border-radius: 8px !important;
        min-height: 46px !important;
        font-size: 0.92rem !important;
        font-weight: 600 !important;
        letter-spacing: 0.01em !important;
        box-shadow: 0 4px 14px rgba(45, 22, 43, 0.25) !important;
        transition: all 0.22s ease !important;
        width: 100% !important;
        cursor: pointer !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 0.5rem !important;
    }

    .fi-simple-main button[type="submit"]:hover,
    .fi-simple-main .fi-btn-primary:hover,
    .fi-simple-main .kcode-auth-submit-btn:hover {
        background: #3D1E3A !important;
        transform: translateY(-1px) !important;
        box-shadow: 0 6px 18px rgba(45, 22, 43, 0.35) !important;
    }

    .fi-simple-main button[type="submit"]:active {
        transform: translateY(0) scale(0.99) !important;
    }

    html.dark .fi-simple-main button[type="submit"] {
        background: #93254E !important;
        color: #FFFFFF !important;
    }

    html.dark .fi-simple-main button[type="submit"]:hover {
        background: #B32C5E !important;
    }
</style>
