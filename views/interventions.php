<?php
$canOrder = roleIn(['ADMIN', 'SUPERVISEUR', 'FACTURIER']);
$canExec  = roleIn(['ADMIN', 'SUPERVISEUR', 'TECHNICIEN']);
$badge = ['EN_ATTENTE' => 'warning text-dark', 'EXECUTEE' => 'success', 'ANNULEE' => 'secondary'];
$libStatut = ['EN_ATTENTE' => 'En attente', 'EXECUTEE' => 'Exécuté', 'ANNULEE' => 'Annulé'];
?>
<div class="panel mb-4">
  <h5>Comment fonctionne une coupure ou une remise du courant ?</h5>
  <ol class="mb-2">
    <li><strong>Créer l'ordre</strong> (bouton ci-dessous) : c'est la <em>décision</em> écrite de couper ou de remettre le courant. L'ordre est enregistré avec la date, le motif et le technicien désigné.
      <strong>À ce stade, rien ne change chez l'abonné</strong> : il reste Actif (ou Coupé).</li>
    <li><strong>Le technicien exécute l'ordre sur le terrain</strong> (il coupe ou rétablit réellement le courant).</li>
    <li><strong>Confirmer</strong> (bouton vert dans le tableau, avec une note de terrain) : l'ordre passe à « Exécuté » et <strong>c'est seulement maintenant</strong> que le statut de l'abonné change :
      coupure → <span class="badge bg-danger">Coupé</span>, remise → <span class="badge bg-success">Actif</span>.</li>
  </ol>
  <div class="small text-secondary">Un ordre créé par erreur, ou devenu inutile (l'abonné a payé), s'annule avec « Annuler » tant qu'il est en attente.
    Une coupure n'est possible que pour un abonné Actif, une remise que pour un abonné Coupé, et un seul ordre à la fois par abonné.</div>
</div>

<?php if ($canOrder): ?>
<div class="panel mb-4">
  <h5>Créer un ordre d'intervention</h5>
  <form method="post" class="row g-2">
    <input type="hidden" name="action" value="intervention">
    <div class="col-md-3">
      <label class="form-label small mb-1">Type d'ordre</label>
      <select class="form-select" name="type">
        <option value="COUPURE" <?= $pre['type'] === 'COUPURE' ? 'selected' : '' ?>>Coupure du courant</option>
        <option value="REMISE" <?= $pre['type'] === 'REMISE' ? 'selected' : '' ?>>Remise du courant</option>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small mb-1">Code consommateur</label>
      <input class="form-control" name="code" value="<?= h($pre['code']) ?>" placeholder="A/a1/0001" required>
    </div>
    <div class="col-md-3">
      <label class="form-label small mb-1">Technicien désigné</label>
      <input class="form-control" name="technicien" list="liste-techniciens" placeholder="Nom du technicien">
      <datalist id="liste-techniciens"><?php foreach ($techniciens as $t): ?><option value="<?= h($t) ?>"><?php endforeach; ?></datalist>
    </div>
    <div class="col-md-3">
      <label class="form-label small mb-1">Motif</label>
      <input class="form-control" name="motif" value="<?= $pre['code'] !== '' ? h($pre['type'] === 'COUPURE' ? 'Factures impayées' : 'Factures soldées') : '' ?>" placeholder="Ex. 2 mois impayés" required>
    </div>
    <div class="col-12"><button class="btn btn-primary">Créer l'ordre</button>
      <span class="small text-secondary ms-2">Le statut de l'abonné ne change qu'à la confirmation du terrain.</span></div>
  </form>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="panel h-100">
      <h5>Abonnés en retard de paiement <span class="small text-secondary">(candidats à la coupure)</span></h5>
      <form method="get" class="d-flex align-items-center gap-2 mb-2 small">
        <input type="hidden" name="view" value="interventions">
        Au moins
        <select class="form-select form-select-sm w-auto" name="min" onchange="this.form.submit()">
          <?php foreach ([1, 2, 3, 4, 6] as $m): ?><option value="<?= $m ?>" <?= $min === $m ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?>
        </select>
        facture(s) ouverte(s)
      </form>
      <?php if (!$retards): ?><p class="text-secondary mb-0">Aucun abonné actif ne correspond.</p><?php else: ?>
      <div class="table-responsive"><table class="table table-sm">
        <thead><tr><th>Abonné</th><th>Factures</th><th>Depuis</th><th>Solde</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($retards as $r): ?>
          <tr>
            <td><?= h($r['code_consommateur']) ?><div class="small text-secondary"><?= h($r['nom_complet']) ?></div></td>
            <td><?= (int)$r['nb'] ?></td>
            <td><?= h($r['depuis'] ?? '—') ?><?= !empty($r['avec_report']) ? ' <span class="badge bg-secondary">+ dette antérieure</span>' : '' ?></td>
            <td><?= h(money($r['solde'])) ?></td>
            <td><a class="btn btn-sm btn-outline-danger" href="?view=interventions&type=COUPURE&code=<?= urlencode($r['code_consommateur']) ?>">Préparer la coupure</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="panel h-100">
      <h5>Abonnés coupés qui ont soldé <span class="small text-secondary">(candidats à la remise)</span></h5>
      <?php if (!$soldes): ?><p class="text-secondary mb-0">Aucun abonné coupé sans facture ouverte.</p><?php else: ?>
      <div class="table-responsive"><table class="table table-sm"><tbody>
        <?php foreach ($soldes as $r): ?>
          <tr>
            <td><?= h($r['code_consommateur']) ?><div class="small text-secondary"><?= h($r['nom_complet']) ?></div></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-success" href="?view=interventions&type=REMISE&code=<?= urlencode($r['code_consommateur']) ?>">Préparer la remise</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody></table></div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="panel">
  <h5>Suivi des interventions physiques</h5>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>Type</th><th>Abonné</th><th>Motif</th><th>Technicien</th><th>Ordre du</th><th>Statut</th><th>Confirmation du terrain</th></tr></thead>
      <tbody>
        <?php foreach ($interventions as $i): ?>
          <tr>
            <td><?= $i['type'] === 'COUPURE' ? 'Coupure' : 'Remise' ?></td>
            <td><?= h($i['code_consommateur'] . ' — ' . $i['nom_complet']) ?></td>
            <td><?= h($i['motif']) ?></td>
            <td><?= h($i['technicien']) ?></td>
            <td><?= h(date('d/m/Y H:i', strtotime((string)$i['ordre_date']))) ?></td>
            <td><span class="badge bg-<?= $badge[$i['statut']] ?? 'secondary' ?>"><?= h($libStatut[$i['statut']] ?? $i['statut']) ?></span></td>
            <td>
              <?php if ($i['statut'] === 'EN_ATTENTE'): ?>
                <?php if ($canExec): ?>
                <form method="post" class="d-flex gap-1 mb-1">
                  <input type="hidden" name="action" value="execute_intervention">
                  <input type="hidden" name="id" value="<?= $i['id'] ?>">
                  <input class="form-control form-control-sm" name="observation" placeholder="Note du terrain">
                  <button class="btn btn-sm btn-success" onclick="return confirm('Confirmer que le courant a été réellement <?= $i['type'] === 'COUPURE' ? 'coupé' : 'remis' ?> ?')">Confirmer</button>
                </form>
                <?php endif; ?>
                <?php if ($canOrder): ?>
                <form method="post" onsubmit="return confirm('Annuler cet ordre ?')">
                  <input type="hidden" name="action" value="cancel_intervention">
                  <input type="hidden" name="id" value="<?= $i['id'] ?>">
                  <button class="btn btn-sm btn-link text-danger p-0">Annuler l'ordre</button>
                </form>
                <?php endif; ?>
              <?php else: ?>
                <?= $i['execution_date'] ? h(date('d/m/Y H:i', strtotime((string)$i['execution_date']))) : '' ?>
                <?php if ($i['observation']): ?><div class="small text-secondary"><?= h($i['observation']) ?></div><?php endif; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
