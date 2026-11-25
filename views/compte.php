<div class="panel" style="max-width:520px">
  <h5>Mon compte</h5>
  <p class="mb-3"><strong><?= h($_SESSION['user']['nom']) ?></strong><br>
    <span class="text-secondary">Identifiant : <?= h($_SESSION['user']['username']) ?> · Rôle : <?= h(ROLES[$_SESSION['user']['role']] ?? $_SESSION['user']['role']) ?></span></p>
  <h6>Changer mon mot de passe</h6>
  <form method="post" class="row g-2">
    <input type="hidden" name="action" value="change_password">
    <div class="col-12"><input class="form-control" type="password" name="old_password" placeholder="Mot de passe actuel" required autocomplete="current-password"></div>
    <div class="col-12"><input class="form-control" type="password" name="new_password" placeholder="Nouveau mot de passe (8 caractères min.)" minlength="8" required autocomplete="new-password"></div>
    <div class="col-12"><input class="form-control" type="password" name="new_password2" placeholder="Répétez le nouveau mot de passe" minlength="8" required autocomplete="new-password"></div>
    <div class="col-12"><button class="btn btn-primary">Enregistrer le nouveau mot de passe</button></div>
  </form>
</div>
