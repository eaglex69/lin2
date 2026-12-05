/* Update the latest page in place; never retry a POST with an uncertain result. */
(function () {
  'use strict';
  if (!window.fetch || !window.FormData || !window.DOMParser || !window.URL) return;
  var form = document.getElementById('chat-live-form'), list = document.getElementById('chat-live-list');
  var status = document.getElementById('chat-live-status');
  if (!form || !list || !status) return;
  var input = form.querySelector('[name="zin"]'), button = form.querySelector('[type="submit"]');
  if (!input || !button) return;
  var latest = list.getAttribute('data-page') === '0', fetching = false, sending = false, uncertain = false, closed = false, lastHtml = null, timer = null;
  function note(text) { status.textContent = text; }
  function schedule(ms) { clearTimeout(timer); timer = setTimeout(refresh, ms); }
  function refresh() {
    if (!latest || document.hidden || fetching || sending) { schedule(5000); return; }
    fetching = true;
    fetch('/chat_live.php', {credentials:'same-origin', cache:'no-store', redirect:'error', headers:{'Accept':'application/json'}})
      .then(function (response) { if (!response.ok || !(response.headers.get('content-type') || '').includes('application/json')) throw new Error('read'); return response.json(); })
      .then(function (data) {
        if (data.closed) { closed = true; button.disabled = true; note(data.message || 'Чат закрыт администрацией.'); return; }
        if (typeof data.html !== 'string') throw new Error('read');
        var next = document.getElementById('chat-live-next');
        if (next && typeof data.has_more === 'boolean') next.innerHTML = data.has_more ? '<a href="chat.php?page=1">Далее</a>' : 'Далее';
        if (closed) { closed = false; button.disabled = uncertain; note('Чат открыт.'); }
        var selection = window.getSelection && window.getSelection();
        var selecting = selection && !selection.isCollapsed && selection.anchorNode && list.contains(selection.anchorNode);
        if (data.html !== lastHtml && !selecting) { list.innerHTML = data.html; lastHtml = data.html; }
        if (!uncertain && status.getAttribute('data-offline') === '1') { note('Соединение восстановлено.'); status.removeAttribute('data-offline'); }
      })
      .catch(function () { if (!uncertain && !sending) { note('Не удалось обновить чат. Пробуем восстановить соединение.'); status.setAttribute('data-offline','1'); } })
      .then(function () { fetching = false; schedule(5000); });
  }
  document.addEventListener('visibilitychange', function () { if (!document.hidden && latest) schedule(0); });
  list.addEventListener('click', function (event) {
    var link = event.target.closest && event.target.closest('a[data-chat-reply]');
    if (!link) return;
    event.preventDefault(); input.value = link.getAttribute('data-chat-reply') + ', '; input.focus();
  });
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (sending || uncertain || closed) return;
    if (!input.value.trim()) { note('Введите сообщение.'); input.focus(); return; }
    sending = true; button.disabled = true; var sent = input.value;
    note('Отправляем сообщение…');
    fetch(form.action, {method:'POST', body:new FormData(form), credentials:'same-origin', cache:'no-store', redirect:'error'})
      .then(function (response) {
        if (!response.ok || !(response.headers.get('content-type') || '').includes('text/html')) throw new Error('send');
        return response.text();
      }).then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var ok = doc.getElementById('chat-send-ok'), error = doc.getElementById('chat-send-error');
        if (ok) {
          if (input.value === sent) input.value = '';
          note(latest ? 'Сообщение отправлено.' : 'Сообщение отправлено. Новые сообщения — на первой странице.');
          sending = false; button.disabled = closed; if (latest) schedule(0); return;
        }
        if (error) { note(error.textContent); sending = false; button.disabled = closed; return; }
        throw new Error('unknown');
      }).catch(function () {
        sending = false; uncertain = true; button.disabled = true;
        note('Ответ не получен: сообщение могло отправиться. Проверьте переписку и обновите страницу перед новой отправкой.');
        if (latest) schedule(0);
      });
  });
  if (latest) schedule(0);
})();
