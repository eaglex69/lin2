<?php
define('PROTECTOR', 1);

$headmod = 'shopsoul';//фикс. места

$textl='Магазин';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include_once($path.'inc/soulshot_purchase.php');
if (empty($_SESSION['soulshot_token'])) $_SESSION['soulshot_token']=bin2hex(random_bytes(24));
going();
place_okr();
place_zamok();
place_tower();
include($path.'inc/core.php');
include($path.'inc/head.php');
include($path.'inc/zag.php');


switch($_GET['mod']){

default:

$req = mysql_query("SELECT * FROM `shopsoul`");
////////////////////////////
$avto=mysql_num_rows($req);
echo "<div class=menu><b><font color=#f4d06e>Выберите  элексир:</font></b><br/></div>";
echo "<small><font color=#ffffcc>(цены указаны за 100 штук)</font></small>";
echo "<hr/>";
echo "<form action=\"shopsoul.php?mod=sell\" method=\"POST\">";
echo '<input type="hidden" name="token" value="'.htmlspecialchars($_SESSION['soulshot_token'],ENT_QUOTES,'UTF-8').'">';

While($mag = mysql_fetch_array($req))
{
$requ = mysql_query("SELECT * FROM `users` WHERE `usr` = '$log' ");
$udata = mysql_fetch_array($requ);
if ($udata['klas']=="wizard") {$k=2; $name='Spiritshot';}
if ($udata['klas']=="fighert") {$k=1; $name='Soulshot';}

echo" <img src=\"pic/skr/$k/$mag[nlvl].jpeg\" alt=\"*\"/>";
echo " <label><input type='radio' name='result' value='$mag[id]' /></label>\n";

if($mag['nlvl']==0) $gr='NG';
if($mag['nlvl']==20) $gr='D';
if($mag['nlvl']==40) $gr='C';
if($mag['nlvl']==52) $gr='B';
if($mag['nlvl']==62) $gr='A';
if($mag['nlvl']==76) $gr='S';
if($mag['nlvl']==91) $gr='R';
if($mag['nlvl']==111) $gr='R111';
echo "$name";
echo "<br/> &#160   Грейд вещи:  $gr (для оружия $mag[nlvl] ур.)<br/>";
echo "&#160   Цена:  $mag[cena] Coin of Luck <hr/>";
}

echo "<div class=menu><b><font color=#f4d06e>Введите <br/> кол-во Shot:</b><br/>
<input type=\"text\" name=\"col\" size=\"5\" maxlength=\"9\"/> ";

echo " х 100 </font><br/><input type='submit' name='ok' value='Купить' /><hr/></div>\n";

echo"<br/><a href=\"shopsoul.php?\">Назад</a>";
break;


case 'sell':
if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD']!=='POST' || !isset($_POST['token']) || !is_string($_POST['token']) || !hash_equals($_SESSION['soulshot_token'],$_POST['token'])) {
    echo 'Сессия устарела. Вернитесь в магазин и повторите покупку.';
} else {
    $_SESSION['soulshot_token']=bin2hex(random_bytes(24));
    $id=isset($_POST['result']) ? $_POST['result'] : '';
    $packs=isset($_POST['col']) ? $_POST['col'] : '';
    $message=soulshot_purchase($log,$id,$packs,$udata['storona'],$udata['city'],$udata['clan']);
    echo htmlspecialchars($message,ENT_QUOTES,'UTF-8');
}
echo '<br/><a href="shopsoul.php">Назад в магазин</a> · <a href="inventar.php?mod=soulshots">В сумку</a>';

break;
}
include($path.'inc/down.php');
?>