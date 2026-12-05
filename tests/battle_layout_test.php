<?php
define('PROTECTOR', 1);
require __DIR__.'/../inc/battle_health.php';
function layout_check($ok, $msg) { if (!$ok) { fwrite(STDERR, "FAIL: $msg\n"); exit(1); } }
$hero = array('usr'=>'<Hero>', 'hp'=>50, 'hpall'=>100);
$enemy = array('hp'=>30, 'hpall'=>100);
ob_start(); battle_health_pair($hero, $enemy, '<Enemy>'); $html = ob_get_clean();
layout_check(strpos($html, 'battle-health') !== false && substr_count($html, 'battle-health__side') === 2, 'paired health panels');
layout_check(strpos($html, '&lt;Hero&gt;') !== false && strpos($html, '&lt;Enemy&gt;') !== false, 'escaped names');
layout_check(strpos($html, 'aria-valuenow="50"') !== false && strpos($html, 'aria-valuenow="30"') !== false, 'health values');
$css = file_get_contents(__DIR__.'/../theme/battle-layout.css');
layout_check(strpos($css, 'grid-template-columns:minmax(0,1fr) minmax(0,1fr)') !== false && strpos($css, '.battle-attack{position:fixed') !== false && strpos($css, '.hud__nazad{') !== false, 'common positions');
$boi = file_get_contents(__DIR__.'/../inc/boi_vid.php');
layout_check(strpos($boi, 'id="boi-udar"') !== false && strpos($boi, 'id="vrag-hp"') !== false && strpos($boi, 'id="ja-hp"') !== false, 'preserve combat ajax hooks');
$arena = file_get_contents(__DIR__.'/../arena_fight.php');
layout_check(strpos($arena, 'class="af__attack battle-attack"') !== false && strpos($arena, 'name="skill" value="0"') !== false, 'arena attack form');
layout_check(strpos($css, "url('/theme/g/back-attached.png')") !== false && strpos($css, 'width:40px!important;height:40px!important') !== false, 'attached back icon in HUD');
layout_check(strpos($css, 'body.battle-page .hud > :not(.hud__nazad){display:none!important}') !== false, 'combat HUD hidden except back');
$head = file_get_contents(__DIR__.'/../inc/head.php');
foreach (array('battle.php','arena_fight.php','fight.php','combat.php') as $page) layout_check(strpos($head, "'".$page."'") !== false, 'combat page '.$page);
$view = substr($boi, strpos($boi, 'function boi_vrag'), strpos($boi, '/* Значок умения.') - strpos($boi, 'function boi_vrag'));
layout_check(strpos($view, 'boi__cifry') === false && strpos($view, 'ja-mp-txt') === false, 'only HP in mob health panels');
layout_check(strpos($arena, " · MP ") === false, 'no MP in arena health panel');
echo "Battle layout tests passed\n";
