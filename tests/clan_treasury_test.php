<?php
define('PROTECTOR',1); require __DIR__.'/../inc/clan_treasury.php';
function ck($x,$m){if(!$x){fwrite(STDERR,"FAIL: $m\n");exit(1);}}
$clan=array('id'=>9,'aden'=>100,'treasury_pending_user'=>0,'lider'=>'Leader'); $users=array(1=>array('money'=>1000,'clan'=>'Leader','clan_deposit_amount'=>0,'clan_deposit_target'=>0,'clan_deposit_credited'=>0),2=>array('money'=>1000,'clan'=>'Leader','clan_deposit_amount'=>0,'clan_deposit_target'=>0,'clan_deposit_credited'=>0)); $affected=0;$failCredit=false;$failClear=false;$failMarker=false;$lockFailure=false;
function mysql_affected_rows(){return $GLOBALS['affected'];}
function mysql_fetch_assoc($r){return empty($r['rows'])?false:$r['rows'][0];}
function mysql_query($sql){
 global $clan,$users,$affected,$failCredit,$failClear,$failMarker,$lockFailure; $affected=0;
 if(strpos($sql,'SELECT GET_LOCK')===0) return array('rows'=>array(array('acquired'=>$lockFailure?0:1)));
 if(strpos($sql,'SELECT RELEASE_LOCK')===0) return true;
 if(strpos($sql,'SELECT `aden` FROM `clan`')===0) return array('rows'=>array($clan));
 if(strpos($sql,'SELECT `treasury_pending_user`')===0) return array('rows'=>array($clan));
 if(preg_match('/SELECT `clan_deposit_target`,`clan_deposit_amount`,`clan_deposit_credited` FROM `users` WHERE `id`=(\d+)/',$sql,$m)) return array('rows'=>isset($users[(int)$m[1]])?array($users[(int)$m[1]]):array());
 if(preg_match('/UPDATE `users` SET `money`=`money`-(\d+), `clan_deposit_amount`=\d+, `clan_deposit_target`=(\d+) WHERE `id`=(\d+)/',$sql,$m)) {
    $n=(int)$m[1];$cid=(int)$m[2];$u=(int)$m[3];
    if($cid===9 && $users[$u]['money'] >= $n && !$users[$u]['clan_deposit_target'] && $users[$u]['clan']===$clan['lider']) {$users[$u]['money']-=$n;$users[$u]['clan_deposit_amount']=$n;$users[$u]['clan_deposit_target']=$cid;$affected=1;}return true;
 }
 if(preg_match('/UPDATE `clan` SET `aden`=COALESCE\(`aden`,0\)\+(\d+),`treasury_pending_user`=(\d+)/',$sql,$m)) {
    if($failCredit)return false; if(!$clan['treasury_pending_user']) {$clan['aden']+=(int)$m[1];$clan['treasury_pending_user']=(int)$m[2];$affected=1;} return true;
 }
 if(preg_match('/UPDATE `users` SET `clan_deposit_credited`=1 WHERE `id`=(\d+)/',$sql,$m)) { $u=(int)$m[1]; if($users[$u]['clan_deposit_target']===9 && !$users[$u]['clan_deposit_credited']) {$users[$u]['clan_deposit_credited']=1;$affected=1;}return true; }
 if(preg_match('/UPDATE `users` SET `clan_deposit_target`=0,`clan_deposit_amount`=0,`clan_deposit_credited`=0 WHERE `id`=(\d+)/',$sql,$m)) {
    if($failClear)return false; $u=(int)$m[1]; if($users[$u]['clan_deposit_target']===9){$users[$u]['clan_deposit_target']=0;$users[$u]['clan_deposit_amount']=0;$users[$u]['clan_deposit_credited']=0;$affected=1;}return true;
 }
 if(strpos($sql,'UPDATE `clan` SET `treasury_pending_user`=0')===0) {if($failMarker)return false;$clan['treasury_pending_user']=0;$affected=1;return true;}
 throw new Exception($sql);
}
ck(clan_treasury_amount('0')===false && clan_treasury_amount('1.5')===false && clan_treasury_amount('1000000001')===false,'amount validation');
$lockFailure=true; ck(strpos(clan_treasury_deposit(1,9,'100'),'занята')!==false && $users[1]['money']===1000,'lock prevents transfer');$lockFailure=false;
ck(strpos(clan_treasury_deposit(1,9,'100'),'внесено')!==false && $users[1]['money']===900 && $clan['aden']===200,'successful transfer');
$users[1]['clan']='Elsewhere';ck(strpos(clan_treasury_deposit(1,9,'100'),'Недостаточно')!==false && $users[1]['money']===900 && $clan['aden']===200,'membership rechecked');$users[1]['clan']='Leader';
$failCredit=true;ck(strpos(clan_treasury_deposit(1,9,'100'),'ожидает')!==false && $users[1]['money']===800 && $clan['aden']===200 && $users[1]['clan_deposit_target']===9,'reservation survives credit error');
$failCredit=false;ck(clan_treasury_recover_user(1,9) && $clan['aden']===300 && $users[1]['money']===800,'resume after credit error');
$failClear=true;ck(strpos(clan_treasury_deposit(1,9,'100'),'ожидает')!==false && $clan['aden']===400 && $clan['treasury_pending_user']===0 && $users[1]['clan_deposit_credited']===1,'credited reservation survives failed clear');
$failClear=false;ck(clan_treasury_deposit(2,9,'50') && $clan['aden']===450 && !$clan['treasury_pending_user'],'another member can transfer after credit'); ck(clan_treasury_recover_user(1,9) && !$users[1]['clan_deposit_target'] && $clan['aden']===450,'credited reservation is cleared without double credit');
$failMarker=true;ck(strpos(clan_treasury_deposit(1,9,'100'),'ожидает')!==false && $clan['aden']===550 && $users[1]['clan_deposit_credited']===1 && $clan['treasury_pending_user']===1,'marker clear failure');
$failMarker=false;ck(clan_treasury_recover_user(1,9) && $clan['aden']===550 && !$clan['treasury_pending_user'],'retry cannot double credit');
$ui=file_get_contents(__DIR__.'/../clan_treasury.php');ck(strpos($ui,'hash_equals')!==false && strpos($ui,'method="post"')!==false,'csrf and POST');
$header=file_get_contents(__DIR__.'/../inc/zag.php');$a=strpos($header,'$reqac = mysql_query');$b=strpos($header,'/* Лишний SELECT',$a);$block=substr($header,$a,$b-$a);ck(strpos($block,"UPDATE users SET clan = ''")===false && strpos($block,'`rep`')===false,'academy graduation preserves membership');
echo "Clan treasury tests passed\n";
