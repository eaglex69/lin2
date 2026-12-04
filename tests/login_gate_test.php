<?php
/* Render the guest gate with an in-memory option_game result. */
define('PROTECTOR', 1);
function mysql_query($query) { return true; }
function mysql_fetch_array($result) { return array('igra'=>$GLOBALS['game_status']); }
$source = file_get_contents(__DIR__.'/../index.php');
$start = strpos($source, '$in_chat = mysql_query("SELECT igra FROM option_game');
$end = strpos($source, "include(\$path.'inc/foot_gate.php');", $start);
if ($start === false || $end === false) { echo "FAIL: guest gate missing\n"; exit(1); }
$gate = substr($source, $start, $end - $start);
function gate_check($ok, $message) { if (!$ok) { echo 'FAIL: '.$message."\n"; exit(1); } }
$game_status='on'; ob_start(); eval($gate); $html=ob_get_clean();
gate_check(strpos($html, 'Пустошь<br>Теней') !== false, 'title');
gate_check(strpos($html, 'action="enter.php"') !== false && strpos($html, 'method="post"') !== false, 'login POST');
foreach (array('log', 'pas', 'mem') as $name) gate_check(strpos($html, 'name="'.$name.'"') !== false, 'login field '.$name);
gate_check(strpos($html, '<a class="portal__start" href="account.php"') !== false, 'start goes to registration');
gate_check(strpos($html, '<button class="portal__submit" type="submit">Вход</button>') !== false && strpos($html, 'password.php') !== false, 'visible login and recovery actions');
gate_check(strpos($html, '<details class="portal__login">') !== false && strpos($html, '<summary>Войти в аккаунт</summary>') !== false, 'login expands without JavaScript');
gate_check(strpos($html, 'name="pas"') < strpos($html, 'class="portal__submit"'), 'login button after fields');

$game_status='off'; ob_start(); eval($gate); $closed=ob_get_clean();
gate_check(strpos($closed, 'action="enter.php"') === false && strpos($closed, 'На сервере идут работы') !== false && strpos($closed, '<a class="portal__start" href="account.php"') !== false, 'maintenance');
echo "Login gate tests passed\n";
