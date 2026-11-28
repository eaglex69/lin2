<?php
defined('PROTECTOR') or die('Error: restricted access');

echo '</div></div></div>'; // close .menu, .fon, .gameBorder

// Если игрок в бане — чат не выводится
$avto_ban = mysql_num_rows(mysql_query("SELECT * FROM `ban` WHERE `usr` = '$log' LIMIT 1"));
if ($avto_ban == 0) {
    $reqpr = mysql_query("SELECT * FROM `mesto` where `usr`='$log' LIMIT 1");
    $prov = mysql_fetch_array($reqpr);
    $adres = $_SERVER['SCRIPT_NAME'];
    $ad = explode("/", $adres);

    if ($ad[1] !== "chat" && $ad[1] !== "wm" && $ad[1] !== "gm" && $adres !== "/forum/posting.php" && $adres !== "/forum/index.php" && $adres !== "/forum/topic.php" && $prov['place'] !== 'chat' && $prov['place'] !== 'tchat' && $prov['place'] !== 'adm_chat') {
        $chat = mysql_fetch_array(mysql_query("SELECT chat FROM `options` where `usr`='$log' LIMIT 1"));
        if (empty($chat['chat']) || $chat['chat'] == 'yes') {
            include($path . 'chat2.php');
        }
    }
}

$foot = mysql_fetch_array(mysql_query("SELECT foot FROM `options` where `usr`='$log' LIMIT 1"));
if (empty($foot['foot']) || $foot['foot'] == 'pic') {
    include($path . 'inc/foot_pic.php');
} else {
    include($path . 'inc/foot_text.php');
}

include($path . 'inc/end.php');
?>