<?php
declare(strict_types=1);

function recordTariff(PDO $pdo, int $categoryId, ?float $old, float $new): void {
    $s = $pdo->prepare("INSERT INTO historique_tarifs(categorie_id,ancien_tarif,nouveau_tarif,utilisateur_id,created_at) VALUES(?,?,?,?,?)");
    $s->execute([$categoryId, $old, $new, $_SESSION['user']['id'] ?? null, date('Y-m-d H:i:s')]);
}

function action_category(PDO $pdo): void {
    $tarif = (float)$_POST['tarif'];
    if ($tarif < 0) throw new RuntimeException('Le tarif ne peut pas être négatif.');
    $pdo->beginTransaction();
    $s = $pdo->prepare("INSERT INTO categories(nom,description,tarif_mensuel,type_categorie) VALUES(?,?,?,?)");
    $s->execute([trim($_POST['nom']), trim($_POST['description'] ?? ''), $tarif, trim($_POST['type_categorie'] ?? '') ?: null]);
    recordTariff($pdo, (int)$pdo->lastInsertId(), null, $tarif);
    $pdo->commit();
    logAction($pdo, 'CREATION_CATEGORIE', $_POST['nom']);
}

function action_update_tariff(PDO $pdo): void {
    $id  = (int)$_POST['id'];
    $new = (float)$_POST['tarif'];
    if ($new < 0) throw new RuntimeException('Le tarif ne peut pas être négatif.');

    $pdo->beginTransaction();
    $s = $pdo->prepare("SELECT nom,tarif_mensuel FROM categories WHERE id=? FOR UPDATE");
    $s->execute([$id]);
    $c = $s->fetch();
    if (!$c) throw new RuntimeException('Catégorie introuvable.');
    if ((float)$c['tarif_mensuel'] === $new) throw new RuntimeException('Le tarif est inchangé.');

    $s = $pdo->prepare("UPDATE categories SET tarif_mensuel=? WHERE id=?");
    $s->execute([$new, $id]);
    recordTariff($pdo, $id, (float)$c['tarif_mensuel'], $new);
    $pdo->commit();
    logAction($pdo, 'MODIFICATION_TARIF', $c['nom'] . ' : ' . $c['tarif_mensuel'] . ' -> ' . $new);
}

/** Type imprimé sur la facture (champ « Catégorie » : Domestique, Commercial...). */
function action_update_category_type(PDO $pdo): void {
    $s = $pdo->prepare("UPDATE categories SET type_categorie=? WHERE id=?");
    $s->execute([trim($_POST['type_categorie'] ?? '') ?: null, (int)$_POST['id']]);
    logAction($pdo, 'MODIFICATION_TYPE_CATEGORIE', 'id ' . (int)$_POST['id']);
}
