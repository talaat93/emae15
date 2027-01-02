<?php
declare(strict_types=1);
/**
 * Messagerie avec le technicien — côté bureau (JSON, livraison 38) :
 *   GET  ?iv=ID&after=N → nouveaux messages de l'intervention (marqués lus) ;
 *   POST (csrf, iv, body, photos[]) → envoie un message, le technicien reçoit une notification.
 */
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
boot_session();
disp_remember_login();
if (empty($_SESSION['disp_id'])) { http_response_code(401); exit('{"error":"connexion"}'); }
try { $d = db_fetch("SELECT id, name FROM dispatchers WHERE id = ? AND status = 'actif'", [(int)$_SESSION['disp_id']]); } catch (Throwable $e) { $d = null; }
if (!$d) { http_response_code(401); exit('{"error":"connexion"}'); }
$ivId = (int)($_REQUEST['iv'] ?? 0);
if ($ivId <= 0 || !db_fetch('SELECT id FROM interventions WHERE id = ?', [$ivId])) { http_response_code(404); exit('{"error":"intervention"}'); }
msg_handle('disp', $ivId, (int)$d['id'], (string)$d['name']);
