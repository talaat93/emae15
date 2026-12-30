<?php
declare(strict_types=1);
/**
 * Application technicien — explication du défaut (POST, renvoie le contenu de la carte).
 * Seulement pour une intervention attribuée au technicien ou dont il est renfort.
 * Voir includes/fault_guide.php.
 */
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
boot_session();
if (empty($_SESSION['tech_id'])) tech_remember_login();
$tech = tech_session_user();
if (!$tech || tech_must_change_password($tech)) { http_response_code(401); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }
verify_csrf();
$id = (int)($_POST['id'] ?? 0);
$techId = (int)$tech['id'];
$ok = $id > 0 && db_fetch('SELECT id FROM interventions WHERE id = ? AND (technician_id = ? OR id IN (SELECT intervention_id FROM intervention_team WHERE technician_id = ?))', [$id, $techId, $techId]);
if (!$ok) { http_response_code(404); exit; }
session_write_close();   // l'appel peut durer : on ne bloque pas les autres pages du technicien
echo fault_guide_endpoint_html($id, false, 'tech');
