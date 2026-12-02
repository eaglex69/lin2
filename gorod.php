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

/* Опыт считает общая функция opyt_procent() из inc/func.php. Здесь
   раньше стояла своя формула, сдвинутая на один уровень вверх, из-за
   неё полоса на разных страницах показывала разные числа. */
$xpp = opyt_procent($udata);

/* Письма считает сама панель игрока hud_polosy() - здесь этот запрос
   убран, чтобы не спрашивать базу об одном и том же дважды. */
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

/* Сколько рецептов лежит в книге крафта - покажем числом на плитке. */
$ckraft = mysql_result(mysql_query("SELECT COUNT(*) FROM `kraft` WHERE `usr` = '$log'"), 0);

/* Задания: отмечаем сегодняшний вход и считаем, за сколько заданий
   награда уже ждёт - это число встанет значком на плитку. */
zad_vhod($log);
$czad = zad_gotovo($log, $udata);

/* Сколько ступеней профессии можно взять прямо сейчас - число на плитку. */
$cprof = profa_dostupno($udata);

/* Сколько вестей вышло с прошлого захода - число на плитку "События".
   То же самое показывает свиток в шапке. */
$cvest = vesti_novyh($udata);

/* Своё место в зале славы по уровню - поставим числом на плитку
   рейтинга, чтобы было видно, куда идти смотреть. */
$cmesto = 0;
$rm = mysql_query("SELECT COUNT(*) FROM `users`
 WHERE `dostup` < 4 AND (`lvl` > '".intval($udata['lvl'])."'
   OR (`lvl` = '".intval($udata['lvl'])."' AND `exp` > '".intval($udata['exp'])."'))");
if ($rm) { $cmesto = intval(mysql_result($rm, 0)) + 1; }

/* ------ панель игрока --------------------------------------------- *

   Рисует общая функция hud_polosy() из inc/func.php - та же самая, что
   и на остальных страницах, чтобы шапка нигде не разъезжалась. */

hud_polosy($udata, $xpp);

if($pl!='shop_zone'){

/* ================= Поля сражений ================================== */

echo '<div class="razdel">Поля сражений</div>';
echo '<div class="plitki">';

plitka('to_world.php?', 'Окрестности', 'okrestnosti');

/* Мировой босс: плитка подсвечена, пока он жив. */
include_once($path.'inc/wboss.php');
$wb = wboss_tek();
if (is_array($wb)) {
	wboss_takt($wb);
	$wbzhiv = ($wb['status'] == 'on' && $wb['hp'] > 0);
	$wbdol  = $wb['hpall'] > 0 ? max(0, min(100, round($wb['hp'] * 100 / $wb['hpall']))) : 0;
	plitka('wboss.php?', $wbzhiv ? 'Мировой босс' : 'Босс придёт через '.wboss_zhdat($wb),
	       'wboss', 'b', $wbzhiv ? $wbdol.'%' : '', $wbzhiv);
}
plitka('arena.php?', 'Арена Крови', 'arena', '', $arer > 0 ? intval($arer) : '', $arer > 0);
plitka('to_zamok.php?', 'Замок: '.(!empty($clan['name']) ? $clan['name'] : 'свободен'), 'zamok', 'b');
/* Единственная плитка заданий. Раньше их было две - "Задания" здесь и
   "Задачи дня" в "Прочем", - и обе вели на одну и ту же страницу. */
plitka('job.php?', 'Задания', 'zadaniya', '', $czad > 0 ? intval($czad) : '', $czad > 0);
/* Академию выбираем по той же ветке, что и профессии: у гнома магов
   не бывает, а старые гномы с klas='wizard' раньше попадали в
   академию магии и не видели там ни одного умения. */
if(profa_klas($udata)=='Fighter'){ plitka('akademwar.php?', 'Академия боя', 'akademiya', 'b'); }
else{ plitka('akademmag.php?', 'Академия магии', 'akademiya', 'b'); }
/* Профессии были спрятаны одной строчкой внутри академии, и игроки их
   просто не находили. Ставим отдельной плиткой; если ступень открыта
   прямо сейчас - подсвечиваем её значком. */
plitka('profa.php?', 'Профессии', 'profa', '', $cprof > 0 ? intval($cprof) : '', $cprof > 0);
plitka('fish.php?', 'Озеро', 'ozero', 'b');

echo '</div>';

/* ================= Город и торговля =============================== */

echo '<div class="razdel">Город и торговля</div>';
echo '<div class="plitki">';

plitka('gorod.php?pl=shop_zone', 'Торговая площадь', 'rynok', 'wide', $cbaz > 0 ? intval($cbaz) : '');
plitka('bank.php?', 'Банк', 'bank');
plitka('sklad.php?', 'Склад', 'sklad', 'b');
/* Мастерская и базар ресурсов раньше были в игре, но ссылок на них не
   было нигде - до крафта просто нельзя было добраться. */
plitka('workshop.php?', 'Мастерская', 'masterskaya', '', $ckraft > 0 ? intval($ckraft) : '');
plitka('home.php?', 'Кланхолл', 'klan', 'b');
plitka('hram.php?', 'Загс', 'hram');
plitka('portal.php?', 'Телепорт', 'teleport');
plitka('baf_vip.php?', 'ВИП баф', 'vipbaf', 'b');
plitka('lotomy.php?', 'Казино', 'kazino', 'b');
plitka('gallery.php?', 'Галерея', 'galereya');

echo '</div>';

/* ================= Прочее ========================================= */

echo '<div class="razdel">Прочее</div>';
echo '<div class="plitki">';
/* Зал славы стоит первым: в него ходят чаще, чем в новости, а своё
   место по уровню показываем прямо на плитке. */
plitka('rating.php?', 'Зал славы', 'reyting', '', $cmesto > 0 ? '#'.$cmesto : '');
plitka('news.php?', 'Вести', 'novosti', 'b', $cvest > 0 ? intval($cvest) : '', $cvest > 0);
plitka('pitomec.php?', 'Питомник', 'pitomnik');
plitka('inventar.php?', 'Коллекция', 'kollekciya');
plitka('opt.php?', 'Настройки', 'nastroiki', 'b');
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
/* Тут стояла переменная $gorod, которую никто не задавал, - заголовок
   выходил пустым, а PHP 8 ругался. Берём название города игрока. */
$imya_goroda = !empty($udata['city']) ? $udata['city'] : 'Город';
echo '<div class="razdel">'.htmlspecialchars($imya_goroda).'</div>';
if(isset($towns[$udata['city']])){
echo '<div class="hub__town"><img src="'.htmlspecialchars($towns[$udata['city']]).'" alt=""/></div>';
}
echo '<div class="razdel">Сейчас в игре: '.intval($onl).'</div>';

}else{

/* ================= Торговая площадь =============================== */

echo '<div class="razdel">Торговая площадь</div>';
echo '<div class="plitki">';

plitka('shop.php?', 'Магазин шмота', 'shop');
plitka('shop_lux.php?', 'Люкс магазин', 'lux', 'b');
plitka('shop_vip.php?', 'VIP Shop', 'vipshop', 'b');
plitka('shop_gold.php?', 'Gold Bar', 'goldbar');
plitka('shopsoul.php?', 'SoulShots', 'soulshot');
plitka('bazar_vip.php?', 'Базар шмота', 'bazar', 'b', $cbaz > 0 ? intval($cbaz) : '');
plitka('bazar_res.php?', 'Базар ресурсов', 'bazar_res');
plitka('col_bonus.php?', 'Коллекционер', 'collector', 'b');
plitka('gorod.php?', 'Назад в город', 'rynok', 'wide');

echo '</div>';

}

////////////////////////
}
include($path.'inc/down.php');
?>
