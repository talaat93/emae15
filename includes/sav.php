<?php
declare(strict_types=1);
/**
 * Section SAV : fiches techniques par appareil (pressions de gaz, analyse de combustion, circuit
 * d'eau, fluide frigorigène, codes défaut, entretien), avec la source de chaque valeur.
 *
 * Table sav_fiches (migration v15.63), remplie une fois depuis includes/sav_seed.php ; le bureau
 * corrige ou complète ensuite depuis Dispatcher → SAV. Le technicien les consulte dans l'onglet
 * SAV de son application et depuis la fiche d'intervention (bouton « Fiche SAV »).
 */

function sav_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db_execute("CREATE TABLE IF NOT EXISTS sav_fiches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(120) NOT NULL,
            categorie VARCHAR(80) NOT NULL DEFAULT '',
            marque VARCHAR(80) NOT NULL DEFAULT '',
            modele VARCHAR(120) NOT NULL DEFAULT '',
            statut VARCHAR(20) NOT NULL DEFAULT 'complete',
            source_titre VARCHAR(400) NOT NULL DEFAULT '',
            source_url VARCHAR(600) NOT NULL DEFAULT '',
            contenu MEDIUMTEXT NOT NULL,
            updated_by VARCHAR(120) NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {}
}

/** Copie en base les fiches de départ absentes (une fiche déjà présente n'est jamais écrasée). */
function sav_seed_missing(): int
{
    sav_table();
    $n = 0;
    foreach (sav_seed_fiches() as $f) {
        try {
            if (db_fetch('SELECT id FROM sav_fiches WHERE slug = ?', [$f['slug']])) continue;
            db_execute('INSERT INTO sav_fiches (slug, categorie, marque, modele, statut, source_titre, source_url, contenu, updated_by) VALUES (?,?,?,?,?,?,?,?,?)', [
                $f['slug'], $f['categorie'], $f['marque'], $f['modele'], $f['statut'], $f['source_titre'], $f['source_url'],
                json_encode($f['contenu'], JSON_UNESCAPED_UNICODE), 'Fiches de départ',
            ]);
            $n++;
        } catch (Throwable $e) {}
    }
    return $n;
}

/**
 * Remplace par la version de départ les fiches jamais modifiées par le bureau (updated_by =
 * « Fiches de départ ») : seulement celles encore « à compléter », ou toutes ($aussiCompletes,
 * utilisé pour ajouter les notices d'entretien).
 */
function sav_seed_refresh(bool $aussiCompletes = false): int
{
    sav_table();
    $n = 0;
    foreach (sav_seed_fiches() as $f) {
        if ($f['statut'] !== 'complete') continue;
        try {
            $cur = db_fetch('SELECT statut, updated_by FROM sav_fiches WHERE slug = ?', [$f['slug']]);
            if (!$cur || ($cur['updated_by'] ?? '') !== 'Fiches de départ' || (!$aussiCompletes && $cur['statut'] !== 'a_completer')) continue;
            db_execute('UPDATE sav_fiches SET categorie = ?, marque = ?, modele = ?, statut = ?, source_titre = ?, source_url = ?, contenu = ? WHERE slug = ?', [
                $f['categorie'], $f['marque'], $f['modele'], $f['statut'], $f['source_titre'], $f['source_url'],
                json_encode($f['contenu'], JSON_UNESCAPED_UNICODE), $f['slug'],
            ]);
            $n++;
        } catch (Throwable $e) {}
    }
    return $n;
}

/** Contenu d'une fiche, toujours avec toutes ses rubriques. */
function sav_contenu(array $row): array
{
    $c = json_decode((string)($row['contenu'] ?? ''), true);
    $c = is_array($c) ? $c : [];
    return [
        'modeles'   => (string)($c['modeles'] ?? ''),
        'sections'  => array_values(array_filter((array)($c['sections'] ?? []), 'is_array')),
        'codes'     => array_values(array_filter((array)($c['codes'] ?? []), 'is_array')),
        'entretien' => array_values(array_filter((array)($c['entretien'] ?? []), 'is_array')),
        'remarque'  => (string)($c['remarque'] ?? ''),
        'entretien_page'     => max(0, (int)($c['entretien_page'] ?? 0)),
        'entretien_securite' => (string)($c['entretien_securite'] ?? ''),
    ];
}

function sav_all(): array
{
    sav_table();
    try { return db_fetch_all("SELECT * FROM sav_fiches ORDER BY (categorie = 'Repères communs') DESC, categorie, marque, modele"); }
    catch (Throwable $e) { return []; }
}

function sav_get(string $slug): ?array
{
    sav_table();
    try { return db_fetch('SELECT * FROM sav_fiches WHERE slug = ?', [$slug]); }
    catch (Throwable $e) { return null; }
}

/** Texte comparable : minuscules, sans accents ni ponctuation. */
function sav_norm(string $s): string
{
    $s = mb_strtolower($s, 'UTF-8');
    $s = strtr($s, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'û' => 'u', 'ü' => 'u', 'ç' => 'c']);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $s));
}

/**
 * Fiches correspondant à l'appareil d'une intervention (champ « installation_type », ex.
 * « Chaudière gaz · Saunier Duval · ThemaPlus Condens »). Fonction pure.
 * Retour : ['exacte' => fiche marque + modèle ou null, 'marque' => fiches de la même marque].
 */
function sav_match(string $appareil, array $fiches): array
{
    $t = ' '.sav_norm($appareil).' ';
    $exacte = null; $marque = [];
    if (trim($t) === '') return ['exacte' => null, 'marque' => []];
    foreach ($fiches as $f) {
        $m = sav_norm((string)$f['marque']);
        if ($m === '' || ($f['categorie'] ?? '') === 'Repères communs' || !str_contains($t, ' '.$m.' ')) continue;
        $marque[] = $f;
        $mod = sav_norm((string)$f['modele']);
        // Modèle : chaque mot significatif doit figurer (« thema plus condens » ≠ « themaplus »).
        $mots = array_filter(explode(' ', $mod), static fn($w) => strlen($w) >= 3 || ctype_digit($w));
        $tColle = str_replace(' ', '', $t);
        if ($mots && (array_reduce($mots, static fn($ok, $w) => $ok && str_contains($t, ' '.$w.' '), true) || str_contains($tColle, str_replace(' ', '', $mod)))) {
            $exacte = $exacte ?? $f;
        }
    }
    return ['exacte' => $exacte, 'marque' => $marque];
}

/* ── Édition depuis le dispatcher : rubriques écrites en texte simple, une ligne par valeur ── */

/** « ## Titre » puis « libellé | valeur | page » → sections. Fonction pure. */
function sav_sections_parse(string $txt): array
{
    $out = []; $cur = null;
    foreach (preg_split('/\R/u', $txt) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (str_starts_with($line, '##')) {
            if ($cur) $out[] = $cur;
            $cur = ['titre' => trim(ltrim($line, '#')), 'lignes' => []];
            continue;
        }
        $cur = $cur ?? ['titre' => 'Valeurs', 'lignes' => []];
        $p = array_map('trim', explode('|', $line));
        $cur['lignes'][] = [$p[0], $p[1] ?? '', $p[2] ?? ''];
    }
    if ($cur) $out[] = $cur;
    return $out;
}

function sav_sections_text(array $sections): string
{
    $t = [];
    foreach ($sections as $s) {
        $t[] = '## '.($s['titre'] ?? '');
        foreach ((array)($s['lignes'] ?? []) as $l) $t[] = rtrim(implode(' | ', array_map('strval', [$l[0] ?? '', $l[1] ?? '', $l[2] ?? ''])), ' |');
        $t[] = '';
    }
    return trim(implode("\n", $t));
}

/** « a | b | c » par ligne → listes ($n colonnes). Fonction pure. */
function sav_rows_parse(string $txt, int $n): array
{
    $out = [];
    foreach (preg_split('/\R/u', $txt) as $line) {
        if (trim($line) === '') continue;
        $p = array_map('trim', explode('|', $line));
        $out[] = array_slice(array_pad($p, $n, ''), 0, $n);
    }
    return $out;
}

function sav_rows_text(array $rows): string
{
    return implode("\n", array_map(static fn($r) => rtrim(implode(' | ', array_map('strval', $r)), ' |'), $rows));
}

/** Enregistre une fiche (création si $slug vide). Renvoie le slug, ou null si marque/modèle manquent. */
function sav_save(string $slug, array $in, string $by): ?string
{
    sav_table();
    $marque = mb_substr(trim((string)($in['marque'] ?? '')), 0, 80);
    $modele = mb_substr(trim((string)($in['modele'] ?? '')), 0, 120);
    if ($marque === '' || $modele === '') return null;
    $url = trim((string)($in['source_url'] ?? ''));
    if ($url !== '' && !preg_match('#^https?://#i', $url)) $url = '';
    $contenu = [
        'modeles'   => mb_substr(trim((string)($in['modeles'] ?? '')), 0, 400),
        'sections'  => sav_sections_parse((string)($in['sections'] ?? '')),
        'codes'     => sav_rows_parse((string)($in['codes'] ?? ''), 3),
        'entretien' => sav_rows_parse((string)($in['entretien'] ?? ''), 2),
        'entretien_page'     => max(0, min(2000, (int)($in['entretien_page'] ?? 0))),
        'entretien_securite' => mb_substr(trim((string)($in['entretien_securite'] ?? '')), 0, 600),
        'remarque'  => mb_substr(trim((string)($in['remarque'] ?? '')), 0, 1000),
    ];
    $statut = ($in['statut'] ?? '') === 'a_completer' ? 'a_completer' : 'complete';
    $vals = [mb_substr(trim((string)($in['categorie'] ?? '')), 0, 80), $marque, $modele, $statut,
        mb_substr(trim((string)($in['source_titre'] ?? '')), 0, 400), mb_substr($url, 0, 600), json_encode($contenu, JSON_UNESCAPED_UNICODE), mb_substr($by, 0, 120)];
    if ($slug !== '' && sav_get($slug)) {
        db_execute('UPDATE sav_fiches SET categorie = ?, marque = ?, modele = ?, statut = ?, source_titre = ?, source_url = ?, contenu = ?, updated_by = ? WHERE slug = ?', array_merge($vals, [$slug]));
        return $slug;
    }
    $base = trim(preg_replace('/\s+/', '-', sav_norm($marque.' '.$modele)), '-') ?: 'fiche';
    $new = $base; $i = 2;
    while (sav_get($new)) $new = $base.'-'.$i++;
    db_execute('INSERT INTO sav_fiches (categorie, marque, modele, statut, source_titre, source_url, contenu, updated_by, slug) VALUES (?,?,?,?,?,?,?,?,?)', array_merge($vals, [$new]));
    return $new;
}

/** Nom affiché : « Marque Modèle » (le modèle seul pour les repères communs). */
function sav_nom(array $f): string
{
    return ($f['marque'] ?? '') === 'Toutes marques' ? (string)$f['modele'] : trim($f['marque'].' '.$f['modele']);
}

/** Lien vers la notice ouverte à la page de l'entretien (#page=N, compris par les lecteurs PDF). */
function sav_lien_entretien(array $fiche): string
{
    $url = (string)($fiche['source_url'] ?? '');
    $p = sav_contenu($fiche)['entretien_page'];
    if ($url === '' || !preg_match('#^https?://#i', $url)) return '';
    return $p > 0 ? preg_replace('/#.*$/', '', $url).'#page='.$p : $url;
}

/** Rappel de sécurité affiché en tête de chaque fiche. */
function sav_rappel(): string
{
    return 'Valeurs relevées dans la notice du fabricant indiquée. Vérifiez toujours la plaque signalétique et la notice de l\'appareil avant tout réglage de gaz ou de combustion.';
}
