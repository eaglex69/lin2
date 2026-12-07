<?php
defined('PROTECTOR') or die('Error: restricted access');

/* First season stays open until explicitly changed by an administrator. */
function season_id() { return 'winter-1'; }
function season_level($points) { return min(30, 1 + (int)floor(max(0, (int)$points) / 100)); }
// Each level also unlocks one part of the existing kit every six levels.
function season_level_reward($level) {
    $level = (int)$level;
    if ($level < 1 || $level > 30) return false;
    return array('money'=>10000 * $level, 'coin'=>max(1, (int)ceil($level / 5)), 'exp'=>5000 * $level,
        'part'=>($level % 6 === 0 ? (int)($level / 6) - 1 : null));
}
function season_reward_schema() {
    $r = mysql_query("SHOW COLUMNS FROM `users` LIKE 'season_winter1_rewards'");
    if (!$r) return false;
    if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `users` ADD COLUMN `season_winter1_rewards` INT UNSIGNED NOT NULL DEFAULT 0")) {
        $r = mysql_query("SHOW COLUMNS FROM `users` LIKE 'season_winter1_rewards'");
        if (!$r || !mysql_num_rows($r)) return false;
    }
    return true;
}
function season_reward_mask($id) {
    $id = (int)$id;
    $r = mysql_query("SELECT `season_winter1_rewards` FROM `users` WHERE `id`=$id LIMIT 1");
    $row = $r ? mysql_fetch_assoc($r) : false;
    return $row ? (int)$row['season_winter1_rewards'] : false;
}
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
function season_claim($user_id, $level) {
    $id = (int)$user_id; $level = (int)$level; $reward = season_level_reward($level);
    if ($id <= 0 || !$reward) return array('ok'=>false, 'message'=>'Неизвестная награда.');
    if (!season_init() || !season_reward_schema() || !season_sync($id)) return array('ok'=>false, 'message'=>'Пропуск временно недоступен. Проверьте права базы данных.');
    if ($reward['part'] !== null && !season_item_schema()) return array('ok'=>false, 'message'=>'Не удалось подготовить выдачу предмета.');
    $lock = 'season_'.substr(sha1(season_id().':'.$id), 0, 40);
    $r = mysql_query("SELECT GET_LOCK('$lock', 5) AS `acquired`");
    $row = $r ? mysql_fetch_assoc($r) : false;
    if (!$row || (int)$row['acquired'] !== 1) return array('ok'=>false, 'message'=>'Выдача уже выполняется. Попробуйте позже.');
    $result = season_claim_locked($id, $level, $reward);
    mysql_query("SELECT RELEASE_LOCK('$lock')");
    return $result;
}
function season_claim_locked($id, $level, $reward) {
    $points = season_points($id);
    if ($points === false || season_level($points) < $level) return array('ok'=>false, 'message'=>'Этот уровень ещё не открыт.');
    $mask = season_reward_mask($id);
    if ($mask === false) return array('ok'=>false, 'message'=>'Не удалось прочитать награды.');
    $bit = 1 << ($level - 1);
    $already = ($mask & $bit) !== 0;
    // Currencies and claim marker are changed in the same atomic users update.
    if (!$already) {
        $money = (int)$reward['money']; $coin = (int)$reward['coin']; $exp = (int)$reward['exp'];
        $ok = mysql_query("UPDATE `users` SET `money`=`money`+$money, `almaz`=`almaz`+$coin, `exp`=COALESCE(`exp`,0)+$exp, `season_winter1_rewards`=`season_winter1_rewards` | $bit WHERE `id`=$id AND (`season_winter1_rewards` & $bit)=0 LIMIT 1");
        if (!$ok) return array('ok'=>false, 'message'=>'Не удалось начислить награду. Попробуйте позже.');
        if (mysql_affected_rows() !== 1) return array('ok'=>false, 'message'=>'Награда уже получена.');
    }
    if ($reward['part'] !== null) {
        $itemResult = season_deliver_kit_part($id, $reward['part']);
        if (!$itemResult['ok']) return $itemResult;
        if ($already && !$itemResult['delivered']) return array('ok'=>false, 'message'=>'Награда уже получена.');
    } elseif ($already) return array('ok'=>false, 'message'=>'Награда уже получена.');
    return array('ok'=>true, 'message'=>'Награда за '.$level.' уровень получена.');
}
function season_deliver_kit_part($id, $i) {
    $season = mysql_real_escape_string(season_id());
    $r = mysql_query("SELECT `usr`,`pol` FROM `users` WHERE `id`=$id LIMIT 1");
    $user = $r ? mysql_fetch_assoc($r) : false;
    if (!$user || !in_array($user['pol'], array('m','w'), true)) return array('ok'=>false, 'message'=>'Деньги и опыт начислены, но пол персонажа не определён. Обратитесь к администрации.');
    $gender = mysql_real_escape_string($user['pol']);
    if (!mysql_query("INSERT IGNORE INTO `season_claims` (`season`,`user_id`,`gender`,`delivered`) VALUES ('$season',$id,'$gender',0)")) return array('ok'=>false, 'message'=>'Выдача предмета приостановлена. Повторите получение.');
    $claim = season_claim_row($id);
    if (!$claim || !season_kit($claim['gender'])) return array('ok'=>false, 'message'=>'Не удалось прочитать состояние предмета.');
    $bit = 1 << $i;
    if ((int)$claim['delivered'] & $bit) return array('ok'=>true, 'delivered'=>false);
    $part = season_kit($claim['gender'])[$i];
    $usr = mysql_real_escape_string($user['usr']);
    $token = mysql_real_escape_string('season-'.sha1(season_id().':'.$id.':'.$i));
    $tip = mysql_real_escape_string($part[0]); $name = mysql_real_escape_string($part[1]);
    $exists = mysql_query("SELECT `id` FROM `item` WHERE `season_award`='$token' LIMIT 1");
    if (!$exists) return array('ok'=>false, 'message'=>'Выдача предмета приостановлена. Повторите получение.');
    if (!mysql_num_rows($exists)) {
        $sql = "INSERT INTO `item` (`usr`,`tip`,`ruka`,`name`,`cena`,`patt`,`matt`,`pdef`,`mdef`,`time`,`soul`,`spirit`,`num`,`nlvl`,`image`,`season_award`) VALUES ('$usr','$tip','ps','$name',0,0,0,".(int)$part[2].",".(int)$part[3].",0,0,0,0,20,'not','$token')";
        if (!mysql_query($sql)) return array('ok'=>false, 'message'=>'Выдача предмета приостановлена. Повторите получение.');
    }
    if (!mysql_query("UPDATE `season_claims` SET `delivered`=`delivered` | $bit WHERE `season`='$season' AND `user_id`=$id LIMIT 1")) return array('ok'=>false, 'message'=>'Выдача предмета приостановлена. Повторите получение.');
    return array('ok'=>true, 'delivered'=>true);
}
