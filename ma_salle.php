<?php
require __DIR__ . '/includes/bootstrap.php';
// « Suivre sa salle » : professeur (sa salle) et administrateur (toutes les salles).
require_level(NIVEAU_PROF);

$pdo = db();
$limite = salle_limite();

// Salles visibles : celle du professeur ; toutes pour l'admin (ou un professeur sans salle attribuée)
if ($limite !== null) {
    $stmt = $pdo->prepare('SELECT id, nom, description FROM salles WHERE id = ?');
    $stmt->execute([$limite]);
    $salles = $stmt->fetchAll();
} else {
    $salles = $pdo->query('SELECT id, nom, description FROM salles ORDER BY nom')->fetchAll();
}

$salle = null;
if ($salles) {
    $choix = (int) ($_GET['salle'] ?? 0);
    $salle = $salles[0];
    foreach ($salles as $s) {
        if ((int) $s['id'] === $choix) {
            $salle = $s;
        }
    }
}

$machines = [];
if ($salle !== null) {
    $stmt = $pdo->prepare(
        "SELECT m.id, m.nom, m.type, m.os, m.ip, m.statut,
                (SELECT COUNT(*) FROM signalements s
                  WHERE s.machine_id = m.id AND s.statut IN ('ouvert', 'valide')) AS pannes
           FROM machines m WHERE m.salle_id = ? ORDER BY m.nom"
    );
    $stmt->execute([(int) $salle['id']]);
    $machines = $stmt->fetchAll();
}

$parStatut = ['actif' => 0, 'panne' => 0, 'maintenance' => 0];
$pannesEnCours = 0;
foreach ($machines as $m) {
    $parStatut[$m['statut']] = ($parStatut[$m['statut']] ?? 0) + 1;
    $pannesEnCours += (int) $m['pannes'];
}

$pageTitle = has_level(NIVEAU_ADMIN) ? 'Salles' : 'Ma salle';
$active = 'ma_salle';
require __DIR__ . '/includes/header.php';
?>
<header class="page-head">
  <div>
    <h1><?= $salle !== null ? e($salle['nom']) : e($pageTitle) ?></h1>
    <p class="muted"><?= $salle !== null ? e($salle['description'] ?? 'Suivi des postes de la salle.') : 'Aucune salle enregistrée.' ?></p>
  </div>
  <?php if ($salle !== null && has_level(NIVEAU_PROF)): ?>
    <a class="btn primary" href="reservations.php"><?= icon('calendar') ?>Réserver du matériel</a>
  <?php endif; ?>
</header>

<?php if ($limite === null && !has_level(NIVEAU_ADMIN)): ?>
  <div class="note"><p>Aucune salle ne vous est attribuée : vous voyez toutes les salles. Un administrateur peut vous rattacher à la vôtre (page Utilisateurs).</p></div>
<?php endif; ?>

<?php if (count($salles) > 1): ?>
  <div class="chips">
    <?php foreach ($salles as $s): ?>
      <a class="chip <?= $salle !== null && (int) $s['id'] === (int) $salle['id'] ? 'on' : '' ?>" href="ma_salle.php?salle=<?= (int) $s['id'] ?>"><?= e($s['nom']) ?></a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($salle === null): ?>
  <div class="empty"><h2>Aucune salle</h2><p>Ajoutez une salle dans la base de données pour commencer le suivi.</p></div>
<?php else: ?>
  <section class="stats">
    <div class="stat"><span>Postes</span><strong><?= count($machines) ?></strong></div>
    <div class="stat"><span>En service</span><strong><?= $parStatut['actif'] ?></strong></div>
    <div class="stat"><span>En panne</span><strong class="bad-text"><?= $parStatut['panne'] ?></strong></div>
    <div class="stat"><span>En maintenance</span><strong class="warn-text"><?= $parStatut['maintenance'] ?></strong></div>
    <div class="stat"><span>Pannes en cours</span><strong class="warn-text"><?= $pannesEnCours ?></strong></div>
  </section>

  <?php if (!$machines): ?>
    <div class="empty"><h2>Aucun poste dans cette salle</h2><p>Ajoutez une machine depuis la page Machines.</p></div>
  <?php else: ?>
    <div class="card flush">
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>Poste</th><th>Type</th><th>Système</th><th>Adresse IP</th><th>État</th><th class="num">Pannes</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($machines as $m): ?>
              <tr>
                <td><a class="strong" href="machine.php?id=<?= (int) $m['id'] ?>"><?= e($m['nom']) ?></a></td>
                <td><?= val($m['type']) ?></td>
                <td><?= val($m['os']) ?></td>
                <td><code><?= val($m['ip']) ?></code></td>
                <td><?= badge_statut_machine($m['statut']) ?></td>
                <td class="num"><?= (int) $m['pannes'] > 0 ? '<span class="badge warn">' . (int) $m['pannes'] . ' en cours</span>' : '<span class="muted">—</span>' ?></td>
                <td class="num"><a class="link" href="machine.php?id=<?= (int) $m['id'] ?>#signalements">Détail</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
