<?php
define('PROTECTOR', 1);
include_once dirname(__FILE__) . '/inc/php8.php';

$headmod = 'world_boss';
$textl = 'Глобальный Босс';

include('inc/path.php');
include($path . 'inc/db.php');
include($path . 'inc/auth.php');
include($path . 'inc/func.php');
include($path . 'inc/core.php');
include_once($path . 'inc/lin2_ui.php');
include_once($path . 'inc/world_boss.php');

$mod = isset($_GET['mod']) ? (string)$_GET['mod'] : '';

// Лёгкий JSON-пинг статуса мирового босса для живого уведомления наверху экрана у всех игроков
if ($mod === 'ping') {
    header('Cache-Control: no-cache, must-revalidate');
    header('Content-Type: application/json; charset=UTF-8');
    $st = lin2_wb_state();
    $alive = ($st && $st['status'] === 'alive' && (int)$st['boss_hp'] > 0);
    $hp = $st ? max(0, (int)$st['boss_hp']) : 0;
    $maxHp = $st ? max(1, (int)$st['boss_max_hp']) : 1;
    echo json_encode(array(
        'alive' => $alive,
        'name' => $st ? (string)$st['boss_name'] : 'Глобальный Босс',
        'hp' => $hp,
        'max_hp' => $maxHp,
        'pct' => max(0, min(100, round($hp * 100 / $maxHp, 1))),
        'hp_label' => lin2_wb_short_num($hp) . ' / ' . lin2_wb_short_num($maxHp),
        'next_spawn_in' => ($st && !$alive) ? max(0, (int)$st['next_spawn_at'] - time()) : 0,
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($user_id) || empty($log)) {
    header('Location: index.php');
    exit;
}

function lin2_wb_heal_cost($udata)
{
    $lvl = max(1, (int)(isset($udata['lvl']) ? $udata['lvl'] : 1));
    $cost = min(1500, max(100, $lvl * 40));
    if ((int)$udata['money'] < $cost) {
        return 0; // Бесплатная перевязка, если у новичка совсем нет Аден
    }
    return $cost;
}

function lin2_wb_render_leaders_html($cycleId)
{
    $cycleId = (int)$cycleId;
    $q = mysql_query("SELECT `usr`, `cycle_dmg`, `cycle_hits` FROM `lin2_wb_users` WHERE `cycle_id` = '$cycleId' AND `cycle_dmg` > '0' ORDER BY `cycle_dmg` DESC, `id` ASC LIMIT 10");
    if (!$q || mysql_num_rows($q) === 0) {
        return '<div class="lx-qdesc">Пока никто не нанёс урона в этом цикле — станьте первым!</div>';
    }
    $html = '';
    $rank = 0;
    while ($r = mysql_fetch_assoc($q)) {
        $rank++;
        $medal = $rank === 1 ? '<span style="color:#f0c45a;">#1</span>' : ($rank === 2 ? '<span style="color:#cfd6de;">#2</span>' : ($rank === 3 ? '<span style="color:#d6936b;">#3</span>' : '#' . $rank));
        $uName = lin2_ui_h($r['usr']);
        $html .= '<div class="wb-rank-row">'
            . '<span class="wb-rk">' . $medal . ' <a href="search.php?nick=' . rawurlencode($r['usr']) . '&amp;go=go">' . $uName . '</a></span>'
            . '<span class="wb-rdmg">' . number_format((int)$r['cycle_dmg'], 0, '', ' ') . ' <small>(' . (int)$r['cycle_hits'] . ' уд.)</small></span>'
            . '</div>';
    }
    return $html;
}

$flashMsg = '';
$flashOk = true;
$isAjax = !empty($_GET['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if ($mod === 'heal') {
    $maxHp = max(1, (int)$udata['hpall']);
    $cost = lin2_wb_heal_cost($udata);
    $newMoney = max(0, (int)$udata['money'] - $cost);
    $uEsc = mysql_real_escape_string((string)$log);
    mysql_query("UPDATE `users` SET `hp` = '$maxHp', `money` = '$newMoney' WHERE `usr` = '$uEsc' LIMIT 1");
    $udata['hp'] = $maxHp;
    $udata['money'] = $newMoney;
    $flashMsg = 'Здоровье полностью восстановлено (' . number_format($maxHp, 0, '', ' ') . ' HP)' . ($cost > 0 ? ' за ' . $cost . ' Аден.' : '!');
    if ($isAjax) {
        header('Cache-Control: no-cache, must-revalidate');
        header('Content-Type: application/json; charset=UTF-8');
        $st = lin2_wb_state();
        $uwb = lin2_wb_sync_user($log, $st);
        echo json_encode(array(
            'ok' => true,
            'healed' => true,
            'msg' => $flashMsg,
            'player_hp' => (int)$udata['hp'],
            'player_max_hp' => (int)$udata['hpall'],
            'player_hp_pct' => 100,
            'player_hp_txt' => lin2_wb_short_num($udata['hp'], true) . ' / ' . lin2_wb_short_num($udata['hpall'], true),
            'money_fmt' => number_format((int)$udata['money'], 0, '', ' '),
            'energy' => (int)$uwb['energy'],
            'max_energy' => (int)$uwb['max_energy'],
            'next_in' => (int)$uwb['next_in'],
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }
} elseif ($mod === 'hit') {
    $res = lin2_wb_strike($log, $udata);
    // Перечитываем свежее состояние персонажа
    $qu = mysql_query("SELECT * FROM `users` WHERE `usr` = '" . mysql_real_escape_string((string)$log) . "' LIMIT 1");
    if ($qu && mysql_num_rows($qu) > 0) {
        $udata = mysql_fetch_assoc($qu);
    }
    if (!empty($res['ok'])) {
        $flashOk = true;
        $flashMsg = ($res['crit'] ? 'КРИТИЧЕСКИЙ УДАР! ' : 'Вы нанесли ')
            . number_format((int)$res['dealt'], 0, '', ' ') . ' урона боссу'
            . ($res['killed'] ? ' и ДОБИЛИ МИРОВОГО БОССА! Награды отправлены на почту!' : ' (ответ босса: -' . number_format((int)$res['boss_dmg'], 0, '', ' ') . ' HP).');
    } else {
        $flashOk = false;
        $flashMsg = (string)$res['err'];
    }

    if ($isAjax) {
        header('Cache-Control: no-cache, must-revalidate');
        header('Content-Type: application/json; charset=UTF-8');
        $st = lin2_wb_state();
        $bHp = max(0, (int)$st['boss_hp']);
        $bMax = max(1, (int)$st['boss_max_hp']);
        $pHp = max(0, (int)$udata['hp']);
        $pMax = max(1, (int)$udata['hpall']);
        echo json_encode(array_merge($res, array(
            'msg' => $flashMsg,
            'boss_hp_pct' => max(0, min(100, round($bHp * 100 / $bMax, 2))),
            'boss_hp_txt' => lin2_wb_short_num($bHp) . ' / ' . lin2_wb_short_num($bMax),
            'player_hp' => $pHp,
            'player_max_hp' => $pMax,
            'player_hp_pct' => max(0, min(100, round($pHp * 100 / $pMax, 1))),
            'player_hp_txt' => lin2_wb_short_num($pHp, true) . ' / ' . lin2_wb_short_num($pMax, true),
            'money_fmt' => number_format((int)$udata['money'], 0, '', ' '),
            'leaders_html' => lin2_wb_render_leaders_html($st['cycle_id']),
        )), JSON_UNESCAPED_UNICODE);
        exit;
    }
}

include($path . 'inc/head.php');
include($path . 'inc/zag.php');

$st = lin2_wb_state();
$uwb = lin2_wb_sync_user($log, $st);

$alive = ($st['status'] === 'alive' && (int)$st['boss_hp'] > 0);
$bossName = (string)$st['boss_name'];
$bossHp = max(0, (int)$st['boss_hp']);
$bossMaxHp = max(1, (int)$st['boss_max_hp']);
$bossPct = max(0, min(100, round($bossHp * 100 / $bossMaxHp, 2)));
$bossHpTxt = lin2_wb_short_num($bossHp) . ' / ' . lin2_wb_short_num($bossMaxHp);

$meHp = max(0, (int)$udata['hp']);
$meMaxHp = max(1, (int)$udata['hpall']);
$mePct = max(0, min(100, round($meHp * 100 / $meMaxHp, 1)));
$meHpTxt = lin2_wb_short_num($meHp, true) . ' / ' . lin2_wb_short_num($meMaxHp, true);
$estBossPct = lin2_wb_est_boss_pct($st, $udata);

$energy = (int)$uwb['energy'];
$maxEnergy = (int)$uwb['max_energy'];
$nextIn = (int)$uwb['next_in'];
$regenSec = (int)$uwb['regen_sec'];
$nextSpawnIn = !$alive ? max(0, (int)$st['next_spawn_at'] - time()) : 0;
$healCost = lin2_wb_heal_cost($udata);

echo '<div class="wb-wrap lx-wb-wrap" id="wb-root"'
    . ' data-alive="' . ($alive ? '1' : '0') . '"'
    . ' data-energy="' . $energy . '"'
    . ' data-max-energy="' . $maxEnergy . '"'
    . ' data-next-in="' . $nextIn . '"'
    . ' data-regen-sec="' . $regenSec . '"'
    . ' data-spawn-in="' . $nextSpawnIn . '">';

// Уведомление об ударе / ошибке
echo '<div class="wb-toast' . ($flashMsg !== '' ? ' show' : '') . ($flashOk ? '' : ' err') . '" id="wb-toast">'
    . ($flashMsg !== '' ? lin2_ui_h($flashMsg) : '') . '</div>';

// 1. Верхняя карточка ГЛОБАЛЬНОГО БОССА (1:1 по референсу)
echo '<div class="wb-top-card">'
    . '<span class="wb-c tl"></span><span class="wb-c tr"></span><span class="wb-c bl"></span><span class="wb-c br"></span>'
    . '<div class="wb-top-ava"><img src="/pic/world_boss_ava.jpg" alt="" /></div>'
    . '<div class="wb-top-info">'
    . '<div class="wb-boss-title">' . lin2_ui_h($bossName) . '</div>'
    . '<div class="wb-boss-bar"><i id="wb-boss-fill" style="width:' . $bossPct . '%"></i></div>'
    . '<div class="wb-boss-nums" id="wb-boss-nums">'
    . ($alive
        ? lin2_ui_h($bossHpTxt)
        : 'ПОВЕРЖЕН &middot; Появится через <b id="wb-spawn-timer">' . lin2_wb_fmt_timer($nextSpawnIn) . '</b>')
    . '</div>'
    . '</div>'
    . '</div>';

// 2. Центральная сцена с демоном-боссом, золотым маркером и красной кнопкой удара
echo '<div class="wb-stage-outer">'
    . '<div class="wb-stage' . ($alive ? '' : ' is-dead') . '" id="wb-stage">'
    . '<span class="wb-c tl"></span><span class="wb-c tr"></span><span class="wb-c bl"></span><span class="wb-c br"></span>'
    . '<img class="wb-art" id="wb-art" src="/pic/world_boss.jpg" alt="' . lin2_ui_h($bossName) . '" />'
    . '<div class="wb-tri" id="wb-tri"' . ($alive ? '' : ' style="display:none"') . '></div>'
    . '<div class="wb-floats" id="wb-floats"></div>'
    . '<div class="wb-dead-overlay" id="wb-dead-ov"' . ($alive ? ' style="display:none"' : '') . '>'
    . '<div class="wb-dead-badge">БОСС ПОВЕРЖЕН</div>'
    . '<div class="wb-dead-sub">Следующее вторжение через <b id="wb-spawn-timer2">' . lin2_wb_fmt_timer($nextSpawnIn) . '</b>'
    . ($st['last_killer'] !== '' ? '<br/><small>Последний добивающий удар: <b>' . lin2_ui_h($st['last_killer']) . '</b></small>' : '')
    . '</div>'
    . '</div>'
    . '</div>'
    . '<a class="wb-atk-btn' . ((!$alive || $energy <= 0) ? ' off' : '') . '" id="wb-atk-btn" href="world_boss.php?mod=hit" data-lx="off" title="Нанести удар боссу">'
    . '<span class="wb-atk-in"><img src="' . lin2_ui_asset('fantasy/wb-sword.png') . '" alt="Удар" /></span>'
    . '</a>'
    . '</div>';

// 3. Нижняя боевая панель игрока (HP, предупреждение о % урона, Боевая энергия 30/30)
echo '<div class="wb-me-card">'
    . '<span class="wb-c tl"></span><span class="wb-c tr"></span><span class="wb-c bl"></span><span class="wb-c br"></span>'
    . '<div class="wb-me-hpbox">'
    . '<div class="wb-me-track"><i id="wb-me-fill" style="width:' . $mePct . '%"></i></div>'
    . '<div class="wb-me-hptxt">HP: <b id="wb-me-hptxt">' . lin2_ui_h($meHpTxt) . '</b></div>'
    . '</div>'
    . '<div class="wb-warn-line">'
    . '<span class="wb-warn-tri">!</span> Босс наносит примерно <b>' . number_format($estBossPct, 1, '.', '') . '%</b> вашего здоровья за удар'
    . '</div>'
    . '<div class="wb-en-row">'
    . '<span class="wb-en-lbl">Боевая энергия <small id="wb-regen-note">'
    . ($energy < $maxEnergy ? '(+1 удар через <b id="wb-regen-timer">' . lin2_wb_fmt_timer($nextIn) . '</b>)' : '(максимум)')
    . '</small></span>'
    . '<span class="wb-en-val"><i class="wb-bolt"></i> <b id="wb-en-num">' . $energy . '/' . $maxEnergy . '</b></span>'
    . '</div>'
    . '<div class="wb-heal-row" id="wb-heal-row"' . ($meHp >= $meMaxHp ? ' style="display:none"' : '') . '>'
    . '<a class="wb-heal-btn" id="wb-heal-btn" href="world_boss.php?mod=heal" data-lx="off">+ Исцелить раны до 100% HP'
    . ($healCost > 0 ? ' (' . $healCost . ' Аден)' : ' (бесплатно)') . '</a>'
    . '</div>'
    . '</div>';

// 4. Информация о наградах и таблице лидеров урона
$rewChips = array();
if ((int)$st['hit_adena'] > 0 || (int)$st['hit_exp'] > 0) {
    $rewChips[] = 'За удар: <b>+' . number_format((int)$st['hit_adena'], 0, '', ' ') . ' Аден</b>, <b>+' . number_format((int)$st['hit_exp'], 0, '', ' ') . ' EXP</b>';
}
$killParts = array();
if ((int)$st['kill_adena'] > 0) $killParts[] = number_format((int)$st['kill_adena'], 0, '', ' ') . ' Аден';
if ((int)$st['kill_exp'] > 0) $killParts[] = number_format((int)$st['kill_exp'], 0, '', ' ') . ' EXP';
if ((int)$st['kill_col'] > 0) $killParts[] = (int)$st['kill_col'] . ' CoL';
if ((int)$st['kill_gold'] > 0) $killParts[] = (int)$st['kill_gold'] . ' Gold Bar';
if ((int)$st['kill_votecoin'] > 0) $killParts[] = (int)$st['kill_votecoin'] . ' VoteCoin';
if ((int)$st['kill_item_shop_id'] > 0) {
    $qsi = mysql_query("SELECT `name` FROM `shop` WHERE `id` = '" . (int)$st['kill_item_shop_id'] . "' LIMIT 1");
    if ($qsi && mysql_num_rows($qsi) > 0) {
        $killParts[] = 'Предмет «' . lin2_ui_h(mysql_result($qsi, 0)) . '»';
    }
}
if (!empty($killParts)) {
    $rewChips[] = 'Всем участникам при победе: <b>' . implode(', ', $killParts) . '</b>';
}
if ((int)$st['top1_col'] > 0 || (int)$st['top1_adena'] > 0) {
    $rewChips[] = 'Топ-1 по урону: <b>+' . number_format((int)$st['top1_adena'], 0, '', ' ') . ' Аден</b> и <b>+' . (int)$st['top1_col'] . ' CoL</b>';
}
if ((int)$st['lasthit_col'] > 0) {
    $rewChips[] = 'Добивающий удар: <b>+' . (int)$st['lasthit_col'] . ' CoL</b>';
}
$intervalMin = max(1, (int)round((int)$st['spawn_interval_sec'] / 60));
$regenMin = round((int)$st['regen_sec'] / 60, 1);
$rewChips[] = 'Появление: каждые <b>' . ($intervalMin % 60 === 0 ? ($intervalMin / 60) . ' ч.' : $intervalMin . ' мин.') . '</b> &middot; Восстановление: <b>1 удар в ' . $regenMin . ' мин.</b>';

$rewHtml = '<div class="wb-rew-list">';
foreach ($rewChips as $rc) {
    $rewHtml .= '<div class="wb-rew-item">&bull; ' . $rc . '</div>';
}
$rewHtml .= '</div>';

echo lin2_ui_panel('Топ урона по боссу', '<div id="wb-leaders">' . lin2_wb_render_leaders_html($st['cycle_id']) . '</div>');
echo lin2_ui_panel('Награды и правила боя', $rewHtml);

$goLinks = array(array('gorod.php?', 'В город'));
if ((int)$udata['dostup'] >= 4) {
    $goLinks[] = array('adm_panel.php?mod=world_boss', 'Настроить босса (Админ)');
}
echo lin2_ui_go($goLinks);
echo '</div>';

// Живой JS для мгновенных ударов, всплывающего урона и таймеров восстановления (2 мин) / респавна (3 ч)
echo '<script type="text/javascript">
(function () {
  var root = document.getElementById("wb-root");
  if (!root) return;
  var atkBtn = document.getElementById("wb-atk-btn");
  var healBtn = document.getElementById("wb-heal-btn");
  var healRow = document.getElementById("wb-heal-row");
  var stage = document.getElementById("wb-stage");
  var floats = document.getElementById("wb-floats");
  var toast = document.getElementById("wb-toast");
  var busy = false;

  var alive = root.getAttribute("data-alive") === "1";
  var energy = parseInt(root.getAttribute("data-energy") || "0", 10);
  var maxEnergy = parseInt(root.getAttribute("data-max-energy") || "30", 10);
  var nextIn = parseInt(root.getAttribute("data-next-in") || "0", 10);
  var regenSec = parseInt(root.getAttribute("data-regen-sec") || "120", 10);
  var spawnIn = parseInt(root.getAttribute("data-spawn-in") || "0", 10);

  function fmtTimer(sec) {
    sec = Math.max(0, Math.floor(sec));
    var h = Math.floor(sec / 3600);
    var m = Math.floor((sec % 3600) / 60);
    var s = sec % 60;
    var mm = (m < 10 ? "0" : "") + m;
    var ss = (s < 10 ? "0" : "") + s;
    if (h > 0) return (h < 10 ? "0" : "") + h + ":" + mm + ":" + ss;
    return mm + ":" + ss;
  }

  function fmtSpaced(n) {
    return String(Math.round(n)).replace(/\\B(?=(\\d{3})+(?!\\d))/g, " ");
  }

  function spawnFloat(text, cls) {
    if (!floats) return;
    var el = document.createElement("div");
    el.className = "wb-flt " + (cls || "");
    el.textContent = text;
    el.style.left = (42 + Math.round(Math.random() * 16)) + "%";
    floats.appendChild(el);
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 1150);
  }

  function syncEnergyUI() {
    var numEl = document.getElementById("wb-en-num");
    var noteEl = document.getElementById("wb-regen-note");
    if (numEl) numEl.textContent = energy + "/" + maxEnergy;
    if (noteEl) {
      if (energy < maxEnergy) {
        noteEl.innerHTML = "(+1 удар через <b id=\\"wb-regen-timer\\">" + fmtTimer(nextIn) + "</b>)";
      } else {
        noteEl.textContent = "(максимум)";
      }
    }
    if (atkBtn) {
      if (!alive || energy <= 0) atkBtn.classList.add("off");
      else atkBtn.classList.remove("off");
    }
  }

  var tickId = setInterval(function () {
    if (!document.body.contains(root)) { clearInterval(tickId); return; }
    if (energy < maxEnergy) {
      if (nextIn > 1) {
        nextIn--;
      } else {
        energy = Math.min(maxEnergy, energy + 1);
        nextIn = energy < maxEnergy ? regenSec : 0;
      }
      syncEnergyUI();
    }
    if (!alive && spawnIn > 0) {
      spawnIn--;
      var t1 = document.getElementById("wb-spawn-timer");
      var t2 = document.getElementById("wb-spawn-timer2");
      if (t1) t1.textContent = fmtTimer(spawnIn);
      if (t2) t2.textContent = fmtTimer(spawnIn);
      if (spawnIn <= 0) {
        location.reload();
      }
    }
  }, 1000);

  if (atkBtn) {
    atkBtn.addEventListener("click", function (ev) {
      ev.preventDefault();
      if (busy) return;
      busy = true;
      atkBtn.classList.add("swing");
      setTimeout(function () { atkBtn.classList.remove("swing"); }, 280);

      fetch("world_boss.php?mod=hit&ajax=1", { credentials: "same-origin", headers: { "X-Requested-With": "XMLHttpRequest" } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          busy = false;
          if (toast && d.msg) {
            toast.textContent = d.msg;
            toast.className = "wb-toast show" + (d.ok ? "" : " err");
          }
          if (!d.ok) {
            if (d.need_heal && healRow) healRow.style.display = "";
            return;
          }
          if (stage) {
            stage.classList.remove("hit");
            void stage.offsetWidth;
            stage.classList.add("hit");
          }
          spawnFloat((d.crit ? "КРИТ! -" : "-") + fmtSpaced(d.dealt), d.crit ? "crit" : "");

          var bf = document.getElementById("wb-boss-fill");
          var bn = document.getElementById("wb-boss-nums");
          if (bf) bf.style.width = d.boss_hp_pct + "%";
          alive = (d.status === "alive" && d.boss_hp > 0);
          if (alive) {
            if (bn) bn.textContent = d.boss_hp_txt;
          } else {
            spawnIn = d.next_spawn_in || 10800;
            if (bn) bn.innerHTML = "ПОВЕРЖЕН &middot; Появится через <b id=\\"wb-spawn-timer\\">" + fmtTimer(spawnIn) + "</b>";
            if (stage) stage.classList.add("is-dead");
            var ov = document.getElementById("wb-dead-ov");
            var tri = document.getElementById("wb-tri");
            var t2 = document.getElementById("wb-spawn-timer2");
            if (ov) ov.style.display = "";
            if (tri) tri.style.display = "none";
            if (t2) t2.textContent = fmtTimer(spawnIn);
          }

          var mf = document.getElementById("wb-me-fill");
          var mt = document.getElementById("wb-me-hptxt");
          if (mf) mf.style.width = d.player_hp_pct + "%";
          if (mt) mt.textContent = d.player_hp_txt;
          if (healRow) healRow.style.display = (d.player_hp < d.player_max_hp) ? "" : "none";

          // Синхронизируем верхнюю шапку персонажа (HP и Адена)
          var topHpBar = document.querySelector(".lx-head .lx-hp i");
          var topHpTxt = document.querySelector(".lx-head .lx-hp b");
          if (topHpBar) topHpBar.style.width = d.player_hp_pct + "%";
          if (topHpTxt) topHpTxt.innerHTML = "HP&nbsp;&nbsp;" + d.player_hp + "/" + d.player_max_hp;
          var topWal = document.querySelector(".lx-head .lx-wal .lx-pill:not(.gem)");
          if (topWal && d.money_fmt) topWal.textContent = d.money_fmt;

          energy = d.energy;
          maxEnergy = d.max_energy;
          nextIn = d.next_in;
          syncEnergyUI();

          var ld = document.getElementById("wb-leaders");
          if (ld && d.leaders_html) ld.innerHTML = d.leaders_html;
        })
        .catch(function () { busy = false; location.href = "world_boss.php?mod=hit"; });
    });
  }

  if (healBtn) {
    healBtn.addEventListener("click", function (ev) {
      ev.preventDefault();
      if (busy) return;
      busy = true;
      fetch("world_boss.php?mod=heal&ajax=1", { credentials: "same-origin", headers: { "X-Requested-With": "XMLHttpRequest" } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          busy = false;
          if (!d.ok) return;
          if (toast && d.msg) { toast.textContent = d.msg; toast.className = "wb-toast show"; }
          var mf = document.getElementById("wb-me-fill");
          var mt = document.getElementById("wb-me-hptxt");
          if (mf) mf.style.width = "100%";
          if (mt) mt.textContent = d.player_hp_txt;
          if (healRow) healRow.style.display = "none";
          var topHpBar = document.querySelector(".lx-head .lx-hp i");
          var topHpTxt = document.querySelector(".lx-head .lx-hp b");
          if (topHpBar) topHpBar.style.width = "100%";
          if (topHpTxt) topHpTxt.innerHTML = "HP&nbsp;&nbsp;" + d.player_hp + "/" + d.player_max_hp;
          var topWal = document.querySelector(".lx-head .lx-wal .lx-pill:not(.gem)");
          if (topWal && d.money_fmt) topWal.textContent = d.money_fmt;
        })
        .catch(function () { busy = false; location.href = "world_boss.php?mod=heal"; });
    });
  }
})();
</script>';

include($path . 'inc/down.php');
