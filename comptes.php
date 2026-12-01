<?php
require __DIR__ . '/includes/bootstrap.php';
require_level(NIVEAU_ADMIN);

/**
 * Page « Utilisateurs » (administrateur).
 * Les comptes ne se saisissent PAS ici : ils viennent de l'Active Directory et apparaissent à leur
 * 1re connexion. L'admin peut seulement : attribuer une salle à un professeur, bloquer / débloquer l'accès.
 */
$pdo = db();
$me = current_user();
$modeAd = (config()['auth_mode'] ?? 'local') === 'ldap';

$salles = $pdo->query('SELECT id, nom FROM salles ORDER BY nom')->fetchAll();
$salleIds = array_map(fn($s) => (string) $s['id'], $salles);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $targetId = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare('SELECT * FROM utilisateurs WHERE id = ?');
    $stmt->execute([$targetId]);
    $target = $stmt->fetch();
    $nomCible = $target ? trim($target['prenom'] . ' ' . $target['nom']) : '';

    if (!$target) {
        flash('error', 'Utilisateur introuvable.');
    } elseif ($action === 'basculer') {
        if ($targetId === $me['id']) {
            flash('error', 'Vous ne pouvez pas bloquer votre propre compte.');
        } else {
            $pdo->prepare('UPDATE utilisateurs SET actif = ? WHERE id = ?')->execute([$target['actif'] ? 0 : 1, $targetId]);
            flash('success', 'Accès de ' . $nomCible . ($target['actif'] ? ' bloqué.' : ' rétabli.'));
        }
    } elseif ($action === 'salle') {
        $salle = (string) ($_POST['salle_id'] ?? '');
        if ($salle !== '' && !in_array($salle, $salleIds, true)) {
            flash('error', 'Salle invalide.');
        } else {
            $pdo->prepare('UPDATE utilisateurs SET salle_id = ? WHERE id = ?')->execute([$salle === '' ? null : (int) $salle, $targetId]);
            flash('success', 'Salle de ' . $nomCible . ' mise à jour.');
        }
    }
    redirect('comptes.php');
}

$tous = $pdo->query(
    'SELECT u.*, s.nom AS salle FROM utilisateurs u LEFT JOIN salles s ON s.id = u.salle_id ORDER BY u.niveau DESC, u.nom, u.prenom, u.login'
)->fetchAll();
$compte = [1 => 0, 2 => 0, 3 => 0];
foreach ($tous as $u) { $compte[(int) $u['niveau']]++; }
$filtre = (int) ($_GET['niveau'] ?? 0);               // 0 = tous
if (!isset($compte[$filtre])) { $filtre = 0; }
$users = $filtre ? array_values(array_filter($tous, fn($u) => (int) $u['niveau'] === $filtre)) : $tous;

$pageTitle = 'Utilisateurs';
$active = 'comptes';
require __DIR__ . '/includes/header.php';
?>
<header class="page-head">
  <div>
    <h1>Utilisateurs</h1>
    <p class="muted"><?= count($tous) ?> compte<?= count($tous) > 1 ? 's' : '' ?> connu<?= count($tous) > 1 ? 's' : '' ?> de l’application.</p>
  </div>
</header>

<div class="note">
  <?php if ($modeAd): ?>
    <p><strong>Comptes gérés par l’Active Directory</strong> (domaine <code><?= e(config()['ad']['domain']) ?></code>).</p>
    <p>Un utilisateur apparaît ici à sa première connexion. Son niveau dépend de son groupe AD :
      <?php foreach ([3 => 'admin', 2 => 'prof', 1 => 'eleve'] as $n => $cle): ?>
        <code><?= e(config()['ad']['groupes'][$cle]) ?></code> = niveau <?= $n ?><?= $n > 1 ? ',' : '.' ?>
      <?php endforeach; ?>
    </p>
    <p>Pour créer, modifier ou supprimer un compte, ou changer son niveau : utilisez l’AD (« Utilisateurs et ordinateurs Active Directory »).</p>
  <?php else: ?>
    <p><strong>Mode local (démonstration)</strong> : ces comptes sont stockés dans la base, sans Active Directory.</p>
    <p>En production, passez <code>auth_mode</code> à <code>'ldap'</code> dans <code>config/config.php</code> : les comptes viendront alors du domaine.</p>
  <?php endif; ?>
</div>

<div class="chips">
  <?php foreach ([0 => ['Tous', count($tous)], 1 => ['Élèves', $compte[1]], 2 => ['Professeurs', $compte[2]], 3 => ['Admin', $compte[3]]] as $n => [$lib, $nb]): ?>
    <a class="chip <?= $filtre === $n ? 'on' : '' ?>" href="comptes.php<?= $n ? '?niveau=' . $n : '' ?>"><?= $lib ?> <span class="count"><?= $nb ?></span></a>
  <?php endforeach; ?>
</div>

<div class="card flush">
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Utilisateur</th><th>Identifiant</th><th>Niveau</th><th>Source</th><th>Salle suivie</th><th>Dernière connexion</th><th>Accès</th></tr></thead>
      <tbody>
        <?php if (!$users): ?>
          <tr><td colspan="7" class="muted pad">Aucun utilisateur ne s’est encore connecté.</td></tr>
        <?php endif; ?>
        <?php foreach ($users as $u): $isMe = (int) $u['id'] === $me['id']; ?>
          <tr class="<?= $u['actif'] ? '' : 'off' ?>">
            <td class="strong"><?= e(trim($u['prenom'] . ' ' . $u['nom'])) ?><?= $isMe ? ' <small class="muted">(vous)</small>' : '' ?><?= $u['actif'] ? '' : ' <span class="badge bad"><i></i>Bloqué</span>' ?></td>
            <td><code><?= e($u['login']) ?></code></td>
            <td><?= badge_niveau((int) $u['niveau']) ?></td>
            <td><span class="badge neutral"><?= $u['source'] === 'ad' ? 'Active Directory' : 'Local (démo)' ?></span></td>
            <td>
              <?php if ((int) $u['niveau'] === NIVEAU_PROF): ?>
                <form class="inline" method="post" action="comptes.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="salle">
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <select name="salle_id" class="mini" aria-label="Salle de <?= e($u['prenom']) ?>">
                    <option value="">Aucune (toutes)</option>
                    <?php foreach ($salles as $s): ?>
                      <option value="<?= (int) $s['id'] ?>" <?= (string) $u['salle_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['nom']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn small ghost" type="submit">OK</button>
                </form>
              <?php else: ?>
                <span class="muted">—</span>
              <?php endif; ?>
            </td>
            <td class="nowrap"><?= e(fdate($u['derniere_connexion'], true)) ?></td>
            <td class="nowrap">
              <?php if (!$isMe): ?>
                <form class="inline" method="post" action="comptes.php" <?= $u['actif'] ? 'data-confirm="Bloquer l’accès de ' . e(trim($u['prenom'] . ' ' . $u['nom'])) . ' à l’application ?"' : '' ?>>
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="basculer">
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <button class="btn small <?= $u['actif'] ? 'danger' : '' ?>" type="submit"><?= $u['actif'] ? 'Bloquer' : 'Rétablir' ?></button>
                </form>
              <?php else: ?>
                <span class="muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
