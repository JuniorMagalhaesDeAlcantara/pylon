// Rotina diária: cada toque grava UM campo no servidor, e a tela se redesenha com o que o servidor guardou.
// Toque de novo na opção marcada = limpa o campo. Os envios saem em fila, na ordem dos toques.
(function () {
  var app = document.getElementById('rotina-app');
  if (!app) return;

  var url = app.getAttribute('data-url');
  var csrf = app.getAttribute('data-csrf');
  var toast = document.getElementById('toast');
  var ultimo = {};
  try { ultimo = JSON.parse(app.getAttribute('data-estado') || '{}'); } catch (e) {}
  var fila = Promise.resolve();
  var timer;

  function aviso(msg, erro) {
    toast.textContent = msg;
    toast.className = 'toast' + (erro ? ' erro' : '');
    toast.hidden = false;
    clearTimeout(timer);
    timer = setTimeout(function () { toast.hidden = true; }, erro ? 4500 : 1300);
  }

  // Redesenha a tela inteira a partir do estado que o servidor devolveu.
  function aplicar(r) {
    ultimo = r;
    app.querySelectorAll('[data-campo]').forEach(function (b) {
      var on = r[b.getAttribute('data-campo')] === b.getAttribute('data-valor');
      b.classList.toggle('on', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    var ativs = r.atividades || [];
    app.querySelectorAll('[data-atividade]').forEach(function (b) {
      var on = ativs.indexOf(parseInt(b.getAttribute('data-atividade'), 10)) !== -1;
      b.classList.toggle('on', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    app.querySelectorAll('[data-hora]').forEach(function (i) { i.value = r[i.getAttribute('data-hora')] || ''; });
    var horas = app.querySelector('.sono-horas');
    if (horas) horas.hidden = r.sono_status !== 'dormiu';
    var obs = app.querySelector('[data-texto]');
    if (obs && document.activeElement !== obs) obs.value = r.observacoes || '';
  }

  function enviar(dados) {
    var fd = new FormData();
    fd.append('_csrf', csrf);
    Object.keys(dados).forEach(function (k) { fd.append(k, dados[k]); });
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true, headers: { Accept: 'application/json' } })
      .then(function (r) {
        return r.text().then(function (t) {
          var j = null;
          try { j = JSON.parse(t); } catch (e) {}
          return { status: r.status, json: j };
        });
      })
      .then(function (res) {
        if (res.json && res.json.ok) { aplicar(res.json.rotina); aviso('Salvo ✓'); return; }
        aplicar(ultimo); // desfaz o que a tela mostrou antes da resposta
        aviso((res.json && res.json.erro) || (res.status === 419 ? 'Sessão expirada. Recarregue a página.' : 'Não foi possível salvar.'), true);
      })
      .catch(function () { aplicar(ultimo); aviso('Sem conexão. Tente de novo.', true); });
  }

  function salvar(dados) { fila = fila.then(function () { return enviar(dados); }); }

  app.addEventListener('click', function (ev) {
    var b = ev.target.closest ? ev.target.closest('button') : null;
    if (!b || !app.contains(b)) return;

    if (b.hasAttribute('data-campo')) {
      var campo = b.getAttribute('data-campo');
      var novo = b.classList.contains('on') ? '' : b.getAttribute('data-valor');
      app.querySelectorAll('[data-campo="' + campo + '"]').forEach(function (x) { x.classList.toggle('on', x === b && novo !== ''); });
      if (campo === 'sono_status') app.querySelector('.sono-horas').hidden = novo !== 'dormiu';
      salvar({ campo: campo, valor: novo });
    } else if (b.hasAttribute('data-atividade')) {
      var ativar = !b.classList.contains('on');
      b.classList.toggle('on', ativar);
      salvar({ campo: 'atividade', valor: b.getAttribute('data-atividade'), ativa: ativar ? '1' : '0' });
    } else if (b.hasAttribute('data-agora')) {
      salvar({ campo: b.getAttribute('data-agora'), valor: 'agora' }); // a hora vem do servidor
    }
  });

  app.addEventListener('change', function (ev) {
    var i = ev.target;
    if (i.hasAttribute && i.hasAttribute('data-hora')) salvar({ campo: i.getAttribute('data-hora'), valor: i.value });
  });

  // Observações salvam ao sair do campo (keepalive garante o envio mesmo se tocar em "Próximo").
  app.addEventListener('focusout', function (ev) {
    var t = ev.target;
    if (t.hasAttribute && t.hasAttribute('data-texto') && t.value.trim() !== (ultimo.observacoes || '').trim()) {
      salvar({ campo: t.getAttribute('data-texto'), valor: t.value });
    }
  });
})();
