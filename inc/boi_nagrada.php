<?php
defined('PROTECTOR') or die('Error: restricted access');
include_once(__DIR__.'/clan_progress.php');

/* ------------------------------------------------------------------
   Награда за убитого монстра.

   Раньше весь расчёт лежал внутри battle.php, и добраться до него
   могла только страница боя. Автобою нужны те же самые правила -
   опыт, адена, золото, очки умений, добыча, схемы, задания, клан,
   питомец, Coin of Luck, - поэтому расчёт переехал сюда, и обе
   страницы зовут один и тот же код.
   ------------------------------------------------------------------ */

/* ------------------------------------------------------------------
   Сила ударов. Раньше формулы жили прямо посреди battle.php; автобою
   нужны те же самые, а вторая копия разошлась бы с первой при первой
   же правке баланса.
   ------------------------------------------------------------------ */

/* Удар игрока по монстру. Четверть урона проходит всегда (иначе мобов
   с защитой выше атаки нельзя убить в принципе), разброс +-15%, и один
   удар не снимает больше трети здоровья монстра. */
function boi_uron_po_mobu($udata, $mob, $bonus = 1)
{
    $uron    = ($udata['klas'] == 'wizard') ? $udata['matt'] : $udata['patt'];
    $zashita = ($udata['klas'] == 'wizard') ? $mob['mdef']   : $mob['pdef'];

    $uron = round($uron * $bonus);
    $uron = max(round($uron * 0.25), $uron - $zashita);
    if ($uron <= 0) { $uron = 0; }
    $uron = round($uron * rand(85, 115) / 100);

    $potolok = max(1, round($mob['hpall'] * 0.34));
    if ($uron > $potolok) { $uron = $potolok; }
    return $uron;
}

/* Пробил ли монстр защиту - от этого зависит только текст в логе. */
function boi_probil_zashitu($udata, $mob, $bonus = 1)
{
    $uron    = ($udata['klas'] == 'wizard') ? $mob['matt'] : $mob['patt'];
    $zashita = ($udata['klas'] == 'wizard') ? $udata['mdef'] : $udata['pdef'];
    return (round($uron * $bonus) > $zashita);
}

/* Удар монстра по игроку. Та же четверть снизу и треть здоровья сверху. */
function boi_uron_po_igroku($udata, $mob, $bonus = 1)
{
    $uron    = ($udata['klas'] == 'wizard') ? $mob['matt'] : $mob['patt'];
    $zashita = ($udata['klas'] == 'wizard') ? $udata['mdef'] : $udata['pdef'];

    $uron    = round($uron * $bonus);
    $projdet = max(round($uron * 0.25), $uron - $zashita);
    $potolok = max(1, round($udata['hpall'] * 0.34));

    if ($uron > $zashita) {
        $uron = round($projdet + rand(0, 10));
        if ($uron <= 0) { $uron = rand(0, 10); }
    } else {
        $uron = max(1, round($projdet));
    }
    if ($uron > $potolok) { $uron = $potolok; }
    return $uron;
}

/* Рейты: опыт и адена растут с уровнем бойца, делятся на ресеты,
   умножаются на вип. Меняет $mob на месте - дальше считают уже
   готовые числа. */
function boi_rejty(&$mob, $udata, $log)
{
	$goldx = 1;
	if ($udata['lvl']<=0){$udata['lvl'] = 1;}
	$in_reit = mysql_query("SELECT reit FROM option_game WHERE id = '1' LIMIT 1");
	$reit =mysql_fetch_array ($in_reit);
	if ($reit['reit']=='off'){
	$upper=1;
	}else{
	$upper=2;
	}
	if($udata['res']==0) $koef=1;
	if($udata['res']==1) $koef=1.5;
	if($udata['res']>1) $koef=$udata['res'];
	$mob['exp']=($mob['exp']*$udata['lvl']*$upper)/$koef;

	/* Опыт умножался на уровень игрока, а деньги - нет. Из-за этого к 40
	   уровню на руках было около 58 000 аден при комплекте за 11 650 000.
	   Теперь адены тоже растут с уровнем бойца. */
	$mob['money']=round($mob['money']*(1+$udata['lvl']/12));

	if ($udata['money'] >= 100000000000){$mob['money'] = 0;}

	///////////////////////////////////////////////////////////////////////////////
	///////////////////////// 	Вип акаунты
	$reqvip = mysql_query("SELECT * FROM `vip` WHERE `usr` = '$log' LIMIT 1"); // проверяем есть ли вип акаунт у игрока
	$avto=mysql_num_rows($reqvip);
	if($avto==1){
	$vip = mysql_fetch_array($reqvip);
	$goldx = $vip['tip']/$koef;
	$mob['exp']=$mob['exp']*$vip['tip'];
	$mob['money']=($mob['money']+($mob['money']*$vip['tip']))/$koef; // делаем рейты аден
	}
	//
}

function timer($log){

$time=time();
mysql_query("UPDATE `tmp` SET `ltime` = '$time' WHERE `usr` = '$log'");
}
///////////////////////
/* $tiho - тот же режим автобоя: засчитываем поражение, но ничего не
   печатаем и не уходим со страницы. Возвращаем true, если боец пал. */
function lose($log,$pas,$m,$pit,$ass,$a,$mob,$udata,$tiho=false){

$time=time();
$losetime=$m['ltime']+600;

if($udata['hp']<=0 or $time>$losetime){

$nloses=$udata['loses']+1;
if($mob['hp']<=0){
mysql_query("UPDATE `mobs` SET `hp` = '0',`status`='off',`oponent`='$time' WHERE `id` = '$m[mob]'");
}else{
mysql_query("UPDATE `mobs` SET `hp` = '$mob[hp]',`status`='on',`oponent`='0' WHERE `id` = '$m[mob]'");
}




mysql_query("UPDATE users SET loses = '$nloses',hp='0' WHERE usr = '$log'");//пишем данные в плэера

mysql_query("UPDATE regenerator SET last = '$time' WHERE usr = '$log'");//сбиваем регенерацию

mysql_query("DELETE FROM `tmp` WHERE usr='$log'");//чистим логи

mysql_query("INSERT INTO log SET usr='$log',text='Вы проиграли бой с $mob[name]!',kto='system',place='battle',timer='$timer'"); // пишем что вы проиграли

//питомци
if($pit['status']=='on'){
if($pit['hp']<=0){
mysql_query("UPDATE pit SET status = 'die' WHERE `usr` = '$log'");
}
}
if ($tiho) { return true; }   /* автобой сам посчитает поражения */
echo"<font color=#990033><center><br/><b> Вы проиграли бой! </b></font><br/>";
echo '<hr>';
echo"<br/><div class=inoy><a href=\"res.php?\">Храм жизни...</a></center></div>";
boi_konec('proigral');
}
return false;
}
/* $tiho - режим автобоя: ничего не печатаем и никуда не уходим,
   а возвращаем набор итогов, чтобы вызывающий сложил их в общую
   таблицу. Обычный бой зовёт функцию без этого признака и работает
   как раньше. */
function win($log,$pas,$m,$mob,$ass,$pit,$a,$udata,$usr,$p,$tiho=false){

$time=time();

/* Счётчики заданий за этот бой. Копим их здесь и в конце пишем одним
   запросом - база на MyISAM, лишние записи в бою дороже всего. */
$zadanie = array('res' => 0, 'shema' => 0);


/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////
$req = mysql_query("SELECT * FROM `mesto` WHERE `usr` = '$log' LIMIT 1");
$mestouser = mysql_fetch_assoc($req);
////////////////////////////

// Здесь стояло "status=='battle' -> монстр уже убит". Но в бой игрок
// попадает именно через пометку status='battle' (ok.php), так что
// условие срабатывало на своём же бою и выбрасывало из него с
// сообщением "Монстр уже убит!" при любой атаке. Чужой бой отличаем
// по oponent: там лежит id игрока, занявшего монстра.
if($mob['status']=='off' or ($mob['status']=='battle' and $mob['oponent']!=$udata['id'])){

mysql_query("DELETE FROM `tmp` WHERE usr='$log' LIMIT 1");//выходим из боя
mysql_query("INSERT INTO log SET usr='$log',text='Монстр $mob[name] уже убит!',kto='system',place='battle',timer='$timer'");

if ($tiho) { return false; }   /* автобою просто сообщаем: добычи нет */
echo"<font color=#baa252><center><br/><b>Монстр уже убит!</b></font><br/>";
echo '<div style="border-bottom		:#666 solid  1px; padding		: 1% 1% 1% 1%; width:55%;"></div>';
echo"<br/><div class=inoy><a href=\"/okrestnosti.php?\">Окрестности</a></center></div>";
boi_konec('ushel');
}
///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////


if($mob['hp']<=0){

$nwins=$udata['wins']+1;
//питы
if($pit['status']=='on'){
if($pit['hp']<=0){
mysql_query("UPDATE pit SET status = 'die' WHERE `usr` = '$log'  and `status` = 'on'");
}else{
$pexp1=round($mob['exp']/30);
$pexp=$pit['exp']+$pexp1;
mysql_query("UPDATE pit SET exp='$pexp' WHERE `usr` = '$log'  and `status` = 'on'");
}
}
//-----------------------------------
///////////////СПОЙЛИНГ ВСЁ РАНДОМ///////////////

$reqsp = mysql_query("SELECT * FROM `mag` WHERE `usr` = '$log' and `tip` = 'spoil' and `activ` != 'no'  ORDER BY `id` DESC"); // спойлинг всех ресурсов на рандом
$ressp=mysql_num_rows($reqsp);
$spoil = mysql_fetch_array($reqsp);
if($ressp>0){
$n = $spoil['lvl']-1;
$col=explode("|",$spoil['uron']);
$coldrop=$col[$n];//+сила



$shans=rand(1,100);
if($shans<=45){

$req = mysql_query("SELECT * FROM `mdrop` WHERE `id` >= '0' and `id` < '61' ORDER BY RAND() LIMIT 1");
$drops = mysql_fetch_array($req);


if (!empty($drops) and $drops['lat_name'] != "FestivalAdena"){ // если не фестивальки то даём ресурс
///////////////////

//--------пишем для рецептов---------

if ($drops['lat_name'] == "recipe"){
$reqshop = mysql_query("SELECT * FROM `shop` WHERE `nlvl` > '62' ORDER BY RAND() LIMIT 1"); // случайный из таблици
$rezshop=mysql_fetch_array($reqshop);
$name2=explode(":",$drops['name']);
$drops['name'] = $name2[0];
$drops['name']="$drops[name]: $rezshop[name]"; // рецепт : имя
$drops['lat_name']="$drops[lat_name]$rezshop[id]"; // рецепт+ид что бы не путать
$drops['give']=$rezshop['id']; // пишем ид шмота
$drops['cena']=round($rezshop['cena']/3); // считаем цену
$coldrop = 1;}
//-----------------------------------
$req = mysql_query("SELECT * FROM `res` WHERE `usr` = '$log' and `lat_name` = '$drops[lat_name]'");
$res=mysql_num_rows($req);
$rs = mysql_fetch_array($req);
if($res==0){
mysql_query("INSERT INTO
        `res` SET
        `usr` = '$log',
        `name` = '$drops[name]',
        `lat_name` = '$drops[lat_name]',
        `tip` = '$drops[tip]',
        `what` = '$drops[what]',
        `give` = '$drops[give]',
        `kol` = '$coldrop',
        `cena` = '$drops[cena]'");
}else{
$nk=$rs['kol']+$coldrop;
mysql_query("UPDATE `res` SET `kol` = '$nk' WHERE `usr` = '$log' and `lat_name` = '$drops[lat_name]'");
}
if (empty($drops['name'])){$drops['name']='Хлам (выкинут)';}
$zadanie['res'] += $coldrop; /* задание "собрать ресурсов" */
$spoilall = " Cпойл: $drops[name] х$coldrop <br/>";}
}
}

/////////////////////////////////////////////////////////////////////////////
////////// СПОЙЛИНГ /////////
$reqsp = mysql_query("SELECT * FROM `mag` WHERE `usr` = '$log' and `tip` = 'spoilall' and `activ` != 'no'  ORDER BY `id` DESC"); // спойлинг даёт больше ресурсов при выпадении
$ressp=mysql_num_rows($reqsp);
$spoil = mysql_fetch_array($reqsp);
if($ressp>0){
$n = $spoil['lvl']-1;
$col=explode("|",$spoil['uron']);
$coldropsp=$col[$n];//+сила
}
//--------
$shans=rand(1,100);
if($shans<=$mob['shans']){


$drop=explode("/",$mob['drop']);
$cdr=count($drop)-1;
$iddr=rand(0,$cdr);


$req = mysql_query("SELECT * FROM `mdrop` WHERE `id` = '$drop[$iddr]' LIMIT 1");
$drop = mysql_fetch_array($req);

if(!empty($drop)){
if(empty($coldropsp)){$coldrop = 1;}else{$coldrop = $coldropsp;}
if ($drop['lat_name'] == "FestivalAdena"){$coldrop = 1;}
if ($drop['lat_name'] == "Ключ"){$coldrop = 1;}
if ($drop['lat_name'] == "Сундук удачи"){$coldrop = 1;}
//--------пишем для рецептов---------
if ($drop['lat_name'] == "recipe"){
// вещь по уровню монстра: с крысы больше не падает рецепт S-грейда
$urmob = intval($mob['lvl'])+5;
$reqshop = mysql_query("SELECT * FROM `shop` WHERE `nlvl` <= '$urmob' and `cena` > 0 ORDER BY RAND() LIMIT 1");
if (mysql_num_rows($reqshop)==0){ $reqshop = mysql_query("SELECT * FROM `shop` WHERE `cena` > 0 ORDER BY `nlvl` LIMIT 1"); }
$rezshop=mysql_fetch_array($reqshop);
$name2=explode(":",$drop['name']);
$drop['name'] = $name2[0];
$drop['name']="$drop[name]: $rezshop[name]"; // рецепт : имя
$drop['lat_name']="$drop[lat_name]$rezshop[id]"; // рецептид что бы не путать
$drop['give']=$rezshop['id']; // пишем ид шмота
$drop['cena']=round($rezshop['cena']/3); // считаем цену
$coldrop = 1;}
//-----------------------------------

///////////////////
$req = mysql_query("SELECT * FROM `res` WHERE `usr` = '$log' and `lat_name` = '$drop[lat_name]'");
$res=mysql_num_rows($req);
$rs = mysql_fetch_array($req);
if($res==0){
mysql_query("INSERT INTO
        `res` SET
        `usr` = '$log',
        `name` = '$drop[name]',
        `lat_name` = '$drop[lat_name]',
        `tip` = '$drop[tip]',
        `what` = '$drop[what]',
        `give` = '$drop[give]',
        `kol` = '$coldrop',
        `cena` = '$drop[cena]'");
}else{
$nk=$rs['kol']+$coldrop;
mysql_query("UPDATE `res` SET `kol` = '$nk' WHERE `usr` = '$log' and `lat_name` = '$drop[lat_name]'");
}
$zadanie['res'] += $coldrop; /* задание "собрать ресурсов" */
}
}

/* Схема - редкий чертёж вещи. Падает отдельно от обычной добычи,
   примерно раз на тридцать убитых, и приходит скрытой: что за вещь,
   видно только после опознания в мастерской. Переменную $shems ниже
   читает карточка победы - она ждала её с самого начала. */
if (rand(1,100) <= 3) {
	$imya_shemy = shems_dat($log, $mob['lvl']);
	if ($imya_shemy !== false) {
		$shems = array('name' => $imya_shemy, 'unknow' => '1');
		$zadanie['shema'] = 1; /* задание "охота за схемами" */
	}
}

if ($mob['sm']==0){$mob['sm']=100;} // сделано так, потому, что создано половина мобов с рандом 0. Потом переписан бал рандом, мобов лень переписывать хД (iNoY.GM)
$smshans=rand(1,100);
if($smshans<=$mob['sm']){
$nmoney = $mob['money'];
}


$shans=rand(1,100);
mysql_query("UPDATE `mobs` SET `hp` = '0',`status`='off',`oponent`='$time' WHERE `id` = '$m[mob]'");

$p = mysql_query("SELECT * FROM `paty` WHERE `usr` = '$log' and `act` = 'yes' and `act2` = 'yes' or `usr2` = '$log' and `act2` = 'yes' and `act` = 'yes' Limit 1"); //проверяем состоит ли игрок в пати
$avt=mysql_num_rows($p);
if($avt >= 1){$pat=2; $paty="yes";}else{$pat=1; $paty="no";} // если в пати то делим напополам, иначе на 1 и оставляем то что надо (полный)

$nexp=$udata['exp']+$mob['exp']/$pat;
if ($udata['karma']>0){$nkar=$udata['karma']-1;}else{$nkar=0;}


// щитаем голды что бы разное было для интереса
$gd = rand(1,1000);
$gold = $mob['hpall']*$mob['lvl']/200+$gd;
$ngold = $udata['gold']+$gold;
/////////////////////////////////////////////////

if(!empty($nmoney)){
$nmoney=$udata['money']+$nmoney/$pat;
$spwin=nagrada_sp($mob['exp']/$pat);
$sp=$spwin+$udata['sp'];
mysql_query("UPDATE users SET karma = '$nkar',wins = '$nwins',exp='$nexp',sp='$sp',money='$nmoney',gold='$ngold' WHERE usr = '$log'");//пишем данные в плэера
}else{
$mon=$nmoney; // вписал для пати
$spwin=nagrada_sp($mob['exp']/$pat);
$sp=$spwin+$udata['sp'];

mysql_query("UPDATE users SET karma = '$nkar',wins = '$nwins',sp='$sp',exp='$nexp' WHERE usr = '$log'");
}
// пати если есть ///////////////////////////////////////////////////////////////
if ($paty=="yes"){

// глава пати
		$pgl = mysql_query("SELECT * FROM `paty` WHERE `usr` = '$log' and `act` = 'yes'");
		$avt=mysql_num_rows($pgl);


		if($avt >= 1)
		{
		$pgl = mysql_fetch_array($pgl);
		$u = mysql_query("SELECT * FROM `users` WHERE `usr` = '$pgl[usr2]'");
		$usr = mysql_fetch_array($u);		}

// принявший пати

		$p = mysql_query("SELECT * FROM `paty` WHERE `usr2` = '$log' and `act2` = 'yes'");
		$avt=mysql_num_rows($p);


		if($avt >= 1)
		{
		$p = mysql_fetch_array($p);
		$u = mysql_query("SELECT * FROM `users` WHERE `usr` = '$p[usr]'");
		$usr = mysql_fetch_array($u);		}
//////////

$nik=$usr['usr'];
$ptexp=$usr['exp']+$mob['exp']/$pat;
$pspwin=nagrada_sp($mob['exp']/$pat);
$psp=$pspwin+$usr['sp'];
$pmon=$usr['money']+(empty($nmoney)?0:$mob['money']/$pat);
	mysql_query("UPDATE users SET exp='$ptexp',sp='$psp',money='$pmon' WHERE usr = '$nik'");} // в пати



// если в клане то опыт клану
	if(!empty($udata['clan']))
{
// Increment in SQL so simultaneous members do not overwrite each other's XP.
$clan_leader = mysql_real_escape_string($udata['clan']);
$clan_mob_exp = max(0, (float)$mob['exp']);
$clan_gain = sprintf('%.6F', $clan_mob_exp / 50);
if (mysql_query("UPDATE `clan` SET `exp`=COALESCE(`exp`,0)+$clan_gain WHERE `lider`='$clan_leader' LIMIT 1")) {
    $clan_result = mysql_query("SELECT * FROM `clan` WHERE `lider`='$clan_leader' LIMIT 1");
    $clan = $clan_result ? mysql_fetch_assoc($clan_result) : false;
    if ($clan) clan_level_sync($clan);
}
}


//-----------------------------------------------------------------------------------
//////			 делаем от багоюзства			 /////////
$date = date("d.m.Y");
$times = date("H:i");

$datans = date("H:i-w");
if ($datans == '00:00-0' or $datans == '00:00-0' or $datans == '00:01-0'){ /* в 3 часа дня воскресенье  когда время 15,00 ничего не делает*/}else{ /*иначе*/

// записуем в рейтинги недели для мобов
$reqev = mysql_query("SELECT * FROM `eve_mob_w` WHERE `ids` = '$udata[id]' and `usr` = '$log'");
////////////////////////////
$eve = mysql_fetch_array($reqev);
if(mysql_num_rows($reqev)>=1) // если уже участвует в рейтинге то дописываем
{
$skoko=$eve['skoko']+1;
mysql_query("UPDATE eve_mob_w SET skoko='$skoko' WHERE ids='$udata[id]' and usr='$log'");} // дописываем +1 к количеству

else{ // если нет игрока в рейтинге то создаем ему
mysql_query("INSERT INTO eve_mob_w SET usr='$log',ids='$udata[id]',skoko='1'"); // создаем таблицу юзеру
}
}
$date = date("d.m.Y");
$times = date("H:i");
$data1 = date("H:i");
if ($data1 == '00:25' or $data1 == '00:24' or $data == '00:01'){ /* в 3 часа дня воскресенье  когда время 15,00 ничего не делает*/}else{ /*иначе*/

// записуем в рейтинги недели для мобов
$reqev = mysql_query("SELECT * FROM `eve_mob` WHERE `ids` = '$udata[id]' and `usr` = '$log'");
////////////////////////////
$eve = mysql_fetch_array($reqev);
if(mysql_num_rows($reqev)>=1) // если уже участвует в рейтинге то дописываем
{
$skoko=$eve['skoko']+1;
mysql_query("UPDATE eve_mob SET skoko='$skoko' WHERE ids='$udata[id]' and usr='$log'");} // дописываем +1 к количеству

else{ // если нет игрока в рейтинге то создаем ему
mysql_query("INSERT INTO eve_mob SET usr='$log',ids='$udata[id]',skoko='1'"); // создаем таблицу юзеру
}
}

//-----------------------------------------------------------------------------------


//	---	//	---	//	---	//	//	 	ЗАДАНИЯ		//	//	---	//	---	//	---	//

/* Ежедневные и еженедельные задания: монстр, набранный опыт и адена.
   $nmoney к этому месту уже сложен с кошельком игрока, поэтому прибыль
   считаем разницей - если денег не выпало, разница уходит в ноль. */
$zadanie['mob']   = 1;
$zadanie['opyt']  = $mob['exp'] / $pat;
$zadanie['dengi'] = max(0, (float)$nmoney - (float)$udata['money']);
zad_plus_mnogo($log, $zadanie);

if ($udata['lvl']>76){
$reqev = mysql_query("SELECT * FROM job_mob WHERE `usr` = '$log' LIMIT 1");
////////////////////////////
$jm = mysql_fetch_array($reqev);
if(mysql_num_rows($reqev)>=1){ // если уже участвует  то дописываем
if ($jm['kill']!=='off'){ // если уже получил вознагр то табла не созд
$kill=$jm['kill']+1; if ($kill>20000){$kill=20000;}
mysql_query("UPDATE job_mob SET `kill` = '$kill' WHERE `usr` = '$log' Limit 1");}} // дописываем +1 к количеству
else{ // если нет игрока в рейтинге то создаем ему
mysql_query("INSERT INTO job_mob SET `usr` = '$log', `kill`='1', `data`='no'"); // создаем таблицу юзеру
}}
//-----------------------------------------------------------------------------









///-----------------------------------------------------------------------------------
// таблица килов для обмена
$reqev = mysql_query("SELECT * FROM `kill_mob` WHERE `id` = '$udata[id]' and `usr` = '$log'");
////////////////////////////
$eve = mysql_fetch_array($reqev);
if(($eve)>=1) // если уже участвует в рейтинге то дописываем
{
$skoko= $eve['skoko']+1;

mysql_query("UPDATE `kill_mob` SET `skoko`='$skoko' WHERE `id`='$udata[id]' and `usr`='$log'");} // дописываем +1 к количеству
else{ // если нет игрока в рейтинге то создаем ему
mysql_query("INSERT INTO kill_mob SET `usr` = '$log', `id`='$udata[id]', skoko='1'"); // создаем таблицу юзеру
}
//-----------------------------------------------------------------------------------




mysql_query("DELETE FROM `tmp` WHERE usr='$log'");//чистим логи

mysql_query("UPDATE regenerator SET last = '$time' WHERE usr = '$log'");//сбиваем регенерацию

mysql_query("INSERT INTO log SET usr='$log',text='Вы победили в бою с $mob[name]!',kto='system',place='battle',timer='$timer'"); // пишем что вы выиграли

$req = mysql_query("SELECT * FROM `userquests` WHERE `quest` = '$mob[quest]' and `usr`='$log' and `status`='start'");
$avto=mysql_num_rows($req);
if($avto==1){
//проверка на килл
$req = mysql_query("SELECT * FROM `user_kill` WHERE `quest` = '$mob[quest]' and `city`='$udata[city]' and `usr`='$log'");
$avto=mysql_num_rows($req);
if($avto==1){
$u_k = mysql_fetch_array($req);
$u_k['killing']=$u_k['killing']-1;
if($u_k['killing']<=0){
mysql_query("DELETE FROM `user_kill` WHERE `quest` = '$mob[quest]' and `usr`='$log'");//чистим логи
}else{
mysql_query("UPDATE `user_kill` SET `killing` = '$u_k[killing]'  WHERE `quest` = '$mob[quest]' and `usr`='$log'");
}
}
}

/* Итоги боя собираем в один набор и показываем карточкой победы
   (inc/boi_vid.php), а не россыпью строк под трупом монстра. */
$sp = nagrada_sp($mob['exp'] / $pat);
$mob['exp']   = $mob['exp'] / $pat;
$mob['money'] = $mob['money'] / $pat;

$itog = array(
	'exp'   => $mob['exp'],
	'sp'    => $sp,
	'money' => empty($nmoney) ? 0 : $mob['money'],
	'gold'  => empty($gold) ? 0 : $gold,
	'wins'  => $nwins,
	'mob'   => $mob['name'],
	'drop'  => array(),
);
if (!empty($drop['name']))  { $itog['drop'][] = array('name' => $drop['name'], 'kol' => $coldrop); }
if (!empty($shems['name'])) {
	if ($shems['unknow'] == '0') { $shems['name'] = 'Скрыт'; }
	$itog['drop'][] = array('name' => 'Схема: ' . $shems['name'], 'kol' => 1);
}
if (!empty($spoilall)) { $itog['spoil'] = $spoilall; }
if (!empty($pexp))     { $itog['pit'] = array('name' => $pit['name'], 'exp' => $pexp1); }

$igla=rand(1,100);
$ig_rand_skoko=rand(3,7);
if ($igla >= 40){
$ignew = $udata['ig']+$ig_rand_skoko;
mysql_query("UPDATE users SET ig = '$ignew' WHERE usr = '$log'");
$reqev = mysql_query("SELECT * FROM `eve_ny` WHERE `ids` = '$udata[id]' and `usr` = '$log'");
$eve = mysql_fetch_array($reqev);
if(mysql_num_rows($reqev)>=1)
{
$skoko=$eve['skoko']+1;
mysql_query("UPDATE eve_ny SET skoko='$skoko' WHERE ids='$udata[id]' and usr='$log'");}
else{
mysql_query("INSERT INTO eve_ny SET usr='$log',ids='$udata[id]',skoko='1'");
}
}

$col_rand=rand(1,10000);
$col_rand_skoko=rand(1,10);
if ($col_rand >= 8500){
$col_new = $udata['almaz']+$col_rand_skoko;
mysql_query("UPDATE users SET almaz = '$col_new' WHERE usr = '$log'");
$itog['luck'] = $col_rand_skoko;
}

if ($tiho) { return $itog; }   /* автобой сложит это в общую таблицу */

boi_itog($itog);

boi_konec('pobeda');
}
}
