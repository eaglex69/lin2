<?php
define('PROTECTOR', 1);

$headmod = 'okrestnosti';//фикс. места

/* Ход в бою уходит на сервер запросом из скрипта: страница целиком не
   перерисовывается, в ответ отдаётся JSON. Флаг нужен до подключения
   шапки, поэтому стоит здесь. */
$ajax = empty($_GET['ajax']) ? 0 : 1;


if($_GET['mod']=='ataka'){
$header=TRUE;


}else{
$textl='Битва';
}

include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');
include_once($path.'inc/shems.php');
include($path.'inc/boi_vid.php');
/* Шапку подключаем всегда: в ней живут регенерация и прочие побочные
   действия, которые при обычном переходе тоже выполняются. В режиме
   ajax её разметку просто выбрасываем, чтобы не мешала JSON. */
if($ajax){ ob_start(); }
include($path.'inc/head.php');
include($path.'inc/zag.php');
if($ajax){ ob_end_clean(); ob_start(); }
$timer=time()+300;

$ataka=$_GET['ataka'];
$udar=$_GET['udar'];

/* Конец хода. При обычном переходе ведём себя как раньше, в режиме
   ajax отдаём состояние боя и то, что успел напечатать движок. */
function boi_konec($konec = 'go')
{
	global $ajax, $log, $m, $path, $mob, $udata, $pit, $ass, $a, $usr, $p, $pas;

	if (!$ajax) {
		if ($konec === 'go')   { header("Location: battle.php?", false); exit; }
		if ($konec === 'uhod') { header("Location: okrestnosti.php?", false); exit; }
		include($path.'inc/down.php');
		exit;
	}

	/* Раньше после удара движок делал переход на battle.php, страница
	   собиралась заново и вызывала lose() и win() - именно там
	   начисляются опыт, адена и дроп. В режиме ajax перехода нет, и
	   награда за убитого монстра пропадала. Прогоняем те же проверки
	   сами, на свежих данных. */
	if ($konec === 'go' && empty($GLOBALS['boi_itogi'])) {
		$GLOBALS['boi_itogi'] = 1;

		$svezh = mysql_fetch_array(mysql_query("SELECT * FROM `mobs` WHERE `id` = '$m[mob]' LIMIT 1"));
		if (is_array($svezh)) {
			/* exp и money наверху уже домножены на рейты, вип и уровень -
			   в свежей строке их нет, переносим обратно */
			$svezh['exp']   = $mob['exp'];
			$svezh['money'] = $mob['money'];
			$mob = $svezh;
		}
		$svu = mysql_fetch_array(mysql_query("SELECT * FROM `users` WHERE `usr` = '$log' LIMIT 1"));
		if (is_array($svu)) { $udata = $svu; }
		$svp = mysql_fetch_array(mysql_query("SELECT * FROM `pit` WHERE `usr` = '$log' and `status` = 'on' LIMIT 1"));
		if (is_array($svp)) { $pit = $svp; }

		timer($log);
		lose($log, $pas, $m, $pit, $ass, $a, $mob, $udata);
		win($log, $pas, $m, $mob, $ass, $pit, $a, $udata, $usr, $p);
	}

	/* Буферов может быть несколько (внешний завели мы, внутренние -
	   сам движок). ob_get_clean() снимает сначала внутренний, поэтому
	   куски приклеиваем спереди, иначе текст собирается задом наперёд. */
	$html = '';
	while (ob_get_level() > 0) { $html = ob_get_clean() . $html; }

	$u  = mysql_fetch_assoc(mysql_query("SELECT hp,hpall,mp,mpall FROM `users` WHERE `usr`='$log' LIMIT 1"));
	$mb = mysql_fetch_assoc(mysql_query("SELECT name,hp,hpall FROM `mobs` WHERE `id`='$m[mob]' LIMIT 1"));

	$posle  = isset($_GET['posle']) ? abs(intval($_GET['posle'])) : 0;
	$stroki = array();
	$rl = mysql_query("SELECT id,text,kto FROM `log` WHERE `usr`='$log' and `place`='battle' and `id`>'$posle' ORDER BY `id` ASC LIMIT 40");
	while ($l = mysql_fetch_assoc($rl)) {
		$stroki[] = array('id' => intval($l['id']), 'kto' => $l['kto'], 'text' => $l['text']);
	}

	/* сколько секунд ещё стынет каждое умение - по ним страница
	   дорисовывает полосу готовности, не дёргая сервер лишний раз */
	$skily = array();
	$seichas = time();
	$rs = mysql_query("SELECT id,time,mp,lvl FROM `mag` WHERE `usr`='$log' and `time` > '$seichas'");
	while ($s = mysql_fetch_assoc($rs)) {
		$skily[] = array(
			'id'    => intval($s['id']),
			'ost'   => intval($s['time']) - $seichas,
			'vsego' => skil_otkat(skil_shag($s['mp'], $s['lvl']), $u['mpall']),
		);
	}

	$otvet = array(
		'konec' => $konec,
		'otkat' => BOI_OTKAT,
		'skily' => $skily,
		'html'  => $html,
		'usr'   => array(
			'hp'    => max(0, intval($u['hp'])),
			'hpall' => max(1, intval($u['hpall'])),
			'mp'    => max(0, intval($u['mp'])),
			'mpall' => max(1, intval($u['mpall'])),
		),
		'mob'   => array(
			'hp'    => max(0, intval($mb['hp'])),
			'hpall' => max(1, intval($mb['hpall'])),
		),
		'log'   => $stroki,
	);

	header('Content-Type: application/json; charset=utf-8');
	$flagi = 0;
	if (defined('JSON_UNESCAPED_UNICODE'))        { $flagi = $flagi | JSON_UNESCAPED_UNICODE; }
	if (defined('JSON_INVALID_UTF8_SUBSTITUTE'))  { $flagi = $flagi | JSON_INVALID_UTF8_SUBSTITUTE; }
	$json = json_encode($otvet, $flagi);
	echo ($json === false) ? '{"konec":"go","log":[]}' : $json;
	exit;
}


////////////////////////
$req = mysql_query("SELECT * FROM `tmp` WHERE `usr` = '$log' LIMIT 1");
$av = mysql_num_rows($req);
if ($av==0){
mysql_query("INSERT INTO log SET usr='$log',text='Вы не находитесь в бою!',kto='system',place='battle',timer='$timer'");
if($ajax){
while(ob_get_level()>0){ ob_end_clean(); }
header('Content-Type: application/json; charset=utf-8');
echo '{"konec":"uhod","log":[]}';
exit;
}
header ('Location: okrestnosti.php?',false);exit;}


$m = mysql_fetch_array($req);
////////////////////////////
$req = mysql_query("SELECT * FROM `mobs` WHERE `id` = '$m[mob]' LIMIT 1");
$mob = mysql_fetch_array($req);

////////////////////////////////////////////////////////////////////////////////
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
/////////////////////////////////////////////////////////////////////////////////
/////////////////////////////////////////////////////////////////////////////////

$req = mysql_query("SELECT * FROM `pit` WHERE `usr` = '$log' and `status` = 'on'");
$avto=mysql_num_rows($req);
if($avto==1){
$pit = mysql_fetch_array($req);
}
function timer($log){

$time=time();
mysql_query("UPDATE `tmp` SET `ltime` = '$time' WHERE `usr` = '$log'");
}
///////////////////////
function lose($log,$pas,$m,$pit,$ass,$a,$mob,$udata){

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
echo"<font color=#990033><center><br/><b> Вы проиграли бой! </b></font><br/>";
echo '<hr>';
echo"<br/><div class=inoy><a href=\"res.php?\">Храм жизни...</a></center></div>";
boi_konec('proigral');
}
}
function win($log,$pas,$m,$mob,$ass,$pit,$a,$udata,$usr,$p){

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
$reqclan = mysql_query("SELECT * FROM `clan` where `lider`='$udata[clan]'");
$clan = mysql_fetch_array($reqclan);


$clanexp=$clan['exp']+$mob['exp']/50;
mysql_query("UPDATE clan SET
exp = '$clanexp' WHERE lider = '$udata[clan]' LIMIT 1");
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

boi_itog($itog);

boi_konec('pobeda');
}
}
function pit($log,$pas,$pit,$udata){
if($pit['status']=='on'){
if($pit['hp']<=0){
mysql_query("UPDATE pit SET status = 'die' WHERE `usr` = '$log'");
}
}
}

function mein($log,$pas,$ass,$a,$m,$pit,$mob,$udata,$udar,$usr,$p){
timer($log);
lose($log,$pas,$m,$pit,$ass,$a,$mob,$udata);
win($log,$pas,$m,$mob,$ass,$pit,$a,$udata,$usr,$p);
pit($log,$pas,$pit,$udata);
if($pit['status']=='on'){
echo"<b>$pit[name]:</b> ($pit[hp]/$pit[hpall])<br/>";
}
if ($mob['hp']>=0){
$hprez=$mob['hp']/$mob['hpall']*100;
if ($hprez>100) {$hprez=100;};
} else {$mob['hp']=0; $hprez=0;}

echo "</div>";

/* Новый вид боя: панель противника, его арт, круглая кнопка удара,
   панель игрока и лог. Всё оформление внутри inc/boi_vid.php, от
   выбранной темы не зависит. */
boi_stili();
boi_vrag($mob);
boi_igrok($udata);

/* Умения - сразу под панелью игрока, лог боя выводится ниже всего
   остального функцией boi_log(). */
$reqs = mysql_query("SELECT * FROM `mag` WHERE `usr` = '$log'");

$reqi = mysql_query("SELECT * FROM `item` WHERE `usr` = '$log' and `tip`='weapon' and `image`='yes'");
$item = mysql_fetch_array($reqi);
//$req = mysql_query("SELECT * FROM `mag` WHERE `usr` = '$log' and `ruka` = '$item[ruka]'");
/* Какое оружие в руках. Если оружия нет - пустая строка, тогда
   покажем только умения, которым оружие не нужно. */
$ruka = isset($item['ruka']) ? mysql_real_escape_string($item['ruka']) : '';

/* Список умений для боя.
   Раньше умения, не подходящие оружию в руках, из списка просто
   выпадали. У воина три стартовых удара - под меч, под лук и под
   кинжал, - и с мечом в руках игрок видел ровно одно умение, считая,
   что остальные пропали. Теперь показываем все боевые умения, а те,
   что не подходят оружию, рисуем серыми с подписью, чего не хватает.
   Нажать их всё равно нельзя - проверка оружия стоит и в самом ударе. */
$req = mysql_query("SELECT * FROM `mag`
 WHERE `usr` = '$log'
   AND `activ` != 'no'
   AND `tip` NOT IN ('bafzash','bafzat','bafkrit','resp','bafat','bafhp','bafmp','spoil','spoilall')
 ORDER BY `id`");


/* Ряд умений идёт сразу под панелью игрока, как на макете. */
boi_umeniya_nach();
if(mysql_num_rows($req)>=1)
{
$i = 0;
While($mag = mysql_fetch_array($req))
{
/* Берём значения на текущем уровне умения через skil_shag(): раньше
   тут было прямое обращение по номеру, и если цепочка короче уровня,
   PHP 8 печатал предупреждение прямо в ответ и бой "залипал". */
$uroven_skila=intval($mag['lvl']);
$mag['lvl']=$uroven_skila-1;
$magmana=skil_shag($mag['mp'], $uroven_skila); // цена в мане числом - по ней считаем откат
$mag['mp']=$magmana;
$mag['hp']=skil_shag($mag['hp'], $uroven_skila);
$mag['plushp']=skil_shag($mag['plushp'], $uroven_skila);
$mag['uron']=skil_shag($mag['uron'], $uroven_skila);

if ($mag['uron']>=1){$mag['uron'] = "+$mag[uron] DM";}		else	{$mag['uron'] = "";}
if ($mag['mp']>=1)  {$mag['mp'] = " / -$mag[mp] MP";}			else	{$mag['mp'] = "";}
if ($mag['hp']>=1)  {$mag['hp'] = " / -$mag[hp] HP";}			else	{$mag['hp'] = "";}
if ($mag['plushp']>=1) {$mag['plushp'] = "+$mag[plushp] HP";}	else	{$mag['plushp'] = "";}
if ($mag['plusmp']>=1) {$mag['plusmp'] = "+$mag[plusmp] MP";}	else	{$mag['plusmp'] = "";}
// Откат показываем не числом, а полосой под значком: она
// заполняется, и когда заполнилась - умение снова готово.
$time=time();
$ost = ($mag['time']>$time) ? ($mag['time']-$time) : 0;
$vsego = skil_otkat($magmana, $udata['mpall']);
/* лечебные умения работают с любым оружием, остальным оружие нужно */
$svoe = ($mag['tip']=='hp' or $mag['tip']=='hpot'
         or ruka_podhodit($mag['ruka'], $ruka));
$pochemu = $svoe ? '' : skil_pochemu($mag['ruka'], $ruka);
boi_skil($mag, $ost, $vsego, $pochemu);
$i++;

}
}
boi_umeniya_kon();

//-----пк в бою----------

///////////////игроки
/* Кто из игроков рядом. Пока рядом никого нет, не печатаем ни черты,
   ни пустой строки: между умениями и логом боя не должно быть
   пустого места. Поэтому список сначала собираем, а печатаем только
   если он непустой. */
ob_start();
$odin=false;
$timeout=time()-150;//оффлайн

$req = mysql_query("SELECT * FROM online WHERE laikas > '$timeout' and usr!='$log'");

////////////////////////////
While($who = mysql_fetch_array($req))
{
$reqs = mysql_query("SELECT * FROM `mesto` WHERE `usr` = '$who[usr]' LIMIT 1");
$mesto = mysql_fetch_array($reqs);//место

$reqs = mysql_query("SELECT id,city,storona,hp,lvl FROM `users` WHERE `usr` = '$who[usr]' LIMIT 1");
$cit = mysql_fetch_array($reqs);//город

if ($cit['lvl']>=40){
$pk = " <a href=\"ok.php?k=pk&amp;id=$cit[id]\"><font color=$color>[PK]</a></font></font> |";}else {$pk = " |";}



if($mestouser['mesto']==$mesto['mesto'] && $cit['city']==$udata['city'] && $mesto['page']==$mestouser['page']  && $mesto['place']==$mestouser['place']){

if($cit['storona']==$udata['storona']){$color=="green";} else{($color="red");

}
idlog($idlog=$who['usr']);
echo "$pk";

$odin=true;
}
}
$ryadom = ob_get_clean();
if($odin){ echo '<hr/><small>'.$ryadom.'</small><hr/>'; }
/////////////////
//-----------------------
/* Умения и кнопка удара теперь выше: умения сразу под панелью
   игрока, кнопка удара - на арте монстра. */


/* Лог идёт сразу за умениями и закрывает панель боя. Раньше он стоял
   ниже, уже за чужими </div>, и выпадал из панели. */
boi_log();

/*
echo"</div><div class=silka><br/>
<a href=\"battle.php?mod=ataka&udar=no\">Покинуть бой</a> </div>";
*/
echo '</div><br/><table style="width:100%" cellspacing="0" cellpadding="0"><tr><td style="vertical-align:top;width:19%;text-align			:center;">
<a class="top_menu_link" href="/battle.php" title="Ждать">Ждать</a></td><td style="vertical-align:top;width:19%;text-align			:center;">
<a class="top_menu_link" href="/battle.php?mod=ataka&udar=no" title="Покинуть бой">Покинуть бой</a></td></tr></table>
<br>
</div></div>';


///////-----------
$req = mysql_query("SELECT * FROM `res` WHERE `usr` = '$log' and `tip`='elexir'");
////////////////////////////
$avto=mysql_num_rows($req);
if($avto>=1){

echo "<form action=\"elexirs.php?btl=y\" method=\"POST\"><hr/>";

While($mag = mysql_fetch_array($req))
{
echo " <label><input type='radio' name='result' value='$mag[id]' /></label>\n";
echo " <a href=\"inventar.php?mod=info&amp;act=elexir&amp;id=$mag[id]\">$mag[name]</a>";
echo " <font color=grey>   ($mag[kol] штук) </font><br/>";

}
echo "<div class=menu><b><font color=grey>Кол-во:</font></b><br/>
<input type=\"text\" name=\"col\" size=\"5\" maxlength=\"9\"/> ";
echo "<input type='submit' name='ok' value=' Go ' /><hr/></div>\n";
}
//------------

echo "</div>";

boi_skript(isset($GLOBALS['boi_posle']) ? $GLOBALS['boi_posle'] : 0);
}
//////////
function ataka($log,$pas,$ass,$a,$m,$pit,$mob,$timer,$udata,$udar,$usr){
//защита юзера рандом
$_POST['block']=rand(1,3);

//атака юзера рандом
 if ($udar=='at') {$udar=rand(1,5);}
///////////////////////////////////////////////////////////////////////////////

// если в клане то увеличуем параметры игрока
	
$reqcla = mysql_query("SELECT patt,matt,pdef,mdef FROM `clan` where `lider`='$udata[clan]'");
$clan = mysql_fetch_array($reqcla);
$reqwep = mysql_query("SELECT * FROM `item` WHERE `usr` = '$log' and `tip`='weapon' and `image`='yes'");
$mag = mysql_fetch_array($reqwep);

// Бонус давался за сам факт владения: SELECT не фильтровал по status,
// а списание требовало status='0'. Шоты из shopsoul создаются со
// status='1' (выключены), поэтому x2 к физ.атаке работал вечно и даром.
// В UPDATE не было и фильтра по nlvl - списаться мог не тот стак.
$reqshot = mysql_query("SELECT * FROM `soulshots` WHERE `usr` = '$log' and `nlvl` = '$mag[nlvl]' and `status` = '0' LIMIT 1");
$shot=mysql_fetch_array($reqshot);
if($shot['kol']>0){
if($shot['kol'] > 1){mysql_query("UPDATE `soulshots` SET `kol` = `kol`-1 WHERE `usr` = '$log' and `nlvl` = '$mag[nlvl]' and `status` = '0' LIMIT 1");}else
{mysql_query(" DELETE FROM `soulshots` WHERE `soulshots`.`id` = $shot[id] ");}



$udata['patt']=($udata['patt']+($udata['patt']*($clan['patt']/100)))*2;
$udata['matt']=round(($udata['matt']+($udata['matt']*($clan['matt']/100)))*1.5);
$udata['pdef']=$udata['pdef']+($udata['pdef']*($clan['pdef']/100));
$udata['mdef']=$udata['mdef']+($udata['mdef']*($clan['mdef']/100));
}else{
$udata['patt']=$udata['patt']+($udata['patt']*($clan['patt']/100));
$udata['matt']=$udata['matt']+($udata['matt']*($clan['matt']/100));
$udata['pdef']=$udata['pdef']+($udata['pdef']*($clan['pdef']/100));
$udata['mdef']=$udata['mdef']+($udata['mdef']*($clan['mdef']/100));
}

if ($mob['hp']<=0){
mysql_query("DELETE FROM `tmp` WHERE usr='$log' LIMIT 1");//выходим из боя
mysql_query("INSERT INTO log SET usr='$log',text='Монстр $mob[name] уже убит!',kto='system',place='battle',timer='$timer'");
boi_konec('uhod');
}



if($udar=='no'){
mysql_query("DELETE FROM `tmp` WHERE usr='$log' LIMIT 1"); // выходим из боя
mysql_query("INSERT INTO log SET usr='$log',text='Вы покинули бой!',kto='system',place='battle',timer='$timer'");
boi_konec('uhod');
}
///////////////////////////////////////////////////////////////////////////////

////AI
$mudar=rand(1,3);
$mblock=rand(1,3);
////AI PITA
$pudar=rand(1,3);
$pblock=rand(1,3);
/////////////
////AI ASSA
//$audar=rand(1,3);
///$ablock=rand(1,3);
/////////////
$ud = explode("?",$udar);
if($ud[0]=='mag'){
$req = mysql_query("SELECT * FROM `mag` WHERE `id` = '$ud[1]' and `usr` = '$log' LIMIT 1");
if (mysql_num_rows($req)==0){
mysql_query("INSERT INTO log SET usr='$log',text='Нет такого умения',kto='system',place='battle',timer='$timer'");
boi_konec('go');
}
$reqi = mysql_query("SELECT * FROM `item` WHERE `usr` = '$log' and `tip`='weapon' and `image`='yes'");
$item = mysql_fetch_array($reqi);
$ruka = isset($item['ruka']) ? mysql_real_escape_string($item['ruka']) : '';
/* Та же проверка, что и в списке умений: подходит ли оружие. Скобки
   обязательны, без них база читала условие по-своему. */
$podhodit = ruka_uslovie($ruka);
$reqin = mysql_query("SELECT * FROM `mag`
 WHERE `id` = '$ud[1]' AND `usr` = '$log'
   AND (`tip` = 'hp' OR `tip` = 'hpot' OR $podhodit)");
if (mysql_num_rows($reqin)==0){
mysql_query("INSERT INTO log SET usr='$log',text='Оружие не подходит умению',kto='system',place='battle',timer='$timer'");
boi_konec('go');
}


$mag = mysql_fetch_array($req);

/* те же значения на текущем уровне умения, без прямого обращения
   по номеру - цепочка может оказаться короче уровня */
$uroven_skila=intval($mag['lvl']);
$mag['lvl']=$uroven_skila-1;
$mag['mp']=skil_shag($mag['mp'], $uroven_skila);
$mag['hp']=skil_shag($mag['hp'], $uroven_skila);
$mag['plushp']=skil_shag($mag['plushp'], $uroven_skila);
$mag['uron']=skil_shag($mag['uron'], $uroven_skila);

if ($mag['hp']>=$udata['hp']){
mysql_query("INSERT INTO log SET usr='$log',text='Нехватает здоровья',kto='system',place='battle',timer='$timer'");
boi_konec('go');
}

if ($mag['mp']>$udata['mp']){
mysql_query("INSERT INTO log SET usr='$log',text='Нехватает маны',kto='system',place='battle',timer='$timer'");
boi_konec('go');
}

if ($mag['tip']=='hp' && $mag['plushp']+$udata['hp']>$udata['hpall']+100){
mysql_query("INSERT INTO log SET usr='$log',text='У Вас достаточно здоровья',kto='system',place='battle',timer='$timer'");
boi_konec('go');
}


// откат скила защита
$time=time();
if ($mag['time']>$time and $mag['time']!==0){
mysql_query("INSERT INTO log SET usr='$log',text='Умение еще не готово',kto='system',place='battle',timer='$timer'");
boi_konec('go');
}else{ // если скил откатился то его использует и пишет время в таблицу
// Откат у каждого умения свой: чем дороже удар по мане, тем дольше
// ждать. Дешёвые удары готовы через 8 секунд, самые дорогие - через 60.
$otkat_sek=skil_otkat($mag['mp'], $udata['mpall']);
$timenew=time()+$otkat_sek;

mysql_query("UPDATE `mag` SET `time` = '$timenew' WHERE `id` = '$ud[1]'");
}
//----------------


$bonus=rand(1,25);


if ($udata['klas']=="wizard") {$uron = $udata['matt'];} // если маг, то маг атака работает
if ($udata['klas']=="fighert") {$uron = $udata['patt'];} // если воин, то физ атака работает



//if (empty($bonus) or $bonus == 0){$bonus = 1;} // если бонус равен 0 или нет значения то от равен 1

//$uron=$uron*$bonus;
//----------

if($udata['klas']=='wizard')	{ // если маг скил умножает атаку на 0,001 и плюсует её

	// было 0.00467: верхний навык мага давал ~4 700 урона против 27 800 у
	// воина. Коэффициент поднят так, чтобы классы били примерно поровну.
	$uron2 = $mag['uron'] * 0.037 * $uron; // выщитуем маг урон
	$uron = $uron2 + $uron + $bonus;
								}else	{ // иначе когда воин просто скил плюс к урону

			$uron = $mag['uron'] + $uron + $bonus;
										}

/* здесь стоял number_format: он превращал число в строку посреди
   расчёта, и на больших значениях урон считался неверно */
$uron=round($uron);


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


if ($udata['hp']>=$udata['hpall']){}
else{if ($mag['tip']=="hpot"){$mag['plushp'] = round($uron*($mag['uron']/300));}}

// проверка
//if($udata[dostup]>4){$mag[plushp] = 500;}

$newmp=$udata['mp']-$mag['mp'];
$newhp=$udata['hp']-$mag['hp']+$mag['plushp'];


if($newhp>$udata['hpall']){$newhp = $udata['hpall'];}

$udata['hp'] = $newhp; // иначе не работает плюс
mysql_query("UPDATE `users` SET `mp` = '$newmp',`hp` = '$newhp' WHERE `usr` = '$log'");

if ($mag['plushp']>0){$hp111="/ +$mag[plushp] HP ";}

mysql_query("INSERT INTO log SET usr='$log',text='$smskrit $mag[name] $kuda -$uron $hp111',kto='user',place='battle',timer='$timer'");

}else{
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

//$newmob = $mob[hp]-$uron;
mysql_query("UPDATE `mobs` SET `hp` = '$newmob' WHERE `id` = '$mob[id]'");

////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////


// ришем если юзер с тыка бьёт то он не получает урона
if ($newmob > 0){

///////////////////
if($mudar==1){$bonus=1.25;$kuda='в голову';}
if($mudar==2){$bonus=1;$kuda='по туловищу';}
if($mudar==3){$bonus=0.70;$kuda='по ногам';}


if ($udata['klas']=="wizard") {$uron = $mob['matt'];} // если маг, то маг атака работает
if ($udata['klas']=="fighert") {$uron = $mob['patt'];} // если воин, то физ атака работает

if ($udata['klas']=="wizard") {$mobdef = $udata['mdef'];} // защита маг
if ($udata['klas']=="fighert") {$mobdef = $udata['pdef'];} // защита физ

//////////////////////////////////////////////////////
if (empty($bonus)){$bonus = 1;} // была опечатка $bomus - значение по умолчанию не применялось
///////////////////////////////////////////////////
$uron=round($uron*$bonus);

/* Было просто "атака минус защита": одетому игроку монстр снимал 0-10
   здоровья и был вообще не страшен, а раздетому - весь удар и смерть за
   пять ходов. Теперь четверть удара проходит всегда, но один удар не
   может снять больше трети здоровья. */
$projdet = max(round($uron*0.25), $uron-$mobdef);
$maxuron = max(1,round($udata['hpall']*0.34));

if ($uron>$mobdef){ // если урон выше защиты проводи расчёт атаки

$ner = rand(0,10);
$uron=round($projdet+$ner);
if($uron<=0){$uron=rand(0,10);}
if($uron>$maxuron){$uron=$maxuron;}
$newhp=$udata['hp']-$uron+$mag['plushp'];


mysql_query("UPDATE `users` SET `hp` = '$newhp' WHERE `usr` = '$log'");

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] сильно бьёт $kuda! -$uron";}
if($msg=="1"){$sms="$mob[name] атакует $kuda! -$uron";}
if($msg=="2"){$sms="$mob[name] метко бьёт $kuda! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");
}else{

$uron=max(1,round($projdet));
if($uron>$maxuron){$uron=$maxuron;}
$newhp=$udata['hp']-$uron;
mysql_query("UPDATE `users` SET `hp` = '$newhp' WHERE `usr` = '$log'");

$msg=rand(0,2);
if($msg=="0"){$sms="Сработала защита!  -$uron";}
if($msg=="1"){$sms="Блокировка удара!  -$uron";}
if($msg=="2"){$sms="Защита!  -$uron";}
mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");
}}
///////////////////////
//////////////////////////
if($pit['status']=='on'){
///////////////////////////
////////////////////////////


if($pudar==1){$bonus=1.25;$kuda='в голову';}
if($pudar==2){$bonus=1;$kuda='по туловищу';}
if($pudar==3){$bonus=0.70;$kuda='по ногам';}
/////////////
if($pudar != $mblock and $pit['sila'] < $mobdef){


$uron=rand(1,25)+$pit['sila'];
$uron=$uron-$mobdef;

$uron=round($uron*$bonus);
if($uron<=0){$uron=round(0,1);}
$newmob=$newmob-$uron;

$msg=rand(0,2);
if($msg=="0"){$sms="$pit[name] бьёт $mob[name] $kuda! -$uron";}
if($msg=="1"){$sms="$pit[name] атакует $mob[name] $kuda! -$uron";}
if($msg=="2"){$sms="$pit[name] бьёт $mob[name] $kuda! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");

}else{
$newmob=$newmob;

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] пригнулся от удара $pit[name]!";}
if($msg=="1"){$sms="$mob[name] блокировал удар $pit[name]!";}
if($msg=="2"){$sms="$mob[name] увернулся от удара $pit[name]!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");
}
//////////////////
///////////////////
if($mudar==1){$bonus=1.25;$kuda='в голову';}
if($mudar==2){$bonus=1;$kuda='по туловищу';}
if($mudar==3){$bonus=0.70;$kuda='по ногам';}

// у мобов нет колонок umin/umax/krit, у питомца - pgolova/pbody/pnogi:
// старая формула давала rand(0,0) и моб никогда не ранил питомца
if($pblock!=$mudar){

$uron=$mob['patt'];
$protect=$pit['prot'];

$uron=round($uron*$bonus);
$uron=$uron-$protect;
if($uron<=0){$uron=0;}
// разброс урона +-15% и анти-ваншот: один удар не больше 34% HP питомца
$uron=round($uron*rand(85,115)/100);
$maxuron=max(1,round($pit['hpall']*0.34));
if($uron>$maxuron){$uron=$maxuron;}
$newhp=$pit['hp']-$uron;

mysql_query("UPDATE `pit` SET `hp` = '$newhp' WHERE `usr` = '$log'");

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] сильно бьёт $kuda $pit[name]! -$uron";}
if($msg=="1"){$sms="$mob[name] атакует $kuda $pit[name]! -$uron";}
if($msg=="2"){$sms="$mob[name] метко бьёт $kuda $pit[name]! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");
}else{
$msg=rand(0,2);
if($msg=="0"){$sms="$pit[name] пригнулся от удара!";}
if($msg=="1"){$sms="$pit[name] блокировал удар!";}
if($msg=="2"){$sms="$pit[name] увернулся от удара!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");
}
}
if($ass['status']=='active'){
#********************************#
if($ass['lovk']<$mob['lovk']){
$ps_l=rand(1,100);
$pshans_lovk=round(($mob['lovk']-$ass['lovk'])*5);
}
#********************************#

if($audar==1){$bonus=1.25;$kuda='в голову';}
if($audar==2){$bonus=1;$kuda='по туловищу';}
if($audar==3){$bonus=0.70;$kuda='по ногам';}
/////////////
if($audar!=$mblock and ($ass['lovk']>=$mob['lovk'] or $ps_l>$pshans_lovk)){

if($audar==1){$mprotect='pgolova';}
if($audar==2){$mprotect='pbody';}
if($audar==3){$mprotect='pnogi';}

$uron=rand($ass['umin'],$ass['umax']);

$krit=rand(1,100);
if($krit<=$ass['krit']){

$makrit=rand(1,100);
if($makrit<=$mob['antikrit']){

$msg=rand(0,2);
if($msg=="0"){$sms="$ass[name] наносит крит-удар $kuda, но $mob[name] блокирует!";}
if($msg=="1"){$sms="$ass[name] бьёт крит-удар $kuda, но $mob[name] пригнулся!";}
if($msg=="2"){$sms="$ass[name] наносит крит-удар $kuda, но $mob[name] отпрыгивает!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");
}else{
$mno=round(($uron/100)*$ass['ukrit']);
$uron=$uron+$mno;
$uron=$uron-$mob[$mprotect];
$uron=round($uron*$bonus);
if($uron<=0){$uron=round(0,1);}
$newmob=$newmob-$uron;

$msg=rand(0,2);
if($msg=="0"){$sms="$ass[name] наносит крит-удар $kuda $mob[name]! -$uron";}
if($msg=="1"){$sms="$ass[name] бьёт крит-удар $kuda $mob[name]! -$uron";}
if($msg=="2"){$sms="$ass[name] наносит крит-удар $kuda $mob[name]! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");
}
}else{
$uron=$uron-$mob[$mprotect];
$uron=round($uron*$bonus);
if($uron<=0){$uron=round(0,1);}
$newmob=$newmob-$uron;

$msg=rand(0,2);
if($msg=="0"){$sms="$ass[name] бьёт $mob[name] $kuda! -$uron";}
if($msg=="1"){$sms="$ass[name] атакует $mob[name] $kuda! -$uron";}
if($msg=="2"){$sms="$ass[name] бьёт $mob[name] $kuda! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");
}
}else{
$newmob=$newmob;

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] пригнулся от удара $ass[name]!";}
if($msg=="1"){$sms="$mob[name] блокировал удар $ass[name]!";}
if($msg=="2"){$sms="$mob[name] увернулся от удара $ass[name]!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='user',place='battle',timer='$timer'");
}
//////////////////
///////////////////
if($mudar==1){$bonus=1.25;$kuda='в голову';}
if($mudar==2){$bonus=1;$kuda='по туловищу';}
if($mudar==3){$bonus=0.70;$kuda='по ногам';}

if($ablock!=$mudar){
////////////////////////////////////////////////////////
//////////////////////////////////////////////////////
switch($mudar){
case '1':
$protect=$ass['pgolova'];
break;
case '2':
$protect=$ass['pbody'];
break;
case '3':
$protect=$ass['pnogi'];
break;
}
//////////////////////////////////////////////////////
/////////////////////////////////////////////////////
//////////////////////////////////////////////////////
$uron=rand($mob['umin'],$mob['umax']);

$krit=rand(1,100);
if($krit<=$mob['krit']){

$makrit=rand(1,100);
if($makrit<=$ass['antikrit']){

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] наносит крит-удар $kuda, но $ass[name] блокирует!";}
if($msg=="1"){$sms="$mob[name] бьёть крит-удар $kuda, но $ass[name] пригнулся!";}
if($msg=="2"){$sms="$mob[name] наносит крит-удар $kuda, но $ass[name] отпрыгивает!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");

}
$mno=round(($uron/100)*$mob['ukrit']);
$uron=$uron+$mno;
$uron=$uron-$protect;
$uron=round($uron*$bonus);
if($uron<=0){$uron=round(0,1);}
$newhp=$ass['hp']-$uron;

mysql_query("UPDATE `asasins` SET `hp` = '$newhp' WHERE `id`='$a[asasin]'");

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] наносит крит-удар $kuda $ass[name]! -$uron";}
if($msg=="1"){$sms="$mob[name] бьёт крит-удар $kuda $ass[name]! -$uron";}
if($msg=="2"){$sms="$mob[name] наносит крит-удар $kuda $ass[name]! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");
}
}else{
$uron=$uron-$protect;
$uron=round($uron*$bonus);
if($uron<=0){$uron=round(0,1);}
$newhp=$ass['hp']-$uron;

mysql_query("UPDATE `asasins` SET `hp` = '$newhp' WHERE `id`='$a[asasin]'");

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] сильно бьёт $kuda $ass[name]! -$uron";}
if($msg=="1"){$sms="$mob[name] атакует $kuda $ass[name]! -$uron";}
if($msg=="2"){$sms="$mob[name] метко бьёт $kuda $ass[name]! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");
}
}else{
$msg=rand(0,2);
if($msg=="0"){$sms="$ass[name] пригнулся от удара!";}
if($msg=="1"){$sms="$ass[name] блокировал удар!";}
if($msg=="2"){$sms="$ass[name] увернулся от удара!";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");

}
mysql_query("UPDATE `mobs` SET `hp` = '$newmob' WHERE `id` = '$m[mob]'");
/////////////////////////////////////////////////
boi_konec('go'); //в бой




}
/////страница!!начало
if($_GET['mod']=='ataka'){
ataka($log,$pas,$ass,$a,$m,$pit,$mob,$timer,$udata,$udar,$usr);
}else{
mein($log,$pas,$ass,$a,$m,$pit,$mob,$udata,$udar,$usr,$p);
}

include($path.'inc/down.php');
?>
