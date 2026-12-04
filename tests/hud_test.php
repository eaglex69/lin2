<?php
define('PROTECTOR', 1);
$path = __DIR__.'/../';
require __DIR__.'/../inc/func.php';
function hud_check($ok, $message) { if (!$ok) { echo 'FAIL: '.$message."\n"; exit(1); } }
$_SERVER['SCRIPT_NAME'] = '/gorod.php';
$player = array('usr'=>'<Hero>', 'lvl'=>55, 'hp'=>45, 'hpall'=>90, 'mp'=>30, 'mpall'=>100, 'money'=>1234567, 'gold'=>9876, 'almaz'=>5432);
ob_start(); hud_polosy($player, 37, '', 0); $html=ob_get_clean();
hud_check(strpos($html, '&lt;Hero&gt;') !== false, 'escaped name');
hud_check(strpos($html, 'aria-valuenow="50"') !== false && strpos($html, 'aria-valuenow="30"') !== false, 'correct hp/mp');
hud_check(strpos($html, 'hud__lvl') !== false && strpos($html, '55</span>') !== false, 'level');
hud_check(strpos($html, '1234567') === false && strpos($html, '9876') === false && strpos($html, '5432') === false && strpos($html, 'hud__dengi') === false, 'no currencies in hud');
hud_check(strpos($html, '/msg.php?') !== false && strpos($html, '/news.php?') !== false && strpos($html, '/office.php?') !== false, 'navigation retained');
echo "HUD tests passed\n";
