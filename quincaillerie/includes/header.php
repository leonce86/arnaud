<?php
require_once __DIR__ . '/auth.php';
exigerConnexion();
$page_actuelle = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($titre_page) ? htmlspecialchars($titre_page) . ' — ' : '' ?>Quincaillerie</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Work+Sans:wght@400;500;600&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="app-shell">

  <!-- Barre latérale (pegboard) -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <span class="brand-mark"><i class="bi bi-nut-fill"></i></span>
      <div>
        <div class="brand-title">Quincaillerie</div>
        <div class="brand-sub">Gestion & Comptabilité</div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <a href="index.php" class="nav-link <?= $page_actuelle === 'index.php' ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2"></i><span>Tableau de bord</span>
      </a>
      <a href="vendre.php" class="nav-link <?= $page_actuelle === 'vendre.php' ? 'active' : '' ?>">
        <i class="bi bi-cash-coin"></i><span>Vendre</span>
      </a>
      <a href="produits.php" class="nav-link <?= $page_actuelle === 'produits.php' ? 'active' : '' ?>">
        <i class="bi bi-box-seam"></i><span>Matériel disponible</span>
      </a>
      <a href="categories.php" class="nav-link <?= $page_actuelle === 'categories.php' ? 'active' : '' ?>">
        <i class="bi bi-tags"></i><span>Catégories</span>
      </a>
      <a href="inventaire.php" class="nav-link <?= $page_actuelle === 'inventaire.php' ? 'active' : '' ?>">
        <i class="bi bi-calendar3"></i><span>Inventaire des ventes</span>
      </a>
      <a href="comptabilite.php" class="nav-link <?= $page_actuelle === 'comptabilite.php' ? 'active' : '' ?>">
        <i class="bi bi-graph-up-arrow"></i><span>Comptabilité</span>
      </a>
      <a href="corbeille.php" class="nav-link <?= $page_actuelle === 'corbeille.php' ? 'active' : '' ?>">
        <i class="bi bi-trash3"></i><span>Corbeille</span>
      </a>
      <a href="backup.php" class="nav-link <?= $page_actuelle === 'backup.php' ? 'active' : '' ?>">
        <i class="bi bi-cloud-arrow-down"></i><span>Sauvegarde</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <a href="logout.php" class="nav-link text-danger-emphasis">
        <i class="bi bi-box-arrow-left"></i><span>Déconnexion</span>
      </a>
    </div>
  </aside>

  <!-- Contenu principal -->
  <div class="main-area">
    <header class="topbar">
      <button class="btn-burger d-lg-none" id="btnBurger" aria-label="Ouvrir le menu">
        <i class="bi bi-list"></i>
      </button>
      <h1 class="topbar-title"><?= isset($titre_page) ? htmlspecialchars($titre_page) : '' ?></h1>
      <div class="topbar-user">
        <i class="bi bi-person-circle"></i>
        <span><?= htmlspecialchars($_SESSION['utilisateur_nom'] ?? '') ?></span>
      </div>
    </header>
    <main class="content">
