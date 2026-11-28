// Generates and crops raster assets for the World Boss and Dark Worlds ("Мрачные миры") Login Page.
process.env.AWS_EXECUTION_ENV = 'AWS_Lambda_nodejs22.x';
const puppeteer = (await import('puppeteer-core')).default;
const chromium = (await import('@sparticuz/chromium')).default;
const fs = await import('node:fs');
const path = await import('node:path');

const REPO = '/home/user/lin2';
const bScene = fs.readFileSync(path.join(REPO, 'theme/fantasy/login-scene.jpg')).toString('base64');
const bLoginRef = fs.readFileSync('/tmp/arena-coding-uploads/2026-11-28_15-39-55.png').toString('base64');
const bBossFull = fs.readFileSync(path.join(REPO, 'pic/world_boss.jpg')).toString('base64');

const browser = await puppeteer.launch({
  executablePath: await chromium.executablePath(),
  headless: 'shell',
  args: [...chromium.args, '--no-sandbox', '--disable-gpu'],
});
const page = await browser.newPage();

await page.setContent(`
<img id="scene" src="data:image/jpeg;base64,${bScene}">
<img id="lref"  src="data:image/png;base64,${bLoginRef}">
<img id="boss"  src="data:image/jpeg;base64,${bBossFull}">
`);

const outs = await page.evaluate(() => {
  const result = {};

  function toData(canvas, mime = 'image/png', q = 0.9) {
    const u = canvas.toDataURL(mime, q);
    return u.slice(u.indexOf(',') + 1);
  }

  // 1. Cleanly crop login-scene.jpg (remove outer black letterbox bars & bottom noise line, add subtle middle UI vignette)
  {
    const img = document.getElementById('scene');
    const sx = 75, sy = 2, sw = 758, sh = 1146;
    const cw = 620, ch = 938;
    const c = document.createElement('canvas');
    c.width = cw; c.height = ch;
    const g = c.getContext('2d');
    g.drawImage(img, sx, sy, sw, sh, 0, 0, cw, ch);

    // Subtle dark atmospheric vignette in the middle interior (where class cards & buttons sit) so UI pops crisply
    const vg = g.createRadialGradient(cw * 0.5, ch * 0.58, cw * 0.08, cw * 0.5, ch * 0.58, cw * 0.44);
    vg.addColorStop(0, 'rgba(8, 9, 12, 0.56)');
    vg.addColorStop(0.68, 'rgba(8, 9, 12, 0.42)');
    vg.addColorStop(1, 'rgba(8, 9, 12, 0)');
    g.fillStyle = vg;
    g.fillRect(cw * 0.11, ch * 0.25, cw * 0.78, ch * 0.62);

    // Darken the static pillar flame tips slightly so the live <canvas> fire shines dynamically on top
    for (const tx of [cw * 0.042, cw * 0.962]) {
      const fg = g.createRadialGradient(tx, ch * 0.525, 2, tx, ch * 0.525, 36);
      fg.addColorStop(0, 'rgba(18, 10, 6, 0.72)');
      fg.addColorStop(0.65, 'rgba(18, 10, 6, 0.35)');
      fg.addColorStop(1, 'rgba(18, 10, 6, 0)');
      g.fillStyle = fg;
      g.fillRect(tx - 40, ch * 0.46, 80, 80);
    }

    result['theme/fantasy/login-scene.jpg'] = toData(c, 'image/jpeg', 0.88);
  }

  // 2. Extract the 3 class portraits (Воин, Маг, Разбойник) from 2026-11-28_15-39-55.png
  {
    const r = document.getElementById('lref');
    const crops = [
      ['theme/fantasy/cls-warrior.jpg', 104, 211, 86, 88],
      ['theme/fantasy/cls-mage.jpg',    212, 211, 86, 88],
      ['theme/fantasy/cls-rogue.jpg',   321, 211, 86, 88],
    ];
    for (const [outPath, sx, sy, sw, sh] of crops) {
      const c = document.createElement('canvas');
      c.width = 140; c.height = 144;
      const g = c.getContext('2d');
      g.imageSmoothingEnabled = true;
      g.imageSmoothingQuality = 'high';
      g.drawImage(r, sx, sy, sw, sh, 0, 0, 140, 144);
      result[outPath] = toData(c, 'image/jpeg', 0.91);
    }
  }

  // 3. Optimize pic/world_boss.jpg (780x524) + square boss avatar pic/world_boss_ava.jpg (128x128) + town tile theme/fantasy/g-boss.png (72x72)
  {
    const b = document.getElementById('boss');
    const c1 = document.createElement('canvas');
    c1.width = 780; c1.height = 523;
    const g1 = c1.getContext('2d');
    g1.imageSmoothingQuality = 'high';
    g1.drawImage(b, 0, 0, b.naturalWidth, b.naturalHeight, 0, 0, 780, 523);
    result['pic/world_boss.jpg'] = toData(c1, 'image/jpeg', 0.88);

    // Square avatar centered on boss torso & wings
    const c2 = document.createElement('canvas');
    c2.width = 128; c2.height = 128;
    const g2 = c2.getContext('2d');
    g2.imageSmoothingQuality = 'high';
    const side = Math.floor(b.naturalHeight * 0.72);
    const bx = Math.floor((b.naturalWidth - side) * 0.5);
    const by = Math.floor(b.naturalHeight * 0.17);
    g2.drawImage(b, bx, by, side, side, 0, 0, 128, 128);
    result['pic/world_boss_ava.jpg'] = toData(c2, 'image/jpeg', 0.90);

    // Town tile 72x72 PNG
    const c3 = document.createElement('canvas');
    c3.width = 72; c3.height = 72;
    const g3 = c3.getContext('2d');
    g3.imageSmoothingQuality = 'high';
    g3.drawImage(c2, 0, 0, 72, 72);
    // Crisp dark-crimson vignette & inner bronze rim
    const rg = g3.createRadialGradient(36, 36, 18, 36, 36, 50);
    rg.addColorStop(0, 'rgba(0,0,0,0)');
    rg.addColorStop(1, 'rgba(12,6,8,0.55)');
    g3.fillStyle = rg;
    g3.fillRect(0, 0, 72, 72);
    result['theme/fantasy/g-boss.png'] = toData(c3, 'image/png');
  }

  // 4. Crisp diagonal steel-and-gold sword icon for the World Boss red attack button (theme/fantasy/wb-sword.png, 64x64)
  {
    const c = document.createElement('canvas');
    c.width = 64; c.height = 64;
    const g = c.getContext('2d');
    g.save();
    g.translate(32, 32);
    g.rotate(Math.PI / 4); // blade pointing top-right (diagonal like reference!)

    // Drop shadow
    g.shadowColor = 'rgba(0, 0, 0, 0.65)';
    g.shadowBlur = 5;
    g.shadowOffsetX = 1;
    g.shadowOffsetY = 2;

    // Blade (left + right bevels pointing up)
    g.beginPath();
    g.moveTo(0, -25);
    g.lineTo(5.2, -16);
    g.lineTo(4.4, 8);
    g.lineTo(-4.4, 8);
    g.lineTo(-5.2, -16);
    g.closePath();
    const blG = g.createLinearGradient(-5, 0, 5, 0);
    blG.addColorStop(0, '#f4f7fb');
    blG.addColorStop(0.48, '#dce3ec');
    blG.addColorStop(0.51, '#8d99a8');
    blG.addColorStop(1, '#b7c2d0');
    g.fillStyle = blG;
    g.fill();
    g.lineWidth = 0.9;
    g.strokeStyle = '#434b56';
    g.stroke();

    // Central fuller ridge
    g.shadowColor = 'transparent';
    g.beginPath();
    g.moveTo(0, -23);
    g.lineTo(0, 7);
    g.strokeStyle = 'rgba(255,255,255,0.75)';
    g.lineWidth = 1;
    g.stroke();

    // Golden crossguard
    g.shadowColor = 'rgba(0,0,0,0.5)';
    g.shadowBlur = 3;
    g.beginPath();
    g.moveTo(-11, 7);
    g.quadraticCurveTo(0, 9.5, 11, 7);
    g.lineTo(10, 11.2);
    g.quadraticCurveTo(0, 12.8, -10, 11.2);
    g.closePath();
    const gdG = g.createLinearGradient(-11, 7, 11, 12);
    gdG.addColorStop(0, '#f7df9c');
    gdG.addColorStop(0.5, '#d4a24c');
    gdG.addColorStop(1, '#8c5e20');
    g.fillStyle = gdG;
    g.fill();
    g.strokeStyle = '#53340e';
    g.lineWidth = 0.8;
    g.stroke();

    // Grip
    g.fillStyle = '#4e2b1b';
    g.fillRect(-2.4, 11, 4.8, 9.5);
    g.strokeStyle = '#c89646';
    g.lineWidth = 0.9;
    for (let y = 13; y <= 19; y += 2.8) {
      g.beginPath(); g.moveTo(-2.4, y); g.lineTo(2.4, y + 1); g.stroke();
    }

    // Golden pommel
    g.beginPath();
    g.arc(0, 22.2, 3.6, 0, Math.PI * 2);
    g.fillStyle = gdG;
    g.fill();
    g.strokeStyle = '#53340e';
    g.stroke();

    // Ruby gem in crossguard center
    g.beginPath();
    g.arc(0, 9.5, 1.8, 0, Math.PI * 2);
    g.fillStyle = '#e53935';
    g.fill();

    g.restore();
    result['theme/fantasy/wb-sword.png'] = toData(c, 'image/png');
  }

  // 5. Crimson gothic hanging flag texture (theme/fantasy/flag-banner.png, 110x260) for <canvas> wind-wave animation
  {
    const c = document.createElement('canvas');
    c.width = 110; c.height = 260;
    const g = c.getContext('2d');

    // Tattered gothic pennant silhouette
    g.beginPath();
    g.moveTo(8, 0);
    g.lineTo(102, 0);
    g.lineTo(98, 205);
    g.lineTo(84, 236);
    g.lineTo(74, 218);
    g.lineTo(55, 256);
    g.lineTo(36, 218);
    g.lineTo(26, 236);
    g.lineTo(12, 205);
    g.closePath();

    const fg = g.createLinearGradient(0, 0, 110, 250);
    fg.addColorStop(0, '#5a0c0e');
    fg.addColorStop(0.32, '#8e1719');
    fg.addColorStop(0.55, '#a31d1f');
    fg.addColorStop(0.82, '#6d1012');
    fg.addColorStop(1, '#3b0708');
    g.fillStyle = fg;
    g.fill();

    // Subtle fabric weave & vertical fold shading
    g.save();
    g.clip();
    for (let y = 0; y < 260; y += 3) {
      g.fillStyle = y % 6 === 0 ? 'rgba(0,0,0,0.08)' : 'rgba(255,210,190,0.03)';
      g.fillRect(0, y, 110, 1);
    }
    const fold = g.createLinearGradient(0, 0, 110, 0);
    fold.addColorStop(0, 'rgba(0,0,0,0.45)');
    fold.addColorStop(0.25, 'rgba(255,140,120,0.10)');
    fold.addColorStop(0.5, 'rgba(0,0,0,0.22)');
    fold.addColorStop(0.76, 'rgba(255,140,120,0.12)');
    fold.addColorStop(1, 'rgba(0,0,0,0.48)');
    g.fillStyle = fold;
    g.fillRect(0, 0, 110, 260);

    // Subtle dark gold inner border trim
    g.strokeStyle = 'rgba(212, 168, 106, 0.35)';
    g.lineWidth = 1.5;
    g.strokeRect(16, 8, 78, 195);

    // Pale ivory-silver gothic trident sigil (matching reference banners!)
    g.translate(55, 118);
    g.fillStyle = 'rgba(232, 212, 196, 0.78)';
    g.strokeStyle = 'rgba(40, 8, 8, 0.55)';
    g.lineWidth = 1.2;

    // Central spear
    g.beginPath();
    g.moveTo(0, -44);
    g.lineTo(6, -24);
    g.lineTo(2.5, -26);
    g.lineTo(2.5, 38);
    g.lineTo(0, 46);
    g.lineTo(-2.5, 38);
    g.lineTo(-2.5, -26);
    g.lineTo(-6, -24);
    g.closePath();
    g.fill(); g.stroke();

    // Left & right curved prongs
    for (const s of [-1, 1]) {
      g.beginPath();
      g.moveTo(s * 2, 6);
      g.quadraticCurveTo(s * 22, -2, s * 20, -28);
      g.lineTo(s * 25, -20);
      g.quadraticCurveTo(s * 26, 8, s * 2, 16);
      g.closePath();
      g.fill(); g.stroke();

      // Lower cross-bar flourish
      g.beginPath();
      g.moveTo(s * 2, 18);
      g.lineTo(s * 13, 26);
      g.lineTo(s * 9, 30);
      g.lineTo(s * 2, 24);
      g.closePath();
      g.fill();
    }
    g.restore();

    result['theme/fantasy/flag-banner.png'] = toData(c, 'image/png');
  }

  return result;
});

for (const [rel, b64] of Object.entries(outs)) {
  const full = path.join(REPO, rel);
  fs.mkdirSync(path.dirname(full), { recursive: true });
  fs.writeFileSync(full, Buffer.from(b64, 'base64'));
  console.log('wrote', rel, fs.statSync(full).size, 'bytes');
}

await browser.close();
