/* Code postal → villes : dès 2 chiffres (ou 2 lettres d'un nom de ville), une liste déroulante
   propose les communes ; un clic remplit le code postal ET la ville.
   Utilisation : <input data-cp-api="…/dispatcher/api.php" data-cp-city="id-du-champ-ville"> sur le
   champ code postal, et data-cp-postal="id-du-champ-code-postal" sur le champ ville. */
(function () {
  if (window.__emaeCp) return; window.__emaeCp = true;
  var css = document.createElement('style');
  css.textContent = '.cp-wrap{position:relative}.cp-list{position:absolute;left:0;right:0;top:100%;z-index:60;margin:2px 0 0;padding:0;list-style:none;background:#fff;border:1px solid #d6dce5;border-radius:8px;box-shadow:0 8px 24px rgba(16,24,40,.14);max-height:280px;overflow-y:auto}'
    + '.cp-list li{padding:.5rem .75rem;cursor:pointer;font-size:.88rem;color:#17223b;display:flex;gap:.6rem}.cp-list li b{min-width:3.3rem;font-variant-numeric:tabular-nums}'
    + '.cp-list li.on,.cp-list li:hover{background:#fff4ea}.cp-list .cp-none{color:#8c99ad;cursor:default}';
  document.head.appendChild(css);

  function bind(input, role) {
    if (input.dataset.cpBound) return; input.dataset.cpBound = '1';
    var src = document.querySelector('[data-cp-api]');
    var api = input.dataset.cpApi || (src ? src.dataset.cpApi : '');
    if (!api) return;
    var otherId = role === 'cp' ? input.dataset.cpCity : input.dataset.cpPostal;
    var wrap = document.createElement('div'); wrap.className = 'cp-wrap';
    input.parentNode.insertBefore(wrap, input); wrap.appendChild(input);
    var list = document.createElement('ul'); list.className = 'cp-list'; list.hidden = true; list.setAttribute('role', 'listbox');
    wrap.appendChild(list);
    input.setAttribute('autocomplete', 'off'); input.setAttribute('aria-autocomplete', 'list');
    var items = [], cur = -1, timer = null, last = '';

    function close() { list.hidden = true; cur = -1; }
    function pick(it) {
      var cpIn = role === 'cp' ? input : document.getElementById(otherId);
      var cityIn = role === 'cp' ? document.getElementById(otherId) : input;
      if (cpIn) { cpIn.value = it.cp; cpIn.dispatchEvent(new Event('change', { bubbles: true })); }
      if (cityIn) { cityIn.value = it.ville; cityIn.dispatchEvent(new Event('change', { bubbles: true })); }
      last = input.value; close();
    }
    function render() {
      list.innerHTML = '';
      if (!items.length) { var n = document.createElement('li'); n.className = 'cp-none'; n.textContent = 'Aucune commune trouvée.'; list.appendChild(n); list.hidden = false; return; }
      items.forEach(function (it, i) {
        var li = document.createElement('li'); li.setAttribute('role', 'option');
        var b = document.createElement('b'); b.textContent = it.cp; li.appendChild(b);
        li.appendChild(document.createTextNode(it.commune));
        if (i === cur) li.className = 'on';
        li.addEventListener('mousedown', function (e) { e.preventDefault(); pick(it); });
        list.appendChild(li);
      });
      list.hidden = false;
    }
    function search() {
      var q = input.value.trim();
      var ok = role === 'cp' ? /^\d{2,5}$/.test(q) : q.replace(/[^A-Za-zÀ-ÿ]/g, '').length >= 2;
      if (!ok) { close(); return; }
      if (q === last && !list.hidden) return;
      last = q;
      fetch(api + (api.indexOf('?') < 0 ? '?' : '&') + 'action=cp&q=' + encodeURIComponent(q), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (input.value.trim() !== q) return;
          items = Array.isArray(d) ? d : []; cur = items.length ? 0 : -1;
          // Code complet avec une seule commune : rempli directement.
          if (role === 'cp' && q.length === 5 && items.length === 1) { var c = document.getElementById(otherId); if (c && !c.value.trim()) { pick(items[0]); return; } }
          if (document.activeElement === input) render();
        }).catch(close);
    }
    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 150); });
    input.addEventListener('focus', function () { if (input.value.trim()) { last = ''; search(); } });
    input.addEventListener('blur', function () { setTimeout(close, 120); });
    input.addEventListener('keydown', function (e) {
      if (list.hidden || !items.length) return;
      if (e.key === 'ArrowDown') { cur = Math.min(items.length - 1, cur + 1); render(); e.preventDefault(); }
      else if (e.key === 'ArrowUp') { cur = Math.max(0, cur - 1); render(); e.preventDefault(); }
      else if (e.key === 'Enter') { if (cur >= 0) { pick(items[cur]); e.preventDefault(); } }
      else if (e.key === 'Escape') close();
    });
  }
  function init() {
    document.querySelectorAll('input[data-cp-city]').forEach(function (i) { bind(i, 'cp'); });
    document.querySelectorAll('input[data-cp-postal]').forEach(function (i) { bind(i, 'ville'); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
