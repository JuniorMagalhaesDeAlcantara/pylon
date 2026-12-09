// Pylon PWA: service worker, "instalar o app" e avisos no celular (Web Push).
// Dados vêm do <body>: data-sw (endereço do sw.js), data-push-url (base de /push/) e data-vapid (chave pública).
(function () {
  'use strict';
  var body = document.body;
  var swUrl = body.getAttribute('data-sw');
  var pushBase = body.getAttribute('data-push-url');
  var vapid = body.getAttribute('data-vapid');           // vazio = push não configurado / pessoa não é responsável
  var temSW = 'serviceWorker' in navigator;
  var temPush = temSW && 'PushManager' in window && 'Notification' in window;

  function guardar(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  function ler(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function apagar(k) { try { localStorage.removeItem(k); } catch (e) {} }

  var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
  var ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var emAppDeRede = /FBAN|FBAV|Instagram|Line\/|WhatsApp|Snapchat/i.test(navigator.userAgent);   // navegadores embutidos não instalam

  // ---------------------------------------------------------------- 1) service worker
  if (temSW && swUrl) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(swUrl).then(function (reg) {
        // quando sai uma versão nova do sw.js, ela assume sozinha (skipWaiting) na próxima abertura
        reg.update().catch(function () {});
      }).catch(function () {});
    });
    navigator.serviceWorker.addEventListener('message', function (e) {
      if (e.data && e.data.tipo === 'push-reinscrever' && vapid && Notification.permission === 'granted') { inscrever(true).catch(function () {}); }
    });
  }

  // selo do ícone do app: zera quando não há avisos novos
  setTimeout(function () {
    var selo = document.querySelector('[data-badge-avisos]');
    if (selo && selo.hidden && navigator.clearAppBadge) { navigator.clearAppBadge().catch(function () {}); }
  }, 1500);

  // ---------------------------------------------------------------- 2) web push
  function b64uParaBytes(s) {
    var p = '='.repeat((4 - s.length % 4) % 4), b = atob((s + p).replace(/-/g, '+').replace(/_/g, '/'));
    var o = new Uint8Array(b.length); for (var i = 0; i < b.length; i++) o[i] = b.charCodeAt(i); return o;
  }
  function csrf() { var i = document.querySelector('input[name=_csrf]'); return i ? i.value : ''; }
  function post(acao, dados) {
    var f = new URLSearchParams(dados || {}); f.set('_csrf', csrf());
    return fetch(pushBase + acao, { method: 'POST', body: f, credentials: 'same-origin', headers: { Accept: 'application/json' }, keepalive: true })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); });
  }
  function mesmaChave(sub) {
    try {
      var a = new Uint8Array(sub.options.applicationServerKey), b = b64uParaBytes(vapid);
      if (a.length !== b.length) return false;
      for (var i = 0; i < a.length; i++) if (a[i] !== b[i]) return false;
      return true;
    } catch (e) { return true; }
  }
  function enviarInscricao(sub) {
    var j = sub.toJSON();
    return post('inscrever', { endpoint: j.endpoint, p256dh: j.keys.p256dh, auth: j.keys.auth });
  }
  // silencioso=true: não pede permissão (só renova o vínculo aparelho <-> pessoa logada)
  function inscrever(silencioso) {
    if (!temPush || !vapid) return Promise.reject(new Error('sem-suporte'));
    var antes = silencioso ? Promise.resolve(Notification.permission) : Notification.requestPermission();
    return antes.then(function (perm) {
      if (perm !== 'granted') throw new Error('negado');
      return navigator.serviceWorker.ready;
    }).then(function (reg) {
      return reg.pushManager.getSubscription().then(function (sub) {
        if (sub && !mesmaChave(sub)) { return sub.unsubscribe().then(function () { return null; }); }
        return sub;
      }).then(function (sub) {
        return sub || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64uParaBytes(vapid) });
      });
    }).then(function (sub) {
      return enviarInscricao(sub).then(function (r) { if (!r.ok) throw new Error('servidor'); guardar('pylon_push', '1'); return sub; });
    });
  }
  function desinscrever() {
    return navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (sub) {
      apagar('pylon_push');
      if (!sub) return;
      var end = sub.endpoint;
      return post('cancelar', { endpoint: end }).then(function () { return sub.unsubscribe(); });
    });
  }
  function estaAtivo() {
    if (!temPush || Notification.permission !== 'granted') return Promise.resolve(false);
    return navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (s) { return !!s; });
  }

  // renova o vínculo aparelho <-> pessoa a cada abertura (cobre troca de conta no mesmo celular)
  if (vapid && temPush && ler('pylon_push') === '1' && Notification.permission === 'granted') {
    window.addEventListener('load', function () { inscrever(true).catch(function () {}); });
  }
  // ao sair, o aparelho deixa de receber os avisos dessa conta
  var sair = document.querySelector('form[action$="/logout"]');
  if (sair && temPush && vapid) {
    sair.addEventListener('submit', function (ev) {
      if (sair.getAttribute('data-ok')) return;
      ev.preventDefault();
      var seguir = function () { sair.setAttribute('data-ok', '1'); sair.submit(); };
      var limite = setTimeout(seguir, 1500);
      navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription(); })
        .then(function (sub) { return sub ? post('cancelar', { endpoint: sub.endpoint }) : null; })
        .then(function () { clearTimeout(limite); seguir(); }, function () { clearTimeout(limite); seguir(); });
    });
  }

  // ---------------------------------------------------------------- 3) cartão em "Preferências de avisos"
  var cartao = document.getElementById('push-card');
  if (cartao) {
    var estado = cartao.querySelector('[data-push-status]'), btn = cartao.querySelector('[data-push-toggle]'),
        teste = cartao.querySelector('[data-push-test]');
    var desenhar = function () {
      cartao.hidden = false; teste.hidden = true; btn.hidden = false; btn.disabled = false;
      if (!vapid) { estado.textContent = 'Os avisos no celular ainda não foram ligados pela creche.'; btn.hidden = true; return; }
      if (!temPush) {
        btn.hidden = true;
        estado.textContent = ios && !standalone
          ? 'No iPhone, primeiro instale o app: toque em Compartilhar e depois em "Adicionar à Tela de Início". Abra o Pylon pelo ícone e volte aqui.'
          : 'Este navegador não permite avisos no celular. Tente pelo Chrome (Android) ou instale o app.';
        return;
      }
      if (Notification.permission === 'denied') {
        btn.hidden = true;
        estado.textContent = 'Os avisos estão bloqueados neste aparelho. Libere nas configurações do navegador (ou do app) e volte aqui.';
        return;
      }
      estaAtivo().then(function (ativo) {
        if (ativo) {
          estado.textContent = '✅ Ativados neste aparelho. Você recebe entrada, saída, ocorrências, medicamentos e avisos da creche.';
          btn.textContent = 'Desativar neste aparelho'; btn.className = 'btn-sm secondary'; btn.setAttribute('data-ativo', '1'); teste.hidden = false;
        } else {
          estado.textContent = 'Receba um aviso no celular assim que algo acontecer, mesmo com o app fechado.';
          btn.textContent = '🔔 Ativar neste aparelho'; btn.className = 'btn-sm'; btn.removeAttribute('data-ativo');
        }
      });
    };
    btn.addEventListener('click', function () {
      btn.disabled = true;
      var trabalho = btn.getAttribute('data-ativo') ? desinscrever() : inscrever(false);
      trabalho.then(desenhar, function (e) {
        desenhar();
        if (e && e.message === 'negado') { estado.textContent = 'Você não permitiu os avisos. Se mudar de ideia, libere nas configurações do navegador.'; }
        else { estado.textContent = 'Não consegui ativar agora. Tente de novo em instantes.'; }
      });
    });
    teste.addEventListener('click', function () {
      teste.disabled = true; var t = teste.textContent; teste.textContent = 'Enviando…';
      post('teste').then(function (r) {
        estado.textContent = r && r.enviados ? 'Teste enviado! Deve aparecer em poucos segundos.' : 'O teste não saiu. Desative e ative de novo.';
      }).then(function () { teste.disabled = false; teste.textContent = t; });
    });
    desenhar();
  }

  // ---------------------------------------------------------------- 4) faixa "instalar" / "ativar avisos"
  var banner = null, promptInstalar = null;
  function dispensado(k) { var t = +ler(k) || 0; return Date.now() - t < 7 * 864e5; }   // some por 7 dias
  function mostrar(chave, icone, titulo, texto, rotuloBotao, aoClicar) {
    if (banner || dispensado(chave) || document.getElementById('push-card')) return;
    var conteudo = document.querySelector('main.content'); if (!conteudo) return;
    banner = document.createElement('div'); banner.className = 'pwa-banner'; banner.setAttribute('role', 'region');
    banner.innerHTML = '<span class="pwa-ico" aria-hidden="true"></span><div class="pwa-txt"><strong></strong><small></small></div><div class="pwa-acoes"></div>';
    banner.querySelector('.pwa-ico').textContent = icone;
    banner.querySelector('strong').textContent = titulo; banner.querySelector('small').textContent = texto;
    var acoes = banner.querySelector('.pwa-acoes');
    if (rotuloBotao) {
      var b = document.createElement('button'); b.type = 'button'; b.className = 'btn-sm'; b.textContent = rotuloBotao;
      b.addEventListener('click', function () { aoClicar(function () { fechar(false); }); }); acoes.appendChild(b);
    }
    var x = document.createElement('button'); x.type = 'button'; x.className = 'pwa-x'; x.setAttribute('aria-label', 'Agora não'); x.textContent = '×';
    x.addEventListener('click', function () { fechar(true); }); acoes.appendChild(x);
    conteudo.insertBefore(banner, conteudo.firstChild);
    function fechar(lembrar) { if (lembrar) guardar(chave, String(Date.now())); if (banner) { banner.remove(); banner = null; } if (!lembrar) decidir(); }
  }
  function decidir() {
    if (banner || !body.hasAttribute('data-logado')) return;
    // 1) instalar (Android/Chrome: prompt nativo; iPhone: instruções)
    if (!standalone && !emAppDeRede) {
      if (promptInstalar) {
        return mostrar('pylon_i_inst', '📲', 'Instale o Pylon no celular', 'Abre mais rápido e fica na tela inicial, como um app.', 'Instalar', function (ok) {
          promptInstalar.prompt(); promptInstalar.userChoice.then(function () { promptInstalar = null; ok(); });
        });
      }
      if (ios) {
        return mostrar('pylon_i_ios', '📲', 'Instale o Pylon no iPhone', 'Toque em Compartilhar (⬆︎) e depois em "Adicionar à Tela de Início".', null);
      }
    }
    // 2) avisos no celular
    if (vapid && temPush && Notification.permission === 'default' && ler('pylon_push') !== '1') {
      mostrar('pylon_i_push', '🔔', 'Receba os avisos no celular', 'Entrada, saída, ocorrências e recados da creche, na hora.', 'Ativar', function (ok) {
        inscrever(false).then(ok, function () { ok(); });
      });
    }
  }
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); promptInstalar = e; if (banner && banner.querySelector('.pwa-ico').textContent === '🔔') { banner.remove(); banner = null; } decidir(); });
  window.addEventListener('appinstalled', function () { promptInstalar = null; if (banner) { banner.remove(); banner = null; } setTimeout(decidir, 1500); });
  window.addEventListener('load', function () { setTimeout(decidir, 1200); });
})();
