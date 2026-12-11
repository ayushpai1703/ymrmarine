<?php
require_once __DIR__ . '/../config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?></title>
    <!-- Bootstrap 5 & FontAwesome Icons Direct CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-bg: #0b1e46;
            --app-bg: #F7F8FC;
            --card-bg: #ffffff;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --accent-purple: #2dc1ee;
            --accent-purple2: #4ccaf1;
            --accent-blue: #2563EB;
            --accent-green: #16A34A;
            --accent-orange: #EA580C;
            --btn-blue: #1e3a8a;
            --border-color: #e2e8f0;
            --font-primary: 'Lexend', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        * { -webkit-tap-highlight-color: transparent; }

        body {
            font-family: var(--font-primary);
            background-color: #223156;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            overflow-x: hidden;
        }

       .mobile-container {
    width: 100%;
    margin: 0 auto;
    background-color: var(--app-bg);
    position: relative;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

        .scroll-content {
            flex: 1;
            min-height: 0; /* flex ఐటమ్ కంటెంట్ ఎక్కువైతే కంటైనర్ పెరగకుండా ఆపడానికి */
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 90px;
        }

        .scroll-content::-webkit-scrollbar {
            width: 0;
            background: transparent;
        }

        /* Dashboard Header */
        .dash-header {
            background: transparent;
            padding: 22px 20px 6px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .user-welcome h2 {
            font-size: 24px;
            font-weight: 600;
            letter-spacing: -.005em;
            margin: 0;
            color: #111827;
        }

        .user-welcome p {
            font-size: 14px;
            color: #6B7280;
            margin: 4px 0 0;
        }

        .profile-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 2px 8px rgba(15,23,42,.1);
        }

        .profile-menu-wrap { position: relative; flex: 0 0 45px; z-index: 1200; }
        .profile-menu-trigger { width: 45px; height: 45px; padding: 0; border: 0; border-radius: 50%; background: transparent; cursor: pointer; transition: transform .2s ease, box-shadow .2s ease; }
        .profile-menu-trigger:hover, .profile-menu-trigger:focus-visible { transform: translateY(-1px); box-shadow: 0 0 0 3px rgba(50,149,179,.14); outline: none; }
        .profile-dropdown-menu { position: absolute; top: calc(100% + 10px); right: 0; min-width: 178px; background: #fff; border: 1px solid var(--border-color); border-radius: 14px; padding: 7px; box-shadow: 0 16px 34px rgba(15,23,42,.16); opacity: 0; visibility: hidden; transform: translateY(-8px) scale(.98); transform-origin: top right; transition: opacity .2s ease, transform .2s ease, visibility .2s ease; }
        .profile-menu-wrap.open .profile-dropdown-menu { opacity: 1; visibility: visible; transform: translateY(0) scale(1); }
        .profile-dropdown-item { display: flex; align-items: center; gap: 10px; padding: 11px 12px; border-radius: 10px; color: var(--text-dark); text-decoration: none; font-size: 13px; font-weight: 600; transition: background-color .18s ease, transform .18s ease; }
        .profile-dropdown-item:hover { background: #f1f5f9; color: var(--accent-purple); transform: translateX(2px); }
        .profile-dropdown-item i { width: 18px; text-align: center; }
        .profile-dropdown-item.logout-item { color: #dc2626; }
        .profile-dropdown-item.logout-item:hover { background: #fef2f2; color: #b91c1c; }
        .profile-menu-trigger { position: relative; }
        .pm-dot { position: absolute; top: 1px; right: 1px; width: 11px; height: 11px; border-radius: 50%; background: #dc2626; border: 2px solid #fff; }
        .sbu-menu { display: flex; flex-direction: column; gap: 2px; padding: 6px; margin: 0 0 8px; border-radius: 12px; background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.08); }
        .sbu-menu[hidden] { display: none; }
        .sbu-item { display: flex; align-items: center; gap: 10px; padding: 9px 10px; border-radius: 9px; color: rgba(255,255,255,.82); text-decoration: none; font-size: 13px; font-weight: 600; }
        .sbu-item i { width: 18px; text-align: center; }
        .sbu-item:hover, .sbu-item.active { background: rgba(255,255,255,.1); color: #fff; }
        .desktop-sidebar-user { cursor: pointer; }
        .desktop-sidebar-user .pm-count { margin-left: 0; flex: none; }
        .sbu-chev { color: rgba(255,255,255,.45); font-size: 11px; transition: transform .2s; transform: rotate(180deg); flex: none; }
        .desktop-sidebar-user.open .sbu-chev { transform: rotate(0deg); }
        .pm-count { margin-left: auto; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px; background: #dc2626; color: #fff; font-size: 11px; font-weight: 700; line-height: 20px; text-align: center; }

        .top-app-bar { position: sticky; top: 0; z-index: 850; min-height: 70px; background: #fff; border-bottom: 1px solid var(--border-color); padding: 12px 20px; display: grid; grid-template-columns: minmax(76px, 1fr) auto minmax(76px, 1fr); align-items: center; }
        .top-app-bar-left { display: flex; align-items: center; gap: 15px; justify-self: start; }
        .top-app-bar-title { margin: 0; color: var(--text-dark); font-size: 18px; font-weight: 700; text-align: center; white-space: nowrap; }
        .top-app-bar > .profile-menu-wrap { justify-self: end; }

        .top-app-bar-right {
            justify-self: end;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        @keyframes slideDownToast {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }


        /* ── Hamburger — premium glass circular button with animated 3-line → X icon ── */
        .hamburger-menu-btn {
            width: 44px; height: 44px; min-width: 44px; min-height: 44px;
            border: 1px solid rgba(15,23,42,.08);
            border-radius: 14px;
            background: rgba(255,255,255,.72);
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
            color: var(--text-dark);
            display: inline-flex; align-items: center; justify-content: center;
            cursor: pointer; padding: 0;
            box-shadow: 0 2px 10px rgba(15,23,42,.06);
            transition: background-color .2s ease, box-shadow .2s ease, transform .15s ease;
        }
        .hamburger-menu-btn:hover { background: #fff; box-shadow: 0 4px 14px rgba(15,23,42,.1); }
        .hamburger-menu-btn:active { transform: scale(.93); }
        .hamburger-lines { position: relative; width: 18px; height: 13px; display: inline-block; }
        .hb-line {
            position: absolute; left: 0; width: 18px; height: 2px; border-radius: 2px;
            background: var(--text-dark);
            transition: transform .3s cubic-bezier(.4,0,.2,1), opacity .2s ease, top .3s cubic-bezier(.4,0,.2,1);
        }
        .hb-line-top { top: 0; }
        .hb-line-mid { top: 5.5px; }
        .hb-line-bottom { top: 11px; }
        .hamburger-menu-btn.is-open .hb-line-top { top: 5.5px; transform: rotate(45deg); }
        .hamburger-menu-btn.is-open .hb-line-mid { opacity: 0; transform: scale(0); }
        .hamburger-menu-btn.is-open .hb-line-bottom { top: 5.5px; transform: rotate(-45deg); }
        .detail-back-btn { width: 28px; height: 38px; display: inline-flex; align-items: center; text-decoration: none; }
        .sidebar-screen-overlay { display: none; }
        .drawer-close-btn {
            width: 34px; height: 34px; min-width: 34px; border-radius: 10px; border: 1px solid rgba(255,255,255,.14);
            background: rgba(255,255,255,.08); color: #fff; display: none; align-items: center; justify-content: center;
            cursor: pointer; font-size: 14px; transition: background-color .18s ease, transform .15s ease;
        }
        .drawer-close-btn:hover { background: rgba(255,255,255,.16); }
        .drawer-close-btn:active { transform: scale(.92); }

        /* Overview Grid */
        .overview-section {
            padding: 0 20px;
            margin-top: 15px;
        }

        .section-title-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .section-title {
            font-size: 16px;
            font-weight: 600;
            letter-spacing: -.005em;
            color: #111827;
        }

        .date-select-badge {
            background: #ffffff;
            border: 1px solid #E5E7EB;
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 12.5px;
            font-weight: 500;
            color: #374151;
            box-shadow: 0 1px 3px rgba(15,23,42,.04);
        }

        /* Premium rounded search bar — scoped to the dashboard's own global
           search (.global-search-wrap) only, so vessels.php/reports.php/etc's
           own per-page filter search bars (same .search-control class,
           different wrapper) are untouched. */
        .global-search-wrap .search-input-wrapper i {
            left: 18px; color: #9CA3AF; font-size: 15px; padding-top: 8px;
        }
        .global-search-wrap .search-control {
            background: #fff;
            border: 1px solid #EEF0F6;
            border-radius: 18px;
            padding: 15px 16px 15px 46px;
            font-size: 14px;
            box-shadow: 0 2px 10px rgba(15,23,42,.05);
            transition: box-shadow .18s ease, border-color .18s ease;
        }
        .global-search-wrap .search-control:focus {
            outline: none;
            border-color: rgba(45,193,238,.35);
            box-shadow: 0 4px 16px rgba(45,193,238,.12);
        }

        .overview-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .ov-card {
            background: white;
            border-radius: 20px;
            padding: 18px 12px;
            text-align: left;
            box-shadow: 0 2px 10px rgba(15,23,42,.04);
            cursor: pointer;
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .ov-card:active { transform: scale(.97); }

        .ov-card.pending-vessel { background: #EEF2FF; }
        .ov-card.pending-report { background: #FFF1E8; }
        .ov-card.completed { background: #ECFDF3; }

        .ov-icon {
            width: 38px; height: 38px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; margin-bottom: 14px;
        }
        .ov-card.pending-vessel .ov-icon { background: rgba(37,99,235,.14); color: #2563EB; }
        .ov-card.pending-report .ov-icon { background: rgba(234,88,12,.14); color: #EA580C; }
        .ov-card.completed .ov-icon { background: rgba(22,163,74,.16); color: #16A34A; }

        .ov-count {
            font-size: 26px;
            font-weight: 650;
            letter-spacing: -.005em;
            margin-bottom: 4px;
        }

        .ov-card.pending-vessel .ov-count { color: #1e40af; }
        .ov-card.pending-report .ov-count { color: #c2410c; }
        .ov-card.completed .ov-count { color: #166534; }

        .ov-label {
            font-size: 11.5px;
            font-weight: 500;
            color: #4B5563;
            line-height: 1.25;
        }

        /* Statistics Grid */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
            padding: 0 20px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 16px;
            box-shadow: 0 2px 10px rgba(15,23,42,.04);
        }

        /* Small pastel icon + label pill. Color defaults to green; a
           stat-title--blue/orange/purple modifier (added in index.php per
           metric) overrides it — this replaces the old odd/even nth-child
           alternation with colors that actually match each metric. */
        .stat-title {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 11px;
            color: #166534;
            background: #ECFDF3;
            padding: 4px 10px 4px 4px;
            border-radius: 999px;
            font-weight: 550;
        }
        .stat-title-icon {
            width: 20px; height: 20px; border-radius: 50%; flex: none;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 10px;
            background: rgba(22,163,74,.16); color: #16A34A;
        }

        /* Recovery Analytics row — Recovery by Surveyor/Port/Country/Client.
           Ships Completed row — by Country/Port. Both stacked single column
           on mobile; forced into one fixed row on desktop (see the
           min-width:992px override below). */
        .recovery-row-grid, .ships-row-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 14px;
            padding: 0 20px;
        }
        .recovery-row-card {
            background: white;
            border-radius: 20px;
            padding: 16px;
            box-shadow: 0 2px 10px rgba(15,23,42,.04);
            border: 1px solid var(--border-color);
        }
        .recovery-row-card-title {
            margin-bottom: 10px;
        }
        .recovery-row-card-title .stat-title {
            font-size: 12px;
        }
        .stat-title.stat-title--blue { color: #1e40af; background: #EEF2FF; }
        .stat-title.stat-title--blue .stat-title-icon { background: rgba(37,99,235,.14); color: #2563EB; }
        .stat-title.stat-title--orange { color: #c2410c; background: #FFF1E8; }
        .stat-title.stat-title--orange .stat-title-icon { background: rgba(234,88,12,.14); color: #EA580C; }
        .stat-title.stat-title--purple { color: #2193b6; background: #eefafe; }
        .stat-title.stat-title--purple .stat-title-icon { background: rgba(45,193,238,.14); color: #2dc1ee; }

        .stat-val {
            font-size: 19px;
            font-weight: 600;
            letter-spacing: -.005em;
            margin: 10px 0 2px 0;
            color: #111827;
        }

        .stat-change {
            font-size: 11px;
            font-weight: 600;
            color: #1e40af;
        }

        /* Bottom Nav Fixed - విండో/స్క్రీన్ బాటమ్‌కి ఎప్పుడూ ఫిక్స్‌గా ఉండటానికి position: fixed వాడాం
           (position: absolute వాడితే పేజీ కంటెంట్ ఎక్కువగా ఉన్నప్పుడు నావ్‌బార్ కిందకి జారిపోతుంది)
           Premium floating card: rounded top corners, subtle shadow, blur —
           default (closed) mobile state only; the drawer/desktop-sidebar
           states below fully override this via more specific selectors. */
        .bottom-nav-bar {
            position: fixed;
            bottom: 0; left: 0; right: 0;
            max-width: 100%;
            margin: 0 auto;
            height: 76px;
            background: rgba(255,255,255,.92);
            -webkit-backdrop-filter: saturate(180%) blur(16px);
            backdrop-filter: saturate(180%) blur(16px);
            border-top: 1px solid rgba(15,23,42,.06);
            border-radius: 22px 22px 0 0;
            box-shadow: 0 -8px 28px rgba(15,23,42,.08);
            display: flex;
            justify-content: space-around;
            align-items: center;
            z-index: 900;
            padding-bottom: env(safe-area-inset-bottom, 5px);
        }

        .nav-item-btn {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            height: 58px;
            color: var(--text-muted);
            font-size: 10.5px;
            font-weight: 600;
            line-height: 1.15;
            text-align: center;
            text-decoration: none;
            padding: 6px 8px;
            border-radius: 12px;
            transition: color .18s ease;
        }

        .nav-item-btn.active {
            color: var(--accent-purple);
        }
        /* Understated active indicator — a small pill under the icon, not a big block */
        .nav-item-btn.active::before {
            content: '';
            position: absolute;
            top: -2px; left: 50%; transform: translateX(-50%);
            width: 18px; height: 3px; border-radius: 3px;
            background: var(--accent-purple);
        }

        .nav-item-btn i {
            font-size: 18px;
            margin-bottom: 1px;
        }

        .center-fab-btn {
            width: 58px;
            height: 58px;
            background: linear-gradient(155deg, #43b4d6, var(--accent-purple));
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 22px;
            margin-top: -34px;
            box-shadow: 0 8px 20px rgba(50,149,179, .42), 0 0 0 5px rgba(255,255,255,.9);
            cursor: pointer;
            border: none;
            transition: transform .18s cubic-bezier(.4,0,.2,1), box-shadow .18s ease;
        }
        .center-fab-btn:active { transform: scale(.93); }
        .center-fab-btn.fab-tap { animation: fabTap .38s cubic-bezier(.34,1.56,.64,1); }
        @keyframes fabTap {
            0% { transform: scale(1); }
            35% { transform: scale(.92); }
            70% { transform: scale(1.03); }
            100% { transform: scale(1); }
        }

        /* List Items CSS */
        .search-filter-row { display: flex; gap: 10px; padding: 15px 20px; }
        .search-input-wrapper { position: relative; flex: 1; }
        .search-input-wrapper i { position: absolute; left: 12px; top: 12px; color: var(--text-muted); }
        .search-control { width: 100%; background: white; border: 1px solid var(--border-color); border-radius: 12px; padding: 10px 10px 10px 35px; font-size: 13px; }

        /* 🌟 Dashboard global search — vessel/agent/client/port lookup across
           every stage (Pending Vessel, Pending Report, Completed, Cancelled),
           with the result's current status shown on the right and a click
           routing straight to that vessel's own detail page. */
        .global-search-wrap { position: relative; }
        .global-search-results {
            display: none;
            position: absolute;
            top: calc(100% + 6px);
            left: 0; right: 0;
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 14px;
            box-shadow: 0 16px 34px rgba(15,23,42,.14);
            z-index: 950;
            max-height: 360px;
            overflow-y: auto;
        }
        .global-search-results.open { display: block; }
        .gsr-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 14px;
            text-decoration: none;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
        }
        .gsr-item:last-child { border-bottom: none; }
        .gsr-item:hover, .gsr-item:focus { background: #f8fafc; }
        .gsr-item-main { min-width: 0; }
        .gsr-item-name { font-size: 13.5px; font-weight: 700; color: var(--text-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .gsr-item-sub { font-size: 11.5px; color: var(--text-muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .gsr-item-status { flex: 0 0 auto; font-size: 10px; font-weight: 700; padding: 4px 9px; border-radius: 20px; white-space: nowrap; }
        .gsr-status-pending-vessel { background: #eff6ff; color: #1e40af; }
        .gsr-status-pending-report { background: #fff7ed; color: #c2410c; }
        .gsr-status-completed { background: #f0fdf4; color: #166534; }
        .gsr-status-cancelled { background: #fef2f2; color: #dc2626; }
        .gsr-empty, .gsr-loading { padding: 14px; text-align: center; font-size: 12.5px; color: var(--text-muted); }
        .filter-btn { background: white; border: 1px solid var(--border-color); width: 42px; height: 42px; border-radius: 12px; display: flex; justify-content: center; align-items: center; color: var(--text-dark); }
        .vessel-list-container { padding: 0 20px; }
        .vessel-card { background: white; border-radius: 16px; padding: 15px; margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 4px rgba(0,0,0,0.01); cursor: pointer; }
        .vessel-avatar-info { display: flex; align-items: center; gap: 12px; }
        .vessel-initial-avatar { width: 42px; height: 42px; border-radius: 50%; background: #eff6ff; color: #1e40af; display: flex; justify-content: center; align-items: center; font-weight: 700; font-size: 16px; }
        .vessel-name-title { font-size: 14px; font-weight: 700; color: var(--text-dark); margin: 0; }
        .vessel-client-sub { font-size: 12px; color: var(--text-muted); margin: 2px 0 0 0; }
        .vessel-badge-date { text-align: right; }
        .badge-status { font-size: 10px; padding: 3px 8px; border-radius: 6px; font-weight: 600; display: inline-block; }
        .badge-assigned { background: #eff6ff; color: #1e40af; }
        .badge-due { background: #fff7ed; color: #c2410c; }
        .badge-overdue { background: #fef2f2; color: #dc2626; }
        .badge-date-text { font-size: 11px; font-weight: 600; color: var(--text-dark); margin-top: 4px; }
        .badge-place { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 10px; padding: 4px 9px; border-radius: 50px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; margin-top: 6px; }
        .list-controls-panel { display: none; margin: -5px 20px 15px; padding: 12px; background: #fff; border: 1px solid var(--border-color); border-radius: 12px; box-shadow: 0 8px 20px rgba(15,23,42,.08); grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .list-controls-panel.open { display: grid; animation: controlsReveal .2s ease-out; }
        .list-controls-panel select { min-width: 0; width: 100%; padding: 9px 10px; border: 1px solid var(--border-color); border-radius: 9px; color: var(--text-dark); background: #f8fafc; font-size: 12px; }
        /* Multi-select filters (assets/js/app.js: select[data-multi]) */
        .ysms-ms { position: relative; min-width: 0; }
        .ysms-ms > select { display: none !important; }
        .ysms-ms-trigger { width: 100%; min-width: 0; display: flex; align-items: center; gap: 6px; padding: 9px 10px; border: 1px solid var(--border-color); border-radius: 9px; color: var(--text-dark); background: #f8fafc; font-size: 12px; text-align: left; cursor: pointer; }
        .ysms-ms-trigger.has-value { border-color: #8fdef6; background: #eefafe; color: #2dc1ee; font-weight: 600; }
        .ysms-ms-label { flex: 1 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ysms-ms-trigger i { font-size: 9px; color: #94A3B8; flex: none; transition: transform .15s ease; }
        .ysms-ms.open .ysms-ms-trigger i { transform: rotate(180deg); }
        .ysms-ms-panel { display: none; position: absolute; z-index: 60; top: calc(100% + 6px); left: 0; min-width: 100%; width: max-content; max-width: min(300px, 86vw); background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 16px 36px rgba(15,23,42,.16); padding: 6px; }
        .ysms-ms.open .ysms-ms-panel { display: block; }
        .ysms-ms-list { max-height: 240px; overflow-y: auto; }
        .ysms-ms-opt { display: flex; align-items: center; gap: 9px; padding: 9px 10px; border-radius: 10px; font-size: 13px; color: #334155; cursor: pointer; margin: 0; }
        .ysms-ms-opt:hover { background: #eefafe; }
        .ysms-ms-opt input { width: 16px; height: 16px; accent-color: #2dc1ee; flex: none; margin: 0; }
        .ysms-ms-bar { display: flex; justify-content: space-between; gap: 8px; border-top: 1px solid #eef1f6; margin-top: 4px; padding: 6px 4px 2px; }
        .ysms-ms-bar button { border: 0; background: transparent; font-size: 12.5px; font-weight: 700; color: #64748b; padding: 6px 8px; border-radius: 8px; cursor: pointer; }
        .ysms-ms-bar .ysms-ms-done { background: #2dc1ee; color: #fff; padding: 6px 14px; }
        /* In the desktop list toolbars: same size as the other filter controls there. */
        /* Filters that don't fit go to a second line instead of a hidden side-scroll. */
        body .vd-toolbar:has(.ysms-ms), body .vd-toolbar:has(.ysms-ms) .vd-toolbar-inner, body .vd-toolbar:has(.ysms-ms) form { flex-wrap: wrap; overflow: visible; }
        .vd-toolbar .ysms-ms { flex: 0 0 auto; width: 140px; }
        .vd-toolbar .ysms-ms-trigger { height: 40px; padding: 0 12px; border-radius: 10px; border-color: #e2e8f0; background: #fff; color: #0f172a; font-size: 13px; }
        .vd-toolbar .ysms-ms-trigger.has-value { border-color: #8fdef6; background: #eefafe; color: #2dc1ee; }
        .vd-dd-trigger.has-value { border-color: #8fdef6; background: #eefafe; color: #2dc1ee; }
        @keyframes controlsReveal { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }
        .list-empty-state { display: none; }

        @media (max-width: 991px) {
            /* The drawer (z-index 1100) sits above the top app bar's normal
               z-index (850) — without this, the drawer would visually cover the
               hamburger button once open, making it impossible to tap the now-X
               icon again to close it. */
            .top-app-bar { z-index: 1150; }

            /* ── Premium slide-in drawer ── the same .bottom-nav-bar element that
               renders the bottom bar becomes the drawer. Gated behind .drawer-mode
               (added by JS only while opening/closing) rather than the permanent
               .sidebar-page marker — .sidebar-page never toggles off once the page
               loads, so gating the fixed/off-screen positioning on it directly
               would leave the horizontal bottom bar permanently transformed
               off-screen (verified: it never shows). JS adds .drawer-mode, forces
               a reflow, then adds .open on the next frame so the slide-in still
               animates from off-screen; on close it removes .open, waits for the
               transition to finish, then removes .drawer-mode so the element
               returns to being the normal fixed bottom bar. */
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode {
                display: flex; position: fixed; top: 0; bottom: 0; left: 0; right: auto;
                width: min(86vw, 360px); height: 100vh;
                padding: 20px 0 24px;
                flex-direction: column; justify-content: flex-start; align-items: stretch; gap: 0;
                border: 0; border-radius: 0 22px 22px 0;
                background: linear-gradient(180deg, #0f172a 0%, #0b1e46 55%, #071428 100%);
                -webkit-backdrop-filter: none; backdrop-filter: none;
                box-shadow: 18px 0 40px rgba(4,10,24,.35);
                transform: translate3d(-105%, 0, 0);
                transition: transform .4s cubic-bezier(0.22, 1, 0.36, 1);
                will-change: transform;
                z-index: 1100;
            }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode.open { transform: translate3d(0, 0, 0); }

            /* Reveal the brand/profile/section-label/quick-action blocks that
               are hidden by default on mobile — only inside the open drawer. */
            .mobile-container.sidebar-page .bottom-nav-bar.open .desktop-sidebar-brand,
            .mobile-container.sidebar-page .bottom-nav-bar.open .desktop-sidebar-footer {
                display: flex !important;
            }
            .mobile-container.sidebar-page .bottom-nav-bar.open .desktop-sidebar-section-label.drawer-reveal {
                display: block !important;
            }
            .mobile-container.sidebar-page .bottom-nav-bar.open a.drawer-reveal,
            .mobile-container.sidebar-page .bottom-nav-bar.open .nav-item-btn.drawer-reveal,
            .mobile-container.sidebar-page .bottom-nav-bar.open .mobile-drawer-support-link {
                display: flex !important;
            }

            .mobile-container.sidebar-page .desktop-sidebar-brand {
                justify-content: space-between; padding: 4px 18px 18px; border-bottom-color: rgba(255,255,255,.08);
            }
            .mobile-container.sidebar-page .drawer-close-btn { display: inline-flex; }

            /* Everything below this point styles the vertical drawer ROW look for
               nav-item-btn/section-label/fab/nav-scroll. These are only requested
               while .drawer-mode is present (added by JS only during open/close),
               because .desktop-sidebar-nav-scroll is display:contents — its
               children (nav-item-btn, the FAB) are the SAME elements the closed
               bottom bar shows horizontally, so an ungated rule here would also
               restyle the always-visible bottom bar. */
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll {
                display: flex; flex-direction: column;
                flex: 1 1 auto; min-height: 0;
                padding: 8px 12px; gap: 2px; overflow-y: auto; overflow-x: hidden;
            }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .nav-item-btn {
                position: relative;
                flex-direction: row; justify-content: flex-start; gap: 14px;
                width: 100%; height: auto; padding: 12px 14px; border-radius: 12px; font-size: 14px; font-weight: 550;
                color: rgba(255,255,255,.72);
            }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .nav-item-btn i { margin: 0; width: 22px; font-size: 16px; color: rgba(255,255,255,.5); }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .nav-item-btn::before { display: none; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .nav-item-btn::after {
                content: '\f054'; font-family: 'Font Awesome 6 Free'; font-weight: 900; font-size: 10px;
                margin-left: auto; color: rgba(255,255,255,.28); transition: transform .18s ease;
            }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .nav-item-btn:active { transform: scale(.98); background: rgba(255,255,255,.05); }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .nav-item-btn.active {
                background: linear-gradient(90deg, rgba(99,208,241,.32), rgba(99,208,241,.06));
                color: #fff; box-shadow: inset 3px 0 0 #818cf8;
            }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .nav-item-btn.active i { color: #a5b4fc; }
            .mobile-container.sidebar-page .desktop-sidebar-section-label {
                font-size: 10px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase;
                color: rgba(255,255,255,.35); padding: 14px 14px 6px; margin: 0;
            }

            /* The "+" stays a bottom-bar-only action — it's not shown as a
               drawer menu row (the drawer already lists everything it opens). */
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .center-fab-btn {
                display: none;
            }

            /* These are the desktop sidebar's own footer/avatar/logout styles,
               normally scoped to @media (min-width:992px) — duplicated here
               (not modified there) so the same footer block also looks right
               revealed inside the mobile drawer, without touching desktop. */
            .mobile-container.sidebar-page .desktop-sidebar-footer {
                flex-direction: column; gap: 10px; padding: 14px 18px 4px;
                border-top: 1px solid rgba(255,255,255,.08);
                background: transparent;
            }
            .mobile-container.sidebar-page .desktop-sidebar-user {
                display: flex; align-items: center; gap: 10px; min-width: 0;
                text-decoration: none; color: inherit; border-radius: 10px; padding: 4px; margin: -4px;
            }
            .mobile-container.sidebar-page .desktop-sidebar-user-avatar {
                width: 36px; height: 36px; border-radius: 10px;
                background: linear-gradient(135deg, #63d0f1, #3295b3);
                color: #fff; font-weight: 700; font-size: 14px;
                display: flex; align-items: center; justify-content: center; flex: none;
            }
            .mobile-container.sidebar-page .desktop-sidebar-user-avatar-img {
                width: 36px; height: 36px; border-radius: 10px; object-fit: cover; flex: none;
                border: 2px solid rgba(255,255,255,.2);
            }
            .mobile-container.sidebar-page .desktop-sidebar-user-meta { min-width: 0; flex: 1; }
            .mobile-container.sidebar-page .desktop-sidebar-user-name {
                color: #fff; font-size: 13px; font-weight: 650;
                white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            }
            .mobile-container.sidebar-page .desktop-sidebar-user-role { color: rgba(255,255,255,.45); font-size: 11px; margin-top: 1px; }
            .mobile-container.sidebar-page .desktop-sidebar-logout {
                display: flex; align-items: center; justify-content: center; gap: 8px;
                padding: 10px 12px; border-radius: 10px;
                background: rgba(239,68,68,.12); border: 1px solid rgba(239,68,68,.25);
                color: #fca5a5; text-decoration: none; font-size: 13px; font-weight: 650;
            }
            .mobile-container.sidebar-page .mobile-drawer-support-link {
                align-items: center; justify-content: center; gap: 8px;
                padding: 10px 12px; border-radius: 10px;
                background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.08);
                color: rgba(255,255,255,.7); text-decoration: none;
                font-size: 13px; font-weight: 650;
                transition: background-color .18s ease, color .18s ease;
            }
            .mobile-container.sidebar-page .mobile-drawer-support-link:hover { background: rgba(255,255,255,.1); color: #fff; }

            .mobile-container.sidebar-page .sidebar-screen-overlay {
                position: fixed; inset: 0; display: block;
                background: rgba(5,20,40,.45);
                -webkit-backdrop-filter: blur(0); backdrop-filter: blur(0);
                opacity: 0; visibility: hidden;
                transition: opacity .35s ease, visibility .35s ease, -webkit-backdrop-filter .35s ease, backdrop-filter .35s ease;
                z-index: 1050;
            }
            .mobile-container.sidebar-page .sidebar-screen-overlay.open {
                opacity: 1; visibility: visible;
                -webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px);
            }

            /* Admin: hide Cancelled on mobile bottom bar only; show again in open sidebar drawer */
            .bottom-nav-bar:not(.open) .hide-cancelled-on-mobile-bn {
                display: none !important;
            }
            .bottom-nav-bar.open .hide-cancelled-on-mobile-bn {
                display: flex !important;
            }

            /* Staggered reveal — GPU-friendly opacity/transform only, and only
               while .drawer-mode is present (see note above: nav-scroll's
               children are shared with the always-visible bottom bar, so this
               must never apply to the plain closed bottom-bar state). Two
               nth-child scopes because .desktop-sidebar-nav-scroll is
               display:contents outside of drawer-mode (children lay out as
               direct bottom-bar siblings there); inside drawer-mode it's now a
               real flex column, so its children are staggered relative to each
               other, while the true direct children of .bottom-nav-bar
               (brand/footer) are staggered separately. */
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode > .desktop-sidebar-brand,
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode > .desktop-sidebar-footer,
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > * {
                opacity: 0; transform: translate3d(-12px, 0, 0);
                transition: opacity .3s ease, transform .3s cubic-bezier(0.22, 1, 0.36, 1);
            }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode.open > .desktop-sidebar-brand,
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode.open > .desktop-sidebar-footer,
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode.open .desktop-sidebar-nav-scroll > * {
                opacity: 1; transform: translate3d(0, 0, 0);
            }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode > .desktop-sidebar-brand { transition-delay: .04s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode > .desktop-sidebar-footer { transition-delay: .3s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > *:nth-child(1) { transition-delay: .13s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > *:nth-child(2) { transition-delay: .16s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > *:nth-child(3) { transition-delay: .19s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > *:nth-child(4) { transition-delay: .22s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > *:nth-child(5) { transition-delay: .25s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > *:nth-child(6) { transition-delay: .28s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > *:nth-child(7) { transition-delay: .31s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > *:nth-child(8) { transition-delay: .34s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > *:nth-child(9) { transition-delay: .37s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > *:nth-child(10) { transition-delay: .4s; }
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode .desktop-sidebar-nav-scroll > *:nth-child(n+11) { transition-delay: .42s; }

            /* Closing: fade/slide back out quickly, no stagger needed */
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode:not(.open) > *,
            .mobile-container.sidebar-page .bottom-nav-bar.drawer-mode:not(.open) .desktop-sidebar-nav-scroll > * {
                transition-delay: 0s !important;
            }
        }

        @media (max-width: 480px) {
            .top-app-bar { padding: 10px 14px; grid-template-columns: minmax(58px, 1fr) auto minmax(58px, 1fr); }
            .top-app-bar-title { font-size: 16px; max-width: 52vw; overflow: hidden; text-overflow: ellipsis; }
            .top-app-bar-left { gap: 8px; }
            .hamburger-menu-btn { width: 38px; height: 38px; }
            .top-app-bar .profile-avatar, .top-app-bar .profile-menu-trigger { width: 40px; height: 40px; }
            .top-app-bar .profile-menu-wrap { flex-basis: 40px; }
            .list-controls-panel { grid-template-columns: 1fr; }
        }

        /* ==========================================================================
           🌟 DETAILS SCREENS PIXEL-PERFECT CSS (Vessel, Report & Completed Details)
           ========================================================================== */
        .detail-header-card {
            background: white;
            padding: 22px 20px;
            text-align: center;
            border-bottom: 1px solid var(--border-color);
        }

        .info-table-list {
            background: white;
            margin: 15px 20px;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 20px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13.5px;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .info-label i {
            font-size: 15px;
            width: 18px;
            text-align: center;
        }

        .info-value {
            color: var(--text-dark);
            font-weight: 600;
            text-align: right;
            max-width: 60%;
        }

        .action-btn-container {
            padding: 0 20px;
            margin-top: 15px;
        }

        .blue-action-btn {
            background: #1e3a8a;
            color: white;
            width: 100%;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            box-shadow: 0 4px 6px -1px rgba(30, 58, 138, 0.2);
        }

        /* Popups / Drawers
           🌟 position: fixed (not absolute) — the overlay markup in footer.php
           sits as a sibling of .mobile-container, not a descendant, so with
           `absolute` it had no positioned ancestor and was being sized to the
           full scrollable document instead of the viewport: scrolling the
           page while the sheet was open dragged the whole sheet up with it.
           `fixed` pins it to the viewport regardless of page scroll. The
           sheet itself also gets its own max-height + scroll so a long
           option list scrolls internally instead of growing off-screen. */
        .fab-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(11, 30, 70, 0.6); z-index: 999; display: none; justify-content: center; align-items: flex-end; }
        .fab-popup-sheet { background: white; width: 100%; border-top-left-radius: 30px; border-top-right-radius: 30px; padding: 25px; box-shadow: 0 -10px 25px rgba(0,0,0,0.1); transform: translateY(100%); transition: transform 0.3s ease-out; max-height: 80vh; overflow-y: auto; }
        .fab-option-item { display: flex; align-items: center; gap: 15px; padding: 15px 10px; border-bottom: 1px solid var(--border-color); color: var(--text-dark); text-decoration: none; font-weight: 600; }

/* Desktop-only helpers (hidden on mobile by default) */
.desktop-only-nav,
.desktop-sidebar-brand,
.desktop-sidebar-footer,
.desktop-sidebar-section-label {
    display: none !important;
}
.mobile-drawer-support-link {
    display: none !important;
}
/* Brand badge/logo/text visuals — identical on the desktop sidebar and the
   mobile drawer (both navy), so these are unconditional (single source of
   truth) rather than duplicated inside each breakpoint's block. Only
   .desktop-sidebar-brand's own display/show-hide stays breakpoint-gated. */
.desktop-sidebar-brand { align-items: center; gap: 12px; border-bottom: 1px solid rgba(255,255,255,.08); flex: 0 0 auto; }
.desktop-sidebar-mark {
    width: 40px; height: 40px; border-radius: 12px;
    background: linear-gradient(135deg, #63d0f1, #3295b3);
    color: #fff; font-weight: 800; font-size: 18px;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 6px 16px rgba(50,149,179,.45);
    flex: none; overflow: hidden;
}
.desktop-sidebar-mark.has-logo { background: #fff; box-shadow: 0 2px 8px rgba(15,23,42,.18); }
.desktop-sidebar-mark i { font-size: 18px; color: #fff; }
.desktop-sidebar-logo-img { width: 100%; height: 100%; object-fit: contain; display: block; padding: 4px; }
.desktop-sidebar-brand-text b { display: block; color: #fff; font-size: 15px; font-weight: 700; line-height: 1.2; }
.desktop-sidebar-brand-text span { display: block; color: rgba(255,255,255,.5); font-size: 10.5px; letter-spacing: .06em; text-transform: uppercase; margin-top: 2px; }
/* On mobile, unwrap scroll container so bottom-nav stays horizontal flex */
.desktop-sidebar-nav-scroll {
    display: contents;
}

/* 🖥️ Desktop Version Styles — professional admin panel layout */
@media (min-width: 992px) {
    body {
        align-items: stretch;
        justify-content: flex-start;
        background-color: #f1f5f9;
        min-height: 100vh;
        overflow-x: hidden;
    }
    .mobile-container {
        max-width: 100%;
        width: 100%;
        height: auto;
        min-height: 100vh;
        border: none;
        box-shadow: none;
        border-radius: 0;
        background-color: #f1f5f9;
    }
    .scroll-content {
        padding-bottom: 24px;
        padding-left: 268px; /* left sidebar width + gap */
        padding-right: 24px;
        padding-top: 0;
        max-width: 100%;
        min-height: 100vh;
        overflow-y: auto;
    }
    .hamburger-menu-btn { display: none !important; }
    .sidebar-screen-overlay { display: none !important; }

    /* Top app bar is inside .scroll-content (already padded for sidebar) */
    .top-app-bar {
        margin-left: 0;
        margin-right: 0;
        padding: 12px 16px;
        min-height: 60px;
        border-bottom: 1px solid #e2e8f0;
        background: #fff;
        position: sticky;
        top: 0;
        z-index: 850;
        box-shadow: 0 1px 0 rgba(15,23,42,.04);
        border-radius: 0 0 0 0;
    }
    .top-app-bar-title { font-size: 17px; font-weight: 700; }
    .dash-header {
        margin-left: 0;
        padding: 18px 8px 14px 8px;
    }

    /* ── Left sidebar (from bottom-nav-bar) ── */
    .bottom-nav-bar {
        position: fixed;
        top: 0; left: 0; right: auto; bottom: 0;
        width: 252px;
        height: 100vh;
        flex-direction: column;
        justify-content: flex-start;
        align-items: stretch;
        padding: 0;
        gap: 0;
        border-right: 1px solid rgba(255,255,255,.08);
        border-top: none;
        background: linear-gradient(180deg, #0f172a 0%, #0b1e46 55%, #071428 100%);
        z-index: 1100;
        box-shadow: 4px 0 24px rgba(15,23,42,.18);
        overflow: hidden;
    }

    /* Brand block */
    .desktop-sidebar-brand {
        display: flex !important;
        align-items: center;
        gap: 12px;
        padding: 22px 18px 18px;
        border-bottom: 1px solid rgba(255,255,255,.08);
        flex: 0 0 auto;
    }
    .desktop-sidebar-mark {
        width: 40px; height: 40px; border-radius: 12px;
        background: linear-gradient(135deg, #63d0f1, #3295b3);
        color: #fff; font-weight: 800; font-size: 18px;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 6px 16px rgba(50,149,179,.45);
        flex: none;
        overflow: hidden;
    }
    /* Logo badge gets a white background (the logo itself has its own color),
       instead of the purple gradient meant for the fallback anchor icon. */
    .desktop-sidebar-mark.has-logo {
        background: #fff;
        box-shadow: 0 2px 8px rgba(15,23,42,.18);
    }
    .desktop-sidebar-mark i { font-size: 18px; color: #fff; }
    .desktop-sidebar-logo-img {
        width: 100%; height: 100%; object-fit: contain; display: block; padding: 4px;
    }
    .desktop-sidebar-brand-text b {
        display: block; color: #fff; font-size: 15px; font-weight: 700; line-height: 1.2;
    }
    .desktop-sidebar-brand-text span {
        display: block; color: rgba(255,255,255,.5); font-size: 10.5px;
        letter-spacing: .06em; text-transform: uppercase; margin-top: 2px;
    }

    .desktop-sidebar-nav-scroll {
        display: flex !important;
        flex: 1 1 auto;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 12px 12px 8px;
        flex-direction: column;
        gap: 2px;
        min-height: 0;
    }
    .desktop-sidebar-nav-scroll::-webkit-scrollbar { width: 4px; }
    .desktop-sidebar-nav-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,.15); border-radius: 4px; }

    .desktop-sidebar-section-label {
        display: block !important;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: rgba(255,255,255,.35);
        padding: 14px 12px 6px;
        margin: 0;
    }

    .desktop-only-nav { display: flex !important; }

    /* Hide mobile FAB + on desktop — actions are in sidebar */
    .center-fab-btn { display: none !important; }

    .nav-item-btn {
        flex-direction: row;
        justify-content: flex-start;
        gap: 12px;
        font-size: 13.5px;
        font-weight: 550;
        width: 100%;
        padding: 11px 14px;
        border-radius: 10px;
        color: rgba(255,255,255,.72);
        margin: 0;
        min-height: 0;
    }
    .nav-item-btn i {
        font-size: 15px;
        margin: 0;
        width: 20px;
        text-align: center;
        color: rgba(255,255,255,.5);
    }
    .nav-item-btn:hover {
        background: rgba(255,255,255,.07);
        color: #fff;
    }
    .nav-item-btn:hover i { color: #a5b4fc; }
    .nav-item-btn.active {
        background: linear-gradient(90deg, rgba(50,149,179,.35), rgba(50,149,179,.08));
        color: #fff;
        box-shadow: inset 3px 0 0 #818cf8;
    }
    .nav-item-btn.active i { color: #a5b4fc; }

    /* Footer: name + logout */
    .desktop-sidebar-footer {
        display: flex !important;
        flex-direction: column;
        gap: 10px;
        padding: 14px 14px 18px;
        border-top: 1px solid rgba(255,255,255,.08);
        flex: 0 0 auto;
        background: rgba(0,0,0,.15);
    }
    .desktop-sidebar-user {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        text-decoration: none;
        color: inherit;
        border-radius: 10px;
        padding: 4px;
        margin: -4px;
        transition: background .15s ease;
    }
    .desktop-sidebar-user:hover {
        background: rgba(255,255,255,.06);
    }
    .desktop-sidebar-user-avatar {
        width: 36px; height: 36px; border-radius: 10px;
        background: linear-gradient(135deg, #63d0f1, #3295b3);
        color: #fff; font-weight: 700; font-size: 14px;
        display: flex; align-items: center; justify-content: center;
        flex: none;
    }
    .desktop-sidebar-user-avatar-img {
        width: 36px; height: 36px; border-radius: 10px;
        object-fit: cover; flex: none;
        border: 2px solid rgba(255,255,255,.2);
    }
    .desktop-sidebar-user-meta { min-width: 0; flex: 1; }
    .desktop-sidebar-user-name {
        color: #fff; font-size: 13px; font-weight: 650;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .desktop-sidebar-user-role {
        color: rgba(255,255,255,.45); font-size: 11px; margin-top: 1px;
    }
    .desktop-sidebar-logout {
        display: flex; align-items: center; justify-content: center; gap: 8px;
        padding: 10px 12px; border-radius: 10px;
        background: rgba(239,68,68,.12);
        border: 1px solid rgba(239,68,68,.25);
        color: #fca5a5; text-decoration: none;
        font-size: 13px; font-weight: 650;
        transition: background .18s ease, color .18s ease;
    }
    .desktop-sidebar-logout:hover {
        background: rgba(239,68,68,.22);
        color: #fecaca;
    }

    /* ── Content area polish (less empty space, professional density) ── */
    .overview-section { padding: 12px 8px 0; margin-top: 8px; max-width: 1200px; }
    .section-title-row { margin-bottom: 10px; }
    .overview-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
    }
    /* Desktop only: icon top-left, count below it, label to the right in a
       larger font — plus a stylish accent border + lifted shadow on hover. */
    .ov-card {
        padding: 18px 16px;
        border-radius: 14px;
        display: grid;
        grid-template-columns: auto 1fr;
        grid-template-areas: "icon label" "count label";
        align-items: center;
        column-gap: 16px;
        border: 1px solid transparent;
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    .ov-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(15,23,42,.10);
    }
    .ov-card.pending-vessel:hover { border-color: rgba(37,99,235,.3); }
    .ov-card.pending-report:hover { border-color: rgba(234,88,12,.3); }
    .ov-card.completed:hover { border-color: rgba(22,163,74,.3); }
    .ov-icon { grid-area: icon; margin-bottom: 0; }
    .ov-count { font-size: 30px; grid-area: count; margin-bottom: 0; }
    .ov-label {
        grid-area: label;
        font-size: 25px;
        font-weight: 650;
        line-height: 1.25;
        padding-left: 50px;
    }
    .ov-card.pending-vessel .ov-label { color: #1e40af; }
    .ov-card.pending-report .ov-label { color: #c2410c; }
    .ov-card.completed .ov-label { color: #166534; }
    .stat-grid {
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        padding: 12px 8px 0;
        max-width: 1200px;
    }
    .stat-card { padding: 16px; border-radius: 14px; }
    .recovery-row-grid {
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        padding: 12px 8px 0;
        max-width: 1200px;
    }
    .ships-row-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 14px;
        padding: 12px 8px 0;
        max-width: 1200px;
    }
    .recovery-row-card { padding: 16px; border-radius: 14px; }
    .search-filter-row { padding: 14px 16px 10px; max-width: none; width: 100%; }
    .vessel-list-container { padding: 0 16px 12px; max-width: none; width: 100%; }
    .list-controls-panel {
        margin: 0 16px 12px;
        max-width: none;
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    /* List cards: left-aligned; column only when status bar exists (vessels/reports) */
    .vessel-card {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        text-align: left;
        gap: 12px;
    }
    .vessel-card:has(.vessel-live-status-bar),
    .vessel-card:has(.vessel-card-top-content),
    .vessel-card.vessel-card--stacked {
        flex-direction: column !important;
        align-items: stretch !important;
        justify-content: flex-start !important;
    }
    /* Fallback for browsers without :has() support (e.g. older Firefox) so the
       "Latest Update / updated by / date" block on vessels.php desktop is never
       squeezed out of view next to the top content row. */
    .vessel-card--stacked .vessel-card-top-content {
        display: flex !important;
        flex-direction: row !important;
        justify-content: space-between !important;
        align-items: flex-start !important;
        width: 100%;
    }
    .vessel-card--stacked .vessel-live-status-bar {
        display: block !important;
        width: 100%;
        text-align: left;
    }
    .vessel-card-top-content {
        display: flex !important;
        flex-direction: row !important;
        justify-content: space-between !important;
        align-items: flex-start !important;
        width: 100%;
        text-align: left;
    }
    .vessel-avatar-info,
    .vessel-name-title,
    .vessel-client-sub {
        text-align: left !important;
    }
    .vessel-badge-date {
        flex: 0 0 auto;
        text-align: right !important;
    }
    .vessel-live-status-bar {
        width: 100%;
        text-align: left;
    }

    /* Detail pages denser two-column layout on desktop */
    .detail-desktop-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
        align-items: start;
        max-width: 1100px;
        padding: 0 8px 16px;
    }
    .detail-desktop-grid .info-table-list,
    .detail-desktop-grid .status-update-card,
    .detail-desktop-grid .form-box,
    .detail-desktop-grid .detail-header-card {
        margin-left: 0 !important;
        margin-right: 0 !important;
        max-width: none;
    }
    .scroll-content .detail-header-card {
        max-width: 1100px;
        margin: 0 8px 10px;
        border-radius: 14px;
        border: 1px solid var(--border-color);
        text-align: left;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 14px;
        padding: 16px 20px;
    }
    .scroll-content .detail-header-card .vessel-initial-avatar {
        margin: 0 !important;
        flex: none;
    }
    .scroll-content .detail-header-card h3,
    .scroll-content .detail-header-card p {
        text-align: left;
    }
    .scroll-content .info-table-list {
        margin: 8px !important;
        max-width: 1100px;
    }
    .scroll-content .status-update-card {
        margin: 8px !important;
        max-width: 1100px;
        padding: 14px 16px;
    }
    .scroll-content .form-box {
        margin: 8px !important;
        max-width: 1100px;
    }
    .scroll-content .action-btn-container {
        max-width: 1100px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        padding: 8px !important;
    }
    .scroll-content .action-btn-container .blue-action-btn {
        width: auto;
        max-width: none;
        padding: 12px 20px;
    }
    .scroll-content .info-row {
        padding: 10px 16px;
    }
    /* Detail bottom action buttons in a row */
    .detail-actions-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        max-width: 1100px;
        margin: 8px;
        padding: 0;
    }
    .detail-actions-row > a,
    .detail-actions-row > button {
        flex: 1 1 200px;
        width: auto !important;
        max-width: 280px;
    }
    .info-table-list { margin: 12px 8px; max-width: 900px; }
    .detail-header-card { padding: 20px 24px; }
    .action-btn-container { padding: 0 8px; max-width: 900px; }
    .blue-action-btn { max-width: 320px; }

    /* Forms / admin cards denser on desktop */
    .surveyor-form-card,
    .admin-module-panel { max-width: 720px; }
    .admin-tabs-bar { padding: 12px 8px 4px; max-width: 1100px; }
    .admin-module-panel.active { padding: 12px 8px 20px; max-width: 1100px; }

    /* FAB overlay stays available but rarely needed on desktop */
    .fab-overlay { left: 252px; }

    /* Profile dropdown still usable in top bar */
    .profile-menu-wrap { z-index: 1200; }

    /* Dashboard quick links: Formats / Permission Copy / Vessel Lineups — one neat row */
    .dashboard-action-links {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        padding: 12px 8px 8px;
        max-width: 1200px;
        margin: 0;
    }
    .dashboard-action-links .dashboard-action-item {
        margin: 0 !important;
        padding: 0 !important;
        max-width: none;
    }
    .dashboard-action-links .dashboard-action-item > a {
        min-height: 72px;
        transition: box-shadow .18s ease, transform .18s ease;
    }
    .dashboard-action-links .dashboard-action-item > a:hover {
        box-shadow: 0 8px 20px rgba(15,23,42,.08) !important;
        transform: translateY(-1px);
    }
}

/* 🌟 Global mobile-friendliness & polish additions */
html { -webkit-text-size-adjust: 100%; overflow-x: hidden; }
*, *::before, *::after { box-sizing: border-box; }
img, svg { max-width: 100%; height: auto; }
a, button, .nav-item-btn, .hamburger-menu-btn, .profile-menu-trigger, .btn {
    transition: background-color .18s ease, transform .18s ease, box-shadow .18s ease, opacity .18s ease;
}
a:active, button:active, .btn:active { transform: scale(0.97); }
.btn, button, input[type="submit"], input[type="button"], .nav-item-btn, .fab-option-item, a.info-value, .info-row {
    min-height: 40px;
}
input, select, textarea, .form-control { font-size: 16px; } /* prevents iOS auto-zoom on focus */
@media (max-width: 480px) {
    .btn, button:not(.profile-menu-trigger):not(.hamburger-menu-btn) { min-height: 44px; }
}
    </style>
    <?php include __DIR__ . '/app_shell.php'; ?>
    <link rel="stylesheet" href="assets/css/system-theme.css?v=<?= filemtime(__DIR__ . '/../assets/css/system-theme.css') ?>">
<link rel="stylesheet" href="assets/css/responsive-layout.css?v=<?= filemtime(__DIR__ . '/../assets/css/responsive-layout.css') ?>">
</head>
<body>
<div class="mobile-container">
    <!-- 🌟 ఆండ్రాయిడ్ నేటివ్ స్టైల్ టోస్ట్ అలర్ట్ ఇంజన్ -->
    <?php if (isset($_SESSION['flash_msg'])):
        // flash_type: 'success' (default), 'error' or 'warning'.
        $__flashType = in_array($_SESSION['flash_type'] ?? '', ['error', 'warning'], true) ? $_SESSION['flash_type'] : 'success';
        $__flashIcon = ['success' => 'fa-circle-check', 'error' => 'fa-circle-exclamation', 'warning' => 'fa-triangle-exclamation'][$__flashType];
    ?>
        <div id="nativeAppToast" class="ysms-toast ysms-toast-<?= $__flashType ?>" role="<?= $__flashType === 'success' ? 'status' : 'alert' ?>" aria-live="<?= $__flashType === 'success' ? 'polite' : 'assertive' ?>" data-testid="flash-toast">
            <i class="fa-solid <?= $__flashIcon ?> ysms-toast-icon" aria-hidden="true"></i>
            <span class="ysms-toast-text"><?= htmlspecialchars((string)$_SESSION['flash_msg'], ENT_QUOTES, 'UTF-8') ?></span>
            <button type="button" class="ysms-toast-close" aria-label="Dismiss">&times;</button>
        </div>
        <style>
            .ysms-toast { position: fixed; top: 16px; left: 50%; transform: translateX(-50%); width: min(560px, calc(100vw - 32px)); z-index: 100001; display: flex; align-items: center; gap: 10px; padding: 13px 14px 13px 16px; border-radius: 14px; color: #fff; font-size: 14px; font-weight: 600; line-height: 1.4; box-shadow: 0 14px 30px -6px rgba(15,23,42,.45); animation: slideDownToast .3s ease-out; }
            .ysms-toast-success { background: #166534; }
            .ysms-toast-error { background: #b91c1c; }
            .ysms-toast-warning { background: #b45309; }
            .ysms-toast-icon { font-size: 20px; flex-shrink: 0; }
            .ysms-toast-text { flex: 1; min-width: 0; }
            .ysms-toast-close { border: 0; background: rgba(255,255,255,.18); color: #fff; width: 28px; height: 28px; min-height: 28px !important; border-radius: 50%; font-size: 18px; line-height: 1; flex-shrink: 0; cursor: pointer; }
            .ysms-toast-close:hover { background: rgba(255,255,255,.3); }
            @media (min-width: 992px) { .ysms-toast { left: calc(50% + 126px); } }
            @keyframes slideDownToast {
                from { transform: translate(-50%, -50px); opacity: 0; }
                to { transform: translate(-50%, 0); opacity: 1; }
            }
        </style>
        <script>
            (function () {
                var toast = document.getElementById('nativeAppToast');
                if (!toast) return;
                function hide() {
                    toast.style.transition = 'opacity .4s ease';
                    toast.style.opacity = '0';
                    setTimeout(function () { toast.remove(); }, 400);
                }
                toast.querySelector('.ysms-toast-close').addEventListener('click', hide);
                setTimeout(hide, <?= $__flashType === 'success' ? 5000 : 9000 ?>);
            })();
        </script>
        <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <?php // Notifications are listed in inbox.php (sidebar → Inbox), not as a pop-up banner. ?>