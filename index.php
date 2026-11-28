<?php
define('PROTECTOR', 1);

$headmod = 'index';
$textl = 'Miniage';

include('inc/path.php');
include($path . 'inc/db.php');
include($path . 'inc/auth.php');
include($path . 'inc/func.php');
include($path . 'inc/core.php');

$mod = isset($_GET['mod']) ? $_GET['mod'] : '';

if ($user_id == 0) {
    include($path . 'inc/head.php');

    $timeout = time() - 150;
    $online = mysql_num_rows(mysql_query("SELECT * FROM online WHERE laikas > '$timeout'"));
    $newusr = mysql_num_rows(mysql_query("SELECT * FROM `new_usr` WHERE `id`>'0'"));
    $reg = mysql_num_rows(mysql_query("SELECT * FROM users"));
    $asd = mysql_query("SELECT * FROM news ORDER BY id DESC LIMIT 1");
    $msg = mysql_fetch_assoc($asd);

    switch ($mod) {
        default:
            $in_chat = mysql_query("SELECT igra FROM option_game WHERE id = 1");
            $iiii = mysql_fetch_array($in_chat);
            $server_on = ($iiii['igra'] != 'off');

            echo '<div class="auth-hero">';
            echo '  <img src="/theme/hero_banner.jpg" alt="Miniage" />';
            echo '  <div class="auth-hero-overlay">';
            echo '    <h1>MINIAGE</h1>';
            echo '    <p>Мир Lineage: осады замков, клановые войны, PvP и приключения</p>';
            echo '    <div class="auth-stats-row">';
            echo '      <span class="auth-stat-chip"><span class="online-dot"></span> Онлайн: <b>' . intval($online) . '</b></span>';
            echo '      <span class="auth-stat-chip">Героев: <b>' . intval($reg) . '</b></span>';
            echo '      <span class="auth-stat-chip">Сервер: <b style="color:' . ($server_on ? '#34d399' : '#f87171') . ';">' . ($server_on ? 'Online' : 'Offline') . '</b></span>';
            echo '    </div>';
            echo '  </div>';
            echo '</div>';

            if (isset($_GET['error'])) {
                echo '<div class="error">Пароль или логин введены неправильно.</div>';
            }
            if (isset($error)) {
                echo '<div class="error">Пароль или логин неверен.</div>';
            }
            if (isset($exit)) {
                echo '<div class="ok">Вы успешно покинули игру! Друзья ждут вас — возвращайтесь поскорее.</div>';
            }

            if (!empty($msg['text'])) {
                $newstext = trim(strip_tags($msg['text']));
                if (mb_strlen($newstext, 'UTF-8') > 260) {
                    $newstext = mb_substr($newstext, 0, 260, 'UTF-8') . '...';
                    echo '<div class="news-strip"><span class="news-strip-tag">Новости</span><span class="news-strip-text">' . htmlspecialchars($newstext) . ' <a href="news_index.php?"><b>Читать далее →</b></a></span></div>';
                } else {
                    echo '<div class="news-strip"><span class="news-strip-tag">Новости</span><span class="news-strip-text">' . htmlspecialchars($newstext) . '</span></div>';
                }
            }

            if (!$server_on) {
                echo '<div class="error">Сервер временно на техническом обслуживании.</div>';
                include($path . 'inc/endmain.php');
                exit;
            }

            echo '<div class="auth-card">';
            echo '  <div class="auth-card-title"><span>Вход в мир</span><a href="account.php?" style="font-size:13px;">Регистрация →</a></div>';
            echo '  <form method="post" action="enter.php">';
            echo '    <div class="form-field">';
            echo '      <div class="form-label-row"><label for="login-nick">Логин или ник аккаунта</label></div>';
            echo '      <input id="login-nick" name="log" type="text" maxlength="20" placeholder="Введите ник" required />';
            echo '    </div>';
            echo '    <div class="form-field">';
            echo '      <div class="form-label-row"><label for="login-pass">Пароль</label><a href="password.php" style="font-size:12px;">Забыли пароль?</a></div>';
            echo '      <input id="login-pass" name="pas" type="password" maxlength="20" placeholder="Введите пароль" required />';
            echo '    </div>';
            echo '    <label class="form-check"><input name="mem" type="checkbox" value="1" /> Запомнить меня</label>';
            echo '    <button class="button" type="submit" style="width:100%;">Войти в игру</button>';
            echo '  </form>';
            echo '</div>';

            echo '<div class="loc-grid">';
            echo '  <a class="loc-card featured" href="account.php?"><span class="loc-icon green">✨</span><span class="loc-body"><span class="loc-title">Регистрация</span><span class="loc-sub">Создать аккаунт</span></span></a>';
            echo '  <a class="loc-card" href="index.php?mod=about"><span class="loc-icon blue">📖</span><span class="loc-body"><span class="loc-title">Об игре</span><span class="loc-sub">История и классы</span></span></a>';
            echo '  <a class="loc-card" href="index.php?mod=stats"><span class="loc-icon purple">📊</span><span class="loc-body"><span class="loc-title">Статистика</span><span class="loc-sub">Мир и онлайн</span></span></a>';
            echo '  <a class="loc-card" href="http://vk.com/miniage" target="_blank" rel="noopener"><span class="loc-icon">💬</span><span class="loc-body"><span class="loc-title">ВКонтакте</span><span class="loc-sub">Группа проекта</span></span></a>';
            echo '</div>';

            include($path . 'inc/endmain.php');
            break;

        case 'stats':
            $clan = mysql_num_rows(mysql_query("SELECT * FROM `clan` WHERE `id` > '0'"));
            $pers = mysql_num_rows(mysql_query("SELECT * FROM `users` WHERE `id` > '0'"));
            $mob = mysql_num_rows(mysql_query("SELECT * FROM `mobs` WHERE `id` > '0'"));
            $shop = mysql_num_rows(mysql_query("SELECT * FROM `shop` WHERE `id` > '0'"));
            $mdrop = mysql_num_rows(mysql_query("SELECT * FROM `mdrop` WHERE `id` > '0'"));
            $citys = mysql_num_rows(mysql_query("SELECT * FROM `gorod` WHERE `id` > '0'"));
            $okra = mysql_num_rows(mysql_query("SELECT * FROM `okra` WHERE `id` > '0'"));
            $lvlall = mysql_num_rows(mysql_query("SELECT * FROM lvl"));

            echo '<div class="title">Статистика игры</div>';
            echo '<div class="menu">';
            echo '<div class="loc-grid">';
            echo '  <div class="loc-card"><span class="loc-icon">📈</span><span class="loc-body"><span class="loc-title">' . $lvlall . '</span><span class="loc-sub">Уровней</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon">🛡</span><span class="loc-body"><span class="loc-title">' . $clan . '</span><span class="loc-sub">Кланов</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon blue">👤</span><span class="loc-body"><span class="loc-title">' . $pers . '</span><span class="loc-sub">Персонажей</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon red">👹</span><span class="loc-body"><span class="loc-title">' . $mob . '</span><span class="loc-sub">Монстров</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon">⚔</span><span class="loc-body"><span class="loc-title">' . $shop . '</span><span class="loc-sub">Вещей</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon green">💎</span><span class="loc-body"><span class="loc-title">' . $mdrop . '</span><span class="loc-sub">Ресурсов</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon purple">🏰</span><span class="loc-body"><span class="loc-title">' . $citys . '</span><span class="loc-sub">Городов</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon">🌲</span><span class="loc-body"><span class="loc-title">' . $okra . '</span><span class="loc-sub">Окрестностей</span></span></div>';
            echo '</div>';
            echo '<hr/>Адрес игры:<br/><input value="http://' . htmlspecialchars($_SERVER['HTTP_HOST']) . '" name="ssilka" readonly />';
            echo 'Статус сервера: <b style="color:#34d399;">Online</b>';
            echo '</div>';
            echo '<div class="silka"><a href="index.php">← Назад</a></div>';
            include($path . 'inc/endmain.php');
            break;

        case 'site':
            echo '<div class="title">Партнёрская программа</div>';
            echo '<div class="menu">';
            echo '<p>У вас есть возможность установить на своём сайте нашу игру!</p><hr/>';
            echo '<p style="color:#34d399;"><b>Способы поощрения:</b></p>';
            echo '1) 15% от затрат на заказы с Вашего реферала<br/>';
            echo '2) 0,05 руб. за каждого реферала сразу<br/>';
            echo '3) 5 руб. когда реферал достигнет 100 уровня<hr/>';
            echo 'Минимальная сумма к выводу — 10 руб. Писать в «Поддержку».<hr/>';
            echo 'Ссылка вида: <b>http://' . htmlspecialchars($_SERVER['HTTP_HOST']) . '?site=ВАШ_САЙТ&amp;ref=ВАШ_НИК</b><br/>';
            echo '<input value="http://' . htmlspecialchars($_SERVER['HTTP_HOST']) . '?site=ВАШ_САЙТ&ref=ВАШ_НИК" name="ssilka" />';
            echo '</div>';
            echo '<div class="inoy"><a href="index.php">← Назад</a></div>';
            include($path . 'inc/endmain.php');
            break;

        case 'about':
            echo '<div class="title">Об игре Miniage</div>';
            echo '<div class="menu">';
            echo '<p>Miniage — мир с продуманной игровой историей, в котором каждый найдёт своё место: борьба за дворянство, масштабные осады замков, клановые союзы и соперничество, знакомые классы персонажей из Lineage, уникальное снаряжение, умения, звания и рейтинги.</p>';
            echo '</div>';
            echo '<div class="inoy"><a href="index.php">← Назад</a></div>';
            include($path . 'inc/endmain.php');
            break;

        case 'online':
            echo '<div class="title">Игроки онлайн</div>';
            echo '<div class="menu"><div class="online">';
            $page = (!empty($_GET['page']) && $_GET['page'] > 0) ? intval($_GET['page']) : 1;
            $from = ($page - 1) * 10;
            $avto = mysql_num_rows(mysql_query("SELECT `usr` FROM `online` WHERE `laikas` > '$timeou'"));
            $pages = max(1, ceil($avto / 10));

            $asd = mysql_query("SELECT laikas, usr FROM online WHERE laikas > '$timeou' ORDER BY `lvl` DESC LIMIT $from,10");
            $i = $from + 1;
            while ($visi = mysql_fetch_array($asd)) {
                echo '<div class="msg">' . $i . ') ';
                echo idlog_2($idlog = $visi['usr']);
                echo '</div>';
                $i++;
            }
            echo '</div><p>Страниц: ';
            navig2($page, 'index.php?mod=online&', $pages);
            echo '</p></div>';
            echo '<div class="inoy"><a href="index.php">← Назад</a></div>';
            include($path . 'inc/endmain.php');
            break;
    }

    include($path . 'inc/end.php');
} else {
    // Авторизованный пользователь: главная страница — Город!
    if ($mod == 'exit') {
        $header = TRUE;
        setcookie('log', '');
        setcookie('pas', '');
        setcookie('nick', '');
        setcookie('password', '');
        session_destroy();
        header('Location: index.php?');
        exit;
    }

    if (empty($active)) {
        header('Location: office.php');
        exit;
    }

    if ($mod == '' || $mod == 'default') {
        header('Location: gorod.php');
        exit;
    }

    include($path . 'inc/head.php');
    include($path . 'inc/zag.php');

    switch ($mod) {
        case 'st':
            $clan = mysql_num_rows(mysql_query("SELECT * FROM `clan` WHERE `id` > '0'"));
            $pers = mysql_num_rows(mysql_query("SELECT * FROM `users` WHERE `id` > '0'"));
            $mob = mysql_num_rows(mysql_query("SELECT * FROM `mobs` WHERE `id` > '0'"));
            $shop = mysql_num_rows(mysql_query("SELECT * FROM `shop` WHERE `id` > '0'"));
            $mdrop = mysql_num_rows(mysql_query("SELECT * FROM `mdrop` WHERE `id` > '0'"));
            $citys = mysql_num_rows(mysql_query("SELECT * FROM `gorod` WHERE `id` > '0'"));
            $okra = mysql_num_rows(mysql_query("SELECT * FROM `okra` WHERE `id` > '0'"));
            $lvlall = mysql_num_rows(mysql_query("SELECT * FROM lvl"));

            echo '<div class="title">Статистика сервера</div>';
            echo '<div class="loc-grid">';
            echo '  <div class="loc-card"><span class="loc-icon">📈</span><span class="loc-body"><span class="loc-title">' . $lvlall . '</span><span class="loc-sub">Уровней</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon">🛡</span><span class="loc-body"><span class="loc-title">' . $clan . '</span><span class="loc-sub">Кланов</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon blue">👤</span><span class="loc-body"><span class="loc-title">' . $pers . '</span><span class="loc-sub">Персонажей</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon red">👹</span><span class="loc-body"><span class="loc-title">' . $mob . '</span><span class="loc-sub">Монстров</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon">⚔</span><span class="loc-body"><span class="loc-title">' . $shop . '</span><span class="loc-sub">Вещей</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon green">💎</span><span class="loc-body"><span class="loc-title">' . $mdrop . '</span><span class="loc-sub">Ресурсов</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon purple">🏰</span><span class="loc-body"><span class="loc-title">' . $citys . '</span><span class="loc-sub">Городов</span></span></div>';
            echo '  <div class="loc-card"><span class="loc-icon">🌲</span><span class="loc-body"><span class="loc-title">' . $okra . '</span><span class="loc-sub">Окрестностей</span></span></div>';
            echo '</div>';
            echo '<hr/>Адрес игры:<br/><input value="http://' . htmlspecialchars($_SERVER['HTTP_HOST']) . '" name="ssilka" readonly />';
            echo 'Статус сервера: <b style="color:#34d399;">Online</b>';
            echo '<div class="silka"><a href="gorod.php?">← В город</a></div>';
            include($path . 'inc/downmain.php');
            break;

        case 'ref':
            echo '<div class="title">Реферальная программа</div>';
            echo '<p>Приглашай игроков, помогай в развитии и получай вознаграждение!</p>';
            echo '<div class="msg">';
            echo '1) 15% от затрат на заказы с вашего реферала<br/>';
            echo '2) 50 CoL когда реферал достигнет 150 уровня';
            echo '</div>';
            $s7 = "http://" . $_SERVER['HTTP_HOST'] . "/reg.php?ref=" . $udata['usr'];
            echo '<b>Ваша ссылка для приглашений:</b><br/><input class="input" value="' . htmlspecialchars($s7) . '" name="name" readonly />';

            $req = mysql_query("SELECT * FROM `users` WHERE `ref` = '$log'");
            if (mysql_num_rows($req)) {
                echo '<hr/><b>Приглашённые игроки:</b><br/>';
                $i = 1;
                while ($res = mysql_fetch_array($req)) {
                    $ref500 = mysql_num_rows(mysql_query("SELECT * FROM `ref` WHERE `ref` = '$log' and `usr` = '$res[usr]' and `tip` = '500' LIMIT 1"));
                    $r500 = ($ref500 == 1) ? '+50 CoL' : '';
                    $ref5 = mysql_num_rows(mysql_query("SELECT * FROM `ref` WHERE `ref` = '$log' and `usr` = '$res[usr]' and `tip` = '5' LIMIT 1"));
                    $r5 = ($ref5 == 1) ? '+0.05 WMR / ' : '';
                    echo '<div class="msg">' . $i . ') <a href="search.php?nick=' . urlencode($res['usr']) . '&amp;go=go"><b>' . htmlspecialchars($res['usr']) . '</b></a> <span style="color:#f87171;">' . $r5 . $r500 . '</span></div>';
                    $i++;
                }
            }
            echo '<div class="inoy"><a href="gorod.php?">← В город</a></div>';
            break;

        case 'rules':
            echo '<div class="title">Правила для игроков</div>';
            echo '<div class="msg">';
            echo '1) Применение ненормативной лексики, оскорблений в чате, на форуме, в названии клана и нике.<br/><hr/>';
            echo '2) Проявления религиозной, расовой, половой нетерпимости или дискриминации.<br/><hr/>';
            echo '3) Разжигание конфликтов между участниками игры.<br/><hr/>';
            echo '4) Преднамеренный флуд.<br/><hr/>';
            echo '5) Верхний регистр при общении.<br/><hr/>';
            echo '6) Распространение ссылок и реклама посторонних ресурсов.<br/><hr/>';
            echo '7) Нечестная прокачка, использование ботов/багов (о найденных багах сообщайте Администрации).<br/><hr/>';
            echo '8) Продажа персонажа или игровых ценностей за реальные деньги в обход Администрации.<br/><hr/>';
            echo '9) Плагиат ников Администрации, приставки Admin/GM.<br/><hr/>';
            echo '10) Обман или угрозы Администрации/модераторам.<br/><hr/>';
            echo '11) Обсуждение действий Администрации в открытом чате.<br/><hr/>';
            echo '12–17) Провокации после наказания, попрошайничество, мульты для компенсаций, флуд.<br/><hr/>';
            echo '<b>Незнание правил не освобождает от ответственности!</b>';
            echo '</div>';
            echo '<div class="silka"><a href="gorod.php?">← В город</a></div>';
            break;

        case 'adm':
            echo '<div class="title">Администрация игры</div>';

            $groups = array(
                array('dostup' => '5', 'title' => 'Создатель', 'color' => '#34d399'),
                array('dostup' => '4', 'title' => 'Администраторы', 'color' => '#34d399'),
                array('dostup' => '3', 'title' => 'Старшие Модераторы', 'color' => '#60a5fa'),
                array('dostup' => '2', 'title' => 'Модераторы', 'color' => '#60a5fa'),
                array('dostup' => '1', 'title' => 'Консультанты', 'color' => '#cbd5e1'),
            );

            foreach ($groups as $grp) {
                $req = mysql_query("SELECT * FROM `users` WHERE `dostup` = '" . $grp['dostup'] . "'");
                if (mysql_num_rows($req)) {
                    echo '<div class="section-head"><span class="section-title">' . $grp['title'] . '</span></div>';
                    echo '<div class="inoy">';
                    while ($res = mysql_fetch_array($req)) {
                        echo '<a href="search.php?nick=' . urlencode($res['usr']) . '&amp;go=go"><span style="color:' . $grp['color'] . ';">' . htmlspecialchars($res['usr']) . '</span></a>';
                    }
                    echo '</div>';
                }
            }
            echo '<div class="silka"><a href="gorod.php?">← В город</a></div>';
            break;

        case 'inv':
            echo '<div class="title">Приглашения в клан</div>';
            $req = mysql_query("SELECT * FROM `invite` WHERE `usr` = '$log'");
            $avto = mysql_num_rows($req);
            if (empty($_GET['id'])) {
                if ($avto >= 1) {
                    echo '<div class="inoy">';
                    while ($inv = mysql_fetch_array($req)) {
                        $req_c = mysql_query("SELECT `name` FROM `clan` WHERE `lider` = '$inv[clan]'");
                        $clan = mysql_fetch_array($req_c);
                        echo '<a href="index.php?mod=inv&amp;id=' . $inv['id'] . '">Приглашение от клана <b>' . htmlspecialchars($clan['name']) . '</b></a>';
                    }
                    echo '</div>';
                    echo '<div class="msg">Всего приглашений: <b>' . $avto . '</b></div>';
                } else {
                    echo '<div class="msg">Нет приглашений!</div>';
                }
                echo '<div class="silka"><a href="gorod.php?">← В город</a></div>';
            } else {
                $id_inv = intval($_GET['id']);
                $req = mysql_query("SELECT * FROM `invite` WHERE `usr` = '$log' and `id`='$id_inv'");
                if (mysql_num_rows($req) == 0) {
                    echo '<div class="error">Нет такого приглашения!</div>';
                    include($path . 'inc/down.php');
                    exit;
                }
                $inv = mysql_fetch_array($req);
                $clan = mysql_fetch_array(mysql_query("SELECT `name` FROM `clan` WHERE `lider` = '$inv[clan]'"));
                if (empty($_GET['go'])) {
                    echo '<div class="msg">Отправитель: <b>' . htmlspecialchars($clan['name']) . '</b><br/>Текст: ' . htmlspecialchars($inv['text']) . '</div>';
                    echo '<div class="inoy">';
                    echo '<a href="index.php?mod=inv&amp;id=' . $id_inv . '&amp;go=ok">✓ Принять</a>';
                    echo '<a href="index.php?mod=inv&amp;id=' . $id_inv . '&amp;go=no">✕ Отказаться</a>';
                    echo '<a href="index.php?mod=inv">← Назад</a>';
                    echo '</div>';
                } else {
                    if ($_GET['go'] == 'ok') {
                        if (!empty($udata['clan'])) {
                            echo '<div class="error">Вы уже находитесь в клане!</div>';
                            include($path . 'inc/down.php');
                            exit;
                        }
                        if ($udata['lvl'] < 72) {
                            mysql_query("INSERT INTO `miniage`.`academy` (`id`, `clan`, `student`) VALUES (NULL, '$inv[clan]', '$log')");
                        }
                        mysql_query("DELETE FROM `invite` WHERE usr='$log' and `id`='$id_inv'");
                        mysql_query("UPDATE `users` SET `clan`='$inv[clan]' WHERE `usr` = '$log'");
                        echo '<div class="ok">Приглашение принято. Вы вступили в клан ' . htmlspecialchars($clan['name']) . '!</div>';
                    } elseif ($_GET['go'] == 'no') {
                        mysql_query("DELETE FROM `invite` WHERE usr='$log' and `id`='$id_inv'");
                        echo '<div class="msg">Приглашение отклонено.</div>';
                    } else {
                        echo '<div class="error">Ошибка!</div>';
                    }
                    echo '<div class="silka"><a href="index.php?mod=inv">← Назад</a></div>';
                }
            }
            break;

        default:
            header('Location: gorod.php');
            exit;
    }

    include($path . 'inc/down.php');
}
?>