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
$boss = array('id'=>9, 'nick'=>'Система', 'time'=>'12:00', 'komentaras'=>'<span class="chat-boss-event">Мировой босс &lt;script&gt; возродился!</span>');
$boss_html = chat_live_render(array($boss), 0);
live_check(strpos($boss_html, 'chat-live__text chat-boss-event') !== false && strpos($boss_html, '&lt;script&gt;') !== false, 'system boss event red and safely escaped');
$boss['nick'] = 'Игрок';
live_check(strpos(chat_live_render(array($boss), 0), 'chat-live__text chat-boss-event') === false, 'players cannot impersonate boss messages');
$boss['nick'] = 'Система'; $boss['komentaras'] = '&lt;span class=&quot;chat-boss-event&quot;&gt;test&lt;/span&gt;';
live_check(strpos(chat_live_render(array($boss), 0), 'chat-live__text chat-boss-event') === false, 'escaped user markup is not a boss event');
$santa = array('id'=>10,'nick'=>'Система','time'=>'12:00','komentaras'=>'<span class="chat-santa-event">Игрок &lt;script&gt; победил Деда Мороза!</span>');
$rendered=chat_live_render(array($santa),0);
live_check(strpos($rendered,'chat-live__text chat-santa-event')!==false && strpos($rendered,'&lt;script&gt;')!==false && strpos($rendered,'<script>')===false,'santa message green and escaped');
$santa['nick']='Игрок'; live_check(strpos(chat_live_render(array($santa),0),'chat-live__text chat-santa-event')===false,'only system messages are green');
echo "Chat live render tests passed\n";
