<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/securite.php';

if (estConnecte()) {
    header('Location: index.php');
    exit;
}

// Anti-force brute : au-delà de MAX_TENTATIVES échecs depuis la même adresse
// IP en moins de FENETRE_BLOCAGE secondes, les essais sont refusés.
const MAX_TENTATIVES   = 5;
const FENETRE_BLOCAGE  = 900; // 15 minutes

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$erreur = '';

/** Nombre d'échecs récents pour cette adresse IP. */
function tentativesRecentes(PDO $pdo, string $ip): int {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM tentatives_connexion
          WHERE ip = ? AND date_tentative > DATE_SUB(NOW(), INTERVAL " . FENETRE_BLOCAGE . " SECOND)"
    );
    $stmt->execute([$ip]);
    return (int) $stmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!jetonCsrfValide($_POST['csrf_token'] ?? null)) {
        $erreur = "Session expirée, veuillez réessayer.";
    } elseif (tentativesRecentes($pdo, $ip) >= MAX_TENTATIVES) {
        $erreur = "Trop de tentatives échouées. Réessayez dans 15 minutes.";
    } else {
        $email = trim($_POST['email'] ?? '');
        $mdp   = $_POST['mot_de_passe'] ?? '';

        $stmt = $pdo->prepare("SELECT id, nom, mot_de_passe, role FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        $utilisateur = $stmt->fetch();

        if ($utilisateur && password_verify($mdp, $utilisateur['mot_de_passe'])) {
            // Nouvel identifiant de session : empêche la fixation de session,
            // où un attaquant impose à l'avance l'identifiant de la victime.
            session_regenerate_id(true);

            $_SESSION['utilisateur_id']   = $utilisateur['id'];
            $_SESSION['utilisateur_nom']  = $utilisateur['nom'];
            $_SESSION['utilisateur_role'] = $utilisateur['role'];
            $_SESSION['derniere_activite'] = time();

            // Rehachage si le coût bcrypt par défaut de PHP a évolué.
            if (password_needs_rehash($utilisateur['mot_de_passe'], PASSWORD_DEFAULT)) {
                $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?")
                    ->execute([password_hash($mdp, PASSWORD_DEFAULT), $utilisateur['id']]);
            }

            $pdo->prepare("DELETE FROM tentatives_connexion WHERE ip = ?")->execute([$ip]);

            header('Location: index.php');
            exit;
        }

        $pdo->prepare("INSERT INTO tentatives_connexion (ip, email) VALUES (?, ?)")->execute([$ip, $email]);
        // Message volontairement identique dans les deux cas : préciser
        // « email inconnu » révélerait quels comptes existent.
        $erreur = "Email ou mot de passe incorrect.";
    }
}

// Affiche le rappel des identifiants par défaut tant que le mot de passe
// « admin123 » d'origine n'a pas été changé, et uniquement dans ce cas.
$motDePasseParDefaut = false;
try {
    $hash = $pdo->query("SELECT mot_de_passe FROM utilisateurs WHERE email = 'admin@quincaillerie.local'")->fetchColumn();
    $motDePasseParDefaut = $hash && password_verify('admin123', $hash);
} catch (PDOException $e) {
    error_log('[quincaillerie] ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — Quincaillerie</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
  <div class="login-card">
    <div class="login-brand">
      <span class="brand-mark"><i class="bi bi-nut-fill"></i></span>
      <div class="brand-title">Quincaillerie</div>
      <div class="brand-sub">Connectez-vous pour gérer votre boutique</div>
    </div>

    <?php if ($erreur): ?>
      <div class="alert alert-danger py-2"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(jetonCsrf()) ?>">
      <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input type="email" id="email" name="email" class="form-control" required autofocus
               autocomplete="username" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label" for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control" required
               autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-primary w-100">Se connecter</button>
    </form>

    <?php if ($motDePasseParDefaut): ?>
      <p class="login-hint">
        Identifiants par défaut : <code>admin@quincaillerie.local</code> / <code>admin123</code><br>
        <strong class="text-danger">Changez ce mot de passe dès votre première connexion</strong>
        (menu « Mon compte » une fois connecté) : ce rappel disparaîtra automatiquement.
      </p>
    <?php endif; ?>
  </div>
</body>
</html>
