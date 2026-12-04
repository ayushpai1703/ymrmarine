<?php
require_once __DIR__.'/includes/ygsn_market_demo.php';
require __DIR__.'/includes/admin_context.php';
if ($inYsms) require_once __DIR__.'/includes/ygsn_scoring.php';
try{$state=ygsnDemoRead();$bids=array_reverse($state['market_bids']??[]);$error='';}catch(Throwable $e){error_log('YGSN bids: '.$e->getMessage());$state=[];$bids=[];$error='Unable to load bids.';}
$active=count(array_filter($bids,fn($b)=>ygmBidStatus($b)==='active'));
$assignment = $_GET['assignment'] ?? '';
$assignmentId = is_string($assignment) && ctype_digit($assignment) ? (int)$assignment : 0;
$assignments = [];
foreach ($bids as $bid) {
    $jobId = (int)$bid['job_id'];
    $job = $state['jobs'][(string)$jobId]['public'] ?? [];
    $assignments[$jobId] = [
        'reference' => $job['reference_code'] ?? ('Assignment #' . $jobId),
        'title' => $job['title'] ?? '',
    ];
}
uasort($assignments, static fn($first, $second) => strnatcasecmp($first['reference'], $second['reference']));
$visibleBids = $assignmentId
    ? array_filter($bids, static fn($bid) => (int)$bid['job_id'] === $assignmentId)
    : $bids;
$selectedReference = $assignments[$assignmentId]['reference'] ?? ('Assignment #' . $assignmentId);
$page_title='Received bids';include $adminShell.'/includes/header.php';?>
<link rel="stylesheet" href="<?= $inYsms ? '../ygsn/' : '' ?>assets/css/ygsn_admin.css?v=<?=filemtime(__DIR__.'/assets/css/ygsn_admin.css')?>">
<div class="scroll-content ygsn-network"><?php $back_url='';$page_testid='surveyor-network-bids';include $adminShell.'/includes/top_app_bar.php';?>
<main class="yg-admin"><header class="ya-hero"><div class="ya-heading"><h1><?= ygsnH($page_title) ?></h1><p>Review surveyor quotations and their complete revision history.</p></div><a class="ya-create" href="surveyor_network.php"><i class="fa-solid fa-arrow-left"></i> Opportunities</a></header>
<?php if ($inYsms): ?>
<?php include __DIR__.'/includes/admin_network_tabs.php'; ?>
<?php endif; ?>
<div class="ya-stats ya-stats-three"><?php foreach([[count($bids),'Total bids','fa-inbox','navy'],[$active,'Active (includes locked)','fa-check','teal'],[count($bids)-$active,'Withdrawn','fa-rotate-left','slate']] as [$count,$label,$icon,$tone]):?><div class="ya-stat"><span class="ya-icon ya-<?=$tone?>"><i class="fa-solid <?=$icon?>"></i></span><div><div class="ya-stat-label"><?=ygsnH($label)?></div><strong><?=$count?></strong></div></div><?php endforeach;?></div>
<?php if($error):?><p class="alert alert-danger"><?=ygsnH($error)?></p><?php endif;?>
<section class="ya-panel"><header class="ya-panel-head"><span class="ya-icon ya-teal"><i class="fa-solid fa-gavel"></i></span><div><h3><?= $assignmentId ? ygsnH($selectedReference) : 'All received bids' ?></h3><p>Internal review · bidder identities are confidential</p></div><span class="ya-pill ya-neutral"><?=count($visibleBids)?> records</span></header>
<form method="get" class="ya-bid-filter">
    <div>
        <label for="bid-assignment">Assignment</label>
        <select name="assignment" id="bid-assignment" class="form-select">
            <option value="">All assignments</option>
            <?php if ($assignmentId && !isset($assignments[$assignmentId])): ?>
                <option value="<?= $assignmentId ?>" selected><?= ygsnH($selectedReference) ?></option>
            <?php endif; ?>
            <?php foreach ($assignments as $jobId => $assignmentOption): ?>
                <option value="<?= $jobId ?>" <?= $jobId === $assignmentId ? 'selected' : '' ?>><?= ygsnH($assignmentOption['reference'] . ($assignmentOption['title'] !== '' ? ' · ' . $assignmentOption['title'] : '')) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn-primary" type="submit">Show bids</button>
    <?php if ($assignmentId): ?><a class="btn btn-outline-primary" href="surveyor_network_bids.php">Clear filter</a><?php endif; ?>
</form>
<div class="table-responsive ya-table-wrap"><table class="table align-middle mb-0 ya-table ya-bid-table"><thead><tr><th>Assignment</th><th>Surveyor / Contact</th><th>Bid / Last quote</th><?php if ($inYsms): ?><th>Internal rating</th><?php endif; ?><th>Bid status</th><th>Submitted (UTC)</th><th>History</th></tr></thead><tbody>
<?php foreach($visibleBids as $b): $job=$state['jobs'][(string)$b['job_id']]['public']??null; $open=$job&&ygmOpen($job);$status=ygmBidStatus($b);$history=ygmBidHistory($b);?>
<tr><td class="ya-table-ref"><?=ygsnH($job['reference_code']??'Unavailable')?><div class="small text-muted"><?= $open?'Bidding open':'Bidding locked' ?></div></td><td><strong><?=ygsnH($b['name'])?></strong><div class="small"><?=ygsnH($b['email'])?><br><?=ygsnH($b['phone'])?></div></td><td class="ya-bid-amount"><?=ygsnH($b['currency'].' '.$b['amount'])?></td>
<?php if ($inYsms): ?><td>
<?php $actor = $b['actor'] ?? ''; if (ygsnScoreActorKey($actor)): $rating = ygsnScoreCurrent($state, $actor); ?>
<a class="btn btn-outline-primary" href="surveyor_network_scores.php?actor=<?= rawurlencode($actor) ?>"><?= $rating ? ygsnH(number_format($rating['score'],1).'/100 · '.$rating['grade']) : 'Assign score' ?></a>
<?php else: ?>Unavailable<?php endif; ?>
</td><?php endif; ?><td><span class="ya-pill <?= $status==='withdrawn'?'ya-neutral':($open?'ya-open':'ya-review') ?>"><?= $status==='withdrawn'?'Withdrawn':($open?'Active':'Active — locked') ?></span></td><td><?=ygsnH($b['at'])?></td><td><details class="ya-history" name="bid-revision-history"><summary><i class="fa-solid fa-clock-rotate-left"></i> History (<?=count($history)?>)</summary><p class="ya-history-context"><?=ygsnH(($job['reference_code'] ?? ('Assignment #' . (int)$b['job_id'])) . ' · ' . $b['name'])?></p><table class="table table-sm small mt-2"><thead><tr><th>UTC</th><th>Action</th><th>Previous</th><th>New</th></tr></thead><tbody><?php foreach($history as $h):?><tr><td><?=ygsnH($h['at'])?></td><td><?=ygsnH(ucfirst($h['action']))?></td><td><?=ygsnH($h['previous']===null?'—':$b['currency'].' '.$h['previous'])?></td><td><?=ygsnH($h['amount']===null?'—':$b['currency'].' '.$h['amount'])?></td></tr><?php endforeach;?></tbody></table></details></td></tr>
<?php endforeach;if(!$visibleBids):?><tr><td colspan="<?= $inYsms ? 7 : 6 ?>" class="text-center text-muted py-4"><?= $assignmentId ? 'No bids received for this assignment.' : 'No bids received yet.' ?></td></tr><?php endif;?></tbody></table></div></section></main></div><?php if ($inYsms) include $adminShell.'/includes/nav.php'; include $adminShell.'/includes/footer.php';?>
