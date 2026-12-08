<?php
define('PROTECTOR',1); require __DIR__.'/../inc/soulshot_purchase.php';
function check($x,$m){ if (!$x) {fwrite(STDERR,"FAIL: $m\n");exit(1);} }
$balance=10; $stack=null; $affected=0; $failInsert=false; $queries=array();
function mysql_real_escape_string($s){return addslashes($s);}
function mysql_fetch_assoc($r){return empty($r['rows']) ? false : $r['rows'][0];}
function mysql_affected_rows(){return $GLOBALS['affected'];}
function mysql_query($sql){
 global $balance,$stack,$affected,$failInsert,$queries; $queries[]=$sql; $affected=0;
 if (strpos($sql,'SELECT GET_LOCK')===0) return array('rows'=>array(array('acquired'=>1)));
 if (strpos($sql,'SELECT RELEASE_LOCK')===0) return true;
 if (strpos($sql,'SELECT * FROM `shopsoul`')===0) return array('rows'=>strpos($sql,'`id`=1 ')!==false ? array(array('cena'=>2,'nlvl'=>40)) : array());
 if (strpos($sql,'SELECT `white`,`black`')===0) return array('rows'=>array(array('white'=>0,'black'=>0)));
 if (strpos($sql,'SELECT `id`,`kol` FROM `soulshots`')===0) return array('rows'=>$stack===null ? array() : array(array('id'=>1,'kol'=>$stack)));
 if (preg_match('/SET `almaz`=`almaz`-([0-9]+)/',$sql,$m)) { $n=(int)$m[1]; if ($balance >= $n) { $balance-=$n; $affected=$n ? 1 : 0; } return true; }
 if (preg_match('/SET `almaz`=`almaz`\+([0-9]+)/',$sql,$m)) { $balance+=(int)$m[1];$affected=1;return true; }
 if (preg_match('/INSERT INTO `soulshots` .* VALUES \(\'Hero\',([0-9]+),1,40\)/',$sql,$m)) { if ($failInsert) return false; $stack=(int)$m[1]; $affected=1;return true; }
 if (preg_match('/SET `kol`=`kol`\+([0-9]+)/',$sql,$m)) { $stack+=(int)$m[1];$affected=1;return true; }
 throw new Exception($sql);
}
check(strpos(soulshot_purchase('Hero',1,'2','white'),'Куплено')!==false && $balance===6 && $stack===200,'new stack and payment');
check(strpos(soulshot_purchase('Hero',1,'1','white'),'Куплено')!==false && $balance===4 && $stack===300,'existing stack grows');
check(strpos(soulshot_purchase('Hero',1,'3','white'),'Не хватает')!==false && $balance===4 && $stack===300,'insufficient funds');
check(strpos(soulshot_purchase('Hero',1,'1.5','white'),'целое')!==false && $balance===4,'reject fractional');
$stack=null; $failInsert=true; check(strpos(soulshot_purchase('Hero',1,'1','white'),'возвращены')!==false && $balance===4 && $stack===null,'refund after failed delivery');
$inv=file_get_contents(__DIR__.'/../inventar.php'); $start=strpos($inv,"case 'soulshots':"); $end=strpos($inv,"case 'shot_off':",$start); $section=substr($inv,$start,$end-$start);
check(strpos($section,'AND `kol` > 0 ORDER BY `nlvl`')!==false && strpos($section,"`nlvl` ='\$magw[nlvl]'")===false,'show all purchased grades even without weapon');
check(strpos(file_get_contents(__DIR__.'/../shopsoul.php'),'hash_equals')!==false,'purchase csrf');
echo "Soulshot tests passed\n";
