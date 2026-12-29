<?php
declare(strict_types=1);
/**
 * Application technicien — partage de position (JSON, POST uniquement) :
 *   action=position (lat, lng, accuracy) → dernière position pendant le trajet ;
 *   action=share   (on=1|0)             → active ou coupe le partage (coupé = position effacée).
 * Voir includes/tech_position.php.
 */
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
boot_session();
if (empty($_SESSION['tech_id'])) tech_remember_login();
$tech = tech_session_user();
if (!$tech || tech_must_change_password($tech)) { http_response_code(401); exit('{"error":"connexion","stop":true}'); }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('{"error":"methode"}'); }
verify_csrf();

$action = (string)($_POST['action'] ?? '');
if ($action === 'share') {
    $on = ($_POST['on'] ?? '') === '1';
    tech_set_share_location((int)$tech['id'], $on);
    echo json_encode(['ok' => true, 'share' => $on]);
    exit;
}
if ($action === 'position') {
    $lat = filter_var($_POST['lat'] ?? null, FILTER_VALIDATE_FLOAT);
    $lng = filter_var($_POST['lng'] ?? null, FILTER_VALIDATE_FLOAT);
    $acc = filter_var($_POST['accuracy'] ?? null, FILTER_VALIDATE_INT);
    if ($lat === false || $lng === false) { http_response_code(400); exit('{"error":"position"}'); }
    $ok = tech_position_save($tech, (float)$lat, (float)$lng, $acc === false ? null : (int)$acc);
    echo json_encode(['ok' => $ok, 'stop' => !$ok]);
    exit;
}
http_response_code(400);
echo '{"error":"action"}';
