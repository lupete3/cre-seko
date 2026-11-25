<?php
declare(strict_types=1);

function action_payment(PDO $pdo): void {
    $fid = (int)$_POST['facture_id'];
    $amount = (float)$_POST['montant'];
    if ($amount <= 0) throw new RuntimeException('Le montant doit être supérieur à zéro.');

    $pdo->beginTransaction();
    $s = $pdo->prepare("SELECT * FROM factures WHERE id=? AND statut<>'ANNULEE' FOR UPDATE");
    $s->execute([$fid]);
    $f = $s->fetch();
    if (!$f) throw new RuntimeException('Facture introuvable.');

    $balance = (float)$f['tarif_applique'] - (float)$f['montant_paye'];
    if ($amount > $balance) throw new RuntimeException('Le paiement dépasse le solde restant.');

    $receipt = 'R-' . date('YmdHis') . '-' . random_int(100, 999);
    $s = $pdo->prepare("INSERT INTO paiements(numero_recu,facture_id,montant,date_paiement,utilisateur_id) VALUES(?,?,?,NOW(),?)");
    $s->execute([$receipt, $fid, $amount, $_SESSION['user']['id']]);
    $paymentId = (int)$pdo->lastInsertId();

    $new = (float)$f['montant_paye'] + $amount;
    $status = $new >= (float)$f['tarif_applique'] ? 'PAYEE' : 'PARTIELLE';
    $s = $pdo->prepare("UPDATE factures SET montant_paye=?,statut=? WHERE id=?");
    $s->execute([$new, $status, $fid]);

    $pdo->commit();
    logAction($pdo, 'PAIEMENT', $receipt);
    $_SESSION['dernier_recu'] = $paymentId;   // proposé à l'impression sur la page des paiements
}
