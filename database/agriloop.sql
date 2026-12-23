CREATE DATABASE IF NOT EXISTS agriloop
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE agriloop;

CREATE TABLE IF NOT EXISTS utilisateur (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(30) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    profile_file_path VARCHAR(255) NULL,
    role ENUM('agriculteur', 'acheteur', 'administrateur') NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    password_reset_token_hash CHAR(64) NULL,
    password_reset_expires_at DATETIME NULL,
    password_reset_requested_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_utilisateur_reset_token_hash (password_reset_token_hash)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS utilisateur_blocage (
    idUtilisateur INT UNSIGNED NOT NULL,
    idUtilisateurBloque INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idUtilisateur, idUtilisateurBloque),
    KEY idx_utilisateur_blocage_bloque (idUtilisateurBloque),
    CONSTRAINT fk_utilisateur_blocage_utilisateur
        FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_utilisateur_blocage_bloque
        FOREIGN KEY (idUtilisateurBloque) REFERENCES utilisateur(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS offre (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO offre (nom)
VALUES ('Tomates bio'), ('Pommes de terre'), ('Oranges');

CREATE TABLE IF NOT EXISTS association (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    domaine VARCHAR(100) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    telephone VARCHAR(30) NOT NULL,
    email VARCHAR(180) NOT NULL,
    responsable VARCHAR(150) NOT NULL,
    image_path VARCHAR(255) NULL,
    produit_demande VARCHAR(100) NOT NULL DEFAULT '',
    quantite_demandee_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    capacite_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    objectif_mensuel_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    statut ENUM('en_attente', 'active', 'inactive') NOT NULL DEFAULT 'en_attente',
    id_user INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_association_email (email),
    CONSTRAINT fk_association_user
        FOREIGN KEY (id_user) REFERENCES utilisateur(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS avis (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    note TINYINT UNSIGNED NOT NULL,
    fraicheur TINYINT UNSIGNED NOT NULL,
    commentaire TEXT NOT NULL,
    date_avis DATE NOT NULL DEFAULT (CURRENT_DATE),
    statut VARCHAR(20) NOT NULL DEFAULT 'publie',
    idOffre INT UNSIGNED NOT NULL,
    idAuteur INT UNSIGNED NULL,
    auteur_affiche VARCHAR(120) NULL,
    image_path VARCHAR(64) NULL,
    legacy_source VARCHAR(64) NULL,
    legacy_id VARCHAR(191) NULL,
    likes_importes INT UNSIGNED NOT NULL DEFAULT 0,
    votes_positifs_importes INT UNSIGNED NOT NULL DEFAULT 0,
    votes_negatifs_importes INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_avis_legacy_source (legacy_source, legacy_id),
    CONSTRAINT fk_avis_offre
        FOREIGN KEY (idOffre) REFERENCES offre(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_avis_user
        FOREIGN KEY (idAuteur) REFERENCES utilisateur(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS avis_enregistre (
    idUtilisateur INT UNSIGNED NOT NULL,
    idAvis INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idUtilisateur, idAvis),
    KEY idx_avis_enregistre_avis (idAvis),
    CONSTRAINT fk_avis_enregistre_utilisateur
        FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_avis_enregistre_avis
        FOREIGN KEY (idAvis) REFERENCES avis(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS avis_commentaire (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idAvis INT UNSIGNED NOT NULL,
    idAuteur INT UNSIGNED NULL,
    texte TEXT NOT NULL,
    auteur_affiche VARCHAR(120) NULL,
    legacy_source VARCHAR(64) NULL,
    legacy_id VARCHAR(191) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_avis_commentaire_legacy_source (legacy_source, legacy_id),
    CONSTRAINT fk_avis_commentaire_avis
        FOREIGN KEY (idAvis) REFERENCES avis(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_avis_commentaire_user
        FOREIGN KEY (idAuteur) REFERENCES utilisateur(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS avis_reaction (
    idAvis INT UNSIGNED NOT NULL,
    idAuteur INT UNSIGNED NOT NULL,
    aime BOOLEAN NOT NULL DEFAULT FALSE,
    vote ENUM('up', 'down') NULL,
    PRIMARY KEY (idAvis, idAuteur),
    CONSTRAINT fk_avis_reaction_avis
        FOREIGN KEY (idAvis) REFERENCES avis(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_avis_reaction_user
        FOREIGN KEY (idAuteur) REFERENCES utilisateur(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS signalement (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    motif VARCHAR(20) NOT NULL,
    description TEXT NOT NULL,
    auteur VARCHAR(100) NOT NULL,
    date_signalement DATE NOT NULL DEFAULT (CURRENT_DATE),
    statut VARCHAR(20) NOT NULL DEFAULT 'attente',
    idAvis INT UNSIGNED NOT NULL,
    idAuteur INT UNSIGNED NULL,
    legacy_source VARCHAR(64) NULL,
    legacy_id VARCHAR(191) NULL,
    UNIQUE KEY uq_signalement_legacy_source (legacy_source, legacy_id),
    CONSTRAINT fk_signalement_avis
        FOREIGN KEY (idAvis) REFERENCES avis(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_signalement_user
        FOREIGN KEY (idAuteur) REFERENCES utilisateur(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS don (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    quantite FLOAT NOT NULL,
    produit VARCHAR(100) NOT NULL DEFAULT 'Non precise',
    date_retrait DATE NOT NULL,
    date_consommation DATE NULL,
    remarque TEXT NULL,
    statut ENUM('en_attente', 'confirme', 'annule', 'expire', 'termine') NOT NULL DEFAULT 'en_attente',
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    id_association INT UNSIGNED NOT NULL,
    id_user INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_don_association
        FOREIGN KEY (id_association) REFERENCES association(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_don_user
        FOREIGN KEY (id_user) REFERENCES utilisateur(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS don_rating (
    id_don INT UNSIGNED NOT NULL PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL,
    note TINYINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_don_rating_don
        FOREIGN KEY (id_don) REFERENCES don(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_don_rating_user
        FOREIGN KEY (id_user) REFERENCES utilisateur(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_don_rating_user (id_user),
    INDEX idx_don_rating_note (note)
) ENGINE=InnoDB;

INSERT IGNORE INTO association (nom, domaine, ville, telephone, email, responsable)
VALUES
('Solidarite rurale', 'Alimentation solidaire', 'Tunis', '22111222', 'contact@solidarite-rurale.tn', 'Nadia Ben Salem'),
('Terre partagee', 'Agriculture', 'Sousse', '23777888', 'contact@terre-partagee.tn', 'Walid Trabelsi');
