/* Recherche partout (façon Spotlight) : clients, téléphones, adresses, interventions, demandes.
   S'ouvre avec tout élément [data-recherche-ouvrir], ou ⌘K / Ctrl+K (ou « / » hors d'un champ).
   Données : dispatcher/api.php?action=recherche&q=… */
(function () {
  if (window.__emaeRecherche) return; window.__emaeRecherche = true;
  var api = (document.querySelector('[data-recherche-api]') || {}).dataset;
  api = api ? api.rechercheApi : '';
  if (!api) return;
  var css = document.createElement('style');
  css.textContent = ''
    + '.rg-ov{position:fixed;inset:0;z-index:500;background:rgba(0,0,0,.32);display:flex;justify-content:center;align-items:flex-start;padding:10vh 16px 16px;animation:rg-f .15s ease}'
    + '.rg-ov[hidden]{display:none}.rg-box{width:min(640px,100%);max-height:78vh;display:flex;flex-direction:column;background:rgba(255,255,255,.97);backdrop-filter:saturate(180%) blur(20px);-webkit-backdrop-filter:saturate(180%) blur(20px);border-radius:16px;box-shadow:0 24px 64px rgba(0,0,0,.28);overflow:hidden;color:#1d1d1f;font-family:-apple-system,BlinkMacSystemFont,"SF Pro Text","Inter",system-ui,sans-serif}'
    + '.rg-top{display:flex;align-items:center;gap:.6rem;padding:.85rem 1rem;border-bottom:.5px solid #e5e5ea}.rg-top svg{width:20px;height:20px;color:#8e8e93;flex-shrink:0}'
    + '.rg-top input{flex:1;border:none;outline:none;background:none;font:inherit;font-size:1.08rem;color:inherit;min-width:0}.rg-x{border:none;background:none;color:#0a84ff;font:inherit;font-size:.95rem;cursor:pointer}'
    + '.rg-res{overflow-y:auto;padding:.3rem 0 .5rem}.rg-h{font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#8e8e93;padding:.7rem 1rem .3rem}'
    + '.rg-it{display:flex;align-items:center;gap:.7rem;padding:.6rem 1rem;text-decoration:none;color:inherit;cursor:pointer}.rg-it.on,.rg-it:hover{background:#f2f2f7}'
    + '.rg-ic{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#fff;flex-shrink:0}.rg-ic svg{width:17px;height:17px}'
    + '.rg-t{flex:1;min-width:0}.rg-t b{display:block;font-size:.95rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.rg-t small{display:block;font-size:.8rem;color:#6e6e73;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
    + '.rg-st{font-size:.7rem;font-weight:600;padding:.15rem .5rem;border-radius:99px;white-space:nowrap}'
    + '.rg-act{display:flex;gap:.35rem;flex-shrink:0}.rg-act a{width:32px;height:32px;border-radius:9px;background:#f2f2f7;color:#F07B1D;display:flex;align-items:center;justify-content:center}.rg-act a svg{width:16px;height:16px}'
    + '.rg-empty{padding:1.2rem 1rem;color:#8e8e93;font-size:.92rem}.rg-hint{padding:.55rem 1rem;border-top:.5px solid #e5e5ea;font-size:.74rem;color:#8e8e93}'
    + '@media (max-width:768px){.rg-ov{padding:0;align-items:stretch}.rg-box{max-height:none;height:100%;border-radius:0;padding-top:env(safe-area-inset-top)}.rg-hint{display:none}}'
    + '@media (prefers-color-scheme:dark){.rg-box{background:rgba(28,28,30,.97);color:#f5f5f7}.rg-top,.rg-hint{border-color:#38383a}.rg-it.on,.rg-it:hover{background:#2c2c2e}.rg-t small{color:#98989d}.rg-act a{background:#2c2c2e}}'
    + '@keyframes rg-f{from{opacity:0}to{opacity:1}}';
  document.head.appendChild(css);
  var I = function (d) { return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + d + '</svg>'; };
  var ICO = {
    loupe: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
    client: '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4.3-6 8-6s7 2 8 6"/>',
    iv: '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>',
    dem: '<path d="M4 13h4l2 3h4l2-3h4"/><path d="M5.5 5h13L21 13v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z"/>',
    tel: '<path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
    plus: '<path d="M12 5v14M5 12h14"/>'
  };
  var esc = function (t) { var d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; };
  var ov = document.createElement('div'); ov.className = 'rg-ov'; ov.hidden = true; ov.setAttribute('role', 'dialog'); ov.setAttribute('aria-label', 'Rechercher');
  ov.innerHTML = '<div class="rg-box"><div class="rg-top">' + I(ICO.loupe) + '<input type="text" inputmode="search" enterkeyhint="search" placeholder="Client, téléphone, adresse, n° d\'intervention…" autocomplete="off" aria-label="Rechercher"><button type="button" class="rg-x">Annuler</button></div>'
    + '<div class="rg-res" role="listbox"><div class="rg-empty">Tapez au moins 2 caractères.</div></div><div class="rg-hint">↑ ↓ pour choisir · Entrée pour ouvrir · Échap pour fermer · ⌘K ou Ctrl+K pour rouvrir</div></div>';
  document.body.appendChild(ov);
  var input = ov.querySelector('input'), res = ov.querySelector('.rg-res'), links = [], cur = -1, timer = null, seq = 0;

  function open() { ov.hidden = false; input.value = ''; render(null); setTimeout(function () { input.focus(); }, 0); }
  function close() { ov.hidden = true; }
  window.emaeRecherche = open;
  function mark() { links.forEach(function (a, i) { a.classList.toggle('on', i === cur); if (i === cur) a.scrollIntoView({ block: 'nearest' }); }); }
  function section(title, items, kind, color) {
    if (!items || !items.length) return '';
    return '<div class="rg-h">' + title + '</div>' + items.map(function (it) {
      var act = '';
      if (it.tel) act += '<a href="tel:' + esc(it.tel) + '" aria-label="Appeler" title="Appeler">' + I(ICO.tel) + '</a>';
      if (it.nouvelle) act += '<a href="' + esc(it.nouvelle) + '" aria-label="Nouvelle intervention" title="Nouvelle intervention pour ce client">' + I(ICO.plus) + '</a>';
      var st = it.statut ? '<span class="rg-st" style="color:' + esc(it.couleur) + ';background:' + esc(it.couleur) + '22">' + esc(it.statut) + '</span>' : '';
      return '<div class="rg-it" role="option" data-url="' + esc(it.url) + '"><span class="rg-ic" style="background:' + color + '">' + I(ICO[kind]) + '</span>'
        + '<span class="rg-t"><b>' + esc(it.titre) + '</b><small>' + esc(it.sous || '') + '</small></span>' + st + (act ? '<span class="rg-act">' + act + '</span>' : '') + '</div>';
    }).join('');
  }
  function render(d) {
    if (!d) { res.innerHTML = '<div class="rg-empty">Tapez au moins 2 caractères : nom, téléphone, adresse, ville ou numéro d\'intervention.</div>'; links = []; cur = -1; return; }
    var html = section('Clients', d.clients, 'client', '#F07B1D') + section('Interventions', d.interventions, 'iv', '#0a84ff') + section('Demandes reçues', d.demandes, 'dem', '#30b0c7');
    res.innerHTML = html || '<div class="rg-empty">Aucun résultat.</div>';
    links = Array.prototype.slice.call(res.querySelectorAll('.rg-it')); cur = links.length ? 0 : -1; mark();
  }
  function go(el) { if (el && el.dataset.url) window.location.href = el.dataset.url; }
  res.addEventListener('click', function (e) {
    if (e.target.closest('.rg-act a')) return;   // appel ou nouvelle intervention : le lien suit son cours
    go(e.target.closest('.rg-it'));
  });
  input.addEventListener('input', function () {
    clearTimeout(timer);
    var q = input.value.trim();
    if (q.length < 2) { render(null); return; }
    timer = setTimeout(function () {
      var my = ++seq;
      fetch(api + '?action=recherche&q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); })
        .then(function (d) { if (my === seq) render(d); }).catch(function () {});
    }, 180);
  });
  input.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown') { cur = Math.min(links.length - 1, cur + 1); mark(); e.preventDefault(); }
    else if (e.key === 'ArrowUp') { cur = Math.max(0, cur - 1); mark(); e.preventDefault(); }
    else if (e.key === 'Enter') { e.preventDefault(); go(links[cur]); }
    else if (e.key === 'Escape') close();
  });
  ov.querySelector('.rg-x').addEventListener('click', close);
  ov.addEventListener('click', function (e) { if (e.target === ov) close(); });
  document.addEventListener('keydown', function (e) {
    var t = e.target, typing = t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable);
    if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); ov.hidden ? open() : close(); }
    else if (e.key === '/' && !typing && ov.hidden) { e.preventDefault(); open(); }
  });
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-recherche-ouvrir]'); if (b) { e.preventDefault(); open(); } });
  // Téléphone : bouton loupe dans la barre de titre des pages (l'accueil a le sien).
  var tb = document.querySelector('.d-topbar:not(.dash-desktop)');
  if (tb && window.matchMedia('(max-width: 768px)').matches) {
    var b = document.createElement('button'); b.type = 'button'; b.className = 'rg-tb'; b.setAttribute('aria-label', 'Rechercher'); b.setAttribute('data-recherche-ouvrir', '');
    b.innerHTML = I(ICO.loupe);
    b.style.cssText = 'margin-left:auto;width:36px;height:36px;border-radius:50%;border:none;background:#f2f2f7;color:#1d1d1f;display:flex;align-items:center;justify-content:center;flex-shrink:0';
    b.querySelector('svg').style.cssText = 'width:19px;height:19px';
    tb.appendChild(b);
  }
})();
