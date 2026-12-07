// Atualiza o selo do sino (responsável) sem recarregar a página.
(function () {
  var url = document.body.getAttribute('data-avisos-url');
  var selos = document.querySelectorAll('[data-badge-avisos]');
  if (!url || !selos.length) return;

  function mostrar(n) {
    selos.forEach(function (s) { s.textContent = n > 99 ? '99+' : String(n); s.hidden = !n; });
  }
  function consultar() {
    if (document.hidden) return;
    fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (d && typeof d.nao_lidas === 'number') mostrar(d.nao_lidas); })
      .catch(function () {});
  }
  setInterval(consultar, 45000);
  document.addEventListener('visibilitychange', consultar);
})();
