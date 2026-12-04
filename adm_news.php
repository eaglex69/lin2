<?php
define('PROTECTOR', 1);
$headmod = 'adm_news'; $textl = 'Управление новостями';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');
include_once($path.'inc/admin_news.php');
if ($user_id != 1 || empty($udata['id']) || (int)$udata['dostup'] < 4) { http_response_code(403); exit('Доступ закрыт.'); }
if (empty($_SESSION['admin_news_token'])) $_SESSION['admin_news_token'] = bin2hex(random_bytes(24));
$type = isset($_GET['type']) && $_GET['type'] === 'technical' ? 'technical' : 'game';
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    $posted_type = isset($_POST['type']) && is_string($_POST['type']) ? $_POST['type'] : '';
    if (!hash_equals($_SESSION['admin_news_token'], $submitted)) $_SESSION['admin_news_message'] = 'Сессия устарела. Обновите страницу.';
    else $_SESSION['admin_news_message'] = admin_news_delete($posted_type, isset($_POST['id']) ? $_POST['id'] : '');
    $type = $posted_type === 'technical' ? 'technical' : 'game';
    header('Location: adm_news.php?type='.$type); exit;
}
include($path.'inc/head.php'); include($path.'inc/zag.php');
echo '<section class="menu"><h1>Управление новостями</h1><p><a href="adm_news.php?type=game">Игровые</a> · <a href="adm_news.php?type=technical">Технические</a></p>';
if (!empty($_SESSION['admin_news_message'])) { echo '<p>'.htmlspecialchars($_SESSION['admin_news_message'], ENT_QUOTES, 'UTF-8').'</p>'; unset($_SESSION['admin_news_message']); }
$tables = admin_news_tables($type);
$page = isset($_GET['page']) ? max(1, min(100000, (int)$_GET['page'])) : 1; $offset = ($page - 1) * 20;
$r = mysql_query("SELECT `id`,`title`,`nick`,`time` FROM `{$tables[0]}` ORDER BY `id` DESC LIMIT $offset,21");
if (!$r) echo '<p>Не удалось загрузить список новостей.</p>';
else {
    $items = array(); while ($row = mysql_fetch_assoc($r)) $items[] = $row;
    if (!$items) echo '<p>Новостей нет.</p>';
    foreach (array_slice($items,0,20) as $row) {
        echo '<article class="admin-news-item"><h2>'.htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8').'</h2><p>'.htmlspecialchars($row['nick'], ENT_QUOTES, 'UTF-8').' · '.htmlspecialchars($row['time'], ENT_QUOTES, 'UTF-8').'</p>';
        echo '<form method="post" action="adm_news.php?type='.$type.'" onsubmit="return confirm(\'Удалить новость и её комментарии?\')"><input type="hidden" name="token" value="'.htmlspecialchars($_SESSION['admin_news_token'], ENT_QUOTES, 'UTF-8').'"><input type="hidden" name="type" value="'.$type.'"><input type="hidden" name="id" value="'.(int)$row['id'].'"><button type="submit">Удалить</button></form></article>';
    }
    echo '<p>'; if ($page > 1) echo '<a href="adm_news.php?type='.$type.'&amp;page='.($page-1).'">← Новее</a> '; if (count($items)>20) echo '<a href="adm_news.php?type='.$type.'&amp;page='.($page+1).'">Ранее →</a>'; echo '</p>';
}
echo '<p><a href="adm_panel.php?">В админку</a></p></section>';
include($path.'inc/down.php');
