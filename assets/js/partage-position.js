/*
 * Partage de position avec le bureau (livraison 40), chargé seulement si le technicien a donné son
 * accord : pendant que l'application est ouverte, la position est envoyée au plus toutes les minutes,
 * ou plus tôt après un déplacement de 150 m. Rien n'est envoyé application fermée.
 */
(function () {
  'use strict';
  var cfg = window.TA_CFG || {};
  if (!cfg.posUrl || !cfg.posOn || !navigator.geolocation) return;
  var last = null, lastT = 0, watch = null;
  function km(a, b) {
    var r = Math.PI / 180, dLat = (b.lat - a.lat) * r, dLng = (b.lng - a.lng) * r;
    var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(a.lat * r) * Math.cos(b.lat * r) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
    return 12742 * Math.asin(Math.sqrt(h));
  }
  function send(p) {
    var now = Date.now(), cur = { lat: p.coords.latitude, lng: p.coords.longitude };
    if (last && now - lastT < 60000 && km(last, cur) < 0.15) return;
    last = cur; lastT = now;
    var fd = new FormData();
    fd.append('action', 'update'); fd.append('csrf_token', cfg.csrf);
    fd.append('lat', String(cur.lat)); fd.append('lng', String(cur.lng)); fd.append('acc', String(Math.round(p.coords.accuracy || 0)));
    fetch(cfg.posUrl, { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true }).catch(function () {});
  }
  function start() { if (watch === null) watch = navigator.geolocation.watchPosition(send, function () {}, { enableHighAccuracy: true, maximumAge: 30000, timeout: 20000 }); }
  function stop() { if (watch !== null) { navigator.geolocation.clearWatch(watch); watch = null; } }
  document.addEventListener('visibilitychange', function () { if (document.hidden) stop(); else { lastT = 0; start(); } });
  start();
})();
