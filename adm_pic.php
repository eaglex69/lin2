<?php
define('PROTECTOR', 1);

$headmod = 'adm_pic';
$textl = 'Картинки сайта';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');
include($path.'inc/head.php');
include($path.'inc/zag.php');

if ($udata['dostup'] < 4) {
	echo 'Доступ закрыт!';
	include($path.'inc/down.php');
	exit;
}

/* ==================================================================
   Управление картинками сайта.

   Разделы - это корневые папки. Внутри раздела можно ходить по
   вложенным папкам, заменять файлы, добавлять новые и удалять.
   Любой путь собирается только из корня раздела и имён, прошедших
   проверку, наружу выйти нельзя.
   ================================================================== */

$KORNI = array(
	'mobs'   => array('Монстры',      'pic/mobs',      'Арты монстров и боссов'),
	'boss'   => array('Мировой босс', 'pic',           'Картинка рейдового босса (wboss.jpg)'),
	'veshi'  => array('Вещи и умения','shmot',         'Иконки предметов'),
	'skils'  => array('Умения',       'pic/skils',     'Значки заклинаний и приёмов'),
	'avatar' => array('Портреты',     'pic/avatar',    'Аватары персонажей по расам'),
	'ikonki' => array('Иконки',       'pic',           'Общие значки движка'),
	'dizain' => array('Оформление',   'theme',         'Рамки, кнопки, текстуры тем'),
	'podark' => array('Подарки',      'gifts',         'Картинки подарков'),
	'foto'   => array('Фото',         'foto',          'Загруженные игроками фото'),
	'rozysk' => array('Розыск',       'roz',           'Картинки розыска'),
	'forum'  => array('Форум',        'forum/pic',     'Оформление форума'),
);

$TIPY   = array('png', 'jpg', 'jpeg', 'gif');
$MAXBAJT = 3 * 1024 * 1024;

/* ------------------------------------------------------------------
   Безопасные пути
   ------------------------------------------------------------------ */

/* Имя файла: только латиница, цифры и простые знаки. */
function pic_imya($imya)
{
	$imya = basename(str_replace('\\', '/', $imya));
	$imya = preg_replace('~[^A-Za-z0-9._-]~', '_', $imya);
	$imya = preg_replace('~_{2,}~', '_', $imya);
	$imya = ltrim($imya, '.');
	return $imya;
}

/* Проверяем, что собранный путь действительно лежит внутри корня. */
function pic_vnutri($koren, $put)
{
	$rk = realpath($koren);
	$rp = realpath($put);
	if ($rk === false || $rp === false) { return false; }
	$rk = rtrim(str_replace('\\', '/', $rk), '/') . '/';
	$rp = str_replace('\\', '/', $rp);
	return (strpos($rp . '/', $rk) === 0);
}

/* Расширение в нижнем регистре. */
function pic_tip($imya)
{
	$t = strtolower(substr(strrchr($imya, '.'), 1));
	return ($t == 'jpeg') ? 'jpg' : $t;
}

function pic_razmer($b)
{
	if ($b >= 1048576) { return round($b / 1048576, 1) . ' МБ'; }
	if ($b >= 1024)    { return round($b / 1024) . ' КБ'; }
	return $b . ' Б';
}

/* ------------------------------------------------------------------
   Какой раздел и какая папка открыты
   ------------------------------------------------------------------ */
$razdel = isset($_REQUEST['r']) ? $_REQUEST['r'] : '';
if (!isset($KORNI[$razdel])) { $razdel = ''; }

$koren = $razdel !== '' ? $path . $KORNI[$razdel][1] : '';

/* подпапка внутри раздела */
$vetka = isset($_REQUEST['d']) ? str_replace('\\', '/', $_REQUEST['d']) : '';
$vetka = trim($vetka, '/');
if ($vetka !== '' && (strpos($vetka, '..') !== false || strpos($vetka, ':') !== false)) { $vetka = ''; }
$papka = $koren . ($vetka !== '' ? '/' . $vetka : '');
if ($razdel !== '' && (!is_dir($papka) || !pic_vnutri($koren, $papka))) {
	$vetka = '';
	$papka = $koren;
}

$vest = '';

/* ------------------------------------------------------------------
   Замена и загрузка
   ------------------------------------------------------------------ */
if ($razdel !== '' && isset($_POST['zagruz']) && is_dir($papka)) {

	if (!isset($_FILES['kartinka']) || $_FILES['kartinka']['error'] != 0) {
		$vest = 'Файл не получен (код ' . (isset($_FILES['kartinka']) ? intval($_FILES['kartinka']['error']) : -1) . ').';
	} elseif ($_FILES['kartinka']['size'] > $MAXBAJT) {
		$vest = 'Слишком большой файл: максимум ' . pic_razmer($MAXBAJT) . '.';
	} elseif (!is_uploaded_file($_FILES['kartinka']['tmp_name'])) {
		$vest = 'Загрузка отклонена.';
	} else {

		$svedenia = @getimagesize($_FILES['kartinka']['tmp_name']);
		$vid = is_array($svedenia) ? $svedenia[2] : 0;
		$karta = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif');

		if (!isset($karta[$vid])) {
			$vest = 'Это не картинка png, jpg или gif.';
		} else {
			$prishlo = $karta[$vid];

			/* имя: либо заменяем существующий файл, либо берём имя загрузки */
			$zamena = isset($_POST['zamenit']) ? pic_imya($_POST['zamenit']) : '';
			if ($zamena !== '' && is_file($papka . '/' . $zamena)) {
				$imya = $zamena;
			} else {
				$imya = pic_imya($_FILES['kartinka']['name']);
				if (!empty($_POST['imya'])) { $imya = pic_imya($_POST['imya']); }
			}

			if ($imya === '' || strpos(strtolower($imya), '.php') !== false) {
				$vest = 'Недопустимое имя файла.';
			} elseif (!in_array(pic_tip($imya), $TIPY)) {
				$vest = 'Имя должно оканчиваться на .png, .jpg или .gif';
			} else {

				$kuda = $papka . '/' . $imya;
				$nado = pic_tip($imya);

				if (!pic_vnutri($koren, dirname($kuda))) {
					$vest = 'Путь отклонён.';
				} elseif ($nado == $prishlo) {
					/* формат совпал - кладём как есть */
					if (@move_uploaded_file($_FILES['kartinka']['tmp_name'], $kuda)) {
						@chmod($kuda, 0644);
						$vest = 'Готово: ' . htmlspecialchars($imya);
					} else {
						$vest = 'Не удалось записать файл. Проверьте права на папку ' . htmlspecialchars($vetka !== '' ? $KORNI[$razdel][1] . '/' . $vetka : $KORNI[$razdel][1]) . '.';
					}
				} elseif (function_exists('imagecreatefromstring')) {
					/* формат другой - пересохраняем в тот, что нужен,
					   иначе ссылки по старому имени отдавали бы не тот тип */
					$ish = @imagecreatefromstring(file_get_contents($_FILES['kartinka']['tmp_name']));
					if (!$ish) {
						$vest = 'Картинку не удалось прочитать.';
					} else {
						if ($nado == 'png' || $nado == 'gif') {
							@imagealphablending($ish, false);
							@imagesavealpha($ish, true);
						}
						$ok = false;
						if ($nado == 'jpg') { $ok = @imagejpeg($ish, $kuda, 86); }
						if ($nado == 'png') { $ok = @imagepng($ish, $kuda); }
						if ($nado == 'gif') { $ok = @imagegif($ish, $kuda); }
						@imagedestroy($ish);
						if ($ok) {
							@chmod($kuda, 0644);
							$vest = 'Готово: ' . htmlspecialchars($imya) . ' (перекодировано в ' . $nado . ')';
						} else {
							$vest = 'Не удалось сохранить файл. Проверьте права на папку.';
						}
					}
				} else {
					$vest = 'Загружен ' . $prishlo . ', а нужен ' . $nado . '. Переименуйте файл или загрузите в нужном формате.';
				}
			}
		}
	}
}

/* ------------------------------------------------------------------
   Удаление
   ------------------------------------------------------------------ */
if ($razdel !== '' && isset($_POST['udalit']) && is_dir($papka)) {
	if ($udata['dostup'] < 5) {
		$vest = 'Удалять картинки может только главный администратор.';
	} else {
		$imya = pic_imya($_POST['udalit']);
		$fajl = $papka . '/' . $imya;
		if ($imya !== '' && is_file($fajl) && pic_vnutri($koren, $fajl) && in_array(pic_tip($imya), $TIPY)) {
			if (@unlink($fajl)) { $vest = 'Удалено: ' . htmlspecialchars($imya); }
			else { $vest = 'Не удалось удалить файл.'; }
		} else {
			$vest = 'Файл не найден.';
		}
	}
}

/* ------------------------------------------------------------------
   Оформление
   ------------------------------------------------------------------ */
echo '<style>';
echo '.ap{color:#d7d0c2;font:13px Tahoma,Arial,sans-serif}';
echo '.ap a{text-decoration:none}';
echo '.ap__vest{margin:8px 0;padding:8px 10px;background:rgba(0,0,0,.4);border-left:3px solid #c0301a;border-radius:4px;font-size:12px}';
echo '.ap__razd{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0}';
echo '.ap__razd a{display:block;flex:1 1 44%;min-width:120px;padding:8px 9px;background:#2d2922 url(theme/g/panel.png) repeat;border:1px solid #14120f;border-radius:5px;box-shadow:inset 0 0 0 1px rgba(122,98,67,.45)}';
echo '.ap__razd a b{display:block;font-size:13px;color:#f0dcae}';
echo '.ap__razd a i{display:block;font-style:normal;font-size:11px;color:#968f80}';
echo '.ap__razd a u{display:block;margin-top:3px;font-size:10px;color:#7a6243;text-decoration:none}';
echo '.ap__put{margin:8px 0;padding:6px 9px;background:rgba(0,0,0,.35);border:1px solid #14120f;border-radius:4px;font-size:11.5px;color:#968f80}';
echo '.ap__put b{color:#d2b47c}';
echo '.ap__papki{display:flex;flex-wrap:wrap;gap:5px;margin:8px 0}';
echo '.ap__papki a{padding:5px 9px;font-size:12px;color:#d2b47c;background:rgba(0,0,0,.3);border:1px solid #3a352c;border-radius:3px}';
echo '.ap__setka{display:flex;flex-wrap:wrap;gap:7px;margin:9px 0}';
echo '.ap__f{width:94px;padding:5px;text-align:center;background:rgba(0,0,0,.3);border:1px solid #14120f;border-radius:5px}';
echo '.ap__f .ok{display:flex;align-items:center;justify-content:center;height:72px;margin-bottom:4px;background:#191713 url(theme/g/panel.png) repeat;border-radius:3px;overflow:hidden}';
echo '.ap__f img{max-width:100%;max-height:72px;display:block}';
echo '.ap__f span{display:block;font-size:9.5px;line-height:1.3;color:#b9b1a0;word-break:break-all}';
echo '.ap__f u{display:block;font-size:9px;color:#7a6243;text-decoration:none}';
echo '.ap__f.vybr{border-color:#c0301a;box-shadow:0 0 8px rgba(255,73,29,.35)}';
echo '.ap__form{margin:10px 0;padding:10px;background:#2d2922 url(theme/g/panel.png) repeat;border:1px solid #14120f;border-radius:5px}';
echo '.ap__form b{color:#f0dcae}';
echo '.ap__str{margin:6px 0;font-size:12px;color:#968f80}';
echo '.ap__nav{display:flex;gap:6px;flex-wrap:wrap;margin:8px 0}';
echo '.ap__nav a,.ap__nav b{padding:4px 9px;font-size:12px;border:1px solid #3a352c;border-radius:3px;background:rgba(0,0,0,.3);color:#d2b47c}';
echo '.ap__nav b{background:#c0301a;color:#fff;border-color:#14120f}';
echo '</style>';

echo '<div class="ap">';
echo '<div class="zagolovok">Картинки сайта</div>';
if ($vest !== '') { echo '<div class="ap__vest">' . $vest . '</div>'; }

if ($razdel === '') {

	echo '<div class="ap__str">Выберите раздел. Внутри можно заменить любую картинку, '
	   . 'добавить новую или пройти по вложенным папкам.</div>';
	echo '<div class="ap__razd">';
	foreach ($KORNI as $k => $v) {
		$p = $path . $v[1];
		$n = 0;
		if (is_dir($p)) {
			$dh = @opendir($p);
			while ($dh && ($f = readdir($dh)) !== false) {
				if ($f[0] == '.') { continue; }
				if (is_file($p . '/' . $f) && in_array(pic_tip($f), $TIPY)) { $n++; }
			}
			if ($dh) { closedir($dh); }
		}
		echo '<a href="adm_pic.php?r=' . urlencode($k) . '">';
		echo '<b>' . htmlspecialchars($v[0]) . '</b>';
		echo '<i>' . htmlspecialchars($v[2]) . '</i>';
		echo '<u>' . (is_dir($p) ? $v[1] . ' — ' . $n . ' шт.' : 'папки ' . $v[1] . ' нет на сервере') . '</u>';
		echo '</a>';
	}
	echo '</div>';
	echo '<div class="silka"><a href="adm_panel.php?">В админ-панель</a></div>';

} else {

	$podpis = $KORNI[$razdel][1] . ($vetka !== '' ? '/' . $vetka : '');
	echo '<div class="ap__put">Папка: <b>' . htmlspecialchars($podpis) . '</b></div>';

	if (!is_dir($papka)) {
		echo '<div class="ap__vest">Папки нет на сервере. Создайте её и дайте права на запись.</div>';
	} else {

		/* вложенные папки */
		$papki = array();
		$fajly = array();
		$dh = @opendir($papka);
		while ($dh && ($f = readdir($dh)) !== false) {
			if ($f[0] == '.') { continue; }
			$polnyi = $papka . '/' . $f;
			if (is_dir($polnyi)) { $papki[] = $f; }
			elseif (is_file($polnyi) && in_array(pic_tip($f), $TIPY)) { $fajly[] = $f; }
		}
		if ($dh) { closedir($dh); }
		sort($papki);
		sort($fajly);

		echo '<div class="ap__papki">';
		echo '<a href="adm_pic.php?">&#8592; Все разделы</a>';
		if ($vetka !== '') {
			$verh = trim(dirname('/' . $vetka), '/');
			if ($verh == '.') { $verh = ''; }
			echo '<a href="adm_pic.php?r=' . urlencode($razdel) . '&amp;d=' . urlencode($verh) . '">&#8593; Наверх</a>';
		}
		foreach ($papki as $pp) {
			echo '<a href="adm_pic.php?r=' . urlencode($razdel) . '&amp;d='
			   . urlencode(($vetka !== '' ? $vetka . '/' : '') . $pp) . '">&#128193; ' . htmlspecialchars($pp) . '</a>';
		}
		echo '</div>';

		/* постранично, иначе папка на тысячу иконок положит страницу */
		$na_str = 48;
		$vsego  = count($fajly);
		$stranic = max(1, ceil($vsego / $na_str));
		$str = isset($_GET['s']) ? abs(intval($_GET['s'])) : 1;
		if ($str < 1) { $str = 1; }
		if ($str > $stranic) { $str = $stranic; }
		$kusok = array_slice($fajly, ($str - 1) * $na_str, $na_str);

		echo '<div class="ap__str">Картинок в папке: <b>' . $vsego . '</b>'
		   . ($stranic > 1 ? ', страница ' . $str . ' из ' . $stranic : '') . '</div>';

		$vybran = isset($_GET['f']) ? pic_imya($_GET['f']) : '';

		echo '<div class="ap__setka">';
		foreach ($kusok as $f) {
			$polnyi = $papka . '/' . $f;
			$ssylka = $podpis . '/' . $f;
			echo '<a class="ap__f' . ($vybran == $f ? ' vybr' : '') . '" href="adm_pic.php?r='
			   . urlencode($razdel) . '&amp;d=' . urlencode($vetka) . '&amp;s=' . $str
			   . '&amp;f=' . urlencode($f) . '#rabota">';
			echo '<span class="ok"><img src="' . htmlspecialchars($ssylka) . '?v=' . @filemtime($polnyi) . '" alt=""/></span>';
			echo '<span>' . htmlspecialchars($f) . '</span>';
			echo '<u>' . pic_razmer(@filesize($polnyi)) . '</u>';
			echo '</a>';
		}
		echo '</div>';

		if ($stranic > 1) {
			echo '<div class="ap__nav">';
			for ($i = 1; $i <= $stranic; $i++) {
				if ($i == $str) { echo '<b>' . $i . '</b>'; }
				else {
					echo '<a href="adm_pic.php?r=' . urlencode($razdel) . '&amp;d=' . urlencode($vetka)
					   . '&amp;s=' . $i . '">' . $i . '</a>';
				}
			}
			echo '</div>';
		}

		echo '<a name="rabota"></a>';

		/* замена выбранной картинки */
		if ($vybran !== '' && is_file($papka . '/' . $vybran)) {
			$razm = @getimagesize($papka . '/' . $vybran);
			echo '<div class="ap__form">';
			echo '<b>Заменить: ' . htmlspecialchars($vybran) . '</b>';
			echo '<div class="ap__str">Размер: ' . (is_array($razm) ? $razm[0] . '&times;' . $razm[1] : '?')
			   . ', ' . pic_razmer(@filesize($papka . '/' . $vybran))
			   . '. Имя и ссылка останутся прежними — всё, где картинка уже стоит, подхватит новую.</div>';
			echo '<form action="adm_pic.php" method="POST" enctype="multipart/form-data">';
			echo '<input type="hidden" name="r" value="' . htmlspecialchars($razdel) . '"/>';
			echo '<input type="hidden" name="d" value="' . htmlspecialchars($vetka) . '"/>';
			echo '<input type="hidden" name="zamenit" value="' . htmlspecialchars($vybran) . '"/>';
			echo '<input type="file" name="kartinka" accept="image/*"/>';
			echo '<input class="amber" type="submit" name="zagruz" value="Заменить"/>';
			echo '</form>';
			if ($udata['dostup'] >= 5) {
				echo '<form action="adm_pic.php" method="POST" onsubmit="return confirm(\'Удалить '
				   . htmlspecialchars($vybran) . ' навсегда?\')">';
				echo '<input type="hidden" name="r" value="' . htmlspecialchars($razdel) . '"/>';
				echo '<input type="hidden" name="d" value="' . htmlspecialchars($vetka) . '"/>';
				echo '<input type="hidden" name="udalit" value="' . htmlspecialchars($vybran) . '"/>';
				echo '<input type="submit" value="Удалить картинку"/>';
				echo '</form>';
			}
			echo '</div>';
		}

		/* добавление новой */
		echo '<div class="ap__form">';
		echo '<b>Добавить картинку в эту папку</b>';
		echo '<div class="ap__str">Если оставить имя пустым — возьмётся имя загружаемого файла. '
		   . 'Допустимы png, jpg и gif до ' . pic_razmer($MAXBAJT) . '.</div>';
		echo '<form action="adm_pic.php" method="POST" enctype="multipart/form-data">';
		echo '<input type="hidden" name="r" value="' . htmlspecialchars($razdel) . '"/>';
		echo '<input type="hidden" name="d" value="' . htmlspecialchars($vetka) . '"/>';
		echo '<input class="text" type="text" name="imya" value="" placeholder="имя_файла.png"/>';
		echo '<input type="file" name="kartinka" accept="image/*"/>';
		echo '<input type="submit" name="zagruz" value="Загрузить"/>';
		echo '</form>';
		echo '</div>';
	}

	echo '<div class="silka"><a href="adm_pic.php?">Все разделы</a> <a href="adm_panel.php?">В админ-панель</a></div>';
}

echo '</div>';

include($path.'inc/down.php');
