/*
 * Messagerie dispatcher ↔ technicien (livraison 38) : fil de messages façon « Messages » d'iPhone,
 * commun au bureau et à l'application technicien. Conteneur : <div data-msg data-url="…?iv=ID"
 * data-csrf="…" data-empty="…"></div>. Rafraîchi toutes les 8 s quand la page est visible.
 * Option data-badge="#id" : pastille mise à jour avec le nombre de messages reçus non vus.
 */
(function () {
  'use strict';
  var css = document.createElement('style');
  css.textContent = [
    '.mg{--mg-bg:#fff;--mg-in:#e9e9eb;--mg-t1:#1d1d1f;--mg-t2:#8e8e93;--mg-sep:#e5e5ea;display:flex;flex-direction:column;gap:8px;font-family:-apple-system,BlinkMacSystemFont,"SF Pro Text",Inter,system-ui,sans-serif}',
    '@media(prefers-color-scheme:dark){.mg.mg-auto{--mg-bg:#1c1c1e;--mg-in:#3a3a3c;--mg-t1:#f5f5f7;--mg-t2:#98989d;--mg-sep:#3a3a3c}}',
    '.mg-list{display:flex;flex-direction:column;gap:3px;max-height:52vh;overflow-y:auto;padding:4px 2px;-webkit-overflow-scrolling:touch}',
    '.mg-empty{font-size:.84rem;color:var(--mg-t2);text-align:center;padding:.8rem}',
    '.mg-day{align-self:center;font-size:.7rem;color:var(--mg-t2);margin:.4rem 0 .15rem}',
    '.mg-m{max-width:78%;display:flex;flex-direction:column;gap:2px}',
    '.mg-m.me{align-self:flex-end;align-items:flex-end}.mg-m.them{align-self:flex-start;align-items:flex-start}',
    '.mg-from{font-size:.68rem;color:var(--mg-t2);margin:.35rem .6rem 0}',
    '.mg-b{padding:.5rem .8rem;border-radius:18px;font-size:.95rem;line-height:1.35;white-space:pre-wrap;word-wrap:break-word;overflow-wrap:anywhere}',
    '.mg-m.me .mg-b{background:#0a84ff;color:#fff;border-bottom-right-radius:6px}',
    '.mg-m.them .mg-b{background:var(--mg-in);color:var(--mg-t1);border-bottom-left-radius:6px}',
    '.mg-ph{display:flex;gap:4px;flex-wrap:wrap}.mg-ph a img{width:120px;height:120px;object-fit:cover;border-radius:14px;display:block}',
    '.mg-at{font-size:.66rem;color:var(--mg-t2);margin:0 .5rem}',
    '.mg-f{display:flex;align-items:flex-end;gap:6px;border-top:.5px solid var(--mg-sep);padding-top:8px}',
    '.mg-f textarea{flex:1;min-height:38px;max-height:120px;resize:none;border:1px solid var(--mg-sep);border-radius:19px;padding:.5rem .85rem;font:inherit;font-size:.95rem;background:var(--mg-bg);color:var(--mg-t1);box-sizing:border-box}',
    '.mg-ic{width:38px;height:38px;border-radius:50%;border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;background:transparent;color:#0a84ff}',
    '.mg-ic svg{width:24px;height:24px}.mg-send{background:#0a84ff;color:#fff}.mg-send:disabled{opacity:.4}',
    '.mg-vg{display:flex;gap:6px;flex-wrap:wrap}.mg-vg span{position:relative}.mg-vg img{width:56px;height:56px;object-fit:cover;border-radius:10px;display:block}',
    '.mg-vg button{position:absolute;top:-6px;right:-6px;width:20px;height:20px;border-radius:50%;border:0;background:#1d1d1f;color:#fff;font-size:12px;line-height:1;cursor:pointer}',
    '.mg-err{font-size:.8rem;color:#ff3b30}'
  ].join('');
  document.head.appendChild(css);

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  var IC_CAM = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8a2 2 0 0 1 2-2h2l2-2h6l2 2h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><circle cx="12" cy="13" r="3.5"/></svg>';
  var IC_SEND = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>';

  // Photo réduite avant l'envoi (1600 px, JPEG) : rapide même en 4G faible.
  function shrink(file) {
    return new Promise(function (res) {
      var img = new Image(), url = URL.createObjectURL(file);
      img.onload = function () {
        var k = Math.min(1, 1600 / Math.max(img.width, img.height)), c = document.createElement('canvas');
        c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(url);
        c.toBlob(function (b) { res(b || file); }, 'image/jpeg', 0.85);
      };
      img.onerror = function () { URL.revokeObjectURL(url); res(file); };
      img.src = url;
    });
  }

  function init(box) {
    if (box.dataset.mgReady) return; box.dataset.mgReady = '1';
    var url = box.dataset.url, csrf = box.dataset.csrf, last = 0, photos = [], busy = false;
    box.classList.add('mg'); if (box.hasAttribute('data-auto-dark')) box.classList.add('mg-auto');
    box.innerHTML = '<div class="mg-list" aria-live="polite"><div class="mg-empty">' + esc(box.dataset.empty || 'Aucun message.') + '</div></div>' +
      '<div class="mg-vg"></div><div class="mg-err" hidden></div>' +
      '<form class="mg-f"><button type="button" class="mg-ic mg-cam" aria-label="Joindre une photo">' + IC_CAM + '</button>' +
      '<input type="file" accept="image/*" multiple hidden>' +
      '<textarea rows="1" maxlength="2000" placeholder="Message"></textarea>' +
      '<button type="submit" class="mg-ic mg-send" aria-label="Envoyer" disabled>' + IC_SEND + '</button></form>';
    var list = box.querySelector('.mg-list'), form = box.querySelector('.mg-f'), ta = box.querySelector('textarea'), send = box.querySelector('.mg-send');
    var file = box.querySelector('input[type=file]'), vg = box.querySelector('.mg-vg'), err = box.querySelector('.mg-err');
    var badge = box.dataset.badge ? document.querySelector(box.dataset.badge) : null;
    var lastDay = '', first = true;

    function can() { send.disabled = busy || (!ta.value.trim() && !photos.length); }
    function grow() { ta.style.height = 'auto'; ta.style.height = Math.min(120, ta.scrollHeight) + 'px'; }
    ta.addEventListener('input', function () { grow(); can(); });
    ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && window.matchMedia('(min-width: 769px)').matches) { e.preventDefault(); if (!send.disabled) form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit')); } });
    box.querySelector('.mg-cam').addEventListener('click', function () { file.click(); });
    file.addEventListener('change', function () {
      Array.prototype.slice.call(file.files, 0, 4 - photos.length).forEach(function (f) { photos.push(f); });
      file.value = ''; drawVg(); can();
    });
    function drawVg() {
      vg.innerHTML = '';
      photos.forEach(function (f, i) {
        var s = document.createElement('span'), im = document.createElement('img'), x = document.createElement('button');
        im.src = URL.createObjectURL(f); x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', 'Retirer la photo');
        x.addEventListener('click', function () { photos.splice(i, 1); drawVg(); can(); });
        s.appendChild(im); s.appendChild(x); vg.appendChild(s);
      });
    }

    function render(items, lastRead) {
      if (items.length) { var e = list.querySelector('.mg-empty'); if (e) e.remove(); }
      var atBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 60;
      items.forEach(function (m) {
        if (list.querySelector('[data-id="' + m.id + '"]')) return;
        var day = m.at.indexOf('/') > 0 ? m.at.split(' ')[0] : 'Aujourd\'hui';
        if (day !== lastDay) { var d = document.createElement('div'); d.className = 'mg-day'; d.textContent = day; list.appendChild(d); lastDay = day; }
        var el = document.createElement('div'); el.className = 'mg-m ' + (m.mine ? 'me' : 'them'); el.dataset.id = m.id;
        el.innerHTML = (!m.mine ? '<div class="mg-from">' + esc(m.from) + '</div>' : '') +
          (m.photos.length ? '<div class="mg-ph">' + m.photos.map(function (p) { return '<a href="' + esc(p) + '" target="_blank" rel="noopener"><img src="' + esc(p) + '" alt="Photo" loading="lazy"></a>'; }).join('') + '</div>' : '') +
          (m.body ? '<div class="mg-b">' + esc(m.body) + '</div>' : '') +
          '<div class="mg-at">' + esc(m.at.indexOf(' ') > 0 ? m.at.split(' ')[1] : m.at) + '</div>';
        list.appendChild(el); last = Math.max(last, m.id);
        if (!m.mine && badge && !first && (document.hidden || box.offsetParent === null)) { badge.hidden = false; }
      });
      // « Lu » sous le dernier message envoyé que l'autre côté a vu.
      list.querySelectorAll('.mg-at.read').forEach(function (x) { x.classList.remove('read'); x.textContent = x.dataset.t || x.textContent; });
      if (lastRead) {
        var mine = list.querySelectorAll('.mg-m.me'), lastMine = mine.length ? mine[mine.length - 1] : null;
        if (lastMine && +lastMine.dataset.id <= lastRead) { var at = lastMine.querySelector('.mg-at'); at.dataset.t = at.dataset.t || at.textContent; at.classList.add('read'); at.textContent = at.dataset.t + ' · Lu'; }
      }
      if (items.length && (atBottom || items.some(function (m) { return m.mine; }))) list.scrollTop = list.scrollHeight;
    }

    function load() {
      return fetch(url + (url.indexOf('?') > 0 ? '&' : '?') + 'after=' + last, { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.json(); }).then(function (d) { if (d && d.items) render(d.items, d.last_read); }).catch(function () {});
    }
    form.addEventListener('submit', function (e) {
      e.preventDefault(); if (send.disabled) return;
      busy = true; can(); err.hidden = true;
      Promise.all(photos.map(shrink)).then(function (blobs) {
        var fd = new FormData(); fd.append('csrf_token', csrf); fd.append('body', ta.value); fd.append('after', String(last));
        blobs.forEach(function (b, i) { fd.append('photos[]', b, 'photo-' + (i + 1) + '.jpg'); });
        return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
      }).then(function (d) {
        busy = false;
        if (d && d.items) { ta.value = ''; photos = []; drawVg(); grow(); render(d.items, d.last_read); list.scrollTop = list.scrollHeight; }
        else { err.textContent = (d && d.error) || 'Message non envoyé.'; err.hidden = false; }
        can();
      }).catch(function () { busy = false; can(); err.textContent = 'Pas de connexion : message non envoyé.'; err.hidden = false; });
    });
    load().then(function () { first = false; list.scrollTop = list.scrollHeight; });
    setInterval(function () { if (!document.hidden) load(); }, 8000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) load(); });
    box.emaeReload = load;
  }
  // data-lazy : chargé seulement à l'ouverture (emaeMessagerie.init), pour ne pas marquer lu trop tôt.
  document.querySelectorAll('[data-msg]:not([data-lazy])').forEach(init);
  window.emaeMessagerie = { init: init };
})();
