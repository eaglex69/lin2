/*
 * LIN2.LOL — live top notification watcher for the World Boss (Глобальный Босс).
 * Polls world_boss.php?mod=ping periodically so when the 3-hour spawn timer expires,
 * the global boss alert pops up at the top of the screen for everyone without reloading.
 */
(function () {
  'use strict';
  var W = window, D = document;
  if (!W.fetch) return;

  function esc(s) {
    return String(s || '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function poll() {
    var slot = D.getElementById('lx-wb-slot');
    if (!slot) return;
    fetch('/world_boss.php?mod=ping', { credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        var slotNow = D.getElementById('lx-wb-slot');
        if (!slotNow) return;
        if (d.alive) {
          slotNow.setAttribute('data-alive', '1');
          slotNow.innerHTML =
            '<a class="lx-wb-alert" href="/world_boss.php">' +
              '<img class="lx-wb-ava" src="/pic/world_boss_ava.jpg" alt="" />' +
              '<span class="lx-wb-mid">' +
                '<b class="lx-wb-tag"><span class="lx-wb-ic"></span>' + esc(d.name) + ' ПОЯВИЛСЯ!</b>' +
                '<span class="lx-wb-mini-bar"><i style="width:' + Number(d.pct || 0) + '%"></i></span>' +
                '<small class="lx-wb-sub">HP: ' + esc(d.hp_label) + ' &middot; Всем в бой!</small>' +
              '</span>' +
              '<span class="lx-wb-go">В БОЙ &raquo;</span>' +
            '</a>';
        } else {
          slotNow.setAttribute('data-alive', '0');
          slotNow.innerHTML = '';
        }
      })
      .catch(function () {});
  }

  setInterval(poll, 25000);
})();
