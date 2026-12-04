<?php
defined('PROTECTOR') or die('Error: restricted access');

include_once($path.'inc/chat_unread.php');
$chat_page = basename($_SERVER['SCRIPT_NAME']) == 'chat.php';
$avto_chat = !$chat_page && chat_has_unread($log);
/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

echo '</div></div>';

/* Нижняя панель по присланному макету: круглые бронзовые кнопки с
   эмблемой и подписью, текущая подсвечена. Эмблемы - картинки из
   theme/g, значков-символов в разметке нет. */

$adres = $_SERVER['SCRIPT_NAME'];

$tabs = array();
$tabs[] = array('pers.php',     '/pers.php?',     'icons/hero.png',        'Герой',  '');
if(!empty($udata['clan']) and $in_battle=='0'){
$tabs[] = array('clanroom.php', '/clanroom.php?', 'icons/clan.png',       'Клан',   '');
}else{
$tabs[] = array('to_world.php', '/to_world.php?', 'icons/forest.png',         'Окра',   '');
}
$tabs[] = array('gorod.php',    '/to_gorod.php?', 'icons/city.png',       'Город',  '');
$tabs[] = array('inventar.php', '/inventar.php?', 'icons/bag.png',        'Сумка',  '');
$tabs[] = array('chat.php',     '/chat.php?',     'icons/chat.png',      'Чат',    ($avto_chat ? '1' : ''));
$tabs[] = array('office.php',   '/office.php?',   'icons/menu.png', 'Меню',   '');

echo '<div class="niz">';
foreach($tabs as $t){
$on = (strpos($adres, '/'.$t[0]) !== false) ? ' class="on"' : '';
echo '<a'.$on.' href="'.$t[1].'">';
echo '<span><img src="/theme/g/'.$t[2].'" alt=""/></span>';
echo htmlspecialchars($t[3]);
if ($t[0] == 'chat.php') {
    echo '<em id="chat-unread-dot" class="chat-dot" aria-label="Новые сообщения в чате"'.($t[4] === '' ? ' style="display:none"' : '').'></em>';
} elseif ($t[4] !== '') { echo '<em>'.htmlspecialchars($t[4]).'</em>'; }
echo '</a>';
}
echo '</div>';
if (!$chat_page) { chat_unread_poll_script(); }
?>
