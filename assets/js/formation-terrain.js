/* Formation : liste d'entretien et exercices de dépannage (includes/formation_vues.php). */
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };

  /* Liste d'entretien : cochée sur ce téléphone seulement. */
  var zone = $('fo-entretien');
  if (zone) {
    var CLE = zone.dataset.cle || 'emae_entretien2', etat = { n: [], co: '' };
    try { etat = Object.assign(etat, JSON.parse(localStorage.getItem(CLE) || '{}')); } catch (e) { /* navigation privée */ }
    var cases = zone.querySelectorAll('input[type=checkbox]'), co = $('fo-co'), avis = $('fo-co-avis');
    var montrer = function () {
      var faits = zone.querySelectorAll('input[type=checkbox]:checked').length;
      $('fo-avance').textContent = faits + ' points cochés sur ' + cases.length + '.';
      if (!co) return;
      var v = co.value === '' ? NaN : +co.value;
      avis.hidden = !(v >= 0);
      avis.className = 'fo-co-avis ' + (v >= 50 ? 'danger' : v >= 10 ? 'alerte' : 'ok');
      avis.textContent = v >= 50 ? 'Danger grave et immédiat. La chaudière reste à l\'arrêt. Aérez, faites sortir les personnes et prévenez le bureau.'
        : v >= 10 ? 'Situation anormale. Informez le client : le tirage et la ventilation doivent être examinés. Prévenez le bureau.'
        : 'Situation normale. Notez la valeur sur l\'attestation.';
    };
    var garder = function () {
      etat.n = []; cases.forEach(function (c) { if (c.checked) etat.n.push(+c.dataset.n); }); if (co) etat.co = co.value;
      try { localStorage.setItem(CLE, JSON.stringify(etat)); } catch (e) { /* navigation privée */ }
      montrer();
    };
    cases.forEach(function (c) { c.checked = etat.n.indexOf(+c.dataset.n) >= 0; });
    if (co) co.value = etat.co;
    montrer();
    zone.addEventListener('input', garder);
    $('fo-vider').addEventListener('click', function () {
      if (!confirm('Effacer cette liste et en commencer une nouvelle ?')) return;
      cases.forEach(function (c) { c.checked = false; }); if (co) co.value = ''; garder(); window.scrollTo(0, 0);
    });
  }

  /* Exercice : une décision à la fois ; un mauvais choix montre où il mène. */
  var ex = $('fo-exercice');
  if (ex) {
    var cfg = JSON.parse($('fo-ex-cfg').textContent), ratees = 0;
    var etape = function (i) {
      if (i === cfg.qs.length) {
        $('fo-bilan').textContent = ratees === 0 ? 'Cas résolu sans erreur' : 'Cas résolu, ' + ratees + (ratees > 1 ? ' décisions à revoir' : ' décision à revoir');
        $('fo-fin').hidden = false; $('fo-fin').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        var d = new FormData(); d.append('suivi', 'exercice'); d.append('x', cfg.x); d.append('erreurs', ratees); d.append('csrf_token', cfg.csrf);
        fetch(cfg.url, { method: 'POST', body: d, credentials: 'same-origin', keepalive: true }).catch(function () {});
        return;
      }
      var q = cfg.qs[i], rate = false, bloc = document.createElement('div');
      bloc.className = 'fo-question';
      var t = document.createElement('p'); t.className = 'fo-q'; t.textContent = (i + 1) + '. ' + q.q; bloc.appendChild(t);
      q.c.forEach(function (c) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'fo-choix'; b.textContent = c.t;
        b.addEventListener('click', function () {
          var r = document.createElement('p'); r.className = 'fo-suite-choix ' + (c.ok ? 'ok' : 'non'); r.textContent = c.r;
          b.after(r); b.disabled = true; b.classList.add(c.ok ? 'ok' : 'non');
          if (!c.ok) { if (!rate) { rate = true; ratees++; } return; }
          bloc.querySelectorAll('button').forEach(function (x) { x.disabled = true; });
          etape(i + 1);
        });
        bloc.appendChild(b);
      });
      ex.appendChild(bloc);
      if (i > 0) bloc.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };
    etape(0);
  }
})();
