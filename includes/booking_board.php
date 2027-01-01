<?php
declare(strict_types=1);
/**
 * Organisation des créneaux du site par le bureau (dispatcher/creneaux.php).
 *  - Ouvrir ou fermer un créneau : le choix du bureau passe avant l'ouverture automatique.
 *    Un créneau fermé n'est pas un rendez-vous : le site l'affiche « Indisponible », jamais « Déjà réservé ».
 *  - Noter un rendez-vous pris par téléphone : c'est une demande ordinaire (table quotes, type
 *    « rdv »), donc comptée avec les autres et transformable en intervention par « Qualifier ».
 */
const BOOKING_BOARD_DAYS = 56;      // le bureau voit 8 semaines, même si le site en propose moins
const BOOKING_PHONE_SOURCE = 'bureau-telephone';

function booking_override_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db_execute("CREATE TABLE IF NOT EXISTS booking_overrides (
            slot_date DATE NOT NULL, slot_key VARCHAR(40) NOT NULL,
            is_open TINYINT(1) NOT NULL, updated_by VARCHAR(120) NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (slot_date, slot_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {}
}

/** Choix du bureau à partir d'aujourd'hui : [date][créneau] => ouvert ?. */
function booking_overrides(bool $reload = false): array
{
    static $cache = null;
    if ($cache !== null && !$reload) return $cache;
    $cache = [];
    try {
        foreach (db_fetch_all('SELECT slot_date, slot_key, is_open FROM booking_overrides WHERE slot_date >= ?', [date('Y-m-d', time() - 86400)]) as $r) {
            $cache[(string)$r['slot_date']][(string)$r['slot_key']] = (int)$r['is_open'] === 1;
        }
    } catch (Throwable $e) {}
    return $cache;
}

/** Jours que le bureau peut organiser : mêmes règles que le site (jours planifiés, hors fériés), sur 8 semaines. */
function booking_board_days(): array { return booking_days(null, BOOKING_BOARD_DAYS); }

/** Ouvre (true), ferme (false) ou remet en automatique (null) un créneau, ou toute la journée si $slot = ''. */
function booking_override_set(string $ymd, string $slot, ?bool $open, string $actor): bool
{
    $slots = array_keys(booking_slots());
    if (!in_array($ymd, booking_board_days(), true) || ($slot !== '' && !in_array($slot, $slots, true))) return false;
    booking_override_table();
    foreach ($slot === '' ? $slots : [$slot] as $k) {
        if ($open === null) { db_execute('DELETE FROM booking_overrides WHERE slot_date = ? AND slot_key = ?', [$ymd, $k]); continue; }
        db_execute('INSERT INTO booking_overrides (slot_date, slot_key, is_open, updated_by) VALUES (?,?,?,?)
                    ON DUPLICATE KEY UPDATE is_open = VALUES(is_open), updated_by = VALUES(updated_by), updated_at = NOW()',
            [$ymd, $k, $open ? 1 : 0, mb_substr($actor, 0, 120)]);
    }
    booking_overrides(true);
    return true;
}

/** Vérifie la saisie d'un rendez-vous pris par téléphone. Renvoie [données, null] ou [null, message]. */
function booking_phone_validate(array $in): array
{
    $ymd = (string)($in['date'] ?? ''); $slot = (string)($in['slot'] ?? '');
    if (!in_array($ymd, booking_board_days(), true) || !isset(booking_slots()[$slot])) return [null, 'Ce créneau n\'existe pas.'];
    $name = mb_substr(trim((string)($in['full_name'] ?? '')), 0, 190);
    if ($name === '') return [null, 'Indiquez le nom du client.'];
    $phone = mb_substr(trim((string)($in['phone'] ?? '')), 0, 40);
    $n = strlen((string)preg_replace('/\D/', '', $phone));
    if ($n < 9 || $n > 15) return [null, 'Indiquez un numéro de téléphone complet.'];
    return [['date' => $ymd, 'slot' => $slot, 'full_name' => $name, 'phone' => $phone, 'reason' => mb_substr(trim((string)($in['reason'] ?? '')), 0, 120)], null];
}

/** Enregistre un rendez-vous pris par téléphone. Aucun message n'est envoyé au client. */
function booking_phone_add(array $in, string $actor): array
{
    [$d, $err] = booking_phone_validate($in);
    if ($err !== null) return [false, $err];
    $msg = 'Rendez-vous pris par téléphone : '.booking_day_label($d['date']).' — '.booking_slots()[$d['slot']]
         . "\nMotif : ".($d['reason'] !== '' ? $d['reason'] : 'non précisé')."\nNoté par : ".$actor;
    // « contacté » : le client a déjà eu quelqu'un, l'alerte « demande sans réponse » ne doit pas partir.
    db_execute("INSERT INTO quotes (full_name, phone, service_type, message, status, source, request_type, preferred_date, preferred_slot)
                VALUES (?,?,?,?,'contacté',?,'rdv',?,?)",
        [$d['full_name'], $d['phone'], $d['reason'], $msg, BOOKING_PHONE_SOURCE, $d['date'], $d['slot']]);
    return [true, null];
}

/** Annule un rendez-vous noté ici, tant qu'il n'est pas devenu une intervention. */
function booking_phone_cancel(int $id): void
{
    db_execute("UPDATE quotes SET status = 'annulé' WHERE id = ? AND source = ? AND request_type = 'rdv'
                AND NOT EXISTS (SELECT 1 FROM interventions i WHERE i.quote_id = quotes.id)", [$id, BOOKING_PHONE_SOURCE]);
}

/**
 * Rendez-vous réels de la période, par créneau : ['2027-01-05|8h-10h' => [[type, id, nom, téléphone, détail, source], …]],
 * et interventions sans heure par jour (non comptées sur le site).
 * « a_fixer » : demandes dont le créneau n'existe plus (anciennes demi-journées), à placer par le bureau.
 * @return array{slots: array<string, array>, sans_heure: array<string, int>, a_fixer: array<string, array>}
 */
function booking_board_entries(array $days): array
{
    $out = ['slots' => [], 'sans_heure' => [], 'a_fixer' => []];
    if (!$days) return $out;
    $span = [min($days), max($days)];
    try {
        $qs = db_fetch_all("SELECT id, full_name, phone, service_type, source, preferred_date, preferred_slot FROM quotes
            WHERE request_type = 'rdv' AND status NOT IN ('annulé', 'spam') AND preferred_date BETWEEN ? AND ?
              AND NOT EXISTS (SELECT 1 FROM interventions i WHERE i.quote_id = quotes.id AND i.scheduled_date IS NOT NULL AND i.scheduled_time IS NOT NULL)
            ORDER BY id", $span);
    } catch (Throwable $e) { $qs = []; }
    $connus = booking_slots();
    foreach ($qs as $q) if (!isset($connus[(string)$q['preferred_slot']])) $out['a_fixer'][$q['preferred_date']][] = ['id' => (int)$q['id'], 'nom' => (string)$q['full_name'], 'label' => booking_slot_label((string)$q['preferred_slot'])];
    else $out['slots'][$q['preferred_date'].'|'.$q['preferred_slot']][] = ['type' => 'demande', 'id' => (int)$q['id'], 'nom' => (string)$q['full_name'],
        'tel' => (string)$q['phone'], 'detail' => (string)$q['service_type'], 'source' => (string)$q['source']];
    try {
        $ivs = db_fetch_all("SELECT i.id, i.scheduled_date, i.scheduled_time, i.duration_estimate, i.type_label, c.firstname, c.lastname, c.phone
            FROM interventions i LEFT JOIN clients c ON c.id = i.client_id
            WHERE i.scheduled_date BETWEEN ? AND ? AND i.status <> 'annulé' ORDER BY i.scheduled_time", $span);
    } catch (Throwable $e) { $ivs = []; }
    foreach ($ivs as $iv) {
        if (empty($iv['scheduled_time'])) { $out['sans_heure'][$iv['scheduled_date']] = ($out['sans_heure'][$iv['scheduled_date']] ?? 0) + 1; continue; }
        foreach (array_keys(booking_add_planning([], [$iv])) as $id) $out['slots'][$id][] = ['type' => 'intervention', 'id' => (int)$iv['id'],
            'nom' => trim($iv['firstname'].' '.$iv['lastname']) ?: 'Client', 'tel' => (string)$iv['phone'],
            'detail' => trim(str_replace(':', 'h', substr((string)$iv['scheduled_time'], 0, 5)).' '.$iv['type_label']), 'source' => 'planning'];
    }
    return $out;
}

/** État d'un créneau pour le bureau : complet, ferme (par le bureau), ouvert, non_propose (automatique) ou a_venir (pas encore sur le site). */
function booking_board_state(int $n, int $cap, ?bool $choix, bool $ouvert, bool $publie): string
{
    if ($n >= $cap || ($n > 0 && !$ouvert)) return 'complet';   // même règle que booking_day_view()
    if ($choix === false) return 'ferme';
    if (!$ouvert) return 'non_propose';
    return $publie ? 'ouvert' : 'a_venir';
}
