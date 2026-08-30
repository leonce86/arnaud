<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
exigerConnexion();

$titre_page = "Sauvegarde & Restauration";

$historique = $pdo->query("SELECT * FROM sauvegardes ORDER BY date_creation DESC LIMIT 15")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="panel">
  <div class="panel-header">
    <h2><i class="bi bi-cloud-arrow-down"></i> Sauvegarde manuelle</h2>
  </div>
  <p class="text-muted">Téléchargez une copie complète de vos données. Conservez ces fichiers dans votre boîte mail ou sur Google Drive pour pouvoir restaurer en cas de problème.</p>
  <div class="d-flex gap-2 flex-wrap">
    <a href="api/export_sql.php" class="btn btn-primary"><i class="bi bi-filetype-sql"></i> Télécharger la sauvegarde (.sql)</a>
    <a href="api/export_pdf.php" class="btn btn-outline-primary"><i class="bi bi-filetype-pdf"></i> Télécharger le rapport (.pdf)</a>
  </div>
</div>

<div class="panel mt-3">
  <div class="panel-header">
    <h2><i class="bi bi-clock-history"></i> Sauvegarde automatique</h2>
  </div>
  <p class="text-muted">Une sauvegarde automatique (SQL + PDF envoyés par email) peut être programmée via le fichier <code>cron_backup.php</code> inclus dans le projet.</p>
  <ol class="small">
    <li>Ouvrez <code>cron_backup.php</code> et renseignez votre adresse email dans <code>$emailDestinataire</code>.</li>
    <li>Changez la clé secrète <code>CLE_SECRETE_BACKUP</code>.</li>
    <li>Dans le panneau de votre hébergeur, programmez une tâche CRON quotidienne ou hebdomadaire qui exécute ce fichier — ou utilisez un service gratuit comme <strong>cron-job.org</strong> pointant vers :
      <br><code>https://votresite.com/cron_backup.php?cle=VOTRE_CLE</code>
    </li>
  </ol>
  <div class="alert alert-light border small mb-0">
    <i class="bi bi-info-circle"></i> Si votre hébergeur ne permet pas les tâches CRON (offres gratuites), la sauvegarde manuelle ci-dessus reste disponible à tout moment — pensez simplement à l'envoyer vous-même par email ou à la déposer sur Drive chaque semaine.
  </div>
</div>

<?php if (($_SESSION['utilisateur_role'] ?? '') === 'admin'): ?>
<div class="panel mt-3">
  <div class="panel-header">
    <h2><i class="bi bi-arrow-clockwise"></i> Restaurer une sauvegarde</h2>
  </div>
  <div class="alert alert-danger small">
    <i class="bi bi-exclamation-triangle"></i> Cette action remplace les données existantes par celles du fichier importé. Assurez-vous de faire une sauvegarde avant de restaurer.
  </div>
  <form id="formRestore" class="d-flex gap-2 flex-wrap align-items-center">
    <input type="file" name="fichier_sql" id="fichierRestore" accept=".sql" class="form-control" style="max-width:320px" required>
    <button type="submit" class="btn btn-danger"><i class="bi bi-upload"></i> Restaurer maintenant</button>
  </form>
</div>
<?php endif; ?>

<div class="panel mt-3">
  <div class="panel-header">
    <h2><i class="bi bi-list-check"></i> Historique des sauvegardes</h2>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead><tr><th>Fichier</th><th>Type</th><th>Statut</th><th>Date</th></tr></thead>
      <tbody>
      <?php foreach ($historique as $h): ?>
        <tr>
          <td><?= htmlspecialchars($h['fichier']) ?></td>
          <td><span class="badge text-bg-light border text-uppercase"><?= htmlspecialchars($h['type']) ?></span></td>
          <td><span class="badge <?= $h['statut'] === 'reussi' ? 'text-bg-success' : 'text-bg-danger' ?>"><?= htmlspecialchars($h['statut']) ?></span></td>
          <td class="text-muted"><?= date('d/m/Y H:i', strtotime($h['date_creation'])) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($historique)): ?>
        <tr><td colspan="4" class="text-center text-muted py-3">Aucune sauvegarde effectuée pour le moment.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const formRestore = document.getElementById('formRestore');
if (formRestore) {
  formRestore.addEventListener('submit', async function(e) {
    e.preventDefault();
    if (!confirm('Confirmez-vous vouloir restaurer la base de données à partir de ce fichier ? Cette action est irréversible.')) return;
    const fd = new FormData(this);
    const res = await fetch('api/restore_action.php', { method: 'POST', body: fd });
    const data = await res.json();
    afficherToast(data.message, data.succes ? 'success' : 'danger');
    if (data.succes) setTimeout(() => location.reload(), 1000);
  });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
