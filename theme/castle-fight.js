/* A turn is never retried automatically, even if its response is lost. */
(function () {
  'use strict';
  if (!window.fetch || !window.FormData || !window.DOMParser || !window.URL) return;
  var busy = false;
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.matches('#ajax-castle-fight form')) return;
    var url = new URL(form.action, location.href);
    if (url.origin !== location.origin || url.pathname !== '/fight.php' || url.searchParams.get('mod') !== 'ataka') return;
    event.preventDefault();
    if (busy) return;
    busy = true;
    var body = new FormData(form), root = document.getElementById('ajax-castle-fight');
    root.setAttribute('aria-busy', 'true');
    form.querySelectorAll('input[type=submit],button').forEach(function (b) { b.disabled = true; });
    fetch(url.href, {method:'POST', body:body, credentials:'same-origin', cache:'no-store', redirect:'error', headers:{'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json'}})
      .then(function (response) {
        if (!response.ok || !(response.headers.get('content-type') || '').includes('application/json')) throw new Error('turn');
        return response.json();
      }).then(function (result) {
        var next = new URL(result.next, location.href);
        if (next.origin !== location.origin || next.pathname !== '/fight.php' || next.search || next.hash) throw new Error('destination');
        return fetch(next.href, {credentials:'same-origin', cache:'no-store', redirect:'error'});
      }).then(function (response) {
        if (!response.ok || !(response.headers.get('content-type') || '').includes('text/html')) throw new Error('view');
        return response.text();
      }).then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html'), next = doc.getElementById('ajax-castle-fight');
        var old = document.getElementById('ajax-castle-fight');
        if (!next || !old || next.querySelector('script')) throw new Error('view');
        old.replaceWith(document.importNode(next, true));
        var hud = doc.querySelector('.hud'), previous = document.querySelector('.hud');
        if (hud && previous) previous.replaceWith(document.importNode(hud, true));
        busy = false;
      }).catch(function () {
        var old = document.getElementById('ajax-castle-fight');
        if (!old) return;
        old.removeAttribute('aria-busy');
        var message = document.createElement('p');
        message.textContent = 'Результат хода не получен. Ход мог выполниться — не повторяйте удар. ';
        var link = document.createElement('a'); link.href = '/fight.php'; link.textContent = 'Обновить состояние боя';
        message.appendChild(link); old.appendChild(message);
      });
  });
})();
