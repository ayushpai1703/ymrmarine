<?php
require __DIR__.'/includes/admin_context.php';
csrf_require();
header('Cache-Control: private, no-store');
require_once __DIR__.'/includes/surveyor_network_demo.php';
$uid=(int)$_SESSION['user_id'];$error='';$preview=null;$row=[];$selected=[];$list=[];$ready=true;
$ports=[];$types=[];$catalogReady=true;$legacyDraft=false;
$id=max(0,(int)($_GET['id']??0));$editing=isset($_GET['new']);$version='';
try {
    if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
        $action=ygsnInput($_POST,'action');$id=(int)ygsnInput($_POST,'id','0');
        if ($id<0) throw new InvalidArgumentException('Invalid opportunity.');
        if (in_array($action,['save','publish','preview'],true)) {
            $editing=true;$row=$_POST;$version=ygsnInput($_POST,'version');
            $selected=is_array($_POST['survey_type_ids']??null)?array_map('intval',array_filter($_POST['survey_type_ids'],'is_scalar')):[];
            if ($action==='preview') {
                [$preview,,$selected]=ygsnValidate($_POST,false);
                if ($id) {
                    $existing=ygsnDemoRead()['jobs'][(string)$id]['public']??null;
                    if (!$existing || $existing['status']!=='draft') throw new InvalidArgumentException('Draft is no longer editable. Reload it.');
                    $preview['reference_code']=$existing['reference_code'];
                }
            }
            else {
                $saved=ygsnDemoSave($_POST,$uid,$id,$action==='publish');
                $_SESSION['ygsn_notice']=$action==='publish'?'Opportunity published.':'Draft saved.';
                header('Location: surveyor_network.php?id='.$saved,true,303);exit;
            }
        } elseif ($action==='transition') {
            ygsnDemoTransition($id,$uid,ygsnInput($_POST,'to'));
            $_SESSION['ygsn_notice']='Opportunity status updated.';header('Location: surveyor_network.php?id='.$id,true,303);exit;
        } else throw new InvalidArgumentException('Unknown action.');
    } elseif ($id) {
        $job=ygsnDemoRead()['jobs'][(string)$id]??null;
        if (!$job) throw new InvalidArgumentException('Opportunity not found.');
        $row=$job['public']+$job['private'];$selected=$job['types'];
        $version=$row['updated_at_utc'];$editing=$row['status']==='draft';
        if (!$editing) $preview=$job['public'];
        $legacyDraft=$editing && !isset($row['survey_type_names']);
        $tz=new DateTimeZone($row['local_timezone']);foreach(['bid_deadline_utc','report_deadline_utc'] as $k) if (!empty($row[$k])) $row[$k]=(new DateTimeImmutable($row[$k],new DateTimeZone('UTC')))->setTimezone($tz)->format('Y-m-d\TH:i');
        if (!empty($row['attendance_time_local'])) $row['attendance_time_local']=substr($row['attendance_time_local'],0,5);
    }
} catch (InvalidArgumentException $e) {$error=$e->getMessage();}
catch (Throwable $e) {error_log('YGSN: '.$e->getMessage());$error='Unable to load or save opportunities. Check the PHP error log.';$ready=false;}
if ($ready) try {
    $counts=['total'=>0,'drafts'=>0,'active'=>0,'review'=>0];$now=gmdate('Y-m-d H:i:s');
    foreach (ygsnDemoRead()['jobs'] as $job) {
        $r=$job['public'];$r['display_status']=$r['status']==='open'&&$r['bid_deadline_utc']<=$now?'expired':$r['status'];
        $counts['total']++;if($r['status']==='draft')$counts['drafts']++;
        if($r['display_status']==='open')$counts['active']++;
        if(in_array($r['display_status'],['closed','expired','under_evaluation'],true))$counts['review']++;
        $list[]=$r;
    }
    usort($list,fn($a,$b)=>$b['id']<=>$a['id']);$list=array_slice($list,0,200);
} catch(Throwable $e){error_log('YGSN list: '.$e->getMessage());$error='Unable to load opportunities.';$ready=false;}
if ($ready && $editing) {
    try {
        ['ports' => $ports, 'types' => $types] = ygsnCatalog();
        if ($legacyDraft) {
            $oldTypes = ygsnSurveyTypeNames($row, $selected);
            $selected = [];
            foreach ($types as $type) {
                if (in_array($type['type_name'], $oldTypes, true)) $selected[] = (int)$type['id'];
            }

            $row['port_id'] = null;
            foreach ($ports as $port) {
                if ($port['country'] === $row['country_name'] && $port['port_name'] === $row['port_name']) {
                    $row['port_id'] = $port['id'];
                    break;
                }
            }
            if (!$row['port_id'] || count($selected) !== count($oldTypes)) {
                $error = 'This draft uses earlier catalog entries. Review the port and survey types before saving.';
            }
        }
    } catch (Throwable $e) {
        error_log('YGSN catalog: '.$e->getMessage());
        $error = 'The survey catalog is temporarily unavailable.';
        $catalogReady = false;
    }
}
$notice=$_SESSION['ygsn_notice']??'';unset($_SESSION['ygsn_notice']);
$page_title='Opportunities'; include $adminShell.'/includes/header.php';
$sectionIcons=['Assignment information'=>'fa-ship','Scheduling (all entered times are local to the selected time zone)'=>'fa-calendar-days','Technical specifications'=>'fa-clipboard-check','Commercial terms'=>'fa-coins','Bidding configuration'=>'fa-gavel','Confidential — YMR only'=>'fa-lock'];
?>
<link rel="stylesheet" href="<?= $inYsms ? '../ygsn/' : '' ?>assets/css/ygsn_admin.css?v=<?=filemtime(__DIR__.'/assets/css/ygsn_admin.css')?>">
<div class="scroll-content ygsn-network" data-testid="ygsn-page">
<?php $back_url='';$page_testid='surveyor-network';include $adminShell.'/includes/top_app_bar.php'; ?>
<main class="yg-admin">
<header class="ya-hero"><div class="ya-heading"><h1><?= ygsnH($page_title) ?></h1><p>Manage outsourced survey opportunities and monitor bidding activity.</p></div><?php if($ready):?><a href="surveyor_network.php?new=1" class="ya-create"><i class="fa-solid fa-plus"></i> Create opportunity</a><?php endif;?></header>
<?php if ($inYsms): ?>
<?php include __DIR__.'/includes/admin_network_tabs.php'; ?>
<?php endif; ?>
<?php if($error):?><div class="alert alert-danger" role="alert"><?=ygsnH($error)?></div><?php endif;?>
<?php if($notice):?><div class="alert alert-success" role="status"><?=ygsnH($notice)?></div><?php endif;?>
<?php if($ready):?>
<div class="ya-stats"><?php foreach(['total'=>['All opportunities','fa-layer-group','navy'],'active'=>['Open jobs','fa-globe','teal'],'drafts'=>['Drafts','fa-file-pen','slate'],'review'=>['Closed / review','fa-clock','amber']] as $k=>[$label,$icon,$tone]):?><div class="ya-stat"><span class="ya-icon ya-<?=$tone?>"><i class="fa-solid <?=$icon?>"></i></span><div><div class="ya-stat-label"><?=ygsnH($label)?></div><strong><?=(int)($counts[$k]??0)?></strong></div></div><?php endforeach;?></div>
<?php if($editing || $id):?><div class="ya-back-row"><a href="surveyor_network.php" class="ya-back"><i class="fa-solid fa-arrow-left"></i> All opportunities</a><span>Opportunities / <?=$editing?($id?'Edit draft':'Create opportunity'):'Assignment details'?></span></div><?php endif;?>
<?php if($editing && $catalogReady):?>
<form method="post" action="surveyor_network.php" class="ya-form mb-4">
<div class="ya-page-heading"><h2><?=$id?'Edit opportunity':'Create an opportunity'?></h2><p>Configure the assignment and review the seven surveyor-visible fields before publishing.</p></div>
<?=csrf_field()?> <input type="hidden" name="catalog_source" value="ysms"><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="version" value="<?=ygsnH($version)?>">
<div class="ya-info"><i class="fa-solid fa-circle-info"></i><span>Select the port and its actual local time zone. Only seven approved fields are shown to surveyors. Published terms are locked.</span></div>
<?php $step=0;foreach(ygsnFields() as $section=>$fields): $step++;?>
<section class="ya-panel ya-form-panel"><header class="ya-panel-head"><span class="ya-icon <?=str_starts_with($section,'Confidential')?'ya-amber':'ya-teal'?>"><i class="fa-solid <?=$sectionIcons[$section]?>"></i></span><div><div class="ya-overline">SECTION <?=str_pad((string)$step,2,'0',STR_PAD_LEFT)?></div><h3><?=ygsnH($section)?></h3></div><?php if(str_starts_with($section,'Confidential')):?><span class="ya-pill ya-neutral"><i class="fa-solid fa-lock"></i> Admin only</span><?php endif;?></header><div class="ya-form-grid">
<?php foreach($fields as $k=>[$label,$type,$limit,$default]): if(in_array($k,['show_budget','show_bid_count'],true))continue; $v=$row[$k]??($row && array_key_exists($k,$row)?'':$default); if(!is_scalar($v))$v=''; ?>
<div class="ya-field <?=$type==='textarea'?'ya-wide':''?>"><label class="form-label" for="yg-<?=ygsnH($k)?>"><?=ygsnH($label)?></label>
<?php if(in_array($type,['port','timezone','select','bool'],true)):?><select class="form-select" name="<?=ygsnH($k)?>" id="yg-<?=ygsnH($k)?>" <?=in_array($type,['port','timezone'],true)?'required':''?>>
<?php if($type==='port'):?><option value="">Choose a port</option>
<?php
$countryGroups = [];
foreach ($ports as $port) $countryGroups[$port['country']][] = $port;
foreach ($countryGroups as $countryName => $countryPorts): ?>
<optgroup label="<?=ygsnH($countryName)?>">
<?php foreach ($countryPorts as $p): ?>
<option value="<?=(int)$p['id']?>" <?=(string)$v===(string)$p['id']?'selected':''?>><?=ygsnH($p['port_name'])?></option>
<?php endforeach; ?>
</optgroup>
<?php endforeach; ?>
<?php else: if($type==='timezone'):?><option value="">Choose the port's local time zone</option><?php endif; $opts=$type==='timezone'?DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC):($type==='bool'?['0','1']:$limit);foreach($opts as $opt):?><option value="<?=ygsnH($opt)?>" <?=(string)$v===(string)$opt?'selected':''?>><?=ygsnH($type==='bool'?($opt==='1'?'Yes':'No'):($type==='timezone'?$opt:ucfirst(str_replace('_',' ',$opt))))?></option><?php endforeach;endif;?></select>
<?php elseif($type==='textarea'):?><textarea class="form-control" rows="3" maxlength="<?=(int)$limit?>" name="<?=ygsnH($k)?>" id="yg-<?=ygsnH($k)?>"><?=ygsnH($v)?></textarea>
<?php else: $htmlType=in_array($type,['integer','id','decimal','money'],true)?'number':(in_array($type,['date','time','datetime-local'],true)?$type:'text');?><input class="form-control" name="<?=ygsnH($k)?>" id="yg-<?=ygsnH($k)?>" type="<?=$htmlType?>" value="<?=ygsnH($v)?>" <?=$k==='title'||$k==='surveyors_required'?'required':''?> <?=$htmlType==='number'?'min="0" step="'.(in_array($type,['money','decimal'],true)?'0.01':'1').'"':''?> <?=$htmlType==='text'?'maxlength="'.(int)$limit.'"':''?>><?php endif;?></div>
<?php endforeach;?>
<?php if($section==='Assignment information'):?><div class="ya-wide"><div class="form-label">Survey types (select all that apply)</div><div class="ya-type-grid"><?php foreach($types as $t):?><label class="form-check"><input class="form-check-input" type="checkbox" name="survey_type_ids[]" value="<?=(int)$t['id']?>" <?=in_array((int)$t['id'],$selected,true)?'checked':''?>> <?=ygsnH($t['type_name'])?></label><?php endforeach;?></div></div><?php endif;?>
</div></section><?php endforeach;?>
<div class="ya-form-actions"><a class="btn btn-outline-secondary" href="surveyor_network.php">Cancel</a><button class="btn btn-outline-primary" name="action" value="preview" formaction="surveyor_network.php#ygsn-preview">Preview public listing</button><button class="btn btn-secondary" name="action" value="save">Save as draft</button><button class="btn btn-primary" name="action" value="publish" onclick="return confirm('Publish these specifications? Publishing locks these specifications.')">Publish opportunity</button></div>
</form>
<?php endif;?>
<?php if($preview!==null): $publicFields=ygsnSurveyorListing($preview,$selected,$editing); $isOpen=$publicFields['Status']==='Open for bidding';?>
<section class="ya-panel ya-preview" id="ygsn-preview"><header class="ya-panel-head"><span class="ya-icon ya-teal"><i class="fa-solid fa-eye"></i></span><div><div class="ya-overline">SURVEYOR VIEW · 7 APPROVED FIELDS</div><h3>Public listing preview</h3></div><span class="ya-pill ya-neutral">Admin preview</span></header>
<?php if($editing):?><div class="ya-preview-note">Preview after publication. This does not publish anything or reserve a reference number.</div><?php endif;?>
<div class="ya-preview-body"><div class="ya-preview-hero"><div class="ya-preview-top"><span class="ya-ref"><?=ygsnH($publicFields['Assignment reference'])?></span><span class="ya-pill <?=$isOpen?'ya-open':'ya-neutral'?>"><i class="fa-solid fa-circle"></i> <?=ygsnH($publicFields['Status'])?></span></div><div class="ya-overline">SURVEY TYPE</div><h2><?=ygsnH($publicFields['Survey type'])?></h2></div>
<dl class="ya-detail-grid ya-public-grid"><?php foreach(['Country'=>'fa-earth-asia','Port'=>'fa-anchor','Expected attendance'=>'fa-calendar-check','Bidding deadline'=>'fa-clock'] as $label=>$icon):?><div class="ya-data <?=$label==='Bidding deadline'?'ya-deadline':''?>"><dt><i class="fa-solid <?=$icon?>"></i> <?=ygsnH($label)?></dt><dd><?=ygsnH($publicFields[$label])?></dd></div><?php endforeach;?></dl></div></section>
<?php endif;?>
<?php if($id&&!$editing&&!empty($row['status'])):?>
<section class="ya-panel ya-internal"><header class="ya-panel-head"><span class="ya-icon ya-navy"><i class="fa-solid fa-lock"></i></span><div><div class="ya-overline">YMR OPERATIONS · PRIVATE</div><h3>Internal assignment details</h3><p><?=ygsnH($row['reference_code'])?></p></div><span class="ya-pill ya-neutral"><i class="fa-solid fa-lock"></i> Admin only</span></header>
<div class="ya-internal-body"><p class="ya-section-note">Expand a section to review its specifications. Empty fields are clearly marked as not specified.</p>
<?php $n=0;foreach(ygsnFields() as $section=>$fields): $n++;?>
<details class="ya-disclosure" <?=$n<=2?'open':''?>><summary><span class="ya-icon <?=str_starts_with($section,'Confidential')?'ya-amber':'ya-teal'?>"><i class="fa-solid <?=$sectionIcons[$section]?>"></i></span><span><?=ygsnH($section)?></span><i class="fa-solid fa-chevron-down ya-chevron"></i></summary>
<dl class="ya-detail-grid"><?php foreach($fields as $k=>[$label,$type]): if(in_array($k,['show_budget','show_bid_count'],true))continue; $value=$row[$k]??null;if($type==='bool'&&$value!==null)$value=(string)$value==='1'?'Yes':'No';if($k==='port_id')$value=$row['port_name']??$value;if($type==='select'&&$value!==null)$value=ucfirst(str_replace('_',' ',(string)$value));if($type==='datetime-local'&&$value!==null)$value=str_replace('T',' ',(string)$value);$blank=$value===null||$value==='';?><div class="ya-data <?=$type==='textarea'&&!$blank?'ya-wide':''?>"><dt><?=ygsnH($label)?></dt><dd class="<?=$blank?'ya-empty':''?>"><?=ygsnH($blank?'Not specified':$value)?></dd></div><?php endforeach;?></dl></details>
<?php endforeach;?>
<div class="ya-form-actions"><span class="ya-action-label">Assignment actions</span><a class="btn btn-outline-primary" href="surveyor_network_bids.php?assignment=<?=(int)$id?>">Review bids</a><?php foreach((['open'=>['closed','cancelled'],'closed'=>['under_evaluation','cancelled'],'under_evaluation'=>['cancelled']][$row['status']]??[]) as $to):?><form method="post" action="surveyor_network.php"><?=csrf_field()?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="to" value="<?=ygsnH($to)?>"><button class="btn <?=$to==='cancelled'?'btn-outline-danger':'btn-outline-secondary'?>" name="action" value="transition" onclick="return confirm('Change opportunity status?')"><?=ygsnH(['closed'=>'Close bidding','cancelled'=>'Cancel opportunity','under_evaluation'=>'Move to evaluation'][$to]??$to)?></button></form><?php endforeach;?></div></div></section>
<?php elseif($id&&$editing):?><form method="post" action="surveyor_network.php" class="mb-3"><?=csrf_field()?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="to" value="cancelled"><button class="btn btn-outline-danger" name="action" value="transition" onclick="return confirm('Cancel this draft permanently?')">Cancel draft</button></form><?php endif;?>
<section class="ya-panel ya-list"><header class="ya-panel-head"><span class="ya-icon ya-navy"><i class="fa-solid fa-list"></i></span><div><h3>Manage opportunities</h3><p>Latest 200 records</p></div><span class="ya-pill ya-neutral"><?=count($list)?> displayed</span></header><div class="table-responsive ya-table-wrap"><table class="table table-hover align-middle mb-0 ya-table"><thead><tr><th>Reference</th><th>Title</th><th>Country / Port</th><th>Deadline (UTC)</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($list as $r):?><tr><td class="ya-table-ref"><?=ygsnH($r['reference_code'])?></td><td class="ya-table-title"><?=ygsnH($r['title'])?></td><td><strong><?=ygsnH($r['port_name'])?></strong><small><?=ygsnH($r['country_name'])?></small></td><td><?=ygsnH($r['bid_deadline_utc']??'—')?></td><td><span class="ya-pill <?= $r['display_status']==='open'?'ya-open':(in_array($r['display_status'],['expired','closed','under_evaluation'],true)?'ya-review':'ya-neutral')?>"><?=ygsnH(ucfirst(str_replace('_',' ',$r['display_status'])))?></span></td><td><a class="btn btn-sm btn-outline-primary" href="surveyor_network.php?id=<?=(int)$r['id']?>"><?=$r['status']==='draft'?'Edit':'View'?></a></td></tr><?php endforeach;?>
<?php if(!$list):?><tr><td colspan="6" class="text-center text-muted py-4">No opportunities yet. Create your first draft.</td></tr><?php endif;?></tbody></table></div></section>
<?php endif;?></main></div>
<?php if ($inYsms) include $adminShell.'/includes/nav.php'; include $adminShell.'/includes/footer.php'; ?>
