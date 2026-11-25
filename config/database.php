<?php
declare(strict_types=1);

// Paramètres par défaut de XAMPP : utilisateur root, sans mot de passe.
$host = '127.0.0.1';
$db   = 'cre_seko_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec("SET time_zone = '+02:00'");   // heure de Kamituga
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$db`");

    // Premier lancement : création automatique des tables à partir de database.sql
    $exists = $pdo->query("SHOW TABLES LIKE 'historique_tarifs'")->fetchColumn();
    if (!$exists) {
        $sql = preg_replace('~^\s*--.*$~m', '', file_get_contents(__DIR__ . '/../database.sql'));
        foreach (explode(';', $sql) as $stmt) {
            if (trim($stmt) !== '') $pdo->exec($stmt);
        }
    }

    // Index de performance pour de gros volumes (15 000 abonnés et plus) : créés une seule fois
    if (!$pdo->query("SHOW INDEX FROM factures WHERE Key_name='idx_factures_periode'")->fetch()) {
        $pdo->exec("CREATE INDEX idx_factures_periode ON factures(periode)");
        $pdo->exec("CREATE INDEX idx_factures_statut ON factures(statut)");
    }

    // Facture partagée : nombre de maisons/unités d'un même code (1 par défaut)
    if (!$pdo->query("SHOW COLUMNS FROM abonnes LIKE 'nombre_unites'")->fetch()) {
        $pdo->exec("ALTER TABLE abonnes ADD COLUMN nombre_unites SMALLINT UNSIGNED NOT NULL DEFAULT 1");
        $pdo->exec("ALTER TABLE factures ADD COLUMN nombre_unites SMALLINT UNSIGNED NOT NULL DEFAULT 1");
    }

    // Facture imprimée : « Catégorie » (ex. COMMERCIAL) ; le nom de la catégorie tarifaire sert alors de « Usage » (ex. NGANDA 100)
    if (!$pdo->query("SHOW COLUMNS FROM categories LIKE 'type_categorie'")->fetch()) {
        $pdo->exec("ALTER TABLE categories ADD COLUMN type_categorie VARCHAR(60) NULL");
    }
} catch (Throwable $e) {
    http_response_code(500);
    exit("Connexion MySQL impossible. Vérifiez que MySQL est démarré dans XAMPP (bouton Start), puis les paramètres dans config/database.php.");
}
