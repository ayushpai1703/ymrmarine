<?php
if (($role ?? '') !== 'Client') return;
if ($client_row_id < 1) {
    echo '<p>Your account has no linked company. Contact YMR operations.</p>';
    return;
}
require_once __DIR__ . '/vessel_dates.php';
vesselDatesEnsure($db);
$today = date('Y-m-d');
$end = date('Y-m-d', strtotime('+7 days'));
$query = $db->prepare("SELECT s.id,s.vessel_name,s.status,s.survey_type_ids,t.type_name,p.port_name,
    s.eta_date,s.etb_date,s.etc_date,s.expected_supply_date,s.survey_completed_date,
    s.assign_date,s.appointment_date,s.report_uploaded_date
    FROM surveys s LEFT JOIN ports p ON p.id=s.port_id LEFT JOIN survey_types t ON t.id=s.survey_type_id
    WHERE s.client_id=? AND s.status IN ('Pending Vessel','Pending Report','Completed')
    ORDER BY FIELD(s.status,'Pending Vessel','Pending Report','Completed'), s.id DESC");
$query->execute([$client_row_id]);
$surveys = $query->fetchAll(PDO::FETCH_ASSOC);
$events = $waiting = [];
$eventNames = ['eta'=>'Expected arrival','etb'=>'Expected berthing','etc'=>'Expected completion','esd'=>'Expected supply'];
foreach ($surveys as $survey) {
    if ($survey['status'] === 'Pending Report') $waiting[] = $survey;
    if ($survey['status'] !== 'Pending Vessel') continue;
    foreach (VESSEL_DATE_FIELDS as $key => [$column]) {
        $day = substr((string)$survey[$column],0,10);
        if ($day >= $today && $day < $end) $events[$day][] = [$survey,$eventNames[$key]];
    }
}
ksort($events);
$docs = $db->prepare("SELECT s.id,s.vessel_name,s.status,MAX(u.uploaded_at) AS latest
    FROM surveys s JOIN uploads u ON u.survey_id=s.id WHERE s.client_id=?
    GROUP BY s.id,s.vessel_name,s.status ORDER BY latest DESC,s.id DESC LIMIT 3");
$docs->execute([$client_row_id]);
$latest = $docs->fetchAll(PDO::FETCH_ASSOC);
$month = new DateTimeImmutable('first day of this month');
$months = [];
for ($i=5; $i>=0; $i--) $months[$month->modify("-$i months")->format('Y-m')] = ['total'=>0,'rows'=>[]];
$cd = surveyCompletedDateSql('s');
$q = $db->prepare("SELECT s.id,s.status,s.vessel_name,DATE_FORMAT($cd,'%Y-%m') AS period, ABS(s.recovery_amount) AS mt
    FROM surveys s WHERE s.client_id=? AND s.status IN ('Pending Report','Completed')
    AND s.recovery_amount IS NOT NULL AND " . recoveryAppliesSql('s') . " AND $cd >= ? AND $cd < ? ORDER BY s.id DESC");
$q->execute([$client_row_id,array_key_first($months).'-01',$month->modify('+1 month')->format('Y-m-d')]);
foreach ($q as $row) {
    $months[$row['period']]['total'] += (float)$row['mt'];
    $months[$row['period']]['rows'][] = $row;
}
$scale = max(1,max(array_column($months,'total')));
$progressDate = static function($value): string {
    $day = substr((string)$value, 0, 10);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);
    return $date && $date->format('Y-m-d') === $day ? $date->format('j M Y') : 'Date unavailable';
};
$link = static function(array $row): string {
    $pages = ['Completed'=>'completed_detail.php','Pending Vessel'=>'vessel_detail.php'];
    return ($pages[$row['status']] ?? 'report_detail.php') . '?id=' . (int)$row['id'];
};
?>
<style>
.client-panels {display:grid;grid-template-columns:minmax(0,1.45fr) minmax(0,1fr);gap:16px;padding:12px 8px}
.client-panel {background:white;border:1px solid #d7e8f1;border-radius:12px;padding:clamp(16px,2vw,26px);min-width:0;color:#082b4a}
.client-panel h2 {font-size:20px;color:#082b4a;margin:0 0 14px}
.client-panel input {padding:9px 12px;width:100%;border:1px solid #a3b4ac;border-radius:8px}
.client-panel ul {list-style:none;margin:0;padding:0;max-height:320px;overflow:auto}
.client-panel li {padding:10px 0;border-bottom:1px solid #d7e8f1;overflow-wrap:anywhere}
.client-panel li small {display:block;color:#456459}
.client-panel a {color:#00536b;font-weight:650}
.client-panel summary {cursor:pointer;padding:8px 0}
.client-panel details meter {width:100%;display:block;accent-color:#004535}
.client-panel.documents {background:#f3f8f4;border-top:3px solid #004535}
.client-panel.activity {background:#eaf6fc}
.client-panel.preparation {background:#f7f7f2}
.client-request {
    display:inline-flex; align-items:center; justify-content:center; min-height:40px;
    padding:8px 15px; border:1px solid #8ad5eb; border-radius:8px;
    color:white!important; background:#00536b; text-decoration:none; font-weight:650;
}
.client-request:hover, .client-request:focus-visible { background:#00657f; }
.admin-board .dash-header:has(.client-request) {
    display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap;
    gap:12px 20px; padding:18px clamp(16px,2vw,30px); min-height:0;
}
.dash-header:has(.client-request) .dash-header-right {margin-left:auto}
.dash-header:has(.client-request) .user-welcome h2 {color:white!important;margin:0}
.dash-header:has(.client-request) .user-welcome p {color:#c5e8ef!important;margin:3px 0 0}
@media(max-width:600px) {
    .dash-header:has(.client-request) .user-welcome {flex:1 1 100%}
    .dash-header:has(.client-request) .dash-header-right {width:100%;justify-content:space-between}
}
@media(max-width:850px){.client-panels{grid-template-columns:minmax(0,1fr)}}
.client-survey-filters {display:flex;flex-wrap:wrap;align-items:end;gap:10px;margin-top:12px}
.client-survey-filters label {display:grid;gap:5px;flex:1 1 140px;min-width:0;font-size:13px}
.client-survey-filters select,.client-survey-filters button {min-height:40px;padding:8px;border:1px solid #c6dce7;border-radius:8px;background:#fff;color:#00536b;font:inherit;max-width:100%}
.client-survey-filters button {cursor:pointer}
#clientSurveyCount {margin:12px 0;font-size:13px;color:#456459}
.client-panel .survey-progress {margin-top:12px;border-top:1px solid #d7e8f1;padding-top:8px}
.client-panel .survey-progress summary {display:flex;align-items:center;gap:8px;color:#00536b;font-size:13px;font-weight:650;list-style:none;min-height:40px}
.client-panel .survey-progress summary::-webkit-details-marker {display:none}
.survey-progress summary::after {content:'+';margin-left:auto;font-size:18px}
.survey-progress[open] summary::after {content:'−'}
.survey-progress summary:focus-visible {outline:2px solid #007c9c;outline-offset:3px;border-radius:4px}
.survey-stage-dot {width:8px;height:8px;background:#007c9c;border-radius:50%;flex:none}
.client-panel .survey-timeline {padding:8px 0 4px 5px}
.client-panel .survey-step {position:relative;padding:0 0 18px 24px;border-left:2px solid #d7e8f1;color:#667e8d;font-size:13px}
.survey-step::before {content:'';position:absolute;left:-6px;top:3px;width:10px;height:10px;border:2px solid #b4cbd7;background:white;border-radius:50%;box-sizing:border-box}
.client-panel .survey-step:last-child {padding-bottom:0;border-left-color:transparent}
.client-panel .survey-step.is-complete {color:#075b49}
.survey-step.is-complete::before {background:#08785d;border-color:#08785d}
.client-panel .survey-step.is-current {color:#00536b}
.survey-step.is-current::before {border-color:#007c9c;box-shadow:0 0 0 3px #e3f3f9}
.client-panel .survey-step small {font-size:12px;margin-top:3px;color:#58717f}
</style>
<div class="client-panels">
<section class="client-panel"><h2>My surveys</h2>
<input type="search" id="clientSurveySearch" aria-label="Search my surveys" placeholder="Find a vessel, port, survey type or status">
<div class="client-survey-filters">
<label>Status<select id="clientStatusFilter"><option value="">All statuses</option><option>Pending Vessel</option><option>Pending Report</option><option>Completed</option></select></label>
<label>Port<select id="clientPortFilter"><option value="">All ports</option>
<?php $filterPorts = array_unique(array_filter(array_column($surveys, 'port_name'))); natcasesort($filterPorts); foreach ($filterPorts as $port): ?>
<option value="<?= sanitize($port) ?>"><?= sanitize($port) ?></option>
<?php endforeach; ?></select></label>
<button type="button" id="clientFiltersReset">Reset filters</button>
</div>
<p id="clientSurveyCount" role="status"></p>
<ul id="clientSurveyRows">
<?php foreach ($surveys as $row): ?>
<li data-status="<?= sanitize($row['status']) ?>" data-port="<?= sanitize($row['port_name'] ?? '') ?>"><strong><?= sanitize($row['vessel_name']) ?></strong>
<small><?= sanitize(implode(' · ',array_filter([$row['port_name'],getCombinedSurveyTypeNames($db,$row['survey_type_ids'] ?? '',$row['type_name'] ?? ''),$row['status']]))) ?></small>
<?php
$progressStage = ['Pending Vessel' => 0, 'Pending Report' => 1, 'Completed' => 2][$row['status']];
$progressLabel = ['Awaiting survey', 'Report in preparation', 'Report completed'][$progressStage];
$steps = [
    ['Added to system', $progressDate($row['assign_date'] ?? null)],
    ['Survey completed', $progressStage >= 1 ? $progressDate($row['survey_completed_date'] ?? null) : 'Awaiting attendance'],
    ['Report completed', $progressStage >= 2 ? $progressDate($row['report_uploaded_date'] ?? null) : 'Awaiting report completion'],
];
?>
<details class="survey-progress">
<summary><span class="survey-stage-dot" aria-hidden="true"></span><?= $progressLabel ?><span class="visually-hidden"> · Progress for <?= sanitize($row['vessel_name']) ?></span></summary>
<div class="survey-timeline" role="list" aria-label="Survey progress">
<?php foreach ($steps as $stepIndex => [$stepLabel, $stepDate]):
    $done = $stepIndex === 0 || $stepIndex <= $progressStage;
    $current = ($progressStage === 0 && $stepIndex === 1) || ($progressStage === 1 && $stepIndex === 2);
?>
<div role="listitem" class="survey-step <?= $done ? 'is-complete' : ($current ? 'is-current' : '') ?>" <?= $current ? 'aria-current="step"' : '' ?>>
<strong><?= $stepLabel ?></strong><span class="visually-hidden"> · <?= $done ? 'Complete' : ($current ? 'Current step' : 'Upcoming') ?></span>
<small><?= sanitize($stepDate) ?></small>
</div>
<?php endforeach; ?>
</div>
<?php if ($progressStage === 0 && !empty($row['appointment_date'])): ?><p><small>Appointment · <?= sanitize($progressDate($row['appointment_date'])) ?></small></p><?php endif; ?>
</details>
<a href="<?= $link($row) ?>"><?= ['Pending Vessel'=>'View vessel','Pending Report'=>'Track report','Completed'=>'View report'][$row['status']] ?></a></li>
<?php endforeach; ?></ul><p id="clientSearchEmpty" <?= $surveys ? 'hidden' : '' ?>>No matching surveys.</p></section>
<section class="client-panel documents"><h2>Latest reports</h2>
<ul><?php foreach ($latest as $row): ?><li><strong><?= sanitize($row['vessel_name']) ?></strong>
<small>Uploaded <?= sanitize(substr((string)$row['latest'],0,10)) ?></small><a href="<?= $link($row) ?>">View report</a></li><?php endforeach; ?></ul>
<?php if (!$latest): ?><p>No reports uploaded yet.</p><?php endif; ?><a href="documents.php">All documents</a></section>
<section class="client-panel activity"><h2>Vessel activity · next 7 days</h2><ul>
<?php foreach ($events as $day=>$items): foreach ($items as [$row,$event]): ?><li><a href="<?= $link($row) ?>"><?= sanitize($row['vessel_name']) ?></a>
<small><?= sanitize(implode(' · ',array_filter([$event,date('j M',strtotime($day)),$row['port_name']]))) ?></small></li><?php endforeach; endforeach; ?></ul>
<?php if (!$events): ?><p>No vessel events scheduled in this period.</p><?php endif; ?></section>
<section class="client-panel preparation"><h2>Reports in preparation</h2><details><summary><?= count($waiting) ?> pending reports</summary><ul>
<?php foreach ($waiting as $row):
$date=substr((string)$row['survey_completed_date'],0,10);
$valid=$date && $date>'0000-00-00' && $date <= $today; ?>
<li><a href="<?= $link($row) ?>"><?= sanitize($row['vessel_name']) ?></a><small><?= $valid ? (new DateTimeImmutable($date))->diff(new DateTimeImmutable($today))->days . ' days since survey completion' : 'Completion date unavailable' ?></small></li>
<?php endforeach; ?></ul></details></section>
<?php if (array_sum(array_map('count',array_column($months,'rows')))): ?>
<section class="client-panel"><h2>Recovery this month</h2>
<p><strong><?= number_format($months[$month->format('Y-m')]['total'],3) ?> MT</strong> across <?= count($months[$month->format('Y-m')]['rows']) ?> surveys</p>
<?php foreach ($months as $period=>$bucket): ?><details><summary><?= date('M Y',strtotime($period.'-01')) ?> · <?= number_format($bucket['total'],3) ?> MT
<meter min="0" max="<?= $scale ?>" value="<?= $bucket['total'] ?>" aria-label="Monthly recovery"></meter></summary>
<?php if (!$bucket['rows']): ?><p>No contributing surveys.</p><?php endif; ?><ul><?php foreach ($bucket['rows'] as $row): ?><li><a href="<?= $link($row) ?>"><?= sanitize($row['vessel_name']) ?></a> · <?= number_format($row['mt'],3) ?> MT</li><?php endforeach; ?></ul></details><?php endforeach; ?></section>
<?php endif; ?></div>
<script>
(() => {
    const search = document.getElementById('clientSurveySearch');
    const status = document.getElementById('clientStatusFilter');
    const port = document.getElementById('clientPortFilter');
    const rows = [...document.querySelectorAll('#clientSurveyRows li')];
    function filterSurveys() {
        const term = search.value.trim().toLowerCase();
        let matches = 0;
        for (const row of rows) {
            row.hidden = !row.textContent.toLowerCase().includes(term)
                || (status.value !== '' && row.dataset.status !== status.value)
                || (port.value !== '' && row.dataset.port !== port.value);
            if (!row.hidden) matches++;
        }
        document.getElementById('clientSearchEmpty').hidden = matches > 0;
        document.getElementById('clientSurveyCount').textContent = matches + ' of ' + rows.length + ' surveys';
    }
    search.addEventListener('input', filterSurveys);
    status.addEventListener('change', filterSurveys);
    port.addEventListener('change', filterSurveys);
    document.getElementById('clientFiltersReset').addEventListener('click', () => {
        search.value = status.value = port.value = '';
        filterSurveys();
        search.focus();
    });
    filterSurveys();
})();
</script>