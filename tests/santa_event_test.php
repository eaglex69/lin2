<?php
define('PROTECTOR',1);
function boi_uron_po_mobu($p,$m) {return 20;}
function boi_uron_po_igroku($p,$m) {return 7;}
function clan_combat_stats($p) {return $p;}
require __DIR__.'/../inc/santa_event.php';
function ck($condition,$message) { if (!$condition) {fwrite(STDERR,"FAIL: $message\n");exit(1);} }
$player=array('id'=>1,'usr'=>'Hero','klas'=>'fighert','patt'=>30,'matt'=>10,'pdef'=>5,'mdef'=>5,'hp'=>100,'hpall'=>100,'santa_hp'=>0,'santa_maxhp'=>0,'santa_state'=>0,'santa_until'=>0,'santa_next'=>0,'money'=>0,'exp'=>0,'almaz'=>0,'ig'=>0,'santa_money'=>0,'santa_coin'=>0,'santa_snow'=>0,'santa_announced'=>1); $affected=0; $posts=array(); $failPost=false; $failMark=false;
function mysql_real_escape_string($v){return addslashes($v);}
function mysql_affected_rows(){return $GLOBALS['affected'];}
function mysql_query($sql) {
 global $player,$affected,$posts,$failPost,$failMark; $affected=0;
 if (strpos($sql,'UPDATE `users` SET `santa_hp`=')===0 && strpos($sql,'`santa_maxhp`=')!==false) {
  preg_match('/`santa_hp`=(\d+),`santa_maxhp`=(\d+),`santa_state`=1,`santa_until`=(\d+),`santa_next`=(\d+),`santa_money`=(\d+),`santa_coin`=(\d+),`santa_snow`=(\d+)/',$sql,$m);
  if (!$m) throw new Exception($sql);
  if ($player['santa_state']===1 || ($player['santa_state']===2 && !$player['santa_announced'])) return true;
  foreach (array('santa_hp'=>1,'santa_maxhp'=>2,'santa_until'=>3,'santa_next'=>4,'santa_money'=>5,'santa_coin'=>6,'santa_snow'=>7) as $k=>$v) $player[$k]=(int)$m[$v]; $player['santa_state']=1;$player['santa_announced']=0;$affected=1;return true;
 }
 if (strpos($sql,'UPDATE `users` SET `santa_snow`=')===0) {
  preg_match('/`santa_snow`=(\d+).*`santa_hp`=(\d+) AND `hp`>0/',$sql,$m);
  if ($player['santa_state']===1 && $player['santa_hp']==(int)$m[2] && $player['hp']>0) { $player['santa_snow']=(int)$m[1];$player['ig']+=(int)$m[1];$player['money']+=$player['santa_money'];$player['exp']+=200000;$player['almaz']+=$player['santa_coin'];$player['santa_hp']=0;$player['santa_state']=2;$player['santa_announced']=0;$affected=1; } return true;
 }
 if (strpos($sql,'UPDATE `users` SET `santa_hp`=')===0) {
  preg_match('/`santa_hp`=(\d+),`santa_state`=IF\(`hp`<=(\d+),3,1\).*`santa_hp`=(\d+) AND `hp`>0/',$sql,$m);
  if (!$m) throw new Exception($sql);
  if ($player['santa_state']===1 && $player['santa_hp']==(int)$m[3] && $player['hp']>0) { $player['santa_hp']=(int)$m[1];$player['santa_state']=$player['hp']<=(int)$m[2] ? 3 : 1;$player['hp']=max(0,$player['hp']-(int)$m[2]);$affected=1; } return true;
 }
 if (strpos($sql,'INSERT INTO `komentarai`')===0) { if($failPost) return false; preg_match("/'(santa-[0-9a-f]+)'/",$sql,$m);$posts[$m[1]]=$sql;return true; }
 if (strpos($sql,'UPDATE `users` SET `santa_announced`=1')===0) {if($failMark)return false;$player['santa_announced']=1;return true;}
 if (strpos($sql,'UPDATE `users` SET `santa_state`=3')===0) {if($player['santa_state']===1){$player['santa_state']=3;$affected=1;}return true;}
 throw new Exception($sql);
}
ck(!santa_spawn($player,1000,2,50000,10,10),'nonwinning roll');
ck(santa_spawn($player,1000,1,999999,999,999),'spawn');
ck($player['santa_money']===100000 && $player['santa_coin']===50 && $player['santa_snow']===50 && $player['santa_next']===2800,'reward bounds and cooldown');
ck(!santa_spawn($player,2000,1,50000,10,10),'cannot skip encounter even after cooldown');
ck(santa_active($player,999999),'encounter does not expire');
ck(!santa_spawn(array_merge($player,array('santa_state'=>3)),2799,1,50000,10,10),'30 minute cooldown enforced');
$stale=$player; ck(strpos(santa_attack($player,1001),'нанесли')!==false && $player['santa_hp']===70 && $player['hp']===93,'normal attack');
ck(strpos(santa_attack($stale,1002),'не выполнен')!==false && $player['santa_hp']===70,'stale hit denied');
$failMark=true;
while ($player['santa_state']===1) santa_attack($player,1003);
ck($player['santa_state']===2 && $player['money']===100000 && $player['exp']===200000 && $player['almaz']===50 && $player['ig']===50,'single reward including snowflakes');
ck(count($posts)===1 && !$player['santa_announced'],'post saved even if marker fails');
ck(strpos(reset($posts),'chat-santa-event')!==false && strpos(reset($posts),'снежинок')!==false, 'reward chat announcement');
$failMark=false; ck(santa_announce($player) && count($posts)===1 && $player['santa_announced']===1,'retry announcement is idempotent');
santa_attack($player,1004); ck($player['money']===100000 && $player['ig']===50 && count($posts)===1,'reward not duplicated');
$player['santa_next']=0; $player['hp']=5; ck(santa_spawn($player,2000,1,50000,10,10),'new spawn'); santa_attack($player,2001);
ck($player['santa_state']===3 && $player['hp']===0 && $player['money']===100000,'defeat no reward');
$player['hp']=100; $player['santa_next']=0; ck(santa_spawn($player,3000,1,50000,10,10),'spawn again'); ck(santa_flee(1,5000) && $player['santa_state']===3,'flee');
$player['santa_next']=0; ck(santa_spawn($player,6000,1,50000,10,10),'spawn for retry'); $failPost=true; while ($player['santa_state']===1) santa_attack($player,6001); ck(!$player['santa_announced'] && count($posts)===1,'post failure stays pending'); ck(!santa_spawn($player,8000,1,50000,10,10),'new encounter waits for announcement'); $failPost=false; ck(santa_announce($player) && count($posts)===2, 'recover failed announcement');
$auth=file_get_contents(__DIR__.'/../inc/auth.php'); ck(strpos($auth,'random_int(1,4)')!==false && strpos($auth,"header('Location: /santa.php')")!==false && strpos($auth,"array('pk','arena','tmp_zamok')")!==false,'forced navigation and other fights guarded');
$page=file_get_contents(__DIR__.'/../santa.php'); ck(strpos($page,'hash_equals')!==false && strpos($page,'application/json')!==false && strpos($page,'santa-ajax.js')!==false,'csrf and ajax');
echo "Santa tests passed\n";
