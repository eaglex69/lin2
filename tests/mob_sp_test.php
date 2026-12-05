<?php
define('PROTECTOR', 1);
$path = __DIR__.'/../';
require __DIR__.'/../inc/func.php';
function sp_check($ok, $message) { if (!$ok) { echo "FAIL: $message\n"; exit(1); } }
sp_check(nagrada_sp(0) === 0 && nagrada_sp(-10) === 0, 'zero and negative experience');
sp_check(nagrada_sp(1) === 1 && nagrada_sp(100) === 1, 'positive experience earns at least one SP');
sp_check(nagrada_sp(1000) === 9 && nagrada_sp(10000) === 50, 'reduced rewards');
foreach (array(10, 100, 1000, 10000, 37000, 100000, 10000000) as $exp) {
    $previous = max(1, (int)round(min(pow($exp, .75)/2, $exp/10)/2));
    $now = nagrada_sp($exp);
    sp_check($now <= $previous, 'reward must not increase');
    sp_check(abs($now - $previous/5) <= 1, 'about five times less, except minimum');
    sp_check(nagrada_sp($exp / 2) <= $now, 'party share does not exceed solo reward');
}
$previous = max(1, (int)round(min(pow(37000,.75)/2,37000/10)/2));
sp_check($previous * 15 > 9500 && $previous * 15 < 10500, 'representative old fifteen wins');
sp_check(nagrada_sp(37000) * 15 < 2200, 'representative reduced fifteen wins');
$reward = file_get_contents(__DIR__.'/../inc/boi_nagrada.php');
sp_check(substr_count($reward, "nagrada_sp(\$mob['exp']/\$pat)") === 3 && strpos($reward, "nagrada_sp(\$mob['exp'] / \$pat)") !== false, 'both payout paths, party and display share formula');
$auto = file_get_contents(__DIR__.'/../avtoboi.php');
sp_check(strpos($auto, "inc/boi_nagrada.php") !== false && strpos($auto, "\$kotel['sp']    += \$itog['sp']") !== false, 'auto fight uses same calculation');
echo "Mob SP tests passed\n";
