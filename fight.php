<?php
define('PROTECTOR', 1);

if(isset($_GET['mod']) && $_GET['mod']=='ataka'){
$header=TRUE;
}else{
$textl='Битва';
}

$headmod = 'fight';//фикс. места

include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include_once($path.'inc/battle_health.php');
include($path.'inc/core.php');
include($path.'inc/head.php');
include($path.'inc/zag.php');
$timer=time()+300;
// Одна форма соответствует одному ходу, включая обычную отправку без JS.
function castle_finish_page() {
    extract($GLOBALS, EXTR_SKIP);
    echo '</div><script src="/theme/castle-fight.js" defer></script>';
    include($path.'inc/down.php');
}
function castle_turn_done() {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(array('next' => 'fight.php'));
    } else { header('Location: fight.php?'); }
    exit;
}
echo '<div id="ajax-castle-fight">';

////////////////////////
$req = mysql_query("SELECT * FROM `tmp_zamok` WHERE `usr` = '$log' LIMIT 1");
////////////////////////////
if (mysql_num_rows($req)==0){echo"Вы ненаходитесь в бою!";castle_finish_page();exit;}
$m = mysql_fetch_array($req);
$req = mysql_query("SELECT * FROM `guards` WHERE `id` = '$m[mob]' LIMIT 1");
$mob = mysql_fetch_array($req);
$req = mysql_query("SELECT * FROM `pit` WHERE `usr` = '$log'");
$avto=mysql_num_rows($req);
if($avto==1){
$pit = mysql_fetch_array($req);
}
function timer(){
global $log;
$time=time();
mysql_query("UPDATE `tmp_zamok` SET `ltime` = '$time' WHERE `usr` = '$log'");
}
///////////////////////
function lose(){
global $log,$pas,$m,$pit,$mob,$udata;

$time=time();
$losetime=$m['ltime']+120;

if($udata['hp']<=0 or $time>$losetime){

$nloses=$udata['loses']+1;
if($mob['hp']<=0){
mysql_query("UPDATE `guards` SET `hp` = '0',`status`='off',`oponent`='$time' WHERE `id` = '$m[mob]'");
}else{
mysql_query("UPDATE `guards` SET `hp` = '$mob[hp]',`status`='on',`oponent`='not' WHERE `id` = '$m[mob]'");
}

mysql_query("UPDATE `mesto` SET `place` = 'gorod',`city` = '0' WHERE `usr` = '$log'");     

mysql_query("UPDATE users SET loses = '$nloses',hp='0' WHERE usr = '$log'");//пишем данные в плэера
mysql_query("UPDATE regenerator SET last = '$time' WHERE usr = '$log'");//сбиваем регенерацию
mysql_query("DELETE FROM `tmp_zamok` WHERE usr='$log'");//чистим логи
$time=time()+1200;

mysql_query("INSERT INTO
        `out` SET
        `usr` = '$log',
        `timeout` = '$time'");

//питы
if($pit['status']=='on'){
if($pit['hp']<=0){
mysql_query("UPDATE pit SET status = 'die' WHERE `usr` = '$log'");
}
}
echo"Вы проиграли бой!<br/>";
echo"<a href=\"pers.php?\">Продолжить</a>";
castle_finish_page();
exit;
}
}
function win(){
global $log,$pas,$m,$mob,$pit,$udata;

$time=time();

if($mob['hp']<=0){

$nwins=$udata['wins']+1;

/* За моба начисляется exp*уровень бойца, а страже платили плоскую сумму:
   на 83 уровне это 8 % от обычного фарма при большем запасе здоровья, и
   в замок просто не ходили. Считаем по той же формуле, что и за моба. */
if($udata['lvl']<=0){$udata['lvl']=1;}
$gexp=round($mob['exp']*$udata['lvl']);
$gmoney=round($mob['money']*(1+$udata['lvl']/12));
$nexp=$udata['exp']+$gexp;
//питы
if($pit['status']=='on'){
if($pit['hp']<=0){
mysql_query("UPDATE pit SET status = 'die' WHERE `usr` = '$log'");
}else{
$pexp=round($mob['exp']/2);
$pexp=$pit['exp']+$pexp;
mysql_query("UPDATE pit SET exp='$pexp' WHERE `usr` = '$log'");
}
}

$sm=rand(1,$mob['sm']);
if($sm==1){
$nmoney=$udata['money']+$gmoney;
}

mysql_query("UPDATE `guards` SET `hp` = '0',`status`='off',`oponent`='$time' WHERE `id` = '$m[mob]'");
zad_plus_mnogo($log, array(                                            /* задания: стражники */
	'guard' => 1,
	'opyt'  => $gexp,
	'dengi' => empty($nmoney) ? 0 : $gmoney,
));
if(!empty($nmoney)){
mysql_query("UPDATE users SET wins = '$nwins',exp='$nexp',money='$nmoney' WHERE usr = '$log'");//пишем данные в плэера
}else{
mysql_query("UPDATE users SET wins = '$nwins',exp='$nexp' WHERE usr = '$log'");
}
mysql_query("DELETE FROM `tmp_zamok` WHERE usr='$log'");//чистим логи

mysql_query("UPDATE regenerator SET last = '$time' WHERE usr = '$log'");//сбиваем регенерацию

echo"Вы победили в бою с $mob[name]!<br/>";
if(!empty($drop['name'])){
echo"Выпало: $drop[name]<br/>";
}
echo"+$gexp опыта<br/>";
if(!empty($nmoney)){
echo"+$gmoney монет<br/>";
}
if(!empty($pexp)){
echo"+$pexp опыта получил $pit[name]<br/>";
}
echo"<a href=\"zamok.php?\">Продолжить</a>";
castle_finish_page();
exit;
}
}
function pit(){
global $log,$pas,$pit,$udata;
if($pit['status']=='on'){
if($pit['hp']<=0){
mysql_query("UPDATE pit SET status = 'die' WHERE `usr` = '$log'");
}
}
}
function mein(){
global $log,$pas,$m,$pit,$mob,$udata;
timer();
lose();
win();
pit();
if(!empty($pit['id'])){
if($pit['status']=='on'){
echo"<b>$pit[name]:</b> ($pit[hp]/$pit[hpall])<br/>";
}}
battle_health_pair($udata, $mob, $mob['name']);
$token = function_exists('random_bytes') ? bin2hex(random_bytes(20)) : sha1(uniqid(mt_rand(), true) . session_id());
$_SESSION['castle_turn'] = array('usr' => $log, 'battle' => intval($m['id']), 'token' => $token);
echo "<form action='fight.php?mod=ataka' method='post'>";
echo '<input type="hidden" name="token" value="'.$token.'"/>';

echo "<b>Атака:</b><br/>
<select name=\"udar\">
<option value=\"1\">Голова</option>
<option value=\"2\">Туловище</option>
<option value=\"3\">Ноги</option>";
/* Список умений для боя со стражей. Постоянные усиления и спойл тут
   не применить - они только засоряли выпадающий список. Умения, к
   которым не подходит оружие в руках, остаются видимыми, но выбрать
   их нельзя: иначе игрок думает, что они пропали. */
$reqi = mysql_query("SELECT * FROM `item` WHERE `usr` = '$log' and `tip`='weapon' and `image`='yes'");
$itm = mysql_fetch_array($reqi);
$ruka = isset($itm['ruka']) ? $itm['ruka'] : '';
$req = mysql_query("SELECT * FROM `mag`
 WHERE `usr` = '$log'
   AND `activ` != 'no'
   AND `tip` NOT IN ('bafzash','bafzat','bafkrit','resp','bafat','bafhp','bafmp','spoil','spoilall')
 ORDER BY `id`");
if(mysql_num_rows($req)>=1)
{
While($mag = mysql_fetch_array($req))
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
echo"<option value=\"mag,$mag[id]\">$mag[name] ($mag[uron],$mag[mp],$mag[hp],$mag[plushp])</option>";
}else{
echo"<option value=\"mag,$mag[id]\" disabled=\"disabled\">$mag[name] - ".skil_pochemu($mag['ruka'], $ruka)."</option>";
}
}
}
echo"</select><br/>";
echo "<b>Защита:</b><br/>
<select name=\"block\">
<option value=\"1\">Голова</option>
<option value=\"2\">Туловище</option>
<option value=\"3\">Ноги</option>
</select><br/>";
echo "<input class='battle-attack' type='submit' value='Атака' /></form>";
log_msg($tlog='battle');
}
//////////
function ataka(){
global $log,$pas,$m,$pit,$timer,$mob,$udata;

//защита юзера рандом
$_POST['block']=rand(1,3);

//атака юзера рандом
 if ($udar=='at') {$udar=rand(1,5);}
///////////////////////////////////////////////////////////////////////////////


// если в клане то увеличуем параметры игрока
	if(!empty($udata['clan']))
{
$reqcla = mysql_query("SELECT * FROM `clan` where `lider`='$udata[clan]'");
$clan = mysql_fetch_array($reqcla);

$udata['patt']=$udata['patt']+($udata['patt']*($clan['patt']/100));
$udata['matt']=$udata['matt']+($udata['matt']*($clan['matt']/100));
$udata['pdef']=$udata['pdef']+($udata['pdef']*($clan['pdef']/100));
$udata['mdef']=$udata['mdef']+($udata['mdef']*($clan['mdef']/100));
}





////AI
$mudar=rand(1,3);
$mblock=rand(1,3);
////AI PITA
$pudar=rand(1,3);
$pblock=rand(1,3);
/////////////
$ud = explode(",",$_POST['udar']);
if($ud[0]=='mag'){
$req = mysql_query("SELECT * FROM `mag` WHERE `id` = '$ud[1]' and `usr` = '$log' LIMIT 1");
if (mysql_num_rows($req)==0){
mysql_query("INSERT INTO log SET usr='$log',text='Нет такого умения',kto='system',place='battle',timer='$timer'");
castle_turn_done();
}
$mag = mysql_fetch_array($req);

/* В списке неподходящее умение показано серым, но выбор в форме можно
   подделать - поэтому оружие сверяем ещё раз здесь, на сервере. */
$reqi = mysql_query("SELECT * FROM `item` WHERE `usr` = '$log' and `tip`='weapon' and `image`='yes'");
$itm = mysql_fetch_array($reqi);
$vruke = isset($itm['ruka']) ? $itm['ruka'] : '';
if (!($mag['tip']=='hp' or $mag['tip']=='hpot' or ruka_podhodit($mag['ruka'], $vruke))) {
mysql_query("INSERT INTO log SET usr='$log',text='Оружие не подходит умению',kto='system',place='battle',timer='$timer'");
castle_turn_done();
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
mysql_query("INSERT INTO log SET usr='$log',text='Нехватает здоровья',kto='system',place='battle',timer='$timer'");
castle_turn_done();
}

if ($mag['mp']>$udata['mp']){
mysql_query("INSERT INTO log SET usr='$log',text='Нехватает маны',kto='system',place='battle',timer='$timer'");
castle_turn_done();
}

$bonus=rand(1,25);


if ($udata['klas']=="wizard") {$uron = $udata['matt'];} // если маг, то маг атака работает
if ($udata['klas']=="fighert") {$uron = $udata['patt'];} // если воин, то физ атака работает



//if (empty($bonus) or $bonus == 0){$bonus = 1;} // если бонус равен 0 или нет значения то от равен 1

//$uron=$uron*$bonus;
//----------

if($udata['klas']=='wizard')	{ // если маг скил умножает атаку на 0,001 и плюсует её

	// коэффициент мага поднят так же, как в battle.php
	$uron2 = $mag['uron'] * 0.037 * $uron; // выщитуем маг урон
	$uron = $uron2 + $uron + $bonus;
								}else	{ // иначе когда воин просто скил плюс к урону
			
			$uron = $mag['uron'] + $uron + $bonus;
										}

$uron="".number_format($uron, 0, ',', "")."";


if ($udata['klas']=="wizard") {$mobdef = $mob['mdef'];} // защита маг
if ($udata['klas']=="fighert") {$mobdef = $mob['pdef'];} // защита физ

/* Защита моба вычиталась целиком, и если она была больше атаки, удар
   проходил ровно на 0 - такого моба нельзя было убить в принципе
   (у 93 % мобов 81-85 уровня защита выше любого оружия в лавке).
   Ставим тот же порог в четверть урона, что уже стоит на ударе моба
   по игроку. */
$uron=max(round($uron*0.25), $uron-$mobdef);

if($uron<=0){$uron=round(0,1);}
// разброс урона ±15% и анти-ваншот: один удар не может снять больше 34% HP моба
$uron=round($uron*rand(85,115)/100);
$maxuron=max(1,round($mob['hpall']*0.34));
if($uron>$maxuron){$uron=$maxuron;}
$newmob=$mob['hp']-$uron;

if ($udata['hp']>=$udata['hpall']){}else{
if ($mag['tip']=="hpot"){$mag['plushp'] = $uron*($mag['uron']/300);}
}
$newmp=$udata['mp']-$mag['mp'];
$newhp=$udata['hp']-$mag['hp']+$mag['plushp'];
mysql_query("UPDATE `users` SET `mp` = '$newmp',`hp` = '$newhp' WHERE `usr` = '$log'");

if ($mag['plushp']>0){$hp111="/ +$mag[plushp] HP ";}

mysql_query("INSERT INTO log SET usr='$log',text='$smskrit $mag[name] $kuda -$uron $hp111',kto='user',place='battle',timer='$timer'");

}else{
if($udar==0 or empty($udar)){$bonus=1.05;$kuda='в голову';}
if($udar==1){$bonus=1.05;$kuda='в голову';}
if($udar==2){$bonus=1.03;$kuda='по туловищу';}
if($udar==3){$bonus=1.00;$kuda='по ногам';}
if($udar==4){$bonus=1.01;$kuda='по рукам';}
if($udar==5){$bonus=1.02;$kuda='в плечо';}


if ($udata['klas']=="wizard") {$uron = $udata['matt'];} // если маг, то маг атака работает
if ($udata['klas']=="fighert") {$uron = $udata['patt'];} // если воин, то физ атака работает

if ($udata['klas']=="wizard") {$mobdef = $mob['mdef'];} // защита маг
if ($udata['klas']=="fighert") {$mobdef = $mob['pdef'];} // защита физ

/* Раньше удар не проходил вовсе, когда защита моба была выше атаки.
   По мобам 81-85 уровня это означало вечный бой в ноль. Теперь
   промах - случайность (10 %), а не глухая стена. */
if(rand(1,100) > 10) {

$uron=round($uron*$bonus);
/* Защита моба вычиталась целиком, и если она была больше атаки, удар
   проходил ровно на 0 - такого моба нельзя было убить в принципе
   (у 93 % мобов 81-85 уровня защита выше любого оружия в лавке).
   Ставим тот же порог в четверть урона, что уже стоит на ударе моба
   по игроку. */
$uron=max(round($uron*0.25), $uron-$mobdef);

if($uron<=0){$uron=round(0,1);}
// разброс урона ±15% и анти-ваншот: один удар не может снять больше 34% HP моба
$uron=round($uron*rand(85,115)/100);
$maxuron=max(1,round($mob['hpall']*0.34));
if($uron>$maxuron){$uron=$maxuron;}
$newmob=$mob['hp']-$uron;

$msg=rand(0,2);
if($msg=="0"){$sms="Ты бьёшь $mob[name] $kuda! -$uron";}
if($msg=="1"){$sms="Ты атакуешь $mob[name] $kuda! -$uron";}
if($msg=="2"){$sms="Ты бьёшь $mob[name] $kuda! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");

}else{
$newmob=$mob['hp'];

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] пригнулся от твоего удара!";}
if($msg=="1"){$sms="$mob[name] блокировал твой удар!";}
if($msg=="2"){$sms="$mob[name] увернулся от твоего удара!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");
}
}
//////////////////
///////////////////
if($mudar==1){$bonus=1.25;$kuda='в голову';}
if($mudar==2){$bonus=1;$kuda='по туловищу';}
if($mudar==3){$bonus=0.70;$kuda='по ногам';}


// у стражей нет колонок umin/umax/krit/lovk, а у игрока prot/pgolova/pbody/pnogi -
// старая формула давала rand(0,0) и страж всегда наносил ровно 0 урона
if ($udata['klas']=="wizard") {$uron = $mob['matt']; $protect = $udata['mdef'];} // маг атака против маг защиты
else {$uron = $mob['patt']; $protect = $udata['pdef'];} // физ атака против физ защиты

if($_POST['block']!=$mudar){

$uron=round($uron*$bonus);
$uron=$uron-$protect;
if($uron<=0){$uron=0;}
// разброс урона +-15% и анти-ваншот: один удар не больше 34% HP игрока
$uron=round($uron*rand(85,115)/100);
$maxuron=max(1,round($udata['hpall']*0.34));
if($uron>$maxuron){$uron=$maxuron;}
$newhp=$udata['hp']-$uron;

mysql_query("UPDATE `users` SET `hp` = '$newhp' WHERE `usr` = '$log'");

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] сильно бьёт $kuda! -$uron";}
if($msg=="1"){$sms="$mob[name] атакует $kuda! -$uron";}
if($msg=="2"){$sms="$mob[name] метко бьёт $kuda! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");

}else{
$msg=rand(0,2);
if($msg=="0"){$sms="Ты угнулся от удара!";}
if($msg=="1"){$sms="Ты блокировал удар!";}
if($msg=="2"){$sms="Ты увернулся от удара!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");
}
///////////////////////
//////////////////////////
if($pit['status']=='on'){
///////////////////////////
////////////////////////////

#********************************#
if($pit['lovk']<$mob['lovk']){
$ps_l=rand(1,100);
$pshans_lovk=round(($mob['lovk']-$pit['lovk'])*5);
}
#********************************#

if($pudar==1){$bonus=1.25;$kuda='в голову';}
if($pudar==2){$bonus=1;$kuda='по туловищу';}
if($pudar==3){$bonus=0.70;$kuda='по ногам';}
/////////////
if($pudar!=$mblock and ($pit['lovk']>=$pit['lovk'] or $ps_l>$pshans_lovk)){

if($pudar==1){$mprotect='pgolova';}
if($pudar==2){$mprotect='pbody';}
if($pudar==3){$mprotect='pnogi';}

$uron=rand($pit['umin'],$pit['umax'])+$pit['sila'];

$krit=rand(1,100);
if($krit<=$pit['krit']){

$makrit=rand(1,100);
if($makrit<=$mob['antikrit']){

$msg=rand(0,2);
if($msg=="0"){$sms="$pit[name] наносит крит-удар $kuda, но $mob[name] блокирует!";}
if($msg=="1"){$sms="$pit[name] бьёт крит-удар $kuda, но $mob[name] угинается!";}
if($msg=="2"){$sms="$pit[name] наносит крит-удар $kuda, но $mob[name] отпрыгивает!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");
}else{
$mno=round(($uron/100)*$pit['ukrit']);
$uron=$uron+$mno;
$uron=$uron-$mob[$mprotect];
$uron=round($uron*$bonus);
if($uron<=0){$uron=round(0,1);}
$newmob=$newmob-$uron;

mysql_query("UPDATE `guards` SET `hp` = '$newmob' WHERE `id` = '$m[mob]'");

$msg=rand(0,2);
if($msg=="0"){$sms="$pit[name] наносит крит-удар $kuda $mob[name]! -$uron";}
if($msg=="1"){$sms="$pit[name] бьёт крит-удар $kuda $mob[name]! -$uron";}
if($msg=="2"){$sms="$pit[name] наносит крит-удар $kuda $mob[name]! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");
}
}else{
$uron=$uron-$mob[$mprotect];
$uron=round($uron*$bonus);
if($uron<=0){$uron=round(0,1);}
$newmob=$newmob-$uron;

mysql_query("UPDATE `guards` SET `hp` = '$newmob' WHERE `id` = '$m[mob]'");

$msg=rand(0,2);
if($msg=="0"){$sms="$pit[name] бьёт $mob[name] $kuda! -$uron";}
if($msg=="1"){$sms="$pit[name] атакует $mob[name] $kuda! -$uron";}
if($msg=="2"){$sms="$pit[name] бьёт $mob[name] $kuda! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");
}
}else{
$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] угнулся от удара $pit[name]!";}
if($msg=="1"){$sms="$mob[name] блокировал удар $pit[name]!";}
if($msg=="2"){$sms="$mob[name] увернулся от удара $pit[name]!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");
}
//////////////////
///////////////////
if($mudar==1){$bonus=1.25;$kuda='в голову';}
if($mudar==2){$bonus=1;$kuda='по туловищу';}
if($mudar==3){$bonus=0.70;$kuda='по ногам';}

if($pblock!=$mudar){
/////protect//////////////////////////////
////////////////////////////////////////////////////////
//////////////////////////////////////////////////////
switch($mudar){
case '1':
$protect=round(($pit['prot']+$pro['golova']+$pro['weapon'])/3);
break;
case '2':
$protect=round(($pit['prot']+$pro['body']+$pro['weapon'])/3);
break;
case '3':
$protect=round(($pit['prot']+$pro['nogi']+$pro['weapon'])/3);
break;
}
//////////////////////////////////////////////////////
/////////////////////////////////////////////////////
//////////////////////////////////////////////////////
$uron=rand($mob['umin'],$mob['umax']);

$krit=rand(1,100);
if($krit<=$mob['krit']){

$makrit=rand(1,100);
if($makrit<=$pit['antikrit']){

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] наносит крит-удар $kuda, но $pit[name] блокирует!";}
if($msg=="1"){$sms="$mob[name] бьёть крит-удар $kuda, но $pit[name] угинается!";}
if($msg=="2"){$sms="$mob[name] наносит крит-удар $kuda, но $pit[name] отпрыгивает!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");

}else{
$mno=round(($uron/100)*$mob['ukrit']);
$uron=$uron+$mno;
$uron=$uron-$protect;
$uron=round($uron*$bonus);
if($uron<=0){$uron=round(0,1);}
$newhp=$pit['hp']-$uron;

mysql_query("UPDATE `pit` SET `hp` = '$newhp' WHERE `usr` = '$log'");

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] наносит крит-удар $kuda $pit[name]! -$uron";}
if($msg=="1"){$sms="$mob[name] бьёт крит-удар $kuda $pit[name]! -$uron";}
if($msg=="2"){$sms="$mob[name] наносит крит-удар $kuda $pit[name]! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");
}
}else{
$uron=$uron-$protect;
$uron=round($uron*$bonus);
if($uron<=0){$uron=round(0,1);}
$newhp=$pit['hp']-$uron;

mysql_query("UPDATE `pit` SET `hp` = '$newhp' WHERE `usr` = '$log'");

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] сильно бьёт $kuda $pit[name]! -$uron";}
if($msg=="1"){$sms="$mob[name] атакует $kuda $pit[name]! -$uron";}
if($msg=="2"){$sms="$mob[name] метко бьёт $kuda $pit[name]! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");
}
}else{
$msg=rand(0,2);
if($msg=="0"){$sms="$pit[name] угнулся от удара!";}
if($msg=="1"){$sms="$pit[name] блокировал удар!";}
if($msg=="2"){$sms="$pit[name] увернулся от удара!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");
}
}
mysql_query("UPDATE `guards` SET `hp` = '$newmob' WHERE `id` = '$m[mob]'");
/////////////////////////////////////////////////
castle_turn_done(); //в бой
}
/////страница!!начало
if(isset($_GET['mod']) && $_GET['mod']=='ataka'){
    $turn = isset($_SESSION['castle_turn']) ? $_SESSION['castle_turn'] : array();
    $valid = isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST'
        && isset($turn['usr'], $turn['battle'], $turn['token'], $_POST['token'], $_POST['udar'])
        && $turn['usr'] === $log && $turn['battle'] === intval($m['id'])
        && is_string($_POST['token']) && hash_equals($turn['token'], $_POST['token'])
        && is_string($_POST['udar']) && preg_match('/^(?:[123]|mag,[0-9]+)$/D', $_POST['udar']);
    if (!$valid) { castle_turn_done(); }
    unset($_SESSION['castle_turn']);
    ataka();
}else{
mein();
}
castle_finish_page();
?>
