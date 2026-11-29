<?php
define('PROTECTOR', 1);

$textl='Инвентарь';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
going();
include($path.'inc/core.php');
include($path.'inc/head.php');
include($path.'inc/zag.php');

// Слот приходит из адресной строки и раньше подставлялся в запрос как
// есть - и дыра для инъекции, и возможность снять несуществующий слот.
$slots = array('golova','weapon','shit','ruki','body','pants','nogi','plash',
               'amulet','poyas','rpoyas','kolco','rkolco');
$tip = isset($_GET['tip']) ? $_GET['tip'] : '';
if(!in_array($tip, $slots, true)){
echo 'Ошибка, неизвестный слот!<br/>';
echo "<a href=\"pers.php?\">Назад</a>";
include($path.'inc/down.php');
exit;
}
$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;

if($id>0){
$req = mysql_query("SELECT * FROM `item` WHERE `usr` = '$log' and `tip`='$tip' and `image`='yes' and `id`='$id' LIMIT 1");
}else{
$req = mysql_query("SELECT * FROM `item` WHERE `usr` = '$log' and `tip`='$tip' and `image`='yes' LIMIT 1");
}
$avto=mysql_num_rows($req);
if($avto==0){
echo'Ошибка, на вас ничего не одето!<br/>';
echo "<a href=\"pers.php?\">Назад</a>";
include($path.'inc/down.php');
exit;
}
$mag = mysql_fetch_array($req);

// Сначала снимаем вещь и только потом пересчитываем характеристики.
// Прежний порядок (пересчёт, затем общий UPDATE без LIMIT) при двойном
// нажатии на ссылку вычитал бонус дважды, а снимал один раз; если же в
// слоте по какой-то причине оказывались две вещи, снимались обе, а
// вычиталась одна - характеристики расходились с надетым навсегда.
mysql_query("UPDATE `item` SET `image` = 'not' WHERE `id`='$mag[id]' and `usr` = '$log' and `image`='yes' LIMIT 1");
if(mysql_affected_rows()<1){
echo'Ошибка, на вас ничего не одето!<br/>';
echo "<a href=\"pers.php?\">Назад</a>";
include($path.'inc/down.php');
exit;
}

//---------------пишем пропадает баф когда снимают шмот-------//
$req1 = mysql_query("SELECT * FROM `baf` WHERE `usr` = '$log' LIMIT 1");
$avto1=mysql_num_rows($req1);
if($avto1>0){
$timebaf = time()+1; //
mysql_query("UPDATE `baf` SET `time` = '$timebaf'  WHERE usr = '$log'");}
//-----------------------------------------------------------//

$npatt=$udata['patt']-$mag['patt'];
$nmatt=$udata['matt']-$mag['matt'];

$npdef=$udata['pdef']-$mag['pdef'];
$nmdef=$udata['mdef']-$mag['mdef'];

// Характеристика не может уйти в минус: при рассогласовании данных
// игрок получал отрицательную атаку и переставал наносить урон.
if($npatt<0){$npatt=0;}
if($nmatt<0){$nmatt=0;}
if($npdef<0){$npdef=0;}
if($nmdef<0){$nmdef=0;}

mysql_query("UPDATE `users` SET
         `pdef` = '$npdef',
         `mdef` = '$nmdef',
         `patt` = '$npatt',
         `matt` = '$nmatt'
          WHERE usr = '$log'");

echo "Вы сняли ".htmlspecialchars($mag['name'])."!<br/>";
echo "<a href=\"pers.php?\">Назад</a>";

include($path.'inc/down.php');
?>
