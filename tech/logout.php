<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
boot_session();
tech_remember_forget();   // déconnexion volontaire : ce téléphone ne reste plus connecté
unset($_SESSION['tech_id'], $_SESSION['tech_name'], $_SESSION['tech_sv']);
header('Location: '.url_for('tech/login.php')); exit;
