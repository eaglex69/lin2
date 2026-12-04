<?php
defined('PROTECTOR') or die('Error: restricted access');

function chest_catalog() {
    return array(
        'common' => array('name'=>'Обычный', 'column'=>'chest_common', 'delay'=>10800, 'money'=>array(400,900), 'sp'=>array(20,50)),
        'rare' => array('name'=>'Редкий', 'column'=>'chest_rare', 'delay'=>21600, 'money'=>array(1500,3000), 'sp'=>array(60,120)),
        'legendary' => array('name'=>'Легендарный', 'column'=>'chest_legendary', 'delay'=>86400, 'money'=>array(5000,9000), 'sp'=>array(150,250)),
    );
}

/* Срок и награда записываются ОДНИМ обновлением users: повторные или
   параллельные запросы не смогут выдать награду второй раз. */
function chest_init() {
    foreach (chest_catalog() as $item) {
        $col = $item['column'];
        $r = mysql_query("SHOW COLUMNS FROM `users` LIKE '$col'");
        if (!$r) { return false; }
        if (!mysql_num_rows($r)) {
            if (!mysql_query("ALTER TABLE `users` ADD COLUMN `$col` BIGINT NOT NULL DEFAULT 0")) {
                // Другой запрос мог добавить колонку одновременно.
                $r = mysql_query("SHOW COLUMNS FROM `users` LIKE '$col'");
                if (!$r || !mysql_num_rows($r)) { return false; }
            }
        }
    }
    return true;
}
function chest_open($user_id, $kind, $now) {
    $catalog = chest_catalog();
    if (!isset($catalog[$kind]) || (int)$user_id <= 0) { return array('ok'=>false, 'message'=>'Неизвестный сундук.'); }
    $chest = $catalog[$kind];
    $money = mt_rand($chest['money'][0], $chest['money'][1]);
    $sp = mt_rand($chest['sp'][0], $chest['sp'][1]);
    $now = (int)$now; $until = $now + $chest['delay']; $id = (int)$user_id;
    $column = $chest['column'];
    $ok = mysql_query("UPDATE `users` SET `$column`=$until, `money`=`money`+$money, `sp`=`sp`+$sp WHERE `id`=$id AND `$column` <= $now LIMIT 1");
    if (!$ok) { return array('ok'=>false, 'message'=>'Не удалось выдать награду. Попробуйте позже.'); }
    if (mysql_affected_rows() !== 1) { return array('ok'=>false, 'message'=>'Сундук ещё восстанавливается. Обновите страницу.'); }
    return array('ok'=>true, 'name'=>$chest['name'], 'money'=>$money, 'sp'=>$sp, 'delay'=>$chest['delay'], 'message'=>'Получено: '.$money.' аден и '.$sp.' очков умений.');
}
