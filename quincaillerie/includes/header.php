<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/securite.php';
require_once __DIR__ . '/fonctions.php';
exigerConnexion();

$page_actuelle = basename($_SERVER['PHP_SELF']);

/** Marque le lien du menu correspondant à la page affichée. */
function lienActif(string $fichier): string {
    return basename($_SERVER['PHP_SELF']) === $fichier ? ' active' : '';
}

// Menu principal : un seul endroit à modifier pour ajouter une rubrique.
$menu = [
    ['index.php',        'bi-grid-1x2',        'Tableau de bord'],
    ['vendre.php',       'bi-cash-coin',       'Vendre'],
    ['produits.php',     'bi-box-seam',        'Matériel disponible'],
    ['categories.php',   'bi-tags',            'Catégories'],
    ['inventaire.php',   'bi-calendar3',       'Inventaire des ventes'],
    ['comptabilite.php', 'bi-graph-up-arrow',  'Comptabilité'],
    ['corbeille.php',    'bi-trash3',          'Corbeille'],
    ['backup.php',       'bi-cloud-arrow-down','Sauvegarde'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= htmlspecialchars(jetonCsrf()) ?>">
<title><?= isset($titre_page) ? htmlspecialchars($titre_page) . ' — ' : '' ?>Quincaillerie</title>

<!-- Tabler (template libre MIT) et Bootstrap Icons, servis en local :
     l'application reste utilisable sans connexion internet. -->
<link rel="stylesheet" href="assets/vendor/tabler/tabler.min.css">
<link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="page">

  <!-- Barre latérale -->
  <aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
    <div class="container-fluid">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
              data-bs-target="#menuPrincipal" aria-controls="menuPrincipal"
              aria-expanded="false" aria-label="Ouvrir le menu">
        <span class="navbar-toggler-icon"></span>
      </button>

      <h1 class="navbar-brand navbar-brand-autodark">
        <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none">
          <span class="brand-mark"><i class="bi bi-nut-fill"></i></span>
          <span>
            <span class="brand-title">Quincaillerie</span>
            <span class="brand-sub d-block">Gestion &amp; Comptabilité</span>
          </span>
        </a>
      </h1>

      <!-- Compte : visible en haut à droite sur mobile -->
      <div class="navbar-nav flex-row d-lg-none">
        <div class="nav-item dropdown">
          <a href="#" class="nav-link d-flex lh-1 p-0 px-2" data-bs-toggle="dropdown" aria-label="Menu du compte">
            <span class="avatar avatar-sm"><i class="bi bi-person"></i></span>
          </a>
          <div class="dropdown-menu dropdown-menu-end">
            <a href="profil.php" class="dropdown-item"><i class="bi bi-person-gear me-2"></i>Mon compte</a>
            <a href="logout.php" class="dropdown-item text-danger"><i class="bi bi-box-arrow-left me-2"></i>Déconnexion</a>
          </div>
        </div>
      </div>

      <div class="collapse navbar-collapse" id="menuPrincipal">
        <ul class="navbar-nav pt-lg-3">
          <?php foreach ($menu as [$fichier, $icone, $libelle]): ?>
            <li class="nav-item<?= lienActif($fichier) ?>">
              <a class="nav-link" href="<?= $fichier ?>">
                <span class="nav-link-icon"><i class="bi <?= $icone ?>"></i></span>
                <span class="nav-link-title"><?= $libelle ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>

        <div class="mt-auto pb-3 d-none d-lg-block">
          <a href="profil.php" class="nav-link<?= lienActif('profil.php') ?>">
            <span class="nav-link-icon"><i class="bi bi-person-gear"></i></span>
            <span class="nav-link-title">Mon compte</span>
          </a>
          <a href="logout.php" class="nav-link text-danger">
            <span class="nav-link-icon"><i class="bi bi-box-arrow-left"></i></span>
            <span class="nav-link-title">Déconnexion</span>
          </a>
        </div>
      </div>
    </div>
  </aside>

  <!-- Contenu principal -->
  <div class="page-wrapper">
    <div class="page-header d-print-none">
      <div class="container-xl">
        <div class="row align-items-center g-2">
          <div class="col">
            <h2 class="page-title"><?= isset($titre_page) ? htmlspecialchars($titre_page) : '' ?></h2>
            <div class="page-subtitle text-secondary"><?= ucfirst(strftime_fr()) ?></div>
          </div>
          <div class="col-auto d-none d-lg-block">
            <span class="topbar-user">
              <i class="bi bi-person-circle"></i>
              <span><?= htmlspecialchars($_SESSION['utilisateur_nom'] ?? '') ?></span>
              <span class="badge bg-secondary-lt ms-1"><?= htmlspecialchars($_SESSION['utilisateur_role'] ?? '') ?></span>
            </span>
          </div>
        </div>
      </div>
    </div>

    <div class="page-body">
      <div class="container-xl">
