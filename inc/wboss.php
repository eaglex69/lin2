<?php
defined('PROTECTOR') or die('Error: restricted access');
include_once(__DIR__.'/clan_combat.php');

/* ==================================================================
   Мировой босс.

   Один общий монстр на весь сервер: бьют его все сразу, здоровье
   общее. Появляется сам раз в N часов, отсчёт до следующего
   появления начинается с момента смерти. Администратор правит силу,
   здоровье и награду через adm_wboss.php и может призвать его
   досрочно.
   ================================================================== */

define('WBOSS_SILA',   30);   /* запас боевой энергии */
define('WBOSS_REGEN', 300);   /* секунд на восстановление одной единицы */

/* ------------------------------------------------------------------
   Таблицы заводим на ходу: база у всех уже стоит, отдельную установку
   гонять не надо. CREATE TABLE IF NOT EXISTS дешёвый, но дёргать его
   на каждый запрос незачем - держим метку в файле, как и уборку.
   ------------------------------------------------------------------ */
function wboss_shema()
{
	global $path;

	$metka = $path . 'inc/.wboss';
	if (is_file($metka) && (time() - (int)@filemtime($metka)) < 600) { return; }
	@touch($metka);

	mysql_query("CREATE TABLE IF NOT EXISTS `wboss` (
		`id` int(11) NOT NULL AUTO_INCREMENT,
		`name` varchar(64) NOT NULL DEFAULT 'Мировой босс',
		`lvl` int(11) NOT NULL DEFAULT '80',
		`hp` bigint(20) NOT NULL DEFAULT '0',
		`hpall` bigint(20) NOT NULL DEFAULT '30000000',
		`patt` int(11) NOT NULL DEFAULT '12000',
		`pdef` int(11) NOT NULL DEFAULT '8000',
		`udar` int(11) NOT NULL DEFAULT '20',
		`exp` bigint(20) NOT NULL DEFAULT '5000000',
		`money` bigint(20) NOT NULL DEFAULT '2000000',
		`chas` int(11) NOT NULL DEFAULT '4',
		`status` varchar(8) NOT NULL DEFAULT 'off',
		`sled` int(11) NOT NULL DEFAULT '0',
		`nachal` int(11) NOT NULL DEFAULT '0',
		`pic` varchar(96) NOT NULL DEFAULT 'pic/wboss.jpg',
		`ubil` varchar(32) NOT NULL DEFAULT '',
		PRIMARY KEY (`id`)
	) ENGINE=MyISAM DEFAULT CHARSET=utf8");

	mysql_query("CREATE TABLE IF NOT EXISTS `wboss_bit` (
		`id` int(11) NOT NULL AUTO_INCREMENT,
		`zabeg` int(11) NOT NULL DEFAULT '0',
		`usr` varchar(32) NOT NULL DEFAULT '',
		`uron` bigint(20) NOT NULL DEFAULT '0',
		`sila` int(11) NOT NULL DEFAULT '30',
		`last` int(11) NOT NULL DEFAULT '0',
		PRIMARY KEY (`id`),
		KEY `zabeg_usr` (`zabeg`,`usr`),
		KEY `zabeg_uron` (`zabeg`,`uron`)
	) ENGINE=MyISAM DEFAULT CHARSET=utf8");

	$est = mysql_fetch_array(mysql_query("SELECT COUNT(*) AS `n` FROM `wboss`"));
	if (empty($est['n'])) {
		mysql_query("INSERT INTO `wboss` SET `name` = 'Валакас, Повелитель Пепла',
			`sled` = '" . (time() + 600) . "'");
	}
}

/* Текущая строка босса. */
function wboss_tek()
{
	wboss_shema();
	$b = mysql_fetch_assoc(mysql_query("SELECT * FROM `wboss` ORDER BY `id` ASC LIMIT 1"));
	return is_array($b) ? $b : false;
}

/* ------------------------------------------------------------------
   Появление по расписанию. Отсчёт идёт от поля sled, которое ставится
   в момент смерти, поэтому "раз в 4 часа" считается именно от смерти,
   а не от начала прошлого боя.
   ------------------------------------------------------------------ */
function wboss_takt(&$b)
{
	if (!is_array($b) || $b['status'] == 'on') { return; }
	if (empty($b['sled']) || time() < $b['sled']) { return; }
	wboss_prizvat($b);
}

/* A server-created marker is kept in stored HTML, never accepted from player
   text (chat posts escape HTML). It also survives the normal chat view. */
function wboss_chat_announcement($name, $timestamp)
{
    $name = html_entity_decode(strip_tags((string)$name), ENT_QUOTES, 'UTF-8');
    $name = trim($name) !== '' ? $name : 'Мировой босс';
    $text = '<span class="chat-boss-event">Мировой босс '
        . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ' возродился! Отправляйтесь на битву.</span>';
    $text = mysql_real_escape_string($text);
    $nick = mysql_real_escape_string('Система');
    $time = mysql_real_escape_string(date('H:i', $timestamp));
    $ok = mysql_query("INSERT INTO `komentarai` (`nick`,`komentaras`,`kada`,`time`) VALUES ('$nick','$text','','$time')");
    if (!$ok) error_log('World boss: could not post respawn announcement: ' . (function_exists('mysql_error') ? mysql_error() : 'database error'));
    return (bool)$ok;
}

/* Призвать босса: полное здоровье, чистый список бьющих. */
function wboss_prizvat(&$b)
{
	$t = time();
	/* Поднимаем только если он и правда лежит - иначе два одновременных
	   запроса вылечат его посреди боя. */
	$ok = mysql_query("UPDATE `wboss` SET `hp` = `hpall`, `status` = 'on', `nachal` = '$t',
		`ubil` = '' WHERE `id` = '$b[id]' and `status` != 'on' LIMIT 1");
	if (!$ok || mysql_affected_rows() !== 1) { return false; }

	// Only the request that changed off -> on announces this respawn.
	wboss_chat_announcement(isset($b['name']) ? $b['name'] : '', $t);
	mysql_query("DELETE FROM `wboss_bit` WHERE `zabeg` != '$t'");
	$b = wboss_tek();
	return true;
}

/* Убрать босса руками, без награды. */
function wboss_ubrat(&$b)
{
	$t = time() + max(1, intval($b['chas'])) * 3600;
	mysql_query("UPDATE `wboss` SET `status` = 'off', `hp` = '0', `sled` = '$t'
		WHERE `id` = '$b[id]' LIMIT 1");
	$b = wboss_tek();
}

/* ------------------------------------------------------------------
   Боевая энергия. Храним остаток и момент последнего пересчёта;
   набежавшее добавляем при чтении, остаток времени не теряем.
   ------------------------------------------------------------------ */
function wboss_moi($b, $log)
{
	$log = mysql_real_escape_string($log);
	$z   = intval($b['nachal']);
	$r = mysql_fetch_assoc(mysql_query("SELECT * FROM `wboss_bit`
		WHERE `zabeg` = '$z' and `usr` = '$log' LIMIT 1"));
	if (!is_array($r)) {
		return array('id' => 0, 'uron' => 0, 'sila' => WBOSS_SILA, 'last' => time());
	}
	$pribylo = (int)floor((time() - intval($r['last'])) / WBOSS_REGEN);
	if ($pribylo > 0 && $r['sila'] < WBOSS_SILA) {
		$novaya = min(WBOSS_SILA, intval($r['sila']) + $pribylo);
		$novoe  = intval($r['last']) + $pribylo * WBOSS_REGEN;
		mysql_query("UPDATE `wboss_bit` SET `sila` = '$novaya', `last` = '$novoe'
			WHERE `id` = '$r[id]' LIMIT 1");
		$r['sila'] = $novaya;
		$r['last'] = $novoe;
	}
	return $r;
}

/* ------------------------------------------------------------------
   Удар по боссу. Возвращает список строк для показа игроку.
   ------------------------------------------------------------------ */
function wboss_udar($log, &$udata, &$b)
{
	$vesti = array();
	if (!is_array($b) || $b['status'] != 'on' || $b['hp'] <= 0) {
		return array('Босса сейчас нет.');
	}
	if ($udata['hp'] <= 0) {
		return array('Вы без сознания. Восстановите здоровье, чтобы продолжить.');
	}

	$moi = wboss_moi($b, $log);
	if ($moi['sila'] < 1) {
		return array('Боевая энергия кончилась. Одна единица восстанавливается за '
			. (WBOSS_REGEN / 60) . ' минут.');
	}

	$slog = mysql_real_escape_string($log);
	$z    = intval($b['nachal']);

	/* Урон игрока: физическая атака с разбросом, защита босса срезает часть. */
	$clanBonuses = clan_combat_bonuses($udata);
	$combatStats = clan_apply_stats($udata, $clanBonuses);
	$attack = isset($udata['klas']) && $udata['klas'] === 'wizard' ? $combatStats['matt'] : $combatStats['patt'];
	$uron = round($attack * rand(85, 115) / 100 - intval($b['pdef']) * 0.4);
	$krit = (rand(1, 100) <= 12);
	if ($krit) { $uron = round($uron * 2); }
	if ($uron < 1) { $uron = 1; }

	/* Списываем здоровье одним запросом с проверкой - иначе два
	   одновременных удара уведут здоровье в минус и награда уйдёт дважды. */
	mysql_query("UPDATE `wboss` SET `hp` = `hp` - '$uron'
		WHERE `id` = '$b[id]' and `status` = 'on' and `hp` > 0 LIMIT 1");
	if (!mysql_affected_rows()) {
		return array('Босса уже добили.');
	}

	/* Записываем вклад игрока. */
	if (empty($moi['id'])) {
		$t = time();
		mysql_query("INSERT INTO `wboss_bit` SET `zabeg` = '$z', `usr` = '$slog',
			`uron` = '$uron', `sila` = '" . (WBOSS_SILA - 1) . "', `last` = '$t'");
	} else {
		mysql_query("UPDATE `wboss_bit` SET `uron` = `uron` + '$uron', `sila` = `sila` - 1
			WHERE `id` = '$moi[id]' LIMIT 1");
	}

	zad_plus($log, 'boss', 1); /* задания: удары по мировому боссу */

	$vesti[] = ($krit ? 'Критический удар! ' : '') . 'Вы нанесли <b>'
		. number_format($uron, 0, ',', ' ') . '</b> урона.';

	/* Ответный удар: босс бьёт долей вашего здоровья. */
	$sdacha = round(intval($udata['hpall']) * intval($b['udar']) / 100 * rand(80, 120) / 100);
	$sdacha = clan_boss_counter_damage($sdacha, $clanBonuses);
	$ostalos = intval($udata['hp']) - $sdacha;
	if ($ostalos < 0) { $ostalos = 0; }
	mysql_query("UPDATE `users` SET `hp` = '$ostalos' WHERE `usr` = '$slog' LIMIT 1");
	$udata['hp'] = $ostalos;
	$vesti[] = 'Босс отвечает: <b>-' . number_format($sdacha, 0, ',', ' ') . '</b> вашего здоровья.';
	if ($ostalos <= 0) {
		$vesti[] = 'Вы без сознания. Выпейте зелье или отдохните.';
	}

	$b = wboss_tek();
	if ($b['hp'] <= 0) {
		$vesti[] = wboss_smert($b, $log);
	}
	return $vesti;
}

/* ------------------------------------------------------------------
   Смерть босса: награда делится по вкладу, добившему - отдельная доля.
   Разложить награду должен ровно один запрос, поэтому статус
   переключаем с проверкой.
   ------------------------------------------------------------------ */
function wboss_smert(&$b, $dobil = '')
{
	$t     = time();
	$sled  = $t + max(1, intval($b['chas'])) * 3600;
	$slog  = mysql_real_escape_string($dobil);
	mysql_query("UPDATE `wboss` SET `status` = 'off', `hp` = '0', `sled` = '$sled',
		`ubil` = '$slog' WHERE `id` = '$b[id]' and `status` = 'on' LIMIT 1");
	if (!mysql_affected_rows()) { return 'Босс повержен!'; }

	$z = intval($b['nachal']);
	$v = mysql_fetch_array(mysql_query("SELECT SUM(`uron`) AS `s` FROM `wboss_bit` WHERE `zabeg` = '$z'"));
	$vsego = max(1, intval($v['s']));

	$r = mysql_query("SELECT `usr`,`uron` FROM `wboss_bit` WHERE `zabeg` = '$z' and `uron` > 0
		ORDER BY `uron` DESC");
	$mesto = 0;
	while ($u = mysql_fetch_assoc($r)) {
		$mesto++;
		$dolya = $u['uron'] / $vsego;
		/* Награда умножается на уровень бойца - так же, как опыт с монстров.
		   Раньше она была плоской: на 80 уровне весь призовой фонд босса с
		   30 миллионами здоровья стоил двух обычных монстров. */
		$kt = mysql_fetch_array(mysql_query("SELECT `lvl` FROM `users`
			WHERE `usr` = '" . mysql_real_escape_string($u['usr']) . "' LIMIT 1"));
		$ur = max(1, intval($kt['lvl']));
		$exp   = floor($b['exp'] * $dolya * $ur);
		$den   = floor($b['money'] * $dolya * $ur / 4);
		/* первым трём - надбавка за вклад */
		if ($mesto == 1) { $exp = floor($exp * 1.5); $den = floor($den * 1.5); }
		elseif ($mesto <= 3) { $exp = floor($exp * 1.2); $den = floor($den * 1.2); }
		if ($exp < 1 && $den < 1) { continue; }

		$kto = mysql_real_escape_string($u['usr']);
		mysql_query("UPDATE `users` SET `exp` = `exp` + '$exp', `money` = `money` + '$den'
			WHERE `usr` = '$kto' LIMIT 1");

		$txt = mysql_real_escape_string('Мировой босс ' . $b['name'] . ' повержен. Ваш вклад: '
			. number_format($u['uron'], 0, ',', ' ') . ' урона (' . $mesto . ' место). Награда: '
			. number_format($exp, 0, ',', ' ') . ' опыта и ' . number_format($den, 0, ',', ' ') . ' аден.');
		$kogda = mysql_real_escape_string(date('H:i | d.m.Y'));
		mysql_query("INSERT INTO `msg_r` SET `user_from` = 'Система', `user_to` = '$kto',
			`time` = '$kogda', `read` = '1', `mail_msg` = '$txt'");
	}

	$b = wboss_tek();
	return 'Босс повержен! Награда разослана ' . $mesto . ' участникам — проверьте почту.';
}

/* Список бьющих, по убыванию урона. */
function wboss_top($b, $skolko = 10)
{
	$z = intval($b['nachal']);
	$skolko = abs(intval($skolko));
	$spisok = array();
	$r = mysql_query("SELECT `usr`,`uron` FROM `wboss_bit` WHERE `zabeg` = '$z' and `uron` > 0
		ORDER BY `uron` DESC LIMIT $skolko");
	while ($u = mysql_fetch_assoc($r)) { $spisok[] = $u; }
	return $spisok;
}

/* Короткая запись больших чисел: 20.3M, 15.9к. */
function wboss_kratko($n)
{
	$n = (float)$n;
	if ($n >= 1000000) { return rtrim(rtrim(number_format($n / 1000000, 1, '.', ''), '0'), '.') . 'M'; }
	if ($n >= 1000)    { return rtrim(rtrim(number_format($n / 1000, 1, '.', ''), '0'), '.') . 'к'; }
	return (string)floor($n);
}

/* Сколько осталось до появления. */
function wboss_zhdat($b)
{
	$ost = intval($b['sled']) - time();
	if ($ost < 0) { $ost = 0; }
	$c = floor($ost / 3600);
	$m = floor(($ost % 3600) / 60);
	$s = $ost % 60;
	if ($c > 0) { return $c . ' ч ' . $m . ' мин'; }
	if ($m > 0) { return $m . ' мин ' . $s . ' сек'; }
	return $s . ' сек';
}
