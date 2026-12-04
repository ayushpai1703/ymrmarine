<?php
require __DIR__.'/bootstrap.php';
$register = $register ?? false;
$jobId = filter_input(INPUT_GET, 'job', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$jobQuery = $jobId ? '?job='.$jobId : '';
function landingAfterLogin(string $role, string $jobQuery): string {
    return '../ygsn.html'.($jobQuery ? '#assignment-'.(int)substr($jobQuery,5) : '');
}
$user = ygsnCurrentUser();
if ($user) { header('Location: '.landingAfterLogin($user['role'], $jobQuery),true,303); exit; }
csrf_require();
$error = '';
$callingCodes = $register ? array_column(
    json_decode(file_get_contents(NETWORK_CORE.'/includes/calling_codes.json'), true, 512, JSON_THROW_ON_ERROR),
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
$page_title = $register ? 'Create surveyor account' : 'Sign in';
memberHeader($page_title);
?>

<main class="ygsn-auth">

    <div class="auth-shell">

        <!-- LEFT PANEL -->

        <div class="auth-left">

            <!-- BRANDING -->

            <div class="auth-top">

                <a href="../ygsn.html" class="auth-brand">

                    <img src="../LOGO.webp"
                         alt="YMR Marine">

                    <div>
                        <strong>YG<span>SN</span></strong>
                        <small>BY YMR MARINE</small>
                    </div>

                </a>

                <a href="../ygsn.html" class="auth-back">
                    ← Back to YGSN
                </a>

            </div>


            <!-- FORM AREA -->

            <div class="auth-form-wrapper">

                <div class="auth-eyebrow">
                    YMR GLOBAL SURVEYOR NETWORK
                </div>

                <h1>
                    <?= $register ? 'Join the network.' : 'Welcome aboard.' ?>
                </h1>

                <p class="auth-description">
                    <?= $register
                        ? 'Expand your professional reach and discover marine survey opportunities worldwide.'
                        : 'Sign in to your surveyor workspace and discover your next opportunity.' ?>
                </p>


                <!-- ERROR MESSAGE -->

                <?php if ($error): ?>

                    <p class="auth-error" role="alert">
                        <?= sanitize($error) ?>
                    </p>

                <?php endif; ?>


                <!-- AUTHENTICATION FORM -->

                <form method="post" class="auth-form">

                    <?= csrf_field() ?>


                    <!-- REGISTRATION FIELDS -->

                    <?php if ($register): ?>

                        <div class="auth-field">

                            <label for="authName">Full name</label>

                            <input
                                id="authName"
                                name="name"
                                placeholder="Enter your full name"
                                required
                                autocomplete="name"
                                value="<?= sanitize($name) ?>">

                        </div>


                        <div class="auth-phone">

                            <div class="auth-field">

                                <label for="authCountry">
                                    Country code
                                </label>

                                <select
                                    id="authCountry"
                                    name="phone_country"
                                    autocomplete="section-phone country">

                                    <option value="">
                                        Select code
                                    </option>

                                    <?php foreach ($callingCodes as $iso => $entry): ?>

                                        <option
                                            value="<?= sanitize($iso) ?>"
                                            <?= $country === $iso ? 'selected' : '' ?>>

                                            <?= sanitize($entry['name'].' ('.$entry['code'].')') ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <div class="auth-field">

                                <label for="authPhone">
                                    Phone number
                                </label>

                                <input
                                    id="authPhone"
                                    name="phone"
                                    type="tel"
                                    placeholder="Phone number"
                                    required
                                    autocomplete="tel-national"
                                    value="<?= sanitize($phoneInput) ?>">

                            </div>

                        </div>

                    <?php endif; ?>


                    <!-- EMAIL ADDRESS -->

                    <div class="auth-field">

                        <label for="authEmail">
                            Email address
                        </label>

                        <div class="auth-input">

                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 aria-hidden="true">

                                <rect x="3" y="5"
                                      width="18" height="14"
                                      rx="2"/>

                                <path d="m3 7 9 6 9-6"/>

                            </svg>

                            <input
                                id="authEmail"
                                type="email"
                                name="email"
                                placeholder="Enter your email address"
                                required
                                autocomplete="username"
                                value="<?= sanitize($email) ?>">

                        </div>

                    </div>


                    <!-- PASSWORD -->

                    <div class="auth-field">

                        <label for="authPassword">
                            Password
                        </label>

                        <div class="auth-input">

                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 aria-hidden="true">

                                <rect x="5" y="10"
                                      width="14" height="11"
                                      rx="2"/>

                                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

                            </svg>

                            <input
                                id="authPassword"
                                type="password"
                                name="password"
                                placeholder="Enter your password"
                                required
                                autocomplete="<?= $register ? 'new-password' : 'current-password' ?>"
                                <?= $register ? 'minlength="5" maxlength="72" aria-describedby="password-help"' : '' ?>>

                            <button
                                type="button"
                                class="auth-password-toggle"
                                id="togglePassword"
                                aria-label="Show password"
                                aria-pressed="false">

                                <svg viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     aria-hidden="true">

                                    <path d="M2 12s3.5-7 10-7
                                             10 7 10 7-3.5 7-10 7
                                             -10-7-10-7Z"/>

                                    <circle cx="12" cy="12" r="3"/>

                                </svg>

                            </button>

                        </div>

                        <?php if ($register): ?>

                            <small id="password-help">
                                Use at least 5 characters.
                            </small>

                        <?php endif; ?>

                    </div>


                    <!-- SUBMIT BUTTON -->

                    <button type="submit" class="auth-submit">

                        <span>
                            <?= $register ? 'Create account' : 'Sign in' ?>
                        </span>

                        <span aria-hidden="true">→</span>

                    </button>

                </form>


                <!-- DIVIDER -->

                <div class="auth-divider"></div>


                <!-- ACCOUNT SWITCH -->

                <p class="auth-switch">

                    <?= $register
                        ? 'Already registered?'
                        : 'New to YGSN?' ?>

                    <a href="<?= ($register ? 'login.php' : 'signup.php').$jobQuery ?>">

                        <?= $register
                            ? 'Sign in'
                            : 'Join the network' ?>

                    </a>

                </p>

            </div>


            <!-- COPYRIGHT -->

            <div class="auth-copyright">

                &copy; <?= date('Y') ?>
                YMR Marine Solutions LLP

            </div>

        </div>


        <!-- RIGHT IMAGE PANEL -->

        <aside class="auth-visual">

            <div class="auth-visual-top">

                <span class="auth-network-badge">

                    <span></span>
                    GLOBAL SURVEYOR NETWORK

                </span>

            </div>


            <div class="auth-visual-content">

                <div class="auth-visual-label">
                    EXPERTISE WITHOUT BORDERS
                </div>

                <h2>
                    Your expertise.<br>
                    A world of opportunities.
                </h2>

                <p>
                    Connecting marine survey professionals
                    with opportunities across international ports.
                </p>

                <div class="auth-visual-tags">

                    <span>Global reach</span>
                    <span>Local expertise</span>
                    <span>Competitive bidding</span>

                </div>

            </div>

        </aside>

    </div>

</main>


<!-- PASSWORD VISIBILITY -->

<script>

    const passwordField = document.getElementById('authPassword');
    const passwordToggle = document.getElementById('togglePassword');

    passwordToggle.addEventListener('click', function () {

        const showPassword = passwordField.type === 'password';

        passwordField.type = showPassword ? 'text' : 'password';

        this.setAttribute(
            'aria-label',
            showPassword ? 'Hide password' : 'Show password'
        );

        this.setAttribute(
            'aria-pressed',
            String(showPassword)
        );

        this.classList.toggle('active', showPassword);

    });

</script>

<?php memberFooter(); ?>