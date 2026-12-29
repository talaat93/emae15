<?php
declare(strict_types=1);
/**
 * Codes postaux et communes de France : liste officielle enregistrée dans le site
 * (includes/data/codes_postaux.txt, une ligne « code postal;commune », 35 683 lignes).
 * Source : fichier national des codes postaux de la Base Adresse Nationale (paquet
 * « codes-postaux » 4.1.2), construit à partir du Code officiel géographique de l'INSEE
 * et du fichier FIMOCT de la DGFiP. Aucun service extérieur n'est appelé.
 */

/** Lignes [code postal, commune] (lues une fois par requête). */
function cpost_lines(): array
{
    static $lines = null;
    if ($lines !== null) return $lines;
    $lines = [];
    $raw = @file(__DIR__.'/data/codes_postaux.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($raw ?: [] as $l) {
        $p = explode(';', $l, 2);
        if (count($p) === 2) $lines[] = $p;
    }
    return $lines;
}

/** Nom pour la recherche : minuscules, sans accents, « St » = « Saint », tirets et apostrophes en espaces. */
function cpost_norm(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
                    'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
                    'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae', '-' => ' ', '\'' => ' ', '’' => ' ']);
    $s = ' '.trim((string)preg_replace('/\s+/', ' ', $s)).' ';
    $s = str_replace([' st ', ' ste '], [' saint ', ' sainte '], $s);
    return trim($s);
}

/** Ville à écrire sur la fiche : « Paris 16e Arrondissement » → « Paris » (idem Lyon, Marseille). */
function cpost_city(string $commune): string
{
    return (string)preg_replace('/^(Paris|Lyon|Marseille) \d+(er|e) Arrondissement$/u', '$1', $commune);
}

/**
 * Recherche. $q en chiffres (2 au moins) : codes postaux qui commencent par $q.
 * $q en lettres (2 au moins) : communes dont le nom commence par $q, puis qui le contiennent.
 * Retour : [['cp' => '21000', 'commune' => 'Dijon', 'ville' => 'Dijon'], …]. Fonction pure si $lines est fourni.
 */
function cpost_search(string $q, ?array $lines = null, int $limit = 30): array
{
    $lines ??= cpost_lines();
    $q = trim($q);
    $out = [];
    $add = static function (array $l) use (&$out) { $out[] = ['cp' => $l[0], 'commune' => $l[1], 'ville' => cpost_city($l[1])]; };
    if (preg_match('/^\d{2,5}$/', $q)) {
        foreach ($lines as $l) {
            if (str_starts_with($l[0], $q)) { $add($l); if (count($out) >= $limit) break; }
        }
        return $out;
    }
    $n = cpost_norm($q);
    if (mb_strlen($n) < 2) return [];
    $starts = []; $contains = [];
    foreach ($lines as $l) {
        $ln = cpost_norm($l[1]);
        if (str_starts_with($ln, $n)) $starts[] = $l;
        elseif (count($contains) < $limit && str_contains($ln, $n)) $contains[] = $l;
    }
    // Les noms les plus courts d'abord (« Dijon » avant « Dijon-sur-… »).
    // (« Paris » compte pour ses arrondissements, classés par code postal.)
    usort($starts, static fn($a, $b) => [mb_strlen(cpost_city($a[1])), cpost_city($a[1]), $a[0]] <=> [mb_strlen(cpost_city($b[1])), cpost_city($b[1]), $b[0]]);
    foreach (array_slice(array_merge($starts, $contains), 0, $limit) as $l) $add($l);
    return $out;
}
