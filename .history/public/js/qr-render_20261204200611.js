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

// Botão [data-qr-download]: monta um PNG (nome + QR) para salvar/enviar por WhatsApp.
(function () {
  document.querySelectorAll('[data-qr-download]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var qr = qrcode(0, 'M');
      qr.addData(btn.getAttribute('data-qr-download'));
      qr.make();
      var nome = btn.getAttribute('data-nome') || '', sub = btn.getAttribute('data-sub') || '';
      var n = qr.getModuleCount(), cell = Math.floor(520 / n), size = cell * n;
      var W = 640, H = 790, c = document.createElement('canvas');
      c.width = W; c.height = H;
      var g = c.getContext('2d');
      g.fillStyle = '#fff'; g.fillRect(0, 0, W, H);
      g.textAlign = 'center'; g.fillStyle = '#2C4A63';
      g.font = '600 26px Georgia, serif'; g.fillText('Pylon · Estrela Cadente', W / 2, 54);
      g.fillStyle = '#1E2A38'; g.font = '700 34px system-ui, sans-serif'; g.fillText(nome, W / 2, 110, W - 60);
      if (sub) { g.fillStyle = '#64748B'; g.font = '500 22px system-ui, sans-serif'; g.fillText(sub, W / 2, 144); }
      var x0 = Math.floor((W - size) / 2), y0 = 175;
      g.fillStyle = '#000';
      for (var r = 0; r < n; r++) for (var k = 0; k < n; k++) if (qr.isDark(r, k)) g.fillRect(x0 + k * cell, y0 + r * cell, cell, cell);
      g.fillStyle = '#64748B'; g.font = '500 20px system-ui, sans-serif';
      g.fillText('Apresente na portaria', W / 2, y0 + size + 50);
      var slug = nome.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'pessoa';
      c.toBlob(function (b) {
        var a = document.createElement('a');
        a.href = URL.createObjectURL(b); a.download = 'qr-' + slug + '.png';
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 2000);
      }, 'image/png');
    });
  });
})();
