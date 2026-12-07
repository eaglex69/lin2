<?php
define('PROTECTOR', 1);
$headmod = 'shopelexirs';
$textl = 'Новогодний магазин';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
going();
place_okr(); place_zamok(); place_tower();
include($path.'inc/core.php');
include_once($path.'inc/equipment_catalog.php');
$ready = equipment_catalog_install(true);
if (empty($_SESSION['ny_shop_token'])) $_SESSION['ny_shop_token'] = bin2hex(random_bytes(24));
$id = (int)$udata['id'];
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    $message = 'Не удалось выполнить операцию.';
    if (!$ready) $message = 'Магазин временно недоступен.';
    elseif (!hash_equals($_SESSION['ny_shop_token'], $token)) $message = 'Сессия устарела. Обновите страницу.';
    elseif (isset($_POST['exchange'])) {
        $amount = (int)$_POST['exchange'];
        if (in_array($amount, array(10,100), true)) {
            $cost = $amount * 10000;
            $ok = mysql_query("UPDATE `users` SET `money`=`money`-$cost, `ig`=`ig`+$amount WHERE `id`=$id AND `money` >= $cost LIMIT 1");
            $message = $ok && mysql_affected_rows() === 1 ? 'Получено '.$amount.' снежинок за '.number_format($cost,0,',',' ').' аден.' : 'Недостаточно адены или ошибка обмена.';
        }
    } elseif (isset($_POST['buy'])) {
        $itemId = (int)$_POST['buy'];
        $r = mysql_query("SELECT * FROM `shop_ny` WHERE `id`=$itemId LIMIT 1");
        $item = $r ? mysql_fetch_assoc($r) : false;
        if (!$item || (int)$item['cena'] <= 0) $message = 'Товар не найден или недоступен.';
        else {
            $price = (int)$item['cena'];
            $lock = 'ny_buy_'.$id;
            $r = mysql_query("SELECT GET_LOCK('$lock', 5) AS `acquired`");
            $lockrow = $r ? mysql_fetch_assoc($r) : false;
            if (!$lockrow || (int)$lockrow['acquired'] !== 1) $message = 'Покупка уже выполняется.';
            else {
                $debit = mysql_query("UPDATE `users` SET `ig`=`ig`-$price WHERE `id`=$id AND `ig` >= $price LIMIT 1");
                if (!$debit || mysql_affected_rows() !== 1) $message = 'Недостаточно снежинок или ошибка оплаты.';
                else {
                    // Source values are selected from the server-side catalogue, never from the form.
                    $sql = "INSERT INTO `item` (`usr`,`tip`,`ruka`,`name`,`cena`,`patt`,`matt`,`pdef`,`mdef`,`time`,`soul`,`spirit`,`num`,`nlvl`,`image`) SELECT u.`usr`,s.`tip`,s.`tip2`,s.`name`,s.`cena`,COALESCE(s.`patt`,0),COALESCE(s.`matt`,0),COALESCE(s.`pdef`,0),COALESCE(s.`mdef`,0),COALESCE(s.`time`,0),s.`soul`,COALESCE(s.`spirit`,0),0,s.`nlvl`,'not' FROM `users` u JOIN `shop_ny` s ON s.`id`=$itemId WHERE u.`id`=$id AND s.`cena`=$price LIMIT 1";
                    if (mysql_query($sql) && mysql_affected_rows() === 1) $message = 'Вещь куплена и помещена в инвентарь.';
                    else {
                        $refund = mysql_query("UPDATE `users` SET `ig`=`ig`+$price WHERE `id`=$id LIMIT 1");
                        $message = $refund ? 'Не удалось выдать вещь, снежинки возвращены.' : 'Ошибка возврата снежинок. Обратитесь к администрации.';
                    }
                }
                mysql_query("SELECT RELEASE_LOCK('$lock')");
            }
        }
    }
    $_SESSION['ny_shop_message'] = $message;
    header('Location: shop_ny.php'); exit;
}
include($path.'inc/head.php');
include($path.'inc/zag.php');
$token = htmlspecialchars($_SESSION['ny_shop_token'], ENT_QUOTES, 'UTF-8');
echo '<h2>Новогодний магазин</h2>';
if (!empty($_SESSION['ny_shop_message'])) { echo '<p>'.htmlspecialchars($_SESSION['ny_shop_message'], ENT_QUOTES, 'UTF-8').'</p>'; unset($_SESSION['ny_shop_message']); }
if (!$ready) echo '<p>Не удалось подготовить ассортимент. Проверьте права базы данных.</p>';
$balance = mysql_query("SELECT `ig`, `money` FROM `users` WHERE `id`=$id LIMIT 1");
$balance = $balance ? mysql_fetch_assoc($balance) : false;
echo '<p>Снежинок: '.($balance ? number_format($balance['ig'],0,',',' ') : '—').'</p>';
echo '<p>Обмен: 1 снежинка = 10 000 аден.</p><form method="post" action="shop_ny.php"><input type="hidden" name="token" value="'.$token.'"><button name="exchange" value="10">10 снежинок · 100 000 аден</button> <button name="exchange" value="100">100 снежинок · 1 000 000 аден</button></form>';
$mod = isset($_GET['mod']) && is_string($_GET['mod']) ? $_GET['mod'] : '';
if ($mod === 'info') {
    $itemId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $r = mysql_query("SELECT * FROM `shop_ny` WHERE `id`=$itemId LIMIT 1");
    $item = $r ? mysql_fetch_assoc($r) : false;
    echo '<div id="ajax-shop-item-info">';
    if (!$item) echo 'Товар не найден.';
    else echo '<img width="48" height="48" src="'.htmlspecialchars(item_icon_url($item['name'], $item['tip']), ENT_QUOTES, 'UTF-8').'" alt=""> <b>'.htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8').'</b><br>Уровень: '.(int)$item['nlvl'].'<br>Физ. атака: '.(int)$item['patt'].'<br>Маг. атака: '.(int)$item['matt'].'<br>Физ. защита: '.(int)$item['pdef'].'<br>Маг. защита: '.(int)$item['mdef'].'<br>Цена: '.(int)$item['cena'].' снежинок';
    echo '<br><a href="shop_ny.php">Назад</a></div>';
} else {
    $r = mysql_query('SELECT * FROM `shop_ny` ORDER BY `nlvl`, `cena`, `id`');
    if (!$r) echo '<p>Не удалось загрузить товары.</p>';
    elseif (!mysql_num_rows($r)) echo '<p>Товаров пока нет.</p>';
    else while ($item = mysql_fetch_assoc($r)) {
        $name = htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); $itemId=(int)$item['id'];
        echo '<div class="menu"><img src="'.htmlspecialchars(item_icon_url($item['name'], $item['tip']), ENT_QUOTES, 'UTF-8').'" width="48" height="48" alt=""> <b>'.$name.'</b> · '.(int)$item['nlvl'].' ур.<br>Физ. защита '.(int)$item['pdef'].' · Маг. защита '.(int)$item['mdef'].'<br>Цена: '.(int)$item['cena'].' снежинок · <a href="shop_ny.php?mod=info&amp;id='.$itemId.'">Подробнее</a>';
        echo '<form method="post" action="shop_ny.php"><input type="hidden" name="token" value="'.$token.'"><button name="buy" value="'.$itemId.'">Купить</button></form></div>';
    }
    echo '<div id="ajax-shop-detail" hidden></div><script src="/theme/shop-detail.js" defer></script>';
}
echo '<p><a href="gorod.php?pl=shop_zone">Торговая площадь</a> · <a href="inventar.php">Инвентарь</a></p>';
include($path.'inc/down.php');
