<?php
declare(strict_types=1);
/** Photo ou PDF d'une dépense, pour le technicien qui l'a envoyée seulement. */
require_once __DIR__.'/../includes/bootstrap.php';
$tech = require_tech_auth();
exp_serve(exp_get((int)($_GET['id'] ?? 0), (int)$tech['id']), max(0, (int)($_GET['n'] ?? 0)));
