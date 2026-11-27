<?php
declare(strict_types=1);

function logged(): bool { return isset($_SESSION['user']); }

/** Rôles disponibles : code => libellé. */
const ROLES = [
    'ADMIN'       => 'Administrateur',
    'SUPERVISEUR' => 'Superviseur',
    'FACTURIER'   => 'Facturier',
    'CAISSIER'    => 'Caissier',
    'TECHNICIEN'  => 'Technicien',
];

/** Pages visibles par rôle. */
const VIEW_ROLES = [
    'dashboard'     => ['ADMIN', 'SUPERVISEUR', 'FACTURIER', 'CAISSIER', 'TECHNICIEN'],
    'abonnes'       => ['ADMIN', 'SUPERVISEUR', 'FACTURIER', 'CAISSIER'],
    'categories'    => ['ADMIN', 'SUPERVISEUR', 'FACTURIER'],
    'factures'      => ['ADMIN', 'SUPERVISEUR', 'FACTURIER', 'CAISSIER'],
    'paiements'     => ['ADMIN', 'SUPERVISEUR', 'CAISSIER'],
    'interventions' => ['ADMIN', 'SUPERVISEUR', 'FACTURIER', 'TECHNICIEN'],
    'documentation' => ['ADMIN', 'SUPERVISEUR', 'FACTURIER', 'CAISSIER', 'TECHNICIEN'],
    'compte'        => ['ADMIN', 'SUPERVISEUR', 'FACTURIER', 'CAISSIER', 'TECHNICIEN'],
    'utilisateurs'  => ['ADMIN'],
    'maintenance'   => ['ADMIN'],
];

function userRole(): string { return (string)($_SESSION['user']['role'] ?? ''); }

function roleIn(array $roles): bool { return logged() && in_array(userRole(), $roles, true); }

function canView(string $view): bool { return roleIn(VIEW_ROLES[$view] ?? []); }

function isAdmin(): bool { return roleIn(['ADMIN']); }

function canTariff(): bool {
    return logged() && in_array($_SESSION['user']['role'], ['ADMIN', 'FACTURIER'], true);
}

function logAction(PDO $pdo, string $action, string $details = ''): void {
    $s = $pdo->prepare("INSERT INTO journal_activites(utilisateur_id,action,details) VALUES(?,?,?)");
    $s->execute([$_SESSION['user']['id'] ?? null, $action, $details]);
}

/** Crée le compte admin initial si la table utilisateurs est vide. */
function ensureDefaultAdmin(PDO $pdo): void {
    // Secours : un compte dont le mot de passe a été vidé dans phpMyAdmin reçoit le mot de passe initial.
    if ((int)$pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE password_hash=''")->fetchColumn() > 0) {
        $pdo->prepare("UPDATE utilisateurs SET password_hash=? WHERE password_hash=''")
            ->execute([password_hash('ChangeMe123!', PASSWORD_DEFAULT)]);
    }
    if ((int)$pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn() === 0) {
        $s = $pdo->prepare("INSERT INTO utilisateurs(nom,username,password_hash,role) VALUES(?,?,?,?)");
        $s->execute(['Administrateur', 'admin', password_hash('ChangeMe123!', PASSWORD_DEFAULT), 'ADMIN']);
    }
}

/** Tente une connexion ; retourne un message d'erreur (ou redirige en cas de succès). */
function attemptLogin(PDO $pdo): string {
    $s = $pdo->prepare("SELECT * FROM utilisateurs WHERE username=? AND actif=1");
    $s->execute([trim($_POST['username'] ?? '')]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'nom' => $u['nom'], 'username' => $u['username'], 'role' => $u['role']];
        logAction($pdo, 'CONNEXION', 'Connexion réussie');
        redirect('index.php');
    }
    return 'Identifiants incorrects.';
}

function logout(PDO $pdo): void {
    if (logged()) logAction($pdo, 'DECONNEXION');
    session_destroy();
    redirect('index.php');
}
