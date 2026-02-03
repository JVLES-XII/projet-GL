-- ============================================
-- Script de création de la base de données
-- Gestion de Courses Familiales
-- ============================================

-- Créer la base de données si elle n'existe pas
CREATE DATABASE IF NOT EXISTS gestion_courses 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

-- Utiliser la base de données
USE gestion_courses;

-- ============================================
-- Table: membres
-- Stocke les membres de la famille
-- ============================================
CREATE TABLE IF NOT EXISTS membres (
    id_membre INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_nom (nom),
    INDEX idx_prenom (prenom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: achats
-- Stocke l'historique des achats
-- ============================================
CREATE TABLE IF NOT EXISTS achats (
    id_achat INT AUTO_INCREMENT PRIMARY KEY,
    id_membre INT NOT NULL,
    nom_produit VARCHAR(255) NOT NULL,
    prix DECIMAL(10, 2) NOT NULL CHECK (prix >= 0),
    date_achat DATE NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Clé étrangère vers la table membres
    FOREIGN KEY (id_membre) REFERENCES membres(id_membre) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- Index pour optimiser les requêtes
    INDEX idx_date_achat (date_achat DESC),
    INDEX idx_nom_produit (nom_produit),
    INDEX idx_membre (id_membre),
    INDEX idx_date_membre (date_achat, id_membre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Insertion de données de test
-- ============================================

-- Insérer des membres de test
INSERT INTO membres (nom, prenom, email) VALUES
('Dupont', 'Jean', 'jean.dupont@email.com'),
('Dupont', 'Marie', 'marie.dupont@email.com'),
('Dupont', 'Pierre', 'pierre.dupont@email.com'),
('Dupont', 'Sophie', 'sophie.dupont@email.com');

-- Insérer des achats de test (optionnel)
INSERT INTO achats (id_membre, nom_produit, prix, date_achat) VALUES
(1, 'Pain', 1.20, '2025-02-01'),
(1, 'Lait', 1.50, '2025-02-01'),
(2, 'Fromage', 4.80, '2025-02-01'),
(2, 'Pain', 1.20, '2025-02-02'),
(3, 'Œufs', 3.20, '2025-02-02'),
(1, 'Pain', 1.20, '2025-02-03'),
(4, 'Yaourts', 2.50, '2025-02-03'),
(2, 'Viande', 8.90, '2025-01-28'),
(3, 'Pain', 1.20, '2025-01-28'),
(1, 'Légumes', 5.40, '2025-01-25');

-- ============================================
-- Vues utiles pour les statistiques
-- ============================================

-- Vue : Achats avec informations des membres
CREATE OR REPLACE VIEW v_achats_complets AS
SELECT 
    a.id_achat,
    a.nom_produit,
    a.prix,
    a.date_achat,
    a.date_creation,
    m.id_membre,
    m.nom AS membre_nom,
    m.prenom AS membre_prenom,
    CONCAT(m.prenom, ' ', m.nom) AS membre_complet
FROM achats a
INNER JOIN membres m ON a.id_membre = m.id_membre
ORDER BY a.date_achat DESC;

-- ============================================
-- Procédures stockées
-- ============================================

-- Procédure : Obtenir le produit le plus acheté sur une période
DELIMITER //

CREATE PROCEDURE sp_get_top_produit(IN jours INT)
BEGIN
    SELECT 
        nom_produit,
        COUNT(*) AS nombre_achats,
        SUM(prix) AS total_prix,
        AVG(prix) AS prix_moyen
    FROM achats
    WHERE date_achat >= DATE_SUB(CURDATE(), INTERVAL jours DAY)
    GROUP BY nom_produit
    ORDER BY nombre_achats DESC, total_prix DESC
    LIMIT 1;
END //

-- Procédure : Obtenir les statistiques globales sur une période
CREATE PROCEDURE sp_get_statistiques(IN jours INT)
BEGIN
    SELECT 
        COUNT(*) AS total_achats,
        SUM(prix) AS total_depense,
        AVG(prix) AS prix_moyen,
        MIN(prix) AS prix_min,
        MAX(prix) AS prix_max,
        COUNT(DISTINCT id_membre) AS membres_actifs,
        COUNT(DISTINCT nom_produit) AS produits_differents
    FROM achats
    WHERE date_achat >= DATE_SUB(CURDATE(), INTERVAL jours DAY);
END //

DELIMITER ;

-- ============================================
-- Triggers
-- ============================================

-- Trigger : Vérifier le prix avant insertion
DELIMITER //

CREATE TRIGGER trg_before_insert_achat
BEFORE INSERT ON achats
FOR EACH ROW
BEGIN
    -- Vérifier que le prix est positif
    IF NEW.prix < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Le prix doit être positif ou nul';
    END IF;
    
    -- Vérifier que la date n'est pas dans le futur
    IF NEW.date_achat > CURDATE() THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La date d\'achat ne peut pas être dans le futur';
    END IF;
END //

DELIMITER ;

-- ============================================
-- Afficher les tables créées
-- ============================================
SHOW TABLES;

-- ============================================
-- Statistiques initiales
-- ============================================
SELECT 'Base de données créée avec succès !' AS message;
SELECT COUNT(*) AS nombre_membres FROM membres;
SELECT COUNT(*) AS nombre_achats FROM achats;
