<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();

$titre_page = "Vendre";

$categories = $pdo->query("SELECT * FROM categories WHERE supprime = 0 ORDER BY nom ASC")->fetchAll();
$produits = $pdo->query("SELECT * FROM produits WHERE supprime = 0 AND quantite > 0 ORDER BY nom ASC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="pos-layout">
  <div class="pos-catalogue">
    <div class="filter-bar">
      <select id="filtreCatVente" class="form-select form-select-sm">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" id="rechercheVente" class="form-control form-control-sm" placeholder="Rechercher un article...">
    </div>

    <div class="product-grid" id="catalogueVente">
      <?php foreach ($produits as $p): ?>
        <div class="pos-item" data-cat="<?= $p['categorie_id'] ?>" data-nom="<?= htmlspecialchars(mb_strtolower($p['nom'])) ?>"
             onclick='ajouterAuPanier(<?= json_encode(['id'=>$p['id'],'nom'=>$p['nom'],'prix'=>$p['prix_vente'],'stock'=>$p['quantite']], JSON_UNESCAPED_UNICODE) ?>)'>
          <div class="pos-item-photo">
            <?php if ($p['photo']): ?>
              <img src="<?= UPLOAD_URL . htmlspecialchars($p['photo']) ?>" alt="">
            <?php else: ?>
              <i class="bi bi-box-seam"></i>
            <?php endif; ?>
          </div>
          <div class="pos-item-nom"><?= htmlspecialchars($p['nom']) ?></div>
          <div class="pos-item-prix"><?= number_format($p['prix_vente'], 0, ',', ' ') ?> F</div>
          <div class="pos-item-stock">Stock : <?= $p['quantite'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="pos-panier">
    <h2><i class="bi bi-cart3"></i> Panier</h2>
    <div class="mb-2">
      <input type="text" id="nomClient" class="form-control form-control-sm" placeholder="Nom du client (optionnel)">
    </div>
    <div class="panier-lignes" id="panierLignes">
      <p class="text-muted small" id="panierVide">Aucun article ajouté.</p>
    </div>
    <div class="panier-total">
      <span>Total</span>
      <strong id="panierTotal">0 F</strong>
    </div>
    <div class="mb-2">
      <select id="modePaiement" class="form-select form-select-sm">
        <option value="especes">Espèces</option>
        <option value="mobile_money">Mobile Money</option>
        <option value="autre">Autre</option>
      </select>
    </div>
    <button class="btn btn-success w-100" id="btnValiderVente" onclick="validerVente()">
      <i class="bi bi-check-circle"></i> Valider la vente
    </button>
  </div>
</div>

<script>
let panier = [];

document.getElementById('filtreCatVente').addEventListener('change', filtrerCatalogue);
document.getElementById('rechercheVente').addEventListener('input', filtrerCatalogue);

function filtrerCatalogue() {
  const cat = document.getElementById('filtreCatVente').value;
  const q = document.getElementById('rechercheVente').value.toLowerCase();
  document.querySelectorAll('#catalogueVente .pos-item').forEach(el => {
    const matchCat = !cat || el.dataset.cat === cat;
    const matchQ = !q || el.dataset.nom.includes(q);
    el.style.display = (matchCat && matchQ) ? '' : 'none';
  });
}

function ajouterAuPanier(article) {
  const existant = panier.find(l => l.id === article.id);
  if (existant) {
    if (existant.quantite < article.stock) {
      existant.quantite++;
    } else {
      afficherToast('Stock insuffisant pour cet article.', 'danger');
      return;
    }
  } else {
    panier.push({ id: article.id, nom: article.nom, prix: article.prix, stock: article.stock, quantite: 1 });
  }
  dessinerPanier();
}

function modifierQuantite(id, delta) {
  const ligne = panier.find(l => l.id === id);
  if (!ligne) return;
  ligne.quantite += delta;
  if (ligne.quantite <= 0) {
    panier = panier.filter(l => l.id !== id);
  } else if (ligne.quantite > ligne.stock) {
    ligne.quantite = ligne.stock;
    afficherToast('Stock maximum atteint.', 'danger');
  }
  dessinerPanier();
}

function dessinerPanier() {
  const zone = document.getElementById('panierLignes');
  const vide = document.getElementById('panierVide');
  zone.innerHTML = '';
  if (panier.length === 0) {
    zone.appendChild(vide);
    document.getElementById('panierTotal').textContent = '0 F';
    return;
  }
  let total = 0;
  panier.forEach(l => {
    total += l.prix * l.quantite;
    const div = document.createElement('div');
    div.className = 'panier-ligne';
    div.innerHTML = `
      <div class="panier-ligne-info">
        <div class="panier-ligne-nom">${l.nom}</div>
        <div class="panier-ligne-prix">${l.prix.toLocaleString('fr-FR')} F</div>
      </div>
      <div class="panier-ligne-qte">
        <button type="button" onclick="modifierQuantite(${l.id}, -1)">−</button>
        <span>${l.quantite}</span>
        <button type="button" onclick="modifierQuantite(${l.id}, 1)">+</button>
      </div>
    `;
    zone.appendChild(div);
  });
  document.getElementById('panierTotal').textContent = total.toLocaleString('fr-FR') + ' F';
}

async function validerVente() {
  if (panier.length === 0) {
    afficherToast('Le panier est vide.', 'danger');
    return;
  }
  const btn = document.getElementById('btnValiderVente');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Traitement...';

  const payload = {
    client: document.getElementById('nomClient').value || 'Client comptoir',
    mode_paiement: document.getElementById('modePaiement').value,
    lignes: panier.map(l => ({ id: l.id, nom: l.nom, quantite: l.quantite, prix: l.prix }))
  };

  const res = await fetch('api/vente_action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  const data = await res.json();

  if (data.succes) {
    afficherToast('Vente enregistrée : reçu #' + data.vente_id, 'success');
    panier = [];
    dessinerPanier();
    setTimeout(() => location.reload(), 900);
  } else {
    afficherToast(data.message || 'Erreur lors de la vente', 'danger');
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle"></i> Valider la vente';
  }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
