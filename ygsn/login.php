<?php
require __DIR__.'/config/config.php';
$register = $register ?? false;
$jobId = filter_input(INPUT_GET, 'job', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$jobQuery = $jobId ? '?job='.$jobId : '';
function landingAfterLogin(string $role, string $jobQuery): string {
    return ygsnHome($role).($role === 'Surveyor' && $jobQuery ? '#assignment-'.(int)substr($jobQuery,5) : '');
}
$user = ygsnCurrentUser();
if ($user) { header('Location: '.landingAfterLogin($user['role'], $jobQuery),true,303); exit; }
csrf_require();
$error = '';
$callingCodes = $register ? array_column(
    json_decode(file_get_contents(__DIR__.'/includes/calling_codes.json'), true, 512, JSON_THROW_ON_ERROR),
    null, 'iso'
) : [];
$country = '';
$phoneInput = '';
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $email = ygsnInput($_POST,'email');
        $password = $_POST['password'] ?? '';
        if (!is_string($password)) throw new InvalidArgumentException('Enter a password.');
        if ($register) {
            $name = ygsnInput($_POST,'name');
            $country = ygsnInput($_POST,'phone_country');
            $phoneInput = ygsnInput($_POST,'phone');
            $phone = preg_replace('/[\s().-]+/u', '', $phoneInput);
            if ($country !== '' && !isset($callingCodes[$country])) {
                throw new InvalidArgumentException('Choose a country code from the list.');
            }
            $prefix = $callingCodes[$country]['code'] ?? '';
            if (str_starts_with($phone, '+')) {
                if ($prefix !== '' && !str_starts_with($phone, $prefix)) {
                    throw new InvalidArgumentException('The number starts with a different country code. Check the country selection.');
                }
            } elseif ($prefix === '') {
                throw new InvalidArgumentException('Select a country code or enter the full number starting with +.');
            } else {
                $phone = $prefix.$phone;
            }
            $account = ygsnCreateAccount('Surveyor',false,$name,$email,$phone,$password);
        } else {
            $account = ygsnEmailAccount(ygsnDemoRead()['market_accounts'] ?? [], $email);
            if (!$account || !password_verify($password,$account['password_hash'])) throw new InvalidArgumentException('Incorrect email or password.');
        }
        ygsnSignIn($account);
        header('Location: '.landingAfterLogin($account['role'] ?? 'Surveyor', $jobQuery),true,303); exit;
    } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
}
$page_title = $register ? 'Create surveyor account' : 'Sign in';
include __DIR__.'/includes/header.php';
?>
<main class="account-panel">
    <header class="account-heading">
        <h1><?= $page_title ?></h1>
        <p><?= $register ? 'Register to view opportunities and submit quotations.' : 'Access your YGSN bidding workspace.' ?></p>
    </header>
    <div class="account-content">
        <?php if ($error): ?><p class="account-error" role="alert"><?= sanitize($error) ?></p><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <?php if ($register): ?>
            <label>Full name<input name="name" required autocomplete="name" value="<?= sanitize($name) ?>"></label>
            <div class="account-phone">
                <label>Country code<select name="phone_country" autocomplete="section-phone country">
                    <option value="">Select code</option>
                    <?php foreach ($callingCodes as $iso => $entry): ?>
                    <option value="<?= sanitize($iso) ?>" <?= $country === $iso ? 'selected' : '' ?>><?= sanitize($entry['name'].' ('.$entry['code'].')') ?></option>
                    <?php endforeach; ?>
                </select></label>
                <label>Phone number<input name="phone" type="tel" required autocomplete="tel-national" value="<?= sanitize($phoneInput) ?>"></label>
            </div>
            <?php endif; ?>
            <label>Email address<input type="email" name="email" required autocomplete="username" value="<?= sanitize($email) ?>"></label>
            <label>Password<input type="password" name="password" required autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" <?= $register ? 'minlength="5" maxlength="72" aria-describedby="password-help"' : '' ?>></label>
            <?php if ($register): ?><small id="password-help">Use at least 5 characters.</small><?php endif; ?>
            <button type="submit"><?= $page_title ?></button>
        </form>
        <p class="account-switch"><?= $register ? 'Already registered?' : 'New to YGSN?' ?>
            <a href="<?= ($register ? 'login.php' : 'surveyor_network_signup.php').$jobQuery ?>"><?= $register ? 'Sign in' : 'Register as a surveyor' ?></a>
        </p>
    </div>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
