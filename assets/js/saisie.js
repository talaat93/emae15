/* Saisie intelligente : suggestions pendant la frappe.
   - Adresse (data-saisie="adresse", data-saisie-cp="id du code postal") : après le numéro, « r » → rue,
     « bd » → boulevard… puis les noms de rue courants et les rues déjà saisies (même ville d'abord).
   - Prénom (data-saisie="prenom") et nom (data-saisie="nom") : liste nationale + noms déjà saisis.
   Données : dispatcher/api.php?action=saisie (chargées une fois, au premier champ utilisé). */
(function () {
  if (window.__emaeSaisie) return; window.__emaeSaisie = true;
  var norm = function (s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); };
  var css = document.createElement('style');
  css.textContent = '.sz-wrap{position:relative}.sz-list{position:absolute;left:0;right:0;top:calc(100% + 3px);z-index:65;margin:0;padding:.3rem;list-style:none;background:rgba(255,255,255,.98);border:1px solid #e5e5ea;border-radius:12px;box-shadow:0 12px 32px rgba(0,0,0,.12);max-height:280px;overflow-y:auto}'
    + '.sz-list li{padding:.45rem .65rem;border-radius:8px;cursor:pointer;font-size:.88rem;color:#1d1d1f}.sz-list li small{color:#8e8e93;margin-left:.4rem}.sz-list li.on,.sz-list li:hover{background:#f2f2f7}';
  document.head.appendChild(css);

  var data = null, loading = null;
  function api() { var src = document.querySelector('[data-saisie-api],[data-cp-api]'); return src ? (src.dataset.saisieApi || src.dataset.cpApi) : ''; }
  function load() {
    if (data) return Promise.resolve(data);
    if (loading) return loading;
    var u = api(); if (!u) return Promise.resolve(null);
    loading = fetch(u + (u.indexOf('?') < 0 ? '?' : '&') + 'action=saisie', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(function (d) { data = d; window.EMAE_SAISIE = d; document.dispatchEvent(new CustomEvent('saisie:ok')); return d; })
      .catch(function () { loading = null; return null; });
    return loading;
  }
  window.emaeSaisieData = load;

  /* Liste déroulante commune. items : [{v: texte inséré, t: texte affiché, s: précision}] */
  function attach(input, compute) {
    if (input.dataset.szBound) return; input.dataset.szBound = '1';
    var wrap = input.parentNode.classList && (input.parentNode.classList.contains('cp-wrap') || input.parentNode.classList.contains('em-wrap')) ? input.parentNode : null;
    if (!wrap) { wrap = document.createElement('div'); wrap.className = 'sz-wrap'; input.parentNode.insertBefore(wrap, input); wrap.appendChild(input); }
    else wrap.classList.add('sz-wrap');
    var list = document.createElement('ul'); list.className = 'sz-list'; list.hidden = true; list.setAttribute('role', 'listbox'); wrap.appendChild(list);
    input.setAttribute('autocomplete', 'off');
    var items = [], cur = -1;
    function close() { list.hidden = true; cur = -1; }
    function render() {
      list.innerHTML = '';
      items.forEach(function (it, i) {
        var li = document.createElement('li'); li.setAttribute('role', 'option'); li.textContent = it.t || it.v;
        if (it.s) { var s = document.createElement('small'); s.textContent = it.s; li.appendChild(s); }
        if (i === cur) li.className = 'on';
        li.addEventListener('mousedown', function (e) { e.preventDefault(); pick(it); });
        list.appendChild(li);
      });
      list.hidden = !items.length;
    }
    function pick(it) {
      input.value = it.v; close();
      input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true }));
      if (it.again) setTimeout(update, 0); else input.focus();
    }
    function update() {
      load().then(function (d) {
        if (!d || document.activeElement !== input) return;
        items = (compute(input.value, d) || []).slice(0, 8); cur = items.length ? 0 : -1; render();
      });
    }
    input.addEventListener('input', update);
    input.addEventListener('focus', function () { load(); });
    input.addEventListener('blur', function () { setTimeout(close, 120); });
    input.addEventListener('keydown', function (e) {
      if (list.hidden || !items.length) return;
      if (e.key === 'ArrowDown') { cur = Math.min(items.length - 1, cur + 1); render(); e.preventDefault(); }
      else if (e.key === 'ArrowUp') { cur = Math.max(0, cur - 1); render(); e.preventDefault(); }
      else if ((e.key === 'Enter' || e.key === 'Tab') && cur >= 0) { pick(items[cur]); e.preventDefault(); }
      else if (e.key === 'Escape') close();
    });
  }

  /* Adresse */
  function adresse(input) {
    attach(input, function (val, d) {
      var m = val.match(/^(\s*\d+\s*(?:bis|ter|quater|[a-d])?\s*,?\s+)(.*)$/i);
      var num = m ? m[1].replace(/\s+$/, '') + ' ' : '', rest = m ? m[2] : val;
      var r = norm(rest);
      if (!r) return [];
      var words = rest.trim().split(/\s+/);
      var cpEl = document.getElementById(input.dataset.saisieCp || ''), cp = cpEl ? cpEl.value.replace(/\D/g, '') : '';
      // 1. Type de voie (un seul mot commencé) : « r » → rue, « bd » → boulevard.
      if (words.length === 1 && !/\s$/.test(rest)) {
        var vs = d.voies.filter(function (v) { var l = norm(v.l); return l.indexOf(r) === 0 || v.a.some(function (a) { return norm(a) === r || norm(a).indexOf(r) === 0; }); });
        // Rue déjà saisie qui commence pareil (sans type tapé) : proposée aussi.
        var out = vs.map(function (v) { return { v: num + v.l + ' ', t: num + v.l, again: true }; });
        if (out.length) return out;
      }
      // 2. Type de voie connu + début du nom : rues apprises (même ville d'abord) puis rues courantes.
      var voie = null;
      d.voies.some(function (v) {
        var cands = [v.l].concat(v.a);
        for (var i = 0; i < cands.length; i++) { var c = norm(cands[i]); if (norm(words[0]) === c) { voie = v.l; return true; } }
        return false;
      });
      var tail = voie ? norm(words.slice(1).join(' ')) : r;
      var res = [], seen = {};
      function add(full, s) { var k = norm(full); if (seen[k]) return; seen[k] = 1; res.push({ v: num + full, t: num + full, s: s }); }
      function hit(name) { var n = norm(name); if (!tail) return true; return n.indexOf(tail) === 0 || (' ' + n).indexOf(' ' + tail) >= 0; }
      var appris = (d.appris && d.appris.appris_rue) || [];
      [true, false].forEach(function (same) {
        appris.forEach(function (a) {
          if ((a.c === cp) !== same || (same && !cp)) return;
          var lab = a.l, ln = norm(lab);
          if (voie && ln.indexOf(norm(voie) + ' ') !== 0) return;
          var namePart = voie ? lab.slice(voie.length + 1) : lab;
          if (hit(namePart)) add(lab, same ? 'déjà saisie ici' : 'déjà saisie');
        });
      });
      if (voie && (tail || /\s$/.test(rest))) d.rues.forEach(function (n) { if (hit(n)) add(voie + ' ' + n); });
      return res;
    });
  }

  /* Prénom / nom */
  function nom(input, kind) {
    attach(input, function (val, d) {
      var q = norm(val); if (q.length < 1) return [];
      var appris = ((d.appris && d.appris['appris_' + kind]) || []).map(function (a) { return a.l; });
      var base = kind === 'prenom' ? d.prenoms : d.noms, out = [], seen = {};
      appris.concat(base).forEach(function (n) {
        if (out.length >= 8) return;
        var k = norm(n); if (seen[k] || k === q) return;
        if (k.indexOf(q) === 0) { seen[k] = 1; out.push({ v: n }); }
      });
      return out;
    });
  }

  function init(root) {
    (root || document).querySelectorAll('input[data-saisie="adresse"]').forEach(adresse);
    (root || document).querySelectorAll('input[data-saisie="prenom"]').forEach(function (i) { nom(i, 'prenom'); });
    (root || document).querySelectorAll('input[data-saisie="nom"]').forEach(function (i) { nom(i, 'nom'); });
  }
  window.emaeSaisieInit = init;
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { init(); }); else init();
})();
