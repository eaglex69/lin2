<?php
defined('PROTECTOR') or die('Error: restricted access');

$avto_chat = mysql_num_rows(mysql_query("SELECT * FROM `chat_otv` WHERE `usr` = '$log' LIMIT 1"));
$script_now = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';

$is_gorod = ($script_now == '/gorod.php' || $script_now == '/index.php');
$is_world = ($script_now == '/okrestnosti.php' || $script_now == '/battle.php');
$is_pers  = ($script_now == '/pers.php');
$is_inv   = ($script_now == '/inventar.php');
$is_clan  = ($script_now == '/clanroom.php' || $script_now == '/home.php');
$is_chat  = ($script_now == '/chat.php' || $script_now == '/tchat.php');

echo '<nav class="nav-dock" aria-label="Навигация">';

echo '<a class="nav-dock-item' . ($is_gorod ? ' active' : '') . '" href="/to_gorod.php?" title="Город">';
echo '  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V9l7-5 7 5v12"/><path d="M9 21v-6h6v6"/></svg>';
echo '  <span>Город</span>';
echo '</a>';

echo '<a class="nav-dock-item' . ($is_world ? ' active' : '') . '" href="/to_world.php?" title="Окрестности">';
echo '  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 17.5L3 6V3h3l11.5 11.5"/><path d="M13 19l6-6"/><path d="M16 16l4 4"/><path d="M19 21l2-2"/></svg>';
echo '  <span>Окра</span>';
echo '</a>';

echo '<a class="nav-dock-item' . ($is_pers ? ' active' : '') . '" href="/pers.php?" title="Персонаж">';
echo '  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
echo '  <span>Перс</span>';
echo '</a>';

echo '<a class="nav-dock-item' . ($is_inv ? ' active' : '') . '" href="/inventar.php?" title="Инвентарь">';
echo '  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>';
echo '  <span>Шмот</span>';
echo '</a>';

if (!empty($udata['clan']) && $in_battle == '0') {
    echo '<a class="nav-dock-item' . ($is_clan ? ' active' : '') . '" href="/clanroom.php?" title="Клан">';
    echo '  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>';
    echo '  <span>Клан</span>';
    echo '</a>';
}

echo '<a class="nav-dock-item' . ($is_chat ? ' active' : '') . '" href="/chat.php?" title="Чат">';
if ($avto_chat > 0) {
    echo '  <span class="nav-dock-dot" title="Вам ответили в чате"></span>';
}
echo '  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>';
echo '  <span>Чат</span>';
echo '</a>';

echo '</nav>';
?>