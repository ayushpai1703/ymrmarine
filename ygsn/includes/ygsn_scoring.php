<?php
// Local demo, admin-facing only. No changes to the YSMS database.
require_once __DIR__.'/ygsn_market_demo.php';
function ygsnScoreCriteria(): array {
    return [
        'quality'=>['Survey and report quality',30,'Accuracy, completeness, evidence and reporting standards.'],
        'technical'=>['Technical competency',25,'Knowledge, methodology and compliance with technical instructions.'],
        'timeliness'=>['Timeliness',20,'Attendance punctuality and report turnaround.'],
        'communication'=>['Communication',15,'Responsiveness, updates and coordination.'],
        'reliability'=>['Professional reliability',10,'Commitments, integrity, independence and adherence to instructions.'],
    ];
}
function ygsnScoreGrade(float $score): string {
    return $score>=95?'A+':($score>=85?'A':($score>=75?'B':($score>=60?'C':'D')));
}
function ygsnScoreCalculate(array $input): array {
    $ratings=[];$points=0;
    foreach(ygsnScoreCriteria() as $key=>[$label,$weight,$desc]) {
        $v=ygsnInput($input,$key);
        if (!preg_match('/^(?:[0-9]|10)$/D',$v)) throw new InvalidArgumentException('Choose a rating from 0 to 10 for '.$label.'.');
        $ratings[$key]=(int)$v;$points+=(int)$v*$weight;
    }
    $score=$points/10;
    return ['ratings'=>$ratings,'score'=>$score,'grade'=>ygsnScoreGrade($score)];
}
function ygsnScoreActorKey(string $key): bool {
    return (bool)preg_match('/^(?:(?:ysms|ygsn):[1-9][0-9]*|demo:[a-f0-9]{32})$/D',$key);
}
function ygsnScoreDirectory(array $s): array {
    $rows=[];
    foreach($s['market_bids']??[] as $b) {
        $key=$b['actor']??'';
        if (!is_string($key)||!ygsnScoreActorKey($key)) continue;
        $when=(string)($b['updated_at']??$b['at']??'');
        if (!isset($rows[$key])||$when>=$rows[$key]['last_seen']) {
            $count=$rows[$key]['bids']??0;
            $rows[$key]=['name'=>(string)($b['name']??''),'email'=>(string)($b['email']??''),'phone'=>(string)($b['phone']??''),'last_seen'=>$when,'bids'=>$count];
        }
        $rows[$key]['bids']++;
    }
    foreach($s['market_accounts']??[] as $id=>$a) {
        $key=$a['bidder_key'] ?? ('demo:'.$id);
        if (($a['role'] ?? 'Surveyor') !== 'Surveyor'||!ygsnScoreActorKey($key)) continue;
        $rows[$key]=['name'=>(string)$a['name'],'email'=>(string)$a['email'],'phone'=>(string)$a['phone'],'last_seen'=>$rows[$key]['last_seen']??(string)($a['created_at']??''),'bids'=>$rows[$key]['bids']??0];
    }
    uasort($rows,fn($a,$b)=>strcasecmp($a['name'],$b['name']));
    return $rows;
}
function ygsnScoreHistory(array $s,string $key): array { return $s['market_evaluations'][$key]??[]; }
function ygsnScoreCurrent(array $s,string $key): ?array {
    $h=ygsnScoreHistory($s,$key);return $h ? $h[count($h)-1] : null;
}
function ygsnScoreSave(string $key,int $uid,array $input): void {
    if ($uid<=0||!ygsnScoreActorKey($key)) throw new InvalidArgumentException('Invalid surveyor.');
    $assessment=ygsnScoreCalculate($input);
    $note=ygsnInput($input,'note');
    if ($note===''||(preg_match_all('/./us',$note) === false || preg_match_all('/./us',$note)>1000)) throw new InvalidArgumentException('Enter an evidence or assessment note (maximum 1,000 characters).');
    $version=ygsnInput($input,'version');
    if (!ctype_digit($version)) throw new InvalidArgumentException('Invalid assessment version.');
    ygsnDemoAccess(function (&$s) use($key,$uid,$assessment,$note,$version) {
        if (!isset(ygsnScoreDirectory($s)[$key])) throw new InvalidArgumentException('Surveyor not found.');
        $history=ygsnScoreHistory($s,$key);
        if ((string)count($history)!==$version) throw new InvalidArgumentException('Another assessment was saved. Reload and try again.');
        $s['market_evaluations'][$key][]=$assessment+['source'=>'manual','rubric_version'=>1,'weights'=>array_map(fn($v)=>$v[1],ygsnScoreCriteria()),'note'=>$note,'admin_id'=>$uid,'at'=>gmdate('c')];
    });
}
