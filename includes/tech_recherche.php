<?php
declare(strict_types=1);
/**
 * Application technicien : recherche dans toutes ses interventions (aujourd'hui, à venir,
 * terminées), quel que soit l'onglet ouvert. Appelé par tech/dashboard.php.
 */

/** Texte comparable : minuscules, sans accents ni ponctuation. */
function tr_norm(string $s): string
{
    $s = strtr(mb_strtolower($s, 'UTF-8'), ['à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','í'=>'i','ñ'=>'n','ô'=>'o','ö'=>'o','ó'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u','ÿ'=>'y','œ'=>'oe','æ'=>'ae']);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $s));
}

/**
 * Lignes dont les champs contiennent tous les mots tapés, dans n'importe quel ordre.
 * Un numéro de téléphone se cherche avec ou sans espaces, en 06… ou en +33 6….
 */
function tr_filtrer(array $lignes, string $q, array $champs, array $telephones = []): array
{
    $mots = array_filter(explode(' ', tr_norm($q)), static fn($m) => $m !== '');
    if (!$mots) return [];
    $chiffres = tr_tel($q);
    $parTel = strlen($chiffres) >= 4 && !preg_match('/[a-z]/i', $q);
    return array_values(array_filter($lignes, static function (array $l) use ($mots, $champs, $telephones, $chiffres, $parTel) {
        if ($parTel) foreach ($telephones as $t) if (str_contains(tr_tel((string)($l[$t] ?? '')), $chiffres)) return true;
        $texte = tr_norm(implode(' ', array_map(static fn($c) => (string)($l[$c] ?? ''), $champs)));
        foreach ($mots as $m) if (!str_contains($texte, $m)) return false;
        return true;
    }));
}

function tr_tel(string $t): string
{
    $n = preg_replace('/\D+/', '', $t);
    return preg_replace('/^(0033|33|0)(?=\d)/', '', $n);
}

/** Adresse d'une liste d'interventions, dans le même onglet et avec la même recherche. */
function tr_liste_url(string $v, string $q = ''): string
{
    $p = array_filter(['v' => in_array($v, ['next', 'done'], true) ? $v : '', 'q' => trim($q)], static fn($x) => $x !== '');
    return 'tech/dashboard.php'.($p ? '?'.http_build_query($p) : '');
}
