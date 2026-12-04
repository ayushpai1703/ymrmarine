<?php
// Phase 1: administrative opportunity publishing. No public endpoint here.
function ygsnH($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function ygsnFields(): array {
    return [
        'Assignment information' => [
            'title'=>['Assignment title','text',180,''],
            'port_id'=>['Port / country','port',0,''],
            'attendance_location'=>['Attendance location','select',['port','anchorage','terminal','other'],'port'],
            'priority'=>['Priority','select',['normal','urgent'],'normal'],
        ],
        'Scheduling (all entered times are local to the selected time zone)' => [
            'local_timezone'=>['Local time zone','timezone',0,''],
            'attendance_date_local'=>['Attendance date','date',0,''],
            'attendance_time_local'=>['Attendance time (blank = TBC)','time',0,''],
            'attendance_flexibility'=>['Attendance flexibility','select',['fixed','tentative'],'tentative'],
            'estimated_duration_hours'=>['Estimated duration (hours)','decimal',6,''],
            'bid_deadline_utc'=>['Bidding deadline (local time)','datetime-local',0,''],
            'report_deadline_utc'=>['Report deadline (local time)','datetime-local',0,''],
        ],
        'Technical specifications' => [
            'scope_of_work'=>['Scope of work','textarea',5000,''],
            'minimum_experience_years'=>['Minimum experience (years)','integer',100,''],
            'qualifications'=>['Qualifications','textarea',2000,''],
            'certifications'=>['Certifications','textarea',2000,''],
            'equipment_requirements'=>['Equipment requirements','textarea',2000,''],
            'reporting_requirements'=>['Reporting requirements','textarea',3000,''],
            'language_requirements'=>['Language requirements','text',255,''],
            'public_instructions'=>['Public special instructions','textarea',3000,''],
            'surveyors_required'=>['Number of surveyors required','integer',1000,'1'],
        ],
        'Commercial terms' => [
            'currency'=>['Quotation currency','currency',3,'USD'],
            'indicative_budget'=>['Indicative budget (optional)','money',0,''],
            'travel_expenses'=>['Travel expenses','select',['included','separate'],'separate'],
            'accommodation_expenses'=>['Accommodation expenses','select',['included','separate','not_allowed'],'not_allowed'],
            'other_expenses_allowed'=>['Other expenses allowed','bool',0,'0'],
            'payment_terms'=>['Payment terms','textarea',2000,''],
            'payment_conditions'=>['Payment conditions','textarea',2000,''],
            'cancellation_terms'=>['Cancellation conditions','textarea',2000,''],
            'overtime_terms'=>['Overtime conditions','textarea',2000,''],
            'tax_treatment'=>['Tax treatment','select',['included','excluded','as_applicable'],'as_applicable'],
        ],
        'Bidding configuration' => [
            'bid_visibility'=>['Bid visibility','select',['anonymous_open','semi_transparent','sealed'],'sealed'],
            'eligible_bidders'=>['Eligible bidders','select',['individuals','companies','both'],'both'],
            'verified_only'=>['Verified surveyors only','bool',0,'0'],
            'allow_bid_revisions'=>['Allow bid revisions','bool',0,'0'],
            'show_budget'=>['Display indicative budget','bool',0,'0'],
            'show_bid_count'=>['Display bid count','bool',0,'0'],
        ],
        'Confidential — YMR only' => [
            'linked_survey_id'=>['Existing YSMS survey ID (optional)','id',0,''],
            'vessel_name'=>['Vessel name','text',255,''],
            'imo_number'=>['IMO number','text',20,''],
            'client_name'=>['Client name','text',255,''],
            'agent_details'=>['Agent details','textarea',3000,''],
            'client_quote'=>['Client quotation','money',0,''],
            'client_quote_currency'=>['Client quotation currency','currency_optional',3,''],
            'internal_budget'=>['Internal budget','money',0,''],
            'internal_budget_currency'=>['Internal budget currency','currency_optional',3,''],
            'internal_remarks'=>['Internal remarks','textarea',5000,''],
        ],
    ];
}
function ygsnCountryCode(string $name): ?string {
    static $codes = null;
    if ($codes === null) $codes = json_decode(file_get_contents(__DIR__.'/ygsn_country_codes.json'), true, 512, JSON_THROW_ON_ERROR);
    return $codes[mb_strtolower(trim($name),'UTF-8')] ?? null;
}
function ygsnInput(array $source, string $key, string $default = ''): string {
    $v = $source[$key] ?? $default;
    if (!is_scalar($v)) throw new InvalidArgumentException('Invalid field: '.$key);
    return trim((string)$v);
}
function ygsnLocalDate(string $value, string $format, DateTimeZone $tz, string $label): ?DateTimeImmutable {
    if ($value === '') return null;
    $d = DateTimeImmutable::createFromFormat('!'.$format, $value, $tz);
    if (!$d || $d->format($format) !== $value || ($format !== 'H:i' && ((int)$d->format('Y') < 2000 || (int)$d->format('Y') > 2100))) throw new InvalidArgumentException('Invalid '.$label.'.');
    // Reject ambiguous daylight-saving wall-clock times, not silently pick an offset.
    if ($format === 'Y-m-d\\TH:i') {
        $ts = $d->getTimestamp(); $wall = $ts + $d->getOffset();
        $tr = $tz->getTransitions($ts - 172800, $ts + 172800);
        if ($tr) for ($i=1;$i<count($tr);$i++) {
            $prev=$tr[$i-1]['offset']; $next=$tr[$i]['offset']; $t=$tr[$i]['ts'];
            if ($next<$prev && $wall >= $t+$next && $wall < $t+$prev) throw new InvalidArgumentException($label.' is ambiguous due to daylight saving time; choose another time.');
        }
    }
    return $d;
}
function ygsnValidate(PDO $db,array $src,bool $publish): array {
    $tzName=ygsnInput($src,'local_timezone');
    if (!in_array($tzName,DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC),true)) throw new InvalidArgumentException('Choose a valid local time zone.');
    $tz=new DateTimeZone($tzName); $utc=new DateTimeZone('UTC'); $pub=[]; $priv=[];
    foreach(ygsnFields() as $section=>$fields) foreach($fields as $k=>[$label,$type,$limit,$default]) {
        $v=ygsnInput($src,$k,$default); $out=$v;
        if ($type==='select' && !in_array($v,$limit,true)) throw new InvalidArgumentException('Choose a valid '.$label.'.');
        if ($type==='bool' && !in_array($v,['0','1'],true)) throw new InvalidArgumentException('Invalid '.$label.'.');
        if (in_array($type,['text','textarea'],true) && mb_strlen($v)>$limit) throw new InvalidArgumentException($label.' is too long.');
        if (in_array($type,['port','id','integer'],true)) {
            if ($v!=='' && (!ctype_digit($v) || (float)$v>($limit?:2147483647))) throw new InvalidArgumentException('Invalid '.$label.'.');
            $out=$v===''?null:(int)$v;
        }
        if (in_array($type,['money','decimal'],true)) {
            $digits=$type==='money'?12:6;
            if ($v!=='' && !preg_match('/^\d{1,'.$digits.'}(?:\.\d{1,2})?$/D',$v)) throw new InvalidArgumentException('Invalid '.$label.' (use up to two decimal places).');
            $out=$v===''?null:$v;
        }
        if (in_array($type,['currency','currency_optional'],true)) {
            $out=strtoupper($v);
            if (!($type==='currency_optional' && $out==='') && !preg_match('/^[A-Z]{3}$/D',$out)) throw new InvalidArgumentException('Enter a three-letter currency code for '.$label.'.');
        }
        if ($type==='datetime-local') { $d=ygsnLocalDate($v,'Y-m-d\\TH:i',$tz,$label); $out=$d?$d->setTimezone($utc)->format('Y-m-d H:i:s'):null; }
        if ($type==='date') { ygsnLocalDate($v,'Y-m-d',$tz,$label); }
        if ($type==='time') { ygsnLocalDate($v,'H:i',$tz,$label); }
        if ($out==='') $out=null;
        if ($section==='Confidential — YMR only') $priv[$k]=$out; else $pub[$k]=$out;
    }
    if (!$pub['title'] || !$pub['port_id'] || !$pub['surveyors_required']) throw new InvalidArgumentException('Title, port and at least one required surveyor are mandatory.');
    $q=$db->prepare('SELECT port_name,country FROM ports WHERE id=?');$q->execute([$pub['port_id']]);$p=$q->fetch(PDO::FETCH_ASSOC);
    if (!$p || !trim((string)$p['country'])) throw new InvalidArgumentException('Choose a port with a country in Admin Controls.');
    $code=ygsnCountryCode($p['country']); if (!$code) throw new InvalidArgumentException('Country not recognized: '.$p['country'].'. Correct the port country in Admin Controls.');
    $pub['country_code']=$code;$pub['country_name']=$p['country'];$pub['port_name']=$p['port_name'];
    $types=$src['survey_type_ids']??[];
    if (!is_array($types)||count($types)>100) throw new InvalidArgumentException('Invalid survey types.');
    $ids=[];foreach($types as $id){if (!is_scalar($id)||!ctype_digit((string)$id)||(float)$id>2147483647||(int)$id<1)throw new InvalidArgumentException('Invalid survey type.');$ids[]=(int)$id;}
    $ids=array_values(array_unique($ids));
    if ($ids){$q=$db->prepare('SELECT COUNT(*) FROM survey_types WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')');$q->execute($ids);if((int)$q->fetchColumn()!==count($ids))throw new InvalidArgumentException('A survey type no longer exists.');}
    if ($priv['linked_survey_id']!==null){$q=$db->prepare('SELECT 1 FROM surveys WHERE id=?');$q->execute([$priv['linked_survey_id']]);if(!$q->fetchColumn())throw new InvalidArgumentException('Linked survey does not exist.');}
    foreach(['client_quote','internal_budget'] as $k) if ($priv[$k]!==null && !$priv[$k.'_currency']) throw new InvalidArgumentException('Enter the currency for '.$k.'.');
    if ($pub['attendance_time_local'] && !$pub['attendance_date_local']) throw new InvalidArgumentException('Attendance time requires a date.');
    if ($publish){
        if (!$ids || !$pub['scope_of_work'] || !$pub['payment_terms'] || !$pub['bid_deadline_utc'] || !$pub['attendance_date_local']) throw new InvalidArgumentException('Publishing requires survey type, scope, payment terms, attendance date and bidding deadline.');
        if ($pub['bid_deadline_utc']<=gmdate('Y-m-d H:i:s')) throw new InvalidArgumentException('Bidding deadline must be in the future.');
        $attendance=ygsnLocalDate($pub['attendance_date_local'].'T'.($pub['attendance_time_local']?:'23:59'),'Y-m-d\\TH:i',$tz,'attendance');
        if ($pub['bid_deadline_utc'] >= $attendance->setTimezone($utc)->format('Y-m-d H:i:s')) throw new InvalidArgumentException('Bidding must close before attendance (or before the end of the attendance date if time is TBC).');
        if ($pub['report_deadline_utc'] && $pub['report_deadline_utc'] <= $attendance->setTimezone($utc)->format('Y-m-d H:i:s') && $pub['attendance_time_local']) throw new InvalidArgumentException('Report deadline must follow attendance.');
        if ($pub['attendance_flexibility']==='fixed' && !$pub['attendance_time_local']) throw new InvalidArgumentException('Fixed attendance requires a time.');
        if ($pub['show_budget']==='1' && $pub['indicative_budget']===null) throw new InvalidArgumentException('Enter an indicative budget or turn off its visibility.');
    }
    return [$pub,$priv,$ids];
}
function ygsnEvent(PDO $db,int $id,int $uid,string $action,?string $from,string $to): void {
    $db->prepare('INSERT INTO ygsn_opportunity_events (opportunity_id,actor_user_id,action,previous_status,new_status,occurred_at_utc) VALUES (?,?,?,?,?,UTC_TIMESTAMP())')->execute([$id,$uid,$action,$from,$to]);
}
function ygsnInsert(PDO $db,string $table,array $values): void {
    $db->prepare('INSERT INTO '.$table.' ('.implode(',',array_keys($values)).') VALUES ('.implode(',',array_fill(0,count($values),'?')).')')->execute(array_values($values));
}
function ygsnSave(PDO $db,array $src,int $uid,int $id,bool $publish): int {
    [$pub,$priv,$ids]=ygsnValidate($db,$src,$publish);$new=$publish?'open':'draft';$now=gmdate('Y-m-d H:i:s');
    $db->beginTransaction();
    try {
        $old=null;
        if ($id){
            $q=$db->prepare('SELECT status,updated_at_utc FROM ygsn_opportunities WHERE id=? FOR UPDATE');$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);
            if (!$r||$r['status']!=='draft'||$r['updated_at_utc']!==ygsnInput($src,'version'))throw new InvalidArgumentException('Draft changed or is no longer editable. Reload it.');
            $old=$r['status']; // advance timestamp even when edits arrive within the same second
            if ($now <= $r['updated_at_utc']) $now=gmdate('Y-m-d H:i:s',strtotime($r['updated_at_utc'].' UTC')+1);
            $values=$pub+['status'=>$new,'updated_by'=>$uid,'updated_at_utc'=>$now,'published_at_utc'=>$publish?gmdate('Y-m-d H:i:s'):null];
            $db->prepare('UPDATE ygsn_opportunities SET '.implode(',',array_map(fn($k)=>$k.'=?',array_keys($values))).' WHERE id=?')->execute([...array_values($values),$id]);
            $db->prepare('DELETE FROM ygsn_opportunity_types WHERE opportunity_id=?')->execute([$id]);
            $db->prepare('DELETE FROM ygsn_opportunity_private WHERE opportunity_id=?')->execute([$id]);
        } else {
            $ref='YMR-OPP-'.gmdate('Y').'-'.strtoupper(bin2hex(random_bytes(6)));
            ygsnInsert($db,'ygsn_opportunities',$pub+['reference_code'=>$ref,'status'=>$new,'created_by'=>$uid,'updated_by'=>$uid,'created_at_utc'=>$now,'updated_at_utc'=>$now,'published_at_utc'=>$publish?$now:null]);$id=(int)$db->lastInsertId();
        }
        foreach($ids as $tid) ygsnInsert($db,'ygsn_opportunity_types',['opportunity_id'=>$id,'survey_type_id'=>$tid]);
        ygsnInsert($db,'ygsn_opportunity_private',['opportunity_id'=>$id]+$priv);
        ygsnEvent($db,$id,$uid,$publish?'publish':($old?'edit':'create'),$old,$new);$db->commit();return $id;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function ygsnTransition(PDO $db,int $id,int $uid,string $to): void {
    $db->beginTransaction();try{
        $q=$db->prepare('SELECT status FROM ygsn_opportunities WHERE id=? FOR UPDATE');$q->execute([$id]);$old=$q->fetchColumn();
        $allowed=['draft'=>['cancelled'],'open'=>['closed','cancelled'],'closed'=>['under_evaluation','cancelled'],'under_evaluation'=>['cancelled']];
        if (!in_array($to,$allowed[$old]??[],true))throw new InvalidArgumentException('This status change is not allowed.');
        $db->prepare('UPDATE ygsn_opportunities SET status=?,updated_by=?,updated_at_utc=UTC_TIMESTAMP() WHERE id=?')->execute([$to,$uid,$id]);ygsnEvent($db,$id,$uid,'status_change',$old,$to);$db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
