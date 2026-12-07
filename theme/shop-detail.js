/* Show item details without replacing the purchase form or its draft. */
(function () {
  'use strict';
  if (!window.fetch || !window.URL || !window.DOMParser) return;
  var panel = document.getElementById('ajax-shop-detail');
  if (!panel) return;
  var serial = 0;
  function close() { serial++; panel.hidden = true; panel.replaceChildren(); }
  document.addEventListener('click', function (event) {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    var link = event.target.closest && event.target.closest('a');
    if (!link || !link.closest('form') || link.target || link.hasAttribute('download')) return;
    var url = new URL(link.href, location.href), keys = Array.from(url.searchParams.keys());
    if (url.origin !== location.origin || url.pathname !== location.pathname || ['/shopelexirs.php', '/shop_ny.php'].indexOf(url.pathname) === -1 || url.hash || keys.length !== 2 || url.searchParams.getAll('mod').length !== 1 || url.searchParams.get('mod') !== 'info' || url.searchParams.getAll('id').length !== 1 || !/^[0-9]+$/.test(url.searchParams.get('id'))) return;
    event.preventDefault();
    var request = ++serial;
    panel.hidden = false;
    panel.textContent = 'Загрузка описания…';
    fetch(url.href, {credentials:'same-origin', cache:'no-store', headers:{'X-Requested-With':'XMLHttpRequest'}})
      .then(function (response) {
        if (!response.ok || response.redirected || !(response.headers.get('content-type') || '').includes('text/html')) throw new Error('view');
        return response.text();
      }).then(function (html) {
        if (request !== serial) return;
        var doc = new DOMParser().parseFromString(html, 'text/html'), detail = doc.getElementById('ajax-shop-item-info');
        if (!detail || detail.querySelector('script')) throw new Error('view');
        detail.querySelectorAll('a').forEach(function (a) {
          var destination = new URL(a.href, url.href);
          if (destination.origin === location.origin && destination.pathname === url.pathname && !destination.search) a.remove();
        });
        var button = document.createElement('button'); button.type = 'button'; button.textContent = 'Закрыть описание';
        button.addEventListener('click', close);
        panel.replaceChildren(button, document.importNode(detail, true));
        panel.scrollIntoView({block:'nearest'});
      }).catch(function () {
        if (request !== serial) return;
        panel.textContent = 'Не удалось загрузить описание. ';
        var fallback = document.createElement('a'); fallback.href = url.href; fallback.textContent = 'Открыть обычную страницу';
        var button = document.createElement('button'); button.type = 'button'; button.textContent = 'Закрыть'; button.addEventListener('click', close);
        panel.appendChild(fallback); panel.appendChild(button);
      });
  });
})();
