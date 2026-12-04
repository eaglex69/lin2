/* Reuse one timer even when AJAX replaces a list of opponents. */
(function () {
  'use strict';
  function tick() {
    var nodes = document.querySelectorAll('.enemy-card__respawn[data-seconds]');
    Array.prototype.forEach.call(nodes, function (el) {
      if (!el.dataset.end) el.dataset.end = String(Date.now() + (parseInt(el.getAttribute('data-seconds'), 10) || 0) * 1000);
      var seconds = Math.max(0, Math.ceil((Number(el.dataset.end) - Date.now()) / 1000));
      el.textContent = seconds ? 'Возрождение через ' + Math.floor(seconds / 60) + ' мин. ' + (seconds % 60) + ' сек.' : 'Можно обновить список';
    });
  }
  tick();
  document.addEventListener('ajax:content-replaced', tick);
  setInterval(tick, 1000);
})();
