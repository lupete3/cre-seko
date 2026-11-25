<?php if (canTariff()): ?>
<div class="panel mb-4">
  <h5>Ajouter une catégorie à la grille</h5>
  <form method="post" class="row g-2">
    <input type="hidden" name="action" value="category">
    <div class="col-md-3"><input class="form-control" name="nom" placeholder="Nom (Usage) ex. NGANDA 100" required></div>
    <div class="col-md-2"><input class="form-control" name="type_categorie" placeholder="Catégorie ex. COMMERCIAL"></div>
    <div class="col-md-3"><input class="form-control" name="description" placeholder="Description"></div>
    <div class="col-md-2"><input class="form-control" type="number" min="0" step="0.01" name="tarif" placeholder="Tarif FC" required></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Enregistrer</button></div>
  </form>
</div>
<?php endif; ?>

<div class="panel mb-4">
  <h5>Grille tarifaire mensuelle</h5>
  <p class="text-secondary small">La catégorie de l'abonné détermine le montant de sa facture. Une modification de tarif s'applique aux prochaines factures ; les factures déjà émises ne changent pas.</p>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>Nom (Usage)</th><th>Catégorie sur la facture</th><th>Description</th><th>Tarif mensuel</th><?php if (canTariff()): ?><th>Modifier le tarif</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
          <tr>
            <td><strong><?= h($c['nom']) ?></strong></td>
            <td>
              <?php if (canTariff()): ?>
                <form method="post" class="d-flex gap-1">
                  <input type="hidden" name="action" value="update_category_type">
                  <input type="hidden" name="id" value="<?= $c['id'] ?>">
                  <input class="form-control form-control-sm" name="type_categorie" value="<?= h($c['type_categorie'] ?? '') ?>" placeholder="ex. COMMERCIAL">
                  <button class="btn btn-sm btn-outline-primary">OK</button>
                </form>
              <?php else: ?><?= h($c['type_categorie'] ?? '') ?><?php endif; ?>
            </td>
            <td><?= h($c['description']) ?></td>
            <td><?= money($c['tarif_mensuel']) ?></td>
            <?php if (canTariff()): ?>
              <td>
                <form method="post" class="d-flex gap-1">
                  <input type="hidden" name="action" value="update_tariff">
                  <input type="hidden" name="id" value="<?= $c['id'] ?>">
                  <input class="form-control form-control-sm" type="number" min="0" step="0.01" name="tarif" value="<?= h($c['tarif_mensuel']) ?>" required>
                  <button class="btn btn-sm btn-outline-primary">OK</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <?php if (!$categories): ?><tr><td colspan="5" class="text-secondary">Aucune catégorie : ajoutez d'abord vos catégories et leurs tarifs.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if (!canTariff()): ?><p class="small text-secondary mb-0">Seuls l'administrateur et le facturier peuvent modifier les tarifs.</p><?php endif; ?>
</div>

<div class="panel">
  <h5>Historique des tarifs</h5>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>Date</th><th>Catégorie</th><th>Ancien</th><th>Nouveau</th><th>Par</th></tr></thead>
      <tbody>
        <?php foreach ($history as $t): ?>
          <tr>
            <td><?= h($t['created_at']) ?></td>
            <td><?= h($t['categorie']) ?></td>
            <td><?= $t['ancien_tarif'] === null ? '—' : money($t['ancien_tarif']) ?></td>
            <td><?= money($t['nouveau_tarif']) ?></td>
            <td><?= h($t['utilisateur']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
