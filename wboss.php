<?php
define('PROTECTOR', 1);

$headmod = 'wboss';
$textl = 'Мировой босс';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');
include_once($path.'inc/wboss.php');
$b = wboss_tek();
if (is_array($b)) wboss_takt($b);
$battle_view = is_array($b) && $b['status'] === 'on' && $b['hp'] > 0;
include($path.'inc/head.php');
include($path.'inc/zag.php');
if (!is_array($b)) {
	echo 'Мировой босс ещё не настроен.';
	include($path.'inc/down.php');
	exit;
}

$vesti = array();
if (isset($_GET['mod']) && $_GET['mod'] == 'udar') {
	$vesti = wboss_udar($log, $udata, $b);
}

$moi = wboss_moi($b, $log);

/* ------------------------------------------------------------------
   Оформление страницы. Всё своё, как и в бою: тема может быть любой.
   ------------------------------------------------------------------ */
echo '<style>';
echo '.wb{margin:0 0 10px;color:#d7d0c2;font:13px Tahoma,Arial,sans-serif}';
echo '.wb a{text-decoration:none}';
/* Портрет слева, имя и полоса справа: раскладка на float, чтобы
   она не рассыпалась на телефонах без flex. */
echo '.wb__verh{display:flex;align-items:center;overflow:hidden;padding:7px;background:#2d2922 url(theme/g/panel.png) repeat;border:1px solid #14120f;border-radius:6px;box-shadow:inset 0 0 0 1px rgba(122,98,67,.5)}';
echo '.wb__znak{float:left;flex:0 0 auto;width:52px;height:52px;margin-right:9px;border-radius:5px;overflow:hidden;border:2px solid #7a6243;background:#15130f}';
echo '.wb__znak img{width:100%;height:100%;object-fit:cover;display:block}';
echo '.wb__zag{flex:1 1 auto;min-width:0;overflow:hidden}';
echo '.wb__imya{font-size:14px;font-weight:bold;letter-spacing:1px;color:#f0dcae;text-transform:uppercase;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}';
echo '.wb__pol{position:relative;height:16px;margin-top:5px;background:#120f0b;border:1px solid #14120f;border-radius:8px;overflow:hidden}';
echo '.wb__pol i{display:block;height:100%;background:linear-gradient(to bottom,#ff6a44,#c0301a 55%,#6b1304);transition:width .4s}';
echo '.wb__pol b{position:absolute;inset:0;font-size:10px;line-height:16px;text-align:center;color:#fff;text-shadow:0 1px 2px #000;font-weight:normal}';
echo '.wb__art{position:relative;margin:10px 0 0;padding:6px;background:#2d2922 url(theme/g/panel.png) repeat;border:12px solid transparent;border-image:url(theme/g/frame.png) 16 stretch}';
echo '.wb__art img{display:block;width:100%;height:clamp(100px,24vh,180px);object-fit:contain;object-position:center;border-radius:4px}';
echo '.wb__art.bit{animation:wb_tryaska .32s}';
echo '@keyframes wb_tryaska{0%,100%{transform:translateX(0)}25%{transform:translateX(-7px)}50%{transform:translateX(6px)}75%{transform:translateX(-3px)}}';
echo '.wb__udar img{width:30px;height:30px}';
	echo '.wb__pred img,.wb__sila img{width:14px;height:14px;vertical-align:-2px}';
	echo '.wb__udar{display:flex;align-items:center;justify-content:center;width:74px;height:74px;margin:-34px auto 0;position:relative;z-index:3;font-size:32px;color:#fff;background:radial-gradient(circle at 50% 32%,#d14228,#6b1304);border:3px solid #e0b877;border-radius:12px;box-shadow:0 6px 16px rgba(0,0,0,.7),inset 0 2px 0 rgba(255,170,130,.4)}';
echo '.wb__udar:active{transform:scale(.94)}';
echo '.wb__udar.net{filter:grayscale(.8) brightness(.6);pointer-events:none}';
echo '.wb__niz{margin-top:14px;padding:9px;background:#2d2922 url(theme/g/panel.png) repeat;border:1px solid #14120f;border-radius:6px;box-shadow:inset 0 0 0 1px rgba(122,98,67,.5)}';
echo '.wb__ja{position:relative;height:16px;background:#120f0b;border:1px solid #14120f;border-radius:8px;overflow:hidden}';
echo '.wb__ja i{display:block;height:100%;background:linear-gradient(to bottom,#74b84a,#4f8a2e 55%,#33601c)}';
echo '.wb__ja b{position:absolute;inset:0;font-size:10px;line-height:16px;text-align:center;color:#fff;text-shadow:0 1px 2px #000;font-weight:normal}';
echo '.wb__pred{margin:7px 0 0;font-size:11.5px;color:#d9a05a}';
echo '.wb__pred b{color:#ff7a5e}';
echo '.wb__sila{display:flex;align-items:center;justify-content:space-between;overflow:hidden;margin-top:6px;font-size:11.5px;color:#968f80}';
echo '.wb__sila span:first-child{float:left}.wb__sila span:last-child{float:right}';
echo '.wb__sila b{color:#f0dcae;font-size:13px}';
echo '.wb__vest{margin:10px 0 0;padding:8px 10px;background:rgba(0,0,0,.4);border:1px solid #14120f;border-left:3px solid #c0301a;border-radius:4px;font-size:12px;line-height:1.6}';
echo '.wb__top{margin-top:12px}';
echo '.wb__top table{width:100%;border-collapse:collapse}';
echo '.wb__top td{padding:4px 6px;font-size:12px;border-bottom:1px dotted rgba(210,180,124,.2)}';
echo '.wb__top td.m{width:26px;color:#968f80}';
echo '.wb__top td.u{text-align:right;color:#f0a93f;font-weight:bold}';
echo '.wb__top tr.ja td{color:#74b84a}';
echo '.wb__spit{margin:12px 0;padding:18px 12px;text-align:center;background:#2d2922 url(theme/g/panel.png) repeat;border:12px solid transparent;border-image:url(theme/g/frame.png) 16 stretch}';
echo '.wb__spit b{display:block;margin-bottom:6px;font-size:15px;color:#f0dcae}';
echo '.wb__chasy{font-size:26px;font-weight:bold;color:#ff7a5e;text-shadow:0 2px 5px #000}';
echo '</style>';

echo '<div class="wb">';

$dolyab = $b['hpall'] > 0 ? max(0, min(100, round($b['hp'] * 100 / $b['hpall']))) : 0;
$kart   = (!empty($b['pic']) && is_file($path . $b['pic'])) ? $b['pic'] : 'pic/mobs/g_boss.jpg';

echo '<div class="battle-health"><div class="wb__verh">';
echo '<div class="wb__znak"><img src="' . htmlspecialchars($kart) . '" alt=""/></div>';
echo '<div class="wb__zag">';
echo '<div class="wb__imya">' . htmlspecialchars($b['name']) . '</div>';
echo '<div class="wb__pol"><i style="width:' . $dolyab . '%"></i>';
echo '<b>' . wboss_kratko($b['hp']) . ' / ' . wboss_kratko($b['hpall']) . '</b></div>';
echo '</div></div>';
$dolyaj = $udata['hpall'] > 0 ? max(0, min(100, round($udata['hp'] * 100 / $udata['hpall']))) : 0;
echo '<div class="wb__hero-health"><b>Ваше здоровье</b><div class="wb__ja"><i style="width:' . $dolyaj . '%"></i><b>HP ' . wboss_kratko($udata['hp']) . ' / ' . wboss_kratko($udata['hpall']) . '</b></div></div></div>';

if ($b['status'] == 'on' && $b['hp'] > 0) {

	echo '<div class="wb__art" id="wb-art"><img src="' . htmlspecialchars($kart) . '" alt="' . htmlspecialchars($b['name']) . '"/></div>';

	$mogu = ($moi['sila'] >= 1 && $udata['hp'] > 0);
	echo '<a class="wb__udar battle-attack' . ($mogu ? '' : ' net') . '" href="wboss.php?mod=udar" title="Атаковать"><img src="/theme/g/ik_mech.png" alt=""/><span>Атака</span></a>';

	if ($vesti) {
		echo '<div class="wb__vest">' . implode('<br/>', $vesti) . '</div>';
	}

	echo '<div class="wb__niz">';
	echo '<div class="wb__pred"><img src="/theme/g/vosklic.png" alt=""/> Босс наносит примерно <b>' . intval($b['udar']) . '%</b> вашего здоровья за удар</div>';
	echo '<div class="wb__sila"><span>Боевая энергия</span><span><img src="/theme/g/ik_molniya.png" alt=""/> <b>' . intval($moi['sila']) . '</b> / ' . WBOSS_SILA . '</span></div>';
	if ($moi['sila'] < WBOSS_SILA) {
		echo '<div class="wb__sila"><span>Единица восстанавливается</span><span>' . (WBOSS_REGEN / 60) . ' мин</span></div>';
	}
	echo '<div class="wb__sila"><span>Ваш урон боссу</span><span><b>' . number_format($moi['uron'], 0, ',', ' ') . '</b></span></div>';
	echo '</div>';

} else {

	echo '<div class="wb__spit">';
	echo '<b>' . htmlspecialchars($b['name']) . ' повержен</b>';
	if (!empty($b['ubil'])) {
		echo '<div style="font-size:12px;color:#968f80">Добил: ' . htmlspecialchars($b['ubil']) . '</div>';
	}
	echo '<div style="margin-top:8px;font-size:11px;letter-spacing:1px;color:#968f80">ПОЯВИТСЯ ЧЕРЕЗ</div>';
	echo '<div class="wb__chasy">' . wboss_zhdat($b) . '</div>';
	echo '</div>';
	if ($vesti) {
		echo '<div class="wb__vest">' . implode('<br/>', $vesti) . '</div>';
	}
}

/* таблица вклада */
$top = wboss_top($b, 10);
if ($top) {
	echo '<div class="wb__top"><div class="zagolovok">Лучшие по урону</div><table>';
	$n = 0;
	foreach ($top as $u) {
		$n++;
		$ja = ($u['usr'] == $log) ? ' class="ja"' : '';
		echo '<tr' . $ja . '><td class="m">' . $n . '</td>';
		echo '<td>' . htmlspecialchars($u['usr']) . '</td>';
		echo '<td class="u">' . number_format($u['uron'], 0, ',', ' ') . '</td></tr>';
	}
	echo '</table></div>';
}

echo '<div class="silka" style="margin-top:10px">';
echo '<a href="gorod.php?">В город</a>';
echo '</div>';

echo '</div>';

/* лёгкая встряска арта после удара */
if (!empty($vesti)) {
	echo '<script>(function(){var a=document.getElementById("wb-art");'
	   . 'if(a){a.classList.add("bit");setTimeout(function(){a.classList.remove("bit");},400);}})();</script>';
}

include($path.'inc/down.php');
