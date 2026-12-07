<?php
define('PROTECTOR', 1);

$headmod = 'workshop';//фикс. места

$textl='Мастерская';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');
include_once($path.'inc/shems.php');
include($path.'inc/head.php');
include($path.'inc/zag.php');

/* Мастерская открыта всем.

   Раньше сюда пускали только гномов-ремесленников (Artisan, Warsmith,
   Maestro), а получить такую профессию мог только гном - то есть крафт
   был закрыт почти для всех. Теперь ремесло доступно каждому, а
   профессия даёт надбавку: выше шанс удачи, меньше расход ресурсов и
   лучше качество вещи.

   Номера в ссылках раньше подставлялись в запрос как есть - теперь
   приводятся к целому числу. */

$rang = kraft_rang(isset($udata['prof']) ? $udata['prof'] : '');
$del  = isset($_GET['del']) ? abs(intval($_GET['del'])) : 0;
$go   = isset($_GET['go'])  ? abs(intval($_GET['go']))  : 0;
$mod  = isset($_GET['mod']) && is_string($_GET['mod']) ? $_GET['mod'] : '';
// Только чтение: операции над рецептами и схемами не получают контейнер.
$ajax_view = $del === 0 && !isset($_GET['act']) && in_array($mod, array('', 'kraft', 'shems', 'shema'), true) && ($mod !== '' || $go === 0);
if ($ajax_view) { echo '<div id="ajax-workshop-content">'; }

/* Название ресурса по-русски: в книге хранится латинское имя. */
function kraft_imya_resa($lat_name)
{
	$lat = mysql_real_escape_string($lat_name);
	$r   = mysql_query("SELECT `name` FROM `mdrop` WHERE `lat_name`='" . $lat . "' LIMIT 1");
	$d   = $r ? mysql_fetch_array($r) : false;
	return (!empty($d['name'])) ? $d['name'] : $lat_name;
}

/* Сколько такого ресурса лежит у игрока. */
function kraft_est_resa($log, $lat_name)
{
	$lat = mysql_real_escape_string($lat_name);
	$r   = mysql_query("SELECT `kol` FROM `res` WHERE `usr`='" . $log . "' and `lat_name`='" . $lat . "' LIMIT 1");
	$d   = $r ? mysql_fetch_array($r) : false;
	return empty($d['kol']) ? 0 : intval($d['kol']);
}

//-----------------Убираем рецепт с книги-----------------------------
if ($del > 0) {

$av47 = mysql_num_rows(mysql_query("SELECT * FROM `kraft` WHERE `usr` = '$log' and `id`='$del' LIMIT 1"));

	if($av47==1){

	mysql_query("DELETE FROM `kraft` WHERE `id`='$del' and `usr`='$log' LIMIT 1"); // удаляем со списка

echo "<p><font color=#999900> Удалено </font></p><hr/>";

}}
//---------------------------------------------------------------------
switch($mod){

default:

//-----------------Добавляем рецепт в книгу----------------------------
if ($mod=='go'){

$req = mysql_query("SELECT * FROM `res` WHERE `usr` = '$log' and `id`='$go' LIMIT 1");
$recept = mysql_fetch_array($req); // открыли рецепт

if (empty($recept) or $recept['tip'] != 'rec') {
	echo '<font color=red><p> Это не рецепт. </p></font><hr/>';
} else {

$dayot = abs(intval($recept['give']));
$reqsh = mysql_query("SELECT * FROM `shop` WHERE `id`='$dayot' LIMIT 1");
$shmot = $reqsh ? mysql_fetch_array($reqsh) : false; // открыли шмот

if (empty($shmot['name'])) {
	/* Такое бывало у старых записей: в рецепте не указана вещь.
	   Раньше в книгу писалась пустая строка, и создать её было
	   невозможно - теперь честно говорим, что рецепт испорчен. */
	echo '<font color=red><p> Рецепт испорчен: вещь не указана. Его можно только выкинуть. </p></font><hr/>';
} else {

	$nlvl = intval($shmot['nlvl']); if ($nlvl <= 0) { $nlvl = 7; }
	$profa = kraft_rang_recepta($nlvl); // какой ранг ремесла нужен рецепту

	$req2 = mysql_query("SELECT * FROM `kraft` WHERE `usr` = '$log' and `lat_name`='$recept[lat_name]' LIMIT 1");
	$avto2=mysql_num_rows($req2);
	if($avto2>0){echo'<font color=red><p> Такой рецепт уже есть! </p></font>';}else{

// какой ресурс и сколько нужно
$reqshop = mysql_query("SELECT * FROM `mdrop` WHERE `tip`='res' ORDER BY RAND() LIMIT 1");
$rezresurs=mysql_fetch_array($reqshop);
/* Раньше было rand(14,26) штук на каждый уровень вещи - для вещи 76
   уровня выходило под две тысячи одного ресурса. Теперь вдвое меньше. */
$skoko = rand(5,9) * $nlvl;

// качество: небольшая надбавка к магазинным характеристикам
$kach = kraft_kachestvo($rang);
$patt = round($shmot['patt'] * $kach / 100);
$pdef = round($shmot['pdef'] * $kach / 100);
$matt = round($shmot['matt'] * $kach / 100);
$mdef = round($shmot['mdef'] * $kach / 100);
// ---------------------

mysql_query("INSERT INTO
        `kraft` SET
        `usr` = '$log',
        `idd` = '$dayot',
        `profa` = '$profa',
        `lvl` = '$nlvl',
        `name` = '$shmot[name]',
        `res` = '$rezresurs[lat_name]|$skoko',
        `patt` = '$patt',
        `pdef` = '$pdef',
        `matt` = '$matt',
        `mdef` = '$mdef',
        `lat_name` = '$recept[lat_name]'");

// если такой рецепт один удаляем иначе минусуем
if ($recept['kol']>1){ // более одного минусуем
$nkol=$recept['kol']-1;
mysql_query("UPDATE `res` SET `kol` = '$nkol' WHERE `usr` = '$log' and `id`='$go' LIMIT 1");
}else{ //иначе удаляем
mysql_query("DELETE FROM `res` WHERE `usr` = '$log' and `id`='$go' LIMIT 1");

}

echo "<p><font color=#999900> Рецепт записан в книгу. Качество вещи: $kach% от магазинной. </font></p><hr/>";

}}}}
//---------------------------------------------------------------------


shems_shema();
$cshem = mysql_result(mysql_query("SELECT COUNT(*) FROM `shems` WHERE `usr`='$log'"), 0);

echo "<p><font color=grey> &#160 Книга крафта</font></p><hr/>";
echo "<div class=inoy><a href=\"workshop.php?mod=shems\">Схемы <font color=#ffffcc>[$cshem]</font></a></div>";

/* Коротко про надбавку, чтобы было понятно, зачем нужна профессия. */
$shans_bez = kraft_shans(0, 1);
$shans_s   = kraft_shans(3, 1);
if ($rang > 0) {
	echo "<p><font color=#9999CC>Ваше ремесло: <b>" . kraft_imya_ranga($rang) . "</b>.</font></p>";
} else {
	echo "<p><font color=grey>Ремесла нет: удача $shans_bez%, ресурсы без скидки.<br/>"
	   . "С ремеслом (Artisan, Warsmith, Maestro) удача до $shans_s%, ресурсов нужно меньше, "
	   . "а вещи выходят лучше. Ремесло берут в Академии.</font></p>";
}
echo "<hr/>";

$req = mysql_query("SELECT * FROM `kraft` WHERE `usr`='$udata[usr]' ORDER BY lvl");
$avto=mysql_num_rows($req);
if ($avto>0){

While($mag = mysql_fetch_array($req))
{
$mag['name'] = htmlspecialchars(stripslashes($mag['name']));
$u=explode('*',$mag['name']);

/* Раньше тут стоял запрос с номером из ссылки, которого на этой
   странице нет, поэтому проверка уровня никогда не срабатывала и все
   рецепты выглядели доступными. Теперь смотрим на саму строку. */
if ($mag['lvl']<=$udata['lvl']){echo"<div class=inoy><a href=\"?mod=kraft&amp;go=$mag[id]\"><img src=\"shmot/$u[0].png\"  height=30 width=30/> $mag[name] </a></div> ";}
else {echo"<div class=dot><a href=\"?mod=kraft&amp;go=$mag[id]\"><img src=\"shmot/$u[0].png\"  height=30 width=30/> $mag[name] <font color=grey>[с $mag[lvl] ур.]</font></a></div> ";}

}
}else{echo "<p><font color=orange> &#160 Нет рецептов </font></p><hr/>";}

break;

//------------------крафт-----------------

case 'kraft':

echo '<font color=#9999CC> <p><b>Вы собираетесь создать:</b></p></font>';

		$reqkr = mysql_query("SELECT * FROM `kraft` WHERE `usr` = '$log' and `id`='$go' LIMIT 1");
		$avtokr=mysql_num_rows($reqkr);
		$kr = mysql_fetch_array($reqkr);

if($avtokr==0){
echo'<font color=red><p> Доступ закрыт! </p></font>';
if ($ajax_view) { break; } include($path.'inc/down.php');exit;}


$req = mysql_query("SELECT * FROM `shop` WHERE `id`='$kr[idd]'");
$mag = mysql_fetch_array($req);

$avto=mysql_num_rows($req);

if($avto=="0"){
echo'<font color=red><p> Нет такой вещи! </p></font>';
if ($ajax_view) { break; } include($path.'inc/down.php');exit;}


switch($mag['klas']){
case 'not':$klas='Все';break;
case 'wizard':$klas='Маг';break;
case 'fighert':$klas='Воин';break;}

switch($mag['tip']){
case 'weapon':$tip='Оружие';break;
case 'body':$tip='Доспехи';break;
case 'golova':$tip='Шлем';break;
case 'nogi':$tip='Сапоги';break;
case 'shit':$tip='Щит';break;
case 'poyas':$tip='Украшение';break;
case 'plash':$tip='Плащ';break;
case 'ruki':$tip='Рукавицы';break;
case 'kolco':$tip='Кольцо';break;
case 'amulet':$tip='Амулет';break;
}



//--------------------------------------------

$u=explode('*',$mag['name']);
echo"<img src=\"shmot/$u[0].png\" alt=\"pic\"/> <b>$mag[name]</b><br/>
Тип: $tip<hr/>
<b>Характеристика</b><br/>";
if ($tip=="Оружие"){

echo "
Физ. атака: $kr[patt]<br/>
Маг. атака: $kr[matt]<br/><br/>
SoulShot: x$mag[soul]<br/>
SpiritShot: x$mag[spirit]<br/><br/>";}else{

echo "
Физ. защ.: $kr[pdef]<br/>
Маг. защ.: $kr[mdef]<br/>";}

$res=explode('|',$kr['res']);
$lat_name = isset($res[0]) ? $res[0] : '';
$bazovo   = isset($res[1]) ? intval($res[1]) : 0;
$nuzhno   = kraft_rashod($bazovo, $rang);
$imya_res = kraft_imya_resa($lat_name);
$est_res  = kraft_est_resa($log, $lat_name);
$shans    = kraft_shans($rang, $kr['profa']);
$pr       = kraft_imya_ranga(intval($kr['profa']));
//-----------------
echo "<hr/>
<b><u>Нужно</b></u>		<br/>
Ресурсов:				$imya_res x $nuzhno <font color=" . ($est_res >= $nuzhno ? '#057F46' : 'red') . ">(у вас $est_res)</font><br/>";
if ($nuzhno < $bazovo) { echo "<font color=#057F46>Скидка ремесла: было $bazovo</font><br/>"; }
echo "Уровень: 				$kr[lvl]<br/>
Ремесло рецепта:		$pr<br/>
Шанс удачи:				<b>$shans%</b>";
if ($rang <= 0) { echo " <font color=grey>(с ремеслом больше)</font>"; }
echo "<br/><font color=grey>При неудаче возвращается половина ресурсов.</font><br/>";

if ($udata['lvl']>=$kr['lvl']){echo"<div class=inoy><a href=\"?mod=kraft_yes&amp;go=$kr[id]\"> Создать </a></div> ";}
else {echo"<p><font color=red>Нужен $kr[lvl] уровень.</font></p>";}
echo"<div class=inoy><a href=\"?del=$kr[id]\"><font color=red> Удалить </font></a></div> ";
echo' <div class=inoy> <a href="workshop.php?">Назад в книгу</a> </div>';

break;

//-------------после подтверждения создаём вещь---------------------
case 'kraft_yes':

	$reqkr = mysql_query("SELECT * FROM `kraft` WHERE `usr` = '$log' and `id`='$go' LIMIT 1");
$avtokr=mysql_num_rows($reqkr);			$kr = mysql_fetch_array($reqkr);

if($avtokr==0){echo'<font color=red><p> Доступ закрыт! </p></font>';include($path.'inc/down.php');exit;} // проверка чей рецепт

// та же проверка, что и на странице рецепта - иначе крафт делался прямой ссылкой
if($udata['lvl']<$kr['lvl']){echo'<font color=red><p> Маленький уровень! </p></font>';echo' <div class=inoy> <a href="workshop.php?">Назад в книгу</a> </div>';include($path.'inc/down.php');exit;}


	$req = mysql_query("SELECT * FROM `shop` WHERE `id`='$kr[idd]' LIMIT 1");
$mag = mysql_fetch_array($req);				$avto=mysql_num_rows($req);

if($avto=="0"){echo'<font color=red><p> Нет такой вещи! </p></font>';echo' <div class=inoy> <a href="workshop.php?">Назад в книгу</a> </div>';include($path.'inc/down.php');exit;} // если шмота нет

$r=explode("|",$kr['res']);
$lat_name = isset($r[0]) ? $r[0] : '';
$bazovo   = isset($r[1]) ? intval($r[1]) : 0;
$nuzhno   = kraft_rashod($bazovo, $rang);
$imya_res = kraft_imya_resa($lat_name);

$lat_bez = mysql_real_escape_string($lat_name);
$req15 = mysql_query("SELECT * FROM `res` WHERE `usr`='$log' and `lat_name`='$lat_bez' and `kol`>='$nuzhno' LIMIT 1");
$avto15=mysql_num_rows($req15);

if($avto15==0){echo'<font color=red><p> Недостаточно ресурсов! Нужно <b>'.htmlspecialchars($imya_res).' x '.$nuzhno.'</b>.</p></font>';echo' <div class=inoy> <a href="workshop.php?">Назад в книгу</a> </div>';include($path.'inc/down.php');exit;} // проверка на ресурсы

/* Сначала бросок, потом списание: при неудаче половина ресурсов
   возвращается, раньше сгорало всё. */
$shans  = kraft_shans($rang, $kr['profa']);
$udacha = (rand(1,100) <= $shans);
$spisat = $udacha ? $nuzhno : (int)ceil($nuzhno / 2);

$reqre = mysql_query("SELECT * FROM `res` WHERE `usr`='$log' and `lat_name`='$lat_bez' LIMIT 1");
$re = mysql_fetch_array($reqre);
if(($re['kol']-$spisat)<=0){
mysql_query("DELETE FROM `res` WHERE `usr`='$log' and `lat_name`='$lat_bez' LIMIT 1");
}else{
$ros=$re['kol']-$spisat;
mysql_query("UPDATE `res` SET `kol` = '$ros' WHERE `usr`='$log' and `lat_name`='$lat_bez' LIMIT 1");
}


$mag['patt']=$kr['patt'];
$mag['matt']=$kr['matt'];
$mag['pdef']=$kr['pdef'];
$mag['mdef']=$kr['mdef'];
$mag['cena']=round($mag['cena']/2);
//-----------------------------------------

//------------------------------------------
if($udacha){
mysql_query("INSERT INTO
        `item` SET
        `usr` = '$log',
        `tip` = '$mag[tip]',
        `ruka` = '$mag[tip2]',
        `name` = '$mag[name]',
        `cena` = '$mag[cena]',
        `patt` = '$mag[patt]',
        `matt` = '$mag[matt]',
        `pdef` = '$mag[pdef]',
        `mdef` = '$mag[mdef]',
        `time` = '$mag[time]',
        `soul` = '$mag[soul]',
        `spirit` = '$mag[spirit]',
        `nlvl` = '$mag[nlvl]',
        `image` = 'not'");
mysql_query("DELETE FROM `kraft` WHERE `usr` = '$log' and `id`='$go' LIMIT 1");
zad_plus($log, 'kraft', 1); /* задания: создать вещей */
echo "<font color=#996666><p>Вещь <b>$mag[name]</b> создана и помещена в инвентарь!</p></font>";
echo "<font color=grey>Ушло ресурсов: " . htmlspecialchars($imya_res) . " x $spisat</font><br/>";
echo' <div class=inoy> <a href="workshop.php?">Назад в книгу</a> </div>';}
else{
$vernuli = $nuzhno - $spisat;
echo '<font color=red><p>Крафт не удался, вещь сломана.</p></font>';
echo "<font color=grey>Потрачено: " . htmlspecialchars($imya_res) . " x $spisat, возвращено $vernuli. Рецепт остался в книге.</font><br/>";
echo' <div class=inoy> <a href="workshop.php?">Назад в книгу</a> </div>';}



break;

//------------------список схем-----------------

case 'shems':

shems_shema();
echo "<p><font color=grey> &#160 Схемы</font></p><hr/>";
echo "<p><font color=grey>Схема - чертёж готовой вещи. Падает редко и приходит скрытой: "
   . "что получится, видно после опознания. На создание нужны два ресурса и плата аденой.</font></p><hr/>";

$req = mysql_query("SELECT * FROM `shems` WHERE `usr`='$log' ORDER BY `nlvl`");
$avto = mysql_num_rows($req);
if ($avto > 0) {
While($sh = mysql_fetch_array($req))
{
	$imya = ($sh['unknow'] == '1') ? htmlspecialchars(stripslashes($sh['name'])) : 'Скрыт';
	$u = explode('*', $imya);
	$kart = ($sh['unknow'] == '1') ? "<img src=\"shmot/$u[0].png\" height=30 width=30/> " : '';
	$skolko = (intval($sh['kol']) > 1) ? " <font color=#ffffcc>[$sh[kol] шт.]</font>" : '';
	if ($sh['unknow'] == '1' and $sh['nlvl'] > $udata['lvl']) {
		echo "<div class=dot><a href=\"?mod=shema&amp;go=$sh[id]\">$kart$imya <font color=grey>[с $sh[nlvl] ур.]</font></a></div> ";
	} else {
		echo "<div class=inoy><a href=\"?mod=shema&amp;go=$sh[id]\">$kart$imya$skolko</a></div> ";
	}
}
} else { echo "<p><font color=orange> &#160 Схем нет </font></p><hr/>"; }
echo' <div class=inoy> <a href="workshop.php?">Назад в книгу</a> </div>';

break;

//------------------карточка схемы-----------------

case 'shema':

shems_shema();
$req = mysql_query("SELECT * FROM `shems` WHERE `usr`='$log' and `id`='$go' LIMIT 1");
$sh  = mysql_fetch_array($req);
if (empty($sh['id'])) {
	echo'<font color=red><p> Такой схемы нет. </p></font>';
	echo' <div class=inoy> <a href="workshop.php?mod=shems">К схемам</a> </div>';
	if ($ajax_view) { break; } include($path.'inc/down.php');exit;
}

/* выкинуть схему */
if (isset($_GET['act']) and $_GET['act'] == 'brosit') {
	if (intval($sh['kol']) > 1) {
		$nk = intval($sh['kol']) - 1;
		mysql_query("UPDATE `shems` SET `kol`='$nk' WHERE `usr`='$log' and `id`='$go' LIMIT 1");
	} else {
		mysql_query("DELETE FROM `shems` WHERE `usr`='$log' and `id`='$go' LIMIT 1");
	}
	echo '<p><font color=#999900> Схема выброшена. </font></p><hr/>';
	echo' <div class=inoy> <a href="workshop.php?mod=shems">К схемам</a> </div>';
	include($path.'inc/down.php');exit;
}

/* опознание: до него видно только "Скрыт" */
if (isset($_GET['act']) and $_GET['act'] == 'open' and $sh['unknow'] != '1') {
	$cena = shems_cena_opoznaniya($sh['scena']);
	if ($udata['money'] < $cena) {
		echo '<font color=red><p> Не хватает адены на опознание. Нужно ' . hud_chislo($cena) . '. </p></font>';
	} else {
		$ost = $udata['money'] - $cena;
		mysql_query("UPDATE `users` SET `money`='$ost' WHERE `usr`='$log' LIMIT 1");
		mysql_query("UPDATE `shems` SET `unknow`='1' WHERE `usr`='$log' and `id`='$go' LIMIT 1");
		$udata['money'] = $ost;
		$sh['unknow'] = '1';
		echo '<p><font color=#999900> Схема опознана. Потрачено ' . hud_chislo($cena) . ' адены. </font></p><hr/>';
	}
}

if ($sh['unknow'] != '1') {
	$cena = shems_cena_opoznaniya($sh['scena']);
	echo '<b>Схема: Скрыт</b><br/>Количество: ' . intval($sh['kol']) . '<hr/>';
	echo '<p><font color=grey>Что это за вещь, станет видно после опознания.</font></p>';
	echo "<div class=inoy><a href=\"?mod=shema&amp;go=$go&amp;act=open\">Опознать за " . hud_chislo($cena) . " адены</a></div>";
	echo "<div class=inoy><a href=\"?mod=shema&amp;go=$go&amp;act=brosit\"><font color=red>Выкинуть</font></a></div>";
	echo' <div class=inoy> <a href="workshop.php?mod=shems">К схемам</a> </div>';
	if ($ajax_view) { break; } include($path.'inc/down.php');exit;
}

$imya = htmlspecialchars(stripslashes($sh['name']));
$u = explode('*', $imya);
echo "<img src=\"shmot/$u[0].png\" alt=\"pic\"/> <b>$imya</b><br/>";
echo 'Количество схем: ' . intval($sh['kol']) . '<br/>';
if ($sh['tip'] == 'weapon') {
	echo "Физ. атака: $sh[patt]<br/>Маг. атака: $sh[matt]<br/>";
} else {
	echo "Физ. защ.: $sh[pdef]<br/>Маг. защ.: $sh[mdef]<br/>";
}
echo '<hr/><b><u>Нужно</u></b><br/>';

$spisok = shems_razbor($sh['nead_res']);
$hvatit = true;
foreach ($spisok as $r) {
	$nado = kraft_rashod($r['kol'], $rang);
	$est  = kraft_est_resa($log, $r['lat']);
	if ($est < $nado) { $hvatit = false; }
	$cvet = ($est >= $nado) ? '#057F46' : 'red';
	echo htmlspecialchars(kraft_imya_resa($r['lat'])) . " x $nado <font color=$cvet>(у вас $est)</font><br/>";
}
$plata = intval($sh['scena']);
$cvetd = ($udata['money'] >= $plata) ? '#057F46' : 'red';
echo 'Плата за работу: ' . hud_chislo($plata) . " адены <font color=$cvetd>(у вас " . hud_chislo($udata['money']) . ")</font><br/>";
echo "Уровень: $sh[nlvl]<br/>";
$shans = shems_shans($rang, kraft_rang_recepta($sh['nlvl']));
echo "Шанс удачи: <b>$shans%</b>";
if ($rang <= 0) { echo " <font color=grey>(с ремеслом больше)</font>"; }
echo "<br/><font color=grey>При неудаче возвращается половина ресурсов, плата не возвращается.</font><br/>";

if ($udata['lvl'] >= $sh['nlvl']) {
	echo "<div class=inoy><a href=\"?mod=shema_yes&amp;go=$go\"> Создать </a></div> ";
} else {
	echo "<p><font color=red>Нужен $sh[nlvl] уровень.</font></p>";
}
echo "<div class=inoy><a href=\"?mod=shema&amp;go=$go&amp;act=brosit\"><font color=red>Выкинуть</font></a></div>";
echo' <div class=inoy> <a href="workshop.php?mod=shems">К схемам</a> </div>';

break;

//------------------создание по схеме-----------------

case 'shema_yes':

shems_shema();
$req = mysql_query("SELECT * FROM `shems` WHERE `usr`='$log' and `id`='$go' LIMIT 1");
$sh  = mysql_fetch_array($req);
if (empty($sh['id']) or $sh['unknow'] != '1') {
	echo'<font color=red><p> Схема недоступна. </p></font>';
	echo' <div class=inoy> <a href="workshop.php?mod=shems">К схемам</a> </div>';
	include($path.'inc/down.php');exit;
}
if ($udata['lvl'] < $sh['nlvl']) {
	echo'<font color=red><p> Маленький уровень! </p></font>';
	echo' <div class=inoy> <a href="workshop.php?mod=shems">К схемам</a> </div>';
	include($path.'inc/down.php');exit;
}

$plata = intval($sh['scena']);
if ($udata['money'] < $plata) {
	echo '<font color=red><p> Не хватает адены: нужно ' . hud_chislo($plata) . '. </p></font>';
	echo' <div class=inoy> <a href="workshop.php?mod=shems">К схемам</a> </div>';
	include($path.'inc/down.php');exit;
}

/* сперва смотрим, хватает ли всех ресурсов, и только потом списываем */
$spisok = shems_razbor($sh['nead_res']);
$nado   = array();
foreach ($spisok as $r) {
	$n = kraft_rashod($r['kol'], $rang);
	if (kraft_est_resa($log, $r['lat']) < $n) {
		echo '<font color=red><p> Недостаточно ресурсов: <b>' . htmlspecialchars(kraft_imya_resa($r['lat'])) . ' x ' . $n . '</b>.</p></font>';
		echo' <div class=inoy> <a href="workshop.php?mod=shems">К схемам</a> </div>';
		include($path.'inc/down.php');exit;
	}
	$nado[] = array('lat' => $r['lat'], 'kol' => $n);
}

$shans  = shems_shans($rang, kraft_rang_recepta($sh['nlvl']));
$udacha = (rand(1,100) <= $shans);

/* плата за работу уходит в любом случае, ресурсы при неудаче
   возвращаются наполовину */
$ost = $udata['money'] - $plata;
mysql_query("UPDATE `users` SET `money`='$ost' WHERE `usr`='$log' LIMIT 1");

$ushlo = array();
foreach ($nado as $r) {
	$spisat = $udacha ? $r['kol'] : (int)ceil($r['kol'] / 2);
	$lat = mysql_real_escape_string($r['lat']);
	$re  = mysql_fetch_array(mysql_query("SELECT `kol` FROM `res` WHERE `usr`='$log' and `lat_name`='$lat' LIMIT 1"));
	if ((intval($re['kol']) - $spisat) <= 0) {
		mysql_query("DELETE FROM `res` WHERE `usr`='$log' and `lat_name`='$lat' LIMIT 1");
	} else {
		$novo = intval($re['kol']) - $spisat;
		mysql_query("UPDATE `res` SET `kol`='$novo' WHERE `usr`='$log' and `lat_name`='$lat' LIMIT 1");
	}
	$ushlo[] = htmlspecialchars(kraft_imya_resa($r['lat'])) . ' x ' . $spisat;
}

if ($udacha) {
	mysql_query("INSERT INTO
        `item` SET
        `usr` = '$log',
        `tip` = '$sh[tip]',
        `ruka` = '$sh[ruka]',
        `name` = '$sh[name]',
        `cena` = '" . round($sh['cena'] / 2) . "',
        `patt` = '" . intval($sh['patt']) . "',
        `matt` = '" . intval($sh['matt']) . "',
        `pdef` = '" . intval($sh['pdef']) . "',
        `mdef` = '" . intval($sh['mdef']) . "',
        `time` = '" . intval($sh['time']) . "',
        `soul` = '" . intval($sh['soul']) . "',
        `spirit` = '" . intval($sh['spirit']) . "',
        `nlvl` = '" . intval($sh['nlvl']) . "',
        `image` = 'not'");
	/* схема расходуется */
	if (intval($sh['kol']) > 1) {
		$nk = intval($sh['kol']) - 1;
		mysql_query("UPDATE `shems` SET `kol`='$nk' WHERE `usr`='$log' and `id`='$go' LIMIT 1");
	} else {
		mysql_query("DELETE FROM `shems` WHERE `usr`='$log' and `id`='$go' LIMIT 1");
	}
	zad_plus($log, 'kraft', 1); /* задания: создать вещей */
	echo "<font color=#996666><p>Вещь <b>" . htmlspecialchars(stripslashes($sh['name'])) . "</b> создана и помещена в инвентарь!</p></font>";
} else {
	echo '<font color=red><p>Работа не удалась, вещь сломана. Схема осталась.</p></font>';
}
echo '<font color=grey>Ушло ресурсов: ' . implode(', ', $ushlo) . '. Плата: ' . hud_chislo($plata) . ' адены.</font><br/>';
echo' <div class=inoy> <a href="workshop.php?mod=shems">К схемам</a> </div>';

break;

}
if ($ajax_view) { echo '</div><script src="/theme/ajax-navigation.js" defer></script>'; }
include($path.'inc/down.php');
?>
