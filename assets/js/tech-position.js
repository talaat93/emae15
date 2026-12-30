/* Application technicien : envoie la position pendant le trajet (« Je pars » → « Je suis arrivé »).
   Chargé seulement si le technicien partage sa position et qu'un trajet est en cours
   (includes/tech_position.php). Une position au plus toutes les 30 s, page ouverte. */
(function () {
  var cfg = window.EMAE_POSITION;
  if (!cfg || !navigator.geolocation) return;
  var last = 0, watch = null, stopped = false;

  function send(p) {
    if (stopped) return;
    var now = Date.now();
    if (now - last < 30000) return;
    last = now;
    var fd = new FormData();
    fd.append('csrf_token', cfg.csrf);
    fd.append('action', 'position');
    fd.append('lat', p.coords.latitude);
    fd.append('lng', p.coords.longitude);
    fd.append('accuracy', Math.round(p.coords.accuracy || 0));
    fetch(cfg.url, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d && d.stop) stop(); })   // trajet terminé ou partage coupé ailleurs
      .catch(function () { last = 0; });                    // réseau absent : on retentera
  }
  function stop() {
    stopped = true;
    if (watch !== null) navigator.geolocation.clearWatch(watch);
  }
  watch = navigator.geolocation.watchPosition(send, function () {}, { enableHighAccuracy: true, maximumAge: 20000, timeout: 30000 });
  window.emaeStopPosition = stop;
})();
