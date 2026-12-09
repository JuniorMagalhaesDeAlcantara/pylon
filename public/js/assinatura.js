// Assinatura com o dedo/mouse. Só é enviada se a pessoa desenhar algo.
(function () {
  var pad = document.getElementById('assin-pad');
  if (!pad) return;
  var campo = document.getElementById('assinatura');
  var x = pad.getContext('2d');
  var desenhando = false, assinou = false;
  x.lineWidth = 3; x.lineCap = 'round'; x.lineJoin = 'round'; x.strokeStyle = '#1E2A44';

  function ponto(e) {
    var r = pad.getBoundingClientRect();
    return [(e.clientX - r.left) * pad.width / r.width, (e.clientY - r.top) * pad.height / r.height];
  }
  pad.addEventListener('pointerdown', function (e) {
    desenhando = true;
    pad.setPointerCapture(e.pointerId);
    var p = ponto(e);
    x.beginPath(); x.moveTo(p[0], p[1]);
  });
  pad.addEventListener('pointermove', function (e) {
    if (!desenhando) return;
    var p = ponto(e);
    x.lineTo(p[0], p[1]); x.stroke();
    assinou = true;
  });
  ['pointerup', 'pointercancel'].forEach(function (ev) {
    pad.addEventListener(ev, function () { desenhando = false; });
  });
  document.getElementById('assin-limpar').addEventListener('click', function () {
    x.clearRect(0, 0, pad.width, pad.height);
    assinou = false; campo.value = '';
  });
  pad.closest('form').addEventListener('submit', function () {
    campo.value = assinou ? pad.toDataURL('image/png') : '';
  });
})();
