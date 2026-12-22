<?php /* Bouton « Prompt Master » et sa fenêtre, inclus par header.php sur tous les écrans de l'admin. */ ?>
<dialog class="pm" id="pm" aria-labelledby="pm-titre" data-url="<?= e(url_for('admin/prompt_master.php')) ?>">
  <form class="pm__form" id="pm-form">
    <?= csrf_field() ?>
    <div class="pm__head">
      <h2 id="pm-titre">✨ Prompt Master</h2>
      <button type="button" class="pm__close" id="pm-close" aria-label="Fermer">×</button>
    </div>
    <label for="pm-idee">Votre idée, comme elle vient</label>
    <textarea id="pm-idee" name="idee" rows="5" maxlength="<?= PROMPT_MASTER_MAX ?>" required placeholder="Ex : une annonce pour les pannes de chaudière à Dijon, ton rassurant, pas trop long"></textarea>
    <label class="pm__check"><input type="checkbox" name="entreprise" value="1" checked> Tenir compte de l'entreprise (activité, villes, horaires, téléphone)</label>
    <button type="submit" class="admin-btn admin-btn--primary" id="pm-go">Créer le prompt</button>
    <p class="pm__msg" id="pm-msg" role="status" aria-live="polite"></p>
  </form>
  <div class="pm__result" id="pm-result" hidden>
    <label for="pm-prompt">Prompt prêt à copier (modifiable)</label>
    <textarea id="pm-prompt" rows="12"></textarea>
    <div id="pm-quest" hidden>
      <strong>Pour un meilleur résultat, précisez dans votre idée :</strong>
      <ul id="pm-liste"></ul>
    </div>
    <button type="button" class="admin-btn admin-btn--primary" id="pm-copy">Copier</button>
  </div>
</dialog>
<style>
.admin-topline{display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:1.1rem;}
.admin-topline .admin-search{flex:1 1 280px;margin-bottom:0;}
.pm-open{border:0;border-radius:12px;padding:.6rem 1rem;background:#c2560a;color:#fff;font-weight:700;font-size:.88rem;cursor:pointer;white-space:nowrap;}
.pm-open:hover{background:#a34607;}
.pm{width:min(680px,calc(100vw - 1.5rem));max-height:calc(100dvh - 1.5rem);margin:auto;padding:1.3rem;border:0;border-radius:18px;box-sizing:border-box;overflow:auto;color:#1b2d6b;box-shadow:0 24px 70px rgba(15,30,70,.35);}
.pm::backdrop{background:rgba(15,25,55,.55);}
.pm__head{display:flex;justify-content:space-between;align-items:center;margin-bottom:.8rem;}
.pm__head h2{margin:0;font-size:1.25rem;}
.pm__close{width:44px;height:44px;border:0;background:none;font-size:1.7rem;line-height:1;color:#4b5b7d;cursor:pointer;}
.pm label{display:block;font-weight:700;font-size:.88rem;margin-bottom:.35rem;}
.pm textarea{width:100%;box-sizing:border-box;padding:.75rem;border:1px solid #c9d5ea;border-radius:12px;font:inherit;font-size:1rem;line-height:1.5;resize:vertical;background:#fff;color:#1c2740;}
.pm .pm__check{display:flex;gap:.55rem;align-items:center;font-weight:500;margin:.7rem 0 .9rem;}
.pm__check input{width:18px;height:18px;flex:none;margin:0;}
.pm .admin-btn:disabled{opacity:.6;cursor:wait;}
.pm__msg{margin:.7rem 0 0;font-size:.9rem;color:#4b5b7d;}
.pm__msg:empty{display:none;}
.pm__msg.is-error{color:#b91c1c;font-weight:600;}
.pm__result{margin-top:1.1rem;padding-top:1.1rem;border-top:1px solid #dde5f3;}
.pm__result[hidden]{display:none;}
#pm-quest{margin-top:.8rem;font-size:.9rem;}
#pm-quest ul{margin:.35rem 0 0;padding-left:1.2rem;}
#pm-copy{margin-top:.9rem;}
</style>
<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var dlg = $('pm'), form = $('pm-form'), go = $('pm-go'), msg = $('pm-msg'), out = $('pm-result'), txt = $('pm-prompt'), copy = $('pm-copy');

  $('pm-open').addEventListener('click', function () { dlg.showModal(); $('pm-idee').focus(); });
  $('pm-close').addEventListener('click', function () { dlg.close(); });

  function say(t, error) { msg.textContent = t; msg.classList.toggle('is-error', !!error); }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (go.disabled) return;
    go.disabled = true; say('Claude écrit votre prompt…');
    fetch(dlg.dataset.url, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) { say(d.error || 'Échec : réessayez.', true); return; }
        say('');
        txt.value = d.prompt;
        var ul = $('pm-liste'); ul.textContent = '';
        d.a_preciser.forEach(function (q) { var li = document.createElement('li'); li.textContent = q; ul.appendChild(li); });
        $('pm-quest').hidden = !d.a_preciser.length;
        copy.textContent = 'Copier'; out.hidden = false;
        out.scrollIntoView({ block: 'nearest' });
      })
      .catch(function () { say('Connexion impossible : réessayez.', true); })
      .finally(function () { go.disabled = false; });
  });

  function copied(ok) {
    copy.textContent = ok ? 'Copié ✓' : 'Copie impossible : sélectionnez le texte';
    setTimeout(function () { copy.textContent = 'Copier'; }, 2500);
  }
  copy.addEventListener('click', function () {
    // Sans HTTPS (site local), le presse-papiers moderne n'existe pas.
    function old() { txt.focus(); txt.select(); copied(document.execCommand('copy')); }
    if (navigator.clipboard) navigator.clipboard.writeText(txt.value).then(function () { copied(true); }, old);
    else old();
  });
})();
</script>
