// End-to-end Puppeteer test for:
//   1. "Мрачные миры" Login Splash (animated flags in wind, burning side torches, background music, login modal)
//   2. World Boss (3-hour spawn cycle, top notification for all players, 30 hits, 2-min regen, combat, rewards, admin config)
//   3. Replacement of old domains (miniage / l2war.mobi) with LIN2.LOL
import { BASE, open, reporter, reset, sleep, sql } from './lib.mjs';
import { seedBag } from './seed.mjs';
import { mkdirSync } from 'node:fs';

const SHOT_DIR = '/tmp/wb-login-shots';
mkdirSync(SHOT_DIR, { recursive: true });

await reset();
await seedBag();

const { browser, page, log } = await open({ width: 412, height: 860 });
const { check, done } = reporter();
const ev = (fn, ...a) => page.evaluate(fn, ...a);
const one = async (q) => { const r = await sql(q); return r.rows && r.rows[0] ? r.rows[0][0] : undefined; };
const phpErrors = () => ev(() => /(Fatal error|Warning:|Notice:|Deprecated:|Parse error|Uncaught)/.test(document.body.innerText));
const noOverflow = () => ev(() => document.documentElement.scrollWidth <= window.innerWidth + 1);

// ---------------------------------------------------------------- 1. Guest Login Splash ("Мрачные миры")
await page.goto(BASE + '/_demo/logout', { waitUntil: 'networkidle0' });
await sleep(500);

check('L1 guest index.php renders without PHP errors and no horizontal overflow', !(await phpErrors()) && (await noOverflow()));
const splashInfo = await ev(() => ({
  hasSplash: !!document.getElementById('mm-splash'),
  titleText: (document.querySelector('.mm-sr-title') || {}).textContent || '',
  docTitle: document.title,
  sub: (document.querySelector('.mm-sub') || {}).textContent || '',
  tag: (document.querySelector('.mm-tag') || {}).textContent || '',
  classes: [...document.querySelectorAll('.mm-cls-card .mm-cls-lbl')].map((e) => e.textContent.replace(/\s+/g, ' ').trim()),
  startTxt: (document.getElementById('mm-start-btn') || {}).textContent.replace(/\s+/g, ' ').trim(),
  loginTxt: (document.getElementById('mm-login-toggle') || {}).textContent.replace(/\s+/g, ' ').trim(),
  restoreHref: (document.querySelector('a.mm-restore') || {}).getAttribute('href'),
  audioSrc: (document.getElementById('mm-bgm') || {}).getAttribute('src'),
}));
check('L2 title is "Мрачные миры | LIN2.LOL" (no "Врата теней" or "Miniage")',
  splashInfo.hasSplash && splashInfo.titleText === 'Мрачные миры' && /Мрачные миры \| LIN2\.LOL/.test(splashInfo.docTitle) && !/Врата теней|miniage/i.test(await ev(() => document.body.innerHTML)),
  JSON.stringify(splashInfo));
check('L3 3 class cards (Воин, Маг, Разбойник), subtitle, tagline, НАЧАТЬ ИГРУ, ВОЙТИ В АККАУНТ, Восстановить доступ',
  splashInfo.classes.length === 3 && /Воин/.test(splashInfo.classes[0]) && /Маг/.test(splashInfo.classes[1]) && /Разбойник/.test(splashInfo.classes[2])
  && /НАЧАТЬ ИГРУ/.test(splashInfo.startTxt) && /ВОЙТИ В АККАУНТ/.test(splashInfo.loginTxt) && splashInfo.restoreHref === 'password.php',
  JSON.stringify(splashInfo));

// Verify background music WAV endpoint returns 200 audio/wav
const wavCheck = await ev(async (src) => {
  const r = await fetch(src);
  const buf = new Uint8Array(await r.arrayBuffer());
  const magic = String.fromCharCode(buf[0], buf[1], buf[2], buf[3]);
  return { status: r.status, ct: r.headers.get('content-type'), size: buf.length, magic };
}, splashInfo.audioSrc);
check('L4 background music file loads (HTTP 200, audio/wav, RIFF header)',
  wavCheck.status === 200 && /audio\/wav/.test(wavCheck.ct || '') && wavCheck.magic === 'RIFF' && wavCheck.size > 100000,
  JSON.stringify(wavCheck));

// Verify <canvas> animates BOTH top flags AND side torch flames over 280ms
const animDiff = await ev(async () => {
  const c = document.getElementById('mm-fx-canvas');
  const g = c.getContext('2d');
  const w = c.width, h = c.height;
  const snap1 = new Uint8ClampedArray(g.getImageData(0, 0, w, h).data);
  await new Promise((r) => setTimeout(r, 280));
  const snap2 = g.getImageData(0, 0, w, h).data;

  let topFlagDiff = 0, leftTorchDiff = 0, rightTorchDiff = 0;
  for (let y = 0; y < h; y += 2) {
    for (let x = 0; x < w; x += 2) {
      const i = (y * w + x) * 4;
      const d = Math.abs(snap1[i] - snap2[i]) + Math.abs(snap1[i + 1] - snap2[i + 1]) + Math.abs(snap1[i + 2] - snap2[i + 2]) + Math.abs(snap1[i + 3] - snap2[i + 3]);
      if (d > 12) {
        if (y < h * 0.34 && (x < w * 0.25 || x > w * 0.75)) topFlagDiff++;
        if (y > h * 0.42 && y < h * 0.60 && x < w * 0.22) leftTorchDiff++;
        if (y > h * 0.42 && y < h * 0.60 && x > w * 0.78) rightTorchDiff++;
      }
    }
  }
  return { topFlagDiff, leftTorchDiff, rightTorchDiff };
});
check('L5 top crimson flags wave in the wind and both side torches burn dynamically',
  animDiff.topFlagDiff > 40 && animDiff.leftTorchDiff > 30 && animDiff.rightTorchDiff > 30,
  JSON.stringify(animDiff));

await page.screenshot({ path: `${SHOT_DIR}/1_login_splash.png`, fullPage: false });

// Test clicking "ВОЙТИ В АККАУНТ" and logging in as Tester
await page.click('#mm-login-toggle');
await sleep(250);
await page.screenshot({ path: `${SHOT_DIR}/2_login_modal.png`, fullPage: false });
await page.type('#mm-login-modal input[name="log"]', 'Tester');
await page.type('#mm-login-modal input[name="pas"]', 'tester1');
await Promise.all([
  page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
  page.click('#mm-login-modal input[type="submit"]'),
]);
await sleep(300);
check('L6 logging in via modal authenticates Tester into the game', /office\.php|pers\.php|gorod\.php/.test(page.url()), page.url());

// Switch to Tester character cleanly
await page.goto(BASE + '/_demo/login/Tester?to=/pers.php', { waitUntil: 'domcontentloaded' });
await sleep(450);

// ---------------------------------------------------------------- 2. Global Top Notification & Domain LIN2.LOL
const persCheck = await ev(() => ({
  wbAlert: !!document.querySelector('.lx-wb-alert'),
  wbHref: (document.querySelector('.lx-wb-alert') || {}).getAttribute('href'),
  wbText: (document.querySelector('.lx-wb-alert') || {}).textContent.replace(/\s+/g, ' ').trim(),
  hasLin2Lol: /LIN2\.LOL/i.test(document.body.innerHTML),
  hasOldDomain: /miniage|l2war\.mobi|vk\.com\/miniage/i.test(document.body.innerHTML),
}));
check('W1 top World Boss notification pops up for players on pers.php and links to /world_boss.php',
  persCheck.wbAlert && persCheck.wbHref === '/world_boss.php' && /ПОЯВИЛСЯ/i.test(persCheck.wbText),
  JSON.stringify(persCheck));
check('D1 old domains replaced with LIN2.LOL (zero miniage / l2war.mobi on page)',
  persCheck.hasLin2Lol && !persCheck.hasOldDomain,
  JSON.stringify(persCheck));

await page.screenshot({ path: `${SHOT_DIR}/3_top_alert_pers.png`, fullPage: false });

// ---------------------------------------------------------------- 3. World Boss Arena, 30 Hits & 2-Min Regen
await page.goto(BASE + '/world_boss.php', { waitUntil: 'domcontentloaded' });
await sleep(450);
check('W2 world_boss.php opens without PHP errors or horizontal overflow', !(await phpErrors()) && (await noOverflow()));
await page.screenshot({ path: `${SHOT_DIR}/4_world_boss_arena.png`, fullPage: false });

const wbInit = await ev(() => ({
  title: (document.querySelector('.wb-boss-title') || {}).textContent.trim(),
  nums: (document.getElementById('wb-boss-nums') || {}).textContent.trim(),
  energy: (document.getElementById('wb-en-num') || {}).textContent.trim(),
  warn: (document.querySelector('.wb-warn-line') || {}).textContent.replace(/\s+/g, ' ').trim(),
}));
check('W3 initial state: Глобальный Босс, 30M HP, 30/30 energy, % HP damage warning',
  wbInit.title === 'Глобальный Босс' && /30M/.test(wbInit.nums) && wbInit.energy === '30/30' && /Босс наносит примерно \d+\.\d+% вашего здоровья за удар/.test(wbInit.warn),
  JSON.stringify(wbInit));

// Perform 3 AJAX strikes via the red sword button
const hpBefore = await one(`SELECT boss_hp FROM lin2_wb_state WHERE id=1`);
const moneyBefore = await one(`SELECT money FROM users WHERE usr='Tester'`);
for (let i = 0; i < 3; i++) {
  await page.click('#wb-atk-btn');
  await sleep(380);
}
const hpAfter3 = await one(`SELECT boss_hp FROM lin2_wb_state WHERE id=1`);
const moneyAfter3 = await one(`SELECT money FROM users WHERE usr='Tester'`);
const wbAfter3 = await ev(() => ({
  energy: (document.getElementById('wb-en-num') || {}).textContent.trim(),
  regenNote: (document.getElementById('wb-regen-note') || {}).textContent.trim(),
  leaders: (document.getElementById('wb-leaders') || {}).textContent.replace(/\s+/g, ' ').trim(),
}));
check('W4 3 strikes deduct 3 energy (27/30), deal boss damage, grant adena, start 2-min regen timer & show Tester in Top Damage',
  wbAfter3.energy === '27/30' && /\+1 удар через 0[12]:\d\d/.test(wbAfter3.regenNote) && hpAfter3 < hpBefore && moneyAfter3 > moneyBefore && /Tester/.test(wbAfter3.leaders),
  JSON.stringify({ wbAfter3, hpBefore, hpAfter3, moneyBefore, moneyAfter3 }));

await page.screenshot({ path: `${SHOT_DIR}/5_world_boss_hit.png`, fullPage: false });

// Simulate 2 minutes (125 sec) elapsed -> verify +1 hit regenerated (28/30)
await sql(`UPDATE lin2_wb_users SET energy_ts = energy_ts - 125 WHERE usr='Tester'`);
await page.goto(BASE + '/world_boss.php', { waitUntil: 'domcontentloaded' });
await sleep(350);
const enRegen = await ev(() => (document.getElementById('wb-en-num') || {}).textContent.trim());
check('W5 1 hit regenerates every 2 minutes (27/30 -> 28/30 after 125s)', enRegen === '28/30', enRegen);

// ---------------------------------------------------------------- 4. Admin Customization + Boss Kill + 3-Hour Respawn
await page.goto(BASE + '/_demo/login/Admin1?to=/adm_panel.php?mod=world_boss', { waitUntil: 'domcontentloaded' });
await sleep(450);
check('W6 Admin World Boss page renders cleanly', !(await phpErrors()) && /Управление Мировым Боссом/.test(await ev(() => document.body.innerText)));

await page.$eval('input[name="boss_name"]', (e) => { e.value = 'Владыка Демонов'; });
await page.$eval('input[name="boss_max_hp"]', (e) => { e.value = '5000'; });
await page.$eval('input[name="boss_hp"]', (e) => { e.value = '5000'; });
await page.$eval('input[name="boss_atk"]', (e) => { e.value = '800'; });
await page.$eval('input[name="spawn_interval_min"]', (e) => { e.value = '180'; });
await page.$eval('input[name="kill_col"]', (e) => { e.value = '30'; });
await page.$eval('input[name="top1_col"]', (e) => { e.value = '50'; });
await page.$eval('input[name="lasthit_col"]', (e) => { e.value = '20'; });
await page.click('form[action="adm_panel.php?mod=world_boss"] input[type="submit"]');
await sleep(700);

const admState = (await sql(`SELECT boss_name, boss_hp, boss_max_hp, boss_atk, spawn_interval_sec, kill_col FROM lin2_wb_state WHERE id=1`)).rows[0];
check('W7 Admin updates boss name, HP, strength, 3h spawn interval, and rewards',
  admState[0] === 'Владыка Демонов' && admState[1] === 5000 && admState[3] === 800 && admState[4] === 10800 && admState[5] === 30,
  JSON.stringify(admState));

await page.screenshot({ path: `${SHOT_DIR}/6_admin_world_boss.png`, fullPage: false });

// Switch back to Tester, heal if needed, and defeat the 5000 HP boss!
await page.goto(BASE + '/_demo/login/Tester?to=/world_boss.php', { waitUntil: 'domcontentloaded' });
await sleep(400);
const colBeforeKill = await one(`SELECT almaz FROM users WHERE usr='Tester'`);
for (let k = 0; k < 4; k++) {
  const stNow = await one(`SELECT status FROM lin2_wb_state WHERE id=1`);
  if (stNow === 'dead') break;
  await page.click('#wb-atk-btn');
  await sleep(380);
}
const stAfterKill = (await sql(`SELECT status, boss_hp, next_spawn_at, last_killer FROM lin2_wb_state WHERE id=1`)).rows[0];
const colAfterKill = await one(`SELECT almaz FROM users WHERE usr='Tester'`);
const sysMailCnt = await one(`SELECT COUNT(*) FROM msg_r WHERE user_to='Tester' AND mail_msg LIKE '%Владыка Демонов%'`);

check('W8 defeating World Boss sets status=dead, schedules +3h respawn, grants kill+top1+lasthit CoL (100 CoL) and sends mail',
  stAfterKill[0] === 'dead' && stAfterKill[1] === 0 && stAfterKill[3] === 'Tester' && (colAfterKill - colBeforeKill) === 100 && sysMailCnt >= 1,
  JSON.stringify({ stAfterKill, colGain: colAfterKill - colBeforeKill, sysMailCnt }));

// Verify top alert is hidden while boss is dead
await page.goto(BASE + '/pers.php', { waitUntil: 'domcontentloaded' });
await sleep(350);
check('W9 top notification is hidden while boss is defeated', (await ev(() => document.querySelectorAll('.lx-wb-alert').length)) === 0);

// Simulate 3 hours elapsed -> verify boss automatically respawns and top alert pops up again!
await sql(`UPDATE lin2_wb_state SET next_spawn_at = ${Math.floor(Date.now() / 1000) - 5} WHERE id=1`);
await page.goto(BASE + '/pers.php', { waitUntil: 'domcontentloaded' });
await sleep(350);
const respawnCheck = await ev(() => ({
  alertCount: document.querySelectorAll('.lx-wb-alert').length,
  alertTxt: (document.querySelector('.lx-wb-alert') || {}).textContent.replace(/\s+/g, ' ').trim(),
}));
const stRespawned = (await sql(`SELECT status, boss_hp, cycle_id FROM lin2_wb_state WHERE id=1`)).rows[0];
check('W10 after 3 hours, World Boss automatically respawns with full HP and top notification reappears for everyone',
  respawnCheck.alertCount === 1 && /Владыка Демонов ПОЯВИЛСЯ/i.test(respawnCheck.alertTxt) && stRespawned[0] === 'alive' && stRespawned[1] === 5000 && stRespawned[2] >= 2,
  JSON.stringify({ respawnCheck, stRespawned }));

console.log('JS errors:', log.errors.length ? log.errors.join(' | ') : 'none');
check('Z0 zero browser JS errors', log.errors.length === 0, log.errors.join('; '));

await browser.close();
done();
