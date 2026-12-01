<?php
defined('PROTECTOR') or die('Error: restricted access');

/* ==================================================================
   Схемы - второй вид ремесла.

   Схема это чертёж конкретной вещи. Падает редко, приходит скрытой:
   пока её не опознали в мастерской, видно только "Скрыт". После
   опознания видно, что именно получится, и можно создать вещь -
   нужны два вида ресурсов и адена за работу.

   Чем схема отличается от рецепта:
     рецепт  - даёт вещь с надбавкой к характеристикам, один ресурс,
               но очень много штук;
     схема   - точная магазинная вещь, зато два ресурса поменьше,
               плата аденой и шанс удачи выше.

   В движке код схем уже был - в инвентаре и в карточке победы, - но
   таблицы для них в базе не было вообще, поэтому ничего не работало.
   ================================================================== */

/* ------------------------------------------------------------------
   Таблицу заводим на ходу, как у мирового босса: CREATE TABLE IF NOT
   EXISTS дешёвый, но дёргать его на каждый запрос незачем - держим
   метку в файле.
   ------------------------------------------------------------------ */
function shems_shema()
{
	global $path;

	$metka = $path . 'inc/.shems';
	if (is_file($metka) && (time() - (int)@filemtime($metka)) < 600) { return; }
	@touch($metka);

	mysql_query("CREATE TABLE IF NOT EXISTS `shems` (
		`id` int(11) NOT NULL AUTO_INCREMENT,
		`usr` varchar(32) NOT NULL DEFAULT '',
		`idd` int(11) NOT NULL DEFAULT '0',
		`name` varchar(64) NOT NULL DEFAULT '',
		`lat_name` varchar(64) NOT NULL DEFAULT '',
		`tip` varchar(25) NOT NULL DEFAULT '',
		`ruka` varchar(35) NOT NULL DEFAULT '',
		`klas` varchar(16) NOT NULL DEFAULT 'not',
		`nlvl` int(11) NOT NULL DEFAULT '0',
		`patt` int(11) NOT NULL DEFAULT '0',
		`matt` int(11) NOT NULL DEFAULT '0',
		`pdef` int(11) NOT NULL DEFAULT '0',
		`mdef` int(11) NOT NULL DEFAULT '0',
		`soul` int(11) NOT NULL DEFAULT '0',
		`spirit` int(11) NOT NULL DEFAULT '0',
		`time` int(11) NOT NULL DEFAULT '0',
		`cena` int(11) NOT NULL DEFAULT '0',
		`scena` int(11) NOT NULL DEFAULT '0',
		`nead_res` varchar(255) NOT NULL DEFAULT '',
		`kol` int(11) NOT NULL DEFAULT '1',
		`unknow` tinyint(1) NOT NULL DEFAULT '0',
		PRIMARY KEY (`id`),
		KEY `usr` (`usr`),
		KEY `usr_idd` (`usr`,`idd`)
	) ENGINE=MyISAM DEFAULT CHARSET=utf8");
}

/* Шанс удачи по схеме: на десять процентов выше, чем по рецепту,
   но не больше 95. Профессия ремесленника считается так же. */
function shems_shans($rang, $nuzhno)
{
	$s = kraft_shans($rang, $nuzhno) + 10;
	return ($s > 95) ? 95 : $s;
}

/* Сколько стоит опознать схему: пятая часть платы за работу,
   но не меньше 500 адены. */
function shems_cena_opoznaniya($scena)
{
	$c = (int)round(intval($scena) / 5);
	return ($c < 500) ? 500 : $c;
}

/* Строку "Lat,кол|Lat,кол" превращаем в понятный список. */
function shems_razbor($stroka)
{
	$spisok = array();
	foreach (explode('|', (string)$stroka) as $kusok) {
		if (trim($kusok) === '') { continue; }
		$p = explode(',', $kusok);
		$lat = trim($p[0]);
		if ($lat === '') { continue; }
		$spisok[] = array('lat' => $lat, 'kol' => isset($p[1]) ? max(1, intval($p[1])) : 1);
	}
	return $spisok;
}

/* Обратная сборка строки. */
function shems_sborka($spisok)
{
	$kuski = array();
	foreach ($spisok as $r) { $kuski[] = $r['lat'] . ',' . intval($r['kol']); }
	return implode('|', $kuski);
}

/* Два разных ресурса и сколько их нужно на вещь такого уровня. */
function shems_resursy($nlvl)
{
	$nlvl = max(1, intval($nlvl));
	$req  = mysql_query("SELECT `lat_name` FROM `mdrop` WHERE `tip`='res' ORDER BY RAND() LIMIT 2");
	$spisok = array();
	while ($req && ($r = mysql_fetch_array($req))) {
		$spisok[] = array('lat' => $r['lat_name'], 'kol' => rand(2, 4) * $nlvl);
	}
	return shems_sborka($spisok);
}

/* Выдать игроку схему на вещь не выше его охоты.

   $lvl - уровень убитого монстра: схема будет на вещь примерно того
   же уровня, чтобы новичкам не падали чертежи на вещи 80 уровня.
   Возвращает строку с именем схемы (для карточки победы) или false. */
function shems_dat($log, $lvl)
{
	shems_shema();

	$lvl   = max(1, intval($lvl));
	$potol = $lvl + 5;
	$req = mysql_query("SELECT * FROM `shop` WHERE `city` != '' and `nlvl` > '0' and `nlvl` <= '$potol' ORDER BY RAND() LIMIT 1");
	$v   = $req ? mysql_fetch_array($req) : false;
	if (empty($v['name'])) { return false; }

	$usr  = mysql_real_escape_string($log);
	$idd  = intval($v['id']);

	/* такая же схема уже есть - просто кладём ещё одну */
	$est = mysql_query("SELECT `id`,`kol`,`name`,`unknow` FROM `shems` WHERE `usr`='$usr' and `idd`='$idd' LIMIT 1");
	$e   = $est ? mysql_fetch_array($est) : false;
	if (!empty($e['id'])) {
		$nk = intval($e['kol']) + 1;
		$ei = intval($e['id']);
		mysql_query("UPDATE `shems` SET `kol`='$nk' WHERE `id`='$ei' LIMIT 1");
		return ($e['unknow'] == '1') ? $e['name'] : 'Скрыт';
	}

	$nlvl  = max(1, intval($v['nlvl']));
	$nead  = mysql_real_escape_string(shems_resursy($nlvl));
	$scena = max(100, (int)round($v['cena'] / 3));
	$imya  = mysql_real_escape_string($v['name']);
	$lat   = mysql_real_escape_string(isset($v['lat_name']) ? $v['lat_name'] : $v['name']);
	$tip   = mysql_real_escape_string($v['tip']);
	$ruka  = mysql_real_escape_string(isset($v['tip2']) ? $v['tip2'] : '');
	$klas  = mysql_real_escape_string(isset($v['klas']) ? $v['klas'] : 'not');

	mysql_query("INSERT INTO `shems` SET
		`usr`='$usr', `idd`='$idd', `name`='$imya', `lat_name`='$lat',
		`tip`='$tip', `ruka`='$ruka', `klas`='$klas',
		`nlvl`='" . $nlvl . "',
		`patt`='" . intval($v['patt']) . "', `matt`='" . intval($v['matt']) . "',
		`pdef`='" . intval($v['pdef']) . "', `mdef`='" . intval($v['mdef']) . "',
		`soul`='" . intval($v['soul']) . "', `spirit`='" . intval($v['spirit']) . "',
		`time`='" . intval($v['time']) . "', `cena`='" . intval($v['cena']) . "',
		`scena`='" . $scena . "', `nead_res`='$nead', `kol`='1', `unknow`='0'");

	return 'Скрыт';
}
?>
