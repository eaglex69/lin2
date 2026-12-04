<?php
define('PROTECTOR', 1);

$headmod = 'rating';//фикс. места

$textl='Зал Славы';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');
include($path.'inc/head.php');
include($path.'inc/zag.php');

/* ------------------------------------------------------------------
   Зал славы.

   Раньше это был столбик ссылок с картинками из pic/ (половины файлов
   в игре нет) и шесть почти одинаковых кусков кода под каждую доску.
   Три из них вдобавок были видны только администратору.

   Теперь доски описаны одной таблицей и рисуются общим кодом, а сверху
   стоят вкладки. Главные три - по уровню, по сумме характеристик и по
   времени в игре.
   ------------------------------------------------------------------ */

/* Сумма характеристик: именно её игроки называют "общие статы".
   Складываем атаку, защиту и запасы - по этим числам и идёт бой. */
$STATY = '(`patt`+`matt`+`pdef`+`mdef`+`hpall`+`mpall`)';

$DOSKI = array(
	'lvl' => array(
		'imya'  => 'Уровень',
		'zag'   => 'Самые опытные',
		'opis'  => 'Кто дальше всех прошёл по уровням. При равном уровне выше тот, у кого больше опыта.',
		'pole'  => '`lvl`',
		'sort'  => '`lvl` DESC, `exp` DESC',
		'vid'   => 'uroven',
		'pusto' => 'Пока никто не поднялся выше первого уровня.',
	),
	'staty' => array(
		'imya'  => 'Статы',
		'zag'   => 'Сильнейшие по характеристикам',
		'opis'  => 'Сумма всех характеристик: физическая и магическая атака, обе защиты, запас здоровья и маны. Считается вместе с надетыми вещами.',
		'pole'  => $STATY,
		'sort'  => $STATY . ' DESC',
		'vid'   => 'chislo',
		'pusto' => 'Ни у кого ещё нет характеристик.',
	),
	'onlain' => array(
		'imya'  => 'Онлайн',
		'zag'   => 'Больше всех времени в игре',
		'opis'  => 'Сколько всего времени персонаж провёл в игре. Отсчёт идёт, пока вы открываете страницы; простой дольше получаса не считается.',
		'pole'  => '`time`',
		'sort'  => '`time` DESC',
		'vid'   => 'vremya',
		'pusto' => 'Счётчик времени пока пуст.',
	),
	'pvp' => array(
		'imya'  => 'Арена',
		'zag'   => 'Победители арены',
		'opis'  => 'Побед в боях между игроками.',
		'pole'  => '`arenawins`',
		'sort'  => '`arenawins` DESC',
		'vid'   => 'chislo',
		'pusto' => 'Арена ещё никого не вынесла наверх.',
	),
	'mobs' => array(
		'imya'  => 'Охота',
		'zag'   => 'Лучшие охотники',
		'opis'  => 'Сколько монстров и стражей побеждено.',
		'pole'  => '`wins`',
		'sort'  => '`wins` DESC',
		'vid'   => 'chislo',
		'pusto' => 'Никто ещё не выходил на охоту.',
	),
	'bogatstvo' => array(
		'imya'  => 'Богатство',
		'zag'   => 'Самые богатые',
		'opis'  => 'Адена на руках. Деньги на счету в банке сюда не входят.',
		'pole'  => '`money`',
		'sort'  => '`money` DESC',
		'vid'   => 'chislo',
		'pusto' => 'В карманах у всех пусто.',
	),
);

$dos = isset($_GET['mod']) ? (string)$_GET['mod'] : 'lvl';
/* Старые ссылки вели на mod=glad, matt, patt, adena и прочее -
   переводим их на новые доски, чтобы закладки не ломались. */
$stariye = array('glad'=>'pvp', 'adena'=>'bogatstvo', 'money'=>'bogatstvo',
                 'col'=>'bogatstvo', 'matt'=>'staty', 'patt'=>'staty',
                 'mdef'=>'staty', 'pdef'=>'staty', 'hp'=>'staty', 'mp'=>'staty');
if (isset($stariye[$dos])) { $dos = $stariye[$dos]; }
if (!isset($DOSKI[$dos]))  { $dos = 'lvl'; }
$d = $DOSKI[$dos];

/* Время в игре человеческими словами. */
function top_vremya($sek)
{
	$sek = max(0, intval($sek));
	$d = (int)($sek / 86400);
	$c = (int)(($sek % 86400) / 3600);
	$m = (int)(($sek % 3600) / 60);
	if ($d > 0) { return $d . ' д ' . $c . ' ч'; }
	if ($c > 0) { return $c . ' ч ' . $m . ' мин'; }
	return $m . ' мин';
}

echo '<div id="ajax-rating-content">';
echo '<div class="top__vkladki">';
foreach ($DOSKI as $k => $v) {
	echo '<a' . ($k == $dos ? ' class="on"' : '') . ' href="rating.php?mod='
	   . $k . '">' . htmlspecialchars($v['imya']) . '</a>';
}
echo '</div>';

echo '<div class="razdel">' . htmlspecialchars($d['zag']) . '</div>';
echo '<div class="top__opis">' . htmlspecialchars($d['opis']) . '</div>';

/* Один запрос на любую доску. Администраторов в списках нет - они и
   раньше отсеивались по dostup. */
$req = mysql_query("SELECT `usr`,`lvl`,`prof`," . $d['pole'] . " AS `znach`
 FROM `users`
 WHERE " . $d['pole'] . " > 0 AND `dostup` < 4
 ORDER BY " . $d['sort'] . "
 LIMIT 20");

$est = 0;
$mesto = 0;
if ($req) {
	while ($u = mysql_fetch_array($req)) {
		$mesto++;
		$est++;
		$ja = ($u['usr'] == $log);
		$klass = 'top__str top__str--' . $mesto . ($ja ? ' top__str--ja' : '');

		if ($d['vid'] == 'vremya')      { $znach = top_vremya($u['znach']); }
		elseif ($d['vid'] == 'uroven')  { $znach = intval($u['znach']) . ' ур.'; }
		else                            { $znach = hud_chislo($u['znach']); }

		$prof = ($u['prof'] != '' && $u['prof'] != 'no') ? $u['prof'] : 'без профессии';

		echo '<div class="' . $klass . '">';
		echo '<span class="top__mesto">' . $mesto . '</span>';
		echo '<a class="top__nik" href="search.php?nick=' . urlencode($u['usr']) . '&amp;go=go">'
		   . htmlspecialchars($u['usr'])
		   . '<em>' . intval($u['lvl']) . ' ур. &middot; ' . htmlspecialchars($prof) . '</em></a>';
		echo '<span class="top__znach">' . htmlspecialchars($znach) . '</span>';
		echo '</div>';
	}
}

if (!$est) {
	echo '<div class="top__pusto">' . htmlspecialchars($d['pusto']) . '</div>';
}

/* Своё место в этой же доске - чтобы не искать себя глазами по списку.
   Считаем, сколько игроков стоит строго выше. */
if (!empty($udata['usr'])) {
	$moyo = mysql_query("SELECT " . $d['pole'] . " AS `znach` FROM `users`
	 WHERE `usr` = '" . mysql_real_escape_string($log) . "' LIMIT 1");
	$m = $moyo ? mysql_fetch_array($moyo) : false;
	if ($m && $m['znach'] > 0) {
		$vyshe = mysql_query("SELECT COUNT(*) FROM `users`
		 WHERE `dostup` < 4 AND " . $d['pole'] . " > '" . intval($m['znach']) . "'");
		$nomer = $vyshe ? intval(mysql_result($vyshe, 0)) + 1 : 0;

		if ($d['vid'] == 'vremya')      { $znach = top_vremya($m['znach']); }
		elseif ($d['vid'] == 'uroven')  { $znach = intval($m['znach']) . ' ур.'; }
		else                            { $znach = hud_chislo($m['znach']); }

		if ($nomer > 20) {
			echo '<div class="razdel">Вы</div>';
			echo '<div class="top__str top__str--ja">';
			echo '<span class="top__mesto">' . $nomer . '</span>';
			echo '<span class="top__nik">' . htmlspecialchars($log)
			   . '<em>в двадцатку пока не вошли</em></span>';
			echo '<span class="top__znach">' . htmlspecialchars($znach) . '</span>';
			echo '</div>';
		}
	}
}

echo '<div class="prof__nazad"><a href="gorod.php?">В город</a></div>';
echo '</div><script src="/theme/ajax-navigation.js" defer></script>';

include($path.'inc/down.php');
