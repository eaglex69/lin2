<?php
define('PROTECTOR', 1);
$path = __DIR__.'/../';
require __DIR__.'/../inc/func.php';
function mysql_query($q) { return true; }
function mysql_result($r, $i) { return $GLOBALS['test_news_count']; }
$test_news_count = 0;
function hud_check($ok, $message) { if (!$ok) { echo 'FAIL: '.$message."\n"; exit(1); } }
$_SERVER['SCRIPT_NAME'] = '/gorod.php';
$player = array('usr'=>'<Hero>', 'newsid'=>0, 'lvl'=>55, 'hp'=>45, 'hpall'=>90, 'mp'=>30, 'mpall'=>100, 'money'=>1234567, 'gold'=>9876, 'almaz'=>5432);
ob_start(); hud_polosy($player, 37, '', 0); $html=ob_get_clean();
hud_check(strpos($html, '&lt;Hero&gt;') !== false, 'escaped name');
hud_check(strpos($html, 'aria-valuenow="50"') !== false && strpos($html, 'aria-valuenow="30"') !== false, 'correct hp/mp');
hud_check(strpos($html, 'hud__pol--xp') !== false && strpos($html, 'aria-label="Опыт до следующего уровня"') !== false && strpos($html, 'aria-valuenow="37"') !== false && strpos($html, 'width:37%') !== false, 'experience progress bar');
ob_start(); hud_polosy($player, -20, '', 0); $low=ob_get_clean();
ob_start(); hud_polosy($player, 150, '', 0); $high=ob_get_clean();
hud_check(strpos($low, 'aria-label="Опыт до следующего уровня" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"') !== false, 'experience lower bound');
hud_check(strpos($high, 'aria-label="Опыт до следующего уровня" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100"') !== false, 'experience upper bound');
hud_check(strpos($html, 'hud__lvl') !== false && strpos($html, '55</span>') !== false, 'level');
hud_check(strpos($html, '1234567') === false && strpos($html, '9876') === false && strpos($html, '5432') === false && strpos($html, 'hud__dengi') === false, 'no currencies in hud');
hud_check(strpos($html, 'hud-alert') === false && strpos($html, 'hud__pochta') === false && strpos($html, 'hud__vesti') === false && strpos($html, '/office.php?') !== false, 'no empty notifications or mail icons');
$test_news_count = 2;
ob_start(); hud_polosy($player, 37, '', 3); $alerts=ob_get_clean();
hud_check(strpos($alerts, 'Пришло новое сообщение') !== false && strpos($alerts, '/msg.php?') !== false && strpos($alerts, '(3)') !== false, 'mail alert and link');
hud_check(strpos($alerts, 'Пришла новая новость') !== false && strpos($alerts, '/news.php?') !== false && strpos($alerts, '(2)') !== false, 'news alert and link');
hud_check(strpos($alerts, 'hud-alerts') < strpos($alerts, 'class="hud"'), 'notifications precede HUD');
hud_check(strpos($alerts, 'hud__pochta') === false && strpos($alerts, 'hud__vesti') === false, 'no notification icons');
$city = file_get_contents(__DIR__.'/../gorod.php');
hud_check(strpos($city, 'class="city-shortcuts"') < strpos($city, 'class="city-reference-banner"'), 'shortcuts precede banner');
hud_check(strpos($city, "gorod_stroka('msg.php?', 'Почта'") !== false, 'mail remains accessible');
$header = file_get_contents(__DIR__.'/../inc/zag.php');
hud_check(strpos($header, 'Сообщения <font') === false && strpos($header, 'Рассылки <font') === false, 'no duplicate malformed notification blocks');
echo "HUD tests passed\n";
