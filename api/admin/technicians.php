<?php
// Ancienne copie de l'écran Techniciens : elle permettait encore la suppression
// définitive d'un compte. La gestion se fait uniquement dans admin/technicians.php.
// (Adresse relative : url_for() ne connaît pas ce dossier api/admin.)
header('Location: ../../admin/technicians.php', true, 302);
exit;
