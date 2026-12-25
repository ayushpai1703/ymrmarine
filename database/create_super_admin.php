<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../admin/includes/auth.php';

function bootstrap_super_admin(#[SensitiveParameter] array $input): void
{
    $fullName = trim((string) ($input['full_name'] ?? ''));
    $username = strtolower(trim((string) ($input['username'] ?? '')));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $password = $input['password'] ?? '';
    $confirmation = $input['confirmation'] ?? '';

    if ($fullName === '' || mb_strlen($fullName) > 100) {
        throw new InvalidArgumentException('Enter a full name of up to 100 characters.');
    }
    if (preg_match('/\A[a-z0-9][a-z0-9_.-]{2,49}\z/', $username) !== 1) {
        throw new InvalidArgumentException('Use 3–50 letters, numbers, periods, underscores or hyphens for the username.');
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }
    if (!is_string($password) || !is_string($confirmation) || !hash_equals($password, $confirmation)) {
        throw new InvalidArgumentException('The passwords must match.');
    }
    if (mb_strlen($password, 'UTF-8') < ADM_PASSWORD_MIN_LENGTH || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new InvalidArgumentException('Use at least ' . ADM_PASSWORD_MIN_LENGTH . ' characters and at most 72 UTF-8 bytes for the password.');
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $database = cms_db();
    $origin = $database->query('SELECT DATABASE(), @@datadir')->fetch(PDO::FETCH_NUM);
    $directory = strtolower(rtrim(str_replace('\\', '/', $origin[1]), '/'));
    if ($origin[0] !== CMS_DATABASE_NAME || $directory !== 'c:/xampp/mysql/data') {
        throw new InvalidArgumentException('The connected database must be the local XAMPP website database.');
    }
    if ((int) $database->query("SELECT GET_LOCK('ymr_marine.cms_super_admin.bootstrap', 5)")->fetchColumn() !== 1) {
        throw new InvalidArgumentException('Another administrator setup is in progress. Try again shortly.');
    }
    try {
        $database->beginTransaction();
        if ($database->query("SELECT 1 FROM cms_users WHERE role = 'super_admin' LIMIT 1")->fetchColumn()) {
            throw new InvalidArgumentException('A Super Admin already exists.');
        }
        $insert = $database->prepare(
            "INSERT INTO cms_users (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, 'super_admin')"
        );
        $insert->execute([$fullName, $username, $email, $hash]);
        adm_log($database, (int) $database->lastInsertId(), 'bootstrap');
        $database->commit();
    } finally {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        $database->query("SELECT RELEASE_LOCK('ymr_marine.cms_super_admin.bootstrap')");
    }
}

try {
    $encoded = trim((string) fgets(STDIN, 16384));
    $data = json_decode(base64_decode($encoded, true) ?: '', true);
    if (!is_array($data)) {
        throw new InvalidArgumentException('Run create_super_admin.ps1 to enter credentials securely.');
    }
    bootstrap_super_admin($data);
    echo 'Super Admin created. Sign in with the username or email you entered.' . PHP_EOL;
} catch (InvalidArgumentException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
} catch (PDOException $error) {
    $message = (string) $error->getCode() === '23000'
        ? 'The username or email is already in use.'
        : 'The Super Admin account could not be created. Check local database connectivity.';
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, 'The Super Admin account could not be created. Check local database connectivity.' . PHP_EOL);
    exit(1);
}
