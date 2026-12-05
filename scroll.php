<?php
define('PROTECTOR', 1);

$headmod = 'scroll';//фикс. места

$textl='Инвентарь';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
going();
include($path.'inc/core.php');
include_once($path.'inc/scroll_chance.php');
if ($user_id != 1 || empty($udata['id'])) { http_response_code(403); exit('Требуется вход в игру.'); }
$_GET['id'] = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg = '';
include($path.'inc/head.php');
include($path.'inc/zag.php');

$req = mysql_query("SELECT * FROM `res` WHERE `usr` = '$log' and `id`='$_GET[id]'");

$avto=mysql_num_rows($req);
if($avto==0){
echo'<div class=dot><p>Ошибка, такого свитка нет!</div></p>';
include($path.'inc/down.php');
exit;
}
$mag = mysql_fetch_array($req);
if($mag['tip']!='scroll'){
echo'<div class=dot><p>Ошибка, доступ закрыт!</div></p>';
include($path.'inc/down.php');
exit;
}
switch($mag['what']){
case 'scroll_weapon':
$req = mysql_query("SELECT * FROM `item` WHERE `usr` = '$log' and `tip`='weapon' and `image`='yes' LIMIT 1");
$avto=mysql_num_rows($req);
if($avto=='0'){
echo'<div class=dot><p>Ошибка, сначала возьмите оружие</div></p>!';
include($path.'inc/down.php');
exit;
}
$it = mysql_fetch_array($req);

$u = explode("|",$mag['give']);
$npatt=$u[0]+$udata['patt'];
$nmatt=$u[1]+$udata['matt'];
$w=explode("*",$it['name']);
if (!isset($w[1])) $w[1] = 0;
if(empty($w[1])){
$nam="$w[0]*1";
}else{
$kol=$w[1]+1;
$nam="$w[0]*$kol";}

$stavka = scroll_success_chance('weapon', $it['name']);
if (!scroll_confirmed($_GET['id'], $it, 'weapon', '')) {
    scroll_show_confirmation($_GET['id'], $it, 'weapon', '', $stavka);
    echo '<p><a href="inventar.php?mod=res&amp;tip=scroll">Назад к свиткам</a></p>';
    include($path.'inc/down.php'); exit;
}

$priz=rand(1,100);

if($priz<=$stavka){

$num=$u[0]+$it['patt'];
$nux=$u[1]+$it['matt'];

mysql_query("UPDATE `users` SET `patt` = '$npatt',`matt` = '$nmatt' WHERE usr = '$log'");
mysql_query("UPDATE `item` SET
      `patt` = '$num',
      `matt` = '$nux',
      `name` = '$nam'
       WHERE `usr` = '$log' and `id`='$it[id]' and `tip`='weapon' and `image`='yes' LIMIT 1");
       
$msg="	Оружие заточено!<br/>
		Новый урон:
		P.Att: $num<br/>
		M.Att: $nux<br/>";
}else{
$npatt=$udata['patt']-$it['patt'];
$nmatt=$udata['matt']-$it['matt'];

$npdef=$udata['pdef']-$it['pdef'];
$nmdef=$udata['mdef']-$it['mdef'];

mysql_query("UPDATE `users` SET
         `patt` = '$npatt',
         `matt` = '$nmatt',
         `pdef` = '$npdef',
         `mdef` = '$nmdef'
          WHERE usr = '$log'");

mysql_query("DELETE FROM `item` WHERE `usr` = '$log' and `id`='$it[id]' and `tip`='weapon' and `image`='yes' LIMIT 1");
$timelog = date("H:i d.m.y");
$text = "[$timelog] <a href=\"/search.php?nick=$log&amp;go=go\">$log</a> Сломал $it[name]. ";
mysql_query("INSERT INTO `logi` (`id` ,`tip` ,`text`)VALUES (NULL , 'slomal', '$text')");
$msg="Оружие не выдержало очередного заряда магии из свитка!<br/><b>Оружие $it[name] сломано!</b><br/>";
}
//////////////
if($mag['kol']==1){
mysql_query("DELETE FROM `res` WHERE `usr` = '$log' and `id`='$_GET[id]'");
}else{
$mag['kol']--;
mysql_query("UPDATE res SET kol = '$mag[kol]' WHERE `usr` = '$log' and `id`='$_GET[id]'");
}
break;
/////////////////////
case 'scroll_armor':
if(empty($_GET['tip'])){
echo'<b>Заколдовать:</b><br/>';
echo"<a href=\"scroll.php?tip=golova&amp;id=$_GET[id]\">Шлем</a><br/>";
echo"<a href=\"scroll.php?tip=shit&amp;id=$_GET[id]\">Щит</a><br/>";
echo"<a href=\"scroll.php?tip=ruki&amp;id=$_GET[id]\">Рукавицы</a><br/>";
echo"<a href=\"scroll.php?tip=body&amp;id=$_GET[id]\">Доспехи</a><br/>";
echo"<a href=\"scroll.php?tip=nogi&amp;id=$_GET[id]\">Сапоги</a><br/>- - -<br/>";

//echo"<a href=\"scroll.php?tip=plash&amp;id=$_GET[id]\">Плащ</a><br/>";
//echo"<a href=\"scroll.php?tip=poyas&amp;id=$_GET[id]\">Пояс</a><br/>";
}elseif(isset($_GET['tip']) and empty($_GET['what'])){
if (!in_array($_GET['tip'], array('golova','body','nogi','shit','plash','ruki','poyas'), true)) { echo 'Ошибка, доступ закрыт!'; include($path.'inc/down.php'); exit; }
echo"<p>Выберите что повысить:</p><hr/>";
echo"<div class=inoy><a href=\"scroll.php?tip=$_GET[tip]&amp;what=pdef&amp;id=$_GET[id]\">P.Def</a>";
echo"<a href=\"scroll.php?tip=$_GET[tip]&amp;what=mdef&amp;id=$_GET[id]\">M.Def</a></div>";
}else{
if($_GET['tip']!='golova' and $_GET['tip']!='body' and $_GET['tip']!='nogi' and $_GET['tip']!='shit' and $_GET['tip']!='plash' and $_GET['tip']!='ruki' and $_GET['tip']!='poyas'){
echo'Ошибка, доступ закрыт!';
include($path.'inc/down.php');
exit;
}
if($_GET['what']!='pdef' and $_GET['what']!='mdef'){
echo'Ошибка, доступ закрыт!';
include($path.'inc/down.php');
exit;
}
$req = mysql_query("SELECT * FROM `item` WHERE `usr` = '$log' and `tip`='$_GET[tip]' and `image`='yes' LIMIT 1");
$avto=mysql_num_rows($req);
if($avto=='0'){
echo'Ошибка, сначала наденьте вещь!';
include($path.'inc/down.php');
exit;
}
$it = mysql_fetch_array($req);

$nprotect=$mag['give']+$udata[$_GET['what']];

$w=explode("*",$it['name']);
if (!isset($w[1])) $w[1] = 0;
if(empty($w[1])){
$nam="$w[0]*1";
}else{
$kol=$w[1]+1;
$nam="$w[0]*$kol";}

$stavka = scroll_success_chance('armor', $it['name']);
if (!scroll_confirmed($_GET['id'], $it, 'armor', $_GET['what'])) {
    scroll_show_confirmation($_GET['id'], $it, 'armor', $_GET['what'], $stavka);
    echo '<p><a href="scroll.php?id='.(int)$_GET['id'].'">Назад к выбору вещи</a></p>';
    include($path.'inc/down.php'); exit;
}

$priz=rand(1,100);

if($priz<=$stavka){

$num=$mag['give']+$it[$_GET['what']];

mysql_query("UPDATE `users` SET `$_GET[what]` = '$nprotect' WHERE usr = '$log'");
mysql_query("UPDATE `item` SET
      `$_GET[what]` = '$num',
      `name` = '$nam'
       WHERE `usr` = '$log' and `id`='$it[id]' and `tip`='$_GET[tip]' and `image`='yes' LIMIT 1");
       
$msg="Защита увеличена!<br/>
Новая защита: $num<br/>";
}else{
$npatt=$udata['patt']-$it['patt'];
$nmatt=$udata['matt']-$it['matt'];

$npdef=$udata['pdef']-$it['pdef'];
$nmdef=$udata['mdef']-$it['mdef'];

mysql_query("UPDATE `users` SET
         `patt` = '$npatt',
         `matt` = '$nmatt',
         `pdef` = '$npdef',
         `mdef` = '$nmdef'
          WHERE usr = '$log'");

mysql_query("DELETE FROM `item` WHERE `usr` = '$log' and `id`='$it[id]' and `tip`='$_GET[tip]' and `image`='yes' LIMIT 1");

$timelog = date("H:i d.m.y");
$text = "[$timelog] <a href=\"/search.php?nick=$log&amp;go=go\">$log</a> Сломал $it[name]. ";
mysql_query("INSERT INTO `logi` (`id` ,`tip` ,`text`)VALUES (NULL , 'slomal', '$text')");

$msg="<p>Вещь не выдержала очередного заряда магии из свитка!<br/><b>Вещь $it[name] сломана!</b></p><br/>";
}
//////////////
if($mag['kol']==1){
mysql_query("DELETE FROM `res` WHERE `usr` = '$log' and `id`='$_GET[id]'");
}else{
$mag['kol']--;
mysql_query("UPDATE res SET kol = '$mag[kol]' WHERE `usr` = '$log' and `id`='$_GET[id]'");
}
///////////////
}
break;
}
///////
echo"$msg";
echo"<br/><div class=silka><a href=\"inventar.php?\">Назад</a></div>";
include($path.'inc/down.php');
?>