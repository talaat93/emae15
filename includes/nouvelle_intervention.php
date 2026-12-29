<?php
declare(strict_types=1);
/**
 * Page « Nouvelle intervention » du dispatcher (4 étapes) : règles de transformation des choix
 * faits en boutons vers les champs existants de la fiche. Fonctions pures, testées par
 * tests/test_nouvelle_intervention.php.
 */

/** Types de demande proposés en boutons. */
function newiv_request_kinds(): array
{
    return ['depannage' => 'Dépannage', 'entretien' => 'Entretien', 'installation' => 'Installation / remplacement',
            'devis' => 'Demande de devis', 'sav' => 'Retour SAV'];
}

/** Niveaux de priorité proposés : libellé, explication. */
function newiv_levels(): array
{
    return [
        'normale'  => ['Normale', 'Rendez-vous planifié'],
        'urgente'  => ['Urgente', 'Intervention prioritaire'],
        'critique' => ['Critique', 'Danger immédiat : mise en sécurité'],
    ];
}

/** Niveau choisi → champs priorité et urgence de la fiche (un seul choix au lieu de deux). */
function newiv_level_fields(string $level): array
{
    return match ($level) {
        'urgente'  => ['priority' => 'haute', 'urgency' => 1],
        'critique' => ['priority' => 'urgente', 'urgency' => 1],
        default    => ['priority' => 'normale', 'urgency' => 0],
    };
}

/**
 * Intitulé de la fiche : l'intitulé précis s'il a été choisi, sinon « type de demande — appareil »
 * (l'appareil est le début du type d'installation : « Chaudière gaz · Saunier Duval » → « Chaudière gaz »).
 */
function newiv_type_label(string $kind, string $installation, string $precise): string
{
    $precise = trim($precise);
    if ($precise !== '') return mb_substr($precise, 0, 150);
    $k = newiv_request_kinds()[$kind] ?? '';
    $equip = trim((string)preg_split('/\s*[·|]\s*/u', trim($installation))[0]);
    return mb_substr(trim($k.($k !== '' && $equip !== '' ? ' — ' : '').$equip), 0, 150);
}

/** Prestations prévues envoyées par le formulaire (codes et quantités seulement ; le prix vient de la grille). */
function newiv_estimate_lines(array $codes, array $qtys, array $gridMap): array
{
    $lines = [];
    foreach ($codes as $k => $c) {
        $c = strtoupper(trim((string)$c));
        $q = (float)str_replace(',', '.', (string)($qtys[$k] ?? 1));
        if ($c === '' || !isset($gridMap[$c]) || $q <= 0 || $q > 100) continue;
        $lines[] = ['code' => $c, 'qty' => $q];
    }
    return $lines;
}

/**
 * Notes internes complétées : danger signalé, tarif annoncé et accord du client, estimation.
 * $est = résultat de qual_estimate(), ou null sans prestation.
 */
function newiv_notes(string $notes, string $level, bool $announced, bool $agreed, ?array $est, callable $money): string
{
    $add = [];
    if ($level === 'critique') $add[] = 'DANGER immédiat signalé à l\'appel : mise en sécurité prioritaire.';
    if ($est && !empty($est['lines'])) {
        $add[] = 'Estimation indicative'.($announced ? ' annoncée au client' : '').' : '.$money((float)$est['range_min']).' à '.$money((float)$est['range_max']).' TTC ('
            .implode(', ', array_map(static fn($l) => $l['code'].((float)$l['qty'] != 1.0 ? ' ×'.rtrim(rtrim(number_format((float)$l['qty'], 2, ',', ''), '0'), ',') : ''), $est['lines'])).').';
    } elseif ($announced) {
        $add[] = 'Tarif annoncé au client.';
    }
    if ($agreed) $add[] = 'Le client a donné son accord pour l\'intervention.';
    return trim(implode("\n", array_filter([trim($notes), implode("\n", $add)])));
}
