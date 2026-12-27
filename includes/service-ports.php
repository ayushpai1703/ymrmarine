<?php
require_once __DIR__.'/port-regions.php';
if (!isset($portRows,$profiles)) return;
try {
    [$portRows,$profiles] = (static function (): array {
        require_once __DIR__.'/../config/database.php';
        $stmt=getDB()->query('SELECT * FROM cms_service_ports WHERE is_active=1 ORDER BY sort_order,id');
        $rows=$facts=[];
        $decode=static fn($s)=>json_decode($s,true,512,JSON_THROW_ON_ERROR);
        foreach ($stmt as $r) {
            $loc=$decode($r['location_extra']);
            $f=$decode($r['profile_extra']);
            if (!isset($loc['wpi'])) $loc['id']=$r['port_key'];
            $loc['port']=$r['port_name'];
            $loc['country']=$r['country'];
            $loc['region']=ymrPortRegion($r['region']);
            $loc['portPhoto']=ymrPortPhoto($f['directoryPhoto']??'');
            foreach (['lat'=>'latitude','lng'=>'longitude'] as $k=>$col)
                $loc[$k]=$r[$col]===null ? null : (float)$r[$col];
            if ($r['coordinate_url']) $loc['coordinateSourceUrl']=$r['coordinate_url'];
            foreach (['authority'=>'authority','kind'=>'port_type','description'=>'description','source'=>'info_url',
                'cargoSource'=>'cargo_url','cargoBasis'=>'cargo_basis','cargoNote'=>'cargo_note'] as $k=>$col)
                if ($r[$col]!==null && $r[$col]!=='') $f[$k]=$r[$col];
            $f['cargo']=$decode($r['cargo']);
            $facts[$r['port_key']]=$f;
            $rows[]=$loc;
        }
        return [$rows,$facts];
    })();
} catch (Throwable $ex) {
    $portRows=$profiles=[];
    $directoryUnavailable=true;
    error_log('Port directory unavailable: '.$ex->getMessage());
}
