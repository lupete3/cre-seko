<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="manifest" href="manifest.json">
  <meta name="theme-color" content="#145b91">
  <link rel="apple-touch-icon" href="assets/icon-192.png">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <script>if('serviceWorker' in navigator)window.addEventListener('load',function(){navigator.serviceWorker.register('sw.js').catch(function(){});});</script>
  <title>Connexion - CRE-SEKO</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body class="login-bg">
  <div class="login-card">
    <div class="brand">CRE-SEKO <span>GESTION</span></div>
    <p class="text-secondary">Gestion de la distribution électrique · Kamituga</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="action" value="login">
      <label class="form-label">Nom d'utilisateur</label>
      <input class="form-control mb-3" name="username" required autofocus>
      <label class="form-label">Mot de passe</label>
      <input class="form-control mb-4" type="password" name="password" required>
      <button class="btn btn-primary w-100">Se connecter</button>
    </form>
    <small class="text-secondary d-block mt-3">Premier accès : admin / ChangeMe123!</small>
  </div>
</body>
</html>
