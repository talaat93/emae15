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
function ref_seed_v2_db(): int
{
    $rows = ref_seed_v2_rows(require __DIR__.'/referentiel_v2_seed.php');
    $have = [];
    try {
        foreach (db_fetch_all('SELECT type, category, label FROM preset_items') as $r) {
            $have[$r['type'].'#'.mb_strtolower(trim((string)$r['category']).'#'.trim((string)$r['label']), 'UTF-8')] = true;
        }
    } catch (Throwable $e) { return 0; }
    $n = 0; $order = 1000;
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
 * Choix en cascade de l'appareil : famille → type → marque → modèle, puis types de panne de la
 * famille (un clic les ajoute). Options : cat = id du champ métier, install = id du champ
 * « Type d'installation » (rempli « Type · Marque · Modèle »), fault = id du champ panne,
 * fault_mode = 'append' (zone de texte) ou 'set' (champ court).
 * Émet l'événement « refchange » (detail : cat, fam, type, brand, model) et expose les listes
 * dans window.EMAE_REF pour les autres éléments de la page (intitulés, suggestions).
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
  <div class="ref-row">
    <label>Famille<select class="d-input" data-r="fam"><option value="">—</option></select></label>
    <label>Type d'appareil<select class="d-input" data-r="equip"><option value="">—</option></select></label>
    <label>Marque<select class="d-input" data-r="brand"><option value="">—</option></select></label>
    <label>Modèle<input class="d-input" data-r="model" list="<?= $uid ?>-models" placeholder="Choisir ou écrire"><datalist id="<?= $uid ?>-models"></datalist></label>
  </div>
  <div class="ref-pannes-k">Types de panne fréquents <small>(un clic pour l'ajouter)</small></div>
  <div class="ref-pannes" data-r="pannes"><span class="ref-empty">Choisissez d'abord le métier.</span></div>
</div>
<style>
.ref-picker { background: var(--d-card-2, #f6f8fb); border: 1px solid var(--d-border, #e4e8ee); border-radius: 8px; padding: .75rem; margin-bottom: 1rem; }
.ref-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .5rem .75rem; }
.ref-row label { display: flex; flex-direction: column; gap: .25rem; font-size: .76rem; font-weight: 600; color: var(--d-t2, #5a6a82); }
.ref-row label[hidden] { display: none; }
.ref-row select, .ref-row input { width: 100%; font-size: .85rem; }
.ref-pannes-k { font-size: .76rem; font-weight: 600; color: var(--d-t2, #5a6a82); margin: .7rem 0 .35rem; }
.ref-pannes-k small { font-weight: 400; }
.ref-pannes { display: flex; flex-wrap: wrap; gap: .35rem; }
.ref-pannes button { border: 1px solid rgba(240,123,29,.35); background: #fff; color: var(--d-t1, #17223b); border-radius: 99px; padding: .25rem .65rem; font-size: .8rem; cursor: pointer; }
.ref-pannes button:hover, .ref-pannes button.on { background: rgba(240,123,29,.12); }
.ref-empty { font-size: .8rem; color: var(--d-t3, #8c99ad); }
@media (max-width: 640px) { .ref-row { grid-template-columns: 1fr; } }
</style>
<script>
// Lancé une fois la page chargée : les champs à remplir sont placés après ce sélecteur.
document.addEventListener('DOMContentLoaded', function () {
  var REF = <?= $data ?>, CFG = <?= $cfg ?>, box = document.getElementById(<?= json_encode($uid) ?>);
  window.EMAE_REF = REF;
  var OTHER = '__autres';
  var q = function (r) { return box.querySelector('[data-r="' + r + '"]'); };
  var cat = document.getElementById(CFG.cat), inst = document.getElementById(CFG.install), fault = document.getElementById(CFG.fault);
  var fa = q('fam'), eq = q('equip'), br = q('brand'), mo = q('model'), dl = document.getElementById(<?= json_encode($uid.'-models') ?>), pa = q('pannes');
  function fill(sel, items, keep, labels) {
    var v = keep !== undefined ? keep : sel.value; sel.innerHTML = '<option value="">—</option>';
    items.forEach(function (l) { var o = document.createElement('option'); o.value = l; o.textContent = (labels && labels[l]) || l; sel.appendChild(o); });
    sel.value = (v && items.indexOf(v) >= 0) ? v : '';
  }
  var c = function () { return cat ? cat.value : ''; };
  function allEquip() { var s = []; Object.keys(REF.equipement).forEach(function (k) { REF.equipement[k].forEach(function (l) { if (s.indexOf(l) < 0) s.push(l); }); }); return s; }
  function famsOf(m) { return REF.famille[m] || []; }
  function typesOf(m, f) {
    if (f === OTHER) return leftovers(m);
    if (f) return REF.type_app[m + '|' + f] || [];
    var s = [];
    famsOf(m).forEach(function (x) { (REF.type_app[m + '|' + x] || []).forEach(function (t) { if (s.indexOf(t) < 0) s.push(t); }); });
    leftovers(m).forEach(function (t) { if (s.indexOf(t) < 0) s.push(t); });
    return s.length ? s : (REF.equipement[m] || allEquip());
  }
  // Appareils du métier rangés dans aucune famille (ajoutés à la main dans « Listes prédéfinies »).
  function leftovers(m) {
    var inFam = []; famsOf(m).forEach(function (x) { inFam = inFam.concat(REF.type_app[m + '|' + x] || []); });
    return (REF.equipement[m] || []).filter(function (t) { return inFam.indexOf(t) < 0; });
  }
  function famOfType(m, t) {
    var f = famsOf(m).filter(function (x) { return (REF.type_app[m + '|' + x] || []).indexOf(t) >= 0; })[0];
    return f || (leftovers(m).indexOf(t) >= 0 && famsOf(m).length ? OTHER : '');
  }
  function emit() {
    box.dispatchEvent(new CustomEvent('refchange', { bubbles: true, detail: { cat: c(), fam: fa.value === OTHER ? '' : fa.value, type: eq.value, brand: br.value, model: mo.value.trim() } }));
  }
  function onCat() {
    var m = c(), fams = famsOf(m).slice(), labels = {};
    if (fams.length && leftovers(m).length) { fams.push(OTHER); labels[OTHER] = 'Autres appareils'; }
    fill(fa, fams, undefined, labels);
    fa.closest('label').hidden = !fams.length;
    onFam(true);
  }
  function onFam(keepType) {
    fill(eq, typesOf(c(), fa.value), keepType ? eq.value : '');
    onEquip(); pannes();
  }
  function onEquip() { fill(br, REF.marque[eq.value] || []); onBrand(); }
  function onBrand() {
    dl.innerHTML = '';
    (REF.modele[eq.value + '|' + br.value] || []).forEach(function (l) { var o = document.createElement('option'); o.value = l; dl.appendChild(o); });
    mo.placeholder = dl.children.length ? 'Choisir (' + dl.children.length + ') ou écrire' : 'Écrire le modèle';
  }
  function pannes() {
    var m = c(), f = fa.value && fa.value !== OTHER ? fa.value : '';
    var list = (f && REF.panne[m + '|' + f]) || REF.panne[m] || [];
    pa.innerHTML = '';
    if (!list.length) { pa.innerHTML = '<span class="ref-empty">' + (m ? 'Aucune panne listée pour ce métier (à ajouter dans Listes prédéfinies).' : 'Choisissez d\'abord le métier.') + '</span>'; return; }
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
  function compose() {
    if (!inst) return;
    inst.value = eq.value ? [eq.value, br.value, mo.value.trim()].filter(Boolean).join(' · ') : '';
    inst.dispatchEvent(new Event('change', { bubbles: true }));
  }
  // Reprend une installation déjà saisie (« Type · Marque · Modèle »).
  function restore() {
    if (!inst || !inst.value) return;
    var p = inst.value.split(' · ');
    if (!p[0]) return;
    var f = famOfType(c(), p[0]);
    if (f) { fa.value = f; }
    fill(eq, typesOf(c(), fa.value), p[0]);
    if (eq.value !== p[0]) return;
    fill(br, REF.marque[eq.value] || [], p[1] || ''); onBrand(); if (p[2]) mo.value = p[2];
    pannes();
  }
  if (cat) cat.addEventListener('change', function () { onCat(); emit(); });
  fa.addEventListener('change', function () { onFam(false); compose(); emit(); });
  eq.addEventListener('change', function () {
    // Type choisi sans famille : la famille se met toute seule.
    if (!fa.value && eq.value) { var f = famOfType(c(), eq.value); if (f) { fa.value = f; pannes(); } }
    onEquip(); mo.value = ''; compose(); emit();
  });
  br.addEventListener('change', function () { onBrand(); mo.value = ''; compose(); emit(); });
  mo.addEventListener('input', function () { compose(); emit(); });
  onCat(); restore(); emit();
  // Recherche dans les listes longues (marques…), qui suit les choix de la cascade.
  if (window.emaeSelectRecherche) [fa, eq, br].forEach(function (s) { window.emaeSelectRecherche(s); });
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
