<?php
define('PROTECTOR', 1);

$headmod = 'bank';//фикс. места

$textl='Банк';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
going();
place_okr();
place_zamok();
place_tower();
include($path.'inc/core.php');
include_once($path.'inc/bank_deposit.php');
if ($user_id != 1 || empty($udata['id'])) { http_response_code(403); exit('Требуется вход в игру.'); }
// All bank operations, including transfers, must observe the same balance.
$bank_lock_query = mysql_query("SELECT GET_LOCK('game_bank_operations', 5) AS acquired");
$bank_lock = $bank_lock_query ? mysql_fetch_assoc($bank_lock_query) : false;
if (!$bank_lock || (int)$bank_lock['acquired'] !== 1) { http_response_code(503); exit('Банк занят. Попробуйте позже.'); }
register_shutdown_function(function () { mysql_query("SELECT RELEASE_LOCK('game_bank_operations')"); });
$deposit_ready = bank_deposit_init();
if (empty($_SESSION['bank_deposit_token'])) $_SESSION['bank_deposit_token'] = bin2hex(random_bytes(24));
if (isset($_GET['mod']) && $_GET['mod'] === 'deposit') {
    if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: bank.php'); exit; }
    $token = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    if (!hash_equals($_SESSION['bank_deposit_token'], $token)) $_SESSION['bank_deposit_message'] = 'Сессия устарела. Обновите страницу.';
    elseif (!$deposit_ready) $_SESSION['bank_deposit_message'] = 'Вклады временно недоступны. Обратитесь к администрации.';
    else {
        $_SESSION['bank_deposit_token'] = bin2hex(random_bytes(24));
        $safe_user = mysql_real_escape_string($log);
        $result = mysql_query("SELECT * FROM `bank` WHERE `usr`='$safe_user' LIMIT 1");
        $deposit_bank = $result ? mysql_fetch_assoc($result) : false;
        if (!$result) $_SESSION['bank_deposit_message'] = 'Не удалось прочитать счёт. Попробуйте позже.';
        elseif (!$deposit_bank) $_SESSION['bank_deposit_message'] = 'Сначала откройте обычный банковский счёт.';
        elseif ($action === 'open') $_SESSION['bank_deposit_message'] = bank_deposit_open($deposit_bank['id'], isset($_POST['amount']) ? $_POST['amount'] : '', time());
        elseif ($action === 'close') $_SESSION['bank_deposit_message'] = bank_deposit_close($deposit_bank['id'], $deposit_bank, time());
        else $_SESSION['bank_deposit_message'] = 'Неизвестная операция.';
    }
    header('Location: bank.php'); exit;
}
include($path.'inc/head.php');
include($path.'inc/zag.php');


$d = time();
$r=rand(1,10);
$req = mysql_query("SELECT * FROM `bank` WHERE `usr` = '$log'");
$avto=mysql_num_rows($req);
if($avto>=1){
$bank = mysql_fetch_array($req);
}
switch(isset($_GET['mod']) ? $_GET['mod'] : ''){

default:
echo" <center><img src='/pic/roz/bank.jpg'   alt=''  ></div><hr/>";

if(empty($bank['usr'])){
echo"<b><font color=#f4d06e>Вы неявляетесь клиентом банка!<br>
Стартовый взнос 10 Аден!<br/></font></b><hr/>";
}else{
echo"<b><font color=#007F46>У Вас на счету в банке <b><u>".number_format($bank['money'], 0, ',', "`")."</u></b> Аден!<br/></font></b><br>";
}
// Срочный вклад не смешивается с обычным счётом и не участвует в переводах.
echo '<section class="bank-deposit"><h2>Срочный вклад</h2>';
if (!empty($_SESSION['bank_deposit_message'])) { echo '<p class="bank-deposit__notice">'.htmlspecialchars($_SESSION['bank_deposit_message'], ENT_QUOTES, 'UTF-8').'</p>'; unset($_SESSION['bank_deposit_message']); }
if (!$deposit_ready) echo '<p>Вклады временно недоступны. Обратитесь к администрации.</p>';
elseif (empty($bank['usr'])) echo '<p>Сначала откройте обычный банковский счёт.</p>';
else {
    $token = htmlspecialchars($_SESSION['bank_deposit_token'], ENT_QUOTES, 'UTF-8');
    if (!empty($bank['deposit_amount'])) {
        $until = (int)$bank['deposit_until']; $mature = time() >= $until;
        $payout = bank_deposit_return($bank['deposit_amount'], $bank['deposit_rate'], $until, $until);
        echo '<p>Во вкладе: <b>'.number_format($bank['deposit_amount'], 0, ',', ' ').' Аден</b><br>Ставка: '.(int)$bank['deposit_rate'].'% за срок.<br>Окончание: '.date('d.m.Y H:i', $until).' (время сервера).<br>Выплата по окончании: '.number_format($payout, 0, ',', ' ').' Аден.</p>';
        echo '<p>'.($mature ? 'Срок завершён: можно получить вклад с процентами.' : 'При досрочном закрытии возвращается только сумма вклада, без процентов.').'</p>';
        echo '<form method="post" action="bank.php?mod=deposit" onsubmit="return confirm(\'Закрыть вклад?\')"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="close"><button type="submit">'.($mature ? 'Получить вклад с процентами' : 'Закрыть досрочно').'</button></form>';
    } else {
        echo '<p>7 дней · 5% за весь срок. От 1 000 до 100 000 000 Аден. Один вклад на персонажа.</p><p>Деньги берутся с обычного счёта; на нём останется не менее 10 Аден. При досрочном закрытии проценты не начисляются.</p>';
        echo '<form method="post" action="bank.php?mod=deposit"><label for="deposit-amount">Сумма вклада, Аден</label><input id="deposit-amount" type="number" name="amount" min="1000" max="100000000" step="1" required><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="open"><button type="submit">Открыть вклад</button></form>';
    }
}
echo '</section>';

echo "<form action=\"bank.php?mod=go\" method=\"post\">";
echo '<b>Операция:</b><br/>';

echo '<input name="gold"/><br/>';
echo '<select name="oper" value="2">';
echo '<option value="1">Снять</option><option value="2">Положить</option>';
echo '</select><br/><br/>';
echo '<input type="submit" value="Продолжить"/></form>';


echo"<br/><div class=inoy><a href=\"bank.php?mod=send\">Перевод Аден</a>";
echo"<a href=\"bank.php?mod=sendcol\">Перевод Coin of Luck</a>";


$req = mysql_query("SELECT * FROM `bank`");
$all_bank=mysql_num_rows($req);
$am=0;
While($sum = mysql_fetch_array($req))
{
$am=$am+$sum['money'];
}


echo'<br/>Всего вкладчиков: '.number_format($all_bank, 0, ',', "`").'';
if ($udata['dostup']>3) {echo '<br/>Капитал банка: '.number_format($am, 0, ',', "`").'<hr>';}
break;


//-------------Обменник Аден на Col----------------------




case 'go':
// дробная сумма округлялась MySQL в обе стороны: 0.5 давала +1 на одном
// счёте, не списав со второго - бесконечный дюп. Приводим к целому
$_POST['gold']=intval($_POST['gold']);
if($_POST['oper']==1){
if(empty($bank['usr'])){
echo'Вы неявляетесь клиентом банка!<br/>';
}else{
if($_POST['gold']<=0 or ($bank['money']-$_POST['gold'])<10){
echo'Ошибка, введена неверная сумма!В банке должно остаться не меньше 10 Аден!<br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}

$udata['money']=$udata['money']+$_POST['gold'];

if($udata['money'] > 999999999999999999999999999){
echo'<p>Вы не можете взять с собой более 1 000 000 000 Аден !</p><br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}


$bank['money']=$bank['money']-$_POST['gold'];
mysql_query("UPDATE `bank` SET `money` = '$bank[money]',`ltime`='$d' WHERE `usr` = '$log'");

mysql_query("UPDATE `users` SET `money` = '$udata[money]' WHERE `usr` = '$log'");
echo"
Вы забрали с банка: <b>$_POST[gold] Аден</b><br/>
";
}
}else
if($_POST['oper']==2){
if($_POST['gold']<=0 or ($udata['money']-$_POST['gold'])<0 or is_numeric($_POST['gold'])==FALSE){
echo'Ошибка, введена неверная сумма! Возможно у вас таких денег нет!<br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}
if(empty($bank['usr'])){
if($_POST['gold']<10 or $_POST['gold'] > 9999999999999999999999999){
echo'Первый взнос должен быть не меньше 10 и не более 9 000 000 000 Аден !<br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}
$udata['money']=$udata['money']-$_POST['gold'];
mysql_query("UPDATE `users` SET `money` = '$udata[money]' WHERE `usr` = '$log'");
mysql_query("INSERT INTO bank SET usr='$log',money='$_POST[gold]',ltime='$d'");
echo"
Поздравляеем вы стали клиентом банка! Ваш первый взнос составил: <b>$_POST[gold]</b><br/>
";
}else{
$bank['money']=$bank['money']+$_POST['gold'];
$udata['money']=$udata['money']-$_POST['gold'];

if($bank['money'] > 9999999999999999999999999999){
echo'Вы не можете положить более 9 000 000 000 Аден !<br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}


mysql_query("UPDATE `users` SET `money` = '$udata[money]' WHERE `usr` = '$log'");

mysql_query("UPDATE `bank` SET `money` = '$bank[money]',`ltime`='$d' WHERE `usr` = '$log'");
echo"
Ваш взнос составил: <b>$_POST[gold] Аден</b><br/>
";
}
}else{
echo'Ошибка!<br/>';
}
echo"<a href=\"bank.php?\">Назад</a>";
break;

/////////////////////////////////////////////// перевод колов
case 'sendcol':
/* То же, что в case 'go': дробная сумма округлялась в БД в обе
   стороны и позволяла печатать деньги переводами. */
$_POST['gold']=intval($_POST['gold']);
if(empty($_GET['act'])){

echo "<font color=#007F46>Адена и Coin of Luck списуются с Вашего лицевого счёта и добовляются игроку на лецевой счёт! <hr/></font>";

echo "<font color=grey>Перевод Coin of Luck:</font><br/><small><font color=grey></font></small>";
echo "<form action=\"bank.php?mod=sendcol&amp;act=go\" method=\"post\">";

echo '<b>Кому:</b><br/>';
echo '<input name="komu"/><br/>';
echo '<b>Сколько:</b><br/>';
echo '<input name="gold"/><br/>';

echo '<input type="submit" value="Перевести"/></form>';
echo"<font color=lime> Стоимость перевода 1 Coin of luck составляет 150`000  Аден.</font><br/><br/>";

}elseif($_GET['act']=='go'){
if($_POST['komu']==$log){
echo'Себе передавать Coin of Luck нельзя!<br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}

if($udata['lvl']<10){
echo'Передавать Coin of Luck можно с 10 уровня!<br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}


if($_POST['gold']<=0 or ($udata['almaz']-$_POST['gold'])<0  or is_numeric($_POST['gold'])==FALSE){
echo'Ошибка, введена неверная сумма! Возможно у вас на счету таких денег нет!<br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}

if($_POST['gold']*150000 > $udata['money']){
echo'Недостаточно Аден для перевода!<br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}


$req = mysql_query("SELECT * FROM `users` WHERE `usr` = '$_POST[komu]'");
$avto=mysql_num_rows($req);
if($avto==0){
echo'Получатель не существует!<br/>';
}else{
$ubank = mysql_fetch_array($req);
$ubank['almaz']=$ubank['almaz']+$_POST['gold'];
$udat['almaz']=$udata['almaz']-$_POST['gold'];
$udat['money']=$udata['money']-$_POST['gold']*150000;

$_POST['gold'] = number_format($_POST['gold'], 0, ',', "`");

$time = date("H:i d.m.y");
$text = " Игрок <a href=\"/search.php?nick=$log&amp;go=go\">$log</a> перевёл вам  $_POST[gold] Coin of Luck.";
mysql_query("INSERT INTO `msg_r` SET `user_from` = 'Система', `user_to` = '$_POST[komu]', `time` = '$time', `read` = 1, `mail_msg` = '$text'");


$text = "[$time] <a href=\"/search.php?nick=$log&amp;go=go\">$log</a> передал игроку <a href=\"/search.php?nick=$_POST[komu]&amp;go=go\">$_POST[komu]</a> $_POST[gold] Coin of Luck . ";

$timelog = date("H:i");
$datelog = date("d.m.y");

mysql_query("INSERT INTO `logi` (`id` ,`tip` ,`text`)VALUES (NULL , 'kol', '$text')");


mysql_query("UPDATE `users` SET `almaz` = '$ubank[almaz]' WHERE `usr` = '$_POST[komu]'");
mysql_query("UPDATE `users` SET `almaz` = '$udat[almaz]', `money` = '$udat[money]' WHERE `usr` = '$log'");

echo"<p><b><font color=grey>Вы перевели $_POST[gold] Coin of Luck игроку $_POST[komu]!</b></p>";

}
}else{
echo'Ошибка!<br/>';
}
echo"<a href=\"bank.php?\">Назад</a>";
break;
//////////////////////////////////////////////////////////////


case 'send':
/* То же, что в case 'go': дробная сумма округлялась в БД в обе
   стороны и позволяла печатать деньги переводами. */
$_POST['gold']=intval($_POST['gold']);
if(empty($_GET['act'])){

echo "<font color=#007F46>Адена списуется с Вашего счёта Банка и начисляется игроку на счёт Банка, при этом игрок должен являтся его клиентом. <hr/></font>";

echo "<form action=\"bank.php?mod=send&amp;act=go\" method=\"post\">";
echo '<b>Кому:</b><br/>';

echo '<input name="komu"/><br/>';
echo '<b>Сколько:</b><br/>';
echo '<input name="gold"/><br/>';

echo '<input type="submit" value="Продолжить"/></form>';
}elseif($_GET['act']=='go'){
if($_POST['komu']==$log){
echo'Себе передавать Адену нельзя!<br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}
if($_POST['gold']<=0 or ($bank['money']-$_POST['gold'])<=0  or is_numeric($_POST['gold'])==FALSE){
echo'Ошибка, введена неверная сумма!Возможно у вас на счету таких денег нет!<br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}
if(empty($bank['usr'])){
echo'Вы неявляетесь клиентом банка!<br/>';
echo"<a href=\"bank.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}
$req = mysql_query("SELECT * FROM `bank` WHERE `usr` = '$_POST[komu]'");
$avto=mysql_num_rows($req);
if($avto==0){
echo'Получатель неявляется клиентом банка!<br/>';
}else{
$ubank = mysql_fetch_array($req);
$ubank['money']=$ubank['money']+$_POST['gold'];
$bank['money']=$bank['money']-$_POST['gold'];

mysql_query("UPDATE `bank` SET `money` = '$ubank[money]' WHERE `usr` = '$_POST[komu]'");
mysql_query("UPDATE `bank` SET `money` = '$bank[money]' WHERE `usr` = '$log'");

$_POST['gold'] = number_format($_POST['gold'], 0, ',', "`");

$time = date("H:i d.m.y");
$text = " Игрок <a href=\"/search.php?nick=$log&amp;go=go\">$log</a> перевёл вам  $_POST[gold] Аден.";
mysql_query("INSERT INTO `msg_r` SET `user_from` = 'Система', `user_to` = '$_POST[komu]', `time` = '$time', `read` = 1, `mail_msg` = '$text'");

$text = "[$time] <a href=\"/search.php?nick=$log&amp;go=go\">$log</a> передал игроку <a href=\"/search.php?nick=$_POST[komu]&amp;go=go\">$_POST[komu]</a> $_POST[gold] Аден. ";


$timelog = date("H:i");
$datelog = date("d.m.y");


mysql_query("INSERT INTO `logi` (`id` ,`tip` ,`text` )VALUES (NULL , 'money', '$text')");


echo"<p><b><font color=grey>Вы перевели $_POST[gold] Аден игроку $_POST[komu]!</b></p>";
}
}else{
echo'Ошибка!<br/>';
}
echo"<a href=\"bank.php?\">Назад</a>";
break;
}
include($path.'inc/down.php');
?>