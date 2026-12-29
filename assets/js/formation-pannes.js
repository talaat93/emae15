/* Formation : trouver une panne par symptôme ou par mot, et dessins de sa fiche (includes/formation_vues.php). */
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };
  var liste = $('fo-pannes');
  if (liste) {
    var mot = $('fo-mot'), boutons = document.querySelectorAll('#fo-symptomes button'), items = [].slice.call(liste.querySelectorAll('.fo-panne'));
    var ordre = items.slice(), titres = liste.querySelectorAll('.ta-h2'), depart = [].slice.call(liste.children);
    var simple = function (t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\u0153/g, 'oe').replace(/[^a-z0-9]+/g, ' ').trim(); };
    // Le pluriel et l'accord ne doivent pas bloquer la recherche : « fuites » trouve « fuite ».
    var racine = function (m) { return m.length > 4 ? m.replace(/(es|s|x|e)$/, '') : m; };
    var filtrer = function () {
      var mots = simple(mot.value).split(' ').filter(Boolean).map(racine), actif = document.querySelector('#fo-symptomes [aria-pressed=true]');
      var ids = actif ? actif.dataset.ids.split(' ') : null, n = 0, tout = !mots.length && !ids;
      // Un symptôme choisi classe les pannes de la plus fréquente à la moins fréquente.
      depart.forEach(function (el) { liste.appendChild(el); });
      if (ids) ids.forEach(function (id) { ordre.forEach(function (a) { if (a.dataset.id === id) liste.appendChild(a); }); });
      items.forEach(function (a) {
        var ok = (!ids || ids.indexOf(a.dataset.id) >= 0) && mots.every(function (m) { return (' ' + a.dataset.mots).indexOf(' ' + m) >= 0; });
        if (tout && liste.dataset.attend) ok = false;
        a.hidden = !ok; if (ok) n++;
      });
      titres.forEach(function (t) {
        var vu = false; for (var e = t.nextElementSibling; e && !e.classList.contains('ta-h2'); e = e.nextElementSibling) if (!e.hidden) vu = true;
        t.hidden = !vu || !!ids;
      });
      $('fo-nb').textContent = tout ? '' : n + (n > 1 ? ' pannes possibles' : ' panne possible') + (ids && n > 1 ? ', à contrôler dans cet ordre' : '');
      $('fo-rien').hidden = tout || n > 0; if (!n) $('fo-nb').textContent = '';
      try { sessionStorage.setItem('emae_panne' + location.search, JSON.stringify([mot.value, actif ? actif.textContent : ''])); } catch (e) { /* navigation privée */ }
    };
    // Un mot ou un symptôme, pas les deux : sinon la liste se vide sans qu'on comprenne pourquoi.
    mot.addEventListener('input', function () { boutons.forEach(function (x) { x.setAttribute('aria-pressed', 'false'); }); filtrer(); });
    boutons.forEach(function (b) {
      b.addEventListener('click', function () {
        var oui = b.getAttribute('aria-pressed') !== 'true';
        boutons.forEach(function (x) { x.setAttribute('aria-pressed', 'false'); });
        b.setAttribute('aria-pressed', oui ? 'true' : 'false'); mot.value = ''; filtrer();
        if (oui) $('fo-nb').scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    });
    // Retour d'une fiche : la recherche est restée.
    try {
      var g = JSON.parse(sessionStorage.getItem('emae_panne' + location.search) || '[]');
      mot.value = g[0] || ''; boutons.forEach(function (b) { if (g[1] && b.textContent === g[1]) b.setAttribute('aria-pressed', 'true'); });
    } catch (e) { /* navigation privée */ }
    filtrer();
  }

  /* Les deux dessins de la page « Comprendre », l'un sous l'autre, à la largeur du téléphone. */
  var zone = document.querySelector('.fo-images');
  if (zone) fetch(zone.dataset.url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok || r.redirected) throw new Error(); return r.text(); }).then(function (html) {
    var page = new DOMParser().parseFromString(html, 'text/html');
    [].slice.call(page.querySelectorAll('section > div')).filter(function (d) { return d.style.width === '800px' && d.style.height === '600px'; }).forEach(function (d) {
      var cadre = document.createElement('div'), hote = document.createElement('div'); cadre.appendChild(hote); zone.appendChild(cadre);
      d.style.left = '0px'; d.style.top = '0px';
      hote.style.cssText = 'position:absolute;left:0;top:0;width:800px;height:600px;transform-origin:0 0';
      var o = hote.attachShadow({ mode: 'open' }), s = document.createElement('style'), sec = document.createElement('section');
      s.textContent = JSON.parse($('fo-css').textContent) + '\nsection{position:relative;width:800px;height:600px;padding:0;overflow:hidden}';
      sec.appendChild(document.importNode(d, true)); o.append(s, sec);
      new ResizeObserver(function () { var e = cadre.clientWidth / 800; hote.style.transform = 'scale(' + e + ')'; cadre.style.height = 600 * e + 2 + 'px'; }).observe(cadre);
    });
  }).catch(function () { zone.remove(); });
})();
