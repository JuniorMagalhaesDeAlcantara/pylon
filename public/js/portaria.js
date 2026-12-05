// Leitor de QR da portaria: câmera (BarcodeDetector nativo, ou jsQR local como reserva)
// + campo de texto para leitor USB. Ao achar um código, envia o formulário (POST /portaria/ler).
(function () {
  var video = document.getElementById('cam');
  var msg = document.getElementById('camMsg');
  var btn = document.getElementById('camBtn');
  var form = document.getElementById('qrForm');
  var input = document.getElementById('qr');
  var jsqrUrl = document.currentScript.getAttribute('data-jsqr');
  var stream = null, timer = null, detector = null, canvas = null, ctx = null, enviado = false;

  function dizer(t) { msg.textContent = t; msg.hidden = !t; }

  function parar() {
    clearInterval(timer); timer = null;
    if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
    stream = null;
  }

  function achou(texto) {
    if (enviado) return;
    enviado = true; parar();
    input.value = texto;
    form.submit();
  }

  function carregarJsQR(pronto) {
    if (window.jsQR) return pronto();
    var s = document.createElement('script');
    s.src = jsqrUrl; s.onload = pronto;
    s.onerror = function () { dizer('Não foi possível carregar o leitor de QR. Use o campo abaixo.'); btn.hidden = false; };
    document.head.appendChild(s);
  }

  function lerQuadro() {
    if (enviado || video.readyState < 2) return;
    if (detector) {
      detector.detect(video).then(function (r) { if (r.length) achou(r[0].rawValue); }).catch(function () {});
      return;
    }
    var w = video.videoWidth, h = video.videoHeight;
    if (!w) return;
    var k = Math.min(1, 640 / w);
    canvas.width = Math.round(w * k); canvas.height = Math.round(h * k);
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    var img = ctx.getImageData(0, 0, canvas.width, canvas.height);
    var r = window.jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
    if (r && r.data) achou(r.data);
  }

  function iniciar() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      dizer('Câmera indisponível neste acesso (precisa de https). Use o leitor USB ou cole o código abaixo.');
      return;
    }
    btn.hidden = true; dizer('Iniciando câmera…');
    navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
      .then(function (s) { stream = s; video.srcObject = s; return video.play(); })
      .then(function () {
        dizer('');
        if ('BarcodeDetector' in window) {
          try { detector = new BarcodeDetector({ formats: ['qr_code'] }); } catch (e) { detector = null; }
        }
        function comecar() {
          canvas = document.createElement('canvas');
          ctx = canvas.getContext('2d', { willReadFrequently: true });
          timer = setInterval(lerQuadro, 200);
        }
        if (detector) comecar(); else carregarJsQR(comecar);
      })
      .catch(function (e) {
        dizer(e && e.name === 'NotAllowedError'
          ? 'Permissão da câmera negada. Libere nas configurações do navegador.'
          : 'Não foi possível abrir a câmera.');
        btn.hidden = false;
      });
  }

  btn.addEventListener('click', iniciar);
  // Câmera não fica ligada com a aba em segundo plano.
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) parar(); else if (!stream && !enviado) iniciar();
  });
  // Leitor USB digita no campo: foco automático só em tela com mouse (não abre teclado no celular).
  if (window.matchMedia && matchMedia('(pointer: fine)').matches) input.focus();
  iniciar();
})();
