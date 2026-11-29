<?php
defined('PROTECTOR') or die('Error: restricted access');

// ответ в чате
$avto_chat = mysql_num_rows(mysql_query("SELECT * FROM `chat_otv` WHERE `usr` = '$log' LIMIT 1"));
if ($avto_chat == 0) {$chat_otvet = '4at.jpg';}else{$chat_otvet = '4at2.JPG';}
/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

echo '</div></div>';

/* Нижняя панель разделов. Висит внизу экрана на каждой странице,
   раскладка — как на макете: пять вкладок, текущая подсвечена.
   Иконки прежние, из pic/down/, подписи добавлены. */

$adres = $_SERVER['SCRIPT_NAME'];

$tabs = array();
$tabs[] = array('pers.php',     '/pers.php?',      'a3.jpg',          'Герой');
if(!empty($udata['clan']) and $in_battle=='0'){
$tabs[] = array('clanroom.php', '/clanroom.php?',  'klan.png',        'Клан');
}else{
$tabs[] = array('to_world.php', '/to_world.php?',  'okresnosti.jpg',  'Окра');
}
$tabs[] = array('gorod.php',    '/to_gorod.php?',  'c0011.jpg',       'Город');
$tabs[] = array('inventar.php', '/inventar.php?',  'a1.jpg',          'Сумка');
$tabs[] = array('chat.php',     '/chat.php?',      $chat_otvet,       'Общий чат');

echo '<div class="hub__tabs">';
foreach($tabs as $t){
$on = (strpos($adres, '/'.$t[0]) !== false) ? ' class="on"' : '';
echo '<a'.$on.' href="'.$t[1].'">';
echo '<b><img src="/pic/down/'.$t[2].'" height="26" width="26" alt=""/></b>';
echo htmlspecialchars($t[3]);
echo '</a>';
}
echo '</div>';
?>
