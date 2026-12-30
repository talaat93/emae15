<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
boot_session();

// Session technicien coupée (compte désactivé, mot de passe changé) : on l'oublie.
if (empty($_SESSION['disp_id']) && empty($_SESSION['admin_id']) && !empty($_SESSION['tech_id'])) tech_session_user();

// Auth check — allow admin, dispatcher, or tech sessions
if (empty($_SESSION['disp_id']) && empty($_SESSION['admin_id']) && empty($_SESSION['tech_id'])) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

// Un technicien n'a accès qu'à la lecture des listes prédéfinies : les modifications
// d'interventions passent par sa propre fiche, qui vérifie qu'elle lui est attribuée.
if (empty($_SESSION['disp_id']) && empty($_SESSION['admin_id']) && !in_array($action, ['get_presets', 'cp', 'saisie'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

try {
    switch ($action) {

        // ── Recherche clients ──────────────────────────────────
        case 'search_clients':
            $q = trim((string)($_GET['q'] ?? ''));
            $rows = search_clients($q);
            $out = [];
            foreach ($rows as $c) {
                $out[] = [
                    'id'          => (int)$c['id'],
                    'lastname'    => (string)($c['lastname'] ?? ''),
                    'firstname'   => (string)($c['firstname'] ?? ''),
                    'email'       => (string)($c['email'] ?? ''),
                    'name'        => trim($c['lastname'].' '.($c['firstname'] ?? '')),
                    'phone'       => $c['phone'] ?? '',
                    'city'        => $c['city'] ?? '',
                    'address'     => $c['address'] ?? '',
                    'postal_code' => $c['postal_code'] ?? '',
                    'client_type' => (string)($c['client_type'] ?? ''),
                ];
            }
            echo json_encode($out);
            break;

        // ── Événements calendrier ──────────────────────────────
        case 'calendar_events':
            $start = $_GET['start'] ?? date('Y-m-01');
            $end   = $_GET['end']   ?? date('Y-m-t');
            $start = substr($start, 0, 10);
            $end   = substr($end,   0, 10);
            try {
                $rows = db_fetch_all(
                    "SELECT i.id, i.ref, i.technician_id, i.scheduled_date, i.scheduled_time, i.duration_estimate,
                            i.urgency, i.status, i.category, i.type_label,
                            c.lastname, c.firstname, t.name AS tech_name
                     FROM interventions i
                     LEFT JOIN clients c ON c.id = i.client_id
                     LEFT JOIN technicians t ON t.id = i.technician_id
                     WHERE i.scheduled_date BETWEEN ? AND ?
                     ORDER BY i.scheduled_date, i.scheduled_time",
                    [$start, $end]
                );
            } catch (Throwable $e) { $rows = []; }
            $catCfg = intervention_category_config();
            $stCfg  = intervention_status_config();
            // Renforts (2e technicien) : pour montrer aussi leurs créneaux occupés.
            $teamBy = [];
            if ($rows) {
                team_table();
                try {
                    $ids = array_map(static fn($r) => (int)$r['id'], $rows);
                    foreach (db_fetch_all('SELECT tm.intervention_id, tm.technician_id, t.name FROM intervention_team tm LEFT JOIN technicians t ON t.id = tm.technician_id WHERE tm.intervention_id IN ('.implode(',', array_fill(0, count($ids), '?')).')', $ids) as $tm) {
                        $teamBy[(int)$tm['intervention_id']][] = ['id' => (int)$tm['technician_id'], 'name' => (string)$tm['name']];
                    }
                } catch (Throwable $e) {}
            }
            $events = [];
            foreach ($rows as $r) {
                $cat   = $r['category'] ?? '';
                $color = $catCfg[$cat]['color'] ?? '#8fa0c4';
                if ((int)($r['urgency'] ?? 0)) $color = '#ef4444';
                $date  = $r['scheduled_date'] ?? '';
                $time  = $r['scheduled_time'] ? substr($r['scheduled_time'], 0, 5) : '08:00';
                $dur   = max(30, (int)($r['duration_estimate'] ?? 60));
                $start_dt = $date . 'T' . $time . ':00';
                [$hh, $mm] = explode(':', $time);
                $endMin = (int)$hh * 60 + (int)$mm + $dur;
                $end_dt = $date . 'T' . sprintf('%02d', intdiv($endMin, 60)) . ':' . sprintf('%02d', $endMin % 60) . ':00';
                $clientName = trim(($r['firstname'] ?? '') . ' ' . ($r['lastname'] ?? ''));
                $events[] = [
                    'id'              => $r['id'],
                    'title'           => ($clientName ?: 'Client') . ($r['type_label'] ? ' – ' . $r['type_label'] : ''),
                    'start'           => $start_dt,
                    'end'             => $end_dt,
                    'backgroundColor' => $color . 'cc',
                    'borderColor'     => $color,
                    'textColor'       => '#fff',
                    'extendedProps'   => [
                        'status'     => $r['status'],
                        'category'   => $cat,
                        'technician' => trim(implode(' + ', array_filter(array_merge([(string)($r['tech_name'] ?? '')], array_column($teamBy[(int)$r['id']] ?? [], 'name'))))),
                        'tech_ids'   => array_values(array_filter(array_merge([(int)($r['technician_id'] ?? 0)], array_column($teamBy[(int)$r['id']] ?? [], 'id')))),
                        'urgency'    => (bool)$r['urgency'],
                        'client'     => $clientName,
                        'ref'        => $r['ref'] ?? '',
                    ],
                ];
            }
            echo json_encode($events);
            break;

        // ── Déplacer un événement (drag & drop) ───────────────
        case 'drag_event':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'POST requis']); break; }
            $id   = (int)($_POST['id'] ?? 0);
            $date = trim((string)($_POST['new_date'] ?? ''));
            $time = trim((string)($_POST['new_time'] ?? ''));
            if ($id <= 0) { echo json_encode(['error'=>'ID invalide']); break; }
            $upd = [];
            if ($date !== '') $upd['scheduled_date'] = $date;
            if ($time !== '') $upd['scheduled_time'] = $time;
            if (!empty($upd)) update_intervention($id, $upd);
            $actorId   = (int)($_SESSION['disp_id'] ?? $_SESSION['admin_id'] ?? 0);
            $actorName = (string)($_SESSION['disp_name'] ?? 'Admin');
            log_intervention_history($id, null, 'replanifié', 'dispatcher', $actorId, $actorName, "Déplacé au $date $time");
            echo json_encode(['success' => true]);
            break;

        // ── Techniciens conseillés (page Nouvelle intervention) ─
        case 'suggest_techs':
            $sIv = [
                'id' => 0,
                'category' => preg_replace('/[^a-z_]/', '', (string)($_GET['category'] ?? '')),
                'scheduled_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['date'] ?? '')) ? (string)$_GET['date'] : '',
                'scheduled_time' => preg_match('/^\d{2}:\d{2}$/', (string)($_GET['time'] ?? '')) ? (string)$_GET['time'] : '',
                'duration_estimate' => max(15, min(600, (int)($_GET['duration'] ?? 60))),
                'urgency' => !empty($_GET['urgency']) ? 1 : 0,
                'latitude' => is_numeric($_GET['lat'] ?? null) ? (float)$_GET['lat'] : null,
                'longitude' => is_numeric($_GET['lng'] ?? null) ? (float)$_GET['lng'] : null,
            ];
            $nowBusy = [];
            try {
                foreach (db_fetch_all("SELECT technician_id FROM interventions WHERE status IN ('en_route','sur_place') AND technician_id IS NOT NULL") as $b) $nowBusy[(int)$b['technician_id']] = true;
            } catch (Throwable $e) {}
            $catAll = intervention_category_config();
            $out = [];
            foreach (assign_suggestions($sIv, 50) as $i => $sg) {
                $t = $sg['tech'];
                $out[] = [
                    'id' => (int)$t['id'], 'name' => (string)$t['name'], 'best' => $i === 0 && $sg['score'] > 0,
                    'skills' => array_values(array_map(static fn($k) => $catAll[$k]['label'] ?? $k, tech_skills($t))),
                    'skill_ok' => (bool)$sg['skill'], 'busy_now' => isset($nowBusy[(int)$t['id']]),
                    'load' => (int)$sg['load'], 'km' => $sg['km'], 'slot' => $sg['slot'], 'date' => $sg['date'], 'reason' => (string)$sg['reason'],
                ];
            }
            // Comptes non actifs : affichés en bas, pour comprendre pourquoi un technicien n'est pas proposé.
            try {
                foreach (db_fetch_all("SELECT id, name, status FROM technicians WHERE status <> 'actif' ORDER BY name") as $t) {
                    $out[] = ['id' => (int)$t['id'], 'name' => (string)$t['name'], 'best' => false, 'skills' => [], 'skill_ok' => true, 'busy_now' => false,
                              'load' => 0, 'km' => null, 'slot' => null, 'date' => null, 'reason' => '', 'inactive' => true];
                }
            } catch (Throwable $e) {}
            echo json_encode($out, JSON_UNESCAPED_UNICODE);
            break;

        // ── Codes postaux et communes (liste officielle enregistrée dans le site) ─
        case 'cp':
            echo json_encode(cpost_search(mb_substr((string)($_GET['q'] ?? ''), 0, 60)), JSON_UNESCAPED_UNICODE);
            break;

        // ── Journal d'appels : note, résultat, à rappeler ─
        case 'journal_add':
        case 'journal_done':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) { echo json_encode(['ok' => false, 'error' => 'Session expirée : rechargez la page.']); break; }
            $jActor = ['id' => (int)($_SESSION['disp_id'] ?? 0), 'name' => (string)($_SESSION['disp_name'] ?? 'Dispatcher')];
            if ($action === 'journal_done') { echo json_encode(['ok' => journal_done((int)($_POST['id'] ?? 0))]); break; }
            $jRemind = (string)($_POST['remind_at'] ?? '');
            $jPresets = journal_remind_presets(time());
            if (isset($jPresets[$jRemind])) $jRemind = $jPresets[$jRemind][1];
            elseif (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $jRemind)) $jRemind = str_replace('T', ' ', $jRemind);
            $jC = (int)($_POST['client_id'] ?? 0) ?: null; $jI = (int)($_POST['intervention_id'] ?? 0) ?: null; $jQ = (int)($_POST['quote_id'] ?? 0) ?: null;
            $jOutcome = (string)($_POST['outcome'] ?? 'note'); $jNote = (string)($_POST['note'] ?? '');
            // SMS au client en même temps (ex. « nous avons essayé de vous joindre »).
            $jSms = mb_substr(trim((string)($_POST['sms_text'] ?? '')), 0, 160); $jSmsMsg = '';
            if ($jSms !== '') {
                $jTel = journal_phone($jC, $jI, $jQ);
                $jSent = $jTel !== '' && send_sms_dispatcher($jTel, $jSms);
                $jSmsMsg = $jSent ? ' SMS envoyé.' : ' SMS non envoyé'.($jTel === '' ? ' (pas de numéro).' : ' (compte SMS non configuré ou numéro refusé).');
                if ($jSent) $jNote = trim($jNote.($jNote !== '' ? "\n" : '').'SMS : '.$jSms);
            }
            $jId = journal_add(['client_id' => $jC, 'intervention_id' => $jI, 'quote_id' => $jQ, 'outcome' => $jOutcome, 'note' => $jNote, 'remind_at' => $jRemind], $jActor);
            echo json_encode($jId ? ['ok' => true, 'id' => $jId, 'message' => ($jRemind !== '' ? 'Noté. Rappel prévu le '.date('d/m à H\hi', strtotime($jRemind)).'.' : 'Noté.').$jSmsMsg] : ['ok' => false, 'error' => 'Rien à enregistrer.'.$jSmsMsg], JSON_UNESCAPED_UNICODE);
            break;

        // ── Recherche partout : clients, interventions, demandes ─
        case 'recherche':
            echo json_encode(recherche_globale(mb_substr((string)($_GET['q'] ?? ''), 0, 80)), JSON_UNESCAPED_UNICODE);
            break;

        // ── Saisie intelligente : types de voie, rues, prénoms, noms, mots appris ─
        case 'saisie':
            header('Cache-Control: private, max-age=300');
            echo json_encode(saisie_donnees(), JSON_UNESCAPED_UNICODE);
            break;

        // ── Client déjà connu pour ce numéro de téléphone ─
        case 'find_client_phone':
            $c = null;
            try { $c = qual_find_client((string)($_GET['phone'] ?? ''), ''); } catch (Throwable $e) {}
            echo json_encode($c ? [
                'id' => (int)$c['id'], 'name' => trim(($c['lastname'] ?? '').' '.($c['firstname'] ?? '')),
                'address' => trim(($c['address'] ?? '').' '.($c['postal_code'] ?? '').' '.($c['city'] ?? '')),
                'phone' => (string)($c['phone'] ?? ''), 'client_type' => (string)($c['client_type'] ?? ''),
                'street' => (string)($c['address'] ?? ''), 'postal' => (string)($c['postal_code'] ?? ''), 'city' => (string)($c['city'] ?? ''),
            ] : null, JSON_UNESCAPED_UNICODE);
            break;

        // ── Estimation tarifaire (grille) : le navigateur n'envoie que des codes et quantités ─
        case 'estimate':
            $codes = (array)($_POST['code'] ?? []); $qtys = (array)($_POST['qty'] ?? []);
            $lines = [];
            foreach ($codes as $k => $c) {
                $c = strtoupper(trim((string)$c)); $q = (float)str_replace(',', '.', (string)($qtys[$k] ?? 1));
                if ($c !== '' && $q > 0 && $q <= 100) $lines[] = ['code' => $c, 'qty' => $q];
            }
            $vat = iv_vat_rate(['vat_rate' => in_array((string)($_POST['vat_rate'] ?? ''), ['5.5', '10', '20'], true) ? (float)$_POST['vat_rate'] : null,
                'housing_over_2y' => !empty($_POST['housing_over_2y']) ? 1 : 0], ['client_type' => (string)($_POST['client_type'] ?? '')]);
            $est = qual_estimate($lines, $vat);
            $map = price_grid_map();
            $noPrice = array_values(array_map(static fn($l) => (string)($map[$l['code']]['label'] ?? $l['code']),
                array_filter($lines, static fn($l) => isset($map[$l['code']]) && (float)$map[$l['code']]['price_ht'] <= 0 && empty($map[$l['code']]['is_percent']))));
            echo json_encode(['ok' => true, 'total_ht' => money_fr((float)$est['total_ht']), 'min' => money_fr((float)$est['range_min']), 'max' => money_fr((float)$est['range_max']),
                'vat' => rtrim(rtrim(number_format((float)$est['vat_rate'], 1, ',', ''), '0'), ','), 'count' => count($est['lines']), 'no_price' => $noPrice,
                'warnings' => array_values((array)($est['warnings'] ?? []))], JSON_UNESCAPED_UNICODE);
            break;

        // ── Historique d'un client (5 dernières interventions) ─
        case 'client_history':
            $cid = (int)($_GET['client_id'] ?? 0);
            $rows = [];
            try {
                $rows = db_fetch_all('SELECT id, ref, scheduled_date, created_at, status, category, type_label, fault_reported FROM interventions WHERE client_id = ? ORDER BY COALESCE(scheduled_date, DATE(created_at)) DESC, id DESC LIMIT 5', [$cid]);
            } catch (Throwable $e) {}
            $cat = intervention_category_config(); $st = intervention_status_config();
            echo json_encode(array_map(static fn($r) => [
                'id' => (int)$r['id'], 'ref' => (string)($r['ref'] ?? ''),
                'date' => date('d/m/Y', strtotime((string)($r['scheduled_date'] ?: $r['created_at']))),
                'what' => trim(($cat[$r['category']]['label'] ?? '').' · '.((string)($r['type_label'] ?: $r['fault_reported'])), ' ·'),
                'status' => (string)($st[$r['status']]['label'] ?? $r['status']),
            ], $rows), JSON_UNESCAPED_UNICODE);
            break;

        // ── Planning du jour : déplacer une intervention (heure et/ou technicien) ─
        case 'move_iv':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) { echo json_encode(['ok' => false, 'error' => 'Session expirée : rechargez la page.']); break; }
            $mid = (int)($_POST['id'] ?? 0); $miv = $mid > 0 ? get_intervention_by_id($mid) : null;
            $mDate = (string)($_POST['date'] ?? ''); $mTime = (string)($_POST['time'] ?? ''); $mTech = (int)($_POST['tech_id'] ?? -1);
            if (!$miv || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $mDate) || !preg_match('/^\d{2}:\d{2}$/', $mTime)) { echo json_encode(['ok' => false, 'error' => 'Déplacement invalide.']); break; }
            if (in_array((string)$miv['status'], array_merge(wf_closed(), ['rapport_rendu', 'a_revoir', 'rapport_verifie', 'facture_brouillon']), true) || in_array((string)$miv['status'], ['en_route', 'sur_place'], true) && $mTech !== (int)($miv['technician_id'] ?? 0)) {
                echo json_encode(['ok' => false, 'error' => 'Intervention déjà commencée ou terminée : elle ne peut plus changer de technicien ici.']); break;
            }
            $upd = ['scheduled_date' => $mDate, 'scheduled_time' => $mTime.':00'];
            $newTech = null; $techChanged = $mTech >= 0 && $mTech !== (int)($miv['technician_id'] ?? 0);
            if ($techChanged) {
                if ($mTech > 0) {
                    $newTech = get_tech_by_id($mTech);
                    if (!$newTech || ($newTech['status'] ?? '') !== 'actif') { echo json_encode(['ok' => false, 'error' => 'Technicien inactif.']); break; }
                    $mAbs = absence_day_status(absence_map([$mDate])[$mTech][$mDate] ?? []);
                    $mMin = (int)substr($mTime, 0, 2) * 60 + (int)substr($mTime, 3, 2);
                    $mBusy = array_filter($mAbs['busy'], static fn($b) => $mMin >= $b[0] && $mMin < $b[1]);
                    if ($mAbs['absent'] || $mBusy) { echo json_encode(['ok' => false, 'error' => $newTech['name'].' est absent'.($mAbs['absent'] ? ' ce jour-là' : ' à cette heure').' ('.$mAbs['label'].').'], JSON_UNESCAPED_UNICODE); break; }
                    $upd['technician_id'] = $mTech;
                    if (in_array((string)$miv['status'], ['nouveau', 'a_assigner', 'confirmé'], true)) $upd['status'] = 'assigné';
                } else {
                    $upd['technician_id'] = null;
                    if ((string)$miv['status'] === 'assigné') $upd['status'] = 'a_assigner';
                }
            }
            update_intervention($mid, $upd);
            $actorId = (int)($_SESSION['disp_id'] ?? $_SESSION['admin_id'] ?? 0); $actorName = (string)($_SESSION['disp_name'] ?? 'Dispatcher');
            $note = 'Planning du jour : '.date('d/m', strtotime($mDate)).' à '.$mTime.($techChanged ? ($newTech ? ' — '.($miv['tech_name'] ? 'réassignée de '.$miv['tech_name'].' à ' : 'assignée à ').$newTech['name'] : ' — retirée de '.($miv['tech_name'] ?? 'son technicien')) : '');
            log_intervention_history($mid, (string)$miv['status'], (string)($upd['status'] ?? $miv['status']), 'dispatcher', $actorId, $actorName, $note);
            if ($newTech) notify_intervention_assigned($mid);
            echo json_encode(['ok' => true, 'message' => $newTech ? 'Confiée à '.$newTech['name'].' à '.$mTime.' : il doit accepter.' : ($techChanged ? 'Retirée du technicien.' : 'Déplacée à '.$mTime.'.')], JSON_UNESCAPED_UNICODE);
            break;

        // ── Mise à jour statut ─────────────────────────────────
        case 'update_status':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'POST requis']); break; }
            $id        = (int)($_POST['id'] ?? 0);
            $newStatus = trim((string)($_POST['status'] ?? ''));
            $allowed   = array_keys(intervention_status_config());
            if ($id <= 0 || !in_array($newStatus, $allowed, true)) {
                echo json_encode(['error' => 'Paramètres invalides']); break;
            }
            $iv = get_intervention_by_id($id);
            if (!$iv) { echo json_encode(['error' => 'Intervention introuvable']); break; }
            $oldStatus = $iv['status'] ?? '';
            $upd = ['status' => $newStatus];
            if (in_array($newStatus, ['terminé', 'rapport_rendu'], true) && empty($iv['tech_completed_at'])) {
                $upd['tech_completed_at'] = date('Y-m-d H:i:s');
            }
            update_intervention($id, $upd);
            $actorId   = (int)($_SESSION['disp_id'] ?? $_SESSION['tech_id'] ?? $_SESSION['admin_id'] ?? 0);
            $actorName = (string)($_SESSION['disp_name'] ?? $_SESSION['tech_name'] ?? 'Système');
            log_intervention_history($id, $oldStatus, $newStatus, 'dispatcher', $actorId, $actorName);
            echo json_encode(['success' => true, 'badge' => intervention_status_badge($newStatus)]);
            break;

        // ── Assigner technicien ────────────────────────────────
        case 'assign_tech':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'POST requis']); break; }
            $id     = (int)($_POST['id'] ?? 0);
            $techId = (int)($_POST['technician_id'] ?? 0);
            if ($id <= 0) { echo json_encode(['error'=>'ID invalide']); break; }
            $upd = ['technician_id' => $techId ?: null];
            if ($techId > 0) {
                $iv = get_intervention_by_id($id);
                if ($iv && in_array($iv['status'], ['nouveau','a_assigner','confirmé'], true)) {
                    $upd['status'] = 'assigné';
                }
            }
            $before = get_intervention_by_id($id);
            update_intervention($id, $upd);
            $actorId   = (int)($_SESSION['disp_id'] ?? $_SESSION['admin_id'] ?? 0);
            $actorName = (string)($_SESSION['disp_name'] ?? 'Admin');
            if ($techId > 0 && $techId !== (int)($before['technician_id'] ?? 0)) notify_intervention_assigned($id);
            log_intervention_history($id, null, 'assigné', 'dispatcher', $actorId, $actorName, "Tech ID: $techId");
            echo json_encode(['success' => true]);
            break;

        // ── Marqueurs carte ────────────────────────────────────
        // ── Carte : dernière position des techniciens qui la partagent (livraison 40) ─
        case 'tech_positions':
            echo json_encode(pos_for_map(), JSON_UNESCAPED_UNICODE);
            break;

        case 'map_markers':
            geocode_missing_interventions(8);
            try {
                $rows = db_fetch_all(
                    "SELECT i.id, i.ref, i.status, i.category, i.urgency, i.latitude, i.longitude,
                            c.lastname, c.firstname, c.address, c.city AS client_city,
                            t.name AS tech_name, i.technician_id
                     FROM interventions i
                     LEFT JOIN clients c ON c.id = i.client_id
                     LEFT JOIN technicians t ON t.id = i.technician_id
                     WHERE i.latitude IS NOT NULL AND i.longitude IS NOT NULL
                     AND NOT (i.latitude = 0 AND i.longitude = 0)
                     AND i.status NOT IN ('annulé','payé')
                     ORDER BY i.urgency DESC, i.created_at DESC"
                );
            } catch (Throwable $e) { $rows = []; }
            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'id'        => (int)$r['id'],
                    'ref'       => $r['ref'] ?? 'INT #'.$r['id'],
                    'lat'       => (float)$r['latitude'],
                    'lng'       => (float)$r['longitude'],
                    'client'    => trim(($r['firstname']??'').' '.($r['lastname']??'')),
                    'address'   => $r['address'] ?? '',
                    'city'      => $r['client_city'] ?? '',
                    'status'    => $r['status'] ?? '',
                    'category'  => $r['category'] ?? '',
                    'tech_name' => $r['tech_name'] ?? '',
                    'tech_id'   => (int)($r['technician_id'] ?? 0),
                    'urgency'   => (bool)$r['urgency'],
                ];
            }
            echo json_encode($out);
            break;

        // ── Géocodage ──────────────────────────────────────────
        case 'geocode':
            $address = trim((string)($_GET['address'] ?? ''));
            $city    = trim((string)($_GET['city']    ?? ''));
            $postal  = trim((string)($_GET['postal']  ?? ''));
            $result  = geocode_address($address, $city, $postal);
            echo json_encode($result);
            break;

        // ── Listes prédéfinies (types d'intervention, matériel, photos) ──
        case 'get_presets':
            $type = trim((string)($_GET['type'] ?? ''));
            if (!in_array($type, ['intervention_type', 'material', 'photo_type'], true)) { echo json_encode([]); break; }
            $rows = get_presets($type, trim((string)($_GET['category'] ?? '')));
            $catCfg = intervention_category_config();
            echo json_encode(array_map(static fn($p) => [
                'id'       => (int)$p['id'],
                'label'    => (string)$p['label'],
                'category' => (string)($p['category'] ?? ''),
                'group'    => ($p['category'] ?? '') !== '' ? ($catCfg[$p['category']]['label'] ?? ucfirst((string)$p['category'])) : 'Général',
            ], $rows));
            break;

        case 'save_preset':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (empty($_SESSION['disp_id']) && empty($_SESSION['admin_id']))) {
                http_response_code(403); echo json_encode(['error' => 'Non autorisé']); break;
            }
            $type  = trim((string)($_POST['type'] ?? ''));
            $label = trim((string)($_POST['label'] ?? ''));
            if (!in_array($type, ['intervention_type', 'material', 'photo_type'], true) || $label === '' || mb_strlen($label) > 255) {
                echo json_encode(['error' => 'Paramètres invalides']); break;
            }
            echo json_encode(['success' => true, 'id' => save_preset($type, $label, trim((string)($_POST['category'] ?? '')))]);
            break;

        // ── KPIs ───────────────────────────────────────────────
        case 'kpis':
            echo json_encode(dispatcher_kpis());
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Action inconnue: ' . $action]);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
