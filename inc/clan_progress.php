<?php
defined('PROTECTOR') or die('Error: restricted access');

/* Total clan XP required for the next level. Existing clan XP remains
   cumulative; existing clan levels and awarded points are never reduced. */
function clan_level_threshold($level) {
    $level = max(0, (int)$level);
    if ($level >= 50) return null;
    $next = $level + 1;
    return 50000 * $next * ($next + 1);
}
function clan_level_percent($level, $xp) {
    $level = max(0, (int)$level);
    $next = clan_level_threshold($level);
    if ($next === null) return 100;
    $previous = $level <= 1 ? 0 : clan_level_threshold($level - 1);
    return round(max(0, min(100, ((float)$xp - $previous) * 100 / ($next - $previous))), 2);
}
/* Apply every earned level. The old level is compared in each atomic UPDATE:
   concurrent visitors cannot award points twice or overwrite spent points. */
function clan_level_sync(&$clan) {
    if (empty($clan['id'])) return false;
    $id = (int)$clan['id'];
    if ($id <= 0) return false;
    // Старые кланы нулевого уровня получают стартовый уровень без списания XP.
    if ((int)$clan['lvl'] < 1) {
        if (!mysql_query("UPDATE `clan` SET `lvl`=1 WHERE `id`=$id AND `lvl`<1 LIMIT 1")) return false;
        $result = mysql_query("SELECT * FROM `clan` WHERE `id`=$id LIMIT 1");
        $current = $result ? mysql_fetch_assoc($result) : false;
        if (!$current || (int)$current['lvl'] < 1) return false;
        $clan = $current;
    }
    for ($tries = 0; $tries < 102; $tries++) {
        $level = max(0, (int)$clan['lvl']);
        $next = clan_level_threshold($level);
        if ($next === null || (float)$clan['exp'] < $next) return true;
        $points = 2 * ($level + 1);
        $ok = mysql_query("UPDATE `clan` SET `lvl`=`lvl`+1, `point`=COALESCE(`point`,0)+$points WHERE `id`=$id AND `lvl`=$level AND `exp` >= $next LIMIT 1");
        if (!$ok) return false;
        $updated = mysql_affected_rows();
        // Reload on success and on a race, including the current XP and points.
        $result = mysql_query("SELECT * FROM `clan` WHERE `id`=$id LIMIT 1");
        $current = $result ? mysql_fetch_assoc($result) : false;
        if (!$current) return false;
        if ($updated !== 1 && (int)$current['lvl'] === $level && (float)$current['exp'] >= $next) return false;
        $clan = $current;
    }
    return false;
}
