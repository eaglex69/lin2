<?php
defined('PROTECTOR') or die('Error: restricted access');

/* First season stays open until explicitly changed by an administrator. */
function season_id() { return 'winter-1'; }
function season_level($points) { return min(30, 1 + (int)floor(max(0, (int)$points) / 100)); }
function season_kit($gender) {
    if ($gender !== 'm' && $gender !== 'w') { return array(); }
    $suffix = $gender === 'w' ? 'Снегурочки' : 'Деда Мороза';
    return array(
        array('golova', 'Шапка '.$suffix, 40, 0),
        array('body', 'Шуба '.$suffix, 140, 10),
        array('pants', 'Штаны '.$suffix, 65, 0),
        array('ruki', 'Перчатки '.$suffix, 30, 5),
        array('nogi', 'Сапоги '.$suffix, 35, 5),
    );
}

/* Tables are created on demand for existing installations. Never alter existing
   quest data or rewrite the shop catalogue. */
function season_failure($stage) {
    $GLOBALS['season_error_stage'] = $stage;
    $code = function_exists('mysql_errno') ? (int)mysql_errno() : 0;
    $detail = function_exists('mysql_error') ? mysql_error() : '';
    error_log('Season pass ['.$stage.'] MySQL '.$code.': '.$detail);
    return false;
}
function season_init() {
    static $ready = null;
    if ($ready !== null) return $ready;
    $ready = false;
    $tables = array(
        "CREATE TABLE IF NOT EXISTS `season_config` (`season` varchar(32) NOT NULL, `started` int unsigned NOT NULL, PRIMARY KEY (`season`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
        "CREATE TABLE IF NOT EXISTS `season_tasks` (`season` varchar(32) NOT NULL, `user_id` int NOT NULL, `task_id` int NOT NULL, `period` varchar(16) NOT NULL, `points` int NOT NULL, PRIMARY KEY (`season`,`user_id`,`task_id`,`period`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
        "CREATE TABLE IF NOT EXISTS `season_claims` (`season` varchar(32) NOT NULL, `user_id` int NOT NULL, `gender` varchar(2) NOT NULL, `delivered` int NOT NULL DEFAULT 0, PRIMARY KEY (`season`,`user_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8"
    );
    $names = array('season_config', 'season_tasks', 'season_claims');
    foreach ($tables as $i => $sql) {
        // A provisioned installation need not grant CREATE to the web user.
        if (!mysql_query("SELECT 1 FROM `".$names[$i]."` LIMIT 0") && !mysql_query($sql)) return season_failure('schema');
    }
    $season = mysql_real_escape_string(season_id());
    if (!mysql_query("INSERT IGNORE INTO `season_config` (`season`,`started`) VALUES ('$season',".time().")")) return season_failure('config');
    $ready = true;
    return true;
}

/* Copy claimed tasks before their daily/weekly rows are purged. Unique keys
   make retries and concurrent task claims idempotent. */
function season_sync($user_id = 0) {
    if (!season_init()) return false;
    $season = mysql_real_escape_string(season_id());
    $filter = (int)$user_id > 0 ? ' AND u.`id`='.(int)$user_id : '';
    $ok = mysql_query("INSERT IGNORE INTO `season_tasks` (`season`,`user_id`,`task_id`,`period`,`points`) SELECT '$season',u.`id`,v.`zad`,v.`period`,CASE WHEN LEFT(v.`period`,1)='w' THEN 30 ELSE 10 END FROM `zad_vzyato` v JOIN `users` u ON u.`usr`=v.`usr` COLLATE utf8_unicode_ci JOIN `season_config` c ON c.`season`='$season' WHERE v.`time` >= c.`started` AND LEFT(v.`period`,1) IN ('d','w')$filter");
    return $ok ? true : season_failure('sync');
}
function season_points($user_id) {
    $id = (int)$user_id; $season = mysql_real_escape_string(season_id());
    $r = mysql_query("SELECT COALESCE(SUM(`points`),0) AS `points` FROM `season_tasks` WHERE `season`='$season' AND `user_id`=$id");
    $row = $r ? mysql_fetch_assoc($r) : false;
    return $row ? (int)$row['points'] : season_failure('points');
}
function season_item_schema() {
    $r = mysql_query("SHOW COLUMNS FROM `item` LIKE 'season_award'");
    if (!$r) return false;
    if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `item` ADD COLUMN `season_award` varchar(64) DEFAULT NULL")) {
        $r = mysql_query("SHOW COLUMNS FROM `item` LIKE 'season_award'");
        if (!$r || !mysql_num_rows($r)) return false;
    }
    $r = mysql_query("SHOW INDEX FROM `item` WHERE `Column_name`='season_award' AND `Non_unique`=0");
    if (!$r) return false;
    if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `item` ADD UNIQUE KEY `season_award_unique` (`season_award`)")) {
        $r = mysql_query("SHOW INDEX FROM `item` WHERE `Column_name`='season_award' AND `Non_unique`=0");
        if (!$r || !mysql_num_rows($r)) return false;
    }
    return true;
}
function season_claim_row($user_id) {
    $id = (int)$user_id; $season = mysql_real_escape_string(season_id());
    $r = mysql_query("SELECT `gender`,`delivered` FROM `season_claims` WHERE `season`='$season' AND `user_id`=$id LIMIT 1");
    return $r ? mysql_fetch_assoc($r) : false;
}
function season_claim($user_id) {
    $id = (int)$user_id;
    if ($id <= 0 || !season_init() || !season_item_schema() || !season_sync($id)) return array('ok'=>false, 'message'=>'Пропуск временно недоступен. Проверьте права базы данных.');
    $lock = 'season_'.substr(sha1(season_id().':'.$id), 0, 40);
    $r = mysql_query("SELECT GET_LOCK('$lock', 5) AS `acquired`");
    $row = $r ? mysql_fetch_assoc($r) : false;
    if (!$row || (int)$row['acquired'] !== 1) return array('ok'=>false, 'message'=>'Выдача уже выполняется. Попробуйте позже.');
    $result = season_claim_locked($id);
    mysql_query("SELECT RELEASE_LOCK('$lock')");
    return $result;
}
function season_claim_locked($id) {
    $season = mysql_real_escape_string(season_id());
    $points = season_points($id);
    if ($points === false || season_level($points) < 30) return array('ok'=>false, 'message'=>'Комплект доступен на 30-м уровне пропуска.');
    $r = mysql_query("SELECT `usr`,`pol` FROM `users` WHERE `id`=$id LIMIT 1");
    $user = $r ? mysql_fetch_assoc($r) : false;
    if (!$user || !in_array($user['pol'], array('m','w'), true)) return array('ok'=>false, 'message'=>'Не удалось определить пол персонажа. Обратитесь к администрации.');
    $gender = mysql_real_escape_string($user['pol']);
    if (!mysql_query("INSERT IGNORE INTO `season_claims` (`season`,`user_id`,`gender`,`delivered`) VALUES ('$season',$id,'$gender',0)")) return array('ok'=>false, 'message'=>'Не удалось начать выдачу.');
    $claim = season_claim_row($id);
    if (!$claim || !season_kit($claim['gender'])) return array('ok'=>false, 'message'=>'Не удалось прочитать состояние награды.');
    $mask = (int)$claim['delivered'];
    if (($mask & 31) === 31) return array('ok'=>false, 'message'=>'Комплект уже получен.');
    $usr = mysql_real_escape_string($user['usr']);
    foreach (season_kit($claim['gender']) as $i => $part) {
        $bit = 1 << $i;
        if ($mask & $bit) continue;
        $token = mysql_real_escape_string('season-'.sha1(season_id().':'.$id.':'.$i));
        $tip = mysql_real_escape_string($part[0]); $name = mysql_real_escape_string($part[1]);
        $exists = mysql_query("SELECT `id` FROM `item` WHERE `season_award`='$token' LIMIT 1");
        if (!$exists) return array('ok'=>false, 'message'=>'Выдача приостановлена. Повторите получение позже.');
        if (!mysql_num_rows($exists)) {
            $sql = "INSERT INTO `item` (`usr`,`tip`,`ruka`,`name`,`cena`,`patt`,`matt`,`pdef`,`mdef`,`time`,`soul`,`spirit`,`num`,`nlvl`,`image`,`season_award`) VALUES ('$usr','$tip','ps','$name',0,0,0,".(int)$part[2].",".(int)$part[3].",0,0,0,0,20,'not','$token')";
            if (!mysql_query($sql)) return array('ok'=>false, 'message'=>'Выдача приостановлена. Повторите получение позже.');
        }
        if (!mysql_query("UPDATE `season_claims` SET `delivered`=`delivered` | $bit WHERE `season`='$season' AND `user_id`=$id LIMIT 1")) return array('ok'=>false, 'message'=>'Выдача приостановлена. Повторите получение позже.');
        $mask |= $bit;
    }
    return array('ok'=>true, 'message'=>'Комплект '.($claim['gender'] === 'w' ? 'Снегурочки' : 'Деда Мороза').' получен. Предметы находятся в инвентаре.');
}
