<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();
purgerCorbeille($pdo);

$titre_page = "Tableau de bord";

// ====================================================================
//  Indicateurs
// ====================================================================
$nbProduits   = (int)$pdo->query("SELECT COUNT(*) FROM produits WHERE supprime = 0")->fetchColumn();
$nbCategories = (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE supprime = 0")->fetchColumn();
$nbAlertes    = (int)$pdo->query("SELECT COUNT(*) FROM produits WHERE supprime = 0 AND quantite <= seuil_alerte")->fetchColumn();

// Valeur actuelle du stock : ce que vaut la marchandise en rayon au prix de
// vente, et ce qu'elle a coûté. L'écart est la marge encore « dormante ».
$valeurStock      = $pdo->query(
    "SELECT COALESCE(SUM(quantite * prix_vente), 0) AS vente,
            COALESCE(SUM(quantite * prix_achat), 0) AS achat
       FROM produits WHERE supprime = 0"
)->fetch();
$stockVente       = (float)$valeurStock['vente'];
$stockAchat       = (float)$valeurStock['achat'];
$margePotentielle = $stockVente - $stockAchat;

$venteJour = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM ventes WHERE DATE(date_vente) = CURDATE()")->fetchColumn();
$venteMois = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM ventes WHERE YEAR(date_vente)=YEAR(CURDATE()) AND MONTH(date_vente)=MONTH(CURDATE())")->fetchColumn();

/**
 * Coût d'achat des marchandises réellement vendues. Sans lui, le « bénéfice »
 * se réduit au chiffre d'affaires moins les dépenses : la marchandise vendue
 * n'est comptée nulle part et le résultat est très largement surévalué.
 */
$coutMois = (float)$pdo->query(
    "SELECT COALESCE(SUM(vd.quantite * p.prix_achat), 0)
       FROM vente_details vd
       JOIN ventes v        ON v.id = vd.vente_id
       LEFT JOIN produits p ON p.id = vd.produit_id
      WHERE YEAR(v.date_vente)=YEAR(CURDATE()) AND MONTH(v.date_vente)=MONTH(CURDATE())"
)->fetchColumn();

$depenseMois  = (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM depenses WHERE YEAR(date_depense)=YEAR(CURDATE()) AND MONTH(date_depense)=MONTH(CURDATE())")->fetchColumn();
$beneficeMois = $venteMois - $coutMois - $depenseMois;

// Cumul depuis l'ouverture, même formule que la page Comptabilité.
$venteTotale   = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM ventes")->fetchColumn();
$coutTotal     = (float)$pdo->query(
    "SELECT COALESCE(SUM(vd.quantite * p.prix_achat), 0)
       FROM vente_details vd LEFT JOIN produits p ON p.id = vd.produit_id"
)->fetchColumn();
$depenseTotale = (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM depenses")->fetchColumn();
$beneficeTotal = $venteTotale - $coutTotal - $depenseTotale;

// ====================================================================
//  Séries sur 12 mois : chiffre d'affaires et bénéfice
// ====================================================================
const NB_MOIS_GRAPHIQUE = 12;
$debutPeriode = date('Y-m-01', strtotime('first day of -' . (NB_MOIS_GRAPHIQUE - 1) . ' month'));

$ventesParMois = $pdo->prepare(
    "SELECT DATE_FORMAT(date_vente, '%Y-%m') AS mois, SUM(total) AS valeur
       FROM ventes WHERE date_vente >= ? GROUP BY mois"
);
$ventesParMois->execute([$debutPeriode]);
$ventesParMois = array_column($ventesParMois->fetchAll(), 'valeur', 'mois');

$coutsParMois = $pdo->prepare(
    "SELECT DATE_FORMAT(v.date_vente, '%Y-%m') AS mois,
            SUM(vd.quantite * COALESCE(p.prix_achat, 0)) AS valeur
       FROM vente_details vd
       JOIN ventes v        ON v.id = vd.vente_id
       LEFT JOIN produits p ON p.id = vd.produit_id
      WHERE v.date_vente >= ? GROUP BY mois"
);
$coutsParMois->execute([$debutPeriode]);
$coutsParMois = array_column($coutsParMois->fetchAll(), 'valeur', 'mois');

$depensesParMois = $pdo->prepare(
    "SELECT DATE_FORMAT(date_depense, '%Y-%m') AS mois, SUM(montant) AS valeur
       FROM depenses WHERE date_depense >= ? GROUP BY mois"
);
$depensesParMois->execute([$debutPeriode]);
$depensesParMois = array_column($depensesParMois->fetchAll(), 'valeur', 'mois');

$serieVentes   = serieMensuelle($ventesParMois, NB_MOIS_GRAPHIQUE);
$serieDepenses = serieMensuelle($depensesParMois, NB_MOIS_GRAPHIQUE);
$serieCouts    = serieMensuelle($coutsParMois, NB_MOIS_GRAPHIQUE);

// Bénéfice = ventes − coût des marchandises vendues − dépenses.
$serieBenefice = [];
foreach ($serieVentes['valeurs'] as $i => $ca) {
    $serieBenefice[] = round($ca - $serieCouts['valeurs'][$i] - $serieDepenses['valeurs'][$i]);
}

// Dépenses : 6 derniers mois seulement, pour des colonnes lisibles.
$depensesLibelles = array_slice($serieDepenses['libelles'], -6);
$depensesValeurs  = array_slice($serieDepenses['valeurs'], -6);

// ====================================================================
//  Répartition de la valeur du stock par catégorie
// ====================================================================
// Six segments au maximum : au-delà, un anneau ne se lit plus. Le reste est
// regroupé sous « Autres » plutôt que de générer de nouvelles teintes.
const MAX_SEGMENTS = 6;

$repartition = $pdo->query(
    "SELECT COALESCE(c.nom, 'Non classé') AS categorie,
            SUM(p.quantite * p.prix_vente)  AS valeur
       FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
      WHERE p.supprime = 0
      GROUP BY categorie
     HAVING valeur > 0
      ORDER BY valeur DESC"
)->fetchAll();

$segments = array_slice($repartition, 0, MAX_SEGMENTS - 1);
$reste    = array_slice($repartition, MAX_SEGMENTS - 1);
if (count($reste) === 1) {
    $segments[] = $reste[0];           // une seule catégorie restante : pas de « Autres »
} elseif ($reste) {
    $segments[] = ['categorie' => 'Autres (' . count($reste) . ')', 'valeur' => array_sum(array_column($reste, 'valeur'))];
}

// ====================================================================
//  Articles les plus vendus
// ====================================================================
$topArticles = $pdo->query(
    "SELECT nom_produit, SUM(quantite) AS quantite, SUM(sous_total) AS chiffre
       FROM vente_details
      GROUP BY nom_produit
      ORDER BY quantite DESC
      LIMIT 5"
)->fetchAll();
$topArticles = array_reverse($topArticles); // barres horizontales : plus grand en haut

// ====================================================================
//  Tableaux
// ====================================================================
$stockBas = $pdo->query(
    "SELECT p.nom, p.quantite, p.seuil_alerte, c.nom AS categorie
       FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
      WHERE p.supprime = 0 AND p.quantite <= p.seuil_alerte
      ORDER BY p.quantite ASC LIMIT 6"
)->fetchAll();

$dernieresVentes = $pdo->query("SELECT id, total, date_vente, client FROM ventes ORDER BY date_vente DESC LIMIT 6")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- ============================== Indicateurs ============================== -->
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
      <div class="stat-detail">Achat <?= montant($stockAchat) ?> · marge à venir <?= montant($margePotentielle) ?></div>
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
</div>

<!-- ================= Évolution des ventes + répartition du stock ================= -->
<div class="row g-3 mt-1">
  <div class="col-xl-8">
    <div class="panel h-100">
      <div class="panel-header">
        <div>
          <h2><i class="bi bi-activity"></i> Chiffre d'affaires et bénéfice</h2>
          <p class="panel-sub">Sur les <?= NB_MOIS_GRAPHIQUE ?> derniers mois</p>
        </div>
        <button class="btn btn-sm btn-outline-secondary" type="button" aria-pressed="false"
                title="Afficher les données"
                data-tableau-cible="tableauVentes" data-graphique="grapheVentes">
          <i class="bi bi-table"></i>
        </button>
      </div>

      <div id="grapheVentes"></div>

      <div id="tableauVentes" hidden>
        <div class="table-responsive">
          <table class="table table-sm table-vcenter mb-0 tabulaire">
            <caption class="visually-hidden">Chiffre d'affaires et bénéfice par mois</caption>
            <thead><tr><th scope="col">Mois</th><th scope="col" class="text-end">Chiffre d'affaires</th><th scope="col" class="text-end">Bénéfice</th></tr></thead>
            <tbody>
            <?php foreach ($serieVentes['libelles'] as $i => $libelle): ?>
              <tr>
                <th scope="row" class="fw-normal"><?= e($libelle) ?></th>
                <td class="text-end"><?= montant($serieVentes['valeurs'][$i]) ?></td>
                <td class="text-end <?= $serieBenefice[$i] < 0 ? 'text-danger' : '' ?>"><?= montant($serieBenefice[$i]) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="panel h-100">
      <div class="panel-header">
        <div>
          <h2><i class="bi bi-pie-chart"></i> Valeur du stock</h2>
          <p class="panel-sub">Par catégorie, au prix de vente</p>
        </div>
      </div>

      <?php if (empty($segments)): ?>
        <p class="empty-note mb-0">Aucun article en stock.</p>
      <?php else: ?>
        <div id="grapheStock"></div>
        <?php // Légende chiffrée en HTML : la valeur reste lisible même sans
              // distinguer les couleurs, et sans dépendre du survol. ?>
        <ul class="legende-viz">
          <?php $totalSegments = array_sum(array_column($segments, 'valeur')); ?>
          <?php foreach ($segments as $i => $s): ?>
            <li>
              <span class="legende-puce" data-serie="<?= $i ?>" aria-hidden="true"></span>
              <span class="legende-nom"><?= e($s['categorie']) ?></span>
              <span class="legende-valeur">
                <?= montant($s['valeur']) ?>
                <small><?= $totalSegments > 0 ? round($s['valeur'] / $totalSegments * 100) : 0 ?> %</small>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ===================== Dépenses + articles les plus vendus ===================== -->
<div class="row g-3 mt-1">
  <div class="col-xl-6">
    <div class="panel h-100">
      <div class="panel-header">
        <div>
          <h2><i class="bi bi-wallet2"></i> Dépenses mensuelles</h2>
          <p class="panel-sub">Sur les 6 derniers mois</p>
        </div>
        <button class="btn btn-sm btn-outline-secondary" type="button" aria-pressed="false"
                title="Afficher les données"
                data-tableau-cible="tableauDepenses" data-graphique="grapheDepenses">
          <i class="bi bi-table"></i>
        </button>
      </div>

      <div id="grapheDepenses"></div>

      <div id="tableauDepenses" hidden>
        <div class="table-responsive">
          <table class="table table-sm table-vcenter mb-0 tabulaire">
            <caption class="visually-hidden">Dépenses par mois</caption>
            <thead><tr><th scope="col">Mois</th><th scope="col" class="text-end">Dépenses</th></tr></thead>
            <tbody>
            <?php foreach ($depensesLibelles as $i => $libelle): ?>
              <tr><th scope="row" class="fw-normal"><?= e($libelle) ?></th><td class="text-end"><?= montant($depensesValeurs[$i]) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-6">
    <div class="panel h-100">
      <div class="panel-header">
        <div>
          <h2><i class="bi bi-trophy"></i> Articles les plus vendus</h2>
          <p class="panel-sub">En quantité, depuis le début</p>
        </div>
        <?php if ($topArticles): ?>
          <button class="btn btn-sm btn-outline-secondary" type="button" aria-pressed="false"
                  title="Afficher les données"
                  data-tableau-cible="tableauTop" data-graphique="grapheTop">
            <i class="bi bi-table"></i>
          </button>
        <?php endif; ?>
      </div>

      <?php if (empty($topArticles)): ?>
        <p class="empty-note mb-0">Aucune vente enregistrée pour le moment.</p>
      <?php else: ?>
        <div id="grapheTop"></div>

        <div id="tableauTop" hidden>
          <div class="table-responsive">
            <table class="table table-sm table-vcenter mb-0 tabulaire">
              <caption class="visually-hidden">Articles les plus vendus</caption>
              <thead><tr><th scope="col">Article</th><th scope="col" class="text-end">Quantité</th><th scope="col" class="text-end">Chiffre d'affaires</th></tr></thead>
              <tbody>
              <?php foreach (array_reverse($topArticles) as $a): ?>
                <tr>
                  <th scope="row" class="fw-normal"><?= e($a['nom_produit']) ?></th>
                  <td class="text-end"><?= (int)$a['quantite'] ?></td>
                  <td class="text-end"><?= montant($a['chiffre']) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ========================= Stock bas + dernières ventes ========================= -->
<div class="row g-3 mt-1">
  <div class="col-lg-6">
    <div class="panel h-100">
      <div class="panel-header">
        <h2>
          <i class="bi bi-exclamation-triangle text-warning"></i> Stock bas
          <?php if ($nbAlertes > 0): ?>
            <span class="badge text-bg-danger ms-1"><?= $nbAlertes ?></span>
          <?php endif; ?>
        </h2>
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
                  <span class="badge <?= (int)$p['quantite'] === 0 ? 'text-bg-danger' : 'text-bg-warning' ?>"><?= (int)$p['quantite'] ?></span>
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
                <td class="text-secondary">#<?= (int)$v['id'] ?></td>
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

<script src="assets/vendor/apexcharts/apexcharts.min.js"></script>
<script src="assets/js/graphiques.js"></script>
<script>
// jsonPourScript() échappe les chevrons : un nom d'article contenant une
// balise de fermeture de script ne peut donc pas interrompre ce bloc.
// (Ne jamais écrire cette séquence en toutes lettres ici : l'analyseur HTML
//  ferme la balise même à l'intérieur d'un commentaire JavaScript.)
const DONNEES = <?= jsonPourScript([
    'moisLibelles'     => $serieVentes['libelles'],
    'ventes'           => $serieVentes['valeurs'],
    'benefice'         => $serieBenefice,
    'depensesLibelles' => $depensesLibelles,
    'depenses'         => $depensesValeurs,
    'stockLibelles'    => array_column($segments, 'categorie'),
    'stockValeurs'     => array_map(static fn ($v) => round((float)$v), array_column($segments, 'valeur')),
    'topLibelles'      => array_column($topArticles, 'nom_produit'),
    'topValeurs'       => array_map('intval', array_column($topArticles, 'quantite')),
]) ?>;

graphiqueAire('#grapheVentes', DONNEES.moisLibelles, [
  { name: "Chiffre d'affaires", data: DONNEES.ventes },
  { name: 'Bénéfice',           data: DONNEES.benefice },
]);

graphiqueColonnes('#grapheDepenses', DONNEES.depensesLibelles, DONNEES.depenses, 'Dépenses');

if (document.querySelector('#grapheStock')) {
  graphiqueAnneau('#grapheStock', DONNEES.stockLibelles, DONNEES.stockValeurs);
  // La légende HTML reprend exactement les teintes du graphique, dans l'ordre.
  document.querySelectorAll('.legende-puce').forEach((puce) => {
    puce.style.backgroundColor = PALETTE[Number(puce.dataset.serie) % PALETTE.length];
  });
}

if (document.querySelector('#grapheTop')) {
  graphiqueBarres('#grapheTop', DONNEES.topLibelles, DONNEES.topValeurs, 'Quantité vendue', {
    entiers: true,
    formateurValeur: (valeur) => valeur.toLocaleString('fr-FR') + ' unité' + (valeur > 1 ? 's' : ''),
  });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
