<?php
defined('PROTECTOR') or die('Error: restricted access');



$user_id = 0; //гость
if (isset ($_SESSION['nick']) && isset ($_SESSION['password'])) {
    $udata1['usr'] = $_SESSION['nick'];
    $pas = $_SESSION['password'];
} 
// //////////////////////////////////////////////////////////
// авторизаци¤ по COOKIE                                   //
// //////////////////////////////////////////////////////////
 elseif (isset ($_COOKIE['nick']) && isset ($_COOKIE['password'])) {
    $udata1['usr'] = $_COOKIE['nick'];
    $_SESSION['nick'] = $udata1['usr'];
    $pas = $_COOKIE['password'];
    $_SESSION['password'] = $pas;
    // Скользящий срок «Запомнить меня»: пока игрок заходит, кука
    // продлевается на 30 дней, а не умирает через фиксированный срок.
    setcookie('nick', $udata1['usr'], time() + 3600 * 24 * 30, '/');
    setcookie('password', $pas, time() + 3600 * 24 * 30, '/');
} 
$req = mysql_query("SELECT * FROM `account` WHERE `nick` = '".mysql_real_escape_string($udata1['usr'])."' and `pass`='".mysql_real_escape_string($pas)."' LIMIT 1");
// //////////////////////////
$avto = mysql_num_rows($req);

if ($avto == 1) {

$account  = mysql_fetch_assoc(mysql_query("SELECT * FROM `account` WHERE `nick` = '".mysql_real_escape_string($udata1['usr'])."' LIMIT 1"));
    $user_id = 1; //авторизованый
    $auth = 1;
    $uid = $account['id']; //ID акаунта
    $active = $account['active']; //активный персонаж аккаунта а точнее его ID
    
    
    if($active){ //≈сли выбран персонаж то загружаем его данные
    $udata = mysql_fetch_assoc(mysql_query("SELECT * FROM `users` WHERE `id` = '$active'"));
    
    $_SESSION['log'] = $udata['usr'];
    $_SESSION['klas'] = $udata['klas'];
    $_SESSION['storona'] = $udata['storona'];
    $log = $udata['usr'];
    $escaped_log=mysql_real_escape_string($log);
    $battle_result=mysql_query("SELECT `usr` FROM `tmp` WHERE `usr`='$escaped_log' LIMIT 1");
    $in_battle=$battle_result ? mysql_num_rows($battle_result) : 0;

    // Finish an interrupted clan transfer even if the player has since left.
    if (!empty($udata['clan_deposit_target']) && !empty($udata['clan_deposit_amount'])) {
        include_once($path.'inc/clan_treasury.php');
        clan_treasury_recover_user((int)$udata['id'],(int)$udata['clan_deposit_target']);
    }

    // An active encounter is mandatory and follows this character between
    // pages/sessions. Existing fights take precedence; logout remains possible.
    $santa_script=isset($_SERVER['SCRIPT_NAME']) ? basename($_SERVER['SCRIPT_NAME']) : '';
    $santa_ajax=!empty($_GET['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH'])==='xmlhttprequest');
    $santa_nav=in_array($santa_script,array('gorod.php','okrestnosti.php','inventar.php','pers.php','home.php'),true) && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD']==='GET' && !$santa_ajax;
    $santa_pending=!empty($udata['santa_state']) && (int)$udata['santa_state']===1;
    $santa_unsent=isset($udata['santa_announced']) && (int)$udata['santa_state']===2 && (int)$udata['santa_announced']===0;
    if ($santa_nav || $santa_pending || $santa_unsent) {
        include_once($path.'inc/santa_event.php');
        $schema_ok=!empty($_SESSION['santa_schema_v2']) || santa_schema();
        if ($schema_ok) {
            $_SESSION['santa_schema_v2']=1;
            if (!isset($udata['santa_snow'],$udata['santa_announced'])) {
                $fresh=mysql_query("SELECT * FROM `users` WHERE `id`=".(int)$udata['id']." LIMIT 1");
                $fresh=$fresh ? mysql_fetch_assoc($fresh) : false; if ($fresh) $udata=$fresh;
            }
            if (isset($udata['santa_announced']) && (int)$udata['santa_state']===2 && (int)$udata['santa_announced']===0 && santa_announce($udata)) $udata['santa_announced']=1;
            $santa_pending=santa_active($udata,time());
            if ($santa_pending || $santa_nav) {
                $busy=!$battle_result || $in_battle>0;
                foreach (array('pk','arena','tmp_zamok') as $table) {
                    $check=mysql_query("SELECT `usr` FROM `$table` WHERE `usr`='$escaped_log' LIMIT 1");
                    if (!$check || mysql_num_rows($check)>0) $busy=true;
                }
                if (!$busy && $santa_nav && !$santa_pending && (int)$udata['santa_next']<=time() && santa_spawn($udata,time(),random_int(1,4),random_int(50000,100000),random_int(10,50),random_int(10,50))) $santa_pending=true;
                if (!$busy && $santa_pending && (int)$udata['hp']>0 && !in_array($santa_script,array('santa.php','index.php','index_site.php','office.php'),true)) {
                    if ($santa_ajax) { http_response_code(409); header('Content-Type: application/json; charset=utf-8'); echo json_encode(array('error'=>'На вас напал Дед Мороз!', 'redirect'=>'/santa.php'),JSON_UNESCAPED_UNICODE); }
                    else header('Location: /santa.php');
                    exit;
                }
            }
        }
    }
   
    include($path.'inc/online.php');
    include($path.'inc/regeneration.php');

    // ///////////последний визит
    $dater = date("d F, Y", time());
    $time = date("H:i:s", time());
    $dater = str_replace("January", "января", $dater);
    $dater = str_replace("February", "февраля", $dater);
    $dater = str_replace("March", "марта", $dater);
    $dater = str_replace("April", "апреля", $dater);
    $dater = str_replace("May", "мая", $dater);
    $dater = str_replace("June", "июня", $dater);
    $dater = str_replace("July", "июля", $dater);
    $dater = str_replace("August", "августа", $dater);
    $dater = str_replace("September", "сентября", $dater);
    $dater = str_replace("October", "октября", $dater);
    $dater = str_replace("November", "ноября", $dater);
    $dater = str_replace("December", "декабря", $dater);

    mysql_query("UPDATE `users` SET `lvisit` = '$dater $time' WHERE usr = '$log' LIMIT 1");
    
    // /получаем местоположение
    if (isset($headmod)) {
        mysql_query("UPDATE `mesto` SET `place` = '$headmod' WHERE `usr` = '$log' LIMIT 1");
    } //фиксируем положение

     }else{
        $active = 0;
    }
    
    }else{
        $auth = 0; //ёзер не авторизирован
    }
//------    
    if(isset($_GET['site'])){
    $_SESSION['site']=$_GET['site'];
    }
//------
	    if(isset($_GET['ref'])){
    $_SESSION['ref']=$_GET['ref'];
    }
//------
	    if(isset($_GET['themes'])){
    $_SESSION['themes']=$_GET['themes'];
    }
//------



//-------------записуем данные браузера, время и IP-----------------------
// определяем реальный IP
if (!empty($_SERVER['HTTP_CLIENT_IP']))
 {   $ip=$_SERVER['HTTP_CLIENT_IP']; }
 elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR']))
 {  $ip=$_SERVER['HTTP_X_FORWARDED_FOR']; }
 else
 {   $ip=$_SERVER['REMOTE_ADDR']; }//к сожалению не всегда содержит реальное значение IP

$brows = $_SERVER['HTTP_USER_AGENT'];
//$ip=$_SERVER['REMOTE_ADDR'];
$times = date("d.m.Y  -/-  H:i:s");


$ip_br = "$ip ||| $brows ||| $times";

mysql_query("UPDATE `users` SET `ip_br` = '$ip_br' WHERE usr = '$log'"); // пишем пароль если нет
mysql_query("UPDATE `account` SET `ip` = '$ip' WHERE `id` = '".$uid."'");

//----------------------------------------------------------------------------------------
ob_start();	
?>