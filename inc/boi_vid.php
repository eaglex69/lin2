<?php
defined('PROTECTOR') or die('Error: restricted access');

/* Откат умения в секундах. Значение одно и то же и для записи в базу
   (battle.php), и для полосы готовности, чтобы они не разъехались. */
if (!defined('BOI_OTKAT')) { define('BOI_OTKAT', 10); }

/* ------------------------------------------------------------------
   Оформление боя: панели противника и игрока, карточка с артом,
   кнопка удара и всплывающие цифры урона.

   Стили и скрипт выводятся прямо здесь, а не в теме, чтобы бой
   выглядел одинаково при любой выбранной теме оформления.
   ------------------------------------------------------------------ */


/* Вид монстра по его имени. Имён в базе 628, рисовать каждому свой арт
   нереально, поэтому монстры разбиты на виды по ключевому слову. */
function mob_vid($name)
{
	$n = ' ' . strtolower($name) . ' ';
	$karta = array(
		'werewolf' => 'wolf',  'wolf'    => 'wolf',   'hound'   => 'wolf',
		'warg'     => 'wolf',  'fox'     => 'wolf',   'lycan'   => 'wolf',
		'spider'   => 'spider','arachnid'=> 'spider', 'tarantula'=> 'spider',
		'scavenger'=> 'spider','bug'     => 'spider', 'beetle'  => 'spider',
		'chest'    => 'chest', 'treasure'=> 'chest',  'box'     => 'chest',
		'dragon'   => 'dragon','wyvern'  => 'dragon', 'drake'   => 'dragon',
		'bomber'   => 'dragon','serpent' => 'dragon',
		'golem'    => 'golem', 'statue'  => 'golem',  'guardian'=> 'golem',
		'construct'=> 'golem', 'stone'   => 'golem',
		'skeleton' => 'undead','zombie'  => 'undead', 'undead'  => 'undead',
		'ghost'    => 'undead','wraith'  => 'undead', 'lich'    => 'undead',
		'spirit'   => 'undead','soul'    => 'undead', 'skull'   => 'undead',
		'bones'    => 'undead','corpse'  => 'undead', 'spectre' => 'undead',
		'orc'      => 'orc',   'turek'   => 'orc',    'mahum'   => 'orc',
		'kaboo'    => 'orc',   'goblin'  => 'orc',    'silenos' => 'orc',
		'maraku'   => 'orc',   'ragna'   => 'orc',    'taik'    => 'orc',
		'kasha'    => 'orc',   'lizardman'=> 'orc',   'ol '     => 'orc',
	);
	foreach ($karta as $slovo => $vid) {
		if (strpos($n, $slovo) !== false) { return $vid; }
	}
	return '';
}

/* Картинка монстра. Сначала ищем файл с именем самого монстра - так же,
   как движок хранит картинки вещей в shmot/. Значит, чтобы дать
   конкретному монстру уникальный арт, достаточно положить файл
   pic/mobs/<имя монстра>.png, ничего не программируя. Дальше идёт
   картинка вида, затем общая. */
function mob_art($mob)
{
	$baza   = 'pic/mobs/';
	$spisok = array();

	$imya = isset($mob['name']) ? trim($mob['name']) : '';
	if ($imya !== '') {
		$spisok[] = preg_replace('/[^A-Za-z0-9 _.-]/', '', $imya);
	}
	$vid = mob_vid($imya);
	if ($vid !== '') { $spisok[] = 'g_' . $vid; }
	if (isset($mob['tip']) && $mob['tip'] == 'boss') { $spisok[] = 'g_boss'; }
	$spisok[] = 'g_life';

	foreach ($spisok as $f) {
		if ($f === '') { continue; }
		foreach (array('.png', '.jpg', '.gif') as $r) {
			if (is_file($baza . $f . $r)) { return $baza . $f . $r; }
		}
	}
	return 'pic/mob.png';
}

/* Портрет игрока - тот же, что на странице персонажа. */
function boi_lico($udata)
{
	if (is_file('foto/' . $udata['usr'] . '.gif')) {
		return 'foto/' . $udata['usr'] . '.gif';
	}
	$lvl = intval($udata['lvl']);
	if     ($lvl < 20) { $st = 'NG'; }
	elseif ($lvl < 40) { $st = 'D';  }
	elseif ($lvl < 52) { $st = 'C';  }
	elseif ($lvl < 62) { $st = 'B';  }
	elseif ($lvl < 76) { $st = 'A';  }
	else               { $st = 'S';  }
	$kl = ($udata['klas'] == 'wizard') ? 'm' : 'f';
	return 'pic/avatar/' . $udata['storona'] . '/' . $kl . '/' . $udata['pol'] . '/' . $st . '.png';
}

function boi_dolya($est, $vsego)
{
	$vsego = max(1, intval($vsego));
	$d = round(intval($est) * 100 / $vsego);
	if ($d < 0)   { $d = 0; }
	if ($d > 100) { $d = 100; }
	return $d;
}

function boi_stili()
{
	echo '<style>';
	echo '.boi{position:relative;margin:0 0 8px;color:#d7d0c2;font:13px Tahoma,Arial,sans-serif}';
	echo '.boi a{text-decoration:none}';

	/* панель бойца */
	echo '.boi__bok{position:relative;display:flex;align-items:center;gap:7px;padding:6px;background:linear-gradient(to bottom,#2e2c25,#1d1c17);border:1px solid #5a4a33;border-radius:7px}';
	echo '.boi__bok--ja{border-color:#3f7a37}';
	echo '.boi__ava{flex:0 0 auto;width:52px;height:52px;border-radius:50%;overflow:hidden;background:#121009;border:2px solid #7a6243;box-shadow:0 0 8px rgba(0,0,0,.7)}';
	echo '.boi__bok--ja .boi__ava{border-color:#4e9a42}';
	echo '.boi__ava img{width:100%;height:100%;object-fit:cover;display:block}';
	echo '.boi__info{flex:1 1 auto;min-width:0}';

	echo '.boi__bar{position:relative;height:13px;background:#120f0b;border:1px solid #3a352c;border-radius:7px;overflow:hidden}';
	echo '.boi__bar i{display:block;height:100%;transition:width .45s ease}';
	echo '.boi__bar.vrag i{background:linear-gradient(to bottom,#ef4a3a,#8e1f16)}';
	echo '.boi__bar.ja i{background:linear-gradient(to bottom,#59d04a,#1f7a18)}';
	echo '.boi__bar b{position:absolute;left:0;right:0;top:0;line-height:13px;text-align:center;font-size:9.5px;font-weight:normal;color:#fff;text-shadow:0 1px 2px #000}';

	echo '.boi__cifry{display:flex;gap:4px;margin-top:5px}';
	echo '.boi__cifry span{flex:1 1 0;min-width:0;display:flex;align-items:center;justify-content:center;gap:3px;padding:3px 2px;font-size:11px;background:rgba(0,0,0,.35);border:1px solid #3a352c;border-radius:4px;white-space:nowrap;overflow:hidden}';
	echo '.boi__cifry em{font-style:normal;font-size:12px}';

	/* карточка с артом */
	echo '.boi__imya{margin:9px 0 6px;text-align:center;font-size:15px;font-weight:bold;color:#d2b47c;text-shadow:0 2px 4px #000}';
	echo '.boi__karta{position:relative;margin:0 auto;max-width:300px;padding:7px;background:linear-gradient(to bottom,#322e26,#22211b);border:2px solid #7a6243;border-radius:9px;box-shadow:inset 0 0 0 1px rgba(233,200,119,.2),0 4px 14px rgba(0,0,0,.6)}';
	echo '.boi__karta img.art{display:block;width:100%;height:auto;border-radius:5px}';
	echo '.boi__karta.bit{animation:boi_tryaska .32s}';
	echo '@keyframes boi_tryaska{0%,100%{transform:translateX(0)}20%{transform:translateX(-6px)}40%{transform:translateX(5px)}60%{transform:translateX(-3px)}80%{transform:translateX(2px)}}';

	/* круглая кнопка удара */
	echo '.boi__udar{position:absolute;left:50%;bottom:-20px;transform:translateX(-50%);width:62px;height:62px;border-radius:50%;background:radial-gradient(circle at 50% 35%,#c43a2c,#6d1710);border:3px solid #d2b47c;box-shadow:0 4px 12px rgba(0,0,0,.75),inset 0 0 14px rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;z-index:4;cursor:pointer}';
	echo '.boi__udar img{width:30px;height:30px;border-radius:3px}';
	echo '.boi__udar span{font-size:26px;line-height:1}';
	echo '.boi__udar:active{transform:translateX(-50%) scale(.93)}';
	echo '.boi__udar.zanyat{opacity:.45;pointer-events:none}';

	/* всплывающие цифры урона */
	echo '.boi__hit{position:absolute;left:0;right:0;top:0;bottom:0;pointer-events:none;overflow:visible;z-index:6}';
	echo '.boi__hit b{position:absolute;left:50%;top:45%;font-size:27px;font-weight:bold;white-space:nowrap;text-shadow:0 2px 5px #000,0 0 14px rgba(0,0,0,.9);animation:boi_vverh 1.15s ease-out forwards}';
	echo '.boi__hit b.po_vragu{color:#ffe08a}';
	echo '.boi__hit b.po_nam{color:#ff6a58;font-size:23px}';
	echo '.boi__hit b.promah{color:#c9c2ae;font-size:17px}';
	echo '.boi__hit b.lech{color:#7ce06a}';
	echo '@keyframes boi_vverh{0%{opacity:0;transform:translate(-50%,14px) scale(.5)}18%{opacity:1;transform:translate(-50%,0) scale(1.2)}34%{transform:translate(-50%,-8px) scale(1)}100%{opacity:0;transform:translate(-50%,-72px) scale(.9)}}';

	echo '.boi__nizh{margin-top:30px}';

	/* ряд умений: значок с полосой готовности под ним */
	echo '.boi__skily{display:flex;flex-wrap:wrap;gap:6px;margin:9px 0 0;padding:7px;background:rgba(0,0,0,.26);border:1px solid #3a352c;border-radius:6px}';
	echo '.sk{position:relative;display:block;width:46px;text-decoration:none}';
	echo '.sk__k{display:block;width:46px;height:46px;box-sizing:border-box;background:linear-gradient(to bottom,#3f3a30,#231f1a);border:1px solid #7a6243;border-radius:5px;overflow:hidden;display:flex;align-items:center;justify-content:center}';
	echo '.sk__k img{width:100%;height:100%;object-fit:cover;display:block}';
	echo '.sk__k em{font-style:normal;font-size:15px;font-weight:bold;color:#d2b47c}';
	echo '.sk__p{display:block;height:5px;margin-top:3px;background:#121009;border:1px solid #3a352c;border-radius:3px;overflow:hidden}';
	echo '.sk__p i{display:block;height:100%;width:100%;background:linear-gradient(to bottom,#d2b47c,#7a6243)}';
	echo '.sk.stynet .sk__k{filter:grayscale(.85) brightness(.55)}';
	echo '.sk.stynet .sk__p i{background:linear-gradient(to bottom,#6fa8dc,#2f6ea8)}';
	echo '.sk:not(.stynet) .sk__k{box-shadow:0 0 7px rgba(233,200,119,.45)}';
	echo '.sk:not(.stynet):active .sk__k{transform:scale(.93)}';
	echo '.boi__log{margin:8px 0 0;padding:6px 8px;min-height:18px;max-height:112px;overflow-y:auto;background:rgba(0,0,0,.3);border:1px solid #3a352c;border-radius:5px;font-size:11.5px;line-height:1.45}';
	echo '.boi__log div{padding:1px 0}';
	echo '.boi__log .k_user{color:#8fd97f}.boi__log .k_enemy{color:#ff7a68}.boi__log .k_system{color:#aaa396}';
	echo '.boi__itog{margin-top:8px;padding:8px;text-align:center;background:rgba(0,0,0,.35);border:1px solid #7a6243;border-radius:6px}';
	/* карточка итогов боя - по присланному макету */
	echo '.pobeda{position:fixed;inset:0;z-index:60;display:flex;align-items:center;justify-content:center;padding:14px;background:rgba(8,8,10,.78);animation:pob_vhod .25s ease-out}';
	echo '@keyframes pob_vhod{from{opacity:0}to{opacity:1}}';
	echo '.pobeda__k{position:relative;width:100%;max-width:320px;animation:pob_vsplyt .35s cubic-bezier(.2,1.5,.5,1)}';
	echo '@keyframes pob_vsplyt{from{transform:scale(.7);opacity:0}to{transform:scale(1);opacity:1}}';
	echo '.pobeda__lenta{position:relative;z-index:2;margin:0 -6px -12px;padding:9px 10px;text-align:center;font-size:20px;font-weight:bold;letter-spacing:2px;color:#fff3e2;text-shadow:0 2px 4px rgba(0,0,0,.8);background:linear-gradient(to bottom,#d14228,#8e1a10 60%,#6b1304);border:2px solid #2a1a12;border-radius:5px;box-shadow:inset 0 1px 0 rgba(255,170,130,.5),0 5px 14px rgba(0,0,0,.6)}';
	echo '.pobeda__lenta b{display:block;font-size:11px;font-weight:normal;letter-spacing:1px;color:#ffc9b4}';
	echo '.pobeda__telo{position:relative;padding:22px 14px 14px;text-align:center;background:#2d2922 url(theme/g/panel.png) repeat;border:12px solid transparent;border-image:url(theme/g/frame.png) 16 stretch;box-shadow:0 10px 26px rgba(0,0,0,.7)}';
	echo '.pobeda__glav{display:flex;align-items:center;justify-content:center;gap:8px;font-size:34px;font-weight:bold;color:#fff;text-shadow:0 3px 6px rgba(0,0,0,.85)}';
	echo '.pobeda__glav span{font-size:30px;color:#f0a93f;text-shadow:0 0 14px rgba(240,169,63,.8)}';
	echo '.pobeda__chego{margin-top:-2px;font-size:11px;letter-spacing:1px;color:#968f80}';
	echo '.pobeda__best{margin:7px 0 10px;font-size:12px;font-weight:bold;letter-spacing:1px;color:#d2b47c}';
	echo '.pobeda__nagr{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin:0 0 10px;padding:8px 6px;background:rgba(0,0,0,.4);border:1px solid #14120f;border-radius:5px;box-shadow:inset 0 2px 7px rgba(0,0,0,.7)}';
	echo '.pobeda__nagr i{display:flex;align-items:center;gap:4px;font-style:normal;font-size:14px;font-weight:bold;color:#efe6d4}';
	echo '.pobeda__nagr em{font-style:normal;font-size:17px}';
	echo '.pobeda__drop{margin:0 0 10px;font-size:11.5px;line-height:1.5;color:#b9b1a0}';
	echo '.pobeda__drop b{color:#74b84a}';
	echo '.pobeda__knop{display:flex;justify-content:center;gap:18px;margin-top:4px}';
	echo '.pobeda__knop a{display:block;width:62px;text-decoration:none;color:#b9b1a0;font-size:10px;line-height:1.3}';
	echo '.pobeda__knop u{display:flex;align-items:center;justify-content:center;width:54px;height:54px;margin:0 auto 4px;font-size:25px;text-decoration:none;color:#fff;border-radius:50%;border:3px solid #1b1710;box-shadow:inset 0 2px 0 rgba(255,255,255,.28),0 5px 12px rgba(0,0,0,.6)}';
	echo '.pobeda__knop .idti u{background:radial-gradient(circle at 50% 30%,#7fc24a,#3f7a1e)}';
	echo '.pobeda__knop .dom u{background:radial-gradient(circle at 50% 30%,#4a8fc2,#1f5584)}';
	echo '.pobeda__knop a:active u{transform:scale(.93)}';
	echo '@media (max-width:360px){.boi__karta{max-width:100%}.boi__ava{width:44px;height:44px}}';
	echo '</style>';
}

/* Верхняя панель - противник, его арт и кнопка удара. */
function boi_vrag($mob)
{
	$hp  = max(0, intval($mob['hp']));
	$all = max(1, intval($mob['hpall']));
	$d   = boi_dolya($hp, $all);

	echo '<div class="boi" id="boi">';

	echo '<div class="boi__bok" id="boi-vrag">';
	echo '<div class="boi__ava"><img src="' . htmlspecialchars(mob_art($mob)) . '" alt=""/></div>';
	echo '<div class="boi__info">';
	echo '<div class="boi__bar vrag"><i id="vrag-hp" style="width:' . $d . '%"></i>'
	   . '<b id="vrag-hp-txt">' . number_format($hp, 0, ',', ' ') . ' / ' . number_format($all, 0, ',', ' ') . '</b></div>';
	echo '<div class="boi__cifry">';
	echo '<span title="Физическая атака">&#9876;<em>' . intval($mob['patt']) . '</em></span>';
	echo '<span title="Физическая защита">&#128737;<em>' . intval($mob['pdef']) . '</em></span>';
	echo '<span title="Уровень">&#11088;<em>' . intval($mob['lvl']) . '</em></span>';
	echo '</div>';
	echo '</div></div>';

	echo '<div class="boi__imya">' . htmlspecialchars($mob['name']) . '</div>';

	echo '<div class="boi__karta" id="boi-karta">';
	echo '<img class="art" src="' . htmlspecialchars(mob_art($mob)) . '" alt="' . htmlspecialchars($mob['name']) . '"/>';
	echo '<div class="boi__hit" id="hit-vrag"></div>';
	echo '<a class="boi__udar" id="boi-udar" href="battle.php?mod=ataka&amp;udar=at" title="Атаковать">';
	if (is_file('pic/skils/att.jpg')) {
		echo '<img src="pic/skils/att.jpg" alt="Атаковать"/>';
	} else {
		echo '<span>&#9876;</span>';
	}
	echo '</a>';
	echo '</div>';
}

/* Нижняя панель - сам игрок. */
function boi_igrok($udata)
{
	$hp  = max(0, intval($udata['hp']));
	$all = max(1, intval($udata['hpall']));
	$mp  = max(0, intval($udata['mp']));
	$mpa = max(1, intval($udata['mpall']));

	echo '<div class="boi__nizh">';
	echo '<div class="boi__bok boi__bok--ja" id="boi-ja">';
	echo '<div class="boi__hit" id="hit-ja"></div>';
	echo '<div class="boi__ava"><img src="' . htmlspecialchars(boi_lico($udata)) . '" alt=""/></div>';
	echo '<div class="boi__info">';
	echo '<div class="boi__bar ja"><i id="ja-hp" style="width:' . boi_dolya($hp, $all) . '%"></i>'
	   . '<b id="ja-hp-txt">' . number_format($hp, 0, ',', ' ') . ' / ' . number_format($all, 0, ',', ' ') . '</b></div>';
	echo '<div class="boi__cifry">';
	echo '<span title="Физическая атака">&#9876;<em>' . intval($udata['patt']) . '</em></span>';
	echo '<span title="Физическая защита">&#128737;<em>' . intval($udata['pdef']) . '</em></span>';
	echo '<span title="Мана">&#128302;<em id="ja-mp-txt">' . $mp . ' / ' . $mpa . '</em></span>';
	echo '</div>';
	echo '</div></div>';
}

/* Значок умения. Откат показываем не числом секунд, а полосой под
   значком: она заполняется, и когда заполнилась - умение готово. */
function boi_skil($mag, $ost)
{
	$ost   = max(0, intval($ost));
	$gotov = ($ost <= 0);
	$dolya = $gotov ? 100 : round((BOI_OTKAT - min($ost, BOI_OTKAT)) * 100 / BOI_OTKAT);

	/* Подпись собираем бережно: у части умений колонки пустые, а на
	   PHP 8 обращение к отсутствующему ключу печатает предупреждение
	   прямо в страницу - в режиме ajax оно ломает ответ. */
	$sob = '';
	foreach (array('uron', 'plushp', 'mp', 'hp', 'plusmp') as $k) {
		if (isset($mag[$k])) { $sob .= $mag[$k]; }
	}
	$podpis = trim($sob);
	$imya   = isset($mag['name']) ? $mag['name'] : '';
	$kart   = 'pic/skils/' . $imya . '.jpg';

	echo '<a class="sk' . ($gotov ? '' : ' stynet') . '"'
	   . ' href="battle.php?mod=ataka&amp;udar=mag?' . intval($mag['id']) . '"'
	   . ' id="sk' . intval($mag['id']) . '"'
	   . ' data-ost="' . $ost . '"'
	   . ' title="' . htmlspecialchars($imya . ($podpis !== '' ? ' ' . $podpis : '')) . '">';
	echo '<span class="sk__k">';
	if (is_file($kart)) {
		echo '<img src="' . htmlspecialchars($kart) . '" alt="' . htmlspecialchars($imya) . '"/>';
	} else {
		echo '<em>' . htmlspecialchars(mb_substr($imya, 0, 2, 'UTF-8')) . '</em>';
	}
	echo '</span>';
	echo '<span class="sk__p"><i style="width:' . $dolya . '%"></i></span>';
	echo '</a>';
}

/* Карточка итогов боя. Показывается поверх страницы после победы -
   вместо прежней россыпи строк под трупом монстра.

   $d: exp, sp, money, gold, wins, mob, drop[], spoil, pit, luck */
function boi_itog($d)
{
	echo '<div class="pobeda" id="pobeda">';
	echo '<div class="pobeda__k">';
	echo '<div class="pobeda__lenta">ПОБЕДА<b>' . htmlspecialchars(isset($d['mob']) ? $d['mob'] : '') . '</b></div>';
	echo '<div class="pobeda__telo">';

	echo '<div class="pobeda__glav"><span>&#9733;</span>' . boi_chislo($d['exp']) . '</div>';
	echo '<div class="pobeda__chego">ОПЫТА</div>';
	if (!empty($d['wins'])) {
		echo '<div class="pobeda__best">ВСЕГО ПОБЕД: ' . boi_chislo($d['wins']) . '</div>';
	}

	echo '<div class="pobeda__nagr">';
	if (!empty($d['money'])) { echo '<i>&#128176;<em>' . boi_chislo($d['money']) . '</em></i>'; }
	if (!empty($d['sp']))    { echo '<i>&#128142;<em>' . boi_chislo($d['sp']) . '</em></i>'; }
	if (!empty($d['gold']))  { echo '<i>&#129689;<em>' . boi_chislo($d['gold']) . '</em></i>'; }
	if (!empty($d['luck']))  { echo '<i>&#127808;<em>' . boi_chislo($d['luck']) . '</em></i>'; }
	echo '</div>';

	$str = array();
	if (!empty($d['drop'])) {
		foreach ($d['drop'] as $v) {
			$str[] = 'Выпало: <b>' . htmlspecialchars($v['name']) . '</b>'
			       . ($v['kol'] > 1 ? ' &times;' . intval($v['kol']) : '');
		}
	}
	if (!empty($d['spoil'])) { $str[] = strip_tags($d['spoil'], '<b><br>'); }
	if (!empty($d['pit']))   { $str[] = htmlspecialchars($d['pit']['name']) . ': +' . boi_chislo($d['pit']['exp']) . ' опыта'; }
	if ($str) { echo '<div class="pobeda__drop">' . implode('<br/>', $str) . '</div>'; }

	echo '<div class="pobeda__knop">';
	echo '<a class="idti" href="okrestnosti.php?"><u>&#10142;</u>В окрестности</a>';
	echo '<a class="dom" href="to_gorod.php?"><u>&#127968;</u>В город</a>';
	echo '</div>';

	echo '</div></div></div>';
}

/* Числа в карточке - с пробелами между тысячами, без дробей. */
function boi_chislo($n)
{
	return number_format(floor($n), 0, ',', ' ');
}

/* Лог боя. Заодно запоминаем номер последней строки: скрипт попросит у
   сервера только то, что появится после неё. */
function boi_log()
{
	global $log;
	$posle  = 0;
	$stroki = array();
	$rl = mysql_query("SELECT id,text,kto FROM `log` WHERE `usr`='$log' and `place`='battle' ORDER BY `id` DESC LIMIT 8");
	while ($l = mysql_fetch_assoc($rl)) {
		$stroki[] = $l;
		if (intval($l['id']) > $posle) { $posle = intval($l['id']); }
	}
	echo '<div class="boi__log" id="boi-log">';
	foreach ($stroki as $l) {
		$k = ($l['kto'] == 'user' || $l['kto'] == 'enemy') ? $l['kto'] : 'system';
		echo '<div class="k_' . $k . '">' . $l['text'] . '</div>';
	}
	echo '</div>';
	$GLOBALS['boi_posle'] = $posle;

	echo '</div>';
	echo '</div>'; /* .boi */
}

/* Скрипт боя. Ходы уходят на сервер запросом, страница не перезагружается. */
function boi_skript($posle)
{
	$posle = intval($posle);
	$js = <<<'JS'
(function(){
var boi = document.getElementById('boi');
if(!boi){return;}
var posle   = POSLE_ID;
var idet    = false;
var knopka  = document.getElementById('boi-udar');
var karta   = document.getElementById('boi-karta');
var logbox  = document.getElementById('boi-log');

function cifra(gde, text, klass){
	var sloy = document.getElementById(gde);
	if(!sloy){return;}
	var b = document.createElement('b');
	b.className = klass;
	b.textContent = text;
	b.style.marginLeft = (Math.random()*70-35).toFixed(0) + 'px';
	sloy.appendChild(b);
	setTimeout(function(){ if(b.parentNode){ b.parentNode.removeChild(b); } }, 1300);
}

function polosa(id, txt, est, vsego, podpis){
	var i = document.getElementById(id), t = document.getElementById(txt);
	if(i){ i.style.width = Math.max(0, Math.min(100, Math.round(est*100/Math.max(1,vsego)))) + '%'; }
	if(t && podpis){ t.textContent = podpis; }
}

function chislo(n){ return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' '); }

/* Полоса готовности умения: заполняется за оставшиеся секунды, по
   окончании значок снова загорается. */
var OTKAT = OTKAT_SEK;
function styt(a, ost){
	if(!a){ return; }
	var p = a.querySelector('.sk__p i');
	if(!p){ return; }
	if(a.__t){ clearTimeout(a.__t); a.__t = 0; }
	if(ost <= 0){
		a.classList.remove('stynet');
		p.style.transition = 'none';
		p.style.width = '100%';
		return;
	}
	a.classList.add('stynet');
	var bylo = Math.max(0, Math.min(100, (OTKAT - ost) * 100 / OTKAT));
	p.style.transition = 'none';
	p.style.width = bylo + '%';
	void p.offsetWidth;
	p.style.transition = 'width ' + ost + 's linear';
	p.style.width = '100%';
	a.__t = setTimeout(function(){
		a.classList.remove('stynet');
		a.__t = 0;
	}, ost * 1000);
}

function skily(spisok){
	var vse = document.querySelectorAll('.sk');
	var est = {};
	for(var i=0;i<spisok.length;i++){ est['sk'+spisok[i].id] = spisok[i].ost; }
	for(var j=0;j<vse.length;j++){
		styt(vse[j], est[vse[j].id] ? est[vse[j].id] : 0);
	}
}

/* при загрузке страницы восстанавливаем недокрученные откаты */
(function(){
	var vse = document.querySelectorAll('.sk');
	for(var i=0;i<vse.length;i++){
		styt(vse[i], parseInt(vse[i].getAttribute('data-ost'), 10) || 0);
	}
})();

function stroka(kto, text){
	if(!logbox){return;}
	var d = document.createElement('div');
	d.className = 'k_' + (kto || 'system');
	d.innerHTML = text;
	logbox.insertBefore(d, logbox.firstChild);
	while(logbox.children.length > 30){ logbox.removeChild(logbox.lastChild); }
}

function razbor(zapisi){
	for(var i=0;i<zapisi.length;i++){
		var z = zapisi[i];
		if(z.id > posle){ posle = z.id; }
		var chistyi = z.text.replace(/<[^>]*>/g,'');
		stroka(z.kto, z.text);
		var m = chistyi.match(/-\s?(\d+)/);
		var p = chistyi.match(/\+\s?(\d+)\s*HP/i);
		if(z.kto === 'enemy'){
			if(m){ cifra('hit-ja', '-' + chislo(m[1]), 'po_nam'); }
			else if(/уклон|пригнул|блокир|увернул|промах|мимо/i.test(chistyi)){ cifra('hit-ja','мимо','promah'); }
		}else if(z.kto === 'user'){
			if(p){ cifra('hit-ja', '+' + chislo(p[1]), 'lech'); }
			else if(m){
				cifra('hit-vrag', '-' + chislo(m[1]), 'po_vragu');
				if(karta){ karta.classList.remove('bit'); void karta.offsetWidth; karta.classList.add('bit'); }
			}
			else if(/уклон|пригнул|блокир|увернул|промах|мимо/i.test(chistyi)){ cifra('hit-vrag','мимо','promah'); }
		}
	}
}

function konec(d){
	if(knopka){ knopka.classList.add('zanyat'); }
	/* карточка победы - это окно поверх страницы, ему место в body,
	   а не внутри панели боя */
	if(d.html && d.html.indexOf('pobeda__k') >= 0){
		var okno = document.createElement('div');
		okno.innerHTML = d.html;
		while(okno.firstChild){ document.body.appendChild(okno.firstChild); }
		return;
	}
	var mesto = document.createElement('div');
	mesto.className = 'boi__itog';
	mesto.innerHTML = d.html && d.html.replace(/<[^>]*>/g,'').trim() ? d.html : 'Бой окончен.';
	boi.appendChild(mesto);
	mesto.scrollIntoView({behavior:'smooth', block:'nearest'});
}

function hod(adres){
	if(idet){ return; }
	idet = true;
	if(knopka){ knopka.classList.add('zanyat'); }
	var skl = adres.indexOf('?') >= 0 ? '&' : '?';
	fetch(adres + skl + 'ajax=1&posle=' + posle, {credentials:'same-origin'})
	.then(function(r){ return r.json(); })
	.then(function(d){
		if(d.otkat){ OTKAT = d.otkat; }
		if(d.skily){ skily(d.skily); }
		if(d.log){ razbor(d.log); }
		if(d.mob){ polosa('vrag-hp','vrag-hp-txt', d.mob.hp, d.mob.hpall, chislo(d.mob.hp)+' / '+chislo(d.mob.hpall)); }
		if(d.usr){
			polosa('ja-hp','ja-hp-txt', d.usr.hp, d.usr.hpall, chislo(d.usr.hp)+' / '+chislo(d.usr.hpall));
			var mp = document.getElementById('ja-mp-txt');
			if(mp){ mp.textContent = d.usr.mp + ' / ' + d.usr.mpall; }
		}
		idet = false;
		if(d.konec === 'go'){
			if(knopka){ knopka.classList.remove('zanyat'); }
		}else if(d.konec === 'uhod'){
			location.href = 'okrestnosti.php?';
		}else{
			konec(d);
		}
	})
	.catch(function(){
		/* сеть отвалилась - уходим на обычную страницу, бой не теряется */
		idet = false;
		location.href = adres;
	});
}

/* Перехватываем удар и применение умений. Выход из боя и остальные
   ссылки работают как обычно, обычным переходом. */
document.addEventListener('click', function(e){
	var a = e.target && e.target.closest ? e.target.closest('a') : null;
	if(!a || !a.getAttribute){ return; }
	var h = a.getAttribute('href') || '';
	if(h.indexOf('mod=ataka') < 0){ return; }
	if(h.indexOf('udar=no') >= 0){ return; }
	e.preventDefault();
	if(a.classList && a.classList.contains('stynet')){ return; }
	hod(h);
});
})();
JS;
	/* fetch есть не везде: на совсем старых браузерах скрипт просто не
	   включается и бой работает по-старому, обычными переходами. */
	$js = str_replace('POSLE_ID', $posle, $js);
	$js = str_replace('OTKAT_SEK', BOI_OTKAT, $js);
	echo '<script>if(window.fetch&&document.querySelector){' . $js . '}</script>';
}
