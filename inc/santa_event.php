<?php
defined('PROTECTOR') or die('Error: restricted access');
// Encounter state and reward live on the same MyISAM row as the wallet.
function santa_schema() {
    $columns=array('santa_hp'=>"int NOT NULL DEFAULT 0", 'santa_maxhp'=>"int NOT NULL DEFAULT 0", 'santa_state'=>"tinyint NOT NULL DEFAULT 0", 'santa_until'=>"int unsigned NOT NULL DEFAULT 0", 'santa_next'=>"int unsigned NOT NULL DEFAULT 0", 'santa_money'=>"int NOT NULL DEFAULT 0", 'santa_coin'=>"int NOT NULL DEFAULT 0", 'santa_snow'=>"int NOT NULL DEFAULT 0", 'santa_announced'=>"tinyint NOT NULL DEFAULT 1");
    foreach ($columns as $name=>$definition) {
        $r=mysql_query("SHOW COLUMNS FROM `users` LIKE '$name'"); if (!$r) return false;
        if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `users` ADD COLUMN `$name` $definition")) {
            $r=mysql_query("SHOW COLUMNS FROM `users` LIKE '$name'"); if (!$r || !mysql_num_rows($r)) return false;
        }
    }
    $r=mysql_query("SHOW COLUMNS FROM `komentarai` LIKE 'santa_event_key'"); if (!$r) return false;
    if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `komentarai` ADD COLUMN `santa_event_key` varchar(64) DEFAULT NULL")) {
        $r=mysql_query("SHOW COLUMNS FROM `komentarai` LIKE 'santa_event_key'"); if (!$r || !mysql_num_rows($r)) return false;
    }
    $r=mysql_query("SHOW INDEX FROM `komentarai` WHERE `Column_name`='santa_event_key' AND `Non_unique`=0"); if (!$r) return false;
    if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `komentarai` ADD UNIQUE KEY `santa_event_key_unique` (`santa_event_key`)")) {
        $r=mysql_query("SHOW INDEX FROM `komentarai` WHERE `Column_name`='santa_event_key' AND `Non_unique`=0"); if (!$r || !mysql_num_rows($r)) return false;
    }
    return true;
}
// Idempotent outbox: a unique event key avoids duplicates if PHP dies after
// inserting the announcement but before marking it delivered.
function santa_announce($player) {
    if ((int)$player['santa_state']!==2 || (int)$player['santa_announced']!==0) return true;
    $id=(int)$player['id']; $next=(int)$player['santa_next'];
    $key='santa-'.sha1($id.':'.$next);
    $name=htmlspecialchars((string)$player['usr'],ENT_QUOTES,'UTF-8');
    $text='<span class="chat-santa-event">Игрок «'.$name.'» победил Деда Мороза и получил '.(int)$player['santa_money'].' аден, 200000 опыта, '.(int)$player['santa_coin'].' Coin of Luck и '.(int)$player['santa_snow'].' снежинок. Поздравляем его!</span>';
    $text=mysql_real_escape_string($text); $nick=mysql_real_escape_string('Система'); $time=mysql_real_escape_string(date('H:i'));
    if (!mysql_query("INSERT INTO `komentarai` (`nick`,`komentaras`,`kada`,`time`,`santa_event_key`) VALUES ('$nick','$text','','$time','$key') ON DUPLICATE KEY UPDATE `id`=`id`")) return false;
    return (bool)mysql_query("UPDATE `users` SET `santa_announced`=1 WHERE `id`=$id AND `santa_state`=2 AND `santa_next`=$next AND `santa_announced`=0 LIMIT 1");
}
function santa_spawn($player,$now,$roll,$money,$coin,$snow) {
    $id=(int)$player['id']; $now=(int)$now;
    if ($id<=0 || $roll!==1 || (int)$player['hp']<=0 || (int)$player['santa_next']>$now || (int)$player['santa_state']===1 || ((int)$player['santa_state']===2 && (int)$player['santa_announced']===0)) return false;
    $attack=($player['klas']==='wizard' ? $player['matt'] : $player['patt']);
    $hp=max(30,min(100000000,(int)round(max(1,(float)$attack)*3)));
    $money=max(50000,min(100000,(int)$money)); $coin=max(10,min(50,(int)$coin));
    $snow=max(10,min(50,(int)$snow)); $until=0; $next=$now+1800;
    $sql="UPDATE `users` SET `santa_hp`=$hp,`santa_maxhp`=$hp,`santa_state`=1,`santa_until`=$until,`santa_next`=$next,`santa_money`=$money,`santa_coin`=$coin,`santa_snow`=$snow,`santa_announced`=0 WHERE `id`=$id AND `hp`>0 AND `santa_next`<=$now AND `santa_state`<>1 AND (`santa_state`<>2 OR `santa_announced`=1) LIMIT 1";
    return mysql_query($sql) && mysql_affected_rows()===1;
}
function santa_active($player,$now) { return isset($player['santa_state'],$player['santa_hp']) && (int)$player['santa_state']===1 && (int)$player['santa_hp']>0; }
function santa_attack($player,$now) {
    $id=(int)$player['id']; $now=(int)$now;
    if ($id<=0 || !santa_active($player,$now) || (int)$player['hp']<=0) return 'Встреча завершена или персонаж не может сражаться.';
    $fighter=clan_combat_stats($player);
    $maxhp=max(1,(int)$player['santa_maxhp']); $oldhp=(int)$player['santa_hp'];
    $mob=array('hpall'=>$maxhp,'pdef'=>0,'mdef'=>0,'patt'=>max(1,round($player['hpall']*.25 + $player['pdef'])),'matt'=>max(1,round($player['hpall']*.25 + $player['mdef'])));
    $damage=max(1,(int)boi_uron_po_mobu($fighter,$mob));
    $newhp=max(0,$oldhp-$damage);
    if ($newhp===0) {
        $snow=(int)$player['santa_snow']; if ($snow<10 || $snow>50) $snow=random_int(10,50);
        $sql="UPDATE `users` SET `santa_snow`=$snow,`ig`=`ig`+$snow, `money`=`money`+`santa_money`,`exp`=COALESCE(`exp`,0)+200000,`almaz`=`almaz`+`santa_coin`,`santa_hp`=0,`santa_state`=2,`santa_announced`=0 WHERE `id`=$id AND `santa_state`=1 AND `santa_hp`=$oldhp AND `hp`>0 LIMIT 1";
        if (!mysql_query($sql) || mysql_affected_rows()!==1) return 'Ход не выполнен. Обновите страницу.';
        $player['santa_state']=2; $player['santa_announced']=0; $player['santa_snow']=$snow; santa_announce($player);
        return 'Победа! Дед Мороз повержен.';
    }
    $counter=max(1,(int)boi_uron_po_igroku($fighter,$mob));
    // Both health changes and defeat are committed atomically on this row.
    $sql="UPDATE `users` SET `santa_hp`=$newhp,`santa_state`=IF(`hp`<=$counter,3,1),`hp`=GREATEST(0,`hp`-$counter) WHERE `id`=$id AND `santa_state`=1 AND `santa_hp`=$oldhp AND `hp`>0 LIMIT 1";
    if (!mysql_query($sql) || mysql_affected_rows()!==1) return 'Ход не выполнен. Обновите страницу.';
    return 'Вы нанесли '.$damage.' урона. Дед Мороз ответил на '.$counter.'.';
}
function santa_flee($id,$now) {
    $id=(int)$id; $now=(int)$now;
    return mysql_query("UPDATE `users` SET `santa_state`=3 WHERE `id`=$id AND `santa_state`=1 LIMIT 1") && mysql_affected_rows()===1;
}
