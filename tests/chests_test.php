<?php
define('PROTECTOR', 1);
require __DIR__.'/../inc/chests.php';
function chest_check($ok, $msg) { if (!$ok) { echo 'FAIL: '.$msg."\n"; exit(1); } }
$affected = 1; $queries = array();
function mysql_query($sql) { global $queries; $queries[]=$sql; return true; }
function mysql_affected_rows() { global $affected; return $affected; }
$c = chest_catalog();
chest_check($c['common']['delay']===10800 && $c['rare']['delay']===21600 && $c['legendary']['delay']===86400, 'cooldown periods');
$r = chest_open(17,'common',1000);
chest_check($r['ok'] && $r['money']>=400 && $r['money']<=900 && $r['sp']>=20 && $r['sp']<=50, 'reward bounds');
chest_check(count($queries)===1 && strpos($queries[0], '`chest_common` <= 1000')!==false && strpos($queries[0], '`money`=`money`+')!==false && strpos($queries[0], '`sp`=`sp`+')!==false, 'atomic award and cooldown');
$affected=0; chest_check(!chest_open(17,'common',1000)['ok'], 'duplicate claim rejected');
$n=count($queries); chest_check(!chest_open(17,'bad',1000)['ok'] && count($queries)===$n, 'unrecognized kind rejected');
echo "Chest tests passed\n";
