<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/config/config.php';
$action = $argv[1] ?? '';
$email = trim($argv[2] ?? '');
try {
    if ($action === 'admin' && $email !== '') {
        $password = rtrim(fgets(STDIN), "\r\n");
        ygsnCreateAccount('Admin',false,$argv[3] ?? 'Administrator',$email,'',$password);
    } elseif ($action === 'verify' && $email !== '') {
        ygsnDemoAccess(function (&$state) use ($email) {
            $row = ygsnEmailAccount($state['market_accounts'] ?? [],$email);
            if (!$row || ($row['role'] ?? 'Surveyor') !== 'Surveyor') throw new InvalidArgumentException('Surveyor account not found.');
            $state['market_accounts'][$row['id']]['verified'] = true;
        });
    } else { throw new InvalidArgumentException('Usage: php manage-account.php admin EMAIL [NAME] (password from stdin), or verify EMAIL'); }
    echo "Account updated.\n";
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
