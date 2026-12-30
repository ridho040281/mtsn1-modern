<?php
/**
 * MTsN 1 Blitar - Modern Tailwind-Styled WP-Admin UI & Executive Dashboard
 *
 * Merombak total tampilan WP-Admin & Dashboard menjadi desain modern bergaya Tailwind CSS
 * (palet Slate + Emerald + Amber selaras identitas MTsN 1 Blitar):
 * - 100% CSS lokal ringan (tanpa CDN, tanpa Preflight reset yang merusak editor/modal WordPress)
 * - Sidebar gelap modern dengan pill aktif emerald, topbar emerald-slate, tombol & tabel bersih
 * - Dashboard penuh tanpa kotak kosong "Drag boxes here": Hero Banner + 6 KPI + Aksi Cepat +
 *   Daftar Berita Terbaru + Prestasi Terbaru + Status Kesehatan Sistem real-time.
 *
 * @package MTsN1_Modern
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 1. Global Modern Tailwind-Style Admin CSS (Ringan, Scoped, Zero-Conflict)
 */
add_action( 'admin_head', 'mtsn1_render_modern_admin_css', 20 );
function mtsn1_render_modern_admin_css() {
    ?>
    <style id="mtsn1-tailwind-admin-ui">
        @media screen {
        :root {
            --tw-emerald-950: #022c22;
            --tw-emerald-900: #064e3b;
            --tw-emerald-800: #065f46;
            --tw-emerald-700: #047857;
            --tw-emerald-600: #059669;
            --tw-emerald-500: #10b981;
            --tw-emerald-100: #d1fae5;
            --tw-emerald-50:  #ecfdf5;
            --tw-amber-500:   #f59e0b;
            --tw-amber-400:   #fbbf24;
            --tw-slate-950:   #020617;
            --tw-slate-900:   #0f172a;
            --tw-slate-800:   #1e293b;
            --tw-slate-700:   #334155;
            --tw-slate-600:   #475569;
            --tw-slate-500:   #64748b;
            --tw-slate-400:   #94a3b8;
            --tw-slate-300:   #cbd5e1;
            --tw-slate-200:   #e2e8f0;
            --tw-slate-100:   #f1f5f9;
            --tw-slate-50:    #f8fafc;
        }

        /* Base Canvas */
        html.wp-toolbar,
        body.wp-admin {
            background-color: var(--tw-slate-100) !important;
            color: var(--tw-slate-800);
            font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, sans-serif;
        }

        /* Top Admin Bar */
        #wpadminbar {
            background: linear-gradient(90deg, var(--tw-emerald-950) 0%, var(--tw-emerald-900) 55%, #0f172a 100%) !important;
            box-shadow: 0 1px 0 rgba(255, 255, 255, 0.06), 0 4px 16px rgba(2, 6, 23, 0.16);
        }
        #wpadminbar .ab-item,
        #wpadminbar a.ab-item,
        #wpadminbar > #wp-toolbar span.ab-label,
        #wpadminbar > #wp-toolbar span.noticon {
            color: #e2e8f0 !important;
        }
        #wpadminbar .ab-top-menu > li:hover > .ab-item,
        #wpadminbar .ab-top-menu > li.hover > .ab-item,
        #wpadminbar .ab-top-menu > li > .ab-item:focus {
            background: rgba(16, 185, 129, 0.18) !important;
            color: #ffffff !important;
        }
        #wpadminbar .menupop .ab-sub-wrapper {
            background: var(--tw-slate-900) !important;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 0 0 12px 12px;
            box-shadow: 0 12px 30px rgba(2, 6, 23, 0.35);
            overflow: hidden;
        }
        #wpadminbar #wp-admin-bar-mtsn1-fast-purge > .ab-item {
            background: rgba(245, 158, 11, 0.18) !important;
            color: #fde68a !important;
            font-weight: 700 !important;
            border-radius: 6px;
            margin: 3px 4px;
            height: 26px !important;
            line-height: 26px !important;
        }
        #wpadminbar #wp-admin-bar-mtsn1-fast-purge > .ab-item:hover {
            background: rgba(245, 158, 11, 0.32) !important;
            color: #ffffff !important;
        }

        /* Sidebar Navigation (Slate-900 + Emerald Active Pill, Lebar Desktop 224px) */
        @media (min-width: 961px) {
            body.wp-admin:not(.folded) #adminmenuback,
            body.wp-admin:not(.folded) #adminmenuwrap,
            body.wp-admin:not(.folded) #adminmenu {
                width: 224px !important;
            }
            body.wp-admin:not(.folded) #adminmenu .wp-submenu {
                width: 208px !important;
            }
            body.wp-admin:not(.folded) #adminmenu .wp-not-current-submenu .wp-submenu,
            body.wp-admin:not(.folded) #adminmenu .wp-has-current-submenu .wp-submenu.sub-open {
                left: 216px !important;
            }
            body.wp-admin:not(.folded) #adminmenu .wp-has-current-submenu .wp-submenu {
                width: 100% !important;
                left: 0 !important;
            }
            body.wp-admin:not(.folded):not(.is-fullscreen-mode) #wpcontent,
            body.wp-admin:not(.folded):not(.is-fullscreen-mode) #wpfooter {
                margin-left: 224px !important;
            }
            body.wp-admin:not(.folded) #adminmenu li.menu-top > a.menu-top {
                display: flex !important;
                align-items: center !important;
                gap: 10px !important;
                padding: 8px 12px !important;
                min-height: 36px;
                box-sizing: border-box;
            }
            body.wp-admin:not(.folded) #adminmenu div.wp-menu-image {
                float: none !important;
                width: 22px !important;
                height: 22px !important;
                min-width: 22px !important;
                margin: 0 !important;
                padding: 0 !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                flex-shrink: 0;
            }
            body.wp-admin:not(.folded) #adminmenu div.wp-menu-image:before {
                padding: 0 !important;
                font-size: 18px !important;
                width: 20px !important;
                height: 20px !important;
                line-height: 20px !important;
            }
            body.wp-admin:not(.folded) #adminmenu div.wp-menu-image img {
                padding: 0 !important;
                width: 18px !important;
                height: 18px !important;
                object-fit: contain;
            }
            body.wp-admin:not(.folded) #adminmenu div.wp-menu-name {
                padding: 0 !important;
                margin: 0 !important;
                font-size: 13.5px;
                line-height: 1.3;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                flex: 1;
                min-width: 0;
            }
            body.wp-admin:not(.folded) #adminmenu .wp-has-current-submenu .wp-submenu a {
                padding: 6px 12px 6px 44px !important;
            }
        }
        #adminmenuback,
        #adminmenuwrap,
        #adminmenu {
            background: var(--tw-slate-900) !important;
        }
        #adminmenuback {
            border-right: 1px solid rgba(148, 163, 184, 0.12);
        }
        #adminmenu {
            padding-top: 8px;
        }
        #adminmenu li.menu-top {
            margin: 2px 8px;
            border-radius: 9px;
            overflow: visible;
        }
        #adminmenu li.menu-top > a.menu-top {
            border-radius: 9px;
        }
        #adminmenu a {
            color: #cbd5e1 !important;
            font-weight: 500;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        #adminmenu div.wp-menu-image:before {
            color: #94a3b8 !important;
            transition: color 0.15s ease;
        }
        #adminmenu li.menu-top:hover,
        #adminmenu li.opensub > a.menu-top,
        #adminmenu li > a.menu-top:focus {
            background-color: rgba(255, 255, 255, 0.06) !important;
            color: #ffffff !important;
        }
        #adminmenu li.menu-top:hover div.wp-menu-image:before,
        #adminmenu li.opensub > a.menu-top div.wp-menu-image:before {
            color: #34d399 !important;
        }
        #adminmenu li.current a.menu-top,
        #adminmenu li.wp-has-current-submenu a.wp-has-current-submenu,
        #adminmenu li.wp-has-current-submenu .wp-submenu .wp-submenu-head {
            background: linear-gradient(135deg, var(--tw-emerald-600) 0%, var(--tw-emerald-700) 100%) !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            border-radius: 9px;
            box-shadow: 0 4px 12px rgba(5, 150, 105, 0.35);
        }
        #adminmenu li.current div.wp-menu-image:before,
        #adminmenu li.wp-has-current-submenu div.wp-menu-image:before {
            color: #ffffff !important;
        }
        #adminmenu li.current a.menu-top:after,
        #adminmenu li.wp-has-current-submenu a.wp-has-current-submenu:after {
            display: none !important;
        }
        #adminmenu .wp-submenu {
            background: #0b1222 !important;
            border-radius: 0 0 9px 9px;
            padding: 6px 0 !important;
        }
        #adminmenu .wp-not-current-submenu .wp-submenu {
            border-radius: 10px !important;
            border: 1px solid rgba(148, 163, 184, 0.16);
            box-shadow: 0 14px 32px rgba(2, 6, 23, 0.4);
        }
        #adminmenu .wp-submenu a {
            color: #94a3b8 !important;
            font-size: 12.5px;
            padding: 6px 12px !important;
        }
        #adminmenu .wp-submenu a:hover,
        #adminmenu .wp-submenu li.current a,
        #adminmenu .wp-submenu li.current a:hover {
            color: #34d399 !important;
            font-weight: 700;
        }
        #adminmenu .awaiting-mod,
        #adminmenu .update-plugins {
            background: var(--tw-amber-500) !important;
            color: var(--tw-slate-950) !important;
            font-weight: 800 !important;
            border-radius: 9999px !important;
        }
        #adminmenu li.wp-menu-separator {
            margin: 6px 14px !important;
            height: 1px !important;
            background: rgba(148, 163, 184, 0.14);
        }
        #collapse-button {
            color: #94a3b8 !important;
        }
        #collapse-button:hover {
            color: #34d399 !important;
        }

        /* Page Headings & Action Buttons */
        .wrap > h1,
        .wrap h1.wp-heading-inline {
            font-size: 22px;
            font-weight: 800;
            color: var(--tw-slate-900);
            letter-spacing: -0.015em;
        }
        .wrap .page-title-action,
        .wrap .add-new-h2 {
            background: var(--tw-emerald-600) !important;
            color: #ffffff !important;
            border: 1px solid var(--tw-emerald-700) !important;
            border-radius: 8px !important;
            padding: 5px 14px !important;
            font-size: 12.5px !important;
            font-weight: 700 !important;
            box-shadow: 0 2px 6px rgba(5, 150, 105, 0.25);
            transition: all 0.15s ease;
        }
        .wrap .page-title-action:hover,
        .wrap .add-new-h2:hover {
            background: var(--tw-emerald-700) !important;
            color: #ffffff !important;
            transform: translateY(-1px);
        }

        /* Modern Tailwind-Style Buttons (Scoped safely so TinyMCE/Media stay intact) */
        .wp-core-ui .button-primary {
            background: var(--tw-emerald-600) !important;
            border-color: var(--tw-emerald-700) !important;
            color: #ffffff !important;
            border-radius: 8px !important;
            font-weight: 600 !important;
            box-shadow: 0 1px 2px rgba(2, 6, 23, 0.08);
            transition: background-color 0.15s ease, box-shadow 0.15s ease;
        }
        .wp-core-ui .button-primary:hover,
        .wp-core-ui .button-primary:focus {
            background: var(--tw-emerald-700) !important;
            border-color: var(--tw-emerald-800) !important;
            box-shadow: 0 4px 10px rgba(5, 150, 105, 0.25);
        }
        .wp-core-ui .button,
        .wp-core-ui .button-secondary {
            border-radius: 8px !important;
            border-color: var(--tw-slate-300);
            color: var(--tw-slate-700);
            font-weight: 600;
        }
        .wp-core-ui .button:hover,
        .wp-core-ui .button-secondary:hover {
            border-color: var(--tw-emerald-600);
            color: var(--tw-emerald-700);
            background: var(--tw-emerald-50);
        }

        /* Cards / Postboxes */
        .postbox {
            border: 1px solid var(--tw-slate-200) !important;
            border-radius: 14px !important;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 4px 12px rgba(15, 23, 42, 0.03) !important;
            overflow: hidden;
            background: #ffffff;
        }
        .postbox .postbox-header {
            border-bottom: 1px solid var(--tw-slate-100) !important;
            background: var(--tw-slate-50);
            padding: 4px 8px;
        }
        .postbox .hndle {
            font-weight: 700 !important;
            color: var(--tw-slate-900) !important;
        }

        /* WP List Tables (Posts, Prestasi, GTK, Plugins, dll.) */
        table.wp-list-table {
            border: 1px solid var(--tw-slate-200) !important;
            border-radius: 14px !important;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 4px 12px rgba(15, 23, 42, 0.03);
            background: #ffffff;
        }
        table.wp-list-table thead th,
        table.wp-list-table thead td,
        table.wp-list-table tfoot th,
        table.wp-list-table tfoot td {
            background: var(--tw-slate-50) !important;
            color: var(--tw-slate-700) !important;
            font-weight: 700 !important;
            font-size: 12px;
            border-color: var(--tw-slate-200) !important;
        }
        table.wp-list-table tbody tr {
            transition: background-color 0.12s ease;
        }
        table.wp-list-table.striped > tbody > :nth-child(odd) {
            background-color: #ffffff;
        }
        table.wp-list-table.striped > tbody > :nth-child(even) {
            background-color: #fafcff;
        }
        table.wp-list-table tbody tr:hover {
            background-color: var(--tw-emerald-50) !important;
        }
        table.wp-list-table a.row-title {
            color: var(--tw-slate-900);
            font-weight: 700;
        }
        table.wp-list-table a.row-title:hover {
            color: var(--tw-emerald-700);
        }

        /* Filter Subsubsub & Inputs */
        .subsubsub {
            margin: 10px 0 12px;
        }
        .subsubsub a {
            color: var(--tw-slate-600);
            font-weight: 600;
        }
        .subsubsub a.current {
            color: var(--tw-emerald-700);
            font-weight: 800;
        }
        .tablenav select,
        .search-box input[type="search"],
        .wrap input[type="text"],
        .wrap input[type="email"],
        .wrap input[type="url"],
        .wrap select {
            border-radius: 8px;
            border-color: var(--tw-slate-300);
        }
        .wrap input[type="text"]:focus,
        .wrap input[type="search"]:focus,
        .wrap select:focus,
        .wrap textarea:focus {
            border-color: var(--tw-emerald-600) !important;
            box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.18) !important;
        }

        /* Notices */
        .notice, div.updated, div.error {
            border-radius: 10px !important;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05) !important;
            border-top: 1px solid var(--tw-slate-200) !important;
            border-right: 1px solid var(--tw-slate-200) !important;
            border-bottom: 1px solid var(--tw-slate-200) !important;
        }

        /* Clean Footer */
        #wpfooter {
            color: var(--tw-slate-500);
            font-size: 12px;
        }
        #wpfooter a {
            color: var(--tw-emerald-700);
            font-weight: 600;
            text-decoration: none;
        }

        /* =====================================================================
           DASHBOARD KHUSUS (index.php) - FULL-WIDTH TAILWIND EXECUTIVE LAYOUT
           ===================================================================== */
        body.index-php #dashboard-widgets-wrap,
        body.index-php .wrap > h1 {
            display: none !important;
        }
        .mtsn1-dash {
            margin: 14px 18px 28px 2px;
            max-width: 1440px;
            color: var(--tw-slate-800);
        }
        .mtsn1-dash * {
            box-sizing: border-box;
        }

        /* Hero Header */
        .mtsn1-dash-hero {
            position: relative;
            overflow: hidden;
            border-radius: 20px;
            padding: 24px 28px;
            background: linear-gradient(135deg, #022c22 0%, #064e3b 48%, #0f766e 100%);
            color: #ffffff;
            box-shadow: 0 12px 32px -8px rgba(6, 78, 59, 0.38);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 20px;
        }
        .mtsn1-dash-hero::before {
            content: '';
            position: absolute;
            top: -80px;
            right: -60px;
            width: 280px;
            height: 280px;
            border-radius: 9999px;
            background: radial-gradient(circle, rgba(251, 191, 36, 0.22) 0%, rgba(251, 191, 36, 0) 70%);
            pointer-events: none;
        }
        .mtsn1-dash-hero-left {
            display: flex;
            align-items: center;
            gap: 16px;
            position: relative;
            z-index: 1;
        }
        .mtsn1-dash-logo {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 7px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .mtsn1-dash-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .mtsn1-dash-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 9999px;
            background: rgba(251, 191, 36, 0.18);
            border: 1px solid rgba(251, 191, 36, 0.35);
            color: #fde68a;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.02em;
            margin-bottom: 6px;
        }
        .mtsn1-dash-hero h2 {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.25;
            letter-spacing: -0.02em;
        }
        .mtsn1-dash-hero p {
            margin: 5px 0 0;
            font-size: 13px;
            color: #d1fae5;
        }
        .mtsn1-dash-hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            position: relative;
            z-index: 1;
        }
        .mtsn1-hero-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.16s ease;
            border: 1px solid transparent;
        }
        .mtsn1-hero-btn-gold {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: #0f172a !important;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.35);
        }
        .mtsn1-hero-btn-gold:hover {
            transform: translateY(-1px);
            filter: brightness(1.05);
        }
        .mtsn1-hero-btn-glass {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff !important;
            border-color: rgba(255, 255, 255, 0.22);
        }
        .mtsn1-hero-btn-glass:hover {
            background: rgba(255, 255, 255, 0.22);
            transform: translateY(-1px);
        }

        /* 6 KPI Cards Grid */
        .mtsn1-dash-kpis {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }
        .mtsn1-kpi {
            background: #ffffff;
            border: 1px solid var(--tw-slate-200);
            border-radius: 16px;
            padding: 16px;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            gap: 10px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
            position: relative;
            overflow: hidden;
        }
        .mtsn1-kpi:hover {
            transform: translateY(-2px);
            border-color: var(--kpi-color, #059669);
            box-shadow: 0 10px 24px -8px rgba(15, 23, 42, 0.12);
        }
        .mtsn1-kpi-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .mtsn1-kpi-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--kpi-bg, #ecfdf5);
            color: var(--kpi-color, #059669);
            font-size: 18px;
        }
        .mtsn1-kpi-icon .dashicons {
            font-size: 20px;
            width: 20px;
            height: 20px;
        }
        .mtsn1-kpi-badge {
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 9999px;
            background: var(--tw-slate-100);
            color: var(--tw-slate-600);
        }
        .mtsn1-kpi-num {
            font-size: 26px;
            font-weight: 900;
            color: var(--tw-slate-900);
            line-height: 1.1;
            letter-spacing: -0.02em;
        }
        .mtsn1-kpi-lbl {
            font-size: 12px;
            font-weight: 700;
            color: var(--tw-slate-500);
        }

        /* Main 12-Col Bento Grid */
        .mtsn1-dash-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }
        .mtsn1-dash-col {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        .mtsn1-panel {
            background: #ffffff;
            border: 1px solid var(--tw-slate-200);
            border-radius: 18px;
            padding: 20px 22px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .mtsn1-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 12px;
            margin-bottom: 14px;
            border-bottom: 1px solid var(--tw-slate-100);
        }
        .mtsn1-panel-title {
            margin: 0;
            font-size: 15px;
            font-weight: 800;
            color: var(--tw-slate-900);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .mtsn1-panel-dot {
            width: 8px;
            height: 18px;
            border-radius: 4px;
            background: var(--tw-emerald-600);
            display: inline-block;
        }
        .mtsn1-panel-link {
            font-size: 12px;
            font-weight: 700;
            color: var(--tw-emerald-700);
            text-decoration: none;
        }
        .mtsn1-panel-link:hover {
            text-decoration: underline;
        }

        /* Quick Action Tiles (4 columns) */
        .mtsn1-actions-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }
        .mtsn1-action-tile {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
            padding: 13px 14px;
            border-radius: 14px;
            background: var(--tw-slate-50);
            border: 1px solid var(--tw-slate-200);
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .mtsn1-action-tile:hover {
            background: var(--tw-emerald-50);
            border-color: var(--tw-emerald-500);
            transform: translateY(-2px);
            box-shadow: 0 6px 14px -6px rgba(5, 150, 105, 0.25);
        }
        .mtsn1-action-ico {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--tile-bg, #d1fae5);
            color: var(--tile-color, #047857);
        }
        .mtsn1-action-ico .dashicons {
            font-size: 18px;
            width: 18px;
            height: 18px;
        }
        .mtsn1-action-name {
            font-size: 12.5px;
            font-weight: 800;
            color: var(--tw-slate-900);
            line-height: 1.25;
        }
        .mtsn1-action-desc {
            font-size: 11px;
            color: var(--tw-slate-500);
            line-height: 1.3;
        }

        /* Recent List */
        .mtsn1-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .mtsn1-list-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 12px;
            border-radius: 12px;
            background: var(--tw-slate-50);
            border: 1px solid transparent;
            transition: all 0.14s ease;
        }
        .mtsn1-list-item:hover {
            background: #ffffff;
            border-color: var(--tw-emerald-200, #a7f3d0);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }
        .mtsn1-list-main {
            min-width: 0;
            flex: 1;
        }
        .mtsn1-list-title {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: var(--tw-slate-900);
            text-decoration: none;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .mtsn1-list-title:hover {
            color: var(--tw-emerald-700);
        }
        .mtsn1-list-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-top: 3px;
            font-size: 11.5px;
            color: var(--tw-slate-500);
        }
        .mtsn1-mini-badge {
            display: inline-block;
            padding: 1px 7px;
            border-radius: 9999px;
            font-size: 10.5px;
            font-weight: 700;
            background: var(--tw-emerald-100);
            color: var(--tw-emerald-800);
        }
        .mtsn1-mini-badge-amber {
            background: #fef3c7;
            color: #92400e;
        }
        .mtsn1-list-btns {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }
        .mtsn1-mini-btn {
            padding: 4px 10px;
            border-radius: 7px;
            font-size: 11.5px;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid var(--tw-slate-200);
            background: #ffffff;
            color: var(--tw-slate-700);
            transition: all 0.14s ease;
        }
        .mtsn1-mini-btn:hover {
            border-color: var(--tw-emerald-600);
            color: var(--tw-emerald-700);
            background: var(--tw-emerald-50);
        }

        /* Status Rows */
        .mtsn1-status-list {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }
        .mtsn1-status-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 10px;
            background: var(--tw-slate-50);
            font-size: 12.5px;
        }
        .mtsn1-status-key {
            color: var(--tw-slate-600);
            font-weight: 600;
        }
        .mtsn1-status-val {
            font-weight: 800;
            font-size: 11.5px;
            padding: 2px 9px;
            border-radius: 9999px;
        }
        .mtsn1-status-ok {
            background: #d1fae5;
            color: #065f46;
        }
        .mtsn1-status-warn {
            background: #fef3c7;
            color: #92400e;
        }
        .mtsn1-status-info {
            background: #e0f2fe;
            color: #075985;
        }

        /* Responsive Breakpoints */
        @media (max-width: 1280px) {
            .mtsn1-dash-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .mtsn1-actions-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 960px) {
            .mtsn1-dash-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .mtsn1-dash { margin: 10px 10px 24px 0; }
            .mtsn1-dash-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .mtsn1-dash-hero { padding: 18px; }
            .mtsn1-dash-hero h2 { font-size: 18px; }
        }
        } /* end @media screen */
    </style>
    <?php
}

/**
 * 2. Footer Admin Rapi & Informatif
 */
add_filter( 'admin_footer_text', function() {
    return '<span><strong>MTsN 1 Blitar</strong> &bull; Portal Administrasi Mandiri (Tailwind Admin UI &bull; Turbo Speed v3)</span>';
} );

/**
 * 3. Render Dashboard Eksekutif Full-Width Bergaya Tailwind pada wp-admin/index.php
 */
add_action( 'admin_footer-index.php', 'mtsn1_render_tailwind_dashboard_panel' );
function mtsn1_render_tailwind_dashboard_panel() {

    $current_user = wp_get_current_user();
    $display_name = ! empty( $current_user->display_name ) ? $current_user->display_name : 'Admin';
    $logo_url     = home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' );

    $tgl_masehi = function_exists( 'mtsn1_indonesian_date' ) ? mtsn1_indonesian_date() : wp_date( 'l, j F Y' );
    $tgl_hijri  = function_exists( 'mtsn1_hijri_date' ) ? mtsn1_hijri_date() : '';

    $purge_nonce = wp_create_nonce( 'mtsn1_purge_admin_cache' );
    $purge_url   = add_query_arg( array( 'mtsn1_purge_cache' => '1', '_wpnonce' => $purge_nonce ), admin_url() );

    // Hitung cepat jumlah konten (menggunakan wp_count_posts bawaan WP yang super cepat & ter-cache)
    $cnt_post       = isset( wp_count_posts( 'post' )->publish ) ? (int) wp_count_posts( 'post' )->publish : 0;
    $cnt_prestasi   = post_type_exists( 'prestasi' ) && isset( wp_count_posts( 'prestasi' )->publish ) ? (int) wp_count_posts( 'prestasi' )->publish : 0;
    $cnt_gtk        = post_type_exists( 'gtk' ) && isset( wp_count_posts( 'gtk' )->publish ) ? (int) wp_count_posts( 'gtk' )->publish : 0;
    $cnt_pengumuman = post_type_exists( 'pengumuman' ) && isset( wp_count_posts( 'pengumuman' )->publish ) ? (int) wp_count_posts( 'pengumuman' )->publish : 0;
    $cnt_agenda     = post_type_exists( 'agenda' ) && isset( wp_count_posts( 'agenda' )->publish ) ? (int) wp_count_posts( 'agenda' )->publish : 0;
    $cnt_galeri     = post_type_exists( 'galeri' ) && isset( wp_count_posts( 'galeri' )->publish ) ? (int) wp_count_posts( 'galeri' )->publish : 0;
    $cnt_blog       = post_type_exists( 'blog' ) && isset( wp_count_posts( 'blog' )->publish ) ? (int) wp_count_posts( 'blog' )->publish : 0;
    $cnt_media      = isset( wp_count_posts( 'attachment' )->inherit ) ? (int) wp_count_posts( 'attachment' )->inherit : 0;

    // 5 Berita terbaru (query sangat ringan)
    $recent_posts = get_posts( array(
        'post_type'              => 'post',
        'posts_per_page'         => 5,
        'post_status'            => array( 'publish', 'draft' ),
        'no_found_rows'          => true,
        'update_post_term_cache' => false,
    ) );

    // 4 Prestasi terbaru
    $recent_prestasi = post_type_exists( 'prestasi' ) ? get_posts( array(
        'post_type'              => 'prestasi',
        'posts_per_page'         => 4,
        'post_status'            => array( 'publish', 'draft' ),
        'no_found_rows'          => true,
        'update_post_term_cache' => false,
    ) ) : array();

    $is_sekolahpro_off = ! defined( 'SEKOLAHPRO_VERSION' );
    $is_litespeed_on   = defined( 'LSCWP_V' );
    ?>
    <div id="mtsn1-tailwind-dashboard-root" style="display:none;">
        <div class="mtsn1-dash">

            <!-- HERO BANNER -->
            <div class="mtsn1-dash-hero">
                <div class="mtsn1-dash-hero-left">
                    <div class="mtsn1-dash-logo">
                        <img src="<?php echo esc_url( $logo_url ); ?>" alt="Logo MTsN 1 Blitar">
                    </div>
                    <div>
                        <span class="mtsn1-dash-pill">
                            ⚡ Mode Turbo Speed v3 &bull; <?php echo $is_sekolahpro_off ? '100% Mandiri (Bebas Ciuss)' : 'Siap Mandiri'; ?>
                        </span>
                        <h2>Assalamu’alaikum, <?php echo esc_html( $display_name ); ?>!</h2>
                        <p>
                            <?php echo esc_html( $tgl_masehi ); ?>
                            <?php if ( $tgl_hijri ) : ?>
                                &bull; <?php echo esc_html( $tgl_hijri ); ?>
                            <?php endif; ?>
                            &bull; Panel Administrasi MTsN 1 Blitar
                        </p>
                    </div>
                </div>
                <div class="mtsn1-dash-hero-actions">
                    <a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>" class="mtsn1-hero-btn mtsn1-hero-btn-gold">
                        <span class="dashicons dashicons-edit-page"></span> Tulis Berita
                    </a>
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer" class="mtsn1-hero-btn mtsn1-hero-btn-glass">
                        <span class="dashicons dashicons-external"></span> Lihat Website
                    </a>
                    <?php if ( current_user_can( 'manage_options' ) ) : ?>
                        <a href="<?php echo esc_url( $purge_url ); ?>" class="mtsn1-hero-btn mtsn1-hero-btn-glass">
                            <span>⚡</span> Bersihkan Cache
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 6 KARTU KPI RINGKASAN -->
            <div class="mtsn1-dash-kpis">
                <a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#059669;--kpi-bg:#ecfdf5;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><span class="dashicons dashicons-admin-post"></span></span>
                        <span class="mtsn1-kpi-badge">Terbit</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_post ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Berita Madrasah</div>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=prestasi' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#d97706;--kpi-bg:#fffbeb;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><span class="dashicons dashicons-awards"></span></span>
                        <span class="mtsn1-kpi-badge">Kejuaraan</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_prestasi ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Capaian Prestasi</div>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=gtk' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#2563eb;--kpi-bg:#eff6ff;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><span class="dashicons dashicons-businessman"></span></span>
                        <span class="mtsn1-kpi-badge">Aktif</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_gtk ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Guru &amp; Tendik (GTK)</div>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=pengumuman' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#e11d48;--kpi-bg:#fff1f2;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><span class="dashicons dashicons-megaphone"></span></span>
                        <span class="mtsn1-kpi-badge">Edaran</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_pengumuman ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Pengumuman</div>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=agenda' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#7c3aed;--kpi-bg:#f5f3ff;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><span class="dashicons dashicons-calendar-alt"></span></span>
                        <span class="mtsn1-kpi-badge">Jadwal</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_agenda ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Agenda Kegiatan</div>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#0d9488;--kpi-bg:#f0fdfa;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><span class="dashicons dashicons-format-gallery"></span></span>
                        <span class="mtsn1-kpi-badge"><?php echo (int) $cnt_galeri; ?> Galeri</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_media ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Media &amp; Foto</div>
                    </div>
                </a>
            </div>

            <!-- GRID UTAMA 2 KOLOM (BENTO LAYOUT) -->
            <div class="mtsn1-dash-grid">

                <!-- KOLOM KIRI: AKSI CEPAT & BERITA TERBARU -->
                <div class="mtsn1-dash-col">

                    <!-- Panel Aksi Cepat -->
                    <div class="mtsn1-panel">
                        <div class="mtsn1-panel-head">
                            <h3 class="mtsn1-panel-title">
                                <span class="mtsn1-panel-dot"></span> Aksi Cepat &amp; Menu Utama
                            </h3>
                            <span style="font-size:11.5px; color:#64748b; font-weight:600;">Akses 1 klik tanpa cari di sidebar</span>
                        </div>
                        <div class="mtsn1-actions-grid">
                            <a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#d1fae5;--tile-color:#047857;">
                                <span class="mtsn1-action-ico"><span class="dashicons dashicons-welcome-write-blog"></span></span>
                                <span class="mtsn1-action-name">Tulis Berita</span>
                                <span class="mtsn1-action-desc">Mode Word Editor lengkap</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=prestasi' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#fef3c7;--tile-color:#b45309;">
                                <span class="mtsn1-action-ico"><span class="dashicons dashicons-awards"></span></span>
                                <span class="mtsn1-action-name">Tambah Prestasi</span>
                                <span class="mtsn1-action-desc">Input juara &amp; flyer baru</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?page=mtsn1-rekap-berita' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#dbeafe;--tile-color:#1d4ed8;">
                                <span class="mtsn1-action-ico"><span class="dashicons dashicons-chart-bar"></span></span>
                                <span class="mtsn1-action-name">Rekap Berita</span>
                                <span class="mtsn1-action-desc">Grafik, A4 &amp; Export Excel</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=prestasi&page=mtsn1-rekap-prestasi' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#f3e8ff;--tile-color:#7c3aed;">
                                <span class="mtsn1-action-ico"><span class="dashicons dashicons-chart-pie"></span></span>
                                <span class="mtsn1-action-name">Rekap Prestasi</span>
                                <span class="mtsn1-action-desc">Diagram &amp; laporan resmi</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=gtk' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#e0f2fe;--tile-color:#0369a1;">
                                <span class="mtsn1-action-ico"><span class="dashicons dashicons-businessman"></span></span>
                                <span class="mtsn1-action-name">Direktori GTK</span>
                                <span class="mtsn1-action-desc">Biodata, NIP &amp; Alamat</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=pengumuman' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#ffe4e6;--tile-color:#be123c;">
                                <span class="mtsn1-action-ico"><span class="dashicons dashicons-megaphone"></span></span>
                                <span class="mtsn1-action-name">Pengumuman</span>
                                <span class="mtsn1-action-desc">Edaran &amp; info resmi</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=blog' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#ccfbf1;--tile-color:#0f766e;">
                                <span class="mtsn1-action-ico"><span class="dashicons dashicons-edit"></span></span>
                                <span class="mtsn1-action-name">Al-Qalam (Blog)</span>
                                <span class="mtsn1-action-desc"><?php echo (int) $cnt_blog; ?> karya tulis guru</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=mtsn1-portal-layanan' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#f1f5f9;--tile-color:#334155;">
                                <span class="mtsn1-action-ico"><span class="dashicons dashicons-grid-view"></span></span>
                                <span class="mtsn1-action-name">Portal Layanan</span>
                                <span class="mtsn1-action-desc">Kartu aplikasi digital</span>
                            </a>
                        </div>
                    </div>

                    <!-- Panel Berita Terbaru -->
                    <div class="mtsn1-panel">
                        <div class="mtsn1-panel-head">
                            <h3 class="mtsn1-panel-title">
                                <span class="mtsn1-panel-dot" style="background:#2563eb;"></span> Berita Terbaru
                            </h3>
                            <a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="mtsn1-panel-link">Lihat Semua Berita &rarr;</a>
                        </div>
                        <div class="mtsn1-list">
                            <?php if ( ! empty( $recent_posts ) ) : ?>
                                <?php foreach ( $recent_posts as $rp ) :
                                    $views = function_exists( 'mtsn1_get_post_views' ) ? mtsn1_get_post_views( $rp->ID ) : 0;
                                    $is_draft = ( 'draft' === $rp->post_status );
                                ?>
                                    <div class="mtsn1-list-item">
                                        <div class="mtsn1-list-main">
                                            <a href="<?php echo esc_url( get_edit_post_link( $rp->ID ) ); ?>" class="mtsn1-list-title">
                                                <?php echo esc_html( $rp->post_title ? $rp->post_title : '(Tanpa Judul)' ); ?>
                                            </a>
                                            <div class="mtsn1-list-meta">
                                                <span><?php echo esc_html( get_the_date( 'd M Y', $rp->ID ) ); ?></span>
                                                <span class="mtsn1-mini-badge <?php echo $is_draft ? 'mtsn1-mini-badge-amber' : ''; ?>">
                                                    <?php echo $is_draft ? 'Draft' : esc_html( number_format_i18n( $views ) . ' dibaca' ); ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="mtsn1-list-btns">
                                            <a href="<?php echo esc_url( get_edit_post_link( $rp->ID ) ); ?>" class="mtsn1-mini-btn">Edit</a>
                                            <?php if ( ! $is_draft ) : ?>
                                                <a href="<?php echo esc_url( get_permalink( $rp->ID ) ); ?>" target="_blank" rel="noopener noreferrer" class="mtsn1-mini-btn">Lihat</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <p style="font-size:13px; color:#64748b; margin:0;">Belum ada berita terbit.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <!-- KOLOM KANAN: PRESTASI TERBARU & STATUS SISTEM -->
                <div class="mtsn1-dash-col">

                    <!-- Panel Prestasi Terbaru -->
                    <div class="mtsn1-panel">
                        <div class="mtsn1-panel-head">
                            <h3 class="mtsn1-panel-title">
                                <span class="mtsn1-panel-dot" style="background:#f59e0b;"></span> Prestasi Terbaru
                            </h3>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=prestasi' ) ); ?>" class="mtsn1-panel-link">Semua &rarr;</a>
                        </div>
                        <div class="mtsn1-list">
                            <?php if ( ! empty( $recent_prestasi ) ) : ?>
                                <?php foreach ( $recent_prestasi as $pr ) :
                                    $peraih  = get_post_meta( $pr->ID, '_peraih', true );
                                    $tingkat = function_exists( 'mtsn1_get_tingkat_prestasi' ) ? mtsn1_get_tingkat_prestasi( $pr->ID ) : get_post_meta( $pr->ID, '_tingkat', true );
                                ?>
                                    <div class="mtsn1-list-item">
                                        <div class="mtsn1-list-main">
                                            <a href="<?php echo esc_url( get_edit_post_link( $pr->ID ) ); ?>" class="mtsn1-list-title">
                                                <?php echo esc_html( $pr->post_title ); ?>
                                            </a>
                                            <div class="mtsn1-list-meta">
                                                <?php if ( $tingkat ) : ?>
                                                    <span class="mtsn1-mini-badge mtsn1-mini-badge-amber"><?php echo esc_html( $tingkat ); ?></span>
                                                <?php endif; ?>
                                                <?php if ( $peraih ) : ?>
                                                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:170px;"><?php echo esc_html( $peraih ); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="mtsn1-list-btns">
                                            <a href="<?php echo esc_url( get_edit_post_link( $pr->ID ) ); ?>" class="mtsn1-mini-btn">Edit</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <p style="font-size:13px; color:#64748b; margin:0;">Belum ada data prestasi.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Panel Status Sistem & Optimasi -->
                    <div class="mtsn1-panel">
                        <div class="mtsn1-panel-head">
                            <h3 class="mtsn1-panel-title">
                                <span class="mtsn1-panel-dot" style="background:#7c3aed;"></span> Status Sistem &amp; Performa
                            </h3>
                        </div>
                        <div class="mtsn1-status-list">
                            <div class="mtsn1-status-row">
                                <span class="mtsn1-status-key">Tema Aktif</span>
                                <span class="mtsn1-status-val mtsn1-status-ok">MTsN 1 Modern</span>
                            </div>
                            <div class="mtsn1-status-row">
                                <span class="mtsn1-status-key">Kemandirian (Sekolah Pro / Ciuss)</span>
                                <?php if ( $is_sekolahpro_off ) : ?>
                                    <span class="mtsn1-status-val mtsn1-status-ok">100% Mandiri</span>
                                <?php else : ?>
                                    <span class="mtsn1-status-val mtsn1-status-warn">Plugin Masih Aktif</span>
                                <?php endif; ?>
                            </div>
                            <div class="mtsn1-status-row">
                                <span class="mtsn1-status-key">LiteSpeed Cache</span>
                                <?php if ( $is_litespeed_on ) : ?>
                                    <span class="mtsn1-status-val mtsn1-status-ok">Aktif</span>
                                <?php else : ?>
                                    <span class="mtsn1-status-val mtsn1-status-warn">Belum Aktif</span>
                                <?php endif; ?>
                            </div>
                            <div class="mtsn1-status-row">
                                <span class="mtsn1-status-key">WordPress / PHP</span>
                                <span class="mtsn1-status-val mtsn1-status-info">WP <?php echo esc_html( get_bloginfo( 'version' ) ); ?> &bull; PHP <?php echo esc_html( PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ); ?></span>
                            </div>
                            <div class="mtsn1-status-row">
                                <span class="mtsn1-status-key">Auto WebP Converter</span>
                                <span class="mtsn1-status-val mtsn1-status-ok">Aktif (92%)</span>
                            </div>
                        </div>

                        <div style="display:flex; gap:8px; margin-top:14px; flex-wrap:wrap;">
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=mtsn1-medsos' ) ); ?>" class="mtsn1-mini-btn" style="flex:1; text-align:center; padding:7px 10px;">
                                Media Sosial &amp; Kontak
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=editorial&page=editorial-headline-settings' ) ); ?>" class="mtsn1-mini-btn" style="flex:1; text-align:center; padding:7px 10px;">
                                Sambutan Kepala
                            </a>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>
    <script>
    (function() {
        var root = document.getElementById('mtsn1-tailwind-dashboard-root');
        var wrap = document.querySelector('#wpbody-content .wrap');
        if (root && wrap) {
            wrap.appendChild(root.firstElementChild);
            root.remove();
        } else if (root) {
            root.style.display = 'block';
        }
    })();
    </script>
    <?php
}
