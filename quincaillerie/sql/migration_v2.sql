-- ============================================================
-- Mise à jour d'une installation existante vers la version 2
-- ------------------------------------------------------------
-- À importer une seule fois via phpMyAdmin, sur une base déjà
-- créée avec quincaillerie.sql. Aucune donnée n'est effacée.
-- ============================================================

USE quincaillerie;

-- Journal des tentatives de connexion échouées : sert à bloquer
-- temporairement une adresse IP après 5 essais infructueux.
CREATE TABLE IF NOT EXISTS tentatives_connexion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    email VARCHAR(150) DEFAULT NULL,
    date_tentative TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tentatives_ip_date (ip, date_tentative)
) ENGINE=InnoDB;

-- Index accélérant la page Comptabilité et la recherche d'articles.
CREATE INDEX idx_depenses_date ON depenses(date_depense);
CREATE INDEX idx_produits_nom  ON produits(nom);
