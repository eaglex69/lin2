<?php
define('PROTECTOR', 1);
require __DIR__.'/../inc/clan_progress.php';
$state = array('id'=>42, 'lvl'=>0, 'exp'=>500000, 'point'=>7, 'lider'=>'Test');
$affected = 0; $queries = array(); $fail_update = false; $simulate_race = false;
class ClanTestResult { public $row; function __construct($r) { $this->row = $r; } }
function mysql_query($sql) {
    global $state, $affected, $queries, $fail_update, $simulate_race;
    $queries[] = $sql;
    if (preg_match('/^UPDATE `clan` SET `lvl`=1 WHERE `id`=([0-9]+) AND `lvl`<1 LIMIT 1$/', $sql, $m)) {
        if ($fail_update) return false;
        $affected=0;
        if ($state['id']==(int)$m[1] && $state['lvl']<1) { $state['lvl']=1; $affected=1; }
        return true;
    }
    if (preg_match('/^UPDATE `clan` SET `lvl`=`lvl`\+1, `point`=COALESCE\(`point`,0\)\+([0-9]+) WHERE `id`=([0-9]+) AND `lvl`=([0-9]+) AND `exp` >= ([0-9]+) LIMIT 1$/', $sql, $m)) {
        if ($fail_update) return false;
        if ($simulate_race) { $state['lvl']++; $state['point']+=(int)$m[1]; $simulate_race = false; $affected=0; return true; }
        $affected=0;
        if ($state['id']==(int)$m[2] && $state['lvl']==(int)$m[3] && $state['exp']>=(int)$m[4]) { $state['lvl']++; $state['point']+=(int)$m[1]; $affected=1; }
        return true;
    }
    if (strpos($sql, 'SELECT * FROM `clan` WHERE `id`=') === 0) return new ClanTestResult($state);
    throw new Exception('Unexpected query: '.$sql);
}
function mysql_affected_rows() { return $GLOBALS['affected']; }
function mysql_fetch_assoc($r) { return $r->row; }
function clan_check($ok, $message) { if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
clan_check(clan_level_threshold(0) === 50000 && clan_level_threshold(1) === 150000 && clan_level_threshold(9) === 2750000 && clan_level_threshold(20) === 11550000 && clan_level_threshold(21) === null, 'new thresholds');
clan_check(clan_level_percent(0, 25000) === 50.0 && clan_level_percent(1, 75000) === 50.0, 'progress within each level');
clan_check(clan_level_percent(1, 0) === 0.0 && clan_level_percent(1, 500000) === 100.0 && clan_level_percent(21, 0) === 100, 'progress bounds and maximum');
$clan = $state; clan_check(clan_level_sync($clan), 'multi level sync');
clan_check($clan['lvl']===4 && $clan['point']===25 && $clan['exp']===500000, 'all levels and points with XP retained');
$count = count($queries); clan_check(clan_level_sync($clan) && count($queries)===$count && $state['point']===25, 'idempotent refresh');
$state = array('id'=>42,'lvl'=>0,'exp'=>150000,'point'=>0,'lider'=>'Test'); $clan=$state; $simulate_race=true; $state['lvl']=1; $clan=$state;
clan_check(clan_level_sync($clan) && $state['lvl']===2 && $state['point']===4, 'concurrent promotion awards points once');
$state = array('id'=>42,'lvl'=>10,'exp'=>11550000,'point'=>40,'lider'=>'Test'); $clan=$state;
clan_check(clan_level_sync($clan) && $clan['lvl']===21 && $clan['point']===40+352, 'existing clan receives missed level points');
$state = array('id'=>42,'lvl'=>0,'exp'=>50000,'point'=>9,'lider'=>'Test'); $clan=$state; $fail_update=true;
clan_check(!clan_level_sync($clan) && $clan['lvl']===0 && $clan['point']===9, 'database failure does not fabricate levels');
$state = array('id'=>42,'lvl'=>0,'exp'=>0,'point'=>0,'lider'=>'Test'); $clan=$state; $fail_update=false;
clan_check(clan_level_sync($clan) && $clan['lvl']===1 && $clan['point']===0, 'legacy zero level gets free starting level');
$home = file_get_contents(__DIR__.'/../home.php');
clan_check(strpos($home, "`lvl` = 1") !== false && strpos($home, 'mod=toclan&amp;player=') !== false, 'new clans start at one and players can be selected');
$reward = file_get_contents(__DIR__.'/../inc/boi_nagrada.php');
clan_check(strpos($reward, '`exp`=COALESCE(`exp`,0)+$clan_gain') !== false, 'concurrent clan XP increment');
echo "Clan progress tests passed\n";
