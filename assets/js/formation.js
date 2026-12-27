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
  style.textContent = cfg.css + '\nsection{position:relative;width:1920px;height:1080px;overflow:hidden;text-align:left}';
  var hote = document.createElement('div');
  ombre.append(style, hote);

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
    charger(n).then(function (html) {
      if (n !== page) return;
      message.hidden = true;
      hote.innerHTML = html;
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
    if (!depart || e.target.closest('button')) { depart = null; return; }
    var dx = e.clientX - depart.x, dy = e.clientY - depart.y; depart = null;
    if (!message.hidden) { var n = page; page = 0; afficher(n); return; }
    var tourne = racine.classList.contains('fo-plein') && cadre.clientHeight > cadre.clientWidth;
    var d = tourne ? dy : dx, autre = tourne ? dx : dy;
    if (Math.abs(d) > 45 && Math.abs(d) > Math.abs(autre)) afficher(page + (d < 0 ? 1 : -1));
    else if (Math.abs(dx) < 10 && Math.abs(dy) < 10) toucher(e.clientX, e.clientY);
  });

  $('fo-prec').addEventListener('click', function () { afficher(page - 1); });
  $('fo-suiv').addEventListener('click', function () { afficher(page + 1); });
  $('fo-plein').addEventListener('click', function () { plein(true); });
  $('fo-fermer').addEventListener('click', function () { plein(false); });
  document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement) plein(false); });
  document.addEventListener('keydown', function (e) {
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
