/* One server-issued token per turn; never retry an uncertain POST. */
(function () {
  'use strict';
  function cooldowns(root) {
    root.querySelectorAll('button[data-ready]').forEach(function (button) {
      var left = parseInt(button.getAttribute('data-ready'), 10) || 0;
      var total = Math.max(1, parseInt(button.getAttribute('data-total'), 10) || left);
      var end = Date.now() + left * 1000, overlay = button.querySelector('.af__cool');
      var label = button.querySelector('.af__cool-time'), bar = button.querySelector('.af__cool-track i');
      var timer = setInterval(function () {
        if (!button.isConnected) { clearInterval(timer); return; }
        var remain = Math.max(0, (end - Date.now()) / 1000);
        if (label) label.textContent = Math.ceil(remain);
        if (bar) bar.style.width = Math.max(0, Math.min(100, (total - remain) * 100 / total)) + '%';
        if (!remain) { clearInterval(timer); button.disabled = false; if (overlay) overlay.remove(); }
      }, 200);
    });
  }
  cooldowns(document);
  if (!window.fetch || !window.FormData || !window.URL || !window.DOMParser) return;
  var pending = false;
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.matches('.af__actions form')) return;
    var button = event.submitter;
    if (!button || button.name !== 'skill') return; // preserve the ordinary form fallback
    var action = new URL(form.action, location.href);
    if (action.origin !== location.origin || action.pathname !== '/okar.php') return;
    event.preventDefault();
    if (pending) return;
    pending = true;
    var body = new FormData(form);
    body.set('skill', button.value);
    var root = document.querySelector('.af');
    root.setAttribute('aria-busy', 'true');
    root.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
    fetch(action.href, {method:'POST', body:body, credentials:'same-origin', cache:'no-store', redirect:'error', headers:{'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json'}})
      .then(function (response) {
        if (!response.ok || !(response.headers.get('content-type') || '').includes('application/json')) throw new Error('turn');
        return response.json();
      })
      .then(function (data) {
        var next = new URL(data.next, location.href);
        if (next.origin !== location.origin || ['/arena.php', '/arena_fight.php'].indexOf(next.pathname) === -1) throw new Error('destination');
        if (next.pathname === '/arena.php') { location.assign(next.href); return null; }
        return fetch(next.href, {credentials:'same-origin', cache:'no-store', redirect:'error'});
      })
      .then(function (response) {
        if (!response) return;
        if (!response.ok || !(response.headers.get('content-type') || '').includes('text/html')) throw new Error('view');
        return response.text().then(function (html) {
          var doc = new DOMParser().parseFromString(html, 'text/html');
          var next = doc.querySelector('.af'), old = document.querySelector('.af');
          if (!next || !old || next.querySelector('script')) throw new Error('view');
          old.replaceWith(document.importNode(next, true));
          var hud = doc.querySelector('.hud'), oldHud = document.querySelector('.hud');
          if (hud && oldHud) oldHud.replaceWith(document.importNode(hud, true));
          cooldowns(document.querySelector('.af'));
          pending = false;
        });
      })
      .catch(function () {
        var old = document.querySelector('.af');
        if (!old) return;
        old.removeAttribute('aria-busy');
        var message = document.createElement('p');
        message.className = 'af__error';
        message.textContent = 'Не удалось получить результат хода. Он мог выполниться: не повторяйте удар, обновите состояние боя. ';
        var link = document.createElement('a'); link.href = location.href; link.textContent = 'Обновить бой';
        message.appendChild(link); old.appendChild(message);
      });
  });
})();
