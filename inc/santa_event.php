<?php
defined('PROTECTOR') or die('Error: restricted access');
// Encounter state and reward live on the same MyISAM row as the wallet.
function santa_schema() {
    $r=mysql_query("SHOW COLUMNS FROM `users` LIKE 'santa_hp'");
    if (!$r) return false;
    if (mysql_num_rows($r)) return true;
    $sql="ALTER TABLE `users` ADD COLUMN `santa_hp` int NOT NULL DEFAULT 0, ADD COLUMN `santa_maxhp` int NOT NULL DEFAULT 0, ADD COLUMN `santa_state` tinyint NOT NULL DEFAULT 0, ADD COLUMN `santa_until` int unsigned NOT NULL DEFAULT 0, ADD COLUMN `santa_next` int unsigned NOT NULL DEFAULT 0, ADD COLUMN `santa_money` int NOT NULL DEFAULT 0, ADD COLUMN `santa_coin` int NOT NULL DEFAULT 0";
    if (mysql_query($sql)) return true;
    $r=mysql_query("SHOW COLUMNS FROM `users` LIKE 'santa_hp'");
    return $r && mysql_num_rows($r)>0;
}
function santa_spawn($player,$now,$roll,$money,$coin) {
    $id=(int)$player['id']; $now=(int)$now;
    if ($id<=0 || $roll!==1 || (int)$player['hp']<=0 || (int)$player['santa_next']>$now || ((int)$player['santa_state']===1 && (int)$player['santa_until']>$now)) return false;
    $attack=($player['klas']==='wizard' ? $player['matt'] : $player['patt']);
    $hp=max(30,min(100000000,(int)round(max(1,(float)$attack)*3)));
    $money=max(50000,min(100000,(int)$money)); $coin=max(10,min(50,(int)$coin));
    $until=$now+900; $next=$now+3600;
    $sql="UPDATE `users` SET `santa_hp`=$hp,`santa_maxhp`=$hp,`santa_state`=1,`santa_until`=$until,`santa_next`=$next,`santa_money`=$money,`santa_coin`=$coin WHERE `id`=$id AND `hp`>0 AND `santa_next`<=$now AND (`santa_state`<>1 OR `santa_until`<=$now) LIMIT 1";
    return mysql_query($sql) && mysql_affected_rows()===1;
}
function santa_active($player,$now) { return isset($player['santa_state'],$player['santa_until']) && (int)$player['santa_state']===1 && (int)$player['santa_until']>(int)$now && (int)$player['santa_hp']>0; }
function santa_attack($player,$now) {
    $id=(int)$player['id']; $now=(int)$now;
    if ($id<=0 || !santa_active($player,$now) || (int)$player['hp']<=0) return 'Встреча завершена или персонаж не может сражаться.';
    $fighter=clan_combat_stats($player);
    $maxhp=max(1,(int)$player['santa_maxhp']); $oldhp=(int)$player['santa_hp'];
    $mob=array('hpall'=>$maxhp,'pdef'=>0,'mdef'=>0,'patt'=>max(1,round($player['hpall']*.25 + $player['pdef'])),'matt'=>max(1,round($player['hpall']*.25 + $player['mdef'])));
    $damage=max(1,(int)boi_uron_po_mobu($fighter,$mob));
    $newhp=max(0,$oldhp-$damage);
    if ($newhp===0) {
        $sql="UPDATE `users` SET `money`=`money`+`santa_money`,`exp`=COALESCE(`exp`,0)+200000,`almaz`=`almaz`+`santa_coin`,`santa_hp`=0,`santa_state`=2 WHERE `id`=$id AND `santa_state`=1 AND `santa_hp`=$oldhp AND `santa_until`>$now AND `hp`>0 LIMIT 1";
        if (!mysql_query($sql) || mysql_affected_rows()!==1) return 'Ход не выполнен. Обновите страницу.';
        return 'Победа! Дед Мороз повержен.';
    }
    $counter=max(1,(int)boi_uron_po_igroku($fighter,$mob));
    // Both health changes and defeat are committed atomically on this row.
    $sql="UPDATE `users` SET `santa_hp`=$newhp,`santa_state`=IF(`hp`<=$counter,3,1),`hp`=GREATEST(0,`hp`-$counter) WHERE `id`=$id AND `santa_state`=1 AND `santa_hp`=$oldhp AND `santa_until`>$now AND `hp`>0 LIMIT 1";
    if (!mysql_query($sql) || mysql_affected_rows()!==1) return 'Ход не выполнен. Обновите страницу.';
    return 'Вы нанесли '.$damage.' урона. Дед Мороз ответил на '.$counter.'.';
}
function santa_flee($id,$now) {
    $id=(int)$id; $now=(int)$now;
    return mysql_query("UPDATE `users` SET `santa_state`=3 WHERE `id`=$id AND `santa_state`=1 AND `santa_until`>$now LIMIT 1") && mysql_affected_rows()===1;
}
