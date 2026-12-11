-- ============================================================================
--  OPTI CLOUD PRO v4 — NOUVEAUTÉS : clients, ordonnances, rendez-vous, ventes,
--  factures, paiements, commandes fournisseurs et journal d'activité.
--  Compatible MySQL 5.0+ / MariaDB (XAMPP, WAMP).
--  Sans danger : CREATE TABLE IF NOT EXISTS → vos données ne sont jamais touchées.
--  UTILISATION : phpMyAdmin → cliquez sur VOTRE base (ex. opticloud) → Importer → ce fichier.
-- ============================================================================
SET NAMES utf8;

CREATE TABLE IF NOT EXISTS `client` (
  `idclient`        INT NOT NULL AUTO_INCREMENT,
  `nom`             VARCHAR(150) NOT NULL,
  `telephone`       VARCHAR(30)  NULL,
  `email`           VARCHAR(150) NULL,
  `date_naissance`  DATE NULL,
  `ville`           VARCHAR(100) NULL,
  `adresse`         VARCHAR(255) NULL,
  `mutuelle`        VARCHAR(100) NULL,
  `notes`           TEXT NULL,
  `date_creation`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idclient`),
  KEY `idx_client_nom` (`nom`),
  KEY `idx_client_tel` (`telephone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `ordonnance` (
  `idordonnance`     INT NOT NULL AUTO_INCREMENT,
  `idclient`         INT NOT NULL,
  `date_ordonnance`  DATE NOT NULL,
  `medecin`          VARCHAR(150) NULL,
  `od_sph`           DECIMAL(5,2) NULL,
  `od_cyl`           DECIMAL(5,2) NULL,
  `od_axe`           INT NULL,
  `og_sph`           DECIMAL(5,2) NULL,
  `og_cyl`           DECIMAL(5,2) NULL,
  `og_axe`           INT NULL,
  `addition`         DECIMAL(4,2) NULL,
  `ecart_pupillaire` DECIMAL(4,1) NULL,
  `notes`            TEXT NULL,
  `date_creation`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idordonnance`),
  KEY `idx_ord_client` (`idclient`),
  KEY `idx_ord_date` (`date_ordonnance`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `rendez_vous` (
  `idrdv`     INT NOT NULL AUTO_INCREMENT,
  `idclient`  INT NOT NULL,
  `date_rdv`  DATE NOT NULL,
  `heure`     VARCHAR(5) NOT NULL,
  `motif`     VARCHAR(50) NULL,
  `statut`    VARCHAR(20) NOT NULL DEFAULT 'planifie',
  `notes`     VARCHAR(255) NULL,
  PRIMARY KEY (`idrdv`),
  KEY `idx_rdv_client` (`idclient`),
  KEY `idx_rdv_date` (`date_rdv`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `vente` (
  `idvente`         INT NOT NULL AUTO_INCREMENT,
  `numero`          VARCHAR(20) NOT NULL,
  `idclient`        INT NULL,
  `client_nom`      VARCHAR(150) NULL,
  `date_vente`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sous_total`      DECIMAL(10,2) NOT NULL DEFAULT 0,
  `remise`          DECIMAL(10,2) NOT NULL DEFAULT 0,
  `total`           DECIMAL(10,2) NOT NULL DEFAULT 0,
  `paye`            DECIMAL(10,2) NOT NULL DEFAULT 0,
  `statut`          VARCHAR(20) NOT NULL DEFAULT 'impayee',
  `utilisateur_id`  INT NULL,
  `utilisateur_nom` VARCHAR(100) NULL,
  `notes`           VARCHAR(255) NULL,
  PRIMARY KEY (`idvente`),
  UNIQUE KEY `uq_vente_numero` (`numero`),
  KEY `idx_vente_client` (`idclient`),
  KEY `idx_vente_date` (`date_vente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `vente_ligne` (
  `idligne`        INT NOT NULL AUTO_INCREMENT,
  `idvente`        INT NOT NULL,
  `produit_type`   VARCHAR(20) NOT NULL,
  `produit_id`     VARCHAR(20) NOT NULL,
  `designation`    VARCHAR(255) NOT NULL,
  `quantite`       INT NOT NULL,
  `prix_unitaire`  DECIMAL(10,2) NOT NULL,
  `total_ligne`    DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`idligne`),
  KEY `idx_vl_vente` (`idvente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `paiement` (
  `idpaiement`       INT NOT NULL AUTO_INCREMENT,
  `idvente`          INT NOT NULL,
  `date_paiement`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `montant`          DECIMAL(10,2) NOT NULL,
  `mode`             VARCHAR(20) NOT NULL,
  `reference`        VARCHAR(100) NULL,
  `utilisateur_nom`  VARCHAR(100) NULL,
  PRIMARY KEY (`idpaiement`),
  KEY `idx_pay_vente` (`idvente`),
  KEY `idx_pay_date` (`date_paiement`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `commande_fournisseur` (
  `idcommande`      INT NOT NULL AUTO_INCREMENT,
  `numero`          VARCHAR(20) NOT NULL,
  `idfournisseur`   INT NOT NULL,
  `fournisseur_nom` VARCHAR(150) NULL,
  `date_commande`   DATE NOT NULL,
  `statut`          VARCHAR(20) NOT NULL DEFAULT 'commandee',
  `total`           DECIMAL(10,2) NOT NULL DEFAULT 0,
  `notes`           VARCHAR(255) NULL,
  `date_reception`  DATETIME NULL,
  `utilisateur_nom` VARCHAR(100) NULL,
  `date_creation`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idcommande`),
  UNIQUE KEY `uq_cmd_numero` (`numero`),
  KEY `idx_cmd_fourn` (`idfournisseur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `commande_ligne` (
  `idligne`       INT NOT NULL AUTO_INCREMENT,
  `idcommande`    INT NOT NULL,
  `produit_type`  VARCHAR(20) NOT NULL,
  `produit_id`    VARCHAR(20) NOT NULL,
  `designation`   VARCHAR(255) NOT NULL,
  `quantite`      INT NOT NULL,
  `prix_achat`    DECIMAL(10,2) NOT NULL DEFAULT 0,
  `total_ligne`   DECIMAL(10,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (`idligne`),
  KEY `idx_cl_cmd` (`idcommande`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `journal` (
  `id`               BIGINT NOT NULL AUTO_INCREMENT,
  `date_action`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `utilisateur_id`   INT NULL,
  `utilisateur_nom`  VARCHAR(100) NULL,
  `action`           VARCHAR(30) NOT NULL,
  `module`           VARCHAR(40) NULL,
  `cible`            VARCHAR(200) NULL,
  `detail`           VARCHAR(255) NULL,
  `ip`               VARCHAR(45) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_j_date` (`date_action`),
  KEY `idx_j_user` (`utilisateur_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
