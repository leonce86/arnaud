// ==========================================================
// Comportements partagés par toutes les pages.
// ==========================================================

/** Jeton anti-CSRF déposé par includes/header.php dans une balise <meta>. */
const JETON_CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * Échappe une chaîne avant insertion dans du HTML.
 * Le panier construisait ses lignes avec des noms d'articles bruts :
 * un nom contenant du HTML était interprété par le navigateur.
 */
function echapper(valeur) {
  return String(valeur ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[c]));
}

/**
 * Envoie une action à un endpoint de api/ et renvoie sa réponse JSON.
 * Ajoute le jeton CSRF, gère les erreurs réseau et les réponses non-JSON
 * (page d'erreur du serveur, session expirée...) de façon uniforme.
 *
 * @param {string} url
 * @param {FormData|Object} donnees
 * @returns {Promise<{succes: boolean, message: string}>}
 */
async function envoyerAction(url, donnees) {
  const corps = donnees instanceof FormData ? donnees : new FormData();
  if (!(donnees instanceof FormData)) {
    Object.entries(donnees || {}).forEach(([cle, valeur]) => corps.append(cle, valeur));
  }
  corps.set('csrf_token', JETON_CSRF);

  try {
    const reponse = await fetch(url, {
      method: 'POST',
      body: corps,
      headers: { 'X-CSRF-Token': JETON_CSRF },
    });
    const texte = await reponse.text();
    try {
      return JSON.parse(texte);
    } catch {
      console.error('Réponse inattendue du serveur :', texte);
      return { succes: false, message: 'Réponse inattendue du serveur. Rechargez la page.' };
    }
  } catch (erreur) {
    console.error(erreur);
    return { succes: false, message: 'Connexion au serveur impossible. Vérifiez votre réseau.' };
  }
}

/** Envoie une action puis affiche le message et recharge la page si besoin. */
async function envoyerEtRafraichir(url, donnees, { recharger = true } = {}) {
  const data = await envoyerAction(url, donnees);
  afficherToast(data.message || (data.succes ? 'Opération effectuée.' : 'Erreur'), data.succes ? 'success' : 'danger');
  if (data.succes && recharger) {
    setTimeout(() => location.reload(), 600);
  }
  return data;
}

/** Notification passagère en bas à droite de l'écran. */
function afficherToast(message, type = 'success') {
  const zone = document.getElementById('toastZone');
  if (!zone) {
    alert(message);
    return;
  }

  const icone = type === 'success' ? 'bi-check-circle' : 'bi-exclamation-triangle';
  const element = document.createElement('div');
  element.className = `toast align-items-center text-bg-${type} border-0`;
  element.setAttribute('role', 'alert');
  element.innerHTML = `
    <div class="d-flex">
      <div class="toast-body"><i class="bi ${icone} me-2"></i>${echapper(message)}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fermer"></button>
    </div>`;

  zone.appendChild(element);
  new bootstrap.Toast(element, { delay: 4000 }).show();
  element.addEventListener('hidden.bs.toast', () => element.remove());
}

// Confirmation de sortie tant qu'un formulaire modal est ouvert et modifié :
// évite de perdre une saisie d'article en cliquant à côté par mégarde.
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.modal form').forEach((formulaire) => {
    let modifie = false;
    formulaire.addEventListener('input', () => { modifie = true; });
    formulaire.addEventListener('submit', () => { modifie = false; });
    formulaire.closest('.modal').addEventListener('hide.bs.modal', (evenement) => {
      if (modifie && !confirm('Abandonner les modifications en cours ?')) {
        evenement.preventDefault();
      } else {
        modifie = false;
      }
    });
  });
});
