<?php
require_once __DIR__.'/includes/admin_header.php';
$db=getDB();
$regions=['South Asia','East & Southeast Asia','Middle East','Africa','Oceania','North America','South & Central America','Europe'];
$fields=['port_name'=>'Port name','country'=>'Country','region'=>'Region','latitude'=>'Latitude (−90 to 90)','longitude'=>'Longitude (−180 to 180)',
 'coordinate_url'=>'Coordinate source URL','authority'=>'Port authority or operator','port_type'=>'Port type','description'=>'Port description',
 'info_url'=>'Port information source URL','cargo'=>'Cargo types, separated by commas','cargo_url'=>'Cargo source URL',
 'cargo_basis'=>'Cargo basis','cargo_note'=>'Cargo notes','sort_order'=>'Sort order'];
$limits=['port_name'=>160,'country'=>100,'authority'=>255,'port_type'=>160,'cargo_basis'=>160];
$id=max(0,(int)($_GET['edit']??0));
$old=[];
if ($id) {
    $stmt=$db->prepare('SELECT * FROM cms_service_ports WHERE id=?');
    $stmt->execute([$id]);
    $old=$stmt->fetch();
    if (!$old) { echo '<p>Port unavailable. <a href="ports.php">Return to directory</a></p>'; require __DIR__.'/includes/admin_footer.php'; return; }
}
$v=$old ?: ['is_active'=>1,'sort_order'=>0,'cargo_basis'=>'Published port information'];
$v['cargo']=implode(', ',json_decode($old['cargo']??'[]',true));
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_require();
    try {
        $v=[];
        foreach ($fields as $key=>$label) $v[$key]=trim((string)($_POST[$key]??''));
        $v['is_active']=isset($_POST['is_active'])?1:0;
        $a=$v;
        if ($a['port_name']==='' || $a['country']==='' || !in_array($a['region'],$regions,true))
            throw new InvalidArgumentException('Enter a port, country and supported region.');
        foreach ($limits as $k=>$limit) if (preg_match('/.{'.($limit+1).'}/us',$a[$k])) throw new InvalidArgumentException($fields[$k].' is too long.');
        if (filter_var($a['sort_order'],FILTER_VALIDATE_INT,['options'=>['min_range'=>-2147483648,'max_range'=>2147483647]])===false)
            throw new InvalidArgumentException('Use a whole number for the sort order.');
        if (($a['latitude']==='')!==($a['longitude']==='')) throw new InvalidArgumentException('Enter both coordinates or leave both blank.');
        foreach (['latitude'=>90,'longitude'=>180] as $k=>$max) {
            if ($a[$k]==='') $a[$k]=null;
            elseif (!preg_match('/^-?\d{1,3}(?:\.\d{1,8})?$/D',$a[$k]) || abs((float)$a[$k])>$max)
                throw new InvalidArgumentException('Check '.$k.' and use up to eight decimal places.');
        }
        foreach (['coordinate_url','info_url','cargo_url'] as $k)
            if ($a[$k]!=='' && (!filter_var($a[$k],FILTER_VALIDATE_URL) || !str_starts_with($a[$k],'https://')))
                throw new InvalidArgumentException('Use an HTTPS link for '.$fields[$k].'.');
        $a['cargo']=json_encode(array_values(array_unique(array_filter(array_map('trim',explode(',',$v['cargo'])),'strlen'))),JSON_THROW_ON_ERROR);
        $loc=json_decode($old['location_extra']??'{"aliases":[],"attendanceTypes":[],"coverageStatus":"subject_to_confirmation","source":"YMR CMS"}',true);
        $f=json_decode($old['profile_extra']??'{}',true);
        if (!$id || $a['latitude']!=($old['latitude']??null) || $a['longitude']!=($old['longitude']??null)
            || ($a['latitude']===null)!==($old['latitude']===null) || $a['coordinate_url']!==($old['coordinate_url']??'')) {
            unset($loc['coordinateSource'],$loc['coordinateNote']);
            $loc['coordinateStatus']=$a['latitude']===null?'pending':'cms-reference';
        }
        if ($id && $a['authority']!==($old['authority']??'')) unset($f['authorityRole']);
        if ($id) {
            foreach (['authority','description','info_url','port_type'] as $k) if ($a[$k]!==($old[$k]??'')) unset($f['reviewed']);
            if (json_decode($a['cargo'],true)!==json_decode($old['cargo'],true) || $a['cargo_url']!==($old['cargo_url']??'') || $a['cargo_basis']!==($old['cargo_basis']??'')) unset($f['cargoReviewed']);
        }
        $a['location_extra']=json_encode((object)$loc,JSON_THROW_ON_ERROR);
        $a['profile_extra']=json_encode((object)$f,JSON_THROW_ON_ERROR);
        if (!$id) $a['port_key']='cms-'.bin2hex(random_bytes(12));
        $set=implode(',',array_map(static fn($k)=>$k.'=?',array_keys($a)));
        $values=array_values($a);
        if ($id) $values[]=$id;
        $db->prepare(($id?'UPDATE':'INSERT INTO').' cms_service_ports SET '.$set.($id?' WHERE id=?':''))->execute($values);
        flash('success','Port saved.');
        redirect('ports.php');
        exit;
    } catch (InvalidArgumentException $ex) { $error=$ex->getMessage(); }
    catch (Throwable $ex) {
        error_log('Port save: '.$ex->getMessage());
        $error=$ex->getCode()==='23000'?'Check for a duplicate port in this country.':'Save failed. Check the server log.';
    }
}
$all=$db->query('SELECT id,port_name,country,region,latitude,longitude,is_active FROM cms_service_ports ORDER BY region,country,port_name')->fetchAll();
?>
<div class="card">
<div class="card-title"><?= $id?'Edit port':'Add port' ?> <a class="btn btn-secondary" href="#directory">Browse ports</a></div>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif ?>
<p>Leave both coordinates blank for an unmapped port. Use decimal degrees. Confirm the sources when editing details.</p>
<form method="post" action="ports.php<?= $id?'?edit='.$id:'' ?>">
<?= csrf_field() ?>
<div class="form-grid">
<?php foreach ($fields as $k=>$label): ?>
<div class="form-group"><label for="p-<?= $k ?>"><?= e($label) ?></label>
<?php if ($k==='region'): ?>
<select id="p-region" name="region" required><option value="">Select region</option>
<?php foreach ($regions as $reg): ?><option <?= ($v[$k]??'')===$reg?'selected':'' ?>><?= e($reg) ?></option><?php endforeach ?>
</select>
<?php elseif (in_array($k,['description','cargo_note','cargo'],true)): ?>
<textarea id="p-<?= $k ?>" name="<?= $k ?>" rows="3"><?= e($v[$k]??'') ?></textarea>
<?php else: ?>
<input id="p-<?= $k ?>" name="<?= $k ?>" type="<?= str_ends_with($k,'_url')?'url':($k==='sort_order'?'number':'text') ?>" value="<?= e((string)($v[$k]??'')) ?>" maxlength="<?= $limits[$k]??2048 ?>" <?= in_array($k,['port_name','country','sort_order'])?'required':'' ?> <?= $k==='country'?'list="countries"':'' ?>>
<?php endif ?>
</div>
<?php endforeach ?>
</div>
<datalist id="countries"><?php foreach (array_unique(array_column($all,'country')) as $c): ?><option value="<?= e($c) ?>"></option><?php endforeach ?></datalist>
<p>Keep “WPI cargo facilities” for facility evidence. Use “Published port information” for documented cargo handled.</p>
<label><input type="checkbox" name="is_active" <?= $v['is_active']?'checked':'' ?>> Active</label>
<button class="btn" type="submit">Save port</button> <a href="ports.php">Cancel</a>
</form></div>
<div class="card" id="directory"><div class="card-title">Service ports (<?= count($all) ?>)</div>
<div class="table-wrap"><table><thead><tr><th>Port</th><th>Country</th><th>Region</th><th>Coordinates</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($all as $r): ?>
<tr><td><?= e($r['port_name']) ?></td><td><?= e($r['country']) ?></td><td><?= e($r['region']) ?></td>
<td><?= $r['latitude']===null?'Pending':e($r['latitude'].', '.$r['longitude']) ?></td>
<td><?= $r['is_active']?'Active':'Hidden' ?></td><td><a class="btn btn-sm-action btn-secondary" href="?edit=<?= (int)$r['id'] ?>">Edit</a></td></tr>
<?php endforeach ?>
</tbody></table></div></div>
<?php require __DIR__.'/includes/admin_footer.php'; ?>
