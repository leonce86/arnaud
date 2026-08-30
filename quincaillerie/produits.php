<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();

$titre_page = "Matériel disponible";

$categories = $pdo->query("SELECT * FROM categories WHERE supprime = 0 ORDER BY nom ASC")->fetchAll();

$filtreCategorie = $_GET['categorie'] ?? '';
$recherche       = trim($_GET['q'] ?? '');

$sql    = "SELECT p.*, c.nom AS categorie_nom
             FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
            WHERE p.supprime = 0";
$params = [];

if ($filtreCategorie !== '') {
    $sql .= " AND p.categorie_id = ?";
    $params[] = (int)$filtreCategorie;
}
if ($recherche !== '') {
    // Les caractères % et _ sont neutralisés : sans cela, une recherche
    // « % » renvoyait tout le catalogue au lieu du texte cherché.
    $sql .= " AND p.nom LIKE ? ESCAPE '!'";
    $params[] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $recherche) . '%';
}
$sql .= " ORDER BY p.nom ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="panel">
  <div class="panel-header panel-header--wrap">
    <h2><i class="bi bi-box-seam"></i> Matériel disponible <span class="badge text-bg-light border ms-1"><?= count($produits) ?></span></h2>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalProduit" onclick="ouvrirProduit(null)">
      <i class="bi bi-plus-lg"></i> Nouvel article
    </button>
  </div>

  <form method="GET" class="filter-bar">
    <select name="categorie" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="">Toutes les catégories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= (string)$filtreCategorie === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="search" name="q" class="form-control form-control-sm" placeholder="Rechercher un article..." value="<?= e($recherche) ?>">
    <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
    <?php if ($filtreCategorie !== '' || $recherche !== ''): ?>
      <a href="produits.php" class="btn btn-sm btn-outline-secondary">Réinitialiser</a>
    <?php endif; ?>
  </form>

  <div class="product-grid">
    <?php foreach ($produits as $p):
      $enAlerte = (int)$p['quantite'] <= (int)$p['seuil_alerte'];
      // Jauge remplie par rapport à trois fois le seuil d'alerte.
      $plafond  = max((int)$p['seuil_alerte'] * 3, 1);
      $remplie  = min(100, ((int)$p['quantite'] / $plafond) * 100);
      $classeJauge = (int)$p['quantite'] === 0 ? ' stock-gauge-bar--vide' : ($enAlerte ? ' stock-gauge-bar--bas' : '');
    ?>
      <div class="product-card<?= $enAlerte ? ' product-card--alerte' : '' ?>">
        <div class="product-photo">
          <?php if ($p['photo']): ?>
            <img src="<?= e(UPLOAD_URL . $p['photo']) ?>" alt="<?= e($p['nom']) ?>" loading="lazy">
          <?php else: ?>
            <i class="bi bi-image"></i>
          <?php endif; ?>
          <?php if ($enAlerte): ?>
            <span class="badge text-bg-danger product-badge">Stock bas</span>
          <?php endif; ?>
        </div>
        <div class="product-body">
          <div class="product-cat"><?= e($p['categorie_nom'] ?? 'Non classé') ?></div>
          <h3><?= e($p['nom']) ?></h3>
          <div class="product-price"><?= montant($p['prix_vente']) ?></div>
          <div class="stock-gauge">
            <div class="stock-gauge-bar<?= $classeJauge ?>" style="width: <?= round($remplie) ?>%"></div>
          </div>
          <div class="product-qty">Qté : <strong><?= (int)$p['quantite'] ?></strong> (seuil : <?= (int)$p['seuil_alerte'] ?>)</div>
        </div>
        <div class="product-actions">
          <?php
          // Les données de l'article voyagent dans un attribut data- échappé.
          // Placées telles quelles dans un onclick, un nom contenant une
          // apostrophe ou une balise permettait d'injecter du script.
          ?>
          <button class="btn btn-sm btn-outline-secondary js-modifier" title="Modifier"
                  data-produit="<?= e(json_encode($p, JSON_UNESCAPED_UNICODE)) ?>">
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn btn-sm btn-outline-danger js-supprimer" title="Mettre à la corbeille"
                  data-id="<?= (int)$p['id'] ?>" data-nom="<?= e($p['nom']) ?>">
            <i class="bi bi-trash3"></i>
          </button>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (empty($produits)): ?>
      <p class="empty-note">Aucun article trouvé.</p>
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
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="prod_id">
          <div class="row g-3">
            <div class="col-md-7">
              <div class="mb-3">
                <label class="form-label" for="prod_nom">Nom de l'article</label>
                <input type="text" class="form-control" name="nom" id="prod_nom" required maxlength="150">
              </div>
              <div class="mb-3">
                <label class="form-label" for="prod_categorie">Catégorie</label>
                <select class="form-select" name="categorie_id" id="prod_categorie">
                  <option value="">— Non classé —</option>
                  <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"><?= e($c['nom']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label" for="prod_description">Description</label>
                <textarea class="form-control" name="description" id="prod_description" rows="3"></textarea>
              </div>
              <div class="row g-2">
                <div class="col-6">
                  <label class="form-label" for="prod_prix_achat">Prix d'achat (F)</label>
                  <input type="number" step="1" min="0" class="form-control" name="prix_achat" id="prod_prix_achat" value="0">
                </div>
                <div class="col-6">
                  <label class="form-label" for="prod_prix_vente">Prix de vente (F)</label>
                  <input type="number" step="1" min="1" class="form-control" name="prix_vente" id="prod_prix_vente" required>
                </div>
                <div class="col-6">
                  <label class="form-label" for="prod_quantite">Quantité en stock</label>
                  <input type="number" min="0" class="form-control" name="quantite" id="prod_quantite" required value="0">
                </div>
                <div class="col-6">
                  <label class="form-label" for="prod_seuil">Seuil d'alerte</label>
                  <input type="number" min="0" class="form-control" name="seuil_alerte" id="prod_seuil" value="5">
                </div>
              </div>
              <div class="alert alert-info mt-3 mb-0 py-2 small" id="apercuMarge" hidden></div>
            </div>
            <div class="col-md-5">
              <label class="form-label" for="prod_photo">Photo de l'article</label>
              <div class="photo-drop">
                <img id="photoApercu" src="" alt="Aperçu" hidden>
                <div id="photoPlaceholder"><i class="bi bi-camera"></i><span>Ajouter une photo</span></div>
              </div>
              <input type="file" class="form-control mt-2" name="photo" id="prod_photo" accept="image/jpeg,image/png,image/webp">
              <div class="form-text">JPG, PNG ou WEBP — 5 Mo maximum. Optionnel.</div>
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
// bootstrap.bundle.js est chargé en pied de page : l'instance ne peut pas
// être créée ici, à l'analyse du script. On la récupère au moment du clic.
const modalProduit = () => bootstrap.Modal.getOrCreateInstance(document.getElementById('modalProduit'));

function ouvrirProduit(p) {
  const form = document.getElementById('formProduit');
  form.reset();
  document.getElementById('photoApercu').hidden = true;
  document.getElementById('photoPlaceholder').hidden = false;
  document.getElementById('titreModalProduit').textContent = p ? "Modifier l'article" : 'Nouvel article';
  document.getElementById('prod_id').value = p ? p.id : '';

  if (p) {
    document.getElementById('prod_nom').value = p.nom;
    document.getElementById('prod_categorie').value = p.categorie_id || '';
    document.getElementById('prod_description').value = p.description || '';
    document.getElementById('prod_prix_achat').value = Math.round(p.prix_achat);
    document.getElementById('prod_prix_vente').value = Math.round(p.prix_vente);
    document.getElementById('prod_quantite').value = p.quantite;
    document.getElementById('prod_seuil').value = p.seuil_alerte;
    if (p.photo) {
      const apercu = document.getElementById('photoApercu');
      apercu.src = 'uploads/' + encodeURIComponent(p.photo);
      apercu.hidden = false;
      document.getElementById('photoPlaceholder').hidden = true;
    }
  }
  calculerMarge();
}

/** Affiche la marge réalisée sur l'article pendant la saisie des prix. */
function calculerMarge() {
  const achat = parseFloat(document.getElementById('prod_prix_achat').value) || 0;
  const vente = parseFloat(document.getElementById('prod_prix_vente').value) || 0;
  const zone  = document.getElementById('apercuMarge');

  if (achat <= 0 || vente <= 0) {
    zone.hidden = true;
    return;
  }
  const marge = vente - achat;
  const taux  = Math.round((marge / achat) * 100);
  zone.hidden = false;
  zone.className = 'alert mt-3 mb-0 py-2 small alert-' + (marge > 0 ? 'success' : 'danger');
  zone.textContent = marge > 0
    ? `Marge : ${marge.toLocaleString('fr-FR')} F par unité (+${taux} %)`
    : `Attention : vous vendez à perte (${marge.toLocaleString('fr-FR')} F par unité).`;
}

['prod_prix_achat', 'prod_prix_vente'].forEach((id) =>
  document.getElementById(id).addEventListener('input', calculerMarge));

document.getElementById('prod_photo').addEventListener('change', (e) => {
  const fichier = e.target.files[0];
  if (!fichier) return;
  const lecteur = new FileReader();
  lecteur.onload = (ev) => {
    const apercu = document.getElementById('photoApercu');
    apercu.src = ev.target.result;
    apercu.hidden = false;
    document.getElementById('photoPlaceholder').hidden = true;
  };
  lecteur.readAsDataURL(fichier);
});

// Un seul écouteur pour toute la grille plutôt qu'un onclick par carte.
document.querySelector('.product-grid').addEventListener('click', async (e) => {
  const boutonModifier = e.target.closest('.js-modifier');
  if (boutonModifier) {
    ouvrirProduit(JSON.parse(boutonModifier.dataset.produit));
    modalProduit().show();
    return;
  }

  const boutonSupprimer = e.target.closest('.js-supprimer');
  if (boutonSupprimer) {
    const { id, nom } = boutonSupprimer.dataset;
    if (!confirm(`Mettre « ${nom} » à la corbeille ? Vous pourrez le restaurer pendant 1 an.`)) return;
    await envoyerEtRafraichir('api/produits_action.php', { action: 'supprimer', id });
  }
});

document.getElementById('formProduit').addEventListener('submit', async function (e) {
  e.preventDefault();
  const donnees = new FormData(this);
  donnees.set('action', document.getElementById('prod_id').value ? 'modifier' : 'ajouter');
  await envoyerEtRafraichir('api/produits_action.php', donnees);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
