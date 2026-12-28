/* EMAE Technicien — garder sa place.
 *
 * En revenant sur une page (flèche de retour, bouton du téléphone, onglet, enregistrement),
 * on retrouve l'endroit quitté au lieu du haut de la page. La fiche ouverte sert de repère :
 * même si la liste a changé entre-temps, elle revient sous les yeux, brièvement entourée.
 * Rien ne sort du téléphone, et tout s'efface à la fermeture de l'application.
 *
 * <body data-position="liste">  retrouve sa place à chaque ouverture (listes d'interventions)
 * <body data-position="haut">   s'ouvre toujours en haut (note d'un quiz)
 */
(function () {
  'use strict';
  var cle = function (u) { return 'pos:' + u; };
  var lire = function (k) { try { return JSON.parse(sessionStorage.getItem(k)); } catch (e) { return null; } };
  var ecrire = function (k, v) { try { sessionStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* navigation privée */ } };
  var ici = function () { return location.pathname + location.search; };
  var LISTE = /\/tech\/dashboard\.php$/;
  try { history.scrollRestoration = 'manual'; } catch (e) { /* ancien navigateur */ }

  var repere = null, pret = false, minuteur = 0;
  function noter() {
    if (!pret) return;
    var f = document.querySelector('.emae-filtre input');
    ecrire(cle(ici()), { y: Math.round(window.scrollY), a: repere, f: f ? f.value : '' });
  }

  // Lien touché : son adresse et sa hauteur à l'écran, pour le retrouver au retour.
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a) return;
    if (a.closest('.ta-nav')) {
      // Onglet déjà ouvert : on remonte en haut, comme dans les autres applications.
      if (a.classList.contains('on')) { pret = false; sessionStorage.removeItem(cle(new URL(a.href).pathname + new URL(a.href).search)); }
      return;
    }
    if (a.getAttribute('aria-label') && /^Retour/.test(a.getAttribute('aria-label'))) {
      var but = new URL(a.href, location.href), liste = lire('pos-liste');
      // Depuis une intervention, on revient à la liste d'où l'on vient (onglet et recherche compris).
      if (LISTE.test(but.pathname) && liste) { a.href = liste; }
      ecrire('pos-retour', 1);
      return;
    }
    if (a.target === '_blank' || /^(tel|mailto|sms):/.test(a.protocol)) return;
    repere = { h: a.getAttribute('href').split('#')[0], t: Math.round(a.getBoundingClientRect().top) };
  }, true);

  // Bouton d'une carte (« Je pars »…) : la carte reste le repère après l'enregistrement.
  document.addEventListener('submit', function (e) {
    var carte = e.target.closest('.ta-job'), a = carte && carte.querySelector('a[href]');
    if (a) repere = { h: a.getAttribute('href').split('#')[0], t: Math.round(a.getBoundingClientRect().top) };
  }, true);

  window.addEventListener('scroll', function () {
    if (!minuteur) minuteur = setTimeout(function () { minuteur = 0; noter(); }, 200);
  }, { passive: true });
  window.addEventListener('pagehide', function () { noter(); ecrire('pos-avant', ici()); });

  function reprendre() {
    var mode = document.body.dataset.position || '', p = lire(cle(ici()));
    var retour = lire('pos-retour'), avant = lire('pos-avant');
    try { sessionStorage.removeItem('pos-retour'); } catch (e) { /* rien */ }
    if (LISTE.test(location.pathname)) ecrire('pos-liste', ici());
    var nav = (performance.getEntriesByType && performance.getEntriesByType('navigation')[0]) || {};
    var revenir = mode !== 'haut' && !location.hash && p
      && (mode === 'liste' || retour || nav.type === 'back_forward' || nav.type === 'reload' || avant === ici());
    if (!revenir) { pret = true; return; }

    var champ = document.querySelector('.emae-filtre input');
    if (champ && p.f) { champ.value = p.f; champ.dispatchEvent(new Event('input')); }
    var bouge = false, placer = function () {
      if (bouge) return;
      var y = p.y, el = null;
      if (p.a) document.querySelectorAll('a[href]').forEach(function (a) { if (!el && a.getAttribute('href').split('#')[0] === p.a.h && a.offsetParent) el = a; });
      if (el && !el.closest('.ta-nav, .ta-top')) y = el.getBoundingClientRect().top + window.scrollY - p.a.t;
      window.scrollTo(0, Math.max(0, y));
      return el;
    };
    var el = placer();
    ['touchstart', 'wheel', 'keydown'].forEach(function (t) { window.addEventListener(t, function () { bouge = true; }, { once: true, passive: true }); });
    window.addEventListener('load', placer, { once: true });   // images et polices chargées
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(placer);
    pret = true;

    var bloc = el && (el.closest('.ta-job, .sav-item, .fo-item, .fo-case') || el);
    if (bloc && window.scrollY > 0) { bloc.classList.add('ta-repere'); setTimeout(function () { bloc.classList.remove('ta-repere'); }, 1800); }
    // Le message (« Enregistré »…) est en haut de page : il suit le technicien.
    if (window.scrollY > 40) document.querySelectorAll('.ta-flash.ok, .ta-flash.err').forEach(function (m, i) {
      if (i || !m.previousElementSibling && !m.nextElementSibling) return;
      m.classList.add('ta-flash-suit'); m.setAttribute('role', 'status');
      m.addEventListener('click', function () { m.remove(); });
      if (m.classList.contains('ok')) setTimeout(function () { m.classList.remove('ta-flash-suit'); placer(); }, 5000);
    });
  }
  // Retour instantané du navigateur : la page est déjà à sa place.
  window.addEventListener('pageshow', function (e) { if (e.persisted) { try { sessionStorage.removeItem('pos-retour'); } catch (x) { /* rien */ } } });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', reprendre); else reprendre();
})();
