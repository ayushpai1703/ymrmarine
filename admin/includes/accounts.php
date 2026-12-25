<?php

require_once __DIR__ . '/workflow.php';

function cms_identity(array $request): array
{
    $name = cms_input('full_name', $request);
    $username = strtolower(cms_input('username', $request));
    $email = strtolower(cms_input('email', $request));
    if ($name === '' || mb_strlen($name) > 100) throw new DomainException('Enter a full name of up to 100 characters.');
    if ($username !== '' && !preg_match('/\A[a-z0-9][a-z0-9_.-]{2,49}\z/', $username)) {
        throw new DomainException('Enter a username of 3–50 letters, numbers, periods, underscores or hyphens.');
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid email address.');
    return [$name, $username, $email];
}

function cms_password_hash(#[SensitiveParameter] array $request): string
{
    $password = $request['password'] ?? null;
    $confirmation = $request['confirmation'] ?? null;
    if (!is_string($password) || !is_string($confirmation) || !hash_equals($password, $confirmation)) {
        throw new DomainException('The passwords must match.');
    }
    if (mb_strlen($password, 'UTF-8') < ADM_PASSWORD_MIN_LENGTH || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new DomainException('Use at least ' . ADM_PASSWORD_MIN_LENGTH . ' characters and at most 72 UTF-8 bytes.');
    }
    $problem = admin_password_problem($password, (string)($request['username'] ?? ''));
    if ($problem !== '') throw new DomainException($problem);
    return password_hash($password, PASSWORD_DEFAULT);
}

function cms_setup_token(PDO $db, int $id): string
{
    $token = bin2hex(random_bytes(32));
    $db->prepare('UPDATE cms_users
        SET reset_hash = ?, reset_expires_at = CURRENT_TIMESTAMP + INTERVAL 30 MINUTE, auth_version = auth_version + 1, password_hash = ?
        WHERE id = ?')->execute([hash('sha256', $token), password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), $id]);
    return $token;
}

function cms_account_change(array $actor, int $id, string $action, array $input): ?string
{
    if (!adm_can($actor, 'users')) throw new DomainException('User management requires Super Admin access.');
    return cms_transaction(function (PDO $db) use ($actor, $id, $action, $input): ?string {
        $super = $db->query("SELECT id FROM cms_users WHERE role = 'super_admin' AND is_active = 1 ORDER BY id FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
        $actorId = (int) $actor['id'];
        if (!in_array($actorId, array_map('intval', $super), true)) throw new DomainException('Your role changed. Sign in again.');
        if ($action === 'create') {
            [$name, $username, $email] = cms_identity($input);
            $role = cms_input('role', $input);
            if ($username === '' || !isset(ADM_ROLES[$role])) throw new DomainException('Choose a username and role.');
            $db->prepare('INSERT INTO cms_users (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)')
                ->execute([$name, $username, $email, password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), $role]);
            $id = (int) $db->lastInsertId();
            $token = cms_setup_token($db, $id);
            adm_log($db, $actorId, 'user_created', 'user', $id);
            return $token;
        }
        $select = $db->prepare('SELECT id, role, is_active FROM cms_users WHERE id = ? FOR UPDATE');
        $select->execute([$id]);
        $target = $select->fetch();
        if (!$target) throw new DomainException('Account unavailable.');
        $removesSuper = $target['role'] === 'super_admin' && $target['is_active'] && count($super) <= 1;
        if ($action === 'edit') {
            [$name, $username, $email] = cms_identity($input);
            $role = cms_input('role', $input);
            if ($username === '' || !isset(ADM_ROLES[$role])) throw new DomainException('Choose a username and role.');
            $roleChanged = $role !== $target['role'];
            if ($roleChanged && ($id === $actorId || $removesSuper)) throw new DomainException('Your own role and the last active Super Admin role are protected.');
            $db->prepare('UPDATE cms_users SET full_name = ?, username = ?, email = ?, role = ?, auth_version = auth_version + ?,
                reset_hash = IF(? = 1, NULL, reset_hash), reset_expires_at = IF(? = 1, NULL, reset_expires_at) WHERE id = ?')
                ->execute([$name, $username, $email, $role, (int) $roleChanged, (int) $roleChanged, (int) $roleChanged, $id]);
            adm_log($db, $actorId, 'user_updated', 'user', $id);
            if ($roleChanged) adm_log($db, $actorId, 'role_changed', 'user', $id);
            return null;
        }
        if ($id === $actorId) throw new DomainException('Use My Profile to manage your own account.');
        if ($action === 'reset') {
            if (!$target['is_active']) throw new DomainException('Activate this account before issuing a password reset.');
            $token = cms_setup_token($db, $id);
            adm_log($db, $actorId, 'password_reset_issued', 'user', $id);
            return $token;
        }
        if (!in_array($action, ['activate','deactivate'], true)) throw new DomainException('Unknown account action.');
        $active = $action === 'activate';
        if (!$active && $removesSuper) throw new DomainException('An active Super Admin must remain.');
        if ((bool) $target['is_active'] === $active) return null;
        $db->prepare('UPDATE cms_users SET is_active = ?, auth_version = auth_version + 1, reset_hash = NULL, reset_expires_at = NULL WHERE id = ?')
            ->execute([(int) $active, $id]);
        adm_log($db, $actorId, $active ? 'user_activated' : 'user_deactivated', 'user', $id);
        return null;
    });
}

function cms_activity_label(string $action): string
{
    return ['login'=>'Signed in','logout'=>'Signed out','bootstrap'=>'Created the first Super Admin',
        'login_failed'=>'Sign-in failed','login_throttled'=>'Sign-in throttled'][$action] ?? ucfirst(str_replace('_',' ', $action));
}

function cms_activity_link(?string $type, ?int $id): ?string
{
    if (!$id) return null;
    return match ($type) {
        'article' => 'article-edit.php?id=' . $id,
        'media' => 'media.php?id=' . $id,
        'user' => 'users.php?id=' . $id,
        default => null,
    };
}
