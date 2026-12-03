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
include_once($path.'inc/boi_nagrada.php');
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
/* Рейты и награда за бой живут в inc/boi_nagrada.php: тот же расчёт
   нужен автобою, и копия формул разошлась бы с этой при первой правке. */
boi_rejty($mob, $udata, $log);

$req = mysql_query("SELECT * FROM `pit` WHERE `usr` = '$log' and `status` = 'on'");
$avto=mysql_num_rows($req);
if($avto==1){
$pit = mysql_fetch_array($req);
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

/* Сам расчёт живёт в inc/boi_nagrada.php - тем же ударом бьёт автобой. */
$uron=boi_uron_po_mobu($udata,$mob,$bonus);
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
/* Расчёт удара монстра тоже общий (inc/boi_nagrada.php): четверть
   урона проходит всегда, но один удар не снимает больше трети
   здоровья. Иначе одетый игрок был неуязвим, а раздетый умирал за
   пять ходов. */
$probil = boi_probil_zashitu($udata,$mob,$bonus);
$uron   = boi_uron_po_igroku($udata,$mob,$bonus);

if ($probil){ // пробил защиту - бьёт в полную силу

$newhp=$udata['hp']-$uron+$mag['plushp'];


mysql_query("UPDATE `users` SET `hp` = '$newhp' WHERE `usr` = '$log'");

$msg=rand(0,2);
if($msg=="0"){$sms="$mob[name] сильно бьёт $kuda! -$uron";}
if($msg=="1"){$sms="$mob[name] атакует $kuda! -$uron";}
if($msg=="2"){$sms="$mob[name] метко бьёт $kuda! -$uron";}

mysql_query("INSERT INTO log SET usr='$log',text='$sms',kto='enemy',place='battle',timer='$timer'");
}else{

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
