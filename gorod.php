<?php
define('PROTECTOR', 1);

$headmod = 'gorod';
$textl = 'Город';

include('inc/path.php');
include($path . 'inc/db.php');
include($path . 'inc/auth.php');
include($path . 'inc/func.php');
going();
place_okr();
place_zamok();
place_tower();
include($path . 'inc/core.php');
include($path . 'inc/head.php');
include($path . 'inc/zag.php');

if ($udata['karma'] > 10) {
    echo '<div class="error" style="text-align:center;">';
    echo '<b>Стража не пускает вас в город!</b><br/>';
    echo 'У вас слишком большая карма (' . intval($udata['karma']) . '). Отмойтесь в окрестностях на монстрах.';
    echo '</div>';
    echo '<div style="text-align:center;margin-top:10px;"><a class="btn-primary-sm" href="to_world.php?">Выйти в окрестности →</a></div>';
} else {
    $req = mysql_query("SELECT * FROM `zamok` WHERE `city` = '$udata[city]' LIMIT 1");
    $avto = mysql_num_rows($req);
    $clan_html = '';
    if ($avto == 1) {
        $city = mysql_fetch_array($req);
        if ($city['clan'] != 'not') {
            $req_clan = mysql_query("SELECT * FROM `clan` WHERE `lider`='$city[clan]'");
            $clan = mysql_fetch_array($req_clan);
            if (!empty($clan['id'])) {
                $clan_html = '<span class="city-clan-badge">🛡 Контроль: <a href="clan.php?id=' . intval($clan['id']) . '">' . htmlspecialchars($clan['name']) . '</a></span>';
            }
        }
    }

    // Сколько на арене
    $arer = 0;
    $reqav = mysql_query("SELECT * FROM `mesto` WHERE `place` = 'arena'");
    if (mysql_num_rows($reqav) >= 1) {
        while ($arena = mysql_fetch_array($reqav)) {
            $asd2 = mysql_query("SELECT laikas, usr FROM online WHERE laikas > '$timeou' and usr = '$arena[usr]'");
            $are = mysql_num_rows($asd2);
            $arer += $are;
        }
    }

    // Последняя новость
    $asd_news = mysql_query("SELECT * FROM news ORDER BY id DESC LIMIT 1");
    $latest_news = mysql_fetch_assoc($asd_news);

    $pl = isset($_GET['pl']) ? $_GET['pl'] : '';

    // Hero Banner
    $banner_img = ($pl == 'shop_zone') ? '/theme/market_banner.jpg' : '/theme/city_banner.jpg';
    $kicker_lbl = ($pl == 'shop_zone') ? 'Торговая площадь' : (($pl == 'events') ? 'События и Мир' : 'Центр города');

    echo '<div class="city-hero">';
    echo '  <img class="city-hero-img" src="' . $banner_img . '" alt="" />';
    echo '  <div class="city-hero-overlay">';
    echo '    <div class="city-kicker">' . $kicker_lbl . '</div>';
    echo '    <div class="city-title-row">';
    echo '      <h1 class="city-name">' . htmlspecialchars($udata['city']) . '</h1>';
    echo        $clan_html;
    echo '    </div>';
    echo '    <div class="city-quick-actions">';
    echo '      <a class="btn-primary-sm" href="to_world.php?">⚔ В окрестности</a>';
    echo '      <a class="btn-ghost-sm" href="portal.php?">🌀 Телепорт</a>';
    if ($pl == 'shop_zone') {
        echo '  <a class="btn-ghost-sm" href="gorod.php?">🏰 Центр города</a>';
    }
    echo '    </div>';
    echo '  </div>';
    echo '</div>';

    // City Sub-Tabs
    echo '<div class="city-tabs">';
    echo '  <a class="city-tab' . ($pl == '' ? ' active' : '') . '" href="gorod.php?">🏰 Город</a>';
    echo '  <a class="city-tab' . ($pl == 'shop_zone' ? ' active' : '') . '" href="gorod.php?pl=shop_zone">⚖ Торговля</a>';
    echo '  <a class="city-tab' . ($pl == 'events' ? ' active' : '') . '" href="gorod.php?pl=events">🌍 Мир и События</a>';
    echo '</div>';

    // Latest News Strip (on main city view)
    if ($pl == '' && !empty($latest_news['text'])) {
        $newstext_plain = trim(strip_tags($latest_news['text']));
        if (mb_strlen($newstext_plain, 'UTF-8') > 140) {
            $newstext_plain = mb_substr($newstext_plain, 0, 140, 'UTF-8') . '...';
        }
        echo '<a class="news-strip" href="news.php?">';
        echo '  <span class="news-strip-tag">Новости</span>';
        echo '  <span class="news-strip-text">' . htmlspecialchars($newstext_plain) . ' <b style="color:var(--gold);">Читать →</b></span>';
        echo '</a>';
    }

    if ($pl == 'shop_zone') {
        $cbazvip = mysql_num_rows(mysql_query("SELECT * FROM `bazar_vip` WHERE city = '$udata[city]'"));

        echo '<div class="section-head"><span class="section-title">Торговые лавки и аукцион</span></div>';
        echo '<div class="loc-grid">';

        echo '<a class="loc-card" href="shop.php?"><span class="loc-icon">🛡</span><span class="loc-body"><span class="loc-title">Магазин шмота</span><span class="loc-sub">Базовая экипировка</span></span></a>';
        echo '<a class="loc-card featured" href="shop_lux.php?"><span class="loc-icon">👑</span><span class="loc-body"><span class="loc-title">Люкс Магазин</span><span class="loc-sub">Топ снаряжение</span></span></a>';
        echo '<a class="loc-card" href="shop_vip.php?"><span class="loc-icon purple">💎</span><span class="loc-body"><span class="loc-title">VIP Shop</span><span class="loc-sub">Уникальные вещи</span></span></a>';
        echo '<a class="loc-card" href="shop_gold.php?"><span class="loc-icon">🥇</span><span class="loc-body"><span class="loc-title">Gold Bar</span><span class="loc-sub">Золотая коллекция</span></span></a>';
        echo '<a class="loc-card" href="shopsoul.php?"><span class="loc-icon blue">⚡</span><span class="loc-body"><span class="loc-title">SoulShots</span><span class="loc-sub">Заряды души и духа</span></span></a>';
        echo '<a class="loc-card" href="bazar_vip.php?"><span class="loc-icon green">🤝</span><span class="loc-body"><span class="loc-title"><span>Базар Шмота</span><span class="loc-badge">' . intval($cbazvip) . '</span></span><span class="loc-sub">Рынок игроков</span></span></a>';
        echo '<a class="loc-card" href="col_bonus.php?"><span class="loc-icon">🧙</span><span class="loc-body"><span class="loc-title">NPC Магазин</span><span class="loc-sub">VIP-акк и обмен</span></span></a>';
        echo '<a class="loc-card featured" href="zaksms.php?"><span class="loc-icon green">💠</span><span class="loc-body"><span class="loc-title">Пополнение CoL</span><span class="loc-sub">Coin of Luck</span></span></a>';

        echo '</div>';
    } elseif ($pl == 'events') {
        $q_mail = mysql_query("SELECT COUNT(*) FROM `msg_r` WHERE `user_to` = '$log' AND `read` = '1';");
        $new_mail_cnt = mysql_result($q_mail, 0);
        $ft = mysql_result(mysql_query("SELECT count(*) FROM `forum_topics`"), 0);
        $fm = mysql_result(mysql_query("SELECT count(*) FROM `forum_msg`"), 0);
        $time_now = time();
        $banners = mysql_num_rows(mysql_query("SELECT * FROM `ban` WHERE `ban_time`>'$time_now'"));

        echo '<div class="section-head"><span class="section-title">Новости и События</span></div>';
        echo '<div class="loc-grid">';
        echo '<a class="loc-card" href="news.php?"><span class="loc-icon blue">📰</span><span class="loc-body"><span class="loc-title">Новости</span><span class="loc-sub">События сервера</span></span></a>';
        echo '<a class="loc-card" href="moder_event.php?"><span class="loc-icon purple">🎭</span><span class="loc-body"><span class="loc-title">Эвенты от МД</span><span class="loc-sub">Конкурсы и призы</span></span></a>';
        echo '<a class="loc-card" href="event.php?"><span class="loc-icon">☀</span><span class="loc-body"><span class="loc-title">Ежедневные</span><span class="loc-sub">Турниры дня</span></span></a>';
        echo '<a class="loc-card" href="event_w.php?"><span class="loc-icon">🏆</span><span class="loc-body"><span class="loc-title">Недельные</span><span class="loc-sub">Итоги недели</span></span></a>';
        echo '</div>';

        echo '<div class="section-head"><span class="section-title">Рейтинги и Общение</span></div>';
        echo '<div class="loc-grid">';
        echo '<a class="loc-card featured" href="rating.php?"><span class="loc-icon">🏅</span><span class="loc-body"><span class="loc-title">Зал Славы</span><span class="loc-sub">Лучшие игроки</span></span></a>';
        echo '<a class="loc-card" href="forum"><span class="loc-icon blue">💬</span><span class="loc-body"><span class="loc-title"><span>Форум</span><span class="loc-badge">' . intval($ft) . '/' . intval($fm) . '</span></span><span class="loc-sub">Обсуждения</span></span></a>';
        $mail_badge = ($new_mail_cnt > 0) ? '<span class="loc-badge hot">+' . intval($new_mail_cnt) . '</span>' : '';
        echo '<a class="loc-card" href="msg.php?mod=read"><span class="loc-icon green">✉</span><span class="loc-body"><span class="loc-title"><span>Почта</span>' . $mail_badge . '</span><span class="loc-sub">Личные сообщения</span></span></a>';
        echo '<a class="loc-card" href="users.php?"><span class="loc-icon">🌍</span><span class="loc-body"><span class="loc-title">Весь мир</span><span class="loc-sub">Список героев</span></span></a>';
        echo '<a class="loc-card" href="search.php?"><span class="loc-icon">🔍</span><span class="loc-body"><span class="loc-title">Поиск игроков</span><span class="loc-sub">Найти профиль</span></span></a>';
        echo '<a class="loc-card" href="index.php?mod=st"><span class="loc-icon purple">📊</span><span class="loc-body"><span class="loc-title">Статистика</span><span class="loc-sub">Данные мира</span></span></a>';
        echo '</div>';

        echo '<div class="section-head"><span class="section-title">Справка и Аккаунт</span></div>';
        echo '<div class="loc-grid">';
        echo '<a class="loc-card" href="faq.php?"><span class="loc-icon blue">📖</span><span class="loc-body"><span class="loc-title">Библиотека</span><span class="loc-sub">База знаний</span></span></a>';
        echo '<a class="loc-card" href="index.php?mod=adm"><span class="loc-icon">🛡</span><span class="loc-body"><span class="loc-title">Администрация</span><span class="loc-sub">Модераторы и ГМ</span></span></a>';
        echo '<a class="loc-card" href="zona.php?"><span class="loc-icon red">⛓</span><span class="loc-body"><span class="loc-title"><span>Забанены</span><span class="loc-badge">' . intval($banners) . '</span></span><span class="loc-sub">Список банов</span></span></a>';
        echo '<a class="loc-card" href="index.php?mod=ref"><span class="loc-icon green">🎁</span><span class="loc-body"><span class="loc-title">Пригласить друга</span><span class="loc-sub">Бонусы рефералам</span></span></a>';
        echo '<a class="loc-card" href="index.php?mod=rules"><span class="loc-icon">📜</span><span class="loc-body"><span class="loc-title">Правила</span><span class="loc-sub">Кодекс мира</span></span></a>';
        echo '<a class="loc-card featured" href="office.php"><span class="loc-icon">👤</span><span class="loc-body"><span class="loc-title">Личный кабинет</span><span class="loc-sub">Смена персонажа</span></span></a>';
        echo '</div>';
    } else {
        // Центр города
        $gallery = mysql_result(mysql_query("SELECT COUNT(*) FROM `gallery`"), 0);
        $akad_href = ($udata['klas'] == 'wizard') ? 'akademmag.php?' : 'akademwar.php?';
        $akad_sub = ($udata['klas'] == 'wizard') ? 'Академия магии' : 'Академия войны';

        echo '<div class="section-head"><span class="section-title">Приключения и Сражения</span></div>';
        echo '<div class="loc-grid">';
        echo '<a class="loc-card featured" href="to_world.php?"><span class="loc-icon red">⚔</span><span class="loc-body"><span class="loc-title">Окрестности</span><span class="loc-sub">Охота и фарм</span></span></a>';
        echo '<a class="loc-card" href="arena.php?"><span class="loc-icon red">🔥</span><span class="loc-body"><span class="loc-title"><span>ПвП Арена</span><span class="loc-badge">' . intval($arer) . '</span></span><span class="loc-sub">Бои с игроками</span></span></a>';
        echo '<a class="loc-card" href="to_zamok.php?"><span class="loc-icon">🏰</span><span class="loc-body"><span class="loc-title">Замок</span><span class="loc-sub">Осады и контроль</span></span></a>';
        echo '<a class="loc-card" href="fish.php?"><span class="loc-icon blue">🎣</span><span class="loc-body"><span class="loc-title">Озеро</span><span class="loc-sub">Рыбалка</span></span></a>';
        echo '<a class="loc-card" href="job.php?"><span class="loc-icon green">📜</span><span class="loc-body"><span class="loc-title">Квесты</span><span class="loc-sub">Задания города</span></span></a>';
        echo '<a class="loc-card" href="portal.php?"><span class="loc-icon purple">🌀</span><span class="loc-body"><span class="loc-title">Телепорт</span><span class="loc-sub">Путешествия</span></span></a>';
        echo '</div>';

        echo '<div class="section-head"><span class="section-title">Городские службы</span></div>';
        echo '<div class="loc-grid">';
        echo '<a class="loc-card" href="' . $akad_href . '"><span class="loc-icon blue">🎓</span><span class="loc-body"><span class="loc-title">Академия</span><span class="loc-sub">' . $akad_sub . '</span></span></a>';
        echo '<a class="loc-card" href="home.php?"><span class="loc-icon">🛡</span><span class="loc-body"><span class="loc-title">Клан</span><span class="loc-sub">Ратуша и кланы</span></span></a>';
        echo '<a class="loc-card" href="sklad.php?"><span class="loc-icon">📦</span><span class="loc-body"><span class="loc-title">Склад</span><span class="loc-sub">Хранилище вещей</span></span></a>';
        echo '<a class="loc-card" href="bank.php?"><span class="loc-icon green">💰</span><span class="loc-body"><span class="loc-title">Банк</span><span class="loc-sub">Сбережения Адены</span></span></a>';
        echo '<a class="loc-card" href="baf_vip.php?"><span class="loc-icon purple">✨</span><span class="loc-body"><span class="loc-title">ВИП Баф</span><span class="loc-sub">Усиления героя</span></span></a>';
        echo '<a class="loc-card" href="pitomec.php?"><span class="loc-icon">🐾</span><span class="loc-body"><span class="loc-title">Питомник</span><span class="loc-sub">Питомцы</span></span></a>';
        echo '<a class="loc-card" href="hram.php?"><span class="loc-icon">💍</span><span class="loc-body"><span class="loc-title">Загс</span><span class="loc-sub">Храм браков</span></span></a>';
        echo '<a class="loc-card" href="lotomy.php?"><span class="loc-icon">🎲</span><span class="loc-body"><span class="loc-title">Казино</span><span class="loc-sub">Испытай удачу</span></span></a>';
        echo '<a class="loc-card" href="gallery.php?"><span class="loc-icon blue">🖼</span><span class="loc-body"><span class="loc-title"><span>Фото</span><span class="loc-badge">' . intval($gallery) . '</span></span><span class="loc-sub">Галерея игроков</span></span></a>';
        echo '<a class="loc-card featured" href="gorod.php?pl=shop_zone"><span class="loc-icon">⚖</span><span class="loc-body"><span class="loc-title">Торг. площадь</span><span class="loc-sub">Магазины и базар</span></span></a>';
        echo '</div>';
    }
}

include($path . 'inc/down.php');
?>