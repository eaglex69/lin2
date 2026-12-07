<?php
/* php tests/arena_bots_test.php: legacy-table migration without a server */
define('PROTECTOR', 1);
$rows = array(array('id'=>1,'name'=>'first','hp'=>70), array('id'=>0,'name'=>'novice','hp'=>20), array('id'=>0,'name'=>'apprentice','hp'=>30), array('id'=>1,'name'=>'duplicate','hp'=>40));
$auto = false; $unique = false; $affected = 0;
class BotTestResult { public $rows; function __construct($r) { $this->rows=$r; } }
function mysql_query($q) {
    global $rows,$auto,$unique,$affected;
    if (strpos($q, 'SHOW COLUMNS') === 0) return new BotTestResult(array(array('Extra'=>$auto?'auto_increment':'')));
    if (strpos($q, 'SHOW INDEX') === 0) return new BotTestResult($unique ? array(array('Column_name'=>'id')) : array());
    if (strpos($q, 'SELECT GET_LOCK') === 0) return new BotTestResult(array(array('locked'=>1)));
    if (strpos($q, 'SELECT RELEASE_LOCK') === 0) return new BotTestResult(array());
    if (strpos($q, 'SELECT MAX') === 0) return new BotTestResult(array(array('max_id'=>max(array_column($rows,'id')))));
    if (strpos($q, 'SELECT `id`, COUNT') === 0) {
        $counts=array(); foreach ($rows as $r) { $id=$r['id']; $counts[$id]=isset($counts[$id])?$counts[$id]+1:1; }
        $groups=array(); foreach ($counts as $id=>$count) if ($id<=0 || $count>1) $groups[]=array('id'=>$id,'cnt'=>$count);
        return new BotTestResult($groups);
    }
    if (preg_match("/UPDATE `arena_bots` SET `id`='([0-9]+)' WHERE `id`='(-?[0-9]+)' LIMIT 1/",$q,$m)) {
        $affected=0; foreach ($rows as &$r) { if ($r['id']==(int)$m[2]) { $r['id']=(int)$m[1]; $affected=1; break; } } return true;
    }
    if (strpos($q, 'ALTER TABLE') === 0) { $auto=true; $unique=true; return true; }
    throw new Exception('Unexpected SQL: '.$q);
}
function mysql_fetch_assoc($r) { return count($r->rows) ? array_shift($r->rows) : false; }
function mysql_num_rows($r) { return count($r->rows); }
function mysql_affected_rows() { global $affected; return $affected; }
require dirname(__DIR__).'/inc/arena_bots.php';
if (!arena_bots_fix_ids()) { throw new Exception('migration failed'); }
$ids = array_column($rows,'id');
if (count(array_unique($ids))!==4 || min($ids)<=0 || !$auto || !$unique) throw new Exception('bad IDs');
foreach ($rows as $r) { if (!in_array($r['name'],array('first','novice','apprentice','duplicate')) || $r['hp']<=0) throw new Exception('lost data'); }
if (!arena_bots_fix_ids()) throw new Exception('repeat migration failed');
echo "Arena bot migration tests passed\n";
