// ==========================================================
// Comportement partagé sur toutes les pages
// ==========================================================

// Menu mobile (sidebar)
document.addEventListener('DOMContentLoaded', function () {
  const btnBurger = document.getElementById('btnBurger');
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');

  if (btnBurger && sidebar && overlay) {
    btnBurger.addEventListener('click', function () {
      sidebar.classList.add('open');
      overlay.classList.add('show');
    });
    overlay.addEventListener('click', function () {
      sidebar.classList.remove('open');
      overlay.classList.remove('show');
    });
  }
});

// Notifications toast réutilisables
function afficherToast(message, type = 'success') {
  const zone = document.getElementById('toastZone');
  if (!zone) { alert(message); return; }

  const id = 't' + Date.now();
  const icone = type === 'success' ? 'bi-check-circle' : 'bi-exclamation-triangle';
  const html = `
    <div id="${id}" class="toast align-items-center text-bg-${type} border-0" role="alert">
      <div class="d-flex">
        <div class="toast-body"><i class="bi ${icone} me-2"></i>${message}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>`;
  zone.insertAdjacentHTML('beforeend', html);
  const toastEl = document.getElementById(id);
  const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
  toast.show();
  toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
}
