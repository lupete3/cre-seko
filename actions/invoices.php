<?php
declare(strict_types=1);

function validPeriod(string $period): void {
    if (!preg_match('~^\d{4}-(0[1-9]|1[0-2])$~', $period)) throw new RuntimeException('Période invalide.');
}

/** Insère une facture : le montant vient de la catégorie de l'abonné. */
function insertInvoice(PDO $pdo, string $code, string $period, string $category, $tariff, int $units = 1): void {
    $num = 'F-' . str_replace('-', '', $period) . '-' . str_replace('/', '-', $code);
    $s = $pdo->prepare("INSERT INTO factures(numero,code_consommateur,periode,categorie_nom,tarif_applique,date_emission,nombre_unites) VALUES(?,?,?,?,?,?,?)");
    $s->execute([$num, $code, $period, $category, $tariff, date('Y-m-d'), $units]);
}

/** Facture individuelle. */
function action_invoice(PDO $pdo): void {
    $code = trim($_POST['code']);
    $period = $_POST['periode'];
    validPeriod($period);

    $s = $pdo->prepare("SELECT a.code_consommateur,a.nombre_unites,c.nom,c.tarif_mensuel FROM abonnes a JOIN categories c ON c.id=a.categorie_id WHERE a.code_consommateur=? AND a.statut<>'RESILIE'");
    $s->execute([$code]);
    $a = $s->fetch();
    if (!$a) throw new RuntimeException('Abonné introuvable ou résilié.');
    if ((float)$a['tarif_mensuel'] <= 0) throw new RuntimeException("Le tarif de la catégorie « {$a['nom']} » n'est pas défini dans la grille tarifaire.");

    $s = $pdo->prepare("SELECT COUNT(*) FROM factures WHERE code_consommateur=? AND periode=?");
    $s->execute([$code, $period]);
    if ((int)$s->fetchColumn() > 0) throw new RuntimeException("Une facture existe déjà pour $code sur la période $period.");

    insertInvoice($pdo, $code, $period, $a['nom'], (float)$a['tarif_mensuel'] * (int)$a['nombre_unites'], (int)$a['nombre_unites']);
    logAction($pdo, 'CREATION_FACTURE', $code . ' ' . $period);
}

/**
 * Facturation en lot : une facture pour chaque abonné ACTIF (et COUPE si coché)
 * déjà abonné à la fin du mois et sans facture pour cette période.
 * Une seule requête SQL : rapide même avec 15 000 abonnés.
 */
function action_batch_invoice(PDO $pdo): void {
    set_time_limit(300);
    $period = $_POST['periode'] ?? '';
    validPeriod($period);
    $lastDay  = date('Y-m-t', strtotime($period . '-01'));
    $statuses = !empty($_POST['inclure_coupes']) ? ['ACTIF', 'COUPE'] : ['ACTIF'];
    $in       = implode(',', array_fill(0, count($statuses), '?'));
    $base     = "FROM abonnes a JOIN categories c ON c.id=a.categorie_id WHERE a.statut IN ($in) AND a.date_abonnement <= ?";
    $exists   = "EXISTS (SELECT 1 FROM factures f WHERE f.code_consommateur=a.code_consommateur AND f.periode=?)";
    $filter   = [...$statuses, $lastDay, $period];

    $s = $pdo->prepare("SELECT COUNT(*) $base AND $exists");
    $s->execute($filter);
    $already = (int)$s->fetchColumn();

    $s = $pdo->prepare("SELECT COUNT(*) $base AND c.tarif_mensuel <= 0 AND NOT $exists");
    $s->execute($filter);
    $noTariff = (int)$s->fetchColumn();

    $s = $pdo->prepare("INSERT INTO factures(numero,code_consommateur,periode,categorie_nom,tarif_applique,date_emission,nombre_unites)
        SELECT CONCAT('F-', ?, '-', REPLACE(a.code_consommateur,'/','-')), a.code_consommateur, ?, c.nom, c.tarif_mensuel * a.nombre_unites, ?, a.nombre_unites
        $base AND c.tarif_mensuel > 0 AND NOT $exists");
    $s->execute([str_replace('-', '', $period), $period, date('Y-m-d'), ...$filter]);
    $created = $s->rowCount();

    logAction($pdo, 'FACTURATION_LOT', "$period : $created créée(s)");
    $msg = "Facturation $period : $created facture(s) créée(s), $already déjà existante(s)";
    if ($noTariff) $msg .= ", $noTariff ignorée(s) (tarif de catégorie non défini)";
    $_SESSION['flash'] = $msg . '.';
}
