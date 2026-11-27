<?php if (!empty($_SESSION['dernier_recu'])): ?>
  <div class="alert alert-success d-flex justify-content-between align-items-center">
    <span>Paiement enregistré.</span>
    <a class="btn btn-success btn-sm" target="_blank" href="?recu=<?= (int)$_SESSION['dernier_recu'] ?>">Imprimer le reçu</a>
  </div>
  <?php unset($_SESSION['dernier_recu']); ?>
<?php endif; ?>
<div class="panel mb-4">
  <h5>Encaisser un paiement en espèces</h5>
  <form method="get" class="row g-2">
    <input type="hidden" name="view" value="paiements">
    <div class="col-md-8"><input class="form-control" name="code" value="<?= h($code) ?>" placeholder="Code consommateur de l'abonné (A/a1/0001)" required autofocus></div>
    <div class="col-md-4"><button class="btn btn-primary w-100">Chercher les factures</button></div>
  </form>

  <?php if ($code !== ''): ?>
    <hr>
    <?php if (!$subscriber): ?>
      <p class="text-danger mb-0">Aucun abonné avec le code « <?= h($code) ?> ».</p>
    <?php elseif (!$open): ?>
      <p class="mb-0"><strong><?= h($subscriber['nom_complet']) ?></strong> — aucune facture impayée.</p>
    <?php else: ?>
      <p><strong><?= h($subscriber['nom_complet']) ?></strong> — <?= count($open) ?> facture(s) à payer :</p>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Période</th><th>N°</th><th>Montant</th><th>Solde</th><th>Montant à encaisser</th></tr></thead>
          <tbody>
            <?php foreach ($open as $f): $solde = $f['tarif_applique'] - $f['montant_paye']; ?>
              <tr>
                <td><?= h(periodeLibelle($f['periode'])) ?></td>
                <td><?= h($f['numero']) ?></td>
                <td><?= money($f['tarif_applique']) ?></td>
                <td><?= money($solde) ?></td>
                <td>
                  <form method="post" class="d-flex gap-1">
                    <input type="hidden" name="action" value="payment">
                    <input type="hidden" name="facture_id" value="<?= $f['id'] ?>">
                    <input class="form-control form-control-sm" type="number" min="1" step="0.01" max="<?= h($solde) ?>" name="montant" value="<?= h($solde) ?>" required>
                    <button class="btn btn-sm btn-success">Encaisser</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
    <?php if ($subscriber && $related): ?>
      <hr>
      <p class="mb-2"><strong>Autres codes de cet abonné</strong> <small class="text-secondary">(autres usages : même code de base)</small></p>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead><tr><th>Code</th><th>Catégorie</th><th>Statut</th><th>Solde à payer</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($related as $r): ?>
              <tr>
                <td><strong><?= h($r['code_consommateur']) ?></strong></td>
                <td><?= h($r['categorie']) ?></td>
                <td><?= h($r['statut']) ?></td>
                <td><?= money($r['solde']) ?></td>
                <td><a class="btn btn-sm btn-outline-primary" href="?view=paiements&code=<?= urlencode($r['code_consommateur']) ?>">Encaisser</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div class="panel">
  <h5>Derniers paiements</h5>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>Reçu</th><th>Abonné</th><th>Facture</th><th>Date</th><th>Montant</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr><td><?= h($p['numero_recu']) ?></td><td><?= h($p['code_consommateur']) ?></td><td><?= h($p['numero']) ?></td><td><?= h($p['date_paiement']) ?></td><td><?= money($p['montant']) ?></td><td><a class="btn btn-sm btn-outline-secondary" target="_blank" href="?recu=<?= (int)$p['id'] ?>">Reçu</a></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
