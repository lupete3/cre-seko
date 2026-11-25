<?php $me = (int)$_SESSION['user']['id']; ?>
<div class="panel mb-4">
  <h5>Nouvel utilisateur</h5>
  <form method="post" class="row g-2">
    <input type="hidden" name="action" value="create_user">
    <div class="col-md-3"><input class="form-control" name="nom" placeholder="Nom complet" required></div>
    <div class="col-md-2"><input class="form-control" name="username" placeholder="Identifiant" pattern="[A-Za-z0-9._-]{3,30}" title="3 à 30 caractères, sans espace" required autocomplete="off"></div>
    <div class="col-md-2">
      <select class="form-select" name="role" required>
        <?php foreach (ROLES as $code => $lib): ?><option value="<?= $code ?>" <?= $code === 'CAISSIER' ? 'selected' : '' ?>><?= h($lib) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3"><input class="form-control" type="password" name="password" placeholder="Mot de passe (8 caractères min.)" minlength="8" required autocomplete="new-password"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Créer</button></div>
  </form>
  <div class="small text-secondary mt-2">Que peut faire chaque rôle ? Voir le menu <a href="?view=documentation#roles">Documentation</a>, section « Utilisateurs et rôles ».</div>
</div>

<div class="panel mb-4">
  <h5>Utilisateurs (<?= count($users) ?>)</h5>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>Nom complet</th><th>Identifiant</th><th>Rôle</th><th>Actif</th><th></th><th>Nouveau mot de passe</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): $self = (int)$u['id'] === $me; $fid = 'u' . (int)$u['id']; ?>
        <tr class="<?= $u['actif'] ? '' : 'text-secondary' ?>">
          <td><input form="<?= $fid ?>" class="form-control form-control-sm" name="nom" value="<?= h($u['nom']) ?>" required></td>
          <td><?= h($u['username']) ?><?= $self ? ' <span class="badge bg-info text-dark">vous</span>' : '' ?></td>
          <td>
            <select form="<?= $fid ?>" class="form-select form-select-sm" name="role" <?= $self ? 'disabled' : '' ?>>
              <?php foreach (ROLES as $code => $lib): ?><option value="<?= $code ?>" <?= $u['role'] === $code ? 'selected' : '' ?>><?= h($lib) ?></option><?php endforeach; ?>
            </select>
            <?php if ($self): ?><input form="<?= $fid ?>" type="hidden" name="role" value="<?= h($u['role']) ?>"><?php endif; ?>
          </td>
          <td>
            <input form="<?= $fid ?>" type="checkbox" class="form-check-input" name="actif" value="1" <?= $u['actif'] ? 'checked' : '' ?> <?= $self ? 'disabled' : '' ?>>
            <?php if ($self): ?><input form="<?= $fid ?>" type="hidden" name="actif" value="1"><?php endif; ?>
          </td>
          <td>
            <form id="<?= $fid ?>" method="post"><input type="hidden" name="action" value="update_user"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-sm btn-outline-primary">Enregistrer</button></form>
          </td>
          <td>
            <form method="post" class="d-flex gap-1" onsubmit="return confirm('Réinitialiser le mot de passe de <?= h($u['username']) ?> ?')">
              <input type="hidden" name="action" value="reset_password"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <input class="form-control form-control-sm" type="password" name="new_password" placeholder="8 caractères min." minlength="8" required autocomplete="new-password">
              <button class="btn btn-sm btn-outline-secondary">Changer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="small text-secondary">Un utilisateur désactivé ne peut plus se connecter mais son historique est conservé : on ne supprime jamais un utilisateur.
    Vous ne pouvez pas changer votre propre rôle ni vous désactiver, et il doit toujours rester un administrateur actif.</div>
</div>

<div class="panel">
  <h5>Journal d'activités <span class="small text-secondary">(100 dernières actions)</span></h5>
  <div class="table-responsive">
    <table class="table table-sm">
      <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Détails</th></tr></thead>
      <tbody>
      <?php foreach ($journal as $j): ?>
        <tr><td class="text-nowrap"><?= h(date('d/m/Y H:i', strtotime((string)$j['created_at']))) ?></td><td><?= h($j['username'] ?? '—') ?></td><td><?= h($j['action']) ?></td><td><?= h($j['details']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
