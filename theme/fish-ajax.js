/* Do not retry a POST whose result is unknown. */
(function () {
  'use strict';
  if (!window.fetch || !window.FormData || !window.DOMParser) return;
  var pending = false;
  function apply(html) {
    var doc = new DOMParser().parseFromString(html, 'text/html');
    var next = doc.querySelector('#fish-ui'), old = document.querySelector('#fish-ui');
    if (!next || !old || next.querySelector('script')) throw new Error('Invalid view');
    old.replaceWith(document.importNode(next, true));
    var state = document.querySelector('#fish-ui [data-fish-mp]');
    var bar = document.querySelector('.hud__pol--mp');
    if (state && bar) {
      var mp = Number(state.getAttribute('data-fish-mp')), max = Number(state.getAttribute('data-fish-mpall'));
      var percent = Math.max(0, Math.min(100, Math.round(mp * 100 / max)));
      bar.setAttribute('aria-valuenow', percent); bar.title = 'Мана: ' + mp + ' / ' + max;
      var fill = bar.querySelector('i'), label = bar.parentNode.querySelector('span');
      if (fill) fill.style.width = percent + '%'; if (label) label.textContent = percent + '%';
    }
    pending = false;
  }
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.matches('#fish-ui form.fish-ui__action')) return;
    event.preventDefault(); if (pending) return;
    pending = true;
    var root = document.querySelector('#fish-ui'); root.setAttribute('aria-busy', 'true');
    root.querySelectorAll('button').forEach(function (button) { button.disabled = true; });
    var body = new FormData(form); body.set('ajax', '1');
    fetch(form.action, {method:'POST', body:body, credentials:'same-origin', cache:'no-store', redirect:'error'})
      .then(function (response) { if (!response.ok || !(response.headers.get('content-type') || '').includes('text/html')) throw new Error('Request failed'); return response.text(); })
      .then(apply)
      .catch(function () {
        root.removeAttribute('aria-busy');
        var message = document.createElement('p'); message.className = 'fish-ui__error';
        message.textContent = 'Ответ потерян: действие могло выполниться. Не повторяйте его; обновите состояние. ';
        var link = document.createElement('a'); link.href = '/fish.php'; link.textContent = 'Обновить рыбалку';
        message.appendChild(link); root.appendChild(message);
      });
  });
})();
