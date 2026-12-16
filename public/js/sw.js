/* Pylon — service worker.
 *
 * Regras (dado de criança é sensível):
 *  - NENHUMA página HTML do sistema é guardada em cache. Sem internet, a pessoa vê /offline.html.
 *  - Só arquivos estáticos (css, js, img, fontes) entram no cache, para o app abrir rápido.
 *  - Tudo que não é GET, e tudo que não é estático (uploads, API, formulários), passa direto pela rede.
 *  - Push: o servidor manda o texto criptografado; aqui só mostramos a notificação.
 *
 * O caminho base vem do próprio escopo do SW (self.registration.scope), então funciona igual em
 * https://dominio/ e em http://localhost/pylon/public/.
 *
 * Mudou algo neste arquivo? Suba o número da VERSAO: o navegador troca o SW e limpa o cache velho.
 */
var VERSAO = 'pylon-v4';
var ESCOPO = self.registration.scope;            // ex.: https://dominio/  (sempre termina em /)
var OFFLINE = ESCOPO + 'offline.html';
var PRECACHE = [
  OFFLINE,
  ESCOPO + 'img/logo.svg',
  ESCOPO + 'img/icons/icon-192.png',
  ESCOPO + 'img/icons/badge-96.png',
  ESCOPO + 'css/app.css',
  ESCOPO + 'css/mural.css',
  ESCOPO + 'js/ui.js'
];
var CACHE_ESTATICO = VERSAO + '-estatico';
var CACHE_FONTES = VERSAO + '-fontes';

self.addEventListener('install', function (event) {
  event.waitUntil(
    caches.open(CACHE_ESTATICO)
      // addAll falha tudo se um arquivo falhar; por isso um a um (o offline.html é o que importa).
      .then(function (cache) {
        return Promise.all(PRECACHE.map(function (u) { return cache.add(u).catch(function () {}); }));
      })
      .then(function () { return self.skipWaiting(); })
  );
});

self.addEventListener('activate', function (event) {
  event.waitUntil(
    caches.keys()
      .then(function (nomes) {
        return Promise.all(nomes.filter(function (n) {
          return n.indexOf('pylon-') === 0 && n !== CACHE_ESTATICO && n !== CACHE_FONTES;
        }).map(function (n) { return caches.delete(n); }));
      })
      .then(function () { return self.clients.claim(); })
  );
});

function ehEstatico(url) {
  if (url.origin !== location.origin) return false;
  var caminho = url.pathname.slice(new URL(ESCOPO).pathname.length);   // relativo ao escopo
  return /^(css|js|img)\//.test(caminho) || caminho === 'favicon.ico' || caminho === 'manifest.webmanifest';
}
function ehFonte(url) {
  return url.hostname === 'fonts.googleapis.com' || url.hostname === 'fonts.gstatic.com';
}

// css/js: rede primeiro (pega o deploy novo na hora), cache se a rede falhar ou demorar.
function redePrimeiro(req) {
  return new Promise(function (resolve) {
    var respondeu = false;
    var timer = setTimeout(function () {
      caches.match(req).then(function (c) { if (c && !respondeu) { respondeu = true; resolve(c); } });
    }, 3000);
    fetch(req).then(function (res) {
      clearTimeout(timer);
      if (res && res.ok) {
        var copia = res.clone();
        caches.open(CACHE_ESTATICO).then(function (c) { c.put(req, copia); });
      }
      if (!respondeu) { respondeu = true; resolve(res); }
    }).catch(function () {
      clearTimeout(timer);
      caches.match(req).then(function (c) { if (!respondeu) { respondeu = true; resolve(c || Response.error()); } });
    });
  });
}
// img/fontes: cache primeiro (não mudam), atualiza em segundo plano.
function cachePrimeiro(req, nomeCache) {
  return caches.open(nomeCache).then(function (cache) {
    return cache.match(req).then(function (hit) {
      var rede = fetch(req).then(function (res) {
        if (res && (res.ok || res.type === 'opaque')) cache.put(req, res.clone());
        return res;
      }).catch(function () { return hit || Response.error(); });
      return hit || rede;
    });
  });
}

self.addEventListener('fetch', function (event) {
  var req = event.request;
  if (req.method !== 'GET') return;                       // formulários e APIs: sempre rede
  var url = new URL(req.url);

  // Telas do sistema: sempre da rede. Sem internet: página "sem conexão". Nunca vai para o cache.
  if (req.mode === 'navigate') {
    event.respondWith(fetch(req).catch(function () {
      return caches.match(OFFLINE).then(function (r) { return r || Response.error(); });
    }));
    return;
  }
  if (ehFonte(url)) { event.respondWith(cachePrimeiro(req, CACHE_FONTES)); return; }
  if (ehEstatico(url)) {
    var ehCodigo = /\.(css|js)$/.test(url.pathname);
    event.respondWith(ehCodigo ? redePrimeiro(req) : cachePrimeiro(req, CACHE_ESTATICO));
  }
  // o resto (uploads, JSON, etc.) não é interceptado
});

// ---------------------------------------------------------------- Push

self.addEventListener('push', function (event) {
  var dado = {};
  try { dado = event.data ? event.data.json() : {}; } catch (e) { dado = {}; }
  var titulo = dado.titulo || 'Pylon';
  var opcoes = {
    body: dado.mensagem || 'Você tem um aviso novo.',
    icon: ESCOPO + 'img/icons/icon-192.png',
    badge: ESCOPO + 'img/icons/badge-96.png',
    tag: dado.tag || 'pylon',            // mesma tag = a notificação nova substitui a antiga
    renotify: !!dado.tag,
    lang: 'pt-BR',
    data: { url: dado.url || ESCOPO }
  };
  event.waitUntil(
    self.registration.showNotification(titulo, opcoes).then(function () {
      // selo no ícone do app (onde há suporte)
      if (self.navigator && self.navigator.setAppBadge && typeof dado.total === 'number') {
        return dado.total > 0 ? self.navigator.setAppBadge(dado.total) : self.navigator.clearAppBadge();
      }
    }).catch(function () {})
  );
});

self.addEventListener('notificationclick', function (event) {
  event.notification.close();
  var alvo = new URL((event.notification.data && event.notification.data.url) || ESCOPO, ESCOPO).href;
  // só abre endereços do próprio Pylon
  if (alvo.indexOf(ESCOPO) !== 0) alvo = ESCOPO;
  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (janelas) {
      for (var i = 0; i < janelas.length; i++) {
        var j = janelas[i];
        if (j.url.indexOf(ESCOPO) === 0 && 'focus' in j) {
          return j.focus().then(function (w) { return w && 'navigate' in w ? w.navigate(alvo) : w; });
        }
      }
      return self.clients.openWindow(alvo);
    })
  );
});

// O serviço de push trocou/expirou a inscrição: avisa as telas abertas para se inscreverem de novo.
self.addEventListener('pushsubscriptionchange', function (event) {
  event.waitUntil(
    self.clients.matchAll({ includeUncontrolled: true }).then(function (janelas) {
      janelas.forEach(function (j) { j.postMessage({ tipo: 'push-reinscrever' }); });
    })
  );
});
