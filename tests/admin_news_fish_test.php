<?php
define('PROTECTOR', 1);
$queries = array(); $affected = 1; $fail_comment = false;
function mysql_query($sql) { global $queries, $fail_comment; $queries[] = $sql; return !($fail_comment && strpos($sql, '_kom`') !== false); }
function mysql_affected_rows() { global $affected; return $affected; }
require __DIR__.'/../inc/admin_news.php';
require __DIR__.'/../inc/fish_ui.php';
function check_it($condition, $message) { if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
check_it(admin_news_delete('game', '12') === 'Новость и её комментарии удалены.', 'game deletion');
check_it(strpos($queries[0], '`news`') !== false && strpos($queries[1], '`news_kom`') !== false, 'game tables');
$queries = array(); admin_news_delete('technical', '2');
check_it(strpos($queries[0], '`teh_news`') !== false && strpos($queries[1], '`teh_news_kom`') !== false, 'technical tables');
$queries = array(); admin_news_delete('game', '1 OR 1=1'); admin_news_delete('other', '1');
check_it(count($queries) === 0, 'invalid input rejected');
$affected = 0; admin_news_delete('game', '123'); check_it(count($queries) === 1, 'missing news avoids comment deletion');
$affected = 1; $fail_comment = true; check_it(strpos(admin_news_delete('game', '1'), 'комментарии удалить не удалось') !== false, 'comment failure reported');
$_SESSION = array(); $token = fish_ui_token(7);
check_it(!fish_ui_consume(7, $token, 'invalid'), 'invalid action rejected');
check_it(fish_ui_consume(7, $token, 'go'), 'valid action');
check_it(!fish_ui_consume(7, $token, 'go'), 'replay rejected');
check_it(!fish_ui_consume(8, fish_ui_token(7), 'go'), 'character isolation');
echo "admin news and fish token tests passed\n";
