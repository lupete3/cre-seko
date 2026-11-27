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

/**
 * Dette antérieure d'un abonné (reprise des anciens impayés) : une « facture de report » unique
 * (période 0000-00) qui s'encaisse comme une facture normale et s'ajoute à la « dette antérieure »
 * imprimée sur les factures suivantes. Montant 0 = retirer la dette.
 * Retourne : créée | modifiée | retirée | inchangée.
 */
function setOpeningDebt(PDO $pdo, string $code, float $amount, string $categorie): string {
    $s = $pdo->prepare("SELECT * FROM factures WHERE code_consommateur=? AND periode=?");
    $s->execute([$code, PERIODE_REPORT]);
    $f = $s->fetch();
    if ($f) {
        if ((float)$f['montant_paye'] > 0) {
            throw new RuntimeException("La dette de $code a déjà été payée en partie : elle ne peut plus être modifiée ici.");
        }
        if ((float)$f['tarif_applique'] === $amount && ($amount > 0) === ($f['statut'] === 'IMPAYEE')) return 'inchangée';
        $s = $pdo->prepare("UPDATE factures SET tarif_applique=?, statut=? WHERE id=?");
        $s->execute([$amount, $amount > 0 ? 'IMPAYEE' : 'ANNULEE', $f['id']]);
        return $amount > 0 ? 'modifiée' : 'retirée';
    }
    if ($amount <= 0) return 'inchangée';
    $num = 'R-' . str_replace('/', '-', $code);
    $s = $pdo->prepare("INSERT INTO factures(numero,code_consommateur,periode,categorie_nom,tarif_applique,date_emission,nombre_unites) VALUES(?,?,?,?,?,?,1)");
    $s->execute([$num, $code, PERIODE_REPORT, $categorie, $amount, date('Y-m-d')]);
    return 'créée';
}

/** Saisie de la dette antérieure d'un seul abonné (page Modifier l'abonné). */
function action_set_debt(PDO $pdo): void {
    $code = trim((string)($_POST['code'] ?? ''));
    $a = fetchSubscriber($pdo, $code);
    if (!$a) throw new RuntimeException("Aucun abonné avec le code « $code ».");
    $amount = parseMontantFc((string)($_POST['dette'] ?? ''));
    if ($amount === null) throw new RuntimeException('Montant invalide. Saisissez un nombre entier en FC (ex. 150000).');
    $s = $pdo->prepare("SELECT nom FROM categories WHERE id=?");
    $s->execute([$a['categorie_id']]);
    $r = setOpeningDebt($pdo, $code, (float)$amount, (string)$s->fetchColumn());
    logAction($pdo, 'DETTE_ANTERIEURE', "$code : $amount FC ($r)");
    $_SESSION['flash'] = $r === 'inchangée' ? 'Aucun changement.' : "Dette antérieure de $code $r (" . money($amount) . ').';
}

/** Importation des dettes antérieures : fichier CSV « code ; dette_anterieure ». */
function action_import_debts(PDO $pdo): void {
    requireAdmin();
    set_time_limit(300);
    $f = $_FILES['fichier_dettes'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Fichier non reçu. Choisissez un fichier .csv.');
    $content = preg_replace('/^\xEF\xBB\xBF/', '', (string)file_get_contents($f['tmp_name']));
    if (!mb_check_encoding($content, 'UTF-8')) $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
    $lines = preg_split('/\r\n|\n|\r/', $content);
    $first = $lines[0] ?? '';
    $delim = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';

    $sel = $pdo->prepare("SELECT a.code_consommateur, c.nom FROM abonnes a JOIN categories c ON c.id=a.categorie_id WHERE a.code_consommateur=?");
    $count = ['créée' => 0, 'modifiée' => 0, 'retirée' => 0, 'inchangée' => 0];
    $errors = [];
    $pdo->beginTransaction();
    foreach ($lines as $i => $line) {
        $n = $i + 1;
        if (trim($line) === '') continue;
        $r = array_map('trim', str_getcsv($line, $delim));
        if ($i === 0 && mb_strtolower($r[0]) === 'code') continue;
        [$code, $raw] = array_pad($r, 2, '');
        $amount = parseMontantFc($raw);
        if ($amount === null) { $errors[] = "ligne $n : montant « $raw » invalide"; continue; }
        $sel->execute([$code]);
        $a = $sel->fetch();
        if (!$a) { $errors[] = "ligne $n : code « $code » inconnu"; continue; }
        try {
            $count[setOpeningDebt($pdo, $a['code_consommateur'], (float)$amount, $a['nom'])]++;
        } catch (RuntimeException $e) { $errors[] = "ligne $n : " . $e->getMessage(); }
    }
    $pdo->commit();
    logAction($pdo, 'IMPORT_DETTES', "{$count['créée']} créée(s), {$count['modifiée']} modifiée(s), " . count($errors) . ' rejet(s)');
    $msg = "Dettes antérieures : {$count['créée']} créée(s), {$count['modifiée']} modifiée(s), {$count['retirée']} retirée(s), {$count['inchangée']} inchangée(s), " . count($errors) . ' ligne(s) rejetée(s).';
    if ($errors) $msg .= ' Rejets : ' . implode(' ; ', array_slice($errors, 0, 8)) . (count($errors) > 8 ? ' ; …' : '');
    $_SESSION['flash'] = $msg;
}
