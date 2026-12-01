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

/* Портрет игрока берём общей функцией из inc/func.php. */
function boi_lico($udata)
{
	return lico_igroka($udata);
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
	echo '.boi__cifry img{width:14px;height:14px;flex:0 0 auto}';

	/* карточка с артом */
	echo '.boi__imya{margin:9px 0 6px;text-align:center;font-size:15px;font-weight:bold;color:#d2b47c;text-shadow:0 2px 4px #000}';
	echo '.boi__karta{position:relative;margin:0 auto;max-width:300px;padding:7px;background:linear-gradient(to bottom,#322e26,#22211b);border:2px solid #7a6243;border-radius:9px;box-shadow:inset 0 0 0 1px rgba(233,200,119,.2),0 4px 14px rgba(0,0,0,.6)}';
	echo '.boi__karta img.art{display:block;width:100%;height:auto;border-radius:5px}';
	echo '.boi__karta.bit{animation:boi_tryaska .32s}';
	echo '@keyframes boi_tryaska{0%,100%{transform:translateX(0)}20%{transform:translateX(-6px)}40%{transform:translateX(5px)}60%{transform:translateX(-3px)}80%{transform:translateX(2px)}}';

	/* пульт боя: всегда внизу экрана, прокрутка его не уносит */
	echo '.boi__pult{position:fixed;left:0;right:0;bottom:66px;z-index:35;box-sizing:border-box;display:flex;align-items:center;gap:8px;padding:7px 8px;background:url(/theme/g/lenta_tema.png) repeat;border-top:2px solid #7a6243;box-shadow:0 -6px 16px rgba(0,0,0,.65)}';
	echo '@media (min-width:560px){.boi__pult{left:50%;right:auto;width:540px;transform:translateX(-50%)}}';
	echo '.boi__udar{flex:0 0 auto;width:62px;height:62px;border-radius:50%;background:radial-gradient(circle at 50% 32%,#e2614c,#8e1f12 62%,#4e0c05);border:3px solid #d2b47c;box-shadow:0 4px 12px rgba(0,0,0,.75),inset 0 2px 10px rgba(255,190,150,.35);display:flex;align-items:center;justify-content:center;cursor:pointer}';
	echo '.boi__udar img{width:32px;height:32px}';
	echo '.boi__udar:active{transform:scale(.93)}';
	echo '.boi__udar.zanyat{opacity:.45;pointer-events:none}';

	/* всплывающие цифры урона */
	echo '.boi__hit{position:absolute;left:0;right:0;top:0;bottom:0;pointer-events:none;overflow:visible;z-index:6}';
	echo '.boi__hit b{position:absolute;left:50%;top:45%;font-size:27px;font-weight:bold;white-space:nowrap;text-shadow:0 2px 5px #000,0 0 14px rgba(0,0,0,.9);animation:boi_vverh 1.15s ease-out forwards}';
	echo '.boi__hit b.po_vragu{color:#ffe08a}';
	echo '.boi__hit b.po_nam{color:#ff6a58;font-size:23px}';
	echo '.boi__hit b.promah{color:#c9c2ae;font-size:17px}';
	echo '.boi__hit b.lech{color:#7ce06a}';
	echo '@keyframes boi_vverh{0%{opacity:0;transform:translate(-50%,14px) scale(.5)}18%{opacity:1;transform:translate(-50%,0) scale(1.2)}34%{transform:translate(-50%,-8px) scale(1)}100%{opacity:0;transform:translate(-50%,-72px) scale(.9)}}';

	echo '.boi__nizh{margin-top:10px}';

	/* ряд умений: значок с полосой готовности под ним */
	echo '.boi__skily{flex:1 1 auto;min-width:0;display:flex;gap:6px;overflow-x:auto;overflow-y:hidden;padding:2px 0 4px;-webkit-overflow-scrolling:touch}';
	echo '.boi__skily:empty{display:none}';
	echo '.boi__skily .sk{flex:0 0 auto}';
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
	/* карточка итогов боя - всё картинками из theme/g, без значков-символов */
	echo '.pobeda{position:fixed;left:0;top:0;right:0;bottom:0;z-index:60;display:flex;align-items:center;justify-content:center;padding:10px;background:rgba(10,7,5,.8);animation:pob_vhod .25s ease-out}';
	echo '@keyframes pob_vhod{from{opacity:0}to{opacity:1}}';
	echo '.pobeda__k{position:relative;width:100%;max-width:320px;animation:pob_vsplyt .4s cubic-bezier(.2,1.45,.5,1)}';
	echo '@keyframes pob_vsplyt{from{transform:scale(.72);opacity:0}to{transform:scale(1);opacity:1}}';
	echo '.pobeda__verh{display:block;width:96%;height:auto;margin:0 auto -30px;position:relative;z-index:1}';
	echo '.pobeda__lenta{position:relative;z-index:3;height:54px;margin:0 -10px;padding:0 34px;display:flex;flex-direction:column;align-items:center;justify-content:center;background:url(theme/g/pob_lenta.png) no-repeat center;background-size:100% 100%}';
	echo '.pobeda__lenta span{font-size:19px;font-weight:bold;letter-spacing:2px;color:#fff;text-shadow:0 2px 0 #0a2b55,0 -2px 0 #0a2b55,2px 0 0 #0a2b55,-2px 0 0 #0a2b55,0 3px 5px rgba(0,0,0,.5)}';
	echo '.pobeda__lenta b{display:block;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:10px;font-weight:normal;letter-spacing:1px;color:#cfe8ff}';
	echo '.pobeda__telo{position:relative;z-index:2;margin-top:-8px;padding:22px 16px 16px;text-align:center;background:url(theme/g/pob_bumaga.png) repeat;border:24px solid transparent;border-image:url(theme/g/pob_ramka.png) 28 stretch;filter:drop-shadow(0 8px 18px rgba(0,0,0,.6))}';
	echo '.pobeda__vetka{position:absolute;bottom:2px;width:50px;height:101px;z-index:4;pointer-events:none}';
	echo '.pobeda__vetka.l{left:-16px}.pobeda__vetka.p{right:-16px}';
	echo '.pobeda__glav{display:flex;align-items:center;justify-content:center;gap:7px;font-size:30px;font-weight:bold;color:#fff;text-shadow:0 2px 0 #7a5424,0 -2px 0 #7a5424,2px 0 0 #7a5424,-2px 0 0 #7a5424,0 4px 6px rgba(90,60,20,.5)}';
	echo '.pobeda__glav img{width:38px;height:38px;flex:0 0 auto}';
	echo '.pobeda__chego{margin-top:1px;font-size:10px;letter-spacing:2px;color:#8a6b3a}';
	echo '.pobeda__best{margin:6px 0 11px;font-size:11px;font-weight:bold;letter-spacing:1px;color:#6e5128}';
	echo '.pobeda__nagr{margin:0 0 12px;padding:6px 9px;background:rgba(255,252,240,.42);border:1px solid #bda275;border-radius:8px;box-shadow:inset 0 2px 6px rgba(120,92,48,.3)}';
	echo '.pobeda__nagr div{display:flex;align-items:center;gap:7px;padding:4px 0;font-size:12px;color:#3f2d13;text-align:left}';
	echo '.pobeda__nagr div+div{border-top:1px solid rgba(146,117,70,.28)}';
	echo '.pobeda__nagr img{width:24px;height:24px;flex:0 0 auto}';
	echo '.pobeda__nagr b{flex:1 1 auto;min-width:0;font-weight:normal;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}';
	echo '.pobeda__nagr em{flex:0 0 auto;font-style:normal;font-weight:bold;color:#2f2008}';
	echo '.pobeda__knop{display:flex;justify-content:center;gap:24px;margin-top:2px}';
	echo '.pobeda__knop a{display:block;width:66px;text-decoration:none;color:#6e5128;font-size:10px;line-height:1.3}';
	echo '.pobeda__knop u{display:block;width:58px;height:58px;margin:0 auto 3px;text-decoration:none;background-repeat:no-repeat;background-position:center;background-size:100% 100%}';
	echo '.pobeda__knop .idti u{background-image:url(theme/g/pob_knopka_zel.png)}';
	echo '.pobeda__knop .dom u{background-image:url(theme/g/pob_knopka_sin.png)}';
	echo '.pobeda__knop a:active u{transform:scale(.92)}';
	echo 'body{padding-bottom:152px}';
	echo '@media (max-width:360px){.boi__karta{max-width:100%}.boi__ava{width:44px;height:44px}.boi__udar{width:56px;height:56px}}';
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
	echo '<span title="Физическая атака"><img src="/theme/g/ik_mech.png" alt=""/><em>' . intval($mob['patt']) . '</em></span>';
	echo '<span title="Физическая защита"><img src="/theme/g/ik_shit.png" alt=""/><em>' . intval($mob['pdef']) . '</em></span>';
	echo '<span title="Уровень"><img src="/theme/g/ik_zvezda.png" alt=""/><em>' . intval($mob['lvl']) . '</em></span>';
	echo '</div>';
	echo '</div></div>';

	echo '<div class="boi__imya">' . htmlspecialchars($mob['name']) . '</div>';

	echo '<div class="boi__karta" id="boi-karta">';
	echo '<img class="art" src="' . htmlspecialchars(mob_art($mob)) . '" alt="' . htmlspecialchars($mob['name']) . '"/>';
	echo '<div class="boi__hit" id="hit-vrag"></div>';
	echo '</div>';
}

/* Пульт боя. Висит внизу экрана и не уезжает при прокрутке: после
   удара не нужно искать кнопку, она всегда на месте. Внутрь пульта
   попадают значки умений, кнопку рисуем здесь же. */
function boi_pult_nach()
{
	echo '<div class="boi__pult"><div class="boi__skily" id="boi-skily">';
}

function boi_pult_kon()
{
	echo '</div>';
	echo '<a class="boi__udar" id="boi-udar" href="battle.php?mod=ataka&amp;udar=at" title="Атаковать">';
	echo '<img src="/theme/g/ik_mech.png" alt="Атаковать"/>';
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
	echo '<span title="Физическая атака"><img src="/theme/g/ik_mech.png" alt=""/><em>' . intval($udata['patt']) . '</em></span>';
	echo '<span title="Физическая защита"><img src="/theme/g/ik_shit.png" alt=""/><em>' . intval($udata['pdef']) . '</em></span>';
	echo '<span title="Мана"><img src="/theme/g/ik_kaplya.png" alt=""/><em id="ja-mp-txt">' . $mp . ' / ' . $mpa . '</em></span>';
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
	echo '<img class="pobeda__verh" src="theme/g/pob_korona.png" alt=""/>';
	echo '<div class="pobeda__lenta"><span>ПОБЕДА</span><b>'
	   . htmlspecialchars(isset($d['mob']) ? $d['mob'] : '') . '</b></div>';
	echo '<div class="pobeda__telo">';

	echo '<div class="pobeda__glav"><img src="theme/g/pob_zvezda.png" alt=""/>'
	   . boi_chislo($d['exp']) . '</div>';
	echo '<div class="pobeda__chego">ОПЫТА</div>';
	if (!empty($d['wins'])) {
		echo '<div class="pobeda__best">ВСЕГО ПОБЕД: ' . boi_chislo($d['wins']) . '</div>';
	}

	/* Перечисляем поимённо всё, что упало: значок, название, сколько. */
	$ryad = array();
	if (!empty($d['money'])) { $ryad[] = array('pob_moneta.png', 'Адена',         '&times;' . boi_chislo($d['money'])); }
	if (!empty($d['sp']))    { $ryad[] = array('pob_kamen.png',  'Очки умений',   '&times;' . boi_chislo($d['sp'])); }
	if (!empty($d['gold']))  { $ryad[] = array('pob_slitok.png', 'Золото',        '&times;' . boi_chislo($d['gold'])); }
	if (!empty($d['luck']))  { $ryad[] = array('pob_klever.png', 'Монета удачи',  '&times;' . boi_chislo($d['luck'])); }
	if (!empty($d['drop'])) {
		foreach ($d['drop'] as $v) {
			$ryad[] = array('pob_meshok.png', htmlspecialchars($v['name']),
			                $v['kol'] > 1 ? '&times;' . boi_chislo($v['kol']) : '&times;1');
		}
	}
	if (!empty($d['spoil'])) {
		$tx = trim(strip_tags(str_replace(array('<br/>', '<br>'), ' ', $d['spoil'])));
		if ($tx !== '') { $ryad[] = array('pob_meshok.png', htmlspecialchars($tx), ''); }
	}
	if (!empty($d['pit'])) {
		$ryad[] = array('pob_zvezda.png', htmlspecialchars($d['pit']['name']),
		                '+' . boi_chislo($d['pit']['exp']));
	}
	if ($ryad) {
		echo '<div class="pobeda__nagr">';
		foreach ($ryad as $r) {
			echo '<div><img src="theme/g/' . $r[0] . '" alt=""/><b>' . $r[1] . '</b>'
			   . ($r[2] !== '' ? '<em>' . $r[2] . '</em>' : '') . '</div>';
		}
		echo '</div>';
	}

	echo '<div class="pobeda__knop">';
	echo '<a class="idti" href="okrestnosti.php?"><u></u>В окрестности</a>';
	echo '<a class="dom" href="to_gorod.php?"><u></u>В город</a>';
	echo '</div>';

	echo '</div>';
	echo '<img class="pobeda__vetka l" src="theme/g/pob_vetka_l.png" alt=""/>';
	echo '<img class="pobeda__vetka p" src="theme/g/pob_vetka_p.png" alt=""/>';
	echo '</div></div>';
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
	/* бой кончился - пульт внизу больше не нужен */
	var pult = document.querySelector('.boi__pult');
	if(pult){ pult.style.display = 'none'; }
	document.body.style.paddingBottom = '70px';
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
	e.stopPropagation();
	if(a.classList && a.classList.contains('stynet')){ return; }
	if(a.classList && a.classList.contains('zanyat')){ return; }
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
