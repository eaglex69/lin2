<?php
defined('PROTECTOR') or die('Error: restricted access');

/* The roll is out of 100; both the preview and the roll use this table. */
function scroll_success_chance($type, $name) {
    $parts = explode('*', $name);
    $level = isset($parts[1]) ? max(0, (int)$parts[1]) : 0;
    if ($level === 0) return 100;
    if ($level >= 10) return 50;
    if ($type === 'weapon' && $level <= 5) return 100 - $level;
    return 100 - $level * 5;
}
function scroll_confirmation_signature($scroll_id, $item, $type, $stat, $token) {
    return hash_hmac('sha256', json_encode(array((int)$scroll_id, (int)$item['id'], (string)$item['name'], $type, $stat)), $token);
}
function scroll_confirmed($scroll_id, $item, $type, $stat) {
    if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') return false;
    $token = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    $signature = isset($_POST['item_signature']) && is_string($_POST['item_signature']) ? $_POST['item_signature'] : '';
    if (empty($_SESSION['scroll_token']) || !hash_equals($_SESSION['scroll_token'], $token) || !hash_equals(scroll_confirmation_signature($scroll_id, $item, $type, $stat, $_SESSION['scroll_token']), $signature)) return false;
    $_SESSION['scroll_token'] = bin2hex(random_bytes(24));
    return true;
}
function scroll_show_confirmation($scroll_id, $item, $type, $stat, $chance) {
    if (empty($_SESSION['scroll_token'])) $_SESSION['scroll_token'] = bin2hex(random_bytes(24));
    $token = $_SESSION['scroll_token'];
    $url = 'scroll.php?id='.(int)$scroll_id;
    if ($type === 'armor') $url .= '&tip='.rawurlencode($item['tip']).'&what='.rawurlencode($stat);
    $parts = explode('*', $item['name']);
    $level = isset($parts[1]) ? max(0, (int)$parts[1]) : 0;
    echo '<section class="scroll-confirm"><h2>Заточка свитком</h2>';
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') echo '<p class="scroll-confirm__warning">Подтверждение устарело или экипировка изменилась. Проверьте вещь и шанс заново.</p>';
    echo '<p>Вещь: <b>'.htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8').'</b><br>Текущая заточка: +'.$level.' → +'.($level+1).'</p>';
    if ($type === 'armor') echo '<p>Улучшаемый параметр: '.htmlspecialchars(strtoupper($stat), ENT_QUOTES, 'UTF-8').'</p>';
    echo '<p>Шанс успеха: <b>'.$chance.'%</b><br><strong class="scroll-confirm__risk">Шанс поломки вещи: '.(100-$chance).'%</strong></p>';
    echo '<p>При поломке вещь исчезнет. При любой попытке расходуется один свиток.</p>';
    echo '<form method="post" action="'.htmlspecialchars($url, ENT_QUOTES, 'UTF-8').'"><input type="hidden" name="token" value="'.htmlspecialchars($token, ENT_QUOTES, 'UTF-8').'"><input type="hidden" name="item_signature" value="'.scroll_confirmation_signature($scroll_id, $item, $type, $stat, $token).'"><button type="submit">Подтвердить заточку</button></form></section>';
}
