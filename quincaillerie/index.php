<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();
purgerCorbeille($pdo);

$titre_page = "Tableau de bord";

// Statistiques rapides
$nbProduits = $pdo->query("SELECT COUNT(*) FROM produits WHERE supprime = 0")->fetchColumn();
$nbCategories = $pdo->query("SELECT COUNT(*) FROM categories WHERE supprime = 0")->fetchColumn();
$nbAlertes = $pdo->query("SELECT COUNT(*) FROM produits WHERE supprime = 0 AND quantite <= seuil_alerte")->fetchColumn();

$venteJour = $pdo->query("SELECT COALESCE(SUM(total),0) FROM ventes WHERE DATE(date_vente) = CURDATE()")->fetchColumn();
$venteMois = $pdo->query("SELECT COALESCE(SUM(total),0) FROM ventes WHERE YEAR(date_vente)=YEAR(CURDATE()) AND MONTH(date_vente)=MONTH(CURDATE())")->fetchColumn();
$depenseMois = $pdo->query("SELECT COALESCE(SUM(montant),0) FROM depenses WHERE YEAR(date_depense)=YEAR(CURDATE()) AND MONTH(date_depense)=MONTH(CURDATE())")->fetchColumn();
$beneficeMois = $venteMois - $depenseMois;

$stockBas = $pdo->query("SELECT p.nom, p.quantite, p.seuil_alerte, c.nom AS categorie FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id WHERE p.supprime = 0 AND p.quantite <= p.seuil_alerte ORDER BY p.quantite ASC LIMIT 8")->fetchAll();

$dernieresVentes = $pdo->query("SELECT v.id, v.total, v.date_vente, v.client FROM ventes v ORDER BY v.date_vente DESC LIMIT 6")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card stat-card--orange">
    <i class="bi bi-cash-coin"></i>
    <div>
      <div class="stat-value"><?= number_format($venteJour, 0, ',', ' ') ?> F</div>
      <div class="stat-label">Ventes aujourd'hui</div>
    </div>
  </div>
  <div class="stat-card stat-card--blue">
    <i class="bi bi-graph-up-arrow"></i>
    <div>
      <div class="stat-value"><?= number_format($beneficeMois, 0, ',', ' ') ?> F</div>
      <div class="stat-label">Bénéfice du mois</div>
    </div>
  </div>
  <div class="stat-card stat-card--green">
    <i class="bi bi-box-seam"></i>
    <div>
      <div class="stat-value"><?= $nbProduits ?></div>
      <div class="stat-label">Articles en stock (<?= $nbCategories ?> catégories)</div>
    </div>
  </div>
  <div class="stat-card stat-card--red">
    <i class="bi bi-exclamation-triangle"></i>
    <div>
      <div class="stat-value"><?= $nbAlertes ?></div>
      <div class="stat-label">Alertes stock bas</div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-6">
    <div class="panel">
      <div class="panel-header">
        <h2><i class="bi bi-exclamation-triangle text-warning"></i> Stock bas</h2>
      </div>
      <?php if (empty($stockBas)): ?>
        <p class="text-muted mb-0">Aucune alerte de stock pour le moment.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Article</th><th>Catégorie</th><th class="text-end">Qté</th></tr></thead>
            <tbody>
            <?php foreach ($stockBas as $p): ?>
              <tr>
                <td><?= htmlspecialchars($p['nom']) ?></td>
                <td class="text-muted"><?= htmlspecialchars($p['categorie'] ?? '—') ?></td>
                <td class="text-end"><span class="badge text-bg-danger"><?= $p['quantite'] ?></span></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="panel">
      <div class="panel-header">
        <h2><i class="bi bi-receipt"></i> Dernières ventes</h2>
        <a href="inventaire.php" class="btn btn-sm btn-outline-secondary">Voir tout</a>
      </div>
      <?php if (empty($dernieresVentes)): ?>
        <p class="text-muted mb-0">Aucune vente enregistrée.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>#</th><th>Client</th><th>Date</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            <?php foreach ($dernieresVentes as $v): ?>
              <tr>
                <td>#<?= $v['id'] ?></td>
                <td><?= htmlspecialchars($v['client']) ?></td>
                <td class="text-muted"><?= date('d/m/Y H:i', strtotime($v['date_vente'])) ?></td>
                <td class="text-end fw-semibold"><?= number_format($v['total'], 0, ',', ' ') ?> F</td>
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
