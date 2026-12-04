<?php
defined('PROTECTOR') or die('Error: restricted access');
function fish_ui_token($id) {
    $id = (int)$id;
    if (empty($_SESSION['fish_ui']) || (int)$_SESSION['fish_ui']['id'] !== $id) $_SESSION['fish_ui'] = array('id'=>$id, 'token'=>bin2hex(random_bytes(24)));
    return $_SESSION['fish_ui']['token'];
}
function fish_ui_consume($id, $token, $action) {
    if (!in_array($action, array('go','ns','vp','vl'), true) || !is_string($token) || !hash_equals(fish_ui_token($id), $token)) return false;
    $_SESSION['fish_ui']['token'] = bin2hex(random_bytes(24));
    return true;
}
function fish_ui_form($action, $label) {
    global $udata;
    $token = htmlspecialchars(fish_ui_token($udata['id']), ENT_QUOTES, 'UTF-8');
    return '<form class="fish-ui__action" method="post" action="fish.php"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="'.htmlspecialchars($action, ENT_QUOTES, 'UTF-8').'"><button type="submit">'.htmlspecialchars($label, ENT_QUOTES, 'UTF-8').'</button></form>';
}
function fish_ui_unlock() {
    if (!empty($GLOBALS['fish_ui_lock'])) { mysql_query("SELECT RELEASE_LOCK('".$GLOBALS['fish_ui_lock']."')"); $GLOBALS['fish_ui_lock'] = ''; }
}
function fish_finish() {
    global $path, $udata, $fish_ajax;
    $id = (int)$udata['id'];
    $r = mysql_query("SELECT `mp`,`mpall` FROM `users` WHERE `id`=$id LIMIT 1");
    $player = $r ? mysql_fetch_assoc($r) : false;
    if ($player) echo '<span hidden data-fish-mp="'.max(0,(int)$player['mp']).'" data-fish-mpall="'.max(1,(int)$player['mpall']).'"></span>';
    echo '</div>';
    fish_ui_unlock();
    if ($fish_ajax) exit;
    echo '<script src="/theme/fish-ajax.js" defer></script>';
    include($path.'inc/down.php');
}
