<?php
declare(strict_types=1);
/**
 * Aide au technicien — côté téléphone (JSON) :
 *   POST action=ask   (csrf, iv, question) → enregistre la question ;
 *   GET  ?iv=ID       → questions et réponses de l'intervention ; déclenche le relais si le PC
 *                       n'a pas répondu à temps (includes/assist.php).
 * Le technicien principal et les renforts de l'intervention y ont accès.
 */
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
boot_session();
if (empty($_SESSION['tech_id'])) tech_remember_login();
$tech = tech_session_user();
if (!$tech || tech_must_change_password($tech)) { http_response_code(401); exit('{"error":"connexion"}'); }
$techId = (int)$tech['id'];
$ivId = (int)($_REQUEST['iv'] ?? 0);
$iv = $ivId > 0 ? db_fetch('SELECT id, technician_id FROM interventions WHERE id = ?', [$ivId]) : null;
if (!$iv || ((int)$iv['technician_id'] !== $techId && !team_member($ivId, $techId))) { http_response_code(404); exit('{"error":"intervention"}'); }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $q = trim((string)($_POST['question'] ?? ''));
    // Photos jointes (4 au plus, JPEG/PNG/WebP, 12 Mo chacune) : rangées avec celles de l'intervention.
    $saved = [];
    if (!empty($_FILES['photos']['tmp_name']) && is_array($_FILES['photos']['tmp_name'])) {
        $dir = __DIR__.'/../storage/uploads/interventions/'.$ivId.'/';
        $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        foreach (array_slice($_FILES['photos']['tmp_name'], 0, 4, true) as $i => $tmp) {
            if (($_FILES['photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int)($_FILES['photos']['size'][$i] ?? 0) > 12 * 1024 * 1024) continue;
            $mt = mime_content_type($tmp) ?: '';
            if (!isset($mimeMap[$mt])) continue;
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $fn = 'aide_'.$ivId.'_'.date('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$mimeMap[$mt];
            if (move_uploaded_file($tmp, $dir.$fn)) $saved[] = 'storage/uploads/interventions/'.$ivId.'/'.$fn;
        }
    }
    if ($q === '' && !$saved) { http_response_code(400); exit('{"error":"question vide"}'); }
    assist_ask($ivId, $techId, $q, $saved);
}

try { assist_process_overdue($ivId); } catch (Throwable $e) { integration_log('assist', 'relais #'.$ivId.' : '.$e->getMessage()); }
$items = array_map(static fn($r) => [
    'id' => (int)$r['id'], 'question' => (string)$r['question'], 'status' => (string)$r['status'],
    'status_label' => assist_status_label((string)$r['status']), 'answer' => (string)($r['answer'] ?? ''),
    'by' => assist_author_label($r['answered_by'] ?? null), 'mine' => (int)$r['technician_id'] === $techId,
    'at' => date('H:i', strtotime((string)$r['created_at'])),
    'photos' => array_map(static fn($p) => asset_url($p), assist_photos($r)),
], assist_for_intervention($ivId));
$last = assist_last_poll();
echo json_encode(['items' => $items, 'pc_online' => $last !== null && time() - $last < 120], JSON_UNESCAPED_UNICODE);
