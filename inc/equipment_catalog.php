<?php
defined('PROTECTOR') or die('Error: restricted access');

// Names are unique to this catalogue; existing administrator stock is untouched.
function equipment_catalog($winter = false) {
    if ($winter) return array(
        array('Зимний плащ странника','plash',0,35,18,12),
        array('Зимние штаны странника','pants',0,30,24,0),
        array('Морозный плащ','plash',20,70,35,22),
        array('Морозные штаны','pants',20,65,55,3),
        array('Плащ снежной бури','plash',40,110,62,35),
        array('Штаны снежной бури','pants',40,105,88,7),
        array('Шлем ледяного стража','golova',52,150,105,12),
        array('Доспех ледяного стража','body',52,220,285,15),
        array('Перчатки ледяного стража','ruki',52,120,74,8),
        array('Сапоги ледяного стража','nogi',52,120,74,8)
    );
    $grades = array(
        array(0,2500,16,9), array(20,120000,45,24), array(40,650000,75,40),
        array(52,1800000,105,55), array(62,3500000,135,70),
        array(76,6500000,165,85), array(91,14000000,200,105)
    );
    $out = array();
    foreach ($grades as $g) {
        list($level,$price,$def,$magic) = $g;
        $tag = array(0=>'NG',20=>'D',40=>'C',52=>'B',62=>'A',76=>'S',91=>'R')[$level];
        $out[] = array('Штаны стража '.$tag,'pants',$level,$price,$def,0);
        $out[] = array('Штаны следопыта '.$tag,'pants',$level,(int)($price*0.85),(int)($def*0.8),(int)($magic*0.2));
        $out[] = array('Плащ стража '.$tag,'plash',$level,$price,$magic,(int)($magic*0.5));
        $out[] = array('Плащ мистика '.$tag,'plash',$level,(int)($price*1.1),(int)($magic*0.6),$magic);
        $out[] = array('Шлем стража '.$tag,'golova',$level,(int)($price*1.2),(int)($def*1.1),0);
        $out[] = array('Перчатки стража '.$tag,'ruki',$level,(int)($price*0.7),(int)($def*0.65),0);
        $out[] = array('Сапоги стража '.$tag,'nogi',$level,(int)($price*0.7),(int)($def*0.65),0);
    }
    return $out;
}
function equipment_catalog_install($winter = false) {
    $table = $winter ? 'shop_ny' : 'shop';
    $catalog = equipment_catalog($winter);
    // Last record is the completion marker, so a partial installation retries.
    $marker = mysql_real_escape_string($catalog[count($catalog)-1][0]);
    $r = mysql_query("SELECT `id` FROM `$table` WHERE `name`='$marker' LIMIT 1");
    if (!$r) return false;
    if (mysql_num_rows($r)) return true;
    $lock = 'equipment_catalog_'.($winter ? 'ny' : 'basic');
    $r = mysql_query("SELECT GET_LOCK('$lock', 5) AS `acquired`");
    $row = $r ? mysql_fetch_assoc($r) : false;
    if (!$row || (int)$row['acquired'] !== 1) return false;
    $ok = true;
    foreach ($catalog as $item) {
        $name = mysql_real_escape_string($item[0]); $tip = mysql_real_escape_string($item[1]);
        $level = (int)$item[2]; $price = (int)$item[3]; $def = (int)$item[4]; $magic = (int)$item[5];
        $sql = "INSERT INTO `$table` (`city`,`tip`,`tip2`,`name`,`cena`,`patt`,`matt`,`pdef`,`mdef`,`time`,`nlvl`,`soul`,`spirit`) SELECT 'fornost','$tip','ps','$name',$price,0,0,$def,$magic,0,$level,0,0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `$table` WHERE `name`='$name')";
        if (!mysql_query($sql)) { $ok = false; break; }
    }
    mysql_query("SELECT RELEASE_LOCK('$lock')");
    return $ok;
}
