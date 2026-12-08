// Mural (Sprint 9): selo do menu, "ao vivo", ver mais, curtir, lightbox e formulário com fotos reduzidas.
(function () {
  'use strict';
  var body = document.body;
  function $(id) { return document.getElementById(id); }
  function json(url, opts) {
    opts = opts || {}; opts.credentials = 'same-origin'; opts.headers = { Accept: 'application/json' };
    return fetch(url, opts).then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; });
  }
  function csrf() { var i = document.querySelector('input[name=_csrf]'); return i ? i.value : ''; }
  function html(s) { var t = document.createElement('div'); t.innerHTML = s; return [].slice.call(t.children); }

  // 1) selo "novas" do menu (nas telas que não são o mural)
  var badgeUrl = body.getAttribute('data-mural-url'), selo = document.querySelector('[data-badge-mural]');
  var feed = $('feed');
  if (badgeUrl && selo && !feed) {
    var atualizarSelo = function () {
      if (document.hidden) return;
      json(badgeUrl).then(function (d) { if (d && typeof d.novas === 'number') { selo.textContent = d.novas > 99 ? '99+' : d.novas; selo.hidden = !d.novas; } });
    };
    setInterval(atualizarSelo, 45000);
    document.addEventListener('visibilitychange', atualizarSelo);
  }

  // 2) feed ao vivo + ver mais
  if (feed) {
    var ultimo = +feed.dataset.ultimo || 0, cursor = +feed.dataset.cursor || 0, filtro = feed.dataset.filtro || 'tudo';
    var pill = $('pill-novas'), vazio = $('vazio'), mais = $('ver-mais'), pendente = null;
    var serve = function (n) {
      if (filtro === 'aviso') return n.classList.contains('post-aviso');
      if (filtro === 'evento') return n.classList.contains('post-evento');
      if (filtro === 'foto') return !!n.querySelector('.fotos');
      return true;
    };
    var aplicar = function (d) {
      var antes = ultimo;
      html(d.html).filter(serve).forEach(function (n) {   // do mais antigo ao mais novo: o novo sempre fica no topo
        n.classList.add('nova');
        feed.insertBefore(n, feed.querySelector('.post:not(.fixado)'));
      });
      ultimo = d.ultimo; pendente = null; pill.hidden = true;
      if (feed.querySelector('.post') && vazio) vazio.hidden = true;
      json(feed.dataset.novasUrl + '?apos=' + antes + '&ver=1');   // marca como visto
    };
    var checar = function () {
      if (document.hidden) return;
      json(feed.dataset.novasUrl + '?apos=' + ultimo).then(function (d) {
        if (!d || !d.n) return;
        if (window.scrollY < 160) { aplicar(d); return; }
        pendente = d; pill.textContent = '↑ ' + d.n + (d.n > 1 ? ' novas publicações' : ' nova publicação'); pill.hidden = false;
      });
    };
    setInterval(checar, 20000);
    document.addEventListener('visibilitychange', checar);
    pill.addEventListener('click', function () { if (pendente) aplicar(pendente); window.scrollTo({ top: 0, behavior: 'smooth' }); });

    mais.addEventListener('click', function () {
      mais.disabled = true;
      json(feed.dataset.maisUrl + '?antes=' + cursor + '&filtro=' + encodeURIComponent(filtro)).then(function (d) {
        mais.disabled = false;
        if (!d) return;
        html(d.html).forEach(function (n) { feed.appendChild(n); });
        cursor = d.cursor; mais.hidden = !d.tem_mais;
      });
    });
  }

  // 3) curtir (otimista) — vale em qualquer tela com cartões
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('.like-btn') : null;
    if (!b || b.dataset.busy) return;
    b.dataset.busy = '1';
    var n = b.querySelector('.n'), antes = +n.textContent || 0, ligar = !b.classList.contains('on');
    var pintar = function (on, total) {
      b.classList.toggle('on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false');
      n.textContent = total > 0 ? total : '';
      if (on) { b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop'); }
    };
    pintar(ligar, antes + (ligar ? 1 : -1));
    var fd = new FormData(); fd.append('_csrf', csrf());
    json(b.dataset.url, { method: 'POST', body: fd }).then(function (d) {
      delete b.dataset.busy;
      if (d) pintar(d.curtiu, d.total); else pintar(!ligar, antes);
    });
  });

  // 4) fotos em tela cheia
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-lb]') : null;
    if (!a) return;
    e.preventDefault();
    var o = document.createElement('div'); o.className = 'lb'; o.innerHTML = '<img alt="">'; o.firstChild.src = a.href;
    var fechar = function () { o.remove(); document.removeEventListener('keydown', esc); };
    var esc = function (ev) { if (ev.key === 'Escape') fechar(); };
    o.addEventListener('click', fechar); document.addEventListener('keydown', esc); document.body.appendChild(o);
  });

  // 5) formulário de publicação
  var form = $('form-post');
  if (form) {
    var mostrar = function () {
      var m = form.querySelector('input[name=tipo]:checked') || form.querySelector('input[name=tipo]');
      var t = m ? m.value : 'post';
      form.querySelectorAll('[data-so]').forEach(function (el) { el.hidden = el.dataset.so.split(' ').indexOf(t) < 0; });
    };
    [].forEach.call(form.querySelectorAll('input[name=tipo][type=radio]'), function (r) { r.addEventListener('change', mostrar); });
    mostrar();

    var input = $('fotos'), prev = $('previews'), sel = [], max = +input.dataset.max || 4;
    var reduzir = function (f) {   // foto de celular costuma passar de 3 MB: reduz para 1600 px antes de enviar
      return new Promise(function (ok) {
        if (!/^image\/(jpeg|png|webp)$/.test(f.type) || f.size < 600000) return ok(f);
        var img = new Image(), u = URL.createObjectURL(f);
        img.onload = function () {
          var s = Math.min(1, 1600 / Math.max(img.width, img.height)), c = document.createElement('canvas');
          c.width = Math.round(img.width * s); c.height = Math.round(img.height * s);
          c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
          c.toBlob(function (b) { ok(b ? new File([b], f.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : f); }, 'image/jpeg', 0.82);
        };
        img.onerror = function () { ok(f); };
        img.src = u;
      });
    };
    var sync = function () {
      try { var dt = new DataTransfer(); sel.forEach(function (f) { dt.items.add(f); }); input.files = dt.files; } catch (e) {}
      prev.innerHTML = '';
      sel.forEach(function (f, i) {
        var d = document.createElement('div'), im = new Image(), b = document.createElement('button');
        d.className = 'prev'; im.alt = ''; im.src = URL.createObjectURL(f);
        b.type = 'button'; b.textContent = '×'; b.setAttribute('aria-label', 'Remover foto');
        b.onclick = function () { sel.splice(i, 1); sync(); };
        d.appendChild(im); d.appendChild(b); prev.appendChild(d);
      });
    };
    input.addEventListener('change', function () {
      Promise.all([].slice.call(input.files).map(reduzir)).then(function (arr) { sel = sel.concat(arr).slice(0, max); sync(); });
    });
    form.addEventListener('submit', function () {
      var b = form.querySelector('button[type=submit]'); if (b) { b.disabled = true; b.textContent = 'Publicando…'; }
    });
  }
})();
