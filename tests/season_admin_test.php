<?php
define('PROTECTOR',1); require __DIR__.'/../inc/season_pass.php';
function check_admin($ok,$m) { if (!$ok) { echo "FAIL: $m\n"; exit(1); } }
$queries=array(); $validItem=true; $failWrite=false;
function mysql_real_escape_string($s) { return addslashes($s); }
function mysql_fetch_assoc($r) { return is_array($r) && isset($r['row']) ? $r['row'] : false; }
function mysql_query($sql) {
    global $queries,$validItem,$failWrite; $queries[]=$sql;
    if (strpos($sql,'SELECT `id` FROM `shop`')===0) return $validItem ? array('row'=>array('id'=>17)) : array();
    if (strpos($sql,'INSERT INTO `season_rewards`')===0) return !$failWrite;
    throw new Exception('Unexpected query: '.$sql);
}
$valid=array('money'=>'40000','coin'=>'5','exp'=>'123','item_id'=>'17');
check_admin(season_reward_save('6',$valid)==='Награда сохранена.', 'save');
check_admin(strpos(end($queries),"VALUES ('winter-1',6,40000,5,123,17)")!==false, 'saved values');
foreach (array('-1','1.1','1 OR 1','1000000001',array(1)) as $bad) { $x=$valid; $x['money']=$bad; $n=count($queries); check_admin(strpos(season_reward_save(6,$x),'Некорректное')===0 && count($queries)===$n, 'reject invalid money'); }
check_admin(season_reward_save(31,$valid)==='Некорректный уровень.', 'invalid level');
$validItem=false; check_admin(strpos(season_reward_save(6,$valid),'Предмет не найден')===0,'missing item');
$validItem=true; $failWrite=true; check_admin(strpos(season_reward_save(6,$valid),'Не удалось')===0,'write errors');
$default=season_effective_reward(6,array()); check_admin($default['part']===0 && $default['item_id']===0, 'default kit preserved');
$page=file_get_contents(__DIR__.'/../adm_season.php');
check_admin(strpos($page,"(int)\$udata['dostup'] < 4")!==false && strpos($page,'hash_equals')!==false, 'admin only and CSRF');
echo "Season admin tests passed\n";
