<?php
define('PROTECTOR', 1);

$textl='Задания';
///////////////////////
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');
include($path.'inc/head.php');
include($path.'inc/zag.php');
///////////////

/* Одна страница на все задания: сверху ежедневные, под ними
   еженедельные, в самом низу большие разовые цели. Раньше задания
   жили в пяти местах сразу - три ссылки "Эвенты" на главной и две
   одинаковые плитки в городе. */

include_once($path.'inc/zadaniya.php');
zad_tablicy();
zad_vhod($log);   /* задание "зайти в игру" */

$vest = '';
if (isset($_GET['vzyat'])) {
	$vest = zad_vydat($log, $_GET['vzyat'], $udata);
	if ($vest === '') { $vest = 'Награду забрать не получилось: задание ещё не выполнено или уже закрыто.'; }
}

echo '<div class="zad__shapka">Задания</div>';
echo '<div class="inoy"><a href="season.php">Зимний сезонный пропуск</a></div>';
if ($vest !== '') {
	echo '<div class="zad__vest">' . htmlspecialchars($vest) . '</div>';
}

/* ------------------------------------------------------------------
   Список заданий одного вида
   ------------------------------------------------------------------ */
function zad_pokazat($vid, $zagolovok, $podpis, $log, $udata)
{
	echo '<div class="razdel">' . htmlspecialchars($zagolovok) . '</div>';
	echo '<div class="zad__pod">' . htmlspecialchars($podpis) . '</div>';

	$spisok = zad_vse($vid);
	if (!$spisok) {
		echo '<div class="zad">Заданий пока нет.</div>';
		return;
	}

	foreach ($spisok as $z) {
		$nado  = zad_cel($z, $udata);
		$est   = zad_schet($log, $z['tip'], $vid);
		$vzyal = zad_vzyato_li($log, $z['id'], $vid);
		$malo  = (intval($udata['lvl']) < intval($z['min_lvl']));
		$gotov = (!$malo && $est >= $nado);

		echo '<div class="zad' . ($vzyal ? ' zad--vse' : ($gotov ? ' zad--gotov' : '')) . '">';
		echo '<div class="zad__imya">' . htmlspecialchars($z['name']) . '</div>';
		if ($z['opis'] !== '') {
			echo '<div class="zad__text">' . htmlspecialchars($z['opis']) . '</div>';
		}

		if ($malo) {
			echo '<div class="zad__text">Откроется с ' . intval($z['min_lvl']) . ' уровня.</div>';
		} else {
			zad_polosa($est, $nado);
		}

		echo '<div class="zad__nagrada">Награда: ' . htmlspecialchars(zad_nagrada_text($z, $udata)) . '</div>';

		if ($vzyal) {
			echo '<div class="zad__itog">Награда получена</div>';
		} elseif ($gotov) {
			echo '<div class="zad__knopka"><a href="job.php?vzyat=' . intval($z['id']) . '">Забрать награду</a></div>';
		}
		echo '</div>';
	}
}

zad_pokazat('den', 'Ежедневные задания', 'Обновляются каждый день в полночь.', $log, $udata);
zad_pokazat('ned', 'Еженедельные задания', 'Обновляются в ночь с воскресенья на понедельник.', $log, $udata);

/* ------------------------------------------------------------------
   Большие разовые цели - они были в игре раньше и у многих уже
   набраны наполовину, поэтому остаются здесь же, внизу страницы.
   ------------------------------------------------------------------ */
echo '<div class="razdel">Большие цели</div>';
echo '<div class="zad__pod">Считаются за всё время, награду дают один раз.</div>';

function zad_bolshaya($tablica, $imya, $nado, $min_lvl, $exp, $col, $kluch, $log, &$udata)
{
	if (intval($udata['lvl']) < $min_lvl) {
		echo '<div class="zad"><div class="zad__imya">' . htmlspecialchars($imya) . '</div>';
		echo '<div class="zad__text">Откроется с ' . intval($min_lvl) . ' уровня.</div></div>';
		return;
	}

	$tablica = preg_replace('/[^a-z_]/', '', $tablica);
	$log_e   = mysql_real_escape_string($log);

	/* забрать награду */
	if (isset($_GET[$kluch])) {
		$jm = mysql_fetch_array(mysql_query("SELECT * FROM `$tablica` WHERE `usr` = '$log_e' LIMIT 1"));
		if (is_array($jm) && $jm['kill'] !== 'off' && (float)$jm['kill'] >= $nado) {
			$date = date("d.m.Y");
			mysql_query("UPDATE `$tablica` SET `kill` = 'off', `data` = '$date' WHERE `usr` = '$log_e' LIMIT 1");
			if (mysql_affected_rows() > 0) {
				$udata['exp']   = (float)$udata['exp']   + $exp;
				$udata['almaz'] = (float)$udata['almaz'] + $col;
				mysql_query("UPDATE `users` SET `exp` = '" . $udata['exp'] . "',
					`almaz` = '" . $udata['almaz'] . "' WHERE `usr` = '$log_e' LIMIT 1");
				echo '<div class="zad__vest">Награда за «' . htmlspecialchars($imya) . '» получена.</div>';
			}
		}
	}

	$jm   = mysql_fetch_array(mysql_query("SELECT * FROM `$tablica` WHERE `usr` = '$log_e' LIMIT 1"));
	$est  = (is_array($jm) && $jm['kill'] !== 'off') ? (float)$jm['kill'] : 0;
	$vzyl = (is_array($jm) && $jm['kill'] === 'off');

	echo '<div class="zad' . ($vzyl ? ' zad--vse' : ($est >= $nado ? ' zad--gotov' : '')) . '">';
	echo '<div class="zad__imya">' . htmlspecialchars($imya) . '</div>';
	if ($vzyl) {
		echo '<div class="zad__itog">Награда получена</div>';
	} else {
		zad_polosa($est, $nado);
		echo '<div class="zad__nagrada">Награда: ' . number_format($exp, 0, ',', ' ')
		   . ' опыта · ' . intval($col) . ' Coin of Luck</div>';
		if ($est >= $nado) {
			echo '<div class="zad__knopka"><a href="job.php?' . $kluch . '">Забрать награду</a></div>';
		}
	}
	echo '</div>';
}

zad_bolshaya('job_mob',  'Убить 20 000 монстров',       20000, 77, 5000000000, 1200, 'jbm',  $log, $udata);
zad_bolshaya('job_fish', 'Поймать 10 000 рыб',          10000, 50, 1000000000,  450, 'jbf',  $log, $udata);
zad_bolshaya('job_pvp',  'Сто побед в нападении (PvP)',   100, 50,  300000000,   15, 'jpvp', $log, $udata);

/* ------------------------------------------------------------------
   Соревнования. Движок сам раз в сутки и раз в неделю подводит итоги
   и рассылает победителям Coin of Luck - это те самые "эвенты", под
   которые раньше было три отдельные страницы. Таблицы остались, а
   смотреть их теперь можно здесь же.
   ------------------------------------------------------------------ */
echo '<div class="razdel">Соревнования</div>';
echo '<div class="zad__pod">Первые три места получают Coin of Luck письмом. Дневные подводятся ночью, недельные - в ночь на понедельник.</div>';

function zad_sorevnovanie($tablica, $imya, $log)
{
	$tablica = preg_replace('/[^a-z_]/', '', $tablica);
	echo '<div class="zad"><div class="zad__imya">' . htmlspecialchars($imya) . '</div>';

	$r = mysql_query("SELECT `usr`,`skoko` FROM `$tablica` ORDER BY `skoko` DESC LIMIT 3");
	if (!$r or mysql_num_rows($r) == 0) {
		echo '<div class="zad__text">Пока никто не участвует.</div></div>';
		return;
	}
	$mesto = 0;
	while ($v = mysql_fetch_array($r)) {
		$mesto++;
		$ja = ($v['usr'] == $log) ? ' zad__mesto--ja' : '';
		echo '<div class="zad__mesto' . $ja . '"><b>' . $mesto . '.</b> '
		   . htmlspecialchars($v['usr']) . ' <span>' . hud_chislo($v['skoko']) . '</span></div>';
	}
	echo '</div>';
}

zad_sorevnovanie('eve_mob',    'За день: убийца монстров', $log);
zad_sorevnovanie('fish_log',   'За день: рыбак',           $log);
zad_sorevnovanie('eve_mob_w',  'За неделю: убийца монстров', $log);
zad_sorevnovanie('eve_pk_w',   'За неделю: убийца PK',       $log);
zad_sorevnovanie('fish_log_w', 'За неделю: рыбак',           $log);

echo '<div class="zad__nazad"><a href="gorod.php?">В город</a></div>';

include($path.'inc/down.php');
?>
