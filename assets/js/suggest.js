/* Barre de suggestions pendant l'écriture : sous une zone de texte, propose les phrases de la base
   qui correspondent au morceau en cours (depuis le dernier retour à la ligne ou la dernière
   virgule). Un clic, ou la touche Tab, remplace ce morceau par la phrase choisie.
   Utilisation : emaeSuggest(zoneDeTexte, function () { return [phrases…]; }). */
(function () {
  if (window.emaeSuggest) return;
  var css = document.createElement('style');
  css.textContent = '.sg-bar{display:flex;flex-wrap:wrap;gap:.35rem;margin:.35rem 0 .2rem}.sg-bar[hidden]{display:none}'
    + '.sg-bar .sg-k{font-size:.74rem;color:#5a6a82;align-self:center;margin-right:.1rem}'
    + '.sg-bar button{border:1px solid rgba(240,123,29,.4);background:#fff7f0;color:#17223b;border-radius:99px;padding:.25rem .7rem;font-size:.82rem;cursor:pointer;text-align:left}'
    + '.sg-bar button:first-of-type{border-color:#F07B1D;font-weight:600}.sg-bar button:hover{background:#ffe9d6}';
  document.head.appendChild(css);
  var norm = function (s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); };

  window.emaeSuggest = function (area, source, opts) {
    opts = opts || {};
    var max = opts.max || 6;
    var bar = document.createElement('div'); bar.className = 'sg-bar'; bar.hidden = true; bar.setAttribute('aria-live', 'polite');
    area.insertAdjacentElement('afterend', bar);
    var shown = [], skip = false;

    function fragment() {
      var pos = area.selectionStart == null ? area.value.length : area.selectionStart;
      var before = area.value.slice(0, pos);
      var start = Math.max(before.lastIndexOf('\n'), before.lastIndexOf(','), before.lastIndexOf(';')) + 1;
      return { start: start, end: pos, text: before.slice(start) };
    }
    function update() {
      if (skip) { skip = false; return; }
      var f = fragment(), q = norm(f.text);
      if (q.length < 2) { bar.hidden = true; shown = []; return; }
      var words = q.split(' '), have = norm(area.value);
      var scored = [];
      (source() || []).forEach(function (p, i) {
        var n = norm(p);
        if (!n || n === q) return;
        var ok = words.every(function (w) { return (' ' + n).indexOf(' ' + w) !== -1; });
        if (!ok) return;
        // Déjà écrite dans la zone : inutile de la reproposer.
        if (have.indexOf(n) !== -1) return;
        scored.push({ p: p, s: (n.indexOf(q) === 0 ? 0 : 1) * 10000 + i });
      });
      scored.sort(function (a, b) { return a.s - b.s; });
      shown = scored.slice(0, max).map(function (x) { return x.p; });
      bar.innerHTML = '';
      if (!shown.length) { bar.hidden = true; return; }
      var k = document.createElement('span'); k.className = 'sg-k'; k.textContent = 'Suggestions :'; bar.appendChild(k);
      shown.forEach(function (p) {
        var b = document.createElement('button'); b.type = 'button'; b.textContent = p;
        b.addEventListener('mousedown', function (e) { e.preventDefault(); apply(p); });
        bar.appendChild(b);
      });
      bar.hidden = false;
    }
    function apply(p) {
      var f = fragment();
      var lead = f.text.match(/^\s*/)[0] || (f.start > 0 && area.value.charAt(f.start - 1) !== '\n' ? ' ' : '');
      var after = area.value.slice(f.end);
      // Après une virgule (même ligne) : minuscule au début, sauf sigle (« PAC », « VMC »).
      if (f.start > 0 && area.value.charAt(f.start - 1) !== '\n' && !/^[A-ZÀ-Ý]{2}/.test(p)) p = p.charAt(0).toLowerCase() + p.slice(1);
      area.value = area.value.slice(0, f.start) + lead + p + after;
      var caret = f.start + lead.length + p.length;
      area.focus(); area.setSelectionRange(caret, caret);
      bar.hidden = true; shown = []; skip = true;
      area.dispatchEvent(new Event('input', { bubbles: true }));
    }
    area.addEventListener('input', update);
    area.addEventListener('click', update);
    area.addEventListener('keydown', function (e) {
      if (e.key === 'Tab' && !bar.hidden && shown.length) { e.preventDefault(); apply(shown[0]); }
      else if (e.key === 'Escape') bar.hidden = true;
    });
    area.addEventListener('blur', function () { setTimeout(function () { bar.hidden = true; }, 150); });
    return { refresh: update };
  };
})();
