<?php
declare(strict_types=1);

/**
 * Crée un ORDRE d'intervention (rien ne change encore chez l'abonné : son statut ne bouge
 * qu'à la confirmation du terrain).
 */
function action_intervention(PDO $pdo): void {
    $type = (string)($_POST['type'] ?? '');
    $code = trim((string)($_POST['code'] ?? ''));
    $motif = trim((string)($_POST['motif'] ?? ''));
    if (!in_array($type, ['COUPURE', 'REMISE'], true)) throw new RuntimeException("Type d'ordre invalide.");
    $a = fetchSubscriber($pdo, $code);
    if (!$a) throw new RuntimeException("Aucun abonné avec le code « $code ».");
    if ($motif === '') throw new RuntimeException('Le motif est obligatoire.');
    if ($a['statut'] === 'RESILIE') throw new RuntimeException("L'abonné $code est résilié : aucun ordre possible.");
    if ($type === 'COUPURE' && $a['statut'] === 'COUPE') throw new RuntimeException("L'abonné $code est déjà coupé.");
    if ($type === 'REMISE' && $a['statut'] === 'ACTIF') throw new RuntimeException("L'abonné $code a déjà le courant : une remise n'est utile que pour un abonné coupé.");

    $s = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE code_consommateur=? AND statut='EN_ATTENTE'");
    $s->execute([$code]);
    if ((int)$s->fetchColumn() > 0) throw new RuntimeException("Un ordre est déjà en attente pour $code : confirmez-le ou annulez-le d'abord.");

    $s = $pdo->prepare("INSERT INTO interventions(code_consommateur,type,motif,technicien,ordre_date,utilisateur_id) VALUES(?,?,?,?,NOW(),?)");
    $s->execute([$code, $type, $motif, trim((string)($_POST['technicien'] ?? '')), $_SESSION['user']['id']]);
    logAction($pdo, 'ORDRE_' . $type, $code);
    $_SESSION['flash'] = ($type === 'COUPURE' ? 'Ordre de coupure' : 'Ordre de remise') . " créé pour $code. Il reste à le faire exécuter sur le terrain, puis à le confirmer.";
}

/** Confirmation du terrain : c'est ICI que le statut de l'abonné change (COUPE ou ACTIF). */
function action_execute_intervention(PDO $pdo): void {
    $id = (int)$_POST['id'];
    $pdo->beginTransaction();
    $s = $pdo->prepare("SELECT * FROM interventions WHERE id=? AND statut='EN_ATTENTE' FOR UPDATE");
    $s->execute([$id]);
    $i = $s->fetch();
    if (!$i) throw new RuntimeException('Ordre introuvable ou déjà traité.');

    $s = $pdo->prepare("UPDATE interventions SET statut='EXECUTEE',execution_date=NOW(),observation=? WHERE id=?");
    $s->execute([trim($_POST['observation'] ?? ''), $id]);

    $status = $i['type'] === 'COUPURE' ? 'COUPE' : 'ACTIF';
    $s = $pdo->prepare("UPDATE abonnes SET statut=? WHERE code_consommateur=?");
    $s->execute([$status, $i['code_consommateur']]);

    $pdo->commit();
    logAction($pdo, 'EXECUTION_' . $i['type'], $i['code_consommateur']);
}

/** Annule un ordre encore en attente (erreur de saisie, abonné qui a payé entre-temps...). */
function action_cancel_intervention(PDO $pdo): void {
    $s = $pdo->prepare("UPDATE interventions SET statut='ANNULEE', observation=? WHERE id=? AND statut='EN_ATTENTE'");
    $s->execute([trim((string)($_POST['observation'] ?? '')) ?: 'Ordre annulé', (int)$_POST['id']]);
    if ($s->rowCount() < 1) throw new RuntimeException('Ordre introuvable ou déjà traité.');
    logAction($pdo, 'ANNULATION_ORDRE', 'id ' . (int)$_POST['id']);
    $_SESSION['flash'] = 'Ordre annulé.';
}
