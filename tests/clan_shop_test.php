<?php
define('PROTECTOR',1); require __DIR__.'/../inc/clan_shop.php';
function check_shop($ok,$m) { if (!$ok) { fwrite(STDERR,"FAIL: $m\n"); exit(1); } }
$catalog=clan_shop_catalog(); check_shop(count($catalog)===147,'147 items');
foreach (array(0,20,40,52,62,76,91) as $level) foreach (array('weapon','golova','body','pants','plash','ruki','nogi','shit','amulet','kolco','rkolco','poyas','rpoyas') as $slot) {
    $matches=array_filter($catalog,function($v) use ($level,$slot) { return $v[3]===$level && $v[1]===$slot && $v[4]>0; });
    check_shop(count($matches)>0,"grade $level and $slot");
}
$state=array('id'=>4,'lider'=>'Leader','lvl'=>10,'aden'=>10,'shop_pending_order'=>0); $members=array('Leader','Member'); $orders=array(); $inventory=array(); $nextId=0; $affected=0; $failItem=false; $failMark=false; $failPayment=false; $failLock=false; $queries=array(); $catalogSeen=array(); $stock=array('id'=>7,'city'=>'fornost','tip'=>'pants','tip2'=>'ps','name'=>'Clan Pants','cena'=>3,'patt'=>0,'matt'=>0,'pdef'=>30,'mdef'=>2,'time'=>0,'nlvl'=>20,'soul'=>0,'spirit'=>0);
function mysql_real_escape_string($s){ return addslashes($s); }
function mysql_insert_id(){ return $GLOBALS['nextId']; }
function mysql_affected_rows(){ return $GLOBALS['affected']; }
function mysql_num_rows($r){ return count($r['rows']); }
function mysql_fetch_assoc($r){ return empty($r['rows']) ? false : $r['rows'][0]; }
function mysql_query($sql) {
 global $state,$members,$orders,$inventory,$nextId,$affected,$failItem,$failMark,$failPayment,$failLock,$queries,$stock,$catalogSeen;
 $queries[]=$sql; $affected=0;
 if (strpos($sql,'SELECT GET_LOCK')===0) return array('rows'=>array(array('acquired'=>$failLock ? 0 : 1)));
 if (strpos($sql,'SELECT RELEASE_LOCK')===0) return true;
 if (strpos($sql,'UPDATE `shop_clan` SET `cena`=CASE')===0) return true;
 if (preg_match("/SELECT `id` FROM `shop_clan` WHERE `name`='([^']+)'/",$sql,$m)) return array('rows'=>isset($catalogSeen[$m[1]]) ? array(array('id'=>1)) : array());
 if (preg_match("/INSERT INTO `shop_clan` .* SELECT 'fornost','[^']+','[^']+','([^']+)'/",$sql,$m)) { $catalogSeen[$m[1]]=true; return true; }
 if (strpos($sql,'SELECT `shop_pending_order`')===0) return array('rows'=>array($state));
 if (preg_match('/SELECT \* FROM `clan_shop_orders` WHERE `id`=([0-9]+)/',$sql,$m)) return array('rows'=>isset($orders[(int)$m[1]]) ? array($orders[(int)$m[1]]) : array());
 if (strpos($sql,'SELECT * FROM `shop_clan`')===0) return array('rows'=>strpos($sql,'`id`=7 ')!==false ? array($stock) : array());
 if (preg_match("/SELECT `usr` FROM `users` WHERE `usr`='([^']+)' AND `clan`='([^']+)'/",$sql,$m)) return array('rows'=>in_array($m[1],$members,true) && $m[2]===$state['lider'] ? array(array('usr'=>$m[1])) : array());
 if (preg_match("/INSERT INTO `clan_shop_orders` .* VALUES \\(4,'([^']+)','((?:\\\\\\\\.|[^'])*)',0\\)/",$sql,$m)) { $nextId++; $orders[$nextId]=array('id'=>$nextId,'clan_id'=>4,'recipient'=>$m[1],'item_data'=>stripslashes($m[2]),'delivered'=>0); return true; }
 if (strpos($sql,'UPDATE `clan` SET `aden`=COALESCE(`aden`,0)-')===0) {
    if ($failPayment) return false;
    preg_match("/`aden`=COALESCE\(`aden`,0\)-([0-9]+), `shop_pending_order`=([0-9]+).*`lider`='([^']+)'/",$sql,$m);
    $price=(int)$m[1]; $id=(int)$m[2];
    if ($m[3]===$state['lider'] && $state['lvl']>=10 && $state['aden'] >= $price && !$state['shop_pending_order'] && in_array($orders[$id]['recipient'],$members,true)) { $state['aden']-=$price; $state['shop_pending_order']=$id; $affected=1; }
    return true;
 }
 if (preg_match('/DELETE FROM `clan_shop_orders` WHERE `id`=([0-9]+)/',$sql,$m)) { unset($orders[(int)$m[1]]); return true; }
 if (preg_match("/SELECT `id` FROM `item` WHERE `clan_shop_award`='([^']+)'/",$sql,$m)) return array('rows'=>isset($inventory[$m[1]]) ? array(array('id'=>1)) : array());
 if (strpos($sql,'INSERT INTO `item`')===0) {
    if ($failItem) return false;
    preg_match("/'(clan-[0-9a-f]+)'\\)$/",$sql,$m); if (!$m) throw new Exception($sql); $inventory[$m[1]]=$sql; $affected=1; return true;
 }
 if (preg_match('/UPDATE `clan_shop_orders` SET `delivered`=1 WHERE `id`=([0-9]+)/',$sql,$m)) { if ($failMark) return false; $orders[(int)$m[1]]['delivered']=1; return true; }
 if (preg_match('/UPDATE `clan` SET `shop_pending_order`=0 WHERE `id`=4 AND `shop_pending_order`=([0-9]+)/',$sql,$m)) { if ($state['shop_pending_order']===(int)$m[1]) { $state['shop_pending_order']=0; $affected=1; } return true; }
 throw new Exception('Unexpected SQL '.$sql);
}
check_shop(clan_shop_install_catalog() && count($catalogSeen)===147,'catalogue installed'); $count=count($queries);
check_shop(clan_shop_install_catalog() && count($catalogSeen)===147,'idempotent catalogue');
check_shop(strpos(clan_shop_purchase(4,'Leader',7,'Outsider'),'не состоит')!==false && $state['aden']===10,'outsider rejected');
check_shop(strpos(clan_shop_purchase(4,'Deputy',7,'Member'),'не состоит')!==false && $state['aden']===10,'nonleader denied');
$failLock=true; check_shop(strpos(clan_shop_purchase(4,'Leader',7,'Member'),'выполняется')!==false && $state['aden']===10,'lock prevents competing purchase'); $failLock=false;
$failItem=true; check_shop(strpos(clan_shop_purchase(4,'Leader',7,'Member'),'ожидает')!==false && $state['aden']===7 && $state['shop_pending_order']>0,'debit creates durable pending order');
$failItem=false; $failMark=true; check_shop(!clan_shop_recover(4) && count($inventory)===1 && $state['aden']===7,'insert succeeded but marker failed');
$failMark=false; check_shop(clan_shop_recover(4) && count($inventory)===1 && $state['shop_pending_order']===0 && $state['aden']===7,'retry does not debit or duplicate');
check_shop(strpos(clan_shop_purchase(4,'Leader',7,'Member'),'завершена')!==false && $state['aden']===4 && count($inventory)===2,'second intentional purchase');
$state['aden']=0; check_shop(strpos(clan_shop_purchase(4,'Leader',7,'Member'),'Недостаточно')!==false && count($inventory)===2 && !$state['shop_pending_order'],'insufficient reputation');
$state['aden']=10; $state['lvl']=9; check_shop(strpos(clan_shop_purchase(4,'Leader',7,'Member'),'Недостаточно')!==false && $state['aden']===10,'level requirement in debit');
$page=file_get_contents(__DIR__.'/../clan_shop.php'); check_shop(strpos($page,'hash_equals')!==false && strpos($page,'shop_clan')!==false && strpos($page,'sell.php')===false,'csrf and correct catalogue');
echo "Clan shop tests passed\n";
