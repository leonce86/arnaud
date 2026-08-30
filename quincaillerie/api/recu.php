<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
if (!estConnecte()) { http_response_code(403); exit('Accès refusé'); }

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT v.*, u.nom AS vendeur FROM ventes v LEFT JOIN utilisateurs u ON u.id = v.utilisateur_id WHERE v.id = ?");
$stmt->execute([$id]);
$vente = $stmt->fetch();

if (!$vente) { echo '<p class="text-danger">Vente introuvable.</p>'; exit; }

$stmtDetails = $pdo->prepare("SELECT * FROM vente_details WHERE vente_id = ?");
$stmtDetails->execute([$id]);
$lignes = $stmtDetails->fetchAll();
?>
<div class="recu-ticket">
  <div class="recu-header">
    <div class="brand-mark"><i class="bi bi-nut-fill"></i></div>
    <h4>Quincaillerie</h4>
    <p class="text-muted mb-0">Reçu N° #<?= $vente['id'] ?></p>
    <p class="text-muted small"><?= date('d/m/Y à H:i', strtotime($vente['date_vente'])) ?></p>
  </div>
  <hr>
  <p class="mb-1"><strong>Client :</strong> <?= htmlspecialchars($vente['client']) ?></p>
  <p class="mb-1"><strong>Vendeur :</strong> <?= htmlspecialchars($vente['vendeur'] ?? '—') ?></p>
  <p class="mb-2"><strong>Paiement :</strong> <?= htmlspecialchars(str_replace('_',' ', $vente['mode_paiement'])) ?></p>
  <table class="table table-sm">
    <thead><tr><th>Article</th><th class="text-end">Qté</th><th class="text-end">P.U.</th><th class="text-end">Total</th></tr></thead>
    <tbody>
    <?php foreach ($lignes as $l): ?>
      <tr>
        <td><?= htmlspecialchars($l['nom_produit']) ?></td>
        <td class="text-end"><?= $l['quantite'] ?></td>
        <td class="text-end"><?= number_format($l['prix_unitaire'], 0, ',', ' ') ?></td>
        <td class="text-end"><?= number_format($l['sous_total'], 0, ',', ' ') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <hr>
  <div class="d-flex justify-content-between fs-5">
    <strong>TOTAL</strong>
    <strong><?= number_format($vente['total'], 0, ',', ' ') ?> F CFA</strong>
  </div>
  <p class="text-center text-muted small mt-3">Merci de votre confiance !</p>
</div>
