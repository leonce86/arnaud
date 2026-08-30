<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();

$titre_page = "Catégories";

$categories = $pdo->query("
  SELECT c.*, (SELECT COUNT(*) FROM produits p WHERE p.categorie_id = c.id AND p.supprime = 0) AS nb_articles
  FROM categories c
  WHERE c.supprime = 0
  ORDER BY c.nom ASC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="panel">
  <div class="panel-header">
    <h2><i class="bi bi-tags"></i> Catégories d'articles</h2>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCategorie" onclick="ouvrirCategorie()">
      <i class="bi bi-plus-lg"></i> Nouvelle catégorie
    </button>
  </div>

  <div class="category-grid" id="grilleCategories">
    <?php foreach ($categories as $c): ?>
      <div class="category-card" data-id="<?= $c['id'] ?>">
        <div class="category-icon"><i class="bi <?= htmlspecialchars($c['icone'] ?: 'bi-tools') ?>"></i></div>
        <div class="category-body">
          <h3><?= htmlspecialchars($c['nom']) ?></h3>
          <p><?= htmlspecialchars($c['description'] ?: 'Aucune description') ?></p>
          <span class="badge text-bg-light border"><?= $c['nb_articles'] ?> article(s)</span>
        </div>
        <div class="category-actions">
          <button class="btn btn-sm btn-outline-secondary" title="Modifier"
            onclick='ouvrirCategorie(<?= json_encode($c, JSON_UNESCAPED_UNICODE) ?>)'>
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn btn-sm btn-outline-danger" title="Mettre à la corbeille"
            onclick="supprimerCategorie(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['nom'])) ?>')">
            <i class="bi bi-trash3"></i>
          </button>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (empty($categories)): ?>
      <p class="text-muted">Aucune catégorie. Créez-en une pour commencer.</p>
    <?php endif; ?>
  </div>
</div>

<!-- Modal Catégorie -->
<div class="modal fade" id="modalCategorie" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="formCategorie">
        <div class="modal-header">
          <h5 class="modal-title" id="titreModalCategorie">Nouvelle catégorie</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="cat_id">
          <div class="mb-3">
            <label class="form-label">Nom de la catégorie</label>
            <input type="text" class="form-control" name="nom" id="cat_nom" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea class="form-control" name="description" id="cat_description" rows="2"></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Icône (Bootstrap Icons)</label>
            <input type="text" class="form-control" name="icone" id="cat_icone" placeholder="bi-tools" value="bi-tools">
            <div class="form-text">Ex : bi-hammer, bi-plug, bi-droplet, bi-bricks...</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function ouvrirCategorie(c) {
  document.getElementById('formCategorie').reset();
  if (c) {
    document.getElementById('titreModalCategorie').textContent = 'Modifier la catégorie';
    document.getElementById('cat_id').value = c.id;
    document.getElementById('cat_nom').value = c.nom;
    document.getElementById('cat_description').value = c.description || '';
    document.getElementById('cat_icone').value = c.icone || 'bi-tools';
  } else {
    document.getElementById('titreModalCategorie').textContent = 'Nouvelle catégorie';
    document.getElementById('cat_id').value = '';
  }
}

document.getElementById('formCategorie').addEventListener('submit', async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  fd.append('action', document.getElementById('cat_id').value ? 'modifier' : 'ajouter');
  const res = await fetch('api/categories_action.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.succes) {
    afficherToast(data.message, 'success');
    setTimeout(() => location.reload(), 600);
  } else {
    afficherToast(data.message || 'Erreur', 'danger');
  }
});

async function supprimerCategorie(id, nom) {
  if (!confirm(`Mettre "${nom}" à la corbeille ? Les articles resteront visibles mais la catégorie sera retirée. Vous pourrez la restaurer pendant 1 an.`)) return;
  const fd = new FormData();
  fd.append('action', 'supprimer');
  fd.append('id', id);
  const res = await fetch('api/categories_action.php', { method: 'POST', body: fd });
  const data = await res.json();
  afficherToast(data.message, data.succes ? 'success' : 'danger');
  if (data.succes) setTimeout(() => location.reload(), 600);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
