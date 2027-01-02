<?php
declare(strict_types=1);
// Abonnement de l'appareil du dispatcher (téléphone, ordinateur) aux notifications push.
require_once __DIR__.'/../includes/bootstrap.php';
boot_session();
disp_remember_login();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['disp_id'])) { http_response_code(401); echo json_encode(['error' => 'Non autorisé']); exit; }
$dispId = (int)$_SESSION['disp_id'];

$action = (string)($_GET['action'] ?? $_POST['action'] ?? '');
if ($action === 'key') {
    echo json_encode(['key' => push_vapid_public_key()]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error' => 'POST requis']); exit; }
verify_csrf();
$sub = json_decode((string)($_POST['subscription'] ?? ''), true);
if ($action === 'subscribe') {
    echo json_encode(['ok' => is_array($sub) && push_subscribe('disp', $dispId, $sub)]);
} elseif ($action === 'unsubscribe') {
    if (is_array($sub) && !empty($sub['endpoint'])) push_unsubscribe((string)$sub['endpoint']);
    echo json_encode(['ok' => true]);
} elseif ($action === 'test') {
    $n = push_send_to('disp', $dispId, 'Notifications activées', 'Vous serez prévenu des nouvelles demandes, des refus et des rapports à valider.', url_for('dispatcher/notifications.php'), 'test');
    echo json_encode(['ok' => $n > 0, 'sent' => $n]);
} else {
    http_response_code(400); echo json_encode(['error' => 'Action inconnue']);
}
