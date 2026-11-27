<div class="panel mb-4">
  <h5>Facturation en lot (tous les abonnés)</h5>
  <p class="text-secondary small">Génère la facture du mois pour chaque abonné actif, selon sa catégorie. Les abonnés déjà facturés pour ce mois, résiliés ou abonnés après la fin du mois sont ignorés.</p>
  <form method="post" class="row g-2 align-items-center" onsubmit="return confirm('Générer les factures de ce mois pour tous les abonnés concernés ?')">
    <input type="hidden" name="action" value="batch_invoice">
    <div class="col-md-3"><input class="form-control" type="month" name="periode" value="<?= date('Y-m') ?>" required></div>
    <div class="col-md-5">
      <div class="form-check"><input class="form-check-input" type="checkbox" name="inclure_coupes" value="1" id="inclureCoupes"><label class="form-check-label" for="inclureCoupes">Inclure aussi les abonnés coupés</label></div>
    </div>
    <div class="col-md-4"><button class="btn btn-success w-100">Générer toutes les factures</button></div>
  </form>
</div>

<div class="panel mb-4">
  <h5>Facture individuelle</h5>
  <p class="text-secondary small">Le montant est défini par la catégorie de l'abonné (grille tarifaire).</p>
  <form method="post" class="row g-2">
    <input type="hidden" name="action" value="invoice">
    <div class="col-md-5"><input class="form-control" name="code" placeholder="Code consommateur (A/a1/0001)" required></div>
    <div class="col-md-3"><input class="form-control" type="month" name="periode" value="<?= date('Y-m') ?>" required></div>
    <div class="col-md-2"><button class="btn btn-primary">Générer</button></div>
  </form>
</div>

<div class="panel">
  <h5>Factures</h5>
  <form method="get" class="row g-2 mb-3">
    <input type="hidden" name="view" value="factures">
    <div class="col-md-4"><input class="form-control" name="q" value="<?= h($q) ?>" placeholder="Code, nom ou n° de facture"></div>
    <div class="col-md-3"><input class="form-control" type="month" name="periode" value="<?= h($periode) ?>"></div>
    <div class="col-md-3">
      <select class="form-select" name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (['IMPAYEE', 'PARTIELLE', 'PAYEE', 'ANNULEE'] as $st): ?><option value="<?= $st ?>" <?= $statut === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filtrer</button></div>
  </form>
  <?php if ($invoices): ?>
    <div class="mb-3"><a class="btn btn-success btn-sm" target="_blank" href="?<?= h(http_build_query(array_filter(['imprimer' => 'page', 'q' => $q, 'periode' => $periode, 'statut' => $statut, 'page' => $page], fn($v) => $v !== ''))) ?>">Imprimer les factures de cette page (<?= count($invoices) ?>)</a></div>
  <?php endif; ?>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>N°</th><th>Abonné</th><th>Période</th><th>Catégorie</th><th>Montant</th><th>Payé</th><th>Solde</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($invoices as $f): ?>
          <tr>
            <td><?= h($f['numero']) ?></td>
            <td><?= h($f['code_consommateur'] . ' — ' . $f['nom_complet']) ?></td>
            <td><?= h(periodeLibelle($f['periode'])) ?></td>
            <td><?= h($f['categorie_nom']) ?></td>
            <td><?= money($f['tarif_applique']) ?><?php if ($f['nombre_unites'] > 1): ?><small class="text-secondary d-block"><?= (int)$f['nombre_unites'] ?> × <?= money($f['tarif_applique'] / $f['nombre_unites']) ?></small><?php endif; ?></td>
            <td><?= money($f['montant_paye']) ?></td>
            <td><?= money($f['tarif_applique'] - $f['montant_paye']) ?></td>
            <td><?= h($f['statut']) ?></td>
            <td><a class="btn btn-sm btn-outline-secondary" target="_blank" href="?imprimer=<?= (int)$f['id'] ?>">Imprimer</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php renderPager('factures', $page, $pages, $total, ['q' => $q, 'periode' => $periode, 'statut' => $statut]); ?>
</div>
