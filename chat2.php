<?php
defined('PROTECTOR') or die('Error: restricted access');

echo '<div class="chat2">';

$in_chat = mysql_query("SELECT chat FROM option_game WHERE id = '1' LIMIT 1");
$iiii = mysql_fetch_array($in_chat);
if ($iiii['chat'] == 'off') {
    echo '<div class="msg">Чат на некоторое время закрыт Администрацией!</div>';
    if ($udata['prava'] >= 2) {
        echo '<div class="inoy"><a href="/chat.php?chat_on">Открыть чат</a></div>';
    }
} else {
    function smiles($string) {
        if (is_dir("pic/smiles")) {
            $dir = opendir("pic/smiles");
            if ($dir) {
                while (($file = readdir($dir)) !== false) {
                    if (preg_match('/\.gif$/i', $file)) {
                        $file2 = str_replace(".gif", "", $file);
                        $string = str_replace(":$file2", ' <img src="/pic/smiles/' . $file . '" alt="" height="25" width="25" /> ', $string);
                    }
                }
                closedir($dir);
            }
        }
        return $string;
    }

    $rand = rand(1000, 9999);

    echo '<div class="chat2-toolbar">';
    echo '  <a class="chat2-pill" href="chat.php?">💬 Общий чат</a>';
    echo '  <a class="chat2-pill" href="tchat.php?">⚖ Торговый чат</a>';
    echo '  <a class="chat2-pill" href="smile.php?">☺ Смайлы</a>';
    echo '  <a class="chat2-pill" href="chat.php?r=' . $rand . '">↻ Обновить</a>';
    echo '</div>';

    echo '<form action="chat.php?mod=writes" method="POST" name="guestbook">';
    $nick = isset($_GET['otv']) ? htmlspecialchars($_GET['otv']) . ', ' : '';
    echo '<textarea name="zin" rows="2" maxlength="5000" placeholder="Написать в общий чат...">' . $nick . '</textarea>';
    echo '<div style="text-align:right;margin-top:4px;"><input class="button" type="submit" value="Отправить" /></div>';
    echo '</form>';

    $viso = mysql_num_rows(mysql_query("SELECT komentaras FROM komentarai"));
    $puslap = floor($viso / 5);
    $asd = mysql_query("SELECT * FROM komentarai ORDER BY id DESC LIMIT 0,5");

    echo '<div style="margin-top:8px;">';
    while ($dsa = mysql_fetch_array($asd)) {
        $nickas = strip_tags($dsa['nick']);
        $koment = smiles($dsa['komentaras']);
        $time = strip_tags($dsa['time']);

        $reqs = mysql_query("SELECT * FROM `users` WHERE `usr` = '$nickas'");
        $ud = mysql_fetch_array($reqs);

        $pic = "";
        if (!empty($ud['clan'])) {
            $req6546566 = mysql_query("SELECT `emblema` FROM `clan` WHERE `lider` = '$ud[clan]' LIMIT 1");
            $wh = mysql_fetch_array($req6546566);
            if (!empty($wh['emblema'])) {
                $pic = '<img src="/pic/clan/' . $wh['emblema'] . '" alt="cl"/> ';
            }
        }

        $silka = ($udata['prava'] >= 2) ? ' <a href="/chat.php?mod=del_post&amp;p=' . $dsa['id'] . '" style="color:#f87171;">[×]</a>' : '';

        if ($ud['dostup'] > 4) {
            $nick_disp = str2gradient($nickas, "f11717", "ffff00");
        } elseif ($ud['dostup'] == 4) {
            $nick_disp = str2gradient($nickas, "ffa500", "21f117");
        } elseif ($ud['dostup'] == 2 || $ud['dostup'] == 3) {
            $nick_disp = str2gradient($nickas, "547ef4", "547ef4");
        } else {
            $req222 = mysql_query("SELECT * FROM `color_akk` WHERE `usr` = '$nickas' LIMIT 1");
            if (mysql_num_rows($req222) == 1) {
                $colors = mysql_fetch_array($req222);
                $nick_disp = '<span style="color:#' . htmlspecialchars($colors['color']) . ';">' . htmlspecialchars($nickas) . '</span>';
            } else {
                $nick_disp = htmlspecialchars($nickas);
            }
        }

        echo '<div class="chat2-msg">';
        echo '<span style="color:var(--text-muted);font-size:11px;">' . $time . '</span> · ' . $pic;
        echo '<a href="search.php?nick=' . urlencode($nickas) . '&amp;go=go"><b>' . $nick_disp . '</b></a> ';
        echo '<a href="chat.php?otv=' . urlencode($nickas) . '" title="Ответить" style="font-size:11px;color:var(--text-muted);">[отв]</a>' . $silka;
        echo '<div style="margin-top:2px;color:var(--text-main);">' . $koment . '</div>';
        echo '</div>';
    }
    echo '</div>';

    if ($udata['prava'] >= 2) {
        echo '<div style="margin-top:8px;"><a href="/chat.php?mod=trinti" style="color:#f87171;font-size:12px;">Удалить все сообщения</a></div>';
    }

    echo '<div style="display:flex;justify-content:space-between;margin-top:8px;font-size:12px;color:var(--text-muted);">';
    if (!empty($_GET['page']) && $_GET['page'] > 0) {
        $back = intval($_GET['page']) - 1;
        echo '<a href="/chat.php?page=' . $back . '">← Назад</a>';
    } else {
        echo '<span>← Назад</span>';
    }
    echo '<a href="/chat.php?">Открыть весь чат</a>';
    if (empty($_GET['page']) || $_GET['page'] < $puslap) {
        $next = (!empty($_GET['page']) ? intval($_GET['page']) : 0) + 1;
        echo '<a href="/chat.php?page=' . $next . '">Далее →</a>';
    } else {
        echo '<span>Далее →</span>';
    }
    echo '</div>';
}

echo '</div>';
?>