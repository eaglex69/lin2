<?php
defined('PROTECTOR') or die('Error: restricted access');

if ($user_id == '1') {
    if (empty($header)) {
        if (file_exists($path . 'inc/avtoopt.php')) {
            include($path . 'inc/avtoopt.php');
        }

        echo '<div class="gameBorder"><div class="fon">';

        $t = time();

        // Эвенты
        domin_eve_mob();
        domin_eve_pk();
        domin_eve_mob_w();
        domin_eve_pk_w();
        domin_eve_fish_w();
        domin_eve_fish();

        mysql_query("DELETE FROM `anti_pk` WHERE `time` <= '$t'");
        mysql_query("DELETE FROM `vip` WHERE `time` <= '$t'");

        // Задания
        $date = date("d.m.Y");
        mysql_query("DELETE FROM `job_mob` WHERE `data` != '$date' and `data` != 'no'");
        mysql_query("DELETE FROM `job_fish` WHERE `data` != '$date' and `data` != 'no'");
        mysql_query("DELETE FROM `job_pvp` WHERE `data` != '$date' and `data` != 'no'");
        mysql_query("DELETE FROM `job_col` WHERE `data` != '$date' and `data` != 'no'");

        // Если мёртв
        $reqin = mysql_query("SELECT * FROM `smert` WHERE `usr`='$log' and `life`='no'");
        $magia = mysql_num_rows($reqin);
        if ($magia != 0) {
            $magia = mysql_fetch_array($reqin);
            $res = mysql_query("UPDATE users SET hp='$magia[hp]', mp='$magia[mp]' WHERE usr='$log' LIMIT 1");
            $adres = $_SERVER['SCRIPT_NAME'];

            if ($adres != "/baf.php" && $adres != "/adm_panel.php" && $adres != "/res.php" && $adres != "/chat.php" && $adres != "/main.php" && $adres != "/index.php" && $adres != "/pers.php" && $adres != "/online.php" && $adres != "/forum/*" && $adres != "/msg.php") {
                echo '<div class="menu">';
                echo '<div class="error">Вы убиты! Выберите способ воскрешения:</div>';
                $exp = $udata['exp'] * 0.005;
                $exp2 = $udata['exp'] * 0.002;
                echo '<div class="inoy">';
                if ($udata['lvl'] <= 9) {
                    echo '<a href="res.php?mod=11">Воскреснуть (до 9 уровня без потери опыта)</a>';
                } else {
                    echo '<a href="res.php?mod=1">Воскреснуть самому (утеря ' . number_format($exp, 0, ',', ' ') . ' EXP)</a>';
                    echo '<a href="res.php?mod=2">Заплатить целителю 200`000 Аден (утеря ' . number_format($exp2, 0, ',', ' ') . ' EXP)</a>';
                }
                echo '</div></div>';
                include($path . 'inc/down.php');
                exit;
            }
        }

        // Запись смерти юзера
        $reqin = mysql_query("SELECT * FROM `smert` WHERE `usr`='$log' and `life`='no'");
        $magia = mysql_num_rows($reqin);
        if ($udata['hp'] <= 0 && $magia == 0) {
            $res = mysql_query("INSERT INTO `smert` SET `usr` = '$log', `hp` = '$udata[hp]', `mp` = '$udata[mp]', `life` = 'no', `kom`='Убил моб'");
            $loses = $udata['loses'];
            $ress = mysql_query("UPDATE users SET loses='$loses', hp='$udata[hp]' WHERE usr='$log' LIMIT 1");
        }

        mysql_query("DELETE FROM `paty` WHERE `act` = 'kill' && `act2` = 'kill'");

        include($path . 'inc/lvl.php');
        include($path . 'inc/opit.php');

        $lvlplus = '';
        if ($exp > 100) {
            $lvlplus = '<span class="hud-lvl-up">+</span>';
            $exp = 100;
        }
        $exp_num = round($exp, 1);

        if ($udata['hp'] >= 0 && $udata['hpall'] > 0) {
            $hprez = ($udata['hp'] / $udata['hpall']) * 100;
            $mprez = ($udata['mpall'] > 0) ? ($udata['mp'] / $udata['mpall']) * 100 : 0;
            if ($hprez > 100) { $hprez = 100; }
            if ($mprez > 100) { $mprez = 100; }
        } else {
            $udata['hp'] = 0;
            $hprez = 0;
            $mprez = 0;
        }

        // Имя (с поддержкой color_akk)
        $req222 = mysql_query("SELECT * FROM `color_akk` WHERE `usr` = '$log' LIMIT 1");
        $avto = mysql_num_rows($req222);
        if ($avto == 1) {
            $col = mysql_fetch_array($req222);
            $name_html = '<span class="hud-name" style="color:#' . htmlspecialchars($col['color']) . ';">' . htmlspecialchars($log) . '</span>';
        } else {
            $name_html = '<span class="hud-name">' . htmlspecialchars($log) . '</span>';
        }

        $adena_fmt = number_format((float)$udata['money'], 0, ',', ' ');
        $col_fmt = number_format((float)$udata['almaz'], 0, ',', ' ');

        echo '<div class="hud-card">';
        echo '  <div class="hud-top">';
        echo '    <div class="hud-identity">';
        echo '      <a href="/pers.php?">' . $name_html . '</a>';
        echo '      <span class="hud-lvl">' . intval($udata['lvl']) . ' ур. ' . $lvlplus . '</span>';
        echo '    </div>';
        echo '    <div class="hud-currencies">';
        echo '      <span class="currency-pill adena" title="Адена">' . $adena_fmt . ' Аден</span>';
        echo '      <span class="currency-pill col" title="Coin of Luck">' . $col_fmt . ' CoL</span>';
        echo '    </div>';
        echo '  </div>';
        echo '  <div class="hud-bars">';
        echo '    <div class="stat-bar"><div class="stat-bar-fill hp" style="width:' . round($hprez, 2) . '%;"></div><div class="stat-bar-label"><span>HP</span><span>' . intval($udata['hp']) . '/' . intval($udata['hpall']) . '</span></div></div>';
        echo '    <div class="stat-bar"><div class="stat-bar-fill mp" style="width:' . round($mprez, 2) . '%;"></div><div class="stat-bar-label"><span>MP</span><span>' . intval($udata['mp']) . '/' . intval($udata['mpall']) . '</span></div></div>';
        echo '    <div class="stat-bar"><div class="stat-bar-fill exp" style="width:' . round($exp, 2) . '%;"></div><div class="stat-bar-label"><span>EXP</span><span>' . $exp_num . '%</span></div></div>';
        echo '  </div>';
        echo '</div>';

        // Оплатить разблок
        if (isset($_GET['block_del'])) {
            $req = mysql_query("SELECT * FROM `block` WHERE `usr` = '$log' LIMIT 1");
            $avto = mysql_num_rows($req);
            if ($avto == 1) {
                $ban = mysql_fetch_array($req);
                if ($ban['cena'] > 0) {
                    $colnew = $udata['almaz'] - $ban['cena'];
                    if ($colnew >= 0) {
                        mysql_query("UPDATE users SET almaz='$colnew' WHERE usr='$log' LIMIT 1");
                        mysql_query("DELETE FROM `block` WHERE `usr` = '$log'");
                        echo '<div class="ok">Блок снят</div>';
                    } else {
                        echo '<div class="error">Недостаточно Coin of Luck</div>';
                    }
                }
            }
        }

        // Проверка блокировки аккаунта / IP
        $adres = $_SERVER['SCRIPT_NAME'];
        if ($adres != "/adm_panel.php" && $adres != "/main.php" && $adres != "/search.php" && $adres != "/auto.php" && $adres != "/index.php" && $adres != "/pers.php" && $adres != "/online.php" && $adres != "/tiket.php") {
            $req = mysql_query("SELECT * FROM `block` WHERE `usr` = '$log' LIMIT 1");
            $avto = mysql_num_rows($req);
            if ($avto == 1) {
                $ban = mysql_fetch_array($req);
                if ($ban['ban_time'] < $t) {
                    mysql_query("DELETE FROM `block` WHERE `usr` = '$log'");
                } else {
                    echo '<div class="menu"><div class="error">Ваш персонаж был заблокирован!</div>';
                    echo 'Кем: <a href="search.php?nick=' . $ban['log'] . '&amp;go=go">' . $ban['log'] . '</a><br/>';
                    echo 'Причина: ' . $ban['text'] . '<br/>Осталось: ';
                    $rem = $ban['ban_time'] - time();
                    if ($rem < 60) {
                        echo $rem . ' сек.';
                    } elseif ($rem < 3600) {
                        echo round($rem / 60) . ' мин.';
                    } else {
                        echo round($rem / 3600) . ' часов';
                    }
                    if ($ban['cena'] > 0) {
                        echo '<br/>Цена разблокировки: ' . $ban['cena'] . ' CoL';
                        echo '<div class="inoy"><a href="?block_del">Оплатить</a></div>';
                    }
                    echo '<hr/><p>Если вы считаете, что заблокированы несправедливо, обратитесь в <a href="/tiket.php">Поддержку</a>.</p></div></div></div>';
                    include($path . 'inc/downmain.php');
                    exit;
                }
            }

            $ip = htmlspecialchars(stripslashes($_SERVER['REMOTE_ADDR']));
            $req = mysql_query("SELECT * FROM `block_ip` WHERE `ip` = '$ip' LIMIT 1");
            $avto = mysql_num_rows($req);
            if ($avto == 1) {
                $ban = mysql_fetch_array($req);
                if ($ban['ban_time'] < $t) {
                    mysql_query("DELETE FROM `block_ip` WHERE `ip` = '$ip'");
                } else {
                    echo '<div class="menu"><div class="error">Ваш IP был заблокирован!</div>';
                    echo 'Кем: <a href="search.php?nick=' . $ban['log'] . '&amp;go=go">' . $ban['log'] . '</a><br/>';
                    echo 'Причина: ' . $ban['text'] . '<br/>Осталось: ';
                    $rem = $ban['ban_time'] - time();
                    if ($rem < 60) {
                        echo $rem . ' сек.';
                    } elseif ($rem < 3600) {
                        echo round($rem / 60) . ' мин.';
                    } else {
                        echo round($rem / 3600) . ' часов';
                    }
                    if ($ban['cena'] > 0) {
                        echo '<br/>Цена разблокировки: ' . $ban['cena'] . ' CoL';
                        echo '<div class="inoy"><a href="?block_del">Оплатить</a></div>';
                    }
                    echo '<hr/><p>Если вы считаете, что заблокированы несправедливо, обратитесь в <a href="/tiket.php">Поддержку</a>.</p></div></div></div>';
                    include($path . 'inc/downmain.php');
                    exit;
                }
            }
        }

        // Админ / Модер панель
        $wm = mysql_num_rows(mysql_query("SELECT * FROM `zakaz_col_wm`"));
        $wm1 = ($wm !== 0) ? " +$wm" : "";

        $tk7 = mysql_query("SELECT * FROM `tiket_tm` WHERE news != ''");
        $avt = mysql_num_rows($tk7);
        $rez = 0;
        if ($avt >= 1) {
            while ($tk = mysql_fetch_array($tk7)) {
                $rez = $tk['news'] + $rez;
            }
        }
        $rezl = ($rez > 0) ? " (+$rez)" : "";

        if ($udata['dostup'] >= 4) {
            echo '<div class="admin-bar">';
            if ($udata['dostup'] == 5) {
                echo '<a href="/gm/">GM' . $wm1 . '</a>';
            }
            echo '<a href="/adm_chat.php?">АЧ</a>';
            echo '<a href="/adm_panel.php?">АП</a>';
            echo '<a href="/tiket_adm.php">ЦП' . $rezl . '</a>';
            echo '</div>';
        } elseif ($udata['dostup'] == 2 || $udata['dostup'] == 3) {
            echo '<div class="admin-bar">';
            echo '<a href="/mod_panel.php?">МД-П</a>';
            echo '<a href="/adm_chat.php?">Адм-Чат</a>';
            echo '<a href="/tiket_adm.php">ЦП' . $rezl . '</a>';
            echo '</div>';
        }

        // Академия
        $reqac = mysql_query("SELECT * FROM `academy` WHERE `student` = '$log' LIMIT 1");
        $ac = mysql_num_rows($reqac);
        if ($ac > 0 && $udata['lvl'] > 72) {
            $reqclan = mysql_query("SELECT * FROM `clan` where `lider`='$udata[clan]'");
            $clan = mysql_fetch_array($reqclan);
            $clanrep = $clan['rep'] + 1;
            mysql_query("UPDATE clan SET rep = '$clanrep' WHERE lider = '$udata[clan]' LIMIT 1");
            mysql_query("UPDATE users SET clan = '' WHERE usr = '$log' LIMIT 1");
            mysql_query("DELETE FROM academy WHERE student = '$log' LIMIT 1");
        }

        if ($udata['dostup'] > 4) {
            $reqac = mysql_query("SELECT * FROM `item` WHERE `time` >1");
            if (mysql_num_rows($reqac) > 0) {
                mysql_query("DELETE FROM `item` WHERE `time` >1 ");
            }
        }

        // Бан чата/форума/почты
        $reqis = mysql_query("SELECT * FROM `mesto` WHERE `usr` = '$log' LIMIT 1");
        $prov = mysql_fetch_array($reqis);
        if ($prov['place'] == "chat" || $prov['place'] == "forum_in" || $prov['place'] == "tchat" || $prov['place'] == "msg") {
            $req = mysql_query("SELECT * FROM `ban` WHERE `usr` = '$log' LIMIT 1");
            if (mysql_num_rows($req) == 1) {
                $ban = mysql_fetch_array($req);
                if ($ban['ban_time'] < $t) {
                    mysql_query("DELETE FROM `ban` WHERE `usr` = '$log'");
                } else {
                    echo '<div class="error">Ваш персонаж был забанен! Причина: ' . $ban['text'] . '. Осталось: ';
                    $rem = $ban['ban_time'] - time();
                    if ($rem < 60) { echo $rem . ' сек.'; }
                    elseif ($rem < 3600) { echo round($rem / 60) . ' мин.'; }
                    else { echo round($rem / 3600) . ' часов'; }
                    echo '<br/>Вам закрыт доступ в Почту, Чат и Форум.</div>';
                    include($path . 'inc/down.php');
                    exit;
                }
            }
        }

        // Уведомления и активные статусы
        echo '<div class="alert-stack">';

        if ($inpk == '1' && $headmod != 'pk') {
            echo '<a class="alert-banner danger" href="pk.php?"><span>⚔ Вы в PvP-бою!</span><span>Вернуться в бой →</span></a>';
        }
        if ($inar == '1' && $headmod != 'combat') {
            echo '<a class="alert-banner danger" href="combat.php?"><span>⚔ Идёт бой на арене!</span><span>В бой →</span></a>';
        }
        if ($adres != "/battle.php" && $in_battle == '1') {
            echo '<a class="alert-banner danger" href="/battle.php"><span>⚔ Вы находитесь в бою!</span><span>Продолжить →</span></a>';
        }

        $q = mysql_query("SELECT COUNT(*) FROM `msg_r` WHERE `user_to` = '$log' AND `user_from`!='Система' AND `user_from`!='Рассылка от администрации' AND `read` = '1';");
        $new_mail = mysql_result($q, 0);
        if ($new_mail > 0) {
            echo '<a class="alert-banner info" href="/msg.php?mod=read"><span>✉ Новые сообщения</span><span class="loc-badge hot">+' . $new_mail . '</span></a>';
        }

        $qras = mysql_query("SELECT COUNT(*) FROM `msg_r` WHERE `user_to` = '$log' AND `user_from`='Рассылка от администрации' AND `read` = '1';");
        $new_ras = mysql_result($qras, 0);
        if ($new_ras > 0) {
            echo '<a class="alert-banner info" href="/msg.php?mod=ras"><span>📢 Рассылка администрации</span><span class="loc-badge hot">+' . $new_ras . '</span></a>';
        }

        $qsys = mysql_query("SELECT COUNT(*) FROM `msg_r` WHERE `user_to` = '$log' AND `user_from`='Система' AND `read` = '1';");
        $new_sys = mysql_result($qsys, 0);
        if ($new_sys > 0) {
            echo '<a class="alert-banner info" href="/msg.php?mod=sys"><span>🔔 Системные уведомления</span><span class="loc-badge">+' . $new_sys . '</span></a>';
        }

        $avto_fish = mysql_num_rows(mysql_query("SELECT * FROM `fish` WHERE `usr` = '$log' LIMIT 1"));
        if ($adres != "/fish.php" && $adres != "/adm_panel.php" && $adres != "/res.php" && $avto_fish == 1) {
            echo '<a class="alert-banner success" href="/fish.php"><span>🎣 Рыбалка активна</span><span>Вернуться к озеру →</span></a>';
        }

        if ($adres != "/pers.php" && $udata['skill'] > 0) {
            echo '<a class="alert-banner success" href="/pers.php?"><span>✨ Доступны очки навыков</span><span class="loc-badge">+' . $udata['skill'] . '</span></a>';
        }

        $ank = mysql_num_rows(mysql_query("SELECT * FROM `anketa` WHERE `nik` = '$log'"));
        if ($ank == 0) {
            echo '<a class="alert-banner" href="/anketa.php?&go=4"><span>📝 Заполните анкету персонажа</span><span>Создать →</span></a>';
        }

        $inv = mysql_num_rows(mysql_query("SELECT * FROM `invite` WHERE `usr` = '$log'"));
        if ($inv > 0) {
            echo '<a class="alert-banner info" href="/index.php?mod=inv"><span>🛡 Приглашения в клан</span><span class="loc-badge">+' . $inv . '</span></a>';
        }

        $zamuj_cnt = mysql_num_rows(mysql_query("SELECT * FROM `zamuj` WHERE `usr` = '$log'"));
        if ($zamuj_cnt >= 1) {
            echo '<a class="alert-banner info" href="/zayavka.php"><span>💍 Предложение руки и сердца</span><span>Открыть →</span></a>';
        }

        echo '</div>';

        // Питомец
        $pita345 = mysql_query("SELECT id,hp,hpall,lvl,name,lasteda FROM `pit` WHERE `usr` = '$log' and `status`='on'");
        $avtopit = mysql_num_rows($pita345);
        if ($avtopit == 1 && $adres != "/pit.php" && $adres != "/pitomec.php") {
            $pit = mysql_fetch_array($pita345);
            if ($pit['hp'] >= 0 && $pit['hpall'] > 0) {
                $hprezpit = ($pit['hp'] / $pit['hpall']) * 100;
                if ($hprezpit > 100) { $hprezpit = 100; }
            } else {
                $hprezpit = 0;
            }
            $pit_rem = $pit['lasteda'] - time();
            if ($pit_rem < 60) { $pit_time = $pit_rem . ' сек.'; }
            elseif ($pit_rem < 3600) { $pit_time = round($pit_rem / 60) . ' мин.'; }
            else { $pit_time = round($pit_rem / 3600) . ' ч.'; }

            echo '<div class="paty">';
            echo '🐾 Питомец <a href="/pit.php?mod=mypit"><b>' . $pit['name'] . '</b></a> (' . $pit['lvl'] . ' ур.) · Сытость: ' . $pit_time;
            echo '<div class="stat-bar" style="margin-top:5px;"><div class="stat-bar-fill hp" style="width:' . round($hprezpit, 2) . '%;"></div><div class="stat-bar-label"><span>HP питомца</span><span>' . $pit['hp'] . '/' . $pit['hpall'] . '</span></div></div>';
            echo '</div>';
        }

        // Пати
        if ($adres != "/paty.php" && $adres != "/forum.php") {
            $paty = mysql_query("SELECT * FROM `paty` WHERE `usr` = '$log' and `act` = 'no'");
            if (mysql_num_rows($paty) >= 1) {
                $usr = mysql_fetch_array($paty);
                echo '<div class="paty">Вам предлагает пати <a href="search.php?nick=' . $usr['usr'] . '&amp;go=go">' . $usr['usr'] . '</a> — <a href="paty.php?&pt=yes">Согласен</a> | <a href="paty.php?&pt=kill">Отказаться</a></div>';
            } else {
                $pgl = mysql_query("SELECT * FROM `paty` WHERE `usr` = '$log' and `act` != 'kill'");
                if (mysql_num_rows($pgl) >= 1) {
                    $pgl = mysql_fetch_array($pgl);
                    $usr = mysql_fetch_array(mysql_query("SELECT * FROM `users` WHERE `usr` = '$pgl[usr2]'"));
                    $php = ($usr['hp'] >= 0 && $usr['hpall'] > 0) ? min(100, ($usr['hp'] / $usr['hpall']) * 100) : 0;
                    $pmp = ($usr['mp'] >= 0 && $usr['mpall'] > 0) ? min(100, ($usr['mp'] / $usr['mpall']) * 100) : 0;
                    $pgl2 = mysql_query("SELECT * FROM `paty` WHERE `usr` = '$log' and `act2` = 'yes' Limit 1");
                    if (mysql_num_rows($pgl2) >= 1) {
                        echo '<div class="paty">Пати с <a href="search.php?nick=' . $usr['usr'] . '&amp;go=go"><b>' . $usr['usr'] . '</b></a> (' . $usr['lvl'] . ' ур.) · <a href="paty.php?&pt=kill">Покинуть</a>';
                        echo '<div class="hud-bars" style="margin-top:5px;">';
                        echo '<div class="stat-bar"><div class="stat-bar-fill hp" style="width:' . round($php, 2) . '%;"></div><div class="stat-bar-label"><span>HP</span><span>' . $usr['hp'] . '/' . $usr['hpall'] . '</span></div></div>';
                        echo '<div class="stat-bar"><div class="stat-bar-fill mp" style="width:' . round($pmp, 2) . '%;"></div><div class="stat-bar-label"><span>MP</span><span>' . $usr['mp'] . '/' . $usr['mpall'] . '</span></div></div>';
                        echo '</div></div>';
                    } else {
                        $sm = ($pgl['act2'] == "kill") ? '<span style="color:#fca5a5;">Игрок отказался от участия в пати.</span>' : 'Игроку выслано приглашение.';
                        echo '<div class="paty">Пати с <a href="search.php?nick=' . $usr['usr'] . '&amp;go=go">' . $usr['usr'] . '</a> (' . $usr['lvl'] . ' ур.) · ' . $sm . ' <a href="paty.php?&pt=kill">Покинуть</a></div>';
                    }
                }
            }

            $paty2 = mysql_query("SELECT * FROM `paty` WHERE `usr2` = '$log' and `act2` = 'no'");
            if (mysql_num_rows($paty2) >= 1) {
                $usr = mysql_fetch_array($paty2);
                if ($usr['usr'] == '***') {
                    echo '<div class="paty">Вам предлагали пати, но игрок отказался. <a href="paty.php?&pt=kill">Закрыть</a></div>';
                } else {
                    echo '<div class="paty">Вам предлагает пати <a href="search.php?nick=' . $usr['usr'] . '&amp;go=go"><b>' . $usr['usr'] . '</b></a> — <a href="paty.php?&pt=yes">Согласен</a> | <a href="paty.php?&pt=kill">Отказаться</a></div>';
                }
            } else {
                $p = mysql_query("SELECT * FROM `paty` WHERE `usr2` = '$log' and `act2` != 'kill'");
                if (mysql_num_rows($p) >= 1) {
                    $p = mysql_fetch_array($p);
                    $usr = mysql_fetch_array(mysql_query("SELECT * FROM `users` WHERE `usr` = '$p[usr]'"));
                    $php = ($usr['hp'] >= 0 && $usr['hpall'] > 0) ? min(100, ($usr['hp'] / $usr['hpall']) * 100) : 0;
                    $pmp = ($usr['mp'] >= 0 && $usr['mpall'] > 0) ? min(100, ($usr['mp'] / $usr['mpall']) * 100) : 0;
                    $pgl2 = mysql_query("SELECT * FROM `paty` WHERE `usr2` = '$log' and `act` = 'yes' Limit 1");
                    if (mysql_num_rows($pgl2) >= 1) {
                        echo '<div class="paty">Пати с <a href="search.php?nick=' . $usr['usr'] . '&amp;go=go"><b>' . $usr['usr'] . '</b></a> (' . $usr['lvl'] . ' ур.) · <a href="paty.php?&pt=kill">Покинуть</a>';
                        echo '<div class="hud-bars" style="margin-top:5px;">';
                        echo '<div class="stat-bar"><div class="stat-bar-fill hp" style="width:' . round($php, 2) . '%;"></div><div class="stat-bar-label"><span>HP</span><span>' . $usr['hp'] . '/' . $usr['hpall'] . '</span></div></div>';
                        echo '<div class="stat-bar"><div class="stat-bar-fill mp" style="width:' . round($pmp, 2) . '%;"></div><div class="stat-bar-label"><span>MP</span><span>' . $usr['mp'] . '/' . $usr['mpall'] . '</span></div></div>';
                        echo '</div></div>';
                    } else {
                        $sm = ($p['act'] == "kill") ? '<span style="color:#fca5a5;">Игрок отказался от участия в пати.</span>' : 'Игроку выслано приглашение.';
                        echo '<div class="paty">Пати с <a href="search.php?nick=' . $usr['usr'] . '&amp;go=go">' . $usr['usr'] . '</a> (' . $usr['lvl'] . ' ур.) · ' . $sm . ' <a href="paty.php?&pt=kill">Покинуть</a></div>';
                    }
                }
            }
        }

        color_akk();
        baf();

        // Активные бафы
        $req = mysql_query("SELECT * FROM `baf` WHERE `usr` = '$log'");
        if (mysql_num_rows($req) >= 1) {
            while ($aur = mysql_fetch_array($req)) {
                $tip = '✦ Бафф';
                if ($aur['tip'] == 'bafkrit') { $tip = '✦ Бафф Критов'; }
                if ($aur['tip'] == 'bafat') { $tip = '✦ Бафф Атаки'; }
                if ($aur['tip'] == 'bafzash') { $tip = '✦ Бафф Защиты'; }
                if ($aur['tip'] == 'bafzat') { $tip = '✦ Бафф Защиты и Атаки'; }

                $rem = $aur['time'] - time();
                if ($rem < 60) {
                    if ($rem <= 0) { $rem = 0; }
                    $rem_str = $rem . ' сек.';
                } else {
                    $rem_str = round($rem / 60) . ' мин.';
                }
                echo '<div class="info">' . $tip . ' — <b>' . $rem_str . '</b></div>';
            }
        }

        // Лог бафов
        $req = mysql_query("SELECT * FROM `baf_log` WHERE `usr` = '$log'");
        if (mysql_num_rows($req) >= 1) {
            while ($baf = mysql_fetch_array($req)) {
                echo '<div class="dot">' . $baf['text'] . '</div>';
            }
            mysql_query("DELETE FROM `baf_log` WHERE usr='$log'");
        }

        echo '<div class="menu">';

        include($path . 'inc/avto_online.php');
        if (file_exists($path . 'inc/interval.php')) {
            include($path . 'inc/interval.php');
        }

        $req = mysql_query("SELECT * FROM `users` WHERE `usr` = '$log' and `id` = '$udata[id]' LIMIT 1");
        $udata = mysql_fetch_assoc($req);
    }
} else {
    echo '<div class="gameBorder"><div class="menu"><div class="error">Ошибка! Вы не авторизованы!</div><div class="silka"><a href="/index.php">Авторизоваться</a></div></div></div>';
    include($path . 'inc/end.php');
    exit;
}
?>