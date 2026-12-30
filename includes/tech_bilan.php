<?php
declare(strict_types=1);

/**
 * Bilan de l'intervention rempli par le technicien (tech/disp_intervention.php) :
 * résultat, motif si la panne n'est pas résolue, état de l'installation au départ,
 * origine de la panne. Les anciens champs (tech_job_completed, tech_realizable,
 * tech_bad_use) restent alimentés pour le PDF, la relecture et le dispatcher.
 */

/** Résultat : clé => [libellé, précision, couleur]. */
function bilan_outcomes(): array
{
    return [
        'resolue'     => ['Panne résolue',            'Réparation définitive',                 'ok'],
        'provisoire'  => ['Dépannage provisoire',     'Une action complémentaire est nécessaire', 'amber'],
        'non_resolue' => ['Panne non résolue',        'Intervention effectuée sans résolution', 'red'],
        'impossible'  => ['Intervention impossible',  'Accès, sécurité, absence du client…',    'grey'],
    ];
}

function bilan_motifs(): array
{
    return [
        'piece'    => 'Pièce à commander',
        'devis'    => 'En attente de validation du devis',
        'absent'   => 'Client absent ou accès impossible',
        'securite' => 'Risque lié à la sécurité',
        'moyens'   => 'Moyens techniques supplémentaires nécessaires',
        'autre'    => 'Autre motif',
    ];
}

function bilan_install_states(): array
{
    return [
        'fonctionnelle' => 'Fonctionnelle',
        'partielle'     => 'Partiellement fonctionnelle',
        'arret'         => 'À l\'arrêt / consignée',
        'non_verifiee'  => 'Non vérifiée',
    ];
}

function bilan_origins(): array
{
    return [
        'usure'          => 'Usure naturelle',
        'mauvaise_util'  => 'Mauvaise utilisation constatée',
        'entretien'      => 'Manque d\'entretien',
        'installation'   => 'Défaut d\'installation',
        'exterieure'     => 'Cause extérieure',
        'indeterminee'   => 'Origine indéterminée',
    ];
}

/**
 * Lit le bilan envoyé par le formulaire et renvoie les colonnes à enregistrer.
 * Une valeur hors liste est ignorée (null).
 */
function bilan_from_post(array $post): array
{
    $pick = static fn(string $k, array $list) => isset($list[(string)($post[$k] ?? '')]) ? (string)$post[$k] : null;
    $outcome = $pick('tech_outcome', bilan_outcomes());
    $origin  = $pick('tech_fault_origin', bilan_origins());
    $motif   = $pick('bilan_motif', bilan_motifs());
    $detail  = mb_substr(trim((string)($post['bilan_motif_detail'] ?? '')), 0, 1000);

    $out = [
        'tech_outcome'       => $outcome,
        'tech_install_state' => $pick('tech_install_state', bilan_install_states()),
        'tech_fault_origin'  => $origin,
    ];
    if ($outcome !== null) {
        // Compatibilité : « terminée » = panne résolue ; « réalisable » = pas impossible.
        $out['tech_job_completed'] = $outcome === 'resolue' ? 1 : 0;
        $out['tech_realizable']    = $outcome === 'impossible' ? 0 : 1;
        if ($outcome === 'resolue') {
            $out['tech_incomplete_reason'] = null;
            $out['tech_return_visit']      = null;
        } else {
            // Motif lisible tel quel par le bureau, la relecture et le PDF.
            $label = $motif !== null ? bilan_motifs()[$motif] : '';
            $text  = trim($label.($label !== '' && $detail !== '' ? ' — ' : '').$detail);
            $out['tech_incomplete_reason'] = $text !== '' ? $text : null;
        }
    }
    $out['tech_bad_use'] = $origin === null ? null : ($origin === 'mauvaise_util' ? 1 : 0);
    return $out;
}

/** Motif enregistré découpé en [clé, précision] pour réafficher le formulaire. */
function bilan_motif_split(?string $reason): array
{
    $reason = trim((string)$reason);
    if ($reason === '') return ['', ''];
    foreach (bilan_motifs() as $k => $label) {
        if ($reason === $label) return [$k, ''];
        if (str_starts_with($reason, $label.' — ')) return [$k, mb_substr($reason, mb_strlen($label) + 3)];
    }
    return ['autre', $reason];   // texte libre d'un ancien rapport
}

/** Résultat à présélectionner pour un rapport commencé avant le bilan. */
function bilan_outcome_of(array $iv): string
{
    $o = (string)($iv['tech_outcome'] ?? '');
    if (isset(bilan_outcomes()[$o])) return $o;
    $jc = $iv['tech_job_completed'] ?? null;
    if ($jc === null || $jc === '') return '';
    return (int)$jc === 1 ? 'resolue' : 'non_resolue';
}

/** Ce qui manque au bilan pour clôturer (libellés pour le technicien). */
function bilan_missing(array $iv): array
{
    $miss = [];
    $o = (string)($iv['tech_outcome'] ?? '');
    if (!isset(bilan_outcomes()[$o])) {
        $miss[] = 'le résultat de l\'intervention';
    } elseif ($o !== 'resolue') {
        if (trim((string)($iv['tech_incomplete_reason'] ?? '')) === '') $miss[] = 'le motif de la non-résolution';
        elseif (bilan_motif_split((string)$iv['tech_incomplete_reason']) === ['autre', ''] ) $miss[] = 'la précision du motif';
        if (($iv['tech_return_visit'] ?? null) === null || $iv['tech_return_visit'] === '') $miss[] = 'si un retour est à prévoir';
    }
    if (!isset(bilan_install_states()[(string)($iv['tech_install_state'] ?? '')])) $miss[] = 'l\'état de l\'installation au départ';
    return $miss;
}

/** Lignes lisibles du bilan (vue du rapport, dispatcher). */
function bilan_rows(array $iv): array
{
    $rows = [];
    $o = (string)($iv['tech_outcome'] ?? '');
    if (isset(bilan_outcomes()[$o])) $rows['Résultat'] = bilan_outcomes()[$o][0];
    $s = (string)($iv['tech_install_state'] ?? '');
    if (isset(bilan_install_states()[$s])) $rows['État de l\'installation au départ'] = bilan_install_states()[$s];
    $g = (string)($iv['tech_fault_origin'] ?? '');
    if (isset(bilan_origins()[$g])) $rows['Origine de la panne'] = bilan_origins()[$g];
    return $rows;
}
