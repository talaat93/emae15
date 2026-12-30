<?php
declare(strict_types=1);
/**
 * Application technicien — mise au propre d'un rapport dicté (JSON, POST : id, text).
 * Ne modifie rien : renvoie intitulé, diagnostic et travaux que la page place dans le formulaire.
 * Voir includes/dictation.php.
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
session_write_close();
echo json_encode(dictation_clean($iv, (string)($_POST['text'] ?? '')), JSON_UNESCAPED_UNICODE);
