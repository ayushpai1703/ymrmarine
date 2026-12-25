<?php
require __DIR__.'/bootstrap.php';
$id=filter_input(INPUT_GET,'job',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$user=ygsnCurrentUser();
if (!$user) { header('Location: login.php?job='.(int)$id,true,303);exit; }
if ($user['role']!=='Surveyor') {http_response_code(403);exit('Surveyor account required.');}
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_require();
    try {
        if (!$id) throw new InvalidArgumentException('Choose an assignment.');
        ygmBid($user,array_replace($_POST,['job_id'=>(string)$id]));
        $_SESSION['bid_notice']='Bid updated.';
        header('Location: job.php?job='.$id,true,303);exit;
    } catch(InvalidArgumentException $e){$error=$e->getMessage();}
}
$job=null;
foreach(ygmListings(ygsnDemoRead(),$user) as $listing){if($listing['id']===$id){$job=$listing;break;}}
if (!$job) http_response_code(404);
memberHeader('Assignment');
?>
<main class="ygsn-job">

    <div class="job-navigation">

        <a href="../ygsn.html#opportunities">
            ← All opportunities
        </a>

        <a href="history.php">
            My bid history ↗
        </a>

    </div>

    <?php if (!$job): ?>

        <div class="job-panel">

            <h1>Assignment unavailable</h1>

            <p>
                This assignment may have closed or
                its eligibility may have changed.
            </p>

        </div>

    <?php else:

        $own = $job['own'];
        $active = $own && $own['status'] === 'active';

    ?>

    <!-- ASSIGNMENT HEADER -->

    <header class="job-hero">

        <div class="job-hero-content">

            <div class="job-eyebrow">
                YGSN / SURVEY ASSIGNMENT
            </div>

            <h1>
                <?=sanitize($job['fields']['Survey type'])?>
            </h1>

            <div class="job-hero-location">

                <?=sanitize($job['fields']['Port'] ?? '')?>

                ·

                <?=sanitize($job['fields']['Country'] ?? '')?>

            </div>

            <div class="job-reference">

                <?=sanitize(
                    $job['fields']['Assignment reference'] ?? ''
                )?>

            </div>

        </div>

        <div class="job-hero-status">

            <span class="job-status-badge">

                <?=sanitize(
                    $job['fields']['Status'] ?? 'Assignment'
                )?>

            </span>

            <span class="job-hero-caption">
                YMR Global Surveyor Network
            </span>

        </div>

    </header>


    <div class="job-workspace">

        <!-- LEFT COLUMN -->

        <div class="job-information">

            <!-- ASSIGNMENT DETAILS -->

            <section class="job-panel">

                <div class="job-panel-heading">

                    <span class="job-section-icon">01</span>

                    <div>

                        <h2>Assignment overview</h2>

                        <p>
                            Review the assignment before quoting.
                        </p>

                    </div>

                </div>

                <dl class="job-details-grid">

                    <?php foreach (
                        $job['fields'] as $key => $value
                    ):

                        if ($key === 'Survey type') continue;

                    ?>

                        <div class="job-detail">

                            <dt><?=sanitize($key)?></dt>

                            <dd><?=sanitize($value)?></dd>

                        </div>

                    <?php endforeach; ?>

                </dl>

            </section>


            <!-- BIDDING ACTIVITY -->

            <section class="job-panel">

                <div class="job-panel-heading">

                    <span class="job-section-icon">02</span>

                    <div>

                        <h2>Bidding activity</h2>

                        <p>
                            Current quotation activity
                            for this assignment.
                        </p>

                    </div>

                </div>

                <?php if (
                    $job['visibility'] === 'anonymous_open'
                ): ?>

                    <div class="job-activity-summary">

                        <strong>
                            <?=count($job['bids'])?>
                        </strong>

                        <span>Active quotations</span>

                    </div>

                    <div class="job-competing-bids">

                        <?php foreach (
                            $job['bids'] as $quote
                        ): ?>

                            <div class="job-competing-bid">

                                <?=sanitize(
                                    $quote['label'].' · '.
                                    $job['currency'].' '.
                                    $quote['amount']
                                )?>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php elseif (
                    $job['visibility'] === 'semi_transparent'
                ): ?>

                    <div class="job-activity-summary">

                        <strong>
                            <?=(int)$job['count']?>
                        </strong>

                        <span>Active quotations</span>

                    </div>

                <?php else: ?>

                    <div class="job-information-note">

                        Competing quotations are confidential.

                    </div>

                <?php endif; ?>

            </section>


            <!-- BIDDING GUIDELINES -->

            <section class="job-guidelines">

                <h3>Before submitting your quotation</h3>

                <p>
                    Ensure that your quotation reflects the
                    assignment requirements, expected attendance
                    and applicable expenses.
                </p>

                <div>✓ Review the assignment scope</div>

                <div>✓ Confirm your availability</div>

                <div>✓ Quote in the specified currency</div>

                <div>✓ Submit before the bidding deadline</div>

            </section>

        </div>


        <!-- RIGHT COLUMN -->

        <aside class="job-quotation">

            <section class="job-panel quotation-panel">

                <div class="quotation-heading">

                    <div class="job-eyebrow">
                        QUOTATION WORKSPACE
                    </div>

                    <h2>
                        <?=$own ? 'Your quotation' : 'Place a bid'?>
                    </h2>

                    <p>
                        Manage your quotation for this assignment.
                    </p>

                </div>

                <div class="quotation-body">

                    <?php if ($error): ?>

                        <p class="job-alert job-error"
                           role="alert">

                            <?=sanitize($error)?>

                        </p>

                    <?php endif; ?>


                    <?php if (
                        isset($_SESSION['bid_notice'])
                    ): ?>

                        <p class="job-alert job-success"
                           role="status">

                            <?=sanitize(
                                $_SESSION['bid_notice']
                            )?>

                        </p>

                        <?php unset($_SESSION['bid_notice']); ?>

                    <?php endif; ?>


                    <?php if ($own): ?>

                        <div class="current-quotation">

                            <div class="current-quotation-top">

                                <span>Current quotation</span>

                                <span class="quotation-status">

                                    <?=sanitize($own['status'])?>

                                </span>

                            </div>

                            <strong>

                                <?=sanitize(
                                    $job['currency'].' '.
                                    $own['amount']
                                )?>

                            </strong>

                        </div>

                    <?php endif; ?>


                    <!-- EXISTING BID FORM -->

                    <form method="post" id="quotationForm">

                        <?=csrf_field()?>

                        <input type="hidden"
                               name="version"
                               value="<?=(int)($own['version']??0)?>">

                        <input type="hidden"
                               name="action"
                               value="<?=$active
                                   ? 'revise'
                                   : ($own ? 'resubmit' : 'bid')?>">


                        <label for="quotationAmount"
                               class="quotation-label">

                            <?=$active
                                ? 'Revise your quotation'
                                : 'Enter your quotation'?>

                        </label>

                        <div class="quotation-input">

                            <span>
                                <?=sanitize($job['currency'])?>
                            </span>

                            <input type="number"
                                   id="quotationAmount"
                                   name="amount"
                                   min="0.01"
                                   max="99999999.99"
                                   step="0.01"
                                   required
                                   inputmode="decimal"
                                   placeholder="0.00"
                                   value="<?=sanitize(
                                       $own['amount']??''
                                   )?>">

                        </div>

                        <div id="quotationChange"
                             class="quotation-change"
                             role="status"
                             hidden>

                            You have unsaved quotation changes.

                        </div>


                        <!-- EARNINGS BREAKDOWN -->

                        <div class="job-fee-breakdown"
                             id="jobFeeCalculator"
                             data-currency="<?=sanitize(
                                 $job['currency']
                             )?>">

                            <div class="fee-heading">

                                Earnings breakdown

                            </div>

                            <div class="job-fee-row">

                                <span>Total quotation</span>

                                <strong id="jobGrossAmount">
                                    —
                                </strong>

                            </div>

                            <div class="job-fee-row">

                                <span>
                                    Illustrative platform fee
                                    (<span id="jobFeeRate">10%</span>)
                                </span>

                                <strong id="jobFeeAmount">
                                    —
                                </strong>

                            </div>

                            <div class="job-net-earnings">

                                <span>
                                    ESTIMATED AMOUNT RETAINED
                                </span>

                                <strong id="jobNetAmount">
                                    —
                                </strong>

                            </div>

                            <div class="job-earnings-bar"
                                 aria-hidden="true">

                                <div id="jobSurveyorShare"></div>

                                <div id="jobPlatformShare"></div>

                            </div>

                            <div class="job-earnings-legend">

                                <span>
                                    <i></i>
                                    Surveyor
                                </span>

                                <span>
                                    <i></i>
                                    YGSN fee
                                </span>

                            </div>

                            <p class="job-fee-note">

                                Illustrative fee estimate only.
                                Actual fees are subject to
                                applicable assignment terms.

                            </p>

                        </div>


                        <button type="submit"
                                class="job-submit-button">

                            <span>

                                <?=$active
                                    ? 'Save revised bid'
                                    : ($own
                                        ? 'Resubmit bid'
                                        : 'Submit bid')?>

                            </span>

                            <span aria-hidden="true">→</span>

                        </button>

                    </form>


                    <!-- WITHDRAWAL -->

                    <?php if ($active): ?>

                        <form method="post"
                              class="job-withdraw-form"
                              onsubmit="return confirm(
                                  'Are you sure you want to withdraw this bid?'
                              )">

                            <?=csrf_field()?>

                            <input type="hidden"
                                   name="version"
                                   value="<?=(int)$own['version']?>">

                            <input type="hidden"
                                   name="action"
                                   value="withdraw">

                            <button type="submit">

                                Withdraw quotation

                            </button>

                        </form>

                    <?php endif; ?>


                    <a href="history.php"
                       class="job-history-link">

                        View my bid history →

                    </a>

                </div>

            </section>

        </aside>

    </div>

    <?php endif; ?>

</main>


<script>
(() => {

    // Illustrative rate — replace once confirmed by YMR.

    const PLATFORM_FEE = 10;

    const input = document.getElementById('quotationAmount');
    const calculator = document.getElementById('jobFeeCalculator');
    const changeNotice = document.getElementById('quotationChange');

    if (!input || !calculator) return;

    const originalAmount = input.value;

    const currency = calculator.dataset.currency || 'USD';

    let formatter;

    try {

        formatter = new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: currency,
            currencyDisplay: 'code',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

    } catch (error) {

        formatter = {
            format: value =>
                currency + ' ' + value.toFixed(2)
        };

    }

    document.getElementById('jobFeeRate').textContent =
        PLATFORM_FEE + '%';

    document.getElementById('jobSurveyorShare').style.width =
        (100 - PLATFORM_FEE) + '%';

    document.getElementById('jobPlatformShare').style.width =
        PLATFORM_FEE + '%';


    function updateQuotation() {

        const amount = input.valueAsNumber;

        changeNotice.hidden = input.value === originalAmount;

        const gross = document.getElementById('jobGrossAmount');
        const fee = document.getElementById('jobFeeAmount');
        const net = document.getElementById('jobNetAmount');

        if (
            !Number.isFinite(amount) ||
            !input.validity.valid ||
            amount <= 0
        ) {

            gross.textContent = '—';
            fee.textContent = '—';
            net.textContent = '—';

            return;
        }

        const grossCents = Math.round(amount * 100);

        const feeCents = Math.round(
            grossCents * PLATFORM_FEE / 100
        );

        const netCents = grossCents - feeCents;

        gross.textContent = formatter.format(
            grossCents / 100
        );

        fee.textContent = '−' + formatter.format(
            feeCents / 100
        );

        net.textContent = formatter.format(
            netCents / 100
        );

    }

    input.addEventListener('input', updateQuotation);

    updateQuotation();

})();
</script>

<?php memberFooter(); ?>