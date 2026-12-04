<?php
define('PROTECTOR', 1);
$headmod = 'arena';
$textl = 'Бой на арене';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
going();
include($path.'inc/core.php');
include_once($path.'inc/arena_bots.php');
include_once($path.'inc/boi_vid.php');
$kind = isset($_GET['k']) ? $_GET['k'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($user_id != 1 || empty($udata['id']) || $udata['lvl'] < 10 || $id <= 0 || !in_array($kind, array('bot', 'ar'), true)) { header('Location: arena.php?'); exit; }
if ($kind == 'bot') {
    if (!arena_bots_init()) { $_SESSION['arena_notice'] = 'Не удалось подготовить ботов. Проверьте права базы данных на изменение таблицы arena_bots.'; header('Location: arena.php?'); exit; }
    $enemy = mysql_fetch_assoc(mysql_query("SELECT * FROM `arena_bots` WHERE `id`='$id' AND `hp`>0 LIMIT 1"));
    $enemyName = $enemy ? $enemy['name'] : '';
    $art = 'pic/arena_fighter.jpg';
} else {
    $enemy = mysql_fetch_assoc(mysql_query("SELECT * FROM `users` WHERE `id`='$id' AND `hp`>0 LIMIT 1"));
    $enemyName = $enemy ? $enemy['usr'] : '';
    $art = $enemy ? lico_igroka($enemy) : '';
    if (!$art || !is_file($art)) { $art = 'pic/arena_fighter.jpg'; }
}
if (!$enemy || ($kind == 'ar' && $enemy['usr'] == $log)) { $_SESSION['arena_notice'] = 'Противник недоступен: он уже побеждён или покинул арену.'; header('Location: arena.php?'); exit; }
$token = function_exists('random_bytes') ? bin2hex(random_bytes(20)) : sha1(uniqid(mt_rand(), true) . session_id());
$_SESSION['arena_turn'] = array('usr' => $log, 'id' => $id, 'kind' => $kind, 'token' => $token);
$err = isset($_SESSION['arena_error']) ? $_SESSION['arena_error'] : '';
unset($_SESSION['arena_error']);
include($path.'inc/head.php');
include($path.'inc/zag.php');
boi_stili();
$hp = max(0, intval($enemy['hp']));
$all = max(1, intval($enemy['hpall']));
$href = 'okar.php?k='.$kind.'&amp;id='.$id;
echo '<style>.af{max-width:480px;margin:auto;color:#e8dcbf}.af__head,.af__player{background:linear-gradient(#243044,#111620);border:1px solid #786342;border-radius:9px;padding:10px}.af__bar{height:12px;background:#171713;border-radius:8px;overflow:hidden}.af__bar i{display:block;height:100%;background:linear-gradient(#85f05d,#188820)}.af__art{height:380px;position:relative;background:#17140f url(/theme/g/plitki/arena.jpg) center/cover;border:1px solid #735d3b;overflow:hidden}.af__art>img{width:100%;height:100%;object-fit:contain;filter:drop-shadow(0 5px 10px #000)}.af__actions{position:absolute;bottom:10px;left:0;right:0;display:flex;justify-content:center;align-items:end;gap:7px;flex-wrap:wrap}.af__actions form{margin:0}.af__actions button{position:relative;width:55px;height:55px;border:2px solid #bba06b;border-radius:7px;background:#263a43;color:#fff;cursor:pointer;overflow:hidden}.af__actions button:disabled{opacity:.75;cursor:not-allowed}.af__cool{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.58);color:#fff;font:bold 16px Tahoma,Arial,sans-serif;text-shadow:0 1px 3px #000}.af__cool-track{position:absolute;bottom:2px;left:2px;right:2px;height:5px;background:#151515;border:1px solid #987643}.af__cool-track i{display:block;height:100%;background:#70cbef;width:0}.af__actions .af__attack{width:70px;height:70px;border-color:#e6bf42;background:#74431a;font-size:28px}.af__actions img{width:100%;height:100%;object-fit:cover}.af__player{margin-top:4px}.af__error{color:#ffb7a5}.af__log{padding:8px;max-height:120px;overflow:auto;font-size:12px}</style>';
echo '<div class="af"><div class="af__head"><b>'.htmlspecialchars($enemyName, ENT_QUOTES, 'UTF-8').'</b> · ур. '.intval($enemy['lvl']).'<div class="af__bar"><i style="width:'.boi_dolya($hp,$all).'%"></i></div>'.$hp.' / '.$all.'</div>';
echo '<div class="af__art"><img src="'.htmlspecialchars($art, ENT_QUOTES, 'UTF-8').'" alt=""/><div class="af__actions">';
if ($udata['hp'] > 0) {
$skills = array();
$req = mysql_query("SELECT * FROM `mag` WHERE `usr`='$log' AND `activ` != 'no' AND `tip` NOT IN ('bafzash','bafzat','bafkrit','resp','bafat','bafhp','bafmp','spoil','spoilall') ORDER BY `id`");
while ($m = mysql_fetch_assoc($req)) { $skills[] = $m; }
$weapon = mysql_fetch_assoc(mysql_query("SELECT `ruka` FROM `item` WHERE `usr`='$log' AND `tip`='weapon' AND `image`='yes' LIMIT 1"));
$hand = $weapon ? $weapon['ruka'] : '';
function arena_button($href, $token, $skill, $hand, $mpall) {
    $id = intval($skill['id']); $name = $skill['name'];
    $ost = max(0, intval($skill['time']) - time());
    $total = max(1, skil_otkat(max(0, intval(skil_shag($skill['mp'], max(1, intval($skill['lvl']))))), $mpall));
    $wrong = $skill['tip'] != 'hp' && $skill['tip'] != 'hpot' && !ruka_podhodit($skill['ruka'], $hand);
    $title = $name.($wrong ? ' · неподходящее оружие' : ($ost ? ' · откат '.$ost.' сек.' : ''));
    $img = 'pic/skils/'.$name.'.jpg';
    echo '<form method="post" action="'.$href.'"><input type="hidden" name="token" value="'.$token.'"/><button name="skill" value="'.$id.'" title="'.htmlspecialchars($title, ENT_QUOTES, 'UTF-8').'"'.($wrong || $ost ? ' disabled="disabled"' : '').(!$wrong && $ost ? ' data-ready="'.$ost.'" data-total="'.$total.'"' : '').'>';
    if (is_file($img)) { echo '<img src="'.htmlspecialchars($img, ENT_QUOTES, 'UTF-8').'" alt="'.htmlspecialchars($name, ENT_QUOTES, 'UTF-8').'"/>'; }
    else { echo htmlspecialchars(function_exists('mb_substr') ? mb_substr($name, 0, 3, 'UTF-8') : substr($name, 0, 3), ENT_QUOTES, 'UTF-8'); }
    if (!$wrong && $ost) { echo '<span class="af__cool" aria-hidden="true"><span class="af__cool-time">'.$ost.'</span><span class="af__cool-track"><i></i></span></span>'; }
    echo '</button></form>';
}
$mid = (int)ceil(count($skills)/2);
foreach (array_slice($skills, 0, $mid) as $m) { arena_button($href, $token, $m, $hand, $udata['mpall']); }
echo '<form method="post" action="'.$href.'"><input type="hidden" name="token" value="'.$token.'"/><button class="af__attack" name="skill" value="0" title="Атаковать">⚔</button></form>';
foreach (array_slice($skills, $mid) as $m) { arena_button($href, $token, $m, $hand, $udata['mpall']); }
} else { echo '<b class="af__error">Вы проиграли бой. Восстановите здоровье, чтобы сражаться снова.</b>'; }
echo '</div></div><div class="af__player"><b>'.htmlspecialchars($log, ENT_QUOTES, 'UTF-8').'</b><div class="af__bar"><i style="width:'.boi_dolya($udata['hp'],$udata['hpall']).'%"></i></div>HP '.max(0,intval($udata['hp'])).' / '.intval($udata['hpall']).' · MP '.max(0,intval($udata['mp'])).' / '.intval($udata['mpall']).'</div>';
if ($err) { echo '<p class="af__error">'.htmlspecialchars($err, ENT_QUOTES, 'UTF-8').'</p>'; }
echo '<div class="af__log">';
$r = mysql_query("SELECT `text` FROM `logar` WHERE `usr`='$log' AND `place`='battle' ORDER BY `id` DESC LIMIT 5");
while ($row = mysql_fetch_assoc($r)) { echo '<div>'.htmlspecialchars($row['text'], ENT_QUOTES, 'UTF-8').'</div>'; }
echo '</div><a href="arena.php?">Покинуть бой</a></div><script>document.querySelectorAll("button[data-ready]").forEach(function(b){var left=parseInt(b.getAttribute("data-ready"),10)||0,total=Math.max(1,parseInt(b.getAttribute("data-total"),10)||left),end=Date.now()+left*1000,overlay=b.querySelector(".af__cool"),label=b.querySelector(".af__cool-time"),bar=b.querySelector(".af__cool-track i");function update(){var remain=Math.max(0,(end-Date.now())/1000);if(label)label.textContent=Math.ceil(remain);if(bar)bar.style.width=Math.max(0,Math.min(100,(total-remain)*100/total))+"%";if(remain<=0){clearInterval(timer);b.disabled=false;if(overlay)overlay.remove();}}var timer=setInterval(update,200);update();});</script>';
include($path.'inc/down.php');
