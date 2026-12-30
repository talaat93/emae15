<?php
declare(strict_types=1);
/**
 * Position des techniciens sur la carte (livraison 40), avec leur accord.
 * Le technicien choisit dans son application de partager sa position ; elle est envoyée pendant que
 * l'application est ouverte (un téléphone ne permet pas plus à une application web). Seule la dernière
 * position est gardée (pas d'historique des trajets). Il peut arrêter à tout moment.
 * Aucun service payant : pas de calcul de temps de trajet, seulement la distance à vol d'oiseau.
 */

function pos_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db_execute("CREATE TABLE IF NOT EXISTS tech_positions (
            technician_id INT PRIMARY KEY,
            consent TINYINT NULL, consent_at DATETIME NULL,
            lat DECIMAL(9,6) NULL, lng DECIMAL(9,6) NULL, accuracy INT NULL,
            updated_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {}
}

function pos_get(int $techId): ?array
{
    pos_table();
    try { return db_fetch('SELECT * FROM tech_positions WHERE technician_id = ?', [$techId]) ?: null; }
    catch (Throwable $e) { return null; }
}

/** Accord (true) ou refus (false). Un refus efface aussi la dernière position. */
function pos_set_consent(int $techId, bool $on): void
{
    pos_table();
    try {
        db_execute('INSERT INTO tech_positions (technician_id, consent, consent_at) VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE consent = VALUES(consent), consent_at = NOW()'.($on ? '' : ', lat = NULL, lng = NULL, accuracy = NULL, updated_at = NULL'), [$techId, $on ? 1 : 0]);
    } catch (Throwable $e) {}
}

/** Coordonnées plausibles (France métropolitaine et alentours, pas 0,0). Fonction pure. */
function pos_valid(float $lat, float $lng): bool
{
    return $lat >= 41.0 && $lat <= 51.6 && $lng >= -5.8 && $lng <= 10.0;
}

/** Enregistre la dernière position, seulement si le technicien a donné son accord. */
function pos_update(int $techId, float $lat, float $lng, int $accuracy): bool
{
    $p = pos_get($techId);
    if (!$p || (int)($p['consent'] ?? 0) !== 1 || !pos_valid($lat, $lng)) return false;
    try {
        db_execute('UPDATE tech_positions SET lat = ?, lng = ?, accuracy = ?, updated_at = NOW() WHERE technician_id = ?',
            [round($lat, 6), round($lng, 6), max(0, min(100000, $accuracy)), $techId]);
        return true;
    } catch (Throwable $e) { return false; }
}

/** « à l'instant », « il y a 5 min », « il y a 2 h ». Fonction pure. */
function pos_age_label(string $updatedAt, int $now): string
{
    $m = (int)floor(($now - strtotime($updatedAt)) / 60);
    if ($m < 2) return 'à l\'instant';
    if ($m < 60) return 'il y a '.$m.' min';
    $h = intdiv($m, 60);
    return 'il y a '.$h.' h'.($m % 60 >= 10 && $h < 3 ? sprintf('%02d', $m % 60) : '');
}

/** Fraîcheur : 'live' (moins de 10 min), 'recent' (moins d'1 h), 'old'. Fonction pure. */
function pos_freshness(string $updatedAt, int $now): string
{
    $m = ($now - strtotime($updatedAt)) / 60;
    return $m < 10 ? 'live' : ($m < 60 ? 'recent' : 'old');
}

/** Positions des 12 dernières heures, avec l'intervention en cours du technicien. */
function pos_for_map(): array
{
    pos_table();
    try {
        $rows = db_fetch_all("SELECT p.technician_id, p.lat, p.lng, p.accuracy, p.updated_at, t.name, t.phone
            FROM tech_positions p JOIN technicians t ON t.id = p.technician_id
            WHERE p.consent = 1 AND p.lat IS NOT NULL AND p.updated_at >= ? AND t.status = 'actif' ORDER BY t.name", [date('Y-m-d H:i:s', time() - 12 * 3600)]);
    } catch (Throwable $e) { return []; }
    $now = time(); $out = [];
    foreach ($rows as $r) {
        $cur = null;
        try {
            $cur = db_fetch("SELECT i.id, i.ref, i.status, c.lastname, c.firstname, c.city FROM interventions i LEFT JOIN clients c ON c.id = i.client_id
                WHERE i.technician_id = ? AND i.scheduled_date = ? AND i.status IN ('en_route', 'sur_place') ORDER BY i.scheduled_time LIMIT 1", [(int)$r['technician_id'], date('Y-m-d')]);
        } catch (Throwable $e) {}
        $out[] = [
            'id' => (int)$r['technician_id'], 'name' => (string)$r['name'], 'phone' => (string)preg_replace('/[^\d+]/', '', (string)($r['phone'] ?? '')),
            'lat' => (float)$r['lat'], 'lng' => (float)$r['lng'], 'accuracy' => (int)$r['accuracy'],
            'age' => pos_age_label((string)$r['updated_at'], $now), 'fresh' => pos_freshness((string)$r['updated_at'], $now),
            'minutes' => (int)floor(($now - strtotime((string)$r['updated_at'])) / 60),
            'current' => $cur ? ['id' => (int)$cur['id'], 'status' => (string)$cur['status'] === 'sur_place' ? 'Sur place' : 'En route',
                'client' => trim(($cur['lastname'] ?? '').' '.($cur['firstname'] ?? '')), 'city' => (string)($cur['city'] ?? '')] : null,
        ];
    }
    return $out;
}

/** Positions récentes (30 min au plus) par technicien, pour les suggestions : [id => [lat, lng, minutes]]. */
function pos_live_map(int $maxMinutes = 30): array
{
    pos_table();
    try {
        $rows = db_fetch_all('SELECT technician_id, lat, lng, updated_at FROM tech_positions WHERE consent = 1 AND lat IS NOT NULL AND updated_at >= ?',
            [date('Y-m-d H:i:s', time() - $maxMinutes * 60)]);
    } catch (Throwable $e) { return []; }
    $out = [];
    foreach ($rows as $r) $out[(int)$r['technician_id']] = [(float)$r['lat'], (float)$r['lng'], (int)floor((time() - strtotime((string)$r['updated_at'])) / 60)];
    return $out;
}
