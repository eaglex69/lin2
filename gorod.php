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
   вертикальный список локаций и нижняя панель вкладок.
   Оформление города находится в theme/city.css.
   ================================================================== */

/* Строка раздела города: миниатюра, название, состояние и фон справа.
   Все адреса и счётчики передаются прежними вызовами. */
function gorod_stroka($href, $name, $art = '', $dop = '', $count = '', $alert = false) {
    $fallback = array('hram'=>'zamok','teleport'=>'akademiya','vipbaf'=>'akademiya',
        'kazino'=>'bank','galereya'=>'reyting','novosti'=>'zadaniya','kollekciya'=>'sklad',
        'nastroiki'=>'masterskaya','shop'=>'rynok','lux'=>'rynok','vipshop'=>'rynok',
        'goldbar'=>'bank','soulshot'=>'masterskaya','bazar'=>'rynok','collector'=>'sklad');
    $icons = array('okrestnosti'=>'forest','arena'=>'arena','wboss'=>'boss','zamok'=>'city',
        'zadaniya'=>'quest','akademiya'=>'academy','profa'=>'hero','ozero'=>'fishing','rynok'=>'shop',
        'bank'=>'bank','sklad'=>'chest','masterskaya'=>'forge','klan'=>'clan','hram'=>'temple',
        'teleport'=>'magic','vipbaf'=>'potion','kazino'=>'bank','galereya'=>'gallery','reyting'=>'rating',
        'novosti'=>'news','pitomnik'=>'pet','kollekciya'=>'gallery','nastroiki'=>'menu','shop'=>'shop',
        'lux'=>'gem','vipshop'=>'gem','goldbar'=>'bank','soulshot'=>'magic','bazar'=>'shop',
        'bazar_res'=>'bag','collector'=>'gallery');
    $key = $art;
    if ($art == 'pitomnik' && is_file('theme/g/pitomnik.jpg')) { $image = '/theme/g/pitomnik.jpg'; }
    else {
        if (!is_file('theme/g/plitki/'.$art.'.jpg') && isset($fallback[$art])) { $art = $fallback[$art]; }
        $image = is_file('theme/g/plitki/'.$art.'.jpg') ? '/theme/g/plitki/'.$art.'.jpg' : '/theme/g/plitki/rynok.jpg';
    }
    $reference_art = array('okrestnosti'=>'okrestnosti', 'arena'=>'arena', 'wboss'=>'boss', 'zamok'=>'zamok');
    if (isset($reference_art[$key])) { $image = '/theme/g/ref-screen-'.$reference_art[$key].'.jpg'; }
    $featured = strpos($dop, 'feature') !== false;
    echo '<a class="city-row'.($featured ? ' city-row--feature' : '').($key == 'zamok' ? ' city-row--castle' : '').'" href="'.htmlspecialchars($href, ENT_QUOTES, 'UTF-8').'">';
    echo '<span class="city-row__art" style="background-image:url('.htmlspecialchars($image, ENT_QUOTES, 'UTF-8').')"></span>';
    echo '<span class="city-row__icon"><img src="/theme/g/icons/'.(isset($icons[$key]) ? $icons[$key] : 'city').'.png" alt=""/></span>';
    echo '<span class="city-row__title">'.htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    if ($featured) { echo '<small>'.($key == 'arena' ? 'Бои с соперниками' : 'Охота и приключения').'</small>'; }
    echo '</span>';
    if ($count !== '') { echo '<span class="city-row__count">'.htmlspecialchars((string)$count, ENT_QUOTES, 'UTF-8').'</span>'; }
    elseif ($alert) { echo '<span class="city-row__count">!</span>'; }
    echo '<span class="city-row__arrow" aria-hidden="true">›</span></a>';
}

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
echo '<div id="ajax-city-content">';
// Быстрый доступ к разделам города; сундук пока только обозначен.
if ($pl != 'shop_zone') {
    echo '<nav class="city-shortcuts" aria-label="Быстрые разделы">';
    $shortcuts = array(
        array('job.php?', 'Задания', 'icons/quest.png'),
        array('rating.php?', 'Рейтинг', 'icons/rating.png'),
        array('pitomec.php?', 'Питомец', 'icons/pet.png'),
        array('forum/index.php?', 'Форум', 'icons/chat.png'),
    );
    foreach ($shortcuts as $shortcut) {
        echo '<a class="city-shortcut" href="'.htmlspecialchars($shortcut[0], ENT_QUOTES, 'UTF-8').'">';
        echo '<span class="city-shortcut__icon"><img src="/theme/g/'.$shortcut[2].'" alt=""/></span>';
        echo '<span class="city-shortcut__label">'.$shortcut[1].'</span></a>';
    }
    echo '<a class="city-shortcut city-shortcut--chest" href="chests.php?"><span class="city-shortcut__icon"><img src="/theme/g/icons/chest.png" alt=""/></span><span class="city-shortcut__label">Сундуки</span></a>';
    echo '<a class="city-shortcut" href="season.php"><span class="city-shortcut__icon"><img src="/theme/g/icons/season.png" alt=""/></span><span class="city-shortcut__label">Пропуск</span></a>';
    echo '</nav>';
}
if ($pl != 'shop_zone') {
    echo '<a class="city-reference-banner" href="job.php"><span>ПРИКЛЮЧЕНИЯ</span><strong>Задания и награды</strong></a>';
    echo '<a class="city-season-banner" href="season.php"><strong>Зимний сезонный пропуск</strong><span>Выполняйте задания и получайте награду</span></a>';
}
echo '<div class="city-home">';

if($pl!='shop_zone'){

/* ================= Поля сражений ================================== */

echo '<div class="city-feature-title">ПРИКЛЮЧЕНИЯ ЖДУТ</div>';
echo '<div class="city-feature">';
gorod_stroka('to_world.php?', 'Окрестности', 'okrestnosti', 'feature');
gorod_stroka('arena.php?', 'Арена Крови', 'arena', 'feature', $arer > 0 ? intval($arer) : '', $arer > 0);
echo '</div>';
echo '<div class="razdel">Поля сражений</div>';
echo '<div class="plitki">';

/* Мировой босс: плитка подсвечена, пока он жив. */
include_once($path.'inc/wboss.php');
$wb = wboss_tek();
if (is_array($wb)) {
	wboss_takt($wb);
	$wbzhiv = ($wb['status'] == 'on' && $wb['hp'] > 0);
	$wbdol  = $wb['hpall'] > 0 ? max(0, min(100, round($wb['hp'] * 100 / $wb['hpall']))) : 0;
	gorod_stroka('wboss.php?', $wbzhiv ? 'Мировой босс' : 'Босс придёт через '.wboss_zhdat($wb),
	       'wboss', 'b', $wbzhiv ? $wbdol.'%' : '', $wbzhiv);
}
gorod_stroka('to_zamok.php?', 'Замок: '.(!empty($clan['name']) ? $clan['name'] : 'свободен'), 'zamok', 'b');
/* Единственная плитка заданий. Раньше их было две - "Задания" здесь и
   "Задачи дня" в "Прочем", - и обе вели на одну и ту же страницу. */
gorod_stroka('job.php?', 'Задания', 'zadaniya', '', $czad > 0 ? intval($czad) : '', $czad > 0);
/* Академию выбираем по той же ветке, что и профессии: у гнома магов
   не бывает, а старые гномы с klas='wizard' раньше попадали в
   академию магии и не видели там ни одного умения. */
if(profa_klas($udata)=='Fighter'){ gorod_stroka('akademwar.php?', 'Академия боя', 'akademiya', 'b'); }
else{ gorod_stroka('akademmag.php?', 'Академия магии', 'akademiya', 'b'); }
/* Профессии были спрятаны одной строчкой внутри академии, и игроки их
   просто не находили. Ставим отдельной плиткой; если ступень открыта
   прямо сейчас - подсвечиваем её значком. */
gorod_stroka('profa.php?', 'Профессии', 'profa', '', $cprof > 0 ? intval($cprof) : '', $cprof > 0);
gorod_stroka('fish.php?', 'Озеро', 'ozero', 'b');

echo '</div>';

/* ================= Город и торговля =============================== */

echo '<div class="razdel">Город и торговля</div>';
echo '<div class="plitki">';

gorod_stroka('gorod.php?pl=shop_zone', 'Торговая площадь', 'rynok', 'wide', $cbaz > 0 ? intval($cbaz) : '');
gorod_stroka('bank.php?', 'Банк', 'bank');
gorod_stroka('sklad.php?', 'Склад', 'sklad', 'b');
/* Мастерская и базар ресурсов раньше были в игре, но ссылок на них не
   было нигде - до крафта просто нельзя было добраться. */
gorod_stroka('workshop.php?', 'Мастерская', 'masterskaya', '', $ckraft > 0 ? intval($ckraft) : '');
gorod_stroka('home.php?', 'Кланхолл', 'klan', 'b');
gorod_stroka('hram.php?', 'Загс', 'hram');
gorod_stroka('portal.php?', 'Телепорт', 'teleport');
gorod_stroka('baf_vip.php?', 'ВИП баф', 'vipbaf', 'b');
gorod_stroka('lotomy.php?', 'Казино', 'kazino', 'b');
gorod_stroka('gallery.php?', 'Галерея', 'galereya');

echo '</div>';

/* ================= Прочее ========================================= */

echo '<div class="razdel">Прочее</div>';
echo '<div class="plitki">';
/* Зал славы стоит первым: в него ходят чаще, чем в новости, а своё
   место по уровню показываем прямо на плитке. */
gorod_stroka('rating.php?', 'Зал славы', 'reyting', '', $cmesto > 0 ? '#'.$cmesto : '');
gorod_stroka('news.php?', 'Вести', 'novosti', 'b', $cvest > 0 ? intval($cvest) : '', $cvest > 0);
gorod_stroka('msg.php?', 'Почта', 'novosti');
gorod_stroka('pitomec.php?', 'Питомник', 'pitomnik');
gorod_stroka('inventar.php?', 'Коллекция', 'kollekciya');
gorod_stroka('opt.php?', 'Настройки', 'nastroiki', 'b');
echo '</div>';

echo '<div class="city-online">Сейчас в игре: '.intval($onl).'</div>';

}else{

/* ================= Торговая площадь =============================== */

echo '<div class="razdel">Торговая площадь</div>';
echo '<div class="plitki">';

gorod_stroka('shop.php?', 'Магазин шмота', 'shop');
gorod_stroka('shop_lux.php?', 'Люкс магазин', 'lux', 'b');
gorod_stroka('shop_vip.php?', 'VIP Shop', 'vipshop', 'b');
gorod_stroka('shop_gold.php?', 'Gold Bar', 'goldbar');
gorod_stroka('shopsoul.php?', 'SoulShots', 'soulshot');
gorod_stroka('bazar_vip.php?', 'Базар шмота', 'bazar', 'b', $cbaz > 0 ? intval($cbaz) : '');
gorod_stroka('bazar_res.php?', 'Базар ресурсов', 'bazar_res');
gorod_stroka('col_bonus.php?', 'Коллекционер', 'collector', 'b');
gorod_stroka('gorod.php?', 'Назад в город', 'rynok', 'wide');

echo '</div>';

}

echo '</div></div>'; /* .city-home and ajax-city-content */
////////////////////////
}
echo '<script src="/theme/ajax-navigation.js" defer></script>';
include($path.'inc/down.php');
?>
