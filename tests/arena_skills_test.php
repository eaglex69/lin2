<?php
/* php tests/arena_skills_test.php -- no database required */
define('PROTECTOR', 1);
$log = 'tester'; $affected = 1;
$skill = array('tip'=>'atack','ruka'=>'','lvl'=>1,'mp'=>'10','hp'=>'0','plushp'=>'0','uron'=>'20','time'=>0);
function mysql_query($q) { return $q; }
function mysql_fetch_assoc($q) { global $skill; return strpos($q, 'FROM `mag`') !== false ? $skill : array('ruka'=>''); }
function mysql_affected_rows() { global $affected; return $affected; }
function ruka_podhodit($a,$b) { return $a === '' || $a === $b; }
function skil_shag($a,$b) { return (int)$a; }
function skil_otkat($a,$b) { return 10; }
require dirname(__DIR__).'/inc/arena_skills.php';
function check_arena($ok, $message) { if (!$ok) { echo "FAIL: $message\n"; exit(1); } }
$p=array('id'=>1,'klas'=>'fighert','patt'=>100,'matt'=>50,'hp'=>100,'hpall'=>100,'mp'=>50,'mpall'=>50);
$e=array('hpall'=>120,'pdef'=>50,'mdef'=>50); $damage=7; $error='';
check_arena(arena_skill(0,$p,$e,$damage,$error) && $damage===7 && $p['mp']===50, 'basic attack');
check_arena(arena_skill(1,$p,$e,$damage,$error) && $p['mp']===40 && $damage>0 && $damage<=41, 'skill damage and cost');
$skill['time']=time()+10; $before=$p; check_arena(!arena_skill(1,$p,$e,$damage,$error) && $p===$before, 'cooldown');
$skill['time']=0; $skill['ruka']='bow'; check_arena(!arena_skill(1,$p,$e,$damage,$error) && $p===$before, 'weapon');
$skill['ruka']=''; $skill['mp']='100'; check_arena(!arena_skill(1,$p,$e,$damage,$error) && $p===$before, 'mana');
$skill['mp']='10'; $affected=0; check_arena(!arena_skill(1,$p,$e,$damage,$error) && $p===$before, 'cooldown race');
$affected=1; $damage=100; $player=$p;
check_arena(arena_skill(0,$player,$e,$damage,$error,0.2) && $damage===20, 'bot resistance applies to basic attacks');
$skill['tip']='hpot'; $skill['uron']='300'; $skill['mp']='0'; $player=array('id'=>1,'klas'=>'fighert','patt'=>100,'matt'=>50,'hp'=>40,'hpall'=>1000,'mp'=>50,'mpall'=>50); $enemy=array('hpall'=>1000,'pdef'=>0,'mdef'=>0); $damage=0;
check_arena(arena_skill(1,$player,$enemy,$damage,$error,0.2) && (int)($player['hp']-40)===(int)$damage, 'lifesteal scales with actual damage against bot');
echo "Arena skill tests passed\n";
