<?php
defined('PROTECTOR') or die('Error: restricted access');





$date = time();

$be=$mysql->super_query("SELECT * FROM regenerator WHERE usr = '".$log."' LIMIT 1");

// если строки регена нет - создаём её, иначе (time()-null) даёт мгновенный фулл-хил на каждой странице
if(empty($be['last'])){
$mysql->query("INSERT INTO regenerator SET usr = '".$log."', last = '".$date."'");
$be['last']=$date;
}

$k_point=intval((time()-$be['last'])/1);

// Во время ходов арены не восстанавливаем ресурсы между запросами.
$arena_page = isset($_SERVER['SCRIPT_NAME']) ? basename($_SERVER['SCRIPT_NAME']) : '';
if ($arena_page == 'arena_fight.php' || $arena_page == 'okar.php' || ($arena_page == 'santa.php' && !empty($udata['santa_state']) && (int)$udata['santa_state']===1)) {
    $mysql->query("UPDATE regenerator SET last = '".$date."' WHERE usr = '".$log."' LIMIT 1");
    $k_point = 0;
}

// мёртвый не регенерируется - сначала воскрешение
$dead=mysql_num_rows(mysql_query("SELECT * FROM `smert` WHERE `usr`='".$log."' and `life`='no' LIMIT 1"));

if($k_point>=1 and $dead==0 and $udata['hp']>0){
if($in_battle==0 and $inpk==0 and $inar==0){
// Было ровно 1 HP в секунду на любом уровне: новичку на полное лечение
// нужно 4 минуты, бойцу 80 уровня - почти час. Теперь восстановление
// идёт долей от своего запаса: полное лечение всегда около 3,5 минут.
$shag_hp = max(1, round($udata['hpall']/200));
$shag_mp = max(1, round($udata['mpall']/200));
$newhp=$udata['hp']+($shag_hp*$k_point);
$newmp=$udata['mp']+($shag_mp*$k_point);
if($newhp>$udata['hpall']){$newhp=$udata['hpall'];}
if($newmp>$udata['mpall']){$newmp=$udata['mpall'];}
$mysql->query("UPDATE users SET hp = '".$newhp."',mp='".$newmp."' WHERE usr = '".$log."' LIMIT 1");
$mysql->query("UPDATE regenerator SET last = '".$date."' WHERE usr = '".$log."' LIMIT 1");}
}
?>