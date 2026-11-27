<?php
declare(strict_types=1);

/** Données nécessaires à chaque vue (on ne charge que ce qui sert, par pages de 50). */
function loadViewData(PDO $pdo, string $view): array {
    $q       = trim((string)($_GET['q'] ?? ''));
    $statut  = (string)($_GET['statut'] ?? '');
    $periode = (string)($_GET['periode'] ?? '');

    switch ($view) {
        case 'dashboard':
            return ['stats' => [
                'abonnes'  => (int)$pdo->query("SELECT COUNT(*) FROM abonnes")->fetchColumn(),
                'actifs'   => (int)$pdo->query("SELECT COUNT(*) FROM abonnes WHERE statut='ACTIF'")->fetchColumn(),
                'coupes'   => (int)$pdo->query("SELECT COUNT(*) FROM abonnes WHERE statut='COUPE'")->fetchColumn(),
                'factures' => (int)$pdo->query("SELECT COUNT(*) FROM factures WHERE statut<>'ANNULEE' AND periode<>'" . PERIODE_REPORT . "'")->fetchColumn(),
                'encaisse' => (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiements WHERE annule=0")->fetchColumn(),
                'impayes'  => (float)$pdo->query("SELECT COALESCE(SUM(tarif_applique-montant_paye),0) FROM factures WHERE statut IN ('IMPAYEE','PARTIELLE')")->fetchColumn(),
            ]];

        case 'categories':
            return ['categories' => fetchCategories($pdo), 'history' => fetchTariffHistory($pdo)];

        case 'abonnes':
            $where = ['1=1']; $args = [];
            if ($q !== '') {
                $where[] = '(a.code_consommateur LIKE ? OR a.nom_complet LIKE ? OR a.telephone LIKE ?)';
                array_push($args, "%$q%", "%$q%", "%$q%");
            }
            if (in_array($statut, ['ACTIF', 'COUPE', 'RESILIE'], true)) { $where[] = 'a.statut=?'; $args[] = $statut; }
            [$rows, $total, $pages, $page] = pagedQuery($pdo,
                'a.*,c.nom AS categorie,c.tarif_mensuel AS tarif',
                'abonnes a JOIN categories c ON c.id=a.categorie_id WHERE ' . implode(' AND ', $where),
                $args, 'a.code_consommateur', pageParam());
            $editing = isset($_GET['edit']) ? fetchSubscriber($pdo, (string)$_GET['edit']) : null;
            $debt = null;
            if ($editing) {
                $d = $pdo->prepare("SELECT * FROM factures WHERE code_consommateur=? AND periode=? AND statut<>'ANNULEE'");
                $d->execute([$editing['code_consommateur'], PERIODE_REPORT]);
                $debt = $d->fetch() ?: null;
            }
            $prefill = null;                                   // bouton « + Usage »
            if (!$editing && isset($_GET['usage']) && ($src = fetchSubscriber($pdo, (string)$_GET['usage']))) {
                try {
                    $prefill = ['code' => nextUsageCode($pdo, $src['code_consommateur']), 'nom_complet' => $src['nom_complet'],
                                'telephone' => $src['telephone'], 'quartier' => $src['quartier'], 'avenue' => $src['avenue']];
                } catch (RuntimeException $ex) { $_SESSION['flash'] = $ex->getMessage(); }
            }
            return ['categories' => fetchCategories($pdo), 'subscribers' => $rows, 'total' => $total, 'pages' => $pages,
                    'page' => $page, 'q' => $q, 'statut' => $statut, 'editing' => $editing, 'debt' => $debt, 'prefill' => $prefill];

        case 'factures':
            $where = ['1=1']; $args = [];
            if ($q !== '') {
                $where[] = '(f.numero LIKE ? OR f.code_consommateur LIKE ? OR a.nom_complet LIKE ?)';
                array_push($args, "%$q%", "%$q%", "%$q%");
            }
            if (preg_match('~^\d{4}-\d{2}$~', $periode)) { $where[] = 'f.periode=?'; $args[] = $periode; } else { $periode = ''; }
            if (in_array($statut, ['IMPAYEE', 'PARTIELLE', 'PAYEE', 'ANNULEE'], true)) { $where[] = 'f.statut=?'; $args[] = $statut; }
            [$rows, $total, $pages, $page] = pagedQuery($pdo,
                'f.*,a.nom_complet',
                'factures f JOIN abonnes a ON a.code_consommateur=f.code_consommateur WHERE ' . implode(' AND ', $where),
                $args, 'f.id DESC', pageParam());
            return ['invoices' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page,
                    'q' => $q, 'periode' => $periode, 'statut' => $statut];

        case 'paiements':
            $code = trim((string)($_GET['code'] ?? ''));
            $open = []; $subscriber = null;
            if ($code !== '') {
                $subscriber = fetchSubscriber($pdo, $code);
                $s = $pdo->prepare("SELECT f.*,a.nom_complet FROM factures f JOIN abonnes a ON a.code_consommateur=f.code_consommateur WHERE f.code_consommateur=? AND f.statut IN ('IMPAYEE','PARTIELLE') ORDER BY f.periode");
                $s->execute([$code]);
                $open = $s->fetchAll();
            }
            // Autres usages du même abonné : même code de base (A/a1/0001A, A/a1/0001B...)
            $related = [];
            if ($subscriber) {
                $s = $pdo->prepare("SELECT a.code_consommateur,a.statut,c.nom AS categorie,
                        COALESCE((SELECT SUM(f.tarif_applique-f.montant_paye) FROM factures f WHERE f.code_consommateur=a.code_consommateur AND f.statut IN ('IMPAYEE','PARTIELLE')),0) AS solde
                    FROM abonnes a JOIN categories c ON c.id=a.categorie_id
                    WHERE a.code_consommateur<>? AND a.code_consommateur LIKE ?
                    ORDER BY a.code_consommateur LIMIT 50");
                $base = baseCode($subscriber['code_consommateur']);
                $s->execute([$subscriber['code_consommateur'], addcslashes($base, '%_\\') . '%']);
                $related = array_values(array_filter($s->fetchAll(), fn($r) => strcasecmp(baseCode($r['code_consommateur']), $base) === 0));
            }
            return ['code' => $code, 'subscriber' => $subscriber, 'open' => $open, 'related' => $related, 'payments' => fetchPayments($pdo)];

        case 'interventions':
            $min = max(1, min(12, (int)($_GET['min'] ?? 2)));
            return ['interventions' => fetchInterventions($pdo), 'min' => $min,
                    'retards' => fetchLateSubscribers($pdo, $min), 'soldes' => fetchPaidCutSubscribers($pdo),
                    'techniciens' => fetchTechnicians($pdo),
                    'pre' => ['type' => in_array($_GET['type'] ?? '', ['COUPURE', 'REMISE'], true) ? $_GET['type'] : 'COUPURE',
                              'code' => trim((string)($_GET['code'] ?? ''))]];

        case 'maintenance':
            return ['counts' => dataCounts($pdo)];

        case 'utilisateurs':
            return ['users' => $pdo->query("SELECT * FROM utilisateurs ORDER BY actif DESC, nom")->fetchAll(),
                    'journal' => $pdo->query("SELECT j.*, u.username FROM journal_activites j LEFT JOIN utilisateurs u ON u.id=j.utilisateur_id ORDER BY j.id DESC LIMIT 100")->fetchAll()];
    }
    return [];
}

function fetchCategories(PDO $pdo): array {
    return $pdo->query("SELECT * FROM categories WHERE actif=1 ORDER BY nom")->fetchAll();
}
function fetchTariffHistory(PDO $pdo): array {
    return $pdo->query("SELECT h.*,c.nom AS categorie,u.nom AS utilisateur FROM historique_tarifs h JOIN categories c ON c.id=h.categorie_id LEFT JOIN utilisateurs u ON u.id=h.utilisateur_id ORDER BY h.id DESC LIMIT 50")->fetchAll();
}
function fetchSubscriber(PDO $pdo, string $code): ?array {
    $s = $pdo->prepare("SELECT * FROM abonnes WHERE code_consommateur=?");
    $s->execute([$code]);
    return $s->fetch() ?: null;
}
function fetchPayments(PDO $pdo): array {
    return $pdo->query("SELECT p.*,f.numero,f.code_consommateur FROM paiements p JOIN factures f ON f.id=p.facture_id ORDER BY p.id DESC LIMIT 100")->fetchAll();
}
function fetchInterventions(PDO $pdo): array {
    return $pdo->query("SELECT i.*,a.nom_complet FROM interventions i JOIN abonnes a ON a.code_consommateur=i.code_consommateur ORDER BY i.id DESC LIMIT 100")->fetchAll();
}

/**
 * Factures à imprimer (original + souche), avec la dette antérieure de chaque abonné.
 * $p['imprimer'] = identifiant d'une facture, ou « page » pour la page filtrée de la liste (50 factures).
 */
function fetchInvoicesForPrint(PDO $pdo, array $p): array {
    $select = "f.*, a.nom_complet, a.quartier, a.avenue, c.type_categorie, c.description AS cat_description,
        COALESCE((SELECT SUM(x.tarif_applique-x.montant_paye) FROM factures x
                  WHERE x.code_consommateur=f.code_consommateur AND x.periode<f.periode
                  AND x.statut IN ('IMPAYEE','PARTIELLE')),0) AS dette_anterieure";
    $from = "FROM factures f JOIN abonnes a ON a.code_consommateur=f.code_consommateur
             LEFT JOIN categories c ON c.nom=f.categorie_nom";

    if (ctype_digit((string)$p['imprimer'])) {
        $s = $pdo->prepare("SELECT $select $from WHERE f.id=? AND f.periode<>'" . PERIODE_REPORT . "'");
        $s->execute([(int)$p['imprimer']]);
        return $s->fetchAll();
    }

    $where = ["f.periode<>'" . PERIODE_REPORT . "'"]; $args = [];
    $q = trim((string)($p['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(f.numero LIKE ? OR f.code_consommateur LIKE ? OR a.nom_complet LIKE ?)';
        array_push($args, "%$q%", "%$q%", "%$q%");
    }
    if (preg_match('~^\d{4}-\d{2}$~', (string)($p['periode'] ?? ''))) { $where[] = 'f.periode=?'; $args[] = $p['periode']; }
    if (in_array($p['statut'] ?? '', ['IMPAYEE', 'PARTIELLE', 'PAYEE', 'ANNULEE'], true)) { $where[] = 'f.statut=?'; $args[] = $p['statut']; }
    else { $where[] = "f.statut<>'ANNULEE'"; }
    $page = max(1, (int)($p['page'] ?? 1));
    $off  = ($page - 1) * 50;
    $s = $pdo->prepare("SELECT $select $from WHERE " . implode(' AND ', $where) . " ORDER BY f.id DESC LIMIT 50 OFFSET $off");
    $s->execute($args);
    return $s->fetchAll();
}

/** Données d'un reçu de paiement (avec le cumul payé sur la facture jusqu'à ce paiement). */
function fetchReceipt(PDO $pdo, int $id): ?array {
    $s = $pdo->prepare("SELECT p.*, f.numero, f.periode, f.tarif_applique, f.code_consommateur, f.categorie_nom,
            a.nom_complet, a.quartier, a.avenue, c.type_categorie, c.description AS cat_description, u.nom AS caissier,
            (SELECT COALESCE(SUM(q.montant),0) FROM paiements q WHERE q.facture_id=p.facture_id AND q.annule=0 AND q.id<=p.id) AS cumul
        FROM paiements p
        JOIN factures f ON f.id=p.facture_id
        JOIN abonnes a ON a.code_consommateur=f.code_consommateur
        LEFT JOIN categories c ON c.nom=f.categorie_nom
        LEFT JOIN utilisateurs u ON u.id=p.utilisateur_id
        WHERE p.id=?");
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

/** Abonnés ACTIFS ayant au moins $min factures ouvertes et aucun ordre en attente (candidats à la coupure). */
function fetchLateSubscribers(PDO $pdo, int $min): array {
    $s = $pdo->prepare("SELECT a.code_consommateur, a.nom_complet, COUNT(*) AS nb, MIN(IF(f.periode='" . PERIODE_REPORT . "', NULL, f.periode)) AS depuis, MAX(f.periode='" . PERIODE_REPORT . "') AS avec_report,
            SUM(f.tarif_applique-f.montant_paye) AS solde
        FROM abonnes a JOIN factures f ON f.code_consommateur=a.code_consommateur AND f.statut IN ('IMPAYEE','PARTIELLE')
        WHERE a.statut='ACTIF'
          AND NOT EXISTS (SELECT 1 FROM interventions i WHERE i.code_consommateur=a.code_consommateur AND i.statut='EN_ATTENTE')
        GROUP BY a.code_consommateur, a.nom_complet
        HAVING nb >= ?
        ORDER BY nb DESC, solde DESC LIMIT 20");
    $s->execute([$min]);
    return $s->fetchAll();
}

/** Abonnés COUPÉS sans facture ouverte et sans ordre en attente (candidats à la remise du courant). */
function fetchPaidCutSubscribers(PDO $pdo): array {
    return $pdo->query("SELECT a.code_consommateur, a.nom_complet FROM abonnes a
        WHERE a.statut='COUPE'
          AND NOT EXISTS (SELECT 1 FROM factures f WHERE f.code_consommateur=a.code_consommateur AND f.statut IN ('IMPAYEE','PARTIELLE'))
          AND NOT EXISTS (SELECT 1 FROM interventions i WHERE i.code_consommateur=a.code_consommateur AND i.statut='EN_ATTENTE')
        ORDER BY a.code_consommateur LIMIT 20")->fetchAll();
}

function fetchTechnicians(PDO $pdo): array {
    return $pdo->query("SELECT nom FROM utilisateurs WHERE role='TECHNICIEN' AND actif=1 ORDER BY nom")->fetchAll(PDO::FETCH_COLUMN);
}
