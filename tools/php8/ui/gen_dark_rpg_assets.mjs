import fs from 'node:fs';
import path from 'node:path';

process.env.AWS_EXECUTION_ENV = process.env.AWS_EXECUTION_ENV || 'AWS_Lambda_nodejs22.x';
const chromium = (await import('@sparticuz/chromium')).default;
const puppeteer = (await import('puppeteer-core')).default;

const OUT_DIR = path.resolve(import.meta.dirname, '../../../theme/fantasy');

const browser = await puppeteer.launch({
  executablePath: await chromium.executablePath(),
  headless: 'shell',
  args: [...chromium.args, '--no-sandbox', '--disable-gpu'],
});

const page = await browser.newPage();
await page.setViewport({ width: 800, height: 800, deviceScaleFactor: 1 });

const assets = await page.evaluate(() => {
  // Deterministic PRNG + Periodic tileable 2D value/FBM noise
  function mulberry32(a) {
    return function () {
      let t = (a += 0x6d2b79f5);
      t = Math.imul(t ^ (t >>> 15), t | 1);
      t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }

  function makePeriodicGrid(periodX, periodY, seed) {
    const rng = mulberry32(seed);
    const g = new Float32Array(periodX * periodY);
    for (let i = 0; i < g.length; i++) g[i] = rng();
    return { g, px: periodX, py: periodY };
  }

  function smoothstep(t) {
    return t * t * (3 - 2 * t);
  }

  function samplePeriodic(grid, u, v) {
    const x = ((u % 1) + 1) % 1 * grid.px;
    const y = ((v % 1) + 1) % 1 * grid.py;
    const x0 = Math.floor(x) % grid.px;
    const y0 = Math.floor(y) % grid.py;
    const x1 = (x0 + 1) % grid.px;
    const y1 = (y0 + 1) % grid.py;
    const sx = smoothstep(x - Math.floor(x));
    const sy = smoothstep(y - Math.floor(y));
    const v00 = grid.g[y0 * grid.px + x0];
    const v10 = grid.g[y0 * grid.px + x1];
    const v01 = grid.g[y1 * grid.px + x0];
    const v11 = grid.g[y1 * grid.px + x1];
    const ix0 = v00 + (v10 - v00) * sx;
    const ix1 = v01 + (v11 - v01) * sx;
    return ix0 + (ix1 - ix0) * sy;
  }

  function fbmPeriodic(u, v, baseX, baseY, octaves, seed) {
    let sum = 0;
    let amp = 0.5;
    let norm = 0;
    for (let o = 0; o < octaves; o++) {
      const mul = 1 << o;
      const grid = makePeriodicGrid(baseX * mul, baseY * mul, seed + o * 977);
      sum += amp * samplePeriodic(grid, u, v);
      norm += amp;
      amp *= 0.5;
    }
    return sum / norm;
  }

  // Prebuild octave grids once per texture so pixel loops are super fast!
  function buildOctaves(baseX, baseY, octaves, seed) {
    const arr = [];
    let amp = 0.5;
    let norm = 0;
    for (let o = 0; o < octaves; o++) {
      const mul = 1 << o;
      arr.push({ grid: makePeriodicGrid(baseX * mul, baseY * mul, seed + o * 1337), amp });
      norm += amp;
      amp *= 0.52;
    }
    return { arr, norm };
  }

  function evalOctaves(oct, u, v) {
    let s = 0;
    for (let i = 0; i < oct.arr.length; i++) {
      s += oct.arr[i].amp * samplePeriodic(oct.arr[i].grid, u, v);
    }
    return s / oct.norm;
  }

  function clamp(v) {
    return v < 0 ? 0 : v > 255 ? 255 : v | 0;
  }

  function lerp(a, b, t) {
    return a + (b - a) * t;
  }

  const out = {};

  // -------------------------------------------------------------------------
  // 1. tx-bg.jpg (512x512): Deep matte charcoal-espresso obsidian stone
  // -------------------------------------------------------------------------
  {
    const w = 512, h = 512;
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');
    const img = ctx.createImageData(w, h);
    const d = img.data;
    const clouds = buildOctaves(6, 6, 5, 101);
    const fine = buildOctaves(24, 24, 3, 202);
    const rng = mulberry32(303);

    for (let y = 0; y < h; y++) {
      const v = y / h;
      for (let x = 0; x < w; x++) {
        const u = x / w;
        const n1 = evalOctaves(clouds, u, v);      // 0..1 broad stone mottling
        const n2 = evalOctaves(fine, u, v);        // 0..1 fine slate grain
        const grain = (rng() - 0.5) * 5.5;
        // Base palette from reference: #140f10 (20,15,16) .. #261e1f (38,30,31)
        const t = Math.max(0, Math.min(1, (n1 - 0.18) / 0.64));
        const m = (n2 - 0.5) * 9;
        const r = clamp(lerp(19, 39, t) + m + grain);
        const g = clamp(lerp(14, 30, t) + m * 0.85 + grain * 0.85);
        const b = clamp(lerp(15, 31, t) + m * 0.85 + grain * 0.85);
        const idx = (y * w + x) * 4;
        d[idx] = r; d[idx + 1] = g; d[idx + 2] = b; d[idx + 3] = 255;
      }
    }
    ctx.putImageData(img, 0, 0);
    out['tx-bg.jpg'] = c.toDataURL('image/jpeg', 0.92);
  }

  // -------------------------------------------------------------------------
  // 2. tx-panel.jpg (512x512): Subtle dark espresso-umber card/panel texture
  // -------------------------------------------------------------------------
  {
    const w = 512, h = 512;
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');
    const img = ctx.createImageData(w, h);
    const d = img.data;
    const clouds = buildOctaves(5, 5, 5, 404);
    const brush = buildOctaves(32, 8, 3, 505);
    const rng = mulberry32(606);

    for (let y = 0; y < h; y++) {
      const v = y / h;
      for (let x = 0; x < w; x++) {
        const u = x / w;
        const n1 = evalOctaves(clouds, u, v);
        const n2 = evalOctaves(brush, u, v);
        const grain = (rng() - 0.5) * 4.0;
        // Base palette from reference rows/stage: #1b1414 (27,20,20) .. #2d2321 (45,35,33)
        const t = Math.max(0, Math.min(1, (n1 - 0.2) / 0.6));
        const m = (n2 - 0.5) * 7;
        const r = clamp(lerp(27, 45, t) + m + grain);
        const g = clamp(lerp(20, 34, t) + m * 0.82 + grain * 0.82);
        const b = clamp(lerp(20, 32, t) + m * 0.78 + grain * 0.78);
        const idx = (y * w + x) * 4;
        d[idx] = r; d[idx + 1] = g; d[idx + 2] = b; d[idx + 3] = 255;
      }
    }
    ctx.putImageData(img, 0, 0);
    out['tx-panel.jpg'] = c.toDataURL('image/jpeg', 0.92);
  }

  // -------------------------------------------------------------------------
  // 3. tx-copper.jpg (512x256): Distressed Dusty Rose-Bronze / Terracotta
  //    Matches active tab (스킬) & secondary button (연속레벨업) in reference!
  // -------------------------------------------------------------------------
  {
    const w = 512, h = 256;
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');
    const img = ctx.createImageData(w, h);
    const d = img.data;
    const clouds = buildOctaves(5, 3, 5, 707);
    const blotch = buildOctaves(12, 8, 4, 808);
    const streak = buildOctaves(42, 8, 3, 909);
    const speck1 = buildOctaves(128, 64, 3, 1010);
    const speck2 = buildOctaves(64, 32, 3, 1099);
    const rng = mulberry32(1111);

    for (let y = 0; y < h; y++) {
      const v = y / h;
      const edgeDist = Math.min(v, 1 - v) * 2; // 0 at top/bottom, 1 at middle
      const centerLift = Math.pow(Math.sin(v * Math.PI), 0.45);
      for (let x = 0; x < w; x++) {
        const u = x / w;
        const n1 = evalOctaves(clouds, u, v);
        const n2 = evalOctaves(blotch, u, v);
        const n3 = evalOctaves(streak, u, v);
        const sp = evalOctaves(speck1, u, v) * 0.65 + evalOctaves(speck2, u, v) * 0.35;
        const grain = (rng() - 0.5) * 7.5;

        // Smooth mottled dusty rose-bronze (#c69072 center <-> #965d4b mid <-> #734435 shadow)
        let t = Math.max(0, Math.min(1, (n1 * 0.62 + n2 * 0.38 - 0.16) / 0.68));
        t = t * 0.68 + centerLift * 0.32;

        let r = lerp(116, 206, t) + (n3 - 0.5) * 16 + grain;
        let g = lerp(70, 148, t) + (n3 - 0.5) * 12 + grain * 0.8;
        let b = lerp(55, 116, t) + (n3 - 0.5) * 10 + grain * 0.72;

        // Fine organic grunge flecks concentrated near the top/bottom edges (like 스킬 & 연속레벨업!)
        const edgeMask = Math.pow(Math.max(0, 1 - edgeDist * 1.45), 1.35);
        const wearScore = sp + edgeMask * 0.32 + (rng() - 0.5) * 0.08;
        if (wearScore > 0.83) {
          const dk = Math.min(1, (wearScore - 0.83) * 5.2);
          r = lerp(r, 34, dk * 0.78);
          g = lerp(g, 20, dk * 0.80);
          b = lerp(b, 17, dk * 0.80);
        }

        const idx = (y * w + x) * 4;
        d[idx] = clamp(r); d[idx + 1] = clamp(g); d[idx + 2] = clamp(b); d[idx + 3] = 255;
      }
    }
    ctx.putImageData(img, 0, 0);
    window.__copperCanvas = c;
    out['tx-copper.jpg'] = c.toDataURL('image/jpeg', 0.93);
  }

  // -------------------------------------------------------------------------
  // 4. tx-gold.jpg (512x256): Mottled Champagne-Sandstone / Parchment-Gold
  //    Matches primary button (레벨업) in reference!
  // -------------------------------------------------------------------------
  {
    const w = 512, h = 256;
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');
    const img = ctx.createImageData(w, h);
    const d = img.data;
    const clouds = buildOctaves(5, 3, 5, 1212);
    const blotch = buildOctaves(12, 8, 4, 1313);
    const fiber = buildOctaves(42, 12, 3, 1414);
    const speck1 = buildOctaves(128, 64, 3, 1515);
    const speck2 = buildOctaves(64, 32, 3, 1599);
    const rng = mulberry32(1616);

    for (let y = 0; y < h; y++) {
      const v = y / h;
      const edgeDist = Math.min(v, 1 - v) * 2;
      const centerLift = Math.pow(Math.sin(v * Math.PI), 0.45);
      for (let x = 0; x < w; x++) {
        const u = x / w;
        const n1 = evalOctaves(clouds, u, v);
        const n2 = evalOctaves(blotch, u, v);
        const n3 = evalOctaves(fiber, u, v);
        const sp = evalOctaves(speck1, u, v) * 0.65 + evalOctaves(speck2, u, v) * 0.35;
        const grain = (rng() - 0.5) * 6.5;

        let t = Math.max(0, Math.min(1, (n1 * 0.6 + n2 * 0.4 - 0.14) / 0.68));
        t = t * 0.66 + centerLift * 0.34;

        let r = lerp(152, 238, t) + (n3 - 0.5) * 14 + grain;
        let g = lerp(112, 208, t) + (n3 - 0.5) * 12 + grain * 0.88;
        let b = lerp(78, 170, t) + (n3 - 0.5) * 10 + grain * 0.76;

        const edgeMask = Math.pow(Math.max(0, 1 - edgeDist * 1.45), 1.35);
        const wearScore = sp + edgeMask * 0.32 + (rng() - 0.5) * 0.08;
        if (wearScore > 0.84) {
          const dk = Math.min(1, (wearScore - 0.84) * 5.0);
          r = lerp(r, 48, dk * 0.75);
          g = lerp(g, 30, dk * 0.78);
          b = lerp(b, 19, dk * 0.80);
        }

        const idx = (y * w + x) * 4;
        d[idx] = clamp(r); d[idx + 1] = clamp(g); d[idx + 2] = clamp(b); d[idx + 3] = 255;
      }
    }
    ctx.putImageData(img, 0, 0);
    window.__goldCanvas = c;
    out['tx-gold.jpg'] = c.toDataURL('image/jpeg', 0.93);
  }

  // -------------------------------------------------------------------------
  // 5. hex-stage.png (320x360): Subtle sacred-geometry hexagram behind hero
  // -------------------------------------------------------------------------
  {
    const w = 320, h = 360;
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');
    const cx = w / 2, cy = h * 0.48;

    // Soft warm candlelight aura in the middle of the stage
    const glow = ctx.createRadialGradient(cx, cy, 8, cx, cy, 152);
    glow.addColorStop(0, 'rgba(214, 174, 128, 0.12)');
    glow.addColorStop(0.55, 'rgba(150, 108, 82, 0.05)');
    glow.addColorStop(1, 'rgba(0, 0, 0, 0)');
    ctx.fillStyle = glow;
    ctx.fillRect(0, 0, w, h);

    ctx.strokeStyle = 'rgba(208, 178, 148, 0.11)';
    ctx.lineWidth = 1.15;

    // Concentric arcane circles
    for (const rad of [126, 118, 84]) {
      ctx.beginPath();
      ctx.arc(cx, cy, rad, 0, Math.PI * 2);
      ctx.stroke();
    }

    // Two intersecting equilateral triangles (hexagram seen behind the hero in reference!)
    for (const rot of [-Math.PI / 2, Math.PI / 2]) {
      ctx.beginPath();
      for (let i = 0; i < 3; i++) {
        const ang = rot + (i * Math.PI * 2) / 3;
        const px = cx + Math.cos(ang) * 118;
        const py = cy + Math.sin(ang) * 118;
        if (i === 0) ctx.moveTo(px, py);
        else ctx.lineTo(px, py);
      }
      ctx.closePath();
      ctx.stroke();
    }

    // Inner double-line hexagram accent
    ctx.strokeStyle = 'rgba(208, 178, 148, 0.065)';
    for (const rot of [-Math.PI / 2, Math.PI / 2]) {
      ctx.beginPath();
      for (let i = 0; i < 3; i++) {
        const ang = rot + (i * Math.PI * 2) / 3;
        const px = cx + Math.cos(ang) * 104;
        const py = cy + Math.sin(ang) * 104;
        if (i === 0) ctx.moveTo(px, py);
        else ctx.lineTo(px, py);
      }
      ctx.closePath();
      ctx.stroke();
    }

    // Subtle cardinal ticks
    ctx.strokeStyle = 'rgba(218, 186, 152, 0.13)';
    for (let i = 0; i < 12; i++) {
      const ang = (i * Math.PI) / 6;
      ctx.beginPath();
      ctx.moveTo(cx + Math.cos(ang) * 118, cy + Math.sin(ang) * 118);
      ctx.lineTo(cx + Math.cos(ang) * 126, cy + Math.sin(ang) * 126);
      ctx.stroke();
    }

    out['hex-stage.png'] = c.toDataURL('image/png');
  }

  // -------------------------------------------------------------------------
  // 6. slot-x.png (96x96): Subtle beveled dark X watermark for empty slots
  // -------------------------------------------------------------------------
  {
    const w = 96, h = 96;
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');

    ctx.lineCap = 'round';
    // Dark inset shadow
    ctx.strokeStyle = 'rgba(8, 5, 5, 0.65)';
    ctx.lineWidth = 7;
    ctx.beginPath();
    ctx.moveTo(25, 24); ctx.lineTo(71, 70);
    ctx.moveTo(71, 24); ctx.lineTo(25, 70);
    ctx.stroke();

    // Subtle warm charcoal-taupe X bar (exact match to empty slots in reference!)
    ctx.strokeStyle = 'rgba(56, 44, 42, 0.58)';
    ctx.lineWidth = 5;
    ctx.beginPath();
    ctx.moveTo(25, 25); ctx.lineTo(71, 71);
    ctx.moveTo(71, 25); ctx.lineTo(25, 71);
    ctx.stroke();

    out['slot-x.png'] = c.toDataURL('image/png');
  }

  // -------------------------------------------------------------------------
  // 7. btn-send.png (260x80): Double-framed distressed RPG button ("Отправить")
  // -------------------------------------------------------------------------
  {
    const w = 260, h = 80;
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');

    function rrect(x, y, rw, rh, r) {
      ctx.beginPath();
      ctx.roundRect(x, y, rw, rh, r);
    }

    // Outer recessed dark frame (#110b0b) + bronze hairline (#8a6248)
    rrect(1, 1, w - 2, h - 2, 9);
    ctx.fillStyle = '#110b0b';
    ctx.fill();
    ctx.lineWidth = 1.5;
    ctx.strokeStyle = '#8b6248';
    ctx.stroke();

    // Inner textured champagne-parchment plate directly from __goldCanvas!
    const pad = 5;
    rrect(pad, pad, w - pad * 2, h - pad * 2, 6);
    ctx.save();
    ctx.clip();
    ctx.drawImage(window.__goldCanvas, 0, 0, 512, 256, pad, pad, w - pad * 2, h - pad * 2);
    ctx.restore();

    // Crisp bright inner rim
    rrect(pad + 0.5, pad + 0.5, w - pad * 2 - 1, h - pad * 2 - 1, 5.5);
    ctx.lineWidth = 1.2;
    ctx.strokeStyle = '#f0d4ae';
    ctx.stroke();

    // Text: crisp dark espresso ink like 레벨업 / 연속레벨업
    ctx.font = '700 26px "Noto Sans", "Segoe UI", sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = 'rgba(255, 240, 218, 0.45)';
    ctx.fillText('Отправить', w / 2, h / 2 + 1.5);
    ctx.fillStyle = '#24130b';
    ctx.fillText('Отправить', w / 2, h / 2 + 0.5);

    out['btn-send.png'] = c.toDataURL('image/png');
  }

  // -------------------------------------------------------------------------
  // 8. fl-orn.png (280x36): Champagne & rose-bronze gothic divider
  // -------------------------------------------------------------------------
  {
    const w = 280, h = 36;
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');
    const cy = h / 2, cx = w / 2;

    const lineGrad = ctx.createLinearGradient(12, cy, w - 12, cy);
    lineGrad.addColorStop(0, 'rgba(180, 132, 98, 0)');
    lineGrad.addColorStop(0.28, 'rgba(180, 132, 98, 0.55)');
    lineGrad.addColorStop(0.5, 'rgba(232, 196, 152, 0.92)');
    lineGrad.addColorStop(0.72, 'rgba(180, 132, 98, 0.55)');
    lineGrad.addColorStop(1, 'rgba(180, 132, 98, 0)');

    ctx.strokeStyle = lineGrad;
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.moveTo(12, cy); ctx.lineTo(cx - 18, cy);
    ctx.moveTo(cx + 18, cy); ctx.lineTo(w - 12, cy);
    ctx.stroke();

    // Side small diamonds
    for (const dx of [-24, 24]) {
      ctx.fillStyle = '#b98566';
      ctx.beginPath();
      ctx.moveTo(cx + dx, cy - 3.5);
      ctx.lineTo(cx + dx + 4.5, cy);
      ctx.lineTo(cx + dx, cy + 3.5);
      ctx.lineTo(cx + dx - 4.5, cy);
      ctx.closePath();
      ctx.fill();
    }

    // Center champagne-gold diamond emblem
    const dGrad = ctx.createLinearGradient(cx, cy - 9, cx, cy + 9);
    dGrad.addColorStop(0, '#f2d8b3');
    dGrad.addColorStop(0.5, '#cfa06e');
    dGrad.addColorStop(1, '#8c5a42');
    ctx.fillStyle = dGrad;
    ctx.strokeStyle = '#241410';
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.moveTo(cx, cy - 8.5);
    ctx.lineTo(cx + 11, cy);
    ctx.lineTo(cx, cy + 8.5);
    ctx.lineTo(cx - 11, cy);
    ctx.closePath();
    ctx.fill();
    ctx.stroke();

    out['fl-orn.png'] = c.toDataURL('image/png');
  }

  // -------------------------------------------------------------------------
  // 9. ic-chevron.png (24x24): Crisp champagne-bronze select arrow
  // -------------------------------------------------------------------------
  {
    const w = 24, h = 24;
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');
    ctx.strokeStyle = '#d7ab7c';
    ctx.lineWidth = 2.4;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.beginPath();
    ctx.moveTo(6, 9);
    ctx.lineTo(12, 15.5);
    ctx.lineTo(18, 9);
    ctx.stroke();
    out['ic-chevron.png'] = c.toDataURL('image/png');
  }

  // -------------------------------------------------------------------------
  // 10. g-mail.png (96x96): Dusty rose-terracotta RPG envelope (top bar match!)
  // -------------------------------------------------------------------------
  {
    const w = 96, h = 96;
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');

    const x = 10, y = 21, ew = 76, eh = 54;
    // Shadow
    ctx.fillStyle = 'rgba(0, 0, 0, 0.55)';
    ctx.beginPath();
    ctx.roundRect(x + 1, y + 3, ew, eh, 7);
    ctx.fill();

    // Envelope body in dusty rose-bronze (#d49380 -> #9c5b4d) like reference top bar!
    const bodyGrad = ctx.createLinearGradient(0, y, 0, y + eh);
    bodyGrad.addColorStop(0, '#d69783');
    bodyGrad.addColorStop(0.55, '#b87463');
    bodyGrad.addColorStop(1, '#8c4e41');
    ctx.fillStyle = bodyGrad;
    ctx.strokeStyle = '#2b1715';
    ctx.lineWidth = 3.5;
    ctx.beginPath();
    ctx.roundRect(x, y, ew, eh, 7);
    ctx.fill();
    ctx.stroke();

    // Lower fold lines
    ctx.strokeStyle = 'rgba(52, 24, 20, 0.55)';
    ctx.lineWidth = 2.5;
    ctx.beginPath();
    ctx.moveTo(x + 4, y + eh - 4); ctx.lineTo(48, 49);
    ctx.moveTo(x + ew - 4, y + eh - 4); ctx.lineTo(48, 49);
    ctx.stroke();

    // Top flap in lighter rose-champagne
    const fg = ctx.createLinearGradient(0, y, 0, 54);
    fg.addColorStop(0, '#edd0bf');
    fg.addColorStop(1, '#c58270');
    ctx.fillStyle = fg;
    ctx.strokeStyle = '#2b1715';
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.moveTo(x + 2, y + 3);
    ctx.lineTo(48, 53);
    ctx.lineTo(x + ew - 2, y + 3);
    ctx.closePath();
    ctx.fill();
    ctx.stroke();

    // Subtle inner highlight
    ctx.strokeStyle = 'rgba(255, 236, 224, 0.38)';
    ctx.lineWidth = 1.3;
    ctx.beginPath();
    ctx.roundRect(x + 2.5, y + 2.5, ew - 5, eh - 5, 5);
    ctx.stroke();

    out['g-mail.png'] = c.toDataURL('image/png');
  }

  return out;
});

for (const [name, dataUrl] of Object.entries(assets)) {
  const b64 = dataUrl.replace(/^data:image\/\w+;base64,/, '');
  const buf = Buffer.from(b64, 'base64');
  fs.writeFileSync(path.join(OUT_DIR, name), buf);
  console.log(`Wrote ${name} (${buf.length} bytes)`);
}

await browser.close();
