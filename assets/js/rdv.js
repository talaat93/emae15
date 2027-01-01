/* Page Rendez-vous : bande de jours, créneaux du jour choisi, récapitulatif.
   Sans JavaScript, tous les jours restent affichés à la suite et le formulaire fonctionne. */
(function () {
  var form = document.querySelector('[data-rdv]');
  if (!form) return;
  var strip = form.querySelector('[data-rdv-strip]');
  var recap = form.querySelector('[data-rdv-recap]');
  var err = form.querySelector('[data-rdv-err]');
  var days = [].slice.call(form.querySelectorAll('[data-rdv-day]'));
  var slots = [].slice.call(form.querySelectorAll('input[name="booking"]'));
  if (!days.length) return;

  function open(day) { return day.querySelector('input[name="booking"]:not(:disabled)') !== null; }
  function picked() { return slots.filter(function (s) { return s.checked; })[0]; }

  function show(i) {
    days.forEach(function (d, n) {
      d.hidden = n !== i;
      strip.children[n].setAttribute('aria-pressed', n === i ? 'true' : 'false');
    });
  }

  function sync() {
    var s = picked();
    recap.hidden = !s;
    recap.textContent = s ? s.getAttribute('data-l') : '';
    if (s) err.hidden = true;
  }

  days.forEach(function (d, n) {
    var b = document.createElement('button'), w = document.createElement('span'), j = document.createElement('b');
    b.type = 'button';
    b.className = 'rv-pill' + (open(d) ? '' : ' is-full');
    b.setAttribute('aria-label', d.querySelector('h3').textContent + (open(d) ? '' : ', aucun créneau libre'));
    w.textContent = d.getAttribute('data-w');
    j.textContent = d.getAttribute('data-d');
    b.appendChild(w); b.appendChild(j);
    b.addEventListener('click', function () {
      // Changer de jour annule le créneau d'un autre jour : jamais de choix caché.
      var s = picked();
      if (s && !d.contains(s)) s.checked = false;
      show(n); sync();
    });
    strip.appendChild(b);
  });

  // Un créneau obligatoire dans un jour masqué bloquerait l'envoi sans message : contrôle fait ici.
  slots.forEach(function (s) { s.required = false; s.addEventListener('change', sync); });
  form.addEventListener('submit', function (e) {
    if (picked()) return;
    e.preventDefault();
    err.hidden = false;
    strip.scrollIntoView({ block: 'center' });
  });

  strip.hidden = false;
  // Retour arrière du navigateur : on rouvre le jour déjà choisi, sinon le premier jour libre.
  var s = picked(), first = 0;
  days.some(function (d, n) { if (s ? d.contains(s) : open(d)) { first = n; return true; } return false; });
  show(first);
  sync();
})();
