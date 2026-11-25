<h4 class="mb-4">Vue d'ensemble</h4>
<div class="row g-3">
  <?php foreach (['Abonnés' => $stats['abonnes'], 'Actifs' => $stats['actifs'], 'Coupés' => $stats['coupes'], 'Factures' => $stats['factures']] as $label => $value): ?>
    <div class="col-6 col-xl-3">
      <div class="stat">
        <div class="text-secondary"><?= h($label) ?></div>
        <div class="display-6 fw-semibold"><?= $value ?></div>
      </div>
    </div>
  <?php endforeach; ?>
  <div class="col-md-6">
    <div class="stat"><div class="text-secondary">Total encaissé</div><div class="h2"><?= money($stats['encaisse']) ?></div></div>
  </div>
  <div class="col-md-6">
    <div class="stat"><div class="text-secondary">Solde des factures ouvertes</div><div class="h2"><?= money($stats['impayes']) ?></div></div>
  </div>
</div>
