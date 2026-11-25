CREATE DATABASE IF NOT EXISTS cre_seko_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cre_seko_db;

CREATE TABLE IF NOT EXISTS utilisateurs (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nom VARCHAR(120) NOT NULL,
 username VARCHAR(60) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('ADMIN','FACTURIER','CAISSIER','TECHNICIEN','SUPERVISEUR') NOT NULL DEFAULT 'ADMIN',
 actif TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nom VARCHAR(100) NOT NULL UNIQUE,
 description VARCHAR(255) NULL,
 tarif_mensuel DECIMAL(15,2) NOT NULL DEFAULT 0,
 actif TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS abonnes (
 code_consommateur VARCHAR(40) PRIMARY KEY,
 nom_complet VARCHAR(150) NOT NULL,
 telephone VARCHAR(30) NULL,
 quartier VARCHAR(100) NULL,
 avenue VARCHAR(100) NULL,
 cabine VARCHAR(30) NOT NULL,
 axe VARCHAR(30) NOT NULL,
 categorie_id INT UNSIGNED NOT NULL,
 date_abonnement DATE NOT NULL,
 statut ENUM('ACTIF','COUPE','RESILIE') NOT NULL DEFAULT 'ACTIF',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_abonne_categorie FOREIGN KEY (categorie_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS factures (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 numero VARCHAR(40) NOT NULL UNIQUE,
 code_consommateur VARCHAR(40) NOT NULL,
 periode CHAR(7) NOT NULL,
 categorie_nom VARCHAR(100) NOT NULL,
 tarif_applique DECIMAL(15,2) NOT NULL,
 montant_paye DECIMAL(15,2) NOT NULL DEFAULT 0,
 date_emission DATE NOT NULL,
 date_limite DATE NULL,
 statut ENUM('IMPAYEE','PARTIELLE','PAYEE','ANNULEE') NOT NULL DEFAULT 'IMPAYEE',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_facture_abonne_periode(code_consommateur, periode),
 CONSTRAINT fk_facture_abonne FOREIGN KEY (code_consommateur) REFERENCES abonnes(code_consommateur)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS paiements (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 numero_recu VARCHAR(40) NOT NULL UNIQUE,
 facture_id BIGINT UNSIGNED NOT NULL,
 montant DECIMAL(15,2) NOT NULL,
 date_paiement DATETIME NOT NULL,
 mode_paiement ENUM('ESPECES') NOT NULL DEFAULT 'ESPECES',
 reference_operation VARCHAR(100) NULL,
 utilisateur_id INT UNSIGNED NULL,
 annule TINYINT(1) NOT NULL DEFAULT 0,
 motif_annulation VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_paiement_facture FOREIGN KEY (facture_id) REFERENCES factures(id),
 CONSTRAINT fk_paiement_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS interventions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 code_consommateur VARCHAR(40) NOT NULL,
 type ENUM('COUPURE','REMISE') NOT NULL,
 motif VARCHAR(255) NOT NULL,
 technicien VARCHAR(120) NULL,
 ordre_date DATETIME NOT NULL,
 execution_date DATETIME NULL,
 statut ENUM('EN_ATTENTE','EXECUTEE','ANNULEE') NOT NULL DEFAULT 'EN_ATTENTE',
 observation TEXT NULL,
 utilisateur_id INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_intervention_abonne FOREIGN KEY (code_consommateur) REFERENCES abonnes(code_consommateur),
 CONSTRAINT fk_intervention_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS journal_activites (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 utilisateur_id INT UNSIGNED NULL,
 action VARCHAR(100) NOT NULL,
 details TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_journal_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB;

-- Compte initial : admin / ChangeMe123!
-- Le hash est créé automatiquement au premier lancement si la table utilisateurs est vide.

CREATE TABLE IF NOT EXISTS historique_tarifs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 categorie_id INT UNSIGNED NOT NULL,
 ancien_tarif DECIMAL(15,2) NULL,
 nouveau_tarif DECIMAL(15,2) NOT NULL,
 utilisateur_id INT UNSIGNED NULL,
 created_at DATETIME NOT NULL,
 CONSTRAINT fk_ht_categorie FOREIGN KEY (categorie_id) REFERENCES categories(id),
 CONSTRAINT fk_ht_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB;
