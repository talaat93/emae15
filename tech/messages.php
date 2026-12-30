<?php
declare(strict_types=1);
/**
 * Messagerie avec le bureau — côté technicien (JSON, livraison 38) :
 *   GET  ?iv=ID&after=N → nouveaux messages de l'intervention (marqués lus) ;
 *   POST (csrf, iv, body, photos[]) → envoie un message, le bureau reçoit une notification.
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
msg_handle('tech', $ivId, $techId, (string)$tech['name']);
