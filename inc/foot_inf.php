<?php
defined('PROTECTOR') or die('Error: restricted access');

echo '<footer class="app-footer">';

if (!empty($udata['site'])) {
    $u = explode('.', $udata['site']);
    if (file_exists($path . 'site/' . $u[0] . '.php')) {
        include($path . 'site/' . $u[0] . '.php');
    }
} elseif (isset($_SESSION['site'])) {
    echo '<div style="margin-bottom:6px;"><a href="http://' . htmlspecialchars($site) . '">Партнёр: ' . htmlspecialchars($site) . '</a></div>';
}

if ($user_id !== 0) {
    $taim = 150;
    $timeout = time() - $taim;
    $online = @mysql_num_rows(mysql_query("SELECT * FROM online WHERE laikas > '$timeout'"));
    echo '<div class="footer-links">';
    echo '<a href="/faq.php?">Помощь</a>';
    echo '<a href="/tiket.php?">Поддержка</a>';
    echo '<a href="/rules.php?">Правила</a>';
    echo '<a href="/online.php?">Онлайн: <b>' . intval($online) . '</b></a>';
    echo '<a href="/search.php?nick=Ultimate&amp;go=go">Создатель</a>';
    echo '</div>';
}

$times = date("H:i:s");
$date = date("d.m.Y");
$Y_god = date("Y");
$host_lbl = !empty($_SERVER['HTTP_HOST']) ? htmlspecialchars($_SERVER['HTTP_HOST']) : 'miniage';

echo '<div>' . $times . ' · ' . $date . '</div>';
echo '<div style="margin-top:4px;font-size:11px;opacity:0.75;">© ' . $host_lbl . ', ' . $Y_god . '</div>';
echo '</footer>' . "\n";
echo '</div>' . "\n";
?>