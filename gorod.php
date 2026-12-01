<?php
define('PROTECTOR', 1);

$headmod = 'gorod';//фикс. места

$textl='Город';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
going();
place_okr();
place_zamok();
place_tower();
include($path.'inc/core.php');
include($path.'inc/head.php');
include($path.'inc/zag.php');

/* ==================================================================
   Главная страница игры. Раскладка собрана по присланному макету:
   строка состояния, счётчики денег, баннер события, ряд разделов,
   сетка карточек в две колонки и нижняя панель вкладок.
   Оформление берётся из theme/emerald.css (классы hub__*).
   ================================================================== */

$pl = isset($_GET['pl']) ? $_GET['pl'] : '';

if ($udata['karma']>10) // если большая карма
{
echo "<div class=\"zagolovok\">Вход закрыт</div>";
echo "<div class=\"menu\"><center><img src=\"roz/karma.jpg\" width=\"330\" height=\"130\" alt=\"\"/></center>";
echo "<br/>Стой..стой..стой... У тебя слишком большая карма, я не могу пропустить тебя в город. Иди и отмойся в окрестностях на монстрах.</div>";
echo "<div class=\"silka\"><a href=\"to_world.php?\">В окрестности</a></div>";

}else{

/////загружаем город
$req = mysql_query("SELECT * FROM `zamok` WHERE `city` = '$udata[city]' LIMIT 1");

////////////////////////////
$avto=mysql_num_rows($req);
$city = array('clan'=>'not');
$clan = array();
if($avto==1){
$city = mysql_fetch_array($req);
if($city['clan']!='not'){
$req = mysql_query("SELECT * FROM `clan` WHERE `lider`='$city[clan]'");
//////////////////
$clan = mysql_fetch_array($req);
}
}
//////////////
$b = mysql_query("SELECT * FROM bazar WHERE `city`='$udata[city]'");
////////////////////////////
$cbaz=mysql_num_rows($b);
$req6546566 = mysql_query("SELECT `emblema` FROM `clan` WHERE `lider` = '".$city['clan']."'");
$wh = mysql_fetch_array($req6546566);
$pic = '';
if(!empty($wh['emblema'])){
$pic = "<img src=\"/pic/clan/".htmlspecialchars($wh['emblema'])."\" alt=\"cl\"/>";}

/* ------ цифры для строки состояния ------------------------------- */

$e0 = mysql_fetch_array(mysql_query("SELECT `exp` FROM `lvl` WHERE `lvl`='".intval($udata['lvl'])."' LIMIT 1"));
$e1 = mysql_fetch_array(mysql_query("SELECT `exp` FROM `lvl` WHERE `lvl`='".(intval($udata['lvl'])+1)."' LIMIT 1"));
$exp0 = isset($e0['exp']) ? (float)$e0['exp'] : 0;
$exp1 = isset($e1['exp']) ? (float)$e1['exp'] : 0;
if($exp1>$exp0){ $xpp = round(((float)$udata['exp']-$exp0)/($exp1-$exp0)*100); } else { $xpp = 100; }
if($xpp<0){$xpp=0;} if($xpp>100){$xpp=100;}

$hpp = round($udata['hp']/max(1,$udata['hpall'])*100);
if($hpp<0){$hpp=0;} if($hpp>100){$hpp=100;}

$mpp = round($udata['mp']/max(1,$udata['mpall'])*100);
if($mpp<0){$mpp=0;} if($mpp>100){$mpp=100;}

$newmail = mysql_result(mysql_query("SELECT COUNT(*) FROM `msg_r` WHERE `user_to` = '$log' AND `read` = '1'"), 0);
$onl     = mysql_num_rows(mysql_query("SELECT `usr` FROM `online` WHERE `laikas` > '$timeou'"));

/////////// Сколько на арене
$arer = 0;
$reqav = mysql_query("SELECT * FROM `mesto` WHERE `place` = 'arena'");
if(mysql_num_rows($reqav)>=1)
{
While($arena = mysql_fetch_array($reqav))
{
$asd2 = mysql_query("SELECT laikas, usr FROM online WHERE laikas > '$timeou' and usr = '$arena[usr]'");
$arer = $arer + mysql_num_rows($asd2);
}}

$nick = htmlspecialchars($udata['usr']);
$gorod = htmlspecialchars($udata['city']);

echo '<div class="hub">';

/* ------ строка состояния ----------------------------------------- */

echo '<div class="hub__top">';
echo '<div class="hub__lvl">'.intval($udata['lvl']).'</div>';
echo '<div class="hub__who">';
echo '<b class="hub__name">'.$nick.'</b>';
echo '<div class="e-bar xp"><i style="width:'.$xpp.'%"></i><b>Опыт '.$xpp.'%</b></div>';
echo '</div>';
echo '<a class="hub__mail" href="msg.php?" title="Почта">&#9993;'.($newmail>0 ? '<sup>'.intval($newmail).'</sup>' : '').'</a>';
echo '</div>';

/* Полосы жизни и маны. Общая шапка движка на главной не выводится,
   поэтому HP и MP показываем здесь. */
echo '<div class="hub__vit">';
echo '<div class="e-bar hp"><i style="width:'.$hpp.'%"></i><b>HP '.number_format($udata['hp'], 0, ',', ' ').' / '.number_format($udata['hpall'], 0, ',', ' ').'</b></div>';
echo '<div class="e-bar mp"><i style="width:'.$mpp.'%"></i><b>MP '.number_format($udata['mp'], 0, ',', ' ').' / '.number_format($udata['mpall'], 0, ',', ' ').'</b></div>';
echo '</div>';

echo '<div class="hub__chips">';
echo '<div class="hub__chip">&#9876; '.number_format($udata['patt'], 0, ',', ' ').'</div>';
echo '<div class="hub__chip">&#128737; '.number_format($udata['pdef'], 0, ',', ' ').'</div>';
echo '<div class="hub__chip">&#10084; '.number_format($udata['hp'], 0, ',', ' ').'</div>';
echo '</div>';

/* ------ деньги ---------------------------------------------------- */

echo '<div class="hub__money">';
echo '<span>&#128176; '.number_format($udata['money'], 0, ',', ' ').'</span>';
echo '<a href="bank.php?" class="plus" title="Банк">+</a>';
echo '<span>&#9679; '.number_format($udata['gold'], 0, ',', ' ').'</span>';
echo '<span class="mi">&#128100; '.intval($onl).'</span>';
echo '</div>';

/* ------ ряд разделов ---------------------------------------------- */

echo '<div class="hub__icons">';
echo '<a href="job.php?"><b>&#128220;</b>Задачи</a>';
echo '<a href="index.php?mod=news"><b>&#128226;</b>События</a>';
echo '<a href="rating.php?"><b>&#127942;</b>Рейтинг</a>';
echo '<a href="pitomec.php?"><b>&#128062;</b>Питомник</a>';
echo '<a href="inventar.php?"><b>&#127890;</b>Коллекция</a>';
echo '</div>';

if($pl!='shop_zone'){

/* ================= Поля сражений ================================== */

echo '<div class="hub__sec">Поля Сражений</div>';
echo '<div class="hub__cards">';

echo '<a class="hub__card" href="to_world.php?"><span class="tag">Охота</span><b>Окрестности</b><i>Монстры и добыча</i></a>';

/* Мировой босс: карточка видна всегда, но подсвечена только пока он жив. */
include_once($path.'inc/wboss.php');
$wb = wboss_tek();
if (is_array($wb)) {
	wboss_takt($wb);
	$wbzhiv = ($wb['status'] == 'on' && $wb['hp'] > 0);
	$wbdol  = $wb['hpall'] > 0 ? max(0, min(100, round($wb['hp'] * 100 / $wb['hpall']))) : 0;
	echo '<a class="hub__card' . ($wbzhiv ? ' hot' : '') . '" href="wboss.php?">'
	   . '<span class="tag">Рейд</span>'
	   . ($wbzhiv ? '<span class="num">' . $wbdol . '%</span>' : '')
	   . '<b>Мировой босс</b><i>'
	   . ($wbzhiv ? htmlspecialchars($wb['name']) : 'Появится через ' . wboss_zhdat($wb))
	   . '</i></a>';
}
echo '<a class="hub__card hot" href="arena.php?"><span class="tag">ПвП</span>'.($arer>0 ? '<span class="num">'.intval($arer).'</span>' : '').'<b>Арена Крови</b><i>Бои между игроками</i></a>';
echo '<a class="hub__card" href="to_zamok.php?"><span class="tag">Осада</span><b>Замок</b><i>'.(!empty($clan['name']) ? htmlspecialchars($clan['name']) : 'Свободен').'</i></a>';
echo '<a class="hub__card" href="job.php?"><span class="tag">Квест</span><b>Задания</b><i>Награда за работу</i></a>';
if($udata['klas']=="wizard"){
echo '<a class="hub__card" href="akademmag.php?"><span class="tag">Магия</span><b>Академия</b><i>Обучение заклинаниям</i></a>';}
if($udata['klas']=="fighert"){
echo '<a class="hub__card" href="akademwar.php?"><span class="tag">Бой</span><b>Академия</b><i>Обучение приёмам</i></a>';}
echo '<a class="hub__card" href="fish.php?"><span class="tag">Отдых</span><b>Озеро</b><i>Рыбалка</i></a>';

echo '</div>';

/* ================= Город и торговля =============================== */

echo '<div class="hub__sec">Город и Торговля</div>';
echo '<div class="hub__cards">';

echo '<a class="hub__card wide" href="gorod.php?pl=shop_zone"><span class="tag">Рынок</span>'.($cbaz>0 ? '<span class="num">'.intval($cbaz).'</span>' : '').'<b>Торговая площадь</b><i>Магазины, базар, лавки</i></a>';
echo '<a class="hub__card" href="bank.php?"><span class="tag">Финансы</span><b>Банк</b><i>Вклад и перевод</i></a>';
echo '<a class="hub__card" href="sklad.php?"><span class="tag">Хранение</span><b>Склад</b><i>Личные вещи</i></a>';
echo '<a class="hub__card" href="home.php?"><span class="tag">Клан</span><b>Кланхолл</b><i>Свои и союзники</i></a>';
echo '<a class="hub__card" href="hram.php?"><span class="tag">Храм</span><b>Загс</b><i>Брак и обряды</i></a>';
echo '<a class="hub__card" href="portal.php?"><span class="tag">Дорога</span><b>Телепорт</b><i>Переход в другой город</i></a>';
echo '<a class="hub__card" href="baf_vip.php?"><span class="tag">Усиление</span><b>ВИП Баф</b><i>Временные бонусы</i></a>';
echo '<a class="hub__card" href="lotomy.php?"><span class="tag">Азарт</span><b>Казино</b><i>Ставка и удача</i></a>';
echo '<a class="hub__card" href="gallery.php?"><span class="tag">Галерея</span><b>Фото</b><i>Снимки игроков</i></a>';

echo '</div>';

/* ------ картинка города ------------------------------------------- */

$towns = array(
'Северный полюс'         => '/pic/roz/gorod.jpg',
'Hunter Village'         => '/pic/town/дварвен.png',
'Dark Elven Village'     => '/pic/town/даркелф.png',
'Oren Town'              => '/pic/town/глудио.png',
'Orc Village'            => '/pic/town/орк.png',
'Elven Village'          => '/pic/town/елвен.png',
'Farm Zone'              => '/pic/roz/gorod.jpg',
'Rune Township'          => '/pic/town/рунее.png',
'Kamael Village'         => '/pic/town/даркелф.png',
'Talking Island Village' => '/pic/town/хуман.png',
'Godard Town'            => '/pic/town/годарт.png',
'Gludio Village'         => '/pic/town/глудин.png',
'Giran Castle Town'      => '/pic/town/гиран.png',
'Dwarven Village'        => '/pic/town/гном.png',
'Dion Town'              => '/pic/town/дион.png',
'Shtutgart Town'         => '/pic/town/даркелф.png',
'Aden Castle Town'       => '/pic/town/аден.png',
'Casino Royal'           => '/pic/roz/gorod.jpg',
);
echo '<div class="hub__sec">'.$gorod.'</div>';
if(isset($towns[$udata['city']])){
echo '<div class="hub__town"><img src="'.htmlspecialchars($towns[$udata['city']]).'" alt=""/></div>';
}

}else{

/* ================= Торговая площадь =============================== */

echo '<div class="hub__sec">Торговая площадь</div>';
echo '<div class="hub__cards">';

echo '<a class="hub__card" href="shop.php?"><span class="tag">Лавка</span><b>Магазин шмота</b><i>Оружие и броня</i></a>';
echo '<a class="hub__card" href="shop_lux.php?"><span class="tag">Люкс</span><b>Люкс Магазин</b><i>Редкие вещи</i></a>';
echo '<a class="hub__card" href="shop_vip.php?"><span class="tag">VIP</span><b>VIP Shop</b><i>За донат</i></a>';
echo '<a class="hub__card" href="shop_gold.php?"><span class="tag">Слитки</span><b>Gold Bar</b><i>Обмен валюты</i></a>';
echo '<a class="hub__card" href="shopsoul.php?"><span class="tag">Расход</span><b>SoulShots</b><i>Заряды для оружия</i></a>';
echo '<a class="hub__card" href="bazar_vip.php?"><span class="tag">Базар</span><b>Базар шмота</b><i>Торг между игроками</i></a>';
echo '<a class="hub__card" href="col_bonus.php?"><span class="tag">NPC</span><b>Коллекционер</b><i>Обмен ресурсов</i></a>';
echo '<a class="hub__card wide" href="gorod.php?"><span class="tag">Назад</span><b>Центр города</b><i>Вернуться на площадь</i></a>';

echo '</div>';

}

echo '</div>';

////////////////////////
}
include($path.'inc/down.php');
?>
