/* Formation des techniciens : lecture d'un cours page par page (tech/formation.php). */
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };
  var cfg = JSON.parse($('fo-cfg').textContent);
  var cadre = $('fo-cadre'), scene = $('fo-scene'), message = $('fo-message');
  var racine = document.documentElement;
  var total = cfg.pages.length, page = 0, cache = {};
  var memoire = 'emae_formation_' + cfg.cours;

  // La page est isolée : la mise en forme du cours ne touche pas l'application, et inversement.
  var ombre = scene.attachShadow({ mode: 'open' });
  var style = document.createElement('style');
  style.textContent = cfg.css + '\nsection{position:relative;width:1920px;height:1080px;overflow:hidden;text-align:left}\n.fo-pc{cursor:pointer;text-decoration:underline;text-decoration-style:dotted;text-decoration-thickness:3px;text-underline-offset:7px}\ndiv.fo-pc{text-decoration-thickness:1px;text-underline-offset:3px}\n.fo-pc:focus-visible{outline:6px solid #1F5FBF;outline-offset:6px}';
  var hote = document.createElement('div');
  ombre.append(style, hote);

  /* ── Pièces : une étiquette ou un symbole connu ouvre la fiche de la vraie pièce ── */
  var voile = $('fo-voile'), retourFocus = null;

  function norme(el) {
    var t = el.getAttribute('aria-label') && el.tagName.toLowerCase() === 'svg' ? el.getAttribute('aria-label')
      : el.innerHTML.replace(/<br\s*\/?>/gi, ' ').replace(/<[^>]+>/g, '').replace(/&nbsp;/g, ' ');
    return t.toLowerCase().replace(/\u2019/g, "'").replace(/\s+/g, ' ').trim();
  }

  function reperer(id) {
    var exc = cfg.exceptions[cfg.cours + '/' + id] || {}, n = 0;
    hote.querySelectorAll('p, h3, li, td, div[style*="text-align"], svg[aria-label]').forEach(function (el) {
      var t = norme(el), slug = exc[t] || cfg.etiquettes[t];
      if (!slug || !$('piece-' + slug)) return;
      el.dataset.piece = slug;
      if (el.tagName.toLowerCase() === 'svg') return;
      el.classList.add('fo-pc'); el.tabIndex = 0; el.setAttribute('role', 'button'); n++;
    });
    $('fo-astuce').hidden = n === 0;
  }

  // Pièce touchée, ou la plus proche du doigt : sur téléphone, les étiquettes sont petites.
  function pieceSous(e) {
    var direct = e.composedPath().find(function (x) { return x.dataset && x.dataset.piece; });
    if (direct) return direct;
    var marge = Math.max(cadre.clientWidth / 1920 * 60, 16), mieux = null;
    hote.querySelectorAll('[data-piece]').forEach(function (el) {
      var r = el.getBoundingClientRect();
      var d = Math.hypot(Math.max(r.left - e.clientX, 0, e.clientX - r.right), Math.max(r.top - e.clientY, 0, e.clientY - r.bottom));
      if (d < marge) { marge = d; mieux = el; }
    });
    return mieux;
  }

  function ouvrirPiece(slug, depuis) {
    var t = $('piece-' + slug); if (!t) return;
    retourFocus = depuis || null;
    $('fo-piece-nom').textContent = t.dataset.nom;
    $('fo-piece').replaceChildren(t.content.cloneNode(true));
    // En vrai plein écran, seul le contenu du cadre s'affiche : la fiche y entre le temps d'être lue.
    var dansCadre = racine.classList.contains('fo-plein');
    (dansCadre ? cadre : document.body).appendChild(voile);
    voile.classList.toggle('tourne', dansCadre && cadre.clientHeight > cadre.clientWidth);
    voile.hidden = false;
    voile.firstElementChild.scrollTop = 0;
    voile.firstElementChild.focus({ preventScroll: true });
  }
  function fermerPiece() {
    if (voile.hidden) return;
    voile.hidden = true;
    if (retourFocus && retourFocus.isConnected) retourFocus.focus({ preventScroll: true });
  }
  $('fo-voile-x').addEventListener('click', fermerPiece);
  voile.addEventListener('click', function (e) { if (e.target === voile) fermerPiece(); });
  // Un renvoi « Panne n » dans le même cours : la fiche se ferme, la page change.
  voile.addEventListener('click', function (e) { if (e.target.closest('.fo-renvoi')) { fermerPiece(); if (racine.classList.contains('fo-plein')) plein(false); } });

  /* ── Suivi : les pages lues partent par petits groupes ── */
  var vues = {}, attente = [], minuteur = 0;
  cfg.vues.forEach(function (v) { vues[v] = 1; });
  function envoyer() {
    clearTimeout(minuteur); minuteur = 0;
    if (!attente.length) return;
    var lot = attente; attente = [];
    var d = new FormData(); d.append('suivi', 'lu'); d.append('cours', cfg.cours); d.append('pages', lot.join(',')); d.append('csrf_token', cfg.csrf);
    fetch(cfg.post, { method: 'POST', body: d, credentials: 'same-origin', keepalive: true })
      .then(function (r) { if (!r.ok || r.redirected) throw new Error(); })
      .catch(function () { attente = lot.concat(attente); });
  }
  function noter(id) {
    if (vues[id]) return;
    vues[id] = 1; attente.push(id);
    if (!minuteur) minuteur = setTimeout(envoyer, 3000);
  }
  document.addEventListener('visibilitychange', function () { if (document.hidden) envoyer(); });
  window.addEventListener('pagehide', envoyer);

  function charger(n) {
    if (!cache[n]) {
      cache[n] = fetch(cfg.url + encodeURIComponent(cfg.pages[n - 1].id), { credentials: 'same-origin' })
        .then(function (r) {
          // Session terminée : le serveur renvoie vers la connexion, on y retourne vraiment.
          if (r.redirected) { location.reload(); throw new Error('session'); }
          if (!r.ok) throw new Error('http ' + r.status);
          return r.text();
        });
      cache[n].catch(function () { delete cache[n]; });
    }
    return cache[n];
  }

  function afficher(n) {
    n = Math.min(total, Math.max(1, n || 1));
    if (n === page) return;
    page = n;
    history.replaceState(null, '', '#' + n);
    try { localStorage.setItem(memoire, String(n)); } catch (e) { /* navigation privée */ }
    $('fo-compte').textContent = n + ' / ' + total;
    $('fo-titre').textContent = cfg.pages[n - 1].titre;
    $('fo-prec').disabled = n === 1;
    $('fo-suiv').disabled = n === total;
    document.querySelectorAll('.fo-sommaire a').forEach(function (a) {
      var ici = n >= +a.dataset.n && n <= +a.dataset.fin;
      a.classList.toggle('on', ici);
      if (ici) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
    $('fo-astuce').hidden = true;
    var panne = cfg.pages[n - 1].id.replace(/[bc]$/, '');
    $('fo-codes').hidden = cfg.codes.indexOf(panne) < 0;
    if (!$('fo-codes').hidden) $('fo-codes').href = cfg.codesUrl + panne;
    $('fo-quiz').hidden = !cfg.quiz || n !== total;
    if (cfg.quiz) $('fo-quiz').href = cfg.quiz;
    charger(n).then(function (html) {
      if (n !== page) return;
      message.hidden = true;
      hote.innerHTML = html;
      reperer(cfg.pages[n - 1].id);
      noter(cfg.pages[n - 1].id);
      if (n < total) charger(n + 1).catch(function () {});
    }).catch(function () {
      if (n !== page) return;
      message.textContent = 'La page ne s\'est pas chargée. Vérifiez la connexion, puis touchez ici pour réessayer.';
      message.hidden = false;
    });
  }

  function ajuster() {
    var l = cadre.clientWidth, h = cadre.clientHeight;
    var tourne = racine.classList.contains('fo-plein') && h > l;
    var e = tourne ? Math.min(h / 1920, l / 1080) : Math.min(l / 1920, h / 1080);
    scene.style.transform = (tourne ? 'rotate(90deg) ' : '') + 'scale(' + e + ') translate(-50%,-50%)';
  }

  function plein(oui) {
    fermerPiece();
    racine.classList.toggle('fo-plein', oui);
    // Le vrai plein écran quand le navigateur le permet (pas sur iPhone).
    if (oui && cadre.requestFullscreen) cadre.requestFullscreen().catch(function () {});
    if (!oui && document.fullscreenElement) document.exitFullscreen().catch(function () {});
    ajuster();
  }

  function toucher(x, y) {
    // En plein écran tourné, le bord droit de la page est en bas de l'écran.
    var r = cadre.getBoundingClientRect();
    var tourne = racine.classList.contains('fo-plein') && r.height > r.width;
    var p = tourne ? (y - r.top) / r.height : (x - r.left) / r.width;
    if (p > 0.7) afficher(page + 1); else if (p < 0.3) afficher(page - 1);
  }

  var depart = null;
  cadre.addEventListener('pointerdown', function (e) { depart = e.isPrimary ? { x: e.clientX, y: e.clientY } : null; });
  cadre.addEventListener('pointercancel', function () { depart = null; });
  cadre.addEventListener('pointerup', function (e) {
    if (!depart || e.target.closest('button') || voile.contains(e.target)) { depart = null; return; }
    var dx = e.clientX - depart.x, dy = e.clientY - depart.y; depart = null;
    if (!message.hidden) { var n = page; page = 0; afficher(n); return; }
    var tourne = racine.classList.contains('fo-plein') && cadre.clientHeight > cadre.clientWidth;
    var d = tourne ? dy : dx, autre = tourne ? dx : dy;
    if (Math.abs(d) > 45 && Math.abs(d) > Math.abs(autre)) afficher(page + (d < 0 ? 1 : -1));
    else if (Math.abs(dx) < 10 && Math.abs(dy) < 10) {
      var el = pieceSous(e);
      if (el) ouvrirPiece(el.dataset.piece, el.tabIndex === 0 ? el : null); else toucher(e.clientX, e.clientY);
    }
  });

  $('fo-prec').addEventListener('click', function () { afficher(page - 1); });
  $('fo-suiv').addEventListener('click', function () { afficher(page + 1); });
  $('fo-plein').addEventListener('click', function () { plein(true); });
  $('fo-fermer').addEventListener('click', function () { plein(false); });
  document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement) plein(false); });
  document.addEventListener('keydown', function (e) {
    if (!voile.hidden) { if (e.key === 'Escape') fermerPiece(); return; }
    var cible = e.composedPath()[0];
    if ((e.key === 'Enter' || e.key === ' ') && cible.dataset && cible.dataset.piece) { e.preventDefault(); ouvrirPiece(cible.dataset.piece, cible); return; }
    if (e.key === 'ArrowRight' || e.key === 'PageDown') { e.preventDefault(); afficher(page + 1); }
    else if (e.key === 'ArrowLeft' || e.key === 'PageUp') { e.preventDefault(); afficher(page - 1); }
    else if (e.key === 'Escape') plein(false);
  });
  document.querySelector('.fo-sommaire').addEventListener('click', function (e) {
    var a = e.target.closest('a'); if (!a) return;
    e.preventDefault(); afficher(+a.dataset.n); window.scrollTo({ top: 0 });
  });
  window.addEventListener('hashchange', function () { afficher(parseInt(location.hash.slice(1), 10)); });
  new ResizeObserver(ajuster).observe(cadre);

  var debut = parseInt(location.hash.slice(1), 10);
  if (!debut) { try { debut = parseInt(localStorage.getItem(memoire), 10); } catch (e) { debut = 1; } }
  ajuster();
  afficher(debut || 1);
})();
