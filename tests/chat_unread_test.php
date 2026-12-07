<?php
/* php tests/chat_unread_test.php -- in-memory database stub */
define('PROTECTOR', 1);
$exists=false; $cursors=array(); $messages=array(array('id'=>1,'nick'=>'old')); $mentions=array();
class ChatResult { public $rows; function __construct($rows) { $this->rows=$rows; } }
function mysql_real_escape_string($v) { return addslashes($v); }
function mysql_fetch_assoc($r) { return $r && count($r->rows) ? array_shift($r->rows) : false; }
function mysql_num_rows($r) { return count($r->rows); }
function mysql_query($q) {
    global $exists,$cursors,$messages,$mentions;
    if (strpos($q,'SELECT `last_id` FROM `chat_read`')===0) { if (!$exists) return false; preg_match("/`usr`='([^']+)'/",$q,$m); return new ChatResult(isset($cursors[$m[1]]) ? array(array('last_id'=>$cursors[$m[1]])) : array()); }
    if (strpos($q,'CREATE TABLE IF NOT EXISTS `chat_read`')===0) { $exists=true; return true; }
    if (strpos($q,'SELECT COALESCE(MAX')===0) { $max=0; foreach($messages as $m) $max=max($max,$m['id']); return new ChatResult(array(array('last_id'=>$max))); }
    if (preg_match("/INSERT IGNORE INTO `chat_read` .* VALUES \\('([^']+)','([0-9]+)'\\)/",$q,$m)) { if (!isset($cursors[$m[1]])) $cursors[$m[1]]=(int)$m[2]; return true; }
    if (preg_match("/UPDATE `chat_read` SET `last_id`=GREATEST\\(`last_id`,'([0-9]+)'\\) WHERE `usr`='([^']+)'/",$q,$m)) { $cursors[$m[2]]=max($cursors[$m[2]],(int)$m[1]); return true; }
    if (preg_match("/SELECT `id` FROM `komentarai` WHERE `id` > '([0-9]+)' AND `nick` != '([^']+)'/",$q,$m)) { foreach($messages as $r) if($r['id']>(int)$m[1] && $r['nick']!=$m[2]) return new ChatResult(array($r)); return new ChatResult(array()); }
    if (preg_match("/SELECT `usr` FROM `chat_otv` WHERE `usr`='([^']+)'/",$q,$m)) return new ChatResult(isset($mentions[$m[1]]) ? array(array('usr'=>$m[1])) : array());
    throw new Exception('Unexpected query: '.$q);
}
require dirname(__DIR__).'/inc/chat_unread.php';
function check_chat($ok,$name) { if (!$ok) throw new Exception($name); }
check_chat(!chat_has_unread('alice'),'first visit baseline');
$messages[]=array('id'=>2,'nick'=>'bob');
check_chat(chat_has_unread('alice'),'new message');
check_chat(!chat_has_unread('bob'),'other character baseline');
chat_unread_mark_read('alice');
check_chat(!chat_has_unread('alice'),'chat entered');
$messages[]=array('id'=>3,'nick'=>'alice');
check_chat(!chat_has_unread('alice'),'own message');
check_chat(chat_has_unread('bob'),'per-character tracking');
chat_unread_mark_read('bob');
check_chat(!chat_has_unread('bob'),'other character read');
$messages[]=array('id'=>4,'nick'=>'charlie'); $messages[]=array('id'=>5,'nick'=>'dave');
chat_unread_mark_through('bob', 4); check_chat(chat_has_unread('bob'), 'newer message remains unread after partial live fetch');
chat_unread_mark_through('bob', 5); check_chat(!chat_has_unread('bob'), 'displayed message marked read');
$mentions['bob']=true; check_chat(chat_has_unread('bob'),'legacy mention');
unset($mentions['bob']); check_chat(!chat_has_unread('bob'),'mention cleared');
echo "Chat unread tests passed\n";
