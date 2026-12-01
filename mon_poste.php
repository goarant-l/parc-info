<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

// Poste reconnu : on affiche directement sa fiche (c'est la seule que voit un élève).
$poste = poste_courant();
if ($poste !== null) {
    redirect('machine.php?id=' . (int) $poste['id']);
}

$pageTitle = 'Mon poste';
$active = 'mon_poste';
require __DIR__ . '/includes/header.php';
?>
<div class="empty">
  <h2>Votre poste n’est pas reconnu</h2>
  <p>Ce poste (adresse <code><?= e(client_ip()) ?></code>) ne figure pas dans l’inventaire.<br>
     Signalez-le à un professeur pour qu’il l’ajoute.</p>
  <?php if (has_level(NIVEAU_PROF)): ?>
    <a class="btn" href="machines.php">Voir toutes les machines</a>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
