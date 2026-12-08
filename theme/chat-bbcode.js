(function () {
  'use strict';
  function wrap(form, open, close) {
    var input=form.querySelector('textarea[name="zin"]');
    if (!input) return;
    var start=typeof input.selectionStart==='number' ? input.selectionStart : input.value.length;
    var end=typeof input.selectionEnd==='number' ? input.selectionEnd : start;
    var selected=input.value.slice(start,end);
    var addition=open+selected+close;
    var max=input.maxLength;
    if (max>0 && input.value.length-(end-start)+addition.length>max) { input.focus(); return; }
    input.value=input.value.slice(0,start)+addition+input.value.slice(end);
    input.focus();
    if (input.setSelectionRange) input.setSelectionRange(start+open.length,start+open.length+selected.length);
    input.dispatchEvent(new Event('input',{bubbles:true}));
  }
  document.addEventListener('click',function(event) {
    var button=event.target.closest && event.target.closest('button[data-bb]');
    if (!button) return;
    var form=button.closest('form[data-chat-editor]'); if (!form) return;
    var tag=button.getAttribute('data-bb');
    if (['b','i','u','s','quote','url'].indexOf(tag)===-1) return;
    wrap(form,'['+tag+']','[/'+tag+']');
  });
  document.addEventListener('change',function(event) {
    var select=event.target;
    if (!select.matches || !select.matches('select[data-bb-color]')) return;
    var form=select.closest('form[data-chat-editor]'), value=select.value;
    if (form && /^#[0-9a-f]{6}$/i.test(value)) wrap(form,'[color='+value+']','[/color]');
    select.value='';
  });
}());
