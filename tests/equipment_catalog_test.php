<?php
define('PROTECTOR', 1);
require __DIR__.'/../inc/equipment_catalog.php';
function check_catalog($ok, $message) { if (!$ok) { echo "FAIL: $message\n"; exit(1); } }
$seen = array(); $queries = array(); $fail = false;
function mysql_real_escape_string($s) { return addslashes($s); }
function mysql_num_rows($r) { return count($r['rows']); }
function mysql_fetch_assoc($r) { return empty($r['rows']) ? false : $r['rows'][0]; }
function mysql_query($sql) {
    global $seen, $queries, $fail;
    $queries[]=$sql;
    if (strpos($sql, 'SELECT GET_LOCK')===0) return array('rows'=>array(array('acquired'=>1)));
    if (strpos($sql, 'SELECT RELEASE_LOCK')===0) return true;
    if (preg_match("/SELECT `id` FROM `(shop|shop_ny)` WHERE `name`='([^']+)'/", $sql, $m)) return array('rows'=>isset($seen[$m[1]][$m[2]]) ? array(array('id'=>1)) : array());
    if (preg_match("/INSERT INTO `(shop|shop_ny)` .* SELECT 'fornost','[^']+','ps','([^']+)'/",$sql,$m)) {
        if ($fail) return false;
        $seen[$m[1]][$m[2]]=true; return true;
    }
    throw new Exception('Unexpected query '.$sql);
}
$catalog=equipment_catalog(false); $winter=equipment_catalog(true);
check_catalog(count($catalog)===49 && count($winter)===10, 'catalog sizes');
foreach (array(0,20,40,52,62,76,91) as $level) foreach (array('pants','plash') as $tip) {
    $matches=array_filter($catalog, function($item) use ($level,$tip) { return $item[1]===$tip && $item[2]===$level && $item[3]>0; });
    check_catalog(count($matches)>=2, "two $tip choices at $level");
}
check_catalog(equipment_catalog_install(false) && count($seen['shop'])===49, 'ordinary stock installed');
$before=count($queries); check_catalog(equipment_catalog_install(false) && count($queries)===$before+1, 'no repeated inserts');
$fail=true; check_catalog(!equipment_catalog_install(true), 'failed insert is reported');
$fail=false; check_catalog(equipment_catalog_install(true) && count($seen['shop_ny'])===10, 'winter stock can retry');
$shop=file_get_contents(__DIR__.'/../shop_ny.php');
check_catalog(strpos($shop, '`ig` >= $price')!==false && strpos($shop, 'hash_equals')!==false && strpos($shop, '`ig`=`ig`+$price')!==false, 'guarded purchase, csrf and refund');
check_catalog(strpos(file_get_contents(__DIR__.'/../gorod.php'), "gorod_stroka('shop_ny.php?'")!==false, 'winter shop accessible in city');
echo "Equipment catalog tests passed\n";
