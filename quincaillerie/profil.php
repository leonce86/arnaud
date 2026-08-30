<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/securite.php';
exigerConnexion();

$titre_page = "Mon compte";

const LONGUEUR_MIN_MDP = 8;

$message = null;
$type    = 'danger';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!jetonCsrfValide($_POST['csrf_token'] ?? null)) {
        $message = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
    } else {
        $actuel     = $_POST['mot_de_passe_actuel'] ?? '';
        $nouveau    = $_POST['nouveau_mot_de_passe'] ?? '';
        $confirmation = $_POST['confirmation'] ?? '';

        $stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = ?");
        $stmt->execute([$_SESSION['utilisateur_id']]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($actuel, $hash)) {
            $message = 'Le mot de passe actuel est incorrect.';
        } elseif (mb_strlen($nouveau) < LONGUEUR_MIN_MDP) {
            $message = 'Le nouveau mot de passe doit contenir au moins ' . LONGUEUR_MIN_MDP . ' caractères.';
        } elseif ($nouveau !== $confirmation) {
            $message = 'Le nouveau mot de passe et sa confirmation ne correspondent pas.';
        } elseif ($nouveau === $actuel) {
            $message = "Le nouveau mot de passe doit être différent de l'ancien.";
        } else {
            $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?")
                ->execute([password_hash($nouveau, PASSWORD_DEFAULT), $_SESSION['utilisateur_id']]);

            // Nouvel identifiant de session : une session éventuellement
            // volée avec l'ancien mot de passe cesse d'être valide.
            session_regenerate_id(true);

            $message = 'Mot de passe modifié avec succès.';
            $type    = 'success';
        }
    }
}

$stmt = $pdo->prepare("SELECT nom, email, role, date_creation FROM utilisateurs WHERE id = ?");
$stmt->execute([$_SESSION['utilisateur_id']]);
$utilisateur = $stmt->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="panel h-100">
      <div class="panel-header">
        <h2><i class="bi bi-person-badge"></i> Informations</h2>
      </div>
      <dl class="row mb-0 small">
        <dt class="col-5 text-secondary">Nom</dt>
        <dd class="col-7"><?= e($utilisateur['nom']) ?></dd>

        <dt class="col-5 text-secondary">Email</dt>
        <dd class="col-7"><?= e($utilisateur['email']) ?></dd>

        <dt class="col-5 text-secondary">Rôle</dt>
        <dd class="col-7"><span class="badge text-bg-light border"><?= e($utilisateur['role']) ?></span></dd>

        <dt class="col-5 text-secondary">Compte créé le</dt>
        <dd class="col-7"><?= date('d/m/Y', strtotime($utilisateur['date_creation'])) ?></dd>
      </dl>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="panel h-100">
      <div class="panel-header">
        <h2><i class="bi bi-key"></i> Changer mon mot de passe</h2>
      </div>

      <?php if ($message): ?>
        <div class="alert alert-<?= $type ?> py-2"><?= e($message) ?></div>
      <?php endif; ?>

      <form method="POST" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= e(jetonCsrf()) ?>">

        <div class="mb-3">
          <label class="form-label" for="mot_de_passe_actuel">Mot de passe actuel</label>
          <input type="password" class="form-control" name="mot_de_passe_actuel" id="mot_de_passe_actuel"
                 required autocomplete="current-password">
        </div>
        <div class="mb-3">
          <label class="form-label" for="nouveau_mot_de_passe">Nouveau mot de passe</label>
          <input type="password" class="form-control" name="nouveau_mot_de_passe" id="nouveau_mot_de_passe"
                 required minlength="<?= LONGUEUR_MIN_MDP ?>" autocomplete="new-password">
          <div class="form-text"><?= LONGUEUR_MIN_MDP ?> caractères minimum.</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="confirmation">Confirmer le nouveau mot de passe</label>
          <input type="password" class="form-control" name="confirmation" id="confirmation"
                 required minlength="<?= LONGUEUR_MIN_MDP ?>" autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-lg"></i> Enregistrer le nouveau mot de passe
        </button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
