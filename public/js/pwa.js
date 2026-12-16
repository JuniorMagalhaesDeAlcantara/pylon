// Pylon PWA: service worker, "instalar o app" e avisos no celular (Web Push).
// Dados vêm do <body>: data-sw (endereço do sw.js), data-push-url (base de /push/) e data-vapid (chave pública).
(function () {
  'use strict';
  var body = document.body;
  var swUrl = body.getAttribute('data-sw');
  var pushBase = body.getAttribute('data-push-url');
  var vapid = body.getAttribute('data-vapid');           // vazio = push não configurado / pessoa não é responsável
  var seguro = window.isSecureContext !== false;          // push e service worker só existem em https (ou localhost)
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
  // O firewall da hospedagem (ModSecurity) barra POST com URL ou símbolos suspeitos no corpo (HTTP 406).
  // Por isso a inscrição inteira vai em UM campo hexadecimal (só 0-9 e a-f), que nenhuma regra reconhece.
  var VERSAO_JS = 'v4-hex';
  function hexDeTexto(t) { t = String(t); var o = ''; for (var i = 0; i < t.length; i++) { var h = t.charCodeAt(i).toString(16); o += (h.length < 2 ? '0' : '') + h; } return o; }
  function pacote(obj) { return { d: hexDeTexto(JSON.stringify(obj)) }; }
  function csrf() { var i = document.querySelector('input[name=_csrf]'); return i ? i.value : ''; }
  function post(acao, dados) {
    var f = new URLSearchParams(dados || {}); f.set('_csrf', csrf());
    return fetch(pushBase + acao, { method: 'POST', body: f, credentials: 'same-origin', headers: { Accept: 'application/json' }, keepalive: true })
      .then(function (r) {
        return r.text().then(function (t) {
          var j;
          try { j = JSON.parse(t); } catch (e) {
            var trecho = String(t || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 80);
            j = { ok: false, erro: 'o servidor respondeu HTTP ' + r.status + (trecho ? ' (' + trecho + ')' : '') };
          }
          j.status = r.status;
          return j;
        });
      });
  }
  // Conta para o servidor (push.log) por que este celular não conseguiu. Uma vez por motivo a cada abertura do app.
  function relatar(etapa, msg) {
    if (!pushBase) return;
    var k = 'pylon_rel_' + etapa;
    if (etapa !== 'ativar' && etapa !== 'teste') {
      try { if (sessionStorage.getItem(k)) return; sessionStorage.setItem(k, '1'); } catch (e) {}
    }
    post('erro', { etapa: etapa, msg: (String(msg || '').replace(/https?:\/\//gi, '').slice(0, 180) + ' [' + VERSAO_JS + ']') }).catch(function () {});
  }
  function motivoBloqueio() {
    if (!seguro) return ['sem-https', 'página aberta sem https: ' + location.origin];
    if (!vapid) return ['sem-vapid', 'servidor sem chaves VAPID no .env'];
    if (!temPush) return ['sem-suporte', (ios ? (standalone ? 'iPhone com app instalado, mas sem PushManager (iOS < 16.4?)' : 'iPhone pelo Safari, app NÃO instalado na Tela de Início') : 'navegador sem suporte a push') + ' · ' + navigator.userAgent.slice(0, 120)];
    if (Notification.permission === 'denied') return ['bloqueado', 'a pessoa bloqueou as notificações nas configurações'];
    return null;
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
    return post('inscrever', pacote({ e: j.endpoint, p: j.keys.p256dh, a: j.keys.auth }));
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
      return enviarInscricao(sub).then(function (r) {
        if (!r.ok) { var e = new Error('servidor'); e.detalhe = r.erro || ('HTTP ' + r.status); throw e; }
        guardar('pylon_push', '1'); return sub;
      });
    });
  }
  function desinscrever() {
    return navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (sub) {
      apagar('pylon_push');
      if (!sub) return;
      var end = sub.endpoint;
      return post('cancelar', pacote({ e: end })).then(function () { return sub.unsubscribe(); });
    });
  }
  function estaAtivo() {
    if (!temPush || Notification.permission !== 'granted' || ler('pylon_push') !== '1') return Promise.resolve(false);
    return navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (s) { return !!s; });
  }

  // se este celular de responsável não tem como receber push, registra o motivo no push.log do servidor
  if (pushBase) {
    window.addEventListener('load', function () { var m = motivoBloqueio(); if (m) relatar(m[0], m[1]); });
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
        .then(function (sub) { return sub ? post('cancelar', pacote({ e: sub.endpoint })) : null; })
        .then(function () { clearTimeout(limite); seguir(); }, function () { clearTimeout(limite); seguir(); });
    });
  }

  // ---------------------------------------------------------------- 3) cartão em "Preferências de avisos"
  var cartao = document.getElementById('push-card');
  if (cartao) {
    var estado = cartao.querySelector('[data-push-status]'), btn = cartao.querySelector('[data-push-toggle]'),
        teste = cartao.querySelector('[data-push-test]');
    var desenhar = function (msg) {
      cartao.hidden = false; teste.hidden = true; btn.hidden = false; btn.disabled = false;
      if (!vapid) { estado.textContent = 'Os avisos no celular ainda não foram ligados pela creche.'; btn.hidden = true; return; }
      if (!seguro) {
        btn.hidden = true;
        estado.textContent = 'Os avisos no celular só funcionam com o endereço seguro (https://). Este acesso está em ' + location.origin + ', sem cadeado.';
        return;
      }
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
        if (msg) { estado.textContent = msg; }
      });
    };
    btn.addEventListener('click', function () {
      btn.disabled = true;
      var trabalho = btn.getAttribute('data-ativo') ? desinscrever() : inscrever(false);
      trabalho.then(function () { desenhar(); }, function (e) {
        relatar('ativar', (e && e.detalhe) || (e && (e.name + ': ' + e.message)) || 'erro');
        var msg;
        if (e && e.message === 'negado') { msg = 'Você não permitiu os avisos. Se mudar de ideia, libere nas configurações do navegador.'; }
        else if (e && e.detalhe) { msg = 'Não consegui ativar: ' + e.detalhe + ' [' + VERSAO_JS + ']'; }
        else { msg = 'Não consegui ativar agora (' + ((e && (e.name + ': ' + e.message)) || 'erro') + '). Tente de novo em instantes.'; }
        desenhar(msg);
      });
    });
    teste.addEventListener('click', function () {
      teste.disabled = true; var t = teste.textContent; teste.textContent = 'Enviando…';
      post('teste').then(function (r) {
        if (!(r && r.enviados)) relatar('teste', (r && r.erro) || 'sem resposta');
        estado.textContent = r && r.enviados ? 'Teste enviado! Deve aparecer em poucos segundos.'
          : 'O teste não saiu: ' + ((r && r.erro) || 'desative e ative de novo.');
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
        inscrever(false).then(ok, function (e) { relatar('ativar', (e && e.detalhe) || (e && (e.name + ': ' + e.message)) || 'erro'); ok(); });
      });
    }
  }
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); promptInstalar = e; if (banner && banner.querySelector('.pwa-ico').textContent === '🔔') { banner.remove(); banner = null; } decidir(); });
  window.addEventListener('appinstalled', function () { promptInstalar = null; if (banner) { banner.remove(); banner = null; } setTimeout(decidir, 1500); });
  window.addEventListener('load', function () { setTimeout(decidir, 1200); });
})();
