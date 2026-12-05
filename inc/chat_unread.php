<?php
defined('PROTECTOR') or die('Error: restricted access');

/* Per-character cursor in the public chat. Existing installations create the
   table on demand; a first visit to the game starts at the current message. */
function chat_unread_cursor($usr) {
    if ($usr === '') { return false; }
    $u = mysql_real_escape_string($usr);
    $r = mysql_query("SELECT `last_id` FROM `chat_read` WHERE `usr`='$u' LIMIT 1");
    if (!$r) {
        if (!mysql_query("CREATE TABLE IF NOT EXISTS `chat_read` (`usr` varchar(30) NOT NULL, `last_id` bigint unsigned NOT NULL DEFAULT 0, PRIMARY KEY (`usr`)) ENGINE=MyISAM DEFAULT CHARSET=utf8")) { return false; }
        $r = mysql_query("SELECT `last_id` FROM `chat_read` WHERE `usr`='$u' LIMIT 1");
        if (!$r) { return false; }
    }
    $row = mysql_fetch_assoc($r);
    if ($row) { return max(0, (int)$row['last_id']); }
    // INSERT IGNORE avoids overwriting a cursor set by another browser tab.
    $latest = mysql_fetch_assoc(mysql_query("SELECT COALESCE(MAX(`id`),0) AS `last_id` FROM `komentarai`"));
    if (!$latest) { return false; }
    $id = max(0, (int)$latest['last_id']);
    if (!mysql_query("INSERT IGNORE INTO `chat_read` (`usr`,`last_id`) VALUES ('$u','$id')")) { return false; }
    $row = mysql_fetch_assoc(mysql_query("SELECT `last_id` FROM `chat_read` WHERE `usr`='$u' LIMIT 1"));
    return $row ? max(0, (int)$row['last_id']) : false;
}

/* Mark only messages actually returned to the viewer, not newer arrivals. */
function chat_unread_mark_through($usr, $id) {
    if ($usr === '' || (int)$id <= 0 || chat_unread_cursor($usr) === false) return;
    $u = mysql_real_escape_string($usr); $id = (int)$id;
    mysql_query("UPDATE `chat_read` SET `last_id`=GREATEST(`last_id`,'$id') WHERE `usr`='$u'");
}

function chat_unread_mark_read($usr) {
    if ($usr === '') { return; }
    $cursor = chat_unread_cursor($usr);
    if ($cursor === false) { return; }
    $latest = mysql_fetch_assoc(mysql_query("SELECT COALESCE(MAX(`id`),0) AS `last_id` FROM `komentarai`"));
    if (!$latest) { return; }
    $id = max(0, (int)$latest['last_id']);
    $u = mysql_real_escape_string($usr);
    mysql_query("UPDATE `chat_read` SET `last_id`=GREATEST(`last_id`,'$id') WHERE `usr`='$u'");
}

function chat_has_unread($usr) {
    if ($usr === '') { return false; }
    $u = mysql_real_escape_string($usr);
    $cursor = chat_unread_cursor($usr);
    if ($cursor !== false) {
        // The sender is already looking at their own message; do not notify them.
        $r = mysql_query("SELECT `id` FROM `komentarai` WHERE `id` > '$cursor' AND `nick` != '$u' ORDER BY `id` DESC LIMIT 1");
        if ($r && mysql_num_rows($r) > 0) { return true; }
    }
    // Keep existing direct-reply notifications working.
    $r = mysql_query("SELECT `usr` FROM `chat_otv` WHERE `usr`='$u' LIMIT 1");
    return $r && mysql_num_rows($r) > 0;
}

/* The normal server render also works without JavaScript. */
function chat_unread_poll_script() {
    echo '<script>(function(){if(!window.fetch)return;function check(){if(document.hidden)return;fetch("/chat_unread.php",{credentials:"same-origin",cache:"no-store"}).then(function(r){if(!r.ok)throw 0;return r.json();}).then(function(d){var e=document.getElementById("chat-unread-dot");if(e)e.style.display=d.unread?"":"none";}).catch(function(){});}setInterval(check,30000);document.addEventListener("visibilitychange",function(){if(!document.hidden)check();});})();</script>';
}
