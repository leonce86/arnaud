<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();

$titre_page = "Comptabilité";

$mois = $_GET['mois'] ?? date('Y-m');
[$annee, $moisNum] = explode('-', $mois);

$stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) AS total FROM ventes WHERE YEAR(date_vente)=? AND MONTH(date_vente)=?");
$stmt->execute([$annee, $moisNum]);
$totalVentes = $stmt->fetch()['total'];

$stmt = $pdo->prepare("
  SELECT COALESCE(SUM(vd.quantite * p.prix_achat),0) AS cout
  FROM vente_details vd
  JOIN ventes v ON v.id = vd.vente_id
  LEFT JOIN produits p ON p.id = vd.produit_id
  WHERE YEAR(v.date_vente)=? AND MONTH(v.date_vente)=?
");
$stmt->execute([$annee, $moisNum]);
$coutMarchandises = $stmt->fetch()['cout'];

$stmt = $pdo->prepare("SELECT * FROM depenses WHERE YEAR(date_depense)=? AND MONTH(date_depense)=? ORDER BY date_depense DESC");
$stmt->execute([$annee, $moisNum]);
$depenses = $stmt->fetchAll();
$totalDepenses = array_sum(array_column($depenses, 'montant'));

$margeBrute = $totalVentes - $coutMarchandises;
$beneficeNet = $margeBrute - $totalDepenses;

require_once __DIR__ . '/includes/header.php';
?>

<div class="panel">
  <div class="panel-header panel-header--wrap">
    <h2><i class="bi bi-graph-up-arrow"></i> Comptabilité</h2>
    <form method="GET" class="d-flex gap-2">
      <input type="month" name="mois" class="form-control form-control-sm" value="<?= htmlspecialchars($mois) ?>" onchange="this.form.submit()">
    </form>
  </div>

  <div class="stat-grid">
    <div class="stat-card stat-card--orange">
      <i class="bi bi-cash-coin"></i>
      <div><div class="stat-value"><?= number_format($totalVentes, 0, ',', ' ') ?> F</div><div class="stat-label">Chiffre d'affaires</div></div>
    </div>
    <div class="stat-card stat-card--blue">
      <i class="bi bi-box-arrow-down"></i>
      <div><div class="stat-value"><?= number_format($coutMarchandises, 0, ',', ' ') ?> F</div><div class="stat-label">Coût des marchandises</div></div>
    </div>
    <div class="stat-card stat-card--red">
      <i class="bi bi-receipt-cutoff"></i>
      <div><div class="stat-value"><?= number_format($totalDepenses, 0, ',', ' ') ?> F</div><div class="stat-label">Dépenses diverses</div></div>
    </div>
    <div class="stat-card stat-card--green">
      <i class="bi bi-piggy-bank"></i>
      <div><div class="stat-value"><?= number_format($beneficeNet, 0, ',', ' ') ?> F</div><div class="stat-label">Bénéfice net du mois</div></div>
    </div>
  </div>
</div>

<div class="panel mt-3">
  <div class="panel-header">
    <h2><i class="bi bi-receipt-cutoff"></i> Dépenses du mois</h2>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalDepense">
      <i class="bi bi-plus-lg"></i> Nouvelle dépense
    </button>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead><tr><th>Libellé</th><th>Catégorie</th><th>Date</th><th class="text-end">Montant</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($depenses as $d): ?>
        <tr>
          <td><?= htmlspecialchars($d['libelle']) ?></td>
          <td class="text-muted"><?= htmlspecialchars($d['categorie_depense']) ?></td>
          <td class="text-muted"><?= date('d/m/Y', strtotime($d['date_depense'])) ?></td>
          <td class="text-end fw-semibold"><?= number_format($d['montant'], 0, ',', ' ') ?> F</td>
          <td><button class="btn btn-sm btn-outline-danger" onclick="supprimerDepense(<?= $d['id'] ?>)"><i class="bi bi-trash3"></i></button></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($depenses)): ?>
        <tr><td colspan="5" class="text-center text-muted py-3">Aucune dépense enregistrée ce mois.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Dépense -->
<div class="modal fade" id="modalDepense" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="formDepense">
        <div class="modal-header">
          <h5 class="modal-title">Nouvelle dépense</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Libellé</label>
            <input type="text" class="form-control" name="libelle" required placeholder="Ex : Facture électricité">
          </div>
          <div class="mb-3">
            <label class="form-label">Catégorie</label>
            <input type="text" class="form-control" name="categorie_depense" placeholder="Ex : Loyer, Transport, Électricité...">
          </div>
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label">Montant (F)</label>
              <input type="number" min="0" class="form-control" name="montant" required>
            </div>
            <div class="col-6">
              <label class="form-label">Date</label>
              <input type="date" class="form-control" name="date_depense" value="<?= date('Y-m-d') ?>" required>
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
document.getElementById('formDepense').addEventListener('submit', async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  fd.append('action', 'ajouter');
  const res = await fetch('api/depenses_action.php', { method: 'POST', body: fd });
  const data = await res.json();
  afficherToast(data.message, data.succes ? 'success' : 'danger');
  if (data.succes) setTimeout(() => location.reload(), 600);
});

async function supprimerDepense(id) {
  if (!confirm('Supprimer cette dépense ?')) return;
  const fd = new FormData();
  fd.append('action', 'supprimer');
  fd.append('id', id);
  const res = await fetch('api/depenses_action.php', { method: 'POST', body: fd });
  const data = await res.json();
  afficherToast(data.message, data.succes ? 'success' : 'danger');
  if (data.succes) setTimeout(() => location.reload(), 600);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
