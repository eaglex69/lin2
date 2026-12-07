<?php
define('PROTECTOR', 1);

include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include_once($path.'inc/clan_combat.php');
include($path.'inc/core.php');

/* AJAX ход возвращает только адрес результата; повторять POST нельзя. */
function arena_turn_redirect($url) {
    $ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest' && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($ajax) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(array('next' => $url));
    } else {
        header('Location: '.$url);
    }
}

$time=time();
////////////////////////////////////////////////////////
if ($user_id==1){
if ($inaw==1){
include($path.'inc/head.php');
include($path.'inc/zag.php');
echo'У вас бой на арене!';
include($path.'inc/down.php');exit;
}
///////////////
$id=intval($_GET['id']);
$kind = isset($_GET['k']) ? $_GET['k'] : '';
if ($kind == 'ar' || $kind == 'bot') {
    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        arena_turn_redirect('arena_fight.php?k='.$kind.'&id='.$id); exit;
    }
    $turn = isset($_SESSION['arena_turn']) ? $_SESSION['arena_turn'] : array();
    if (!isset($turn['usr'], $turn['id'], $turn['kind'], $turn['token'], $_POST['token'], $_POST['skill']) ||
        $turn['usr'] !== $log || intval($turn['id']) != $id || $turn['kind'] !== $kind ||
        !is_string($_POST['token']) || $turn['token'] !== $_POST['token']) {
        $_SESSION['arena_error'] = 'Ход устарел. Попробуйте ещё раз.';
        arena_turn_redirect('arena_fight.php?k='.$kind.'&id='.$id); exit;
    }
    unset($_SESSION['arena_turn']);
    if ($udata['lvl'] < 10 || $udata['hp'] <= 0 || !empty($in_battle) || !empty($inpk) || !empty($inar)) {
        $_SESSION['arena_notice'] = $udata['hp'] <= 0 ? 'Вы проиграли бой. Сначала восстановите здоровье.' : 'Вы не можете начать бой на арене, пока участвуете в другом бою.';
        arena_turn_redirect('arena.php?'); exit;
    }
    foreach (array('tmp', 'pk', 'tmp_zamok') as $busy_table) {
        $busy = mysql_query("SELECT `usr` FROM `$busy_table` WHERE `usr`='$log' LIMIT 1");
        if (mysql_num_rows($busy) > 0) { $_SESSION['arena_notice'] = 'Вы уже участвуете в другом бою.'; arena_turn_redirect('arena.php?'); exit; }
    }
    include_once($path.'inc/arena_skills.php');
}
if(empty($_GET['k'])){
/////////////////////////////////////////////////////

}elseif($_GET['k']=='ar'){
$req = mysql_query("SELECT * FROM `users` WHERE `id` = '$id'");
////////////////////////////
$avto=mysql_num_rows($req);

if($avto=="0"){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Нет такого игрока!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}

$pk = mysql_fetch_assoc($req);
$req = mysql_query("SELECT * FROM `pk` WHERE `usr` = '$pk[usr]' LIMIT 1");
$avto=mysql_num_rows($req);


if($avto>="1"){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Игрок уже в бою!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}


$reqtmp = mysql_query("SELECT * FROM `tmp` WHERE `usr` = '$pk[usr]' LIMIT 1");
if (mysql_num_rows($reqtmp)>=1){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Игрок уже в бою!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}

$reqtmp = mysql_query("SELECT * FROM `tmp_zamok` WHERE `usr` = '$pk[usr]' LIMIT 1");
if (mysql_num_rows($reqtmp)>=1){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Игрок уже в бою!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}


if($pk['usr']==$log){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='На себя напасть нельзя!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}

$req = mysql_query("SELECT * FROM `mesto` WHERE `usr` = '$pk[usr]'");
$mpk = mysql_fetch_assoc($req);
$req = mysql_query("SELECT * FROM `mesto` WHERE `usr` = '$log'");
$mypk = mysql_fetch_assoc($req);

if($pk['lvl']<10){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='На слабых нападать нельзя!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}

if($pk['hp']<=0){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Персонаж $pk[usr] убит!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}


if($udata['lvl']<10){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Арена будет доступна с 10 уровня!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}


$timeout = time() - 150;
$asd = mysql_num_rows(mysql_query("SELECT laikas, usr FROM online WHERE laikas > '$timeout' AND usr='$pk[usr]'"));
////////////////////////////

if($asd=='0'){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Этот игрок Офф-Лайн!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}


///////////////// совпадение арены 	//////////////////

$req = mysql_query("SELECT * FROM `mesto` WHERE `usr` = '$pk[usr]'");
$mpk = mysql_fetch_array($req);
$req = mysql_query("SELECT * FROM `mesto` WHERE `usr` = '$log'");
$mypk = mysql_fetch_array($req);

if($mpk['place'] != 'arena' || $mypk['place'] != 'arena'){
$textl='Битва';

mysql_query("INSERT INTO logpk SET usr='$udata[usr]',text='Игрок не рядом!',kto='user',place='battle',timer='$timer',new='1'");

arena_turn_redirect('arena.php?');exit;
}

///////////////////////////////////////////////////////////



$timer=time()+300;
/////////////////////////////////////////////////////////////////////////////////////////////
// PK арена сразу снимает ХП обоим игрокам (расчёт)

$reqpk = mysql_query("SELECT * FROM `users` where `id`='$id'");
$pk = mysql_fetch_array($reqpk); 	//($pk[......]) - инфа атакуемого  
									//($udata[...]) - инфа атакующего

$udata = clan_combat_stats($udata);
$pk = clan_combat_stats($pk);
// щитаем урон

// тот, кто нападает
if ($udata['klas']=="wizard") {$uron = $udata['matt']-$pk['mdef'];}   // если маг, то  работает маг атака и маг защита
if ($udata['klas']=="fighert") {$uron = $udata['patt']-$pk['pdef'];}  // если воин, то работает физ атака и защита

// тот, на кого нападают
if ($pk['klas']=="wizard") {$uron2 = round(($pk['matt']-$udata['mdef'])/3);}   // если маг, то  работает маг атака и маг защита
if ($pk['klas']=="fighert") {$uron2 = round(($pk['patt']-$udata['pdef'])/3);}  // если воин, то работает физ атака и защита


// Часть атаки проходит даже сквозь сильную защиту.
$base_attack = $udata['klas'] == 'wizard' ? $udata['matt'] : $udata['patt'];
$uron = max(1, round($base_attack * 0.25), $uron); // если урон в минуса то он равен 0 иначе плюсует без этого кода
If ($uron2<0){$uron2=0;} // если урон в минуса то он равен 0 иначе плюсует без этого кода

// разброс урона +-15% и анти-ваншот: один удар не может снять больше 34% HP противника
$uron=round($uron*rand(85,115)/100);
$uron2=round($uron2*rand(85,115)/100);
$maxuron=max(1,round($pk['hpall']*0.34));
if($uron>$maxuron){$uron=$maxuron;}
$maxuron2=max(1,round($udata['hpall']*0.34));
if($uron2>$maxuron2){$uron2=$maxuron2;}



$arena_error = '';
if (!arena_skill(intval($_POST['skill']), $udata, $pk, $uron, $arena_error)) {
    $_SESSION['arena_error'] = $arena_error;
    arena_turn_redirect('arena_fight.php?k='.$kind.'&id='.$id); exit;
}

// тот, кто атакует 
if ($pk['hp']>$uron){


$nhp=$pk['hp']-$uron;

mysql_query("UPDATE users SET hp = '$nhp' WHERE `id` = '$id' AND `hp` = '$pk[hp]' AND `hp` > 0");
if (mysql_affected_rows() != 1) { $_SESSION['arena_error'] = 'Противник изменился во время хода. Попробуйте ещё раз.'; arena_turn_redirect('arena_fight.php?k='.$kind.'&id='.$id); exit; }
mysql_query("INSERT INTO logar SET usr='$pk[usr]',text='Вас атаковал  $udata[usr]! Урон -$uron!',kto='enemy',place='battle',timer='$timer',new='1'");
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Вы атаковали  $pk[usr]! Урон -$uron!',kto='user',place='battle',timer='$timer',new='1'");

///////////////////////////////////////////////////////////////////
// автоответ атаки на атаку
if ($udata['hp']>$uron2){ // не убил
$nhp2=$udata['hp']-$uron2;
mysql_query("UPDATE users SET hp = '$nhp2' WHERE `id` = '$udata[id]'");
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Вас атаковал в ответ $pk[usr]! Урон -$uron2!',kto='enemy',place='battle',timer='$timer',new='1'");
}else{ //убил


// проигравший
$nhp2=$udata['hp']-$uron2;
$nloses2=$udata['loses']+1;
mysql_query("UPDATE users SET hp = '$nhp2',loses = '$nloses2' WHERE `id` = '$udata[id]'");

// выгравший
$aren2=$pk['arenawins']+1;
$nwin2=$pk['wins']+1;


mysql_query("UPDATE users SET wins = '$nwin2',arenawins = '$aren2' WHERE `usr` = '$pk[usr]'");
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Вас убил в ответной атаке $pk[usr]! Урон -$uron2!',kto='enemy',place='battle',timer='$timer',new='1'");
}
///////////////////////////////////////////////////////////////////////

arena_turn_redirect('arena_fight.php?k=ar&id='.$id);exit;

}else{ // убил



// проигравший
$nhp=$pk['hp']-$uron;
$nloses=$pk['loses']+1;
mysql_query("UPDATE users SET hp = '$nhp',loses = `loses`+1 WHERE `id` = '$id' AND `hp` = '$pk[hp]' AND `hp` > 0");
if (mysql_affected_rows() != 1) { $_SESSION['arena_error'] = 'Противник изменился во время хода. Попробуйте ещё раз.'; arena_turn_redirect('arena_fight.php?k='.$kind.'&id='.$id); exit; }
//	---	//	---	//	---	//	//	 	ЗАДАНИЯ		//	//	---	//	---	//	---	//
/* Победа идёт в зачёт работы, только если противник - живой соперник:
   другой аккаунт и разница уровней не больше десяти. Иначе сотню побед
   набивали об своего же второго персонажа. */
$svoj = (intval($pk['account'])>0 and intval($pk['account'])==intval($udata['account']));
$razryv = abs(intval($pk['lvl'])-intval($udata['lvl']));
if (!$svoj and $razryv<=10){ zad_plus_mnogo($log, array('pvp' => 1, 'arena' => 1)); } /* ежедневные и еженедельные задания */

if ($udata['lvl']>49 and !$svoj and $razryv<=10){
$reqev = mysql_query("SELECT * FROM job_pvp WHERE `usr` = '$log' Limit 1");
////////////////////////////
$jm = mysql_fetch_array($reqev);
if(mysql_num_rows($reqev)>=1){ // если уже участвует  то дописываем
if ($jm['kill']!=='off'){ // если уже получил вознагр то табла не созд
$kill=$jm['kill']+1; 
if ($kill<=100){ // 100 - это кол-во менять так же в job.php
mysql_query("UPDATE job_pvp SET `kill` = '$kill' WHERE `usr` = '$log' Limit 1");}}} // дописываем +1 к количеству}
else{ // если нет игрока в рейтинге то создаем ему
mysql_query("INSERT INTO job_pvp SET `usr` = '$log', `kill`='1', `data`='no'"); // создаем таблицу юзеру
}}
//-----------------------------------------------------------------------------





// выгравший
$aren=$udata['arenawins']+1;
$nwin=$udata['wins']+1;

mysql_query("UPDATE users SET wins = wins+1,arenawins = arenawins+1 WHERE `usr` = '$log'");
$_SESSION['arena_victory'] = array('usr' => $log, 'exp' => 0, 'wins' => $nwin, 'mob' => $pk['usr'], 'eshe' => 'arena.php?', 'podpis' => 'на арену');
mysql_query("INSERT INTO logar SET usr='$pk[usr]',text='Вас убил  $udata[usr]! Урон -$uron!',kto='enemy',place='battle',timer='$timer',new='1'");
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Вы убили  $pk[usr]! Урон -$uron!',kto='user',place='battle',timer='$timer',new='1'");

arena_turn_redirect('arena.php?');exit;

}



}elseif($_GET['k']=='bot'){
include($path.'inc/arena_bots.php');
if (!arena_bots_init()) { $_SESSION['arena_notice'] = 'Не удалось подготовить ботов: проверьте права базы данных на изменение таблицы arena_bots.'; arena_turn_redirect('arena.php?'); exit; }
$timer=time()+300;

$req = mysql_query("SELECT * FROM `arena_bots` WHERE `id` = '$id' LIMIT 1");
if(mysql_num_rows($req)==0){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Нет такого бота!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}
$bot = mysql_fetch_assoc($req);

if($udata['lvl']<10){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Арена будет доступна с 10 уровня!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}

if($udata['hp']<=0){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Вы убиты! Сначала восстановите здоровье.',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}

if($bot['hp']<=0){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Бот $bot[name] ещё не возродился!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}

// игрок не должен быть в другом бою
$req = mysql_query("SELECT * FROM `pk` WHERE `usr` = '$log' LIMIT 1");
if(mysql_num_rows($req)>="1"){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Вы уже в бою!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}
$reqtmp = mysql_query("SELECT * FROM `tmp` WHERE `usr` = '$log' LIMIT 1");
if (mysql_num_rows($reqtmp)>=1){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Вы уже в бою!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}
$reqtmp = mysql_query("SELECT * FROM `tmp_zamok` WHERE `usr` = '$log' LIMIT 1");
if (mysql_num_rows($reqtmp)>=1){
$textl='Битва';
mysql_query("INSERT INTO logar SET usr='$udata[usr]',text='Вы уже в бою!',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}

$udata = clan_combat_stats($udata);
// урон игрока по боту (как в k=ar)
if ($udata['klas']=="wizard") {$uron = $udata['matt']-$bot['mdef'];}
if ($udata['klas']=="fighert") {$uron = $udata['patt']-$bot['pdef'];}
// ответный урон бота
if ($bot['klas']=="wizard") {$uron2 = round(($bot['matt']-$udata['mdef'])/3);}
if ($bot['klas']=="fighert") {$uron2 = round(($bot['patt']-$udata['pdef'])/3);}

// Часть атаки проходит даже сквозь сильную защиту.
$base_attack = $udata['klas'] == 'wizard' ? $udata['matt'] : $udata['patt'];
$uron = max(1, round($base_attack * 0.25), $uron);
// Бот отвечает сильнее в зависимости от разницы уровней.
$uron=round($uron*rand(85,115)/100);
$maxuron=max(1,round($bot['hpall']*0.34));
if($uron>$maxuron){$uron=$maxuron;}
$uron2=arena_bot_counter_damage($uron2, $udata['hpall'], $udata['lvl'], $bot['lvl'], rand(85,115));

$arena_error = '';
$bot_resistance = arena_bot_damage_multiplier($udata['lvl'], $bot['lvl']);
if (!arena_skill(intval($_POST['skill']), $udata, $bot, $uron, $arena_error, $bot_resistance)) {
    $_SESSION['arena_error'] = $arena_error;
    arena_turn_redirect('arena_fight.php?k='.$kind.'&id='.$id); exit;
}

if ($bot['hp']>$uron){
// бот жив
$nhp=$bot['hp']-$uron;
mysql_query("UPDATE arena_bots SET hp = '$nhp' WHERE `id` = '$id' AND `hp` = '$bot[hp]' AND `hp` > 0");
if (mysql_affected_rows() != 1) { $_SESSION['arena_error'] = 'Противник изменился во время хода. Попробуйте ещё раз.'; arena_turn_redirect('arena_fight.php?k='.$kind.'&id='.$id); exit; }
mysql_query("INSERT INTO logar SET usr='$log',text='Вы атаковали бота $bot[name]! Урон -$uron!',kto='user',place='battle',timer='$timer',new='1'");
// автоответ атаки на атаку
if ($udata['hp']>$uron2){
$nhp2=$udata['hp']-$uron2;
mysql_query("UPDATE users SET hp = '$nhp2' WHERE `id` = '$udata[id]'");
mysql_query("INSERT INTO logar SET usr='$log',text='Бот $bot[name] атаковал в ответ! Урон -$uron2!',kto='enemy',place='battle',timer='$timer',new='1'");
}else{
// бот убил игрока
$nhp2=$udata['hp']-$uron2;
$nloses2=$udata['loses']+1;
mysql_query("UPDATE users SET hp = '$nhp2',loses = '$nloses2' WHERE `id` = '$udata[id]'");
mysql_query("INSERT INTO logar SET usr='$log',text='Бот $bot[name] убил вас в ответной атаке! Урон -$uron2!',kto='enemy',place='battle',timer='$timer',new='1'");
}
arena_turn_redirect('arena_fight.php?k=bot&id='.$id);exit;

}else{
// игрок убил бота: бот возродится через 10 минут
$nhp=$bot['hp']-$uron;
$respawn=time()+600;
mysql_query("UPDATE arena_bots SET hp = '$nhp', respawn = '$respawn' WHERE `id` = '$id' AND `hp` = '$bot[hp]' AND `hp` > 0");
if (mysql_affected_rows() != 1) { $_SESSION['arena_error'] = 'Противник изменился во время хода. Попробуйте ещё раз.'; arena_turn_redirect('arena_fight.php?k='.$kind.'&id='.$id); exit; }

/* Награда за тренировочный бой. */
$exp=round($bot['hpall']*$bot['lvl']/8);
$potolok=round(40*pow(max(1,$udata['lvl']),1.5)*$udata['lvl']);
if($exp>$potolok){$exp=$potolok;}
$money=round($bot['lvl']*$udata['lvl']*2.5);
$nexp=round($udata['exp']+$exp);
$nmoney=round($udata['money']+$money);
$aren=$udata['arenawins']+1;
$nwin=$udata['wins']+1;
mysql_query("UPDATE users SET wins = wins+1,arenawins = arenawins+1,exp=exp+'$exp',money=money+'$money' WHERE `usr` = '$log'");
zad_plus_mnogo($log, array('arena' => 1, 'opyt' => $exp, 'dengi' => $money));
$_SESSION['arena_victory'] = array('usr' => $log, 'exp' => $exp, 'money' => $money, 'wins' => $nwin, 'mob' => $bot['name'], 'eshe' => 'arena.php?', 'podpis' => 'на арену');
mysql_query("INSERT INTO logar SET usr='$log',text='Вы убили бота $bot[name]! Урон -$uron! Награда: +$exp опыта, +$money монет.',kto='user',place='battle',timer='$timer',new='1'");
arena_turn_redirect('arena.php?');exit;
}

}else{
echo'Ошибка!';include($path.'inc/down.php');exit;}
}else
{
echo 'Ошибка!Вы не авторизованы!<a href="index.php"> <br/><br/>Авторизуйтесь</a>';require_once 'inc/end.php';exit;
}
?>