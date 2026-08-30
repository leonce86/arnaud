// ==========================================================
// Graphiques du tableau de bord (ApexCharts).
//
// Palette catégorielle validée : les teintes sont attribuées dans un ordre
// FIXE, jamais recyclées, et l'écart perçu entre teintes voisines reste
// lisible en cas de daltonisme. Trois d'entre elles passent sous le rapport
// de contraste de 3:1 sur fond blanc : chaque graphique concerné porte donc
// une légende chiffrée et une vue tableau, jamais la couleur seule.
// ==========================================================

const PALETTE = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300'];

const ENCRE = {
  surface:   '#ffffff',
  principal: '#0b0b0b',
  secondaire:'#52514e',
  discret:   '#898781',
  grille:    '#e1e0d9',
  axe:       '#c3c2b7',
};

const POLICE = 'system-ui, -apple-system, "Segoe UI", sans-serif';

/** Formate un montant court pour les axes : 125000 → « 125 k ». */
function montantCourt(valeur) {
  const n = Number(valeur) || 0;
  if (Math.abs(n) >= 1e6) return (n / 1e6).toFixed(1).replace('.0', '') + ' M';
  if (Math.abs(n) >= 1e3) return Math.round(n / 1e3) + ' k';
  return String(Math.round(n));
}

/** Montant complet pour les infobulles : « 125 000 F ». */
function montantLong(valeur) {
  return (Math.round(Number(valeur) || 0)).toLocaleString('fr-FR') + ' F';
}

/**
 * Options communes à tous les graphiques : grille en filet continu (jamais
 * pointillée, qui se lit à tort comme un seuil), axes discrets, marques fines
 * et infobulle systématique — une valeur ne doit jamais être accessible
 * uniquement au survol, d'où les vues tableau qui accompagnent chaque carte.
 */
function socleApex(hauteur) {
  return {
    chart: {
      height: hauteur,
      fontFamily: POLICE,
      toolbar: { show: false },
      zoom: { enabled: false },
      animations: { easing: 'easeinout', speed: 400 },
      parentHeightOffset: 0,
    },
    grid: {
      borderColor: ENCRE.grille,
      strokeDashArray: 0,
      padding: { left: 4, right: 8, top: 0, bottom: 0 },
      xaxis: { lines: { show: false } },
    },
    dataLabels: { enabled: false },
    // Le survol éclaircit la marque, mais l'état « actif » ne doit pas rester
    // collé à une marque après un clic : la couleur suit l'entité, pas
    // l'interaction.
    states: { active: { filter: { type: 'none' } } },
    tooltip: {
      style: { fontSize: '12px', fontFamily: POLICE },
      y: { formatter: montantLong },
    },
    legend: {
      position: 'top',
      horizontalAlign: 'left',
      fontFamily: POLICE,
      fontSize: '13px',
      labels: { colors: ENCRE.secondaire },
      markers: { width: 10, height: 10, radius: 10 },
      itemMargin: { horizontal: 10 },
    },
    xaxis: {
      axisBorder: { color: ENCRE.axe },
      axisTicks: { show: false },
      labels: { style: { colors: ENCRE.discret, fontSize: '12px', fontFamily: POLICE } },
      crosshairs: { stroke: { color: ENCRE.axe, width: 1, dashArray: 0 } },
    },
    yaxis: {
      labels: {
        style: { colors: ENCRE.discret, fontSize: '12px', fontFamily: POLICE },
        formatter: montantCourt,
      },
    },
  };
}

/** Fusion superficielle suffisante pour nos surcharges d'options. */
function fusionner(base, surcharge) {
  const resultat = { ...base };
  Object.entries(surcharge).forEach(([cle, valeur]) => {
    resultat[cle] = (valeur && typeof valeur === 'object' && !Array.isArray(valeur))
      ? fusionner(base[cle] || {}, valeur)
      : valeur;
  });
  return resultat;
}

/** Aire empilée non : deux séries superposées, remplissage dégradé léger. */
function graphiqueAire(selecteur, libelles, series, hauteur = 360) {
  return new ApexCharts(document.querySelector(selecteur), fusionner(socleApex(hauteur), {
    chart: { type: 'area' },
    series,
    colors: PALETTE.slice(0, series.length),
    // Traits fins : un trait épais et sature se lit comme du bruit.
    stroke: { curve: 'smooth', width: 2 },
    fill: {
      type: 'gradient',
      gradient: { shadeIntensity: 1, opacityFrom: 0.28, opacityTo: 0.02, stops: [0, 95] },
    },
    // Points assez gros pour être survolables (>= 8 px au survol).
    markers: { size: 0, strokeWidth: 2, strokeColors: ENCRE.surface, hover: { size: 6 } },
    xaxis: { categories: libelles },
    tooltip: { shared: true, intersect: false },
    legend: { show: series.length > 1 },
  })).render();
}

/** Colonnes : bouts arrondis 4 px ancrés sur la ligne de base. */
function graphiqueColonnes(selecteur, libelles, valeurs, titre) {
  return new ApexCharts(document.querySelector(selecteur), fusionner(socleApex(260), {
    chart: { type: 'bar' },
    series: [{ name: titre, data: valeurs }],
    colors: [PALETTE[0]],
    plotOptions: {
      bar: { borderRadius: 4, borderRadiusApplication: 'end', columnWidth: '52%' },
    },
    // Écart de 2 px entre colonnes voisines, dans la couleur de la surface,
    // plutôt qu'un contour dessiné autour des marques.
    stroke: { show: true, width: 2, colors: [ENCRE.surface] },
    xaxis: { categories: libelles },
    // Une seule série : la légende ferait doublon avec le titre de la carte.
    legend: { show: false },
  })).render();
}

/** Barres horizontales : un rang n'est pas une identité, donc une seule teinte. */
function graphiqueBarres(selecteur, libelles, valeurs, titre, options = {}) {
  const { formateurValeur = montantLong, entiers = false } = options;
  const maximum = Math.max(...valeurs, 1);

  return new ApexCharts(document.querySelector(selecteur), fusionner(socleApex(260), {
    chart: { type: 'bar' },
    series: [{ name: titre, data: valeurs }],
    colors: [PALETTE[0]],
    plotOptions: {
      bar: { horizontal: true, borderRadius: 4, borderRadiusApplication: 'end', barHeight: '58%' },
    },
    stroke: { show: true, width: 2, colors: [ENCRE.surface] },
    xaxis: {
      categories: libelles,
      // Sur un axe de quantités, un pas fractionnaire produisait des
      // graduations en double (0, 1, 1, 2, 2, 3).
      tickAmount: entiers ? Math.min(maximum, 5) : 5,
      labels: {
        style: { colors: ENCRE.discret, fontSize: '12px', fontFamily: POLICE },
        formatter: entiers ? ((v) => String(Math.round(Number(v) || 0))) : montantCourt,
      },
    },
    yaxis: {
      // En barres horizontales, l'axe Y porte les libellés de catégories :
      // le formateur de montants hérité du socle les transformait en « 0 ».
      labels: {
        style: { colors: ENCRE.secondaire, fontSize: '12px', fontFamily: POLICE },
        formatter: (valeur) => valeur,
        maxWidth: 240,
      },
    },
    grid: { yaxis: { lines: { show: false } }, xaxis: { lines: { show: true } } },
    tooltip: { y: { formatter: formateurValeur } },
    legend: { show: false },
  })).render();
}

/** Anneau : part-au-tout d'un coup d'œil, 6 segments au maximum. */
function graphiqueAnneau(selecteur, libelles, valeurs, libelleTotal = 'Valeur totale') {
  return new ApexCharts(document.querySelector(selecteur), fusionner(socleApex(300), {
    chart: { type: 'donut' },
    series: valeurs,
    labels: libelles,
    colors: PALETTE.slice(0, valeurs.length),
    // Écart de 2 px entre segments, sans contour dessiné.
    stroke: { width: 2, colors: [ENCRE.surface] },
    plotOptions: {
      pie: {
        donut: {
          size: '68%',
          labels: {
            show: true,
            name:  { fontFamily: POLICE, color: ENCRE.secondaire, fontSize: '13px' },
            value: { fontFamily: POLICE, color: ENCRE.principal, fontSize: '22px', fontWeight: 600, formatter: montantLong },
            total: {
              show: true, label: libelleTotal, fontFamily: POLICE, color: ENCRE.secondaire,
              formatter: (w) => montantLong(w.globals.seriesTotals.reduce((a, b) => a + b, 0)),
            },
          },
        },
      },
    },
    // La légende de l'anneau est desactivee ici : la carte affiche sa propre
    // legende chiffree en HTML, lisible meme sans distinguer les couleurs.
    legend: { show: false },
    yaxis: { labels: { formatter: montantLong } },
  })).render();
}

// ------------------------------------------------------- Vues tableau
// Chaque graphique possede son equivalent tableau : aucune valeur n'est
// accessible uniquement par la couleur ou par le survol.
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-tableau-cible]').forEach((bouton) => {
    bouton.addEventListener('click', () => {
      const cible = document.getElementById(bouton.dataset.tableauCible);
      const graphique = document.getElementById(bouton.dataset.graphique);
      const afficherTableau = cible.hidden;

      cible.hidden = !afficherTableau;
      if (graphique) graphique.hidden = afficherTableau;

      bouton.setAttribute('aria-pressed', String(afficherTableau));
      bouton.title = afficherTableau ? 'Afficher le graphique' : 'Afficher les données';
      bouton.innerHTML = afficherTableau
        ? '<i class="bi bi-graph-up"></i>'
        : '<i class="bi bi-table"></i>';
    });
  });
});
