<?php
define('PROTECTOR', 1);
require __DIR__.'/../inc/item_icons.php';
require __DIR__.'/../inc/equipment_catalog.php';
require __DIR__.'/../inc/season_pass.php';
function icons_check($ok,$msg) { if (!$ok) { echo "FAIL: $msg\n"; exit(1); } }
$catalog=json_decode(file_get_contents(__DIR__.'/../inc/item_icon_catalog.json'),true);
icons_check(is_array($catalog) && count($catalog)>600,'catalogue covers shipped items');
foreach ($catalog as $name=>$icon) icons_check(is_file(__DIR__.'/../theme/g/items/'.$icon.'.png'), 'missing icon for '.$name);
foreach (array_merge(equipment_catalog(false),equipment_catalog(true)) as $item) icons_check(isset($catalog[$item[0]]) && is_file(__DIR__.'/..'.item_icon_url($item[0],$item[1])), 'equipment '.$item[0]);
foreach (array('m','w') as $gender) foreach (season_kit($gender) as $part) icons_check(isset($catalog[$part[1]]) && strpos(item_icon_url($part[1],$part[0]),'winter-')!==false,'season '.$part[1]);
icons_check(item_icon_url('Неизвестный плащ*5','plash')==='/theme/g/items/plash.png','unknown equipment has slot fallback');
icons_check(item_icon_url('../unsafe','pants')==='/theme/g/items/pants.png','unsafe paths use fallback');
icons_check(item_icon_url('Морозный плащ','plash')==='/theme/g/items/winter-plash.png','winter icon mapping');
echo "Item icon tests passed\n";
