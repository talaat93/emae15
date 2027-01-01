<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
boot_session();
if (!empty($_SESSION['disp_id'])) { header('Location: '.url_for('dispatcher/index.php')); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $d = dispatcher_login_check($email, $pass);
    if ($d) {
        session_regenerate_id(true);
        $_SESSION['disp_id']   = (int)$d['id'];
        $_SESSION['disp_name'] = $d['name'];
        header('Location: '.url_for('dispatcher/index.php')); exit;
    }
    $error = 'E-mail ou mot de passe incorrect.';
}
$co = htmlspecialchars(company_name(), ENT_QUOTES, 'UTF-8');
?><!DOCTYPE html>
<html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title>Connexion · <?= $co ?></title>
<link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/dispatcher.css'),ENT_QUOTES,'UTF-8') ?>">
<style>
/* Connexion façon Apple : carte blanche centrée, logo foncé, sombre automatique. */
.login-page{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem 1.25rem;background:#f5f5f7;}
.login-card{width:100%;max-width:380px;}
.login-logo{display:block;width:190px;max-width:70%;height:auto;margin:0 auto 1.6rem;}
.login-box{background:#fff;border-radius:18px;padding:1.75rem 1.6rem 1.5rem;}
.login-title{font-size:1.55rem;font-weight:700;letter-spacing:-.02em;color:#1d1d1f;margin-bottom:.2rem;text-align:center;}
.login-sub{font-size:.9rem;color:#6e6e73;margin-bottom:1.5rem;text-align:center;}
.login-field{margin-bottom:.9rem;}
.login-field label{display:block;font-size:.82rem;font-weight:500;color:#6e6e73;margin-bottom:.35rem;}
.login-field input{width:100%;background:#fff;border:.5px solid #d2d2d7;border-radius:12px;color:#1d1d1f;padding:.75rem .9rem;font-size:1rem;outline:none;font-family:inherit;box-sizing:border-box;}
.login-field input:focus{border-color:#0071e3;box-shadow:0 0 0 3px rgba(0,113,227,.18);}
.login-submit{width:100%;background:#F07B1D;color:#fff;border:none;border-radius:12px;padding:.8rem 1rem;font-size:1rem;font-weight:600;cursor:pointer;font-family:inherit;margin-top:.4rem;}
.login-submit:hover{background:#d8680e;}
.login-error{background:#fdecec;color:#a4000f;border-radius:12px;padding:.7rem .9rem;font-size:.88rem;margin-bottom:1rem;}
.login-back{display:block;text-align:center;margin-top:1.25rem;color:#0071e3;font-size:.88rem;text-decoration:none;}
.login-back:hover{text-decoration:underline;}
.login-logo-dark{display:none;}
@media (prefers-color-scheme: dark){
  .login-page{background:#000;} .login-box{background:#1c1c1e;} .login-title{color:#f5f5f7;} .login-sub,.login-field label{color:#98989d;}
  .login-field input{background:#2c2c2e;border-color:#3a3a3c;color:#f5f5f7;} .login-error{background:#3a1416;color:#ff8a80;} .login-back{color:#4da3ff;}
  .login-logo-light{display:none;} .login-logo-dark{display:block;}
}
</style>
<link rel="manifest" href="<?= e(url_for('dispatcher/manifest.php')) ?>">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset_url('assets/img/dispatch-favicon-32.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset_url('assets/img/dispatch-apple-touch-icon.png')) ?>">
<meta name="theme-color" content="#f5f5f7">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="EMAE Dispatch">
</head><body class="d-body">
<div class="login-page">
  <div class="login-card">
    <img class="login-logo login-logo-light" src="<?= htmlspecialchars(asset_url('assets/img/logo-emae-fonce.png'),ENT_QUOTES,'UTF-8') ?>" alt="EMAE">
    <img class="login-logo login-logo-dark" src="<?= htmlspecialchars(asset_url('assets/img/logo-emae-clair.png'),ENT_QUOTES,'UTF-8') ?>" alt="">
    <div class="login-box">
      <h1 class="login-title">Connexion</h1>
      <div class="login-sub">Espace dispatcher</div>
      <?php if ($error !== ''): ?><div class="login-error" role="alert"><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?></div><?php endif; ?>
      <form method="post" autocomplete="on">
        <div class="login-field">
          <label for="f-email">E-mail</label>
          <input id="f-email" type="email" name="email" required autocomplete="username" placeholder="dispatcher@emae.fr">
        </div>
        <div class="login-field">
          <label for="f-pw">Mot de passe</label>
          <input id="f-pw" type="password" name="password" required autocomplete="current-password">
        </div>
        <button class="login-submit" type="submit">Se connecter</button>
      </form>
    </div>
    <a class="login-back" href="<?= htmlspecialchars(url_for(''),ENT_QUOTES,'UTF-8') ?>">Retour au site</a>
  </div>
</div>
</body></html>
