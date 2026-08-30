# Application de Gestion de Quincaillerie

Application web complète (HTML / CSS / Bootstrap / JS / PHP / MySQL) pour gérer une quincaillerie : catalogue d'articles avec photos, ventes, inventaire, comptabilité, corbeille avec restauration, et sauvegarde de la base de données.

## 1. Installation

### Sur un serveur local (XAMPP / WAMP / Laragon)
1. Copiez le dossier `quincaillerie` dans `htdocs` (XAMPP) ou `www` (WAMP).
2. Créez une base de données en important le fichier `sql/quincaillerie.sql` via phpMyAdmin (il crée la base `quincaillerie` automatiquement).
3. Vérifiez les identifiants dans `config/database.php` (par défaut : `root` sans mot de passe, adapté à XAMPP/WAMP).
4. Ouvrez `http://localhost/quincaillerie/login.php`.

### Sur un hébergement mutualisé (ex : 000webhost)
1. Créez une base de données MySQL depuis le panneau d'hébergement, notez le nom, l'utilisateur et le mot de passe.
2. Importez `sql/quincaillerie.sql` via phpMyAdmin.
3. Modifiez `config/database.php` avec les identifiants fournis par l'hébergeur.
4. Uploadez tous les fichiers du dossier `quincaillerie` via FTP ou le gestionnaire de fichiers.
5. Assurez-vous que le dossier `uploads/` est accessible en écriture (permissions 755 ou 777 selon l'hébergeur).

## 2. Connexion par défaut

- **Email :** `admin@quincaillerie.local`
- **Mot de passe :** `admin123`

⚠️ Changez ce mot de passe dès la première connexion (directement dans la base de données, en générant un nouveau hash avec `password_hash()`), ou ajoutez une page de gestion des utilisateurs si besoin.

## 3. Fonctionnalités incluses

- **Catégories** : création, modification, suppression (vers la corbeille) — 12 catégories pré-remplies adaptées à une quincaillerie au Burkina Faso.
- **Matériel disponible** : ajout/modification/suppression d'articles avec photo, prix d'achat/vente, quantité en stock, seuil d'alerte, filtrage par catégorie et recherche.
- **Vendre** : interface de vente rapide (façon point de vente), panier, décrément automatique du stock, choix du mode de paiement, génération d'un reçu imprimable.
- **Inventaire des ventes** : historique filtrable par plage de dates, total de la période, détail de chaque vente (reçu).
- **Comptabilité** : suivi des dépenses, calcul automatique du chiffre d'affaires, coût des marchandises vendues et bénéfice net par mois.
- **Corbeille** : les catégories et articles supprimés sont conservés 1 an avant suppression définitive automatique ; restauration possible à tout moment pendant cette période.
- **Sauvegarde / Restauration** :
  - Téléchargement manuel d'un export SQL complet et d'un rapport PDF, à tout moment, depuis la page "Sauvegarde".
  - Sauvegarde automatique programmable (`cron_backup.php`) qui envoie SQL + PDF par email — voir instructions dans la page "Sauvegarde" de l'application.
  - Restauration de la base à partir d'un fichier `.sql` (réservé aux administrateurs).

## 4. Structure du projet

```
quincaillerie/
├── api/                    Points d'entrée AJAX (catégories, produits, ventes, dépenses, sauvegarde)
├── assets/css/style.css    Design (thème atelier/quincaillerie, responsive)
├── assets/js/script.js     Comportements JS partagés (menu mobile, notifications)
├── config/database.php     Connexion à la base de données (à adapter)
├── includes/               Fonctions communes (authentification, en-tête/pied de page, sauvegarde)
├── sql/quincaillerie.sql   Script de création de la base de données
├── uploads/                Photos des articles
├── vendor/fpdf/            Librairie FPDF (génération des rapports PDF)
├── index.php               Tableau de bord
├── vendre.php               Point de vente
├── produits.php             Matériel disponible
├── categories.php           Gestion des catégories
├── inventaire.php           Historique des ventes
├── comptabilite.php         Dépenses et bénéfices
├── corbeille.php             Éléments supprimés (restauration)
├── backup.php                Sauvegarde et restauration
└── cron_backup.php           Script de sauvegarde automatique par email (CRON)
```

## 5. Notes techniques

- Toutes les requêtes SQL utilisent des requêtes préparées (PDO) contre les injections SQL.
- Les mots de passe sont stockés avec `password_hash()` (bcrypt).
- La suppression est "douce" (`supprime = 1`) pendant 1 an, avant suppression physique automatique (purge exécutée à chaque chargement du tableau de bord ou de la corbeille).
- Le rapport PDF nécessite l'extension PHP **mbstring**, généralement activée par défaut chez la plupart des hébergeurs.
- Si votre hébergeur ne permet pas les tâches CRON (offres gratuites), utilisez un service externe gratuit comme **cron-job.org** pour déclencher `cron_backup.php` à intervalle régulier, ou effectuez la sauvegarde manuellement chaque semaine.
