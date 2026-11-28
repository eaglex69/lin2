<?php
/**
 * Мировой (Глобальный) Босс — логика спавна (раз в 3 часа), энергии ударов (30 ударов, +1 в 2 мин),
 * боя, распределения наград и верхнего уведомления для всех игроков.
 */

if (!function_exists('lin2_wb_ensure')) {

function lin2_wb_ensure()
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    mysql_query("CREATE TABLE IF NOT EXISTS `lin2_wb_state` (
  `id` int(11) NOT NULL DEFAULT '1',
  `boss_name` varchar(120) NOT NULL DEFAULT 'Глобальный Босс',
  `boss_hp` bigint(20) NOT NULL DEFAULT '30000000',
  `boss_max_hp` bigint(20) NOT NULL DEFAULT '30000000',
  `boss_atk` int(11) NOT NULL DEFAULT '1000',
  `spawn_interval_sec` int(11) NOT NULL DEFAULT '10800',
  `max_energy` int(11) NOT NULL DEFAULT '30',
  `regen_sec` int(11) NOT NULL DEFAULT '120',
  `status` varchar(16) NOT NULL DEFAULT 'alive',
  `cycle_id` int(11) NOT NULL DEFAULT '1',
  `spawned_at` int(11) NOT NULL DEFAULT '0',
  `next_spawn_at` int(11) NOT NULL DEFAULT '0',
  `last_killer` varchar(40) NOT NULL DEFAULT '',
  `hit_adena` bigint(20) NOT NULL DEFAULT '5000',
  `hit_exp` bigint(20) NOT NULL DEFAULT '1500',
  `kill_adena` bigint(20) NOT NULL DEFAULT '250000',
  `kill_exp` bigint(20) NOT NULL DEFAULT '50000',
  `kill_col` int(11) NOT NULL DEFAULT '10',
  `kill_gold` int(11) NOT NULL DEFAULT '1',
  `kill_votecoin` int(11) NOT NULL DEFAULT '0',
  `kill_item_shop_id` int(11) NOT NULL DEFAULT '0',
  `top1_adena` bigint(20) NOT NULL DEFAULT '500000',
  `top1_col` int(11) NOT NULL DEFAULT '25',
  `lasthit_col` int(11) NOT NULL DEFAULT '15',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8");

    mysql_query("CREATE TABLE IF NOT EXISTS `lin2_wb_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usr` varchar(40) NOT NULL DEFAULT '',
  `energy` int(11) NOT NULL DEFAULT '30',
  `energy_ts` int(11) NOT NULL DEFAULT '0',
  `cycle_id` int(11) NOT NULL DEFAULT '1',
  `cycle_dmg` bigint(20) NOT NULL DEFAULT '0',
  `cycle_hits` int(11) NOT NULL DEFAULT '0',
  `all_dmg` bigint(20) NOT NULL DEFAULT '0',
  `all_kills` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8 AUTO_INCREMENT=1");

    mysql_query("CREATE TABLE IF NOT EXISTS `lin2_wb_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cycle_id` int(11) NOT NULL DEFAULT '1',
  `usr` varchar(40) NOT NULL DEFAULT '',
  `dmg` bigint(20) NOT NULL DEFAULT '0',
  `boss_dmg` int(11) NOT NULL DEFAULT '0',
  `is_kill` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8 AUTO_INCREMENT=1");

    $q = mysql_query("SELECT `id` FROM `lin2_wb_state` WHERE `id` = '1' LIMIT 1");
    if (!$q || mysql_num_rows($q) === 0) {
        $now = time();
        mysql_query("INSERT INTO `lin2_wb_state` SET
            `id` = '1',
            `boss_name` = 'Глобальный Босс',
            `boss_hp` = '30000000',
            `boss_max_hp` = '30000000',
            `boss_atk` = '1000',
            `spawn_interval_sec` = '10800',
            `max_energy` = '30',
            `regen_sec` = '120',
            `status` = 'alive',
            `cycle_id` = '1',
            `spawned_at` = '$now',
            `next_spawn_at` = '0',
            `last_killer` = '',
            `hit_adena` = '5000',
            `hit_exp` = '1500',
            `kill_adena` = '250000',
            `kill_exp` = '50000',
            `kill_col` = '10',
            `kill_gold` = '1',
            `kill_votecoin` = '0',
            `kill_item_shop_id` = '0',
            `top1_adena` = '500000',
            `top1_col` = '25',
            `lasthit_col` = '15'");
    }
}

function lin2_wb_state()
{
    lin2_wb_ensure();
    $q = mysql_query("SELECT * FROM `lin2_wb_state` WHERE `id` = '1' LIMIT 1");
    if (!$q || mysql_num_rows($q) === 0) {
        return null;
    }
    $st = mysql_fetch_assoc($q);
    $now = time();

    // Автоматическое появление босса по таймеру (раз в 3 часа / настроенный интервал)
    if ($st['status'] !== 'alive' && (int)$st['next_spawn_at'] <= $now) {
        $newCycle = max(1, (int)$st['cycle_id']) + 1;
        $maxHp = max(1000, (int)$st['boss_max_hp']);
        mysql_query("UPDATE `lin2_wb_state` SET
            `status` = 'alive',
            `boss_hp` = '$maxHp',
            `cycle_id` = '$newCycle',
            `spawned_at` = '$now',
            `next_spawn_at` = '0'
            WHERE `id` = '1' LIMIT 1");
        $st['status'] = 'alive';
        $st['boss_hp'] = $maxHp;
        $st['cycle_id'] = $newCycle;
        $st['spawned_at'] = $now;
        $st['next_spawn_at'] = 0;
    }
    return $st;
}

function lin2_wb_short_num($n, $cyrK = false)
{
    $v = max(0, (float)$n);
    if ($v >= 1000000) {
        $s = number_format($v / 1000000, 1, '.', '');
        $s = preg_replace('~\.0$~', '', $s);
        return $s . ($cyrK ? ' М' : 'M');
    }
    if ($v >= 1000) {
        $s = number_format($v / 1000, 1, '.', '');
        $s = preg_replace('~\.0$~', '', $s);
        return $s . ($cyrK ? ' К' : 'K');
    }
    return (string)(int)round($v);
}

function lin2_wb_fmt_timer($sec)
{
    $sec = max(0, (int)$sec);
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    if ($h > 0) {
        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }
    return sprintf('%02d:%02d', $m, $s);
}

function lin2_wb_sync_user($usr, $st)
{
    lin2_wb_ensure();
    $uEsc = mysql_real_escape_string((string)$usr);
    $maxE = max(1, (int)$st['max_energy']);
    $regenSec = max(10, (int)$st['regen_sec']);
    $curCycle = max(1, (int)$st['cycle_id']);
    $now = time();

    $q = mysql_query("SELECT * FROM `lin2_wb_users` WHERE `usr` = '$uEsc' LIMIT 1");
    if (!$q || mysql_num_rows($q) === 0) {
        mysql_query("INSERT INTO `lin2_wb_users` SET
            `usr` = '$uEsc',
            `energy` = '$maxE',
            `energy_ts` = '$now',
            `cycle_id` = '$curCycle',
            `cycle_dmg` = '0',
            `cycle_hits` = '0',
            `all_dmg` = '0',
            `all_kills` = '0'");
        return array(
            'usr' => $usr,
            'energy' => $maxE,
            'max_energy' => $maxE,
            'regen_sec' => $regenSec,
            'next_in' => 0,
            'cycle_id' => $curCycle,
            'cycle_dmg' => 0,
            'cycle_hits' => 0,
            'all_dmg' => 0,
            'all_kills' => 0,
        );
    }

    $row = mysql_fetch_assoc($q);
    $energy = (int)$row['energy'];
    $ts = (int)$row['energy_ts'];
    $rowCycle = (int)$row['cycle_id'];
    $cycleDmg = (int)$row['cycle_dmg'];
    $cycleHits = (int)$row['cycle_hits'];
    $dirty = false;

    if ($rowCycle !== $curCycle) {
        $rowCycle = $curCycle;
        $cycleDmg = 0;
        $cycleHits = 0;
        $dirty = true;
    }

    if ($energy >= $maxE) {
        if ($energy > $maxE) {
            $energy = $maxE;
            $dirty = true;
        }
        $nextIn = 0;
    } else {
        if ($ts <= 0) {
            $ts = $now;
            $dirty = true;
        }
        $elapsed = max(0, $now - $ts);
        if ($elapsed >= $regenSec) {
            $gain = intdiv($elapsed, $regenSec);
            $energy = min($maxE, $energy + $gain);
            $ts = ($energy >= $maxE) ? $now : ($ts + $gain * $regenSec);
            $dirty = true;
        }
        $nextIn = ($energy >= $maxE) ? 0 : max(1, $regenSec - max(0, $now - $ts));
    }

    if ($dirty) {
        $rid = (int)$row['id'];
        mysql_query("UPDATE `lin2_wb_users` SET
            `energy` = '$energy',
            `energy_ts` = '$ts',
            `cycle_id` = '$rowCycle',
            `cycle_dmg` = '$cycleDmg',
            `cycle_hits` = '$cycleHits'
            WHERE `id` = '$rid' LIMIT 1");
    }

    return array(
        'id' => (int)$row['id'],
        'usr' => $usr,
        'energy' => $energy,
        'energy_ts' => $ts,
        'max_energy' => $maxE,
        'regen_sec' => $regenSec,
        'next_in' => $nextIn,
        'cycle_id' => $rowCycle,
        'cycle_dmg' => $cycleDmg,
        'cycle_hits' => $cycleHits,
        'all_dmg' => (int)$row['all_dmg'],
        'all_kills' => (int)$row['all_kills'],
    );
}

function lin2_wb_est_boss_pct($st, $udata)
{
    $atk = max(0, (int)$st['boss_atk']);
    if ($atk <= 0) {
        return 0.0;
    }
    $def = max(0, (int)(isset($udata['pdef']) ? $udata['pdef'] : 0) + (int)(isset($udata['mdef']) ? $udata['mdef'] : 0));
    $mit = 4000.0 / (4000.0 + $def * 0.35);
    $pct = ($atk / 1000.0) * 25.2 * $mit;
    $pct = max(1.0, min(90.0, $pct));
    return round($pct, 1);
}

function lin2_wb_calc_player_dmg($udata)
{
    $patt = max(1, (int)(isset($udata['patt']) ? $udata['patt'] : 10));
    $matt = max(1, (int)(isset($udata['matt']) ? $udata['matt'] : 10));
    $lvl = max(1, (int)(isset($udata['lvl']) ? $udata['lvl'] : 1));

    $mainAtk = max($patt, $matt) + (int)round(min($patt, $matt) * 0.35);
    $base = max(1500, (int)round($mainAtk * 16 + $lvl * 420));
    $roll = mt_rand(92, 110) / 100.0;
    $crit = (mt_rand(1, 100) <= 18);
    $dmg = (int)round($base * $roll * ($crit ? 1.75 : 1.0));
    return array('dmg' => max(100, $dmg), 'crit' => $crit);
}

function lin2_wb_grant_shop_item($usr, $shopId)
{
    $shopId = (int)$shopId;
    if ($shopId <= 0) {
        return '';
    }
    $qs = mysql_query("SELECT * FROM `shop` WHERE `id` = '$shopId' LIMIT 1");
    if (!$qs || mysql_num_rows($qs) === 0) {
        return '';
    }
    $it = mysql_fetch_assoc($qs);
    $uEsc = mysql_real_escape_string((string)$usr);
    $tip = mysql_real_escape_string((string)$it['tip']);
    $ruka = mysql_real_escape_string((string)(isset($it['tip2']) ? $it['tip2'] : ''));
    $name = mysql_real_escape_string((string)$it['name']);
    $cena = (int)$it['cena'];
    $patt = (int)$it['patt'];
    $matt = (int)$it['matt'];
    $pdef = (int)$it['pdef'];
    $mdef = (int)$it['mdef'];
    $soul = (int)$it['soul'];
    $spirit = (int)$it['spirit'];
    $nlvl = (int)$it['nlvl'];

    mysql_query("INSERT INTO `item` SET
        `usr` = '$uEsc',
        `tip` = '$tip',
        `ruka` = '$ruka',
        `name` = '$name',
        `cena` = '$cena',
        `patt` = '$patt',
        `matt` = '$matt',
        `pdef` = '$pdef',
        `mdef` = '$mdef',
        `soul` = '$soul',
        `spirit` = '$spirit',
        `nlvl` = '$nlvl',
        `image` = 'not'");
    return (string)$it['name'];
}

function lin2_wb_on_boss_killed($st, $killerUsr)
{
    $cycleId = (int)$st['cycle_id'];
    $interval = max(60, (int)$st['spawn_interval_sec']);
    $nextSpawn = time() + $interval;
    $kEsc = mysql_real_escape_string((string)$killerUsr);

    mysql_query("UPDATE `lin2_wb_state` SET
        `status` = 'dead',
        `boss_hp` = '0',
        `next_spawn_at` = '$nextSpawn',
        `last_killer` = '$kEsc'
        WHERE `id` = '1' LIMIT 1");

    mysql_query("UPDATE `lin2_wb_users` SET `all_kills` = `all_kills` + 1 WHERE `usr` = '$kEsc' LIMIT 1");

    // Находим всех участников текущего цикла, отсортированных по урону
    $qp = mysql_query("SELECT `usr`, `cycle_dmg`, `cycle_hits` FROM `lin2_wb_users` WHERE `cycle_id` = '$cycleId' AND `cycle_dmg` > '0' ORDER BY `cycle_dmg` DESC, `id` ASC");
    $rank = 0;
    $timeStr = date('H:i | d.m.Y');
    $bossTitle = (string)$st['boss_name'];

    if ($qp && mysql_num_rows($qp) > 0) {
        while ($p = mysql_fetch_assoc($qp)) {
            $rank++;
            $pUsr = (string)$p['usr'];
            $pEsc = mysql_real_escape_string($pUsr);

            $rAdena = max(0, (int)$st['kill_adena']);
            $rExp = max(0, (int)$st['kill_exp']);
            $rCol = max(0, (int)$st['kill_col']);
            $rGold = max(0, (int)$st['kill_gold']);
            $rVote = max(0, (int)$st['kill_votecoin']);

            $badges = array();
            if ($rank === 1) {
                $rAdena += max(0, (int)$st['top1_adena']);
                $rCol += max(0, (int)$st['top1_col']);
                $badges[] = '1-е место по урону';
            }
            if (strcasecmp($pUsr, $killerUsr) === 0 && (int)$st['lasthit_col'] > 0) {
                $rCol += max(0, (int)$st['lasthit_col']);
                $badges[] = 'добивающий удар';
            }

            mysql_query("UPDATE `users` SET
                `money` = `money` + '$rAdena',
                `exp` = `exp` + '$rExp',
                `almaz` = `almaz` + '$rCol',
                `gold` = `gold` + '$rGold',
                `votecoin` = `votecoin` + '$rVote'
                WHERE `usr` = '$pEsc' LIMIT 1");

            $itemName = lin2_wb_grant_shop_item($pUsr, (int)$st['kill_item_shop_id']);

            $rewParts = array();
            if ($rAdena > 0) $rewParts[] = number_format($rAdena, 0, '', ' ') . ' Аден';
            if ($rExp > 0) $rewParts[] = number_format($rExp, 0, '', ' ') . ' EXP';
            if ($rCol > 0) $rewParts[] = $rCol . ' CoL';
            if ($rGold > 0) $rewParts[] = $rGold . ' Gold Bar';
            if ($rVote > 0) $rewParts[] = $rVote . ' VoteCoin';
            if ($itemName !== '') $rewParts[] = 'Предмет: ' . $itemName;

            $mail = 'Мировой босс «' . $bossTitle . '» повержен! Ваш ранг по урону: #' . $rank
                . ' (' . number_format((int)$p['cycle_dmg'], 0, '', ' ') . ' урона).'
                . (!empty($badges) ? ' Бонус: ' . implode(', ', $badges) . '.' : '')
                . (!empty($rewParts) ? ' Награда: ' . implode(', ', $rewParts) . '.' : '');
            $mailEsc = mysql_real_escape_string($mail);

            mysql_query("INSERT INTO `msg_r` SET
                `user_from` = 'Система',
                `user_to` = '$pEsc',
                `time` = '$timeStr',
                `read` = '1',
                `mail_msg` = '$mailEsc'");
        }
    }
}

function lin2_wb_strike($usr, $udata)
{
    $st = lin2_wb_state();
    if (!$st) {
        return array('ok' => false, 'err' => 'Ошибка состояния босса.');
    }
    if ($st['status'] !== 'alive' || (int)$st['boss_hp'] <= 0) {
        return array('ok' => false, 'err' => 'Мировой босс уже повержен! Дождитесь следующего появления.');
    }

    $uwb = lin2_wb_sync_user($usr, $st);
    if ((int)$uwb['energy'] <= 0) {
        return array(
            'ok' => false,
            'err' => 'Боевая энергия исчерпана (0/' . (int)$uwb['max_energy'] . '). Следующий удар восстановится через ' . lin2_wb_fmt_timer($uwb['next_in']) . '.',
        );
    }

    $curHp = max(0, (int)$udata['hp']);
    $maxHp = max(1, (int)$udata['hpall']);
    if ($curHp <= 1) {
        return array(
            'ok' => false,
            'need_heal' => true,
            'err' => 'У вас критически мало здоровья (1 HP)! Исцелите раны перед следующим ударом.',
        );
    }

    $now = time();
    $wasFull = ((int)$uwb['energy'] >= (int)$uwb['max_energy']);
    $newEnergy = max(0, (int)$uwb['energy'] - 1);
    $newTs = $wasFull ? $now : (int)$uwb['energy_ts'];

    $hit = lin2_wb_calc_player_dmg($udata);
    $bossHpBefore = (int)$st['boss_hp'];
    $dealt = min($bossHpBefore, (int)$hit['dmg']);
    $bossHpAfter = max(0, $bossHpBefore - $dealt);
    $killed = ($bossHpAfter <= 0);

    // Контрудар босса (если босс не убит этим ударом)
    $bossDmg = 0;
    if (!$killed && (int)$st['boss_atk'] > 0) {
        $pct = lin2_wb_est_boss_pct($st, $udata);
        $rawBossDmg = (int)round($maxHp * ($pct / 100.0) * (mt_rand(93, 107) / 100.0));
        $bossDmg = max(1, min($curHp - 1, $rawBossDmg));
    }
    $newPlayerHp = max(1, $curHp - $bossDmg);

    // Награда за сам удар (с учётом активных рейтов акций, если есть)
    $hitAdena = max(0, (int)$st['hit_adena']);
    $hitExp = max(0, (int)$st['hit_exp']);
    if (file_exists(dirname(__FILE__) . '/quests_promo.php')) {
        include_once dirname(__FILE__) . '/quests_promo.php';
        if (function_exists('lin2_qp_active_rates')) {
            $rates = lin2_qp_active_rates();
            $hitAdena = (int)round($hitAdena * ($rates['adena_pct'] / 100.0));
            $hitExp = (int)round($hitExp * ($rates['exp_pct'] / 100.0));
        }
    }

    $uEsc = mysql_real_escape_string((string)$usr);
    $cycleId = (int)$st['cycle_id'];

    // Списываем HP босса
    mysql_query("UPDATE `lin2_wb_state` SET `boss_hp` = '$bossHpAfter' WHERE `id` = '1' LIMIT 1");

    // Обновляем энергию и статистику урона игрока
    $newCycleDmg = (int)$uwb['cycle_dmg'] + $dealt;
    $newCycleHits = (int)$uwb['cycle_hits'] + 1;
    $newAllDmg = (int)$uwb['all_dmg'] + $dealt;
    mysql_query("UPDATE `lin2_wb_users` SET
        `energy` = '$newEnergy',
        `energy_ts` = '$newTs',
        `cycle_id` = '$cycleId',
        `cycle_dmg` = '$newCycleDmg',
        `cycle_hits` = '$newCycleHits',
        `all_dmg` = '$newAllDmg'
        WHERE `usr` = '$uEsc' LIMIT 1");

    // Обновляем HP, Адену и EXP игрока
    mysql_query("UPDATE `users` SET
        `hp` = '$newPlayerHp',
        `money` = `money` + '$hitAdena',
        `exp` = `exp` + '$hitExp'
        WHERE `usr` = '$uEsc' LIMIT 1");

    // Лог боя
    $killFlag = $killed ? 1 : 0;
    mysql_query("INSERT INTO `lin2_wb_log` SET
        `cycle_id` = '$cycleId',
        `usr` = '$uEsc',
        `dmg` = '$dealt',
        `boss_dmg` = '$bossDmg',
        `is_kill` = '$killFlag',
        `created_at` = '$now'");

    if (function_exists('lin2_qp_track')) {
        lin2_qp_track($usr, 'mob_strong', 1);
        if ($hitAdena > 0) {
            lin2_qp_track($usr, 'adena_farm', $hitAdena);
        }
    }

    if ($killed) {
        lin2_wb_on_boss_killed($st, $usr);
    }

    $stAfter = lin2_wb_state();
    $uwbAfter = lin2_wb_sync_user($usr, $stAfter);

    return array(
        'ok' => true,
        'dealt' => $dealt,
        'crit' => !empty($hit['crit']),
        'boss_dmg' => $bossDmg,
        'killed' => $killed,
        'hit_adena' => $hitAdena,
        'hit_exp' => $hitExp,
        'player_hp' => $newPlayerHp,
        'player_max_hp' => $maxHp,
        'boss_hp' => (int)$stAfter['boss_hp'],
        'boss_max_hp' => (int)$stAfter['boss_max_hp'],
        'status' => $stAfter['status'],
        'next_spawn_in' => $stAfter['status'] !== 'alive' ? max(0, (int)$stAfter['next_spawn_at'] - time()) : 0,
        'energy' => (int)$uwbAfter['energy'],
        'max_energy' => (int)$uwbAfter['max_energy'],
        'next_in' => (int)$uwbAfter['next_in'],
        'cycle_dmg' => (int)$uwbAfter['cycle_dmg'],
    );
}

function lin2_wb_top_alert_html($userId, $scriptName)
{
    if (empty($userId) || $scriptName === 'world_boss.php') {
        return '';
    }
    $st = lin2_wb_state();
    if (!$st) {
        return '';
    }
    $alive = ($st['status'] === 'alive' && (int)$st['boss_hp'] > 0);
    $name = htmlspecialchars((string)$st['boss_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $hp = max(0, (int)$st['boss_hp']);
    $maxHp = max(1, (int)$st['boss_max_hp']);
    $pct = max(0, min(100, round($hp * 100 / $maxHp, 1)));
    $hpLabel = lin2_wb_short_num($hp) . ' / ' . lin2_wb_short_num($maxHp);

    $inner = '';
    if ($alive) {
        $inner = '<a class="lx-wb-alert" href="/world_boss.php">'
            . '<img class="lx-wb-ava" src="/pic/world_boss_ava.jpg" alt="" />'
            . '<span class="lx-wb-mid">'
            . '<b class="lx-wb-tag"><span class="lx-wb-ic"></span>' . $name . ' ПОЯВИЛСЯ!</b>'
            . '<span class="lx-wb-mini-bar"><i style="width:' . $pct . '%"></i></span>'
            . '<small class="lx-wb-sub">HP: ' . $hpLabel . ' &middot; Всем в бой!</small>'
            . '</span>'
            . '<span class="lx-wb-go">В БОЙ &raquo;</span>'
            . '</a>';
    }

    return '<div class="lx-wb-slot" id="lx-wb-slot" data-alive="' . ($alive ? '1' : '0') . '">' . $inner . '</div>';
}

}
