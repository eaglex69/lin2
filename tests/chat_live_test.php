<?php
define('PROTECTOR', 1);
function smaily($x) { return $x; }
require __DIR__.'/../inc/chat_live.php';
function live_check($condition, $message) { if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
$rows = array(array('id'=>5, 'nick'=>'<Alice>', 'time'=>'12:00', 'komentaras'=>'Привет &lt;script&gt;alert(1)&lt;/script&gt;<br />строка', 'color'=>'#ff00ff', 'dostup'=>0, 'emblema'=>'../x.png'));
$html = chat_live_render($rows, 0);
live_check(strpos($html, '&lt;Alice&gt;') !== false && strpos($html, 'data-chat-reply="&lt;Alice&gt;"') !== false, 'name escaping');
live_check(strpos($html, '&lt;script&gt;') !== false && strpos($html, '<script>') === false, 'message escaping');
live_check(strpos($html, '<br') !== false && strpos($html, '#ff00ff') !== false, 'line break and color');
live_check(strpos($html, '../x.png') === false && strpos($html, 'mod=del_post') === false, 'emblem path and moderator privilege');
$html = chat_live_render($rows, 2);
live_check(strpos($html, 'mod=del_post&amp;p=5') !== false, 'moderator link');
live_check(strpos(chat_live_render(array(), 0), 'Сообщений пока нет') !== false, 'empty list');
echo "Chat live render tests passed\n";
