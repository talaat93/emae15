<?php
declare(strict_types=1);
/**
 * Liste des interventions (livraison 43) : vues rapides en pastilles et dates lisibles.
 * Fonctions pures, testées sans base (tests/test_liste_interventions.php).
 */

/** Vues rapides : clé => libellé. « » = toutes. */
function ivl_vues(): array
{
    return ['' => 'Toutes', 'a_planifier' => 'À planifier', 'planifiees' => 'Planifiées', 'en_cours' => 'En cours',
            'a_relire' => 'À relire', 'terminees' => 'Terminées', 'urgentes' => 'Urgentes'];
}

/** L'intervention fait-elle partie de la vue ? */
function ivl_match(string $vue, array $iv): bool
{
    $st = (string)($iv['status'] ?? '');
    return match ($vue) {
        // Même règle que la tuile « À planifier » de l'accueil : sans technicien, sans date, ou pas encore assignée.
        'a_planifier' => !in_array($st, wf_closed(), true)
                         && (empty($iv['technician_id']) || empty($iv['scheduled_date']) || in_array($st, ['nouveau', 'a_assigner', 'confirmé'], true)),
        'planifiees' => $st === 'assigné',
        'en_cours'   => in_array($st, ['en_route', 'sur_place'], true),
        'a_relire'   => in_array($st, ['rapport_rendu', 'a_revoir'], true),
        'terminees'  => in_array($st, wf_field_done(), true) && $st !== 'rapport_rendu',
        'urgentes'   => (int)($iv['urgency'] ?? 0) === 1 && !in_array($st, wf_closed(), true),
        default      => true,
    };
}

/** Date d'intervention lisible : « Aujourd'hui · 14:00 », « Demain », « lun. 5 janv. », « 12/03/2025 ». */
function ivl_date_label(?string $date, ?string $time, string $today): string
{
    if ($date === null || $date === '') return 'À planifier';
    $h = ($time !== null && $time !== '') ? ' · '.substr($time, 0, 5) : '';
    $t = strtotime($today); $d = strtotime($date);
    $diff = (int)round(($d - $t) / 86400);
    if ($diff === 0)  return "Aujourd'hui".$h;
    if ($diff === 1)  return 'Demain'.$h;
    if ($diff === -1) return 'Hier'.$h;
    if (date('Y', $d) !== date('Y', $t)) return date('d/m/Y', $d).$h;
    $j = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
    $m = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    return $j[(int)date('w', $d)].' '.(int)date('j', $d).' '.$m[(int)date('n', $d)].$h;
}
