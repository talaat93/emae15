/* EMAE Technicien — service worker : notifications push et mode hors connexion.
 *
 * Hors connexion :
 *  - pages de l'application (journée, fiches d'intervention, SAV, stock) : réseau d'abord ;
 *    sans réseau (ou réseau trop lent), la dernière version enregistrée sur le téléphone ;
 *  - feuilles de style, scripts, images : la version enregistrée tout de suite, mise à jour en fond ;
 *  - les envois (rapport, « Je pars », « Arrivé »…) gardés sans réseau sont dans assets/js/tech-offline.js.
 * Les pages enregistrées sont effacées à la déconnexion (page de connexion).
 */
var PAGES = 'ta-pages-v1', ASSETS = 'ta-assets-v1';
var PAGE_RE = /\/tech\/(dashboard|disp_intervention|intervention|index|sav|stock|depenses|formation)\.php/;

self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) { return /^ta-/.test(k) && k !== PAGES && k !== ASSETS; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});

function timeout(ms) { return new Promise(function (_, rej) { setTimeout(function () { rej(new Error('lent')); }, ms); }); }

function offlinePage() {
  return new Response('<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
    + '<title>Hors connexion</title></head><body style="font-family:system-ui,sans-serif;background:#f4f6fb;color:#16243f;padding:2rem 1.2rem;text-align:center">'
    + '<h1 style="font-size:1.25rem">Pas de réseau</h1><p>Cette page n\'a pas encore été ouverte sur ce téléphone.</p>'
    + '<p>Les fiches de la journée sont disponibles hors connexion une fois la liste ouverte avec du réseau.</p>'
    + '<p><a href="./dashboard.php" style="color:#1d4ed8">Ma journée</a></p></body></html>', { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

self.addEventListener('fetch', function (event) {
  var req = event.request;
  if (req.method !== 'GET') return;
  var url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Pages : réseau d'abord (8 s au plus), copie enregistrée sinon.
  if (PAGE_RE.test(url.pathname) && (req.mode === 'navigate' || req.headers.get('X-TA-Prefetch'))) {
    event.respondWith(
      Promise.race([fetch(req), timeout(8000)]).then(function (res) {
        // Seules les vraies pages (pas une redirection vers la connexion) sont gardées.
        if (res.ok && !res.redirected && (res.headers.get('Content-Type') || '').indexOf('text/html') > -1) {
          var copy = res.clone();
          caches.open(PAGES).then(function (c) { c.put(url.pathname + url.search, copy); });
        }
        return res;
      }).catch(function () {
        return caches.open(PAGES).then(function (c) { return c.match(url.pathname + url.search); }).then(function (hit) {
          return hit || (req.mode === 'navigate' ? offlinePage() : Response.error());
        });
      })
    );
    return;
  }

  // Fichiers du site (styles, scripts, images, polices) : copie enregistrée, mise à jour en fond.
  if (/\/assets\/(css|js|img|fonts)\//.test(url.pathname)) {
    event.respondWith(caches.open(ASSETS).then(function (c) {
      return c.match(req).then(function (hit) {
        var net = fetch(req).then(function (res) { if (res.ok) c.put(req, res.clone()); return res; }).catch(function () { return hit; });
        return hit || net;
      });
    }));
  }
});

// Déconnexion : pages enregistrées effacées (message envoyé par la page de connexion).
self.addEventListener('message', function (e) {
  if (e.data === 'ta-clear-pages') caches.delete(PAGES);
});

self.addEventListener('push', function (event) {
  var data = {};
  try { data = event.data ? event.data.json() : {}; } catch (e) { data = { body: event.data ? event.data.text() : '' }; }
  var title = data.title || 'EMAE';
  event.waitUntil(self.registration.showNotification(title, {
    body: data.body || '',
    tag: data.tag || undefined,
    renotify: !!data.tag,
    icon: '../assets/img/icon-192.png',
    badge: '../assets/img/badge-96.png',
    data: { url: data.url || './dashboard.php' },
    vibrate: [120, 60, 120]
  }));
});

self.addEventListener('notificationclick', function (event) {
  event.notification.close();
  var url = (event.notification.data && event.notification.data.url) || './dashboard.php';
  event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (list) {
    for (var i = 0; i < list.length; i++) {
      if ('focus' in list[i]) { list[i].navigate(url); return list[i].focus(); }
    }
    return self.clients.openWindow(url);
  }));
});
