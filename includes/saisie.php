<?php
declare(strict_types=1);
/**
 * Saisie intelligente (livraison 31) : types de voie, noms de rue courants, prénoms et noms
 * (liste nationale, includes/data/prenoms.txt et noms.txt), et mots appris au fil des fiches.
 *
 * Mots appris : rangés dans preset_items, modifiables dans « Listes prédéfinies › Mots appris » :
 *   'appris_rue'    catégorie = code postal (rue complète, ex. « rue des Lilas »)
 *   'appris_prenom' / 'appris_nom'
 *   'appris_panne'  catégorie = « métier|famille » (ou métier) ; panne écrite à la main
 * La colonne preset_items.uses compte les utilisations : les plus utilisés sont proposés d'abord.
 * Marques et modèles nouveaux vont directement dans les listes 'marque' et 'modele'.
 */

/** Types de voie : libellé et abréviations reconnues. */
function saisie_voies(): array
{
    return [
        ['rue', ['r', 'ru']], ['route', ['rte']], ['résidence', ['res', 'rés', 'resid']], ['ruelle', []],
        ['avenue', ['av', 'ave', 'avn']], ['boulevard', ['bd', 'bld', 'blvd', 'boul', 'bou']], ['chemin', ['ch', 'che', 'chem']],
        ['chaussée', ['chs']], ['allée', ['all', 'al']], ['impasse', ['imp']], ['place', ['pl']], ['quai', ['qu', 'qai']],
        ['cours', ['crs']], ['square', ['sq']], ['passage', ['pass', 'pas']], ['faubourg', ['fg', 'fbg']],
        ['lotissement', ['lot', 'lt']], ['hameau', ['ham']], ['lieu-dit', ['ld', 'lieudit']], ['sentier', ['sent', 'sen']],
        ['promenade', ['prom']], ['esplanade', ['esp']], ['parvis', []], ['rond-point', ['rpt', 'rp']], ['voie', []],
        ['cité', ['cit']], ['domaine', ['dom']], ['villa', []], ['montée', ['mte']], ['carrefour', ['car']],
    ];
}

/**
 * Noms de rue parmi les plus répandus en France (sans le type de voie). Ils sont proposés après
 * le type choisi : « rue » + « de la République ».
 */
function saisie_rues_courantes(): array
{
    return [
        'de l\'Église', 'de la Mairie', 'de la Gare', 'du Moulin', 'des Écoles', 'du Château', 'de la République', 'Victor Hugo',
        'Pasteur', 'Jean Jaurès', 'du Général de Gaulle', 'Charles de Gaulle', 'de la Liberté', 'de la Paix', 'de la Fontaine',
        'du Stade', 'du Calvaire', 'du Lavoir', 'du Cimetière', 'de la Croix', 'du Bois', 'de la Forêt', 'des Vignes', 'des Prés',
        'des Champs', 'des Jardins', 'des Tilleuls', 'des Lilas', 'des Acacias', 'des Peupliers', 'des Chênes', 'des Platanes',
        'des Marronniers', 'des Érables', 'des Saules', 'des Charmes', 'des Roses', 'des Mimosas', 'des Violettes', 'des Bleuets',
        'des Coquelicots', 'des Jonquilles', 'des Primevères', 'des Hirondelles', 'des Alouettes', 'des Mésanges', 'des Fauvettes',
        'des Rossignols', 'du Pont', 'de la Rivière', 'du Lac', 'de l\'Étang', 'de la Source', 'du Puits', 'du Four', 'de la Forge',
        'de la Poste', 'du Commerce', 'de l\'Industrie', 'de l\'Usine', 'de la Carrière', 'de Paris', 'Nationale', 'Haute', 'Basse',
        'Neuve', 'du Centre', 'du Soleil', 'du Marché', 'des Halles', 'de la Tour', 'des Remparts', 'des Fossés', 'de la Porte',
        'de l\'Hôpital', 'du Collège', 'des Sports', 'du Parc', 'de la Résistance', 'du 8 Mai 1945', 'du 11 Novembre',
        'du 19 Mars 1962', 'du 14 Juillet', 'du Maréchal Foch', 'du Maréchal Leclerc', 'du Maréchal Joffre', 'du Général Leclerc',
        'Jean Moulin', 'Jules Ferry', 'Louis Pasteur', 'Gambetta', 'Carnot', 'Voltaire', 'Jean-Jacques Rousseau', 'Émile Zola',
        'Anatole France', 'd\'Alsace-Lorraine', 'Paul Bert', 'Clemenceau', 'Pierre Curie', 'Pierre et Marie Curie', 'Albert Camus',
        'Jacques Prévert', 'Georges Brassens', 'Antoine de Saint-Exupéry', 'Molière', 'Racine', 'Jean de La Fontaine', 'Lamartine',
        'Alphonse Daudet', 'Frédéric Mistral', 'Edmond Rostand', 'Henri Barbusse', 'Gabriel Péri', 'Paul Vaillant-Couturier',
        'Salvador Allende', 'Pablo Picasso', 'Danielle Casanova', 'Thiers', 'Saint-Martin', 'Saint-Pierre', 'Saint-Jean',
        'Saint-Michel', 'Notre-Dame', 'Sainte-Anne', 'de l\'Abbé Pierre', 'du Docteur Schweitzer', 'Robespierre', 'Danton',
        'Montesquieu', 'Diderot', 'Condorcet', 'Hoche', 'Kléber', 'Marceau', 'Mozart', 'Beethoven', 'Berlioz', 'Debussy', 'Ravel',
        'Bizet', 'de Verdun', 'de Stalingrad', 'de la Libération', 'des Déportés', 'des Anciens Combattants', 'des Fusillés',
        'des Martyrs', 'de Lattre de Tassigny', 'Aristide Briand', 'Léon Blum', 'Jean Mermoz', 'Roger Salengro', 'Louis Blériot',
        'du Président Wilson', 'Georges Clemenceau', 'Maurice Ravel', 'des Fleurs', 'des Pins', 'des Sapins', 'des Cerisiers',
        'des Pommiers', 'des Noyers', 'des Bouleaux', 'des Vergers', 'des Mûriers', 'des Genêts', 'des Bruyères', 'de la Vallée',
        'de la Plaine', 'de la Colline', 'du Plateau', 'du Port', 'de la Plage', 'de la Mer', 'des Mouettes', 'des Dunes',
    ];
}

/** Liste nationale (une valeur par ligne, lignes « # » ignorées). */
function saisie_liste(string $fichier): array
{
    $l = @file(__DIR__.'/data/'.basename($fichier), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    return array_values(array_filter(array_map('trim', $l), static fn($x) => $x !== '' && $x[0] !== '#'));
}

/** Clé de comparaison : minuscules, sans accents ni ponctuation. */
function saisie_cle(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i',
                    'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae']);
    return trim((string)preg_replace('/[^a-z0-9]+/', ' ', $s));
}

/**
 * Rue d'une adresse, sans le numéro : « 12 bis, rue des Lilas » → « rue des Lilas ».
 * null si ce n'est pas une rue reconnaissable (pas de type de voie, trop court…). Fonction pure.
 */
function saisie_rue(string $adresse): ?string
{
    $a = trim((string)preg_replace('/\s+/u', ' ', $adresse));
    $a = trim((string)preg_replace('/^\d+\s*(bis|ter|quater|[a-d])?\b\s*,?\s*/iu', '', $a));
    if (mb_strlen($a) < 5 || mb_strlen($a) > 80 || preg_match('/\d{5}/', $a)) return null;
    $first = saisie_cle((string)strtok($a, ' '));
    $types = [];
    foreach (saisie_voies() as [$v, $ab]) { $types[] = saisie_cle($v); foreach ($ab as $x) $types[] = saisie_cle($x); }
    if (!in_array($first, $types, true) && !preg_match('/^grande rue\b/iu', $a)) return null;
    // Abréviation de tête remplacée par le type complet (« bd » → « boulevard »).
    foreach (saisie_voies() as [$v, $ab]) {
        if (in_array($first, array_map('saisie_cle', $ab), true)) { $a = $v.mb_substr($a, mb_strlen((string)strtok($a, ' '))); break; }
    }
    if (preg_match('/^grande rue\b/iu', $a)) return 'Grande Rue'.mb_substr($a, 10);
    return mb_strtolower(mb_substr($a, 0, 1)).mb_substr($a, 1);
}

/**
 * Lignes de panne écrites à la main à retenir : ni trop courtes ni trop longues, sans numéro de
 * téléphone ni e-mail, absentes des listes connues. Fonction pure.
 */
function saisie_pannes_nouvelles(string $texte, array $connues): array
{
    $known = array_flip(array_map('saisie_cle', $connues));
    $out = [];
    foreach (preg_split('/[\r\n;]+/', $texte) as $l) {
        $l = trim((string)preg_replace('/\s+/u', ' ', (string)$l), " \t.,-");
        if (mb_strlen($l) < 8 || mb_strlen($l) > 90) continue;
        if (preg_match('/\d{6,}|@|https?:/u', str_replace(' ', '', $l))) continue;
        $k = saisie_cle($l);
        if ($k === '' || isset($known[$k]) || isset($out[$k])) continue;
        $out[$k] = mb_strtoupper(mb_substr($l, 0, 1)).mb_substr($l, 1);
    }
    return array_values($out);
}

/** Ajoute un mot appris, ou compte une utilisation de plus s'il existe déjà. */
function saisie_retenir(string $type, string $category, string $label): void
{
    $label = trim($label);
    if ($label === '' || mb_strlen($label) > 120) return;
    try {
        $row = db_fetch('SELECT id FROM preset_items WHERE type = ? AND category = ? AND LOWER(label) = LOWER(?) LIMIT 1', [$type, $category, $label]);
        if ($row) { db_execute('UPDATE preset_items SET uses = uses + 1 WHERE id = ?', [(int)$row['id']]); return; }
        db_execute('INSERT INTO preset_items (type, category, label, sort_order, uses) VALUES (?,?,?,?,1)', [$type, $category, $label, 9000]);
    } catch (Throwable $e) { error_log('[EMAE saisie] '.$e->getMessage()); }
}

/**
 * Retient ce qui est nouveau dans une fiche : rue (par code postal), prénom et nom absents de la
 * liste nationale, marque et modèle absents des listes de l'appareil, pannes écrites à la main.
 * $o : firstname, lastname, address, postal, category, famille, installation, fault.
 */
function saisie_apprendre(array $o): void
{
    if (($rue = saisie_rue((string)($o['address'] ?? ''))) !== null) saisie_retenir('appris_rue', preg_replace('/\D/', '', (string)($o['postal'] ?? '')) ?: '', $rue);
    static $pre = null, $nom = null;
    $pre ??= array_flip(array_map('saisie_cle', saisie_liste('prenoms.txt')));
    $nom ??= array_flip(array_map('saisie_cle', saisie_liste('noms.txt')));
    $fn = trim((string)($o['firstname'] ?? '')); $ln = trim((string)($o['lastname'] ?? ''));
    if ($fn !== '' && mb_strlen($fn) <= 40 && !isset($pre[saisie_cle($fn)])) saisie_retenir('appris_prenom', '', $fn);
    if ($ln !== '' && mb_strlen($ln) <= 40 && !isset($nom[saisie_cle($ln)])) saisie_retenir('appris_nom', '', $ln);

    // Marque et modèle : « Type · Marque · Modèle ».
    $p = array_map('trim', explode(' · ', (string)($o['installation'] ?? '')));
    $ref = function_exists('ref_load') ? ref_load() : ['marque' => [], 'modele' => [], 'panne' => []];
    if (!empty($p[0]) && !empty($p[1]) && mb_strlen($p[1]) <= 60) {
        $inList = in_array(saisie_cle($p[1]), array_map('saisie_cle', $ref['marque'][$p[0]] ?? []), true);
        if (!$inList) saisie_retenir('marque', $p[0], $p[1]);
        if (!empty($p[2]) && mb_strlen($p[2]) <= 60 && !in_array(saisie_cle($p[2]), array_map('saisie_cle', $ref['modele'][$p[0].'|'.$p[1]] ?? []), true)) {
            saisie_retenir('modele', mb_substr($p[0].'|'.$p[1], 0, 120), $p[2]);
        }
    }
    // Pannes écrites à la main.
    $cat = (string)($o['category'] ?? ''); $fam = trim((string)($o['famille'] ?? ''));
    if (str_starts_with($fam, '__')) $fam = '';   // « Autres appareils »
    if ($cat !== '' && trim((string)($o['fault'] ?? '')) !== '') {
        $key = $fam !== '' ? $cat.'|'.$fam : $cat;
        $known = array_merge($ref['panne'][$key] ?? [], $ref['panne'][$cat] ?? [], function_exists('newiv_info_phrases') ? newiv_info_phrases() : []);
        foreach (saisie_pannes_nouvelles((string)$o['fault'], $known) as $l) saisie_retenir('appris_panne', $key, $l);
    }
}

/** Données envoyées au navigateur pour les suggestions (listes + mots appris, les plus utilisés d'abord). */
function saisie_donnees(): array
{
    $appris = ['appris_rue' => [], 'appris_prenom' => [], 'appris_nom' => [], 'appris_panne' => []];
    try {
        foreach (db_fetch_all("SELECT type, category, label FROM preset_items WHERE active = 1 AND type IN ('appris_rue','appris_prenom','appris_nom','appris_panne') ORDER BY uses DESC, id DESC LIMIT 3000") as $r) {
            $appris[$r['type']][] = ['c' => (string)$r['category'], 'l' => (string)$r['label']];
        }
    } catch (Throwable $e) {}
    return [
        'voies'   => array_map(static fn($v) => ['l' => $v[0], 'a' => $v[1]], saisie_voies()),
        'rues'    => saisie_rues_courantes(),
        'prenoms' => saisie_liste('prenoms.txt'),
        'noms'    => saisie_liste('noms.txt'),
        'appris'  => $appris,
    ];
}
