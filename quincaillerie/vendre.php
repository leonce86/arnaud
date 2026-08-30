<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();

$titre_page = "Vendre";

$categories = $pdo->query("SELECT * FROM categories WHERE supprime = 0 ORDER BY nom ASC")->fetchAll();
$produits   = $pdo->query("SELECT * FROM produits WHERE supprime = 0 AND quantite > 0 ORDER BY nom ASC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="pos-layout">
  <div class="pos-catalogue">
    <div class="filter-bar">
      <select id="filtreCatVente" class="form-select form-select-sm">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>"><?= e($c['nom']) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="search" id="rechercheVente" class="form-control form-control-sm" placeholder="Rechercher un article..." autofocus>
    </div>

    <div class="product-grid" id="catalogueVente">
      <?php foreach ($produits as $p): ?>
        <?php
        // Les caractéristiques de l'article sont portées par des attributs
        // data- échappés : injectées dans un onclick, un nom contenant une
        // apostrophe ou une balise permettait d'exécuter du script.
        ?>
        <div class="pos-item" role="button" tabindex="0"
             data-cat="<?= (int)$p['categorie_id'] ?>"
             data-nom-recherche="<?= e(mb_strtolower($p['nom'])) ?>"
             data-id="<?= (int)$p['id'] ?>"
             data-nom="<?= e($p['nom']) ?>"
             data-prix="<?= (float)$p['prix_vente'] ?>"
             data-stock="<?= (int)$p['quantite'] ?>">
          <div class="pos-item-photo">
            <?php if ($p['photo']): ?>
              <img src="<?= e(UPLOAD_URL . $p['photo']) ?>" alt="" loading="lazy">
            <?php else: ?>
              <i class="bi bi-box-seam"></i>
            <?php endif; ?>
          </div>
          <div class="pos-item-nom"><?= e($p['nom']) ?></div>
          <div class="pos-item-prix"><?= montant($p['prix_vente']) ?></div>
          <div class="pos-item-stock">Stock : <?= (int)$p['quantite'] ?></div>
        </div>
      <?php endforeach; ?>
      <?php if (empty($produits)): ?>
        <p class="empty-note">Aucun article en stock. Réapprovisionnez depuis « Matériel disponible ».</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="pos-panier">
    <h2><i class="bi bi-cart3"></i> Panier <span class="badge text-bg-secondary ms-auto" id="panierCompteur">0</span></h2>

    <div class="mb-2">
      <input type="text" id="nomClient" class="form-control form-control-sm" placeholder="Nom du client (optionnel)" maxlength="150">
    </div>

    <div class="panier-lignes" id="panierLignes">
      <p class="text-secondary small mb-0" id="panierVide">Aucun article ajouté.</p>
    </div>

    <div class="panier-total">
      <span>Total</span>
      <strong id="panierTotal">0 F</strong>
    </div>

    <div class="mb-2">
      <label class="form-label small mb-1" for="modePaiement">Mode de paiement</label>
      <select id="modePaiement" class="form-select form-select-sm">
        <option value="especes">Espèces</option>
        <option value="mobile_money">Mobile Money</option>
        <option value="autre">Autre</option>
      </select>
    </div>

    <div class="d-flex gap-2">
      <button class="btn btn-outline-secondary" id="btnViderPanier" type="button" title="Vider le panier">
        <i class="bi bi-x-lg"></i>
      </button>
      <button class="btn btn-success flex-fill" id="btnValiderVente" type="button">
        <i class="bi bi-check-circle"></i> Valider la vente
      </button>
    </div>
  </div>
</div>

<!-- Reçu affiché après la vente -->
<div class="modal fade" id="modalRecu" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header d-print-none">
        <h5 class="modal-title">Vente enregistrée</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body" id="contenuRecuVente"></div>
      <div class="modal-footer d-print-none">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Nouvelle vente</button>
        <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimer</button>
      </div>
    </div>
  </div>
</div>

<script>
let panier = [];
// bootstrap.bundle.js est chargé en pied de page : l'instance est récupérée
// au moment de l'affichage du reçu, pas à l'analyse du script.
const modalRecu = () => bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRecu'));

// ------------------------------------------------------------- Filtrage
function filtrerCatalogue() {
  const cat = document.getElementById('filtreCatVente').value;
  const q   = document.getElementById('rechercheVente').value.trim().toLowerCase();

  document.querySelectorAll('#catalogueVente .pos-item').forEach((el) => {
    const correspondCat = !cat || el.dataset.cat === cat;
    const correspondQ   = !q || el.dataset.nomRecherche.includes(q);
    el.hidden = !(correspondCat && correspondQ);
  });
}

document.getElementById('filtreCatVente').addEventListener('change', filtrerCatalogue);
document.getElementById('rechercheVente').addEventListener('input', filtrerCatalogue);

// --------------------------------------------------------------- Panier
const catalogue = document.getElementById('catalogueVente');

catalogue.addEventListener('click', (e) => {
  const item = e.target.closest('.pos-item');
  if (item) ajouterAuPanier(item.dataset);
});

// Le catalogue reste utilisable au clavier (touche Entrée ou Espace).
catalogue.addEventListener('keydown', (e) => {
  if (e.key !== 'Enter' && e.key !== ' ') return;
  const item = e.target.closest('.pos-item');
  if (item) {
    e.preventDefault();
    ajouterAuPanier(item.dataset);
  }
});

function ajouterAuPanier(donnees) {
  const id    = parseInt(donnees.id, 10);
  const stock = parseInt(donnees.stock, 10);
  const ligne = panier.find((l) => l.id === id);

  if (ligne) {
    if (ligne.quantite >= stock) {
      afficherToast('Stock insuffisant pour cet article.', 'danger');
      return;
    }
    ligne.quantite++;
  } else {
    panier.push({ id, nom: donnees.nom, prix: parseFloat(donnees.prix), stock, quantite: 1 });
  }
  dessinerPanier();
}

function modifierQuantite(id, delta) {
  const ligne = panier.find((l) => l.id === id);
  if (!ligne) return;

  ligne.quantite += delta;
  if (ligne.quantite <= 0) {
    panier = panier.filter((l) => l.id !== id);
  } else if (ligne.quantite > ligne.stock) {
    ligne.quantite = ligne.stock;
    afficherToast('Stock maximum atteint.', 'danger');
  }
  dessinerPanier();
}

function dessinerPanier() {
  const zone = document.getElementById('panierLignes');
  zone.textContent = '';

  const compteur = panier.reduce((n, l) => n + l.quantite, 0);
  document.getElementById('panierCompteur').textContent = compteur;

  if (panier.length === 0) {
    const vide = document.createElement('p');
    vide.className = 'text-secondary small mb-0';
    vide.textContent = 'Aucun article ajouté.';
    zone.appendChild(vide);
    document.getElementById('panierTotal').textContent = '0 F';
    return;
  }

  let total = 0;
  panier.forEach((l) => {
    total += l.prix * l.quantite;

    const div = document.createElement('div');
    div.className = 'panier-ligne';
    // echapper() protège les noms d'articles contenant du HTML.
    div.innerHTML = `
      <div class="panier-ligne-info">
        <div class="panier-ligne-nom">${echapper(l.nom)}</div>
        <div class="panier-ligne-prix">${l.quantite} × ${l.prix.toLocaleString('fr-FR')} F</div>
      </div>
      <div class="panier-ligne-qte">
        <button type="button" data-action="moins" aria-label="Retirer un">−</button>
        <span>${l.quantite}</span>
        <button type="button" data-action="plus" aria-label="Ajouter un">+</button>
      </div>`;
    div.querySelector('[data-action="moins"]').addEventListener('click', () => modifierQuantite(l.id, -1));
    div.querySelector('[data-action="plus"]').addEventListener('click', () => modifierQuantite(l.id, 1));
    zone.appendChild(div);
  });

  document.getElementById('panierTotal').textContent = total.toLocaleString('fr-FR') + ' F';
}

document.getElementById('btnViderPanier').addEventListener('click', () => {
  if (panier.length && !confirm('Vider le panier ?')) return;
  panier = [];
  dessinerPanier();
});

// ------------------------------------------------------ Validation vente
document.getElementById('btnValiderVente').addEventListener('click', async () => {
  if (panier.length === 0) {
    afficherToast('Le panier est vide.', 'danger');
    return;
  }

  const bouton = document.getElementById('btnValiderVente');
  bouton.disabled = true;
  bouton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Traitement...';

  // Seuls l'identifiant et la quantité sont envoyés : le prix appliqué est
  // celui enregistré en base, il n'est plus transmis par le navigateur.
  const charge = {
    client: document.getElementById('nomClient').value.trim() || 'Client comptoir',
    mode_paiement: document.getElementById('modePaiement').value,
    lignes: panier.map((l) => ({ id: l.id, quantite: l.quantite })),
  };

  let data;
  try {
    const reponse = await fetch('api/vente_action.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': JETON_CSRF },
      body: JSON.stringify(charge),
    });
    data = await reponse.json();
  } catch (erreur) {
    console.error(erreur);
    data = { succes: false, message: 'Connexion au serveur impossible.' };
  }

  if (data.succes) {
    panier = [];
    dessinerPanier();
    await afficherRecu(data.vente_id);
    document.getElementById('nomClient').value = '';
  } else {
    afficherToast(data.message || 'Erreur lors de la vente', 'danger');
  }

  bouton.disabled = false;
  bouton.innerHTML = '<i class="bi bi-check-circle"></i> Valider la vente';
});

/** Affiche le reçu sans recharger la page : la caisse reste disponible. */
async function afficherRecu(venteId) {
  try {
    const reponse = await fetch('api/recu.php?id=' + encodeURIComponent(venteId));
    document.getElementById('contenuRecuVente').innerHTML = await reponse.text();
    modalRecu().show();
  } catch (erreur) {
    console.error(erreur);
    afficherToast('Vente enregistrée (reçu n° ' + venteId + ').', 'success');
  }

  // Le stock affiché doit refléter la vente qui vient d'être faite.
  document.getElementById('modalRecu').addEventListener('hidden.bs.modal', () => location.reload(), { once: true });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
