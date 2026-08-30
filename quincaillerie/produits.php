<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();

$titre_page = "Matériel disponible";

$categories = $pdo->query("SELECT * FROM categories WHERE supprime = 0 ORDER BY nom ASC")->fetchAll();

$filtreCategorie = $_GET['categorie'] ?? '';
$recherche = trim($_GET['q'] ?? '');

$sql = "SELECT p.*, c.nom AS categorie_nom FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id WHERE p.supprime = 0";
$params = [];
if ($filtreCategorie !== '') {
    $sql .= " AND p.categorie_id = ?";
    $params[] = $filtreCategorie;
}
if ($recherche !== '') {
    $sql .= " AND p.nom LIKE ?";
    $params[] = "%$recherche%";
}
$sql .= " ORDER BY p.nom ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="panel">
  <div class="panel-header panel-header--wrap">
    <h2><i class="bi bi-box-seam"></i> Matériel disponible</h2>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalProduit" onclick="ouvrirProduit()">
      <i class="bi bi-plus-lg"></i> Nouvel article
    </button>
  </div>

  <form method="GET" class="filter-bar">
    <select name="categorie" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="">Toutes les catégories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $filtreCategorie == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="q" class="form-control form-control-sm" placeholder="Rechercher un article..." value="<?= htmlspecialchars($recherche) ?>">
    <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
    <?php if ($filtreCategorie !== '' || $recherche !== ''): ?>
      <a href="produits.php" class="btn btn-sm btn-outline-secondary">Réinitialiser</a>
    <?php endif; ?>
  </form>

  <div class="product-grid">
    <?php foreach ($produits as $p): ?>
      <div class="product-card <?= $p['quantite'] <= $p['seuil_alerte'] ? 'product-card--alerte' : '' ?>" data-id="<?= $p['id'] ?>">
        <div class="product-photo">
          <?php if ($p['photo']): ?>
            <img src="<?= UPLOAD_URL . htmlspecialchars($p['photo']) ?>" alt="<?= htmlspecialchars($p['nom']) ?>">
          <?php else: ?>
            <i class="bi bi-image"></i>
          <?php endif; ?>
          <?php if ($p['quantite'] <= $p['seuil_alerte']): ?>
            <span class="badge text-bg-danger product-badge">Stock bas</span>
          <?php endif; ?>
        </div>
        <div class="product-body">
          <div class="product-cat"><?= htmlspecialchars($p['categorie_nom'] ?? 'Non classé') ?></div>
          <h3><?= htmlspecialchars($p['nom']) ?></h3>
          <div class="product-price"><?= number_format($p['prix_vente'], 0, ',', ' ') ?> F</div>
          <div class="stock-gauge">
            <div class="stock-gauge-bar" style="width: <?= min(100, ($p['seuil_alerte'] > 0 ? ($p['quantite'] / max($p['seuil_alerte']*3,1)) * 100 : 100)) ?>%"></div>
          </div>
          <div class="product-qty">Qté : <strong><?= $p['quantite'] ?></strong> (seuil : <?= $p['seuil_alerte'] ?>)</div>
        </div>
        <div class="product-actions">
          <button class="btn btn-sm btn-outline-secondary" onclick='ouvrirProduit(<?= json_encode($p, JSON_UNESCAPED_UNICODE) ?>)'>
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn btn-sm btn-outline-danger" onclick="supprimerProduit(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nom'])) ?>')">
            <i class="bi bi-trash3"></i>
          </button>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (empty($produits)): ?>
      <p class="text-muted">Aucun article trouvé.</p>
    <?php endif; ?>
  </div>
</div>

<!-- Modal Produit -->
<div class="modal fade" id="modalProduit" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form id="formProduit" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title" id="titreModalProduit">Nouvel article</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="prod_id">
          <div class="row g-3">
            <div class="col-md-7">
              <div class="mb-3">
                <label class="form-label">Nom de l'article</label>
                <input type="text" class="form-control" name="nom" id="prod_nom" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Catégorie</label>
                <select class="form-select" name="categorie_id" id="prod_categorie">
                  <option value="">— Non classé —</option>
                  <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" id="prod_description" rows="3"></textarea>
              </div>
              <div class="row g-2">
                <div class="col-6">
                  <label class="form-label">Prix d'achat (F)</label>
                  <input type="number" step="1" min="0" class="form-control" name="prix_achat" id="prod_prix_achat">
                </div>
                <div class="col-6">
                  <label class="form-label">Prix de vente (F)</label>
                  <input type="number" step="1" min="0" class="form-control" name="prix_vente" id="prod_prix_vente" required>
                </div>
                <div class="col-6">
                  <label class="form-label">Quantité en stock</label>
                  <input type="number" min="0" class="form-control" name="quantite" id="prod_quantite" required>
                </div>
                <div class="col-6">
                  <label class="form-label">Seuil d'alerte</label>
                  <input type="number" min="0" class="form-control" name="seuil_alerte" id="prod_seuil" value="5">
                </div>
              </div>
            </div>
            <div class="col-md-5">
              <label class="form-label">Photo de l'article</label>
              <div class="photo-drop" id="photoDrop">
                <img id="photoApercu" src="" alt="Aperçu" style="display:none;">
                <div id="photoPlaceholder"><i class="bi bi-camera"></i><span>Ajouter une photo</span></div>
              </div>
              <input type="file" class="form-control mt-2" name="photo" id="prod_photo" accept="image/*" onchange="previsualiserPhoto(event)">
              <div class="form-text">Formats acceptés : JPG, PNG. Optionnel.</div>
            </div>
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
function ouvrirProduit(p) {
  document.getElementById('formProduit').reset();
  document.getElementById('photoApercu').style.display = 'none';
  document.getElementById('photoPlaceholder').style.display = 'flex';
  if (p) {
    document.getElementById('titreModalProduit').textContent = 'Modifier l\'article';
    document.getElementById('prod_id').value = p.id;
    document.getElementById('prod_nom').value = p.nom;
    document.getElementById('prod_categorie').value = p.categorie_id || '';
    document.getElementById('prod_description').value = p.description || '';
    document.getElementById('prod_prix_achat').value = p.prix_achat;
    document.getElementById('prod_prix_vente').value = p.prix_vente;
    document.getElementById('prod_quantite').value = p.quantite;
    document.getElementById('prod_seuil').value = p.seuil_alerte;
    if (p.photo) {
      document.getElementById('photoApercu').src = 'uploads/' + p.photo;
      document.getElementById('photoApercu').style.display = 'block';
      document.getElementById('photoPlaceholder').style.display = 'none';
    }
  } else {
    document.getElementById('titreModalProduit').textContent = 'Nouvel article';
    document.getElementById('prod_id').value = '';
  }
}

function previsualiserPhoto(e) {
  const file = e.target.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = function(ev) {
    document.getElementById('photoApercu').src = ev.target.result;
    document.getElementById('photoApercu').style.display = 'block';
    document.getElementById('photoPlaceholder').style.display = 'none';
  };
  reader.readAsDataURL(file);
}

document.getElementById('formProduit').addEventListener('submit', async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  fd.append('action', document.getElementById('prod_id').value ? 'modifier' : 'ajouter');
  const res = await fetch('api/produits_action.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.succes) {
    afficherToast(data.message, 'success');
    setTimeout(() => location.reload(), 600);
  } else {
    afficherToast(data.message || 'Erreur', 'danger');
  }
});

async function supprimerProduit(id, nom) {
  if (!confirm(`Mettre "${nom}" à la corbeille ? Vous pourrez le restaurer pendant 1 an.`)) return;
  const fd = new FormData();
  fd.append('action', 'supprimer');
  fd.append('id', id);
  const res = await fetch('api/produits_action.php', { method: 'POST', body: fd });
  const data = await res.json();
  afficherToast(data.message, data.succes ? 'success' : 'danger');
  if (data.succes) setTimeout(() => location.reload(), 600);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
