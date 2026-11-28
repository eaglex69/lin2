/*
 * Мрачные миры (LIN2.LOL) — Login Screen FX:
 *   1. Realistic wind-rippling crimson flags at the top-left & top-right of the gothic arch (<canvas> cloth strip mesh).
 *   2. Roaring, flickering flames + rising glowing embers + pulsing torchlight in both side torches (<canvas> fire engine).
 *   3. Background dark-fantasy soundtrack (<audio loop>) with auto-start, first-gesture unlock, and mute/unmute toggle.
 *   4. Interactive class selection & smooth login drawer toggle.
 */
(function () {
  'use strict';
  var W = window, D = document;

  function initSplash() {
    var root = D.getElementById('mm-splash');
    if (!root || root.getAttribute('data-fx-bound') === '1') return;
    root.setAttribute('data-fx-bound', '1');

    // 1. Class cards selection -> updates "НАЧАТЬ ИГРУ" link
    var startBtn = D.getElementById('mm-start-btn');
    var cards = Array.prototype.slice.call(root.querySelectorAll('.mm-cls-card'));
    cards.forEach(function (card) {
      card.addEventListener('click', function (ev) {
        ev.preventDefault();
        cards.forEach(function (c) { c.classList.remove('active'); });
        card.classList.add('active');
        var cls = card.getAttribute('data-cls') || 'warrior';
        if (startBtn) {
          startBtn.setAttribute('href', 'account.php?cls=' + encodeURIComponent(cls));
        }
      });
    });

    // 2. "ВОЙТИ В АККАУНТ" drawer toggle
    var loginBtn = D.getElementById('mm-login-toggle');
    var modal = D.getElementById('mm-login-modal');
    var closeBtn = D.getElementById('mm-login-close');
    if (loginBtn && modal) {
      loginBtn.addEventListener('click', function (ev) {
        ev.preventDefault();
        modal.classList.add('open');
        var inp = modal.querySelector('input[name="log"]');
        if (inp) setTimeout(function () { try { inp.focus(); } catch (e) {} }, 80);
      });
    }
    if (closeBtn && modal) {
      closeBtn.addEventListener('click', function (ev) {
        ev.preventDefault();
        modal.classList.remove('open');
      });
    }
    if (modal) {
      modal.addEventListener('click', function (ev) {
        if (ev.target === modal) modal.classList.remove('open');
      });
    }

    // 3. Background music (<audio loop>) + mute/unmute button + autoplay unlock
    var bgm = D.getElementById('mm-bgm');
    var audBtn = D.getElementById('mm-audio-btn');
    var userMuted = false;

    function syncAudioBtn() {
      if (!audBtn || !bgm) return;
      var playing = !bgm.paused && !bgm.muted;
      audBtn.classList.toggle('on', playing);
      audBtn.setAttribute('title', playing ? 'Выключить фоновую музыку' : 'Включить фоновую музыку');
    }

    function tryPlayAudio() {
      if (!bgm || userMuted) return;
      bgm.volume = 0.52;
      bgm.muted = false;
      var p = bgm.play();
      if (p && typeof p.then === 'function') {
        p.then(syncAudioBtn).catch(function () { syncAudioBtn(); });
      } else {
        syncAudioBtn();
      }
    }

    if (bgm) {
      bgm.addEventListener('play', syncAudioBtn);
      bgm.addEventListener('pause', syncAudioBtn);
      tryPlayAudio();

      var unlockOnce = function () {
        if (!D.body.contains(root)) {
          ['pointerdown', 'touchstart', 'keydown', 'click'].forEach(function (evName) {
            D.removeEventListener(evName, unlockOnce, true);
          });
          return;
        }
        if (!userMuted && bgm.paused) {
          tryPlayAudio();
        }
      };
      ['pointerdown', 'touchstart', 'keydown', 'click'].forEach(function (evName) {
        D.addEventListener(evName, unlockOnce, true);
      });

      if (audBtn) {
        audBtn.addEventListener('click', function (ev) {
          ev.preventDefault();
          ev.stopPropagation();
          if (bgm.paused || bgm.muted) {
            userMuted = false;
            tryPlayAudio();
          } else {
            userMuted = true;
            bgm.pause();
            syncAudioBtn();
          }
        });
      }
    }

    // 4. <canvas> Waving Top Flags + Burning Side Torches
    var canvas = D.getElementById('mm-fx-canvas');
    if (!canvas || !canvas.getContext) return;
    var ctx = canvas.getContext('2d');

    var flagImg = new Image();
    var flagReady = false;
    flagImg.onload = function () { flagReady = true; };
    flagImg.src = canvas.getAttribute('data-flag-src') || '/theme/fantasy/flag-banner.png';

    var cw = 0, ch = 0, dpr = Math.min(2, W.devicePixelRatio || 1);
    function resize() {
      var rect = root.getBoundingClientRect();
      cw = Math.max(300, Math.round(rect.width));
      ch = Math.max(460, Math.round(rect.height));
      canvas.width = Math.round(cw * dpr);
      canvas.height = Math.round(ch * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }
    resize();
    W.addEventListener('resize', resize);

    // Particle pool for the two side torches + subtle lower ember sparks
    var flames = [];
    var sparks = [];

    function spawnFlame(tx, ty, scale) {
      flames.push({
        x: tx + (Math.random() - 0.5) * 14 * scale,
        y: ty + (Math.random() - 0.5) * 5 * scale,
        vx: (Math.random() - 0.5) * 14 * scale,
        vy: -(46 + Math.random() * 44) * scale,
        r: (10 + Math.random() * 9) * scale,
        life: 0,
        maxLife: 0.42 + Math.random() * 0.36,
        seed: Math.random() * 10
      });
    }

    function spawnSpark(tx, ty) {
      sparks.push({
        x: tx + (Math.random() - 0.5) * 18,
        y: ty - Math.random() * 8,
        vx: (Math.random() - 0.42) * 24,
        vy: -(38 + Math.random() * 55),
        r: 1.0 + Math.random() * 1.6,
        life: 0,
        maxLife: 0.8 + Math.random() * 0.9
      });
    }

    function drawWavingFlag(cx, cy, dstW, dstH, tiltRad, t, phaseOffset, mirror) {
      if (!flagReady) return;
      var sw = flagImg.naturalWidth || 110;
      var sh = flagImg.naturalHeight || 260;
      var strips = 42;
      var stripSrcH = sh / strips;
      var stripDstH = dstH / strips;

      ctx.save();
      ctx.translate(cx, cy);
      ctx.rotate(tiltRad);
      if (mirror) ctx.scale(-1, 1);

      for (var i = 0; i < strips; i++) {
        var k = i / strips; // 0 at top rod -> 1 at bottom tattered tip
        var kNext = (i + 1) / strips;
        var amp = Math.pow(k, 1.32) * (dstW * 0.21);

        var wave1 = Math.sin(k * 5.6 - t * 3.35 + phaseOffset);
        var wave2 = 0.45 * Math.sin(k * 10.4 - t * 5.4 + phaseOffset * 1.7);
        var gust  = 0.30 * Math.sin(t * 1.45 + phaseOffset) * k;
        var dx = amp * (wave1 + wave2 + gust);

        // Derivative of wave -> realistic cloth fold lighting & shadow!
        var slope = Math.cos(k * 5.6 - t * 3.35 + phaseOffset) * k;
        var squeeze = 1.0 - Math.abs(slope) * 0.07;

        var sy = i * stripSrcH;
        var dy = i * stripDstH + Math.sin(k * 4.2 - t * 2.7 + phaseOffset) * (k * 2.2);
        var wCur = dstW * squeeze;

        ctx.drawImage(
          flagImg,
          0, sy, sw, Math.min(sh - sy, stripSrcH + 0.9),
          -wCur * 0.5 + dx, dy, wCur, stripDstH + 0.8
        );

        if (Math.abs(slope) > 0.08) {
          ctx.fillStyle = slope > 0
            ? 'rgba(255, 175, 140, ' + (Math.min(0.16, slope * 0.14)).toFixed(3) + ')'
            : 'rgba(10, 2, 4, ' + (Math.min(0.32, -slope * 0.28)).toFixed(3) + ')';
          ctx.fillRect(-wCur * 0.5 + dx, dy, wCur, stripDstH + 0.5);
        }
      }

      ctx.restore();
    }

    var lastTs = performance.now();
    function frame(now) {
      if (!D.body.contains(root)) {
        if (bgm && !bgm.paused) bgm.pause();
        return;
      }
      var dt = Math.min(0.05, Math.max(0.005, (now - lastTs) / 1000));
      lastTs = now;
      var t = now / 1000;

      ctx.clearRect(0, 0, cw, ch);

      // A. Draw the two wind-blown crimson gothic flags at the top-left and top-right of the arch
      var flagW = cw * 0.165;
      var flagH = ch * 0.285;
      drawWavingFlag(cw * 0.078, ch * 0.048, flagW, flagH, -0.15, t, 0.0, false);
      drawWavingFlag(cw * 0.922, ch * 0.048, flagW, flagH,  0.15, t, 1.85, true);

      // B. Side torch positions (left pillar bowl & right pillar bowl)
      var lTorchX = cw * 0.052, lTorchY = ch * 0.538;
      var rTorchX = cw * 0.948, rTorchY = ch * 0.538;
      var scale = Math.max(0.75, cw / 430);

      for (var s = 0; s < 3; s++) {
        spawnFlame(lTorchX, lTorchY, scale);
        spawnFlame(rTorchX, rTorchY, scale);
      }
      if (Math.random() < 0.55) spawnSpark(lTorchX, lTorchY);
      if (Math.random() < 0.55) spawnSpark(rTorchX, rTorchY);
      // Occasional subtle embers from lower coal braziers
      if (Math.random() < 0.18) spawnSpark(cw * 0.185, ch * 0.76);
      if (Math.random() < 0.18) spawnSpark(cw * 0.815, ch * 0.76);

      ctx.save();
      ctx.globalCompositeOperation = 'lighter';

      // Pulsing warm torchlight glow on both stone pillars
      var flickerL = 0.85 + 0.15 * Math.sin(t * 11.3) * Math.cos(t * 7.1);
      var flickerR = 0.85 + 0.15 * Math.sin(t * 10.1 + 1.4) * Math.cos(t * 6.3);
      [[lTorchX, lTorchY, flickerL], [rTorchX, rTorchY, flickerR]].forEach(function (tp) {
        var gx = tp[0], gy = tp[1] - 18 * scale, fl = tp[2];
        var halo = ctx.createRadialGradient(gx, gy, 3, gx, gy, 72 * scale);
        halo.addColorStop(0, 'rgba(255, 165, 60, ' + (0.34 * fl).toFixed(3) + ')');
        halo.addColorStop(0.45, 'rgba(225, 82, 18, ' + (0.16 * fl).toFixed(3) + ')');
        halo.addColorStop(1, 'rgba(180, 40, 5, 0)');
        ctx.fillStyle = halo;
        ctx.beginPath();
        ctx.arc(gx, gy, 72 * scale, 0, Math.PI * 2);
        ctx.fill();
      });

      // Update & render flame tongues
      var windPush = 14 * Math.sin(t * 2.2) + 6;
      for (var i = flames.length - 1; i >= 0; i--) {
        var f = flames[i];
        f.life += dt;
        if (f.life >= f.maxLife) {
          flames.splice(i, 1);
          continue;
        }
        var p = f.life / f.maxLife;
        var turb = Math.sin(t * 14 + f.seed + p * 6) * 22 * scale;
        f.x += (f.vx + turb + windPush * p) * dt;
        f.y += f.vy * dt;

        var rad = Math.max(1, f.r * (1 - p * 0.78));
        var alpha = p < 0.18 ? (p / 0.18) : (1 - p);
        var fg = ctx.createRadialGradient(f.x, f.y, 0, f.x, f.y, rad);
        if (p < 0.28) {
          fg.addColorStop(0, 'rgba(255, 250, 210, ' + (0.72 * alpha).toFixed(3) + ')');
          fg.addColorStop(0.5, 'rgba(255, 175, 45, ' + (0.48 * alpha).toFixed(3) + ')');
          fg.addColorStop(1, 'rgba(220, 65, 10, 0)');
        } else {
          fg.addColorStop(0, 'rgba(255, 140, 28, ' + (0.58 * alpha).toFixed(3) + ')');
          fg.addColorStop(0.55, 'rgba(215, 45, 10, ' + (0.32 * alpha).toFixed(3) + ')');
          fg.addColorStop(1, 'rgba(120, 15, 5, 0)');
        }
        ctx.fillStyle = fg;
        ctx.beginPath();
        ctx.arc(f.x, f.y, rad, 0, Math.PI * 2);
        ctx.fill();
      }

      // Update & render rising glowing embers/sparks
      for (var j = sparks.length - 1; j >= 0; j--) {
        var sp = sparks[j];
        sp.life += dt;
        if (sp.life >= sp.maxLife) {
          sparks.splice(j, 1);
          continue;
        }
        var spPct = sp.life / sp.maxLife;
        sp.x += (sp.vx + Math.sin(t * 9 + j) * 16 + windPush * 0.6) * dt;
        sp.y += sp.vy * dt;
        var spAlpha = 1 - spPct;
        ctx.fillStyle = 'rgba(255, 210, 110, ' + (0.9 * spAlpha).toFixed(3) + ')';
        ctx.beginPath();
        ctx.arc(sp.x, sp.y, sp.r * (1 - spPct * 0.4), 0, Math.PI * 2);
        ctx.fill();
      }

      ctx.restore();
      W.requestAnimationFrame(frame);
    }

    W.requestAnimationFrame(frame);
  }

  if (D.readyState === 'loading') {
    D.addEventListener('DOMContentLoaded', initSplash);
  } else {
    initSplash();
  }
  D.addEventListener('lx:render', initSplash);
})();
