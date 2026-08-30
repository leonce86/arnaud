<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();
purgerCorbeille($pdo);

$titre_page = "Tableau de bord";

// ---------------------------------------------------------------- Stock
$nbProduits   = $pdo->query("SELECT COUNT(*) FROM produits WHERE supprime = 0")->fetchColumn();
$nbCategories = $pdo->query("SELECT COUNT(*) FROM categories WHERE supprime = 0")->fetchColumn();
$nbAlertes    = $pdo->query("SELECT COUNT(*) FROM produits WHERE supprime = 0 AND quantite <= seuil_alerte")->fetchColumn();

// Valeur actuelle du stock : ce que vaut la marchandise en rayon, au prix de
// vente, et ce qu'elle a coûté à l'achat. La différence est la marge encore
// « dormante » dans le magasin.
$valeurStock = $pdo->query(
    "SELECT COALESCE(SUM(quantite * prix_vente), 0)  AS vente,
            COALESCE(SUM(quantite * prix_achat), 0)  AS achat
       FROM produits WHERE supprime = 0"
)->fetch();
$stockVente        = (float)$valeurStock['vente'];
$stockAchat        = (float)$valeurStock['achat'];
$margePotentielle  = $stockVente - $stockAchat;

// ---------------------------------------------------------------- Ventes
$venteJour = $pdo->query("SELECT COALESCE(SUM(total),0) FROM ventes WHERE DATE(date_vente) = CURDATE()")->fetchColumn();
$venteMois = $pdo->query("SELECT COALESCE(SUM(total),0) FROM ventes WHERE YEAR(date_vente)=YEAR(CURDATE()) AND MONTH(date_vente)=MONTH(CURDATE())")->fetchColumn();

/**
 * Coût d'achat des articles réellement vendus sur une période.
 * Sans lui, le « bénéfice » se résumait au chiffre d'affaires moins les
 * dépenses : la marchandise vendue n'était comptée nulle part et le bénéfice
 * affiché sur cette page était très largement surévalué.
 */
$coutMois = $pdo->query(
    "SELECT COALESCE(SUM(vd.quantite * p.prix_achat), 0)
       FROM vente_details vd
       JOIN ventes v   ON v.id = vd.vente_id
       LEFT JOIN produits p ON p.id = vd.produit_id
      WHERE YEAR(v.date_vente)=YEAR(CURDATE()) AND MONTH(v.date_vente)=MONTH(CURDATE())"
)->fetchColumn();

$depenseMois  = $pdo->query("SELECT COALESCE(SUM(montant),0) FROM depenses WHERE YEAR(date_depense)=YEAR(CURDATE()) AND MONTH(date_depense)=MONTH(CURDATE())")->fetchColumn();
$beneficeMois = (float)$venteMois - (float)$coutMois - (float)$depenseMois;

// ------------------------------------------------------- Bénéfice total
// Cumul depuis l'ouverture : chiffre d'affaires − coût des marchandises
// vendues − ensemble des dépenses. Même formule que la page Comptabilité.
$venteTotale   = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM ventes")->fetchColumn();
$coutTotal     = (float)$pdo->query(
    "SELECT COALESCE(SUM(vd.quantite * p.prix_achat), 0)
       FROM vente_details vd
       LEFT JOIN produits p ON p.id = vd.produit_id"
)->fetchColumn();
$depenseTotale = (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM depenses")->fetchColumn();
$beneficeTotal = $venteTotale - $coutTotal - $depenseTotale;

// ------------------------------------------------------------- Tableaux
$stockBas = $pdo->query(
    "SELECT p.nom, p.quantite, p.seuil_alerte, c.nom AS categorie
       FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
      WHERE p.supprime = 0 AND p.quantite <= p.seuil_alerte
      ORDER BY p.quantite ASC LIMIT 8"
)->fetchAll();

$dernieresVentes = $pdo->query("SELECT id, total, date_vente, client FROM ventes ORDER BY date_vente DESC LIMIT 6")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">

  <div class="stat-card stat-card--orange">
    <i class="bi bi-cash-coin"></i>
    <div>
      <div class="stat-value"><?= montant($venteJour) ?></div>
      <div class="stat-label">Ventes aujourd'hui</div>
      <div class="stat-detail"><?= montant($venteMois) ?> ce mois-ci</div>
    </div>
  </div>

  <div class="stat-card stat-card--teal">
    <i class="bi bi-boxes"></i>
    <div>
      <div class="stat-value"><?= montant($stockVente) ?></div>
      <div class="stat-label">Valeur actuelle du stock</div>
      <div class="stat-detail">
        Achat <?= montant($stockAchat) ?> · marge à venir <?= montant($margePotentielle) ?>
      </div>
    </div>
  </div>

  <div class="stat-card stat-card--blue">
    <i class="bi bi-graph-up-arrow"></i>
    <div>
      <div class="stat-value <?= $beneficeMois < 0 ? 'stat-value--negatif' : '' ?>"><?= montant($beneficeMois) ?></div>
      <div class="stat-label">Bénéfice du mois</div>
      <div class="stat-detail">Ventes − achats − dépenses</div>
    </div>
  </div>

  <div class="stat-card stat-card--purple">
    <i class="bi bi-piggy-bank"></i>
    <div>
      <div class="stat-value <?= $beneficeTotal < 0 ? 'stat-value--negatif' : '' ?>"><?= montant($beneficeTotal) ?></div>
      <div class="stat-label">Bénéfice total cumulé</div>
      <div class="stat-detail">Depuis le début de l'activité</div>
    </div>
  </div>

  <div class="stat-card stat-card--green">
    <i class="bi bi-box-seam"></i>
    <div>
      <div class="stat-value"><?= (int)$nbProduits ?></div>
      <div class="stat-label">Articles en stock</div>
      <div class="stat-detail"><?= (int)$nbCategories ?> catégories</div>
    </div>
  </div>

  <div class="stat-card stat-card--red">
    <i class="bi bi-exclamation-triangle"></i>
    <div>
      <div class="stat-value"><?= (int)$nbAlertes ?></div>
      <div class="stat-label">Alertes stock bas</div>
      <div class="stat-detail">
        <?= $nbAlertes > 0 ? 'À réapprovisionner' : 'Rien à signaler' ?>
      </div>
    </div>
  </div>

</div>

<div class="row g-3 mt-1">
  <div class="col-lg-6">
    <div class="panel h-100">
      <div class="panel-header">
        <h2><i class="bi bi-exclamation-triangle text-warning"></i> Stock bas</h2>
        <a href="produits.php" class="btn btn-sm btn-outline-secondary">Gérer</a>
      </div>
      <?php if (empty($stockBas)): ?>
        <p class="empty-note mb-0">Aucune alerte de stock pour le moment.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm table-vcenter mb-0">
            <thead><tr><th>Article</th><th>Catégorie</th><th class="text-end">Qté</th></tr></thead>
            <tbody>
            <?php foreach ($stockBas as $p): ?>
              <tr>
                <td><?= e($p['nom']) ?></td>
                <td class="text-secondary"><?= e($p['categorie'] ?? '—') ?></td>
                <td class="text-end">
                  <span class="badge <?= (int)$p['quantite'] === 0 ? 'text-bg-danger' : 'text-bg-warning' ?>">
                    <?= (int)$p['quantite'] ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="panel h-100">
      <div class="panel-header">
        <h2><i class="bi bi-receipt"></i> Dernières ventes</h2>
        <a href="inventaire.php" class="btn btn-sm btn-outline-secondary">Voir tout</a>
      </div>
      <?php if (empty($dernieresVentes)): ?>
        <p class="empty-note mb-0">Aucune vente enregistrée.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm table-vcenter mb-0">
            <thead><tr><th>#</th><th>Client</th><th>Date</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            <?php foreach ($dernieresVentes as $v): ?>
              <tr>
                <td>#<?= (int)$v['id'] ?></td>
                <td><?= e($v['client']) ?></td>
                <td class="text-secondary"><?= date('d/m/Y H:i', strtotime($v['date_vente'])) ?></td>
                <td class="text-end fw-semibold"><?= montant($v['total']) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
