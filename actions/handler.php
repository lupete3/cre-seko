<?php
declare(strict_types=1);

foreach (['categories', 'subscribers', 'invoices', 'payments', 'interventions', 'users', 'maintenance'] as $f) {
    require __DIR__ . "/$f.php";
}

/**
 * Traite un POST. Retourne un message d'erreur, ou redirige en cas de succès.
 * Table des actions : nom => [fonction, rôles autorisés]
 */
function handlePost(PDO $pdo, string $action, string $view): string {
    $admin = ['ADMIN'];
    $fact  = ['ADMIN', 'FACTURIER'];
    $tous  = array_keys(ROLES);
    $routes = [
        'category'             => ['action_category', $fact],
        'update_tariff'        => ['action_update_tariff', $fact],
        'update_category_type' => ['action_update_category_type', $fact],
        'subscriber'           => ['action_subscriber', $fact],
        'update_subscriber'    => ['action_update_subscriber', $fact],
        'delete_subscriber'    => ['action_delete_subscriber', $fact],
        'subscriber_status'    => ['action_subscriber_status', $fact],
        'batch_invoice'        => ['action_batch_invoice', $fact],
        'import_subscribers'   => ['action_import_subscribers', $fact],
        'invoice'              => ['action_invoice', $fact],
        'set_debt'             => ['action_set_debt', $fact],
        'import_debts'         => ['action_import_debts', $admin],
        'payment'              => ['action_payment', ['ADMIN', 'CAISSIER']],
        'intervention'         => ['action_intervention', ['ADMIN', 'SUPERVISEUR', 'FACTURIER']],
        'execute_intervention' => ['action_execute_intervention', ['ADMIN', 'SUPERVISEUR', 'TECHNICIEN']],
        'cancel_intervention'  => ['action_cancel_intervention', ['ADMIN', 'SUPERVISEUR', 'FACTURIER']],
        'reset_data'           => ['action_reset_data', $admin],
        'create_user'          => ['action_create_user', $admin],
        'update_user'          => ['action_update_user', $admin],
        'reset_password'       => ['action_reset_password', $admin],
        'change_password'      => ['action_change_password', $tous],
    ];
    if (!isset($routes[$action])) return '';

    try {
        [$fn, $roles] = $routes[$action];
        if (!roleIn($roles)) {
            throw new RuntimeException("Votre rôle (" . (ROLES[userRole()] ?? userRole()) . ") n'autorise pas cette action.");
        }
        $fn($pdo);
        redirect('index.php?view=' . urlencode($view));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return $e instanceof PDOException
            ? 'Opération impossible. Vérifiez les doublons et les données saisies.'
            : $e->getMessage();
    }
    return '';
}
