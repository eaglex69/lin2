(function () {
  'use strict';
  var cards = document.querySelectorAll('.chest');
  Array.prototype.forEach.call(cards, function (card) {
    var form = card.querySelector('form'), button = form.querySelector('button');
    var timer = card.querySelector('.chest__timer'), result = card.querySelector('.chest__result');
    var end = Date.now() + (parseInt(timer.getAttribute('data-remaining'), 10) || 0) * 1000;
    var pending = false;
    function update() {
      if (card.getAttribute('data-available') !== '1' || pending) return;
      var seconds = Math.max(0, Math.ceil((end - Date.now()) / 1000));
      if (!seconds) { timer.textContent = 'Готов к открытию'; button.disabled = false; return; }
      button.disabled = true;
      var hours = Math.floor(seconds / 3600), minutes = Math.floor(seconds % 3600 / 60), sec = seconds % 60;
      function pad(n) { return n < 10 ? '0' + n : String(n); }
      timer.textContent = 'Восстановление: ' + pad(hours) + ':' + pad(minutes) + ':' + pad(sec);
    }
    update(); setInterval(update, 1000);
    if (!window.fetch || !window.FormData || !window.URLSearchParams) return;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (pending || button.disabled) return;
      pending = true; button.disabled = true; result.textContent = 'Открываем сундук…';
      var data = new URLSearchParams(new FormData(form)); data.set('ajax', '1');
      fetch(form.action, {method:'POST', body:data, credentials:'same-origin', headers:{'Accept':'application/json'}})
        .then(function (response) { if (!response.ok || response.redirected) throw new Error('response'); return response.json(); })
        .then(function (data) {
          if (!data.ok) { result.textContent = data.message || 'Не удалось открыть сундук.'; card.setAttribute('data-available', '0'); return; }
          end = Date.now() + data.delay * 1000;
          card.classList.remove('chest--opening'); void card.offsetWidth; card.classList.add('chest--opening');
          result.textContent = data.message; pending = false; update();
          setTimeout(function () { card.classList.remove('chest--opening'); }, 1800);
        })
        .catch(function () { card.setAttribute('data-available', '0'); result.textContent = 'Не удалось получить ответ. Обновите страницу, чтобы проверить награду.'; });
    });
  });
})();
