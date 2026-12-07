<?php
defined('PROTECTOR') or die('Error: restricted access');

/* ==================================================================
   ЗАДАНИЯ - ежедневные и еженедельные.

   Раньше задания были раскиданы по пяти местам: три ссылки "Эвенты"
   на главной и две плитки в городе, причём обе плитки вели на одну и
   ту же страницу. Теперь всё в одном месте: плитка "Задания" в
   городе, внутри два списка - на день и на неделю.

   Как устроено:
     zad_spisok - сами задания, их заводит и правит админ;
     zad_schet  - счётчики игрока: сколько сделано за сегодня и за
                  эту неделю (по видам: монстры, рыба, PvP и так далее);
     zad_vzyato - за какие задания награда уже получена.

   Счётчики растут из обычных мест игры: убил монстра - вызвался
   zad_plus($log, 'mob'), поймал рыбу - zad_plus($log, 'fish').
   Прошлые дни и недели чистятся сами.
   ================================================================== */

/* ------------------------------------------------------------------
   Ключ периода. День - это дата, неделя - номер недели года.
   ------------------------------------------------------------------ */
function zad_period($vid)
{
	return ($vid == 'ned') ? ('w' . date('o-W')) : ('d' . date('Y-m-d'));
}

/* ------------------------------------------------------------------
   Какие бывают счётчики. Ключ - то, что пишется в задание, дальше
   название для человека и слово для количества.
   ------------------------------------------------------------------ */
function zad_tipy()
{
	return array(
		'mob'    => array('Убить монстров',            'шт.'),
		'boss'   => array('Ударить мирового босса',    'раз'),
		'pvp'    => array('Победить в PvP',            'раз'),
		'arena'  => array('Победить на арене',         'раз'),
		'guard'  => array('Убить стражников замка',    'шт.'),
		'fish'   => array('Поймать рыбу',              'шт.'),
		'kraft'  => array('Создать вещей в мастерской','шт.'),
		'res'    => array('Собрать ресурсов',          'шт.'),
		'shema'  => array('Найти схем',                'шт.'),
		'opyt'   => array('Набрать опыта',             'ед.'),
		'dengi'  => array('Заработать адены',          'ед.'),
		'uroven' => array('Поднять уровней',           'шт.'),
		'skil'   => array('Выучить или усилить умений','шт.'),
		'vhod'   => array('Зайти в игру',              'раз'),
	);
}

function zad_tip_imya($tip)
{
	$t = zad_tipy();
	return isset($t[$tip]) ? $t[$tip][0] : $tip;
}

function zad_tip_edinica($tip)
{
	$t = zad_tipy();
	return isset($t[$tip]) ? $t[$tip][1] : 'шт.';
}

/* ------------------------------------------------------------------
   Таблицы заводим на ходу, как у схем и мирового босса: сам CREATE
   TABLE IF NOT EXISTS дешёвый, но дёргать его на каждый запрос
   незачем - держим метку в файле.
   ------------------------------------------------------------------ */
function zad_tablicy()
{
	global $path;

	$metka = $path . 'inc/.zadaniya';
	if (is_file($metka) && (time() - (int)@filemtime($metka)) < 600 && mysql_query('SELECT 1 FROM `zad_vzyato` LIMIT 0')) { return; }
	@touch($metka);

	mysql_query("CREATE TABLE IF NOT EXISTS `zad_spisok` (
		`id` int(11) NOT NULL AUTO_INCREMENT,
		`vid` varchar(8) NOT NULL DEFAULT 'den',
		`tip` varchar(16) NOT NULL DEFAULT 'mob',
		`cel` bigint(20) NOT NULL DEFAULT '1',
		`name` varchar(64) NOT NULL DEFAULT '',
		`opis` varchar(255) NOT NULL DEFAULT '',
		`exp_proc` float NOT NULL DEFAULT '0',
		`money` bigint(20) NOT NULL DEFAULT '0',
		`col` int(11) NOT NULL DEFAULT '0',
		`sp` int(11) NOT NULL DEFAULT '0',
		`min_lvl` int(11) NOT NULL DEFAULT '0',
		`vkl` tinyint(1) NOT NULL DEFAULT '1',
		`sort` int(11) NOT NULL DEFAULT '0',
		PRIMARY KEY (`id`),
		KEY `vid` (`vid`,`vkl`)
	) ENGINE=MyISAM DEFAULT CHARSET=utf8");

	mysql_query("CREATE TABLE IF NOT EXISTS `zad_schet` (
		`usr` varchar(32) NOT NULL DEFAULT '',
		`tip` varchar(16) NOT NULL DEFAULT '',
		`period` varchar(16) NOT NULL DEFAULT '',
		`kol` bigint(20) NOT NULL DEFAULT '0',
		PRIMARY KEY (`usr`,`tip`,`period`)
	) ENGINE=MyISAM DEFAULT CHARSET=utf8");

	mysql_query("CREATE TABLE IF NOT EXISTS `zad_vzyato` (
		`usr` varchar(32) NOT NULL DEFAULT '',
		`zad` int(11) NOT NULL DEFAULT '0',
		`period` varchar(16) NOT NULL DEFAULT '',
		`time` int(11) NOT NULL DEFAULT '0',
		PRIMARY KEY (`usr`,`zad`,`period`)
	) ENGINE=MyISAM DEFAULT CHARSET=utf8");

	/* Сохраняем сезонный прогресс до очистки старых периодов. */
	include_once __DIR__ . '/season_pass.php';
	$season_saved = season_init() && season_sync();

	/* прошлые дни и недели больше не нужны */
	$d = mysql_real_escape_string(zad_period('den'));
	$n = mysql_real_escape_string(zad_period('ned'));
	mysql_query("DELETE FROM `zad_schet`  WHERE `period` != '$d' AND `period` != '$n'");
	if ($season_saved) { mysql_query("DELETE FROM `zad_vzyato` WHERE `period` != '$d' AND `period` != '$n'"); }

	/* первый запуск - кладём готовый набор заданий */
	$est = mysql_query("SELECT COUNT(*) FROM `zad_spisok`");
	if ($est && intval(mysql_result($est, 0)) == 0) { zad_nabor(); }
}

/* ------------------------------------------------------------------
   Готовый набор: двенадцать заданий на день и двенадцать на неделю.
   Админ может их править, выключать и добавлять свои.
   ------------------------------------------------------------------ */
function zad_nabor()
{
	$spisok = array(
		/* vid, tip, цель, название, пояснение, % уровня, адена, монеты, SP, с уровня */
		array('den','vhod',   1,      'Зайти в игру',          'Просто загляни в игру сегодня.',                 0.2,    5000,  1, 0,  0),
		array('den','mob',    50,     'Охота',                 'Убей 50 монстров в окрестностях.',               1.0,   30000,  1, 0,  1),
		array('den','mob',    150,    'Большая охота',         'Убей 150 монстров за день.',                     2.0,   80000,  2, 0, 10),
		array('den','opyt',   0,      'Опыт дня',              'Набери опыта в боях (считается всё, что капает).',1.0,  20000,  1, 0,  5),
		array('den','dengi',  50000,  'Кошелёк',               'Заработай 50 000 адены с монстров.',             0.8,       0,  1, 0,  5),
		array('den','fish',   20,     'Рыбный день',           'Поймай 20 рыб на озере.',                        0.8,   20000,  1, 0,  5),
		array('den','res',    25,     'Сбор ресурсов',         'Собери 25 ресурсов с монстров.',                 0.8,   20000,  1, 0, 10),
		array('den','kraft',  1,      'Руки мастера',          'Создай вещь в мастерской.',                      1.0,   30000,  1, 0, 20),
		array('den','pvp',    5,      'Разминка',              'Победи 5 раз в бою с игроками.',                 1.2,   40000,  2, 0, 20),
		array('den','arena',  3,      'Арена Крови',           'Выиграй 3 боя на арене.',                        1.2,   40000,  2, 0, 10),
		array('den','guard',  10,     'Осада',                 'Убей 10 стражников замка.',                      1.5,   50000,  2, 0, 40),
		array('den','boss',   1,      'Поздороваться с боссом','Ударь мирового босса хотя бы раз.',              1.5,   50000,  2, 0, 40),

		array('ned','mob',    700,    'Недельная охота',       'Убей 700 монстров за неделю.',                   8.0,  400000,  8, 0,  1),
		array('ned','mob',    2000,   'Гроза окрестностей',    'Убей 2 000 монстров за неделю.',                15.0, 1000000, 15, 0, 20),
		array('ned','opyt',   0,      'Опыт недели',           'Набери опыта в боях за неделю.',                 8.0,  300000,  6, 0,  5),
		array('ned','dengi',  1000000,'Золотая жила',          'Заработай 1 000 000 адены.',                     6.0,       0,  6, 0, 10),
		array('ned','fish',   150,    'Рыбак недели',          'Поймай 150 рыб.',                                6.0,  200000,  6, 0,  5),
		array('ned','res',    300,    'Запасы на складе',      'Собери 300 ресурсов.',                           6.0,  200000,  6, 0, 10),
		array('ned','kraft',  10,     'Мастерская работает',   'Создай 10 вещей.',                               8.0,  300000,  8, 0, 20),
		array('ned','shema',  3,      'Охота за схемами',      'Найди 3 схемы с монстров.',                      8.0,  300000,  8, 0, 20),
		array('ned','pvp',    50,     'Мастер поединка',       'Победи 50 раз в бою с игроками.',               10.0,  500000, 10, 0, 20),
		array('ned','arena',  25,     'Чемпион арены',         'Выиграй 25 боёв на арене.',                     10.0,  500000, 10, 0, 10),
		array('ned','guard',  100,    'Штурм замка',           'Убей 100 стражников замка.',                    10.0,  500000, 10, 0, 40),
		array('ned','uroven', 2,      'Рост силы',             'Подними 2 уровня за неделю.',                   10.0,  400000, 10, 0,  1),
	);

	$i = 0;
	foreach ($spisok as $z) {
		$i += 10;
		mysql_query("INSERT INTO `zad_spisok` SET
			`vid`      = '" . mysql_real_escape_string($z[0]) . "',
			`tip`      = '" . mysql_real_escape_string($z[1]) . "',
			`cel`      = '" . intval($z[2]) . "',
			`name`     = '" . mysql_real_escape_string($z[3]) . "',
			`opis`     = '" . mysql_real_escape_string($z[4]) . "',
			`exp_proc` = '" . (float)$z[5] . "',
			`money`    = '" . intval($z[6]) . "',
			`col`      = '" . intval($z[7]) . "',
			`sp`       = '" . intval($z[8]) . "',
			`min_lvl`  = '" . intval($z[9]) . "',
			`vkl`      = '1',
			`sort`     = '" . $i . "'");
	}
}

/* ------------------------------------------------------------------
   Цель задания. У заданий на опыт цель не пишут руками: она считается
   от уровня игрока, иначе на 10 уровне это вечность, а на 80 - минута.
   ------------------------------------------------------------------ */
function zad_cel($z, $udata)
{
	if ($z['tip'] == 'opyt' && intval($z['cel']) <= 0) {
		$nado = zad_opyt_na_uroven(isset($udata['lvl']) ? $udata['lvl'] : 0);
		$dolya = ($z['vid'] == 'ned') ? 0.5 : 0.1;   /* полуровня за неделю, десятая часть за день */
		return max(1, floor($nado * $dolya));
	}
	return max(1, (float)$z['cel']);
}

/* сколько опыта стоит целый уровень на уровне $lvl */
function zad_opyt_na_uroven($lvl)
{
	$lvl = max(0, intval($lvl));
	$verh = 0; $niz = 0;
	$r = mysql_query("SELECT `exp` FROM `lvl` WHERE `lvl` = '" . $lvl . "' LIMIT 1");
	if ($r && ($v = mysql_fetch_array($r))) { $verh = (float)$v['exp']; }
	if ($lvl > 0) {
		$r = mysql_query("SELECT `exp` FROM `lvl` WHERE `lvl` = '" . ($lvl - 1) . "' LIMIT 1");
		if ($r && ($v = mysql_fetch_array($r))) { $niz = (float)$v['exp']; }
	}
	$raznica = $verh - $niz;
	return $raznica > 0 ? $raznica : 1000;
}

/* ------------------------------------------------------------------
   Прибавить к счётчикам. Пишем сразу в день и в неделю, и сразу все
   виды за один запрос: после каждого убитого монстра счётчиков
   набегает несколько, а база движка на MyISAM - лишние запросы в бою
   дороже всего остального вместе взятого.

   INSERT ... ON DUPLICATE KEY UPDATE заодно решает гонку: две вкладки
   не создадут две строки, ключ у таблицы составной.
   ------------------------------------------------------------------ */
function zad_plus_mnogo($usr, $nabor)
{
	if ($usr === '' || !is_array($nabor) || !$nabor) { return; }
	zad_tablicy();

	$usr_e  = mysql_real_escape_string($usr);
	$stroki = array();

	foreach (array('den', 'ned') as $vid) {
		$p = mysql_real_escape_string(zad_period($vid));
		foreach ($nabor as $tip => $kol) {
			$kol = floor((float)$kol);
			if ($kol <= 0 || $tip === '') { continue; }
			$t = mysql_real_escape_string($tip);
			$stroki[] = "('$usr_e','$t','$p'," . $kol . ")";
		}
	}
	if (!$stroki) { return; }

	mysql_query("INSERT INTO `zad_schet` (`usr`,`tip`,`period`,`kol`) VALUES "
		. implode(',', $stroki)
		. " ON DUPLICATE KEY UPDATE `kol` = `kol` + VALUES(`kol`)");
}

/* Один вид - частный случай. */
function zad_plus($usr, $tip, $kol = 1)
{
	zad_plus_mnogo($usr, array($tip => $kol));
}

/* отметка "сегодня заходил" - ставится один раз в день */
function zad_vhod($usr)
{
	if (zad_schet($usr, 'vhod', 'den') < 1) { zad_plus($usr, 'vhod', 1); }
}

/* сколько уже сделано */
function zad_schet($usr, $tip, $vid)
{
	$usr = mysql_real_escape_string($usr);
	$tip = mysql_real_escape_string($tip);
	$p   = mysql_real_escape_string(zad_period($vid));
	$r = mysql_query("SELECT `kol` FROM `zad_schet`
		WHERE `usr` = '$usr' AND `tip` = '$tip' AND `period` = '$p' LIMIT 1");
	if ($r && ($v = mysql_fetch_array($r))) { return (float)$v['kol']; }
	return 0;
}

/* список включённых заданий одного вида */
function zad_vse($vid, $vse_podryad = false)
{
	$vid = mysql_real_escape_string($vid);
	$gde = $vse_podryad ? '' : " AND `vkl` = '1'";
	$spisok = array();
	$r = mysql_query("SELECT * FROM `zad_spisok` WHERE `vid` = '$vid'" . $gde . " ORDER BY `sort`, `id`");
	if ($r) { while ($z = mysql_fetch_assoc($r)) { $spisok[] = $z; } }
	return $spisok;
}

/* награда уже получена в этом периоде? */
function zad_vzyato_li($usr, $id, $vid)
{
	$usr = mysql_real_escape_string($usr);
	$p   = mysql_real_escape_string(zad_period($vid));
	$r = mysql_query("SELECT `time` FROM `zad_vzyato`
		WHERE `usr` = '$usr' AND `zad` = '" . intval($id) . "' AND `period` = '$p' LIMIT 1");
	return ($r && mysql_num_rows($r) > 0);
}

/* сколько опыта даст задание именно этому игроку */
function zad_opyt($z, $udata)
{
	$proc = (float)$z['exp_proc'];
	if ($proc <= 0) { return 0; }
	return floor(zad_opyt_na_uroven(isset($udata['lvl']) ? $udata['lvl'] : 0) * $proc / 100);
}

/* строчка про награду для показа игроку */
function zad_nagrada_text($z, $udata)
{
	$ch = array();
	$e = zad_opyt($z, $udata);
	if ($e > 0)                 { $ch[] = number_format($e, 0, ',', ' ') . ' опыта'; }
	if (intval($z['money']) > 0){ $ch[] = number_format(intval($z['money']), 0, ',', ' ') . ' адены'; }
	if (intval($z['col']) > 0)  { $ch[] = intval($z['col']) . ' Coin of Luck'; }
	if (intval($z['sp']) > 0)   { $ch[] = intval($z['sp']) . ' SP'; }
	return $ch ? implode(' · ', $ch) : 'без награды';
}

/* ------------------------------------------------------------------
   Выдать награду. Возвращает текст для игрока или пустую строку,
   если выдать нечего (не доделал, уже брал, выключено).
   ------------------------------------------------------------------ */
function zad_vydat($usr, $id, &$udata)
{
	zad_tablicy();
	$id = abs(intval($id));
	$r = mysql_query("SELECT * FROM `zad_spisok` WHERE `id` = '$id' AND `vkl` = '1' LIMIT 1");
	if (!$r || mysql_num_rows($r) == 0) { return ''; }
	$z = mysql_fetch_assoc($r);

	if (intval($udata['lvl']) < intval($z['min_lvl'])) { return ''; }
	if (zad_vzyato_li($usr, $id, $z['vid']))           { return ''; }
	if (zad_schet($usr, $z['tip'], $z['vid']) < zad_cel($z, $udata)) { return ''; }

	include_once __DIR__ . '/season_pass.php';
	season_init();
	$usr_e = mysql_real_escape_string($usr);
	$p     = mysql_real_escape_string(zad_period($z['vid']));
	/* сначала отметка, потом деньги: если две вкладки нажмут разом,
	   вторая попытка не пройдёт и награда не удвоится */
	mysql_query("INSERT INTO `zad_vzyato` SET `usr` = '$usr_e', `zad` = '$id',
		`period` = '$p', `time` = '" . time() . "'");
	if (mysql_affected_rows() <= 0) { return ''; }
	if (!empty($udata['id'])) { season_sync((int)$udata['id']); }

	$exp   = zad_opyt($z, $udata);
	$money = intval($z['money']);
	$col   = intval($z['col']);
	$sp    = intval($z['sp']);

	$udata['exp']   = (float)$udata['exp']   + $exp;
	$udata['money'] = (float)$udata['money'] + $money;
	$udata['almaz'] = (float)$udata['almaz'] + $col;
	$udata['sp']    = (float)$udata['sp']    + $sp;

	mysql_query("UPDATE `users` SET
		`exp`   = '" . $udata['exp'] . "',
		`money` = '" . $udata['money'] . "',
		`almaz` = '" . $udata['almaz'] . "',
		`sp`    = '" . $udata['sp'] . "'
		WHERE `usr` = '$usr_e' LIMIT 1");

	return 'Задание «' . $z['name'] . '» выполнено. Награда: ' . zad_nagrada_text($z, $udata) . '.';
}

/* ------------------------------------------------------------------
   Сколько наград уже можно забрать - число на плитке в городе.
   ------------------------------------------------------------------ */
function zad_gotovo($usr, $udata)
{
	zad_tablicy();
	$skolko = 0;
	foreach (array('den', 'ned') as $vid) {
		foreach (zad_vse($vid) as $z) {
			if (intval($udata['lvl']) < intval($z['min_lvl'])) { continue; }
			if (zad_vzyato_li($usr, $z['id'], $vid))           { continue; }
			if (zad_schet($usr, $z['tip'], $vid) >= zad_cel($z, $udata)) { $skolko++; }
		}
	}
	return $skolko;
}

/* ------------------------------------------------------------------
   Полоска выполнения - такая же, как у здоровья в шапке.
   ------------------------------------------------------------------ */
function zad_polosa($est, $nado)
{
	$nado = max(1, (float)$nado);
	$est  = max(0, (float)$est);
	$proc = min(100, floor($est * 100 / $nado));
	echo '<div class="zad__pol"><i style="width:' . $proc . '%"></i>'
	   . '<b>' . number_format(min($est, $nado), 0, ',', ' ') . ' / '
	   . number_format($nado, 0, ',', ' ') . '</b></div>';
}
