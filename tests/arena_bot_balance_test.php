<?php
define('PROTECTOR', 1);
require __DIR__.'/../inc/arena_bots.php';
function balance_check($ok, $name) { if (!$ok) { fwrite(STDERR, "FAIL: $name\n"); exit(1); } }
balance_check(arena_bot_level_gap(30,80) === 50 && arena_bot_level_gap(80,30) === 0 && arena_bot_level_gap(10,500) === 50, 'bounded level gap');
balance_check(abs(arena_bot_damage_multiplier(30,80) - 0.20) < 0.00001 && arena_bot_damage_multiplier(30,30) === 1.0, 'level resistance');
balance_check(arena_bot_counter_damage(0, 1000, 30, 30, 100) === 80, 'same-level minimum counterattack');
balance_check(arena_bot_counter_damage(0, 1000, 30, 80, 100) === 210, 'high-level minimum counterattack');
balance_check(arena_bot_counter_damage(0, 1000, 30, 80, 85) === 179, 'counterattack variance');
balance_check(arena_bot_counter_damage(5000, 1000, 30, 80, 115) === 340, 'counterattack anti-one-shot cap');
$bot = arena_bot_stats(80, 'fighert');
$max_hit = (int)round(round($bot['hpall'] * .34) * arena_bot_damage_multiplier(30, 80));
$min_counter = arena_bot_counter_damage(0, 1000, 30, 80, 85);
balance_check(ceil($bot['hpall'] / $max_hit) >= 14 && ceil(1000 / $min_counter) <= 6, '30 vs 80 requires significantly longer than bot counterattacks');
$combat = file_get_contents(__DIR__.'/../okar.php');
$pvp = substr($combat, strpos($combat, "}elseif(\$_GET['k']=='ar')"), strpos($combat, "}elseif(\$_GET['k']=='bot')") - strpos($combat, "}elseif(\$_GET['k']=='ar')"));
balance_check(strpos($pvp, 'arena_bot_counter_damage') === false && strpos($pvp, 'bot_resistance') === false, 'player PvP unchanged');
echo "Arena bot balance tests passed\n";
