<?php
defined('PROTECTOR') or die('Error: restricted access');

/* Проверка умения выполняется на сервере, а не по состоянию кнопки. */
function arena_skill($id, &$player, $enemy, &$damage, &$error, $damage_multiplier = 1.0) {
    global $log;
    $id = intval($id);
    $damage_multiplier = max(0.0, min(1.0, (float)$damage_multiplier));
    if ($id === 0) { if ($damage_multiplier < 1) $damage = max(1, (int)round($damage * $damage_multiplier)); return true; }
    $r = mysql_query("SELECT * FROM `mag` WHERE `id`='$id' AND `usr`='$log' AND `activ` != 'no' AND `tip` NOT IN ('bafzash','bafzat','bafkrit','resp','bafat','bafhp','bafmp','spoil','spoilall') LIMIT 1");
    $skill = mysql_fetch_assoc($r);
    if (!$skill) { $error = 'Умение недоступно.'; return false; }
    $weapon = mysql_fetch_assoc(mysql_query("SELECT `ruka` FROM `item` WHERE `usr`='$log' AND `tip`='weapon' AND `image`='yes' LIMIT 1"));
    $hand = $weapon ? $weapon['ruka'] : '';
    if ($skill['tip'] != 'hp' && $skill['tip'] != 'hpot' && !ruka_podhodit($skill['ruka'], $hand)) { $error = 'Оружие не подходит умению.'; return false; }
    $level = max(1, intval($skill['lvl']));
    $mp = max(0, intval(skil_shag($skill['mp'], $level)));
    $hp = max(0, intval(skil_shag($skill['hp'], $level)));
    $heal = max(0, intval(skil_shag($skill['plushp'], $level)));
    $power = max(0, intval(skil_shag($skill['uron'], $level)));
    $now = time();
    if (intval($skill['time']) > $now) { $error = 'Умение ещё не готово.'; return false; }
    if ($mp > $player['mp'] || $hp >= $player['hp']) { $error = 'Недостаточно маны или здоровья.'; return false; }
    $attack = $player['klas'] == 'wizard' ? $player['matt'] : $player['patt'];
    $defence = $player['klas'] == 'wizard' ? $enemy['mdef'] : $enemy['pdef'];
    $powerAttack = $player['klas'] == 'wizard' ? $attack * (1 + $power * 0.037) : $attack + $power;
    $damage = max(1, round(max($powerAttack * .25, $powerAttack - $defence) * rand(85, 115) / 100));
    $damage = min($damage, max(1, round($enemy['hpall'] * .34)));
    if ($damage_multiplier < 1) $damage = max(1, (int)round($damage * $damage_multiplier));
    if ($skill['tip'] == 'hpot') { $heal = round($damage * $power / 300); }
    $until = $now + skil_otkat($mp, $player['mpall']);
    mysql_query("UPDATE `mag` SET `time`='$until' WHERE `id`='$id' AND `usr`='$log' AND (`time` IS NULL OR `time` <= '$now')");
    if (mysql_affected_rows() != 1) { $error = 'Умение ещё не готово.'; return false; }
    $player['mp'] = max(0, intval($player['mp']) - $mp);
    $player['hp'] = min(intval($player['hpall']), intval($player['hp']) - $hp + $heal);
    $uid = intval($player['id']);
    mysql_query("UPDATE `users` SET `hp`='{$player['hp']}', `mp`='{$player['mp']}' WHERE `id`='$uid'");
    return true;
}
