<?php
define('PROTECTOR',1);
$headmod='clanroom'; $textl='Казна клана';
include('inc/path.php'); include($path.'inc/db.php'); include($path.'inc/auth.php'); include($path.'inc/func.php');
going(); include($path.'inc/core.php'); include_once($path.'inc/clan_treasury.php');
if ($user_id!=1 || empty($udata['id'])) { header('Location: index.php'); exit; }
$ready=clan_treasury_schema(); $id=(int)$udata['id'];
if ($ready) {
    $r=mysql_query("SELECT `clan`,`money`,`clan_deposit_target` FROM `users` WHERE `id`=$id LIMIT 1"); $member=$r ? mysql_fetch_assoc($r) : false;
    if (!$member) $ready=false;
    elseif ((int)$member['clan_deposit_target']>0 && !clan_treasury_recover_user($id,(int)$member['clan_deposit_target'])) $ready=false;
}
$clan=false;
if ($ready && !empty($member['clan'])) {
    $leader=mysql_real_escape_string($member['clan']);
    $r=mysql_query("SELECT `id`,`name`,`aden` FROM `clan` WHERE `lider`='$leader' LIMIT 1"); $clan=$r ? mysql_fetch_assoc($r) : false;
}
if (empty($_SESSION['clan_treasury_token'])) $_SESSION['clan_treasury_token']=bin2hex(random_bytes(24));
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD']==='POST') {
    $token=isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    if (!$ready) $message='Казна временно недоступна или перевод ожидает восстановления.';
    elseif (!$clan) $message='Вы не состоите в клане.';
    elseif (!hash_equals($_SESSION['clan_treasury_token'],$token)) $message='Сессия устарела. Обновите страницу.';
    else { $_SESSION['clan_treasury_token']=bin2hex(random_bytes(24)); $message=clan_treasury_deposit($id,(int)$clan['id'],isset($_POST['amount']) ? $_POST['amount'] : ''); }
    $_SESSION['clan_treasury_message']=$message; header('Location: clan_treasury.php'); exit;
}
include($path.'inc/head.php'); include($path.'inc/zag.php');
echo '<section class="menu"><h1>Казна клана</h1>';
if (!empty($_SESSION['clan_treasury_message'])) { echo '<p>'.htmlspecialchars($_SESSION['clan_treasury_message'],ENT_QUOTES,'UTF-8').'</p>'; unset($_SESSION['clan_treasury_message']); }
if (!$ready) echo '<p>Казна временно недоступна или перевод ожидает восстановления. Обратитесь к администрации.</p>';
elseif (!$clan) echo '<p>Вы не состоите в клане.</p>';
else {
    echo '<p>Казна: <b>'.number_format((int)$clan['aden'],0,',',' ').' аден</b></p><p>Перевод в казну доступен всем участникам. Адена используется лидером для покупок в клановом магазине.</p>';
    echo '<form method="post" action="clan_treasury.php"><input type="hidden" name="token" value="'.htmlspecialchars($_SESSION['clan_treasury_token'],ENT_QUOTES,'UTF-8').'"><label>Сумма: <input name="amount" type="number" min="1" max="1000000000" step="1" required></label> <button type="submit">Положить адену</button></form>';
}
echo '<p><a href="clanroom.php">Комната клана</a></p></section>';
include($path.'inc/down.php');
