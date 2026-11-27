<?php
declare(strict_types=1);

/** Nombre de maisons partageant la même facture (1 à 99). */
function postedUnits(): int { return max(1, min(99, (int)($_POST['unites'] ?? 1))); }

function action_subscriber(PDO $pdo): void {
    $code = trim($_POST['code']);
    if (!preg_match('~^[^/]+/[^/]+/[^/]+$~u', $code)) {
        throw new RuntimeException('Format attendu : CABINE/AXE/ABONNE, exemple A/a1/0001.');
    }
    $parts = explode('/', $code);
    if (count($parts) !== 3 || trim($parts[0]) === '' || trim($parts[1]) === '' || trim($parts[2]) === '') {
        throw new RuntimeException('Code consommateur invalide.');
    }
    $s = $pdo->prepare("INSERT INTO abonnes(code_consommateur,nom_complet,telephone,quartier,avenue,cabine,axe,categorie_id,date_abonnement,nombre_unites) VALUES(?,?,?,?,?,?,?,?,?,?)");
    $s->execute([$code, trim($_POST['nom']), trim($_POST['telephone'] ?? ''), trim($_POST['quartier'] ?? ''), trim($_POST['avenue'] ?? ''), $parts[0], $parts[1], (int)$_POST['categorie'], $_POST['date_abonnement'], postedUnits()]);
    logAction($pdo, 'CREATION_ABONNE', $code);
}

function requireAdmin(): void {
    if (!isAdmin()) throw new RuntimeException("Action réservée à l'administrateur.");
}

/** Modifie les informations d'un abonné (le code consommateur ne change pas). */
function action_update_subscriber(PDO $pdo): void {
    $code = trim($_POST['code']);
    if (!fetchSubscriber($pdo, $code)) throw new RuntimeException('Abonné introuvable.');
    $s = $pdo->prepare("UPDATE abonnes SET nom_complet=?,telephone=?,quartier=?,avenue=?,categorie_id=?,date_abonnement=?,nombre_unites=? WHERE code_consommateur=?");
    $s->execute([trim($_POST['nom']), trim($_POST['telephone'] ?? ''), trim($_POST['quartier'] ?? ''), trim($_POST['avenue'] ?? ''), (int)$_POST['categorie'], $_POST['date_abonnement'], postedUnits(), $code]);
    logAction($pdo, 'MODIFICATION_ABONNE', $code);
}

/** Supprime un abonné, seulement s'il n'a aucune facture ni intervention. */
function action_delete_subscriber(PDO $pdo): void {
    requireAdmin();
    $code = trim($_POST['code']);
    $s = $pdo->prepare("SELECT (SELECT COUNT(*) FROM factures WHERE code_consommateur=?) + (SELECT COUNT(*) FROM interventions WHERE code_consommateur=?)");
    $s->execute([$code, $code]);
    if ((int)$s->fetchColumn() > 0) {
        throw new RuntimeException('Suppression impossible : cet abonné a des factures ou des interventions. Utilisez « Résilier » pour conserver l\'historique.');
    }
    $s = $pdo->prepare("DELETE FROM abonnes WHERE code_consommateur=?");
    $s->execute([$code]);
    logAction($pdo, 'SUPPRESSION_ABONNE', $code);
}

/** Résilie un abonné (RESILIE) ou le réactive (ACTIF). */
function action_subscriber_status(PDO $pdo): void {
    requireAdmin();
    $code = trim($_POST['code']);
    $a = fetchSubscriber($pdo, $code);
    if (!$a) throw new RuntimeException('Abonné introuvable.');
    $new = ($_POST['statut'] ?? '') === 'RESILIE' ? 'RESILIE' : 'ACTIF';
    if ($a['statut'] === $new) throw new RuntimeException('Le statut est déjà à jour.');
    $s = $pdo->prepare("UPDATE abonnes SET statut=? WHERE code_consommateur=?");
    $s->execute([$new, $code]);
    logAction($pdo, $new === 'RESILIE' ? 'RESILIATION_ABONNE' : 'REACTIVATION_ABONNE', $code);
}

/** Télécharge un fichier CSV modèle pour l'importation. */
function downloadSubscriberTemplate(): void {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="modele_abonnes.csv"');
    echo "\xEF\xBB\xBF" . "code;nom;telephone;quartier;avenue;categorie;date_abonnement;nombre_maisons;dette_anterieure\r\n"
       . "A/a1/0001A;Jean Mukamba;0990000000;Centre;Avenue de la Paix;Domestique;2026-01-15;1;0\r\n"
       . "A/a1/0002A;Marie Bahati;0990000001;Butwa;Avenue du Marché;Commercial;2026-01-15;1;150000\r\n";
    exit;
}

/** Importation en masse depuis un fichier CSV (enregistré depuis Excel). */
function action_import_subscribers(PDO $pdo): void {
    requireAdmin();
    set_time_limit(300);
    $f = $_FILES['fichier'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Fichier non reçu. Choisissez un fichier .csv (taille maximale : ' . ini_get('upload_max_filesize') . ').');
    }
    $content = (string)file_get_contents($f['tmp_name']);
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    if (!mb_check_encoding($content, 'UTF-8')) $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
    $lines = preg_split('/\r\n|\n|\r/', $content);
    $first = $lines[0] ?? '';
    $delim = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';

    $cats = [];
    $catNames = [];
    foreach ($pdo->query("SELECT id,nom FROM categories WHERE actif=1") as $c) { $cats[mb_strtolower($c['nom'])] = (int)$c['id']; $catNames[(int)$c['id']] = $c['nom']; }
    $existing = array_flip(array_map('mb_strtolower', $pdo->query("SELECT code_consommateur FROM abonnes")->fetchAll(PDO::FETCH_COLUMN)));

    $ins = $pdo->prepare("INSERT INTO abonnes(code_consommateur,nom_complet,telephone,quartier,avenue,cabine,axe,categorie_id,date_abonnement,nombre_unites) VALUES(?,?,?,?,?,?,?,?,?,?)");
    $ok = 0; $dup = 0; $debts = 0; $errors = [];

    $pdo->beginTransaction();
    foreach ($lines as $i => $line) {
        $n = $i + 1;
        if (trim($line) === '') continue;
        $r = array_map('trim', str_getcsv($line, $delim));
        if ($i === 0 && mb_strtolower($r[0]) === 'code') continue;          // ligne d'en-tête
        [$code, $nom, $tel, $quartier, $avenue, $catName, $date, $unitsRaw, $detteRaw] = array_pad($r, 9, '');
        $dette = parseMontantFc($detteRaw);
        if ($dette === null) { $errors[] = "ligne $n : dette antérieure « $detteRaw » invalide"; continue; }
        if ($unitsRaw === '') $units = 1;
        elseif (ctype_digit($unitsRaw) && (int)$unitsRaw >= 1 && (int)$unitsRaw <= 99) $units = (int)$unitsRaw;
        else { $errors[] = "ligne $n : nombre de maisons « $unitsRaw » invalide"; continue; }

        $parts = explode('/', $code);
        if (count($parts) !== 3 || in_array('', array_map('trim', $parts), true) || mb_strlen($code) > 40 || mb_strlen($parts[0]) > 30 || mb_strlen($parts[1]) > 30) {
            $errors[] = "ligne $n : code « $code » invalide (format CABINE/AXE/ABONNÉ)"; continue;
        }
        if ($nom === '') { $errors[] = "ligne $n : nom manquant"; continue; }
        $catId = $cats[mb_strtolower($catName)] ?? null;
        if (!$catId) { $errors[] = "ligne $n : catégorie « $catName » inconnue"; continue; }

        if ($date === '') $d = date('Y-m-d');
        elseif (preg_match('~^(\d{4})-(\d{1,2})-(\d{1,2})$~', $date, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) $d = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        elseif (preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4})$~', $date, $m) && checkdate((int)$m[2], (int)$m[1], (int)$m[3])) $d = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        else { $errors[] = "ligne $n : date « $date » invalide"; continue; }

        $key = mb_strtolower($code);
        if (isset($existing[$key])) { $dup++; continue; }
        $ins->execute([$code, mb_substr($nom, 0, 150), mb_substr($tel, 0, 30), mb_substr($quartier, 0, 100), mb_substr($avenue, 0, 100), trim($parts[0]), trim($parts[1]), $catId, $d, $units]);
        $existing[$key] = true;
        if ($dette > 0) { setOpeningDebt($pdo, $code, (float)$dette, $catNames[$catId]); $debts++; }
        $ok++;
    }
    $pdo->commit();

    logAction($pdo, 'IMPORT_ABONNES', "$ok ajouté(s), $dup existant(s), " . count($errors) . ' rejeté(s)');
    $msg = "Importation : $ok abonné(s) ajouté(s)" . ($debts ? " dont $debts avec dette antérieure" : '') . ", $dup déjà existant(s), " . count($errors) . ' ligne(s) rejetée(s).';
    if ($errors) $msg .= ' Rejets : ' . implode(' ; ', array_slice($errors, 0, 8)) . (count($errors) > 8 ? ' ; …' : '');
    $_SESSION['flash'] = $msg;
}

function downloadDebtTemplate(): void {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="modele_dettes.csv"');
    echo "\xEF\xBB\xBF" . "code;dette_anterieure\r\n"
       . "A/a1/0001A;150000\r\n"
       . "A/a1/0002A;75000\r\n";
    exit;
}
