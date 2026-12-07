<?php
define('PROTECTOR', 1);
$headmod = 'chests';
$textl = 'Сундуки';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
going();
include($path.'inc/core.php');
include_once($path.'inc/chests.php');
if (empty($udata['id']) || $user_id != 1) { header('Location: index.php?'); exit; }
$ready = chest_init();
if (empty($_SESSION['chest_token'])) { $_SESSION['chest_token'] = bin2hex(random_bytes(24)); }
$token = $_SESSION['chest_token'];
if ($ready && !chest_deliver($udata['id'])) { $ready = false; }
$ajax = isset($_POST['ajax']) && $_POST['ajax'] === '1';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = isset($_POST['token']) ? (string)$_POST['token'] : '';
    $kind = isset($_POST['kind']) ? (string)$_POST['kind'] : '';
    if (!$ready) { $result = array('ok'=>false, 'message'=>'Сундуки недоступны: проверьте права на изменение таблицы users.'); }
    elseif (!hash_equals($token, $submitted)) { $result = array('ok'=>false, 'message'=>'Сессия устарела. Обновите страницу.'); }
    else { $result = chest_open($udata['id'], $kind, time(), $udata['lvl']); }
    if ($ajax) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode($result);
        exit;
    }
    $_SESSION['chest_result'] = $result;
    header('Location: chests.php?'); exit;
}
if ($ready) {
    $uid = (int)$udata['id'];
    $r = mysql_query("SELECT `chest_common`,`chest_rare`,`chest_legendary` FROM `users` WHERE `id`=$uid LIMIT 1");
    $timers = $r ? mysql_fetch_assoc($r) : false;
    if (!$timers) { $ready = false; }
}
include($path.'inc/head.php');
include($path.'inc/zag.php');
echo '<div class="chests"><h1>Сундуки</h1><p>Открывайте сундуки бесплатно, когда они восстановятся.</p>';
if (!$ready) { echo '<p class="chests__error">Сундуки недоступны. Проверьте права базы данных на изменение и чтение таблицы users.</p>'; }
if (!empty($_SESSION['chest_result'])) { echo '<p class="chests__notice">'.htmlspecialchars($_SESSION['chest_result']['message'], ENT_QUOTES, 'UTF-8').'</p>'; unset($_SESSION['chest_result']); }
echo '<div class="chests__grid">';
foreach (chest_catalog() as $kind => $item) {
    $remaining = $ready ? max(0, (int)$timers[$item['column']] - time()) : 0;
    $period = $item['delay'] / 3600;
    echo '<article class="chest chest--'.$kind.'" data-available="'.($ready ? '1' : '0').'"><h2>'.htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8').'</h2>';
    echo '<div class="chest__art"><img src="/theme/g/chest-'.$kind.'.jpg" alt=""/><span class="chest__spark" aria-hidden="true"></span></div>';
    echo '<p>Раз в '.$period.' ч · '.$item['money'][0].'–'.$item['money'][1].' аден · '.$item['exp'][0].'–'.$item['exp'][1].' опыта<br/>Coin of Luck: '.$item['coin_chance'].'% · вещь: '.$item['item_chance'].'%*</p>';
    echo '<p class="chest__timer" data-remaining="'.$remaining.'">'.($remaining ? 'Восстановление: '.gmdate('H:i:s', $remaining) : 'Готов к открытию').'</p>';
    echo '<form method="post" action="chests.php"><input type="hidden" name="token" value="'.htmlspecialchars($token, ENT_QUOTES, 'UTF-8').'"/><input type="hidden" name="kind" value="'.$kind.'"/><button type="submit"'.(!$ready || $remaining ? ' disabled' : '').'>Открыть</button></form>';
    echo '<div class="chest__result" role="status" aria-live="polite"></div></article>';
}
echo '</div><p><small>* Вещь выбирается из доступного ассортимента магазина по уровню персонажа. Если подходящих вещей нет, она не выпадает.</small></p></div><script src="/theme/chests.js" defer></script>';
include($path.'inc/down.php');
