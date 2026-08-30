-- ============================================================
-- Base de données : Gestion de Quincaillerie
-- ============================================================

CREATE DATABASE IF NOT EXISTS quincaillerie CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quincaillerie;

-- ---------------------------------------------------------
-- Table des utilisateurs
-- ---------------------------------------------------------
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('admin','vendeur') DEFAULT 'vendeur',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Compte admin par défaut : email admin@quincaillerie.local / mot de passe : admin123
-- ⚠ À changer dès la première connexion depuis la page « Mon compte ».
INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES
('Administrateur', 'admin@quincaillerie.local', '$2y$10$R0QZFDGuuT3.21h66cq42OzpXeK5NutG807lTIlTM3rXVXWvLoncm', 'admin');
-- Hash correspondant à "admin123" (bcrypt)

-- ---------------------------------------------------------
-- Table des catégories
-- ---------------------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    icone VARCHAR(50) DEFAULT 'bi-tools',
    supprime TINYINT(1) DEFAULT 0,
    date_suppression DATETIME DEFAULT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO categories (nom, description, icone) VALUES
('Outillage à main', 'Marteaux, tournevis, clés, pinces, scies...', 'bi-hammer'),
('Outillage électroportatif', 'Perceuses, meuleuses, scies électriques...', 'bi-lightning-charge'),
('Visserie & Boulonnerie', 'Vis, clous, boulons, écrous, chevilles...', 'bi-nut'),
('Serrurerie & Sécurité', 'Cadenas, serrures, verrous, poignées...', 'bi-shield-lock'),
('Plomberie & Sanitaire', 'Tuyaux, raccords, robinets, joints...', 'bi-droplet'),
('Électricité & Éclairage', 'Câbles, disjoncteurs, ampoules, prises...', 'bi-plug'),
('Peinture & Fournitures', 'Peintures, vernis, pinceaux, rouleaux...', 'bi-paint-bucket'),
('Matériaux de construction', 'Ciment, fer à béton, tôles...', 'bi-bricks'),
('Colles, Mastics & Étanchéité', 'Colles, silicone, mastic, scotch...', 'bi-droplet-half'),
('Équipements de protection', 'Gants, casques, lunettes, bottes...', 'bi-shield-check'),
('Jardinage & Extérieur', 'Tuyaux d\'arrosage, pelles, arrosoirs...', 'bi-flower1'),
('Divers / Auto-Moto', 'Huiles, filtres, ampoules véhicules...', 'bi-scooter');

-- ---------------------------------------------------------
-- Table des produits (matériel disponible)
-- ---------------------------------------------------------
CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    categorie_id INT DEFAULT NULL,
    description TEXT DEFAULT NULL,
    prix_achat DECIMAL(10,2) DEFAULT 0,
    prix_vente DECIMAL(10,2) NOT NULL DEFAULT 0,
    quantite INT NOT NULL DEFAULT 0,
    seuil_alerte INT NOT NULL DEFAULT 5,
    photo VARCHAR(255) DEFAULT NULL,
    supprime TINYINT(1) DEFAULT 0,
    date_suppression DATETIME DEFAULT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Table des ventes (en-tête de vente)
-- ---------------------------------------------------------
CREATE TABLE ventes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT DEFAULT NULL,
    client VARCHAR(150) DEFAULT 'Client comptoir',
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    mode_paiement ENUM('especes','mobile_money','autre') DEFAULT 'especes',
    date_vente TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Détails de chaque vente (lignes d'articles vendus)
-- ---------------------------------------------------------
CREATE TABLE vente_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vente_id INT NOT NULL,
    produit_id INT DEFAULT NULL,
    nom_produit VARCHAR(150) NOT NULL,
    quantite INT NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    sous_total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (vente_id) REFERENCES ventes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Dépenses (comptabilité)
-- ---------------------------------------------------------
CREATE TABLE depenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(150) NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    categorie_depense VARCHAR(100) DEFAULT 'Divers',
    date_depense DATE NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Journal des sauvegardes
-- ---------------------------------------------------------
CREATE TABLE sauvegardes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fichier VARCHAR(255) NOT NULL,
    type ENUM('sql','pdf') NOT NULL,
    statut ENUM('reussi','echoue') DEFAULT 'reussi',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ---------------------------------------------------------
-- Tentatives de connexion échouées (protection contre la
-- recherche de mot de passe par essais successifs)
-- ---------------------------------------------------------
CREATE TABLE tentatives_connexion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    email VARCHAR(150) DEFAULT NULL,
    date_tentative TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tentatives_ip_date (ip, date_tentative)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Index utiles
-- ---------------------------------------------------------
CREATE INDEX idx_produits_categorie ON produits(categorie_id);
CREATE INDEX idx_produits_supprime ON produits(supprime);
CREATE INDEX idx_categories_supprime ON categories(supprime);
CREATE INDEX idx_ventes_date ON ventes(date_vente);
CREATE INDEX idx_vente_details_vente ON vente_details(vente_id);
CREATE INDEX idx_depenses_date ON depenses(date_depense);
CREATE INDEX idx_produits_nom ON produits(nom);
