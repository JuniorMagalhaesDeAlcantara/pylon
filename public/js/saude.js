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
