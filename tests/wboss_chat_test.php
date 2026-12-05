<?php
define('PROTECTOR', 1);
$path = '/nonexistent/'; $queries = array(); $affected = 1; $fail_update = false; $fail_message = false;
class BossResult { public $row; function __construct($row) { $this->row = $row; } }
function mysql_real_escape_string($s) { return addslashes($s); }
function mysql_affected_rows() { return $GLOBALS['affected']; }
function mysql_error() { return 'test error'; }
function mysql_fetch_array($r) { return $r instanceof BossResult ? $r->row : false; }
function mysql_fetch_assoc($r) { return $r instanceof BossResult ? $r->row : false; }
function mysql_query($q) {
    $GLOBALS['queries'][] = $q;
    if (strpos($q, 'UPDATE `wboss` SET `hp` = `hpall`') === 0) return !$GLOBALS['fail_update'];
    if (strpos($q, 'INSERT INTO `komentarai`') === 0) return !$GLOBALS['fail_message'];
    if (strpos($q, 'SELECT COUNT(*)') === 0) return new BossResult(array('n'=>1));
    if (strpos($q, 'SELECT * FROM `wboss`') === 0) return new BossResult(array('id'=>1,'name'=>'Тест','status'=>'on','hp'=>100));
    return true;
}
function boss_check($condition, $message) { if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
require __DIR__.'/../inc/wboss.php';
$b = array('id'=>1,'name'=>'Дракон &lt;script&gt;','status'=>'off','sled'=>time()-1);
boss_check(wboss_prizvat($b), 'successful spawn');
$posts = array_values(array_filter($queries, function ($q) { return strpos($q, 'INSERT INTO `komentarai`') === 0; }));
boss_check(count($posts) === 1 && strpos($posts[0], 'возродился') !== false && strpos($posts[0], 'chat-boss-event') !== false, 'one system announcement');
boss_check(strpos($posts[0], '&lt;script&gt;') !== false && strpos($posts[0], '<script>') === false, 'boss name escaped');
$queries = array(); $affected = 0;
boss_check(!wboss_prizvat($b), 'already active not spawned');
boss_check(count(array_filter($queries, function ($q) { return strpos($q, 'INSERT INTO `komentarai`') === 0; })) === 0, 'no duplicate announcement');
$queries = array(); $affected = -1; $fail_update = true;
boss_check(!wboss_prizvat($b) && count($queries) === 1, 'failed update not announced');
$queries = array(); $affected = 1; $fail_update = false;
$b = array('id'=>1,'name'=>'Тест','status'=>'off','sled'=>time()+100);
wboss_takt($b); boss_check(count($queries) === 0, 'no early spawn');
$b['sled'] = time()-1; wboss_takt($b);
boss_check(count(array_filter($queries, function ($q) { return strpos($q, 'INSERT INTO `komentarai`') === 0; })) === 1, 'scheduled spawn announced');
echo "World boss announcement tests passed\n";
