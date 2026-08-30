# Application de Gestion de Quincaillerie

Application web de gestion pour une quincaillerie : catalogue d'articles avec
photos, point de vente, inventaire, comptabilité, corbeille avec restauration
et sauvegarde de la base de données.

## 1. Technologies utilisées

| Couche | Technologie |
|---|---|
| Serveur | **PHP 8** (PDO, requêtes préparées) |
| Base de données | **MySQL / MariaDB** |
| Interface | **HTML5**, **CSS3**, **JavaScript** (sans framework) |
| Template | **[Tabler](https://tabler.io)** — thème d'administration libre (MIT), basé sur Bootstrap 5 |
| Graphiques | **[ApexCharts](https://apexcharts.com)** (MIT) |
| Icônes | **Bootstrap Icons** (MIT) |
| Rapports PDF | **FPDF** |

Tabler, ApexCharts, Bootstrap et les icônes sont **servis depuis le dossier
`assets/vendor/`** et non depuis un CDN : l'application reste utilisable même
sans connexion internet, ce qui compte quand le réseau de la boutique est
instable.

## 2. Installation

### Serveur local (XAMPP / WAMP / Laragon)

1. Copiez le dossier `quincaillerie` dans `htdocs` (XAMPP) ou `www` (WAMP).
2. Importez `sql/quincaillerie.sql` via phpMyAdmin (la base est créée automatiquement).
3. Copiez `config/config.local.exemple.php` en `config/config.local.php` et
   renseignez vos identifiants de base de données.
4. Ouvrez `http://localhost/quincaillerie/login.php`.

### Hébergement mutualisé (000webhost, o2switch, PlanetHoster…)

1. Créez une base MySQL depuis le panneau d'hébergement.
2. Importez `sql/quincaillerie.sql` via phpMyAdmin.
3. Créez `config/config.local.php` à partir du fichier d'exemple et renseignez-y
   les identifiants fournis par l'hébergeur.
4. Envoyez tous les fichiers par FTP.
5. Rendez le dossier `uploads/` accessible en écriture (permissions 755, ou 775
   si l'hébergeur l'exige).

### Mise à jour depuis la version précédente

Si vous aviez déjà installé l'application, importez **`sql/migration_v2.sql`**
(une seule fois) : il ajoute la table anti-force-brute et deux index, sans
toucher à vos données.

## 3. Première connexion

- **Email :** `admin@quincaillerie.local`
- **Mot de passe :** `admin123`

Changez ce mot de passe immédiatement depuis la page **« Mon compte »**. Tant
qu'il n'est pas changé, un avertissement s'affiche sur la page de connexion ; il
disparaît de lui-même une fois le mot de passe modifié.

## 4. Fonctionnalités

- **Tableau de bord** : ventes du jour et du mois, **valeur actuelle du stock**
  (au prix de vente, avec le coût d'achat et la marge encore en rayon),
  **bénéfice du mois** et **bénéfice total cumulé**, puis quatre graphiques :
  chiffre d'affaires et bénéfice sur 12 mois, répartition de la valeur du stock
  par catégorie, dépenses des 6 derniers mois et articles les plus vendus.
  Enfin les alertes de stock bas et les dernières ventes.
- **Catégories** : création, modification, suppression vers la corbeille,
  sélecteur d'icônes. 12 catégories pré-remplies adaptées à une quincaillerie.
- **Matériel disponible** : articles avec photo, prix d'achat et de vente,
  quantité, seuil d'alerte, jauge de stock, filtrage et recherche. La marge par
  article s'affiche pendant la saisie des prix.
- **Vendre** : point de vente avec panier, décrément automatique du stock,
  mode de paiement, reçu imprimable affiché immédiatement.
- **Inventaire des ventes** : historique filtrable par période avec le total et
  le détail de chaque vente.
- **Comptabilité** : dépenses, chiffre d'affaires, coût des marchandises
  vendues et bénéfice net par mois, avec le bénéfice net des 6 derniers mois
  en colonnes et la répartition des dépenses du mois par catégorie.
- **Corbeille** : les éléments supprimés sont conservés 1 an et restaurables ;
  la purge définitive est automatique.
- **Sauvegarde / Restauration** : export SQL et rapport PDF téléchargeables,
  sauvegarde automatique par email (`cron_backup.php`), restauration depuis un
  fichier `.sql` avec copie de secours préalable.
- **Mon compte** : changement du mot de passe.

## 5. Rôles

| Action | Vendeur | Administrateur |
|---|:---:|:---:|
| Vendre, consulter, gérer articles et catégories | oui | oui |
| Ajouter une dépense | oui | oui |
| Supprimer une dépense | non | oui |
| Suppression définitive depuis la corbeille | non | oui |
| Télécharger l'export SQL complet | non | oui |
| Restaurer la base de données | non | oui |

## 6. Sécurité

- Requêtes préparées PDO partout ; mots de passe hachés avec `password_hash()`
  (bcrypt) et ré-hachés automatiquement si le coût par défaut de PHP évolue.
- **Les prix de vente sont toujours relus en base**, jamais repris du panier
  envoyé par le navigateur.
- Jeton anti-CSRF vérifié sur toutes les actions d'écriture.
- Session : cookie `HttpOnly` + `SameSite=Strict` (+ `Secure` en HTTPS),
  identifiant régénéré à la connexion, expiration après 1 h d'inactivité.
- Connexion bloquée 15 minutes après 5 échecs depuis la même adresse IP.
- Photos : le type réel du fichier est vérifié (pas seulement l'extension) et
  l'exécution de scripts est interdite dans `uploads/`.
- Les messages d'erreur techniques sont journalisés côté serveur, jamais
  affichés au visiteur.
- `config/config.local.php` contient les identifiants et n'est pas suivi par
  Git : il ne part ni dans un dépôt, ni dans une archive partagée.

## 7. Lisibilité des graphiques

Les couleurs des graphiques ne sont pas choisies au hasard :

- les teintes sont attribuées dans un **ordre fixe**, jamais recyclées, et
  l'écart perçu entre deux teintes voisines a été mesuré pour rester lisible
  en cas de daltonisme (protanopie, deutéranopie, tritanopie) ;
- trois de ces teintes passent sous le rapport de contraste de 3:1 sur fond
  blanc : les graphiques concernés portent donc une **légende chiffrée** et
  chaque carte propose une **vue tableau** (bouton en haut à droite), pour
  qu'aucune valeur ne repose sur la seule couleur ni sur le survol ;
- l'anneau se limite à **six parts** — au-delà, les tranches deviennent
  illisibles, le reste est regroupé sous « Autres » ;
- une seule échelle par graphique : jamais deux axes verticaux, qui font
  apparaître des corrélations inexistantes.

## 8. Structure du projet

```
quincaillerie/
├── api/                       Points d'entrée AJAX (JSON)
├── assets/
│   ├── css/style.css          Styles métier posés sur Tabler
│   ├── js/script.js           JS partagé (CSRF, notifications)
│   ├── js/graphiques.js       Graphiques et vues tableau
│   └── vendor/                Tabler, ApexCharts, Bootstrap, icônes (locaux)
├── config/
│   ├── database.php           Configuration et connexion PDO
│   └── config.local.exemple.php  Modèle à copier en config.local.php
├── includes/
│   ├── auth.php               Session, rôles, corbeille
│   ├── securite.php           CSRF, réponses JSON, journalisation
│   ├── fonctions.php          Formatage des montants et des dates
│   ├── sauvegarde.php         Export SQL et rapport PDF
│   ├── header.php / footer.php  Gabarit des pages
├── sql/
│   ├── quincaillerie.sql      Création de la base
│   └── migration_v2.sql       Mise à jour d'une installation existante
├── uploads/                   Photos des articles
├── vendor/fpdf/               Librairie FPDF
├── index.php                  Tableau de bord
├── vendre.php                 Point de vente
├── produits.php               Matériel disponible
├── categories.php             Catégories
├── inventaire.php             Historique des ventes
├── comptabilite.php           Dépenses et bénéfices
├── corbeille.php              Éléments supprimés
├── backup.php                 Sauvegarde et restauration
├── profil.php                 Mon compte
└── cron_backup.php            Sauvegarde automatique par email (CRON)
```

## 9. Notes techniques

- Le rapport PDF nécessite l'extension PHP **mbstring** (activée par défaut
  presque partout).
- Si votre hébergeur ne propose pas de tâche CRON, utilisez un service gratuit
  comme **cron-job.org** pointant vers
  `https://votresite.com/cron_backup.php?cle=VOTRE_CLE`, ou effectuez la
  sauvegarde manuellement depuis la page « Sauvegarde ».
- Licences des composants inclus : Tabler (MIT), ApexCharts (MIT),
  Bootstrap (MIT), Bootstrap Icons (MIT), FPDF (licence permissive). Les
  fichiers `LICENSE` correspondants sont dans `assets/vendor/`.
