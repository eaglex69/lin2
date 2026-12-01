<?php
define('PROTECTOR', 1);

$headmod = 'adm_wboss';
$textl = 'Мировой босс';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');
include($path.'inc/head.php');
include($path.'inc/zag.php');
include_once($path.'inc/wboss.php');

if ($udata['dostup'] < 4) {
	echo 'Доступ закрыт!';
	include($path.'inc/down.php');
	exit;
}

$b = wboss_tek();
if (!is_array($b)) {
	echo 'Не удалось создать запись босса.';
	include($path.'inc/down.php');
	exit;
}

$vest = '';

/* ------------------------------------------------------------------
   Сохранение настроек
   ------------------------------------------------------------------ */
if (isset($_POST['sohr'])) {

	$name = mysql_real_escape_string(htmlspecialchars(stripslashes(trim($_POST['name']))));
	if ($name === '') { $name = 'Мировой босс'; }

	$lvl   = abs(intval($_POST['lvl']));
	$hpall = abs(intval($_POST['hpall']));
	$patt  = abs(intval($_POST['patt']));
	$pdef  = abs(intval($_POST['pdef']));
	$udar  = abs(intval($_POST['udar']));
	$exp   = abs(intval($_POST['exp']));
	$money = abs(intval($_POST['money']));
	$chas  = abs(intval($_POST['chas']));

	if ($hpall < 1)  { $hpall = 1; }
	if ($chas  < 1)  { $chas  = 1; }
	if ($udar  > 95) { $udar  = 95; }   /* иначе с одного удара насмерть */
	if ($lvl   < 1)  { $lvl   = 1; }

	/* путь к картинке: только внутри сайта, без выхода наверх */
	$pic = trim(stripslashes($_POST['pic']));
	$pic = str_replace('\\', '/', $pic);
	if ($pic !== '' && (strpos($pic, '..') !== false || strpos($pic, ':') !== false || $pic[0] == '/')) {
		$pic = '';
		$vest .= 'Путь к картинке отклонён: только относительный путь внутри сайта.<br/>';
	}
	if ($pic !== '' && !preg_match('~\.(png|jpe?g|gif)$~i', $pic)) {
		$pic = '';
		$vest .= 'Картинка должна быть png, jpg или gif.<br/>';
	}
	$pic = mysql_real_escape_string($pic);

	mysql_query("UPDATE `wboss` SET
		`name` = '$name', `lvl` = '$lvl', `hpall` = '$hpall', `patt` = '$patt',
		`pdef` = '$pdef', `udar` = '$udar', `exp` = '$exp', `money` = '$money',
		`chas` = '$chas', `pic` = '$pic'
		WHERE `id` = '$b[id]' LIMIT 1");

	/* если босс сейчас жив и максимум подняли - подтянем текущее здоровье */
	mysql_query("UPDATE `wboss` SET `hp` = `hpall` WHERE `id` = '$b[id]' and `hp` > `hpall` LIMIT 1");

	$vest .= 'Настройки сохранены.';
	$b = wboss_tek();
}

/* ------------------------------------------------------------------
   Кнопки управления
   ------------------------------------------------------------------ */
if (isset($_GET['act'])) {
	if ($_GET['act'] == 'prizvat') {
		$vest = wboss_prizvat($b) ? 'Босс призван. Здоровье полное, список урона очищен.'
		                          : 'Босс уже на арене.';
	} elseif ($_GET['act'] == 'ubrat') {
		wboss_ubrat($b);
		$vest = 'Босс убран. Следующее появление через ' . intval($b['chas']) . ' ч.';
	} elseif ($_GET['act'] == 'sejchas') {
		mysql_query("UPDATE `wboss` SET `sled` = '" . time() . "' WHERE `id` = '$b[id]' LIMIT 1");
		$b = wboss_tek();
		$vest = 'Таймер сброшен: босс появится при ближайшем заходе игрока.';
	}
}

echo '<style>';
echo '.ab{color:#d7d0c2;font:13px Tahoma,Arial,sans-serif}';
echo '.ab table{width:100%;border-collapse:collapse}';
echo '.ab td{padding:4px 2px;vertical-align:middle}';
echo '.ab td.p{width:48%;color:#968f80;font-size:12px}';
echo '.ab input[type=text]{width:100%}';
echo '.ab .vest{margin:8px 0;padding:8px 10px;background:rgba(0,0,0,.4);border-left:3px solid #c0301a;border-radius:4px;font-size:12px}';
echo '.ab .sost{margin:8px 0;padding:8px 10px;background:rgba(0,0,0,.3);border:1px solid #14120f;border-radius:4px;font-size:12px;line-height:1.7}';
echo '.ab .sost b{color:#f0dcae}';
echo '</style>';

echo '<div class="ab">';
echo '<div class="zagolovok">Мировой босс</div>';

if ($vest !== '') { echo '<div class="vest">' . $vest . '</div>'; }

$zhiv = ($b['status'] == 'on' && $b['hp'] > 0);
echo '<div class="sost">';
echo 'Состояние: <b>' . ($zhiv ? 'на арене' : 'повержен') . '</b><br/>';
if ($zhiv) {
	echo 'Здоровье: <b>' . number_format($b['hp'], 0, ',', ' ') . '</b> из '
	   . number_format($b['hpall'], 0, ',', ' ') . '<br/>';
	echo 'Появился: <b>' . date('d.m.Y H:i', $b['nachal']) . '</b><br/>';
} else {
	echo 'Следующее появление: <b>' . ($b['sled'] ? date('d.m.Y H:i', $b['sled']) : 'не назначено')
	   . '</b> (через ' . wboss_zhdat($b) . ')<br/>';
	if (!empty($b['ubil'])) { echo 'Последним добил: <b>' . htmlspecialchars($b['ubil']) . '</b><br/>'; }
}
$v = mysql_fetch_array(mysql_query("SELECT COUNT(*) AS `n` FROM `wboss_bit` WHERE `zabeg` = '" . intval($b['nachal']) . "'"));
echo 'Участников в текущем забеге: <b>' . intval($v['n']) . '</b>';
echo '</div>';

echo '<div class="silka">';
if ($zhiv) {
	echo '<a href="adm_wboss.php?act=ubrat">Убрать босса (без награды)</a>';
} else {
	echo '<a class="e-btn amber" href="adm_wboss.php?act=prizvat">Призвать босса сейчас</a>';
	echo '<a href="adm_wboss.php?act=sejchas">Сбросить таймер</a>';
}
echo '</div>';

echo '<form action="adm_wboss.php" method="POST">';
echo '<table>';
echo '<tr><td class="p">Имя</td><td><input type="text" name="name" value="' . htmlspecialchars($b['name']) . '"/></td></tr>';
echo '<tr><td class="p">Уровень</td><td><input type="text" name="lvl" value="' . intval($b['lvl']) . '"/></td></tr>';
echo '<tr><td class="p">Запас здоровья</td><td><input type="text" name="hpall" value="' . intval($b['hpall']) . '"/></td></tr>';
echo '<tr><td class="p">Сила (физ. атака)</td><td><input type="text" name="patt" value="' . intval($b['patt']) . '"/></td></tr>';
echo '<tr><td class="p">Защита (срезает урон)</td><td><input type="text" name="pdef" value="' . intval($b['pdef']) . '"/></td></tr>';
echo '<tr><td class="p">Бьёт на % здоровья игрока</td><td><input type="text" name="udar" value="' . intval($b['udar']) . '"/></td></tr>';
echo '<tr><td class="p">Опыт за убийство (на всех)</td><td><input type="text" name="exp" value="' . intval($b['exp']) . '"/></td></tr>';
echo '<tr><td class="p">Адены за убийство (на всех)</td><td><input type="text" name="money" value="' . intval($b['money']) . '"/></td></tr>';
echo '<tr><td class="p">Появляется раз в N часов</td><td><input type="text" name="chas" value="' . intval($b['chas']) . '"/></td></tr>';
echo '<tr><td class="p">Картинка (путь от корня сайта)</td><td><input type="text" name="pic" value="' . htmlspecialchars($b['pic']) . '"/></td></tr>';
echo '</table>';
echo '<input class="amber" type="submit" name="sohr" value="Сохранить"/>';
echo '</form>';

echo '<div class="sost" style="font-size:11.5px;color:#968f80">';
echo 'Награда делится между всеми, кто бил босса, по доле нанесённого урона. '
   . 'Первому место даёт надбавку в полтора раза, второму и третьему — в 1,2. '
   . 'Каждому приходит письмо с итогом.<br/>'
   . 'Отсчёт до следующего появления начинается в момент смерти босса.<br/>'
   . 'Боевая энергия игрока: ' . WBOSS_SILA . ' ударов, одна единица возвращается за '
   . (WBOSS_REGEN / 60) . ' минут.';
echo '</div>';

echo '<div class="silka"><a href="adm_panel.php?">В админ-панель</a> <a href="wboss.php?">Страница босса</a></div>';
echo '</div>';

include($path.'inc/down.php');
