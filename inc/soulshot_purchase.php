<?php
defined('PROTECTOR') or die('Error: restricted access');
function soulshot_purchase($user, $id, $packs, $side, $city = '', $clan = '') {
    if (!is_string($user) || $user==='' || !is_scalar($id) || !is_scalar($packs) || !ctype_digit((string)$id) || !ctype_digit((string)$packs) || (int)$id<=0 || (int)$packs<=0 || (int)$packs>1000000) return 'Выберите заряд и введите целое количество упаковок от 1 до 1000000.';
    $id=(int)$id; $packs=(int)$packs; $quantity=$packs*100; $usr=mysql_real_escape_string($user);
    $lock='soulshot_'.sha1($user); $r=mysql_query("SELECT GET_LOCK('$lock',5) AS `acquired`"); $row=$r ? mysql_fetch_assoc($r) : false;
    if (!$row || (int)$row['acquired']!==1) return 'Другая покупка ещё выполняется.';
    $result=soulshot_purchase_locked($usr,$id,$packs,$quantity,$side,$city,$clan);
    mysql_query("SELECT RELEASE_LOCK('$lock')"); return $result;
}
function soulshot_purchase_locked($usr,$id,$packs,$quantity,$side,$city,$clan) {
    $r=mysql_query("SELECT * FROM `shopsoul` WHERE `id`=$id LIMIT 1"); $item=$r ? mysql_fetch_assoc($r) : false;
    if (!$item || !isset($item['cena'],$item['nlvl']) || (int)$item['cena']<0) return 'Заряд не найден.';
    $price=(int)$item['cena'];
    $r=mysql_query("SELECT `white`,`black` FROM `domination` WHERE `id`=1 LIMIT 1"); $dom=$r ? mysql_fetch_assoc($r) : false;
    if ($dom) { $winner=$dom['white']>$dom['black'] ? 'white' : ($dom['black']>$dom['white'] ? 'black' : 'not'); if ($side===$winner && $winner!=='not') $price=(int)round($price*.85); }
    $cost=$price*$packs; if ($cost>2147483647) return 'Слишком большая сумма покупки.';
    $level=(int)$item['nlvl'];
    $r=mysql_query("SELECT `id`,`kol` FROM `soulshots` WHERE `usr`='$usr' AND `nlvl`=$level ORDER BY `id` LIMIT 1");
    if (!$r) return 'Не удалось проверить сумку.';
    $stack=mysql_fetch_assoc($r);
    if ($stack && (int)$stack['kol']>2147483647-$quantity) return 'Слишком много зарядов этого грейда.';
    if (!mysql_query("UPDATE `users` SET `almaz`=`almaz`-$cost WHERE `usr`='$usr' AND `almaz` >= $cost LIMIT 1")) return 'Не удалось списать Coin of Luck.';
    if ($cost>0 && mysql_affected_rows()!==1) return 'Не хватает Coin of Luck.';
    if ($stack) { $stackId=(int)$stack['id']; $ok=mysql_query("UPDATE `soulshots` SET `kol`=`kol`+$quantity WHERE `id`=$stackId AND `usr`='$usr' AND `kol`<=2147483647-$quantity LIMIT 1"); $ok=$ok && mysql_affected_rows()===1; }
    else $ok=mysql_query("INSERT INTO `soulshots` (`usr`,`kol`,`status`,`nlvl`) VALUES ('$usr',$quantity,1,$level)");
    if (!$ok) {
        if ($cost && !mysql_query("UPDATE `users` SET `almaz`=`almaz`+$cost WHERE `usr`='$usr' LIMIT 1")) return 'Ошибка выдачи и возврата Coin of Luck. Обратитесь к администрации.';
        return 'Не удалось выдать заряды. Coin of Luck возвращены.';
    }
    // Preserve the existing castle tax, calculated from one pack as before.
    if ($city !== '') {
        $city=mysql_real_escape_string($city); $clan=mysql_real_escape_string($clan);
        $r=mysql_query("SELECT `clan` FROM `zamok` WHERE `city`='$city' LIMIT 1");
        $castle=$r ? mysql_fetch_assoc($r) : false;
        if ($castle && $castle['clan']!=='not' && $castle['clan']!==$clan) {
            $owner=mysql_real_escape_string($castle['clan']); $tax=(int)round($price*.02);
            if ($tax>0) mysql_query("UPDATE `clan` SET `money`=`money`+$tax WHERE `lider`='$owner' LIMIT 1");
        }
    }
    return 'Куплено '. $quantity .' зарядов за '. $cost .' Coin of Luck. Они находятся в сумке в разделе Soulshots.';
}
