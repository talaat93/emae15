/*
 * Journal d'appels (livraison 37) : après un appel lancé depuis le site (lien tel: marqué data-j-*),
 * au retour sur la page, une fenêtre demande comment s'est passé l'appel (a répondu, pas de réponse,
 * message laissé, à rappeler à une heure). Pas de réponse : SMS « nous avons essayé de vous joindre »
 * en un geste. Boutons [data-j-open] : noter un appel sans appeler. Boutons [data-j-done] : rappel fait.
 */
(function () {
  'use strict';
  var api = document.body.getAttribute('data-recherche-api'), csrf = document.body.getAttribute('data-csrf');
  if (!api || !csrf) return;
  var KEY = 'emae-appel-en-cours';

  var css = document.createElement('style');
  css.textContent = [
    '.jr-o{position:fixed;inset:0;z-index:700;background:rgba(0,0,0,.35);display:flex;align-items:flex-end;justify-content:center}',
    '.jr{--bg:#f2f2f7;--card:#fff;--t1:#1d1d1f;--t2:#6e6e73;--sep:#e5e5ea;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;background:var(--bg);color:var(--t1);border-radius:16px 16px 0 0;padding:14px 16px calc(18px + env(safe-area-inset-bottom));font-family:-apple-system,BlinkMacSystemFont,"SF Pro Text",Inter,system-ui,sans-serif}',
    '@media(min-width:769px){.jr-o{align-items:center}.jr{border-radius:16px}}',
    '@media(prefers-color-scheme:dark){.jr{--bg:#1c1c1e;--card:#2c2c2e;--t1:#f5f5f7;--t2:#98989d;--sep:#3a3a3c}}',
    '.jr-h{display:flex;align-items:center;justify-content:space-between;gap:.5rem}.jr-h b{font-size:1.08rem}',
    '.jr-x{width:30px;height:30px;border-radius:50%;border:none;background:var(--sep);color:var(--t2);cursor:pointer;font-size:.9rem}',
    '.jr-sub{font-size:.84rem;color:var(--t2);margin:.25rem 0 .8rem}',
    '.jr-g{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px}',
    '.jr-b{border:none;background:var(--card);color:var(--t1);border-radius:12px;padding:.8rem .6rem;font:inherit;font-size:.92rem;font-weight:600;cursor:pointer;text-align:center}',
    '.jr-b.on{background:#F07B1D;color:#fff}',
    '.jr-l{font-size:.78rem;font-weight:600;color:var(--t2);text-transform:uppercase;letter-spacing:.04em;margin:.7rem .2rem .35rem}',
    '.jr-chips{display:flex;flex-wrap:wrap;gap:6px}',
    '.jr-c{border:none;background:var(--card);color:var(--t1);border-radius:99px;padding:.45rem .8rem;font:inherit;font-size:.85rem;cursor:pointer}',
    '.jr-c.on{background:#0a84ff;color:#fff}',
    '.jr input[type=datetime-local],.jr textarea{width:100%;box-sizing:border-box;border:none;background:var(--card);color:var(--t1);border-radius:12px;padding:.7rem .8rem;font:inherit;font-size:.95rem}',
    '.jr textarea{min-height:64px;resize:vertical}',
    '.jr-sms{display:flex;gap:.6rem;align-items:flex-start;background:var(--card);border-radius:12px;padding:.7rem .8rem;font-size:.86rem;cursor:pointer}',
    '.jr-sms input{margin-top:.2rem;accent-color:#F07B1D}',
    '.jr-ok{width:100%;margin-top:12px;border:none;border-radius:12px;background:#F07B1D;color:#fff;font:inherit;font-size:1rem;font-weight:600;padding:.85rem;cursor:pointer}',
    '.jr-ok:disabled{opacity:.5}',
    '.jr-t{position:fixed;left:50%;transform:translateX(-50%);bottom:calc(90px + env(safe-area-inset-bottom));z-index:710;background:rgba(29,29,31,.92);color:#fff;padding:.65rem 1rem;border-radius:12px;font-size:.88rem;max-width:calc(100vw - 32px)}'
  ].join('');
  document.head.appendChild(css);

  function toast(msg) {
    var t = document.createElement('div'); t.className = 'jr-t'; t.textContent = msg; document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 3200);
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function ctxOf(el) {
    return { client: el.getAttribute('data-j-client') || '', iv: el.getAttribute('data-j-iv') || '', quote: el.getAttribute('data-j-quote') || '',
      name: el.getAttribute('data-j-name') || '', sms: el.getAttribute('data-j-sms') || '' };
  }

  // Heures proposées (mêmes règles que le serveur : includes/journal.php).
  function presets() {
    var now = new Date(), out = [['1h', 'Dans 1 h']];
    var mins = now.getHours() * 60 + now.getMinutes();
    if (mins < 13 * 60 + 30) out.push(['aprem', '14 h']);
    if (mins < 17 * 60 + 30) out.push(['soir', '18 h']);
    out.push(['demain', 'Demain 9 h']);
    return out;
  }

  function open(ctx, afterCall) {
    var o = document.createElement('div'); o.className = 'jr-o';
    var outs = [['repondu', 'A répondu'], ['pas_de_reponse', 'Pas de réponse'], ['messagerie', 'Message laissé'], ['a_rappeler', 'À rappeler']];
    o.innerHTML = '<div class="jr" role="dialog" aria-modal="true" aria-label="Noter l\'appel">' +
      '<div class="jr-h"><b>' + (afterCall ? 'Comment s\'est passé l\'appel ?' : 'Noter un appel') + '</b><button type="button" class="jr-x" aria-label="Fermer">✕</button></div>' +
      '<p class="jr-sub">' + esc(ctx.name || 'Client') + '</p>' +
      '<div class="jr-g">' + outs.map(function (x) { return '<button type="button" class="jr-b" data-o="' + x[0] + '">' + x[1] + '</button>'; }).join('') + '</div>' +
      '<div class="jr-rem" hidden><div class="jr-l">Rappeler</div><div class="jr-chips">' +
        presets().map(function (p) { return '<button type="button" class="jr-c" data-r="' + p[0] + '">' + p[1] + '</button>'; }).join('') +
        '<button type="button" class="jr-c" data-r="autre">Autre…</button></div>' +
        '<input type="datetime-local" class="jr-dt" hidden style="margin-top:8px"></div>' +
      (ctx.sms ? '<div class="jr-smsw" hidden><div class="jr-l">SMS au client</div><label class="jr-sms"><input type="checkbox" class="jr-smsc"><span>' + esc(ctx.sms) + '</span></label></div>' : '') +
      '<div class="jr-l">Note</div><textarea class="jr-n" placeholder="Ce qui a été dit, ce qui est convenu…"></textarea>' +
      '<button type="button" class="jr-ok" disabled>Enregistrer</button></div>';
    document.body.appendChild(o);
    var outcome = '', remind = '';
    var close = function () { o.remove(); };
    o.addEventListener('click', function (e) { if (e.target === o || e.target.closest('.jr-x')) close(); });
    var okBtn = o.querySelector('.jr-ok'), rem = o.querySelector('.jr-rem'), dt = o.querySelector('.jr-dt'), smsw = o.querySelector('.jr-smsw');
    function refresh() { okBtn.disabled = !outcome || (outcome === 'a_rappeler' && !remind); }
    o.querySelectorAll('.jr-b').forEach(function (b) {
      b.addEventListener('click', function () {
        o.querySelectorAll('.jr-b').forEach(function (x) { x.classList.toggle('on', x === b); });
        outcome = b.getAttribute('data-o');
        rem.hidden = !(outcome === 'a_rappeler' || outcome === 'pas_de_reponse' || outcome === 'messagerie');
        if (smsw) { smsw.hidden = !(outcome === 'pas_de_reponse' || outcome === 'messagerie'); }
        if (outcome === 'repondu') { remind = ''; o.querySelectorAll('.jr-c').forEach(function (x) { x.classList.remove('on'); }); }
        refresh();
      });
    });
    o.querySelectorAll('.jr-c').forEach(function (c) {
      c.addEventListener('click', function () {
        var was = c.classList.contains('on');
        o.querySelectorAll('.jr-c').forEach(function (x) { x.classList.remove('on'); });
        if (was) { remind = ''; dt.hidden = true; refresh(); return; }
        c.classList.add('on');
        var r = c.getAttribute('data-r');
        if (r === 'autre') { dt.hidden = false; dt.focus(); remind = dt.value || ''; } else { dt.hidden = true; remind = r; }
        refresh();
      });
    });
    dt.addEventListener('input', function () { remind = dt.value; refresh(); });
    okBtn.addEventListener('click', function () {
      okBtn.disabled = true;
      var fd = new FormData();
      fd.append('action', 'journal_add'); fd.append('csrf_token', csrf);
      fd.append('client_id', ctx.client); fd.append('intervention_id', ctx.iv); fd.append('quote_id', ctx.quote);
      fd.append('outcome', outcome);
      fd.append('note', o.querySelector('.jr-n').value); fd.append('remind_at', outcome === 'repondu' ? '' : remind);
      var smsc = o.querySelector('.jr-smsc'); if (smsc && smsc.checked && smsw && !smsw.hidden) fd.append('sms_text', ctx.sms);
      fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
        if (d && d.ok) { close(); toast(d.message || 'Noté.'); var list = document.querySelector('[data-j-list]'); if (list) setTimeout(function () { location.reload(); }, 900); }
        else { okBtn.disabled = false; toast((d && d.error) || 'Impossible d\'enregistrer.'); }
      }).catch(function () { okBtn.disabled = false; toast('Pas de connexion : rien n\'a été enregistré.'); });
    });
  }
  window.emaeJournal = { open: open };

  // Appel lancé depuis un lien marqué : on retient le contexte, la fenêtre s'ouvre au retour.
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href^="tel:"][data-j-name]');
    if (a) {
      try { sessionStorage.setItem(KEY, JSON.stringify({ ctx: ctxOf(a), t: Date.now() })); } catch (x) {}
      setTimeout(check, 12000);   // ordinateur : pas de changement de page, la fenêtre s'ouvre après quelques secondes
      return;
    }
    var b = e.target.closest && e.target.closest('[data-j-open]');
    if (b) { e.preventDefault(); open(ctxOf(b), false); return; }
    var d = e.target.closest && e.target.closest('[data-j-done]');
    if (d) {
      e.preventDefault(); d.disabled = true;
      var fd = new FormData(); fd.append('action', 'journal_done'); fd.append('csrf_token', csrf); fd.append('id', d.getAttribute('data-j-done'));
      fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (x) {
        if (x && x.ok) { var row = d.closest('[data-j-row]'); if (row) row.remove(); toast('Rappel fait.'); } else d.disabled = false;
      }).catch(function () { d.disabled = false; });
    }
  });
  function check() {
    var raw; try { raw = sessionStorage.getItem(KEY); } catch (x) { return; }
    if (!raw) return;
    var p; try { p = JSON.parse(raw); } catch (x) { p = null; }
    try { sessionStorage.removeItem(KEY); } catch (x) {}
    if (!p || Date.now() - p.t < 1500 || Date.now() - p.t > 30 * 60 * 1000 || document.querySelector('.jr-o')) return;
    open(p.ctx, true);
  }
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') setTimeout(check, 400); });
  window.addEventListener('focus', function () { setTimeout(check, 400); });
  window.addEventListener('pageshow', function () { setTimeout(check, 600); });
})();
