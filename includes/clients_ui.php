<?php
declare(strict_types=1);
/**
 * Liste et fiche client façon Contacts (livraison 44) : initiales, lettre de groupe, ancienneté.
 * Fonctions pures, testées sans base (tests/test_clients_ui.php).
 */

/** Initiales : « DP » pour Durand Paul ; « ? » si le nom est vide. */
function cl_initiales(?string $last, ?string $first = null): string
{
    $s = '';
    foreach ([$last, $first] as $p) {
        $p = trim((string)$p);
        if ($p !== '') $s .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return $s !== '' ? $s : '?';
}

/** Lettre de groupe, sans accent : « É » → « E » ; chiffre ou signe → « # ». */
function cl_lettre(?string $last): string
{
    $c = mb_substr(trim((string)$last), 0, 1, 'UTF-8');
    $c = strtr($c, ['É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'é' => 'E', 'è' => 'E', 'ê' => 'E', 'ë' => 'E',
                    'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'à' => 'A', 'â' => 'A', 'ä' => 'A', 'Î' => 'I', 'Ï' => 'I', 'î' => 'I', 'ï' => 'I',
                    'Ô' => 'O', 'Ö' => 'O', 'ô' => 'O', 'ö' => 'O', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'ù' => 'U', 'û' => 'U', 'ü' => 'U',
                    'Ç' => 'C', 'ç' => 'C', 'Œ' => 'O', 'œ' => 'O']);
    $c = strtoupper($c);
    return preg_match('/^[A-Z]$/', $c) ? $c : '#';
}

/** Clients rangés par lettre, dans l'ordre reçu ; « # » en dernier. */
function cl_grouper(array $clients): array
{
    $g = [];
    foreach ($clients as $c) $g[cl_lettre($c['lastname'] ?? '')][] = $c;
    if (isset($g['#'])) { $x = $g['#']; unset($g['#']); $g['#'] = $x; }
    return $g;
}

/** « Client depuis mars 2024 » (chaîne vide sans date). */
function cl_depuis(?string $date): string
{
    if ($date === null || $date === '' || !($t = strtotime($date))) return '';
    $m = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    return 'Client depuis '.$m[(int)date('n', $t)].' '.date('Y', $t);
}

/** Numéro lisible : « 0612121212 » → « 06 12 12 12 12 », « +33612121212 » → « +33 6 12 12 12 12 » ; sinon inchangé. */
function cl_tel(?string $tel): string
{
    $t = trim((string)$tel);
    $d = preg_replace('/[^0-9+]/', '', $t);
    if (preg_match('/^0\d{9}$/', $d)) return implode(' ', str_split($d, 2));
    if (preg_match('/^\+33(\d)(\d{8})$/', $d, $m)) return '+33 '.$m[1].' '.implode(' ', str_split($m[2], 2));
    return $t;
}
