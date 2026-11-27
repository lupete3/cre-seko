<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/actions/handler.php';

$action = $_POST['action'] ?? '';
$error  = '';

if (isset($_GET['logout'])) logout($pdo);

if ($action === 'login') $error = attemptLogin($pdo);

if (!logged()) {
    render('login', ['error' => $error]);
    exit;
}

if (isset($_GET['sauvegarde']) && roleIn(['ADMIN'])) downloadBackup($pdo);
if (isset($_GET['modele_abonnes'])) downloadSubscriberTemplate();
if (isset($_GET['modele_dettes'])) downloadDebtTemplate();

if ((isset($_GET['recu']) && !roleIn(['ADMIN', 'SUPERVISEUR', 'CAISSIER']))
    || (isset($_GET['imprimer']) && !roleIn(['ADMIN', 'SUPERVISEUR', 'FACTURIER', 'CAISSIER']))) {
    http_response_code(403);
    exit("Votre rôle n'autorise pas cette impression.");
}

if (isset($_GET['recu'])) {
    render('recu_imprimer', ['r' => fetchReceipt($pdo, (int)$_GET['recu'])]);
    exit;
}

if (isset($_GET['imprimer'])) {
    render('facture_imprimer', ['invoices' => fetchInvoicesForPrint($pdo, $_GET)]);
    exit;
}

$view = $_GET['view'] ?? 'dashboard';
if (!isset(MENU[$view])) $view = 'dashboard';
if (!canView($view)) { $view = 'dashboard'; $error = "Votre rôle n'a pas accès à cette page."; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== 'login') {
    $error = handlePost($pdo, $action, $view);
}

render('layout/header', ['view' => $view, 'error' => $error]);
render($view, loadViewData($pdo, $view));
render('layout/footer');
