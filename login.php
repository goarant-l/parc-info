<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect('index.php');
}

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $error = 'Renseignez votre identifiant et votre mot de passe.';
    } else {
        $error = login_attempt($login, $password) ?? '';
        if ($error === '') {
            redirect('index.php');
        }
        usleep(400000); // ralentit légèrement les tentatives répétées
    }
}
$appName = config()['app_name'];
$modeAd = (config()['auth_mode'] ?? 'local') === 'ldap';
?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion · <?= e($appName) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
  <div class="auth">
    <section class="auth-hero">
      <div class="brand light"><span class="mark" aria-hidden="true"></span><span><?= e($appName) ?><small>Inventaire du parc</small></span></div>
      <h1>Chaque machine,<br>sa fiche d’identité.</h1>
      <p>Configuration matérielle, système et logiciels des postes de la salle, au même endroit.</p>
      <div class="scan" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div>
    </section>

    <section class="auth-form">
      <form method="post" class="card auth-card" novalidate>
        <h2>Connexion</h2>
        <p class="muted"><?= $modeAd ? 'Utilisez votre compte du domaine ' . e(config()['ad']['domain']) . '.' : 'Accédez à l’inventaire avec votre compte.' ?></p>

        <?php foreach (take_flashes() as $f): ?>
          <div class="flash <?= e($f['type']) ?>" role="alert"><span><?= e($f['msg']) ?></span></div>
        <?php endforeach; ?>
        <?php if ($error !== ''): ?>
          <div class="flash error" role="alert"><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <?= csrf_field() ?>
        <label class="field">
          <span>Identifiant</span>
          <input type="text" name="login" value="<?= e($login) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
        </label>
        <label class="field">
          <span>Mot de passe</span>
          <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="btn primary block" type="submit">Connexion</button>
      </form>

      <?php if (!$modeAd): ?>
        <details class="demo">
          <summary>Comptes de démonstration (mode local)</summary>
          <table class="tbl compact">
            <tr><td><?= badge_niveau(1) ?></td><td>eleve</td><td><code>eleve123</code></td></tr>
            <tr><td><?= badge_niveau(2) ?></td><td>prof</td><td><code>prof1234</code></td></tr>
            <tr><td><?= badge_niveau(3) ?></td><td>admin</td><td><code>admin123</code></td></tr>
          </table>
          <p class="muted small-text">Mode « local » : à remplacer par l’Active Directory (auth_mode = 'ldap' dans config.php).</p>
        </details>
      <?php endif; ?>
    </section>
  </div>
  <script src="assets/js/app.js"></script>
</body>
</html>
