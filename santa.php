<?php
define('PROTECTOR',1);
$santa_ajax=(!empty($_GET['ajax']) && $_GET['ajax']==='1') || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH'])==='xmlhttprequest');
$santa_buffer_level=ob_get_level();
if ($santa_ajax) ob_start();
$headmod='santa'; $textl='Поймай Деда Мороза'; $battle_view=true;
include('inc/path.php');
include($path.'inc/db.php'); include($path.'inc/auth.php'); include($path.'inc/func.php');
going();
include($path.'inc/core.php');
include_once($path.'inc/santa_event.php');
include_once($path.'inc/clan_combat.php');
include_once($path.'inc/boi_nagrada.php');
include_once($path.'inc/boi_vid.php');
if ($user_id!=1 || empty($udata['id'])) { header('Location: index.php'); exit; }
if (empty($_SESSION['santa_schema_v2']) && !santa_schema()) { http_response_code(503); exit('Мини-игра временно недоступна. Проверьте права базы данных.'); }
$id=(int)$udata['id'];
$r=mysql_query("SELECT * FROM `users` WHERE `id`=$id LIMIT 1"); $player=$r ? mysql_fetch_assoc($r) : false;
if (!$player) { http_response_code(503); exit('Не удалось загрузить персонажа.'); }
if (empty($_SESSION['santa_token'])) $_SESSION['santa_token']=bin2hex(random_bytes(24));
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD']==='POST') {
    $token=isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    $action=isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    if (!hash_equals($_SESSION['santa_token'],$token)) $message='Ход уже выполнен или сессия устарела.';
    else {
        $_SESSION['santa_token']=bin2hex(random_bytes(24));
        if ($action==='attack') $message=santa_attack($player,time());
        elseif ($action==='flee') $message=santa_flee($id,time()) ? 'Вы оставили Деда Мороза. Награды нет.' : 'Встреча уже завершилась.';
        else $message='Неизвестное действие.';
    }
    if ($santa_ajax) {
        $result=mysql_query("SELECT * FROM `users` WHERE `id`=$id LIMIT 1");
        $updated=$result ? mysql_fetch_assoc($result) : false;
        if (!$updated) { while (ob_get_level()>$santa_buffer_level) { if (!@ob_end_clean()) break; } http_response_code(503); header('Content-Type: application/json; charset=utf-8'); echo json_encode(array('error'=>'Не удалось получить состояние боя. Обновите страницу.'), JSON_UNESCAPED_UNICODE); exit; }
        if ((int)$updated['santa_state']===2 && (int)$updated['santa_announced']===0) santa_announce($updated);
        $resultData=array('message'=>$message,'token'=>$_SESSION['santa_token'],'state'=>(int)$updated['santa_state'],'hp'=>max(0,(int)$updated['hp']),'hpall'=>max(1,(int)$updated['hpall']),'enemy_hp'=>max(0,(int)$updated['santa_hp']),'enemy_max'=>max(1,(int)$updated['santa_maxhp']),'money'=>(int)$updated['santa_money'],'coin'=>(int)$updated['santa_coin'],'snow'=>(int)$updated['santa_snow']);
        while (ob_get_level()>$santa_buffer_level) { if (!@ob_end_clean()) break; }
        header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store, private');
        echo json_encode($resultData,JSON_UNESCAPED_UNICODE); exit;
    }
    $_SESSION['santa_message']=$message;
    header('Location: santa.php'); exit;
}
// HUD and normal level-up processing use the fresh player record.
$udata=$player;
include($path.'inc/head.php'); include($path.'inc/zag.php');
$active=santa_active($player,time());
boi_stili();
echo '<div class="boi" id="boi" data-santa-battle>';
if ($active) {
    $mobPct=boi_dolya($player['santa_hp'],$player['santa_maxhp']); $heroPct=boi_dolya($player['hp'],$player['hpall']);
    echo '<div class="battle-health"><div class="boi__bok"><div class="boi__ava"><img src="/theme/g/evil-ded-moroz.png" alt=""></div><div class="boi__info"><div class="battle-health__label">Противник</div><div class="boi__bar vrag"><i id="santa-enemy-bar" style="width:'.$mobPct.'%"></i><b id="santa-enemy-hp">'.number_format((int)$player['santa_hp'],0,',',' ').' / '.number_format((int)$player['santa_maxhp'],0,',',' ').'</b></div></div></div>';
    echo '<div class="boi__bok boi__bok--ja"><div class="boi__ava"><img src="'.htmlspecialchars(boi_lico($player),ENT_QUOTES,'UTF-8').'" alt=""></div><div class="boi__info"><div class="battle-health__label">Вы</div><div class="boi__bar ja"><i id="santa-hero-bar" style="width:'.$heroPct.'%"></i><b id="santa-hero-hp">'.number_format((int)$player['hp'],0,',',' ').' / '.number_format((int)$player['hpall'],0,',',' ').'</b></div></div></div></div>';
    echo '<div class="boi__imya">Злой Дед Мороз</div><div class="boi__karta"><img class="art" src="/theme/g/evil-ded-moroz.png" alt="Злой Дед Мороз с топором"></div>';
    $token=htmlspecialchars($_SESSION['santa_token'],ENT_QUOTES,'UTF-8');
    echo '<form data-santa-action method="post" action="santa.php"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="attack"><button class="battle-attack" type="submit" aria-label="Атаковать"><img src="/theme/g/ik_mech.png" alt=""><span>Атака</span></button></form>';
    echo '<p>Дед Мороз напал! Сражайтесь или сбегите. Используется обычная атака.</p>';
    echo '<form data-santa-action method="post" action="santa.php"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="flee"><button type="submit">Сбежать без награды</button></form>';
} elseif ((int)$player['santa_state']===2) {
    echo '<h2>Дед Мороз повержен!</h2><p>Получено: '.number_format((int)$player['santa_money'],0,',',' ').' аден, 200 000 опыта и '.(int)$player['santa_coin'].' Coin of Luck и '.(int)$player['santa_snow'].' снежинок.</p>';
} else echo '<h2>Встреча завершилась</h2><p>Ищите Деда Мороза во время путешествия по игре.</p>';
if (!empty($_SESSION['santa_message'])) { echo '<p>'.htmlspecialchars($_SESSION['santa_message'],ENT_QUOTES,'UTF-8').'</p>'; unset($_SESSION['santa_message']); }
echo '<p id="santa-status" role="status" aria-live="polite"></p><div id="santa-result"></div>';
if (!$active) echo '<p><a href="gorod.php">Вернуться в город</a></p>';
echo '</div><script src="/theme/santa-ajax.js?v=2" defer></script>';
include($path.'inc/down.php');
