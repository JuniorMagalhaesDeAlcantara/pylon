// Formulários de cadastro: mostrar/gerar senha e exibir só os campos do tipo de acesso escolhido.
(function () {
  document.querySelectorAll('[data-ver]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = document.getElementById(b.dataset.ver);
      i.type = i.type === 'password' ? 'text' : 'password';
      b.textContent = i.type === 'password' ? 'Mostrar' : 'Ocultar';
    });
  });
  document.querySelectorAll('[data-gerar]').forEach(function (b) {
    b.addEventListener('click', function () {
      // sem caracteres que se confundem (0/O, 1/l/I)
      var letras = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
      var n = new Uint32Array(10);
      window.crypto.getRandomValues(n);
      var i = document.getElementById(b.dataset.gerar);
      i.value = Array.from(n, function (x) { return letras[x % letras.length]; }).join('');
      i.type = 'text';
      document.querySelector('[data-ver="' + b.dataset.gerar + '"]').textContent = 'Ocultar';
    });
  });
  var acesso = document.getElementById('acesso');
  if (!acesso) return;
  function atualizar() {
    var m = acesso.querySelector('input[name="modo_login"]:checked');
    acesso.querySelectorAll('[data-modo]').forEach(function (bloco) {
      var visivel = !!m && bloco.dataset.modo === m.value;
      bloco.hidden = !visivel;
      bloco.querySelectorAll('[data-obrigatorio]').forEach(function (c) { c.required = visivel; });
    });
  }
  acesso.addEventListener('change', atualizar);
  atualizar();
})();
