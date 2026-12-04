<?php
// Local-only extension of the existing YGSN demo store. No YSMS user writes.
require_once __DIR__.'/surveyor_network_demo.php';
function ygmLocal(): void {
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) { http_response_code(403); exit('Local prototype only.'); }
    header('Cache-Control: private, no-store');
}
function ygmContact(array $p): array {
    $name=ygsnInput($p,'name'); $email=strtolower(ygsnInput($p,'email')); $phone=ygsnInput($p,'phone');
    if ($name==='' || strlen($name)>150 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254 || !preg_match('/^\+[1-9][0-9]{7,14}$/D',$phone)) throw new InvalidArgumentException('Enter a name, valid email and international phone (e.g. + followed by country code and number).');
    return ['name'=>$name,'email'=>$email,'phone'=>$phone];
}
function ygmAccount(): ?array {
    $id=$_SESSION['ygm_account']??null;
    if (!is_string($id)) return null;
    $row=ygsnDemoRead()['market_accounts'][$id]??null;
    return is_array($row)&&!empty($row['verified_demo']) ? $row : null;
}
function ygmActor(): ?array {
    if (!empty($_SESSION['user_id'])) {
        if (($_SESSION['role']??'')!=='Surveyor') return null;
        // Use the signed-in account ID, never bidder identity supplied by the browser.
        $uid=(int)$_SESSION['user_id'];
        if ($uid<=0) return null;
        $db=getDB();
        $q=$db->prepare('SELECT full_name, email, phone FROM users WHERE id = ? AND role_id = 2 AND status = ? LIMIT 1');
        $q->execute([$uid,'Active']);
        $profile=$q->fetch(PDO::FETCH_ASSOC);
        if (!$profile) return null;
        return ['key'=>'ysms:'.$uid,
            'name'=>trim((string)($profile['full_name']??'')),
            'email'=>trim((string)($profile['email']??'')),
            // Accept common formatting, but never infer a missing country code.
            'phone'=>preg_replace('/[\s().-]+/u','',trim((string)($profile['phone']??'')))??'',
            'existing'=>true];
    }
    $a=ygmAccount();
    return $a ? ['key'=>'demo:'.$a['id'],'name'=>$a['name'],'email'=>$a['email'],'phone'=>$a['phone'],'existing'=>false] : null;
}
function ygmEligible(array $opportunity, array $actor): bool {
    // Verification for this prototype means an active YSMS surveyor account.
    return ($opportunity['eligible_bidders'] ?? 'both') !== 'companies'
        && (empty($opportunity['verified_only']) || ($actor['existing'] ?? false) === true);
}
function ygmOpen(array $r): bool {
    return ($r['status']??'')==='open' && !empty($r['bid_deadline_utc']) && $r['bid_deadline_utc']>gmdate('Y-m-d H:i:s');
}
// Legacy bids (without status/version/history) remain active and readable.
function ygmBidStatus(array $b): string { return ($b['status']??'active')==='withdrawn'?'withdrawn':'active'; }
function ygmBidVersion(array $b): int { return (int)($b['version']??1); }
function ygmBidHistory(array $b): array {
    return $b['history']??[['action'=>'submitted','previous'=>null,'amount'=>$b['amount'],'at'=>$b['at']]];
}
function ygmListings(array $state, array $actor): array {
    $out=[];
    foreach($state['jobs'] as $j) {
        $r=$j['public']; if (!ygmOpen($r)) continue;
        if (!ygmEligible($r, $actor)) continue;
        $bids=[];$own=null;$n=0;
        foreach($state['market_bids']??[] as $b) {
            if ((int)$b['job_id']!==(int)$r['id']) continue;
            $status=ygmBidStatus($b);
            if ($b['actor']===$actor['key']) $own=['status'=>$status,'amount'=>$b['amount'],'version'=>ygmBidVersion($b),'at'=>$b['at'],'updated_at'=>$b['updated_at']??null];
            if ($status!=='active') continue;
            $n++;
            if (($r['bid_visibility']??'sealed')==='anonymous_open') $bids[]=['label'=>'Bidder '.str_pad((string)$n,3,'0',STR_PAD_LEFT),'amount'=>$b['amount']];
        }
        $out[]=['id'=>(int)$r['id'],'code'=>$r['country_code'],'fields'=>ygsnSurveyorListing($r,$j['types']), 'type_ids'=>array_values(array_map('intval',$j['types'])), 'currency'=>$r['currency']??'USD','bids'=>$bids,'own'=>$own,'visibility'=>$r['bid_visibility']??'sealed','count'=>($r['bid_visibility']??'sealed')==='semi_transparent'?$n:null];
    }
    return $out;
}
function ygmBid(array $actor,array $p): void {
    $id=ygsnInput($p,'job_id');$action=ygsnInput($p,'action','bid');$version=ygsnInput($p,'version','0');
    if (!ctype_digit($id)||(int)$id<1||!ctype_digit($version)||!in_array($action,['bid','revise','withdraw','resubmit'],true)) throw new InvalidArgumentException('Invalid bid request.');
    $amount=null;$contact=[];
    if ($action!=='withdraw') {
        $amount=ygsnInput($p,'amount');
        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$amount)||(float)$amount<=0) throw new InvalidArgumentException('Enter a valid positive bid amount.');
        $amount=number_format((float)$amount,2,'.','');
        try { $contact=ygmContact($actor); }
        catch (InvalidArgumentException $e) { throw new InvalidArgumentException('Your account needs a valid name, email and international phone before bidding. Update your profile or contact YMR.'); }
    }
    // Read the opportunity, ownership, version and deadline under the same exclusive lock as the write.
    ygsnDemoAccess(function (&$s) use($actor,$id,$amount,$contact,$action,$version) {
        $r=$s['jobs'][(string)(int)$id]['public']??null;
        if (!$r||!ygmOpen($r)||!ygmEligible($r, $actor)) throw new InvalidArgumentException('Bidding is closed or this job is no longer available.');
        $index=null;
        foreach($s['market_bids']??[] as $i=>$b) {
            if ((int)$b['job_id']===(int)$id && $b['actor']===$actor['key']) {
                if ($index!==null) throw new InvalidArgumentException('Duplicate legacy records. Contact YMR.');
                $index=$i;
            }
        }
        $now=gmdate('c');
        if ($index===null) {
            if ($action!=='bid'||(int)$version!==0) throw new InvalidArgumentException('No existing bid. Refresh the page.');
            $s['market_bids'][]=$contact+['job_id'=>(int)$id,'actor'=>$actor['key'],'amount'=>$amount,'currency'=>$r['currency']??'USD','at'=>$now,'updated_at'=>null,'status'=>'active','version'=>1,'history'=>[['action'=>'submitted','previous'=>null,'amount'=>$amount,'at'=>$now]]];
            return;
        }
        $b=$s['market_bids'][$index];$status=ygmBidStatus($b);
        if ($action==='bid'||(int)$version!==ygmBidVersion($b)) throw new InvalidArgumentException('Your bid has changed or already exists. Review the current bid and try again.');
        if (($action==='resubmit'&&$status!=='withdrawn')||($action!=='resubmit'&&$status!=='active')) throw new InvalidArgumentException('This action is not available for the current bid status.');
        if ($action==='revise' && $amount===$b['amount']) throw new InvalidArgumentException('Enter a different bid amount.');
        $history=ygmBidHistory($b);
        $history[]=['action'=>['revise'=>'revised','withdraw'=>'withdrawn','resubmit'=>'resubmitted'][$action], 'previous'=>$status==='active'?$b['amount']:null,'amount'=>$amount,'at'=>$now];
        // Contact details are snapshots of the authenticated profile, not browser inputs.
        if ($action!=='withdraw') { $b=array_replace($b,$contact);$b['amount']=$amount; }
        $b['status']=$action==='withdraw'?'withdrawn':'active';$b['version']=ygmBidVersion($b)+1;$b['updated_at']=$now;$b['history']=$history;
        $s['market_bids'][$index]=$b;
    });
}
