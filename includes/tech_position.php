<?php
declare(strict_types=1);

/**
 * Position du technicien pendant le trajet.
 *
 * Partagée uniquement entre « Je pars » et « Je suis arrivé », et seulement si le
 * technicien l'a laissé activé (technicians.share_location, activé par défaut, réglable
 * d'un geste au moment du départ). La dernière position seulement est gardée, sur la
 * fiche du technicien, et effacée à l'arrivée ou dès qu'il coupe le partage.
 */

const TECH_POSITION_MAX_AGE_MIN = 15;   // au-delà, la position n'est plus montrée au dispatcher

function tech_shares_location(array $tech): bool
{
    return !array_key_exists('share_location', $tech) || (int)$tech['share_location'] === 1;
}

/** Intervention en cours de trajet pour ce technicien (la plus récente), ou 0. */
function tech_en_route_intervention(int $techId): int
{
    try {
        $r = db_fetch("SELECT id FROM interventions WHERE technician_id = ? AND status = 'en_route' ORDER BY tech_started_at DESC, id DESC LIMIT 1", [$techId]);
        return (int)($r['id'] ?? 0);
    } catch (Throwable $e) { return 0; }
}

function tech_set_share_location(int $techId, bool $on): void
{
    db_execute('UPDATE technicians SET share_location = ? WHERE id = ?', [$on ? 1 : 0, $techId]);
    if (!$on) tech_position_clear($techId);
}

/** Enregistre la position envoyée par le téléphone. Refusée hors trajet ou partage coupé. */
function tech_position_save(array $tech, float $lat, float $lng, ?int $accuracy): bool
{
    if (!tech_shares_location($tech)) return false;
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat == 0.0 && $lng == 0.0)) return false;
    $ivId = tech_en_route_intervention((int)$tech['id']);
    if ($ivId === 0) { tech_position_clear((int)$tech['id']); return false; }
    db_execute('UPDATE technicians SET pos_lat = ?, pos_lng = ?, pos_accuracy = ?, pos_at = NOW(), pos_intervention_id = ? WHERE id = ?',
        [round($lat, 6), round($lng, 6), $accuracy !== null ? max(0, min(100000, $accuracy)) : null, $ivId, (int)$tech['id']]);
    return true;
}

function tech_position_clear(int $techId): void
{
    try {
        db_execute('UPDATE technicians SET pos_lat = NULL, pos_lng = NULL, pos_accuracy = NULL, pos_at = NULL, pos_intervention_id = NULL WHERE id = ?', [$techId]);
    } catch (Throwable $e) {}
}

/** Positions récentes des techniciens en trajet, pour la carte du dispatcher. */
function tech_live_positions(): array
{
    try {
        $rows = db_fetch_all(
            "SELECT t.id, t.name, t.phone, t.pos_lat, t.pos_lng, t.pos_accuracy, t.pos_at, t.pos_intervention_id,
                    i.ref, c.lastname, c.firstname, c.city
             FROM technicians t
             JOIN interventions i ON i.id = t.pos_intervention_id AND i.status = 'en_route' AND i.technician_id = t.id
             LEFT JOIN clients c ON c.id = i.client_id
             WHERE t.status = 'actif' AND t.share_location = 1 AND t.pos_lat IS NOT NULL
               AND t.pos_at > (NOW() - INTERVAL ".TECH_POSITION_MAX_AGE_MIN." MINUTE)"
        );
    } catch (Throwable $e) { return []; }
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'tech_id'  => (int)$r['id'],
            'tech'     => (string)$r['name'],
            'phone'    => (string)preg_replace('/[^\d+]/', '', (string)($r['phone'] ?? '')),   // bouton « Appeler » de la carte
            'lat'      => (float)$r['pos_lat'],
            'lng'      => (float)$r['pos_lng'],
            'accuracy' => $r['pos_accuracy'] !== null ? (int)$r['pos_accuracy'] : null,
            'age_min'  => max(0, (int)floor((time() - strtotime((string)$r['pos_at'])) / 60)),
            'iv_id'    => (int)$r['pos_intervention_id'],
            'iv_ref'   => (string)($r['ref'] ?? ''),
            'client'   => trim(((string)($r['firstname'] ?? '')).' '.((string)($r['lastname'] ?? ''))),
            'city'     => (string)($r['city'] ?? ''),
        ];
    }
    return $out;
}

/**
 * Script qui envoie la position pendant le trajet, à inclure sur les pages de
 * l'application technicien. Rien n'est envoyé hors trajet ou si le partage est coupé.
 */
function tech_position_tracker(array $tech): string
{
    if (!tech_shares_location($tech) || tech_en_route_intervention((int)$tech['id']) === 0) return '';
    $cfg = json_encode(['url' => url_for('tech/position.php'), 'csrf' => csrf_token()], JSON_UNESCAPED_SLASHES);
    return '<script>window.EMAE_POSITION='.$cfg.';</script>'
         . '<script src="'.e(asset_url('assets/js/tech-position.js')).'" defer></script>';
}
