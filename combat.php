<?php
define('PROTECTOR', 1);

if($_GET['mod']=='ataka' or $_GET['mod']=='mag'){
$header=TRUE;
}else{
$textl='Битва';
}

$headmod = 'combat';//фикс. места
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include_once($path.'inc/clan_combat.php');
include_once($path.'inc/battle_health.php');
include($path.'inc/core.php');
include($path.'inc/head.php');
include($path.'inc/zag.php');
////////////////////////
$req = mysql_query("SELECT * FROM `arena` WHERE `usr` = '$log' LIMIT 1");
////////////////////////////
if (mysql_num_rows($req)==0){echo"Вы ненаходитесь в бою!";include($path.'inc/down.php');exit;}
$my = mysql_fetch_array($req);
$req = mysql_query("SELECT * FROM `arena` WHERE `usr` = '$my[enemy]' LIMIT 1");
$pk = mysql_fetch_array($req);
$req = mysql_query("SELECT * FROM `users` WHERE `usr` = '$my[enemy]' LIMIT 1");
$he = mysql_fetch_array($req);
function timer(){
global $log;
$time=time();
mysql_query("UPDATE `arena` SET `ltime` = '$time' WHERE `usr` = '$log'");
}
///////////////////////
function lose(){
global $log,$pas,$my,$pk,$he,$udata;

$time=time();
$losetime=$my['ltime']+300;

if(empty($pk['ltime'])){$pk['ltime']=9290842337;}
if($udata['hp']<=0 or $time>$losetime or $my['pk']=='lose'){
$nloses=$udata['arenaloses']+1;
if($he['hp']<=0 or ($pk['ltime']+300)<$time){
@ mysql_query("UPDATE arena SET pk = 'lose' WHERE usr = '$he[usr]'");
}else{
@ mysql_query("UPDATE arena SET pk = 'win' WHERE usr = '$he[usr]'");
}
mysql_query("UPDATE users SET arenaloses = '$nloses',hp='0' WHERE usr = '$log'");//пишем данные в плэера
mysql_query("UPDATE regenerator SET last = '$time' WHERE usr = '$log'");//сбиваем регенерацию
mysql_query("DELETE FROM `arena` WHERE usr='$log'");//чистим логи
mysql_query("DELETE FROM `log` WHERE usr='$log' and place='combat'");//чистим логи боя

mysql_query("UPDATE `mesto` SET `page` = '7',`loca` = 'city' WHERE `usr` = '$log'");//место в локах
echo"Вы проиграли бой на арене!<br/>";
echo"<a href=\"arena.php?\">Продолжить</a>";
include($path.'inc/down.php');
exit;
}
}
function win(){
global $log,$pas,$my,$pk,$he,$udata;

$time=time();
if(empty($pk['ltime'])){$pk['ltime']=0;}
if(($he['hp']<=0 or ($pk['ltime']+300)<$time or $my['pk']=='win') or (empty($pk['usr']) and $udata['hp']>0)){

$nwins=$udata['arenawins']+1;
if($udata['lvl']==0){$udata['lvl']=1;}

/* Два персонажа одного аккаунта могли бесконечно сдавать друг другу бои:
   начислялись и опыт, и адена, и ежедневное задание. Теперь такая победа
   идёт только в счётчик побед - как в okar.php. */
$svoj = (intval($he['account'])>0 and intval($he['account'])==intval($udata['account']));
$razryv = abs(intval($he['lvl'])-intval($udata['lvl']));
$chestno = (!$svoj and $razryv<=10);

/* Платили hpall/4 - около 900 опыта за бой с восьмидесятником, то есть
   меньше одного моба. Считаем от уровня побеждённого, но с потолком:
   арена не должна обгонять честный фарм. */
if($chestno){
$exp=round($he['hpall']*$he['lvl']/4);
$potolok=round(40*pow(max(1,$udata['lvl']),1.5)*$udata['lvl']);
if($exp>$potolok){$exp=$potolok;}
$money=round($he['lvl']*$udata['lvl']*5);
}else{
$exp=0;
$money=0;
}
$nexp=round($udata['exp']+$exp);
$nmoney=round($udata['money']+$money);

if($he['hp']<=0 or ($pk['ltime']+300)<$time){
@ mysql_query("UPDATE arena SET pk = 'lose' WHERE usr = '$pk[log]'");
}

mysql_query("UPDATE users SET arenawins = '$nwins',exp='$nexp',money='$nmoney' WHERE usr = '$log'");//пишем данные в плэера
if($chestno){
zad_plus_mnogo($log, array('arena' => 1, 'opyt' => $exp, 'dengi' => $money)); /* задания */
}
mysql_query("DELETE FROM `arena` WHERE usr='$log'");//чистим логи
mysql_query("DELETE FROM `log` WHERE usr='$log' and place='combat'");//чистим логи боя

$reqm = mysql_query("SELECT * FROM `mesto` WHERE `usr` = '$log' LIMIT 1");
$mm = mysql_fetch_array($reqm);
if(empty($mm['page'])){$mm['page']=7;}

echo"Вы победили в бою с $he[usr]!<br/>";
if($chestno){
echo"+$exp опыта<br/>";
if($money>0){
echo"+$money монет<br/>";}
}else{
echo"За эту победу награда не полагается.<br/>";
}

echo"<a href=\"arena.php?\">Продолжить</a>";

include($path.'inc/down.php');
exit;
}
}
function goboj(){
global $log,$pas,$my,$pk,$he,$udata;
$rand=rand(1000,9999);
$timer=time()+300;
if($my['xod']=='wait' and $pk['xod']=='not'){
echo'Противник не сделал хода!<br/>';
echo"<a href=\"combat.php?r=$rand\">Обновить</a>";
include($path.'inc/down.php');exit;
}elseif($my['xod']=='wait' and $pk['xod']=='wait'){
$heroBonuses = clan_combat_bonuses($udata);
$enemyBonuses = clan_combat_bonuses($he);
$heroStats = clan_apply_stats($udata, $heroBonuses);
$enemyStats = clan_apply_stats($he, $enemyBonuses);
////хз///////
// у каждого бойца свой бонус за зону удара, иначе второй затирал первого
$mybonus=1;$mykuda='в грудь';
if($my['udar']==1){$mybonus=1.25;$mykuda='в голову';}
if($my['udar']==2){$mybonus=1;$mykuda='в грудь';}
if($my['udar']==3){$mybonus=0.75;$mykuda='по ногам';}

$hebonus=1;$hekuda='в грудь';
if($pk['udar']==1){$hebonus=1.25;$hekuda='в голову';}
if($pk['udar']==2){$hebonus=1;$hekuda='в грудь';}
if($pk['udar']==3){$hebonus=0.75;$hekuda='по ногам';}
///////////////////
if($my['tip']=='mag'){
$bonus=$mybonus;$kuda=$mykuda;
$req = mysql_query("SELECT * FROM `mag` WHERE `id` = '$my[mag]' and `usr` = '$log' LIMIT 1");
$mag = mysql_fetch_array($req);

/* Значения на текущем уровне умения берёт skil_shag(): прямое
   обращение по номеру печатало предупреждение PHP 8 прямо в страницу,
   если цепочка оказывалась короче уровня. */
$uroven_skila=intval($mag['lvl']);
$mag['lvl']=$uroven_skila-1;
$mag['mp']=skil_shag($mag['mp'], $uroven_skila);
$mag['hp']=skil_shag($mag['hp'], $uroven_skila);
$mag['plushp']=skil_shag($mag['plushp'], $uroven_skila);
$mag['uron']=skil_shag($mag['uron'], $uroven_skila);

$uron=clan_skill_damage($mag['uron'], $udata, $heroBonuses);

// защита зависит от класса кастера, как и в бою с мобами
if ($udata['klas']=="wizard") {$hedef = $enemyStats['mdef'];} else {$hedef = $enemyStats['pdef'];}
$uron=$uron-$hedef;
if($uron<=0){$uron=0;}
$uron=round($uron*rand(85,115)/100);
$maxuron=max(1,round($he['hpall']*0.34));
if($uron>$maxuron){$uron=$maxuron;}
$newhp=$he['hp']-$uron;

mysql_query("UPDATE `users` SET `hp` = '$newhp' WHERE `usr` = '$pk[usr]'");
$newmp=$udata['mp']-$mag['mp'];
$newhp=$udata['hp']-$mag['hp']+$mag['plushp'];
mysql_query("UPDATE `users` SET `mp` = '$newmp',`hp` = '$newhp' WHERE `usr` = '$log'");

mysql_query("INSERT INTO log SET usr='$log',text='Ты используешь $mag[name] $pk[usr]! -$uron',kto='user',place='combat',timer='$timer'");
mysql_query("INSERT INTO log SET usr='$pk[usr]',text='$log использует $mag[name]! -$uron',kto='enemy',place='combat',timer='$timer'");
}else{
$bonus=$mybonus;$kuda=$mykuda;
if($my['udar']==$pk['block'] and $pk['tip']=='ataka'){
mysql_query("INSERT INTO log SET usr='$log',text='Ты бьёшь $kuda $pk[usr], но он блокировал!',kto='user',place='combat',timer='$timer'");
mysql_query("INSERT INTO log SET usr='$pk[usr]',text='$log бьёт тебя $kuda, но ты блокируешь!',kto='enemy',place='combat',timer='$timer'");

}else{

// колонок umin/umax/sila/prot в users нет - считаем по классу, как в бою с мобами
if ($udata['klas']=="wizard") {$uron = $heroStats['matt']; $heprotect = $enemyStats['mdef'];}
else {$uron = $heroStats['patt']; $heprotect = $enemyStats['pdef'];}

$uron=round($uron*$bonus);

$uron=$uron-$heprotect;
if($uron<=0){$uron=0;}
$uron=round($uron*rand(85,115)/100);
$maxuron=max(1,round($he['hpall']*0.34));
if($uron>$maxuron){$uron=$maxuron;}
$newhp=$he['hp']-$uron;
mysql_query("UPDATE `users` SET `hp` = '$newhp' WHERE `usr` = '$pk[usr]'");

mysql_query("INSERT INTO log SET usr='$log',text='Ты бьёшь $pk[usr] $kuda! -$uron',kto='user',place='combat',timer='$timer'");
mysql_query("INSERT INTO log SET usr='$pk[usr]',text='$log бьёт тебя $kuda! -$uron',kto='enemy',place='combat',timer='$timer'");
}
}
if($pk['tip']=='mag'){
$bonus=$hebonus;$kuda=$hekuda;
$req = mysql_query("SELECT * FROM `mag` WHERE `id` = '$pk[mag]' and `usr` = '$pk[usr]' LIMIT 1");
$mag = mysql_fetch_array($req);

/* Значения на текущем уровне умения берёт skil_shag(): прямое
   обращение по номеру печатало предупреждение PHP 8 прямо в страницу,
   если цепочка оказывалась короче уровня. */
$uroven_skila=intval($mag['lvl']);
$mag['lvl']=$uroven_skila-1;
$mag['mp']=skil_shag($mag['mp'], $uroven_skila);
$mag['hp']=skil_shag($mag['hp'], $uroven_skila);
$mag['plushp']=skil_shag($mag['plushp'], $uroven_skila);
$mag['uron']=skil_shag($mag['uron'], $uroven_skila);

$uron=clan_skill_damage($mag['uron'], $he, $enemyBonuses);

if ($he['klas']=="wizard") {$mydef = $heroStats['mdef'];} else {$mydef = $heroStats['pdef'];}
$uron=$uron-$mydef;
if($uron<=0){$uron=0;}
$uron=round($uron*rand(85,115)/100);
$maxuron=max(1,round($udata['hpall']*0.34));
if($uron>$maxuron){$uron=$maxuron;}
$newhp=$udata['hp']-$uron;
mysql_query("UPDATE `users` SET `hp` = '$newhp' WHERE `usr` = '$log'");
$newmp=$he['mp']-$mag['mp'];
$newhp=$he['hp']-$mag['hp']+$mag['plushp'];
mysql_query("UPDATE `users` SET `mp` = '$newmp',`hp` = '$newhp' WHERE `usr` = '$pk[usr]'");

mysql_query("INSERT INTO log SET usr='$pk[usr]',text='Ты используешь $mag[name] $log! -$uron',kto='user',place='combat',timer='$timer'");
mysql_query("INSERT INTO log SET usr='$log',text='$pk[usr] использует $mag[name]! -$uron',kto='enemy',place='combat',timer='$timer'");
}else{
$bonus=$hebonus;$kuda=$hekuda;
if($pk['udar']==$my['block'] and $my['tip']=='ataka'){
mysql_query("INSERT INTO log SET usr='$pk[usr]',text='Ты бьёшь $kuda $log, но он блокировал!',kto='user',place='combat',timer='$timer'");
mysql_query("INSERT INTO log SET usr='$log',text='$pk[usr] бьёт тебя $kuda, но ты блокируешь!',kto='enemy',place='combat',timer='$timer'");
}else{

if ($he['klas']=="wizard") {$uron = $enemyStats['matt']; $protect = $heroStats['mdef'];}
else {$uron = $enemyStats['patt']; $protect = $heroStats['pdef'];}

$uron=round($uron*$bonus);

$uron=$uron-$protect;
if($uron<=0){$uron=0;}
$uron=round($uron*rand(85,115)/100);
$maxuron=max(1,round($udata['hpall']*0.34));
if($uron>$maxuron){$uron=$maxuron;}
$newhp=$udata['hp']-$uron;

mysql_query("UPDATE `users` SET `hp` = '$newhp' WHERE `usr` = '$log'");

mysql_query("INSERT INTO log SET usr='$pk[usr]',text='Ты бьёшь $log $kuda! -$uron',kto='user',place='combat',timer='$timer'");
mysql_query("INSERT INTO log SET usr='$log',text='$pk[usr] бьёт тебя $kuda! -$uron',kto='enemy',place='combat',timer='$timer'");
}}
////////////////////конец хода
$time=time();
mysql_query("UPDATE `arena` SET `xod` = 'not',`ltime`='$time' WHERE `usr` = '$log'");
mysql_query("UPDATE `arena` SET `xod` = 'not',`ltime`='$time' WHERE `usr` = '$pk[usr]'");
echo'Ход окончен!<br/>';
echo"<a href=\"combat.php?r=$rand\">Продолжить</a>";
include($path.'inc/down.php');exit;
///////////////////////////////
}
}
function mein(){
global $log,$pas,$my,$pk,$he,$udata;
timer();
lose();
win();
goboj();
battle_health_pair($udata, $he, $he['usr']);
echo'<form action="combat.php?mod=ataka" method="post">';
echo '<table border="0" align="left">';

echo "
 <tr>
<td class=\"zagolovok\" width=\"50%\"><strong>Удар:</strong></td>
<td class=\"zagolovok\" width=\"50%\"><strong>Блок:</strong></td>
</tr>
<tr>
<td>
<select  name=\"udar\">
<option value=\"1\">Голова</option>
<option value=\"2\">Грудь</option>
<option value=\"3\">Ноги</option>
</select>
</td>
<td>
<select  name=\"block\">
<option value=\"1\">Голова</option>
<option value=\"2\">Грудь</option>
<option value=\"3\">Ноги</option>
</select>
</td>
</tr>
</table>
";

echo '<input class="button battle-attack" type="submit" value="Атака" /></form><br/>';

/* Здесь стоял LIMIT 1 - на арене показывалось ровно одно умение,
   сколько бы их ни было изучено. Берём все боевые; те, к которым не
   подходит оружие в руках, остаются в списке, но без ссылки. */
$reqi = mysql_query("SELECT * FROM `item` WHERE `usr` = '$log' and `tip`='weapon' and `image`='yes'");
$itm = mysql_fetch_array($reqi);
$ruka = isset($itm['ruka']) ? $itm['ruka'] : '';
$ma = mysql_query("SELECT * FROM `mag`
 WHERE `usr` = '$log'
   AND `activ` != 'no'
   AND `tip` NOT IN ('bafzash','bafzat','bafkrit','resp','bafat','bafhp','bafmp','spoil','spoilall')
 ORDER BY `id`");
if(mysql_num_rows($ma)>=1)
{
While($mag = mysql_fetch_array($ma))
{
$svoe = ($mag['tip']=='hp' or $mag['tip']=='hpot' or ruka_podhodit($mag['ruka'], $ruka));
/* Значения на текущем уровне умения берёт skil_shag(): прямое
   обращение по номеру печатало предупреждение PHP 8 прямо в страницу,
   если цепочка оказывалась короче уровня. */
$uroven_skila=intval($mag['lvl']);
$mag['lvl']=$uroven_skila-1;
$mag['mp']=skil_shag($mag['mp'], $uroven_skila);
$mag['hp']=skil_shag($mag['hp'], $uroven_skila);
$mag['plushp']=skil_shag($mag['plushp'], $uroven_skila);
$mag['uron']=skil_shag($mag['uron'], $uroven_skila);

if($svoe){
echo"<br/><a href=\"combat.php?mod=mag&amp;id=$mag[id]\">$mag[name]</a> ($mag[uron],$mag[mp],$mag[hp],$mag[plushp])";
}else{
echo"<br/><span style=\"color:#8c8272\">$mag[name] - ".skil_pochemu($mag['ruka'], $ruka)."</span>";
}
}
}else{
echo'<br/><b>Нет умений</b>';
}
log_msg($tlog='combat');
}
//////////
function ataka(){
global $log,$pas,$my,$pk,$udata,$_POST;

if($my['xod']=='wait'){
header ("Location: combat.php?");exit;
}
if(empty($_POST['udar']) or empty($_POST['block'])){
timer();
header ("Location: combat.php?");exit;
}

$time=time();

mysql_query("UPDATE `arena` SET `xod` = 'wait',`tip` = 'ataka',`ltime`='$time',`block`='$_POST[block]',`udar`='$_POST[udar]' WHERE `usr` = '$log'");

header ("Location: combat.php?");exit;
}
/////////////////
function mag(){
global $log,$pas,$my,$pk,$udata;
$timer=time()+300;
if($my['xod']=='wait'){
header ("Location: combat.php?");exit;
}
$req = mysql_query("SELECT * FROM `mag` WHERE `id` = '$_GET[id]' and `usr` = '$log' LIMIT 1");

if (mysql_num_rows($req)==0){
mysql_query("INSERT INTO log SET usr='$log',text='Нет такого умения!',kto='system',place='combat',timer='$timer'");
header ("Location: combat.php?");exit; 
}

$mag = mysql_fetch_array($req);

/* Та же проверка оружия, что и в списке умений: ссылку можно набрать
   руками, поэтому решает сервер, а не разметка. */
$reqi = mysql_query("SELECT * FROM `item` WHERE `usr` = '$log' and `tip`='weapon' and `image`='yes'");
$itm = mysql_fetch_array($reqi);
$vruke = isset($itm['ruka']) ? $itm['ruka'] : '';
if (!($mag['tip']=='hp' or $mag['tip']=='hpot' or ruka_podhodit($mag['ruka'], $vruke))) {
mysql_query("INSERT INTO log SET usr='$log',text='Оружие не подходит умению!',kto='system',place='combat',timer='$timer'");
header ("Location: combat.php?");exit;
}

/* Значения на текущем уровне умения берёт skil_shag(): прямое
   обращение по номеру печатало предупреждение PHP 8 прямо в страницу,
   если цепочка оказывалась короче уровня. */
$uroven_skila=intval($mag['lvl']);
$mag['lvl']=$uroven_skila-1;
$mag['mp']=skil_shag($mag['mp'], $uroven_skila);
$mag['hp']=skil_shag($mag['hp'], $uroven_skila);
$mag['plushp']=skil_shag($mag['plushp'], $uroven_skila);
$mag['uron']=skil_shag($mag['uron'], $uroven_skila);

if ($mag['hp']>=$udata['hp']){
mysql_query("INSERT INTO log SET usr='$log',text='Нехватает здоровья!',kto='system',place='combat',timer='$timer'");
header ("Location: combat.php?");exit; 
}

if ($mag['mp']>$udata['mp']){
mysql_query("INSERT INTO log SET usr='$log',text='Нехватает маны!',kto='system',place='combat',timer='$timer'");
header ("Location: combat.php?");exit; 
}

$time=time();

mysql_query("UPDATE `pk` SET 
        `xod` = 'wait',
        `tip` = 'mag',
        `ltime`='$time',
        `mag`='$_GET[id]' WHERE `usr` = '$log'");
        
header ("Location: combat.php?");exit; 
}
/////страница!!начало
if($_GET['mod']=='ataka'){
ataka();
}elseif($_GET['mod']=='mag' and $_GET['id']>'0'){
mag();
}else{
mein();
}
include($path.'inc/down.php');
?>
