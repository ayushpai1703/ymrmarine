<?php
function ygsnAccountProfile(array $account): array {
    $id = $account['id'];
    // Imported external accounts already own bids under this stable key.
    $key = $account['bidder_key'] ?? ('demo:' . $id);
    return [
        'id' => $id, 'role' => $account['role'] ?? 'Surveyor',
        'name' => $account['name'], 'email' => $account['email'], 'phone' => $account['phone'],
        'verified' => ($account['verified'] ?? false) === true, 'key' => $key,
    ];
}

function ygsnEmailAccount(array $accounts, string $email): ?array {
    $email = strtolower(trim($email));
    foreach ($accounts as $account) {
        if (strtolower($account['email']) === $email) {
            return $account;
        }
    }
    return null;
}

function ygsnCreateAccount(string $role, bool $verified, string $name, string $email, string $phone, string $password): array {
    $name = trim($name);
    $email = strtolower(trim($email));
    $phone = trim($phone);
    if ($name === '' || strlen($name) > 150) {
        throw new InvalidArgumentException('Enter a name of up to 150 characters.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }
    if ($role === 'Surveyor' && !preg_match('/^\+[1-9][0-9]{7,14}$/D', $phone)) {
        throw new InvalidArgumentException('Include the country code in your phone number, for example +919876543210.');
    }
    if ($role === 'Surveyor' && mb_strlen($password, 'UTF-8') < 5) {
        throw new InvalidArgumentException('Use at least 5 characters for your password.');
    }
    if (($role !== 'Surveyor' && strlen($password) < 12) || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new InvalidArgumentException($role === 'Surveyor'
            ? 'Use a password within the 72-byte limit and without null characters.'
            : 'Use a password of 12 to 72 bytes.');
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $created = null;
    ygsnDemoAccess(function (&$state) use ($role, $verified, $name, $email, $phone, $hash, &$created) {
        $accounts = $state['market_accounts'] ?? [];
        if (ygsnEmailAccount($accounts, $email)) {
            throw new InvalidArgumentException('An account already uses this email address.');
        }
        if ($phone !== '' && in_array($phone, array_column($accounts, 'phone'), true)) {
            throw new InvalidArgumentException('An account already uses this phone number.');
        }
        $id = $state['next_network_account_id'] ?? 1;
        while (isset($accounts[$id])) {
            ++$id;
        }
        $created = [
            'id' => $id, 'role' => $role, 'name' => $name, 'email' => $email, 'phone' => $phone,
            'verified' => $verified, 'bidder_key' => 'ygsn:' . $id, 'password_hash' => $hash, 'created_at' => gmdate('c'),
        ];
        $state['market_accounts'][$id] = $created;
        $state['next_network_account_id'] = $id + 1;
    });
    return $created;
}
