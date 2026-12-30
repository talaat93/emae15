<?php
declare(strict_types=1);
/**
 * Codes défaut appris sur le terrain.
 *
 * Quand un technicien rend un rapport sur une panne à code (« défaut A1 ») avec un bilan
 * « panne résolue » ou « dépannage provisoire », l'intervention est retenue pour ce code et cet
 * appareil. La prochaine fois que le code revient sur le même appareil (ou la même marque), la
 * fiche montre « Déjà résolu par l'équipe » (cause trouvée, ce qui a été fait), et ces retours
 * sont donnés à l'IA pour l'explication du défaut.
 *
 * Les fiches SAV (notices) ne sont pas modifiées : ce qui vient du terrain reste à part, et le
 * bureau peut masquer un retour faux (Dispatcher → SAV → Codes appris).
 * Le texte affiché est celui du rapport (corrigé s'il l'a été), relu à chaque affichage.
 */

function fault_learned_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db_execute("CREATE TABLE IF NOT EXISTS fault_learned (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(16) NOT NULL,
            category VARCHAR(40) NULL,
            installation VARCHAR(190) NULL,
            device_words VARCHAR(190) NULL,
            intervention_id INT NOT NULL,
            outcome VARCHAR(20) NULL,
            hidden TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_iv_code (intervention_id, code),
            INDEX idx_code (code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {}
}

/** Retenir le rapport pour ses codes défaut (appelée quand le technicien rend son rapport). */
function fault_learned_record(int $ivId): int
{
    try { $iv = db_fetch('SELECT * FROM interventions WHERE id = ?', [$ivId]); } catch (Throwable $e) { return 0; }
    if (!$iv) return 0;
    $outcome = (string)($iv['tech_outcome'] ?? '');
    if ($outcome === '' && (int)($iv['tech_job_completed'] ?? 0) === 1) $outcome = 'resolue';
    if (!in_array($outcome, ['resolue', 'provisoire'], true)) return 0;
    if (trim((string)($iv['tech_diagnostic'] ?? '').(string)($iv['tech_report'] ?? '')) === '') return 0;
    $codes = fault_guide_codes(fault_guide_text($iv));
    if (!$codes) return 0;
    fault_learned_table();
    $words = implode(' ', device_words((string)($iv['installation_type'] ?? '')));
    $n = 0;
    foreach (array_slice($codes, 0, 3) as $c) {
        try {
            db_execute('INSERT INTO fault_learned (code, category, installation, device_words, intervention_id, outcome) VALUES (?,?,?,?,?,?)
                        ON DUPLICATE KEY UPDATE category = VALUES(category), installation = VALUES(installation), device_words = VALUES(device_words), outcome = VALUES(outcome)',
                [$c, (string)($iv['category'] ?? ''), mb_substr((string)($iv['installation_type'] ?? ''), 0, 190), mb_substr($words, 0, 190), $ivId, $outcome]);
            $n++;
        } catch (Throwable $e) {}
    }
    return $n;
}

/**
 * Le retour vaut-il pour cet appareil ? Même code et : au moins un mot d'appareil en commun
 * (marque), ou aucun appareil d'un côté et même métier. Fonction pure.
 */
function fault_learned_matches(array $iv, array $row): bool
{
    $a = device_words((string)($iv['installation_type'] ?? ''));
    $b = array_filter(explode(' ', (string)($row['device_words'] ?? '')));
    if ($a && $b) return (bool)array_intersect($a, $b);
    return (string)($iv['category'] ?? '') !== '' && (string)($iv['category'] ?? '') === (string)($row['category'] ?? '');
}

/** Retours de l'équipe pour les codes de cette panne (5 au plus, les plus récents). */
function fault_learned_for(array $iv, int $limit = 5): array
{
    $codes = fault_guide_codes(fault_guide_text($iv));
    if (!$codes) return [];
    fault_learned_table();
    try {
        $rows = db_fetch_all('SELECT f.*, i.tech_diagnostic, i.tech_report, i.tech_diagnostic_corrige, i.tech_report_corrige, i.tech_completed_at, t.name AS tech_name
            FROM fault_learned f JOIN interventions i ON i.id = f.intervention_id LEFT JOIN technicians t ON t.id = i.technician_id
            WHERE f.hidden = 0 AND f.intervention_id <> ? AND f.code IN ('.implode(',', array_fill(0, count($codes), '?')).')
            ORDER BY f.created_at DESC LIMIT 40', array_merge([(int)($iv['id'] ?? 0)], $codes));
    } catch (Throwable $e) {
        // Colonnes de correction absentes (ancienne base) : sans elles.
        try {
            $rows = db_fetch_all('SELECT f.*, i.tech_diagnostic, i.tech_report, i.tech_completed_at, t.name AS tech_name
                FROM fault_learned f JOIN interventions i ON i.id = f.intervention_id LEFT JOIN technicians t ON t.id = i.technician_id
                WHERE f.hidden = 0 AND f.intervention_id <> ? AND f.code IN ('.implode(',', array_fill(0, count($codes), '?')).')
                ORDER BY f.created_at DESC LIMIT 40', array_merge([(int)($iv['id'] ?? 0)], $codes));
        } catch (Throwable $e2) { return []; }
    }
    $out = [];
    foreach ($rows as $r) {
        if (!fault_learned_matches($iv, $r)) continue;
        $out[] = [
            'id' => (int)$r['id'], 'code' => (string)$r['code'], 'installation' => (string)($r['installation'] ?? ''), 'outcome' => (string)($r['outcome'] ?? ''),
            'cause' => mb_strimwidth(correction_text($r, 'tech_diagnostic'), 0, 300, '…'),
            'fix'   => mb_strimwidth(correction_text($r, 'tech_report'), 0, 300, '…'),
            'when'  => (string)($r['tech_completed_at'] ?: $r['created_at']), 'tech' => (string)($r['tech_name'] ?? ''), 'intervention_id' => (int)$r['intervention_id'],
        ];
        if (count($out) >= $limit) break;
    }
    return $out;
}

/** Retours de l'équipe donnés à l'IA (texte court). Fonction pure. */
function fault_learned_prompt(array $rows): string
{
    if (!$rows) return '';
    $t = "\nRETOURS DE NOS TECHNICIENS SUR CE CODE (interventions réelles, du plus récent au plus ancien — appuie-toi dessus pour les causes et la solution, sans les recopier mot pour mot)\n";
    foreach ($rows as $r) {
        $t .= '- '.$r['code'].($r['installation'] !== '' ? ' sur '.$r['installation'] : '').' ('.($r['outcome'] === 'resolue' ? 'résolu' : 'dépannage provisoire').')'
            .($r['cause'] !== '' ? ' — cause : '.$r['cause'] : '').($r['fix'] !== '' ? ' — fait : '.$r['fix'] : '')."\n";
    }
    return $t;
}

/** Bloc « Déjà résolu par l'équipe » sous l'explication du défaut. */
function fault_learned_html(array $rows, string $side): string
{
    if (!$rows) return '';
    $o = '<div class="fl"><div class="fl-h">✅ Déjà résolu par l\'équipe ('.count($rows).' fois)</div>';
    foreach ($rows as $r) {
        $o .= '<div class="fl-row"><div class="fl-top"><b>'.e($r['code']).'</b> · '.e($r['when'] ? date('d/m/Y', strtotime($r['when'])) : '').($r['tech'] !== '' ? ' · '.e($r['tech']) : '')
            .($r['outcome'] === 'provisoire' ? ' · <span class="fl-prov">provisoire</span>' : '')
            .($side === 'disp' ? ' · <a href="'.e(url_for('dispatcher/intervention_view.php?id='.$r['intervention_id'])).'">voir</a>' : '').'</div>'
            .($r['installation'] !== '' ? '<div class="fl-app">'.e($r['installation']).'</div>' : '')
            .($r['cause'] !== '' ? '<div><b>Cause :</b> '.e($r['cause']).'</div>' : '')
            .($r['fix'] !== '' ? '<div><b>Fait :</b> '.e($r['fix']).'</div>' : '').'</div>';
    }
    return $o.'</div><style>.fl{border:1px solid #bbf7d0;background:#f0fdf4;border-radius:12px;padding:.7rem .85rem;margin:.6rem 0;font-size:.86rem;line-height:1.4;color:#14532d}'
        .'.fl-h{font-weight:700;margin-bottom:.3rem}.fl-row{border-top:1px solid #dcfce7;padding:.45rem 0}.fl-row:first-of-type{border-top:0}'
        .'.fl-top{font-size:.8rem;color:#166534}.fl-app{font-size:.8rem;color:#4d7c0f}.fl-prov{color:#b45309;font-weight:600}</style>';
}
