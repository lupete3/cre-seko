<?php
declare(strict_types=1);

/** Nombre d'administrateurs actifs, hors l'utilisateur $exceptId. */
function otherActiveAdmins(PDO $pdo, int $exceptId): int {
    $s = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE role='ADMIN' AND actif=1 AND id<>?");
    $s->execute([$exceptId]);
    return (int)$s->fetchColumn();
}

function checkPassword(string $pw): void {
    if (mb_strlen($pw, 'UTF-8') < 8) throw new RuntimeException('Le mot de passe doit contenir au moins 8 caractères.');
}

function action_create_user(PDO $pdo): void {
    $nom  = trim($_POST['nom'] ?? '');
    $user = trim($_POST['username'] ?? '');
    $role = (string)($_POST['role'] ?? '');
    $pw   = (string)($_POST['password'] ?? '');
    if ($nom === '') throw new RuntimeException('Le nom complet est obligatoire.');
    if (!preg_match('~^[A-Za-z0-9._-]{3,30}$~', $user)) {
        throw new RuntimeException("L'identifiant doit avoir 3 à 30 caractères : lettres, chiffres, point, tiret ou souligné (sans espace).");
    }
    if (!isset(ROLES[$role])) throw new RuntimeException('Rôle invalide.');
    checkPassword($pw);
    $s = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE username=?");
    $s->execute([$user]);
    if ((int)$s->fetchColumn() > 0) throw new RuntimeException("L'identifiant « $user » existe déjà.");

    $s = $pdo->prepare("INSERT INTO utilisateurs(nom,username,password_hash,role,actif) VALUES(?,?,?,?,1)");
    $s->execute([$nom, $user, password_hash($pw, PASSWORD_DEFAULT), $role]);
    logAction($pdo, 'CREATION_UTILISATEUR', "$user ($role)");
    $_SESSION['flash'] = "Utilisateur « $user » créé.";
}

function action_update_user(PDO $pdo): void {
    $id   = (int)($_POST['id'] ?? 0);
    $nom  = trim($_POST['nom'] ?? '');
    $role = (string)($_POST['role'] ?? '');
    $actif = isset($_POST['actif']) ? 1 : 0;
    if ($nom === '') throw new RuntimeException('Le nom complet est obligatoire.');
    if (!isset(ROLES[$role])) throw new RuntimeException('Rôle invalide.');

    $s = $pdo->prepare("SELECT * FROM utilisateurs WHERE id=?");
    $s->execute([$id]);
    $u = $s->fetch();
    if (!$u) throw new RuntimeException('Utilisateur introuvable.');

    if ($id === (int)$_SESSION['user']['id'] && ($role !== $u['role'] || !$actif)) {
        throw new RuntimeException('Vous ne pouvez pas changer votre propre rôle ni désactiver votre propre compte.');
    }
    if ($u['role'] === 'ADMIN' && (int)$u['actif'] === 1 && ($role !== 'ADMIN' || !$actif) && otherActiveAdmins($pdo, $id) < 1) {
        throw new RuntimeException("Il doit rester au moins un administrateur actif.");
    }
    $s = $pdo->prepare("UPDATE utilisateurs SET nom=?, role=?, actif=? WHERE id=?");
    $s->execute([$nom, $role, $actif, $id]);
    logAction($pdo, 'MODIFICATION_UTILISATEUR', $u['username'] . " → $role, " . ($actif ? 'actif' : 'désactivé'));
    $_SESSION['flash'] = 'Utilisateur mis à jour.';
}

function action_reset_password(PDO $pdo): void {
    $id = (int)($_POST['id'] ?? 0);
    $pw = (string)($_POST['new_password'] ?? '');
    checkPassword($pw);
    $s = $pdo->prepare("SELECT username FROM utilisateurs WHERE id=?");
    $s->execute([$id]);
    $name = $s->fetchColumn();
    if ($name === false) throw new RuntimeException('Utilisateur introuvable.');
    $s = $pdo->prepare("UPDATE utilisateurs SET password_hash=? WHERE id=?");
    $s->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
    logAction($pdo, 'REINITIALISATION_MOT_DE_PASSE', (string)$name);
    $_SESSION['flash'] = "Mot de passe de « $name » réinitialisé.";
}

function action_change_password(PDO $pdo): void {
    $old = (string)($_POST['old_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $new2 = (string)($_POST['new_password2'] ?? '');
    $s = $pdo->prepare("SELECT password_hash FROM utilisateurs WHERE id=?");
    $s->execute([(int)$_SESSION['user']['id']]);
    $hash = $s->fetchColumn();
    if (!$hash || !password_verify($old, (string)$hash)) throw new RuntimeException('Le mot de passe actuel est incorrect.');
    if ($new !== $new2) throw new RuntimeException('Les deux nouveaux mots de passe ne sont pas identiques.');
    checkPassword($new);
    $s = $pdo->prepare("UPDATE utilisateurs SET password_hash=? WHERE id=?");
    $s->execute([password_hash($new, PASSWORD_DEFAULT), (int)$_SESSION['user']['id']]);
    logAction($pdo, 'CHANGEMENT_MOT_DE_PASSE', (string)$_SESSION['user']['username']);
    $_SESSION['flash'] = 'Votre mot de passe a été modifié.';
}
