<?php
define('PROTECTOR', 1);

$headmod = 'okrestnosti';//фикс. места
$textl   = 'Автобой';

include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
going();
place_city();
place_zamok();
place_tower();
include($path.'inc/core.php');
include_once($path.'inc/shems.php');
include($path.'inc/boi_vid.php');
include_once($path.'inc/boi_nagrada.php');
include_once($path.'inc/clan_combat.php');

/* --------------------------------------------------------------------
   Автобой: один заход - вся окрестность.

   Боец сам обходит всех свободных монстров текущей окрестности и бьёт
   их обычными ударами, без умений. Каждый бой считается по тем же
   правилам, что и ручной: урон, опыт, адена, золото, очки умений,
   добыча, схемы, задания, клан, питомец и Coin of Luck приходят из
   inc/boi_nagrada.php - того же файла, который зовёт battle.php.

   Между монстрами боец залечивается до полного здоровья - и после
   победы, и после поражения, - поэтому заход идёт до конца списка, а
   не до первой смерти. Поражения при этом настоящие: они пишутся в
   users.loses и попадают в счёт на карточке.

   Вход платный, и платят только монетой удачи. Деньги снимаются не
   разом за всю окрестность, а перед каждым боем: оборвался заход на
   третьем монстре - за остальных не возьмут.
   -------------------------------------------------------------------- */

/* Цена одного боя в Coin of Luck. Хотите дешевле или дороже - правится
   это число и больше ничего. */
if (!defined('AVTOBOI_CENA'))  { define('AVTOBOI_CENA', 3); }
/* Предел ходов на одного монстра: защита от вечного боя, если ударом
   вообще не выходит его ранить. */
if (!defined('AVTOBOI_HODOV')) { define('AVTOBOI_HODOV', 400); }

$mod  = isset($_GET['mod']) ? $_GET['mod'] : '';
$time = time();

/* ------------------------------------------------------------------
   Всё, что может увести игрока на другую страницу, решаем ДО шапки:
   после первой же строки разметки header() уже не сработает.
   ------------------------------------------------------------------ */
if ($user_id != 1) {
	header('Location: index.php');
	exit;
}

$req = mysql_query("SELECT * FROM `mesto` WHERE `usr` = '$log' LIMIT 1");
$mestouser = mysql_fetch_array($req);

if ($mod == 'go') {

	/* Пропуск одноразовый: его выписывает страница-вопрос. Без него
	   (переход по старой ссылке, повторная отправка, обновление уже
	   отработавшей страницы) заход не начинается и деньги не уходят. */
	$propusk  = isset($_SESSION['anti_otk']) ? mysql_real_escape_string($_SESSION['anti_otk']) : '';
	$proverka = mysql_num_rows(mysql_query(
		"SELECT `usr` FROM `mesto` WHERE `anti_otkat` = '$propusk' AND `usr` = '$log' LIMIT 1"));
	if ($proverka == 0) { header('Location: avtoboi.php?'); exit; }

	$novyj = rand(741, 942431);
	$_SESSION['anti_otk'] = $novyj;
	mysql_query("UPDATE `mesto` SET `anti_otkat`='$novyj' WHERE `usr` = '$log'");

	/* Начатый вручную бой доигрывается руками. */
	if (mysql_num_rows(mysql_query("SELECT `id` FROM `tmp` WHERE `usr` = '$log' LIMIT 1")) >= 1) {
		header('Location: battle.php?');
		exit;
	}
	/* Нечем платить или некем биться - обратно на страницу-вопрос, она
	   объяснит словами. */
	if ($udata['hp'] <= 0 or $udata['almaz'] < AVTOBOI_CENA) {
		header('Location: avtoboi.php?');
		exit;
	}
}

include($path.'inc/head.php');
include($path.'inc/zag.php');

/* Автобой - дело окрестностей. В город, замок и башню игрока уже
   развернули place_city() и соседи выше, но место может быть и
   пустым - у только что созданного персонажа. */
if (empty($mestouser['mesto'])) {
	echo '<div class=msg>Автобой работает только в окрестностях.</div>';
	echo "<div class=inoy><a href=\"to_gorod.php?\">В город</a></div>";
	include($path.'inc/down.php');
	exit;
}

$req   = mysql_query("SELECT * FROM `okra` WHERE `name` = '".mysql_real_escape_string($mestouser['mesto'])."' LIMIT 1");
$world = mysql_fetch_array($req);
$mesto_nazvanie = !empty($world['name']) ? $world['name'] : $mestouser['mesto'];

/* ------------------------------------------------------------------
   Кто из монстров окрестности свободен. Заодно поднимаем тех, у кого
   вышло время respawn, - ровно как это делает список окрестностей,
   иначе автобой видел бы меньше целей, чем глаз.
   ------------------------------------------------------------------ */
function avtoboi_spisok($mesto)
{
	$spisok = array();
	$time   = time();
	$mesto  = mysql_real_escape_string($mesto);

	$req = mysql_query("SELECT * FROM `mobs` WHERE `okra` = '$mesto' ORDER BY lvl,name");
	while ($mob = mysql_fetch_array($req)) {

		if ($mob['status'] == 'off' && $time >= ($mob['oponent'] + $mob['time'])) {
			mysql_query("UPDATE `mobs` SET `status`='on',`hp`='$mob[hpall]',`oponent`='0' WHERE `id` = '$mob[id]'");
			$mob['status'] = 'on';
			$mob['hp']     = $mob['hpall'];
		}

		if ($mob['status'] == 'on' && $mob['hp'] > 0) { $spisok[] = $mob; }
	}
	return $spisok;
}

$celi  = avtoboi_spisok($mestouser['mesto']);
$vsego = count($celi);

/* ------------------------------------------------------------------
   Страница-вопрос: сколько целей, почём заход, сколько монет на руках.
   Тут же выписываем пропуск, по которому заход и начнётся.
   ------------------------------------------------------------------ */
if ($mod != 'go') {

	$propusk = rand(741, 942431);
	$_SESSION['anti_otk'] = $propusk;
	mysql_query("UPDATE `mesto` SET `anti_otkat`='$propusk' WHERE `usr` = '$log'");

	echo "<div class=msg><div align='center'>Автобой: <b>".htmlspecialchars($mesto_nazvanie)."</b></div></div>";

	echo '<small>';
	echo 'Боец сам обойдёт всех свободных монстров окрестности и будет бить их обычными ударами, без умений. ';
	echo 'Добыча, опыт и очки умений те же, что и в обычном бою. ';
	echo 'После каждого монстра - и после победы, и после поражения - здоровье восстанавливается полностью, ';
	echo 'так что проигранный бой заход не прерывает. ';
	echo 'Заход закончится, когда кончатся монстры или монеты.';
	echo '</small><hr/>';

	echo 'Свободных монстров: <b>'.$vsego.'</b><br/>';
	echo 'Цена одного боя: <b>'.AVTOBOI_CENA.'</b> Coin of Luck<br/>';
	echo 'Всего за окрестность: <b>'.($vsego * AVTOBOI_CENA).'</b> Coin of Luck<br/>';
	echo 'У Вас: <b>'.number_format($udata['almaz'], 0, ',', ' ').'</b> Coin of Luck<br/>';
	echo 'Здоровье: <b>'.number_format($udata['hp'], 0, ',', ' ').'</b> из '
	   . number_format($udata['hpall'], 0, ',', ' ').'<hr/>';

	if ($vsego < 1) {
		echo '<div class=msg>Свободных монстров сейчас нет - все убиты или заняты.</div>';
	} elseif ($udata['almaz'] < AVTOBOI_CENA) {
		echo '<div class=msg>Не хватает Coin of Luck даже на один бой.</div>';
	} elseif ($udata['hp'] <= 0) {
		echo '<div class=msg>Сначала поднимитесь в Храме жизни.</div>';
		echo "<div class=inoy><a href=\"res.php?\">Храм жизни...</a></div>";
	} else {
		/* Сколько боёв оплатят монеты на руках - чтобы цифра на кнопке не
		   обещала больше, чем будет. */
		$po_karmanu = (int)floor($udata['almaz'] / AVTOBOI_CENA);
		$budet      = min($vsego, $po_karmanu);
		echo "<div class=inoy><a href=\"avtoboi.php?mod=go\">Начать автобой (целей: $budet)</a></div>";
	}

	echo "<div class=inoy><a href=\"okrestnosti.php?\">Окрестности</a></div>";
	include($path.'inc/down.php');
	exit;
}

/* ------------------------------------------------------------------
   Сам заход.
   ------------------------------------------------------------------ */
if ($vsego < 1) {
	echo '<div class=msg>Свободных монстров сейчас нет.</div>';
	echo "<div class=inoy><a href=\"okrestnosti.php?\">Окрестности</a></div>";
	include($path.'inc/down.php');
	exit;
}

@set_time_limit(180);
del_log($lpl = 'battle');   // старый боевой лог заходу не нужен

/* Общий котёл: сюда складываем добычу всех боёв и из него потом
   рисуем ту же карточку, что показывается после обычной победы. */
$kotel = array(
	'exp' => 0, 'sp' => 0, 'money' => 0, 'gold' => 0, 'luck' => 0,
	'drop' => array(), 'pit' => null,
);
$pobed      = 0;
$porazhenij = 0;
$potracheno = 0;
$prichina   = 'Окрестность зачищена.';

foreach ($celi as $cel) {

	$id = intval($cel['id']);

	/* Данные бойца перечитываем перед каждым боем: за прошлый бой
	   изменились здоровье, опыт, адены и монеты удачи, а награда
	   считается от текущих значений. */
	$udata = mysql_fetch_assoc(mysql_query("SELECT * FROM `users` WHERE `usr` = '$log' LIMIT 1"));
	if (!is_array($udata)) { break; }   // строку игрока не прочитали - дальше некуда
	/* Между монстрами бойца поднимают на ноги, так что сюда он приходит
	   живым. Проверка на всякий случай: без неё мёртвый боец пошёл бы в
	   бесконечную череду проигранных боёв. */
	if ($udata['hp'] <= 0) { $prichina = 'Боец пал в бою.'; break; }

	/* Занимаем монстра. Тот же атомарный захват, что в ok.php: строку
	   получит ровно один игрок, остальных развернёт. */
	mysql_query("UPDATE `mobs` SET `status` = 'battle',`oponent`='$udata[id]'
	             WHERE `id`='$id' and `status`='on' and `hp`>0 LIMIT 1");
	if (mysql_affected_rows() < 1) { continue; }   // монстра увели - не наша добыча и не наше поражение

	/* Платим за бой - только теперь, когда цель точно наша. Списываем
	   одним запросом с условием: двойного списания и ухода в минус не
	   получится даже при двух заходах разом. */
	$cena = AVTOBOI_CENA;
	mysql_query("UPDATE `users` SET `almaz` = `almaz` - $cena WHERE `usr` = '$log' AND `almaz` >= $cena LIMIT 1");
	if (mysql_affected_rows() < 1) {
		mysql_query("UPDATE `mobs` SET `status`='on',`oponent`='0' WHERE `id` = '$id' LIMIT 1");
		$prichina = 'Закончились Coin of Luck.';
		break;
	}
	$potracheno += $cena;
	$udata['almaz'] -= $cena;   // чтобы награда за этот бой считалась от уже оплаченного остатка

	/* Время боя берём свежее: заход из полусотни монстров идёт не одну
	   минуту, а по ltime уборка в окрестностях решает, не брошен ли бой. */
	$ltime = time();
	mysql_query("INSERT INTO `tmp` SET `usr` = '$log',`mob` = '$id',`location`='0',`city` = '$udata[city]',`ltime`='$ltime'");
	$m = mysql_fetch_assoc(mysql_query("SELECT * FROM `tmp` WHERE `usr` = '$log' LIMIT 1"));
	if (!is_array($m)) { $m = array('usr' => $log, 'mob' => $id, 'ltime' => $ltime); }

	/* Монстра берём из базы заново: за время обхода его могли подлечить
	   или уронить. */
	$mob = mysql_fetch_assoc(mysql_query("SELECT * FROM `mobs` WHERE `id` = '$id' LIMIT 1"));
	if (!is_array($mob)) {   // строку монстра успели удалить - бой отменяется
		mysql_query("DELETE FROM `tmp` WHERE usr='$log' LIMIT 1");
		continue;
	}

	$pit  = array();
	$reqp = mysql_query("SELECT * FROM `pit` WHERE `usr` = '$log' and `status` = 'on'");
	if (mysql_num_rows($reqp) == 1) { $pit = mysql_fetch_array($reqp); }

	$combat_stats = clan_combat_stats($udata);

	/* --- размен ударами --- */
	$hp_mob   = $mob['hp'];
	$hp_igrok = $udata['hp'];
	$hodov    = 0;
	$ranili   = false;

	while ($hp_mob > 0 && $hp_igrok > 0 && $hodov < AVTOBOI_HODOV) {
		$hodov++;

		/* Удар бойца. Те же пять точек попадания и та же десятая доля
		   промахов, что в ручном бою. */
		$udar  = rand(1, 5);
		$bonus = 1.00;
		if ($udar == 1) { $bonus = 1.05; }
		if ($udar == 2) { $bonus = 1.03; }
		if ($udar == 4) { $bonus = 1.01; }
		if ($udar == 5) { $bonus = 1.02; }

		if (rand(1, 100) > 10) {
			$uron = boi_uron_po_mobu($combat_stats, $mob, $bonus);
			if ($uron > 0) { $ranili = true; }
			$hp_mob -= $uron;
		}
		if ($hp_mob <= 0) { break; }

		/* Сдача от монстра. */
		$mudar  = rand(1, 3);
		$mbonus = 1;
		if ($mudar == 1) { $mbonus = 1.25; }
		if ($mudar == 3) { $mbonus = 0.70; }

		$hp_igrok -= boi_uron_po_igroku($combat_stats, $mob, $mbonus);

		/* Ударом вообще не выходит его ранить - дальше смысла нет. */
		if ($hodov >= 30 && !$ranili) { break; }
	}

	if ($hp_mob < 0)   { $hp_mob = 0; }
	if ($hp_igrok < 0) { $hp_igrok = 0; }

	mysql_query("UPDATE `mobs` SET `hp` = '$hp_mob' WHERE `id` = '$id' LIMIT 1");
	mysql_query("UPDATE `users` SET `hp` = '$hp_igrok' WHERE `usr` = '$log' LIMIT 1");
	$mob['hp']   = $hp_mob;
	$udata['hp'] = $hp_igrok;

	/* --- итог боя --- */
	if ($hp_mob <= 0 && $hp_igrok > 0) {

		/* Рейты сервера, ресеты и вип - тот же расчёт, что на странице боя. */
		boi_rejty($mob, $udata, $log);
		$itog = win($log, $pas, $m, $mob, null, $pit, null, $udata, null, null, true);

		if (is_array($itog)) {
			$pobed++;
			$kotel['exp']   += $itog['exp'];
			$kotel['sp']    += $itog['sp'];
			$kotel['money'] += $itog['money'];
			$kotel['gold']  += $itog['gold'];
			if (!empty($itog['luck'])) { $kotel['luck'] += $itog['luck']; }
			/* Одинаковые вещи с разных монстров сводим в одну строку,
			   иначе список добычи за десяток боёв не влезет в карточку. */
			if (!empty($itog['drop'])) {
				foreach ($itog['drop'] as $v) {
					$klyuch = $v['name'];
					if (isset($kotel['drop'][$klyuch])) { $kotel['drop'][$klyuch]['kol'] += $v['kol']; }
					else { $kotel['drop'][$klyuch] = $v; }
				}
			}
			if (!empty($itog['spoil'])) {
				$kotel['spoil'] = (empty($kotel['spoil']) ? '' : $kotel['spoil'].' ') . $itog['spoil'];
			}
			if (!empty($itog['pit'])) {
				if (empty($kotel['pit'])) { $kotel['pit'] = $itog['pit']; }
				else { $kotel['pit']['exp'] += $itog['pit']['exp']; }
			}
		}

	} elseif ($hp_igrok <= 0) {

		/* Поражение настоящее: растёт users.loses, монстр освобождается,
		   запись о бое убирается. Но заход на этом не кончается - ниже
		   бойца поднимут на ноги и он пойдёт к следующему. */
		lose($log, $pas, $m, $pit, null, null, $mob, $udata, true);
		$porazhenij++;

	} else {

		/* Ни тот, ни другой: монстра отпускаем целым, бой не в счёт
		   добычи, но в счёт поражений - осилить его не вышло. */
		mysql_query("UPDATE `mobs` SET `status`='on',`hp`='$mob[hpall]',`oponent`='0' WHERE `id` = '$id' LIMIT 1");
		mysql_query("DELETE FROM `tmp` WHERE usr='$log' LIMIT 1");
		$porazhenij++;

		/* Ударом монстра вообще не поцарапало - значит и следующих не
		   поцарапает, а монеты за них снимут. Такой заход прерываем. */
		if (!$ranili) {
			$prichina = 'Этим оружием монстров не пробить.';
			break;
		}
	}

	/* Между монстрами боец залечивается полностью - и после победы, и
	   после поражения. Регенерация считает прибавку от записанного
	   здоровья и выше запаса не поднимет, так что трогать её не надо. */
	mysql_query("UPDATE `users` SET `hp` = '$udata[hpall]' WHERE `usr` = '$log' LIMIT 1");
	$udata['hp'] = $udata['hpall'];
}

/* Чем кончился заход, если его никто не обрывал. */
if ($prichina == 'Окрестность зачищена.' && $porazhenij > 0) {
	$prichina = 'Окрестность пройдена.';
}

/* Записи о боях заход оставляет: по ним видно, чем он кончился, а
   перед следующим ручным боем ok.php чистит ленту сам. А вот запись о
   бое в tmp оставаться не должна - иначе игрока будет кидать в
   battle.php к давно убитому монстру. */
mysql_query("DELETE FROM `tmp` WHERE usr='$log' LIMIT 1");

/* ------------------------------------------------------------------
   Одна карточка на весь заход - та же, что выскакивает после обычной
   победы. Отличия только в подписях: на ленте вместо имени монстра
   название окрестности, внизу счёт побед и поражений, а в списке
   добычи лишняя строка - сколько монет ушло на вход.
   ------------------------------------------------------------------ */
$kotel['mob']        = $mesto_nazvanie.' - '.$prichina;
$kotel['zaglavie']   = 'АВТОБОЙ';
$kotel['pobed']      = $pobed;
$kotel['porazhenij'] = $porazhenij;
$kotel['potracheno'] = $potracheno;
$kotel['eshe']       = 'avtoboi.php?';
$kotel['podpis']     = 'ещё заход';

boi_stili();
boi_itog($kotel);

include($path.'inc/down.php');
?>
