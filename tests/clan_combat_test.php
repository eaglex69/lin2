<?php
define('PROTECTOR',1);
require __DIR__.'/../inc/clan_combat.php';
function cc_check($ok,$msg) { if (!$ok) { fwrite(STDERR,"FAIL: $msg\n"); exit(1); } }
$state=array('lider'=>'Leader','zam'=>'Deputy','point'=>2,'col'=>10,'patt'=>3,'matt'=>5,'pdef'=>7,'mdef'=>9);
$affected=0; $queries=array(); $failed=false;
function mysql_real_escape_string($v) { return addslashes($v); }
function mysql_fetch_assoc($r) { return isset($r['row']) ? $r['row'] : false; }
function mysql_affected_rows() { return $GLOBALS['affected']; }
function mysql_query($sql) {
 global $state,$queries,$affected,$failed;
 $queries[]=$sql; $affected=0;
 if ($failed) return false;
 if (strpos($sql,'SELECT `patt`,`matt`,`pdef`,`mdef`')===0) return array('row'=>strpos($sql,"'Leader'")!==false ? $state : false);
 if (strpos($sql,'UPDATE `clan`')===0) {
    preg_match("/`col`=`col`-`(patt|matt|pdef|mdef)`.*WHERE `lider`='([^']+)' AND \\(`lider`='([^']+)' OR `zam`='([^']+)'\\)/",$sql,$m);
    if (!$m) throw new Exception('Unexpected update '.$sql);
    $k=$m[1]; if ($state['lider']===$m[2] && ($state['lider']===$m[3] || $state['zam']===$m[4]) && $state['point']>0 && $state[$k]>=0 && $state[$k]<100 && $state['col'] >= $state[$k]) { $state['col']-=$state[$k]; $state['point']--; $state[$k]++; $affected=1; }
    return true;
 }
 throw new Exception('Unexpected SQL '.$sql);
}
$base=array('clan'=>'Leader','klas'=>'wizard','patt'=>1000,'matt'=>200,'pdef'=>100,'mdef'=>50,'hp'=>120);
$derived=clan_combat_stats($base);
cc_check(abs($derived['patt']-1030)<0.001 && abs($derived['matt']-210)<0.001 && abs($derived['pdef']-107)<0.001 && abs($derived['mdef']-54.5)<0.001, 'four independently boosted stats');
cc_check($base['patt']===1000 && $base['hp']===120 && $derived['hp']===120,'base record and noncombat stats untouched');
cc_check(clan_combat_stats(array_merge($base,array('clan'=>'')))['patt']===1000.0,'clanless unchanged');
cc_check(clan_combat_stats(array_merge($base,array('clan'=>'Absent')))['patt']===1000.0,'missing clan unchanged');
cc_check(clan_apply_stats($base,array('patt'=>300,'pdef'=>-10))['patt']===2000.0,'percent bounded');
cc_check(abs(clan_skill_damage(100,$base,array('matt'=>20))-120)<0.0001 && abs(clan_skill_damage(100,array('klas'=>'fighert'),array('patt'=>10))-110)<0.0001,'old pvp skill uses caster bonus');
cc_check(clan_boss_counter_damage(100,array())===100.0 && clan_boss_counter_damage(100,array('pdef'=>100))===50.0,'boss protection');
cc_check(!clan_skill_upgrade('Leader','Member','patt') && $state['point']===2, 'ordinary member denied');
cc_check(!clan_skill_upgrade('Other','Leader','patt') && $state['point']===2, 'other clan denied');
cc_check(!clan_skill_upgrade('Leader','Leader','patt`=100') && $state['point']===2, 'stat allowlist');
cc_check(clan_skill_upgrade('Leader','Deputy','patt') && $state['patt']===4 && $state['col']===7 && $state['point']===1, 'deputy purchase');
cc_check(clan_skill_upgrade('Leader','Leader','matt') && $state['matt']===6 && $state['col']===2 && $state['point']===0, 'leader purchase');
cc_check(!clan_skill_upgrade('Leader','Leader','pdef'), 'no points and funds rejected');
$state['point']=2; $state['col']=100; $state['zam']='NewDeputy';
cc_check(!clan_skill_upgrade('Leader','Deputy','patt'), 'removed deputy immediately loses permission');
$failed=true; cc_check(!clan_skill_upgrade('Leader','Leader','patt'), 'database failure denied');
foreach (array('battle.php','fight.php','avtoboi.php','okar.php','ok.php','combat.php','pk.php','zamok.php','pers.php','inc/wboss.php') as $file) {
 $src=file_get_contents(__DIR__.'/../'.$file);
 cc_check(strpos($src,'clan_combat')!==false || strpos($src,'clan_apply_stats')!==false, 'integration '.$file);
}
$auto=file_get_contents(__DIR__.'/../avtoboi.php');
cc_check(strpos($auto,'boi_uron_po_mobu($combat_stats, $mob')!==false && strpos($auto,'boi_uron_po_igroku($combat_stats, $mob')!==false,'auto uses clan for attack and defence');
foreach (array('combat.php','pk.php') as $file) { $text=file_get_contents(__DIR__.'/../'.$file); cc_check(strpos($text,'clan_skill_damage($mag[\'uron\'], $udata, $heroBonuses)')!==false && strpos($text,'clan_skill_damage($mag[\'uron\'], $he, $enemyBonuses)')!==false,'both players skill damage '.$file); }
$boss=file_get_contents(__DIR__.'/../inc/wboss.php'); cc_check(strpos($boss,'clan_boss_counter_damage($sdacha, $clanBonuses)')!==false && strpos($boss,"$"."combatStats['matt']")!==false,'boss attack and defence integration');
$home=file_get_contents(__DIR__.'/../home.php');
cc_check(strpos($home,'hash_equals($_SESSION[\'clan_skill_token\']')!==false && strpos($home,"clan_skill_upgrade(\$udata['clan'], \$log, \$stat)")!==false,'post token and guarded upgrade');
echo "Clan combat and skill permissions tests passed\n";
