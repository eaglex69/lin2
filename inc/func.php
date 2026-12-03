<?php
defined('PROTECTOR') or die('Error: restricted access');

/* С какого уровня можно поднимать другим рейтинг (карму).
   Раньше в коде стояло 101, а выше 85 в игре не растут. */
if (!defined('KARMA_S_URO')) { define('KARMA_S_URO', 20); }

/* ------------------------------------------------------------------
   Смайлы. Папки pic/smiles может не быть вовсе - раньше каждая
   страница звала opendir() напрямую, и на PHP 8 отсутствие папки
   роняло страницу целиком: чат, почта, блоги и форум открывались
   пустыми. Теперь список берётся один раз и спокойно бывает пустым.
   ------------------------------------------------------------------ */
function smaily_spisok()
{
    static $spisok = null;
    if ($spisok !== null) { return $spisok; }

    global $path;
    $papka = (isset($path) ? $path : '') . 'pic/smiles';
    $spisok = array();
    if (is_dir($papka)) {
        $ruka = @opendir($papka);
        if ($ruka) {
            while (($fajl = readdir($ruka)) !== false) {
                if (preg_match('~\.(gif|png)$~i', $fajl)) { $spisok[] = $fajl; }
            }
            closedir($ruka);
        }
    }
    sort($spisok);
    return $spisok;
}

/* Меняем в тексте :код на картинку. Нет картинок - текст как был. */
function smaily($tekst)
{
    global $path;
    $pri = (isset($path) ? $path : '');
    $spisok = smaily_spisok();
    /* Длинные коды раньше коротких: иначе :smeh внутри :smehi
       подменился бы кусками. */
    usort($spisok, 'smaily_dlinnee');
    foreach ($spisok as $fajl) {
        $kod = preg_replace('~\.(gif|png)$~i', '', $fajl);
        $tekst = str_replace(':' . $kod,
            ' <img src="' . $pri . 'pic/smiles/' . $fajl . '" alt=":' . $kod . '" class="smail"/> ', $tekst);
    }
    return $tekst;
}

function smaily_dlinnee($a, $b)
{
    return strlen($b) - strlen($a);
}

/* Панель выбора смайлов под полем ввода. Пустая папка - ничего не
   рисуем, чтобы не оставлять кнопку, открывающую пустоту.
   $pole - имя поля, куда класть код смайла. */
function smaily_panel($pole = 'zin', $v_ryadu = 7)
{
    $spisok = smaily_spisok();
    if (!$spisok) { return; }
    global $path;
    $pri  = (isset($path) ? $path : '');
    $pole = htmlspecialchars($pole, ENT_QUOTES);

    echo '<script type="text/javascript">'
       . 'function smail_vstavit(kod, pole){'
       . 'var f=document.getElementsByName(pole)[0];'
       . 'if(f){f.value+=" "+kod+" ";f.focus();}return false;}'
       . 'function smail_panel(){'
       . 'var t=document.getElementById("okno_smailov");'
       . 'if(t){t.style.display=(t.style.display=="none")?"":"none";}return false;}'
       . '</script>';

    echo '<input class="button_medium4" type="button" value="Смайлы" onclick="smail_panel()"/>';
    echo '<table id="okno_smailov" class="smaily" style="display:none"><tr>';
    $n = 0;
    foreach ($spisok as $fajl) {
        if ($n > 0 && $n % $v_ryadu == 0) { echo '</tr><tr>'; }
        $kod = ':' . preg_replace('~\.(gif|png)$~i', '', $fajl);
        echo '<td onclick="smail_vstavit(\'' . $kod . '\',\'' . $pole . '\')" title="' . $kod . '">'
           . '<img src="' . $pri . 'pic/smiles/' . $fajl . '" alt="' . $kod . '" class="smail"/></td>';
        $n++;
    }
    echo '</tr></table>';
}

/* Кто-то постучался в служебную страницу без прав.
   Отмечаем это в общем журнале - наказание решает администратор,
   а не сама страница. */
function ohrana_zapis($kto, $stranica)
{
    $kto      = mysql_real_escape_string((string)$kto);
    $stranica = mysql_real_escape_string((string)$stranica);
    $kogda    = date('d.m.Y H:i');
    mysql_query("INSERT INTO `logi` (`id`, `tip`, `text`) VALUES
        (NULL, 'ohrana', 'Игрок $kto постучался в $stranica - $kogda')");
}

function str2gradient($text,$from='', $to='', $mode="hex")
 {
 if($mode=="hex")
 {
 $to = hexdec($to[0].$to[1]).",".hexdec($to[2].$to[3]).",".hexdec($to[4].$to[5]);
 $from = hexdec($from[0].$from[1]).",".hexdec($from[2].$from[3]).",".hexdec($from[4].$from[5]);
 }

 if( empty($text) )
 return '';
 else
 $levels=strlen($text);

 if (empty($from))
 $from = array(0,0,255);
 else
 $from = explode(",", $from);

 if (empty($to))

 $to = array(255,0,0);
 else
 $to = explode(",", $to);

 $output = "";

 for ($i=1;$i<=$levels;$i++)
 {
 for ($ii=0;$ii<4;$ii++)
 {

 $tmp[$ii] = $from[$ii] - $to[$ii];
 $tmp[$ii] = floor($tmp[$ii] / $levels);
 $rgb[$ii] = $from[$ii] -($tmp[$ii] * $i);

 if ($rgb[$ii] > 255) $rgb[$ii] = 255;

 $rgb[$ii] = dechex($rgb[$ii]);
 $rgb[$ii] = strtoupper($rgb[$ii]);

 if (strlen($rgb[$ii]) < 2) $rgb[$ii] = "0$rgb[$ii]";
 }
 $output .= "<font color=\"#".$rgb[0].$rgb[1].$rgb[2]."\">" . $text[$i -1 ] . "</font>";
 }
 return $output."\n";
 }


//////////БОИ
function going(){
global $in_battle,$inpk,$inar,$inzasada;
///////////////////////////////БОЙ/////////////////////
if ($in_battle=='1'){
header ('Location: battle.php?');exit;
}
/////////////////////////////////////////////////////////////////
elseif ($inpk=='1'){
header ('Location: pk.php?');exit;
}
///////////////////////////////////////////////////////////////////
elseif ($inar=='1'){
header ('Location: combat.php?');exit;
}
}


//////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
///////////////////// 		Event MOB 		/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

function domin_eve_mob(){
global $udata;
$date = date("d.m.Y");
$times = date("H:i");


//$timeevent = mysql_fetch_array(mysql_query("SELECT * FROM `time`")); // откроем таблицу времени
$dabar = time();

$datans = date("H:i");

if ($datans == '00:25'){ // в 3 часа дня воскресенье



$avto=mysql_num_rows(mysql_query("SELECT * FROM `eve_mob`"));
if($avto > 0){


if (empty($i)){$i=1;}
while ($i <= 3){

$req = mysql_query("SELECT * FROM `eve_mob` ORDER BY `skoko` DESC LIMIT 1");
$mag = mysql_fetch_array($req);


if ($i==1) {$mesto="1"; $col=45;}
if ($i==2) {$mesto="2"; $col=30;}
if ($i==3) {$mesto="3"; $col=20;}
if ($i==3){$br="<hr/><br/><br/>";}

//перед тем, что бы писать первого, чистим таблицу


if (empty($mag['usr'])){$mag['usr']="Пусто";}
$msg = ".:: <b>$mag[usr]</b> победитель эвента <font color=#8B475D>\"Убийца монстров\"</font> занявший $mesto место от $date . Награда $col Coin of Luck $br ";
mysql_query("INSERT INTO event SET data='$date',text='$msg'"); // пишем что победитель и место
mysql_query("DELETE FROM `eve_mob` WHERE `usr` = '$mag[usr]'");//удаляем первого

$time = date("H:i d.m.y");
$msg = ".:: <b>$mag[usr]</b> победитель эвента <font color=#8B475D>\"Убийца монстров\"</font> занявший $mesto место от $date . Награда $col Coin of Luck! ";
mysql_query("INSERT INTO `msg_r` SET `user_from` = 'Система', `user_to` = '$mag[usr]', `time` = '$time', `read` = 1, `mail_msg` = '$msg'"); // отправляем сообщение


$requs = mysql_query("SELECT * FROM `users` WHERE `usr`='$mag[usr]'");
$usr = mysql_fetch_array($requs);
$col=$usr['almaz']+$col; // плюсуем награду к тому что есть

mysql_query("UPDATE `users` SET `almaz` = '$col' WHERE `usr` = '$mag[usr]'");// даем награды за приз места

$i++;}

mysql_query("DELETE FROM `eve_mob`");//чистим логи всех участников
}

$newtm = time()+604800;
mysql_query("UPDATE `time` SET `eve_mob` = '$newtm'"); //  записуем следущее время запуска
}}


//////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
///////////////////// 		Event PK 		/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

function domin_eve_pk(){
global $udata;
$date = date("d.m.Y");
$times = date("H:i");


//$timeevent = mysql_fetch_array(mysql_query("SELECT * FROM `time`")); // откроем таблицу времени
$dabar = time();


$datans = date("H:i");

if ($datans == '00:25'){ // в 3 часа дня воскресенье



$avto=mysql_num_rows(mysql_query("SELECT * FROM `eve_pk`"));
if($avto > 0){


if (empty($i)){$i=1;}

while ($i <= 3){

$req = mysql_query("SELECT * FROM `eve_pk` ORDER BY `skoko` DESC LIMIT 1");
$mag = mysql_fetch_array($req);


if ($i==1) {$mesto="1"; $col=40;}
if ($i==2) {$mesto="2"; $col=25;}
if ($i==3) {$mesto="3"; $col=15;}
if ($i==3){$br="<hr/><br/><br/>";}

if (empty($mag['usr'])){$mag['usr']="Пусто";}
$msg = ".:: <b> $mag[usr]</b> победитель эвента <font color=#B22222>\"Убийца в PK\"</font> занявший $mesto место от $date . Награда $col Coin of Luck $br  ";
mysql_query("INSERT INTO event SET data='$date',text='$msg'"); // пишем что победитель и место
mysql_query("DELETE FROM `eve_pk` WHERE `usr` = '$mag[usr]'");//удаляем первого


$time = date("H:i d.m.y");
$msg = ".:: <b> $mag[usr]</b> победитель эвента <font color=#B22222>\"Убийца в PK\"</font> занявший $mesto место от $date . Награда $col Coin of Luck! ";
mysql_query("INSERT INTO `msg_r` SET `user_from` = 'Система', `user_to` = '$mag[usr]', `time` = '$time', `read` = 1, `mail_msg` = '$msg'"); // отправляем сообщение

$requs = mysql_query("SELECT * FROM `users` WHERE `usr`='$mag[usr]'");
$usr = mysql_fetch_array($requs);
$col=$usr['almaz']+$col; // плюсуем награду к тому что есть

mysql_query("UPDATE `users` SET `almaz` = '$col' WHERE `usr` = '$mag[usr]'");// даем награды за приз места

$i++;}

mysql_query("DELETE FROM `eve_pk`");//чистим логи всех участников

}
$newtm = time()+604800;
mysql_query("UPDATE `time` SET `eve_pk` = '$newtm'"); //  записуем следущее время запуска

}}

function domin_eve_mob_w(){
global $udata;
$date = date("d.m.Y");
$times = date("H:i");
$dabar = time();
$datans = date("H:i-w");
if ($datans == '00:00-0'){ // в 3 часа дня воскресенье
$avto=mysql_num_rows(mysql_query("SELECT * FROM `eve_mob_w`"));
if($avto> 0){
if (empty($i)){$i=1;}
while ($i <= 3){
$req = mysql_query("SELECT * FROM `eve_mob_w` ORDER BY `skoko` DESC LIMIT 1");
$mag= mysql_fetch_array($req);
if ($i==1) {$mesto="1"; $col=180;}
if ($i==2) {$mesto="2"; $col=120;}
if ($i==3) {$mesto="3"; $col=80;}
if ($i==3){$br="<hr/><br/><br/>";}
if (empty($mag['usr'])){$mag['usr']="Пусто";}
$msg = ".:: <b>$mag[usr]</b> победитель недельного эвента <font color=#8B475D>\"Убийца монстров\"</font> занявший $mesto место от $date . Награда $col Coin of Luck $br ";
mysql_query("INSERT INTO event_w SET data='$date',text='$msg'"); // пишем что победитель и место
mysql_query("DELETE FROM `eve_mob_w` WHERE `usr` = '$mag[usr]'");//удаляем первого
$time = date("H:i d.m.y");
$msg = ".:: <b>$mag[usr]</b> победитель недельного эвента <font color=#8B475D>\"Убийца монстров\"</font> занявший $mesto место от $date . Награда $col Coin of Luck! ";
mysql_query("INSERT INTO `msg_r` SET `user_from` = 'Система', `user_to` = '$mag[usr]', `time` = '$time', `read` = 1, `mail_msg` = '$msg'"); // отправляем сообщение
$requ = mysql_query("SELECT * FROM `users` WHERE `usr`='$mag[usr]'");
$usr = mysql_fetch_array($requ);
$colmob=$usr['almaz']+$col; // плюсуем награду к тому что есть
mysql_query("UPDATE `users` SET `almaz` = '$colmob' WHERE `usr` = '$mag[usr]'");// даем награды за приз места
$i++;}
mysql_query("DELETE FROM `eve_mob_w`");//чистим логи всех участников
}
$newtm = time()+604800;
mysql_query("UPDATE `time` SET `eve_mob_w` = '$newtm'"); // записуем следущее время запуска
}}


function domin_eve_pk_w(){
global $udata;
$date = date("d.m.Y");
$times = date("H:i");
$dabar = time();
$datans = date("H:i-w");
if ($datans == '00:00-0'){ // в 3 часа дня воскресенье
$avto=mysql_num_rows(mysql_query("SELECT * FROM `eve_pk_w`"));
if($avto > 0){
if (empty($i)){$i=1;}
while ($i <= 3){
$req = mysql_query("SELECT * FROM `eve_pk_w` ORDER BY `skoko` DESC LIMIT 1");
$mag = mysql_fetch_array($req);
if ($i==1) {$mesto="1"; $col=160;}
if ($i==2) {$mesto="2"; $col=100;}
if ($i==3) {$mesto="3"; $col=60;}
if ($i==3){$br="<hr/><br/><br/>";}
if (empty($mag['usr'])){$mag['usr']="Пусто";}
$msg = ".:: <b>$mag[usr]</b> победитель эвента <font color=#8B475D>\"Убийца РК\"</font> занявший $mesto место от $date . Награда $col Coin of Luck $br ";
mysql_query("INSERT INTO event_w SET data='$date',text='$msg'"); // пишем что победитель и место
mysql_query("DELETE FROM `eve_pk_w` WHERE `usr` = '$mag[usr]'");//удаляем первого
$time = date("H:i d.m.y");
$msg = ".:: <b>$mag[usr]</b> победитель эвента <font color=#8B475D>\"Убийца РК\"</font> занявший $mesto место от $date . Награда $col Coin of Luck! ";
mysql_query("INSERT INTO `msg_r` SET `user_from` = 'Система', `user_to` = '$mag[usr]', `time` = '$time', `read` = 1, `mail_msg` = '$msg'"); // отправляем сообщение
$requs = mysql_query("SELECT * FROM `users` WHERE `usr`='$mag[usr]'");
$usr = mysql_fetch_array($requs);
$col=$usr['almaz']+$col; // плюсуем награду к тому что есть
mysql_query("UPDATE `users` SET `almaz` = '$col' WHERE `usr` = '$mag[usr]'");// даем награды за приз места
$i++;}
mysql_query("DELETE FROM `eve_pk_w`");//чистим логи всех участников
}
$newtm = time()+604800;
mysql_query("UPDATE `time` SET `eve_pk_w` = '$newtm'"); // записуем следущее время запуска
}}

function domin_eve_fish_w(){
global $udata;
$date = date("d.m.Y");
$times = date("H:i");
$dabar = time();
$datans = date("H:i-w");
if ($datans == '00:00-0'){ // в 3 часа дня воскресенье
$avto=mysql_num_rows(mysql_query("SELECT * FROM `fish_log_w`"));
if($avto > 0){
if (empty($i)){$i=1;}
while ($i <= 3){
$req = mysql_query("SELECT * FROM `fish_log_w` ORDER BY `skoko` DESC LIMIT 1");
$mag = mysql_fetch_array($req);
if ($i==1) {$mesto="1"; $col=160;}
if ($i==2) {$mesto="2"; $col=100;}
if ($i==3) {$mesto="3"; $col=60;}
if ($i==3){$br="<hr/><br/><br/>";}
if (empty($mag['usr'])){$mag['usr']="Пусто";}
$msg = ".:: <b>$mag[usr]</b> победитель эвента <font color=#8B475D>\"Недельный рыбак\"</font> занявший $mesto место от $date . Награда $col Coin of Luck $br ";
mysql_query("INSERT INTO event_w SET data='$date',text='$msg'"); // пишем что победитель и место
mysql_query("DELETE FROM `fish_log_w` WHERE `usr` = '$mag[usr]'");//удаляем первого
$time = date("H:i d.m.y");
$msg = ".:: <b>$mag[usr]</b> победитель эвента <font color=#8B475D>\"Недельный рыбак\"</font> занявший $mesto место от $date . Награда $col Coin of Luck! ";
mysql_query("INSERT INTO `msg_r` SET `user_from` = 'Система', `user_to` = '$mag[usr]', `time` = '$time', `read` = 1, `mail_msg` = '$msg'"); // отправляем сообщение
$requs = mysql_query("SELECT * FROM `users` WHERE `usr`='$mag[usr]'");
$usr = mysql_fetch_array($requs);
$col=$usr['almaz']+$col; // плюсуем награду к тому что есть
mysql_query("UPDATE `users` SET `almaz` = '$col' WHERE `usr` = '$mag[usr]'");// даем награды за приз места
$i++;}
mysql_query("DELETE FROM `fish_log_w`");//чистим логи всех участников
}
$newtm = time()+604800;
mysql_query("UPDATE `time` SET `fish_log_w` = '$newtm'"); // записуем следущее время запуска
}}

////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
///////////////////// 		Event FISH 		/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

function domin_eve_fish(){
global $udata;
$date = date("d.m.Y");
$times = date("H:i");


//$timeevent = mysql_fetch_array(mysql_query("SELECT * FROM `time`")); // откроем таблицу времени
$dabar = time();


$datans = date("H:i");

if ($datans == '00:25'){ // в 3 часа дня воскресенье



$avto=mysql_num_rows(mysql_query("SELECT * FROM `fish_log`"));
if($avto > 0){


if (empty($i)){$i=1;}

while ($i <= 3){

$req = mysql_query("SELECT * FROM `fish_log` ORDER BY `skoko` DESC LIMIT 1");
$mag = mysql_fetch_array($req);


if ($i==1) {$mesto="1"; $col=40;}
if ($i==2) {$mesto="2"; $col=25;}
if ($i==3) {$mesto="3"; $col=15;}
if ($i==3){$br="<hr/><br/><br/>";}

if (empty($mag['usr'])){$mag['usr']="Пусто";}
$msg = ".:: <b> $mag[usr]</b> победитель эвента <font color=#527F3F>\"Рыбак\"</font> занявший $mesto место от $date . Награда $col Coin of Luck $br  ";
mysql_query("INSERT INTO event SET data='$date',text='$msg'"); // пишем что победитель и место
mysql_query("DELETE FROM `fish_log` WHERE `usr` = '$mag[usr]'");//удаляем первого


$time = date("H:i d.m.y");
$msg = ".:: <b> $mag[usr]</b> победитель эвента <font color=#527F3F>\"Рыбак\"</font> занявший $mesto место от $date . Награда $col Coin of Luck! ";
mysql_query("INSERT INTO `msg_r` SET `user_from` = 'Система', `user_to` = '$mag[usr]', `time` = '$time', `read` = 1, `mail_msg` = '$msg'"); // отправляем сообщение

$requs = mysql_query("SELECT * FROM `users` WHERE `usr`='$mag[usr]'");
$usr = mysql_fetch_array($requs);
$col=$usr['almaz']+$col; // плюсуем награду к тому что есть

mysql_query("UPDATE `users` SET `almaz` = '$col' WHERE `usr` = '$mag[usr]'");// даем награды за приз места

$i++;}

mysql_query("DELETE FROM `fish_log`");//чистим логи всех участников

}
$newtm = time()+604800;
mysql_query("UPDATE `time` SET `eve_fish` = '$newtm'"); //  записуем следущее время запуска

}}


//////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////


function auto_clean(){
global $log;

$req = mysql_query("SELECT * FROM `log` WHERE `usr` = '$log' LIMIT 20");
$avto = mysql_num_rows($req);
if($avto>='20'){
$lim=round($avto/2);
mysql_query("DELETE FROM `log` WHERE `usr` = '$log' LIMIT $lim");
}
}
///////////////////////////////////
function del_log($lpl){
global $log;
mysql_query("DELETE FROM `log` WHERE `usr` = '$log' and `place` = '$lpl'");
}
/////// лог для окресностей
function log_msg_okr($tlog){
global $log;

$req=mysql_query("SELECT * FROM log WHERE usr = '$log' and place='$tlog' ORDER BY id DESC LIMIT 1");
$avto = mysql_num_rows($req);
if($avto>=1){
echo'<div class="logtext">';
While($ilok = mysql_fetch_assoc($req))
{
if($ilok['kto']=='system'){$color='grey';}
if($ilok['kto']=='user'){$color='green';}
if($ilok['kto']=='enemy'){$color='red';}
echo '<small><font color="'.$color.'">'.$ilok['text'].'</font></small><br/>';
}
echo'</div>';
}
mysql_query("DELETE FROM log WHERE usr = '$log' and place='$tlog'");
}
//////////////////////////////////////////////////////

/////// лог для PK
function log_msg_pk($tlog){
global $log;

$req=mysql_query("SELECT * FROM logpk WHERE usr = '$log' and place='$tlog' and new >= '1' ORDER BY id DESC");
$avto = mysql_num_rows($req);
if($avto>=1){
echo'<hr>';
While($ilok = mysql_fetch_assoc($req))
{
if($ilok['kto']=='system'){$color='grey';}
if($ilok['kto']=='user'){$color='green';}
if($ilok['kto']=='enemy'){$color='red';}
echo '<small><font color="'.$color.'">'.$ilok['text'].'</font></small><br/>';
}
echo'<hr>';
}
mysql_query("DELETE FROM logpk WHERE usr = '$log' and place='$tlog' and new >= '1'");

}
//////////////////////////////////////////////////////
// лог для АРЕНЫ
function log_msg_ar($tlog){
global $log;

$req=mysql_query("SELECT * FROM logar WHERE usr = '$log' and place='$tlog' and new >= '1' ORDER BY id DESC");
$avto = mysql_num_rows($req);
if($avto>=1){
echo'<hr>';
While($ilok = mysql_fetch_assoc($req))
{
if($ilok['kto']=='system'){$color='grey';}
if($ilok['kto']=='user'){$color='green';}
if($ilok['kto']=='enemy'){$color='red';}
echo '<small><font color="'.$color.'">'.$ilok['text'].'</font></small><br/>';
}
echo'<hr>';
}
mysql_query("DELETE FROM logar WHERE usr = '$log' and place='$tlog' and new >= '1'");

}
//////////////////////////////////////////////////////


function log_msg($tlog){
global $log;

$req=mysql_query("SELECT * FROM log WHERE usr = '$log' and place='$tlog' ORDER BY id DESC LIMIT 6");
$avto = mysql_num_rows($req);
// было if($avto==1): лог показывался, только когда строка ровно одна,
// то есть почти никогда - после первого же обмена ударами он исчезал
if($avto>=1){
echo'<div class="logtext">';
While($ilok = mysql_fetch_assoc($req))
{
if($ilok['kto']=='system'){$color='grey';}
if($ilok['kto']=='user'){$color='green';}
if($ilok['kto']=='enemy'){$color='red';}
echo '<small><font color="'.$color.'">'.$ilok['text'].'</font></small><br/>';
}
echo'</div>';
}
}


function idlog_online($idlog){

$reqi = mysql_query("SELECT lvl,storona,dostup,clan,usr FROM `users` WHERE `usr` = '$idlog' LIMIT 1");
// //////////////////////////
$avto = mysql_num_rows($reqi);
if($avto>=1){

$ref = mysql_fetch_assoc($reqi);

//картинка клана 
if(!empty($ref['clan'])){
$req = mysql_query("SELECT `emblema` FROM `clan` WHERE `lider` = '$ref[clan]'");
$wh = mysql_fetch_array($req);

if(!empty($wh['emblema'])){
$pic = "<img src=\"pic/clan/$wh[emblema]\" alt=\"clan\"/>";}}


if ($ref['dostup']==5){$color="<font color=lime>";}
if ($ref['dostup']==4){$color="<font color=lime>";}
if ($ref['dostup']>=2 && $ref['dostup']<4){$color="<font color=#547ef4>";}
if ($ref['dostup']>=2 && $ref['dostup']<4){$color="<font color=#547ef4>";}
if ($ref['dostup']<2){
$req222 = mysql_query("SELECT * FROM `color_akk` WHERE `usr` = '$ref[usr]' LIMIT 1"); 
$avto=mysql_num_rows($req222);
if($avto==1){
$cl = mysql_fetch_array($req222);
$color = "<font color=#$cl[color]>";}else{
$cl = "";}
}


echo '<br><a href="search.php?nick='.$idlog.'&amp;go=go"><img src="pic/12-12-12.png" alt="pic" />  '.$color.' '.$idlog.'<font color=#ffffcc>, </font> <font color=#ffffcc>'.$ref['lvl'].' уровень</font></a> </font></br>';
}
}


function idlog_2($idlog){

$reqi = mysql_query("SELECT lvl,storona,dostup,karma,clan FROM `users` WHERE `usr` = '$idlog' LIMIT 1");
// //////////////////////////
$avto = mysql_num_rows($reqi);
if($avto>=1){

$ref = mysql_fetch_assoc($reqi);

//картинка клана 
if(!empty($ref['clan'])){
$req = mysql_query("SELECT `emblema` FROM `clan` WHERE `lider` = '$ref[clan]'");
$wh = mysql_fetch_array($req);

if(!empty($wh['emblema'])){
$pic = "<img src=\"pic/clan/$wh[emblema]\" alt=\"clan\"/>";}}


if ($ref['dostup']==5){$color="<font color=lime>";}
if ($ref['dostup']==4){$color="<font color=lime>";}
if ($ref['dostup']>=2 && $ref['dostup']<4){$color="<font color=#547ef4>";}
if ($ref['dostup']<2){
$req222 = mysql_query("SELECT * FROM `color_akk` WHERE `usr` = '$ref[usr]' LIMIT 1"); 
$avto=mysql_num_rows($req222);
if($avto==1){
$cl = mysql_fetch_array($req222);
$color = "<font color=#$cl[color]>";}else{
$cl = "";}
}
if ($ref['karma']>=1){$color="<font color=#D80000>";}
echo ' '.$color.'<b>'.$idlog.'</b>  </font> <font color=grey>['.$ref['lvl'].']</font> '.$pic.' ';
}
}





function idlog($idlog){

$reqi = mysql_query("SELECT lvl,storona,dostup,karma,clan FROM `users` WHERE `usr` = '$idlog' LIMIT 1");
// //////////////////////////
$avto = mysql_num_rows($reqi);
if($avto>=1){

$ref = mysql_fetch_assoc($reqi);

//картинка клана 
if(!empty($ref['clan'])){
$req = mysql_query("SELECT `emblema` FROM `clan` WHERE `lider` = '$ref[clan]'");
$wh = mysql_fetch_array($req);

if(!empty($wh['emblema'])){
$pic = "<img src=\"pic/clan/$wh[emblema]\" alt=\"clan\"/>";}}

if ($ref['dostup']==5){$color="<font color=lime>";}
if ($ref['dostup']==4){$color="<font color=lime>";}
if ($ref['dostup']>=2 && $ref['dostup']<4){$color="<font color=#547ef4>";}
if ($ref['dostup']<2){
$req222 = mysql_query("SELECT * FROM `color_akk` WHERE `usr` = '$ref[usr]' LIMIT 1"); 
$avto=mysql_num_rows($req222);
if($avto==1){
$cl = mysql_fetch_array($req222);
$color = "<font color=#$cl[color]>";}else{
$cl = "";}
}
if ($ref['karma']>=1){$color="<font color=#D80000>";}
echo ' '.$pic.'<a href="search.php?nick='.$idlog.'&amp;go=go"> '.$color.''.$idlog.'</font></a> ';
}
}


///РЕФЕРАЛЫ
function ref(){
global $log,$udata;

if(!empty($udata['ref'])){

$avtoref = mysql_num_rows(mysql_query("SELECT * FROM `ref` WHERE `ref` = '$udata[ref]'  and `usr` = '$log'  and `tip` = '500' LIMIT 1"));

//-- +50col при 150 уровне --// 
if($udata['lvl']>=150 and $avtoref==0){

$req = mysql_query("SELECT `almaz` FROM `users` WHERE `usr` = '$udata[ref]' LIMIT 1");
// //////////////////////////
$avto = mysql_num_rows($req);

if ($avto == 1) {
    $refer = mysql_fetch_assoc($req);
    
    $refer['almaz']=$refer['almaz']+50; // 50 col
    
    mysql_query("UPDATE users SET almaz = '$refer[almaz]' WHERE usr = '$udata[ref]' LIMIT 1");
	//---создаём таблицу вознагрождения--//	
	$data = date("y/m/d H:i:s", strtotime("+20 seconds"));
	mysql_query("INSERT INTO `ref` SET `usr` = '$log',`ref` = '$udata[ref]',`tip` = '500',`data` = '$data'");
	}}

//-------------------------------	---------------- 	-------------------
//-- +5 коп при 10 уровне --// 
$avtoref = mysql_num_rows(mysql_query("SELECT * FROM `ref` WHERE `ref` = '$udata[ref]'  and `usr` = '$log'  and `tip` = '5' LIMIT 1"));

if($udata['lvl']>=3 and $avtoref==0){

$req = mysql_query("SELECT `wmr` FROM `users` WHERE `usr` = '$udata[ref]' LIMIT 1");
// //////////////////////////
$avto = mysql_num_rows($req);

if ($avto == 1) {
    $refer = mysql_fetch_assoc($req);
    
    $refer['wmr']=$refer['wmr']+5; // 500 коп = 5 руб
    
    mysql_query("UPDATE users SET wmr = '$refer[wmr]' WHERE usr = '$udata[ref]' LIMIT 1");
	//---создаём таблицу вознагрождения--//	
	$data = date("y/m/d H:i:s", strtotime("+20 seconds"));
	mysql_query("INSERT INTO `ref` SET `usr` = '$log',`ref` = '$udata[ref]',`tip` = '5',`data` = '$data'");
	
}}
//--------------------------------

}}
/////////////////////




function clanwarn(){
global $log,$udata;
$time=time();
///////
$req = mysql_query("SELECT * FROM `clanwar` WHERE `timeout`<'$time' and `clan`='$udata[clan]'");
////////////////////////////
$avto=mysql_num_rows($req);
if($avto>=1){
mysql_query("DELETE FROM `clanwar` WHERE `usr` = '$log'");
}
}
//////////////////////


//////////////////////Color akk/////////////////////////////////////////////////////////////////////////////////////////////////////////////////
function color_akk(){
global $log,$udata;
$time=time()+5;
///////
$req = mysql_query("SELECT * FROM `color_akk` WHERE `time`<='$time' Limit 1");
$avto=mysql_num_rows($req);

if($avto==1){
   $col = mysql_fetch_array($req);
      
mysql_query("DELETE FROM `color_akk` WHERE `id` = '$col[id]' LIMIT 1");
}
}
////////////////////////

//////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////БАФЫ/////////////////////////////////////////////////////////////////////////////////////////////////////////////////
function baf(){
global $log,$udata;
$time=time();
///////
$req = mysql_query("SELECT * FROM `baf` WHERE `time`<='$time' and `usr`='$log'");
$avto=mysql_num_rows($req);

if($avto>=1){

$patt=$udata['patt'];
$matt=$udata['matt'];
$pdef=$udata['pdef'];
$mdef=$udata['mdef'];

// снимаем каждый просроченный баф отдельно, иначе статы бафа остаются навсегда
while ($mag = mysql_fetch_array($req)){

$patt=$patt-$mag['bafat'];
$matt=$matt-$mag['bafat'];
$pdef=$pdef-$mag['pmdef'];
$mdef=$mdef-$mag['pmdef'];

mysql_query("DELETE FROM `baf` WHERE `id` = '$mag[id]' LIMIT 1");
}

if($patt<0){$patt=0;}
if($matt<0){$matt=0;}
if($pdef<0){$pdef=0;}
if($mdef<0){$mdef=0;}

mysql_query("UPDATE `users` SET
         `patt` = '$patt',
         `matt` = '$matt',
         `pdef` = '$pdef',
         `mdef` = '$mdef' WHERE usr = '$log'");

$udata['patt']=$patt;
$udata['matt']=$matt;
$udata['pdef']=$pdef;
$udata['mdef']=$mdef;
}}
////////////////////////



///////КОРМИМ ПИТОВ
function pit_eda(){
global $log;

$time=time();
$req = mysql_query("SELECT `dies`,`lasteda`,`name` FROM `pit` WHERE `usr` = '$log' and `status`='on' LIMIT 1");
$avto=mysql_num_rows($req);
if($avto>='1'){
$pit = mysql_fetch_assoc($req);
if($pit['lasteda']<=$time){
$pit['dies']=$pit['dies']+1;
mysql_query("UPDATE `pit` SET `hp` = '0',`dies`='$pit[dies]',`status`='die' WHERE `usr` = '$log' and `status`='on' LIMIT 1");
///пишем письмо
$time = date("H:i d.m.y");
$text = 'Ваш питомец <b>'.$pit['name'].'</b> погиб от голода! Вы можете его воскресить в питомнике!';
mysql_query("INSERT INTO `msg_r` SET `user_from` = 'Зверовод', `user_to` = '$log', `time` = '$time', `read` = 1, `mail_msg` = '$text'");
}
}
}
////////////////

//навигация
function place_okr(){
global $log;

$req = mysql_query("SELECT `city` FROM `mesto` WHERE `usr` = '$log' LIMIT 1");
////////////////////////////
$mestouser = mysql_fetch_assoc($req);
if($mestouser['city']=='1'){
header ('Location: okrestnosti.php?');exit;
}
}

//навигация
function place_zamok(){
global $log;

$req = mysql_query("SELECT `city` FROM `mesto` WHERE `usr` = '$log' LIMIT 1");
////////////////////////////
$mestouser = mysql_fetch_assoc($req);
if($mestouser['city']=='2'){
header ('Location: zamok.php?');exit;
}
}

//навигация
function place_tower(){
global $log;

$req = mysql_query("SELECT `city` FROM `mesto` WHERE `usr` = '$log' LIMIT 1");
////////////////////////////
$mestouser = mysql_fetch_assoc($req);
if($mestouser['city']=='3'){
header ('Location: towers.php?');exit;
}
}

//навигация
function place_city(){
global $log;

$req = mysql_query("SELECT `city` FROM `mesto` WHERE `usr` = '$log' LIMIT 1");
////////////////////////////
$mestouser = mysql_fetch_assoc($req);
if($mestouser['city']=='0'){
header ('Location: gorod.php?');exit;
}
}






// Показывает, какая сторона лидирует в доминации.
// Вызывается из index_site.php. Те же очки используют магазины
// (sell.php, shopaura.php, shoppit.php, shopelexirs.php,
// shopsoul.php): игрок лидирующей стороны получает скидку 15%.
function domin(){
	$req = mysql_query("SELECT `white`, `black` FROM `domination` WHERE `id` = '1' LIMIT 1");
	$dom = mysql_fetch_assoc($req);
	if(!$dom){
		return ': нет данных';
	}
	if($dom['white'] > $dom['black']){
		return ': лидируют Светлые';
	}
	if($dom['black'] > $dom['white']){
		return ': лидируют Тёмные';
	}
	return ': ничья';
}

function navig2($page, $link, $pages){
	for($i = 1; $i <= $pages; $i++){
		if($i != $page){
			echo '<a href="'.$link.'page='.$i.'">'.$i.'</a> ';
		}
		else{
			echo '<u>'.$i.'</u> '; // выводим активую страницу текстом
		}
	}
	if($pages>=1){
	echo '<br/>';
	}


}

/* Портрет игрока: своё фото, иначе сословный аватар по уровню.
   Нужен и шапке страницы, и карточке боя - поэтому лежит здесь. */
function lico_igroka($udata)
{
	if (!empty($udata['usr']) && is_file('foto/' . $udata['usr'] . '.gif')) {
		return 'foto/' . $udata['usr'] . '.gif';
	}
	$lvl = intval($udata['lvl']);
	if     ($lvl < 20) { $st = 'NG'; }
	elseif ($lvl < 40) { $st = 'D';  }
	elseif ($lvl < 52) { $st = 'C';  }
	elseif ($lvl < 62) { $st = 'B';  }
	elseif ($lvl < 76) { $st = 'A';  }
	else               { $st = 'S';  }
	$kl = (isset($udata['klas']) && $udata['klas'] == 'wizard') ? 'm' : 'f';
	/* Сторона и пол могут быть пустыми у старых записей - тогда берём
	   светлую сторону и мужской портрет, лишь бы не ругался PHP 8. */
	$st_r = !empty($udata['storona']) ? $udata['storona'] : 'light';
	$pol  = !empty($udata['pol'])     ? $udata['pol']     : 'man';
	return 'pic/avatar/' . $st_r . '/' . $kl . '/' . $pol . '/' . $st . '.png';
}

/* Плитка раздела по присланному макету: картинка на всю плитку,
   бронзовая оправа поверх, подпись внизу.

   $art - имя файла в theme/g/plitki без расширения. Если своей
   картинки ещё нет, плитка возьмёт запасную текстуру из темы. */
function plitka($href, $imya, $art = '', $dop = '', $chislo = '', $znak = false)
{
	static $est = null;
	if ($est === null) {
		$est = array();
		foreach (array('theme/g/plitki') as $d) {
			if (is_dir($d)) {
				foreach (scandir($d) as $f) {
					if (substr($f, -4) === '.jpg') { $est[substr($f, 0, -4)] = 1; }
				}
			}
		}
	}
	// Тематические запасные изображения для разделов без собственного арта.
	$zapasy = array('hram'=>'zamok', 'teleport'=>'akademiya', 'vipbaf'=>'akademiya',
	    'kazino'=>'bank', 'galereya'=>'reyting', 'novosti'=>'zadaniya',
	    'kollekciya'=>'sklad', 'nastroiki'=>'masterskaya', 'shop'=>'rynok',
	    'lux'=>'rynok', 'vipshop'=>'rynok', 'goldbar'=>'bank',
	    'soulshot'=>'masterskaya', 'bazar'=>'rynok', 'collector'=>'sklad');
	if ($art === 'pitomnik' && is_file('theme/g/pitomnik.jpg')) {
		$st = ' style="background-image:url(/theme/g/pitomnik.jpg)"';
	} else {
		if (!isset($est[$art]) && isset($zapasy[$art])) { $art = $zapasy[$art]; }
		$st = ($art !== '' && isset($est[$art]))
		    ? ' style="background-image:url(/theme/g/plitki/' . $art . '.jpg)"' : '';
	}

	/* Каждая плитка лежит в своей ячейке. Раньше ряды держались на
	   CSS-сетке (grid), а её не знают ни старые телефоны, ни режимы
	   экономии трафика - у таких игроков плитки выстраивались в один
	   столбик. Ячейки стоят на float: так два столбца получаются в
	   любом браузере, а поля между плитками делает отступ ячейки. */
	$shirokaya = (strpos($dop, 'wide') !== false);
	$klass     = trim(preg_replace('/\s+/', ' ', str_replace('wide', '', $dop)));

	echo '<div class="pl' . ($shirokaya ? ' pl--wide' : '') . '">';
	echo '<a class="plitka' . ($klass !== '' ? ' ' . $klass : '') . '" href="' . $href . '"' . $st . '>';
	if ($znak)          { echo '<i></i>'; }
	if ($chislo !== '') { echo '<em>' . htmlspecialchars($chislo) . '</em>'; }
	echo '<b>' . htmlspecialchars($imya) . '</b></a>';
	echo '</div>';
}

/* Панель игрока по присланному макету. Одна полоса наверху каждой
   страницы, и в ней всё сразу:

     портрет в круглой оправе, на нём значок уровня и конверт почты;
     справа от портрета ник и полоса опыта;
     дальше три строчки денег - адена, Gold Bar и Coin of Luck,
     у каждой кнопка "+", ведущая туда, где эти деньги берут;
     в правом нижнем углу круглая кнопка "назад".

   Отдельной ленты сверху больше нет: кнопка возврата и почта стоят
   прямо здесь, как на макете.

   Ширину панель не задаёт - она обычный блок внутри игровой колонки,
   а колонка ограничена 540 точками и стоит посередине экрана. */

/* Полное число: без дробей, тысячи отделены пробелом. */
function hud_chislo($n)
{
	return number_format((float)$n, 0, ',', ' ');
}

/* Короткое число для узких окошек: 68.2к, 30.7м, 1.2млрд.
   Полная сумма при этом остаётся в подсказке. */
function hud_kratko($n)
{
	$n = (float)$n;
	if ($n < 0) { $n = 0; }
	if ($n < 10000)      { return hud_chislo($n); }
	if ($n < 1000000)    { $z = $n / 1000;       $h = 'к'; }
	elseif ($n < 1.0e9)  { $z = $n / 1000000;    $h = 'м'; }
	else                 { $z = $n / 1.0e9;      $h = 'млрд'; }
	$t = ($z < 100) ? number_format($z, 1, '.', '') : number_format($z, 0, '.', '');
	if (substr($t, -2) === '.0') { $t = substr($t, 0, -2); }
	return $t . $h;
}

/* Одна строчка денег: значок, сумма в окошке и кнопка "+". */
function hud_dengi_ryad($klass, $imya, $znak, $skolko, $kuda)
{
	echo '<span class="' . $klass . '" title="' . htmlspecialchars($imya) . ': '
	   . hud_chislo($skolko) . '">';
	echo '<img class="m" src="/theme/g/' . $znak . '" alt=""/>';
	echo '<b>' . hud_kratko($skolko) . '</b>';
	echo '<a class="plus" href="' . $kuda . '" title="' . htmlspecialchars($imya)
	   . ': где взять"></a>';
	echo '</span>';
}

/* Процент опыта до следующего уровня. Считается в одном месте, иначе
   страницы расходятся: в городе была своя формула со сдвигом на уровень
   и полоса там всегда показывала около нуля. В таблице lvl строка с
   номером N хранит, сколько всего опыта нужно, чтобы уйти с N на N+1 -
   значит текущий уровень идёт от строки N-1 до строки N. */
function opyt_procent($udata)
{
	$lvl = intval($udata['lvl']);
	$snizu = 0; $sverhu = 0;
	$r = mysql_query("SELECT `exp` FROM `lvl` WHERE `lvl` = '" . $lvl . "' LIMIT 1");
	if ($r && ($v = mysql_fetch_array($r))) { $sverhu = (float)$v['exp']; }
	if ($lvl > 0) {
		$r = mysql_query("SELECT `exp` FROM `lvl` WHERE `lvl` = '" . ($lvl - 1) . "' LIMIT 1");
		if ($r && ($v = mysql_fetch_array($r))) { $snizu = (float)$v['exp']; }
	}
	if ($sverhu <= $snizu) { return 100; }
	$p = ((float)$udata['exp'] - $snizu) / ($sverhu - $snizu) * 100;
	if ($p < 0) { $p = 0; }
	/* выше 100 не срезаем: страница по этому признаку ставит пометку "+" */
	return round($p, 2);
}

/* ================== очки умений за бой ============================ *

   Раньше за победу давали ровно десятую часть опыта. Опыт за монстра
   растёт с уровнем почти в геометрической прогрессии, а цены в
   академии - нет: к восьмидесятому уровню за один бой падало больше
   SP, чем стоила полная прокачка всех умений профессии, и очки
   перестали что-либо значить.

   Теперь выдача растёт медленнее опыта (степень 3/4) и при этом ни
   при каких условиях не превышает прежнюю десятую часть - то есть
   новичкам ничего не срезали, а на верхних уровнях поток SP ужался
   в несколько раз. Цифры - в otchet_balans.md. */

function nagrada_sp($exp)
{
	$exp = (float)$exp;
	if ($exp <= 0) { return 0; }

	$sp = pow($exp, 0.75) / 2;
	if ($sp > $exp / 10) { $sp = $exp / 10; }   /* больше, чем было, не даём */

	return max(1, (int)round($sp));
}

/* Значение цепочки "20|22|24|..." на нужном уровне умения. Уровни
   умения считаются с единицы, в цепочке они идут с нуля. */
function skil_shag($cepochka, $uroven)
{
	$ch = explode('|', (string)$cepochka);
	$i  = max(0, intval($uroven) - 1);
	if ($i >= count($ch)) { $i = count($ch) - 1; }
	return intval($ch[$i]);
}

/* Сколько секунд умение стынет после удара. Раньше было ровно десять
   секунд для всех - и для слабого тычка, и для самого сильного удара.
   Теперь откат считается от цены в мане: умение на шестнадцатую часть
   запаса стынет привычные 10 секунд, дорогое - дольше, дешёвое -
   быстрее. Меньше 8 и больше 60 секунд не бывает. */
function skil_otkat($mana, $mpall)
{
	$mana  = max(0, intval($mana));
	$mpall = max(1, intval($mpall));
	$sek   = round(160 * $mana / $mpall);
	if ($sek < 8)  { $sek = 8; }
	if ($sek > 60) { $sek = 60; }
	return intval($sek);
}

/* ==================================================================
   Описание умения словами.

   Раньше в академии и в списке своих умений стояли голые цифры:
   "Урон: 320", "Забирает маны: 45". Что умение вообще делает - бьёт,
   лечит, тянет жизнь из врага, вешает баф на полчаса - нигде не
   говорилось. Здесь это собрано в одном месте, и академия, список
   умений и подсказка в бою берут текст отсюда.
   ================================================================== */

/* Название вида умения. */
function skil_tip_imya($tip)
{
	$imena = array(
		'atack'    => 'Атака',
		'hp'       => 'Лечение',
		'hpot'     => 'Вампиризм',
		'mp'       => 'Восстановление маны',
		'bafat'    => 'Баф атаки',
		'bafzash'  => 'Баф защиты',
		'pmdef'    => 'Баф защиты',
		'bafzat'   => 'Баф атаки и защиты',
		'bafkrit'  => 'Баф критических ударов',
		'bafhp'    => 'Баф здоровья',
		'bafmp'    => 'Баф маны',
		'resp'     => 'Воскрешение',
		'spoil'    => 'Спойл',
		'spoilall' => 'Спойл всего',
	);
	return isset($imena[$tip]) ? $imena[$tip] : 'Умение';
}

/* Название оружия - в именительном и в винительном падеже. */
function skil_ruka_imya($ruka, $padezh = 'im')
{
	$imena = array(
		'me4'    => array('меч',           'меч'),
		'sdv'    => array('двуручный меч', 'двуручный меч'),
		'kas'    => array('кастет',        'кастет'),
		'rap'    => array('рапира',        'рапиру'),
		'koppik' => array('копьё',         'копьё'),
		'luk'    => array('лук',           'лук'),
		'kin'    => array('кинжал',        'кинжал'),
		'ydar'   => array('дубина',        'дубину'),
		'ps'     => array('посох',         'посох'),
		'kniga'  => array('книга',         'книгу'),
	);
	if (!isset($imena[$ruka])) { return ''; }
	return ($padezh == 'vin') ? $imena[$ruka][1] : $imena[$ruka][0];
}

/* Умение не требует оружия? */
function skil_bez_oruzhiya($ruka)
{
	return ($ruka === '' || $ruka === null || $ruka == 'not' || $ruka == 'no' || $ruka == 'NULL' || $ruka == '0');
}

/* ------------------------------------------------------------------
   Что умение делает - одним-двумя предложениями. На вход идут уже
   посчитанные на нужный ранг числа: uron, mp, hp, plushp.
   ------------------------------------------------------------------ */
function skil_opisanie($mag)
{
	$tip  = isset($mag['tip'])  ? $mag['tip'] : '';
	$sila = isset($mag['uron']) ? (float)$mag['uron'] : 0;
	$dast = isset($mag['plushp']) ? (float)$mag['plushp'] : 0;
	$mag_klas = isset($mag['klas']) ? $mag['klas'] : '';

	switch ($tip) {

	case 'atack':
		if ($mag_klas == 'wizard') {
			return 'Магический удар. Сила умения (' . hud_chislo($sila) . ') умножается '
			     . 'на сотые доли вашего урона и прибавляется к нему, затем вычитается '
			     . 'магическая защита цели. Бьёт тем сильнее, чем выше ваша магическая атака.';
		}
		return 'Усиленный удар оружием. К обычному урону прибавляется ' . hud_chislo($sila)
		     . ', после чего вычитается физическая защита цели. Как и обычный удар, '
		     . 'гуляет в пределах ±15% и не может снять больше трети здоровья противника за раз.';

	case 'hp':
		return 'Лечение в бою. Сразу возвращает ' . hud_chislo($dast)
		     . ' здоровья, выше вашего предела не лечит. Ход при этом не тратится впустую: '
		     . 'монстр всё равно бьёт в ответ.';

	case 'hpot':
		$proc = round($sila / 3, 1);
		return 'Вампиризм. Бьёт как обычный удар и возвращает вам часть нанесённого урона '
		     . 'здоровьем - примерно ' . str_replace('.', ',', (string)$proc) . '% от удара. '
		     . 'Если здоровье полное, ничего не возвращает.';

	case 'mp':
		return 'Восстанавливает ману: ' . hud_chislo($sila) . ' единиц.';

	case 'bafat':
		return 'Баф на полчаса: физическая и магическая атака растут на ' . hud_chislo($sila)
		     . '%. Вешается через меню «Бафы», можно и на другого игрока.';

	case 'bafzash':
	case 'pmdef':
		return 'Баф на полчаса: физическая и магическая защита растут на ' . hud_chislo($sila)
		     . '%. Вешается через меню «Бафы», можно и на другого игрока.';

	case 'bafzat':
		return 'Баф на полчаса: и атака, и защита растут на ' . hud_chislo($sila)
		     . '%. Вешается через меню «Бафы», можно и на другого игрока.';

	case 'bafkrit':
		return 'Баф на критические удары, сила ' . hud_chislo($sila)
		     . '. Вешается через меню «Бафы».';

	case 'bafhp':
		return 'Разом возвращает ' . hud_chislo($sila) . ' здоровья. Вешается через меню '
		     . '«Бафы» - себе или другому игроку, на полное здоровье не накладывается.';

	case 'bafmp':
		return 'Разом возвращает ' . hud_chislo($sila) . ' маны. Вешается через меню «Бафы» - '
		     . 'себе или другому игроку.';

	case 'resp':
		return 'Поднимает павшего игрока с половиной здоровья. Немного опыта при этом сгорает - '
		     . 'чем выше ранг умения, тем меньше потеря.';

	case 'spoil':
		return 'После победы с шансом примерно один к двум падает ещё один случайный ресурс, '
		     . hud_chislo($sila) . ' шт. Работает сам, нажимать ничего не надо.';

	case 'spoilall':
		return 'Умножает добычу с монстров: вместо одной штуки ресурса падает '
		     . hud_chislo($sila) . '. Работает сам, нажимать ничего не надо.';
	}

	return 'Особое умение.';
}

/* ------------------------------------------------------------------
   Карточка умения: описание плюс строчки с числами. Числа в $mag уже
   должны быть посчитаны на нужный ранг. $mpall нужен для отката -
   если его нет, строчку про откат не печатаем.
   ------------------------------------------------------------------ */
function skil_karta($mag, $mpall = 0)
{
	$tip  = isset($mag['tip']) ? $mag['tip'] : '';
	$ruka = isset($mag['ruka']) ? $mag['ruka'] : '';

	echo '<div class="skil">';
	echo '<div class="skil__tip">' . htmlspecialchars(skil_tip_imya($tip)) . '</div>';
	echo '<div class="skil__text">' . skil_opisanie($mag) . '</div>';

	echo '<div class="skil__str">';
	if (!skil_bez_oruzhiya($ruka)) {
		$imya = skil_ruka_imya($ruka, 'vin');
		if ($imya === '') { $imya = $ruka; }
		echo '<span>В руках: ' . htmlspecialchars($imya) . '</span>';
	} elseif ($tip == 'atack' or $tip == 'hpot') {
		echo '<span>Подходит к любому оружию</span>';
	}

	if ((float)$mag['uron'] > 0 and $tip != 'hp') {
		$podpis = ($tip == 'atack') ? 'Урон' : 'Сила';
		echo '<span>' . $podpis . ': ' . hud_chislo($mag['uron']) . '</span>';
	}
	if (isset($mag['plushp']) and (float)$mag['plushp'] > 0) {
		echo '<span>Лечит: ' . hud_chislo($mag['plushp']) . ' HP</span>';
	}
	if (isset($mag['mp']) and (float)$mag['mp'] > 0) {
		echo '<span>Мана: ' . hud_chislo($mag['mp']) . '</span>';
	}
	if (isset($mag['hp']) and (float)$mag['hp'] > 0) {
		echo '<span>Здоровье: ' . hud_chislo($mag['hp']) . '</span>';
	}
	if ($mpall > 0 and isset($mag['mp']) and (float)$mag['mp'] > 0) {
		echo '<span>Откат: ' . skil_otkat($mag['mp'], $mpall) . ' сек</span>';
	}
	echo '</div>';
	echo '</div>';
}

/* Какое оружие подходит умению. В умениях записан свой вид оружия, а в
   магазине продаются другие названия, из-за чего целым видам оружия -
   копьям, дубинам, двуручным мечам - не подходило ни одно умение.
   Здесь перечислено, что считается одним и тем же. */
function ruka_gruppa($ruka)
{
	$pary = array(
		'me4'    => array('me4', 'sdv'),        /* мечи и двуручные мечи   */
		'sdv'    => array('sdv', 'me4'),
		'koppik' => array('koppik', 'rap'),     /* копья и древковое       */
		'rap'    => array('rap', 'koppik'),
		'ydar'   => array('ydar', 'ps', 'kas'), /* дубины, булавы, кастеты */
		'ps'     => array('ps', 'ydar'),
		'kas'    => array('kas', 'ydar'),
	);
	$ruka = (string)$ruka;
	$svoi = isset($pary[$ruka]) ? $pary[$ruka] : array($ruka);
	/* пустая рука у умения значит "подходит любому оружию" */
	return array_values(array_unique(array_merge($svoi, array('', 'no', 'NULL'))));
}

/* ------------------------------------------------------------------
   Описание профессии из колонки profa.info.

   В базе всё лежит одной строкой через вертикальную черту:
   название, затем абзац текста, затем пары "подпись|значение" -
   например "Предпочитаемая экипировка:| меч, щит". Старый вывод
   склеивал куски подряд со случайными <b> и переносами, и на экране
   выходила каша из слипшихся слов.

   Здесь строка разбирается по-человечески: заголовок, абзацы
   описания и аккуратный список свойств. Мусорные куски вроде
   "- - - - -" выбрасываются.
   ------------------------------------------------------------------ */
function profa_opisanie($info)
{
	$kuski = explode('|', (string)$info);
	foreach ($kuski as $i => $k) {
		$kuski[$i] = trim(str_replace(array("\r\n", "\r"), "\n", $k));
	}

	/* Заголовок - первый непустой кусок. */
	$zagolovok = '';
	while ($kuski && $zagolovok === '') { $zagolovok = array_shift($kuski); }

	/* Дальше - текст описания: всё до первой подписи. Подпись легко
	   узнать по двоеточию в конце. */
	$opisanie = array();
	while ($kuski && substr(rtrim($kuski[0]), -1) !== ':') {
		$t = array_shift($kuski);
		if ($t !== '' && trim($t, " \n-\xE2\x80\x93\xE2\x80\x94") !== '') { $opisanie[] = $t; }
	}

	/* Остаток - пары "подпись: значение". */
	$svojstva = array();
	while ($kuski) {
		$podpis = trim(array_shift($kuski));
		$znach  = $kuski ? trim(array_shift($kuski)) : '';
		if ($podpis === '' && $znach === '') { continue; }
		if (substr($podpis, -1) === ':') { $podpis = substr($podpis, 0, -1); }
		if (trim($podpis, " \n-") === '' && trim($znach, " \n-") === '') { continue; }
		if ($znach === '') { $opisanie[] = $podpis; continue; }
		$svojstva[] = array($podpis, $znach);
	}

	$out = '';
	if ($zagolovok !== '') {
		$out .= '<div class="pro__imya">' . htmlspecialchars($zagolovok) . '</div>';
	}
	foreach ($opisanie as $abzac) {
		foreach (explode("\n", $abzac) as $stroka) {
			$stroka = trim($stroka);
			if ($stroka === '') { continue; }
			$out .= '<p class="pro__text">' . htmlspecialchars($stroka) . '</p>';
		}
	}
	foreach ($svojstva as $par) {
		$out .= '<div class="pro__svoj"><b>' . htmlspecialchars($par[0]) . '</b>'
		      . '<span>' . htmlspecialchars($par[1]) . '</span></div>';
	}
	if ($out === '') { $out = '<p class="pro__text">Описание не заполнено.</p>'; }
	return '<div class="pro">' . $out . '</div>';
}

/* Подходит ли умение тому, что сейчас в руках. Та же логика, что и в
   ruka_uslovie(), но для одной уже прочитанной строки - нужна, чтобы
   показать умение в бою серым, а не прятать его совсем. */
function ruka_podhodit($ruka_umeniya, $ruka_v_rukah)
{
	if (skil_bez_oruzhiya($ruka_umeniya)) { return true; }
	return in_array((string)$ruka_umeniya, ruka_gruppa($ruka_v_rukah), true);
}

/* Почему умение сейчас недоступно - человеческим языком. */
function skil_pochemu($ruka_umeniya, $ruka_v_rukah)
{
	$nado = skil_ruka_imya($ruka_umeniya, 'vin');
	if ($nado === '') { $nado = 'другое оружие'; }
	if (skil_bez_oruzhiya($ruka_v_rukah)) {
		return 'нужно взять в руки ' . $nado;
	}
	return 'не тем оружием: нужен ' . skil_ruka_imya($ruka_umeniya);
}

/* Кусок запроса: подходит ли умение оружию, которое сейчас в руках. */
function ruka_uslovie($ruka)
{
	$spisok = array();
	foreach (ruka_gruppa($ruka) as $r) {
		$spisok[] = "'" . mysql_real_escape_string($r) . "'";
	}
	return "`ruka` IS NULL OR `ruka` IN (" . implode(',', $spisok) . ")";
}

/* ================== вести (новости) =============================== *

   Сколько новостей вышло с тех пор, как игрок последний раз открывал
   раздел. Отметка хранится в users.newsid - это id последней
   прочитанной новости. Колонку заводит optimize.php, поэтому на старой
   базе, где её ещё нет, функция молча отвечает "ничего нового" и
   страница не ломается. */

/* В красный кружок больше двух цифр не влезает: 1..99, дальше "99+". */
function hud_znachok_chislo($n)
{
	$n = intval($n);
	return ($n > 99) ? '99+' : (string)$n;
}

function vesti_novyh($udata)
{
	static $net = false;            /* колонки нет - второй раз не спрашиваем */
	if ($net || empty($udata['usr'])) { return 0; }

	if (!array_key_exists('newsid', $udata)) { $net = true; return 0; }

	$bylo = intval($udata['newsid']);
	$otv  = mysql_query("SELECT COUNT(*) FROM `news` WHERE `id` > '" . $bylo . "'");
	if (!$otv) { $net = true; return 0; }

	return intval(mysql_result($otv, 0));
}

/* Отметить все новости прочитанными - зовётся при заходе в раздел.
   Возвращает id последней новости, чтобы страница тут же обновила
   $udata и шапка не показывала счётчик, который уже сбросили. */
function vesti_prochel($udata)
{
	if (empty($udata['usr']) || !array_key_exists('newsid', $udata)) { return 0; }

	$otv = mysql_query("SELECT MAX(`id`) FROM `news`");
	if (!$otv) { return 0; }
	$posled = intval(mysql_result($otv, 0));

	if ($posled > intval($udata['newsid'])) {
		mysql_query("UPDATE `users` SET `newsid` = '" . $posled . "'
		 WHERE `usr` = '" . mysql_real_escape_string($udata['usr']) . "' LIMIT 1");
	}
	return $posled;
}

/* $xp - процент опыта до следующего уровня, $rost - пометка "+", если
   опыта накоплено больше, чем нужно на уровень, $newmail - число
   непрочитанных писем (если страница уже его посчитала). */
function hud_polosy($udata, $xp, $rost = '', $newmail = null)
{
	if (empty($udata['usr'])) { return; }

	$xp  = max(0, min(100, round($xp)));
	$lvl = intval($udata['lvl']);

	/* Непрочитанные письма: если страница их уже посчитала - берём
	   готовое число, иначе считаем сами одним запросом. */
	if ($newmail === null) {
		$usr = mysql_real_escape_string($udata['usr']);
		$otv = mysql_query("SELECT COUNT(*) FROM `msg_r` WHERE `user_to` = '" . $usr . "' AND `read` = '1'");
		$newmail = $otv ? intval(mysql_result($otv, 0)) : 0;
	}
	$newmail = intval($newmail);

	/* Куда ведёт "назад". На главной - в город или в контору, как было;
	   на остальных страницах - на шаг назад по истории, а если истории
	   нет (зашли по прямой ссылке), то в город. */
	$fail     = basename($_SERVER['SCRIPT_NAME']);
	$glavnaya = ($fail === 'gorod.php');
	$razdel   = isset($_GET['pl']) ? $_GET['pl'] : '';
	if ($glavnaya) {
		$nazad = ($razdel !== '') ? 'gorod.php?' : 'office.php?';
		$klik  = '';
	} else {
		$nazad = 'gorod.php?';
		$klik  = ' onclick="if(history.length>1){history.back();return false}return true"';
	}

	echo '<div class="hud">';

	/* портрет в оправе, на нём значок уровня и конверт */
	echo '<a class="hud__ava" href="pers.php?" title="' . htmlspecialchars($udata['usr']) . '">';
	echo '<img src="/' . htmlspecialchars(lico_igroka($udata)) . '" alt=""/><b></b></a>';
	echo '<span class="hud__lvl" title="Уровень ' . $lvl . '">' . $lvl . htmlspecialchars($rost)
	   . '<em>уровень</em></span>';
	echo '<a class="hud__pochta" href="msg.php?" title="Почта"><img src="/theme/g/top_pismo.png" alt="Почта"/>'
	   . ($newmail > 0 ? '<em>' . hud_znachok_chislo($newmail) . '</em>' : '') . '</a>';

	/* свиток вестей: красный счётчик, пока новости не открыты */
	$vesti = vesti_novyh($udata);
	echo '<a class="hud__vesti" href="news.php?" title="'
	   . ($vesti > 0 ? 'Новых вестей: ' . $vesti : 'Вести') . '">'
	   . '<img src="/theme/g/top_vesti.png" alt="Вести"/>'
	   . ($vesti > 0 ? '<em>' . hud_znachok_chislo($vesti) . '</em>' : '') . '</a>';

	/* ник и три полосы: здоровье, мана, опыт */
	$hp    = isset($udata['hp'])    ? max(0, (int)$udata['hp'])    : 0;
	$hpall = isset($udata['hpall']) ? max(1, (int)$udata['hpall']) : 1;
	$mp    = isset($udata['mp'])    ? max(0, (int)$udata['mp'])    : 0;
	$mpall = isset($udata['mpall']) ? max(1, (int)$udata['mpall']) : 1;
	if ($hp > $hpall) { $hpall = $hp; }
	if ($mp > $mpall) { $mpall = $mp; }
	$hpp = min(100, round($hp * 100 / $hpall));
	$mpp = min(100, round($mp * 100 / $mpall));

	/* Деньги идут в разметке раньше полос: столбик прижат вправо
	   плавающим блоком, а он должен стоять до соседа - иначе на
	   телефонах без flex он срывается под шапку. */
	/* деньги: адена, Gold Bar и Coin of Luck */
	echo '<div class="hud__dengi">';
	hud_dengi_ryad('adena',  'Адена',        'top_moneta.png', isset($udata['money']) ? $udata['money'] : 0, 'bazar.php?');
	hud_dengi_ryad('zoloto', 'Gold Bar',     'pob_slitok.png', isset($udata['gold'])  ? $udata['gold']  : 0, 'col_bonus.php?');
	hud_dengi_ryad('udacha', 'Coin of Luck', 'hud_udacha.png', isset($udata['almaz']) ? $udata['almaz'] : 0, 'coin_sms.php?');
	echo '</div>';

	echo '<div class="hud__sered">';
	echo '<div class="hud__nik">' . htmlspecialchars($udata['usr']) . '</div>';
	echo '<div class="hud__pol hud__pol--hp" title="Здоровье"><i style="width:' . $hpp . '%"></i>'
	   . '<b>' . hud_kratko($hp) . ' / ' . hud_kratko($hpall) . '</b></div>';
	echo '<div class="hud__pol hud__pol--mp" title="Мана"><i style="width:' . $mpp . '%"></i>'
	   . '<b>' . hud_kratko($mp) . ' / ' . hud_kratko($mpall) . '</b></div>';
	echo '<div class="hud__opyt" title="Опыт до следующего уровня"><i style="width:' . $xp . '%"></i>'
	   . '<b>' . $xp . '%</b></div>';
	echo '</div>';

	/* кнопка возврата в правом нижнем углу */
	echo '<a class="hud__nazad" href="' . $nazad . '"' . $klik . ' title="Назад"><i></i></a>';

	echo '</div>';
}

/* ================== профессии ===================================== *

   В таблице profa класс записан словами Fighter / mage, а у игрока в
   базе лежит fighert / wizard. Гномам магия недоступна с регистрации,
   но старые персонажи-гномы с классом мага встречаются - им всегда
   отдаём воинскую ветку, иначе профессий у них не будет вообще. */

function profa_klas($udata)
{
	if (isset($udata['storona']) && $udata['storona'] == 'gnom') { return 'Fighter'; }
	return (isset($udata['klas']) && $udata['klas'] == 'wizard') ? 'mage' : 'Fighter';
}

/* Вся ветка расы и класса, ключ - название профессии. */
function profa_vetka($udata)
{
	$storona = mysql_real_escape_string(isset($udata['storona']) ? $udata['storona'] : '');
	$klas    = mysql_real_escape_string(profa_klas($udata));
	$out = array();
	$req = mysql_query("SELECT * FROM `profa`
		WHERE `storona` = '$storona' AND `klas` = '$klas'
		ORDER BY `lvl`, `id`");
	if ($req) {
		while ($r = mysql_fetch_assoc($req)) { $out[$r['name']] = $r; }
	}
	return $out;
}

/* Сколько ступеней можно взять прямо сейчас - для значка на плитке. */
function profa_dostupno($udata)
{
	$moya = (isset($udata['prof']) && $udata['prof'] != '') ? $udata['prof'] : 'no';
	$lvl  = isset($udata['lvl']) ? intval($udata['lvl']) : 0;
	$n = 0;
	foreach (profa_vetka($udata) as $imya => $pr) {
		if ($pr['next'] == $moya && $lvl >= intval($pr['lvl'])) { $n++; }
	}
	return $n;
}

/* ================== ремесло (мастерская) ========================== *

   Крафт открыт всем. Профессия ремесленника не пускает в мастерскую,
   а даёт надбавку: выше шанс удачи, меньше расход ресурсов и лучше
   качество готовой вещи. Ранги: 1 Artisan, 2 Warsmith, 3 Maestro. */

function kraft_rang($prof)
{
	if ($prof === 'Artisan')  { return 1; }
	if ($prof === 'Warsmith') { return 2; }
	if ($prof === 'Maestro')  { return 3; }
	return 0;
}

/* Русское название ранга - для подсказок на странице. */
function kraft_imya_ranga($rang)
{
	$imena = array(0 => 'без ремесла', 1 => 'Artisan', 2 => 'Warsmith', 3 => 'Maestro');
	return isset($imena[$rang]) ? $imena[$rang] : 'без ремесла';
}

/* Сколько ресурсов уйдёт на самом деле: профессия даёт скидку
   10 / 20 / 30 процентов. Меньше одной единицы не бывает. */
function kraft_rashod($kol, $rang)
{
	$kol = max(1, intval($kol));
	$dolya = array(0 => 100, 1 => 90, 2 => 80, 3 => 70);
	$d = isset($dolya[$rang]) ? $dolya[$rang] : 100;
	return max(1, (int)round($kol * $d / 100));
}

/* Шанс удачи в процентах. $rang - ранг игрока, $nuzhno - ранг рецепта
   (1 - вещи до 40 уровня, 2 - до 72, 3 - выше). */
function kraft_shans($rang, $nuzhno)
{
	$rang   = intval($rang);
	$nuzhno = max(1, intval($nuzhno));
	if ($rang <= 0)       { return 50; }   /* без профессии */
	if ($rang >= $nuzhno) { return 85; }   /* профессия подходит рецепту */
	return 65;                             /* профессия есть, но младше */
}

/* Качество вещи в процентах от магазинной. Записывается в книгу один
   раз - вместе с рецептом, поэтому игрок заранее видит, что получит.

   Раньше здесь стоял множитель от 4 до 15 раз: крафтовая вещь выходила
   в разы сильнее такой же покупной. Теперь надбавка небольшая и
   зависит от профессии. */
function kraft_kachestvo($rang)
{
	$ramki = array(
		0 => array(105, 120),
		1 => array(110, 130),
		2 => array(115, 140),
		3 => array(120, 150),
	);
	$r = isset($ramki[$rang]) ? $ramki[$rang] : $ramki[0];
	return rand($r[0], $r[1]);
}

/* Ранг рецепта по уровню вещи. */
function kraft_rang_recepta($nlvl)
{
	$nlvl = intval($nlvl);
	if ($nlvl < 40) { return 1; }
	if ($nlvl < 72) { return 2; }
	return 3;
}

/* Задания. Счётчики дёргаются из боёв, рыбалки и мастерской, поэтому
   набор функций нужен почти везде - подключаем его прямо отсюда. */
include_once($path.'inc/zadaniya.php');

?>
