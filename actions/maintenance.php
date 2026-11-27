<?php
declare(strict_types=1);

/** Niveaux d'effacement : libellé et tables vidées (dans l'ordre, à cause des clés étrangères). */
const RESET_LEVELS = [
    'operations' => ['tables' => ['paiements', 'interventions', 'factures']],
    'abonnes'    => ['tables' => ['paiements', 'interventions', 'factures', 'abonnes']],
    'tout'       => ['tables' => ['paiements', 'interventions', 'factures', 'abonnes', 'historique_tarifs', 'categories']],
];

/** Nombre de lignes de chaque table de données (pour l'écran Maintenance). */
function dataCounts(PDO $pdo): array {
    $out = [];
    foreach (['categories', 'abonnes', 'factures', 'paiements', 'interventions'] as $t) {
        $out[$t] = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    }
    return $out;
}

/** Télécharge une sauvegarde complète (structure + données) en .sql, restaurable avec phpMyAdmin > Importer. */
function downloadBackup(PDO $pdo): void {
    set_time_limit(300);
    $name = 'sauvegarde_cre_seko_' . date('Y-m-d_H-i') . '.sql';
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    echo "-- CRE-SEKO GESTION : sauvegarde du " . date('d/m/Y H:i') . "\n-- Restauration : phpMyAdmin > base de données > Importer.\n";
    echo "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    foreach ($pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM);
        echo "DROP TABLE IF EXISTS `$t`;\n" . $create[1] . ";\n\n";
        $rows = $pdo->query("SELECT * FROM `$t`");
        $batch = [];
        foreach ($rows as $r) {
            $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($r));
            $batch[] = '(' . implode(',', $vals) . ')';
            if (count($batch) >= 200) { echo "INSERT INTO `$t` VALUES\n" . implode(",\n", $batch) . ";\n"; $batch = []; }
        }
        if ($batch) echo "INSERT INTO `$t` VALUES\n" . implode(",\n", $batch) . ";\n";
        echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    exit;
}

/**
 * Effacement définitif des données. Conserve toujours les utilisateurs et le journal d'activités.
 * Exige : niveau valide, case « sauvegarde faite », mot « EFFACER » et mot de passe de l'administrateur.
 */
function action_reset_data(PDO $pdo): void {
    $level = (string)($_POST['niveau'] ?? '');
    if (!isset(RESET_LEVELS[$level])) throw new RuntimeException("Choisissez ce qu'il faut effacer.");
    if (empty($_POST['sauvegarde_faite'])) throw new RuntimeException('Cochez la case confirmant que vous avez fait une sauvegarde.');
    if (($_POST['confirmation'] ?? '') !== 'EFFACER') throw new RuntimeException('Tapez exactement le mot EFFACER (en majuscules) pour confirmer.');

    $s = $pdo->prepare("SELECT password_hash FROM utilisateurs WHERE id=?");
    $s->execute([(int)$_SESSION['user']['id']]);
    $hash = $s->fetchColumn();
    if (!$hash || !password_verify((string)($_POST['password'] ?? ''), (string)$hash)) {
        throw new RuntimeException('Mot de passe incorrect : aucune donnée n\'a été effacée.');
    }

    set_time_limit(300);
    $tables = RESET_LEVELS[$level]['tables'];
    $deleted = [];
    $pdo->beginTransaction();
    foreach ($tables as $t) {
        $deleted[$t] = $pdo->exec("DELETE FROM `$t`");
    }
    $pdo->commit();

    // Les numéros repartent de 1 (reçus, factures...). Hors transaction : ALTER TABLE valide immédiatement.
    foreach ($tables as $t) {
        try { $pdo->exec("ALTER TABLE `$t` AUTO_INCREMENT=1"); } catch (Throwable $e) { /* table sans compteur */ }
    }

    $resume = [];
    foreach ($deleted as $t => $n) $resume[] = "$t : $n";
    logAction($pdo, 'EFFACEMENT_DONNEES', "niveau $level — " . implode(', ', $resume));
    $_SESSION['flash'] = 'Données effacées définitivement (' . implode(', ', $resume) . '). Les utilisateurs et le journal d\'activités sont conservés.';
}
