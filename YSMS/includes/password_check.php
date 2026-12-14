<?php
/**
 * Password check for the login page and Profile → change password.
 *
 * The stored value decides how a password is checked, so a stored hash can never be typed in as
 * the password (it used to be compared directly with what was typed):
 *  - password_hash() hashes (bcrypt / argon): password_verify() only;
 *  - older crypt() hashes ("$1$…", "$5$…", "$6$…"): crypt() only;
 *  - anything else that looks like a hash (long hex): refused;
 *  - otherwise a legacy plain-text password: compared as text (constant time).
 * After a successful login with a plain-text or older hash, the password is saved again with
 * password_hash(), so the plain text / old hash is gone (ysmsPasswordUpgrade).
 */

/** True when $password matches the stored value $stored. */
function ysmsPasswordMatches(string $password, string $stored): bool {
    if ($stored === '' || $password === '') return false;
    if (password_get_info($stored)['algo']) return password_verify($password, $stored);
    if ($stored[0] === '$') { // crypt() formats
        $c = crypt($password, $stored);
        return is_string($c) && strlen($c) > 13 && hash_equals($stored, $c);
    }
    if (preg_match('/^[a-f0-9]{32,128}$/i', $stored)) return false; // an unsalted hex hash: not a password
    if ($stored === '*0' || $stored === '*1') return false;          // crypt()'s failure value, never a password
    return hash_equals($stored, $password); // legacy plain text
}

/** After a successful login: store a password_hash() hash if the stored value is plain text, an older hash or an outdated cost. */
function ysmsPasswordUpgrade(PDO $db, int $userId, string $password, string $stored): void {
    if ($userId <= 0) return;
    $isModern = (bool)password_get_info($stored)['algo'];
    if ($isModern && !password_needs_rehash($stored, PASSWORD_DEFAULT)) return;
    try {
        // only while the row still holds the value that was checked (no race with a password change)
        $db->prepare('UPDATE users SET password = ? WHERE id = ? AND password = ?')
           ->execute([password_hash($password, PASSWORD_DEFAULT), $userId, $stored]);
    } catch (Throwable $e) {
        error_log('password upgrade failed for user ' . $userId); // never the password or hash
    }
}
