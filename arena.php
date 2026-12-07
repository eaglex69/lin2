<?php
define('PROTECTOR', 1);

$headmod = 'arena';//фикс. места

$textl='Арена';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/arena_bots.php');
include_once($path.'inc/enemy_card.php');
going();
include($path.'inc/core.php');
include($path.'inc/head.php');
include($path.'inc/zag.php');

switch($_GET['mod']){

default:
echo"<center><img src=\"pic/roz/пвпарена.png\" alt=\"\"></center>";
if($udata['lvl']<10){
$textl='Битва';
echo "<b>Арена будет доступна с 10 уровня!</b>";
echo"<div class=inoy><a href=\"gorod.php?\">Назад</a>";
include($path.'inc/down.php');exit;
}


if (isset($_SESSION['arena_victory']) && $_SESSION['arena_victory']['usr'] === $log) {
    include_once($path.'inc/boi_vid.php');
    boi_stili();
    boi_itog($_SESSION['arena_victory']);
    unset($_SESSION['arena_victory']);
}

if (!empty($_SESSION['arena_notice'])) { echo '<div class="info">'.htmlspecialchars($_SESSION['arena_notice'], ENT_QUOTES, 'UTF-8').'</div>'; unset($_SESSION['arena_notice']); }

// Завершённый бой не показываем в списке соперников; очищаем его журнал.
mysql_query("DELETE FROM `logar` WHERE `usr` = '$log' AND `place` = 'battle' AND `new` >= '1'");

echo '<div class="enemy-list__heading">Арена боя</div><div class="enemy-list">';
$req = mysql_query("SELECT * FROM `mesto` WHERE `place` = 'arena' and `usr` != '$log'");
////////////////////////////
if(mysql_num_rows($req)>=1)
{

While($arena = mysql_fetch_array($req))
{
$requsr = mysql_query("SELECT * FROM `users` WHERE `usr` = '$arena[usr]'");
$usr = mysql_fetch_assoc($requsr);


$asd = mysql_query("SELECT laikas, usr FROM online WHERE laikas > '$timeou' and usr = '$arena[usr]'");
$i=1;
While($visi = mysql_fetch_array($asd))
{
if ($usr['hp']<0) {
    enemy_card($arena['usr'], $usr['lvl'], 0, $usr['hpall'], lico_igroka($usr), '', '', 'Убит');
} else {
    enemy_card($arena['usr'], $usr['lvl'], $usr['hp'], $usr['hpall'], lico_igroka($usr), 'okar.php?k=ar&id='.intval($usr['id']), '', 'Игрок');
}}}}else{echo '<div class="menu">Кроме Вас на Арене никого нет.</div>';}


/* Боты-тренировочные: когда живых соперников нет (или хочется
   размяться), можно биться с ними. Убитый бот возрождается
   через 10 минут. */
if (!arena_bots_init()) { echo '<div class="info">Не удалось подготовить ботов: проверьте права базы данных на изменение таблицы arena_bots.</div>'; include($path.'inc/down.php'); exit; }
$reqbot = mysql_query("SELECT * FROM `arena_bots` ORDER BY `lvl`");
if(mysql_num_rows($reqbot)>=1)
{
echo '<div class="enemy-list__heading">Боты-тренировочные</div>';
While($bot = mysql_fetch_array($reqbot))
{
if($bot['hp']<=0){
$wait = intval($bot['respawn']) - time();
if($wait<0){$wait=0;}
enemy_card($bot['name'], $bot['lvl'], 0, $bot['hpall'], 'pic/arena_fighter.jpg', '', '', 'Убит', $wait);
}else{
enemy_card($bot['name'], $bot['lvl'], $bot['hp'], $bot['hpall'], 'pic/arena_fighter.jpg', 'okar.php?k=bot&id='.intval($bot['id']), '', 'Бот');
}
}
}

echo "</div>";
enemy_card_countdown_script();
break;





}
include($path.'inc/down.php');
?>