<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();

$titre_page = "Catégories";

$categories = $pdo->query("
  SELECT c.*,
         (SELECT COUNT(*) FROM produits p WHERE p.categorie_id = c.id AND p.supprime = 0) AS nb_articles
    FROM categories c
   WHERE c.supprime = 0
   ORDER BY c.nom ASC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="panel">
  <div class="panel-header panel-header--wrap">
    <h2><i class="bi bi-tags"></i> Catégories d'articles <span class="badge text-bg-light border ms-1"><?= count($categories) ?></span></h2>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCategorie" onclick="ouvrirCategorie(null)">
      <i class="bi bi-plus-lg"></i> Nouvelle catégorie
    </button>
  </div>

  <div class="category-grid" id="grilleCategories">
    <?php foreach ($categories as $c): ?>
      <div class="category-card">
        <div class="category-icon"><i class="bi <?= e($c['icone'] ?: 'bi-tools') ?>"></i></div>
        <div class="category-body">
          <h3><?= e($c['nom']) ?></h3>
          <p class="text-secondary small mb-2"><?= e($c['description'] ?: 'Aucune description') ?></p>
          <a href="produits.php?categorie=<?= (int)$c['id'] ?>" class="badge text-bg-light border text-decoration-none">
            <?= (int)$c['nb_articles'] ?> article<?= $c['nb_articles'] > 1 ? 's' : '' ?>
          </a>
        </div>
        <div class="category-actions">
          <?php // Données échappées dans un attribut data-, jamais dans onclick. ?>
          <button class="btn btn-sm btn-outline-secondary js-modifier" title="Modifier"
                  data-categorie="<?= e(json_encode($c, JSON_UNESCAPED_UNICODE)) ?>">
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn btn-sm btn-outline-danger js-supprimer" title="Mettre à la corbeille"
                  data-id="<?= (int)$c['id'] ?>" data-nom="<?= e($c['nom']) ?>">
            <i class="bi bi-trash3"></i>
          </button>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (empty($categories)): ?>
      <p class="empty-note">Aucune catégorie. Créez-en une pour commencer.</p>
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
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="cat_id">
          <div class="mb-3">
            <label class="form-label" for="cat_nom">Nom de la catégorie</label>
            <input type="text" class="form-control" name="nom" id="cat_nom" required maxlength="100">
          </div>
          <div class="mb-3">
            <label class="form-label" for="cat_description">Description</label>
            <textarea class="form-control" name="description" id="cat_description" rows="2" maxlength="255"></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label" for="cat_icone">Icône</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-tools" id="apercuIcone"></i></span>
              <input type="text" class="form-control" name="icone" id="cat_icone" placeholder="bi-tools" value="bi-tools">
            </div>
            <div class="form-text">
              Cliquez pour choisir, ou saisissez un nom d'icône
              (<a href="https://icons.getbootstrap.com" target="_blank" rel="noopener">liste complète</a>).
            </div>
            <div class="d-flex flex-wrap gap-1 mt-2" id="choixIcones">
              <?php
              $icones = ['bi-tools', 'bi-hammer', 'bi-lightning-charge', 'bi-nut', 'bi-shield-lock',
                         'bi-droplet', 'bi-plug', 'bi-paint-bucket', 'bi-bricks', 'bi-droplet-half',
                         'bi-shield-check', 'bi-flower1', 'bi-scooter', 'bi-wrench', 'bi-gear',
                         'bi-box-seam', 'bi-lightbulb', 'bi-brush'];
              foreach ($icones as $icone): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary js-icone" data-icone="<?= $icone ?>" title="<?= $icone ?>">
                  <i class="bi <?= $icone ?>"></i>
                </button>
              <?php endforeach; ?>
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
const modalCategorie = () => bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCategorie'));
const champIcone     = document.getElementById('cat_icone');
const apercuIcone    = document.getElementById('apercuIcone');

function rafraichirApercuIcone() {
  apercuIcone.className = 'bi ' + (champIcone.value.trim() || 'bi-tools');
}

function ouvrirCategorie(c) {
  document.getElementById('formCategorie').reset();
  document.getElementById('titreModalCategorie').textContent = c ? 'Modifier la catégorie' : 'Nouvelle catégorie';
  document.getElementById('cat_id').value          = c ? c.id : '';
  document.getElementById('cat_nom').value         = c ? c.nom : '';
  document.getElementById('cat_description').value = c ? (c.description || '') : '';
  champIcone.value = c ? (c.icone || 'bi-tools') : 'bi-tools';
  rafraichirApercuIcone();
}

champIcone.addEventListener('input', rafraichirApercuIcone);

document.getElementById('choixIcones').addEventListener('click', (e) => {
  const bouton = e.target.closest('.js-icone');
  if (!bouton) return;
  champIcone.value = bouton.dataset.icone;
  rafraichirApercuIcone();
});

document.getElementById('grilleCategories').addEventListener('click', async (e) => {
  const boutonModifier = e.target.closest('.js-modifier');
  if (boutonModifier) {
    ouvrirCategorie(JSON.parse(boutonModifier.dataset.categorie));
    modalCategorie().show();
    return;
  }

  const boutonSupprimer = e.target.closest('.js-supprimer');
  if (boutonSupprimer) {
    const { id, nom } = boutonSupprimer.dataset;
    if (!confirm(`Mettre « ${nom} » à la corbeille ? Les articles resteront visibles mais sans catégorie. Restauration possible pendant 1 an.`)) return;
    await envoyerEtRafraichir('api/categories_action.php', { action: 'supprimer', id });
  }
});

document.getElementById('formCategorie').addEventListener('submit', async function (e) {
  e.preventDefault();
  const donnees = new FormData(this);
  donnees.set('action', document.getElementById('cat_id').value ? 'modifier' : 'ajouter');
  await envoyerEtRafraichir('api/categories_action.php', donnees);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
