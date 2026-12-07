<?php
defined('PROTECTOR') or die('Error: restricted access');

/*
 * Боты для Арены Крови.
 *
 * Когда на арене нет живых соперников, игрок может биться с ботами.
 * Боты — постоянные персонажи в таблице arena_bots: у каждого своё
 * имя, уровень, класс и здоровье. Убитого бота не нужно создавать
 * заново — он возрождается через 10 минут с полным HP.
 *
 * Таблица создаётся и наполняется автоматически при первом заходе
 * на арену, поэтому ручная миграция на сервере не нужна. Для чистых
 * установок та же таблица продублирована в shema.sql.
 */

/* Resistance and counterattack depend on level difference, without changing
   stored bots, their current HP, respawn timer, rewards, or player PvP. */
function arena_bot_level_gap($player_level, $bot_level) {
    return max(0, min(50, (int)$bot_level - (int)$player_level));
}
function arena_bot_damage_multiplier($player_level, $bot_level) {
    return 1.0 - 0.016 * arena_bot_level_gap($player_level, $bot_level);
}
function arena_bot_counter_damage($base_damage, $player_hpall, $player_level, $bot_level, $roll) {
    $gap = arena_bot_level_gap($player_level, $bot_level);
    $max_hp = max(1, (int)$player_hpall);
    // Even a well-armoured player takes a modest hit; greater level gaps
    // increase the minimum, but the existing 34% anti-one-shot cap remains.
    $minimum = max(1, round($max_hp * (0.08 + 0.0026 * $gap)));
    $roll = max(85, min(115, (int)$roll));
    $damage = max(1, round(max(0, (float)$base_damage, $minimum) * $roll / 100));
    return (int)min($damage, max(1, round($max_hp * 0.34)));
}

/* Статы бота по уровню. Ориентир — таблица mobs (мобы того же уровня
   игрок фармит каждый день, значит бот будет по силам, но не игрушкой):
   lvl 50 — HP ~1958, атака ~213, защита ~200. */
function arena_bot_stats($lvl, $klas) {
	$lvl = max(10, intval($lvl));
	$hpall = round((38 * $lvl + 60) * 1.1);
	$att = round(4.2 * $lvl + 10);
	$def = round(3.8 * $lvl + 5);
	if ($klas == 'wizard') {
		return array(
			'hpall' => $hpall,
			'matt' => $att, 'patt' => round($att * 0.85),
			'mdef' => $def, 'pdef' => round($def * 0.85),
		);
	}
	return array(
		'hpall' => $hpall,
		'patt' => $att, 'matt' => round($att * 0.85),
		'pdef' => $def, 'mdef' => round($def * 0.85),
	);
}

/* Ранний SQL-дамп создавал эту таблицу без ключа и AUTO_INCREMENT.
   Сначала сохраняем существующих ботов, исправляя нулевые и повторные ID,
   затем включаем автоматическое назначение ID для будущих записей. */
function arena_bots_fix_ids() {
    $col = mysql_fetch_assoc(mysql_query("SHOW COLUMNS FROM `arena_bots` LIKE 'id'"));
    $keys = mysql_query("SHOW INDEX FROM `arena_bots` WHERE `Column_name`='id' AND `Non_unique`=0");
    if (!$col || !$keys) { return false; }
    $unique = mysql_num_rows($keys) > 0;
    if ($unique && stripos($col['Extra'], 'auto_increment') !== false) { return true; }
    $lock = mysql_fetch_assoc(mysql_query("SELECT GET_LOCK('lin2_arena_bot_ids', 5) AS `locked`"));
    if (!$lock || intval($lock['locked']) != 1) { return false; }
    // Another request may have repaired it while we were waiting for the lock.
    $col = mysql_fetch_assoc(mysql_query("SHOW COLUMNS FROM `arena_bots` LIKE 'id'"));
    $keys = mysql_query("SHOW INDEX FROM `arena_bots` WHERE `Column_name`='id' AND `Non_unique`=0");
    if (!$col || !$keys) { mysql_query("SELECT RELEASE_LOCK('lin2_arena_bot_ids')"); return false; }
    $unique = mysql_num_rows($keys) > 0;
    if ($unique && stripos($col['Extra'], 'auto_increment') !== false) {
        mysql_query("SELECT RELEASE_LOCK('lin2_arena_bot_ids')"); return true;
    }

    $ok = true;
    // Пока ID не уникальны, меняем по одной строке, не трогая остальные поля.
    $r = mysql_query("SELECT MAX(`id`) AS `max_id` FROM `arena_bots`");
    $row = $r ? mysql_fetch_assoc($r) : false;
    if (!$row) { $ok = false; }
    $next = $row ? max(0, intval($row['max_id'])) : 0;
    if ($ok) {
        $r = mysql_query("SELECT `id`, COUNT(*) AS `cnt` FROM `arena_bots` GROUP BY `id` HAVING `id` <= 0 OR COUNT(*) > 1");
        if (!$r) { $ok = false; }
        else {
            while ($group = mysql_fetch_assoc($r)) {
                $old = intval($group['id']);
                $count = intval($group['cnt']) - ($old > 0 ? 1 : 0);
                for ($i = 0; $i < $count; $i++) {
                    $next++;
                    if (!mysql_query("UPDATE `arena_bots` SET `id`='$next' WHERE `id`='$old' LIMIT 1") || mysql_affected_rows() != 1) { $ok = false; break 2; }
                }
            }
        }
    }
    if ($ok) {
        $sql = $unique
            ? "ALTER TABLE `arena_bots` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT"
            : "ALTER TABLE `arena_bots` ADD UNIQUE KEY `arena_bots_id` (`id`), MODIFY `id` int(11) NOT NULL AUTO_INCREMENT";
        $ok = (bool)mysql_query($sql);
    }
    mysql_query("SELECT RELEASE_LOCK('lin2_arena_bot_ids')");
    return $ok;
}

/* Создаёт таблицу при первом запуске, сеет состав ботов и
   возрождает тех, у кого вышел срок. */
function arena_bots_init() {
	mysql_query("CREATE TABLE IF NOT EXISTS `arena_bots` (
		`id` int(11) NOT NULL AUTO_INCREMENT,
		`name` varchar(30) NOT NULL,
		`lvl` int(11) NOT NULL,
		`klas` varchar(10) NOT NULL,
		`hp` int(11) NOT NULL,
		`hpall` int(11) NOT NULL,
		`patt` int(11) NOT NULL,
		`matt` int(11) NOT NULL,
		`pdef` int(11) NOT NULL,
		`mdef` int(11) NOT NULL,
		`respawn` int(11) NOT NULL DEFAULT 0,
		PRIMARY KEY (`id`)
	) ENGINE=MyISAM DEFAULT CHARSET=utf8");

	if (!arena_bots_fix_ids()) { return false; }

	if (mysql_num_rows(mysql_query("SELECT `id` FROM `arena_bots` LIMIT 1")) == 0) {
		$bots = array(
			array('Тень',     20, 'fighert'),
			array('Волк',     25, 'wizard'),
			array('Клык',     30, 'fighert'),
			array('Сова',     35, 'wizard'),
			array('Рысь',     40, 'fighert'),
			array('Ворон',    45, 'wizard'),
			array('Гром',     50, 'fighert'),
			array('Пепел',    55, 'wizard'),
			array('Клинок',   60, 'fighert'),
			array('Мгла',     70, 'wizard'),
			array('Зверь',    80, 'fighert'),
			array('Призрак',  85, 'wizard'),
		);
		foreach ($bots as $b) {
			$st = arena_bot_stats($b[1], $b[2]);
			mysql_query("INSERT INTO `arena_bots`
				SET `name` = '".$b[0]."', `lvl` = '".$b[1]."', `klas` = '".$b[2]."',
				`hp` = '".$st['hpall']."', `hpall` = '".$st['hpall']."',
				`patt` = '".$st['patt']."', `matt` = '".$st['matt']."',
				`pdef` = '".$st['pdef']."', `mdef` = '".$st['mdef']."'");
		}
	}

	// Новички на уже существующих аренах тоже получают соперников.
	foreach (array(array('Новобранец', 10, 'fighert'), array('Ученик', 15, 'wizard')) as $b) {
		$name = mysql_real_escape_string($b[0]);
		$st = arena_bot_stats($b[1], $b[2]);
		mysql_query("INSERT INTO `arena_bots` (`name`,`lvl`,`klas`,`hp`,`hpall`,`patt`,`matt`,`pdef`,`mdef`) SELECT '$name', '$b[1]', '$b[2]', '{$st['hpall']}', '{$st['hpall']}', '{$st['patt']}', '{$st['matt']}', '{$st['pdef']}', '{$st['mdef']}' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `arena_bots` WHERE `name`='$name')");
	}

	// Старые записи могли остаться без таймера возрождения.
	mysql_query("UPDATE `arena_bots` SET `hp`=`hpall` WHERE `hp` <= 0 AND `respawn` <= 0 AND `hpall` > 0");
	// Возрождаем ботов, у которых вышел срок (10 минут после смерти).
	$now = time();
	mysql_query("UPDATE `arena_bots` SET `hp` = `hpall`, `respawn` = 0
		WHERE `respawn` > 0 AND `respawn` <= '$now'");
	return true;
}
?>
