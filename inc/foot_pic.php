<?php
defined('PROTECTOR') or die('Error: restricted access');

// ответ в чате
$avto_chat = mysql_num_rows(mysql_query("SELECT * FROM `chat_otv` WHERE `usr` = '$log' LIMIT 1"));
/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

echo '</div></div>';

/* Нижняя панель по присланному макету: круглые бронзовые кнопки с
   эмблемой и подписью, текущая подсвечена. Эмблемы - картинки из
   theme/g, значков-символов в разметке нет. */

$adres = $_SERVER['SCRIPT_NAME'];

$tabs = array();
$tabs[] = array('pers.php',     '/pers.php?',     'em_shlem.png',        'Герой',  '');
if(!empty($udata['clan']) and $in_battle=='0'){
$tabs[] = array('clanroom.php', '/clanroom.php?', 'em_znamya.png',       'Клан',   '');
}else{
$tabs[] = array('to_world.php', '/to_world.php?', 'em_mech.png',         'Окра',   '');
}
$tabs[] = array('gorod.php',    '/to_gorod.php?', 'em_vorota.png',       'Город',  '');
$tabs[] = array('inventar.php', '/inventar.php?', 'em_sumka.png',        'Сумка',  '');
$tabs[] = array('chat.php',     '/chat.php?',     'em_replika.png',      'Чат',    ($avto_chat > 0 ? '!' : ''));
$tabs[] = array('office.php',   '/office.php?',   'em_shesteryonka.png', 'Меню',   '');

echo '<div class="niz">';
foreach($tabs as $t){
$on = (strpos($adres, '/'.$t[0]) !== false) ? ' class="on"' : '';
echo '<a'.$on.' href="'.$t[1].'">';
echo '<span><img src="/theme/g/'.$t[2].'" alt=""/></span>';
echo htmlspecialchars($t[3]);
if($t[4] !== ''){ echo '<em>'.htmlspecialchars($t[4]).'</em>'; }
echo '</a>';
}
echo '</div>';
?>
