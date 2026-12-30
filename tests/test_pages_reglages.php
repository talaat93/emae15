<?php
declare(strict_types=1);
/** Livraison 47 : techniciens, tarifs, fiches SAV, listes prédéfinies, réglages, planning et carte, titres courts et sans pictogrammes. */
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }
$lire = static fn(string $p): string => (string)file_get_contents($ROOT.'/dispatcher/'.$p.'.php');
$tp = $lire('techniciens'); $ta = $lire('tarifs'); $sv = $lire('sav'); $ps = $lire('presets'); $st = $lire('settings'); $ca = $lire('calendar'); $mp = $lire('map');

echo "\n1. Techniciens\n";
check('une carte par technicien, initiales et téléphone cliquable', str_contains($tp, 'class="tp-card"') && str_contains($tp, 'cl_initiales(') && str_contains($tp, 'href="tel:'), true);
check('métiers en pastilles, mêmes champs envoyés', str_contains($tp, 'class="d-chip"') && str_contains($tp, 'name="skills[]"') && str_contains($tp, 'name="base_address"') && str_contains($tp, 'name="max_per_day"') && str_contains($tp, 'name="work_start"') && str_contains($tp, 'name="work_end"'), true);
check('enregistrement inchangé', str_contains($tp, "UPDATE technicians SET skills = ?, base_address = ?"), true);
check('recherche dans la liste adaptée aux cartes', str_contains($tp, "'.tp-grid > form.tp-card'"), true);

echo "\n2. Tarifs, fiches SAV, listes\n";
check('tarifs : aide en une phrase courte', str_contains($ta, 'Tous les montants partent de cette grille') && !str_contains($ta, 'sinon 20 % — modifiable'), true);
check('SAV : liste claire avec état en pastille', str_contains($sv, 'class="sv-row"') && str_contains($sv, "'À compléter' : 'Complète'"), true);
check('SAV : retour « ‹ Fiches » et plus de flash en double', str_contains($sv, 'class="sv-back"') && !str_contains($sv, "flash('success')): ?>"), true);
check('SAV : recherche dans la liste suit la nouvelle liste', str_contains($sv, "'items' => '.sv-row'"), true);
check('« Gestion des presets » devient « Listes prédéfinies »', str_contains($ps, "'Listes prédéfinies'") && !str_contains($ps, 'Gestion des presets') && !str_contains($ps, 'Preset ajouté'), true);
check('listes : onglets en pastilles, catégories sans capitales orange', str_contains($ps, 'class="ps-tabs"') && !str_contains($ps, 'text-transform:uppercase') && !str_contains($ps, '#F07B1D'), true);

echo "\n3. Réglages, planning, carte\n";
check('réglages : rubriques en pastilles', str_contains($st, 'class="st-tabs"') && str_contains($st, "aria-current=\"page\""), true);
check('planning : titre court', str_contains($ca, '<div class="d-topbar-title">Planning</div>') && !str_contains($ca, 'Calendrier des interventions'), true);
check('carte : titre court', str_contains($mp, '<div class="d-topbar-title">Carte</div>') && !str_contains($mp, 'Carte GPS des interventions'), true);
check('carte : plus de pictogramme camionnette', !str_contains($mp, '🚐'), true);
check('carte : pastille du technicien = initiales en lettres seules', str_contains($mp, ".replace(/[^A-Za-zÀ-ÖØ-öø-ÿ]/g, '')"), true);
check('carte : compteur en interventions', str_contains($mp, "' intervention' + (markers.length > 1 ? 's' : '')"), true);

echo "\n4. Sombre automatique sur téléphone\n";
$css = (string)file_get_contents($ROOT.'/assets/css/dispatcher.css');
$hd = (string)file_get_contents($ROOT.'/dispatcher/partials/header.php');
foreach (['techniciens', 'tarifs', 'sav', 'presets', 'settings', 'calendar', 'map'] as $p) {
    check("$p : sombre automatique demandé", str_contains($lire($p), '$mobileDark  = true;'), true);
}
check('l\'en-tête pose la classe m-sombre seulement si demandé', str_contains($hd, "!empty(\$mobileDark) ? ' m-sombre' : ''"), true);
check('bloc sombre réservé au téléphone', str_contains($css, "@media (max-width: 768px) and (prefers-color-scheme: dark) {\n  body.m-sombre {"), true);
check('champs, pastilles, planning et carte couverts', str_contains($css, 'body.m-sombre input:not([type=checkbox])') && str_contains($css, 'body.m-sombre .d-chip input:checked + span') && str_contains($css, 'body.m-sombre .fc {') && str_contains($css, 'body.m-sombre .leaflet-bar a'), true);
check('listes : une seule sorte de pastille', substr_count($ps, '<span class="ps-chip">') === 5 && !str_contains($ps, 'rgba(6,182,212'), true);
check('encadrés d\'avertissement en classe commune', str_contains($sv, 'class="d-note-warn"') && str_contains($st, 'class="d-note-warn"'), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
