// Ocorrência: o campo de temperatura aparece quando o tipo é Febre (ou se já houver valor).
(function () {
  var form = document.getElementById('oc-form');
  if (!form) return;
  var campo = document.getElementById('campo-temp');
  function atualizar() {
    var tipo = form.querySelector('input[name="tipo"]:checked');
    var temp = document.getElementById('temperatura');
    campo.hidden = !((tipo && tipo.value === 'febre') || (temp && temp.value.trim() !== ''));
    if (tipo && tipo.value === 'febre') temp.required = true; else temp.required = false;
  }
  form.addEventListener('change', atualizar);
  atualizar();
})();

// Fotos da ocorrência: reduz no próprio celular antes de enviar (foto de câmera costuma ter vários MB).
(function () {
  var input = document.getElementById('fotos');
  if (!input) return;
  var form = input.form, botao = form.querySelector('button[type="submit"]');
  function reduzir(file) {
    return new Promise(function (ok) {
      var img = new Image(), src = URL.createObjectURL(file);
      img.onerror = function () { URL.revokeObjectURL(src); ok(file); };
      img.onload = function () {
        var esc = Math.min(1, 1600 / Math.max(img.width, img.height));
        var c = document.createElement('canvas');
        c.width = Math.round(img.width * esc); c.height = Math.round(img.height * esc);
        var x = c.getContext('2d');
        x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height);
        x.drawImage(img, 0, 0, c.width, c.height);
        URL.revokeObjectURL(src);
        c.toBlob(function (b) { ok(b ? new File([b], 'foto.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.82);
      };
      img.src = src;
    });
  }
  input.addEventListener('change', function () {
    var max = Number(input.dataset.max);
    if (input.files.length > max) { alert('Escolha no máximo ' + max + ' fotos.'); input.value = ''; return; }
    if (!window.DataTransfer || !input.files.length) return;
    botao.disabled = true;
    Promise.all(Array.from(input.files).map(reduzir)).then(function (lista) {
      var dt = new DataTransfer();
      lista.forEach(function (f) { dt.items.add(f); });
      input.files = dt.files;
    }).catch(function () {}).then(function () { botao.disabled = false; });
  });
})();
