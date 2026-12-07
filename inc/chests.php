<?php
defined('PROTECTOR') or die('Error: restricted access');

function chest_catalog() {
    return array(
        'common' => array('name'=>'Обычный', 'column'=>'chest_common', 'delay'=>10800, 'money'=>array(400,900), 'exp'=>array(100,250), 'coin_chance'=>2, 'item_chance'=>1),
        'rare' => array('name'=>'Редкий', 'column'=>'chest_rare', 'delay'=>21600, 'money'=>array(1500,3000), 'exp'=>array(400,800), 'coin_chance'=>4, 'item_chance'=>2),
        'legendary' => array('name'=>'Легендарный', 'column'=>'chest_legendary', 'delay'=>86400, 'money'=>array(5000,9000), 'exp'=>array(1200,2500), 'coin_chance'=>6, 'item_chance'=>3),
    );
}

/* The cooldown, currencies and pending item are recorded in one users update. */
function chest_init() {
    $columns = array('chest_common'=>'BIGINT NOT NULL DEFAULT 0', 'chest_rare'=>'BIGINT NOT NULL DEFAULT 0', 'chest_legendary'=>'BIGINT NOT NULL DEFAULT 0', 'chest_pending_id'=>'INT NOT NULL DEFAULT 0', 'chest_pending_token'=>"VARCHAR(64) NOT NULL DEFAULT ''");
    foreach ($columns as $col=>$type) {
        $r = mysql_query("SHOW COLUMNS FROM `users` LIKE '$col'");
        if (!$r) { return false; }
        if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `users` ADD COLUMN `$col` $type")) {
            $r = mysql_query("SHOW COLUMNS FROM `users` LIKE '$col'");
            if (!$r || !mysql_num_rows($r)) { return false; }
        }
    }
    $r = mysql_query("SHOW COLUMNS FROM `item` LIKE 'chest_award'");
    if (!$r) { return false; }
    if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `item` ADD COLUMN `chest_award` VARCHAR(64) DEFAULT NULL")) {
        $r = mysql_query("SHOW COLUMNS FROM `item` LIKE 'chest_award'");
        if (!$r || !mysql_num_rows($r)) { return false; }
    }
    $r = mysql_query("SHOW INDEX FROM `item` WHERE `Column_name`='chest_award' AND `Non_unique`=0");
    if (!$r) { return false; }
    if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `item` ADD UNIQUE KEY `chest_award_unique` (`chest_award`)")) {
        $r = mysql_query("SHOW INDEX FROM `item` WHERE `Column_name`='chest_award' AND `Non_unique`=0");
        if (!$r || !mysql_num_rows($r)) { return false; }
    }
    return true;
}

/* MyISAM cannot commit a users update and an item insertion as a transaction.
   Persist the won item first; a unique token makes retries idempotent while
   it remains in the inventory. Failed deliveries stay pending for retry. */
function chest_deliver($user_id) {
    $id = (int)$user_id;
    $r = mysql_query("SELECT `chest_pending_id`, `chest_pending_token` FROM `users` WHERE `id`=$id LIMIT 1");
    $pending = $r ? mysql_fetch_assoc($r) : false;
    if (!$pending) { return false; }
    $shopid = (int)$pending['chest_pending_id'];
    if (!$shopid) { return true; }
    $token = mysql_real_escape_string($pending['chest_pending_token']);
    if ($token === '') { return false; }
    $r = mysql_query("SELECT `id` FROM `item` WHERE `chest_award`='$token' LIMIT 1");
    if (!$r) { return false; }
    if (!mysql_num_rows($r)) {
        $sql = "INSERT INTO `item` (`usr`,`tip`,`ruka`,`name`,`cena`,`patt`,`matt`,`pdef`,`mdef`,`time`,`soul`,`spirit`,`num`,`nlvl`,`image`,`chest_award`) SELECT u.`usr`,s.`tip`,s.`tip2`,s.`name`,s.`cena`,s.`patt`,s.`matt`,s.`pdef`,s.`mdef`,s.`time`,s.`soul`,s.`spirit`,0,s.`nlvl`,'not','$token' FROM `users` u JOIN `shop` s ON s.`id`=$shopid WHERE u.`id`=$id AND u.`chest_pending_id`=$shopid AND u.`chest_pending_token`='$token'";
        if (!mysql_query($sql) || mysql_affected_rows() !== 1) {
            $r = mysql_query("SELECT `id` FROM `item` WHERE `chest_award`='$token' LIMIT 1");
            if (!$r || !mysql_num_rows($r)) { return false; }
        }
    }
    return (bool)mysql_query("UPDATE `users` SET `chest_pending_id`=0, `chest_pending_token`='' WHERE `id`=$id AND `chest_pending_token`='$token' LIMIT 1");
}

function chest_open($user_id, $kind, $now, $level = 1) {
    $catalog = chest_catalog();
    if (!isset($catalog[$kind]) || (int)$user_id <= 0) { return array('ok'=>false, 'message'=>'Неизвестный сундук.'); }
    $chest = $catalog[$kind];
    $money = mt_rand($chest['money'][0], $chest['money'][1]);
    $exp = mt_rand($chest['exp'][0], $chest['exp'][1]);
    $coin = mt_rand(1,100) <= $chest['coin_chance'] ? 1 : 0;
    $shopid = 0; $itemname = ''; $token = '';
    if (mt_rand(1,100) <= $chest['item_chance']) {
        $lvl = max(0, (int)$level); $min = max(0, $lvl - 20);
        $r = mysql_query("SELECT `id`,`name` FROM `shop` WHERE `city` != '' AND `nlvl` BETWEEN $min AND $lvl AND `cena` <= 2147483647 ORDER BY RAND() LIMIT 1");
        $item = $r ? mysql_fetch_assoc($r) : false;
        if ($item) { $shopid = (int)$item['id']; $itemname = $item['name']; $token = bin2hex(random_bytes(24)); }
    }
    $now = (int)$now; $until = $now + $chest['delay']; $id = (int)$user_id;
    $column = $chest['column'];
    $ok = mysql_query("UPDATE `users` SET `$column`=$until, `money`=`money`+$money, `exp`=COALESCE(`exp`,0)+$exp, `almaz`=`almaz`+$coin, `chest_pending_id`=$shopid, `chest_pending_token`='$token' WHERE `id`=$id AND `$column` <= $now AND `chest_pending_id`=0 LIMIT 1");
    if (!$ok) { return array('ok'=>false, 'message'=>'Не удалось выдать награду. Попробуйте позже.'); }
    if (mysql_affected_rows() !== 1) { return array('ok'=>false, 'message'=>'Сундук ещё восстанавливается или вещь ожидает выдачи. Обновите страницу.'); }
    $message = 'Получено: '.$money.' аден, '.$exp.' опыта'.($coin ? ', 1 Coin of Luck' : '').'.';
    if ($shopid) {
        $delivered = chest_deliver($id);
        $message .= $delivered ? ' Вещь: '.$itemname.'.' : ' Выпала вещь '.$itemname.': выдача ожидает повторной попытки при обновлении страницы.';
    }
    return array('ok'=>true, 'name'=>$chest['name'], 'money'=>$money, 'exp'=>$exp, 'coin'=>$coin, 'item'=>$itemname, 'delay'=>$chest['delay'], 'message'=>$message);
}
