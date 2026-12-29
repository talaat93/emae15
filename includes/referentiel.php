<?php
declare(strict_types=1);
/**
 * Référentiel : appareils, marques, modèles, types de panne et phrases toutes prêtes.
 *
 * Tout est rangé dans preset_items (même table que les autres « Listes prédéfinies »),
 * pour que le dispatcher puisse ajouter ou retirer chaque élément :
 *   type 'equipement'      catégorie = métier (clé de intervention_category_config)
 *   type 'marque'          catégorie = appareil (« Chaudière gaz »)
 *   type 'modele'          catégorie = « appareil|marque »
 *   type 'panne'           catégorie = métier
 *   type 'phrase_diag'     catégorie = métier
 *   type 'phrase_travaux'  catégorie = métier
 *   type 'famille'         catégorie = métier (« Chaudière », « Pompe à chaleur »…)
 *   type 'type_app'        catégorie = « métier|famille » ; libellé = type d'appareil (« Chaudière gaz »)
 *   type 'panne'           catégorie = « métier|famille » aussi (pannes propres à la famille)
 *   type 'intitule'        catégorie = « métier|famille » (intitulés précis proposés)
 * Liste de départ : includes/referentiel_seed.php, chargée une fois (migration v15.49) ;
 * base complète en cascade : includes/referentiel_v2_seed.php (migration v15.81, ajouts seulement).
 */

function ref_types(): array
{
    return [
        'equipement'     => 'Appareils',
        'marque'         => 'Marques',
        'modele'         => 'Modèles',
        'panne'          => 'Types de panne',
        'phrase_diag'    => 'Phrases de diagnostic',
        'phrase_travaux' => 'Phrases de travaux',
        'famille'        => 'Familles d\'appareils',
        'type_app'       => 'Types d\'appareil',
        'intitule'       => 'Intitulés précis',
    ];
}

/**
 * Lignes [type, catégorie, libellé] de la base complète (familles, types, marques, modèles,
 * pannes et intitulés par famille). Chaque type d'appareil est aussi un « appareil » du métier,
 * pour les écrans qui ne connaissent pas encore les familles. Fonction pure.
 */
function ref_seed_v2_rows(array $seed): array
{
    $rows = [];
    foreach ($seed['familles'] ?? [] as $metier => $familles) {
        foreach ($familles as $fam => $types) {
            $rows[] = ['famille', (string)$metier, (string)$fam];
            foreach ($types as $t) {
                $rows[] = ['type_app', $metier.'|'.$fam, (string)$t];
                $rows[] = ['equipement', (string)$metier, (string)$t];
            }
        }
    }
    foreach ($seed['marques'] ?? [] as $type => $brands) {
        foreach ($brands as $brand => $models) {
            $rows[] = ['marque', (string)$type, (string)$brand];
            foreach ($models as $m) $rows[] = ['modele', $type.'|'.$brand, (string)$m];
        }
    }
    foreach (['pannes' => 'panne', 'intitules' => 'intitule'] as $k => $t) {
        foreach ($seed[$k] ?? [] as $cat => $labels) foreach ($labels as $l) $rows[] = [$t, (string)$cat, (string)$l];
    }
    // Sans doublon (un type peut appartenir à deux familles du même métier).
    $seen = []; $out = [];
    foreach ($rows as $r) {
        $k = $r[0].'#'.mb_strtolower($r[1].'#'.$r[2], 'UTF-8');
        if (isset($seen[$k])) continue;
        $seen[$k] = true; $out[] = $r;
    }
    return $out;
}

/**
 * Ajoute à preset_items les éléments de la base complète qui n'y sont pas encore (actifs ou
 * retirés : un élément supprimé par le dispatcher n'est pas remis). Renvoie le nombre d'ajouts.
 */
function ref_seed_v2_db(string $file = 'referentiel_v2_seed.php', int $order = 1000): int
{
    $rows = ref_seed_v2_rows(require __DIR__.'/'.basename($file));
    $have = [];
    try {
        foreach (db_fetch_all('SELECT type, category, label FROM preset_items') as $r) {
            $have[$r['type'].'#'.mb_strtolower(trim((string)$r['category']).'#'.trim((string)$r['label']), 'UTF-8')] = true;
        }
    } catch (Throwable $e) { return 0; }
    $n = 0;
    foreach ($rows as [$t, $c, $l]) {
        if (isset($have[$t.'#'.mb_strtolower($c.'#'.$l, 'UTF-8')])) continue;
        try { db_execute('INSERT INTO preset_items (type, category, label, sort_order) VALUES (?,?,?,?)', [$t, $c, $l, $order += 10]); $n++; }
        catch (Throwable $e) {}
    }
    return $n;
}

/** Lignes [type, catégorie, libellé] à partir du fichier de départ. Fonction pure. */
function ref_seed_rows(array $seed): array
{
    $rows = [];
    foreach (['equipement', 'panne', 'phrase_diag', 'phrase_travaux'] as $t) {
        foreach ($seed[$t] ?? [] as $cat => $labels) {
            foreach ($labels as $l) $rows[] = [$t, (string)$cat, (string)$l];
        }
    }
    foreach ($seed['marque'] ?? [] as $equip => $brands) {
        foreach ($brands as $brand => $models) {
            $rows[] = ['marque', (string)$equip, (string)$brand];
            foreach ($models as $m) $rows[] = ['modele', $equip.'|'.$brand, (string)$m];
        }
    }
    return $rows;
}

/**
 * Structure utilisée par les écrans, à partir de lignes de preset_items
 * (tableaux avec type, category, label). Fonction pure.
 *   equipement[métier][] ; marque[appareil][] ; modele["appareil|marque"][] ;
 *   panne / phrase_diag / phrase_travaux [métier][]
 */
function ref_build(array $rows): array
{
    $out = array_fill_keys(array_keys(ref_types()), []);
    foreach ($rows as $r) {
        $t = (string)($r['type'] ?? '');
        if (!isset($out[$t])) continue;
        $c = (string)($r['category'] ?? '');
        $l = trim((string)($r['label'] ?? ''));
        if ($l === '' || in_array($l, $out[$t][$c] ?? [], true)) continue;
        $out[$t][$c][] = $l;
    }
    return $out;
}

/** Référentiel actuel (base de données). */
function ref_load(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    try {
        $in = implode(',', array_fill(0, count(ref_types()), '?'));
        $rows = db_fetch_all("SELECT type, category, label FROM preset_items WHERE active = 1 AND type IN ($in) ORDER BY type, category, sort_order, id",
            array_keys(ref_types()));
    } catch (Throwable $e) { $rows = []; }
    return $cache = ref_build($rows);
}

/** Charge la liste de départ dans preset_items, pour chaque type encore vide. */
function ref_seed_db(): int
{
    $seed = require __DIR__.'/referentiel_seed.php';
    $n = 0; $order = 0; $filled = [];
    foreach (array_keys(ref_types()) as $t) {
        try { $filled[$t] = (bool)db_fetch('SELECT id FROM preset_items WHERE type = ? LIMIT 1', [$t]); }
        catch (Throwable $e) { $filled[$t] = true; }
    }
    foreach (ref_seed_rows($seed) as [$t, $c, $l]) {
        if ($filled[$t]) continue;
        try { db_execute('INSERT INTO preset_items (type, category, label, sort_order) VALUES (?,?,?,?)', [$t, $c, $l, $order += 10]); $n++; }
        catch (Throwable $e) {}
    }
    return $n;
}

/** Libellé d'installation composé : « Chaudière gaz · Saunier Duval · ThemaPlus Condens ». */
function ref_installation_label(string $equip, string $brand, string $model): string
{
    return implode(' · ', array_values(array_filter(array_map('trim', [$equip, $brand, $model]), static fn($v) => $v !== '')));
}

/**
 * Choix de l'appareil, étape par étape : famille (pastilles), type d'appareil (pastilles), puis
 * marque et modèle en barres de recherche avec suggestions (« V » → Viessmann, Vaillant…), puis
 * types de panne de la famille (un clic les ajoute). Chaque étape n'apparaît qu'une fois la
 * précédente choisie. Options : cat = id du champ métier, install = id du champ « Type
 * d'installation » (rempli « Type · Marque · Modèle »), fault = id du champ panne,
 * fault_mode = 'append' (zone de texte) ou 'set' (champ court).
 * Émet « refchange » (detail : cat, fam, type, brand, model) ; les listes sont dans window.EMAE_REF.
 */
function ref_picker_html(array $o): string
{
    $ref = ref_load();
    $data = json_encode(['famille' => $ref['famille'], 'type_app' => $ref['type_app'], 'equipement' => $ref['equipement'], 'marque' => $ref['marque'],
        'modele' => $ref['modele'], 'panne' => $ref['panne'], 'intitule' => $ref['intitule']],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $cfg = json_encode(['cat' => $o['cat'] ?? '', 'install' => $o['install'] ?? '', 'fault' => $o['fault'] ?? '', 'mode' => $o['fault_mode'] ?? 'append'],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $uid = 'ref'.substr(md5((string)($o['install'] ?? '').(string)($o['fault'] ?? '')), 0, 6);
    ob_start(); ?>
<div class="ref-picker" id="<?= $uid ?>">
  <input type="hidden" data-r="fam" name="ref_famille"><input type="hidden" data-r="equip">
  <div class="ref-wait" data-s="wait">Choisissez d'abord le corps de métier.</div>
  <div class="ref-step" data-s="fam" hidden><div class="ref-k">Famille</div><div class="ref-pills" data-r="fam-pills" role="radiogroup" aria-label="Famille"></div></div>
  <div class="ref-step" data-s="type" hidden><div class="ref-k">Type d'appareil</div><div class="ref-pills" data-r="type-pills" role="radiogroup" aria-label="Type d'appareil"></div></div>
  <div class="ref-step ref-duo" data-s="brand" hidden>
    <label class="ref-field"><span class="ref-k">Marque</span>
      <span class="ref-combo"><input type="text" class="d-input" data-r="brand" placeholder="Tapez les premières lettres…" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false"><ul class="ref-sugg" hidden role="listbox"></ul></span></label>
    <label class="ref-field" data-s="model" hidden><span class="ref-k">Modèle</span>
      <span class="ref-combo"><input type="text" class="d-input" data-r="model" placeholder="Tapez ou choisissez…" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false"><ul class="ref-sugg" hidden role="listbox"></ul></span></label>
  </div>
  <div class="ref-step" data-s="pannes" hidden>
    <div class="ref-k">Types de panne fréquents <small>(un clic pour l'ajouter)</small></div>
    <div class="ref-pannes" data-r="pannes"></div>
  </div>
</div>
<style>
.ref-picker { background: #fff; border: 1px solid #e5e5ea; border-radius: 14px; padding: .9rem 1rem; margin-bottom: 1rem; }
.ref-wait { font-size: .85rem; color: #8e8e93; }
.ref-step { margin-top: .85rem; } .ref-step:first-of-type, .ref-wait + .ref-step { margin-top: 0; }
.ref-step[hidden], .ref-field[hidden], .ref-wait[hidden] { display: none; }
.ref-k { display: block; font-size: .74rem; font-weight: 600; letter-spacing: .02em; color: #6e6e73; margin-bottom: .45rem; }
.ref-k small { font-weight: 400; }
.ref-pills { display: flex; flex-wrap: wrap; gap: .45rem; }
.ref-pills button { border: 1px solid #e5e5ea; background: #f5f5f7; color: #1d1d1f; border-radius: 999px; padding: .5rem .95rem; font: inherit; font-size: .88rem; font-weight: 500; cursor: pointer; transition: background .15s, border-color .15s; }
.ref-pills button:hover { background: #ebebf0; }
.ref-pills button[aria-checked="true"] { background: #1d1d1f; border-color: #1d1d1f; color: #fff; }
.ref-pills button:focus-visible { outline: 2px solid #0a84ff; outline-offset: 2px; }
.ref-duo { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; }
.ref-field { display: block; margin: 0; }
.ref-combo { position: relative; display: block; }
.ref-combo input { width: 100%; border-radius: 10px; }
.ref-sugg { position: absolute; left: 0; right: 0; top: calc(100% + 4px); z-index: 70; margin: 0; padding: .3rem; list-style: none; background: rgba(255,255,255,.98); border: 1px solid #e5e5ea; border-radius: 12px; box-shadow: 0 12px 32px rgba(0,0,0,.12); max-height: 280px; overflow-y: auto; }
.ref-sugg li { padding: .5rem .65rem; border-radius: 8px; font-size: .88rem; color: #1d1d1f; cursor: pointer; }
.ref-sugg li b { font-weight: 700; }
.ref-sugg li.on, .ref-sugg li:hover { background: #f2f2f7; }
.ref-sugg li.ref-h { font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: #8e8e93; cursor: default; background: none; padding: .45rem .65rem .2rem; }
.ref-pannes { display: flex; flex-wrap: wrap; gap: .35rem; }
.ref-pannes button { border: 1px solid #e5e5ea; background: #fff; color: #1d1d1f; border-radius: 999px; padding: .3rem .75rem; font-size: .82rem; cursor: pointer; }
.ref-pannes button:hover { background: #f5f5f7; }
.ref-pannes button.on { background: #fff4ea; border-color: #f7c79f; }
@media (max-width: 640px) { .ref-duo { grid-template-columns: 1fr; } .ref-pills { gap: .35rem; } .ref-pills button { padding: .38rem .75rem; font-size: .82rem; } .ref-picker { padding: .75rem; } }
</style>
<script>
// Lancé une fois la page chargée : les champs à remplir sont placés après ce sélecteur.
document.addEventListener('DOMContentLoaded', function () {
  var REF = <?= $data ?>, CFG = <?= $cfg ?>, box = document.getElementById(<?= json_encode($uid) ?>);
  window.EMAE_REF = REF;
  var OTHER = '__autres';
  var q = function (r) { return box.querySelector('[data-r="' + r + '"]'); };
  var st = function (s) { return box.querySelector('[data-s="' + s + '"]'); };
  var cat = document.getElementById(CFG.cat), inst = document.getElementById(CFG.install), fault = document.getElementById(CFG.fault);
  var fa = q('fam'), eq = q('equip'), br = q('brand'), mo = q('model');
  var norm = function (s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); };
  var c = function () { return cat ? cat.value : ''; };
  function famsOf(m) { return REF.famille[m] || []; }
  function leftovers(m) {
    var inFam = []; famsOf(m).forEach(function (x) { inFam = inFam.concat(REF.type_app[m + '|' + x] || []); });
    return (REF.equipement[m] || []).filter(function (t) { return inFam.indexOf(t) < 0; });
  }
  function typesOf(m, f) {
    if (f === OTHER) return leftovers(m);
    if (f) return REF.type_app[m + '|' + f] || [];
    return famsOf(m).length ? [] : (REF.equipement[m] || []);
  }
  function famOfType(m, t) {
    var f = famsOf(m).filter(function (x) { return (REF.type_app[m + '|' + x] || []).indexOf(t) >= 0; })[0];
    return f || (leftovers(m).indexOf(t) >= 0 && famsOf(m).length ? OTHER : '');
  }
  function setHidden(el, v) { if (el.value === v) return; el.value = v; el.dispatchEvent(new Event('change', { bubbles: true })); }
  function pills(holder, items, current, labels, onPick) {
    holder.innerHTML = '';
    items.forEach(function (v) {
      var b = document.createElement('button'); b.type = 'button'; b.textContent = (labels && labels[v]) || v;
      b.setAttribute('role', 'radio'); b.setAttribute('aria-checked', v === current ? 'true' : 'false');
      b.addEventListener('click', function () { onPick(v); });
      holder.appendChild(b);
    });
  }
  function emit() {
    box.dispatchEvent(new CustomEvent('refchange', { bubbles: true, detail: { cat: c(), fam: fa.value === OTHER ? '' : fa.value, type: eq.value, brand: br.value.trim(), model: mo.value.trim() } }));
  }
  function compose() {
    if (!inst) return;
    var v = eq.value ? [eq.value, br.value.trim(), mo.value.trim()].filter(Boolean).join(' · ') : '';
    if (inst.value !== v) { inst.value = v; inst.dispatchEvent(new Event('change', { bubbles: true })); }
  }
  /* Affichage : chaque étape n'apparaît qu'une fois la précédente choisie. */
  function render() {
    var m = c(), fams = famsOf(m).slice(), labels = {};
    if (fams.length && leftovers(m).length) { fams.push(OTHER); labels[OTHER] = 'Autres appareils'; }
    st('wait').hidden = !!m;
    st('fam').hidden = !m || !fams.length;
    pills(q('fam-pills'), fams, fa.value, labels, function (v) {
      if (fa.value !== v) { setHidden(fa, v); setHidden(eq, ''); br.value = ''; mo.value = ''; compose(); }
      render(); emit();
    });
    var types = typesOf(m, fa.value);
    st('type').hidden = !m || !types.length;
    pills(q('type-pills'), types, eq.value, null, function (v) {
      if (eq.value !== v) { setHidden(eq, v); br.value = ''; mo.value = ''; compose(); }
      render(); emit();
      setTimeout(function () { br.focus(); }, 0);
    });
    st('brand').hidden = !eq.value;
    st('model').hidden = !eq.value || !br.value.trim();
    pannes();
  }
  function pannes() {
    var m = c(), f = fa.value && fa.value !== OTHER ? fa.value : '';
    var list = (f && REF.panne[m + '|' + f]) || REF.panne[m] || [];
    var pa = q('pannes');
    st('pannes').hidden = !m || !list.length;
    pa.innerHTML = '';
    list.forEach(function (l) {
      var b = document.createElement('button'); b.type = 'button'; b.textContent = l;
      if (fault && fault.value.indexOf(l) >= 0) b.classList.add('on');
      b.onclick = function () {
        if (!fault) return;
        if (CFG.mode === 'set') { fault.value = l; }
        else if (fault.value.indexOf(l) < 0) { fault.value = fault.value.trim() ? fault.value.replace(/\s+$/, '') + '\n' + l : l; }
        b.classList.add('on'); fault.dispatchEvent(new Event('input', { bubbles: true }));
      };
      pa.appendChild(b);
    });
  }
  /* Barres de recherche avec suggestions (marque, modèle). */
  function combo(input, source, onSet) {
    var list = input.parentNode.querySelector('.ref-sugg'), items = [], cur = -1;
    function close() { list.hidden = true; cur = -1; input.setAttribute('aria-expanded', 'false'); }
    function show() {
      var qv = norm(input.value), groups = source(), rows = [];
      items = [];
      groups.forEach(function (g) {
        var hits = g.items.filter(function (x) { var n = norm(x); return !qv || n.indexOf(qv) === 0 || n.split(' ').some(function (w) { return w.indexOf(qv) === 0; }); });
        hits = hits.filter(function (x) { return items.indexOf(x) < 0; }).slice(0, g.max || 12);
        if (!hits.length) return;
        if (g.title) rows.push({ h: g.title });
        hits.forEach(function (x) { items.push(x); rows.push({ v: x }); });
      });
      list.innerHTML = '';
      if (!items.length) { close(); return; }
      cur = qv ? 0 : -1;
      rows.forEach(function (r) {
        var li = document.createElement('li');
        if (r.h) { li.className = 'ref-h'; li.textContent = r.h; list.appendChild(li); return; }
        var i = items.indexOf(r.v), n = norm(r.v);
        li.setAttribute('role', 'option');
        if (qv && n.indexOf(qv) === 0 && r.v.length >= qv.length) { var bb = document.createElement('b'); bb.textContent = r.v.slice(0, qv.length); li.appendChild(bb); li.appendChild(document.createTextNode(r.v.slice(qv.length))); }
        else li.textContent = r.v;
        if (i === cur) li.className = 'on';
        li.addEventListener('mousedown', function (e) { e.preventDefault(); pick(r.v); });
        list.appendChild(li);
      });
      list.hidden = false; input.setAttribute('aria-expanded', 'true');
    }
    function mark() { var lis = list.querySelectorAll('li[role=option]'); lis.forEach(function (li, i) { li.classList.toggle('on', i === cur); }); }
    function pick(v) { input.value = v; close(); onSet(); }
    input.addEventListener('focus', show);
    input.addEventListener('input', function () { show(); onSet(true); });
    input.addEventListener('blur', function () { setTimeout(close, 120); });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && (list.hidden || cur < 0)) { e.preventDefault(); close(); return; }   // jamais d'envoi du formulaire depuis ce champ
      if (list.hidden || !items.length) return;
      if (e.key === 'ArrowDown') { cur = Math.min(items.length - 1, cur + 1); mark(); e.preventDefault(); }
      else if (e.key === 'ArrowUp') { cur = Math.max(0, cur - 1); mark(); e.preventDefault(); }
      else if (e.key === 'Enter' && cur >= 0) { pick(items[cur]); e.preventDefault(); }
      else if (e.key === 'Escape') close();
    });
  }
  function allBrands() { var s = []; Object.keys(REF.marque).forEach(function (k) { REF.marque[k].forEach(function (b) { if (s.indexOf(b) < 0) s.push(b); }); }); return s.sort(function (a, b) { return a.localeCompare(b, 'fr'); }); }
  combo(br, function () {
    return [{ title: 'Marques pour ' + (eq.value || 'cet appareil'), items: REF.marque[eq.value] || [], max: 30 }, { title: 'Autres marques', items: allBrands(), max: 8 }];
  }, function (typing) {
    var had = !st('model').hidden;
    if (!typing) mo.value = '';
    st('model').hidden = !br.value.trim();
    compose(); emit();
    if (!typing && !had && br.value.trim()) setTimeout(function () { mo.focus(); }, 0);
  });
  combo(mo, function () { return [{ items: REF.modele[eq.value + '|' + br.value.trim()] || [], max: 30 }]; }, function () { compose(); emit(); });

  // Reprend une installation déjà saisie (« Type · Marque · Modèle »).
  function restore() {
    if (!inst || !inst.value) return;
    var p = inst.value.split(' · ');
    if (!p[0]) return;
    var f = famOfType(c(), p[0]);
    fa.value = f; eq.value = p[0]; br.value = p[1] || ''; mo.value = p[2] || '';
  }
  if (cat) cat.addEventListener('change', function () { setHidden(fa, ''); setHidden(eq, ''); br.value = ''; mo.value = ''; compose(); render(); emit(); });
  restore(); render(); emit();
  box.refRestore = function () { restore(); render(); emit(); };
});
</script>
<?php
    return (string)ob_get_clean();
}

/**
 * Phrases toutes prêtes pour le rapport du technicien : un appui ajoute la phrase
 * à la zone de texte $targetId. Phrases du métier, sinon toutes.
 */
function ref_phrases_html(string $type, string $category, string $targetId): string
{
    $ref = ref_load();
    $list = $ref[$type][$category] ?? [];
    if (!$list) foreach ($ref[$type] as $l) $list = array_merge($list, $l);
    if (!$list) return '';
    return ta_pick_html($list, $targetId, 'ajout', 'Phrase toute prête : tapez pour chercher…');
}

/**
 * Liste déroulante avec recherche (sur une ligne) qui remplace les bulles de phrases : on tape
 * quelques lettres, les phrases correspondantes s'affichent, on en choisit une. Elle s'ajoute au
 * champ $targetId ($mode « ajout ») ou le remplace ($mode « remplace »). Script : assets/js/choix.js.
 */
function ta_pick_html(array $list, string $targetId, string $mode = 'ajout', string $placeholder = 'Tapez pour chercher…'): string
{
    $list = array_values(array_unique(array_filter(array_map(static fn($p) => trim((string)$p), $list), static fn($p) => $p !== '')));
    if (!$list) return '';
    return '<div class="ta-pick" data-target="'.e($targetId).'" data-mode="'.e($mode).'" data-options="'.e(json_encode($list, JSON_UNESCAPED_UNICODE)).'">'
        .'<input type="text" class="ta-input ta-pick-in" placeholder="'.e($placeholder).'" autocomplete="off" aria-label="'.e($placeholder).'" role="combobox" aria-expanded="false">'
        .'<ul class="ta-pick-list" role="listbox" hidden></ul></div>';
}
