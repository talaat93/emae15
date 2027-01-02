<?php
declare(strict_types=1);
/**
 * Dispatcher — explication du défaut (POST, renvoie le contenu de la carte).
 * « force=1 » : refaire l'explication (bouton « Refaire »). Voir includes/fault_guide.php.
 */
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
boot_session();
disp_remember_login();
if (empty($_SESSION['disp_id']) && empty($_SESSION['admin_id'])) { http_response_code(401); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }
verify_csrf();
$id = (int)($_POST['id'] ?? 0);
if ($id <= 0 || !db_fetch('SELECT id FROM interventions WHERE id = ?', [$id])) { http_response_code(404); exit; }
session_write_close();
echo fault_guide_endpoint_html($id, ($_POST['force'] ?? '') === '1', 'disp');
