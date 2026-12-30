/* EMAE Technicien — mode hors connexion : envois gardés sur le téléphone.
 *
 * Sans réseau, le rapport (photos et signatures comprises), « Je pars », « Arrivé » et les autres
 * boutons de l'application sont gardés sur le téléphone (IndexedDB), dans l'ordre, avec l'heure
 * réelle de l'action (offline_at). Ils partent tout seuls dès que le réseau revient (ou à la
 * prochaine ouverture de l'application). Un bandeau indique ce qui attend.
 * Avec du réseau, la liste de la journée enregistre aussi les fiches du jour pour les lire hors connexion.
 */
(function () {
  var cfg = window.TA_CFG || {};
  var DB = 'ta-offline', STORE = 'queue', db = null;

  function open() {
    if (db) return Promise.resolve(db);
    return new Promise(function (res, rej) {
      if (!window.indexedDB) return rej(new Error('indexedDB'));
      var r = indexedDB.open(DB, 1);
      r.onupgradeneeded = function () { r.result.createObjectStore(STORE, { keyPath: 'id', autoIncrement: true }); };
      r.onsuccess = function () { db = r.result; res(db); };
      r.onerror = function () { rej(r.error); };
    });
  }
  function tx(mode, fn) {
    return open().then(function (d) {
      return new Promise(function (res, rej) {
        var t = d.transaction(STORE, mode), s = t.objectStore(STORE), out = fn(s);
        t.oncomplete = function () { res(out && out.result !== undefined ? out.result : out); };
        t.onerror = function () { rej(t.error); };
      });
    });
  }
  function all() { return tx('readonly', function (s) { return s.getAll(); }); }

  /** Garde un envoi. entries : FormData. label : ce que voit le technicien. */
  function queue(url, fd, label) {
    var entries = [];
    fd.forEach(function (v, k) { entries.push([k, v, v instanceof File ? v.name : null]); });
    entries.push(['offline_at', String(Date.now()), null]);
    return tx('readwrite', function (s) { return s.add({ url: url, entries: entries, label: label || 'Envoi', at: Date.now() }); })
      .then(function () { banner(); return true; });
  }

  var replaying = false;
  function replay() {
    if (replaying || navigator.onLine === false) return Promise.resolve();
    replaying = true;
    return all().then(function (items) {
      items.sort(function (a, b) { return a.id - b.id; });
      var chain = Promise.resolve(), sent = 0, blocked = '';
      items.forEach(function (it) {
        chain = chain.then(function () {
          if (blocked) return;
          var fd = new FormData();
          it.entries.forEach(function (e) {
            // Jeton de la session en cours (la page a pu être rechargée depuis).
            if (e[0] === 'csrf_token' && cfg.csrf) fd.append(e[0], cfg.csrf);
            else if (e[2] !== null || e[1] instanceof Blob) fd.append(e[0], e[1], e[2] || 'photo.jpg');
            else fd.append(e[0], e[1]);
          });
          return fetch(it.url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' }, redirect: 'follow' })
            .then(function (r) {
              if (r.status === 401 || r.status === 419 || /\/login\.php/.test(r.url)) { blocked = 'login'; return; }
              if (r.status >= 500) { blocked = 'serveur'; return; }
              // Envoi accepté (ou refusé définitivement : intervention close…) : retiré de la file.
              sent++;
              return tx('readwrite', function (s) { s.delete(it.id); });
            })
            .catch(function () { blocked = 'reseau'; });
        });
      });
      return chain.then(function () {
        replaying = false; banner(blocked);
        if (sent && !blocked) {
          flash(sent > 1 ? sent + ' envois gardés sont partis.' : 'L\'envoi gardé est parti.');
          // La page affichée est peut-être en retard sur ce qui vient d'être envoyé.
          if (document.body.dataset.taReloadAfterSync !== '0') setTimeout(function () { location.reload(); }, 900);
        }
      });
    }).catch(function () { replaying = false; });
  }

  // Bandeau : hors connexion / envois en attente.
  var bar = null;
  function ensureBar() {
    if (bar) return bar;
    bar = document.createElement('div');
    bar.id = 'ta-offline';
    bar.style.cssText = 'position:fixed;left:.6rem;right:.6rem;top:calc(env(safe-area-inset-top,0px) + .5rem);z-index:9999;border-radius:12px;padding:.6rem .8rem;font:600 .86rem/1.35 system-ui,sans-serif;box-shadow:0 6px 24px rgba(0,0,0,.18);display:none';
    document.body.appendChild(bar);
    return bar;
  }
  function flash(t) {
    var b = ensureBar(); b.style.display = 'block'; b.style.background = '#dcfce7'; b.style.color = '#14532d'; b.textContent = '✓ ' + t;
    setTimeout(function () { banner(); }, 3500);
  }
  function banner(blocked) {
    all().then(function (items) {
      var b = ensureBar(), off = navigator.onLine === false, n = items.length;
      if (!off && !n) { b.style.display = 'none'; return; }
      b.style.display = 'block';
      b.style.background = off ? '#1f2937' : '#fef3c7'; b.style.color = off ? '#fff' : '#78350f';
      var t = off ? '📴 Hors connexion — vous pouvez continuer : ' + (n ? n + ' envoi' + (n > 1 ? 's' : '') + ' gardé' + (n > 1 ? 's' : '') + ' sur le téléphone.' : 'ce qui est envoyé sera gardé et partira au retour du réseau.')
        : (blocked === 'login' ? '⚠ ' + n + ' envoi(s) gardé(s) : reconnectez-vous pour les envoyer.'
          : '⏳ ' + n + ' envoi' + (n > 1 ? 's' : '') + ' en attente (' + items.map(function (i) { return i.label; }).slice(0, 2).join(', ') + ')… ');
      b.innerHTML = '';
      b.appendChild(document.createTextNode(t));
      if (!off && n && blocked !== 'login') {
        var a = document.createElement('button'); a.type = 'button'; a.textContent = 'Envoyer';
        a.style.cssText = 'margin-left:.4rem;border:0;border-radius:999px;padding:.2rem .7rem;font-weight:700;background:#92400e;color:#fff';
        a.onclick = function () { replay(); }; b.appendChild(a);
      }
    }).catch(function () {});
  }

  // Boutons classiques (« Je pars », « Arrivé », accepter…) : sans réseau, l'action est gardée.
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (navigator.onLine !== false || !f || (f.method || '').toLowerCase() !== 'post' || f.dataset.noOffline !== undefined) return;
    e.preventDefault();
    var fd = new FormData(f);
    if (e.submitter && e.submitter.name) fd.append(e.submitter.name, e.submitter.value);
    var label = (e.submitter && e.submitter.textContent.trim()) || 'Action';
    queue(f.getAttribute('action') || location.pathname + location.search, fd, label.slice(0, 40)).then(function () {
      alert('Pas de réseau : « ' + label + ' » est gardé sur le téléphone avec l\'heure de maintenant. Il partira tout seul au retour du réseau.');
    }, function () { alert('Pas de réseau, et ce téléphone ne permet pas de garder l\'envoi. Réessayez avec du réseau.'); });
  }, true);

  // Liste de la journée : les fiches du jour sont enregistrées pour être lues sans réseau.
  function prefetch() {
    if (navigator.onLine === false || !navigator.serviceWorker || !navigator.serviceWorker.controller) return;
    var seen = {}, links = [];
    document.querySelectorAll('a[href*="disp_intervention.php?id="]').forEach(function (a) {
      var u = new URL(a.href, location.href); var k = u.pathname + u.search;
      if (!seen[k] && links.length < 12) { seen[k] = 1; links.push(u.href); }
    });
    links.reduce(function (p, u) {
      return p.then(function () { return fetch(u, { credentials: 'same-origin', headers: { 'X-TA-Prefetch': '1' } }).catch(function () {}); });
    }, Promise.resolve());
  }

  window.taOffline = { queue: queue, replay: replay, banner: banner };
  window.addEventListener('online', function () { banner(); replay(); });
  window.addEventListener('offline', function () { banner(); });
  function start() {
    banner();
    replay();
    if (/\/tech\/(dashboard|index)\.php/.test(location.pathname) || /\/tech\/$/.test(location.pathname)) setTimeout(prefetch, 2500);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
