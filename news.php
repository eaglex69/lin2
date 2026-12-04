<?php
define('PROTECTOR', 1);

$headmod = 'news';//фикс. места

$textl='Вести';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');

/* ------------------------------------------------------------------
   Вести королевства - то, что администрация пишет игрокам.

   Страница была собрана из кусков старого движка: $path подключался
   раньше, чем объявлялся, id новости подставлялся в запрос как есть,
   страницы листались через is_double(), а сама вёрстка шла шрифтовыми
   тегами из 2008 года. Всё это переписано.

   Главное новое: игрок видит, что вышли свежие вести. Шапка показывает
   свиток с красным счётчиком, а здесь непрочитанное помечено словом
   "новое". Отметка о прочтении - users.newsid, id последней новости,
   которую игрок уже открывал.
   ------------------------------------------------------------------ */

/* Гостю эта страница не подходит: она рисует шапку игрока и считает
   прочитанное. Для него есть простой список вестей. */
if (empty($user_id)) {
	header('Location: news_index.php');
	exit;
}

/* Что было непрочитано - запоминаем ДО того, как пометим прочитанным,
   иначе пометка "новое" не успеет ни разу показаться. */
$bylo = isset($udata['newsid']) ? intval($udata['newsid']) : 0;
$posled = vesti_prochel($udata);
if ($posled > 0 && isset($udata['newsid'])) { $udata['newsid'] = $posled; }

include($path.'inc/head.php');
include($path.'inc/zag.php');

$admin = (!empty($udata['dostup']) && $udata['dostup'] >= 2);
$kom   = isset($_GET['kom']) ? abs(intval($_GET['kom'])) : 0;

/* Дата новости лежит строкой ("28.11.25") - как записали, так и
   показываем, лишь бы без тегов. */
function vest_data($s)
{
	$s = trim(strip_tags((string)$s));
	return ($s === '') ? 'без даты' : $s;
}

/* Карточка одной вести. $novo - подсветить как непрочитанную,
   $polnyj - показать текст целиком (в списке он обрезается). */
function vest_karta($v, $novo, $polnyj = false, $komov = null)
{
	/* теги вырезаем, остальное экранируем - и только потом режем по
	   длине, иначе можно разрубить готовую html-последовательность */
	$text = trim(strip_tags(stripslashes($v['text'])));
	if (!$polnyj && mb_strlen($text, 'UTF-8') > 420) {
		$text = mb_substr($text, 0, 420, 'UTF-8') . '…';
	}
	$text = htmlspecialchars($text);

	echo '<div class="vest' . ($novo ? ' vest--novo' : '') . '">';
	echo '<div class="vest__verh">';
	echo '<b class="vest__imya">' . htmlspecialchars(strip_tags(stripslashes($v['title']))) . '</b>';
	if ($novo) { echo '<span class="vest__novo">новое</span>'; }
	echo '</div>';
	echo '<div class="vest__data">' . htmlspecialchars(vest_data($v['time']))
	   . (!empty($v['nick']) ? ' &middot; ' . htmlspecialchars(strip_tags($v['nick'])) : '')
	   . '</div>';
	echo '<div class="vest__text">' . nl2br($text) . '</div>';

	if ($komov !== null) {
		echo '<div class="vest__niz"><a class="vest__kom" href="news.php?kom=' . intval($v['id'])
		   . '">Обсуждение<em>' . intval($komov) . '</em></a></div>';
	}
	echo '</div>';
}

/* Листалка: "назад - стр. 2 из 7 - вперёд". Одну страницу не рисуем. */
function vest_stranicy($str, $stran, $ssylka)
{
	if ($stran < 2) { return; }

	echo '<div class="vest__stran">';
	if ($str > 1) { echo '<a href="' . $ssylka . 'page=' . ($str - 1) . '">Назад</a>'; }
	else          { echo '<span>Назад</span>'; }

	echo '<b>' . $str . ' из ' . $stran . '</b>';

	if ($str < $stran) { echo '<a href="' . $ssylka . 'page=' . ($str + 1) . '">Вперёд</a>'; }
	else               { echo '<span>Вперёд</span>'; }
	echo '</div>';
}

echo '<div id="ajax-news-content">';

/* ================= одна весть и её обсуждение ===================== */

if ($kom > 0) {

	$req = mysql_query("SELECT * FROM `news` WHERE `id` = '" . $kom . "' LIMIT 1");
	$v   = $req ? mysql_fetch_assoc($req) : false;

	if (!$v) {
		echo '<div class="top__pusto">Такой вести нет - её убрали или ссылка устарела.</div>';
		echo '<div class="prof__nazad"><a href="news.php?">К вестям</a></div>';
		echo '</div><script src="/theme/ajax-navigation.js" defer></script>';
		include($path.'inc/down.php');
		exit;
	}

	/* --- удаление чужого сообщения: только администрация --- */
	if ($admin && isset($_GET['del'])) {
		$del = abs(intval($_GET['del']));
		if ($del > 0) {
			mysql_query("DELETE FROM `news_kom` WHERE `id` = '" . $del . "' LIMIT 1");
			echo '<div class="top__opis">' . (mysql_affected_rows() > 0
				? 'Сообщение удалено.' : 'Такого сообщения уже нет.') . '</div>';
		}
	}

	/* --- новое сообщение --- */
	if (!empty($_POST['text']) && !empty($udata['usr'])) {
		$msg = trim(strip_tags(stripslashes($_POST['text'])));
		if (mb_strlen($msg, 'UTF-8') > 500) { $msg = mb_substr($msg, 0, 500, 'UTF-8'); }

		if ($msg === '') {
			echo '<div class="top__opis">Пустое сообщение отправлять некуда.</div>';
		} else {
			/* антифлуд: то же самое подряд второй раз не пишем */
			$pr = mysql_fetch_assoc(mysql_query("SELECT `text` FROM `news_kom`
			 WHERE `usr` = '" . mysql_real_escape_string($log) . "' AND `id_tm` = '" . $kom . "'
			 ORDER BY `id` DESC LIMIT 1"));

			if ($pr && $pr['text'] == $msg) {
				echo '<div class="top__opis">Это вы уже написали.</div>';
			} else {
				mysql_query("INSERT INTO `news_kom` SET
				 `id_tm` = '" . $kom . "',
				 `text`  = '" . mysql_real_escape_string($msg) . "',
				 `data`  = '" . date('d.m.Y в H:i') . "',
				 `usr`   = '" . mysql_real_escape_string($log) . "'");
			}
		}
	}

	vest_karta($v, false, true);

	$vsego = mysql_result(mysql_query("SELECT COUNT(*) FROM `news_kom` WHERE `id_tm` = '" . $kom . "'"), 0);
	$vsego = intval($vsego);

	echo '<div class="razdel">Обсуждение (' . $vsego . ')</div>';

	if (!empty($udata['usr'])) {
		echo '<form class="vest__forma" method="post" action="news.php?kom=' . $kom . '">';
		echo '<textarea name="text" rows="3" maxlength="500" placeholder="Что скажете?"></textarea>';
		echo '<input type="submit" value="Отправить"/>';
		echo '</form>';
	}

	/* листаем по 10 сообщений, новые сверху */
	$stran = max(1, (int)ceil($vsego / 10));
	$str   = isset($_GET['page']) ? abs(intval($_GET['page'])) : 1;
	if ($str < 1)      { $str = 1; }
	if ($str > $stran) { $str = $stran; }
	$ot = ($str - 1) * 10;

	$req = mysql_query("SELECT * FROM `news_kom` WHERE `id_tm` = '" . $kom . "'
	 ORDER BY `id` DESC LIMIT " . $ot . ", 10");

	if (!$vsego) {
		echo '<div class="top__pusto">Пока тихо. Напишите первым.</div>';
	} else {
		while ($k = mysql_fetch_assoc($req)) {
			echo '<div class="kom">';
			echo '<div class="kom__verh">';
			echo '<a class="kom__nik" href="search.php?nick=' . urlencode($k['usr']) . '&amp;go=go">'
			   . htmlspecialchars($k['usr']) . '</a>';
			echo '<span class="kom__data">' . htmlspecialchars(strip_tags($k['data'])) . '</span>';
			if ($admin) {
				echo '<a class="kom__x" href="news.php?kom=' . $kom . '&amp;del=' . intval($k['id'])
				   . '&amp;page=' . $str . '" title="Удалить">&times;</a>';
			}
			echo '</div>';
			echo '<div class="kom__text">' . nl2br(htmlspecialchars(strip_tags(stripslashes($k['text'])))) . '</div>';
			echo '</div>';
		}
	}

	vest_stranicy($str, $stran, 'news.php?kom=' . $kom . '&amp;');

	echo '<div class="prof__nazad"><a href="news.php?">Ко всем вестям</a></div>';

	echo '</div><script src="/theme/ajax-navigation.js" defer></script>';
	include($path.'inc/down.php');
	exit;
}

/* ================= список вестей ================================= */

$vsego = intval(mysql_result(mysql_query("SELECT COUNT(*) FROM `news`"), 0));
$stran = max(1, (int)ceil($vsego / 5));
$str   = isset($_GET['page']) ? abs(intval($_GET['page'])) : 1;
if ($str < 1)      { $str = 1; }
if ($str > $stran) { $str = $stran; }
$ot = ($str - 1) * 5;

$novyh = 0;
if ($bylo >= 0 && $vsego > 0) {
	$novyh = intval(mysql_result(mysql_query("SELECT COUNT(*) FROM `news` WHERE `id` > '" . $bylo . "'"), 0));
}

echo '<div class="razdel">Вести королевства</div>';
echo '<div class="top__opis">'
   . ($novyh > 0
		? 'Свежих вестей: <b>' . $novyh . '</b>. Отмечены словом &laquo;новое&raquo; - при следующем заходе пометка пропадёт.'
		: 'Новых вестей нет. Здесь администрация пишет об обновлениях, событиях и правилах.')
   . '</div>';

if (!$vsego) {
	echo '<div class="top__pusto">Вестей пока нет. Загляните позже.</div>';
} else {
	$req = mysql_query("SELECT * FROM `news` ORDER BY `id` DESC LIMIT " . $ot . ", 5");
	while ($v = mysql_fetch_assoc($req)) {
		$kolkom = intval(mysql_result(mysql_query("SELECT COUNT(*) FROM `news_kom`
		 WHERE `id_tm` = '" . intval($v['id']) . "'"), 0));
		vest_karta($v, intval($v['id']) > $bylo, false, $kolkom);
	}
	vest_stranicy($str, $stran, 'news.php?');
}

echo '<div class="prof__nazad"><a href="gorod.php?">В город</a></div>';

echo '</div><script src="/theme/ajax-navigation.js" defer></script>';
include($path.'inc/down.php');
