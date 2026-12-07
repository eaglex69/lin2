<?php
define('PROTECTOR', 1);
include __DIR__.'/../inc/enemy_card.php';
function check_card($condition, $message) { if (!$condition) { fwrite(STDERR, $message."\n"); exit(1); } }
ob_start();
enemy_card('<Wolf>', 12, 50, 100, 'pic/arena_fighter.jpg', 'ok.php?id=5&x=1', 'okrestnosti.php?mod=info&id=5', 'Босс');
$html = ob_get_clean();
check_card(strpos($html, '&lt;Wolf&gt;') !== false, 'Name must be escaped');
check_card(strpos($html, 'aria-valuenow="50"') !== false, 'HP percent must be accurate');
check_card(strpos($html, 'ok.php?id=5&amp;x=1') !== false, 'Fight link must be escaped');
check_card(strpos($html, 'mod=info&amp;id=5') !== false, 'Info link must remain');
ob_start();
enemy_card('Mob', 1, -10, 0, 'missing.jpg', '', 'okrestnosti.php?mod=info&id=1', 'Убит');
$html = ob_get_clean();
check_card(strpos($html, 'enemy-card__fight') === false, 'Unavailable enemy must not be attackable');
check_card(strpos($html, 'aria-valuenow="0"') !== false, 'Zero max HP must be safe');
check_card(strpos($html, 'pic/arena_fighter.jpg') !== false, 'Missing portrait must have a fallback');
ob_start();
enemy_card('Mob', 1, 0, 100, 'pic/arena_fighter.jpg', '', 'okrestnosti.php?mod=info&id=1', 'Убит', 125);
$html = ob_get_clean();
check_card(strpos($html, 'data-seconds="125"') !== false, 'Respawn countdown must retain remaining seconds');
check_card(strpos($html, '2 мин. 5 сек.') !== false, 'Respawn time must be visible without JavaScript');
check_card(strpos($html, 'enemy-card__fight') === false, 'Respawning enemy must not be attackable');
echo "Enemy card tests passed\n";
