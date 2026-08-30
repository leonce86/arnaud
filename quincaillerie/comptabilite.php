<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();

$titre_page = "Comptabilité";

// Le mois vient de l'URL : on n'accepte que le format « AAAA-MM ».
$mois = $_GET['mois'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mois)) {
    $mois = date('Y-m');
}
// Comparés à YEAR()/MONTH() qui renvoient des entiers, « 08 » et « 8 » ne
// sont pas équivalents pour tous les moteurs : on force le type ici.
[$annee, $moisNum] = array_map('intval', explode('-', $mois));

$stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) AS total FROM ventes WHERE YEAR(date_vente)=? AND MONTH(date_vente)=?");
executerAvecEntiers($stmt, [$annee, $moisNum]);
$totalVentes = $stmt->fetch()['total'];

$stmt = $pdo->prepare("
  SELECT COALESCE(SUM(vd.quantite * p.prix_achat),0) AS cout
  FROM vente_details vd
  JOIN ventes v ON v.id = vd.vente_id
  LEFT JOIN produits p ON p.id = vd.produit_id
  WHERE YEAR(v.date_vente)=? AND MONTH(v.date_vente)=?
");
executerAvecEntiers($stmt, [$annee, $moisNum]);
$coutMarchandises = $stmt->fetch()['cout'];

$stmt = $pdo->prepare("SELECT * FROM depenses WHERE YEAR(date_depense)=? AND MONTH(date_depense)=? ORDER BY date_depense DESC");
executerAvecEntiers($stmt, [$annee, $moisNum]);
$depenses = $stmt->fetchAll();
$totalDepenses = array_sum(array_column($depenses, 'montant'));

$margeBrute  = $totalVentes - $coutMarchandises;
$beneficeNet = $margeBrute - $totalDepenses;

// --------------------------------------------------------------------
//  Répartition des dépenses du mois par catégorie (six parts au maximum)
// --------------------------------------------------------------------
const MAX_PARTS_DEPENSES = 6;

$stmt = $pdo->prepare(
    "SELECT categorie_depense AS categorie, SUM(montant) AS valeur
       FROM depenses
      WHERE YEAR(date_depense)=? AND MONTH(date_depense)=?
      GROUP BY categorie_depense
      ORDER BY valeur DESC"
);
executerAvecEntiers($stmt, [$annee, $moisNum]);
$partsDepenses = $stmt->fetchAll();

$reste = array_slice($partsDepenses, MAX_PARTS_DEPENSES - 1);
if (count($reste) > 1) {
    $partsDepenses = array_slice($partsDepenses, 0, MAX_PARTS_DEPENSES - 1);
    $partsDepenses[] = ['categorie' => 'Autres (' . count($reste) . ')', 'valeur' => array_sum(array_column($reste, 'valeur'))];
}

// --------------------------------------------------------------------
//  Bénéfice net des 6 derniers mois, pour situer le mois consulté
// --------------------------------------------------------------------
const NB_MOIS_RESULTAT = 6;
$debutResultat = date('Y-m-01', strtotime("first day of -" . (NB_MOIS_RESULTAT - 1) . " month", strtotime($mois . '-01')));
$finResultat   = date('Y-m-t', strtotime($mois . '-01'));

$parMois = static function (PDO $pdo, string $sql, string $debut, string $fin): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$debut, $fin]);
    return array_column($stmt->fetchAll(), 'valeur', 'mois');
};

$ventesMensuelles = $parMois($pdo,
    "SELECT DATE_FORMAT(date_vente, '%Y-%m') AS mois, SUM(total) AS valeur
       FROM ventes WHERE date_vente >= ? AND date_vente <= ? GROUP BY mois",
    $debutResultat, $finResultat . ' 23:59:59');

$coutsMensuels = $parMois($pdo,
    "SELECT DATE_FORMAT(v.date_vente, '%Y-%m') AS mois,
            SUM(vd.quantite * COALESCE(p.prix_achat, 0)) AS valeur
       FROM vente_details vd
       JOIN ventes v        ON v.id = vd.vente_id
       LEFT JOIN produits p ON p.id = vd.produit_id
      WHERE v.date_vente >= ? AND v.date_vente <= ? GROUP BY mois",
    $debutResultat, $finResultat . ' 23:59:59');

$depensesMensuelles = $parMois($pdo,
    "SELECT DATE_FORMAT(date_depense, '%Y-%m') AS mois, SUM(montant) AS valeur
       FROM depenses WHERE date_depense >= ? AND date_depense <= ? GROUP BY mois",
    $debutResultat, $finResultat);

$libellesResultat = $valeursResultat = [];
for ($i = NB_MOIS_RESULTAT - 1; $i >= 0; $i--) {
    $horodatage = strtotime("first day of -$i month", strtotime($mois . '-01'));
    $cle        = date('Y-m', $horodatage);
    $libellesResultat[] = mb_substr(MOIS_FR[(int)date('n', $horodatage)], 0, 4) . '. ' . date('y', $horodatage);
    $valeursResultat[]  = round(
        (float)($ventesMensuelles[$cle] ?? 0)
        - (float)($coutsMensuels[$cle] ?? 0)
        - (float)($depensesMensuelles[$cle] ?? 0)
    );
}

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
      <div><div class="stat-value"><?= montant($totalVentes) ?></div><div class="stat-label">Chiffre d'affaires</div></div>
    </div>
    <div class="stat-card stat-card--blue">
      <i class="bi bi-box-arrow-down"></i>
      <div><div class="stat-value"><?= montant($coutMarchandises) ?></div><div class="stat-label">Coût des marchandises</div><div class="stat-detail">Marge brute <?= montant($margeBrute) ?></div></div>
    </div>
    <div class="stat-card stat-card--red">
      <i class="bi bi-receipt-cutoff"></i>
      <div><div class="stat-value"><?= montant($totalDepenses) ?></div><div class="stat-label">Dépenses diverses</div></div>
    </div>
    <div class="stat-card stat-card--green">
      <i class="bi bi-piggy-bank"></i>
      <div><div class="stat-value <?= $beneficeNet < 0 ? 'stat-value--negatif' : '' ?>"><?= montant($beneficeNet) ?></div><div class="stat-label">Bénéfice net du mois</div></div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-xl-7">
    <div class="panel h-100">
      <div class="panel-header">
        <div>
          <h2><i class="bi bi-bar-chart-line"></i> Bénéfice net mensuel</h2>
          <p class="panel-sub">Sur les <?= NB_MOIS_RESULTAT ?> mois jusqu'à <?= e(moisEnLettres($mois)) ?></p>
        </div>
        <button class="btn btn-sm btn-outline-secondary" type="button" aria-pressed="false"
                title="Afficher les données"
                data-tableau-cible="tableauResultat" data-graphique="grapheResultat">
          <i class="bi bi-table"></i>
        </button>
      </div>

      <div id="grapheResultat"></div>

      <div id="tableauResultat" hidden>
        <div class="table-responsive">
          <table class="table table-sm table-vcenter mb-0 tabulaire">
            <caption class="visually-hidden">Bénéfice net par mois</caption>
            <thead><tr><th scope="col">Mois</th><th scope="col" class="text-end">Bénéfice net</th></tr></thead>
            <tbody>
            <?php foreach ($libellesResultat as $i => $libelle): ?>
              <tr>
                <th scope="row" class="fw-normal"><?= e($libelle) ?></th>
                <td class="text-end <?= $valeursResultat[$i] < 0 ? 'text-danger' : '' ?>"><?= montant($valeursResultat[$i]) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-5">
    <div class="panel h-100">
      <div class="panel-header">
        <div>
          <h2><i class="bi bi-pie-chart"></i> Dépenses par catégorie</h2>
          <p class="panel-sub"><?= e(moisEnLettres($mois)) ?></p>
        </div>
      </div>

      <?php if (empty($partsDepenses)): ?>
        <p class="empty-note mb-0">Aucune dépense enregistrée ce mois-ci.</p>
      <?php else: ?>
        <div id="grapheDepensesCat"></div>
        <ul class="legende-viz">
          <?php $totalParts = array_sum(array_column($partsDepenses, 'valeur')); ?>
          <?php foreach ($partsDepenses as $i => $part): ?>
            <li>
              <span class="legende-puce" data-serie="<?= $i ?>" aria-hidden="true"></span>
              <span class="legende-nom"><?= e($part['categorie']) ?></span>
              <span class="legende-valeur">
                <?= montant($part['valeur']) ?>
                <small><?= $totalParts > 0 ? round($part['valeur'] / $totalParts * 100) : 0 ?> %</small>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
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

<script src="assets/vendor/apexcharts/apexcharts.min.js"></script>
<script src="assets/js/graphiques.js"></script>
<script>
const DONNEES_COMPTA = <?= jsonPourScript([
    'moisLibelles'   => $libellesResultat,
    'benefice'       => $valeursResultat,
    'depenseNoms'    => array_column($partsDepenses, 'categorie'),
    'depenseValeurs' => array_map(static fn ($v) => round((float)$v), array_column($partsDepenses, 'valeur')),
]) ?>;

// Le bénéfice peut être négatif : des colonnes suffisent, l'axe passe sous zéro.
graphiqueColonnes('#grapheResultat', DONNEES_COMPTA.moisLibelles, DONNEES_COMPTA.benefice, 'Bénéfice net');

if (document.querySelector('#grapheDepensesCat')) {
  graphiqueAnneau('#grapheDepensesCat', DONNEES_COMPTA.depenseNoms, DONNEES_COMPTA.depenseValeurs, 'Total dépensé');
  document.querySelectorAll('.legende-puce').forEach((puce) => {
    puce.style.backgroundColor = PALETTE[Number(puce.dataset.serie) % PALETTE.length];
  });
}
</script>

<script>
document.getElementById('formDepense').addEventListener('submit', async function (e) {
  e.preventDefault();
  const donnees = new FormData(this);
  donnees.set('action', 'ajouter');
  await envoyerEtRafraichir('api/depenses_action.php', donnees);
});

async function supprimerDepense(id) {
  if (!confirm('Supprimer cette dépense ?')) return;
  await envoyerEtRafraichir('api/depenses_action.php', { action: 'supprimer', id });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
