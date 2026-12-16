// Pylon: pequenos comportamentos de interface usados em várias telas.
(function () {
  'use strict';

  // Select que navega (abas viram combo no celular).
  document.addEventListener('change', function (ev) {
    var el = ev.target;
    if (el.matches && el.matches('select[data-nav]') && el.value) {
      location.href = el.value;
    }
  });

  // Filtros só com selects: aplica ao trocar, sem precisar do botão.
  document.querySelectorAll('form.filters').forEach(function (form) {
    var campos = form.querySelectorAll('input:not([type=hidden]), textarea');
    if (campos.length || !form.querySelector('select')) return;
    form.classList.add('auto');
    form.addEventListener('change', function (ev) {
      if (ev.target.tagName === 'SELECT' && !ev.target.hasAttribute('data-periodo')) form.submit();
    });
  });

  // Relatórios: período pronto ou personalizado.
  document.querySelectorAll('select[data-periodo]').forEach(function (sel) {
    var form = sel.form;
    var datas = form.querySelector('[data-datas]');
    var de = form.querySelector('input[name=de]');
    var ate = form.querySelector('input[name=ate]');
    sel.addEventListener('change', function () {
      if (sel.value === 'custom') {
        datas.hidden = false;
        de.focus();
        return;
      }
      var p = sel.value.split('|');
      de.value = p[0];
      ate.value = p[1];
      form.submit();
    });
    form.querySelectorAll('select:not([data-periodo])').forEach(function (s) {
      s.addEventListener('change', function () { form.submit(); });
    });
  });
})();
