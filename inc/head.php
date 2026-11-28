<?php
defined('PROTECTOR') or die('Error: restricted access');

$path2 = '';
$req = mysql_query("SELECT * FROM `mesto` WHERE `usr` = '$log' LIMIT 1");
$mestouser = mysql_fetch_assoc($req);

if (empty($header)) {
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Content-type: text/html; charset=UTF-8');

    $page_title = !empty($textl) ? htmlspecialchars($textl, ENT_QUOTES, 'UTF-8') . ' — Miniage' : 'Miniage';
    if (!empty($log)) {
        $page_title = (!empty($textl) ? htmlspecialchars($textl, ENT_QUOTES, 'UTF-8') . ' | ' : '') . htmlspecialchars($log, ENT_QUOTES, 'UTF-8') . ' — Miniage';
    }

    echo '<!DOCTYPE html>' . "\n";
    echo '<html lang="ru">' . "\n";
    echo '<head>' . "\n";
    echo '<meta charset="utf-8" />' . "\n";
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />' . "\n";
    echo '<meta name="theme-color" content="#101521" />' . "\n";
    echo '<meta name="description" content="Miniage — мобильная MMORPG во вселенной Lineage: города, осады замков, PvP, кланы и приключения." />' . "\n";
    echo '<title>' . $page_title . '</title>' . "\n";
    echo '<link rel="stylesheet" href="/theme/osn.css?v=3" type="text/css" />' . "\n";
    echo '</head>' . "\n";
    echo '<body>' . "\n";

    $home_href = ($user_id == '1' && !empty($active)) ? '/to_gorod.php?' : '/index.php';
    $taim_hdr = 150;
    $timeout_hdr = time() - $taim_hdr;
    $online_hdr = @mysql_num_rows(mysql_query("SELECT `usr` FROM `online` WHERE `laikas` > '$timeout_hdr'"));

    echo '<div class="app-shell">' . "\n";
    echo '  <header class="app-header">' . "\n";
    echo '    <a class="brand-link" href="' . $home_href . '">' . "\n";
    echo '      <span class="brand-crest" aria-hidden="true">' . "\n";
    echo '        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3 6 6 1-4.5 4.2 1.2 6.3L12 16.5 6.3 19.5l1.2-6.3L3 9l6-1z"/></svg>' . "\n";
    echo '      </span>' . "\n";
    echo '      <span>MINIAGE</span>' . "\n";
    echo '      <span class="brand-sub">L2</span>' . "\n";
    echo '    </a>' . "\n";
    echo '    <div class="header-right">' . "\n";
    if ($user_id == '1' && !empty($active)) {
        echo '      <a class="header-pill" href="/online.php?" title="Игроки онлайн"><span class="online-dot"></span><span>' . intval($online_hdr) . '</span></a>' . "\n";
        echo '      <a class="header-pill" href="/office.php" title="Личный кабинет">Кабинет</a>' . "\n";
    } else {
        echo '      <a class="header-pill" href="/index.php?mod=online"><span class="online-dot"></span><span>Онлайн: ' . intval($online_hdr) . '</span></a>' . "\n";
    }
    echo '    </div>' . "\n";
    echo '  </header>' . "\n";
    echo '  <main class="app-content">' . "\n";
}
?>