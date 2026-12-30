<?php
declare(strict_types=1);
/**
 * Partage de position avec le bureau — côté technicien (JSON, livraison 40) :
 *   POST action=consent (csrf, on=1|0) → accord ou arrêt (l'arrêt efface la dernière position) ;
 *   POST action=update  (csrf, lat, lng, acc) → dernière position, seulement avec accord.
 */
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
boot_session();
if (empty($_SESSION['tech_id'])) tech_remember_login();
$tech = tech_session_user();
if (!$tech || tech_must_change_password($tech)) { http_response_code(401); exit('{"error":"connexion"}'); }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) { http_response_code(419); exit('{"error":"session"}'); }
$techId = (int)$tech['id'];
$action = (string)($_POST['action'] ?? '');
if ($action === 'consent') {
    $on = ($_POST['on'] ?? '') === '1';
    pos_set_consent($techId, $on);
    if (!empty($_POST['back'])) { flash('success', $on ? 'Position partagée avec le bureau pendant que l\'application est ouverte.' : 'Partage de position arrêté.'); redirect_to('tech/dashboard.php'); }
    exit(json_encode(['ok' => true, 'on' => $on]));
}
if ($action === 'update') {
    $ok = pos_update($techId, (float)($_POST['lat'] ?? 0), (float)($_POST['lng'] ?? 0), (int)round((float)($_POST['acc'] ?? 0)));
    exit(json_encode(['ok' => $ok]));
}
http_response_code(400); echo '{"error":"action"}';
