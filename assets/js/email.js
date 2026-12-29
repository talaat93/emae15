/* Champs e-mail : dès le « @ », liste des adresses courantes (gmail.com, hotmail.fr, orange.fr…)
   qui se réduit au fil de la frappe ; un clic, Tab ou Entrée complète l'adresse. Une faute de
   frappe connue (« gmial.com », « gmail.fr ») propose la correction.
   S'applique à tous les input[type=email], sauf les identifiants de connexion
   (autocomplete="username") et ceux marqués data-no-email-aide. */
(function () {
  if (window.__emaeEmail) return; window.__emaeEmail = true;
  var DOMAINES = ['gmail.com', 'hotmail.fr', 'hotmail.com', 'outlook.fr', 'outlook.com', 'live.fr', 'yahoo.fr', 'yahoo.com',
    'orange.fr', 'wanadoo.fr', 'free.fr', 'sfr.fr', 'neuf.fr', 'bbox.fr', 'laposte.net', 'icloud.com', 'me.com', 'aol.com',
    'gmx.fr', 'protonmail.com'];
  // Fautes fréquentes → bonne adresse.
  var FAUTES = {
    'gmail.fr': 'gmail.com', 'gmial.com': 'gmail.com', 'gmai.com': 'gmail.com', 'gmal.com': 'gmail.com', 'gmail.co': 'gmail.com',
    'gmail.con': 'gmail.com', 'gamil.com': 'gmail.com', 'gnail.com': 'gmail.com', 'gmaill.com': 'gmail.com', 'gmail.cm': 'gmail.com',
    'hotmial.fr': 'hotmail.fr', 'hotmal.fr': 'hotmail.fr', 'hotmai.fr': 'hotmail.fr', 'hotmail.fe': 'hotmail.fr', 'homail.fr': 'hotmail.fr',
    'hotmial.com': 'hotmail.com', 'hotmail.con': 'hotmail.com', 'hotmail.co': 'hotmail.com',
    'outlok.fr': 'outlook.fr', 'outloo.fr': 'outlook.fr', 'outlook.con': 'outlook.com', 'outlok.com': 'outlook.com',
    'yahou.fr': 'yahoo.fr', 'yaho.fr': 'yahoo.fr', 'yahoo.con': 'yahoo.com', 'yhaoo.fr': 'yahoo.fr',
    'orange.com': 'orange.fr', 'ornage.fr': 'orange.fr', 'orage.fr': 'orange.fr', 'wanado.fr': 'wanadoo.fr', 'wanadou.fr': 'wanadoo.fr',
    'free.com': 'free.fr', 'sfr.com': 'sfr.fr', 'laposte.fr': 'laposte.net', 'lapost.net': 'laposte.net',
    'icloud.fr': 'icloud.com', 'iclou.com': 'icloud.com', 'icoud.com': 'icloud.com'
  };
  var css = document.createElement('style');
  css.textContent = '.em-wrap{position:relative}.em-list{position:absolute;left:0;right:0;top:100%;z-index:60;margin:2px 0 0;padding:0;list-style:none;background:#fff;border:1px solid #d6dce5;border-radius:8px;box-shadow:0 8px 24px rgba(16,24,40,.14);max-height:260px;overflow-y:auto}'
    + '.em-list li{padding:.45rem .75rem;cursor:pointer;font-size:.88rem;color:#17223b}.em-list li span{color:#8c99ad}.em-list li.on,.em-list li:hover{background:#fff4ea}'
    + '.em-fix{display:block;margin-top:.3rem;font-size:.8rem;color:#92400e;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:.3rem .55rem;cursor:pointer;text-align:left;width:100%}.em-fix[hidden]{display:none}';
  document.head.appendChild(css);

  function bind(input) {
    if (input.dataset.emBound || input.getAttribute('autocomplete') === 'username' || input.hasAttribute('data-no-email-aide')) return;
    input.dataset.emBound = '1';
    var wrap = document.createElement('div'); wrap.className = 'em-wrap';
    input.parentNode.insertBefore(wrap, input); wrap.appendChild(input);
    var list = document.createElement('ul'); list.className = 'em-list'; list.hidden = true; list.setAttribute('role', 'listbox');
    var fix = document.createElement('button'); fix.type = 'button'; fix.className = 'em-fix'; fix.hidden = true;
    wrap.appendChild(list); wrap.insertAdjacentElement('afterend', fix);
    input.setAttribute('autocomplete', 'off');
    var items = [], cur = -1, mode = 'dom';
    // Prénom et nom du client (même formulaire) : pour proposer « jean.dupont@ ».
    function names() {
      var f = input.form || document;
      var pick = function (sel) { var el = f.querySelector(sel); return el ? el.value.trim() : ''; };
      return { p: pick('[data-saisie="prenom"], input[name$="firstname"]'), n: pick('[data-saisie="nom"], input[name$="lastname"]') };
    }
    var slug = function (s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, ''); };
    function locals(typed) {
      var nm = names(), p = slug(nm.p), n = slug(nm.n), t = typed.toLowerCase();
      if (!p && !n) return [];
      var c = [];
      if (p && n) c.push(p + '.' + n, p + n, p.charAt(0) + n, p + '-' + n, n + '.' + p, n + p, p + '.' + n.charAt(0));
      if (p) c.push(p); if (n) c.push(n);
      var seen = {};
      return c.filter(function (x) { if (seen[x] || x.indexOf(t) !== 0 || x === t) return false; seen[x] = 1; return true; }).slice(0, 6);
    }

    function close() { list.hidden = true; cur = -1; }
    function parts() { var v = input.value, i = v.lastIndexOf('@'); return i < 0 ? null : { user: v.slice(0, i), dom: v.slice(i + 1).toLowerCase() }; }
    function set(v) { input.value = v; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); }
    function render() {
      list.innerHTML = '';
      var p = parts() || { user: '' };
      items.forEach(function (d, i) {
        var li = document.createElement('li'); li.setAttribute('role', 'option');
        if (mode === 'local') { li.appendChild(document.createTextNode(d)); var at = document.createElement('span'); at.textContent = '@…'; li.appendChild(at); }
        else { var s = document.createElement('span'); s.textContent = p.user + '@'; li.appendChild(s); li.appendChild(document.createTextNode(d)); }
        if (i === cur) li.className = 'on';
        li.addEventListener('mousedown', function (e) { e.preventDefault(); pick(d); });
        list.appendChild(li);
      });
      list.hidden = !items.length;
    }
    function pick(d) {
      if (mode === 'local') { set(d + '@'); close(); setTimeout(function () { input.focus(); update(); }, 0); return; }
      var p = parts(); if (!p) return; set(p.user + '@' + d); close(); check();
    }
    function update() {
      var p = parts();
      fix.hidden = true;
      // Avant le « @ » : adresse proposée à partir du prénom et du nom (dès 2 lettres).
      if (!p) {
        var v = input.value.trim();
        items = v.length >= 2 ? locals(v) : [];
        mode = 'local'; cur = items.length ? 0 : -1;
        render(); return;
      }
      mode = 'dom';
      if (!p || !p.user || p.dom.indexOf('.') >= 0 && DOMAINES.indexOf(p.dom) >= 0) { close(); return; }
      items = DOMAINES.filter(function (d) { return d.indexOf(p.dom) === 0 && d !== p.dom; }).slice(0, 8);
      cur = items.length ? 0 : -1;
      render();
    }
    function check() {
      var p = parts();
      var good = p && FAUTES[p.dom];
      if (!good) { fix.hidden = true; return; }
      fix.textContent = 'Vouliez-vous dire ' + p.user + '@' + good + ' ?';
      fix.onclick = function () { set(p.user + '@' + good); fix.hidden = true; };
      fix.hidden = false;
    }
    input.addEventListener('input', update);
    input.addEventListener('blur', function () { setTimeout(function () { close(); check(); }, 120); });
    input.addEventListener('keydown', function (e) {
      if (list.hidden || !items.length) return;
      if (e.key === 'ArrowDown') { cur = Math.min(items.length - 1, cur + 1); render(); e.preventDefault(); }
      else if (e.key === 'ArrowUp') { cur = Math.max(0, cur - 1); render(); e.preventDefault(); }
      else if ((e.key === 'Enter' || e.key === 'Tab') && cur >= 0) { pick(items[cur]); e.preventDefault(); }
      else if (e.key === 'Escape') close();
    });
  }
  function init() { document.querySelectorAll('input[type=email]').forEach(bind); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
  window.emaeEmailAide = bind;
})();
