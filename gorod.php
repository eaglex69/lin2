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

/* ------ верхняя лента по макету --------------------------------- */

$nazad = ($pl == 'shop_zone') ? 'gorod.php?' : 'office.php?';

echo '<div class="shapka">';
echo '<a class="shapka__nazad" href="'.$nazad.'" title="Назад"><i></i></a>';
echo '<div class="shapka__kto"><b>'.$nick.'</b><span>'.$gorod.'</span></div>';
echo '<div class="shapka__medal" title="Уровень"><b>'.intval($udata['lvl']).'</b></div>';
echo '<div class="shapka__dengi">';
echo '<span title="Адена"><img src="/theme/g/top_moneta.png" alt=""/>'.number_format($udata['money'], 0, ',', ' ').'</span>';
echo '<span class="gold" title="Голд"><img src="/theme/g/top_kristall.png" alt=""/>'.number_format($udata['gold'], 0, ',', ' ').'</span>';
echo '</div>';
echo '<a class="shapka__pochta" href="msg.php?" title="Почта"><img src="/theme/g/top_pismo.png" alt="Почта"/>'
   . ($newmail > 0 ? '<em>'.intval($newmail).'</em>' : '') . '</a>';
echo '</div>';

/* ------ полосы состояния ----------------------------------------- */

echo '<div class="hud">';
echo '<div class="hud__ava"><img src="/'.htmlspecialchars(lico_igroka($udata)).'" alt=""/><b></b>'
   . '<em>'.intval($udata['lvl']).'</em></div>';
echo '<div class="hud__zav"></div>';
echo '<div class="hud__korp">';
echo '<div class="hud__ryad">';
echo '<span class="hud__xp" title="Опыт до следующего уровня">'.intval($xpp).'%</span>';
echo '<div class="hud__pol hp" title="Здоровье"><i style="width:'.$hpp.'%"></i>'
   . '<b>'.number_format($udata['hp'], 0, ',', ' ').' / '.number_format($udata['hpall'], 0, ',', ' ').'</b></div>';
echo '</div>';
echo '<div class="hud__pol mp hud__mp" title="Мана"><i style="width:'.$mpp.'%"></i>'
   . '<b>'.number_format($udata['mp'], 0, ',', ' ').' / '.number_format($udata['mpall'], 0, ',', ' ').'</b></div>';
echo '</div>';
echo '<div class="hud__ostr"></div>';
echo '</div>';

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
plitka('job.php?', 'Задания', 'zadaniya');
if($udata['klas']=="wizard"){ plitka('akademmag.php?', 'Академия магии', 'akademiya', 'b'); }
if($udata['klas']=="fighert"){ plitka('akademwar.php?', 'Академия боя', 'akademiya', 'b'); }
plitka('fish.php?', 'Озеро', 'ozero', 'b');

echo '</div>';

/* ================= Город и торговля =============================== */

echo '<div class="razdel">Город и торговля</div>';
echo '<div class="plitki">';

plitka('gorod.php?pl=shop_zone', 'Торговая площадь', 'rynok', 'wide', $cbaz > 0 ? intval($cbaz) : '');
plitka('bank.php?', 'Банк', 'bank');
plitka('sklad.php?', 'Склад', 'sklad', 'b');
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
plitka('job.php?', 'Задачи дня', 'zadaniya');
plitka('index.php?mod=news', 'События', 'novosti', 'b');
plitka('rating.php?', 'Рейтинг', 'reyting', 'b');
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
echo '<div class="razdel">'.$gorod.'</div>';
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
plitka('col_bonus.php?', 'Коллекционер', 'collector', 'b');
plitka('gorod.php?', 'Назад в город', 'rynok', 'wide');

echo '</div>';

}

////////////////////////
}
include($path.'inc/down.php');
?>
