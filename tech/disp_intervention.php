<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/tech_recherche.php';
require_once __DIR__.'/_ui.php';
$tech   = require_tech_auth();
$techId = (int)$tech['id'];

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: '.url_for('tech/dashboard.php')); exit; }

function load_iv(int $id, int $techId): ?array {
    try {
        return db_fetch(
            "SELECT i.*, c.id AS c_id, c.lastname, c.firstname, c.phone AS client_phone,
                    c.address AS client_address, c.city AS client_city, c.postal_code AS client_postal,
                    c.floor AS client_floor, c.digicode AS client_digicode, c.access_info AS client_access,
                    c.email AS client_email, d.name AS disp_name
             FROM interventions i
             LEFT JOIN clients c ON c.id = i.client_id
             LEFT JOIN dispatchers d ON d.id = i.dispatcher_id
             WHERE i.id = ? AND (i.technician_id = ? OR i.id IN (SELECT intervention_id FROM intervention_team WHERE technician_id = ?))",
            [$id, $techId, $techId]
        );
    } catch (Throwable $e) { return null; }
}

/** Photos enregistrées, toujours sous la forme [{type, path}]. */
function iv_photos(array $iv): array {
    $raw = json_decode((string)($iv['tech_photos'] ?? '[]'), true);
    $out = [];
    foreach (is_array($raw) ? $raw : [] as $ph) {
        if (is_array($ph) && !empty($ph['path'])) {
            $one = ['type' => (string)($ph['type'] ?? ''), 'path' => (string)$ph['path']];
            // Photo ajoutée par le technicien en renfort : on garde qui l'a prise.
            if (!empty($ph['by'])) { $one['by'] = (int)$ph['by']; $one['by_name'] = (string)($ph['by_name'] ?? ''); }
            $out[] = $one;
        }
        elseif (is_string($ph) && $ph !== '') $out[] = ['type' => '', 'path' => $ph];
    }
    return $out;
}

$iv = load_iv($id, $techId);
if (!$iv) { header('Location: '.url_for('tech/dashboard.php')); exit; }
// En renfort : le technicien principal pilote la fiche ; le renfort consulte et, si le
// dispatcher l'a demandé, rédige son propre rapport (includes/team.php).
$isHelper = (int)($iv['technician_id'] ?? 0) !== $techId;
$member   = $isHelper ? team_member($id, $techId) : null;
$teamMode = report_mode($iv);

$self = url_for('tech/disp_intervention.php?id='.$id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = trim((string)($_POST['action'] ?? ''));

    if ($isHelper) {
        if ($action === 'team_report' && $teamMode === 'chacun' && team_report_open((string)$iv['status'])) {
            $submit = ($_POST['submit_report'] ?? '') === '1';
            if ($submit && (trim((string)($_POST['diagnostic'] ?? '')) === '' || trim((string)($_POST['report'] ?? '')) === '')) {
                team_report_save($id, $techId, $_POST, false);
                flash('error', 'Rapport enregistré mais pas envoyé : il manque le diagnostic ou les travaux réalisés.');
            } else {
                team_report_save($id, $techId, $_POST, $submit);
                flash('success', $submit ? 'Rapport envoyé au bureau.' : 'Rapport enregistré.');
            }
            header('Location: '.$self.'#rapport'); exit;
        }
        // Photos du renfort : ajoutées au même rapport que celles du technicien principal.
        if ($action === 'team_photos' && wf_tech_editable((string)($iv['status'] ?? ''))) {
            $photos = iv_photos($iv);
            $n = 0;
            if (!empty($_FILES['photos']['name'][0])) {
                $dir = __DIR__.'/../storage/uploads/interventions/'.$id.'/';
                if (!is_dir($dir)) mkdir($dir, 0775, true);
                $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $type = mb_substr(trim((string)($_POST['photo_type'] ?? '')), 0, 120);
                foreach ($_FILES['photos']['tmp_name'] as $i => $tmp) {
                    if ($n >= 10 || ($_FILES['photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($_FILES['photos']['size'][$i] ?? 0) > 15 * 1024 * 1024) continue;
                    $mt = mime_content_type($tmp) ?: '';
                    if (!isset($mimeMap[$mt])) continue;
                    $fn = 'renfort_'.$id.'_'.$techId.'_'.date('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$mimeMap[$mt];
                    if (move_uploaded_file($tmp, $dir.$fn)) {
                        $photos[] = ['type' => $type !== '' ? $type : 'Photo de '.$tech['name'].' (renfort)', 'path' => 'storage/uploads/interventions/'.$id.'/'.$fn,
                                     'by' => $techId, 'by_name' => (string)$tech['name']];
                        $n++;
                    }
                }
            }
            if ($n) {
                update_intervention($id, ['tech_photos' => json_encode($photos)]);
                log_intervention_history($id, (string)$iv['status'], (string)$iv['status'], 'technicien', $techId, (string)$tech['name'], $n.' photo'.($n > 1 ? 's' : '').' ajoutée'.($n > 1 ? 's' : '').' (renfort)');
                flash('success', $n.' photo'.($n > 1 ? 's ajoutées' : ' ajoutée').' au rapport.');
            } else {
                flash('error', 'Aucune photo ajoutée (format JPEG, PNG ou WebP, 15 Mo au plus).');
            }
            header('Location: '.$self.'#photos-renfort'); exit;
        }
        if ($action === 'team_delete_photo' && wf_tech_editable((string)($iv['status'] ?? ''))) {
            $photos = iv_photos($iv);
            $idx = (int)($_POST['idx'] ?? -1);
            // Le renfort ne retire que ses propres photos.
            if (isset($photos[$idx]) && (int)($photos[$idx]['by'] ?? 0) === $techId) {
                $file = realpath(__DIR__.'/../'.$photos[$idx]['path']);
                $base = realpath(__DIR__.'/../storage/uploads/interventions/'.$id);
                if ($file && $base && str_starts_with($file, $base)) @unlink($file);
                array_splice($photos, $idx, 1);
                update_intervention($id, ['tech_photos' => json_encode($photos)]);
                flash('success', 'Photo retirée.');
            }
            header('Location: '.$self.'#photos-renfort'); exit;
        }
        if ($action !== 'client_note') {
            flash('error', 'Vous êtes en renfort : c\'est le technicien principal qui fait cette action.');
            header('Location: '.$self); exit;
        }
    }

    // Réponse à l'attribution : accepter, ou refuser avec un motif (la fiche repart au dispatcher).
    if ($action === 'accept' && ($iv['tech_response'] ?? '') === 'en_attente') {
        assign_accept($iv, $tech);
        flash('success', 'Intervention acceptée. Le dispatcher est informé.');
        header('Location: '.$self); exit;
    }
    if ($action === 'refuse' && ($iv['tech_response'] ?? '') === 'en_attente') {
        $reason = trim((string)($_POST['reason'] ?? ''));
        $detail = trim((string)($_POST['reason_detail'] ?? ''));
        if (!in_array($reason, assign_refusal_reasons(), true)) $reason = 'Autre';
        if ($reason === 'Autre' && $detail === '') {
            flash('error', 'Précisez le motif du refus.');
            header('Location: '.$self); exit;
        }
        assign_refuse($iv, $tech, $reason.($detail !== '' ? ' — '.$detail : ''));
        flash('success', 'Refus transmis au dispatcher.');
        redirect_to('tech/dashboard.php');
    }

    if ($action === 'status') {
        if (($iv['tech_response'] ?? '') === 'en_attente') {
            flash('error', 'Acceptez d\'abord l\'intervention.');
            header('Location: '.$self); exit;
        }
        $ns = trim((string)($_POST['status'] ?? ''));
        // Partage de la position pendant le trajet : choix fait au moment du départ, mémorisé.
        if ($ns === 'en_route' && isset($_POST['share_location'])) {
            tech_set_share_location($techId, $_POST['share_location'] === '1');
        }
        if ($ns === 'sur_place') tech_position_clear($techId);   // arrivé : la position n'est plus partagée
        // Envoi gardé hors connexion et parti plus tard : jamais de retour en arrière (déjà sur place ou terminée).
        $already = in_array((string)($iv['status'] ?? ''), array_merge(['sur_place'], wf_field_done()), true);
        if (in_array($ns, ['en_route', 'sur_place'], true) && $ns !== ($iv['status'] ?? '') && !($ns === 'en_route' && $already)) {
            $upd = ['status' => $ns];
            $at = date('Y-m-d H:i:s', offline_ts());   // heure réelle de l'appui, même sans réseau à ce moment-là
            if ($ns === 'en_route'  && empty($iv['tech_started_at'])) $upd['tech_started_at'] = $at;
            if ($ns === 'sur_place' && empty($iv['tech_arrived_at'])) $upd['tech_arrived_at'] = $at;
            update_intervention($id, $upd);
            log_intervention_history($id, $iv['status'], $ns, 'technicien', $techId, (string)$tech['name'], offline_late(5) ? 'Envoyé au retour du réseau (action faite à '.date('H:i', offline_ts()).')' : '');
            if ($ns === 'en_route' && !offline_late(20)) notify_client_en_route($id);   // SMS « en route » inutile s'il part trop tard
            flash('success', $ns === 'en_route' ? 'Trajet démarré. Le dispatcher est informé.' : 'Arrivée enregistrée.');
        }
        if (($_POST['back'] ?? '') === 'list') redirect_to(tr_liste_url((string)($_POST['back_v'] ?? ''), (string)($_POST['back_q'] ?? '')));
        header('Location: '.$self); exit;
    }

    // Fin estimée : le technicien sur place indique où il en est et le temps qu'il lui reste,
    // pour que le dispatcher sache quand il pourra lui confier l'intervention suivante.
    if ($action === 'eta') {
        $prog = (string)($_POST['progress'] ?? '');
        $rest = (int)($_POST['remaining'] ?? 0);
        if (($iv['status'] ?? '') !== 'sur_place' || !isset(eta_progress_options()[$prog]) || !in_array($rest, eta_remaining_options(), true)) {
            flash('error', 'Estimation non enregistrée : choisissez l\'avancement puis le temps restant.');
            header('Location: '.$self); exit;
        }
        $end = time() + $rest * 60;
        update_intervention($id, ['tech_eta_end' => date('Y-m-d H:i:s', $end), 'tech_eta_at' => date('Y-m-d H:i:s'), 'tech_progress' => $prog]);
        log_intervention_history($id, 'sur_place', 'sur_place', 'technicien', $techId, (string)$tech['name'],
            'Avancement : '.mb_strtolower(eta_progress_options()[$prog], 'UTF-8').' — fin estimée vers '.eta_hm($end));
        flash('success', 'Estimation envoyée au dispatcher : fin vers '.eta_hm($end).'.');
        header('Location: '.$self); exit;
    }

    $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    $isOpen = wf_tech_editable((string)($iv['status'] ?? ''));

    // Retirer une photo déjà envoyée (tant que l'intervention n'est pas terminée).
    if ($action === 'delete_photo' && $isOpen) {
        $photos = iv_photos($iv);
        $idx = (int)($_POST['idx'] ?? -1);
        if (isset($photos[$idx])) {
            $file = realpath(__DIR__.'/../'.$photos[$idx]['path']);
            $base = realpath(__DIR__.'/../storage/uploads/interventions/'.$id);
            if ($file && $base && str_starts_with($file, $base)) @unlink($file);
            array_splice($photos, $idx, 1);
            update_intervention($id, ['tech_photos' => json_encode($photos)]);
        }
        header('Content-Type: application/json'); echo json_encode(['ok' => true]); exit;
    }

    if ($action === 'report' && $isOpen) {
        $photos = iv_photos($iv);
        if (!empty($_FILES['photos']['name'][0])) {
            $dir = __DIR__.'/../storage/uploads/interventions/'.$id.'/';
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $types   = (array)($_POST['photo_types'] ?? []);
            foreach ($_FILES['photos']['tmp_name'] as $i => $tmp) {
                if (($_FILES['photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
                $mt = mime_content_type($tmp) ?: '';
                if (!isset($mimeMap[$mt])) continue;
                $fn = 'tech_'.$id.'_'.date('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$mimeMap[$mt];
                if (move_uploaded_file($tmp, $dir.$fn)) {
                    $photos[] = ['type' => mb_substr(trim((string)($types[$i] ?? '')), 0, 120), 'path' => 'storage/uploads/interventions/'.$id.'/'.$fn];
                }
            }
        }

        $mats = json_decode(trim((string)($_POST['tech_materials_used'] ?? '[]')), true);
        $mats = is_array($mats) ? array_values(array_filter($mats, static fn($m) => is_array($m) && trim((string)($m['name'] ?? '')) !== '')) : [];
        // Prestations de la grille : seuls le code et la quantité sont retenus, le prix vient toujours de price_grid.
        $gridMap = price_grid_map();
        $lines = [];
        foreach ((array)json_decode((string)($_POST['tech_lines'] ?? '[]'), true) as $l) {
            $code = strtoupper(trim((string)($l['code'] ?? '')));
            $qty  = round((float)str_replace(',', '.', (string)($l['qty'] ?? 1)), 2);
            if (isset($gridMap[$code]) && $qty > 0) $lines[] = ['code' => $code, 'qty' => $qty];
        }
        // Heures d'arrivée et de fin saisies par le technicien (HH:MM, jour de l'intervention).
        $day = !empty($iv['tech_arrived_at']) ? substr((string)$iv['tech_arrived_at'], 0, 10) : (!empty($iv['scheduled_date']) && $iv['scheduled_date'] <= date('Y-m-d') ? (string)$iv['scheduled_date'] : date('Y-m-d'));
        $arr  = preg_match('/^\d{2}:\d{2}$/', (string)($_POST['arrival_time'] ?? '')) ? (string)$_POST['arrival_time'] : '';
        $end  = preg_match('/^\d{2}:\d{2}$/', (string)($_POST['tech_close_time'] ?? '')) ? (string)$_POST['tech_close_time'] : '';

        $yn  = static fn(string $k) => ($_POST[$k] ?? '') === '' ? null : (int)$_POST[$k];
        $num = static fn(string $k) => ($v = trim(str_replace([',', ' '], ['.', ''], (string)($_POST[$k] ?? '')))) === '' ? null : (float)$v;
        $pay = in_array($_POST['payment_status'] ?? '', ['payé', 'non_payé'], true) ? (string)$_POST['payment_status'] : null;
        $upd = [
            'tech_fault_label'       => trim((string)($_POST['tech_fault_label'] ?? '')),
            'tech_diagnostic'        => trim((string)($_POST['tech_diagnostic'] ?? '')),
            'tech_report'            => trim((string)($_POST['tech_report'] ?? '')),
            'tech_lines'             => json_encode($lines),
            'tech_return_visit'      => $yn('tech_return_visit'),
            'tech_quote_needed'      => $yn('tech_quote_needed'),
            'tech_quote_text'        => ($yn('tech_quote_needed') === 1 ? mb_substr(trim((string)($_POST['tech_quote_text'] ?? '')), 0, 4000) : '') ?: null,
            'tech_notes_extra'       => trim((string)($_POST['tech_notes_extra'] ?? '')),
            'tech_device_number'     => trim((string)($_POST['tech_device_number'] ?? '')),
            'tech_ticket_time'       => trim((string)($_POST['tech_ticket_time'] ?? '')) ?: null,
            'tech_elevator_restored' => $yn('tech_elevator_restored'),
            'tech_photos'            => json_encode($photos),
            'tech_materials_used'    => json_encode($mats, JSON_UNESCAPED_UNICODE),
            'tech_client_name'       => trim((string)($_POST['tech_client_name'] ?? '')) ?: null,
            'payment_status'         => $pay,
            'payment_note'           => mb_substr(trim((string)($_POST['payment_note'] ?? '')), 0, 500) ?: null,
        ];
        // Bilan : résultat, motif, état de l'installation, origine (+ anciens champs déduits).
        $upd = array_merge($upd, bilan_from_post($_POST));
        if ($arr !== '') $upd['tech_arrived_at'] = $day.' '.$arr.':00';
        if ($end !== '') $upd['tech_close_time'] = $end.':00';
        // Montants recalculés côté serveur à partir de la grille (jamais depuis le navigateur).
        $calc = tech_report_pricing(array_merge($iv, $upd));
        if ($calc['lines']) { $upd['amount_ht'] = $calc['total_ht']; $upd['amount_ttc'] = $calc['total_ttc']; }
        if ($pay === 'payé') {
            $upd['payment_method'] = trim((string)($_POST['payment_method'] ?? '')) ?: null;
            if (!$calc['lines']) $upd['amount_ttc'] = $num('amount_ttc') ?? ($iv['amount_ttc'] !== null ? (float)$iv['amount_ttc'] : null);
            if (empty($iv['paid_at'])) $upd['paid_at'] = date('Y-m-d H:i:s');
        } elseif ($pay === 'non_payé') {
            $upd['paid_at'] = null;
        }
        // Signatures : images PNG dessinées au doigt, conservées telles quelles.
        foreach (['client_signature', 'tech_signature'] as $sk) {
            $sig = (string)($_POST[$sk] ?? '');
            if ($sig === 'clear') {
                $upd[$sk] = null;
            } elseif (str_starts_with($sig, 'data:image/png;base64,') && strlen($sig) < 600000
                      && base64_decode(substr($sig, 22), true) !== false) {
                $upd[$sk] = $sig;
            }
        }

        $message = 'Rapport enregistré.';
        $done = false;
        if (!empty($_POST['mark_complete'])) {
            // Tout ce qui est marqué d'une * doit être rempli pour clôturer.
            $after = array_merge($iv, $upd);
            $missing = [];
            if (empty($after['tech_arrived_at']))                $missing[] = 'l\'heure d\'arrivée';
            if (empty($after['tech_close_time']))                $missing[] = 'l\'heure de fin';
            elseif (!empty($after['tech_arrived_at']) && substr((string)$after['tech_close_time'], 0, 5) <= date('H:i', strtotime((string)$after['tech_arrived_at'])))
                                                                  $missing[] = 'une heure de fin postérieure à l\'arrivée';
            if (trim((string)$after['tech_diagnostic']) === '')  $missing[] = 'le diagnostic';
            if (trim((string)$after['tech_report']) === '')      $missing[] = 'les travaux réalisés';
            // Prestations facultatives : le bureau peut valider sans (garantie, contrat, geste commercial).
            array_push($missing, ...bilan_missing($after));
            if ((int)($after['tech_quote_needed'] ?? 0) === 1 && trim((string)($after['tech_quote_text'] ?? '')) === '') {
                $missing[] = 'les travaux à chiffrer pour le devis';
            }
            $allPhotos = iv_photos($after);
            if (count($allPhotos) < 2)                            $missing[] = 'au moins 2 photos';
            $lackPhotos = array_diff(intervention_photos_to_take($iv), array_column($allPhotos, 'type'));
            if ($lackPhotos)                                      $missing[] = 'les photos demandées ('.implode(', ', $lackPhotos).')';
            if (empty($after['payment_status']))                  $missing[] = 'le paiement (payé ou non)';
            if (trim((string)$after['tech_client_name']) === '')  $missing[] = 'le nom du client signataire';
            if (empty($after['client_signature']))                $missing[] = 'la signature du client';
            if (empty($after['tech_signature']))                  $missing[] = 'votre signature';
            if ($missing) {
                update_intervention($id, $upd);
                flash('error', 'Rapport enregistré, mais pour terminer il manque : '.implode(', ', $missing).'.');
                if ($ajax) { header('Content-Type: application/json'); echo json_encode(['redirect' => $self.'#rapport']); exit; }
                header('Location: '.$self.'#rapport'); exit;
            }
            $now = date('Y-m-d H:i:s');
            $upd['status'] = 'rapport_rendu';
            if (empty($iv['tech_completed_at'])) $upd['tech_completed_at'] = date('Y-m-d H:i:s', offline_ts());
            $done = true;
            $message = 'Intervention terminée. Le rapport est disponible.';
        }
        update_intervention($id, $upd);
        if ($done) {
            log_intervention_history($id, $iv['status'], 'rapport_rendu', 'technicien', $techId, (string)$tech['name'], 'Rapport rendu depuis l\'application technicien');
            notify_report_submitted($id);
            // Devis à faire pour plus tard : brouillon créé et dispatcher prévenu.
            if ((int)($upd['tech_quote_needed'] ?? 0) === 1) {
                try { devis_from_tech($id, (string)$upd['tech_quote_text'], $tech); } catch (Throwable $e) { integration_log('audit', 'devis technicien #'.$id.' : '.$e->getMessage()); }
            }
            // Matériel utilisé retiré du stock du véhicule (une seule fois par intervention).
            try { stock_consume_report($id, $techId, (string)$tech['name']); } catch (Throwable $e) { error_log('[EMAE stock] '.$e->getMessage()); }
            // Panne à code résolue : retenue pour la prochaine fois (« Déjà résolu par l'équipe »).
            try { fault_learned_record($id); } catch (Throwable $e) { error_log('[EMAE codes appris] '.$e->getMessage()); }
            review_run_after_response($id);   // relecture (Claude ou contrôles standard) sans faire attendre le technicien
        }
        flash('success', $message);
        $to = $self.($done ? '' : '#rapport');
        if ($ajax) { header('Content-Type: application/json'); echo json_encode(['redirect' => $to]); exit; }
        header('Location: '.$to); exit;
    }

    if ($action === 'update_client') {
        $cid = (int)($iv['c_id'] ?? 0);
        $mail = mb_substr(trim((string)($_POST['client_email'] ?? '')), 0, 190);
        if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Adresse e-mail invalide : rien n\'a été modifié.');
            header('Location: '.$self); exit;
        }
        // Nom mal écrit par le bureau : le technicien le corrige (un nom vide garde l'ancien).
        $prenom = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($_POST['client_firstname'] ?? ''))), 0, 100);
        $nom    = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($_POST['client_lastname'] ?? ''))), 0, 100);
        if ($nom === '') { $prenom = (string)($iv['firstname'] ?? ''); $nom = (string)($iv['lastname'] ?? ''); }
        if ($cid > 0) {
            try {
                $ancien = trim(($iv['firstname'] ?? '').' '.($iv['lastname'] ?? ''));
                $nouveau = trim($prenom.' '.$nom);
                db_execute('UPDATE clients SET firstname = ?, lastname = ? WHERE id = ?', [$prenom, $nom, $cid]);
                if ($nouveau !== $ancien) {
                    log_intervention_history($id, (string)$iv['status'], (string)$iv['status'], 'technicien', $techId, (string)($tech['name'] ?? 'Technicien'),
                        'Nom du client corrigé : « '.$ancien.' » → « '.$nouveau.' »');
                }
                db_execute(
                    "UPDATE clients SET phone = ?, email = ?, address = ?, postal_code = ?, city = ?, floor = ?, digicode = ? WHERE id = ?",
                    [
                        trim((string)($_POST['client_phone'] ?? '')),
                        $mail,
                        trim((string)($_POST['client_address'] ?? '')),
                        trim((string)($_POST['client_postal'] ?? '')),
                        trim((string)($_POST['client_city'] ?? '')),
                        trim((string)($_POST['client_floor'] ?? '')),
                        trim((string)($_POST['client_digicode'] ?? '')),
                        $cid,
                    ]
                );
                flash('success', 'Coordonnées du client mises à jour.');
            } catch (Throwable $e) {}
        }
        header('Location: '.$self); exit;
    }

    // Petite remarque sur le client (souvenir, accès, caractère…) : visible par le bureau sur sa fiche.
    if ($action === 'client_note') {
        $cid = (int)($iv['c_id'] ?? 0);
        $body = trim((string)($_POST['note'] ?? ''));
        if ($cid > 0 && $body !== '') {
            try {
                client_add_note($cid, $body.' — intervention '.($iv['ref'] ?? '#'.$id), ['id' => 0, 'name' => (string)$tech['name'].' (technicien)']);
                flash('success', 'Remarque enregistrée. Le bureau la voit sur la fiche du client.');
            } catch (Throwable $e) { flash('error', 'Remarque non enregistrée, réessayez.'); }
        }
        header('Location: '.$self.'#client'); exit;
    }

    if ($action === 'update_financial') {
        $num = static fn(string $k) => ($v = trim(str_replace(',', '.', (string)($_POST[$k] ?? '')))) === '' ? null : (float)$v;
        update_intervention($id, [
            'amount_ht'      => $num('amount_ht'),
            'amount_ttc'     => $num('amount_ttc'),
            'deposit'        => $num('deposit'),
            'payment_method' => trim((string)($_POST['payment_method'] ?? '')) ?: null,
        ]);
        flash('success', 'Paiement mis à jour.');
        header('Location: '.$self); exit;
    }

    header('Location: '.$self); exit;
}

// ─── Affichage ───────────────────────────────────────────────
$status   = (string)($iv['status'] ?? 'nouveau');
$isDone   = in_array($status, wf_field_done(), true);
$isCancel = $status === 'annulé';
$locked   = $isDone || $isCancel;
$photos   = iv_photos($iv);
$mats     = json_decode((string)($iv['tech_materials_used'] ?? '[]'), true);
$mats     = is_array($mats) ? $mats : [];
$clientName = trim(($iv['firstname'] ?? '').' '.($iv['lastname'] ?? '')) ?: 'Client';
$addr     = ta_address($iv['client_address'] ?? '', $iv['client_postal'] ?? '', $iv['client_city'] ?? '');
// Position de l'adresse pour la carte : calculée une seule fois puis gardée sur la fiche
// (0/0 = adresse introuvable, pour ne pas la rechercher à chaque ouverture).
if (($iv['latitude'] ?? null) === null && $addr !== '') {
    $g = geocode_address((string)($iv['client_address'] ?? ''), (string)($iv['client_city'] ?? ''), (string)($iv['client_postal'] ?? ''));
    if ($g['lat'] !== null) { update_intervention($id, ['latitude' => $g['lat'], 'longitude' => $g['lng']]); $iv['latitude'] = $g['lat']; $iv['longitude'] = $g['lng']; }
    elseif ($g['reached']) update_intervention($id, ['latitude' => 0, 'longitude' => 0]);
}
$catLabel = intervention_category_config()[$iv['category'] ?? '']['label'] ?? '';
$isLift   = ($iv['category'] ?? '') === 'ascenseur';
$hm       = static fn(?string $dt) => $dt ? date('H:i', strtotime($dt)) : '';

try {
    $history = db_fetch_all("SELECT * FROM intervention_history WHERE intervention_id = ? ORDER BY created_at DESC LIMIT 20", [$id]);
} catch (Throwable $e) { $history = []; }

$cur = match (true) {
    $isDone               => 3,
    $status === 'sur_place' => 2,
    $status === 'en_route'  => 1,
    default               => 0,
};
$steps = [
    ['Planifiée', !empty($iv['scheduled_time']) ? substr((string)$iv['scheduled_time'], 0, 5) : ''],
    ['En route',  $hm($iv['tech_started_at'] ?? null)],
    ['Sur place', $hm($iv['tech_arrived_at'] ?? null)],
    ['Terminée',  $hm($iv['tech_completed_at'] ?? null)],
];

$csrf = csrf_token();
ta_head(($iv['ref'] ?? 'Intervention').' — '.$clientName);
?>
<header class="ta-top">
  <a class="ta-icon-btn" href="<?= e(url_for('tech/dashboard.php')) ?>" aria-label="Retour"><?= ta_icon('back') ?></a>
  <div class="grow">
    <h1><?= e($clientName) ?></h1>
    <div class="sub"><?= e(trim(($iv['ref'] ?? '').' · '.($catLabel ?: 'Intervention'), ' ·')) ?></div>
  </div>
  <?= ta_pill($status) ?>
</header>

<?php if (!$isCancel): ?>
<div class="ta-steps" aria-label="Avancement">
  <?php foreach ($steps as $i => [$label, $when]): ?>
    <div class="ta-step <?= $i < $cur || ($i === 3 && $isDone) ? 'done' : ($i === $cur ? 'cur' : '') ?>">
      <i></i><?= e($label) ?><small><?= e($when ?: ' ') ?></small>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<main class="ta-main <?= $locked || $isHelper ? '' : 'has-bar' ?>">
  <?php if ($m = flash('success')): ?><div class="ta-flash ok"><?= e($m) ?></div><?php endif; ?>
  <?php if ($m = flash('error')): ?><div class="ta-flash err"><?= e($m) ?></div><?php endif; ?>
  <?php if ($isCancel): ?><div class="ta-flash err">Cette intervention a été annulée par le dispatcher.</div><?php endif; ?>
  <?php if ($status === 'a_revoir'): ?>
  <div class="ta-flash err" style="font-weight:500;">
    <b>Rapport à compléter</b><br><?= nl2br(e((string)($iv['review_message'] ?? 'Le bureau vous demande de compléter votre rapport.'))) ?>
    <div style="margin-top:.4rem;"><a href="#rapport" style="color:inherit;font-weight:700;text-decoration:underline;">Compléter maintenant</a>, puis appuyez sur « Terminer ».</div>
  </div>
  <?php endif; ?>
  <?php /* « Quand pensez-vous finir ? » retiré à la demande du propriétaire (29/12/2026). */ ?>
  <?php if ($isHelper): $principal = get_tech_by_id((int)$iv['technician_id']); ?>
  <div class="ta-flash" style="background:#eef2ff;color:#3730a3;">Vous êtes <b>en renfort</b> de <?= e((string)($principal['name'] ?? 'votre collègue')) ?><?= !empty($principal['phone']) ? ' (<a href="'.e(ta_tel((string)$principal['phone'])).'" style="color:inherit;">'.e((string)$principal['phone']).'</a>)' : '' ?>. C'est lui qui indique le trajet, l'arrivée et la fin.</div>
  <?php endif; ?>
  <?php $pending = ($iv['tech_response'] ?? '') === 'en_attente' && !$locked && !$isHelper; ?>
  <?php if ($pending): ?>
  <section class="ta-card" id="reponse" style="border-color:#f59e0b;">
    <div class="ta-card-h" style="background:#fffbeb;"><h3>Nouvelle intervention : l'acceptez-vous ?</h3></div>
    <div class="ta-card-b">
      <div class="ta-text" style="margin-bottom:.8rem;">
        <?= !empty($iv['scheduled_date']) ? 'Prévue le '.e(date('d/m/Y', strtotime((string)$iv['scheduled_date']))).(!empty($iv['scheduled_time']) ? ' à '.e(substr((string)$iv['scheduled_time'], 0, 5)) : '') : 'Date à confirmer' ?>
        <?= !empty($iv['duration_estimate']) ? ' · environ '.(int)$iv['duration_estimate'].' min' : '' ?>
        <?= !empty($iv['urgency']) ? ' · <b style="color:#dc2626;">URGENT</b>' : '' ?>
      </div>
      <details id="refus">
        <summary class="ta-btn" style="list-style:none;justify-content:center;">Refuser…</summary>
        <form method="post" style="margin-top:.7rem;display:flex;flex-direction:column;gap:.5rem;">
          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="refuse">
          <label class="req" for="reason" style="font-weight:600;font-size:.9rem;">Motif du refus</label>
          <select id="reason" name="reason" required style="padding:.65rem;border:1px solid var(--line);border-radius:10px;font:inherit;">
            <?php foreach (assign_refusal_reasons() as $r): ?><option><?= e($r) ?></option><?php endforeach; ?>
          </select>
          <textarea name="reason_detail" rows="2" placeholder="Précision (obligatoire pour « Autre »)" style="padding:.65rem;border:1px solid var(--line);border-radius:10px;font:inherit;"></textarea>
          <button type="submit" class="ta-btn" style="color:#991b1b;border-color:#fecaca;background:#fef2f2;">Confirmer le refus</button>
        </form>
      </details>
    </div>
  </section>
  <?php endif; ?>

  <!-- La panne, en gros, avant tout le reste -->
  <?php
  $panneTitre = (string)($iv['type_label'] ?: $catLabel);
  $panneTxt = trim((string)($iv['fault_reported'] ?? ''));
  $panneDesc = trim((string)($iv['description'] ?? ''));
  if ($panneTxt !== '' && $panneDesc !== '' && str_contains($panneDesc, $panneTxt)) $panneTxt = '';
  $created = created_label($iv['created_at'] ?? null, time());
  ?>
  <section class="ta-panne">
    <div class="ta-panne-k">La panne<?= !empty($iv['urgency']) ? ' · <span class="ta-urgent">Urgent</span>' : '' ?></div>
    <?php if ($panneTitre !== ''): ?><div class="ta-panne-t"><?= e($panneTitre) ?></div><?php endif; ?>
    <?php if (!empty($iv['installation_type'])): ?><div class="ta-panne-meta" style="margin-top:.25rem;color:var(--t2);font-size:.88rem;">Appareil : <b><?= e($iv['installation_type']) ?></b><?= !empty($iv['tech_device_number']) ? ' · n° '.e($iv['tech_device_number']) : '' ?></div><?php endif; ?>
    <?php if (wf_tech_editable((string)($iv['status'] ?? ''))): ?><?= nameplate_card($iv, url_for('tech/plaque.php'), $csrf) ?><?php endif; ?>
    <?php
    // Fiche SAV de l'appareil (marque + modèle), ou les fiches de la marque, ou la liste SAV.
    $savM = sav_match((string)($iv['installation_type'] ?? ''), sav_all());
    $savUrl = $savM['exacte'] ? 'tech/sav.php?f='.rawurlencode((string)$savM['exacte']['slug']).'&iv='.$id
        : 'tech/sav.php'.(count($savM['marque']) === 1 ? '?f='.rawurlencode((string)$savM['marque'][0]['slug']).'&iv='.$id : '');
    $savLabel = $savM['exacte'] ? 'Fiche SAV '.$savM['exacte']['marque'].' '.$savM['exacte']['modele']
        : (count($savM['marque']) === 1 ? 'Fiche SAV '.$savM['marque'][0]['marque'].' '.$savM['marque'][0]['modele'] : 'Fiches SAV (notices, pressions, codes)');
    ?>
    <?php if ($savM['marque'] || in_array((string)($iv['category'] ?? ''), ['chauffage', 'climatisation'], true)): ?>
    <a class="ta-sav-btn" href="<?= e(url_for($savUrl)) ?>"><?= ta_icon('tool') ?><span><?= e($savLabel) ?></span></a>
    <?php endif; ?>
    <?php
    // Accès direct aux pannes classiques, sur le bon appareil quand le texte de l'intervention le dit.
    require_once __DIR__.'/../includes/formation.php';
    $panneApp = formation_appareil_du_texte(implode(' ', [(string)($iv['installation_type'] ?? ''), (string)($iv['type_label'] ?? ''), $panneTxt, $panneDesc]));
    if ($panneApp !== null || in_array((string)($iv['category'] ?? ''), ['chauffage', 'plomberie'], true)): ?>
    <a class="ta-sav-btn" href="<?= e(url_for('tech/formation.php?v=pannes'.($panneApp !== null ? '&r='.formation_case($panneApp) : '').'&iv='.$id)) ?>"><?= ta_icon('book') ?><span>Trouver une panne<?= $panneApp !== null ? ' ('.e(mb_strtolower(formation_appareils()[$panneApp][1])).')' : '' ?></span></a>
    <?php endif; ?>
    <?php if ($panneTxt !== ''): ?><div class="ta-panne-d"><?= e($panneTxt) ?></div><?php endif; ?>
    <?php if ($panneDesc !== ''): ?><div class="ta-panne-d"><?= e($panneDesc) ?></div><?php endif; ?>
    <?php if ($panneTxt === '' && $panneDesc === ''): ?><div class="ta-panne-d ta-muted">Pas de description : appelez le client ou le bureau si besoin.</div><?php endif; ?>
    <?= fault_guide_card($iv, 'tech', url_for('tech/fault_guide.php'), csrf_token()) ?>
    <?= device_history_card($iv, 'tech') ?>
    <?php if ($created !== ''): ?><div class="ta-panne-meta"><?= e($created) ?></div><?php endif; ?>
  </section>

  <!-- Client & accès -->
  <section class="ta-card" id="client">
    <div class="ta-card-h">
      <h3>Client et accès</h3>
      <?php if (!$locked && !$isHelper): ?><button type="button" onclick="openSheet('sheet-client')">Modifier</button><?php endif; ?>
    </div>
    <div class="ta-card-b">
      <?php
      // Texte copié par le bouton « Copier » : nom, adresse, accès, téléphone, e-mail.
      $clientCopy = implode("\n", array_filter([
          $clientName, $addr,
          trim(implode(' · ', array_filter([!empty($iv['client_floor']) ? 'Étage '.$iv['client_floor'] : '', !empty($iv['client_digicode']) ? 'Code '.$iv['client_digicode'] : '']))),
          (string)($iv['client_phone'] ?? ''), (string)($iv['client_email'] ?? ''),
      ], static fn($x) => trim((string)$x) !== ''));
      ?>
      <div style="display:flex;align-items:center;gap:.5rem;">
        <div style="font-weight:600;flex:1;min-width:0;"><?= e($clientName) ?></div>
        <button type="button" class="ta-copy-btn" data-copy="<?= e($clientCopy) ?>" aria-label="Copier les informations du client"><?= ta_icon('copy') ?><span>Copier</span></button>
      </div>
      <?php if ($addr !== ''): ?><div class="ta-text" style="margin-top:.15rem;"><?= e($addr) ?></div><?php endif; ?>
      <?php
      $access = array_filter([
          !empty($iv['client_floor']) ? 'Étage '.$iv['client_floor'] : '',
          !empty($iv['client_digicode']) ? 'Code '.$iv['client_digicode'] : '',
          (string)($iv['client_access'] ?? ''),
      ]);
      ?>
      <?php if ($access): ?><div class="ta-muted" style="font-size:.88rem;margin-top:.25rem;"><?= e(implode(' · ', $access)) ?></div><?php endif; ?>
      <?php if (!empty($iv['client_email'])): ?>
        <div style="font-size:.88rem;margin-top:.25rem;"><a href="mailto:<?= e($iv['client_email']) ?>" style="color:var(--blue);"><?= e($iv['client_email']) ?></a></div>
      <?php elseif (!$locked && !$isHelper): ?>
        <button type="button" onclick="openSheet('sheet-client')" style="font-size:.86rem;color:var(--blue);font-weight:600;margin-top:.3rem;">+ Ajouter l'e-mail du client</button>
      <?php endif; ?>
      <?= render_tech_zone_map(isset($iv['latitude']) ? (float)$iv['latitude'] : null, isset($iv['longitude']) ? (float)$iv['longitude'] : null, $addr) ?>
      <div style="display:flex;gap:.5rem;margin-top:.8rem;">
        <?php if (!empty($iv['client_phone'])): ?>
          <a class="ta-btn grow" href="<?= e(ta_tel($iv['client_phone'])) ?>"><?= ta_icon('phone') ?>Appeler</a>
        <?php endif; ?>
        <?php if ($addr !== ''): ?>
          <button type="button" class="ta-btn grow" onclick="openSheet('sheet-adresse')"><?= ta_icon('route') ?>Adresse</button>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Demande -->
  <section class="ta-card">
    <div class="ta-card-h"><h3>Demande</h3></div>
    <div class="ta-card-b">
      <?php if (!empty($iv['type_label']) || $catLabel): ?>
        <div style="font-weight:600;"><?= e($iv['type_label'] ?: $catLabel) ?></div>
      <?php endif; ?>
      <div class="ta-row"><span>Date</span><span><?= !empty($iv['scheduled_date']) ? e(ta_fr_date($iv['scheduled_date'])).(!empty($iv['scheduled_time']) ? ' à '.e(substr((string)$iv['scheduled_time'], 0, 5)) : '') : 'À confirmer' ?></span></div>
      <?php if (!empty($iv['duration_estimate'])): ?><div class="ta-row"><span>Durée prévue</span><span><?= e(ta_duration((int)$iv['duration_estimate'])) ?></span></div><?php endif; ?>
      <?php if (!empty($iv['urgency'])): ?><div class="ta-row"><span>Priorité</span><span><span class="ta-urgent">Urgent</span></span></div><?php endif; ?>
      <?php if (!empty($iv['installation_type'])): ?><div class="ta-row"><span>Installation</span><span><?= e($iv['installation_type']) ?></span></div><?php endif; ?>
      <?php if (($clientPhotos = intervention_client_photos_html($iv)) !== ''): ?>
      <div style="margin-top:.7rem;"><div class="ta-muted" style="font-size:.85rem;margin-bottom:.35rem;">📷 Photos envoyées par le client</div><?= $clientPhotos ?></div>
      <?php endif; ?>
      <?php if (($mn = materials_text($iv['materials_needed'] ?? '')) !== ''): ?><div class="ta-text ta-muted" style="margin-top:.4rem;">Matériel à prévoir :
<?= e($mn) ?></div><?php endif; ?>
      <?php if (!empty($iv['notes_admin'])): ?><div class="ta-note"><b>Consignes du dispatcher</b><?= e($iv['notes_admin']) ?></div><?php endif; ?>
    </div>
  </section>

  <!-- Messages avec le bureau (livraison 38) : bulle flottante, fil de messages et photos -->
  <?php $msgUnread = msg_unread($id, 'tech'); ?>
  <button type="button" class="msg-bulle" id="msg-bulle" aria-label="Messages avec le bureau<?= $msgUnread ? ' : '.$msgUnread.' non lu(s)' : '' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H9l-5 4V6a1 1 0 0 1 1-1z"/></svg>
    <span class="msg-pastille" id="msg-pastille"<?= $msgUnread ? '' : ' hidden' ?>><?= $msgUnread ?: '' ?></span>
  </button>
  <div class="ta-sheet" id="sheet-msg" onclick="if(event.target===this)closeSheet(this.id)">
    <div class="ta-sheet-in" id="messages">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-bottom:.6rem;">
        <h3 style="margin:0;">Messages avec le bureau</h3>
        <button type="button" class="ta-btn" style="width:auto;padding:.35rem .7rem;" onclick="closeSheet('sheet-msg')">Fermer</button>
      </div>
      <div id="msg-fil" data-msg data-lazy data-badge="#msg-pastille" data-url="<?= e(url_for('tech/messages.php?iv='.$id)) ?>" data-csrf="<?= e($csrf) ?>" data-empty="Écrivez au bureau : question, photo, imprévu… Il reçoit une notification."></div>
    </div>
  </div>
  <script>
  (function () {
    var bulle = document.getElementById('msg-bulle'), past = document.getElementById('msg-pastille'), fil = document.getElementById('msg-fil'), sheet = document.getElementById('sheet-msg');
    var peek = <?= json_encode(url_for('tech/messages.php?iv='.$id.'&peek=1')) ?>;
    function ouvrir() { openSheet('sheet-msg'); past.hidden = true; past.textContent = ''; if (window.emaeMessagerie) { if (!fil.dataset.mgReady) emaeMessagerie.init(fil); else if (fil.emaeReload) fil.emaeReload(); } }
    bulle.addEventListener('click', ouvrir);
    if (location.hash === '#messages') window.addEventListener('load', ouvrir);
    // Fenêtre fermée : coup d'œil toutes les 20 s pour la pastille (sans marquer lu).
    setInterval(function () {
      if (document.hidden || sheet.classList.contains('open') || fil.dataset.mgReady) return;
      fetch(peek, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
        if (d && d.unread) { past.hidden = false; past.textContent = d.unread; }
      }).catch(function () {});
    }, 20000);
  })();
  </script>
  <style>
  .msg-bulle { position: fixed; right: 16px; bottom: calc(152px + var(--safe-b, 0px)); z-index: 70; width: 56px; height: 56px; border-radius: 50%; border: 0; background: #0a84ff; color: #fff; box-shadow: 0 6px 18px rgba(15,23,42,.28); display: flex; align-items: center; justify-content: center; cursor: pointer; }
  .msg-bulle svg { width: 26px; height: 26px; }
  .msg-pastille { position: absolute; top: -2px; right: -2px; min-width: 20px; height: 20px; padding: 0 5px; box-sizing: border-box; border-radius: 10px; background: #ff3b30; color: #fff; font-size: .72rem; font-weight: 700; display: flex; align-items: center; justify-content: center; border: 2px solid #fff; }
  .msg-pastille[hidden] { display: none; }
  </style>

  <!-- Aide : bulle flottante, ouverte à la demande (Claude Code sur le PC du bureau, relais Claude) -->
  <?php if (!$isCancel): ?>
  <button type="button" class="aide-bulle" id="aide-bulle" aria-label="Besoin d'aide ?" onclick="openSheet('sheet-aide')">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.3 2.4c-.5.2-.8.6-.8 1.1v.5M12 16.5h.01"/></svg>
    <span class="aide-pastille" id="aide-pastille" hidden></span>
  </button>
  <div class="ta-sheet" id="sheet-aide" onclick="if(event.target===this)closeSheet(this.id)">
    <div class="ta-sheet-in" id="aide">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;">
        <h3 style="margin:0;">Besoin d'aide ?</h3>
        <span class="ta-muted" id="aide-etat" style="font-size:.78rem;"></span>
      </div>
      <div class="ta-muted" style="font-size:.8rem;margin:.2rem 0 .7rem;">Pour cette intervention · l'assistant connaît la panne et l'appareil.</div>
      <div id="aide-liste"></div>
      <form id="aide-form" style="margin-top:.4rem;">
        <textarea class="ta-textarea" id="aide-q" maxlength="2000" style="min-height:70px;" placeholder="Ex. : chaudière Saunier Duval ThemaPlus en code F28 après purge, que vérifier ?"></textarea>
        <div id="aide-vignettes" class="aide-vignettes"></div>
        <div style="display:flex;gap:.5rem;margin-top:.45rem;">
          <button type="button" class="ta-btn" id="aide-photo-btn"><?= ta_icon('camera') ?>Photo</button>
          <button type="submit" class="ta-btn primary grow">Envoyer</button>
        </div>
        <input type="file" id="aide-photo" accept="image/*" multiple hidden>
        <div class="ta-muted" style="font-size:.76rem;margin-top:.35rem;">Photos : 4 au plus, vues par le bureau (l'assistant du PC lit seulement le texte : décrivez ce qu'on voit). En cas de danger (gaz, électricité), mettez d'abord en sécurité et appelez le bureau.</div>
      </form>
      <button type="button" class="ta-btn" style="width:100%;margin-top:.6rem;" onclick="closeSheet('sheet-aide')">Fermer</button>
    </div>
  </div>
  <script>
  (function () {
    var url = <?= json_encode(url_for('tech/assist.php?iv='.$id)) ?>, csrf = <?= json_encode($csrf) ?>;
    var liste = document.getElementById('aide-liste'), etat = document.getElementById('aide-etat'), form = document.getElementById('aide-form'), q = document.getElementById('aide-q');
    var pastille = document.getElementById('aide-pastille'), vign = document.getElementById('aide-vignettes'), fichier = document.getElementById('aide-photo');
    var timer = null, photos = [], vusRep = null;
    function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
    function rendre(data) {
      etat.textContent = data.pc_online ? 'Assistant connecté' : '';
      liste.innerHTML = data.items.map(function (it) {
        var ph = (it.photos || []).map(function (u) { return '<a href="' + esc(u) + '" target="_blank"><img src="' + esc(u) + '" alt=""></a>'; }).join('');
        var rep = it.status === 'repondu'
          ? '<div class="aide-r"><b>' + esc(it.by) + '</b><div>' + esc(it.answer).replace(/\n/g, '<br>') + '</div></div>'
          : (it.status === 'sans_reponse'
              ? '<div class="aide-r aide-ko">Pas de réponse automatique : le bureau est prévenu. Appelez-le si c\'est urgent.</div>'
              : '<div class="aide-r aide-wait">' + esc(it.status_label) + '</div>');
        return '<div class="aide-item"><div class="aide-q"><small>' + esc(it.at) + '</small>' + esc(it.question) + (ph ? '<div class="aide-ph">' + ph + '</div>' : '') + '</div>' + rep + '</div>';
      }).join('');
      // Pastille sur la bulle : une réponse arrivée pendant que la fenêtre est fermée.
      var nbRep = data.items.filter(function (it) { return it.status === 'repondu'; }).length;
      var ouverte = document.getElementById('sheet-aide').classList.contains('open');
      if (vusRep === null || ouverte) vusRep = nbRep;
      pastille.hidden = nbRep <= vusRep;
      var attente = data.items.some(function (it) { return it.status === 'en_attente' || it.status === 'en_cours' || it.status === 'relais'; });
      clearTimeout(timer);
      timer = setTimeout(charger, attente ? 5000 : 30000);
    }
    function charger() { fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(rendre).catch(function () { clearTimeout(timer); timer = setTimeout(charger, 15000); }); }
    document.getElementById('aide-bulle').addEventListener('click', function () { pastille.hidden = true; vusRep = null; charger(); });
    // Photos : réduites à 1600 px avant l'envoi.
    function reduire(f) {
      return new Promise(function (ok) {
        var img = new Image(), u = URL.createObjectURL(f);
        img.onload = function () {
          var k = Math.min(1, 1600 / Math.max(img.width, img.height)), c = document.createElement('canvas');
          c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
          c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
          c.toBlob(function (b) { ok(b || f); }, 'image/jpeg', 0.82);
        };
        img.onerror = function () { ok(f); };
        img.src = u;
      });
    }
    function vignettes() {
      vign.innerHTML = '';
      photos.forEach(function (b, i) {
        var d = document.createElement('div'); d.className = 'aide-vg';
        var im = document.createElement('img'); im.src = URL.createObjectURL(b); d.appendChild(im);
        var x = document.createElement('button'); x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', 'Retirer la photo');
        x.onclick = function () { photos.splice(i, 1); vignettes(); }; d.appendChild(x);
        vign.appendChild(d);
      });
    }
    document.getElementById('aide-photo-btn').addEventListener('click', function () { fichier.click(); });
    fichier.addEventListener('change', function () {
      var fs = Array.prototype.slice.call(fichier.files || []).slice(0, 4 - photos.length);
      Promise.all(fs.map(reduire)).then(function (bs) { photos = photos.concat(bs).slice(0, 4); vignettes(); fichier.value = ''; });
    });
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var t = q.value.trim(); if (!t && !photos.length) return;
      var b = form.querySelector('button[type=submit]'); b.disabled = true;
      var fd = new FormData(); fd.append('csrf_token', csrf); fd.append('question', t);
      photos.forEach(function (p, i) { fd.append('photos[]', p, 'aide-' + (i + 1) + '.jpg'); });
      fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
        .then(function (d) { q.value = ''; photos = []; vignettes(); rendre(d); }).finally(function () { b.disabled = false; });
    });
    charger();
  })();
  </script>
  <style>
  .aide-bulle { position: fixed; right: 16px; bottom: calc(86px + var(--safe-b, 0px)); z-index: 70; width: 56px; height: 56px; border-radius: 50%; border: 0; background: var(--p, #ee7d1a); color: #fff; box-shadow: 0 6px 18px rgba(15,23,42,.28); display: flex; align-items: center; justify-content: center; cursor: pointer; }
  .aide-bulle svg { width: 28px; height: 28px; }
  .aide-pastille { position: absolute; top: 4px; right: 4px; width: 14px; height: 14px; border-radius: 50%; background: #dc2626; border: 2px solid #fff; }
  .aide-item { margin-bottom:.8rem; }
  .aide-q { background:#eef2ff; color:#1e1b4b; border-radius:10px 10px 10px 2px; padding:.55rem .7rem; font-size:.92rem; }
  .aide-q small { display:block; color:#6366f1; font-size:.72rem; }
  .aide-ph { display:flex; gap:.3rem; flex-wrap:wrap; margin-top:.35rem; }
  .aide-ph img { width:64px; height:64px; object-fit:cover; border-radius:6px; }
  .aide-r { background:#f7f9fc; border:1px solid var(--line); border-radius:10px 10px 2px 10px; padding:.6rem .75rem; margin:.35rem 0 0 1.2rem; font-size:.92rem; line-height:1.5; }
  .aide-r b { display:block; font-size:.74rem; color:var(--t2); margin-bottom:.15rem; }
  .aide-wait { color:var(--t2); font-style:italic; }
  .aide-ko { background:var(--amber-lt); color:#8a5300; }
  .aide-vignettes { display:flex; gap:.4rem; flex-wrap:wrap; margin-top:.4rem; }
  .aide-vg { position:relative; }
  .aide-vg img { width:64px; height:64px; object-fit:cover; border-radius:6px; display:block; }
  .aide-vg button { position:absolute; top:-6px; right:-6px; width:22px; height:22px; border-radius:50%; border:0; background:#111827; color:#fff; font-size:14px; line-height:1; }
  </style>
  <?php endif; ?>

  <?php if ($isHelper): $allPh = iv_photos($iv); $canPh = wf_tech_editable($status); ?>
  <!-- Photos du renfort : dans le même rapport que celles du technicien principal -->
  <section class="ta-card" id="photos-renfort">
    <div class="ta-card-h"><h3>Photos</h3><span class="ta-muted" style="font-size:.82rem;"><?= count($allPh) ?> dans le rapport</span></div>
    <div class="ta-card-b">
      <?php if ($allPh): ?>
      <div class="rf-grid">
        <?php foreach ($allPh as $pi => $ph): $mine = (int)($ph['by'] ?? 0) === $techId; ?>
          <figure class="rf-ph">
            <a href="<?= e(asset_url($ph['path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(asset_url($ph['path'])) ?>" alt="<?= e($ph['type'] ?: 'Photo') ?>" loading="lazy"></a>
            <figcaption><?= e($mine ? 'Vous' : (((string)($ph['by_name'] ?? '')) ?: (string)($principal['name'] ?? 'Principal'))) ?><?= $ph['type'] !== '' && !str_starts_with($ph['type'], 'Photo de ') ? ' · '.e($ph['type']) : '' ?></figcaption>
            <?php if ($mine && $canPh): ?>
              <form method="post" onsubmit="return confirm('Retirer cette photo ?');">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="team_delete_photo"><input type="hidden" name="idx" value="<?= (int)$pi ?>">
                <button type="submit" class="rf-del" aria-label="Retirer la photo">×</button>
              </form>
            <?php endif; ?>
          </figure>
        <?php endforeach; ?>
      </div>
      <?php else: ?><div class="ta-muted" style="font-size:.88rem;">Aucune photo pour l'instant.</div><?php endif; ?>
      <?php if ($canPh): $toTake = intervention_photos_to_take($iv); ?>
      <form method="post" enctype="multipart/form-data" class="rf-add">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="team_photos">
        <select name="photo_type" class="ta-input" aria-label="Ce que montre la photo">
          <option value="">Photo (sans précision)</option>
          <?php foreach ($toTake as $pt): ?><option value="<?= e($pt) ?>"><?= e($pt) ?></option><?php endforeach; ?>
          <option value="Photo avant intervention">Photo avant intervention</option>
          <option value="Photo après intervention">Photo après intervention</option>
          <option value="Photo pièce défectueuse">Photo pièce défectueuse</option>
        </select>
        <label class="ta-btn grow rf-pick"><?= ta_icon('camera') ?>Prendre ou choisir des photos
          <input type="file" name="photos[]" accept="image/*" multiple onchange="if (this.files.length) this.form.submit();" hidden>
        </label>
      </form>
      <div class="ta-muted" style="font-size:.8rem;margin-top:.45rem;">Vos photos s'ajoutent au rapport de l'intervention, avec celles de <?= e((string)($principal['name'] ?? 'du technicien principal')) ?>.</div>
      <?php endif; ?>
    </div>
  </section>
  <style>
  .rf-grid { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:.5rem; margin-bottom:.75rem; }
  .rf-ph { position:relative; margin:0; }
  .rf-ph img { width:100%; aspect-ratio:1; object-fit:cover; border-radius:10px; display:block; }
  .rf-ph figcaption { font-size:.7rem; color:#6e6e73; margin-top:.2rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .rf-del { position:absolute; top:4px; right:4px; width:26px; height:26px; border-radius:50%; border:none; background:rgba(0,0,0,.6); color:#fff; font-size:1rem; line-height:1; cursor:pointer; }
  .rf-add { display:flex; flex-direction:column; gap:.5rem; }
  .rf-pick { cursor:pointer; }
  </style>

  <!-- Rapport du renfort -->
  <section class="ta-card" id="rapport">
    <div class="ta-card-h"><h3>Mon rapport</h3><?php if (!empty($member['submitted_at'])): ?><span class="ta-muted" style="font-size:.82rem;">Envoyé le <?= e(date('d/m à H:i', strtotime((string)$member['submitted_at']))) ?></span><?php endif; ?></div>
    <div class="ta-card-b">
    <?php if ($teamMode !== 'chacun'): ?>
      <div class="ta-text">Un seul rapport est demandé pour cette intervention : il est rempli par <?= e((string)($principal['name'] ?? 'le technicien principal')) ?>. Vous pouvez laisser une remarque sur le client ci-dessus.</div>
    <?php elseif (!team_report_open($status)): ?>
      <div class="ta-text">L'intervention est facturée : votre rapport ne peut plus être modifié.</div>
      <?php foreach (['diagnostic' => 'Diagnostic', 'report' => 'Travaux réalisés', 'notes' => 'Remarques'] as $k => $l): if (trim((string)($member[$k] ?? '')) === '') continue; ?>
        <div class="ta-label" style="margin-top:.7rem;"><?= e($l) ?></div><div class="ta-text"><?= e((string)$member[$k]) ?></div>
      <?php endforeach; ?>
    <?php else: ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="team_report">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;" class="ta-field">
          <div><label class="ta-label" for="h-arr">Arrivée</label><input class="ta-input" id="h-arr" type="time" name="arrived_time" value="<?= e((string)($member['arrived_time'] ?? '')) ?>"></div>
          <div><label class="ta-label" for="h-end">Fin</label><input class="ta-input" id="h-end" type="time" name="close_time" value="<?= e((string)($member['close_time'] ?? '')) ?>"></div>
        </div>
        <div class="ta-field">
          <label for="h-diag" class="req">Diagnostic</label>
          <textarea class="ta-textarea" id="h-diag" name="diagnostic" placeholder="Ce que vous avez constaté…"><?= e((string)($member['diagnostic'] ?? '')) ?></textarea>
          <?= ref_phrases_html('phrase_diag', (string)($iv['category'] ?? ''), 'h-diag') ?>
        </div>
        <div class="ta-field">
          <label for="h-rep" class="req">Travaux réalisés</label>
          <textarea class="ta-textarea" id="h-rep" name="report" placeholder="Ce que vous avez fait…"><?= e((string)($member['report'] ?? '')) ?></textarea>
          <?= ref_phrases_html('phrase_travaux', (string)($iv['category'] ?? ''), 'h-rep') ?>
        </div>
        <div class="ta-field">
          <label for="h-notes">Remarques</label>
          <textarea class="ta-textarea" id="h-notes" name="notes" style="min-height:64px;" placeholder="Pour le bureau (facultatif)"><?= e((string)($member['notes'] ?? '')) ?></textarea>
        </div>
        <div style="display:flex;gap:.5rem;">
          <button type="submit" name="submit_report" value="0" class="ta-btn grow"><?= ta_icon('save') ?>Enregistrer</button>
          <button type="submit" name="submit_report" value="1" class="ta-btn ok grow"><?= ta_icon('check') ?><?= !empty($member['submitted_at']) ? 'Renvoyer' : 'Envoyer mon rapport' ?></button>
        </div>
        <div class="ta-muted" style="font-size:.8rem;margin-top:.5rem;">Les prestations, la signature et le paiement sont dans le rapport du technicien principal ; vos photos (ci-dessus) s'ajoutent au même rapport.</div>
      </form>
    <?php endif; ?>
    </div>
  </section>
  <?php else: ?>
  <!-- Rapport -->
  <?php if ($locked): ?>
  <section class="ta-card" id="rapport">
    <div class="ta-card-h">
      <h3>Rapport d'intervention</h3>
      <a href="<?= e(url_for('dispatcher/rapport_pdf.php?id='.$id)) ?>" target="_blank" rel="noopener">PDF</a>
    </div>
    <div class="ta-card-b">
      <?php
      $yesNo = static fn($v) => $v === null || $v === '' ? '—' : ((int)$v ? 'Oui' : 'Non');
      $rows = [
          'Intitulé de la panne' => $iv['tech_fault_label'] ?? '',
          'N° d\'appareil'       => $iv['tech_device_number'] ?? '',
      ];
      // Bilan (rapports récents) ; sinon les anciens champs Oui / Non.
      $bilanRows = bilan_rows($iv);
      if ($bilanRows) {
          $rows += $bilanRows;
      } else {
          $rows['Réalisable'] = $yesNo($iv['tech_realizable'] ?? null);
          $rows['Mauvaise utilisation'] = $yesNo($iv['tech_bad_use'] ?? null);
          $rows['Intervention terminée'] = $yesNo($iv['tech_job_completed'] ?? null);
      }
      if ($isLift) $rows['Ascenseur remis en service'] = $yesNo($iv['tech_elevator_restored'] ?? null);
      if (($iv['tech_job_completed'] ?? null) !== null && (int)$iv['tech_job_completed'] === 0) {
          $rows['Motif'] = (string)($iv['tech_incomplete_reason'] ?? '');
          $rows['Retour à prévoir'] = $yesNo($iv['tech_return_visit'] ?? null);
      }
      if ((int)($iv['tech_quote_needed'] ?? 0) === 1) $rows['Devis à faire'] = 'Oui — '.(string)($iv['tech_quote_text'] ?? '');
      $rows['Arrivée'] = $hm($iv['tech_arrived_at'] ?? null);
      $rows['Fin'] = !empty($iv['tech_close_time']) ? substr((string)$iv['tech_close_time'], 0, 5) : $hm($iv['tech_completed_at'] ?? null);
      foreach ($rows as $k => $v): if ((string)$v === '') continue; ?>
        <div class="ta-row"><span><?= e($k) ?></span><span><?= e($v) ?></span></div>
      <?php endforeach; ?>
      <?php if (correction_has($iv)): ?><div class="ta-flash ok" style="margin:.6rem 0 0;font-size:.84rem;">Rapport corrigé (orthographe, vocabulaire technique) : c'est cette version qui figure dans le PDF.</div><?php endif; ?>
      <?php if (!empty($iv['tech_diagnostic'])): ?><div class="ta-label" style="margin-top:.7rem;">Diagnostic</div><div class="ta-text"><?= e(correction_text($iv, 'tech_diagnostic')) ?></div><?php endif; ?>
      <?php if (!empty($iv['tech_report'])): ?><div class="ta-label" style="margin-top:.7rem;">Travaux réalisés</div><div class="ta-text"><?= e(correction_text($iv, 'tech_report')) ?></div><?php endif; ?>
      <?php if (correction_has($iv)): ?>
        <details style="margin-top:.5rem;font-size:.86rem;"><summary class="ta-muted" style="cursor:pointer;">Mon texte d'origine</summary>
          <?php foreach (['tech_diagnostic' => 'Diagnostic', 'tech_report' => 'Travaux réalisés'] as $cf => $cl): if (trim((string)$iv[$cf]) === '') continue; ?>
            <div class="ta-label" style="margin-top:.4rem;"><?= e($cl) ?></div><div class="ta-text ta-muted"><?= e((string)$iv[$cf]) ?></div>
          <?php endforeach; ?>
        </details>
      <?php endif; ?>
      <?php $calc = tech_report_pricing($iv); if ($calc['lines']): ?>
        <div class="ta-label" style="margin-top:.7rem;">Prestations</div>
        <?php foreach ($calc['lines'] as $l): ?>
          <div class="ta-row"><span><?= e($l['label']) ?><?= $l['unit'] !== 'pourcent' ? ' × '.e(rtrim(rtrim(number_format((float)$l['qty'], 2, ',', ''), '0'), ',')) : '' ?></span><span></span></div>
        <?php endforeach; ?>
      <?php endif; ?>
      <?php if (!empty($iv['tech_notes_extra'])): ?><div class="ta-label" style="margin-top:.7rem;">Observations</div><div class="ta-text"><?= e($iv['tech_notes_extra']) ?></div><?php endif; ?>
      <?php if ($mats): ?>
        <div class="ta-label" style="margin-top:.7rem;">Matériel utilisé</div>
        <?php foreach ($mats as $m): if (!is_array($m)) continue; ?>
          <div class="ta-row"><span><?= e($m['name'] ?? '') ?></span><span><?= e(trim(($m['qty'] ?? '').' '.($m['unit'] ?? ''))) ?></span></div>
        <?php endforeach; ?>
      <?php endif; ?>
      <?php if ($photos): ?>
        <div class="ta-label" style="margin-top:.7rem;">Photos</div>
        <div class="ta-photos">
          <?php foreach ($photos as $ph): ?>
            <a class="ta-photo" href="<?= e(asset_url($ph['path'])) ?>" target="_blank"><img src="<?= e(asset_url($ph['path'])) ?>" alt="" loading="lazy"><?php if ($ph['type']): ?><span><?= e($ph['type']) ?></span><?php endif; ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if (!empty($iv['payment_status'])): ?>
        <div class="ta-label" style="margin-top:.7rem;">Paiement</div>
        <div class="ta-row"><span>Statut</span><span><?= $iv['payment_status'] === 'payé' ? 'Payé' : 'Non payé' ?></span></div>
        <?php if (!empty($iv['payment_method'])): ?><div class="ta-row"><span>Règlement</span><span><?= e($iv['payment_method']) ?></span></div><?php endif; ?>
        <?php if (!empty($iv['amount_ttc'])): ?><div class="ta-row"><span>Montant TTC</span><span><?= e(number_format((float)$iv['amount_ttc'], 2, ',', ' ')) ?> €</span></div><?php endif; ?>
      <?php endif; ?>
      <?php if (!empty($iv['payment_note'])): ?><div class="ta-row"><span>Remarque</span><span><?= e((string)$iv['payment_note']) ?></span></div><?php endif; ?>
      <?php if (($linkedInv = invoice_for_intervention($id)) && $linkedInv['status'] !== 'brouillon'): ?>
        <div class="ta-row"><span>Facture</span><span><?= e((string)($linkedInv['number'] ?: 'n° à venir')) ?> · <?= e(money_fr((float)$linkedInv['total_ttc'])) ?> · <?= $linkedInv['status'] === 'payee' ? 'payée' : 'non payée' ?></span></div>
      <?php endif; ?>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;margin-top:.7rem;">
        <?php foreach (['client_signature' => 'Client'.(!empty($iv['tech_client_name']) ? ' — '.$iv['tech_client_name'] : ''), 'tech_signature' => 'Technicien'] as $sk => $sl): if (empty($iv[$sk])) continue; ?>
          <div><div class="ta-label"><?= e($sl) ?></div><div class="ta-sig"><img src="<?= e($iv[$sk]) ?>" alt="Signature <?= e($sl) ?>" style="height:90px;"></div></div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php else: $early = !in_array($status, ['sur_place', 'a_revoir'], true); ?>
  <?php if ($early): ?>
  <section class="ta-card" id="report-teaser">
    <div class="ta-card-b" style="display:flex;align-items:center;gap:.75rem;">
      <div style="flex:1;">
        <div style="font-weight:600;">Rapport d'intervention</div>
        <div class="ta-muted" style="font-size:.88rem;">Il s'ouvre automatiquement à votre arrivée sur place.</div>
      </div>
      <button type="button" class="ta-btn" onclick="document.getElementById('form-cr').hidden=false;this.closest('section').remove();initPads();">Remplir</button>
    </div>
  </section>
  <?php endif; ?>
  <form method="post" enctype="multipart/form-data" id="form-cr" <?= $early ? 'hidden' : '' ?>>
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="report">
    <input type="hidden" name="tech_materials_used" id="mats-json" value="<?= e(json_encode($mats, JSON_UNESCAPED_UNICODE)) ?>">
    <input type="hidden" name="client_signature" id="sig-client-data" value="">
    <input type="hidden" name="tech_signature" id="sig-tech-data" value="">
    <input type="hidden" name="tech_lines" id="lines-json" value="<?= e((string)($iv['tech_lines'] ?? '[]') ?: '[]') ?>">

    <section class="ta-card" id="rapport">
      <div class="ta-card-h"><h3>Rapport d'intervention</h3></div>
      <div class="ta-card-b">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;" class="ta-field">
          <div>
            <label class="ta-label req" for="f-arr">Arrivée</label>
            <input class="ta-input" id="f-arr" type="time" name="arrival_time" value="<?= e(!empty($iv['tech_arrived_at']) ? date('H:i', strtotime((string)$iv['tech_arrived_at'])) : '') ?>" data-req="l'heure d'arrivée">
          </div>
          <div>
            <label class="ta-label req" for="f-end">Fin</label>
            <input class="ta-input" id="f-end" type="time" name="tech_close_time" value="<?= e(!empty($iv['tech_close_time']) ? substr((string)$iv['tech_close_time'], 0, 5) : '') ?>" data-req="l'heure de fin">
          </div>
        </div>
        <div class="ta-field">
          <label for="f-fault">Intitulé de la panne</label>
          <input class="ta-input" id="f-fault" type="text" name="tech_fault_label" value="<?= e($iv['tech_fault_label'] ?? '') ?>" placeholder="Ex. : disjoncteur différentiel défectueux">
        </div>
        <?= dictation_card($id, url_for('tech/dictee.php'), $csrf) ?>
        <div class="ta-field">
          <label for="f-diag" class="req">Diagnostic</label>
          <textarea class="ta-textarea" id="f-diag" name="tech_diagnostic" data-req="le diagnostic" placeholder="Ce que vous avez constaté, la cause de la panne…"><?= e($iv['tech_diagnostic'] ?? '') ?></textarea>
          <?= ref_phrases_html('phrase_diag', (string)($iv['category'] ?? ''), 'f-diag') ?>
        </div>
        <div class="ta-field">
          <label for="f-report" class="req">Travaux réalisés</label>
          <textarea class="ta-textarea" id="f-report" name="tech_report" data-req="les travaux réalisés" placeholder="Ce que vous avez fait…"><?= e($iv['tech_report'] ?? '') ?></textarea>
          <?= ref_phrases_html('phrase_travaux', (string)($iv['category'] ?? ''), 'f-report') ?>
        </div>
        <?php if ($isLift): ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;" class="ta-field">
          <div>
            <label class="ta-label" for="f-dev">N° d'appareil</label>
            <input class="ta-input" id="f-dev" type="text" name="tech_device_number" value="<?= e($iv['tech_device_number'] ?? '') ?>" placeholder="Facultatif">
          </div>
          <div>
            <label class="ta-label" for="f-ticket">Heure du ticket</label>
            <input class="ta-input" id="f-ticket" type="time" name="tech_ticket_time" value="<?= e(!empty($iv['tech_ticket_time']) ? substr((string)$iv['tech_ticket_time'], 0, 5) : '') ?>">
          </div>
        </div>
        <?php endif; ?>
      </div>
    </section>

    <section class="ta-card" id="prestations">
      <div class="ta-card-h"><h3>Prestations</h3><button type="button" onclick="addLine()">+ Ajouter</button></div>
      <div class="ta-card-b">
        <div id="lines"></div>
        <div id="lines-empty" class="ta-muted" style="font-size:.9rem;">Ajoutez les prestations réalisées. Le bureau s'occupe des prix. Facultatif : le bureau peut valider sans.</div>
      </div>
    </section>

    <?php
    $bOutcome = bilan_outcome_of($iv);
    [$bMotif, $bMotifDetail] = bilan_motif_split((string)($iv['tech_incomplete_reason'] ?? ''));
    $bState  = (string)($iv['tech_install_state'] ?? '');
    $bOrigin = (string)($iv['tech_fault_origin'] ?? '');
    if ($bOrigin === '' && ($iv['tech_bad_use'] ?? null) !== null && (int)$iv['tech_bad_use'] === 1) $bOrigin = 'mauvaise_util';
    $rv = $iv['tech_return_visit'] ?? null; $rv = ($rv === null || $rv === '') ? '' : (string)(int)$rv;
    $qn = $iv['tech_quote_needed'] ?? null; $qn = ($qn === null || $qn === '') ? '' : (string)(int)$qn;
    ?>
    <section class="ta-card ta-bilan" id="bilan">
      <div class="ta-card-h"><h3>Bilan de l'intervention</h3></div>
      <div class="ta-card-b">
        <div class="ta-bilan-q req">Résultat de l'intervention</div>
        <div class="ta-outcomes">
          <?php foreach (bilan_outcomes() as $k => [$lbl, $sub, $tone]): ?>
            <label class="ta-outcome is-<?= e($tone) ?>">
              <input type="radio" name="tech_outcome" value="<?= e($k) ?>" <?= $bOutcome === $k ? 'checked' : '' ?>>
              <span class="ta-outcome-t"><b><?= e($lbl) ?></b><small><?= e($sub) ?></small></span>
            </label>
          <?php endforeach; ?>
        </div>

        <div id="bilan-motif" <?= in_array($bOutcome, ['', 'resolue'], true) ? 'hidden' : '' ?>>
          <div class="ta-bilan-q req">Motif</div>
          <div class="ta-chips">
            <?php foreach (bilan_motifs() as $k => $lbl): ?>
              <label class="ta-chip"><input type="radio" name="bilan_motif" value="<?= e($k) ?>" <?= $bMotif === $k ? 'checked' : '' ?>><span><?= e($lbl) ?></span></label>
            <?php endforeach; ?>
          </div>
          <textarea class="ta-textarea" id="f-motif" name="bilan_motif_detail" style="min-height:60px;margin-top:.5rem;" placeholder="Précision (obligatoire pour « Autre motif ») : référence de la pièce, consigne de sécurité…"><?= e($bMotifDetail) ?></textarea>
          <div class="ta-yn">
            <span class="req">Retour à prévoir</span>
            <div class="ta-seg" id="return-seg">
              <input type="hidden" name="tech_return_visit" value="<?= e($rv) ?>">
              <button type="button" data-v="1" class="<?= $rv === '1' ? 'on-yes' : '' ?>">Oui</button>
              <button type="button" data-v="0" class="<?= $rv === '0' ? 'on-no' : '' ?>">Non</button>
            </div>
          </div>
        </div>

        <div class="ta-bilan-q req">État de l'installation au départ</div>
        <div class="ta-chips">
          <?php foreach (bilan_install_states() as $k => $lbl): ?>
            <label class="ta-chip"><input type="radio" name="tech_install_state" value="<?= e($k) ?>" <?= $bState === $k ? 'checked' : '' ?>><span><?= e($lbl) ?></span></label>
          <?php endforeach; ?>
        </div>

        <div class="ta-bilan-q">Origine de la panne</div>
        <div class="ta-chips">
          <?php foreach (bilan_origins() as $k => $lbl): ?>
            <label class="ta-chip"><input type="radio" name="tech_fault_origin" value="<?= e($k) ?>" <?= $bOrigin === $k ? 'checked' : '' ?>><span><?= e($lbl) ?></span></label>
          <?php endforeach; ?>
        </div>

        <div class="ta-yn" style="margin-top:.4rem;">
          <span>Un devis complémentaire est nécessaire ?</span>
          <div class="ta-seg" id="quote-seg">
            <input type="hidden" name="tech_quote_needed" value="<?= e($qn) ?>">
            <button type="button" data-v="1" class="<?= $qn === '1' ? 'on-yes' : '' ?>">Oui</button>
            <button type="button" data-v="0" class="<?= $qn === '0' ? 'on-no' : '' ?>">Non</button>
          </div>
        </div>
        <div id="quote-box" <?= $qn === '1' ? '' : 'hidden' ?> style="padding:.3rem 0 .6rem;">
          <label class="ta-label req" for="f-quote">Travaux à chiffrer</label>
          <textarea class="ta-textarea" id="f-quote" name="tech_quote_text" style="min-height:80px;" placeholder="Ex. : remplacer le ballon 200 L (fuite sur la cuve), prévoir groupe de sécurité et réducteur de pression."><?= e((string)($iv['tech_quote_text'] ?? '')) ?></textarea>
          <div class="ta-muted" style="font-size:.8rem;margin-top:.3rem;">Le bureau reçoit un devis brouillon avec ce texte, le chiffre et l'envoie au client.</div>
        </div>

        <?php if ($isLift):
          $ev = $iv['tech_elevator_restored'] ?? null; $ev = ($ev === null || $ev === '') ? '' : (string)(int)$ev; ?>
          <div class="ta-yn">
            <span>Ascenseur remis en service</span>
            <div class="ta-seg" data-for="tech_elevator_restored">
              <input type="hidden" name="tech_elevator_restored" value="<?= e($ev) ?>">
              <button type="button" data-v="1" class="<?= $ev === '1' ? 'on-yes' : '' ?>">Oui</button>
              <button type="button" data-v="0" class="<?= $ev === '0' ? 'on-no' : '' ?>">Non</button>
            </div>
          </div>
        <?php endif; ?>

        <label class="ta-bilan-q" for="f-obs">Observations complémentaires</label>
        <textarea class="ta-textarea" id="f-obs" name="tech_notes_extra" placeholder="Précisions techniques, recommandations, pièces nécessaires… (facultatif)"><?= e($iv['tech_notes_extra'] ?? '') ?></textarea>
      </div>
    </section>

    <section class="ta-card">
      <div class="ta-card-h"><h3>Matériel utilisé</h3><button type="button" onclick="addMat()">+ Ajouter</button></div>
      <div class="ta-card-b">
        <div id="mats"></div>
        <div id="mats-empty" class="ta-muted" style="font-size:.9rem;">Aucun matériel saisi.</div>
      </div>
    </section>

    <?php $reqPhotos = intervention_photos_to_take($iv); $photoTypes = get_presets('photo_type'); ?>
    <section class="ta-card" id="photos">
      <div class="ta-card-h"><h3 class="req">Photos (2 minimum)</h3><span class="ta-muted" style="font-size:.85rem;" id="photo-count"><?= count($photos) ?></span></div>
      <div class="ta-card-b">
        <?php if ($reqPhotos): ?>
          <div class="ta-label">Photos demandées<?= intervention_photos_auto($iv) ? ' (la plaque signalétique est obligatoire en chauffage et climatisation)' : '' ?></div>
          <div id="req-photos" style="margin-bottom:.8rem;">
            <?php foreach ($reqPhotos as $rp): ?>
              <div class="ta-req-photo" data-type="<?= e($rp) ?>">
                <i></i><span><?= e($rp) ?></span>
                <button type="button" class="ta-btn" onclick="pickPhoto(<?= e(json_encode($rp)) ?>)"><?= ta_icon('camera') ?>Photo</button>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="ta-photos" id="photo-grid">
          <?php foreach ($photos as $i => $ph): ?>
            <div class="ta-photo" data-type="<?= e($ph['type']) ?>">
              <a href="<?= e(asset_url($ph['path'])) ?>" target="_blank"><img src="<?= e(asset_url($ph['path'])) ?>" alt="" loading="lazy"></a>
              <?php if ($ph['type']): ?><span><?= e($ph['type']) ?></span><?php endif; ?>
              <button type="button" class="ta-photo-del" onclick="deleteSaved(this, <?= (int)$i ?>)" aria-label="Retirer la photo">×</button>
            </div>
          <?php endforeach; ?>
        </div>
        <div style="display:flex;gap:.5rem;">
          <?php if ($photoTypes): ?>
            <select class="ta-select" id="photo-type" aria-label="Type de photo" style="flex:1;">
              <option value="">Type (facultatif)</option>
              <?php foreach ($photoTypes as $pt): ?><option value="<?= e($pt['label']) ?>"><?= e($pt['label']) ?></option><?php endforeach; ?>
            </select>
          <?php endif; ?>
          <button type="button" class="ta-btn primary" style="flex:1;" onclick="pickPhoto(null)"><?= ta_icon('camera') ?>Ajouter</button>
        </div>
        <input type="file" id="photo-input" multiple accept="image/*" hidden>
        <div class="ta-muted" style="font-size:.8rem;margin-top:.4rem;">Vous pouvez en ajouter autant que nécessaire, en plusieurs fois.</div>
      </div>
    </section>

    <section class="ta-card" id="paiement">
      <div class="ta-card-h"><h3 class="req">Paiement</h3></div>
      <div class="ta-card-b">
        <?php $ps = (string)($iv['payment_status'] ?? ''); ?>
        <div class="ta-yn">
          <span>Le client a-t-il payé ?</span>
          <div class="ta-seg" id="pay-seg">
            <input type="hidden" name="payment_status" value="<?= e($ps) ?>" data-req="le paiement (payé ou non)">
            <button type="button" data-v="payé" class="<?= $ps === 'payé' ? 'on-yes' : '' ?>">Oui</button>
            <button type="button" data-v="non_payé" class="<?= $ps === 'non_payé' ? 'on-no' : '' ?>">Non</button>
          </div>
        </div>
        <?= tech_pay_card($iv, url_for('tech/paiement.php'), $csrf) ?>
        <div id="pay-details" <?= $ps === 'payé' ? '' : 'hidden' ?> style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;margin-top:.6rem;">
          <div>
            <label class="ta-label">Règlement</label>
            <select class="ta-select" name="payment_method">
              <option value="">—</option>
              <?php foreach (['Carte bancaire', 'Chèque', 'Espèces', 'Virement'] as $pm): ?>
                <option value="<?= e($pm) ?>" <?= ($iv['payment_method'] ?? '') === $pm ? 'selected' : '' ?>><?= e($pm) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="ta-label">Montant TTC (€)</label>
            <input class="ta-input" type="text" inputmode="decimal" name="amount_ttc" value="<?= $iv['amount_ttc'] !== null ? e(number_format((float)$iv['amount_ttc'], 2, ',', '')) : '' ?>" placeholder="0,00">
          </div>
        </div>
        <div style="margin-top:.7rem;">
          <label class="ta-label" for="f-paynote">Remarque de paiement</label>
          <input class="ta-input" id="f-paynote" type="text" name="payment_note" maxlength="500" value="<?= e((string)($iv['payment_note'] ?? '')) ?>" placeholder="Ex. : le propriétaire paie">
          <?= ta_pick_html(payment_note_presets(), 'f-paynote', 'remplace', 'Remarque toute prête : tapez pour chercher…') ?>
        </div>
      </div>
    </section>

    <section class="ta-card" id="signatures">
      <div class="ta-card-h"><h3>Signatures</h3></div>
      <div class="ta-card-b">
        <div class="ta-field">
          <label class="req" for="f-signer">Nom du client signataire</label>
          <input class="ta-input" id="f-signer" type="text" name="tech_client_name" value="<?= e($iv['tech_client_name'] ?? '') ?>" placeholder="Ex. : M. Dupont" data-req="le nom du client signataire">
        </div>
        <?php foreach (['client' => ['client_signature', 'Signature du client'], 'tech' => ['tech_signature', 'Votre signature ('.$tech['name'].')']] as $pk => [$col, $plabel]): ?>
          <div class="ta-field">
            <div class="ta-label req"><?= e($plabel) ?></div>
            <div class="ta-sig" data-pad="<?= $pk ?>" data-saved="<?= !empty($iv[$col]) ? '1' : '' ?>" data-req="<?= $pk === 'client' ? 'la signature du client' : 'votre signature' ?>">
              <?php if (!empty($iv[$col])): ?><img src="<?= e($iv[$col]) ?>" alt="Signature enregistrée"><?php endif; ?>
              <canvas <?= !empty($iv[$col]) ? 'hidden' : '' ?>></canvas>
              <button type="button" class="ta-sig-clear">Effacer</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php if ($early): ?>
      <button type="button" class="ta-btn" style="width:100%;margin-bottom:.8rem;" onclick="saveReport()"><?= ta_icon('save') ?>Enregistrer le rapport</button>
    <?php endif; ?>
  </form>
  <?php endif; ?>
  <?php endif; /* fin : rapport du technicien principal */ ?>

  <?php if ($history): ?>
  <details class="ta-card">
    <summary class="ta-card-h"><h3>Historique</h3></summary>
    <div class="ta-card-b">
      <?php $stc = intervention_status_config(); foreach ($history as $h): ?>
        <div class="ta-hist">
          <?= e($stc[$h['status_to']]['label'] ?? $h['status_to']) ?><?= !empty($h['note']) ? ' — '.e($h['note']) : '' ?>
          <small><?= e(date('d/m/Y H:i', strtotime((string)$h['created_at']))) ?> · <?= e($h['actor_name'] ?: $h['actor_type']) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </details>
  <?php endif; ?>
</main>

<?php if (!$locked && !$isHelper): ?>
<div class="ta-bar"><div class="ta-bar-in">
  <?php if ($pending): ?>
    <form method="post" style="flex:1;display:flex;">
      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="accept">
      <button type="submit" class="ta-btn ok grow"><?= ta_icon('check') ?>Accepter l'intervention</button>
    </form>
  <?php elseif (in_array($status, ['nouveau', 'a_assigner', 'confirmé', 'assigné'], true) || $status === 'en_route'):
    [$next, $label, $ico] = $status === 'en_route' ? ['sur_place', 'Je suis arrivé', 'arrive'] : ['en_route', 'Je pars', 'car'];
    $share = tech_shares_location($tech); ?>
    <form method="post" class="ta-bar-form">
      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="status">
      <input type="hidden" name="status" value="<?= e($next) ?>">
      <?php // Partage de la position pendant le trajet : un seul geste, mémorisé pour les prochains départs. ?>
      <label class="ta-share">
        <?php if ($next === 'en_route'): ?><input type="hidden" name="share_location" value="0"><?php endif; ?>
        <input type="checkbox" name="share_location" value="1" id="share-loc" <?= $share ? 'checked' : '' ?> data-live="<?= $status === 'en_route' ? '1' : '0' ?>">
        <span class="ta-switch" aria-hidden="true"></span>
        <span class="ta-share-t">
          <b data-on="Position partagée pendant le trajet" data-off="Position non partagée"><?= $share ? 'Position partagée pendant le trajet' : 'Position non partagée' ?></b>
          <small>Le bureau vous voit sur la carte jusqu'à votre arrivée, jamais après.</small>
        </span>
      </label>
      <button type="submit" class="ta-btn <?= $next === 'en_route' ? 'dark' : 'primary' ?> grow"><?= ta_icon($ico) ?><?= e($label) ?></button>
    </form>
  <?php else: ?>
    <button type="button" class="ta-btn grow" onclick="saveReport()"><?= ta_icon('save') ?>Enregistrer</button>
    <button type="button" class="ta-btn ok grow" onclick="finish()"><?= ta_icon('check') ?>Terminer</button>
  <?php endif; ?>
</div></div>

<?php if ($addr !== ''): ?>
<!-- Adresse : copier, ou ouvrir le GPS de son choix -->
<div class="ta-sheet" id="sheet-adresse" onclick="if(event.target===this)closeSheet(this.id)">
  <div class="ta-sheet-in">
    <h3>Adresse du client</h3>
    <div class="ta-text" style="margin:.3rem 0 .9rem;"><?= e($addr) ?></div>
    <div style="display:grid;gap:.5rem;">
      <button type="button" class="ta-btn ta-copy-btn big" data-copy="<?= e($addr) ?>"><?= ta_icon('copy') ?><span>Copier l'adresse</span></button>
      <a class="ta-btn waze" href="<?= e(ta_waze_url($addr)) ?>" target="_blank" rel="noopener"><?= ta_icon('waze') ?>Waze</a>
      <a class="ta-btn" href="<?= e(ta_route_url($addr)) ?>" target="_blank" rel="noopener"><?= ta_icon('route') ?>Google Maps</a>
      <a class="ta-btn" href="<?= e(ta_apple_maps_url($addr)) ?>" target="_blank" rel="noopener"><?= ta_icon('pin') ?>Plans (Apple)</a>
      <button type="button" class="ta-btn" onclick="closeSheet('sheet-adresse')">Fermer</button>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Modifier les coordonnées -->
<div class="ta-sheet" id="sheet-client" onclick="if(event.target===this)closeSheet(this.id)">
  <form class="ta-sheet-in" method="post">
    <h3>Coordonnées du client</h3>
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="update_client">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;" class="ta-field">
      <div><label class="ta-label" for="f-cfn">Prénom</label><input class="ta-input" id="f-cfn" type="text" name="client_firstname" data-saisie="prenom" value="<?= e($iv['firstname'] ?? '') ?>" autocomplete="off"></div>
      <div><label class="ta-label" for="f-cln">Nom</label><input class="ta-input" id="f-cln" type="text" name="client_lastname" data-saisie="nom" value="<?= e($iv['lastname'] ?? '') ?>" autocomplete="off" required></div>
    </div>
    <div class="ta-field"><label>Téléphone</label><input class="ta-input" type="tel" name="client_phone" value="<?= e($iv['client_phone'] ?? '') ?>"></div>
    <div class="ta-field"><label>E-mail</label><input class="ta-input" type="email" name="client_email" value="<?= e($iv['client_email'] ?? '') ?>" placeholder="client@exemple.fr" autocomplete="off"></div>
    <div class="ta-field"><label>Adresse</label><input class="ta-input" type="text" name="client_address" data-saisie="adresse" data-saisie-cp="f-client-postal" value="<?= e($iv['client_address'] ?? '') ?>"></div>
    <div style="display:grid;grid-template-columns:110px 1fr;gap:.6rem;" class="ta-field">
      <div><label class="ta-label">Code postal</label><input class="ta-input" type="text" name="client_postal" id="f-client-postal" value="<?= e($iv['client_postal'] ?? '') ?>" inputmode="numeric" maxlength="5" data-cp-city="f-client-city" data-cp-api="<?= e(url_for('dispatcher/api.php')) ?>"></div>
      <div><label class="ta-label">Ville</label><input class="ta-input" type="text" name="client_city" id="f-client-city" value="<?= e($iv['client_city'] ?? '') ?>" data-cp-postal="f-client-postal"></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;" class="ta-field">
      <div><label class="ta-label">Étage</label><input class="ta-input" type="text" name="client_floor" value="<?= e($iv['client_floor'] ?? '') ?>"></div>
      <div><label class="ta-label">Digicode</label><input class="ta-input" type="text" name="client_digicode" value="<?= e($iv['client_digicode'] ?? '') ?>"></div>
    </div>
    <div class="ta-sheet-actions">
      <button type="button" class="ta-btn grow" onclick="closeSheet('sheet-client')">Annuler</button>
      <button type="submit" class="ta-btn primary grow">Enregistrer</button>
    </div>
  </form>
</div>

<?= tech_position_tracker($tech) ?>
<script>
// Partage de position : avant le départ, la case part avec « Je pars » ; pendant le trajet, effet immédiat.
(function () {
  var box = document.getElementById('share-loc'); if (!box) return;
  var title = box.parentNode.querySelector('.ta-share-t b');
  box.addEventListener('change', function () {
    title.textContent = box.checked ? title.dataset.on : title.dataset.off;
    if (box.dataset.live !== '1') return;
    var fd = new FormData(); fd.append('csrf_token', <?= json_encode($csrf) ?>); fd.append('action', 'share'); fd.append('on', box.checked ? '1' : '0');
    fetch(<?= json_encode(url_for('tech/position.php')) ?>, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function () { if (box.checked) location.reload(); else if (window.emaeStopPosition) window.emaeStopPosition(); })
      .catch(function () { box.checked = !box.checked; title.textContent = box.checked ? title.dataset.on : title.dataset.off; alert('Réglage non enregistré : vérifiez votre connexion.'); });
  });
})();
function openSheet(id){ document.getElementById(id).classList.add('open'); }
// Boutons « Copier » : presse-papiers, avec une solution de secours pour les anciens navigateurs.
document.querySelectorAll('.ta-copy-btn').forEach(function (b) {
  b.addEventListener('click', function () {
    var t = b.getAttribute('data-copy') || '', lab = b.querySelector('span'), avant = lab ? lab.textContent : '';
    var ok = function () { if (lab) { lab.textContent = 'Copié ✓'; setTimeout(function () { lab.textContent = avant; }, 1800); } };
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(t).then(ok, function () { secours(t); ok(); }); }
    else { secours(t); ok(); }
  });
});
function secours(t) { var a = document.createElement('textarea'); a.value = t; a.style.position = 'fixed'; a.style.opacity = '0'; document.body.appendChild(a); a.select(); try { document.execCommand('copy'); } catch (e) {} a.remove(); }
function closeSheet(id){ document.getElementById(id).classList.remove('open'); }

// Oui / Non
document.querySelectorAll('.ta-seg').forEach(function (seg) {
  var input = seg.querySelector('input');
  seg.querySelectorAll('button').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.dataset.v === input.value ? '' : b.dataset.v;
      input.value = v;
      seg.querySelectorAll('button').forEach(function (x) { x.className = ''; });
      if (v !== '') b.className = (v === '1' || v === 'payé') ? 'on-yes' : 'on-no';
      if (seg.id === 'pay-seg') document.getElementById('pay-details').hidden = v !== 'payé';
      if (seg.id === 'quote-seg') document.getElementById('quote-box').hidden = v !== '1';
    });
  });
});

// Bilan : le motif et le retour ne concernent qu'une panne non résolue.
document.querySelectorAll('[name=tech_outcome]').forEach(function (r) {
  r.addEventListener('change', function () { document.getElementById('bilan-motif').hidden = r.value === 'resolue'; });
});

// Photos : ajoutées en plusieurs fois, réduites avant l'envoi, envoyées à l'enregistrement.
var pending = [];               // [{blob, type, url}]
var photoInput = document.getElementById('photo-input');
var pickType = null;
function pickPhoto(type) {
  var sel = document.getElementById('photo-type');
  pickType = type !== null ? type : (sel ? sel.value : '');
  photoInput.value = '';
  photoInput.click();
}
function shrink(file) {
  return new Promise(function (resolve) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { resolve(file); return; }
    var img = new Image(), url = URL.createObjectURL(file);
    img.onload = function () {
      var max = 1800, w = img.naturalWidth, h = img.naturalHeight, r = Math.min(1, max / Math.max(w, h));
      var c = document.createElement('canvas'); c.width = Math.round(w * r); c.height = Math.round(h * r);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      URL.revokeObjectURL(url);
      c.toBlob(function (b) { resolve(b && b.size < file.size ? b : file); }, 'image/jpeg', 0.82);
    };
    img.onerror = function () { URL.revokeObjectURL(url); resolve(file); };
    img.src = url;
  });
}
function refreshPhotos() {
  var grid = document.getElementById('photo-grid');
  grid.querySelectorAll('.is-pending').forEach(function (n) { n.remove(); });
  pending.forEach(function (p, i) {
    var d = el('div', { className: 'ta-photo is-pending' });
    d.dataset.type = p.type;
    d.appendChild(el('img', { src: p.url, alt: '' }));
    if (p.type) d.appendChild(el('span', { textContent: p.type }));
    d.appendChild(el('em', { textContent: 'À envoyer' }));
    var x = el('button', { type: 'button', className: 'ta-photo-del', textContent: '×' });
    x.onclick = function () { URL.revokeObjectURL(p.url); pending.splice(i, 1); refreshPhotos(); };
    d.appendChild(x);
    grid.appendChild(d);
  });
  var types = Array.prototype.map.call(grid.querySelectorAll('.ta-photo'), function (n) { return n.dataset.type; });
  document.getElementById('photo-count').textContent = grid.querySelectorAll('.ta-photo').length;
  document.querySelectorAll('.ta-req-photo').forEach(function (r) { r.classList.toggle('ok', types.indexOf(r.dataset.type) > -1); });
}
if (photoInput) photoInput.addEventListener('change', function () {
  var files = Array.prototype.slice.call(this.files || []), type = pickType || '';
  Promise.all(files.map(shrink)).then(function (blobs) {
    blobs.forEach(function (b) { pending.push({ blob: b, type: type, url: URL.createObjectURL(b) }); });
    refreshPhotos();
  });
});
function deleteSaved(btn, idx) {
  if (!confirm('Retirer cette photo ?')) return;
  var fd = new FormData();
  fd.append('csrf_token', <?= json_encode($csrf) ?>); fd.append('action', 'delete_photo'); fd.append('idx', idx);
  fetch(location.href, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' } })
    .then(function () { location.reload(); });
}
if (document.getElementById('photo-grid')) refreshPhotos();

// Matériel utilisé
// Matériel du métier de l'intervention seulement, classé par partie (materials_parts_for()).
var matParts = <?= json_encode((static function () use ($iv, $techId) {
    $parts = materials_parts_for((string)($iv['category'] ?? ''));
    // Articles du véhicule du technicien en premier (retirés du stock quand le rapport est rendu).
    $mine = array_values(array_map(static fn($r) => (string)$r['name'], array_filter(stock_for_tech($techId), static fn($r) => (int)$r['in_vehicle'] === 1 && $r['qty'] > 0)));
    return $mine ? ['Dans mon véhicule' => $mine] + $parts : $parts;
})(), JSON_UNESCAPED_UNICODE) ?>;
var matPresets = []; Object.keys(matParts).forEach(function (g) { matParts[g].forEach(function (l) { matPresets.push({ label: l, cat: g }); }); });
var matGroups = <?= json_encode(array_map(static fn($c) => $c['label'], intervention_category_config()) + ['' => 'Divers'], JSON_UNESCAPED_UNICODE) ?>;
var ivCat = <?= json_encode((string)($iv['category'] ?? '')) ?>;
var matLabels = matPresets.map(function (p) { return p.label; });
var mats = [];
try { mats = JSON.parse(document.getElementById('mats-json').value) || []; } catch (e) { mats = []; }
var units = ['pièce', 'm', 'ml', 'kg', 'L', 'boîte'];
function el(tag, attrs) { var n = document.createElement(tag); for (var k in attrs) n[k] = attrs[k]; return n; }
function syncMats() {
  document.getElementById('mats-json').value = JSON.stringify(mats.filter(function (m) { return m.name; }));
  document.getElementById('mats-empty').style.display = mats.length ? 'none' : '';
  computeTotal();
}
function renderMats() {
  var box = document.getElementById('mats'); if (!box) return;
  box.innerHTML = '';
  mats.forEach(function (m, i) {
    var row = el('div', { className: 'ta-mat' });
    var known = !m.name || matLabels.indexOf(m.name) > -1;
    var sel = el('select', { className: 'ta-select' });
    sel.appendChild(el('option', { value: '', textContent: 'Choisir…' }));
    Object.keys(matParts).forEach(function (g) {
      var og = el('optgroup', { label: g });
      matParts[g].forEach(function (l) { og.appendChild(el('option', { value: l, textContent: l, selected: l === m.name })); });
      sel.appendChild(og);
    });
    sel.appendChild(el('option', { value: '__autre__', textContent: 'Autre…', selected: !known }));
    var qty = el('input', { className: 'ta-input', type: 'number', min: '0', step: '0.1', inputMode: 'decimal', value: m.qty || '', placeholder: 'Qté' });
    var unit = el('select', { className: 'ta-select' });
    units.forEach(function (u) { unit.appendChild(el('option', { value: u, textContent: u, selected: u === (m.unit || 'pièce') })); });
    var del = el('button', { type: 'button', className: 'ta-mat-del', textContent: '×', title: 'Retirer' });
    var other = el('input', { className: 'ta-input other', type: 'text', placeholder: 'Nom du matériel', value: known ? '' : m.name });
    other.hidden = known;
    sel.onchange = function () {
      if (sel.value === '__autre__') { other.hidden = false; other.focus(); m.name = other.value; }
      else { other.hidden = true; m.name = sel.value; }
      syncMats();
    };
    other.oninput = function () { m.name = other.value; syncMats(); };
    qty.oninput = function () { m.qty = qty.value; syncMats(); };
    unit.onchange = function () { m.unit = unit.value; syncMats(); };
    del.onclick = function () { mats.splice(i, 1); renderMats(); };
    // Matériel hors catalogue : prix HT unitaire facturé (contrôlé par le bureau).
    // Pas de prix saisi par le technicien (29/12/2026) : le bureau chiffre le matériel hors liste.
    var price = el('input', { className: 'ta-input other', type: 'hidden', value: m.price || '' });
    price.hidden = known;
    price.oninput = function () { m.price = price.value; syncMats(); };
    var prevSel = sel.onchange;
    sel.onchange = function () { prevSel(); price.hidden = sel.value !== '__autre__'; if (price.hidden) { m.price = ''; price.value = ''; syncMats(); } };
    row.append(sel, qty, unit, del, other, price);
    box.appendChild(row);
  });
  syncMats();
}
function addMat() { mats.push({ name: '', qty: '1', unit: 'pièce' }); renderMats(); }
renderMats();

// Prestations de la grille : le technicien choisit un code et une quantité, le prix n'est pas modifiable.
// Ce total est indicatif : le serveur recalcule toujours à partir de la grille.
// Prestations sans prix : le technicien ne voit aucun montant (le bureau chiffre).
var grid = <?= json_encode(array_map(static fn($g) => ['code' => $g['code'], 'label' => $g['label'], 'unit' => $g['unit'], 'percent' => $g['percent'], 'category' => $g['category']], price_grid_public((string)($iv['category'] ?? ''))), JSON_UNESCAPED_UNICODE) ?>;
var vatRate = <?= json_encode(iv_vat_rate($iv, !empty($iv['c_id']) ? get_client_by_id((int)$iv['c_id']) : null)) ?>;
var gridBy = {}; grid.forEach(function (g) { gridBy[g.code] = g; });
var lines = [];
try { lines = JSON.parse(document.getElementById('lines-json').value) || []; } catch (e) { lines = []; }
function eur(n) { return n.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0') + '\u00a0€'; }
function num(v) { v = parseFloat(String(v || '').replace(',', '.')); return isNaN(v) ? 0 : v; }
function computeTotal() { /* plus de total affiché au technicien (29/12/2026) */ }
function syncLines() {
  document.getElementById('lines-json').value = JSON.stringify(lines.filter(function (l) { return l.code; }));
  document.getElementById('lines-empty').style.display = lines.length ? 'none' : '';
  computeTotal();
}
function renderLines() {
  var box = document.getElementById('lines'); if (!box) return;
  box.innerHTML = '';
  lines.forEach(function (l, i) {
    var row = el('div', { className: 'ta-line' });
    var sel = el('select', { className: 'ta-select' });
    sel.appendChild(el('option', { value: '', textContent: 'Choisir une prestation…' }));
    var groups = {};
    grid.forEach(function (g) { (groups[g.category] = groups[g.category] || []).push(g); });
    Object.keys(groups).sort(function (a, b) { return (a === 'commun') - (b === 'commun'); }).forEach(function (c) {
      var og = el('optgroup', { label: c === 'commun' ? 'Commun' : (matGroups[c] || c) });
      groups[c].forEach(function (g) { og.appendChild(el('option', { value: g.code, textContent: g.label, selected: g.code === l.code })); });
      sel.appendChild(og);
    });
    var g = gridBy[l.code];
    var qty = el('input', { className: 'ta-input', type: 'number', min: '0', step: '0.5', inputMode: 'decimal', value: l.qty || 1, placeholder: 'Qté' });
    qty.hidden = !!(g && g.percent);
    var del = el('button', { type: 'button', className: 'ta-mat-del', textContent: '×', title: 'Retirer' });
    sel.onchange = function () { l.code = sel.value; renderLines(); };
    qty.oninput = function () { l.qty = qty.value; syncLines(); };
    del.onclick = function () { lines.splice(i, 1); renderLines(); };
    var selBox = el('div', { className: 'ta-line-sel' });
    selBox.appendChild(sel);
    row.append(selBox, qty, del);
    // Nouvelle ligne : case « Rechercher » au-dessus de la longue liste des prestations.
    if (!l.code && window.emaeSelectRecherche) window.emaeSelectRecherche(sel);
    box.appendChild(row);
  });
  syncLines();
}
function addLine() { lines.push({ code: '', qty: 1 }); renderLines(); }
renderLines();

// Signatures au doigt (client et technicien)
var pads = {};
function initPads() {
  document.querySelectorAll('.ta-sig[data-pad]').forEach(function (box) {
    var key = box.dataset.pad;
    if (pads[key] && pads[key].ready) return;
    var canvas = box.querySelector('canvas'), pad = pads[key] = { dirty: false, cleared: false, ready: false, box: box, canvas: canvas };
    box.querySelector('.ta-sig-clear').onclick = function () {
      var img = box.querySelector('img');
      if (img) { img.remove(); pad.cleared = true; box.dataset.saved = ''; }
      canvas.hidden = false; pad.dirty = false; pad.ready = false; setup();
    };
    function setup() {
      if (canvas.hidden || box.offsetParent === null) return;
      var r = canvas.getBoundingClientRect(), dpr = window.devicePixelRatio || 1;
      canvas.width = r.width * dpr; canvas.height = r.height * dpr;
      var ctx = canvas.getContext('2d'); ctx.scale(dpr, dpr);
      ctx.lineWidth = 2.2; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#17223b';
      if (pad.ready) return; pad.ready = true;
      var drawing = false;
      function pos(e) { var b = canvas.getBoundingClientRect(); return [e.clientX - b.left, e.clientY - b.top]; }
      canvas.addEventListener('pointerdown', function (e) { drawing = true; pad.dirty = true; canvas.setPointerCapture(e.pointerId); var p = pos(e); ctx.beginPath(); ctx.moveTo(p[0], p[1]); });
      canvas.addEventListener('pointermove', function (e) { if (!drawing) return; var p = pos(e); ctx.lineTo(p[0], p[1]); ctx.stroke(); });
      canvas.addEventListener('pointerup', function () { drawing = false; });
      canvas.addEventListener('pointercancel', function () { drawing = false; });
    }
    setup();
  });
}
initPads();

function collectSignatures() {
  [['client', 'sig-client-data'], ['tech', 'sig-tech-data']].forEach(function (k) {
    var pad = pads[k[0]], inp = document.getElementById(k[1]);
    if (!pad || !inp) return;
    inp.value = pad.dirty ? pad.canvas.toDataURL('image/png') : (pad.cleared ? 'clear' : '');
  });
}
function missingFields() {
  var miss = [];
  var f = document.getElementById('form-cr');
  f.querySelectorAll('[data-req]').forEach(function (n) {
    if (n.classList.contains('ta-sig')) {
      var pad = pads[n.dataset.pad];
      if (!(n.dataset.saved || (pad && pad.dirty))) miss.push(n.dataset.req);
    } else if (!n.value.trim()) miss.push(n.dataset.req);
  });
  // Prestations facultatives (voir la vérification côté serveur).
  var out = document.querySelector('[name=tech_outcome]:checked');
  if (!out) miss.push('le résultat de l\'intervention');
  else if (out.value !== 'resolue') {
    var motif = document.querySelector('[name=bilan_motif]:checked');
    if (!motif) miss.push('le motif de la non-résolution');
    else if (motif.value === 'autre' && !document.getElementById('f-motif').value.trim()) miss.push('la précision du motif');
    if (document.querySelector('[name=tech_return_visit]').value === '') miss.push('si un retour est à prévoir');
  }
  if (!document.querySelector('[name=tech_install_state]:checked')) miss.push('l\'état de l\'installation au départ');
  var nPhotos = document.querySelectorAll('#photo-grid .ta-photo').length;
  if (nPhotos < 2) miss.push('au moins 2 photos (' + nPhotos + ' pour l\'instant)');
  var lack = [];
  document.querySelectorAll('.ta-req-photo:not(.ok)').forEach(function (r) { lack.push(r.dataset.type); });
  if (lack.length) miss.push('les photos demandées (' + lack.join(', ') + ')');
  return miss;
}
var sending = false;
function send(complete) {
  var f = document.getElementById('form-cr'); if (!f || sending) return;
  collectSignatures();
  var fd = new FormData(f);
  pending.forEach(function (p, i) { fd.append('photos[]', p.blob, 'photo-' + (i + 1) + '.jpg'); fd.append('photo_types[]', p.type); });
  if (complete) fd.append('mark_complete', '1');
  sending = true;
  document.querySelectorAll('.ta-bar button').forEach(function (b) { b.disabled = true; });
  var label = document.querySelector('.ta-bar .ta-btn.ok, .ta-bar .ta-btn:last-child');
  if (label) label.dataset.txt = label.innerHTML, label.innerHTML = pending.length ? 'Envoi des photos…' : 'Enregistrement…';
  fetch(location.pathname + location.search, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' } })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      var to = new URL(d.redirect, location.href);
      if (to.pathname + to.search === location.pathname + location.search) {
        history.replaceState(null, '', to.hash || location.pathname + location.search);
        location.reload();
      } else {
        location.href = to.href;
      }
    })
    .catch(function () {
      sending = false;
      document.querySelectorAll('.ta-bar button').forEach(function (b) { b.disabled = false; });
      if (label && label.dataset.txt) label.innerHTML = label.dataset.txt;
      // Pas de réseau : le rapport (photos et signatures comprises) est gardé sur le téléphone.
      if (window.taOffline) {
        window.taOffline.queue(location.pathname + location.search, fd, complete ? 'Rapport terminé' : 'Rapport').then(function () {
          pending.length = 0; if (typeof refreshPhotos === 'function') refreshPhotos();
          alert(complete ? 'Pas de réseau : le rapport terminé est gardé sur le téléphone. Il partira tout seul dès que le réseau revient — vous pouvez passer à la suite.'
                         : 'Pas de réseau : le rapport est gardé sur le téléphone et partira tout seul au retour du réseau.');
        }, function () { alert('Envoi impossible : vérifiez votre connexion puis réessayez. Rien n\'a été perdu sur cet écran.'); });
        return;
      }
      alert('Envoi impossible : vérifiez votre connexion puis réessayez. Rien n\'a été perdu sur cet écran.');
    });
}
function saveReport() { var f = document.getElementById('form-cr'); if (f) { f.hidden = false; send(false); } }
function finish() {
  var miss = missingFields();
  if (miss.length) {
    alert('Pour terminer, complétez :\n• ' + miss.join('\n• '));
    return;
  }
  if (!confirm('Terminer l\'intervention ? Le rapport ne sera plus modifiable.')) return;
  send(true);
}
</script>
<?php endif; ?>
<script>

</script>
<script src="<?= e(asset_url('assets/js/choix.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/cp.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/email.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/saisie.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/messagerie.js')) ?>"></script>
</body>
</html>
