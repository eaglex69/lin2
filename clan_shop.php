<?php
define('PROTECTOR', 1);
$headmod='clan_shop'; $textl='Клановый магазин';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
going(); place_okr(); place_zamok(); place_tower();
include($path.'inc/core.php');
include_once($path.'inc/clan_progress.php');
include_once($path.'inc/clan_shop.php');
if ($user_id != 1 || empty($udata['id']) || empty($udata['clan'])) { header('Location: home.php'); exit; }
$leader=mysql_real_escape_string($log);
$r=mysql_query("SELECT * FROM `clan` WHERE `lider`='$leader' LIMIT 1");
$clan=$r ? mysql_fetch_assoc($r) : false;
if (!$clan || $udata['clan'] !== $log) { header('Location: home.php'); exit; }
if (!clan_level_sync($clan)) { http_response_code(503); exit('Не удалось обновить уровень клана.'); }
if ((int)$clan['lvl']<10) { header('Location: home.php'); exit; }
$ready=clan_shop_install_catalog() && clan_shop_schema();
if (empty($_SESSION['clan_shop_token'])) $_SESSION['clan_shop_token']=bin2hex(random_bytes(24));
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD']==='POST') {
    $token=isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    $itemId=isset($_POST['item_id']) && is_scalar($_POST['item_id']) && ctype_digit((string)$_POST['item_id']) ? (int)$_POST['item_id'] : 0;
    $recipient=isset($_POST['recipient']) && is_string($_POST['recipient']) ? $_POST['recipient'] : '';
    if (!$ready) $message='Магазин временно недоступен. Проверьте права базы данных.';
    elseif (!hash_equals($_SESSION['clan_shop_token'],$token)) $message='Сессия устарела. Обновите страницу.';
    else {
        $_SESSION['clan_shop_token']=bin2hex(random_bytes(24));
        $message=clan_shop_purchase((int)$clan['id'],$log,$itemId,$recipient);
    }
    $_SESSION['clan_shop_message']=$message;
    header('Location: clan_shop.php?mod=info&id='.$itemId); exit;
}
$recovered=$ready ? clan_shop_recover((int)$clan['id']) : false;
$r=mysql_query("SELECT `aden`, `shop_pending_order` FROM `clan` WHERE `id`=".(int)$clan['id']." LIMIT 1");
$current=$r ? mysql_fetch_assoc($r) : false;
include($path.'inc/head.php'); include($path.'inc/zag.php');
function clan_shop_icon($item) {
    $icon=item_icon_url($item['name'],$item['tip']);
    $weapons=array('ydar','luk','kin','kniga','koppik');
    if ($icon === '/theme/g/items/weapon.png' && $item['tip']==='weapon' && in_array($item['tip2'],$weapons,true)) return '/theme/g/items/'.$item['tip2'].'.png';
    return $icon;
}

echo '<section class="menu"><h1>Клановый магазин</h1><p>Клан 10-го уровня · Покупает лидер · Оплата аденой из казны клана</p>';
if (!empty($_SESSION['clan_shop_message'])) { echo '<p>'.htmlspecialchars($_SESSION['clan_shop_message'],ENT_QUOTES,'UTF-8').'</p>'; unset($_SESSION['clan_shop_message']); }
if (!$ready) echo '<p>Не удалось подготовить магазин. Администратору: проверьте права базы и CLAN_SHOP_SETUP.md.</p>';
elseif (!$recovered || !$current) echo '<p>Выдача предыдущей покупки ожидает восстановления. Обновите страницу или обратитесь к администрации.</p>';
if ($current) echo '<p>Казна клана: <b>'.number_format((int)$current['aden'],0,',',' ').' аден</b></p>';
$categories=array('all'=>'Все вещи','weapon'=>'Оружие','golova'=>'Шлемы','body'=>'Доспехи','pants'=>'Штаны','plash'=>'Плащи','ruki'=>'Перчатки','nogi'=>'Сапоги','shit'=>'Щиты','amulet'=>'Амулеты','kolco'=>'Левые кольца','rkolco'=>'Правые кольца','poyas'=>'Левые серьги','rpoyas'=>'Правые серьги');
$weapons=array('all'=>'Все виды','ydar'=>'Ударное','luk'=>'Луки','kin'=>'Кинжалы','sdv'=>'Парное','kas'=>'Кастеты','kniga'=>'Посохи','koppik'=>'Копья','me4'=>'Мечи','rap'=>'Рапиры');
$grades=array('all'=>'Все грейды','0'=>'NG · 0','20'=>'D · 20','40'=>'C · 40','52'=>'B · 52','62'=>'A · 62','76'=>'S · 76','91'=>'R · 91');
$mod=isset($_GET['mod']) && is_string($_GET['mod']) ? $_GET['mod'] : '';
if ($ready && $mod==='info') {
    $id=isset($_GET['id']) && is_scalar($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
    $r=mysql_query("SELECT * FROM `shop_clan` WHERE `id`=$id AND `city` != '' LIMIT 1"); $item=$r ? mysql_fetch_assoc($r) : false;
    if (!$item) echo '<p>Предмет не найден.</p>';
    else {
        $name=htmlspecialchars($item['name'],ENT_QUOTES,'UTF-8');
        echo '<h2><img src="'.htmlspecialchars(clan_shop_icon($item),ENT_QUOTES,'UTF-8').'" width="48" height="48" alt=""> '.$name.'</h2>';
        echo '<p>Уровень персонажа: '.(int)$item['nlvl'].'<br>Физ. атака: '.(int)$item['patt'].' · Маг. атака: '.(int)$item['matt'].'<br>Физ. защита: '.(int)$item['pdef'].' · Маг. защита: '.(int)$item['mdef'].'<br>Цена: '.(int)$item['cena'].' аден</p>';
        $members=mysql_query("SELECT `usr` FROM `users` WHERE `clan`='$leader' AND CHAR_LENGTH(`usr`)<=10 ORDER BY `usr`");
        if (!$members) echo '<p>Не удалось загрузить участников клана.</p>';
        elseif ($recovered && $current && !(int)$current['shop_pending_order']) {
            echo '<form action="clan_shop.php" method="post"><input type="hidden" name="token" value="'.htmlspecialchars($_SESSION['clan_shop_token'],ENT_QUOTES,'UTF-8').'"><input type="hidden" name="item_id" value="'.$id.'"><label>Кому выдать (имена до 10 символов): <select name="recipient" required>';
            while ($member=mysql_fetch_assoc($members)) { $name=htmlspecialchars($member['usr'],ENT_QUOTES,'UTF-8'); echo '<option value="'.$name.'">'.$name.'</option>'; }
            echo '</select></label> <button type="submit">Купить за адену из казны</button></form>';
        }
    }
    echo '<p><a href="clan_shop.php">К ассортименту</a></p>';
} elseif ($ready) {
    $category=isset($_GET['category']) && is_string($_GET['category']) && isset($categories[$_GET['category']]) ? $_GET['category'] : 'all';
    $grade=isset($_GET['grade']) && is_string($_GET['grade']) && isset($grades[$_GET['grade']]) ? $_GET['grade'] : 'all';
    $weapon=isset($_GET['weapon']) && is_string($_GET['weapon']) && isset($weapons[$_GET['weapon']]) ? $_GET['weapon'] : 'all';
    echo '<form action="clan_shop.php" method="get"><label>Тип <select name="category">';
    foreach ($categories as $value=>$label) echo '<option value="'.$value.'"'.($value===$category ? ' selected' : '').'>'.$label.'</option>';
    echo '</select></label> <label>Грейд <select name="grade">';
    foreach ($grades as $value=>$label) echo '<option value="'.$value.'"'.((string)$value===$grade ? ' selected' : '').'>'.$label.'</option>';
    echo '</select></label> <label>Оружие <select name="weapon">';
    foreach ($weapons as $value=>$label) echo '<option value="'.$value.'"'.($value===$weapon ? ' selected' : '').'>'.$label.'</option>';
    echo '</select></label> <button type="submit">Показать</button></form>';
    $where="`city` != ''";
    if ($category!=='all') $where.=" AND `tip`='".mysql_real_escape_string($category)."'";
    if ($grade!=='all') $where.=" AND `nlvl`=".(int)$grade;
    if ($weapon!=='all') $where.=" AND `tip`='weapon' AND `tip2`='".mysql_real_escape_string($weapon)."'";
    $page=isset($_GET['page']) && is_scalar($_GET['page']) ? max(1,min(100000,(int)$_GET['page'])) : 1; $offset=($page-1)*24;
    $r=mysql_query("SELECT * FROM `shop_clan` WHERE $where ORDER BY `nlvl`,`tip`,`name`,`id` LIMIT $offset,25");
    if (!$r) echo '<p>Не удалось загрузить товары.</p>';
    else {
        $count=0;
        while ($item=mysql_fetch_assoc($r)) {
            if ($count++>=24) break;
            echo '<div class="inoy"><a href="clan_shop.php?mod=info&amp;id='.(int)$item['id'].'"><img src="'.htmlspecialchars(clan_shop_icon($item),ENT_QUOTES,'UTF-8').'" width="40" height="40" alt=""> '.htmlspecialchars($item['name'],ENT_QUOTES,'UTF-8').'</a> · '.(int)$item['nlvl'].' ур. · '.(int)$item['cena'].' аден</div>';
        }
        if (!$count) echo '<p>По выбранным условиям вещей нет.</p>';
        $url='clan_shop.php?category='.rawurlencode($category).'&amp;grade='.rawurlencode($grade).'&amp;weapon='.rawurlencode($weapon).'&amp;page=';
        echo '<p>'; if ($page>1) echo '<a href="'.$url.($page-1).'">← Назад</a> '; if ($count>24) echo '<a href="'.$url.($page+1).'">Далее →</a>'; echo '</p>';
    }
}
echo '<p><a href="home.php">К управлению кланом</a> · <a href="clanroom.php">Комната клана</a></p></section>';
include($path.'inc/down.php');
