<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();

$titre_page = "Inventaire des ventes";

$dateDebut = $_GET['debut'] ?? date('Y-m-01');
$dateFin = $_GET['fin'] ?? date('Y-m-d');

$stmt = $pdo->prepare("
  SELECT v.*, COUNT(vd.id) AS nb_articles
  FROM ventes v
  LEFT JOIN vente_details vd ON vd.vente_id = v.id
  WHERE DATE(v.date_vente) BETWEEN ? AND ?
  GROUP BY v.id
  ORDER BY v.date_vente DESC
");
$stmt->execute([$dateDebut, $dateFin]);
$ventes = $stmt->fetchAll();

$totalPeriode = array_sum(array_column($ventes, 'total'));

require_once __DIR__ . '/includes/header.php';
?>

<div class="panel">
  <div class="panel-header panel-header--wrap">
    <h2><i class="bi bi-calendar3"></i> Inventaire des ventes</h2>
  </div>

  <form method="GET" class="filter-bar">
    <label class="small text-muted mb-0">Du</label>
    <input type="date" name="debut" class="form-control form-control-sm" value="<?= htmlspecialchars($dateDebut) ?>">
    <label class="small text-muted mb-0">au</label>
    <input type="date" name="fin" class="form-control form-control-sm" value="<?= htmlspecialchars($dateFin) ?>">
    <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-filter"></i> Filtrer</button>
    <a href="inventaire.php" class="btn btn-sm btn-outline-secondary">Réinitialiser</a>
  </form>

  <div class="alert alert-light border d-flex justify-content-between align-items-center">
    <span><?= count($ventes) ?> vente(s) trouvée(s) entre le <?= date('d/m/Y', strtotime($dateDebut)) ?> et le <?= date('d/m/Y', strtotime($dateFin)) ?></span>
    <strong class="fs-5"><?= number_format($totalPeriode, 0, ',', ' ') ?> F</strong>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr><th>#</th><th>Client</th><th>Articles</th><th>Paiement</th><th>Date</th><th class="text-end">Total</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($ventes as $v): ?>
        <tr>
          <td>#<?= $v['id'] ?></td>
          <td><?= htmlspecialchars($v['client']) ?></td>
          <td><?= $v['nb_articles'] ?></td>
          <td><span class="badge text-bg-light border"><?= htmlspecialchars(str_replace('_',' ', $v['mode_paiement'])) ?></span></td>
          <td class="text-muted"><?= date('d/m/Y H:i', strtotime($v['date_vente'])) ?></td>
          <td class="text-end fw-semibold"><?= number_format($v['total'], 0, ',', ' ') ?> F</td>
          <td><button class="btn btn-sm btn-outline-secondary" onclick="voirRecu(<?= $v['id'] ?>)"><i class="bi bi-receipt"></i></button></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($ventes)): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">Aucune vente sur cette période.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Reçu -->
<div class="modal fade" id="modalRecu" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Reçu de vente</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="contenuRecu">
        <div class="text-center py-4"><span class="spinner-border"></span></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimer</button>
      </div>
    </div>
  </div>
</div>

<script>
async function voirRecu(id) {
  const modal = new bootstrap.Modal(document.getElementById('modalRecu'));
  modal.show();
  const res = await fetch('api/recu.php?id=' + id);
  const html = await res.text();
  document.getElementById('contenuRecu').innerHTML = html;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
