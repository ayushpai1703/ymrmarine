<?php
/** Per-account administrative access. Existing Admin accounts keep full access until edited. */

function ysmsAdminAccessOptions(): array {
    return [
        'assign_vessel' => ['label' => 'Assign vessels', 'help' => 'Create and edit vessel assignments, including completed vessel entries.'],
        'add_surveyor' => ['label' => 'Manage surveyors', 'help' => 'Add or edit surveyor accounts and records.'],
        'add_client' => ['label' => 'Manage clients', 'help' => 'Add client logins and manage client records.'],
        'admin_controls' => ['label' => 'Admin Controls', 'help' => 'Open master data, templates, sales team and daily email settings.'],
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

function ysmsAdminAccessGuardPage(): void {
    if (($_SESSION['role'] ?? '') !== 'Admin') return;
    $root = realpath(dirname(__DIR__));
    $file = realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if (!$root || !$file || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) return;
    $path = str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen($root) + 1));
    $routes = [
        'assign_vessel.php' => 'assign_vessel',
        'add_surveyor.php' => 'add_surveyor',
        'add_client.php' => 'add_client',
        'admin_controls.php' => 'admin_controls',
        'admin_surveyor_cards.php' => 'admin_controls',
        'admin_invoice_templates.php' => 'admin_controls',
        'admin_report_templates.php' => 'admin_controls',
        'admin_daily_emails.php' => 'admin_controls',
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
