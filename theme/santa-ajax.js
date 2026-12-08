(function () {
  'use strict';
  var root = document.querySelector('[data-santa-battle]');
  if (!root || !window.fetch || !window.FormData) return;
  var forms = root.querySelectorAll('form[data-santa-action]');
  var status = document.getElementById('santa-status');
  var result = document.getElementById('santa-result');
  var busy = false;
  function number(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' '); }
  function bar(id, label, hp, max) {
    var fill = document.getElementById(id), text = document.getElementById(label);
    if (fill) fill.style.width = Math.max(0, Math.min(100, hp / Math.max(1, max) * 100)) + '%';
    if (text) text.textContent = number(hp) + ' / ' + number(max);
  }
  function disable(value) { forms.forEach(function (form) { var button = form.querySelector('button'); if (button) button.disabled = value; }); }
  forms.forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault(); if (busy) return; busy = true; disable(true);
      status.textContent = 'Выполняется ход…';
      fetch('santa.php?ajax=1', {method:'POST', body:new FormData(form), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json'}})
        .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data && data.error ? data.error : 'Сервер не принял ход.'); return data; }); })
        .then(function (data) {
          if (!data || typeof data.state !== 'number' || !data.token) throw new Error('response');
          forms.forEach(function (f) { f.querySelector('[name=token]').value = data.token; });
          bar('santa-enemy-bar','santa-enemy-hp',data.enemy_hp,data.enemy_max);
          bar('santa-hero-bar','santa-hero-hp',data.hp,data.hpall);
          status.textContent = data.message || '';
          if (data.state !== 1) {
            forms.forEach(function (f) { f.hidden = true; });
            var p = document.createElement('p');
            p.textContent = data.state === 2 ? 'Победа! Получено: ' + number(data.money) + ' аден, 200 000 опыта, ' + data.coin + ' Coin of Luck и ' + data.snow + ' снежинок.' : (data.hp <= 0 ? 'Вы проиграли бой.' : 'Вы сбежали без награды.');
            var link = document.createElement('a'); link.href = data.hp <= 0 ? '/res.php' : '/gorod.php'; link.textContent = data.hp <= 0 ? 'Воскреснуть' : 'Вернуться в город';
            result.appendChild(p); result.appendChild(link);
          } else disable(false);
          busy = false;
        }).catch(function (error) {
          // The server may have committed a turn even if its response was lost.
          // Never repeat it automatically; reload to get the authoritative state.
          status.textContent = 'Не удалось получить результат хода. Он мог выполниться; обновите бой. ' + (error && error.message && error.message !== 'Failed to fetch' ? error.message : '');
          var reload = document.createElement('a'); reload.href='/santa.php'; reload.textContent=' Обновить бой'; status.appendChild(reload);
          busy = false;
        });
    });
  });
}());
