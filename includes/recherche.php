<?php
declare(strict_types=1);
/**
 * Recherche partout (livraison 34) : une seule barre pour retrouver un client, un téléphone,
 * une adresse, un numéro d'intervention ou une demande reçue par le site.
 * Clients : search_clients() (chaque mot doit se retrouver ; téléphone tapé avec espaces ou points).
 */

/** Mots de la recherche (5 au plus) et chiffres d'un téléphone tapé en entier. Fonction pure. */
function recherche_mots(string $q): array
{
    $q = trim((string)preg_replace('/\s+/u', ' ', $q));
    $tel = preg_match('/^[\d\s.+-]{4,}$/', $q) ? (string)preg_replace('/\D/', '', $q) : '';
    if ($tel !== '' && str_starts_with($tel, '33') && strlen($tel) === 11) $tel = '0'.substr($tel, 2);
    return ['mots' => array_slice(preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5), 'tel' => $tel];
}

/** Condition SQL « chaque mot dans au moins un des champs », avec ses paramètres. Fonction pure. */
function recherche_condition(array $mots, array $champs, string $telSql = '', string $tel = ''): array
{
    if ($tel !== '' && $telSql !== '') return ['('.$telSql.' LIKE ?)', ['%'.$tel.'%']];
    $where = []; $params = [];
    foreach ($mots as $w) {
        $parts = [];
        foreach ($champs as $c) { $parts[] = $c.' LIKE ?'; $params[] = '%'.$w.'%'; }
        $d = (string)preg_replace('/\D/', '', $w);
        if ($telSql !== '' && strlen($d) >= 3) { $parts[] = $telSql.' LIKE ?'; $params[] = '%'.$d.'%'; }
        $where[] = '('.implode(' OR ', $parts).')';
    }
    return [$where ? implode(' AND ', $where) : '1=0', $params];
}

/**
 * Résultats groupés : clients, interventions, demandes. Chaque résultat : titre, sous-titre,
 * lien, et pour un client son téléphone (appel direct) et le lien « nouvelle intervention ».
 */
function recherche_globale(string $q): array
{
    $m = recherche_mots($q);
    $out = ['clients' => [], 'interventions' => [], 'demandes' => []];
    if (!$m['mots'] || mb_strlen(trim($q)) < 2) return $out;
    $telSql = "REPLACE(REPLACE(REPLACE(REPLACE(%s,' ',''),'.',''),'-',''),'+33','0')";

    foreach (array_slice(search_clients($q), 0, 6) as $c) {
        $out['clients'][] = [
            'id' => (int)$c['id'], 'titre' => trim(($c['lastname'] ?? '').' '.($c['firstname'] ?? '')) ?: 'Client',
            'sous' => trim(implode(' · ', array_filter([trim(($c['address'] ?? '').' '.($c['postal_code'] ?? '').' '.($c['city'] ?? '')), (string)($c['phone'] ?? '')]))),
            'url' => url_for('dispatcher/client_view.php?id='.(int)$c['id']), 'tel' => (string)preg_replace('/[^\d+]/', '', (string)($c['phone'] ?? '')),
            'nouvelle' => url_for('dispatcher/intervention_new.php?client_id='.(int)$c['id']),
        ];
    }

    [$w, $p] = recherche_condition($m['mots'], ['i.ref', 'i.type_label', 'i.installation_type', 'c.lastname', 'c.firstname', 'c.city', 'c.address', 't.name'], sprintf($telSql, 'c.phone'), $m['tel']);
    try {
        $rows = db_fetch_all("SELECT i.id, i.ref, i.status, i.category, i.type_label, i.scheduled_date, i.scheduled_time, c.lastname, c.firstname, c.city, t.name AS tech_name
            FROM interventions i LEFT JOIN clients c ON c.id = i.client_id LEFT JOIN technicians t ON t.id = i.technician_id
            WHERE $w ORDER BY (i.scheduled_date IS NULL), i.scheduled_date DESC, i.id DESC LIMIT 8", $p);
    } catch (Throwable $e) { $rows = []; }
    $st = intervention_status_config(); $cat = intervention_category_config();
    foreach ($rows as $r) {
        $when = !empty($r['scheduled_date']) ? date('d/m/Y', strtotime((string)$r['scheduled_date'])).(!empty($r['scheduled_time']) ? ' '.substr((string)$r['scheduled_time'], 0, 5) : '') : 'sans date';
        $out['interventions'][] = [
            'id' => (int)$r['id'], 'titre' => trim(($r['lastname'] ?? '').' '.($r['firstname'] ?? '')).' — '.((string)($r['type_label'] ?: ($cat[$r['category']]['label'] ?? 'Intervention'))),
            'sous' => trim(implode(' · ', array_filter([(string)($r['ref'] ?? ''), $when, (string)($r['city'] ?? ''), (string)($r['tech_name'] ?? '')]))),
            'statut' => (string)($st[$r['status']]['label'] ?? $r['status']), 'couleur' => (string)($st[$r['status']]['color'] ?? '#8e8e93'),
            'url' => url_for('dispatcher/intervention_view.php?id='.(int)$r['id']),
        ];
    }

    [$w, $p] = recherche_condition($m['mots'], ['full_name', 'city', 'email', 'service_type', 'address'], sprintf($telSql, 'phone'), $m['tel']);
    try {
        $rows = db_fetch_all("SELECT id, full_name, phone, city, service_type, created_at FROM quotes WHERE COALESCE(archived, 0) = 0 AND ($w) ORDER BY created_at DESC LIMIT 5", $p);
    } catch (Throwable $e) { $rows = []; }
    foreach ($rows as $r) {
        $out['demandes'][] = [
            'id' => (int)$r['id'], 'titre' => (string)$r['full_name'],
            'sous' => trim(implode(' · ', array_filter([(string)$r['service_type'], (string)$r['city'], date('d/m', strtotime((string)$r['created_at']))]))),
            'url' => url_for('dispatcher/qualify.php?quote='.(int)$r['id']), 'tel' => (string)preg_replace('/[^\d+]/', '', (string)($r['phone'] ?? '')),
        ];
    }
    return $out;
}
