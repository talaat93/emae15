<?php
declare(strict_types=1);
/**
 * Application technicien — plaque signalétique (JSON, POST) :
 *   action=read  (photo)                          → photo gardée dans le rapport, plaque lue par l'IA ;
 *   action=apply (installation, numero_serie, d)  → appareil et n° de série enregistrés sur la fiche.
 * Seulement pour une intervention du technicien (ou dont il est renfort), encore modifiable.
 * Voir includes/nameplate.php.
 */
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
boot_session();
if (empty($_SESSION['tech_id'])) tech_remember_login();
$tech = tech_session_user();
if (!$tech || tech_must_change_password($tech)) { http_response_code(401); exit('{"ok":false,"error":"Reconnectez-vous."}'); }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('{"ok":false}'); }
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
$techId = (int)$tech['id'];
$iv = $id > 0 ? db_fetch('SELECT * FROM interventions WHERE id = ? AND (technician_id = ? OR id IN (SELECT intervention_id FROM intervention_team WHERE technician_id = ?))', [$id, $techId, $techId]) : null;
if (!$iv) { http_response_code(404); exit('{"ok":false,"error":"Intervention introuvable."}'); }
if (!wf_tech_editable((string)($iv['status'] ?? ''))) { http_response_code(409); exit('{"ok":false,"error":"Cette intervention n\'est plus modifiable."}'); }

$action = (string)($_POST['action'] ?? '');
$out = static function (array $d): void { echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; };

if ($action === 'read') {
    $f = $_FILES['photo'] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) $out(['ok' => false, 'error' => 'Photo non reçue.']);
    $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mt = mime_content_type($f['tmp_name']) ?: '';
    if (!isset($mimeMap[$mt]) || filesize($f['tmp_name']) > 8_000_000) $out(['ok' => false, 'error' => 'Format de photo non accepté.']);
    $dir = __DIR__.'/../storage/uploads/interventions/'.$id.'/';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $fn = 'plaque_'.$id.'_'.date('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$mimeMap[$mt];
    if (!move_uploaded_file($f['tmp_name'], $dir.$fn)) $out(['ok' => false, 'error' => 'Enregistrement de la photo impossible.']);
    // La photo rejoint le rapport (elle vaut « photo de la plaque » demandée en chauffage / clim).
    $photos = json_decode((string)($iv['tech_photos'] ?? '[]'), true);
    $photos = is_array($photos) ? $photos : [];
    $photos[] = ['type' => NAMEPLATE_PHOTO_TYPE, 'path' => 'storage/uploads/interventions/'.$id.'/'.$fn] + ((int)$iv['technician_id'] !== $techId ? ['by' => $techId, 'by_name' => (string)$tech['name']] : []);
    update_intervention($id, ['tech_photos' => json_encode($photos, JSON_UNESCAPED_UNICODE)]);
    session_write_close();
    $r = nameplate_read($dir.$fn);
    if (!$r['ok']) $out(['ok' => false, 'photo_saved' => true, 'error' => $r['error']]);
    $d = $r['data'];
    $out(['ok' => true, 'photo_saved' => true, 'data' => $d, 'installation' => nameplate_installation_label($d), 'fields' => nameplate_fields()]);
}

if ($action === 'apply') {
    $inst = mb_substr(trim((string)($_POST['installation'] ?? '')), 0, 190);
    $serial = mb_substr(trim((string)($_POST['numero_serie'] ?? '')), 0, 120);
    $d = json_decode((string)($_POST['data'] ?? ''), true);
    $upd = [];
    if ($inst !== '') $upd['installation_type'] = $inst;   // l'explication du défaut sera refaite pour cet appareil
    if ($serial !== '') $upd['tech_device_number'] = $serial;
    if (is_array($d)) {
        $d = nameplate_clean($d);
        if ($serial !== '') $d['numero_serie'] = $serial;
        try { db_execute('UPDATE interventions SET tech_nameplate = ? WHERE id = ?', [json_encode($d, JSON_UNESCAPED_UNICODE), $id]); } catch (Throwable $e) {}
    }
    if ($upd) update_intervention($id, $upd);
    log_intervention_history($id, (string)$iv['status'], (string)$iv['status'], 'technicien', $techId, (string)$tech['name'], 'Plaque signalétique lue'.($inst !== '' ? ' : '.$inst : ''));
    $out(['ok' => true]);
}

http_response_code(400);
$out(['ok' => false, 'error' => 'Action inconnue.']);
