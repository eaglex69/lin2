<?php
define('PROTECTOR', 1);
require __DIR__.'/../inc/chests.php';
function chest_check($ok, $msg) { if (!$ok) { echo 'FAIL: '.$msg."\n"; exit(1); } }
$affected = 1; $queries = array(); $pending = array('chest_pending_id'=>0, 'chest_pending_token'=>''); $has_item = false; $insert_fails = false;
function mysql_query($sql) { global $queries, $affected, $has_item, $insert_fails; $queries[]=$sql; if (strpos($sql,'INSERT INTO `item`')===0) { if ($insert_fails) return false; $affected=1; $has_item=true; } return $sql; }
function mysql_affected_rows() { global $affected; return $affected; }
function mysql_real_escape_string($v) { return addslashes($v); }
function mysql_fetch_assoc($q) { global $pending; if (strpos($q,'SELECT `chest_pending_id`')===0) return $pending; return false; }
function mysql_num_rows($q) { global $has_item; return strpos($q,'SELECT `id` FROM `item`')===0 && $has_item ? 1 : 0; }
$c = chest_catalog();
chest_check($c['common']['delay']===10800 && $c['rare']['delay']===21600 && $c['legendary']['delay']===86400, 'cooldown periods');
$r = chest_open(17,'common',1000);
chest_check($r['ok'] && $r['money']>=400 && $r['money']<=900 && $r['exp']>=100 && $r['exp']<=250 && $r['coin']>=0 && $r['coin']<=1 && !isset($r['sp']), 'reward bounds');
$updates = array_values(array_filter($queries, function($q){return strpos($q, 'UPDATE `users` SET `chest_common`')===0;}));
chest_check(count($updates)===1 && strpos($updates[0], '`chest_common` <= 1000')!==false && strpos($updates[0], '`money`=`money`+')!==false && strpos($updates[0], '`exp`=COALESCE')!==false && strpos($updates[0], '`almaz`=`almaz`+')!==false && strpos($updates[0], '`sp`')===false, 'atomic award and cooldown');
$affected=0; chest_check(!chest_open(17,'common',1000)['ok'], 'duplicate claim rejected');
$n=count($queries); chest_check(!chest_open(17,'bad',1000)['ok'] && count($queries)===$n, 'unrecognized kind rejected');
$pending = array('chest_pending_id'=>42, 'chest_pending_token'=>'abc123'); $affected=1; $has_item=false;
chest_check(chest_deliver(17) && $has_item, 'pending item delivered');
$inserts = count(array_filter($queries, function($q){return strpos($q,'INSERT INTO `item`')===0;}));
chest_check(chest_deliver(17), 'existing item recognized');
chest_check(count(array_filter($queries, function($q){return strpos($q,'INSERT INTO `item`')===0;})) === $inserts, 'retry avoids duplicate');
$has_item=false; $insert_fails=true;
chest_check(!chest_deliver(17), 'failed item delivery remains pending');
echo "Chest tests passed\n";
