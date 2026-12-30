<?php
declare(strict_types=1);
/**
 * Historique de l'appareil chez le client : les interventions précédentes du même client,
 * celles sur le même appareil en premier, avec ce qui a été fait et le résultat.
 * Affiché sur la fiche du technicien et du dispatcher (« 3e visite pour cet appareil en 6 mois »).
 */

const DEVICE_HISTORY_REPEAT_DAYS = 180;

/** Mots qui désignent l'appareil (marque, modèle), sans les mots génériques. Fonction pure. */
function device_words(string $appareil): array
{
    $n = function_exists('sav_norm') ? sav_norm($appareil) : mb_strtolower($appareil);
    $skip = ['pompe', 'chaleur', 'pac', 'chaudiere', 'gaz', 'fioul', 'chauffe', 'eau', 'ballon', 'climatisation', 'clim', 'climatiseur',
             'electrique', 'thermodynamique', 'condensation', 'air', 'murale', 'mural', 'sol', 'le', 'la', 'de', 'du', 'des', 'et', 'a'];
    return array_values(array_unique(array_filter(explode(' ', $n), static fn($w) => $w !== '' && !in_array($w, $skip, true) && (strlen($w) >= 2))));
}

/**
 * Même appareil ? Appareils nommés tous les deux : au moins 2 mots en commun (marque + modèle),
 * ou tous les mots du plus court. Sinon : même métier et l'un des deux sans appareil. Fonction pure.
 */
function device_same(array $a, array $b): bool
{
    $wa = device_words((string)($a['installation_type'] ?? ''));
    $wb = device_words((string)($b['installation_type'] ?? ''));
    if ($wa && $wb) {
        $common = count(array_intersect($wa, $wb));
        return $common >= 2 || $common === min(count($wa), count($wb));
    }
    return ($a['category'] ?? '') !== '' && ($a['category'] ?? '') === ($b['category'] ?? '') && (!$wa || !$wb);
}

/** Résultat lisible d'une ancienne intervention. Fonction pure. */
function device_outcome_label(array $iv): string
{
    $o = (string)($iv['tech_outcome'] ?? '');
    if ($o !== '' && function_exists('bilan_outcomes') && isset(bilan_outcomes()[$o])) return bilan_outcomes()[$o][0];
    $jc = $iv['tech_job_completed'] ?? null;
    if ($jc === null || $jc === '') return '';
    return (int)$jc === 1 ? 'Terminée' : 'Non terminée';
}

/**
 * Interventions précédentes du client (hors celle-ci et les annulées), même appareil d'abord.
 * Chaque ligne reçoit 'same' (même appareil) et 'same_code' (même code défaut).
 */
function device_history(array $iv, int $limit = 6): array
{
    $cid = (int)($iv['client_id'] ?? 0);
    if ($cid <= 0) return [];
    try {
        $rows = db_fetch_all("SELECT i.id, i.ref, i.status, i.category, i.installation_type, i.type_label, i.fault_reported, i.tech_diagnostic, i.tech_report,
                                     i.tech_outcome, i.tech_job_completed, i.scheduled_date, i.tech_completed_at, i.created_at, t.name AS tech_name
                              FROM interventions i LEFT JOIN technicians t ON t.id = i.technician_id
                              WHERE i.client_id = ? AND i.id <> ? AND i.status <> 'annulé'
                              ORDER BY COALESCE(i.tech_completed_at, i.scheduled_date, i.created_at) DESC LIMIT 30", [$cid, (int)($iv['id'] ?? 0)]);
    } catch (Throwable $e) { return []; }
    $codes = function_exists('fault_guide_codes') ? fault_guide_codes((string)($iv['fault_reported'] ?? '').' '.(string)($iv['type_label'] ?? '')) : [];
    foreach ($rows as &$r) {
        $r['same'] = device_same($iv, $r);
        $rc = function_exists('fault_guide_codes') ? fault_guide_codes((string)($r['fault_reported'] ?? '').' '.(string)($r['type_label'] ?? '').' '.(string)($r['tech_diagnostic'] ?? '')) : [];
        $r['same_code'] = $codes && array_intersect($codes, $rc) ? array_values(array_intersect($codes, $rc))[0] : '';
        $r['when'] = (string)($r['tech_completed_at'] ?: ($r['scheduled_date'] ?: $r['created_at']));
    }
    unset($r);
    usort($rows, static fn($a, $b) => [(int)!$a['same'], -strtotime($a['when'] ?: '1970-01-01')] <=> [(int)!$b['same'], -strtotime($b['when'] ?: '1970-01-01')]);
    return array_slice($rows, 0, $limit);
}

/** Phrase d'alerte : « 3e visite pour cet appareil en 6 mois », « déjà venu pour le code A1 ». Fonction pure. */
function device_history_alert(array $rows, int $now): string
{
    $recent = array_filter($rows, static fn($r) => $r['same'] && strtotime((string)$r['when']) >= $now - DEVICE_HISTORY_REPEAT_DAYS * 86400);
    $code = '';
    foreach ($rows as $r) if ($r['same_code'] !== '') { $code = $r['same_code']; break; }
    $parts = [];
    if (count($recent) >= 1) $parts[] = (count($recent) + 1).'e visite pour cet appareil en 6 mois';
    if ($code !== '') $parts[] = 'déjà venu pour le code '.$code;
    return $parts ? ucfirst(implode(' · ', $parts)) : '';
}

/** Carte « Historique de l'appareil ». $side = 'tech' | 'disp'. */
function device_history_card(array $iv, string $side): string
{
    $rows = device_history($iv);
    if (!$rows) return '';
    $alert = device_history_alert($rows, time());
    $hasSame = (bool)array_filter($rows, static fn($r) => $r['same']);
    $o = '<details class="dh dh-'.$side.'"'.($hasSame ? ' open' : '').'><summary><b>🕘 Déjà venu chez ce client</b><span>'.count($rows).' intervention'.(count($rows) > 1 ? 's' : '').'</span></summary>';
    if ($alert !== '') $o .= '<div class="dh-alert">'.e($alert).'</div>';
    foreach ($rows as $r) {
        $what = trim((string)($r['type_label'] ?: $r['fault_reported'] ?: ''));
        $done = trim((string)($r['tech_report'] ?: $r['tech_diagnostic'] ?: ''));
        $res  = device_outcome_label($r);
        $o .= '<div class="dh-row'.($r['same'] ? ' is-same' : '').'">'
            . '<div class="dh-top"><b>'.e($r['when'] ? date('d/m/Y', strtotime((string)$r['when'])) : '—').'</b>'
            . ($r['same'] ? '<span class="dh-tag">Même appareil</span>' : '')
            . ($r['same_code'] !== '' ? '<span class="dh-tag is-code">Code '.e($r['same_code']).'</span>' : '')
            . ($res !== '' ? '<span class="dh-res">'.e($res).'</span>' : '').'</div>'
            . (!empty($r['installation_type']) ? '<div class="dh-app">'.e((string)$r['installation_type']).'</div>' : '')
            . ($what !== '' ? '<div>'.e(mb_strimwidth($what, 0, 140, '…')).'</div>' : '')
            . ($done !== '' ? '<div class="dh-done">Fait : '.e(mb_strimwidth($done, 0, 180, '…')).'</div>' : '')
            . '<div class="dh-meta">'.e(trim((string)($r['tech_name'] ?? '')) ?: 'Technicien non indiqué')
            . ($side === 'disp' ? ' · <a href="'.e(url_for('dispatcher/intervention_view.php?id='.(int)$r['id'])).'">'.e((string)($r['ref'] ?: '#'.$r['id'])).'</a>' : '').'</div>'
            . '</div>';
    }
    $o .= '</details>';
    static $css = false;
    if (!$css) {
        $css = true;
        $o .= '<style>.dh{border:1px solid #e2e8f0;border-radius:12px;background:#fff;margin:.8rem 0;font-size:.88rem;line-height:1.4;color:#1f2a44}'
            . '.dh summary{display:flex;justify-content:space-between;gap:.5rem;align-items:center;padding:.7rem .85rem;cursor:pointer;list-style:none}'
            . '.dh summary::-webkit-details-marker{display:none}.dh summary span{font-size:.8rem;color:#64748b}'
            . '.dh-alert{margin:0 .85rem .5rem;background:#fff7ed;color:#9a3412;border-radius:8px;padding:.4rem .6rem;font-weight:600;font-size:.84rem}'
            . '.dh-row{border-top:1px solid #f1f5f9;padding:.55rem .85rem}.dh-row.is-same{background:#fafcff}'
            . '.dh-top{display:flex;flex-wrap:wrap;gap:.35rem;align-items:center}.dh-tag{font-size:.7rem;font-weight:700;background:#e0e7ff;color:#3730a3;border-radius:999px;padding:.05rem .45rem}'
            . '.dh-tag.is-code{background:#ffedd5;color:#9a3412}.dh-res{margin-left:auto;font-size:.76rem;color:#475569}'
            . '.dh-app{color:#475569;font-size:.82rem}.dh-done{color:#334155;margin-top:.15rem}.dh-meta{color:#94a3b8;font-size:.76rem;margin-top:.15rem}</style>';
    }
    return $o;
}
