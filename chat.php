<?php
define('PROTECTOR', 1);

$headmod = 'chat';//фикс. места

$textl='Чат';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');
include_once($path.'inc/chat_unread.php');
include_once($path.'inc/chat_format.php');
if ($user_id == 1 && !empty($log) && (!isset($_GET['page']) || (int)$_GET['page'] === 0)) {
    chat_unread_mark_read($log);
    mysql_query("DELETE FROM `chat_otv` WHERE `usr`='$log'");
}
include($path.'inc/head.php');
include($path.'inc/zag.php');



//----------------------------------
//		ЧАТ ОТКЛЮЧИТЬ/ВКЛЮЧИТЬ
if (isset($_GET['chat_off']) and $udata['dostup']>=2){ //Отключить
mysql_query("UPDATE `option_game` SET `chat` = 'off' WHERE `id` = '1'");
header ("Location: chat.php?",false);exit;}

if (isset($_GET['chat_on']) and $udata['dostup']>=2){ //Отключить
mysql_query("UPDATE `option_game` SET `chat` = 'on' WHERE `id` = '1'");
header ("Location: chat.php?",false);exit;}

//----------------------------------


//---------------------------------------------------------


$in_chat = mysql_query("SELECT chat FROM option_game WHERE id = '1' LIMIT 1");
$iiii =mysql_fetch_array ($in_chat);
if ($iiii['chat']=='off'){
echo "<div class=msg><p>Чат на некоторое время закрыт Администрацией!</p></div>";
if ($udata['dostup']>=2){
echo "<div class=inoy> <a href=\"/chat.php?chat_on\"><font color=green>Открыть чат</font></a> </div>";}
include($path.'inc/down.php');
	exit;
}else{
//---------------------------------------------------------






switch($_GET['mod']){

default:


function smiles($string)
{   /* общая замена смайлов живёт в inc/func.php */
    return smaily($string);
}
/////////////
$rand = rand(1000,9999);
///////////////////
?>

<script language="javascript" type="text/javascript">
<!--
var ie=document.all?1:0;
var ns=document.getElementById&&!document.all?1:0;

function InsertSmile(SmileId)
{
    if(ie)
    {
    document.all.message.focus();
    document.all.message.value+=" "+SmileId+" ";
    }

    else if(ns)
    {
    document.forms['guestbook'].elements['zin'].focus();
    document.forms['guestbook'].elements['zin'].value+=" "+SmileId+" ";
    }

    else
    alert("Ваш браузер не поддерживается!");
}
// -->
</script>
<?php

echo'<div class="hid" align="left">';

/* Раньше тут стояли одни картинки без подписей, а самих картинок
   в сборке нет - выходил ряд пустых квадратиков. Пишем словами. */
echo '<div class="inoy">';
echo '<a href="tchat.php?">Торговый чат</a>';
echo '<a href="smile.php?">Справка по смайлам</a>';
echo '<a href="chat.php?r=' . $rand . '">Обновить</a>';
echo '</div>';
echo "<form id=\"chat-live-form\" data-chat-editor action=\"chat.php?mod=writes\" method=\"POST\" name=\"guestbook\">";
chat_bb_toolbar();

/* Ник собеседника подставляем в поле безопасно: раньше он уходил
   в разметку как есть. */
$nick = isset($_GET['otv']) ? htmlspecialchars($_GET['otv'], ENT_QUOTES) . ', ' : '';

echo "<textarea name=\"zin\" rows=\"2\" maxlength=\"512\">$nick</textarea><br/>";

/* У кнопки не было подписи (value=""), и на экране оставался
   голый цветной прямоугольник. */
echo '<input class="button_medium3" type="submit" value="Написать"/>';
echo '</form>';
echo '<p id="chat-live-status" role="status" aria-live="polite"></p>';


?>

<script language="JavaScript">
        function xhs(id) {
            t=document.getElementById(id);
                if(t.style.display=='none') t.style.display='';
                else t.style.display='none'
            return false;
        }
     </script>
<?php
/* Панель смайлов рисует общий помощник - он же молчит, если папки
   со смайлами нет. Раньше здесь открывалась таблица, внутрь которой
   попадали закрывающие теги соседних блоков, и дальше вся переписка
   уезжала в невидимую часть страницы. */
echo '</div>';
smaily_panel('zin');

/* Номер страницы берём аккуратно: его может не быть вовсе. */
$_GET['page'] = isset($_GET['page']) ? abs(intval($_GET['page'])) : 0;
$next = $_GET['page'] + 1;
$back = $_GET['page'] - 1;
$num = $_GET['page'] * 10;
if($_GET['page'] == "0")
{$i = 1;}
else{$i = ($_GET['page']*10)+1;}
$viso = mysql_num_rows(mysql_query("SELECT komentaras FROM komentarai"));
$puslap = floor($viso/10);
$times = date("H:i");
//echo "<center>-=$times=-</center>";
$asd = mysql_query("SELECT * FROM komentarai ORDER BY id DESC LIMIT $num,10");
echo "<div id=\"chat-live-list\" data-page=\"".(int)$_GET['page']."\" align=\"left\">";
while($dsa = mysql_fetch_array($asd))
{
$nickas = strip_tags($dsa['nick']);
$koment = $dsa['komentaras'];
$time = strip_tags($dsa['time']);
$koment = chat_render_message($koment);
if ($dsa['nick'] === 'Система') {
    if (strpos($dsa['komentaras'], '<span class="chat-boss-event">') === 0) $koment='<span class="chat-boss-event">'.$koment.'</span>';
    elseif (strpos($dsa['komentaras'], '<span class="chat-santa-event">') === 0) $koment='<span class="chat-santa-event">'.$koment.'</span>';
}


$reqs = mysql_query("SELECT * FROM `users` WHERE `usr` = '$nickas'");
$ud = mysql_fetch_array($reqs);

//картинка клана /////////////////////////////
$pic = "";
if(!empty($ud['clan'])){
$req6546566 = mysql_query("SELECT `emblema` FROM `clan` WHERE `lider` = '$ud[clan]' LIMIT 1");
$wh = mysql_fetch_array($req6546566);

if(!empty($wh['emblema'])){
$pic = "<img src=\"pic/clan/$wh[emblema]\" alt=\"cl\"/>";}}
////////////////////////////////////////////////
$antiyou = "<img src=\"pic/smiles/align2.gif\" alt=\"antiyou\"/>";


$silka = '';   /* иначе крестик удаления прилипал ко всем следующим */
if($udata['dostup']>=2){
$silka = " <a href=\"chat.php?mod=del_post&amp;p=$dsa[id]\"><font color=#ff4040>x</font></a>";
}



if($ud['dostup']==5 and $dsa['nick']!=='AntiYou')
{
$nickas1=str2gradient("$nickas", "f11717", "ffff00");
echo "
<hr/><font color=#af9878>$time | $pic <b><a href=\"search.php?nick=$nickas&amp;go=go\">$nickas1</a>
<a href=\"chat.php?otv=$nickas\">ответить</a> $silka
<br/><font color=#ffffcc></b>$koment";
}else{
if ($ud['dostup']==4)
{
$nickas1=str2gradient("$nickas", "ffa500", "21f117");
echo "
<hr/><font color=#af9878>$time | $pic <b><a href=\"search.php?nick=$nickas&amp;go=go\">$nickas1</a>
<a href=\"chat.php?otv=$nickas\">ответить</a> $silka
<br/><font color=#ffffcc></b>$koment";
}else{
if ($ud['dostup']==2 or $ud['dostup']==3)
{
$nickas1=str2gradient("$nickas", "547ef4", "547ef4");
echo "
<hr/><font color=#af9878>$time | $pic <b><a href=\"search.php?nick=$nickas&amp;go=go\">$nickas1</a>
<a href=\"chat.php?otv=$nickas\">ответить</a> $silka
<br/><font color=#ffffcc></b>$koment";}else{

// если есть цветной ник, то грузим цвет
$req222 = mysql_query("SELECT * FROM `color_akk` WHERE `usr` = '$nickas' LIMIT 1"); // защита от нескольких акк
$avto=mysql_num_rows($req222);
if($avto==1){
$colors = mysql_fetch_array($req222);

echo "
<hr/><font color=#af9878>$time | $pic <b><a href=\"search.php?nick=$nickas&amp;go=go\"><font color=#$colors[color]> $nickas</font></a>
<a href=\"chat.php?otv=$nickas\">ответить</a> $silka
<br/><font color=#ffffcc></b> $koment ";
}else{


///////////////////////////////////////
if ($dsa['nick']!=='AntiYou')
{
echo "
<hr/><font color=#af9878>$time | $pic <b><a href=\"search.php?nick=$nickas&amp;go=go\"> $nickas</font></a>
<a href=\"chat.php?otv=$nickas\">ответить</a> $silka
<br/><font color=#ffffcc></b> $koment ";
}}}}}

echo'<br/>';
}
echo "<hr/></div>";
if($udata['dostup'] >= 2)
{
echo "<div class=inoy> <a href=\"?chat_off\"><font color=#ff4040>Закрыть чат</font></a></div>";
}

if ($_GET['page'] > 0)
{
echo "<a href=\"chat.php?page=$back\">Назад</a>";
}
elseif ($_GET['page'] == 0)
{
echo "Назад";
}
echo" | ";
echo '<span id="chat-live-next">';
if ($viso > ($_GET['page'] + 1) * 10) { echo "<a href=\"chat.php?page=$next\">Далее</a>"; }
else { echo 'Далее'; }
echo '</span>';
echo '<script src="/theme/chat-live.js" defer></script>';
/* Лишний закрывающий тег: этот блок свой div не открывал. */
break;

case 'del_post':
if($udata['dostup'] >= 2)
{
if(empty($_GET['p'])){
echo"Не выбран пост!<br/>";
}else{
$post_id = abs(intval($_GET['p']));
$asd = mysql_query("SELECT * FROM komentarai WHERE id='$post_id' LIMIT 1");
$avto=mysql_num_rows($asd);
if($avto==0){
echo'Нет такого поста!<br/>';
}else{
mysql_query("DELETE FROM `komentarai` WHERE id='$post_id' LIMIT 1");
echo'Пост успешно удалён!<br/>';
echo "<a href=\"chat.php?\">Назад</a>";
}
}
}else{
echo "Ошибка!Доступ закрыт!";
}
break;

case 'write':

echo"<b>Сообщение</b><br/>";
echo "<form data-chat-editor action=\"chat.php?mod=writes\" method=\"POST\">";
chat_bb_toolbar();
if (isset($_GET['nick']))
{
$_GET['nick'] = htmlspecialchars($_GET['nick']);
//echo "<input type=\"text\" name=\"zin\" maxlength=\"250\" value=\"$_GET[nick], \" size=\"20\"/><br/>";
echo "<textarea name=\"zin\" rows=\"3\" maxlength=\"512\">$_GET[nick], </textarea><br/>";


}
else
{
echo "<textarea name=\"zin\" rows=\"3\" maxlength=\"512\">$_GET[nick], </textarea><br/>";
}
echo "<input type=\"submit\" value=\"Ok\" class=\"ibutton\"></form><br/>";
echo "<div class=silka><a href=\"chat.php?\">Назад</a></div>";
break;
///////////////////////////////////////////////////////////////////////////////////////////////////////////////////
case 'writes':

if ($udata['time']<600){
echo "<b id=\"chat-send-error\">В чате можно писать проведя 10 минут в игре!</b>";
					echo"<br/><br/><a href=\"chat.php?\">Назад</a>";
include($path.'inc/down.php');
exit;
}

$filtered = isset($_POST['zin']) && is_string($_POST['zin']) ? $_POST['zin'] : '';
$msg = chat_prepare_message($filtered);
$nick_sql = mysql_real_escape_string($log);
$msg_sql = mysql_real_escape_string($msg);
// The comparison and the inserted value use exactly the same representation.
$pov_result = mysql_query("SELECT `komentaras` FROM `komentarai` WHERE `nick`='$nick_sql' ORDER BY `id` DESC LIMIT 1");
$pov = $pov_result ? mysql_fetch_assoc($pov_result) : false;
if ($msg !== '' && $pov && $pov['komentaras'] === $msg) {
    echo '<b id="chat-send-error">Спам. Запрещено писать одинаковые сообщения!</b><br/><a href="chat.php">Назад</a>';
    include($path.'inc/down.php'); exit;
}
$plain_input = html_entity_decode(stripslashes($filtered), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$ch_o = explode(',', $plain_input, 2);
$reply_user = mysql_real_escape_string($ch_o[0]);
$avt_usr = mysql_num_rows(mysql_query("SELECT `usr` FROM `users` WHERE `usr`='$reply_user' LIMIT 1"));
$avt_cha = mysql_num_rows(mysql_query("SELECT `usr` FROM `chat_otv` WHERE `usr`='$reply_user' LIMIT 1"));
if ($avt_usr > 0 && $avt_cha == 0) {
    $timec = time();
    mysql_query("INSERT INTO `chat_otv` (`id`,`usr`,`time`) VALUES (NULL,'$reply_user','$timec')");
}
$b = mysql_fetch_array(mysql_query("SELECT kada FROM komentarai WHERE nick = '$nick_sql' ORDER BY kada DESC LIMIT 1"));
$data_kom = strip_tags($b['kada']);
$data = date("y/m/d H:i:s", strtotime("+20 seconds"));
$data_dbr = date("y/m/d H:i:s");
$time = date("H:i");
if($data_dbr >= $data_kom && $msg != "")
{
if (!mysql_query("INSERT INTO komentarai SET nick = '$nick_sql', komentaras = '$msg_sql', kada = '$data', time = '$time'")) {
echo '<p id="chat-send-error">Не удалось отправить сообщение. Попробуйте позже.</p>';
include($path.'inc/down.php'); exit;
}
echo '<span id="chat-send-ok" hidden></span>';
mysql_query("UPDATE `users` SET `post` = `post` + 1 WHERE `usr` = '$nick_sql'");
$rand = rand(1000,9999);
//start
function smiles($string)
{   /* общая замена смайлов живёт в inc/func.php */
    return smaily($string);
}



/////////////
$rand = rand(1000,9999);
///////////////////
echo'<div class="hid" align="left">';
echo '<div class="inoy">';
echo '<a href="smile.php?">Справка по смайлам</a>';
echo '<a href="chat.php?r=' . $rand . '">Обновить</a>';
echo '</div>';
echo "<form data-chat-editor action=\"chat.php?mod=writes\" method=\"POST\" name=\"guestbook\">";
chat_bb_toolbar();
echo "<textarea name=\"zin\" rows=\"3\" maxlength=\"512\"></textarea><br/>";
echo '<input class="button_medium3" type="submit" value="Написать"/>';
echo '</form>';
echo '</div>';


/* Номер страницы берём аккуратно: его может не быть вовсе. */
$_GET['page'] = isset($_GET['page']) ? abs(intval($_GET['page'])) : 0;
$next = $_GET['page'] + 1;
$back = $_GET['page'] - 1;
$num = $_GET['page'] * 10;
if($_GET['page'] == "0")
{$i = 1;}
else{$i = ($_GET['page']*10)+1;}
$viso = mysql_num_rows(mysql_query("SELECT komentaras FROM komentarai"));
$puslap = floor($viso/10);
$times = date("H:i");
//echo "<center>-=$times=-</center>";
$asd = mysql_query("SELECT * FROM komentarai ORDER BY id DESC LIMIT $num,10");
echo"<div align='left'>";
while($dsa = mysql_fetch_array($asd))
{
$nickas = strip_tags($dsa['nick']);
$koment = $dsa['komentaras'];
$time = strip_tags($dsa['time']);
$koment = chat_render_message($koment);
if ($dsa['nick'] === 'Система') {
    if (strpos($dsa['komentaras'], '<span class="chat-boss-event">') === 0) $koment='<span class="chat-boss-event">'.$koment.'</span>';
    elseif (strpos($dsa['komentaras'], '<span class="chat-santa-event">') === 0) $koment='<span class="chat-santa-event">'.$koment.'</span>';
}

$reqs = mysql_query("SELECT * FROM `users` WHERE `usr` = '$nickas'");
$ud = mysql_fetch_array($reqs);

//картинка клана /////////////////////////////
$pic = "";
if(!empty($ud['clan'])){
$req6546566 = mysql_query("SELECT `emblema` FROM `clan` WHERE `lider` = '$ud[clan]' LIMIT 1");
$wh = mysql_fetch_array($req6546566);

if(!empty($wh['emblema'])){
$pic = "<img src=\"pic/clan/$wh[emblema]\" alt=\"cl\"/>";}}
////////////////////////////////////////////////
$antiyou = "<img src=\"pic/smiles/align2.gif\" alt=\"antiyou\"/>";

$silka = '';   /* иначе крестик удаления прилипал ко всем следующим */
if($udata['dostup']>=2){
$silka = " <a href=\"chat.php?mod=del_post&amp;p=$dsa[id]\"><font color=#ff4040>x</font></a>";
}
if($ud['dostup']>4 and $dsa['nick']=='AntiYou')
{
$nickas1=str2gradient("$nickas", "f11717", "ffff00");
echo "
<hr/><font color=#af9878>$time | $antiyou<b><a href=\"search.php?nick=$nickas&amp;go=go\">$nickas1</a>
<a href=\"chat.php?otv=$nickas\">ответить</a> $silka
<br/><font color=#ffffcc></b>$koment";
}

if($ud['dostup']>4 and $dsa['nick']!=='AntiYou')
{
$nickas1=str2gradient("$nickas", "f11717", "ffff00");
echo "
<hr/><font color=#af9878>$time | $pic <b><a href=\"search.php?nick=$nickas&amp;go=go\">$nickas1</a>
<a href=\"chat.php?otv=$nickas\">ответить</a> $silka
<br/><font color=#ffffcc></b>$koment";
}else{
if ($ud['dostup']==4)
{
$nickas1=str2gradient("$nickas", "ffa500", "21f117");
echo "
<hr/><font color=#af9878>$time | $pic <b><a href=\"search.php?nick=$nickas&amp;go=go\">$nickas1</a>
<a href=\"chat.php?otv=$nickas\">ответить</a> $silka
<br/><font color=#ffffcc></b>$koment";
}else{
if ($ud['dostup']==2 or $ud['dostup']==3)
{
$nickas1=str2gradient("$nickas", "547ef4", "547ef4");
echo "
<hr/><font color=#af9878>$time | $pic <b><a href=\"search.php?nick=$nickas&amp;go=go\">$nickas1</a>
<a href=\"chat.php?otv=$nickas\">ответить</a> $silka
<br/><font color=#ffffcc></b>$koment";}else{

// если есть цветной ник, то грузим цвет
$req222 = mysql_query("SELECT * FROM `color_akk` WHERE `usr` = '$nickas' LIMIT 1"); // защита от нескольких акк
$avto=mysql_num_rows($req222);
if($avto==1){
$colors = mysql_fetch_array($req222);

echo "
<hr/><font color=#af9878>$time | $pic <b><a href=\"search.php?nick=$nickas&amp;go=go\"><font color=#$colors[color]> $nickas</font></a>
<a href=\"chat.php?otv=$nickas\">ответить</a> $silka
<br/><font color=#ffffcc></b> $koment ";
}else{


///////////////////////////////////////
if ($dsa['nick']!=='AntiYou')
{
echo "
<hr/><font color=#af9878>$time | $pic <b><a href=\"search.php?nick=$nickas&amp;go=go\"> $nickas</font></a>
<a href=\"chat.php?otv=$nickas\">ответить</a> $silka
<br/><font color=#ffffcc></b> $koment ";
}}}}}

echo'<br/>';
}
echo "<hr/></div>";
if($udata['dostup'] >= 2)
{
echo "<div class=inoy> <a href=\"?chat_off\"><font color=#ff4040>Закрыть чат</font></a></div>";
}

if ($_GET['page'] > 0)
{
echo "<a href=\"chat.php?page=$back\">Назад</a>";
}
elseif ($_GET['page'] == 0)
{
echo "Назад";
}
echo" | ";
if($_GET['page'] < $puslap)
{echo "<a href=\"chat.php?page=$next\">Далее</a>";}
else
{echo "Далее";}
/* Лишний закрывающий тег: этот блок свой div не открывал. */
//end
}
elseif($data_dbr < $data_kom)
{
$sec = max(1, (int)strtotime($data_kom) - time());
$rand = rand(1000,9999);
echo "<span id=\"chat-send-error\">Защита от флуда! Подождите перед отправкой следующего сообщения.</span><br/>";
echo"<a href=\"chat.php?r=$rand\">Продолжить</a>";
}
elseif($msg == "")
{
$rand = rand(1000,9999);
echo "<span id=\"chat-send-error\">Вы не написали сообщение!</span><br/>";
echo"<a href=\"chat.php?r=$rand\">Продолжить</a>";
}
else
{
$rand = rand(1000,9999);
echo "Ошибка!<br/>";
echo"<a href=\"chat.php?r=$rand\">Продолжить</a>";
}
break;

case 'trinti':

if($udata['dostup'] >= 2)
{
mysql_query("DELETE FROM komentarai");
echo "Все сообщения удалены!";
echo "<br/><a href=\"chat.php?\">Назад</a><br/></div>";
}
else
{
echo "Ошибка!Доступ закрыт!<br/></div>";
}
break;
}
}
include($path.'inc/down.php');
?>