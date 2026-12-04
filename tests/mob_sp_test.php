<?php
define('PROTECTOR', 1);
$path = __DIR__.'/../';
require __DIR__.'/../inc/func.php';
function sp_check($ok, $message) { if (!$ok) { echo "FAIL: $message\n"; exit(1); } }
sp_check(nagrada_sp(0) === 0 && nagrada_sp(-10) === 0, 'zero and negative experience');
sp_check(nagrada_sp(100) === 5 && nagrada_sp(1000) === 44, 'SP is halved');
sp_check(nagrada_sp(1) === 1, 'minimum reward');
foreach (array(1, 10, 100, 1000, 100000, 10000000) as $exp) {
    $old = max(1, (int)round(min(pow($exp, .75)/2, $exp/10)));
    sp_check(nagrada_sp($exp) <= $old, 'reward must not increase');
}
echo "Mob SP tests passed\n";
