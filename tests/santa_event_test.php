<?php
define('PROTECTOR',1);
function boi_uron_po_mobu($p,$m) {return 20;}
function boi_uron_po_igroku($p,$m) {return 7;}
function clan_combat_stats($p) {return $p;}
require __DIR__.'/../inc/santa_event.php';
function ck($condition,$message) { if (!$condition) {fwrite(STDERR,"FAIL: $message\n");exit(1);} }
$player=array('id'=>1,'klas'=>'fighert','patt'=>30,'matt'=>10,'pdef'=>5,'mdef'=>5,'hp'=>100,'hpall'=>100,'santa_hp'=>0,'santa_maxhp'=>0,'santa_state'=>0,'santa_until'=>0,'santa_next'=>0,'money'=>0,'exp'=>0,'almaz'=>0,'santa_money'=>0,'santa_coin'=>0); $affected=0; $queries=array();
function mysql_affected_rows(){return $GLOBALS['affected'];}
function mysql_query($sql) {
 global $player,$affected,$queries; $affected=0; $queries[]=$sql;
 if (strpos($sql,'UPDATE `users` SET `santa_hp`=')===0 && strpos($sql,'`santa_maxhp`=')!==false) {
  preg_match('/`santa_hp`=(\d+),`santa_maxhp`=(\d+),`santa_state`=1,`santa_until`=(\d+),`santa_next`=(\d+),`santa_money`=(\d+),`santa_coin`=(\d+)/',$sql,$m);
  if (!$m) throw new Exception($sql);
  if ($player['santa_next']>1000) return true;
  foreach (array('santa_hp'=>1,'santa_maxhp'=>2,'santa_until'=>3,'santa_next'=>4,'santa_money'=>5,'santa_coin'=>6) as $k=>$v) $player[$k]=(int)$m[$v]; $player['santa_state']=1; $affected=1;return true;
 }
 if (strpos($sql,'UPDATE `users` SET `money`=')===0) {
  preg_match('/`santa_hp`=(\d+) AND `santa_until`>(\d+)/',$sql,$m);
  if ($player['santa_state']===1 && $player['santa_hp']==(int)$m[1] && $player['santa_until']>(int)$m[2] && $player['hp']>0) { $player['money']+=$player['santa_money'];$player['exp']+=200000;$player['almaz']+=$player['santa_coin'];$player['santa_hp']=0;$player['santa_state']=2;$affected=1; } return true;
 }
 if (strpos($sql,'UPDATE `users` SET `santa_hp`=')===0) {
  preg_match('/`santa_hp`=(\d+),`santa_state`=IF\(`hp`<=(\d+),3,1\).*`santa_hp`=(\d+) AND `santa_until`>(\d+)/',$sql,$m);
  if (!$m) throw new Exception($sql);
  if ($player['santa_state']===1 && $player['santa_hp']==(int)$m[3] && $player['santa_until']>(int)$m[4] && $player['hp']>0) { $player['santa_hp']=(int)$m[1];$player['santa_state']=$player['hp']<=(int)$m[2] ? 3 : 1;$player['hp']=max(0,$player['hp']-(int)$m[2]);$affected=1; } return true;
 }
 if (strpos($sql,'UPDATE `users` SET `santa_state`=3')===0) {if($player['santa_state']===1){$player['santa_state']=3;$affected=1;}return true;}
 throw new Exception($sql);
}
ck(!santa_spawn($player,1000,2,50000,10),'nonwinning roll');
ck(santa_spawn($player,1000,1,999999,999),'spawn');
ck($player['santa_money']===100000 && $player['santa_coin']===50 && $player['santa_until']===1900,'bounds and expiry');
ck(!santa_spawn($player,1001,1,50000,10),'cooldown');
$stale=$player; ck(strpos(santa_attack($player,1001),'нанесли')!==false && $player['santa_hp']===70 && $player['hp']===93,'normal attack and counterattack');
ck(strpos(santa_attack($stale,1002),'не выполнен')!==false && $player['santa_hp']===70,'stale hit denied');
while ($player['santa_state']===1) santa_attack($player,1003);
ck($player['santa_state']===2 && $player['money']===100000 && $player['exp']===200000 && $player['almaz']===50,'single reward');
santa_attack($player,1004); ck($player['money']===100000 && $player['exp']===200000 && $player['almaz']===50,'reward not duplicated');
$player['santa_next']=0; $player['hp']=5; ck(santa_spawn($player,2000,1,50000,10),'new spawn'); santa_attack($player,2001);
ck($player['santa_state']===3 && $player['hp']===0 && $player['money']===100000,'defeat yields no reward');
$player['hp']=100; $player['santa_next']=0; ck(santa_spawn($player,3000,1,50000,10),'spawn again');
ck(!santa_active($player,3900) && strpos(santa_attack($player,3900),'завершена')!==false,'expired encounter');
$source=file_get_contents(__DIR__.'/../inc/zag.php'); ck(strpos($source,"empty(\$in_battle)")!==false && strpos($source,"empty(\$inpk)")!==false && strpos($source,"empty(\$inar)")!==false,'no interruption in other battles');
$page=file_get_contents(__DIR__.'/../santa.php'); ck(strpos($page,'hash_equals')!==false && strpos($page,'battle-health')!==false,'csrf and battle layout');
echo "Santa tests passed\n";
