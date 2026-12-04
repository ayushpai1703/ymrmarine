<?php

require __DIR__.'/bootstrap.php';

checkAuth();

$user = ygsnCurrentUser();

if ($user['role'] !== 'Surveyor') {
    http_response_code(403);
    exit;
}

$state = ygsnDemoRead();

$bids = array_filter(
    array_reverse($state['market_bids'] ?? []),
    fn($b) => $b['actor'] === $user['key']
);

/* DASHBOARD STATISTICS */

$totalBids = count($bids);
$activeBids = 0;
$withdrawnBids = 0;
$otherBids = 0;

foreach ($bids as $bid) {

    $status = strtolower(ygmBidStatus($bid));

    if ($status === 'active') {
        $activeBids++;
    } elseif ($status === 'withdrawn') {
        $withdrawnBids++;
    } else {
        $otherBids++;
    }

}

memberHeader('My bid history');

?>

<main class="ygsn-history">

    <!-- NAVIGATION -->

    <div class="history-navigation">

        <a href="../ygsn.html#opportunities">
            ← All opportunities
        </a>

        <span>Surveyor workspace / Bid history</span>

    </div>


    <!-- DASHBOARD HEADER -->

    <header class="history-hero">

        <div>

            <div class="history-eyebrow">
                YMR GLOBAL SURVEYOR NETWORK
            </div>

            <h1>My Bid History</h1>

            <p>
                Track your quotations, review previous activity
                and manage your survey opportunities.
            </p>

        </div>

        <a href="../ygsn.html#opportunities"
           class="history-explore">

            Explore opportunities
            <span>↗</span>

        </a>

    </header>


    <!-- SUMMARY STATISTICS -->

    <section class="history-stats">

        <div class="history-stat stat-total">

            <div class="history-stat-top">

                <span>Total quotations</span>

                <span class="history-stat-icon">▤</span>

            </div>

            <strong><?=$totalBids?></strong>

            <small>All your submitted bids</small>

        </div>


        <div class="history-stat stat-active">

            <div class="history-stat-top">

                <span>Active bids</span>

                <span class="history-stat-icon">↗</span>

            </div>

            <strong><?=$activeBids?></strong>

            <small>Quotations currently marked active</small>

        </div>


        <div class="history-stat stat-withdrawn">

            <div class="history-stat-top">

                <span>Withdrawn bids</span>

                <span class="history-stat-icon">↩</span>

            </div>

            <strong><?=$withdrawnBids?></strong>

            <small>Quotations withdrawn</small>

        </div>


        <div class="history-stat stat-other">

            <div class="history-stat-top">

                <span>Other statuses</span>

                <span class="history-stat-icon">◷</span>

            </div>

            <strong><?=$otherBids?></strong>

            <small>Remaining quotation statuses</small>

        </div>

    </section>


    <!-- QUOTATION TOOLBAR -->

    <section class="history-section">

        <div class="history-section-heading">

            <div>

                <h2>Your quotations</h2>

                <p id="historyResultCount" role="status">
                    <?=$totalBids?> quotations
                </p>

            </div>

            <div class="history-filters">

                <div class="history-search">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8"
                         aria-hidden="true">

                        <circle cx="11" cy="11" r="7"/>

                        <path d="m16 16 5 5"/>

                    </svg>

                    <input type="search"
                           id="historySearch"
                           aria-label="Search quotations"
                           placeholder="Search port or reference...">

                </div>

                <select id="historyStatus"
                        aria-label="Filter quotation status">

                    <option value="all">All statuses</option>
                    <option value="active">Active</option>
                    <option value="withdrawn">Withdrawn</option>
                    <option value="other">Other statuses</option>

                </select>

            </div>

        </div>


        <!-- QUOTATION CARDS -->

        <div class="history-grid" id="historyGrid">

            <?php foreach ($bids as $bid):

                $job = $state['jobs'][$bid['job_id']]['public'] ?? [];

                $status = strtolower(ygmBidStatus($bid));

                $statusClass = in_array(
                    $status,
                    ['active', 'withdrawn'],
                    true
                ) ? $status : 'other';

                $reference = $job['reference_code'] ?? 'Assignment';

                $port = $job['port_name'] ?? '';

                $events = array_reverse(ygmBidHistory($bid));

                $available = ygmOpen($job)
                    && ygmEligible($job, $user);

            ?>

            <article class="history-card"
                     data-status="<?=sanitize($statusClass)?>"
                     data-search="<?=sanitize($reference.' '.$port)?>">

                <!-- CARD HEADER -->

                <div class="history-card-header">

                    <span class="history-reference">

                        <?=sanitize($reference)?>

                    </span>

                    <span class="history-badge history-badge-<?=$statusClass?>">

                        <i></i>

                        <?=sanitize(ucfirst($status))?>

                    </span>

                </div>


                <!-- PORT -->

                <div class="history-port">

                    <div class="history-port-icon">

                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             aria-hidden="true">

                            <path d="M12 22V7"/>

                            <circle cx="12" cy="4" r="3"/>

                            <path d="M8 11h8"/>

                            <path d="M3 14v3a9 5 0 0 0 18 0v-3"/>

                            <path d="m1 16 2-2 2 2"/>

                            <path d="m19 16 2-2 2 2"/>

                        </svg>

                    </div>

                    <div>

                        <span>ASSIGNMENT LOCATION</span>

                        <h3>
                            <?=sanitize($port ?: 'Port not specified')?>
                        </h3>

                    </div>

                </div>


                <!-- QUOTATION VALUE -->

                <div class="history-amount">

                    <span>CURRENT QUOTATION</span>

                    <strong>

                        <small><?=sanitize($bid['currency'])?></small>

                        <?=sanitize($bid['amount'])?>

                    </strong>

                    <div>Submitted quotation amount</div>

                </div>


                <!-- QUOTATION HISTORY -->

                <details class="history-timeline">

                    <summary>

                        <span>
                            Quotation history
                            <small><?=count($events)?></small>
                        </span>

                        <span class="history-chevron">⌄</span>

                    </summary>

                    <div class="history-events">

                        <?php if (!$events): ?>

                            <p>No quotation activity recorded.</p>

                        <?php endif; ?>

                        <?php foreach ($events as $event): ?>

                            <div class="history-event">

                                <span class="history-event-dot"></span>

                                <div class="history-event-content">

                                    <strong>

                                        <?=sanitize(ucfirst($event['action']))?>

                                    </strong>

                                    <?php if ($event['amount'] !== null): ?>

                                        <span class="history-event-amount">

                                            <?=sanitize(
                                                $bid['currency'].' '.
                                                $event['amount']
                                            )?>

                                        </span>

                                    <?php endif; ?>

                                    <small>

                                        <?=sanitize($event['at'])?>

                                    </small>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </details>


                <!-- CARD ACTION -->

                <div class="history-card-footer">

                    <?php if ($available): ?>

                        <a href="job.php?job=<?=(int)$bid['job_id']?>"
                           class="history-view-button">

                            View assignment

                            <span>→</span>

                        </a>

                    <?php else: ?>

                        <div class="history-unavailable">

                            Assignment unavailable

                        </div>

                    <?php endif; ?>

                </div>

            </article>

            <?php endforeach; ?>

        </div>


        <!-- EMPTY STATE -->

        <div class="history-empty"
             id="historyEmpty"
             <?= $bids ? 'hidden' : '' ?>>

            <div class="history-empty-icon">▤</div>

            <h3 id="historyEmptyTitle">

                <?=$bids
                    ? 'No matching quotations'
                    : 'Your journey starts here'?>

            </h3>

            <p id="historyEmptyText">

                <?=$bids
                    ? 'Try changing your search or status filter.'
                    : 'Explore available survey assignments and submit your first quotation.'?>

            </p>

            <a href="../ygsn.html#opportunities"
               class="history-empty-button"
               <?= $bids ? 'hidden' : '' ?>>

                Explore opportunities →

            </a>

        </div>

    </section>

</main>


<script>

(() => {

    const search = document.getElementById('historySearch');

    const status = document.getElementById('historyStatus');

    const cards = Array.from(
        document.querySelectorAll('.history-card')
    );

    const count = document.getElementById('historyResultCount');

    const empty = document.getElementById('historyEmpty');

    function filterHistory() {

        const query = search.value.trim().toLowerCase();

        const selectedStatus = status.value;

        let visible = 0;

        cards.forEach(card => {

            const matchesSearch =
                card.dataset.search.toLowerCase().includes(query);

            const matchesStatus =
                selectedStatus === 'all' ||
                card.dataset.status === selectedStatus;

            const show = matchesSearch && matchesStatus;

            card.hidden = !show;

            if (show) visible++;

        });

        count.textContent =
            visible + (visible === 1 ? ' quotation' : ' quotations');

        empty.hidden = visible !== 0;

    }

    search.addEventListener('input', filterHistory);

    status.addEventListener('change', filterHistory);

    filterHistory();

})();

</script>

<?php memberFooter(); ?>