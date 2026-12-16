<?php
/** Per-account administrative access. Existing Admin accounts keep full access until edited. */

function ysmsAdminAccessOptions(): array {
    return [
        'pending_vessels' => ['group' => 'Navigation', 'label' => 'Pending Vessels', 'help' => 'View vessels with status Pending Vessel and open their details.'],
        'completed_vessels' => ['group' => 'Navigation', 'label' => 'Completed', 'help' => 'View vessels with status Completed and open their details.'],
        'missed_vessels' => ['group' => 'Navigation', 'label' => 'Missed Vessels', 'help' => 'View vessels with status Missed and open their details.'],
        'cancelled_vessels' => ['group' => 'Navigation', 'label' => 'Cancelled', 'help' => 'View vessels with status Cancelled and open their details.'],
        'pending_reports' => ['group' => 'Navigation', 'label' => 'Pending Reports', 'help' => 'Open pending report lists and report details.'],
        'invoices' => ['group' => 'Navigation', 'label' => 'Invoices', 'help' => 'Open invoice pages, PDFs, exports and invoice actions.'],
        'recovery' => ['group' => 'Navigation', 'label' => 'Recovery', 'help' => 'Open recovery lists, details and exports.'],
        'monthly_data' => ['group' => 'Navigation', 'label' => 'Monthly Data', 'help' => 'Open monthly data and exports.'],
        'surveyor_network' => ['group' => 'Navigation', 'label' => 'Surveyor Network', 'help' => 'Open the internal network and bidding pages.'],
        'assign_vessel' => ['group' => 'Navigation', 'label' => 'Assign Vessels', 'help' => 'Create and edit vessel assignments, including completed entries.'],
        'add_surveyor' => ['group' => 'Navigation', 'label' => 'Manage Surveyors', 'help' => 'Add or edit surveyor accounts and records.'],
        'add_client' => ['group' => 'Navigation', 'label' => 'Manage Clients', 'help' => 'Add client logins and manage client records.'],
        'admin_controls' => ['group' => 'Navigation', 'label' => 'Admin Controls', 'help' => 'Open master data, templates, sales and daily email settings.'],
        // Dashboard visibility, independent of access to the underlying page.
        'dash_search' => ['group' => 'Dashboard', 'label' => 'Vessel search', 'help' => 'Search box at the top of the dashboard.'],
        'dash_overview' => ['group' => 'Dashboard', 'label' => 'Overview cards', 'help' => 'Pending Vessels, Pending Reports and Completed cards.'],
        'dash_highlights' => ['group' => 'Dashboard', 'label' => 'Appointments highlights', 'help' => 'Today, this month and completed survey cards.'],
        'dash_trends' => ['group' => 'Dashboard', 'label' => 'Monthly trends', 'help' => 'Month to month comparison cards.'],
        'dash_charts' => ['group' => 'Dashboard', 'label' => 'Monthly charts', 'help' => 'Surveys, appointments and recovery charts.'],
        'dash_attention' => ['group' => 'Dashboard', 'label' => 'Need Attention', 'help' => 'Upcoming vessel dates requiring attention.'],
        'dash_report_ops' => ['group' => 'Dashboard', 'label' => 'Report operations', 'help' => 'Report aging and turnaround.'],
        'dash_overdue' => ['group' => 'Dashboard', 'label' => 'Overdue alerts', 'help' => 'Overdue vessel and report lists.'],
        'dash_country_client' => ['group' => 'Dashboard', 'label' => 'Country and client insights', 'help' => 'Ships and recovery by country and client.'],
        'dash_surveyor_performance' => ['group' => 'Dashboard', 'label' => 'Surveyor performance', 'help' => 'Full surveyor performance report.'],
        'dash_client_month' => ['group' => 'Dashboard', 'label' => 'Client ships by month', 'help' => 'Client-wise monthly ships table and export.'],
    ];
}

function ysmsEnsureAdminAccessTable(PDO $db): void {
    $db->exec('CREATE TABLE IF NOT EXISTS admin_access_permissions (
        user_id INT NOT NULL,
        permission_key VARCHAR(40) NOT NULL,
        is_allowed TINYINT(1) NOT NULL DEFAULT 1,
        updated_by INT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, permission_key),
        KEY idx_admin_access_updated_by (updated_by),
        CONSTRAINT fk_admin_access_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

function ysmsAdminAccessForUser(PDO $db, int $userId): array {
    $access = array_fill_keys(array_keys(ysmsAdminAccessOptions()), true);
    try {
        $stmt = $db->prepare('SELECT permission_key, is_allowed FROM admin_access_permissions WHERE user_id = ?');
        $stmt->execute([$userId]);
    } catch (PDOException $e) {
        // The first deployment may not have run the migration yet.
        if (($e->errorInfo[1] ?? null) !== 1146) throw $e;
        ysmsEnsureAdminAccessTable($db);
        $stmt = $db->prepare('SELECT permission_key, is_allowed FROM admin_access_permissions WHERE user_id = ?');
        $stmt->execute([$userId]);
    }
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (array_key_exists($row['permission_key'], $access)) {
            $access[$row['permission_key']] = (bool)$row['is_allowed'];
        }
    }
    return $access;
}

function ysmsAdminCan(string $permission): bool {
    if (($_SESSION['role'] ?? '') !== 'Admin' || !array_key_exists($permission, ysmsAdminAccessOptions())) return false;
    static $loadedFor = null, $access = [];
    $userId = (int)($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) return false;
    if ($loadedFor !== $userId) {
        $loadedFor = $userId;
        try {
            $access = ysmsAdminAccessForUser(getDB(), $userId);
        } catch (Throwable $e) {
            error_log('admin access lookup: ' . $e->getMessage());
            $access = array_fill_keys(array_keys(ysmsAdminAccessOptions()), false);
        }
    }
    return $access[$permission] ?? false;
}

const YSMS_STATUS_ACCESS = [
    'Pending Vessel' => 'pending_vessels',
    'Pending Report' => 'pending_reports',
    'Completed' => 'completed_vessels',
    'Missed' => 'missed_vessels',
    'Cancelled' => 'cancelled_vessels',
];

function ysmsCanViewStatus(string $status): bool {
    return ($_SESSION['role'] ?? '') !== 'Admin' || !isset(YSMS_STATUS_ACCESS[$status])
        || ysmsAdminCan(YSMS_STATUS_ACCESS[$status]);
}

function ysmsAdminAccessGuardPage(): void {
    if (($_SESSION['role'] ?? '') !== 'Admin') return;
    $root = realpath(dirname(__DIR__));
    $file = realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if (!$root || !$file || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) return;
    $path = str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen($root) + 1));
    $routes = [
        'vessels.php' => 'pending_vessels',
        'export_vessels.php' => 'pending_vessels',
        'completed.php' => 'completed_vessels',
        'completed_detail.php' => 'completed_vessels',
        'export_completed.php' => 'completed_vessels',
        'missed.php' => 'missed_vessels',
        'ajax/missed_vessels.php' => 'missed_vessels',
        'cancelled.php' => 'cancelled_vessels',
        'export_cancelled.php' => 'cancelled_vessels',
        'ajax/cancelled_list.php' => 'cancelled_vessels',
        'assign_vessel.php' => 'assign_vessel',
        'add_surveyor.php' => 'add_surveyor',
        'add_client.php' => 'add_client',
        'admin_controls.php' => 'admin_controls',
        'admin_surveyor_cards.php' => 'admin_controls',
        'admin_invoice_templates.php' => 'admin_controls',
        'admin_report_templates.php' => 'admin_controls',
        'admin_daily_emails.php' => 'admin_controls',
        'reports.php' => 'pending_reports',
        'report_detail.php' => 'pending_reports',
        'export_reports.php' => 'pending_reports',
        'ajax/upload-report.php' => 'pending_reports',
        'invoices.php' => 'invoices',
        'invoices_airtable.php' => 'invoices',
        'invoice_table.php' => 'invoices',
        'invoice_pdf.php' => 'invoices',
        'invoice_manual_pdf.php' => 'invoices',
        'invoice_generator.php' => 'invoices',
        'generate_invoice.php' => 'invoices',
        'export_invoices.php' => 'invoices',
        'export_invoice_ledger.php' => 'invoices',
        'ajax/invoices.php' => 'invoices',
        'ajax/invoice_ledger.php' => 'invoices',
        'recovery.php' => 'recovery',
        'export_recovery.php' => 'recovery',
        'ajax/recovery_details.php' => 'recovery',
        'monthly_data.php' => 'monthly_data',
        'monthly_data_export.php' => 'monthly_data',
        'surveyor_network.php' => 'surveyor_network',
        'surveyor_network_bids.php' => 'surveyor_network',
        'surveyor_network_scores.php' => 'surveyor_network',
        'export_client_month_ships.php' => 'dash_client_month',
        'admin_sales.php' => 'admin_controls',
        'manage_templates.php' => 'admin_controls',
        'possible_duplicates.php' => 'admin_controls',
        'login_activity.php' => 'admin_controls',
        'login_activity_print.php' => 'admin_controls',
        'bulk_assign_vessels.php' => 'assign_vessel',
        'bulk_assignment_history.php' => 'assign_vessel',
        'completed_import.php' => 'assign_vessel',
        'bulk_historical_import.php' => 'admin_controls',
        'ajax/bulk_assign_template.php' => 'assign_vessel',
        'ajax/bulk_assign_preview.php' => 'assign_vessel',
        'ajax/bulk_assign_error_excel.php' => 'assign_vessel',
        'ajax/bulk_assign_confirm.php' => 'assign_vessel',
        'ajax/bulk_assign_batch_summary.php' => 'assign_vessel',
        'ajax/login_activity_list.php' => 'admin_controls',
        'ajax/login_activity_summary.php' => 'admin_controls',
        'ajax/login_activity_user_history.php' => 'admin_controls',
        'ajax/login_activity_export.php' => 'admin_controls',
        'ajax/admin_surveys.php' => 'admin_controls',
        'ajax/report_templates.php' => 'admin_controls',
        'ajax/sales.php' => 'admin_controls',
    ];
    $permission = $routes[$path] ?? null;
    if ($path === 'ajax/admin_surveys.php') {
        $lists = ['assigned_vessels' => 'pending_vessels', 'pending_reports' => 'pending_reports', 'completed_surveys' => 'completed_vessels'];
        $list = $lists[trim((string)($_REQUEST['type'] ?? ''))] ?? null;
        if ($list && !ysmsAdminCan($list)) $permission = $list;
    } elseif ($path === 'ajax/search_handler.php') {
        $permission = ['vessel' => 'pending_vessels', 'report' => 'pending_reports', 'completed' => 'completed_vessels'][(string)($_GET['type'] ?? 'vessel')] ?? null;
    } elseif ($path === 'vessel_detail.php') {
        // The same detail page serves several vessel lists.
        $stmt = getDB()->prepare('SELECT status FROM surveys WHERE id = ?');
        $stmt->execute([(int)($_GET['id'] ?? 0)]);
        $permission = YSMS_STATUS_ACCESS[$stmt->fetchColumn()] ?? null;
    }
    if ($permission === null || ysmsAdminCan($permission)) return;
    http_response_code(403);
    header('Cache-Control: no-store');
    if (str_starts_with($path, 'ajax/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Access denied by your Admin permissions.']);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Access denied</title><body style="font:16px system-ui;padding:2rem"><h1>Access denied</h1><p>Your Super Admin has not enabled this access for your account.</p><a href="index.php">Back to dashboard</a></body></html>';
    }
    exit;
}
