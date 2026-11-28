<?php
echo '<div class="lx-foot"><span style="text-align:center;">';

//----------низ ссылка обратная-----------
if (!empty($udata['site'])) {
    $u = explode('.', $udata['site']);
    if (is_file($path . 'site/' . $u[0] . '.php')) {
        include($path . 'site/' . $u[0] . '.php');
    }
} else {
    if (isset($_SESSION['site'])) {
        echo '<p><a href="http://' . htmlspecialchars((string)$_SESSION['site'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">Главная ' . htmlspecialchars((string)$_SESSION['site'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</a></p>';
    }
}
//----------------------------------------

if ($user_id !== 0) {
    echo '<small><div align="center"><a href="/search.php?nick=Ultimate&amp;go=go"><span style="color:#af9878;">Создатель</span></a></div>';
    echo '<p><a href="/faq.php?"><span style="color:#af9878;">Помощь</span></a> | <a href="/tiket.php?"><span style="color:#af9878;">Служба поддержки</span></a> | <a href="/rules.php?"><span style="color:#af9878;">Правила</span></a>';

    $taim = 150;
    $date = time();
    $timeout = $date - $taim;
    $online = mysql_num_rows(mysql_query("SELECT * FROM online WHERE laikas > '$timeout'"));
    echo '<br/><a href="/online.php?"><span style="color:#af9878;"><b>Online: ' . (int)$online . '</b></span></a></p></small>';
}

$times = date("H:i:s");
$date = date("d.m.Y");
$Y_god = date("Y");

echo '<center><span style="color:#af9878;">' . $times . ' | ' . $date . '</span></center>';
echo '</span><div align="center"><span style="color:#af9878;font-size:10px;"><br/>© <a href="http://LIN2.LOL" style="color:#d6b27c;">LIN2.LOL</a>, ' . $Y_god . '<br/><br/></span></div></div>';
?>
