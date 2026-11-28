<?php
defined('PROTECTOR') or die('Error: restricted access');

$avto_chat = $mysql->num_rows($mysql->query("SELECT * FROM `chat_otv` WHERE `usr` = '" . $log . "' LIMIT 1"));
$chat_otvet = ($avto_chat == 1) ? '<span style="color:#22d3ee;">(+)</span>' : '';

echo '<div class="down">';

if ($mestouser['city'] == '0' || $mestouser['city'] == '1') {
    if ($inryd == '1') {
        echo '<div id="navi"><table><tr><td style="width:50%;border-right:1px solid rgba(255,255,255,0.08);"><a class="top_menu_link" href="/to_gorod.php" title="Город">Город</a></td><td style="width:50%;"><a class="top_menu_link" href="/rydnik.php?" title="Рудник">Рудник</a></td></tr></table></div>';
    } else {
        echo '<div id="navi"><table><tr><td style="width:50%;border-right:1px solid rgba(255,255,255,0.08);"><a class="top_menu_link" href="/to_gorod.php" title="Город">Город</a></td><td style="width:50%;"><a class="top_menu_link" href="/to_world.php?" title="Окрестности">Окрестности</a></td></tr></table></div>';
    }
} elseif ($mestouser['city'] == '2') {
    echo '<div id="navi"><table><tr><td style="width:50%;border-right:1px solid rgba(255,255,255,0.08);"><a class="top_menu_link" href="/zamok.php" title="Замок">Замок</a></td><td style="width:50%;"><a class="top_menu_link" href="/to_gorod.php?" title="Город">Город</a></td></tr></table></div>';
} elseif ($mestouser['city'] == '3') {
    echo '<div id="navi"><table><tr><td style="width:50%;border-right:1px solid rgba(255,255,255,0.08);"><a class="top_menu_link" href="/towers.php" title="Башни">Башни</a></td><td style="width:50%;"><a class="top_menu_link" href="/to_gorod.php?" title="Город">Город</a></td></tr></table></div>';
}

if (!empty($udata['clan']) && $in_battle == '0') {
    echo '<div id="navi"><table><tr><td style="width:33.3%;border-right:1px solid rgba(255,255,255,0.08);"><a class="top_menu_link" href="/clanroom.php" title="Клан">Клан</a></td><td style="width:33.3%;border-right:1px solid rgba(255,255,255,0.08);"><a class="top_menu_link" href="/inventar.php" title="Шмот">Шмот</a></td><td style="width:33.3%;"><a class="top_menu_link" href="/pers.php" title="Персонаж">Перс</a></td></tr></table></div>';
} else {
    echo '<div id="navi"><table><tr><td style="width:50%;border-right:1px solid rgba(255,255,255,0.08);"><a class="top_menu_link" href="/inventar.php" title="Шмот">Шмот</a></td><td style="width:50%;"><a class="top_menu_link" href="/pers.php?" title="Персонаж">Перс</a></td></tr></table></div>';
}

echo '<div id="navi"><table><tr><td style="width:33.3%;border-right:1px solid rgba(255,255,255,0.08);"><a class="top_menu_link" href="/msg.php" title="Почта">Почта</a></td><td style="width:33.3%;border-right:1px solid rgba(255,255,255,0.08);"><a class="top_menu_link" href="/chat.php" title="Чат">Чат ' . $chat_otvet . '</a></td><td style="width:33.3%;"><a class="top_menu_link" href="/forum" title="Форум">Форум</a></td></tr></table></div>';

echo '<div id="navi"><table><tr><td style="width:50%;border-right:1px solid rgba(255,255,255,0.08);"><a class="top_menu_link" href="/gorod.php?pl=events" title="События и Мир">События и Мир</a></td><td style="width:50%;"><a class="top_menu_link" href="/index.php?mod=exit" title="Выход"><span style="color:#f87171;">Выход</span></a></td></tr></table></div>';

echo '</div>';
?>