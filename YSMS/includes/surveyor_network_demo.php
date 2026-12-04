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
            'public_instructions'=>['Special instructions (internal for now)','textarea',3000,''],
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
            'show_budget'=>['Display indicative budget (reserved, inactive)','bool',0,'0'],
            'show_bid_count'=>['Display bid count (reserved, inactive)','bool',0,'0'],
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
function ygsnValidate(array $src,bool $publish): array {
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
    $p=null;foreach(ygsnDemoPorts() as $port) if ($port['id']===$pub['port_id']) {$p=$port;break;}
    if (!$p || !trim((string)$p['country'])) throw new InvalidArgumentException('Choose a demonstration port.');
    $code=ygsnCountryCode($p['country']); if (!$code) throw new InvalidArgumentException('Country not recognized: '.$p['country'].'. Choose another demonstration port.');
    $pub['country_code']=$code;$pub['country_name']=$p['country'];$pub['port_name']=$p['port_name'];
    $types=$src['survey_type_ids']??[];
    if (!is_array($types)||count($types)>100) throw new InvalidArgumentException('Invalid survey types.');
    $ids=[];foreach($types as $id){if (!is_scalar($id)||!ctype_digit((string)$id)||(float)$id>2147483647||(int)$id<1)throw new InvalidArgumentException('Invalid survey type.');$ids[]=(int)$id;}
    $ids=array_values(array_unique($ids));
    if (array_diff($ids,array_column(ygsnDemoTypes(),'id'))) throw new InvalidArgumentException('Choose a valid demonstration survey type.');
    // Linked survey IDs are fictional in this prototype; never look up real records.
    foreach(['client_quote','internal_budget'] as $k) if ($priv[$k]!==null && !$priv[$k.'_currency']) throw new InvalidArgumentException('Enter the currency for '.$k.'.');
    if ($pub['attendance_time_local'] && !$pub['attendance_date_local']) throw new InvalidArgumentException('Attendance time requires a date.');
    if ($publish){
        if (!$ids || !$pub['bid_deadline_utc'] || !$pub['attendance_date_local']) throw new InvalidArgumentException('Publishing requires survey type, attendance date and bidding deadline.');
        if ($pub['bid_deadline_utc']<=gmdate('Y-m-d H:i:s')) throw new InvalidArgumentException('Bidding deadline must be in the future.');
        $attendance=ygsnLocalDate($pub['attendance_date_local'].'T'.($pub['attendance_time_local']?:'23:59'),'Y-m-d\\TH:i',$tz,'attendance');
        if ($pub['bid_deadline_utc'] >= $attendance->setTimezone($utc)->format('Y-m-d H:i:s')) throw new InvalidArgumentException('Bidding must close before attendance (or before the end of the attendance date if time is TBC).');
        if ($pub['report_deadline_utc'] && $pub['report_deadline_utc'] <= $attendance->setTimezone($utc)->format('Y-m-d H:i:s') && $pub['attendance_time_local']) throw new InvalidArgumentException('Report deadline must follow attendance.');
        if ($pub['attendance_flexibility']==='fixed' && !$pub['attendance_time_local']) throw new InvalidArgumentException('Fixed attendance requires a time.');
    }
    return [$pub,$priv,$ids];
}

// Temporary mock master data. No connection to YSMS operational tables.
function ygsnDemoPorts(): array {
    $ports=[['India','Mumbai (Nhava Sheva/JNPT)'],['India','Visakhapatnam Port'],['Singapore','Port of Singapore'],['United Arab Emirates','Port of Fujairah'],['Netherlands','Port of Rotterdam'],['United States','Port of Houston'],['China','Shanghai Port'],['South Africa','Port of Durban'],['Brazil','Port of Santos']];
    return array_map(fn($i,$p)=>['id'=>$i+1,'country'=>$p[0],'port_name'=>$p[1]],array_keys($ports),$ports);
}
function ygsnDemoTypes(): array {
    return array_map(fn($i,$name)=>['id'=>$i+1,'type_name'=>$name],range(0,5),['Bunker Quantity Survey','Draft Survey','Cargo Survey','On-Hire Condition Survey','Off-Hire Condition Survey','Other Survey']);
}
// Keep demo storage outside Apache's document root. Do not deploy these files.
function ygsnDemoDirectory(): string {
    $root=realpath($_SERVER['DOCUMENT_ROOT']??'');
    if (!$root || dirname($root)===$root) throw new RuntimeException('Invalid document root');
    $dir=dirname($root).DIRECTORY_SEPARATOR.'ymr_ygsn_local_demo';
    if (!is_dir($dir) && !@mkdir($dir,0700) && !is_dir($dir)) throw new RuntimeException('Cannot create demo directory');
    if (realpath($dir)!==$dir || !is_writable($dir)) throw new RuntimeException('Demo directory unavailable');
    return $dir;
}
function ygsnDemoAccess(?callable $change=null): array {
    $dir=ygsnDemoDirectory();$path=$dir.DIRECTORY_SEPARATOR.'opportunities.json';
    $lock=fopen($dir.DIRECTORY_SEPARATOR.'opportunities.lock','c+b');
    if (!$lock) throw new RuntimeException('Demo lock unavailable');
    $tmp=null;
    try {
        if (!flock($lock,$change===null?LOCK_SH:LOCK_EX)) throw new RuntimeException('Cannot lock demo store');
        $state=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):['next_id'=>1,'jobs'=>[],'events'=>[]];
        if (!is_array($state)||!isset($state['next_id'],$state['jobs'],$state['events'])) throw new RuntimeException('Invalid demo data');
        if ($change!==null) {
            $change($state);
            $json=json_encode($state,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            $tmp=tempnam($dir,'ygsn_');if ($tmp===false||file_put_contents($tmp,$json)!==strlen($json)||!rename($tmp,$path)) throw new RuntimeException('Unable to save demo data');
            $tmp=null;
        }
        return $state;
    } finally {if(is_string($tmp)&&is_file($tmp))@unlink($tmp);flock($lock,LOCK_UN);fclose($lock);}
}
function ygsnDemoRead(): array {return ygsnDemoAccess();}
function ygsnDemoSave(array $src,int $uid,int $id,bool $publish): int {
    [$pub,$priv,$ids]=ygsnValidate($src,$publish);$status=$publish?'open':'draft';
    ygsnDemoAccess(function (&$state) use ($src,$uid,&$id,$publish,$pub,$priv,$ids,$status) {
        $now=gmdate('Y-m-d H:i:s');$old=null;
        if ($id) {
            $old=$state['jobs'][(string)$id]['public']??null;
            if (!$old||$old['status']!=='draft'||$old['updated_at_utc']!==ygsnInput($src,'version')) throw new InvalidArgumentException('Draft changed or is no longer editable. Reload it.');
            if ($now<=$old['updated_at_utc'])$now=gmdate('Y-m-d H:i:s',strtotime($old['updated_at_utc'].' UTC')+1);
        } else {$id=$state['next_id']++;}
        $state['jobs'][(string)$id]=['public'=>$pub+['id'=>$id,'reference_code'=>$old['reference_code']??('DEMO-YMR-'.str_pad((string)$id,5,'0',STR_PAD_LEFT)),'status'=>$status,'created_at_utc'=>$old['created_at_utc']??$now,'updated_at_utc'=>$now,'published_at_utc'=>$publish?gmdate('Y-m-d H:i:s'):null],'private'=>$priv,'types'=>$ids];
        $state['events'][]=['id'=>$id,'actor'=>$uid,'action'=>$publish?'publish':($old?'edit':'create'),'at'=>gmdate('c')];
    });return $id;
}
function ygsnDemoTransition(int $id,int $uid,string $to): void {
    ygsnDemoAccess(function (&$state) use ($id,$uid,$to) {
        $old=$state['jobs'][(string)$id]['public']['status']??'';
        $allowed=['draft'=>['cancelled'],'open'=>['closed','cancelled'],'closed'=>['under_evaluation','cancelled'],'under_evaluation'=>['cancelled']];
        if (!in_array($to,$allowed[$old]??[],true)) throw new InvalidArgumentException('This status change is not allowed.');
        $state['jobs'][(string)$id]['public']['status']=$to;
        $state['jobs'][(string)$id]['public']['updated_at_utc']=gmdate('Y-m-d H:i:s');
        $state['events'][]=['id'=>$id,'actor'=>$uid,'action'=>$old.' -> '.$to,'at'=>gmdate('c')];
    });
}

// Explicit seven-field projection for the prototype. Never return the stored
// job['public'] array directly: that legacy key contains internal fields too.
// This helper returns display strings, not raw records or confidential data.
function ygsnSurveyorListing(array $record, array $typeIds, bool $preview = false): array {
    $names = [];
    foreach (ygsnDemoTypes() as $type) {
        if (in_array((int)$type['id'], $typeIds, true)) $names[] = $type['type_name'];
    }
    $tz = new DateTimeZone($record['local_timezone']);
    $attendance = 'Not specified';
    if (!empty($record['attendance_date_local'])) {
        $date = new DateTimeImmutable($record['attendance_date_local'], $tz);
        $attendance = $date->format('d M Y');
        if (!empty($record['attendance_time_local'])) {
            $dateTime = new DateTimeImmutable($record['attendance_date_local'].' '. $record['attendance_time_local'], $tz);
            $attendance = $dateTime->format('d M Y, H:i T (P)');
        } else {
            $attendance .= ' — time TBC ('.$tz->getName().')';
        }
    }
    $deadline = !empty($record['bid_deadline_utc'])
        ? (new DateTimeImmutable($record['bid_deadline_utc'], new DateTimeZone('UTC')))->setTimezone($tz)->format('d M Y, H:i T (P)')
        : 'Not specified';
    $status = $preview ? 'open' : ($record['status'] ?? 'draft');
    if (!$preview && $status === 'open' && ($record['bid_deadline_utc'] ?? '') <= gmdate('Y-m-d H:i:s')) $status = 'expired';
    $labels = ['open'=>'Open for bidding','draft'=>'Draft','closed'=>'Closed for bidding','expired'=>'Bidding expired','under_evaluation'=>'Under evaluation','cancelled'=>'Cancelled','awarded'=>'Awarded'];
    return [
        'Assignment reference' => $record['reference_code'] ?? 'Automatically assigned on first save',
        'Survey type' => $names ? implode(' + ', $names) : 'Not selected',
        'Country' => $record['country_name'] ?? 'Not specified',
        'Port' => $record['port_name'] ?? 'Not specified',
        'Expected attendance' => $attendance,
        'Bidding deadline' => $deadline,
        'Status' => $labels[$status] ?? 'Unavailable',
    ];
}
