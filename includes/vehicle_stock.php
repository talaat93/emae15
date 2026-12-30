<?php
declare(strict_types=1);
/**
 * Stock du véhicule de chaque technicien.
 *
 * Le bureau tient la liste des articles (Dispatcher → Stock : nom, référence, unité, coût d'achat)
 * et, pour chaque technicien, la quantité dans son véhicule et le minimum à garder.
 * Le technicien voit son stock (onglet « Stock »), corrige d'un + / −, et demande le réassort.
 * Quand il rend un rapport, le matériel utilisé qui porte le nom d'un article de son véhicule
 * est retiré du stock (une seule fois par intervention). Passé sous le minimum : alerte au bureau.
 * Chaque mouvement est tracé (qui, quand, pourquoi, quelle intervention).
 */

function stock_tables(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db_execute("CREATE TABLE IF NOT EXISTS stock_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(190) NOT NULL,
            ref VARCHAR(80) NULL,
            unit VARCHAR(20) NOT NULL DEFAULT 'pièce',
            category VARCHAR(40) NULL,
            cost_ht DECIMAL(10,2) NULL,
            default_min DECIMAL(10,2) NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        db_execute("CREATE TABLE IF NOT EXISTS vehicle_stock (
            technician_id INT NOT NULL,
            item_id INT NOT NULL,
            qty DECIMAL(10,2) NOT NULL DEFAULT 0,
            min_qty DECIMAL(10,2) NULL,
            updated_at DATETIME NULL,
            PRIMARY KEY (technician_id, item_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        db_execute("CREATE TABLE IF NOT EXISTS stock_moves (
            id INT AUTO_INCREMENT PRIMARY KEY,
            technician_id INT NOT NULL,
            item_id INT NOT NULL,
            delta DECIMAL(10,2) NOT NULL,
            reason VARCHAR(20) NOT NULL,
            intervention_id INT NULL,
            actor VARCHAR(120) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tech (technician_id), INDEX idx_iv (intervention_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {}
}

function stock_reasons(): array
{
    return ['utilise' => 'Utilisé en intervention', 'reassort' => 'Réassort', 'correction' => 'Correction', 'inventaire' => 'Inventaire'];
}

/** Nom comparable (casse, accents, espaces). Fonction pure. */
function stock_norm(string $s): string
{
    $s = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s)));
    return strtr($s, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c', '’' => "'"]);
}

/** Quantité du matériel saisi (« 1,5 » → 1.5 ; vide → 1). Fonction pure. */
function stock_qty(mixed $v): float
{
    $q = (float)str_replace(',', '.', trim((string)$v));
    return $q > 0 ? round($q, 2) : 1.0;
}

/**
 * Ce qu'un rapport retire du stock : [item_id => quantité], pour le matériel dont le nom est un
 * article du véhicule. Fonction pure. $stock : lignes [item_id, name].
 */
function stock_consumption(array $materials, array $stock): array
{
    $byName = [];
    foreach ($stock as $s) $byName[stock_norm((string)$s['name'])] = (int)$s['item_id'];
    $out = [];
    foreach ($materials as $m) {
        if (!is_array($m)) continue;
        $k = stock_norm((string)($m['name'] ?? ''));
        if ($k === '' || !isset($byName[$k])) continue;
        $id = $byName[$k];
        $out[$id] = round(($out[$id] ?? 0) + stock_qty($m['qty'] ?? 1), 2);
    }
    return $out;
}

/** État d'une ligne : 'vide', 'bas' ou 'ok'. Fonction pure. */
function stock_level(float $qty, ?float $min): string
{
    if ($qty <= 0) return 'vide';
    return $min !== null && $min > 0 && $qty <= $min ? 'bas' : 'ok';
}

function stock_items_all(bool $activeOnly = true): array
{
    stock_tables();
    try { return db_fetch_all('SELECT * FROM stock_items'.($activeOnly ? ' WHERE active = 1' : '').' ORDER BY category, name'); } catch (Throwable $e) { return []; }
}

/** Stock d'un technicien : tous les articles actifs, avec sa quantité et son minimum. */
function stock_for_tech(int $techId): array
{
    stock_tables();
    try {
        $rows = db_fetch_all('SELECT i.id AS item_id, i.name, i.ref, i.unit, i.category, i.cost_ht, COALESCE(v.qty, 0) AS qty,
                COALESCE(v.min_qty, i.default_min) AS min_qty, v.updated_at, (v.item_id IS NOT NULL) AS in_vehicle
            FROM stock_items i LEFT JOIN vehicle_stock v ON v.item_id = i.id AND v.technician_id = ?
            WHERE i.active = 1 ORDER BY i.category, i.name', [$techId]);
    } catch (Throwable $e) { return []; }
    foreach ($rows as &$r) { $r['qty'] = (float)$r['qty']; $r['min_qty'] = $r['min_qty'] !== null ? (float)$r['min_qty'] : null; $r['level'] = stock_level($r['qty'], $r['min_qty']); }
    return $rows;
}

/** Articles à réapprovisionner (bas ou vides, parmi ceux qui ont un minimum ou sont dans le véhicule). */
function stock_low(int $techId): array
{
    return array_values(array_filter(stock_for_tech($techId), static fn($r) => $r['level'] !== 'ok' && ((int)$r['in_vehicle'] === 1 || (float)$r['min_qty'] > 0)));
}

/** Mouvement de stock (+ ou −). La quantité ne descend pas sous 0. Retour : nouvelle quantité. */
function stock_adjust(int $techId, int $itemId, float $delta, string $reason, ?int $ivId = null, string $actor = ''): float
{
    stock_tables();
    if (!isset(stock_reasons()[$reason]) || $delta == 0.0) return (float)(db_fetch('SELECT qty FROM vehicle_stock WHERE technician_id = ? AND item_id = ?', [$techId, $itemId])['qty'] ?? 0);
    $before = (float)(db_fetch('SELECT qty FROM vehicle_stock WHERE technician_id = ? AND item_id = ?', [$techId, $itemId])['qty'] ?? 0);
    $after = max(0.0, round($before + $delta, 2));
    db_execute('INSERT INTO vehicle_stock (technician_id, item_id, qty, updated_at) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE qty = VALUES(qty), updated_at = NOW()', [$techId, $itemId, $after]);
    db_execute('INSERT INTO stock_moves (technician_id, item_id, delta, reason, intervention_id, actor) VALUES (?,?,?,?,?,?)',
        [$techId, $itemId, round($after - $before, 2), $reason, $ivId, mb_substr($actor, 0, 120) ?: null]);
    return $after;
}

/** Quantité fixée (inventaire) ; minimum fixé si fourni. */
function stock_set(int $techId, int $itemId, float $qty, ?float $min, string $actor): void
{
    stock_tables();
    $before = (float)(db_fetch('SELECT qty FROM vehicle_stock WHERE technician_id = ? AND item_id = ?', [$techId, $itemId])['qty'] ?? 0);
    $qty = max(0.0, round($qty, 2));
    db_execute('INSERT INTO vehicle_stock (technician_id, item_id, qty, min_qty, updated_at) VALUES (?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE qty = VALUES(qty), min_qty = VALUES(min_qty), updated_at = NOW()',
        [$techId, $itemId, $qty, $min !== null ? max(0.0, round($min, 2)) : null]);
    if (abs($qty - $before) > 0.001) {
        db_execute('INSERT INTO stock_moves (technician_id, item_id, delta, reason, actor) VALUES (?,?,?,?,?)', [$techId, $itemId, round($qty - $before, 2), 'inventaire', mb_substr($actor, 0, 120)]);
    }
}

/**
 * Rapport rendu : retire du véhicule le matériel utilisé (une seule fois par intervention) et
 * prévient le bureau des articles passés sous le minimum. Retour : nombre d'articles retirés.
 */
function stock_consume_report(int $ivId, int $techId, string $actor = ''): int
{
    stock_tables();
    try {
        if (db_fetch("SELECT id FROM stock_moves WHERE intervention_id = ? AND reason = 'utilise' LIMIT 1", [$ivId])) return 0;
        $iv = db_fetch('SELECT id, ref, tech_materials_used FROM interventions WHERE id = ?', [$ivId]);
    } catch (Throwable $e) { return 0; }
    if (!$iv) return 0;
    $stock = array_filter(stock_for_tech($techId), static fn($r) => (int)$r['in_vehicle'] === 1);
    $use = stock_consumption((array)json_decode((string)($iv['tech_materials_used'] ?? '[]'), true), $stock);
    $low = [];
    $byId = [];
    foreach ($stock as $s) $byId[(int)$s['item_id']] = $s;
    foreach ($use as $itemId => $q) {
        $after = stock_adjust($techId, (int)$itemId, -$q, 'utilise', $ivId, $actor);
        $min = $byId[$itemId]['min_qty'] ?? null;
        if (stock_level($after, $min) !== 'ok') $low[] = $byId[$itemId]['name'].' ('.rtrim(rtrim(number_format($after, 2, ',', ''), '0'), ',').' '.$byId[$itemId]['unit'].')';
    }
    if ($low && function_exists('disp_notify')) {
        $t = db_fetch('SELECT name FROM technicians WHERE id = ?', [$techId]);
        disp_notify('stock_bas', 'Stock bas — '.($t['name'] ?? 'technicien'), 'À réapprovisionner : '.implode(', ', $low).'.',
            'dispatcher/stock.php?tech='.$techId, $ivId, 'stock-'.$techId.'-'.date('Y-m-d').'-'.md5(implode('|', $low)));
    }
    return count($use);
}

/** Demande de réassort envoyée par le technicien (notification au bureau). */
function stock_request(int $techId, string $techName, string $note = ''): bool
{
    $low = stock_low($techId);
    $list = array_map(static fn($r) => $r['name'].' (reste '.rtrim(rtrim(number_format($r['qty'], 2, ',', ''), '0'), ',').')', $low);
    $body = ($list ? 'À réapprovisionner : '.implode(', ', $list).'.' : 'Demande de réassort.').($note !== '' ? ' Note : '.mb_substr($note, 0, 300) : '');
    return function_exists('disp_notify') && disp_notify('stock_bas', 'Réassort demandé — '.$techName, $body, 'dispatcher/stock.php?tech='.$techId, null, 'reassort-'.$techId.'-'.date('Y-m-d-H'));
}
