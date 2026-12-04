<?php
define('PROTECTOR', 1);

$headmod = 'prof';//фикс. места

$textl='Професии';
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

/* Раньше тут было $n=$_GET['n'] и switch($_GET['mod']) без проверок:
   на PHP 8 каждое открытие страницы начиналось с двух предупреждений
   прямо в вёрстке. */
$n   = isset($_GET['n']) && is_string($_GET['n']) ? $_GET['n'] : '';
$mod = isset($_GET['mod']) ? $_GET['mod'] : '';
$act = isset($_GET['act']) ? $_GET['act'] : '';

$ajax_view = ($mod === '' || $mod === 'info');
if ($ajax_view) { echo '<div id="ajax-prof-content">'; }

switch($mod){

default:

/* --- кто мы --------------------------------------------------------
   В таблице profa класс записан словами Fighter / mage, а у игрока
   лежит fighert / wizard. Гномам магия недоступна с самой регистрации,
   но старые персонажи-гномы с классом мага в базе встречаются - им
   отдаём воинскую ветку, иначе они не получат вообще ничего. */
$klas  = profa_klas($udata);
$klas2 = ($klas == 'mage') ? 'Маг' : 'Воин';

$rasy = array('human'=>'Человек', 'gnom'=>'Гном', 'elf'=>'Светлый эльф',
              'darkelf'=>'Тёмный эльф', 'ork'=>'Орк', 'kamael'=>'Камаэль');
$storona2 = isset($rasy[$udata['storona']]) ? $rasy[$udata['storona']] : $udata['storona'];

if ($udata['prof'] == '') { $udata['prof'] = 'no'; }
$moya = $udata['prof'];

/* --- вся ветка расы и класса сразу --------------------------------
   Раньше запрашивались только профессии, доступные прямо сейчас. Если
   их не было, страница говорила "Вы выучили все професии!" - и в этом
   же сообщении тонули и настоящий конец ветки, и дырка в данных, и
   чужая профессия в базе. Теперь тянем ветку целиком и показываем её
   деревом: что уже получено, что открыто, что ждёт уровня. */
$vetka = profa_vetka($udata);

/* путь от текущей профессии к началу - это и есть "уже получено" */
$poluchil = array();
$shag = $moya;
$zashita = 0;
while ($shag != '' && $shag != 'no' && isset($vetka[$shag]) && $zashita < 20) {
    $poluchil[$shag] = true;
    $shag = $vetka[$shag]['next'];
    $zashita++;
}
$svoya = ($moya == 'no' || isset($vetka[$moya]));

echo '<div class="prof__shapka">';
echo '<b>' . htmlspecialchars($storona2) . '</b> &middot; ' . htmlspecialchars($klas2)
   . ' &middot; ' . intval($udata['lvl']) . ' ур.<br/>';
if ($moya == 'no') {
    echo '<span class="prof__net">Профессия ещё не получена</span>';
} else {
    echo 'Профессия: <a href="profa.php?mod=info&amp;n=' . urlencode($moya) . '"><b>'
       . htmlspecialchars($moya) . '</b></a>';
}
echo '</div>';

if (!$vetka) {
    /* Данных по расе и классу нет вовсе - это не "всё выучено", это
       пустая таблица. Говорим прямо, иначе игрок ищет несуществующее. */
    echo '<div class="prof__pusto">Для вашей расы и класса профессии в базе не заведены. '
       . 'Сообщите администрации - это ошибка данных, а не ваша.</div>';
} else {
    if (!$svoya) {
        echo '<div class="prof__pusto">Профессия <b>' . htmlspecialchars($moya)
           . '</b> не из вашей ветки - похоже, запись в базе от другой расы. '
           . 'Ниже показана ваша ветка целиком.</div>';
    }

    echo '<div class="razdel">Ветка развития</div>';
    foreach ($vetka as $imya => $pr) {
        $lvl    = intval($pr['lvl']);
        $vzyata = isset($poluchil[$imya]);
        $otkryta = (!$vzyata && $svoya && $pr['next'] == $moya);
        $hvatit = (intval($udata['lvl']) >= $lvl);

        if ($vzyata)        { $klass = 'prof prof--est';  $znak = '&#10003;'; }
        elseif ($otkryta && $hvatit) { $klass = 'prof prof--mozhno'; $znak = '&#9658;'; }
        elseif ($otkryta)   { $klass = 'prof prof--zhdet'; $znak = '&#9658;'; }
        else                { $klass = 'prof prof--zakryt'; $znak = '&#9679;'; }

        echo '<div class="' . $klass . '">';
        echo '<div class="prof__verh"><span class="prof__znak">' . $znak . '</span>';
        echo '<span class="prof__imya">' . htmlspecialchars($imya) . '</span>';
        echo '<span class="prof__lvl">' . ($lvl > 1 ? 'с ' . $lvl . ' ур.' : 'стартовая') . '</span>';
        echo '</div>';

        $iz = ($pr['next'] == 'no' || $pr['next'] == '') ? 'начало пути' : 'из «' . $pr['next'] . '»';
        echo '<div class="prof__str">' . htmlspecialchars($iz);
        if (kraft_rang($imya) > 0) {
            echo ' &middot; <b>ремесло: ' . kraft_imya_ranga(kraft_rang($imya)) . '</b>';
        }
        echo '</div>';

        if ($vzyata) {
            echo '<div class="prof__str prof__ok">получена</div>';
        } elseif ($otkryta && $hvatit) {
            echo '<div class="prof__knopki"><a class="prof__vzyat" href="profa.php?mod=prof&amp;id='
               . intval($pr['id']) . '">Получить</a>'
               . '<a href="profa.php?mod=info&amp;n=' . urlencode($imya) . '">Описание</a></div>';
        } elseif ($otkryta) {
            echo '<div class="prof__str prof__zhdu">откроется с ' . $lvl . ' уровня</div>';
            echo '<div class="prof__knopki"><a href="profa.php?mod=info&amp;n=' . urlencode($imya)
               . '">Описание</a></div>';
        } else {
            echo '<div class="prof__knopki"><a href="profa.php?mod=info&amp;n=' . urlencode($imya)
               . '">Описание</a></div>';
        }
        echo '</div>';
    }

    $mozhno = 0;
    foreach ($vetka as $imya => $pr) {
        if (!isset($poluchil[$imya]) && $svoya && $pr['next'] == $moya) { $mozhno++; }
    }
    if (!$mozhno && $svoya && $moya != 'no') {
        echo '<div class="prof__pusto">Дальше по этой ветке идти некуда - вы на её вершине.</div>';
    }
}

/* --- ремесло -------------------------------------------------------
   Ремесленные профессии есть только у гномов, и это постоянно
   вызывает вопросы. Пишем прямо, кому они доступны и что дают. */
echo '<div class="razdel">Ремесло</div>';
$rang_igroka = kraft_rang($moya);
echo '<div class="prof__kraft">';
if ($rang_igroka > 0) {
    echo 'Ваше ремесло: <b>' . kraft_imya_ranga($rang_igroka) . '</b>. '
       . 'В мастерской у вас выше удача, меньше расход ресурсов и лучше получаются вещи.<br/>';
} elseif ($udata['storona'] == 'gnom') {
    echo 'Ремесленная ветка гномов: <b>Artisan</b> (Ремесленник, с 20 ур.) &rarr; '
       . '<b>Warsmith</b> (Кузнец, с 40 ур.) &rarr; <b>Maestro</b> (Мастер, с 76 ур.). '
       . 'Каждая ступень поднимает удачу в мастерской и снижает расход ресурсов.<br/>';
} else {
    echo 'Профессия ремесленника (Artisan, Warsmith, Maestro) есть только у <b>гномов</b> - '
       . 'это их ветка развития. Ковать и собирать вещи в мастерской может кто угодно, '
       . 'но надбавку к удаче и скидку на ресурсы дают только гномьи ремесленные ступени.<br/>';
}
echo '</div>';
echo '<div class="inoy"><a href="workshop.php?">Мастерская: ремесло</a>'
   . '<a href="workshop.php?mod=shems">Мои схемы</a></div>';

echo '<div class="inoy"><a href="gorod.php?">В город</a></div>';

break;


//---------------------------------------------------------//---------------------
//  	----------	Получение ПРОФЕСИИ			-----------//******

case 'prof':

$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;
$req = mysql_query("SELECT * FROM `profa` WHERE `id`='$id' LIMIT 1");
$prof = mysql_fetch_array($req);
if (!$prof) {
	echo '<div class="prof__pusto">Такой профессии нет.</div>';
	echo '<a href="profa.php?">Назад</a>';
	include($path.'inc/down.php');
	exit;
}

##############################################################
// защита от чужих проф

if ($udata['klas']=="wizard"){$udata['klas']="mage";}
if ($udata['klas']=="fighert"){$udata['klas']="Fighter";}
/* Гному магическая ветка недоступна - сверяем его с воинской, иначе
   старый персонаж-гном с классом мага не получит ни одной профессии. */
if ($udata['storona']=='gnom'){$udata['klas']="Fighter";}
if ($udata['prof']==""){$udata['prof']="no";}


if ($prof['next']==$udata['prof'] && $prof['storona']==$udata['storona'] && $prof['klas']==$udata['klas'])
		{
		
		if($act!='by'){


/* Описание собирает общий помощник: раньше куски строки info
   склеивались подряд и на экране выходила каша из слипшихся слов. */
echo profa_opisanie($prof['info']);

if ($udata['lvl']>=$prof['lvl']) {
	echo '<div class="prof__knopki"><a class="prof__vzyat" href="profa.php?mod=prof&amp;act=by&amp;id='
	   . $id . '">Получить профессию</a></div>';
} else {
	echo '<div class="prof__pusto">Старик качает головой: профессия откроется с <b>'
	   . intval($prof['lvl']) . '</b> уровня, у вас пока ' . intval($udata['lvl']) . '.</div>';
}
echo '<div class="prof__nazad"><a href="profa.php?">К ветке профессий</a></div>';
	
								
							}else
							
								{
if ($udata['lvl']<$prof['lvl']) {
	echo "<b>Старик:</b><br/>У Вас мал уровень!!!<br/> 
	Будешь $prof[lvlmax] уровня приходи...<br/>";
	echo"<br/><a href=\"profa.php?\"><b>Професии</b></a>";
	include($path.'inc/down.php');
	exit;
}
	
$res = mysql_query ("UPDATE users SET
        prof='$prof[name]'
		 WHERE usr='$log' LIMIT 1");


					if ($res == 'true')
					{
					echo "Профа $prof[name] получена. ";
					}				
					else
					{
					echo " Неудача. Вернитесь и повторите запрос. После 5 неудачных попыток обратесь к Администрации.";  // неудачно =)
					}
				
									echo"<br/><br/><a href=\"profa.php?\"><b>Професии</b></a>";

								}
									
			
	

	include($path.'inc/down.php');
	exit;
		}
else{

//echo"<p><b>$prof[next]==$udata[prof] && $prof[storona]==$udata[storona] && $prof[klas]==$udata[klas]</b></p>";

echo'<font color=red>Ошибка!</font> Вернитесь и повторите еще раз! Возможно Вы уже получили эту професию.';
			echo "<br/><br/><a href=\"profa.php?\">Назад</a>";

include($path.'inc/down.php');
exit;
}
//else{echo "Ошибка с профой. Обратитесь к Администратору!";}

///////////////////////



echo "Ошибка с профой. Обратитесь к Администратору!";
//echo"<br/><a href=\"profa.php?mod=prof&amp;act=by&amp;id=$_GET[id]\"><b>Получить</b></a>";



break;



	
//---------------------------------------------------------//******
//  	----------		ИНФА О ПРОФЕСИИ			-----------

case 'info':
$imya_p = mysql_real_escape_string($n);
$req = mysql_query("SELECT * FROM `profa` WHERE `name`='$imya_p' LIMIT 1");
$mag = mysql_fetch_array($req);
if (!$mag) {
	echo '<div class="prof__pusto">Нет описания такой профессии.</div>';
	echo '<a href="profa.php?">Назад</a>';
	break;
}

echo profa_opisanie($mag['info']);

/* Коротко о месте ступени в ветке - чтобы из описания было видно,
   откуда она растёт и с какого уровня доступна. */
$otkuda = ($mag['next'] == 'no' || $mag['next'] == '')
        ? 'начало пути' : 'растёт из «' . $mag['next'] . '»';
echo '<div class="prof__shapka">' . htmlspecialchars($otkuda)
   . ' &middot; с <b>' . intval($mag['lvl']) . '</b> уровня';
if (kraft_rang($mag['name']) > 0) {
	echo ' &middot; ремесло: <b>' . kraft_imya_ranga(kraft_rang($mag['name'])) . '</b>';
}
echo '</div>';

echo '<div class="prof__nazad"><a href="profa.php?">К ветке профессий</a></div>';
break;
//		-------			--------			----------	---
//---------------------------------------------------------
}
if ($ajax_view) { echo '</div><script src="/theme/ajax-navigation.js" defer></script>'; }
include($path.'inc/down.php');
?>