<?php
require_once 'config/config.php';
checkAuth();
if (($_SESSION['role'] ?? '') !== 'Admin') {
    header('Location: index.php');
    exit;
}

// 🌟 Danger Zone: permanently delete ALL Completed vessel/survey records.
// Requires the admin to type DELETE to confirm. `uploads` and
// `survey_survey_types` rows cascade automatically (ON DELETE CASCADE),
// matching the existing single-record delete behavior in ajax/admin_surveys.php.
$danger_zone_message = '';
$danger_zone_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_all_completed'])) {
    if (trim($_POST['confirm_text'] ?? '') !== 'DELETE') {
        $danger_zone_error = 'Please type DELETE exactly to confirm.';
    } else {
        try {
            $db = getDB();
            $count = (int)$db->query("SELECT COUNT(*) FROM surveys WHERE status = 'Completed'")->fetchColumn();
            $db->exec("DELETE FROM surveys WHERE status = 'Completed'");
            $danger_zone_message = $count . ' completed vessel record(s) permanently deleted.';
        } catch (Throwable $e) {
            error_log('delete all completed: ' . $e->getMessage());
            $danger_zone_error = 'Could not delete completed vessels. Please try again.';
        }
    }
}

// Module registry - add a new module here to have it automatically show up
// in Admin Controls with full Add / Edit / Delete / Search support.
$modules = require __DIR__ . '/config/admin_modules.php';
if (!ysmsAdminCan('add_client')) unset($modules['clients']);
if (!ysmsAdminCan('add_surveyor')) unset($modules['surveyors']);
$module_keys = array_keys($modules);
$default_module = $module_keys[0] ?? '';

// 🌟 Assigned Vessels & Pending Reports — ఇవి surveys టేబుల్ మీద ఆధారపడ్డ ప్రత్యేక
// (వర్చువల్) ట్యాబ్‌లు. ఇతర మాడ్యూళ్ల మాదిరి సాధారణ Add/Edit ఫారమ్ కాకుండా, ఇవి
// ఇప్పటికే ఉన్న vessel_detail.php ఎడిట్ పేజీకి లింక్ చేసి, ఇక్కడ కేవలం లిస్ట్ + Delete
// ఇస్తాయి (ajax/admin_surveys.php ద్వారా).
$survey_modules = [
    'assigned_vessels'  => ['label' => 'Assigned Vessels',  'icon' => 'fa-ship'],
    'pending_reports'   => ['label' => 'Pending Reports',   'icon' => 'fa-file-invoice'],
    'completed_surveys' => ['label' => 'Completed Surveys', 'icon' => 'fa-circle-check'],
];
if (!ysmsAdminCan('pending_vessels')) unset($survey_modules['assigned_vessels']);
if (!ysmsAdminCan('pending_reports')) unset($survey_modules['pending_reports']);
if (!ysmsAdminCan('completed_vessels')) unset($survey_modules['completed_surveys']);
include 'includes/header.php';
?>
<link rel="stylesheet" href="assets/css/app-pages.css?v=<?= @filemtime(__DIR__ . '/assets/css/app-pages.css') ?>">
<style>
    .admin-tabs-bar {
        display: flex;
        gap: 8px;
        overflow-x: auto;
        padding: 14px 16px 4px;
        -webkit-overflow-scrolling: touch;
    }
    .admin-tab-btn {
        flex: 0 0 auto;
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 9px 14px;
        border-radius: 999px;
        border: 1px solid var(--border-color);
        background: #fff;
        color: var(--text-muted);
        font-size: 12.5px;
        font-weight: 650;
        white-space: nowrap;
    }
    .admin-tab-btn.active {
        background: var(--accent-purple);
        border-color: var(--accent-purple);
        color: #fff;
    }
    .admin-module-panel { display: none; padding: 14px 16px 20px; }
    .admin-module-panel.active { display: block; }
    .admin-search-row { display: flex; gap: 10px; margin-bottom: 14px; }
    .admin-search-row input {
        flex: 1;
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 10px 12px;
        font-size: 13px;
        background: #f8fafc;
        outline: none;
    }
    .admin-search-row input:focus { border-color: var(--accent-purple); background: #fff; }
    .admin-add-btn {
        flex: 0 0 auto;
        border: none;
        background: var(--accent-purple);
        color: #fff;
        border-radius: 10px;
        padding: 0 16px;
        font-size: 13px;
        font-weight: 650;
        white-space: nowrap;
    }
    .admin-bulk-btn {
        flex: 0 0 auto; display: inline-flex; align-items: center; gap: 6px;
        border: 1.5px solid var(--accent-purple); color: var(--accent-purple); background: #fff;
        border-radius: 10px; padding: 0 14px; font-size: 13px; font-weight: 650; white-space: nowrap; text-decoration: none;
    }
    .admin-bulk-btn:hover { background: #f4fcfe; color: var(--accent-purple); }
    .admin-item-card {
        background: #fff;
        border: 1px solid var(--border-color);
        border-radius: 14px;
        padding: 13px 14px;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .admin-item-main { min-width: 0; }
    .admin-item-title { font-size: 13.5px; font-weight: 650; color: var(--text-dark); margin: 0; word-break: break-word; }
    .admin-item-sub { font-size: 11.5px; color: var(--text-muted); margin: 2px 0 0; word-break: break-word; }
    .admin-item-actions { flex: 0 0 auto; display: flex; gap: 6px; }
    .admin-item-actions button {
        width: 32px; height: 32px; border-radius: 8px; border: 1px solid var(--border-color);
        background: #f8fafc; color: var(--text-muted); font-size: 13px;
    }
    .admin-item-actions button.edit-btn:hover { color: var(--accent-purple); border-color: var(--accent-purple); }
    .admin-item-actions button.delete-btn:hover { color: #dc2626; border-color: #dc2626; }
    .admin-item-actions button.cancel-btn { color: #b45309; }
    .admin-item-actions button.cancel-btn:hover { color: #92400e; border-color: #f59e0b; }
    .admin-empty-state { text-align: center; padding: 30px 10px; color: var(--text-muted); font-size: 12.5px; }
    .admin-loading { text-align: center; padding: 20px; color: var(--text-muted); font-size: 12.5px; }
    .admin-field-group { margin-bottom: 14px; }
    .admin-field-group label { display: block; font-size: 12px; font-weight: 650; color: var(--text-muted); margin-bottom: 5px; }
    .admin-field-group input, .admin-field-group select {
        width: 100%; border: 1px solid var(--border-color); border-radius: 10px;
        padding: 10px 12px; font-size: 13.5px; background: #f8fafc; outline: none; color: var(--text-dark);
    }
    .admin-field-group input:focus, .admin-field-group select:focus { border-color: var(--accent-purple); background: #fff; }
    .admin-field-hint { font-size: 11px; color: var(--text-muted); margin-top: 4px; }
    @media (max-width: 480px) {
        .admin-item-title { font-size: 13px; }
    }
    .admin-danger-zone {
        margin: 10px 16px 24px;
        padding: 16px;
        border: 1px solid rgba(239,68,68,.3);
        background: rgba(239,68,68,.05);
        border-radius: 14px;
    }
    .admin-danger-zone-title { color: #dc2626; font-weight: 700; font-size: 13px; margin-bottom: 10px; }
    .admin-danger-zone-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
    .admin-danger-zone-label { font-weight: 650; font-size: 13.5px; color: var(--text-dark); }
    .admin-danger-zone-copy { font-size: 12px; color: var(--text-muted); margin-top: 2px; max-width: 480px; }
    .admin-danger-zone-btn {
        flex: 0 0 auto; background: #dc2626; color: #fff; border: none; border-radius: 10px;
        padding: 10px 16px; font-weight: 650; font-size: 13px; white-space: nowrap;
    }
    .vdd-hero { display: none; }

    /* ═══ Desktop modern redesign — same hero + icon-chip visual language
       as the rest of the app's redesigned pages. Mobile (everything
       outside this block) is completely untouched. All the JS-rendered
       rows/fields below (renderRows/renderSurveyRows/openForm in the
       <script> at the bottom) reuse these SAME class names, so restyling
       them here reskins the dynamic content too — no JS changes needed. */
    @media (min-width: 992px) {
        .top-app-bar { display: none !important; }
        /* keep the app's left-sidebar offset (includes/header.php: 268px); the old rule here
           reset it to 20px, so the left part of the page sat under the sidebar */
        .scroll-content { max-width: none; margin: 0; padding: 8px 24px 40px 284px; }
        .scroll-content > :not(.top-app-bar):not(.sidebar-screen-overlay) { max-width: 1400px; margin-left: auto; margin-right: auto; }

        .vdd-hero {
            position: relative; overflow: hidden; border-radius: 22px;
            background: linear-gradient(120deg, #0f172a 0%, #1b586b 48%, #2fafd6 100%);
            padding: 26px 30px; margin-bottom: 18px;
            display: flex; align-items: center; gap: 16px;
            box-shadow: 0 14px 34px rgba(27,88,107,.22);
        }
        .vdd-hero-icon-bg {
            position: absolute; right: -26px; top: -40px; font-size: 170px; color: rgba(255,255,255,.07);
            pointer-events: none; line-height: 1;
        }
        .vdd-hero-ship {
            width: 52px; height: 52px; border-radius: 15px; flex: none; position: relative;
            background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.18);
            display: flex; align-items: center; justify-content: center; color: #fff; font-size: 22px;
        }
        .vdd-hero-title { font-size: 22px; font-weight: 800; color: #fff; letter-spacing: -.01em; position: relative; }
        .vdd-hero-sub { font-size: 12.5px; color: rgba(255,255,255,.66); margin-top: 4px; font-weight: 500; position: relative; }

        .admin-tabs-bar {
            background: #fff; border: 1px solid #e2e8f0; border-radius: 16px;
            padding: 10px 12px; margin-bottom: 18px; box-shadow: 0 2px 10px rgba(15,23,42,.05);
        }
        .admin-tab-btn {
            border-radius: 999px; font-size: 12.5px; padding: 9px 16px;
            transition: all .15s ease; border-color: #e2e8f0;
        }
        .admin-tab-btn:hover { border-color: #8fdef6; color: #2dc1ee; background: #f9fdfe; }
        .admin-tab-btn.active {
            background: linear-gradient(120deg, #1b586b, #2fafd6); border-color: transparent;
            box-shadow: 0 6px 14px rgba(47,175,214,.3);
        }

        .admin-module-panel.active { padding: 0; }
        .admin-search-row { gap: 12px; margin-bottom: 16px; }
        .admin-search-input {
            border: 1.5px solid #e2e8f0; border-radius: 999px; padding: 11px 18px; font-size: 13px; background: #F8FAFC;
        }
        .admin-search-input:focus { outline: none; border-color: #8fdef6; box-shadow: 0 0 0 4px rgba(45,193,238,.12); background: #fff; }
        .admin-add-btn {
            border-radius: 999px; padding: 0 20px; height: 42px;
            background: linear-gradient(120deg, #1b586b, #2fafd6); font-weight: 800;
            box-shadow: 0 8px 18px rgba(47,175,214,.28); display: inline-flex; align-items: center; gap: 7px;
        }

        .admin-bulk-btn { border-radius: 999px; height: 42px; padding: 0 18px; font-weight: 800; }

        .admin-list-container { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 12px; }
        .admin-item-card {
            border-radius: 16px; border-color: #e2e8f0; box-shadow: 0 2px 10px rgba(15,23,42,.04);
            padding: 14px 16px; margin-bottom: 0; transition: box-shadow .15s ease, border-color .15s ease;
        }
        .admin-item-card:hover { border-color: #8fdef6; box-shadow: 0 8px 20px rgba(45,193,238,.1); }
        .admin-item-title { font-size: 14px; font-weight: 700; color: #0f172a; }
        .admin-item-sub { font-size: 11.5px; }
        .admin-item-actions button, .admin-item-actions a {
            width: 32px; height: 32px; border-radius: 10px; border: 1.5px solid #e2e8f0;
            background: #F8FAFC; color: #64748b; transition: all .15s ease;
        }
        .admin-item-actions button.edit-btn:hover, .admin-item-actions a.edit-btn:hover {
            background: #2dc1ee; color: #fff; border-color: #2dc1ee;
        }
        .admin-item-actions button.delete-btn:hover { background: #DC2626; color: #fff; border-color: #DC2626; }
        .admin-item-actions button.cancel-btn { color: #B45309; }
        .admin-item-actions button.cancel-btn:hover { background: #B45309; color: #fff; border-color: #B45309; }
        .admin-empty-state, .admin-loading {
            grid-column: 1 / -1; background: #F8FAFC; border: 1.5px dashed #C7D2E0; border-radius: 16px;
        }

        .admin-field-group input, .admin-field-group select {
            border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 11px 14px; font-size: 13.5px; background: #F8FAFC;
        }
        .admin-field-group input:focus, .admin-field-group select:focus {
            outline: none; border-color: #8fdef6; box-shadow: 0 0 0 4px rgba(45,193,238,.12); background: #fff;
        }

        .admin-danger-zone {
            margin: 0 0 24px; border-radius: 20px; border: 1.5px solid #FCA5A5; background: #FEF2F2;
            padding: 20px 22px;
        }
        .admin-danger-zone-title { display: flex; align-items: center; gap: 8px; font-size: 14px; }
        .admin-danger-zone-btn {
            border-radius: 999px; padding: 11px 20px; box-shadow: 0 8px 18px rgba(220,38,38,.25);
        }

        #adminFormModal .modal-content, #deleteCompletedModal .modal-content {
            border-radius: 20px !important; box-shadow: 0 20px 44px rgba(15,23,42,.22);
        }
        #adminFormModal .modal-header, #deleteCompletedModal .modal-header { padding: 18px 22px; }
        #adminFormModal .modal-body, #deleteCompletedModal .modal-body { padding: 22px; }
        #adminFormModal .modal-footer, #deleteCompletedModal .modal-footer { padding: 14px 22px; }
        #adminFormModal #adminFormSubmitBtn {
            border-radius: 999px !important; padding: 0 22px !important; height: 40px;
            background: linear-gradient(120deg, #1b586b, #2fafd6) !important;
            box-shadow: 0 8px 18px rgba(47,175,214,.28);
        }
        #deleteCompletedModal .btn-danger {
            border-radius: 999px; box-shadow: 0 8px 18px rgba(220,38,38,.25);
        }
    }
    #adminFormModal {
        z-index: 1300;
        overflow-y: auto;
    }
    body:has(> #adminFormModal.show) > .modal-backdrop {
        z-index: 1299;
    }
    #adminFormModal .modal-dialog {
        position: relative;
        inset: auto;
        width: min(560px, calc(100% - 24px));
        max-width: none;
        min-height: calc(100% - 24px);
        margin: 12px auto !important;
    }
    #adminFormModal .modal-content {
        min-width: 0;
        max-height: none;
        overflow-wrap: anywhere;
    }
    #adminFormModal .modal-body {
        overflow: visible;
    }
    #adminFormModal .modal-content::before {
        display: none;
    }

</style>

<div class="scroll-content ac-page">
    <?php $page_title = 'Admin Controls'; $back_url = 'index.php'; $page_testid = 'admin-controls'; include 'includes/top_app_bar.php'; ?>

    <div class="vdd-hero">
        <i class="fa-solid fa-sliders vdd-hero-icon-bg" aria-hidden="true"></i>
        <div class="vdd-hero-ship"><i class="fa-solid fa-sliders"></i></div>
        <div>
            <div class="vdd-hero-title">Admin Controls</div>
            <div class="vdd-hero-sub">Manage ports, survey types, agents, surveyors, clients and system settings</div>
        </div>
    </div>

    <div class="ac-m-lab" aria-hidden="true">Settings &amp; tools</div>
    <div class="admin-tabs-bar" data-testid="admin-controls-tabs">
        <?php foreach ($modules as $key => $mod): ?>
            <button type="button" class="admin-tab-btn <?= $key === $default_module ? 'active' : '' ?>" data-module="<?= sanitize($key) ?>" data-testid="admin-tab-<?= sanitize($key) ?>">
                <i class="fa-solid <?= sanitize($mod['icon']) ?>"></i> <?= sanitize($mod['label']) ?>
            </button>
        <?php endforeach; ?>
        <?php foreach ($survey_modules as $key => $mod): ?>
            <button type="button" class="admin-tab-btn" data-module="<?= sanitize($key) ?>" data-survey-tab="1" data-testid="admin-tab-<?= sanitize($key) ?>">
                <i class="fa-solid <?= sanitize($mod['icon']) ?>"></i> <?= sanitize($mod['label']) ?>
            </button>
        <?php endforeach; ?>
        <!-- 🌟 1.2: Business Card / ID Card ఫైళ్లను Admin ఇక్కడ నుండి surveyor కి అప్‌లోడ్ చేయగలరు -->
        <a href="admin_surveyor_cards.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-surveyor-cards">
            <i class="fa-solid fa-id-card"></i> ID / Business Cards
        </a>
        <a href="admin_invoice_templates.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-invoice-templates">
            <i class="fa-solid fa-file-invoice-dollar"></i> Invoice Templates
        </a>
        <a href="manage_templates.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-word-templates">
            <i class="fa-solid fa-file-word"></i> Word / Photo Templates
        </a>
        <a href="live_survey_reports.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-live-survey-reports">
            <i class="fa-solid fa-tower-broadcast"></i> Live Survey Reports
        </a>
        <a href="survey_reports.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-survey-reports">
            <i class="fa-solid fa-file-lines"></i> Survey Reports
        </a>
        <a href="admin_report_templates.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-report-templates">
            <i class="fa-solid fa-file-excel"></i> Report Templates
        </a>
        <a href="possible_duplicates.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-possible-duplicates">
            <i class="fa-solid fa-clone"></i> Possible Duplicates
        </a>
        <a href="invoices_airtable.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-invoice-airtable">
            <i class="fa-solid fa-table-cells"></i> Invoice Airtable
        </a>
        <a href="admin_daily_emails.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-daily-emails">
            <i class="fa-solid fa-envelope-circle-check"></i> Daily Emails
        </a>
        <a href="admin_sales.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-sales-team">
            <i class="fa-solid fa-user-tie"></i> Sales Team
        </a>
        <a href="login_activity.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-login-activity">
            <i class="fa-solid fa-shield-halved"></i> Login Activity
        </a>
        <a href="formats_download.php" class="admin-tab-btn text-decoration-none" data-testid="admin-tab-formats">
            <i class="fa-solid fa-file-excel"></i> Formats
        </a>
    </div>

    <?php foreach ($modules as $key => $mod): ?>
        <div class="admin-module-panel <?= $key === $default_module ? 'active' : '' ?>" data-module-panel="<?= sanitize($key) ?>" data-testid="admin-panel-<?= sanitize($key) ?>">
            <div class="admin-search-row">
                <input type="text" class="admin-search-input" placeholder="Search <?= sanitize(strtolower($mod['label'])) ?>..." data-testid="admin-search-<?= sanitize($key) ?>">
                <?php if ($key === 'ports'): ?>
                    <a href="ports_import.php" class="admin-bulk-btn" data-testid="admin-bulk-ports"><i class="fa-solid fa-file-arrow-up"></i> Bulk Upload</a>
                    <a href="ports_review.php" class="admin-bulk-btn" data-testid="admin-review-ports"><i class="fa-solid fa-anchor-circle-check"></i> Review Ports</a>
                <?php endif; ?>
                <button type="button" class="admin-add-btn" data-testid="admin-add-<?= sanitize($key) ?>"><i class="fa-solid fa-plus"></i> Add</button>
            </div>
            <div class="admin-list-container" data-testid="admin-list-<?= sanitize($key) ?>">
                <div class="admin-loading">Loading...</div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php foreach ($survey_modules as $key => $mod): ?>
        <div class="admin-module-panel" data-module-panel="<?= sanitize($key) ?>" data-survey-panel="1" data-testid="admin-panel-<?= sanitize($key) ?>">
            <div class="admin-search-row">
                <input type="text" class="admin-search-input" placeholder="Search <?= sanitize(strtolower($mod['label'])) ?>..." data-testid="admin-search-<?= sanitize($key) ?>">
                <?php if ($key === 'assigned_vessels'): ?>
                    <a href="assign_vessel.php" class="admin-add-btn text-decoration-none d-inline-flex align-items-center justify-content-center" data-testid="admin-add-<?= sanitize($key) ?>"><i class="fa-solid fa-plus"></i>&nbsp; Assign</a>
                <?php elseif ($key === 'completed_surveys'): ?>
                    <a href="assign_vessel.php?completed=1" class="admin-add-btn text-decoration-none d-inline-flex align-items-center justify-content-center" style="white-space:nowrap" data-testid="admin-add-completed-vessel"><i class="fa-solid fa-plus"></i>&nbsp; Add Completed Vessel</a>
                    <?php if (($_SESSION['role'] ?? '') !== 'Admin' || ysmsAdminCan('assign_vessel')): ?>
                    <a href="completed_import.php" class="admin-bulk-btn" data-testid="admin-bulk-completed"><i class="fa-solid fa-file-arrow-up"></i> Bulk Upload</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="admin-list-container" data-testid="admin-list-<?= sanitize($key) ?>">
                <div class="admin-loading">Loading...</div>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="admin-danger-zone" data-testid="admin-danger-zone">
        <div class="admin-danger-zone-title"><i class="fa-solid fa-triangle-exclamation"></i> Danger Zone</div>
        <?php if ($danger_zone_message): ?>
            <div class="alert alert-success py-2 mb-2"><?= sanitize($danger_zone_message) ?></div>
        <?php endif; ?>
        <?php if ($danger_zone_error): ?>
            <div class="alert alert-danger py-2 mb-2"><?= sanitize($danger_zone_error) ?></div>
        <?php endif; ?>
        <div class="admin-danger-zone-row">
            <div>
                <div class="admin-danger-zone-label">Delete all Completed vessels data</div>
                <div class="admin-danger-zone-copy">Permanently deletes every record currently in the Completed tab, along with its uploaded survey files and reports. This cannot be undone.</div>
            </div>
            <button type="button" class="admin-danger-zone-btn" data-bs-toggle="modal" data-bs-target="#deleteCompletedModal" data-testid="admin-delete-all-completed-btn">
                <i class="fa-solid fa-trash"></i> Delete All
            </button>
        </div>
    </div>
</div>

<!-- Delete-all-completed confirmation modal -->
<div class="modal fade" id="deleteCompletedModal" tabindex="-1" data-testid="delete-completed-modal">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px; border: none;">
            <div class="modal-header" style="border-bottom: 1px solid var(--border-color);">
                <h5 class="modal-title fw-bold text-danger" style="font-size: 15px;"><i class="fa-solid fa-triangle-exclamation me-1"></i> Delete all Completed vessels?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST"><?= csrf_field() ?>
                <div class="modal-body">
                    <p class="text-muted" style="font-size:13px;">This permanently deletes every Completed vessel record and its uploaded files. This action cannot be undone.</p>
                    <label class="form-label" style="font-size:12px;font-weight:650;">Type <b>DELETE</b> to confirm</label>
                    <input type="text" name="confirm_text" class="form-control" placeholder="DELETE" required autocomplete="off">
                </div>
                <div class="modal-footer" style="border-top: 1px solid var(--border-color);">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_all_completed" value="1" class="btn btn-danger"><i class="fa-solid fa-trash me-1"></i> Delete All</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add / Edit Modal (shared, rebuilt per module) -->
<div class="modal fade" id="adminFormModal" tabindex="-1" aria-labelledby="adminFormModalTitle" data-testid="admin-form-modal">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px; border: none;">
            <div class="modal-header" style="border-bottom: 1px solid var(--border-color);">
                <h5 class="modal-title fw-bold" id="adminFormModalTitle" style="font-size: 15px;">Add</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" data-testid="admin-form-close"></button>
            </div>
            <form id="adminForm" data-testid="admin-form">
                <div class="modal-body" id="adminFormFields"></div>
                <div class="modal-footer" style="border-top: 1px solid var(--border-color);">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" style="background: var(--accent-purple); color:#fff; font-weight:650;" id="adminFormSubmitBtn" data-testid="admin-form-submit">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const ADMIN_MODULES = <?= json_encode($modules, JSON_HEX_TAG | JSON_HEX_APOS) ?>;
const SURVEY_MODULES = <?= json_encode($survey_modules, JSON_HEX_TAG | JSON_HEX_APOS) ?>;
// 🌟 Every Add/Edit/Delete/Cancel action below is a POST to ajax/admin_master.php
// or ajax/admin_surveys.php, and both endpoints call checkAuth() -> csrf_require(),
// which rejects any POST that doesn't carry the session's CSRF token (403, plain
// text body) — that 403 is exactly what jQuery was surfacing as "Network Error".
// Sent as a header (not a form field) so it applies uniformly to every $.ajax
// call on this page, GET or POST, without touching each call's data object.
const CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
</script>

<?php include 'includes/nav.php'; ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    // Attach the CSRF token to every AJAX request this page makes (list, add,
    // edit, delete, cancel) so the server-side csrf_require() check in
    // checkAuth() passes instead of 403-ing the request.
    $.ajaxSetup({
        headers: { 'X-CSRF-Token': CSRF_TOKEN }
    });

    const adminFormModalElement = document.getElementById('adminFormModal');
    // Keep the fixed dialog outside the sidebar and scrolling page layout.
    document.body.appendChild(adminFormModalElement);
    const adminFormModal = new bootstrap.Modal(adminFormModalElement);
    let currentModule = '<?= sanitize($default_module) ?>';
    let currentEditId = null;
    let loadedModules = {};

    function escapeHtml(str) {
        return $('<div>').text(str == null ? '' : String(str)).html();
    }

    function loadModule(moduleKey, searchTerm) {
        const $container = $('.admin-list-container').filter(function() {
            return $(this).closest('[data-module-panel]').data('module-panel') === moduleKey;
        });
        $container.html('<div class="admin-loading">Loading...</div>');

        const isSurveyModule = !!SURVEY_MODULES[moduleKey];

        $.ajax({
            url: isSurveyModule ? 'ajax/admin_surveys.php' : 'ajax/admin_master.php',
            method: 'GET',
            data: isSurveyModule
                ? { type: moduleKey, action: 'list', q: searchTerm || '' }
                : { module: moduleKey, action: 'list', q: searchTerm || '' },
            dataType: 'json'
        }).done(function(res) {
            if (!res || !res.success) {
                $container.html('<div class="admin-empty-state">Unable to load data.</div>');
                return;
            }
            if (isSurveyModule) {
                renderSurveyRows(moduleKey, $container, res.rows || []);
            } else {
                renderRows(moduleKey, $container, res.rows || []);
            }
        }).fail(function() {
            $container.html('<div class="admin-empty-state">Network error while loading data.</div>');
        });
    }

    // 🌟 "Assigned Vessels" / "Pending Reports" ట్యాబ్‌ల కోసం రో రెండరింగ్ — Edit ఇప్పటికే
    // ఉన్న vessel_detail.php ఎడిట్ పేజీకి లింక్ చేస్తుంది, Delete ఇక్కడే AJAX ద్వారా జరుగుతుంది.
    function renderSurveyRows(moduleKey, $container, rows) {
        const mod = SURVEY_MODULES[moduleKey];
        if (!rows.length) {
            $container.html('<div class="admin-empty-state">No ' + escapeHtml(mod.label.toLowerCase()) + ' found.</div>');
            return;
        }
        let html = '';
        rows.forEach(function(row) {
            const title = escapeHtml(row.vessel_name || '');
            const subParts = [];
            if (row.company_name) subParts.push('Client: ' + escapeHtml(row.company_name));
            if (row.port_name) subParts.push('Port: ' + escapeHtml(row.port_name));
            if (row.surveyor_name) subParts.push('Surveyor: ' + escapeHtml(row.surveyor_name));
            if (row.survey_type_display) subParts.push('Type: ' + escapeHtml(row.survey_type_display));
            const sub = subParts.join(' &middot; ');
            html += '<div class="admin-item-card" data-testid="admin-item-' + moduleKey + '-' + row.id + '">' +
                '<div class="admin-item-main">' +
                    '<p class="admin-item-title">' + title + '</p>' +
                    (sub ? '<p class="admin-item-sub">' + sub + '</p>' : '') +
                '</div>' +
                '<div class="admin-item-actions">' +
                    '<a href="assign_vessel.php?edit_id=' + row.id + '" class="edit-btn" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;" data-testid="admin-edit-' + moduleKey + '-' + row.id + '" title="Edit"><i class="fa-solid fa-pen"></i></a>' +
                    (moduleKey === 'assigned_vessels'
                        ? '<button type="button" class="cancel-btn" data-id="' + row.id + '" data-testid="admin-cancel-' + moduleKey + '-' + row.id + '" title="Cancel vessel"><i class="fa-solid fa-ban"></i></button>'
                        : '') +
                    '<button type="button" class="delete-btn" data-id="' + row.id + '" data-testid="admin-delete-' + moduleKey + '-' + row.id + '" title="Delete"><i class="fa-solid fa-trash"></i></button>' +
                '</div>' +
            '</div>';
        });
        $container.html(html);

        $container.find('.delete-btn').on('click', function() {
            const id = $(this).data('id');
            confirmDeleteSurvey(moduleKey, id);
        });
        $container.find('.cancel-btn').on('click', function() {
            const id = $(this).data('id');
            confirmCancelSurvey(moduleKey, id);
        });
    }

    function confirmCancelSurvey(moduleKey, id) {
        Swal.fire({
            icon: 'warning',
            title: 'Cancel this vessel?',
            text: 'It will be moved to the Cancelled Vessels list and removed from Pending Vessels.',
            showCancelButton: true,
            confirmButtonText: 'Yes, Cancel',
            confirmButtonColor: '#b45309',
            cancelButtonColor: '#64748b'
        }).then(function(result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: 'ajax/admin_surveys.php',
                method: 'POST',
                data: { type: moduleKey, action: 'cancel', id: id },
                dataType: 'json'
            }).done(function(res) {
                if (res && res.success) {
                    Swal.fire({ icon: 'success', title: 'Cancelled', text: res.message, confirmButtonColor: '#3295b3', timer: 1400, showConfirmButton: false });
                    loadModule(moduleKey, $('[data-module-panel="' + moduleKey + '"] .admin-search-input').val());
                } else {
                    Swal.fire({ icon: 'error', title: 'Cannot Cancel', text: (res && res.message) ? res.message : 'Please try again.', confirmButtonColor: '#3295b3' });
                }
            }).fail(function() {
                Swal.fire({ icon: 'error', title: 'Network Error', text: 'Please try again.', confirmButtonColor: '#3295b3' });
            });
        });
    }

    function confirmDeleteSurvey(moduleKey, id) {
        const mod = SURVEY_MODULES[moduleKey];
        Swal.fire({
            icon: 'warning',
            title: 'Delete this record?',
            text: 'This will permanently remove this ' + mod.label.toLowerCase().replace(/s$/, '') + ' and any uploaded reports linked to it. This action cannot be undone.',
            showCancelButton: true,
            confirmButtonText: 'Delete',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b'
        }).then(function(result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: 'ajax/admin_surveys.php',
                method: 'POST',
                data: { type: moduleKey, action: 'delete', id: id },
                dataType: 'json'
            }).done(function(res) {
                if (res && res.success) {
                    Swal.fire({ icon: 'success', title: 'Deleted', text: res.message, confirmButtonColor: '#3295b3', timer: 1400, showConfirmButton: false });
                    loadModule(moduleKey, $('[data-module-panel="' + moduleKey + '"] .admin-search-input').val());
                } else {
                    Swal.fire({ icon: 'error', title: 'Cannot Delete', text: (res && res.message) ? res.message : 'Please try again.', confirmButtonColor: '#3295b3' });
                }
            }).fail(function() {
                Swal.fire({ icon: 'error', title: 'Network Error', text: 'Please try again.', confirmButtonColor: '#3295b3' });
            });
        });
    }

    function renderRows(moduleKey, $container, rows) {
        const mod = ADMIN_MODULES[moduleKey];
        if (!rows.length) {
            $container.html('<div class="admin-empty-state">No ' + escapeHtml(mod.label.toLowerCase()) + ' found.</div>');
            return;
        }
        let html = '';
        rows.forEach(function(row) {
            const title = escapeHtml(row[mod.name_field] || '');
            let subParts = [];
            mod.fields.forEach(function(f) {
                if (f.name === mod.name_field || f.type === 'password') return;
                if (row[f.name]) subParts.push(f.label + ': ' + escapeHtml(row[f.name]));
            });
            const sub = subParts.join(' &middot; ');
            html += '<div class="admin-item-card" data-testid="admin-item-' + moduleKey + '-' + row[mod.id_field] + '">' +
                '<div class="admin-item-main">' +
                    '<p class="admin-item-title">' + title + '</p>' +
                    (sub ? '<p class="admin-item-sub">' + sub + '</p>' : '') +
                '</div>' +
                '<div class="admin-item-actions">' +
                    '<button type="button" class="edit-btn" data-id="' + row[mod.id_field] + '" data-testid="admin-edit-' + moduleKey + '-' + row[mod.id_field] + '"><i class="fa-solid fa-pen"></i></button>' +
                    '<button type="button" class="delete-btn" data-id="' + row[mod.id_field] + '" data-testid="admin-delete-' + moduleKey + '-' + row[mod.id_field] + '"><i class="fa-solid fa-trash"></i></button>' +
                '</div>' +
            '</div>';
        });
        $container.html(html);

        $container.find('.edit-btn').on('click', function() {
            const id = $(this).data('id');
            if (moduleKey === 'surveyors') {
                window.location.href = 'add_surveyor.php?id=' + id;
                return;
            }
            const row = rows.find(r => String(r[mod.id_field]) === String(id));
            openForm(moduleKey, row);
        });
        $container.find('.delete-btn').on('click', function() {
            const id = $(this).data('id');
            confirmDelete(moduleKey, id);
        });
    }

    function openForm(moduleKey, row) {
        const mod = ADMIN_MODULES[moduleKey];
        currentModule = moduleKey;
        currentEditId = row ? row[mod.id_field] : null;

        $('#adminFormModalTitle').text((row ? 'Edit ' : 'Add ') + mod.singular);
        let fieldsHtml = '';
        mod.fields.forEach(function(f) {
            const val = row && row[f.name] != null ? row[f.name] : '';
            fieldsHtml += '<div class="admin-field-group">';
            fieldsHtml += '<label>' + escapeHtml(f.label) + (f.required ? ' *' : '') + '</label>';
            if (f.type === 'select') {
                fieldsHtml += '<select name="' + f.name + '" ' + (f.required ? 'required' : '') + ' data-testid="admin-field-' + f.name + '">';
                (f.options || []).forEach(function(opt) {
                    fieldsHtml += '<option value="' + escapeHtml(opt) + '" ' + (val === opt ? 'selected' : '') + '>' + escapeHtml(opt) + '</option>';
                });
                fieldsHtml += '</select>';
            } else if (f.type === 'password') {
                fieldsHtml += '<input type="password" name="' + f.name + '" autocomplete="new-password" ' + (f.required && !row ? 'required' : '') + ' data-testid="admin-field-' + f.name + '">';
                if (f.hint) fieldsHtml += '<div class="admin-field-hint">' + escapeHtml(f.hint) + '</div>';
            } else {
                fieldsHtml += '<input type="text" name="' + f.name + '" value="' + escapeHtml(val) + '" ' + (f.required ? 'required' : '') + ' data-testid="admin-field-' + f.name + '">';
                if (f.hint) fieldsHtml += '<div class="admin-field-hint">' + escapeHtml(f.hint) + '</div>';
            }
            fieldsHtml += '</div>';
        });
        $('#adminFormFields').html(fieldsHtml);
        adminFormModal.show();
    }

    function confirmDelete(moduleKey, id) {
        const mod = ADMIN_MODULES[moduleKey];
        Swal.fire({
            icon: 'warning',
            title: 'Delete ' + mod.singular + '?',
            text: 'This action cannot be undone.',
            showCancelButton: true,
            confirmButtonText: 'Delete',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b'
        }).then(function(result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: 'ajax/admin_master.php',
                method: 'POST',
                data: { module: moduleKey, action: 'delete', id: id },
                dataType: 'json'
            }).done(function(res) {
                if (res && res.success) {
                    Swal.fire({ icon: 'success', title: 'Deleted', text: res.message, confirmButtonColor: '#3295b3', timer: 1400, showConfirmButton: false });
                    loadModule(moduleKey, $('[data-module-panel="' + moduleKey + '"] .admin-search-input').val());
                } else {
                    Swal.fire({ icon: 'error', title: 'Cannot Delete', text: (res && res.message) ? res.message : 'Please try again.', confirmButtonColor: '#3295b3' });
                }
            }).fail(function() {
                Swal.fire({ icon: 'error', title: 'Network Error', text: 'Please try again.', confirmButtonColor: '#3295b3' });
            });
        });
    }

    // Tab switching
    $('.admin-tab-btn').on('click', function() {
        const key = $(this).data('module');
        $('.admin-tab-btn').removeClass('active');
        $(this).addClass('active');
        $('.admin-module-panel').removeClass('active');
        $('[data-module-panel="' + key + '"]').addClass('active');
        currentModule = key;
        // phones / tablets: the tiles are above the list, so bring the chosen list into view
        if (key && window.matchMedia('(max-width: 991.98px)').matches && document.readyState === 'complete') {
            const panel = document.querySelector('[data-module-panel="' + key + '"]');
            if (panel) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        if (!loadedModules[key]) {
            loadedModules[key] = true;
            loadModule(key, '');
        }
    });

    // Search (debounced)
    let searchTimer = null;
    $('.admin-search-input').on('input', function() {
        const $panel = $(this).closest('[data-module-panel]');
        const key = $panel.data('module-panel');
        const term = $(this).val();
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() { loadModule(key, term); }, 300);
    });

    // Add button (survey tabs don't use this modal — the Assign link on the
    // Assigned Vessels tab navigates straight to assign_vessel.php instead)
    $('.admin-add-btn').on('click', function() {
        const key = $(this).closest('[data-module-panel]').data('module-panel');
        if (SURVEY_MODULES[key]) return;
        if (key === 'surveyors') {
            window.location.href = 'add_surveyor.php';
            return;
        }
        openForm(key, null);
    });

    // Submit add/edit form
    $('#adminForm').on('submit', function(e) {
        e.preventDefault();
        const mod = ADMIN_MODULES[currentModule];
        const action = currentEditId ? 'edit' : 'add';
        const formData = $(this).serializeArray();
        const postData = { module: currentModule, action: action };
        if (currentEditId) postData.id = currentEditId;
        formData.forEach(function(f) { postData[f.name] = f.value; });

        const $btn = $('#adminFormSubmitBtn');
        $btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: 'ajax/admin_master.php',
            method: 'POST',
            data: postData,
            dataType: 'json'
        }).done(function(res) {
            if (res && res.success) {
                adminFormModal.hide();
                Swal.fire({ icon: 'success', title: (action === 'add' ? mod.singular + ' Added' : mod.singular + ' Updated'), text: res.message, confirmButtonColor: '#3295b3', timer: 1400, showConfirmButton: false });
                loadModule(currentModule, $('[data-module-panel="' + currentModule + '"] .admin-search-input').val());
            } else {
                Swal.fire({ icon: 'error', title: 'Could Not Save', text: (res && res.message) ? res.message : 'Please check the form and try again.', confirmButtonColor: '#3295b3' });
            }
        }).fail(function() {
            Swal.fire({ icon: 'error', title: 'Network Error', text: 'Please try again.', confirmButtonColor: '#3295b3' });
        }).always(function() {
            $btn.prop('disabled', false).text('Save');
        });
    });

    // 🌟 FIX: URL లో ?tab=clients వంటి పారామీటర్ ఉంటే ఆ మాడ్యూల్ ట్యాబ్‌ను నేరుగా తెరవడం
    //    (Admin FAB మెనూలో "Add Client" లింక్ ఇప్పుడు ఇక్కడికి వస్తుంది).
    //    &add=1 కూడా ఉంటే ఆ మాడ్యూల్ యొక్క Add ఫారమ్‌ను కూడా వెంటనే తెరుస్తుంది.
    const urlParams = new URLSearchParams(window.location.search);
    const requestedTab = urlParams.get('tab');
    if (requestedTab && (ADMIN_MODULES[requestedTab] || SURVEY_MODULES[requestedTab])) {
        $('.admin-tab-btn[data-module="' + requestedTab + '"]').trigger('click');
        if (urlParams.get('add') === '1' && ADMIN_MODULES[requestedTab]) {
            openForm(requestedTab, null);
        }
    }

    // Initial load for the default (first) module
    loadedModules[currentModule] = true;
    loadModule(currentModule, '');
});
</script>

<?php include 'includes/footer.php'; ?>
