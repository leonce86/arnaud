<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();
purgerCorbeille($pdo); // supprime définitivement ce qui dépasse 1 an

$titre_page = "Corbeille";

$categoriesSupprimees = $pdo->query("SELECT * FROM categories WHERE supprime = 1 ORDER BY date_suppression DESC")->fetchAll();
$produitsSupprimes = $pdo->query("SELECT p.*, c.nom AS categorie_nom FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id WHERE p.supprime = 1 ORDER BY p.date_suppression DESC")->fetchAll();

function joursRestants($dateSuppression) {
    $limite = strtotime($dateSuppression) + (365 * 86400);
    $reste = ceil(($limite - time()) / 86400);
    return max(0, $reste);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="alert alert-warning">
  <i class="bi bi-info-circle"></i>
  Les éléments de la corbeille sont conservés <strong>1 an</strong> avant leur suppression définitive et automatique. Vous pouvez les restaurer à tout moment durant cette période.
</div>

<div class="panel">
  <div class="panel-header">
    <h2><i class="bi bi-tags"></i> Catégories supprimées (<?= count($categoriesSupprimees) ?>)</h2>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead><tr><th>Nom</th><th>Supprimé le</th><th>Jours restants</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($categoriesSupprimees as $c): ?>
        <tr>
          <td><?= htmlspecialchars($c['nom']) ?></td>
          <td class="text-muted"><?= date('d/m/Y', strtotime($c['date_suppression'])) ?></td>
          <td><span class="badge text-bg-light border"><?= joursRestants($c['date_suppression']) ?> j</span></td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-success" onclick="restaurer('categorie', <?= $c['id'] ?>)"><i class="bi bi-arrow-counterclockwise"></i> Restaurer</button>
            <button class="btn btn-sm btn-outline-danger" onclick="supprimerDef('categorie', <?= $c['id'] ?>)"><i class="bi bi-trash3"></i></button>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($categoriesSupprimees)): ?>
        <tr><td colspan="4" class="text-center text-muted py-3">Corbeille vide.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel mt-3">
  <div class="panel-header">
    <h2><i class="bi bi-box-seam"></i> Articles supprimés (<?= count($produitsSupprimes) ?>)</h2>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead><tr><th>Nom</th><th>Catégorie</th><th>Supprimé le</th><th>Jours restants</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($produitsSupprimes as $p): ?>
        <tr>
          <td><?= htmlspecialchars($p['nom']) ?></td>
          <td class="text-muted"><?= htmlspecialchars($p['categorie_nom'] ?? '—') ?></td>
          <td class="text-muted"><?= date('d/m/Y', strtotime($p['date_suppression'])) ?></td>
          <td><span class="badge text-bg-light border"><?= joursRestants($p['date_suppression']) ?> j</span></td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-success" onclick="restaurer('produit', <?= $p['id'] ?>)"><i class="bi bi-arrow-counterclockwise"></i> Restaurer</button>
            <button class="btn btn-sm btn-outline-danger" onclick="supprimerDef('produit', <?= $p['id'] ?>)"><i class="bi bi-trash3"></i></button>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($produitsSupprimes)): ?>
        <tr><td colspan="5" class="text-center text-muted py-3">Corbeille vide.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
async function restaurer(type, id) {
  const endpoint = type === 'categorie' ? 'api/categories_action.php' : 'api/produits_action.php';
  const fd = new FormData();
  fd.append('action', 'restaurer');
  fd.append('id', id);
  const res = await fetch(endpoint, { method: 'POST', body: fd });
  const data = await res.json();
  afficherToast(data.message, data.succes ? 'success' : 'danger');
  if (data.succes) setTimeout(() => location.reload(), 600);
}

async function supprimerDef(type, id) {
  if (!confirm('Suppression définitive et irréversible. Continuer ?')) return;
  const endpoint = type === 'categorie' ? 'api/categories_action.php' : 'api/produits_action.php';
  const fd = new FormData();
  fd.append('action', 'supprimer_definitivement');
  fd.append('id', id);
  const res = await fetch(endpoint, { method: 'POST', body: fd });
  const data = await res.json();
  afficherToast(data.message, data.succes ? 'success' : 'danger');
  if (data.succes) setTimeout(() => location.reload(), 600);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
