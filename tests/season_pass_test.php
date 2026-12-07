<?php
define('PROTECTOR', 1);
require __DIR__.'/../inc/season_pass.php';
function season_check($ok, $message) { if (!$ok) { echo 'FAIL: '.$message."\n"; exit(1); } }
$bonusRows = array(); $settingsRows = array(); $shopItem = array('name'=>'Test sword','tip'=>'weapon','tip2'=>'me4','patt'=>10,'matt'=>0,'pdef'=>0,'mdef'=>0,'time'=>0,'nlvl'=>0,'soul'=>0,'spirit'=>0); $bonusFail = false;
$mask = 0; $money = 0; $coins = 0; $experience = 0; $affected = 0; $fail_money = false; $sync_fail = false; $score = 2900; $gender = 'm'; $claim = false; $items = array(); $fail_at = -1; $queries = array();
function mysql_real_escape_string($s) { return addslashes($s); }
function mysql_affected_rows() { return $GLOBALS['affected']; }
class SeasonRows { public $rows; function __construct($rows) { $this->rows=$rows; } }
function mysql_num_rows($r) { return $r instanceof SeasonRows ? count($r->rows) : (isset($r['rows']) ? count($r['rows']) : 0); }
function mysql_fetch_assoc($r) { if ($r instanceof SeasonRows) return array_shift($r->rows); return empty($r['rows']) ? false : $r['rows'][0]; }
function mysql_query($sql) {
    global $score, $gender, $claim, $items, $fail_at, $queries, $sync_fail, $mask, $money, $coins, $experience, $affected, $fail_money, $bonusRows, $settingsRows, $shopItem, $bonusFail;
    $queries[] = $sql;
    if (strpos($sql, 'SELECT `level`,`money`,`coin`,`exp`,`item_id`') === 0) return new SeasonRows(array_values($settingsRows));
    if (strpos($sql, 'SELECT `level`,`item_data`,`delivered`') === 0) return new SeasonRows(array_values($bonusRows));
    if (strpos($sql, 'SELECT `name`,`tip`,`tip2`') === 0) return array('rows'=>array($shopItem));
    if (strpos($sql, 'SELECT `id` FROM `shop`') === 0) return array('rows'=>array(array('id'=>123)));
    if (strpos($sql, 'SELECT `usr` FROM `users`') === 0) return array('rows'=>array(array('usr'=>'Hero')));
    if (strpos($sql, 'INSERT IGNORE INTO `season_bonus_claims`') === 0) {
        preg_match("/VALUES \('winter-1',4,([0-9]+),'((?:\\\\.|[^'])*)',0\)/",$sql,$m);
        if (!$m) throw new Exception('Invalid bonus SQL: '.$sql);
        $level=(int)$m[1]; if (!isset($bonusRows[$level])) $bonusRows[$level]=array('level'=>$level,'item_data'=>stripslashes($m[2]),'delivered'=>0); return true;
    }
    if (strpos($sql, 'UPDATE `season_bonus_claims`') === 0) {
        if ($bonusFail) return false;
        preg_match('/`level`=([0-9]+)/',$sql,$m); $bonusRows[(int)$m[1]]['delivered']=1; return true;
    }
    if (strpos($sql, 'INSERT IGNORE INTO `season_tasks`') === 0 && $sync_fail) return false;
    if (strpos($sql, 'SELECT `season_winter1_rewards`') === 0) return array('rows'=>array(array('season_winter1_rewards'=>$mask)));
    if (strpos($sql, 'UPDATE `users` SET `money`=') === 0) {
        if ($fail_money) return false;
        preg_match('/`money`=`money`\+([0-9]+), `almaz`=`almaz`\+([0-9]+), `exp`=COALESCE\(`exp`,0\)\+([0-9]+), `season_winter1_rewards`=`season_winter1_rewards` \| ([0-9]+)/', $sql, $m);
        if (!$m) throw new Exception('Unexpected update: '.$sql);
        $bit=(int)$m[4]; $affected=0;
        if (!($mask & $bit)) { $mask |= $bit; $money += (int)$m[1]; $coins += (int)$m[2]; $experience += (int)$m[3]; $affected=1; }
        return true;
    }
    if (strpos($sql, 'SELECT GET_LOCK') === 0) return array('rows'=>array(array('acquired'=>1)));
    if (strpos($sql, 'SHOW COLUMNS') === 0 || strpos($sql, 'SHOW INDEX') === 0) return array('rows'=>array(array('ok'=>1)));
    if (strpos($sql, 'SELECT COALESCE') === 0) return array('rows'=>array(array('points'=>$score)));
    if (strpos($sql, 'SELECT `usr`,`pol`') === 0) return array('rows'=>array(array('usr'=>'Hero', 'pol'=>$gender)));
    if (strpos($sql, 'SELECT `gender`,`delivered`') === 0) return array('rows'=>$claim ? array($claim) : array());
    if (strpos($sql, 'INSERT IGNORE INTO `season_claims`') === 0) { if (!$claim) $claim = array('gender'=>$gender, 'delivered'=>0); return true; }
    if (strpos($sql, 'SELECT `id` FROM `item` WHERE `season_award`') === 0) {
        preg_match("/season_award`='([^']+)'/", $sql, $m);
        return array('rows'=>isset($items[$m[1]]) ? array(array('id'=>1)) : array());
    }
    if (strpos($sql, 'INSERT INTO `item`') === 0) {
        if (count($items) === $fail_at) return false;
        preg_match("/'(season-(?:bonus-)?[0-9a-f]+)'\)$/", $sql, $m);
        $items[$m[1]] = $sql; return true;
    }
    if (strpos($sql, 'UPDATE `season_claims` SET `delivered`') === 0) { preg_match('/\| ([0-9]+)/', $sql, $m); $claim['delivered'] |= (int)$m[1]; return true; }
    return true;
}
season_check(season_level(0) === 1 && season_level(99) === 1 && season_level(100) === 2 && season_level(2900) === 30 && season_level(999999) === 30, 'level boundaries');
season_check(count(season_kit('m')) === 5 && count(season_kit('w')) === 5 && season_kit('x') === array(), 'gender kits');
season_check(strpos(season_kit('m')[0][1], 'Деда Мороза') !== false && strpos(season_kit('w')[0][1], 'Снегурочки') !== false, 'names');
$kit = season_kit('m'); $pdef = 0; $mdef = 0;
foreach ($kit as $part) { $pdef += $part[2]; $mdef += $part[3]; }
season_check($pdef === 310 && $mdef === 20, 'kit stats');
season_check(season_init() && season_sync(4), 'initialization and synchronization');
season_check(!preg_grep('/^CREATE TABLE/', $queries), 'existing tables do not require CREATE');
season_check((bool)preg_grep('/v\.`usr` COLLATE utf8_unicode_ci/', $queries), 'compatible user collation');
$sync_fail = true; season_check(!season_sync(4) && $GLOBALS['season_error_stage'] === 'sync', 'sync failure reported'); $sync_fail = false;
season_check(season_reward_schema(), 'reward schema');
for ($i=1; $i<=30; $i++) { $r=season_level_reward($i); season_check($r['money']>0 && $r['coin']>0 && $r['exp']>0, 'each level has currencies and experience'); }
season_check(season_level_reward(0)===false && season_level_reward(31)===false, 'invalid reward levels');
$score=0; season_check(!season_claim(4,2)['ok'] && $mask===0, 'locked level cannot be claimed');
season_check(season_claim(4,1)['ok'] && $money===10000 && $coins===1 && $experience===5000, 'starting level reward');
season_check(!season_claim(4,1)['ok'] && $money===10000, 'no duplicate currency');
$score=2900; $gender='w'; $fail_at=0;
season_check(!season_claim(4,6)['ok'] && ($mask & (1 << 5)) && $money===70000, 'currency retained if item fails');
$fail_at=-1; $gender='m'; season_check(season_claim(4,6)['ok'] && count($items)===1 && $claim['gender']==='w' && $money===70000, 'retry item without duplicate currency');
season_check(!season_claim(4,6)['ok'] && count($items)===1, 'completed reward cannot be claimed twice');
foreach (array(12,18,24,30) as $level) season_check(season_claim(4,$level)['ok'], 'other kit pieces');
season_check(count($items)===5 && $claim['delivered']===31, 'complete kit');
$claim=array('gender'=>'w','delivered'=>31); $items=array(); $mask=0; $bonusRows=array();
season_check(season_claim(4,30)['ok'] && count($items)===0, 'existing complete kit is not duplicated');
$settingsRows[2]=array('level'=>2,'money'=>1234,'coin'=>7,'exp'=>55,'item_id'=>123);
$bonusFail=true; $beforeMoney=$money; $beforeCoins=$coins; $beforeExp=$experience;
season_check(!season_claim(4,2)['ok'] && ($mask & 2) && count($items)===1, 'bonus failure keeps currency paid and item retryable');
season_check($money===$beforeMoney+1234 && $coins===$beforeCoins+7 && $experience===$beforeExp+55, 'configured amounts actually paid');
$paidMoney=$money; $settingsRows[2]['item_id']=0; $bonusFail=false;
season_check(season_claim(4,2)['ok'] && $money===$paidMoney && count($items)===1 && $bonusRows[2]['delivered']===1, 'bonus snapshot survives config change and retry');
season_check(!season_claim(4,2)['ok'] && count($items)===1, 'bonus cannot duplicate');
$settingsRows[30]=array('level'=>30,'money'=>1,'coin'=>1,'exp'=>1,'item_id'=>123);
season_check(!season_claim(4,30)['ok'] && count($items)===1, 'new extra item is not granted retroactively');
$old=$mask; $fail_money=true; season_check(!season_claim(4,3)['ok'] && $mask===$old, 'failed currency update is not marked');
echo "Season pass tests passed\n";
