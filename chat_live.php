<?php
define('PROTECTOR', 1);
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include_once($path.'inc/chat_unread.php');
include_once($path.'inc/chat_live.php');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
if ($user_id != 1 || empty($udata['id']) || empty($log)) { http_response_code(403); echo json_encode(array('error'=>'Требуется вход в игру.')); exit; }
// Match the normal chat's character, IP and chat-ban access checks.
$escaped_user = mysql_real_escape_string($log);
$ip = isset($_SERVER['REMOTE_ADDR']) ? mysql_real_escape_string(htmlspecialchars(stripslashes($_SERVER['REMOTE_ADDR']))) : '';
$checks = array("SELECT `ban_time` FROM `block` WHERE `usr`='$escaped_user' LIMIT 1", "SELECT `ban_time` FROM `ban` WHERE `usr`='$escaped_user' LIMIT 1");
if ($ip !== '') $checks[] = "SELECT `ban_time` FROM `block_ip` WHERE `ip`='$ip' AND `ip` != '' LIMIT 1";
foreach ($checks as $query) {
    $r = mysql_query($query);
    if (!$r) { http_response_code(503); echo json_encode(array('error'=>'Чат временно недоступен.')); exit; }
    $restriction = mysql_fetch_assoc($r);
    if ($restriction && (int)$restriction['ban_time'] >= time()) { http_response_code(403); echo json_encode(array('error'=>'Доступ к чату ограничен.')); exit; }
}
$settings = mysql_query("SELECT `chat` FROM `option_game` WHERE `id`=1 LIMIT 1");
$settings = $settings ? mysql_fetch_assoc($settings) : false;
if (!$settings) { http_response_code(503); echo json_encode(array('error'=>'Чат временно недоступен.')); exit; }
if ($settings['chat'] === 'off') { echo json_encode(array('closed'=>true, 'message'=>'Чат закрыт администрацией.'), JSON_UNESCAPED_UNICODE); exit; }
// A chat-only player can trigger the existing lazy respawn timer too.
include_once($path.'inc/wboss.php');
$boss = wboss_tek();
if (is_array($boss)) wboss_takt($boss);
$result = mysql_query("SELECT k.`id`,k.`nick`,k.`komentaras`,k.`time`,u.`dostup`,c.`color`,cl.`emblema` FROM `komentarai` k LEFT JOIN `users` u ON u.`usr`=k.`nick` LEFT JOIN `color_akk` c ON c.`id`=(SELECT MIN(c2.`id`) FROM `color_akk` c2 WHERE c2.`usr`=k.`nick`) LEFT JOIN `clan` cl ON cl.`lider`=u.`clan` ORDER BY k.`id` DESC LIMIT 11");
if (!$result) { http_response_code(503); echo json_encode(array('error'=>'Не удалось загрузить сообщения.')); exit; }
$rows = array(); while ($row = mysql_fetch_assoc($result)) $rows[] = $row;
$last = $rows ? (int)$rows[0]['id'] : 0;
$has_more = count($rows) > 10;
$html = chat_live_render(array_slice($rows, 0, 10), (int)$udata['dostup']);
chat_unread_mark_through($log, $last);
$usr = mysql_real_escape_string($log);
mysql_query("DELETE FROM `chat_otv` WHERE `usr`='$usr'");
echo json_encode(array('html'=>$html, 'last_id'=>$last, 'has_more'=>$has_more), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
