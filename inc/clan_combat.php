<?php
defined('PROTECTOR') or die('Error: restricted access');

// Calculations return a copy, never changing or persisting the base stats.
function clan_apply_stats($player, $bonuses) {
    if (!is_array($player) || !is_array($bonuses)) return $player;
    foreach (array('patt','matt','pdef','mdef') as $stat) {
        if (!isset($player[$stat])) continue;
        $percent = isset($bonuses[$stat]) ? max(0, min(100, (float)$bonuses[$stat])) : 0;
        $player[$stat] = (float)$player[$stat] * (1 + $percent / 100);
    }
    return $player;
}
function clan_combat_bonuses($player) {
    if (!is_array($player) || empty($player['clan'])) return array();
    $leader = mysql_real_escape_string($player['clan']);
    $r = mysql_query("SELECT `patt`,`matt`,`pdef`,`mdef` FROM `clan` WHERE `lider`='$leader' LIMIT 1");
    $row = $r ? mysql_fetch_assoc($r) : false;
    return is_array($row) ? $row : array();
}
function clan_combat_stats($player) {
    return clan_apply_stats($player, clan_combat_bonuses($player));
}
// Boss damage is a fixed percentage of HP, so preserve its baseline and
// reduce it only by the clan's physical defence multiplier.
function clan_boss_counter_damage($damage, $bonuses) {
    $percent = isset($bonuses['pdef']) ? max(0, min(100, (float)$bonuses['pdef'])) : 0;
    return max(1, round($damage / (1 + $percent / 100)));
}
// Older PvP skills have fixed power rather than scaling with player attack.
function clan_skill_damage($power, $player, $bonuses) {
    $key = isset($player['klas']) && $player['klas'] === 'wizard' ? 'matt' : 'patt';
    $percent = isset($bonuses[$key]) ? max(0, min(100, (float)$bonuses[$key])) : 0;
    return (float)$power * (1 + $percent / 100);
}
// Re-check role, balance and cap in the same UPDATE, including races.
function clan_skill_upgrade($clanLeader, $actor, $stat) {
    if (!in_array($stat, array('patt','matt','pdef','mdef'), true) || $clanLeader === '' || $actor === '') return false;
    $leader = mysql_real_escape_string($clanLeader); $actor = mysql_real_escape_string($actor);
    $sql = "UPDATE `clan` SET `col`=`col`-`$stat`, `point`=`point`-1, `$stat`=`$stat`+1 WHERE `lider`='$leader' AND (`lider`='$actor' OR `zam`='$actor') AND `point`>0 AND `$stat`>=0 AND `$stat`<100 AND `col`>=`$stat` LIMIT 1";
    return mysql_query($sql) && mysql_affected_rows() === 1;
}
