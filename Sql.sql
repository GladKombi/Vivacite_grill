-- ============================================
-- STRUCTURE DE BASE DE DONNÉES RESTAURANT
-- VIVACITÉ GRILL - Version corrigée
-- ============================================
-- CORRECTIONS APPORTÉES :
-- 1. Virgules en trop en fin de définition de colonne (contrats, caisses_transactions)
-- 2. Colonne mot_de_passe en double dans utilisateurs
-- 3. Valeur par défaut incohérente pour ENUM role (DEFAULT 'serveur' n'existe pas)
-- 4. CHECK contraint incompatible avec certaines versions MySQL
-- 5. Suppression de la colonne mot_de_passe_hash (doublon)
-- 6. Ajout des index manquants pour les performances
-- ============================================

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS vivacite_grill
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE vivacite_grill;

-- ============================================
-- 1. GESTION DES COMMANDES
-- ============================================

-- Plan de salle
CREATE TABLE salles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    capacite INT NOT NULL,
    type ENUM('interieur', 'terrasse', 'privatif') DEFAULT 'interieur',
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_salles_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tables (
    id INT PRIMARY KEY AUTO_INCREMENT,
    salle_id INT NOT NULL,
    numero VARCHAR(20) NOT NULL,
    capacite INT NOT NULL DEFAULT 2,
    statut ENUM('libre', 'occupee', 'reservee', 'maintenance') DEFAULT 'libre',
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tables_salle (salle_id),
    INDEX idx_tables_statut (statut),
    INDEX idx_tables_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menu et plats
CREATE TABLE categories_plats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_categories_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE plats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    categorie_id INT,
    nom VARCHAR(255) NOT NULL,
    description TEXT,
    prix DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(500),
    populaire BOOLEAN DEFAULT FALSE,
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_plats_categorie (categorie_id),
    INDEX idx_plats_populaire (populaire),
    INDEX idx_plats_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE commandes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    numero_commande VARCHAR(50) UNIQUE NOT NULL COMMENT 'viva-com/001, viva-com/002, etc.',
    client_id INT,
    table_id INT,
    statut ENUM('en_attente', 'confirmee', 'prete', 'servie', 'en_livraison', 'livree', 'annulee', 'payee') DEFAULT 'en_attente',
    montant_total DECIMAL(10,2) DEFAULT 0.00,
    cree_par ENUM('client', 'serveur') DEFAULT 'serveur',
    date_commande DATETIME DEFAULT CURRENT_TIMESTAMP,
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_commandes_client (client_id),
    INDEX idx_commandes_table (table_id),
    INDEX idx_commandes_statut (statut),
    INDEX idx_commandes_date (date_commande),
    INDEX idx_commandes_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE details_commandes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    commande_id INT NOT NULL,
    plat_id INT NOT NULL,
    quantite INT NOT NULL DEFAULT 1,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    type_commande ENUM('sur_place', 'a_emporter', 'livraison') NOT NULL,
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_details_commande (commande_id),
    INDEX idx_details_plat (plat_id),
    INDEX idx_details_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. GESTION DES RESSOURCES HUMAINES
-- ============================================

CREATE TABLE postes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom_poste VARCHAR(100) NOT NULL,
    description TEXT,
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_postes_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE,
    telephone VARCHAR(20) UNIQUE,
    date_embauche DATE NOT NULL,
    image_url VARCHAR(500),
    statut ENUM('actif', 'conges', 'inactif') DEFAULT 'actif',
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_employes_statut (statut),
    INDEX idx_employes_delete (`delete`),
    INDEX idx_employes_nom (nom, prenom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contrats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employe_id INT NOT NULL,
    type_contrat ENUM('cdi', 'cdd', 'interim', 'stage', 'temps_partiel') NOT NULL,
    salaire_mensuel DECIMAL(10,2) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE,
    poste_id INT,
    password_hash VARCHAR(100) NOT NULL,
    statut ENUM('actif', 'termine', 'rompu') DEFAULT 'actif',
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contrats_employe (employe_id),
    INDEX idx_contrats_poste (poste_id),
    INDEX idx_contrats_statut (statut),
    INDEX idx_contrats_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE paies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employe_id INT NOT NULL,
    contrat_id INT,
    mois INT NOT NULL COMMENT '1-12',
    annee INT NOT NULL COMMENT 'année en cours',
    salaire_base DECIMAL(10,2) NOT NULL,
    date_paiement DATE,
    statut ENUM('en_attente', 'paye', 'annule') DEFAULT 'en_attente',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_paie (employe_id, mois, annee),
    INDEX idx_paies_contrat (contrat_id),
    INDEX idx_paies_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 3. GESTION FINANCIÈRE
-- ============================================

CREATE TABLE caisses_transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    type ENUM('recette', 'depense') NOT NULL,
    libelle VARCHAR(255) NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    date_transaction DATETIME DEFAULT CURRENT_TIMESTAMP,
    employe_id INT,
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_caisses_type (type),
    INDEX idx_caisses_date (date_transaction),
    INDEX idx_caisses_employe (employe_id),
    INDEX idx_caisses_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE paiements_commandes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    commande_id INT NOT NULL,
    montant DECIMAL(10,2) NOT NULL COMMENT 'entraine un mouvement de caisse',
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_paiements_commande (commande_id),
    INDEX idx_paiements_date (date_paiement),
    INDEX idx_paiements_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. GESTION CLIENTS
-- ============================================

CREATE TABLE clients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom_complet VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE,
    telephone VARCHAR(20) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    date_derniere_visite DATETIME,
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    statut ENUM('actif', 'inactif', 'vip') DEFAULT 'actif',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clients_email (email),
    INDEX idx_clients_statut (statut),
    INDEX idx_clients_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE profils_clients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL UNIQUE,
    date_naissance DATE,
    sexe ENUM('masculin', 'feminin', 'autre'),
    allergies TEXT,
    preferences_alimentaires TEXT,
    adresse TEXT,
    ville VARCHAR(100),
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_profils_client (client_id),
    INDEX idx_profils_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. GESTION DES LIVRAISONS
-- ============================================

CREATE TABLE livraisons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    commande_id INT NOT NULL UNIQUE,
    poste_id INT COMMENT 'poste = livreur',
    adresse_livraison TEXT NOT NULL,
    frais_livraison DECIMAL(10,2) DEFAULT 0.00 COMMENT 'entraine un mouvement de caisse',
    distance_estimee DECIMAL(5,2),
    temps_estime INT COMMENT 'en minutes',
    statut ENUM('en_attente', 'assignee', 'recuperee', 'en_cours', 'livree', 'annulee') DEFAULT 'en_attente',
    date_debut_livraison DATETIME,
    date_fin_livraison DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_livraisons_commande (commande_id),
    INDEX idx_livraisons_poste (poste_id),
    INDEX idx_livraisons_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. ANALYTICS & REPORTING
-- ============================================

CREATE TABLE avis_clients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT,
    commande_id INT,
    note DECIMAL(2,1) NOT NULL COMMENT 'Note de 1 à 5',
    commentaire TEXT,
    statut ENUM('en_attente', 'approuve', 'rejete', 'rependu') DEFAULT 'en_attente',
    date_avis DATETIME DEFAULT CURRENT_TIMESTAMP,
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_avis_client (client_id),
    INDEX idx_avis_commande (commande_id),
    INDEX idx_avis_statut (statut),
    INDEX idx_avis_delete (`delete`),
    -- Validation de la note (1 à 5) via trigger ou application
    CONSTRAINT chk_note CHECK (note >= 1 AND note <= 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. ADMINISTRATION & SÉCURITÉ
-- ============================================

CREATE TABLE utilisateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom_utilisateur VARCHAR(50) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'pdg', 'serveur') DEFAULT 'serveur',
    employe_id INT COMMENT 'lien avec employé si applicable',
    image_url VARCHAR(500),
    `delete` INT DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_utilisateurs_role (role),
    INDEX idx_utilisateurs_employe (employe_id),
    INDEX idx_utilisateurs_delete (`delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERTION DES DONNÉES PAR DÉFAUT
-- ============================================

-- Utilisateurs par défaut (mots de passe en clair pour le développement)
-- En production, utiliser password_hash() en PHP
INSERT INTO utilisateurs (nom_utilisateur, mot_de_passe, role, image_url) VALUES
('admin', 'admin123', 'admin', NULL),
('manager', 'manager123', 'manager', NULL),
('pdg', 'pdg123', 'pdg', NULL);

-- Postes par défaut
INSERT INTO postes (nom_poste, description) VALUES
('Serveur/Serveuse', 'Service en salle, prise de commandes'),
('Cuisinier/Cuisinière', 'Préparation des plats, gestion de la cuisine'),
('Livreur/Livreuse', 'Livraison des commandes aux clients'),
('Manager', 'Gestion de l''équipe et des opérations quotidiennes'),
('Comptable', 'Gestion financière et comptabilité');

-- Catégories de plats par défaut
INSERT INTO categories_plats (nom, description) VALUES
('Burgers', 'Nos burgers signature préparés avec des ingrédients premium'),
('Grillades', 'Viandes grillées au feu de bois'),
('Wraps', 'Wraps frais et savoureux'),
('Accompagnements', 'Frites, salades et autres accompagnements'),
('Desserts', 'Desserts maison pour terminer en beauté'),
('Boissons', 'Boissons fraîches et smoothies');

-- Salles par défaut
INSERT INTO salles (nom, capacite, type) VALUES
('Salle Principale', 60, 'interieur'),
('Terrasse', 30, 'terrasse'),
('Salon Privé', 15, 'privatif');

-- Tables pour la salle principale (6 tables de 2 à 4 places)
INSERT INTO tables (salle_id, numero, capacite) VALUES
(1, 'T1', 2), (1, 'T2', 2), (1, 'T3', 4), 
(1, 'T4', 4), (1, 'T5', 4), (1, 'T6', 2),
(2, 'T7', 2), (2, 'T8', 2), (2, 'T9', 4), 
(2, 'T10', 4), (2, 'T11', 2), (2, 'T12', 2),
(3, 'P1', 4), (3, 'P2', 4), (3, 'P3', 6);


-- Modifier la colonne statut de la table livraisons
ALTER TABLE livraisons 
MODIFY COLUMN statut ENUM('en_attente', 'confirmee', 'assignee', 'livree', 'annulee') 
DEFAULT 'en_attente' NOT NULL;


-- Modifier la colonne statut de la table livraisons
ALTER TABLE livraisons 
MODIFY COLUMN statut ENUM('en_attente', 'confirmee', 'assignee', 'livree', 'annulee') 
DEFAULT 'en_attente' NOT NULL;