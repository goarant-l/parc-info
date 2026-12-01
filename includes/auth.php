<?php
/**
 * Authentification et gestion des droits (niveaux 1 à 3).
 *
 *  Niveau 1 - Élève          : consulte SON poste uniquement et signale une panne
 *  Niveau 2 - Professeur     : + parc complet, ajout / modification de machines, signalements, réservations
 *  Niveau 3 - Administrateur : + suppression de machines, gestion des utilisateurs
 *
 * Deux modes (config.php, 'auth_mode') :
 *  - 'ldap'  : le compte vient de l'Active Directory, le niveau des groupes AD ;
 *              la ligne de la table utilisateurs est créée / mise à jour à chaque connexion (sans mot de passe).
 *  - 'local' : comptes de démonstration (mot de passe haché dans la table), pour développer sans AD.
 */
const NIVEAU_ELEVE = 1;
const NIVEAU_PROF = 2;
const NIVEAU_ADMIN = 3;

const MSG_IDENTIFIANTS = 'Identifiant ou mot de passe incorrect.';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function has_level(int $niveau): bool
{
    $user = current_user();
    return $user !== null && (int) $user['niveau'] >= $niveau;
}

/** Niveau (0 à 3) déduit des groupes AD de l'utilisateur ; 0 = aucun groupe BTSInventory. */
function niveau_depuis_groupes(array $groupes): int
{
    $map = config()['ad']['groupes'];
    $groupes = array_map('strtolower', $groupes);
    foreach ([NIVEAU_ADMIN => 'admin', NIVEAU_PROF => 'prof', NIVEAU_ELEVE => 'eleve'] as $niveau => $cle) {
        if (isset($map[$cle]) && in_array(strtolower($map[$cle]), $groupes, true)) {
            return $niveau;
        }
    }
    return 0;
}

/** Tente une connexion. Retourne null en cas de succès, sinon le message d'erreur à afficher. */
function login_attempt(string $login, string $password): ?string
{
    $pdo = db();
    $login = strtolower(trim($login));

    if ((config()['auth_mode'] ?? 'local') === 'ldap') {
        try {
            $info = ad_authenticate($login, $password);
        } catch (Throwable $e) {
            error_log('[BTSInventory/AD] ' . $e->getMessage());
            return 'L’Active Directory est injoignable. Réessayez dans un instant ou contactez l’administrateur.';
        }
        if ($info === null) {
            return MSG_IDENTIFIANTS;
        }
        $niveau = niveau_depuis_groupes($info['groupes']);
        if ($niveau === 0) {
            return 'Votre compte du domaine n’a pas accès à BTSInventory (aucun groupe BTSInventory).';
        }

        $stmt = $pdo->prepare('SELECT * FROM utilisateurs WHERE login = ?');
        $stmt->execute([$info['login']]);
        $user = $stmt->fetch();

        if ($user) {
            if (!(int) $user['actif']) {
                return 'Votre accès a été bloqué par un administrateur.';
            }
            // L'AD fait foi : nom, prénom et niveau sont rafraîchis à chaque connexion
            $pdo->prepare("UPDATE utilisateurs SET nom = ?, prenom = ?, niveau = ?, source = 'ad', mot_de_passe = NULL WHERE id = ?")
                ->execute([$info['nom'], $info['prenom'] !== '' ? $info['prenom'] : $info['login'], $niveau, $user['id']]);
            $user['nom'] = $info['nom'];
            $user['prenom'] = $info['prenom'] !== '' ? $info['prenom'] : $info['login'];
            $user['niveau'] = $niveau;
        } else {
            $pdo->prepare("INSERT INTO utilisateurs (login, nom, prenom, mot_de_passe, niveau, source, salle_id, actif) VALUES (?, ?, ?, NULL, ?, 'ad', NULL, 1)")
                ->execute([$info['login'], $info['nom'], $info['prenom'] !== '' ? $info['prenom'] : $info['login'], $niveau]);
            $stmt = $pdo->prepare('SELECT * FROM utilisateurs WHERE id = ?');
            $stmt->execute([(int) $pdo->lastInsertId()]);
            $user = $stmt->fetch();
        }
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE login = ? AND source = 'local' AND actif = 1");
        $stmt->execute([$login]);
        $user = $stmt->fetch();
        if (!$user || $user['mot_de_passe'] === null || !password_verify($password, $user['mot_de_passe'])) {
            return MSG_IDENTIFIANTS;
        }
    }

    session_regenerate_id(true); // évite la fixation de session
    $_SESSION['user'] = [
        'id'       => (int) $user['id'],
        'login'    => $user['login'],
        'nom'      => $user['nom'],
        'prenom'   => $user['prenom'],
        'niveau'   => (int) $user['niveau'],
        'salle_id' => $user['salle_id'] !== null ? (int) $user['salle_id'] : null,
    ];
    $pdo->prepare('UPDATE utilisateurs SET derniere_connexion = ? WHERE id = ?')
        ->execute([date('Y-m-d H:i:s'), $user['id']]);
    return null;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(): void
{
    $user = current_user();
    if ($user === null) {
        redirect('login.php');
    }

    // À chaque page : le compte doit toujours exister et ne pas être bloqué, et son niveau / sa salle
    // sont relus dans la base (un blocage ou un changement de salle par l'admin s'applique tout de suite).
    $stmt = db()->prepare('SELECT niveau, salle_id, actif FROM utilisateurs WHERE id = ?');
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch();
    if (!$row || !(int) $row['actif']) {
        unset($_SESSION['user']);
        session_regenerate_id(true);   // on garde la session pour pouvoir afficher le message sur la page de connexion
        flash('error', 'Votre accès à l’application a été bloqué ou supprimé.');
        redirect('login.php');
    }
    $_SESSION['user']['niveau'] = (int) $row['niveau'];
    $_SESSION['user']['salle_id'] = $row['salle_id'] !== null ? (int) $row['salle_id'] : null;
}

/**
 * Salle à laquelle l'utilisateur est limité : un professeur rattaché à une salle ne voit que les machines de cette salle.
 * null = pas de limite (administrateur, ou professeur sans salle attribuée).
 */
function salle_limite(): ?int
{
    $user = current_user();
    if ($user !== null && (int) $user['niveau'] === NIVEAU_PROF && $user['salle_id'] !== null) {
        return (int) $user['salle_id'];
    }
    return null;
}

function require_level(int $niveau): void
{
    require_login();
    if (!has_level($niveau)) {
        forbidden();
    }
}

function forbidden(?string $message = null): void
{
    http_response_code(403);
    $pageTitle = 'Accès refusé';
    $active = '';
    require __DIR__ . '/header.php';
    $message = $message ?? 'Votre niveau d’accès (' . (NIVEAUX[current_user()['niveau']] ?? '?') . ') ne permet pas d’effectuer cette action.';
    echo '<div class="empty"><h2>Accès refusé</h2><p>' . e($message) . '</p>'
        . '<a class="btn" href="index.php">Retour à l’accueil</a></div>';
    require __DIR__ . '/footer.php';
    exit;
}
