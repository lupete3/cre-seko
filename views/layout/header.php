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
  <title>CRE-SEKO GESTION</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand text-white">CRE-SEKO <span>GESTION</span></div>
    <div class="small text-white-50 mb-4">KAMITUGA · RDC</div>
    <?php foreach (MENU as $key => $label): if (!canView($key)) continue; ?>
      <a class="<?= $view === $key ? 'active' : '' ?>" href="?view=<?= $key ?>"><?= h($label) ?></a>
    <?php endforeach; ?>
    <a href="?logout=1" class="logout">Déconnexion</a>
  </aside>
  <main class="main">
    <header class="topbar">
      <div>
        <strong><?= h(MENU[$view]) ?></strong>
        <div class="small text-secondary">Système de gestion forfaitaire</div>
      </div>
      <div class="text-end">
        <strong><?= h($_SESSION['user']['nom']) ?></strong>
        <div class="small text-secondary"><?= h(ROLES[$_SESSION['user']['role']] ?? $_SESSION['user']['role']) ?></div>
      </div>
    </header>
    <?php if (!empty($_SESSION['flash'])): ?><div class="alert alert-success"><?= h($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
