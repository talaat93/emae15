/* EMAE Technicien — recherche dans toutes les interventions, pendant la frappe (tech/dashboard.php). */
(function () {
  'use strict';
  var form = document.getElementById('ta-recherche'); if (!form) return;
  var champ = form.elements.q, res = document.getElementById('ta-resultats'), liste = document.getElementById('ta-liste');
  var minuteur = 0, demande = 0;

  function adresse(q) {
    var p = new URLSearchParams();
    if (form.elements.v) p.set('v', form.elements.v.value);
    if (q) p.set('q', q);
    var s = p.toString();
    return form.action.split('?')[0] + (s ? '?' + s : '');
  }
  function chercher() {
    clearTimeout(minuteur);
    var q = champ.value.trim(), n = ++demande;
    // L'adresse garde la recherche : la flèche de retour d'une fiche ramène aux résultats.
    history.replaceState(null, '', adresse(q));
    try { sessionStorage.setItem('pos-liste', JSON.stringify(location.pathname + location.search)); } catch (e) { /* navigation privée */ }
    if (!q) { res.hidden = true; res.innerHTML = ''; liste.hidden = false; return; }
    var u = adresse(q);
    fetch(u + (u.indexOf('?') < 0 ? '?' : '&') + 'fragment=1', { credentials: 'same-origin' })
      .then(function (r) { if (r.redirected) { location.reload(); throw new Error('session'); } if (!r.ok) throw new Error(); return r.text(); })
      .then(function (h) { if (n !== demande) return; res.innerHTML = h; res.hidden = false; liste.hidden = true;
        // Recherche lancée depuis le milieu de la liste : on montre le premier résultat.
        var haut = res.getBoundingClientRect().top + window.scrollY - 130;
        if (window.scrollY > haut) window.scrollTo(0, Math.max(0, haut)); })
      .catch(function () {
        if (n !== demande) return;
        res.innerHTML = '<div class="ta-empty"><b>Recherche impossible</b>Vérifiez la connexion, puis réessayez.</div>'; res.hidden = false; liste.hidden = true;
      });
  }
  champ.addEventListener('input', function () { clearTimeout(minuteur); minuteur = setTimeout(chercher, champ.value.trim() ? 250 : 0); });
  form.addEventListener('submit', function (e) { e.preventDefault(); chercher(); champ.blur(); window.scrollTo(0, 0); });
})();
