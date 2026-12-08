<?php
defined('PROTECTOR') or die('Error: restricted access');

// [name, slot, weapon type, player level, adena, P.Att, M.Att, P.Def, M.Def]
function clan_shop_catalog() {
    $grades = array(
        array('NG',0,2500,20,12,20), array('D',20,120000,60,38,50),
        array('C',40,650000,110,68,85), array('B',52,1800000,165,100,120),
        array('A',62,3500000,215,135,150), array('S',76,6500000,270,170,180),
        array('R',91,14000000,330,210,215)
    );
    $weapons = array('ydar'=>'Булава','luk'=>'Лук','kin'=>'Кинжал','sdv'=>'Парные клинки','kas'=>'Кастеты','kniga'=>'Магический посох','koppik'=>'Копьё','me4'=>'Меч','rap'=>'Рапира');
    $armor = array('golova'=>'Шлем','body'=>'Доспех','pants'=>'Штаны','plash'=>'Плащ','ruki'=>'Перчатки','nogi'=>'Сапоги','shit'=>'Щит','amulet'=>'Амулет','kolco'=>'Левое кольцо','rkolco'=>'Правое кольцо','poyas'=>'Левая серьга','rpoyas'=>'Правая серьга');
    $result = array();
    foreach ($grades as $g) {
        list($tag,$level,$price,$patk,$matk,$def)=$g;
        foreach ($weapons as $type=>$label) {
            $p = $type === 'luk' ? round($patk*1.3) : ($type === 'kniga' ? round($patk*.65) : $patk);
            $m = $type === 'kniga' ? round($matk*1.35) : $matk;
            $result[]=array($label.' клана '.$tag,'weapon',$type,$level,$price,$p,$m,0,0);
        }
        foreach ($armor as $slot=>$label) {
            $d = $slot === 'body' ? round($def*1.5) : (in_array($slot,array('pants','shit'),true) ? $def : round($def*.6));
            $magic = in_array($slot,array('amulet','kolco','rkolco','poyas','rpoyas','plash'),true) ? round($def*.45) : 0;
            if (in_array($slot,array('amulet','kolco','rkolco','poyas','rpoyas'),true)) $d=0;
            $result[]=array($label.' клана '.$tag,$slot,'ps',$level,$price,0,0,$d,$magic);
        }
    }
    return $result;
}
function clan_shop_install_catalog() {
    $items=clan_shop_catalog(); $marker=mysql_real_escape_string($items[count($items)-1][0]);
    $r=mysql_query("SELECT GET_LOCK('clan_shop_catalog',5) AS `acquired`"); $row=$r ? mysql_fetch_assoc($r) : false;
    if (!$row || (int)$row['acquired']!==1) return false;
    $ok=true;
    // Migrate only our own unchanged old reputation prices; custom prices stay intact.
    $old=array(0=>1,20=>2,40=>3,52=>4,62=>5,76=>6,91=>7); $clauses=array();
    foreach ($items as $v) {
        $n=mysql_real_escape_string($v[0]); $lvl=(int)$v[3]; $before=$old[$lvl]; $after=(int)$v[4];
        $clauses[]="WHEN `name`='$n' AND `nlvl`=$lvl AND `cena`=$before THEN $after";
    }
    $cases=implode(' ', $clauses);
    if (!mysql_query("UPDATE `shop_clan` SET `cena`=CASE $cases ELSE `cena` END WHERE `cena` BETWEEN 1 AND 7")) $ok=false;
    $r=mysql_query("SELECT `id` FROM `shop_clan` WHERE `name`='$marker' LIMIT 1");
    if (!$r) $ok=false;
    $complete=$r && mysql_num_rows($r)>0;
    foreach ($items as $v) {
        if (!$ok || $complete) break;
        $name=mysql_real_escape_string($v[0]); $slot=mysql_real_escape_string($v[1]); $type=mysql_real_escape_string($v[2]);
        $level=(int)$v[3]; $price=(int)$v[4]; $p=(int)$v[5]; $m=(int)$v[6]; $pd=(int)$v[7]; $md=(int)$v[8];
        $shots = $slot === 'weapon' ? 1 : 0;
        $sql="INSERT INTO `shop_clan` (`city`,`tip`,`tip2`,`name`,`cena`,`patt`,`matt`,`pdef`,`mdef`,`time`,`nlvl`,`soul`,`spirit`) SELECT 'fornost','$slot','$type','$name',$price,$p,$m,$pd,$md,0,$level,$shots,$shots FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `shop_clan` WHERE `name`='$name')";
        if (!mysql_query($sql)) { $ok=false; break; }
    }
    mysql_query("SELECT RELEASE_LOCK('clan_shop_catalog')");
    return $ok;
}
function clan_shop_schema() {
    $tablesql="CREATE TABLE IF NOT EXISTS `clan_shop_orders` (`id` bigint unsigned NOT NULL AUTO_INCREMENT, `clan_id` int NOT NULL, `recipient` varchar(15) CHARACTER SET utf8 COLLATE utf8_unicode_ci NOT NULL, `item_data` text NOT NULL, `delivered` tinyint NOT NULL DEFAULT 0, PRIMARY KEY (`id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8";
    if (!mysql_query("SELECT 1 FROM `clan_shop_orders` LIMIT 0") && !mysql_query($tablesql)) return false;
    $r=mysql_query("SHOW COLUMNS FROM `clan` LIKE 'shop_pending_order'");
    if (!$r) return false;
    if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `clan` ADD COLUMN `shop_pending_order` bigint unsigned NOT NULL DEFAULT 0")) {
        $r=mysql_query("SHOW COLUMNS FROM `clan` LIKE 'shop_pending_order'"); if (!$r || !mysql_num_rows($r)) return false;
    }
    $r=mysql_query("SHOW COLUMNS FROM `item` LIKE 'clan_shop_award'");
    if (!$r) return false;
    if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `item` ADD COLUMN `clan_shop_award` varchar(64) DEFAULT NULL")) {
        $r=mysql_query("SHOW COLUMNS FROM `item` LIKE 'clan_shop_award'"); if (!$r || !mysql_num_rows($r)) return false;
    }
    $r=mysql_query("SHOW INDEX FROM `item` WHERE `Column_name`='clan_shop_award' AND `Non_unique`=0");
    if (!$r) return false;
    if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `item` ADD UNIQUE KEY `clan_shop_award_unique` (`clan_shop_award`)")) {
        $r=mysql_query("SHOW INDEX FROM `item` WHERE `Column_name`='clan_shop_award' AND `Non_unique`=0"); if (!$r || !mysql_num_rows($r)) return false;
    }
    return true;
}
function clan_shop_deliver($clanId) {
    $clanId=(int)$clanId;
    $r=mysql_query("SELECT `shop_pending_order` FROM `clan` WHERE `id`=$clanId LIMIT 1");
    $clan=$r ? mysql_fetch_assoc($r) : false; if (!$clan) return false;
    $id=(int)$clan['shop_pending_order']; if (!$id) return true;
    $r=mysql_query("SELECT * FROM `clan_shop_orders` WHERE `id`=$id AND `clan_id`=$clanId LIMIT 1");
    $order=$r ? mysql_fetch_assoc($r) : false; if (!$order) return false;
    if (!(int)$order['delivered']) {
        $item=json_decode($order['item_data'],true);
        if (!is_array($item) || empty($item['name']) || empty($item['tip'])) return false;
        $token='clan-'.sha1((string)$id); $r=mysql_query("SELECT `id` FROM `item` WHERE `clan_shop_award`='$token' LIMIT 1");
        if (!$r) return false;
        if (!mysql_num_rows($r)) {
            $usr=mysql_real_escape_string($order['recipient']); $name=mysql_real_escape_string($item['name']); $tip=mysql_real_escape_string($item['tip']); $hand=mysql_real_escape_string($item['tip2']);
            foreach (array('patt','matt','pdef','mdef','time','nlvl','soul','spirit') as $key) $item[$key]=(int)$item[$key];
            $sql="INSERT INTO `item` (`usr`,`tip`,`ruka`,`name`,`cena`,`patt`,`matt`,`pdef`,`mdef`,`time`,`soul`,`spirit`,`num`,`nlvl`,`image`,`clan_shop_award`) VALUES ('$usr','$tip','$hand','$name',0,{$item['patt']},{$item['matt']},{$item['pdef']},{$item['mdef']},{$item['time']},{$item['soul']},{$item['spirit']},0,{$item['nlvl']},'not','$token')";
            if (!mysql_query($sql)) return false;
        }
        if (!mysql_query("UPDATE `clan_shop_orders` SET `delivered`=1 WHERE `id`=$id AND `clan_id`=$clanId LIMIT 1")) return false;
    }
    return (bool)mysql_query("UPDATE `clan` SET `shop_pending_order`=0 WHERE `id`=$clanId AND `shop_pending_order`=$id LIMIT 1");
}
function clan_shop_purchase($clanId, $actor, $itemId, $recipient) {
    $clanId=(int)$clanId; $itemId=(int)$itemId;
    if ($clanId<=0 || $itemId<=0 || !is_string($actor) || !is_string($recipient) || $recipient==='') return 'Некорректный запрос.';
    $lock='clan_shop_'.$clanId;
    $r=mysql_query("SELECT GET_LOCK('$lock',5) AS `acquired`"); $row=$r ? mysql_fetch_assoc($r) : false;
    if (!$row || (int)$row['acquired']!==1) return 'Другая покупка ещё выполняется.';
    $message=clan_shop_purchase_locked($clanId,$actor,$itemId,$recipient);
    mysql_query("SELECT RELEASE_LOCK('$lock')");
    return $message;
}
function clan_shop_purchase_locked($clanId, $actor, $itemId, $recipient) {
    $actor=mysql_real_escape_string($actor); $recipient=mysql_real_escape_string($recipient);
    if (!clan_shop_deliver($clanId)) return 'Есть незавершённая выдача. Обновите страницу или обратитесь к администрации.';
    $r=mysql_query("SELECT * FROM `shop_clan` WHERE `id`=$itemId AND `city` != '' LIMIT 1");
    $item=$r ? mysql_fetch_assoc($r) : false;
    if (!$item || (int)$item['cena']<=0 || (int)$item['cena']>2147483647) return 'Предмет недоступен.';
    $r=mysql_query("SELECT `usr` FROM `users` WHERE `usr`='$recipient' AND `clan`='$actor' AND CHAR_LENGTH(`usr`)<=10 LIMIT 1");
    $user=$r ? mysql_fetch_assoc($r) : false; if (!$user) return 'Получатель не состоит в вашем клане.';
    $recipient=mysql_real_escape_string($user['usr']); $data=json_encode($item);
    if ($data===false) return 'Не удалось подготовить предмет.';
    $data=mysql_real_escape_string($data); $price=(int)$item['cena'];
    if (!mysql_query("INSERT INTO `clan_shop_orders` (`clan_id`,`recipient`,`item_data`,`delivered`) VALUES ($clanId,'$recipient','$data',0)")) return 'Не удалось подготовить покупку.';
    $orderId=(int)mysql_insert_id(); if ($orderId<=0) return 'Не удалось подготовить покупку.';
    // The payment and the durable pending-order pointer change in the same row.
    $sql="UPDATE `clan` SET `aden`=COALESCE(`aden`,0)-$price, `shop_pending_order`=$orderId WHERE `id`=$clanId AND `lider`='$actor' AND `lvl`>=10 AND COALESCE(`aden`,0) >= $price AND `shop_pending_order`=0 AND EXISTS (SELECT 1 FROM `users` WHERE `usr`='$recipient' AND `clan`='$actor' AND CHAR_LENGTH(`usr`)<=10) LIMIT 1";
    if (!mysql_query($sql)) return 'Не удалось списать адену. Повторите попытку.';
    if (mysql_affected_rows()!==1) { mysql_query("DELETE FROM `clan_shop_orders` WHERE `id`=$orderId AND `delivered`=0 LIMIT 1"); return 'Недостаточно адены в казне, изменились права или получатель вышел из клана.'; }
    if (!clan_shop_deliver($clanId)) return 'Адена списана. Выдача ожидает восстановления при следующем открытии магазина.';
    return 'Покупка завершена: вещь отправлена в инвентарь участника клана.';
}
function clan_shop_recover($clanId) {
    $clanId=(int)$clanId; if ($clanId<=0) return false;
    $lock='clan_shop_'.$clanId;
    $r=mysql_query("SELECT GET_LOCK('$lock',5) AS `acquired`"); $row=$r ? mysql_fetch_assoc($r) : false;
    if (!$row || (int)$row['acquired']!==1) return false;
    $ok=clan_shop_deliver($clanId);
    mysql_query("SELECT RELEASE_LOCK('$lock')");
    return $ok;
}
