<?php
declare(strict_types=1);
session_start();

require __DIR__ . '/../config/database.php';   // fournit $pdo
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/queries.php';

/** Menu : clé de vue => libellé. */
const MENU = [
    'dashboard'     => 'Tableau de bord',
    'abonnes'       => 'Abonnés',
    'categories'    => 'Grille tarifaire',
    'factures'      => 'Facturation',
    'paiements'     => 'Paiements',
    'interventions' => 'Coupures & remises',
    'documentation' => 'Documentation',
    'compte'        => 'Mon compte',
    'utilisateurs'  => 'Utilisateurs',
    'maintenance'   => 'Maintenance',
];

ensureDefaultAdmin($pdo);
