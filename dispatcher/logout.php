<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
boot_session();
disp_remember_forget();   // déconnexion volontaire : cet appareil ne reste plus connecté
unset($_SESSION['disp_id'], $_SESSION['disp_name']);
header('Location: '.url_for('dispatcher/login.php'));
exit;
