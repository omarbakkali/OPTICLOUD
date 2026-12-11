-- =====================================================================
--  OPTI CLOUD PRO  ·  opticloud_complet.sql      (BASE NEUVE)
--  Crée la base « opticloud » complète avec les comptes de démonstration.
--  Import dans phpMyAdmin : onglet « Importer » -> choisir ce fichier -> Exécuter.
--
--  • Vous avez DÉJÀ une base (ex. « opti cloude ») avec vos données ? N'utilisez PAS ce fichier :
--    sélectionnez votre base dans phpMyAdmin et importez  database/mise_a_niveau.sql  (vos données sont conservées).
--  • Compatible MySQL 5.0 / 5.1 / 5.5 / 5.6 / 5.7 / 8.x et MariaDB (WAMP, PHP 5.2 inclus).
-- =====================================================================
CREATE DATABASE IF NOT EXISTS `opticloud` CHARACTER SET utf8 COLLATE utf8_unicode_ci;
USE `opticloud`;
SET NAMES utf8;

-- ---------------------------------------------------------------------
-- 1) Tables d'origine (créées seulement si elles n'existent pas encore)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categorie` (
  `idcategorie`  VARCHAR(10)  NOT NULL,
  `nomcategorie` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`idcategorie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `fournisseur` (
  `idfournisseur` INT NOT NULL AUTO_INCREMENT,
  `nom`           VARCHAR(150) NOT NULL,
  `responsable`   VARCHAR(100) NOT NULL,
  `adresse`       VARCHAR(255) NULL,
  `ville`         VARCHAR(100) NULL,
  `telephone`     VARCHAR(30)  NULL,
  `email`         VARCHAR(150) NULL,
  PRIMARY KEY (`idfournisseur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `marque` (
  `idmarque`    VARCHAR(5)   NOT NULL,
  `nom`         VARCHAR(100) NOT NULL,
  `pays`        VARCHAR(100) NULL,
  `description` TEXT NULL,
  PRIMARY KEY (`idmarque`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `monture` (
  `idmonture`     INT NOT NULL AUTO_INCREMENT,
  `reference`     VARCHAR(50)  NOT NULL,
  `modele`        VARCHAR(150) NULL,
  `couleur`       VARCHAR(50)  NULL,
  `materiau`      VARCHAR(50)  NULL,
  `genre`         VARCHAR(20)  NULL,
  `prix`          DECIMAL(10,2) NOT NULL DEFAULT 0,
  `stock`         INT NOT NULL DEFAULT 0,
  `idmarque`      VARCHAR(5)   NULL,
  `idfournisseur` INT          NULL,
  `idcategorie`   VARCHAR(10)  NULL,
  `description`   TEXT NULL,
  `date_creation` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idmonture`),
  KEY `idx_monture_marque` (`idmarque`), KEY `idx_monture_fourn` (`idfournisseur`), KEY `idx_monture_cat` (`idcategorie`),
  CONSTRAINT `fk_monture_marque` FOREIGN KEY (`idmarque`)      REFERENCES `marque` (`idmarque`)           ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_monture_fourn`  FOREIGN KEY (`idfournisseur`) REFERENCES `fournisseur` (`idfournisseur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_monture_cat`    FOREIGN KEY (`idcategorie`)   REFERENCES `categorie` (`idcategorie`)     ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `lentille` (
  `idlentille`     VARCHAR(10)  NOT NULL,
  `nom`            VARCHAR(150) NOT NULL,
  `idmarque`       VARCHAR(5)   NULL,
  `type`           VARCHAR(30)  NULL,
  `materiau`       VARCHAR(50)  NULL,
  `correction`     VARCHAR(30)  NULL,
  `couleur`        VARCHAR(50)  NULL,
  `diametre`       DECIMAL(5,2) NULL,
  `rayon_courbure` DECIMAL(5,2) NULL,
  `puissance_min`  DECIMAL(5,2) NULL,
  `puissance_max`  DECIMAL(5,2) NULL,
  `prix`           DECIMAL(10,2) NOT NULL DEFAULT 0,
  `stock`          INT NOT NULL DEFAULT 0,
  `idfournisseur`  INT NULL,
  `description`    TEXT NULL,
  `date_creation`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idlentille`),
  KEY `idx_lentille_marque` (`idmarque`), KEY `idx_lentille_fourn` (`idfournisseur`),
  CONSTRAINT `fk_lentille_marque` FOREIGN KEY (`idmarque`)      REFERENCES `marque` (`idmarque`)           ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_lentille_fourn`  FOREIGN KEY (`idfournisseur`) REFERENCES `fournisseur` (`idfournisseur`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `verre` (
  `idverre`     VARCHAR(10)  NOT NULL,
  `nom`         VARCHAR(150) NOT NULL,
  `type`        VARCHAR(30)  NOT NULL,
  `indice`      DECIMAL(3,2) NULL,
  `traitement`  VARCHAR(150) NULL,
  `prix`        DECIMAL(10,2) NOT NULL DEFAULT 0,
  `stock`       INT NOT NULL DEFAULT 0,
  `idmarque`    VARCHAR(5) NULL,
  `description` TEXT NULL,
  `date_creation` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idverre`),
  KEY `idx_verre_marque` (`idmarque`),
  CONSTRAINT `fk_verre_marque` FOREIGN KEY (`idmarque`) REFERENCES `marque` (`idmarque`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `opticien` (
  `idopticien`      INT NOT NULL,
  `nommagasin`      VARCHAR(150) NOT NULL,
  `responsable`     VARCHAR(100) NOT NULL,
  `telephone`       VARCHAR(30)  NULL,
  `email`           VARCHAR(150) NULL,
  `adresse`         VARCHAR(255) NULL,
  `ville`           VARCHAR(100) NULL,
  `pays`            VARCHAR(100) NULL DEFAULT 'Maroc',
  `dateinscription` DATE NULL,
  `statut`          VARCHAR(20) NOT NULL DEFAULT 'actif',
  `license`         VARCHAR(50) NULL,
  `motdepasse`      VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`idopticien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ---------------------------------------------------------------------
-- 2) Nouvelles tables : comptes utilisateurs et mouvements de stock
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `utilisateur` (
  `id`                 INT NOT NULL AUTO_INCREMENT,
  `nom`                VARCHAR(100) NOT NULL,
  `username`           VARCHAR(50)  NOT NULL,
  `email`              VARCHAR(150) NULL,
  `motdepasse`         VARCHAR(255) NOT NULL COMMENT 'hash password_hash() — jamais en clair',
  `role`               ENUM('admin','employe') NOT NULL DEFAULT 'employe',
  `actif`              TINYINT(1) NOT NULL DEFAULT 1,
  `derniere_connexion` DATETIME NULL,
  `cree_le`            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_utilisateur_username` (`username`),
  UNIQUE KEY `uq_utilisateur_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `mouvement_stock` (
  `id`              BIGINT NOT NULL AUTO_INCREMENT,
  `produit_type`    ENUM('monture','lentille','verre') NOT NULL,
  `produit_id`      VARCHAR(20)  NOT NULL,
  `produit_label`   VARCHAR(200) NOT NULL COMMENT 'libellé mémorisé : l''historique survit à la suppression du produit',
  `type_mouvement`  ENUM('entree','sortie') NOT NULL,
  `quantite`        INT NOT NULL,
  `stock_avant`     INT NOT NULL,
  `stock_apres`     INT NOT NULL,
  `motif`           VARCHAR(255) NULL,
  `utilisateur_id`  INT NULL,
  `utilisateur_nom` VARCHAR(100) NULL,
  `date_mouvement`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mv_produit` (`produit_type`, `produit_id`),
  KEY `idx_mv_date` (`date_mouvement`),
  KEY `idx_mv_user` (`utilisateur_id`),
  CONSTRAINT `chk_mv_quantite` CHECK (`quantite` > 0),
  CONSTRAINT `fk_mv_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ---------------------------------------------------------------------
-- 3) Comptes de démonstration (créés seulement s'ils n'existent pas)
--    admin   / Admin@2026    -> Administrateur (accès total)
--    employe / Employe@2026  -> Employé (consultation + mouvements de stock)
--    ⚠ Changez ces mots de passe dès la première connexion (menu Profil).
-- ---------------------------------------------------------------------
INSERT INTO `utilisateur` (`nom`, `username`, `email`, `motdepasse`, `role`, `actif`)
SELECT 'Administrateur', 'admin', 'admin@opticloud.local', '$oc1$1088b7f1488d030c$76324850c0ffee51bacc86733fdaef5606abe61f', 'admin', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `utilisateur` WHERE `username` = 'admin');

INSERT INTO `utilisateur` (`nom`, `username`, `email`, `motdepasse`, `role`, `actif`)
SELECT 'Employé Démo', 'employe', 'employe@opticloud.local', '$oc1$92917bb427440a82$c38c4f8ebd861d06cc5c300c9aeecb074e22f228', 'employe', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `utilisateur` WHERE `username` = 'employe');

-- Comptes de démonstration déjà importés avec l'ancien format de mot de passe (illisible par PHP 5.2) : remplacés
-- uniquement s'ils ont encore le mot de passe d'origine (les comptes dont vous avez changé le mot de passe ne sont pas touchés).
UPDATE `utilisateur` SET `motdepasse` = '$oc1$1088b7f1488d030c$76324850c0ffee51bacc86733fdaef5606abe61f' WHERE `username` = 'admin'   AND `motdepasse` = '$2y$12$qBYY9VCibrdOKYXa1cgOTukltcgLMPOzdE3PAYz4nCAtY8N1ngPlC';
UPDATE `utilisateur` SET `motdepasse` = '$oc1$92917bb427440a82$c38c4f8ebd861d06cc5c300c9aeecb074e22f228' WHERE `username` = 'employe' AND `motdepasse` = '$2y$12$hmfvzXXb9jD/lJJVR/Vly.iCPdzjh03EsTbSjDCvIzuCoP9igxuke';

-- ---- v4 : clients, ordonnances, rendez-vous, ventes, paiements, commandes, journal ----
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
