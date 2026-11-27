<?php $e = $editing ?? null; $p = $prefill ?? null; $v = $e ?? $p; ?>
<div class="panel mb-4">
  <h5><?= $e ? 'Modifier l\'abonné ' . h($e['code_consommateur']) : ($p ? 'Ajouter un usage : ' . h($p['code']) : 'Enregistrer un abonné') ?></h5>
  <form method="post" class="row g-2">
    <input type="hidden" name="action" value="<?= $e ? 'update_subscriber' : 'subscriber' ?>">
    <div class="col-md-4">
      <?php if ($e): ?>
        <input type="hidden" name="code" value="<?= h($e['code_consommateur']) ?>">
        <input class="form-control" value="<?= h($e['code_consommateur']) ?>" disabled>
        <small class="text-secondary">Le code ne peut pas être modifié</small>
      <?php else: ?>
        <input class="form-control" name="code" placeholder="A/a1/0001A" value="<?= h($p['code'] ?? '') ?>" required>
        <small class="text-secondary">Code saisi manuellement : CABINE/AXE/ABONNÉ. Plusieurs usages : une lettre par usage (A/a1/0001A, A/a1/0001B…).</small>
      <?php endif; ?>
    </div>
    <div class="col-md-4"><input class="form-control" name="nom" placeholder="Nom complet" required value="<?= h($v['nom_complet'] ?? '') ?>"></div>
    <div class="col-md-4"><input class="form-control" name="telephone" placeholder="Téléphone" value="<?= h($v['telephone'] ?? '') ?>"></div>
    <div class="col-md-3"><input class="form-control" name="quartier" placeholder="Quartier" value="<?= h($v['quartier'] ?? '') ?>"></div>
    <div class="col-md-3"><input class="form-control" name="avenue" placeholder="Avenue" value="<?= h($v['avenue'] ?? '') ?>"></div>
    <div class="col-md-3">
      <select class="form-select" name="categorie" required>
        <option value="">Catégorie</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $e && (int)$e['categorie_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?> — <?= money($c['tarif_mensuel']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <input class="form-control" type="number" min="1" max="99" name="unites" value="<?= (int)($v['nombre_unites'] ?? 1) ?>" required>
      <small class="text-secondary">Maisons sur la même facture (1 = normal)</small>
    </div>
    <div class="col-md-2"><input class="form-control" type="date" name="date_abonnement" required value="<?= h($e['date_abonnement'] ?? date('Y-m-d')) ?>"></div>
    <div class="col-md-1"><button class="btn btn-primary w-100"><?= $e ? 'OK' : '+' ?></button></div>
    <?php if ($e): ?>
      <div class="col-12">
        <a href="?view=abonnes" class="btn btn-sm btn-outline-secondary">Annuler la modification</a>
        <small class="text-secondary ms-2">Un changement de catégorie s'applique aux prochaines factures.</small>
      </div>
    <?php endif; ?>
  </form>
</div>

<?php if ($e): $dd = $debt ?? null; $payee = $dd && (float)$dd['montant_paye'] > 0; ?>
<div class="panel mb-4">
  <h5>Dette antérieure de <?= h($e['code_consommateur']) ?></h5>
  <p class="text-secondary small mb-2">Anciens impayés repris à l'ouverture de l'application. Ce montant est encaissé comme une facture (menu Paiements) et apparaît sur la ligne « Dette antérieure » des factures suivantes.</p>
  <?php if ($dd): ?>
    <p class="mb-2">Dette actuelle : <strong><?= h(money($dd['tarif_applique'])) ?></strong> — déjà payé : <?= h(money($dd['montant_paye'])) ?> — solde : <strong><?= h(money($dd['tarif_applique'] - $dd['montant_paye'])) ?></strong></p>
  <?php else: ?>
    <p class="mb-2">Aucune dette antérieure enregistrée.</p>
  <?php endif; ?>
  <?php if ($payee): ?>
    <div class="small text-secondary">Cette dette a déjà été payée en partie : encaissez le solde dans le menu Paiements.</div>
  <?php else: ?>
  <form method="post" class="row g-2">
    <input type="hidden" name="action" value="set_debt">
    <input type="hidden" name="code" value="<?= h($e['code_consommateur']) ?>">
    <div class="col-md-4"><input class="form-control" name="dette" inputmode="numeric" placeholder="Montant en FC (0 pour retirer)" value="<?= $dd ? (int)$dd['tarif_applique'] : '' ?>" required></div>
    <div class="col-md-3"><button class="btn btn-primary">Enregistrer la dette</button></div>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if (isAdmin() && !$e): ?>
<div class="panel mb-4">
  <h5>Importer des abonnés (fichier CSV)</h5>
  <p class="text-secondary small">Colonnes, dans cet ordre : code ; nom ; téléphone ; quartier ; avenue ; catégorie (nom exact de la grille tarifaire) ; date d'abonnement ; nombre de maisons (facultatif, 1 par défaut) ; <strong>dette antérieure en FC</strong> (facultatif, 0 par défaut). Dans Excel : Fichier › Enregistrer sous › CSV. Les codes déjà existants sont ignorés. <a href="?modele_abonnes=1">Télécharger le modèle</a></p>
  <form method="post" enctype="multipart/form-data" class="row g-2" onsubmit="return confirm('Lancer l’importation ?')">
    <input type="hidden" name="action" value="import_subscribers">
    <div class="col-md-8"><input class="form-control" type="file" name="fichier" accept=".csv,.txt" required></div>
    <div class="col-md-4"><button class="btn btn-success w-100">Importer</button></div>
  </form>
</div>
<div class="panel mb-4">
  <h5>Importer des dettes antérieures (fichier CSV)</h5>
  <p class="text-secondary small">Pour des abonnés <strong>déjà enregistrés</strong> : deux colonnes, <code>code ; dette_anterieure</code> (montant en FC). Si un abonné a déjà une dette non payée, elle est remplacée par le nouveau montant ; 0 la retire. <a href="?modele_dettes=1">Télécharger le modèle</a></p>
  <form method="post" enctype="multipart/form-data" class="row g-2" onsubmit="return confirm('Importer ces dettes antérieures ?')">
    <input type="hidden" name="action" value="import_debts">
    <div class="col-md-8"><input class="form-control" type="file" name="fichier_dettes" accept=".csv,.txt" required></div>
    <div class="col-md-4"><button class="btn btn-success w-100">Importer les dettes</button></div>
  </form>
</div>
<?php endif; ?>

<div class="panel">
  <h5>Liste des abonnés</h5>
  <form method="get" class="row g-2 mb-3">
    <input type="hidden" name="view" value="abonnes">
    <div class="col-md-6"><input class="form-control" name="q" value="<?= h($q) ?>" placeholder="Rechercher : code, nom ou téléphone"></div>
    <div class="col-md-3">
      <select class="form-select" name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (['ACTIF', 'COUPE', 'RESILIE'] as $st): ?><option value="<?= $st ?>" <?= $statut === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3"><button class="btn btn-outline-primary w-100">Rechercher</button></div>
  </form>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>Code</th><th>Nom</th><th>Cabine/Axe</th><th>Catégorie</th><th>Maisons</th><th>Tarif mensuel</th><th>Statut</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($subscribers as $a): ?>
          <tr>
            <td><strong><?= h($a['code_consommateur']) ?></strong></td>
            <td><?= h($a['nom_complet']) ?></td>
            <td><?= h($a['cabine'] . ' / ' . $a['axe']) ?></td>
            <td><?= h($a['categorie']) ?></td>
            <td><?= (int)$a['nombre_unites'] ?></td>
            <td><?= money($a['tarif'] * $a['nombre_unites']) ?></td>
            <td><?= h($a['statut']) ?></td>
            <td class="text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="?view=abonnes&edit=<?= urlencode($a['code_consommateur']) ?>">Modifier</a>
              <a class="btn btn-sm btn-outline-success" href="?view=abonnes&usage=<?= urlencode($a['code_consommateur']) ?>">+ Usage</a>
              <?php if (isAdmin()): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('<?= $a['statut'] === 'RESILIE' ? 'Réactiver' : 'Résilier' ?> cet abonné ?')">
                  <input type="hidden" name="action" value="subscriber_status">
                  <input type="hidden" name="code" value="<?= h($a['code_consommateur']) ?>">
                  <input type="hidden" name="statut" value="<?= $a['statut'] === 'RESILIE' ? 'ACTIF' : 'RESILIE' ?>">
                  <button class="btn btn-sm btn-outline-secondary"><?= $a['statut'] === 'RESILIE' ? 'Réactiver' : 'Résilier' ?></button>
                </form>
                <form method="post" class="d-inline" onsubmit="return confirm('Supprimer définitivement cet abonné ?')">
                  <input type="hidden" name="action" value="delete_subscriber">
                  <input type="hidden" name="code" value="<?= h($a['code_consommateur']) ?>">
                  <button class="btn btn-sm btn-outline-danger">Supprimer</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php renderPager('abonnes', $page, $pages, $total, ['q' => $q, 'statut' => $statut]); ?>
</div>
