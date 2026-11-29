<?php


$asd = $mysql->num_rows($mysql->query("SELECT * FROM lvl")); // сколько уровней
$lv = $mysql->super_query("SELECT * FROM lvl WHERE `lvl` = '".$udata['lvl']."' LIMIT 1"); // бало

$ln = $udata['lvl']-1;
$lvnext = $mysql->super_query("SELECT * FROM lvl WHERE `lvl` = '".$ln."' LIMIT 1"); // нужно для нового

$diff_exp = (isset($lv['exp']) ? $lv['exp'] : 0) - (isset($lvnext['exp']) ? $lvnext['exp'] : 0);
$exp = ($diff_exp > 0) ? round(((($udata['exp'] - $lvnext['exp']) / $diff_exp) * 100), 2) : 100;

if($exp>"100"){ $exp="100";}

if($udata['lvl']>=$asd){ $exp="100";}




?>
