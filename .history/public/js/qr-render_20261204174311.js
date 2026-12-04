// Desenha o QR de todo elemento [data-qr] (conteúdo vem do atributo). Offline: usa /js/qrcode.js local.
(function () {
  document.querySelectorAll('[data-qr]').forEach(function (el) {
    try {
      var qr = qrcode(0, 'M');
      qr.addData(el.getAttribute('data-qr'));
      qr.make();
      el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
    } catch (e) {
      el.textContent = 'Não foi possível gerar o QR.';
    }
  });
})();
