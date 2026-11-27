<div class="panel mb-4">
  <h5>1. Sauvegarde de la base</h5>
  <p class="mb-2">Téléchargez une copie complète (abonnés, factures, paiements, utilisateurs…). Elle se restaure avec phpMyAdmin → base <code>cre_seko_db</code> → Importer.
    <strong>Faites-la avant tout effacement</strong> et conservez-la sur une clé USB.</p>
  <a class="btn btn-success" href="?sauvegarde=1">Télécharger la sauvegarde (.sql)</a>
</div>

<div class="panel mb-4">
  <h5>Données actuellement enregistrées</h5>
  <div class="row text-center g-2">
    <?php foreach (['abonnes' => 'Abonnés', 'factures' => 'Factures (dettes antérieures comprises)', 'paiements' => 'Paiements / reçus', 'interventions' => 'Coupures & remises', 'categories' => 'Catégories (grille)'] as $k => $lib): ?>
      <div class="col-md"><div class="fs-4 fw-bold"><?= number_format((int)$counts[$k], 0, ',', ' ') ?></div><div class="small text-secondary"><?= h($lib) ?></div></div>
    <?php endforeach; ?>
  </div>
</div>

<div class="panel mb-4" style="border:2px solid #dc3545">
  <h5 class="text-danger">2. Effacer définitivement les données (« data reset »)</h5>
  <p class="mb-2"><strong>Cette action est irréversible</strong> : sans sauvegarde, les données effacées ne peuvent pas être récupérées.
    Les <strong>utilisateurs</strong> (et leurs mots de passe) et le <strong>journal d'activités</strong> sont toujours conservés ; la numérotation (reçus, factures) repart de 1.</p>
  <form method="post" onsubmit="return confirm('DERNIÈRE CONFIRMATION : effacer définitivement les données choisies ?')">
    <input type="hidden" name="action" value="reset_data">
    <div class="mb-3">
      <label class="form-check d-block mb-2"><input class="form-check-input" type="radio" name="niveau" value="operations" required>
        <strong>Les opérations seulement</strong> : factures, dettes antérieures, paiements et reçus, coupures et remises. Les abonnés et la grille tarifaire restent.
        <span class="small text-secondary d-block ms-4">Utile pour recommencer la facturation après des essais. Les statuts Actif/Coupé des abonnés ne changent pas.</span></label>
      <label class="form-check d-block mb-2"><input class="form-check-input" type="radio" name="niveau" value="abonnes">
        <strong>Les opérations et les abonnés</strong>. La grille tarifaire reste.
        <span class="small text-secondary d-block ms-4">Utile pour réimporter la liste des abonnés (avec leurs dettes).</span></label>
      <label class="form-check d-block"><input class="form-check-input" type="radio" name="niveau" value="tout">
        <strong>Tout</strong> : opérations, abonnés et grille tarifaire (catégories).
        <span class="small text-secondary d-block ms-4">Remise à zéro complète : il ne reste que les utilisateurs.</span></label>
    </div>
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="sauvegarde_faite" value="1" id="sf" required>
      <label class="form-check-label" for="sf">J'ai téléchargé et conservé une sauvegarde.</label></div>
    <div class="row g-2 mb-3">
      <div class="col-md-4"><input class="form-control" name="confirmation" placeholder="Tapez EFFACER" autocomplete="off" required></div>
      <div class="col-md-4"><input class="form-control" type="password" name="password" placeholder="Votre mot de passe" autocomplete="current-password" required></div>
      <div class="col-md-4"><button class="btn btn-danger w-100">Effacer définitivement</button></div>
    </div>
  </form>
</div>
