(function () {
  var button = document.getElementById('portal-login');
  var dialog = document.getElementById('login-dialog');
  if (!button || !dialog) return;
  button.addEventListener('click', function () {
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', '');
  });
  dialog.addEventListener('click', function (event) {
    if (event.target === dialog) {
      if (typeof dialog.close === 'function') dialog.close();
      else dialog.removeAttribute('open');
    }
  });
  dialog.querySelector('.portal-dialog__close').addEventListener('submit', function (event) {
    if (typeof dialog.close !== 'function') { event.preventDefault(); dialog.removeAttribute('open'); }
  });
}());
