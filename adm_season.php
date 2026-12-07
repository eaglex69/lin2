<?php
define('PROTECTOR', 1);
$headmod = 'adm_season'; $textl = 'Награды сезонного пропуска';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');
include_once($path.'inc/season_pass.php');
if ($user_id != 1 || empty($udata['id']) || (int)$udata['dostup'] < 4) { http_response_code(403); exit('Доступ закрыт.'); }
if (empty($_SESSION['admin_season_token'])) $_SESSION['admin_season_token'] = bin2hex(random_bytes(24));
$ready = season_init();
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    if (!hash_equals($_SESSION['admin_season_token'], $token)) $message = 'Сессия устарела. Обновите страницу.';
    elseif (!$ready) $message = 'Не удалось подготовить таблицы сезона.';
    else $message = season_reward_save(isset($_POST['level']) ? $_POST['level'] : '', $_POST);
    $_SESSION['admin_season_message'] = $message;
    header('Location: adm_season.php'); exit;
}
$settings = $ready ? season_reward_settings() : false;
$items = array();
if ($settings !== false) {
    $r=mysql_query("SELECT `id`,`name`,`tip`,`nlvl` FROM `shop` ORDER BY `name`, `id`");
    if (!$r) $settings = false;
    else while ($row=mysql_fetch_assoc($r)) $items[]=$row;
}
include($path.'inc/head.php'); include($path.'inc/zag.php');
echo '<section class="menu"><h1>Награды сезонного пропуска</h1>';
echo '<p>Изменения действуют для ещё не полученных уровней. Уже выданное повторно не начисляется. Для каждого уровня можно выбрать дополнительную вещь из обычного магазина. Части зимнего комплекта остаются на 6, 12, 18, 24 и 30 уровнях.</p>';
if (!empty($_SESSION['admin_season_message'])) { echo '<p>'.htmlspecialchars($_SESSION['admin_season_message'], ENT_QUOTES, 'UTF-8').'</p>'; unset($_SESSION['admin_season_message']); }
if ($settings === false) echo '<p>Не удалось загрузить настройки. Проверьте права базы и SEASON_SETUP.md.</p>';
else {
    $token=htmlspecialchars($_SESSION['admin_season_token'], ENT_QUOTES, 'UTF-8');
    foreach (range(1,30) as $level) {
        $reward=season_effective_reward($level,$settings);
        echo '<form class="admin-season-reward" method="post" action="adm_season.php"><h2>Уровень '.$level.'</h2><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="level" value="'.$level.'">';
        echo '<label>Адена <input type="number" name="money" min="0" max="1000000000" required value="'.$reward['money'].'"></label> ';
        echo '<label>Coin of Luck <input type="number" name="coin" min="0" max="1000000" required value="'.$reward['coin'].'"></label> ';
        echo '<label>Опыт <input type="number" name="exp" min="0" max="1000000000" required value="'.$reward['exp'].'"></label><br>';
        echo '<label>Дополнительная вещь <select name="item_id"><option value="0">Без дополнительной вещи</option>';
        $found = !$reward['item_id'];
        foreach ($items as $item) {
            $id=(int)$item['id']; if ($id === $reward['item_id']) $found=true;
            echo '<option value="'.$id.'"'.($id === $reward['item_id'] ? ' selected' : '').'>'.htmlspecialchars($item['name'],ENT_QUOTES,'UTF-8').' · '.htmlspecialchars($item['tip'],ENT_QUOTES,'UTF-8').' · '.(int)$item['nlvl'].' ур. · #'.$id.'</option>';
        }
        if (!$found) echo '<option value="'.$reward['item_id'].'" selected>Предмет #'.$reward['item_id'].' удалён — выберите другой</option>';
        echo '</select></label> <button type="submit">Сохранить уровень</button></form><hr>';
    }
}
echo '<p><a href="adm_panel.php">В админку</a> · <a href="season.php">Открыть пропуск</a></p></section>';
include($path.'inc/down.php');
