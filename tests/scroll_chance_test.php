<?php
define('PROTECTOR', 1);
require __DIR__.'/../inc/scroll_chance.php';
function check_scroll($ok, $message) { if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
$weapon = array(100,99,98,97,96,95,70,65,60,55,50,50);
$armor = array(100,95,90,85,80,75,70,65,60,55,50,50);
foreach ($weapon as $level => $chance) {
    $name = $level ? 'Меч*'.$level : 'Меч';
    check_scroll(scroll_success_chance('weapon', $name) === $chance, 'weapon level '.$level);
    check_scroll(scroll_success_chance('armor', $name) === $armor[$level], 'armor level '.$level);
}
$_SESSION = array('scroll_token'=>'secret');
$item = array('id'=>15, 'tip'=>'body', 'name'=>'<armor>*3');
$_SERVER['REQUEST_METHOD']='GET'; $_POST = array();
check_scroll(!scroll_confirmed(1, $item, 'armor', 'pdef'), 'GET never enchants');
ob_start(); scroll_show_confirmation(1, $item, 'armor', 'pdef', 85); $html = ob_get_clean();
check_scroll(strpos($html, 'Шанс поломки вещи: 15%') !== false, 'break chance displayed');
check_scroll(strpos($html, '&lt;armor&gt;*3') !== false && strpos($html, '<armor>') === false, 'name escaped');
$_SERVER['REQUEST_METHOD']='POST';
$_POST = array('token'=>'secret', 'item_signature'=>scroll_confirmation_signature(1, $item, 'armor', 'pdef', 'secret'));
check_scroll(!scroll_confirmed(1, array('id'=>15, 'tip'=>'body', 'name'=>'<armor>*4'), 'armor', 'pdef'), 'changed enchantment rejected');
check_scroll(!scroll_confirmed(1, $item, 'armor', 'mdef'), 'changed stat rejected');
check_scroll(!scroll_confirmed(2, $item, 'armor', 'pdef'), 'changed scroll rejected');
check_scroll(scroll_confirmed(1, $item, 'armor', 'pdef'), 'confirmed attempt');
check_scroll(!scroll_confirmed(1, $item, 'armor', 'pdef'), 'replay rejected');
echo "Scroll chance tests passed\n";
