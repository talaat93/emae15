/* EMAE — Listes déroulantes avec recherche (remplacent les bulles de phrases toutes prêtes).
 *
 * <div class="ta-pick" data-target="id-du-champ" data-mode="ajout|remplace" data-options='[...]'>
 * On tape quelques lettres (sans tenir compte des accents ni des majuscules), les phrases qui
 * contiennent tous les mots s'affichent ; un appui (ou Entrée) choisit. « ajout » ajoute la phrase
 * à la fin du champ, « remplace » remplace son contenu. Rien n'est envoyé au serveur.
 */
(function () {
  'use strict';
  var norm = function (s) { return (s || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim(); };
  document.querySelectorAll('.ta-pick').forEach(function (box) {
    var cible = document.getElementById(box.getAttribute('data-target'));
    var mode = box.getAttribute('data-mode') || 'ajout';
    var options = [];
    try { options = JSON.parse(box.getAttribute('data-options') || '[]'); } catch (e) {}
    var input = box.querySelector('.ta-pick-in'), ul = box.querySelector('.ta-pick-list');
    if (!cible || !input || !ul || !options.length) return;
    var actif = -1, vus = [];
    function fermer() { ul.hidden = true; input.setAttribute('aria-expanded', 'false'); actif = -1; }
    function afficher() {
      var mots = norm(input.value).split(' ').filter(Boolean);
      vus = options.filter(function (o) { var n = norm(o); return mots.every(function (m) { return n.indexOf(m) >= 0; }); }).slice(0, 40);
      ul.innerHTML = '';
      if (!vus.length) {
        var li = document.createElement('li'); li.className = 'vide'; li.textContent = 'Aucune phrase : écrivez directement dans le champ.'; ul.appendChild(li);
      }
      vus.forEach(function (o, i) {
        var li = document.createElement('li'); li.setAttribute('role', 'option'); li.textContent = o;
        if (i === actif) li.className = 'on';
        li.addEventListener('mousedown', function (ev) { ev.preventDefault(); choisir(o); });
        ul.appendChild(li);
      });
      ul.hidden = false; input.setAttribute('aria-expanded', 'true');
    }
    function choisir(o) {
      if (mode === 'remplace') cible.value = o;
      else if (cible.value.indexOf(o) < 0) cible.value = cible.value.trim() ? cible.value.replace(/\s+$/, '') + ' ' + o : o;
      cible.dispatchEvent(new Event('input', { bubbles: true }));
      input.value = ''; fermer();
      input.placeholder = mode === 'remplace' ? 'Choisi : ' + o : 'Ajouté ✓ — tapez pour une autre phrase…';
    }
    input.addEventListener('focus', afficher);
    input.addEventListener('input', function () { actif = -1; afficher(); });
    input.addEventListener('blur', function () { setTimeout(fermer, 120); });
    input.addEventListener('keydown', function (ev) {
      if (ul.hidden && (ev.key === 'ArrowDown' || ev.key === 'Enter')) { afficher(); }
      if (ev.key === 'ArrowDown') { actif = Math.min(actif + 1, vus.length - 1); afficher(); ev.preventDefault(); }
      else if (ev.key === 'ArrowUp') { actif = Math.max(actif - 1, 0); afficher(); ev.preventDefault(); }
      else if (ev.key === 'Enter') { ev.preventDefault(); if (vus.length) choisir(vus[actif >= 0 ? actif : 0]); }
      else if (ev.key === 'Escape') { fermer(); }
    });
  });
})();
