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

// мёртвый не регенерируется - сначала воскрешение
$dead=mysql_num_rows(mysql_query("SELECT * FROM `smert` WHERE `usr`='".$log."' and `life`='no' LIMIT 1"));

if($k_point>=1 and $dead==0 and $udata['hp']>0){
if($in_battle==0 and $inpk==0 and $inar==0){
$newhp=$udata['hp']+(1*$k_point);
$newmp=$udata['mp']+(1*$k_point);
if($newhp>$udata['hpall']){$newhp=$udata['hpall'];}
if($newmp>$udata['mpall']){$newmp=$udata['mpall'];}
$mysql->query("UPDATE users SET hp = '".$newhp."',mp='".$newmp."' WHERE usr = '".$log."' LIMIT 1");
$mysql->query("UPDATE regenerator SET last = '".$date."' WHERE usr = '".$log."' LIMIT 1");}
}
?>