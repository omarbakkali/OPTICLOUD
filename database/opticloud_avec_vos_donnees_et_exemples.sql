-- =====================================================================
--  OPTI CLOUD PRO  ·  opticloud_avec_vos_donnees.sql
--  Crée la base « opticloud » avec VOS données (montures, lentilles, verres, marques, fournisseurs,
--  catégories, opticiens) + les tables de l'application + les comptes de démonstration.
--
--  MODE D'EMPLOI (phpMyAdmin) : cliquez sur « Importer » (sans choisir de base) -> ce fichier -> Exécuter.
--  Puis dans config/config.php : DB_NAME = 'opticloud'  (déjà réglé dans cette version).
--  Sans danger : peut être ré-importé, il ne supprime rien. Compatible MySQL 5.0 et plus.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS `opticloud` CHARACTER SET utf8 COLLATE utf8_unicode_ci;
USE `opticloud`;
SET NAMES utf8;

-- ---------------------------------------------------------------------
-- 1) Vos tables et vos données
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categorie` (
  `idcategorie` varchar(10) NOT NULL,
  `nomcategorie` varchar(100) NOT NULL,
  PRIMARY KEY  (`idcategorie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

INSERT IGNORE INTO `categorie` (`idcategorie`, `nomcategorie`) VALUES
('CAT01', 'Lunettes de vue'),
('CAT02', 'Lunettes de soleil'),
('CAT03', 'Lentilles de contact'),
('CAT04', 'Accessoires'),
('CAT05', 'Produits d''entretien'),
('CAT06', 'Montures enfants'),
('CAT07', 'Montures femmes'),
('CAT08', 'Montures hommes');

CREATE TABLE IF NOT EXISTS `fournisseur` (
  `idfournisseur` int(11) NOT NULL auto_increment,
  `nom` varchar(100) default NULL,
  `responsable` varchar(100) default NULL,
  `adresse` varchar(200) default NULL,
  `ville` varchar(100) default NULL,
  `telephone` varchar(20) default NULL,
  `email` varchar(100) default NULL,
  PRIMARY KEY  (`idfournisseur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci AUTO_INCREMENT=6 ;

INSERT IGNORE INTO `fournisseur` (`idfournisseur`, `nom`, `responsable`, `adresse`, `ville`, `telephone`, `email`) VALUES
(1, 'Optique Atlas', 'Ahmed Benali', '12 Avenue Hassan II', 'Casablanca', '0522123456', 'contact@optiqueatlas.ma'),
(2, 'Vision Tanger', 'Youssef El Idrissi', '45 Rue Mohammed V', 'Tanger', '0539932145', 'info@visiontanger.ma'),
(3, 'Optic Rabat', 'Karim Bennis', '8 Avenue Fal Ould Oumeir', 'Rabat', '0537765432', 'contact@opticrabat.ma'),
(4, 'Lunettes Agadir', 'Said Amrani', '21 Boulevard Hassan I', 'Agadir', '0528234567', 'service@lunettesagadir.ma'),
(5, 'Optique Fes', 'Hassan Fassi', '15 Rue Allal Ben Abdellah', 'Fes', '0535647382', 'contact@optiquefes.ma');

CREATE TABLE IF NOT EXISTS `lentille` (
  `idlentille` varchar(10) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `idmarque` varchar(5) default NULL,
  `type` enum('journalière','hebdomadaire','mensuelle','annuelle') default NULL,
  `materiau` varchar(50) default NULL,
  `correction` enum('sphérique','torique','multifocale') default NULL,
  `couleur` varchar(50) default NULL,
  `diametre` decimal(4,1) default NULL,
  `rayon_courbure` decimal(4,2) default NULL,
  `puissance_min` decimal(5,2) default NULL,
  `puissance_max` decimal(5,2) default NULL,
  `prix` decimal(10,2) default NULL,
  `stock` int(11) default '0',
  `idfournisseur` int(11) default NULL,
  `description` varchar(255) default NULL,
  `date_creation` timestamp NOT NULL default CURRENT_TIMESTAMP,
  PRIMARY KEY  (`idlentille`),
  KEY `idmarque` (`idmarque`),
  KEY `idfournisseur` (`idfournisseur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

INSERT IGNORE INTO `lentille` (`idlentille`, `nom`, `idmarque`, `type`, `materiau`, `correction`, `couleur`, `diametre`, `rayon_courbure`, `puissance_min`, `puissance_max`, `prix`, `stock`, `idfournisseur`, `description`) VALUES
('LT001', 'Acuvue Oasys', 'CK', 'hebdomadaire', 'Silicone-hydrogel', 'sphérique', 'transparent', 14.0, 8.40, -6.00, 4.00, 180.00, 50, 1, 'Lentille haute respirabilité pour port prolongé'),
('LT002', 'Air Optix Night & Day', 'OK', 'mensuelle', 'Silicone-hydrogel', 'sphérique', 'bleu clair', 13.8, 8.60, -8.00, 6.00, 220.00, 40, 2, 'Lentille mensuelle autorisée pour le port nocturne'),
('LT003', 'Bausch Soflens Toric', 'RB', 'mensuelle', 'Hydrogel', 'torique', 'gris', 14.5, 8.50, -4.00, 2.00, 260.00, 30, 3, 'Lentille torique pour correction de l''astigmatisme'),
('LT004', 'Dailies Total 1', 'ES', 'journalière', 'Silicone-hydrogel', 'sphérique', 'transparent', 14.1, 8.50, -6.00, 3.00, 150.00, 60, 4, 'Lentille journalière ultra-confortable'),
('LT005', 'Biofinity Multifocal', 'HO', 'mensuelle', 'Silicone-hydrogel', 'multifocale', 'vert', 14.0, 8.60, -5.00, 3.00, 300.00, 25, 5, 'Lentille multifocale pour correction de la presbytie');

CREATE TABLE IF NOT EXISTS `marque` (
  `idmarque` varchar(5) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `pays` varchar(100) default NULL,
  `description` varchar(255) default NULL,
  PRIMARY KEY  (`idmarque`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

INSERT IGNORE INTO `marque` (`idmarque`, `nom`, `pays`, `description`) VALUES
('AD', 'Adidas', 'Allemagne', 'Marque sportive internationale'),
('BB', 'Burberry', 'Royaume-Uni', 'Marque britannique de mode et accessoires'),
('BV', 'Bvlgari', 'Italie', 'Maison de luxe italienne proposant des lunettes'),
('CH', 'Chanel', 'France', 'Maison de haute couture produisant des lunettes'),
('CK', 'Calvin Klein', 'USA', 'Marque de mode américaine minimaliste'),
('CR', 'Carrera', 'Autriche', 'Marque connue pour ses lunettes de soleil sport'),
('DG', 'Dolce & Gabbana', 'Italie', 'Marque de luxe italienne très populaire'),
('DR', 'Dior', 'France', 'Marque de luxe française avec lunettes élégantes'),
('EA', 'Emporio Armani', 'Italie', 'Ligne de mode Armani avec lunettes modernes'),
('ES', 'Essilor', 'France', 'Leader mondial des verres correcteurs'),
('GC', 'Gucci', 'Italie', 'Marque de luxe proposant des lunettes élégantes'),
('GU', 'Guess', 'USA', 'Marque de mode américaine avec lunettes tendance'),
('HB', 'Hugo Boss', 'Allemagne', 'Marque allemande de mode et lunettes'),
('HO', 'Hoya', 'Japon', 'Fabricant japonais de verres optiques'),
('LC', 'Lacoste', 'France', 'Marque française de sport et mode'),
('MB', 'Montblanc', 'Allemagne', 'Marque de luxe connue pour ses accessoires'),
('NK', 'Nikon', 'Japon', 'Marque connue pour les verres et instruments optiques'),
('OK', 'Oakley', 'USA', 'Marque spécialisée dans les lunettes sportives'),
('PL', 'Police', 'Italie', 'Marque de lunettes au style urbain'),
('PM', 'Puma', 'Allemagne', 'Marque sportive proposant lunettes et accessoires'),
('PR', 'Prada', 'Italie', 'Marque italienne de mode avec lunettes premium'),
('PS', 'Persol', 'Italie', 'Marque italienne de lunettes haut de gamme'),
('RB', 'Ray-Ban', 'Italie', 'Marque célèbre de lunettes de soleil et montures'),
('RD', 'Rodenstock', 'Allemagne', 'Fabricant allemand de verres et montures'),
('SH', 'Shamir', 'Israël', 'Fabricant international de verres ophtalmiques'),
('SK', 'Seiko', 'Japon', 'Marque japonaise produisant des verres optiques'),
('TF', 'Tom Ford', 'USA', 'Marque de mode produisant des lunettes de luxe'),
('TK', 'Tokai', 'Japon', 'Fabricant japonais de verres optiques'),
('VS', 'Versace', 'Italie', 'Marque de mode italienne de luxe'),
('ZE', 'Zeiss', 'Allemagne', 'Entreprise spécialisée en optique de précision');

CREATE TABLE IF NOT EXISTS `monture` (
  `idmonture` int(11) NOT NULL auto_increment,
  `reference` varchar(50) NOT NULL,
  `modele` varchar(100) default NULL,
  `couleur` varchar(50) default NULL,
  `materiau` varchar(50) default NULL,
  `genre` enum('homme','femme','enfant','mixte') default NULL,
  `prix` decimal(10,2) default NULL,
  `stock` int(11) default '0',
  `idmarque` varchar(10) default NULL,
  `idfournisseur` int(11) default NULL,
  `idcategorie` varchar(10) default NULL,
  `description` varchar(255) default NULL,
  `date_creation` timestamp NOT NULL default CURRENT_TIMESTAMP,
  PRIMARY KEY  (`idmonture`),
  KEY `idmarque` (`idmarque`),
  KEY `idfournisseur` (`idfournisseur`),
  KEY `idcategorie` (`idcategorie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci AUTO_INCREMENT=21 ;

INSERT IGNORE INTO `monture` (`idmonture`, `reference`, `modele`, `couleur`, `materiau`, `genre`, `prix`, `stock`, `idmarque`, `idfournisseur`, `idcategorie`, `description`) VALUES
(11, 'CH011', 'Paris Chic', 'Noir', 'Acétate', 'femme', 2800.00, 6, 'CH', 2, 'CAT07', 'Monture élégante inspirée de la mode parisienne'),
(12, 'TF012', 'Luxury Vision', 'Marron', 'Acétate', 'homme', 3200.00, 5, 'TF', 3, 'CAT08', 'Monture haut de gamme avec finition premium'),
(13, 'VS013', 'Golden Frame', 'Doré', 'Métal', 'femme', 3500.00, 3, 'VS', 1, 'CAT07', 'Monture luxe avec détails dorés'),
(14, 'AD014', 'Sport Active', 'Bleu/Noir', 'Plastique', 'homme', 1300.00, 14, 'AD', 5, 'CAT08', 'Monture sportive légère'),
(15, 'NK015', 'Optic Clear', 'Transparent', 'Plastique', 'mixte', 1700.00, 10, 'NK', 4, 'CAT01', 'Monture discrète et légère'),
(16, 'MB016', 'Executive Line', 'Gris foncé', 'Titane', 'homme', 2900.00, 7, 'MB', 3, 'CAT08', 'Monture élégante pour cadres'),
(17, 'PL017', 'Street Style', 'Noir mat', 'Plastique', 'mixte', 1500.00, 11, 'PL', 2, 'CAT01', 'Monture urbaine moderne'),
(18, 'PM018', 'Kids Sport', 'Vert', 'Plastique', 'enfant', 800.00, 18, 'PM', 5, 'CAT06', 'Monture résistante pour enfants actifs'),
(19, 'BV019', 'Italian Elegance', 'Bordeaux', 'Acétate', 'femme', 3100.00, 4, 'BV', 1, 'CAT07', 'Monture italienne élégante'),
(20, 'RD020', 'Precision Optic', 'Argent', 'Métal', 'homme', 2600.00, 6, 'RD', 3, 'CAT08', 'Monture précise et robuste');

CREATE TABLE IF NOT EXISTS `opticien` (
  `idopticien` int(11) NOT NULL,
  `nommagasin` varchar(150) NOT NULL,
  `responsable` varchar(100) default NULL,
  `telephone` varchar(20) default NULL,
  `email` varchar(100) default NULL,
  `adresse` varchar(200) default NULL,
  `ville` varchar(100) default NULL,
  `pays` varchar(100) default NULL,
  `dateinscription` date default NULL,
  `statut` varchar(20) default NULL,
  `license` varchar(100) NOT NULL,
  `motdepasse` varchar(255) NOT NULL,
  PRIMARY KEY  (`idopticien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

INSERT IGNORE INTO `opticien` (`idopticien`, `nommagasin`, `responsable`, `telephone`, `email`, `adresse`, `ville`, `pays`, `dateinscription`, `statut`, `license`, `motdepasse`) VALUES
(1, 'Optique Vision Plus', 'Ahmed Benali', '0612345678', 'contact@visionplus.ma', '12 Rue Hassan II', 'Casablanca', 'Maroc', '2024-01-10', 'actif', 'OC0-000-0000', ''),
(2, 'Optique Al Amal', 'Youssef El Idrissi', '0623456789', 'contact@alamal.ma', '45 Avenue Mohammed V', 'Rabat', 'Maroc', '2024-02-05', 'actif', 'LIC-OPT-1002', ''),
(3, 'Optique Atlas', 'Karim Bensalem', '0634567890', 'atlas@optique.ma', '8 Rue Atlas', 'Marrakech', 'Maroc', '2024-03-12', 'actif', 'LIC-OPT-1003', ''),
(4, 'Optique Sahara', 'Hassan Lahlou', '0645678901', 'sahara@optique.ma', '23 Boulevard Zerktouni', 'Agadir', 'Maroc', '2024-04-02', 'actif', 'LIC-OPT-1004', ''),
(5, 'Optique Rif', 'Mohamed El Amrani', '0656789012', 'rif@optique.ma', '10 Rue Tetouan', 'Tanger', 'Maroc', '2024-05-15', 'actif', 'LIC-OPT-1005', ''),
(6, 'Optique Lumière', 'Fatima Zahra', '0667890123', 'lumiere@optique.ma', '5 Avenue France', 'Fes', 'Maroc', '2024-06-20', 'actif', 'LIC-OPT-1006', ''),
(7, 'Optique Horizon', 'Abdelkader Chraibi', '0678901234', 'horizon@optique.ma', '19 Rue Oujda', 'Oujda', 'Maroc', '2024-07-18', 'actif', 'LIC-OPT-1007', ''),
(8, 'Optique Centrale', 'Samir Belkadi', '0689012345', 'centrale@optique.ma', '3 Boulevard Centre', 'Meknes', 'Maroc', '2024-08-09', 'actif', 'LIC-OPT-1008', ''),
(9, 'Optique Médina', 'Rachid El Fassi', '0690123456', 'medina@optique.ma', '14 Rue Médina', 'Tetouan', 'Maroc', '2024-09-01', 'actif', 'LIC-OPT-1009', ''),
(10, 'Optique Al Bassar', 'Nadia Karimi', '0601234567', 'bassar@optique.ma', '7 Avenue Hassan I', 'Kenitra', 'Maroc', '2024-10-11', 'actif', 'LIC-OPT-1010', '');

CREATE TABLE IF NOT EXISTS `verre` (
  `idverre` varchar(10) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `type` varchar(50) default NULL,
  `indice` decimal(3,2) default NULL,
  `traitement` varchar(100) default NULL,
  `prix` decimal(10,2) default NULL,
  `idmarque` varchar(5) default NULL,
  `description` varchar(255) default NULL,
  `stock` int(11) NOT NULL default '0',
  `date_creation` timestamp NOT NULL default CURRENT_TIMESTAMP,
  PRIMARY KEY  (`idverre`),
  KEY `idmarque` (`idmarque`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

INSERT IGNORE INTO `verre` (`idverre`, `nom`, `type`, `indice`, `traitement`, `prix`, `idmarque`, `description`) VALUES
('ES18', 'Essilor Crizal', 'Progressif', 1.67, 'Antireflet', 950.00, 'ES', 'Verre progressif avec traitement Crizal'),
('ES19', 'Essilor EyeZen', 'Simple', 1.50, 'Antireflet', 400.00, 'ES', 'Verre pour usage numérique'),
('HO17', 'Hoya LifeStyle', 'Progressif', 1.60, 'Antireflet', 850.00, 'HO', 'Verre progressif personnalisé'),
('HO18', 'Hoya Sync', 'Simple', 1.50, 'Photochromique', 480.00, 'HO', 'Verre simple avec protection UV'),
('NK15', 'Nikon SeeMax', 'Simple', 1.50, 'Antireflet', 420.00, 'NK', 'Verre simple de qualité Nikon'),
('NK16', 'Nikon Presio', 'Progressif', 1.60, 'Antireflet', 880.00, 'NK', 'Verre progressif haute précision'),
('RD15', 'Rodenstock Perfection', 'Progressif', 1.67, 'Antireflet', 970.00, 'RD', 'Verre progressif premium'),
('RD16', 'Rodenstock Multigressif', 'Progressif', 1.67, 'Antireflet', 990.00, 'RD', 'Verre progressif avec adaptation rapide'),
('ZE18', 'Zeiss Individual', 'Progressif', 1.67, 'Antireflet', 1000.00, 'ZE', 'Verre progressif sur mesure'),
('ZE19', 'Zeiss DuraVision', 'Simple', 1.60, 'Antireflet', 520.00, 'ZE', 'Verre simple avec traitement durable');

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

-- ====================== DONNÉES D'EXEMPLE (clients, ventes, commandes…) ======================
-- ============================================================================
--  OPTI CLOUD PRO v4 — DONNÉES D'EXEMPLE (générées avec VOS produits)
--  8 clients, 7 ordonnances, 7 rendez-vous, 6 ventes (factures + paiements),
--  2 commandes fournisseurs et les mouvements de stock correspondants.
--  Les dates sont relatives au jour de l'import (les rendez-vous sont à venir).
--  Prérequis : tables v4 déjà créées (nouveautes_v4.sql ou opticloud_avec_vos_donnees.sql).
--  Réimportable sans doublons (INSERT IGNORE + identifiants fixes).
--  UTILISATION : phpMyAdmin → cliquez sur la base → Importer → ce fichier.
-- ============================================================================
SET NAMES utf8;

-- Les verres n'avaient pas de stock : 12 unités d'exemple (uniquement là où le stock est à 0)
UPDATE `verre` SET `stock` = 12 WHERE `stock` = 0;

INSERT IGNORE INTO `client` (`idclient`, `nom`, `telephone`, `email`, `date_naissance`, `ville`, `adresse`, `mutuelle`, `notes`, `date_creation`) VALUES
(1, 'Ahmed Alaoui', '0661123456', 'ahmed.alaoui@exemple.ma', '1985-03-12', 'Casablanca', '15 Rue Ibn Sina, Maarif', 'CNSS', 'Porte des lunettes depuis 10 ans.', NOW() - INTERVAL 60 DAY),
(2, 'Fatima Zahra Bennani', '0662234567', 'fz.bennani@exemple.ma', '1992-07-25', 'Rabat', '8 Avenue Hassan II, Agdal', 'CNOPS', 'Préfère les montures fines.', NOW() - INTERVAL 55 DAY),
(3, 'Youssef El Idrissi', '0663345678', NULL, '1978-11-02', 'Casablanca', '27 Boulevard Zerktouni', 'AXA Assurance', NULL, NOW() - INTERVAL 50 DAY),
(4, 'Khadija Tazi', '0664456789', 'khadija.tazi@exemple.ma', '2001-01-30', 'Marrakech', '3 Rue de la Liberté, Guéliz', NULL, 'Étudiante : prévoir une remise.', NOW() - INTERVAL 45 DAY),
(5, 'Omar Berrada', '0665567890', NULL, '1966-05-18', 'Fès', '41 Avenue des FAR', 'CNSS', 'Verres progressifs.', NOW() - INTERVAL 40 DAY),
(6, 'Salma Chraibi', '0666678901', 'salma.chraibi@exemple.ma', '1989-09-09', 'Tanger', '12 Rue de Fès', 'Saham Assurance', NULL, NOW() - INTERVAL 35 DAY),
(7, 'Mehdi Lahlou', '0667789012', NULL, '2012-04-21', 'Casablanca', '5 Rue Al Massira', NULL, 'Enfant : suivi de la myopie.', NOW() - INTERVAL 30 DAY),
(8, 'Nadia Fassi', '0668890123', 'nadia.fassi@exemple.ma', '1974-12-14', 'Agadir', '19 Avenue du Général Kettani', 'CNOPS', NULL, NOW() - INTERVAL 25 DAY);

INSERT IGNORE INTO `ordonnance` (`idordonnance`, `idclient`, `date_ordonnance`, `medecin`, `od_sph`, `od_cyl`, `od_axe`, `og_sph`, `og_cyl`, `og_axe`, `addition`, `ecart_pupillaire`, `notes`, `date_creation`) VALUES
(1, 1, CURDATE() - INTERVAL 430 DAY, 'Dr Bennis', -2.5, -0.75, 90, -2.25, -0.5, 80, NULL, 63, NULL, NOW()),
(2, 2, CURDATE() - INTERVAL 20 DAY, 'Dr Alami', -1.0, NULL, NULL, -1.25, -0.25, 100, NULL, 61, NULL, NOW()),
(3, 3, CURDATE() - INTERVAL 45 DAY, 'Dr Kettani', 0.5, NULL, NULL, 0.75, NULL, NULL, NULL, 64, NULL, NOW()),
(4, 4, CURDATE() - INTERVAL 10 DAY, 'Dr Alami', -3.75, -1.0, 170, -4.0, -0.75, 10, NULL, 60, NULL, NOW()),
(5, 5, CURDATE() - INTERVAL 60 DAY, 'Dr Bennis', 1.0, -0.5, 85, 1.25, -0.5, 95, 2.25, 66, NULL, NOW()),
(6, 6, CURDATE() - INTERVAL 200 DAY, 'Dr Kettani', -0.75, NULL, NULL, -0.5, NULL, NULL, NULL, 62, NULL, NOW()),
(7, 7, CURDATE() - INTERVAL 5 DAY, 'Dr Sebti', -1.5, -0.25, 15, -1.75, NULL, NULL, NULL, 55, NULL, NOW());

INSERT IGNORE INTO `rendez_vous` (`idrdv`, `idclient`, `date_rdv`, `heure`, `motif`, `statut`, `notes`) VALUES
(1, 1, CURDATE() + INTERVAL 0 DAY, '10:00', 'Examen de vue', 'confirme', NULL),
(2, 2, CURDATE() + INTERVAL 0 DAY, '15:30', 'Essayage', 'planifie', NULL),
(3, 4, CURDATE() + INTERVAL 1 DAY, '11:00', 'Retrait de commande', 'confirme', NULL),
(4, 8, CURDATE() + INTERVAL 2 DAY, '16:00', 'Lentilles de contact', 'planifie', NULL),
(5, 5, CURDATE() + INTERVAL 5 DAY, '09:30', 'Examen de vue', 'planifie', NULL),
(6, 3, CURDATE() + INTERVAL -3 DAY, '14:00', 'Réglage / réparation', 'termine', NULL),
(7, 6, CURDATE() + INTERVAL -7 DAY, '10:30', 'Essayage', 'annule', NULL);

INSERT IGNORE INTO `vente` (`idvente`, `numero`, `idclient`, `client_nom`, `date_vente`, `sous_total`, `remise`, `total`, `paye`, `statut`, `utilisateur_id`, `utilisateur_nom`, `notes`) VALUES
(1, CONCAT('F-', YEAR(CURDATE()), '-0001'), 1, 'Ahmed Alaoui', TIMESTAMP(CURDATE() - INTERVAL 28 DAY, '11:10:00'), 4700.00, 0.00, 4700.00, 4700.00, 'payee', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NULL),
(2, CONCAT('F-', YEAR(CURDATE()), '-0002'), 2, 'Fatima Zahra Bennani', TIMESTAMP(CURDATE() - INTERVAL 21 DAY, '15:25:00'), 3560.00, 50.00, 3510.00, 3510.00, 'payee', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NULL),
(3, CONCAT('F-', YEAR(CURDATE()), '-0003'), 3, 'Youssef El Idrissi', TIMESTAMP(CURDATE() - INTERVAL 14 DAY, '10:40:00'), 2100.00, 0.00, 2100.00, 1050.00, 'partielle', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NULL),
(4, CONCAT('F-', YEAR(CURDATE()), '-0004'), 5, 'Omar Berrada', TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '16:05:00'), 5100.00, 100.00, 5000.00, 5000.00, 'payee', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NULL),
(5, CONCAT('F-', YEAR(CURDATE()), '-0005'), 4, 'Khadija Tazi', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '12:20:00'), 3020.00, 0.00, 3020.00, 0.00, 'impayee', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NULL),
(6, CONCAT('F-', YEAR(CURDATE()), '-0006'), 6, 'Salma Chraibi', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '17:30:00'), 1300.00, 0.00, 1300.00, 520.00, 'partielle', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NULL);

INSERT IGNORE INTO `vente_ligne` (`idligne`, `idvente`, `produit_type`, `produit_id`, `designation`, `quantite`, `prix_unitaire`, `total_ligne`) VALUES
(1, 1, 'monture', '11', 'Monture · CH011 — Paris Chic', 1, 2800.00, 2800.00),
(2, 1, 'verre', 'ES18', 'Verre · Essilor Crizal', 2, 950.00, 1900.00),
(3, 2, 'monture', '12', 'Monture · TF012 — Luxury Vision', 1, 3200.00, 3200.00),
(4, 2, 'lentille', 'LT001', 'Lentille · Acuvue Oasys', 2, 180.00, 360.00),
(5, 3, 'monture', '14', 'Monture · AD014 — Sport Active', 1, 1300.00, 1300.00),
(6, 3, 'verre', 'ES19', 'Verre · Essilor EyeZen', 2, 400.00, 800.00),
(7, 4, 'monture', '12', 'Monture · TF012 — Luxury Vision', 1, 3200.00, 3200.00),
(8, 4, 'verre', 'ES18', 'Verre · Essilor Crizal', 2, 950.00, 1900.00),
(9, 5, 'monture', '11', 'Monture · CH011 — Paris Chic', 1, 2800.00, 2800.00),
(10, 5, 'lentille', 'LT002', 'Lentille · Air Optix Night & Day', 1, 220.00, 220.00),
(11, 6, 'monture', '14', 'Monture · AD014 — Sport Active', 1, 1300.00, 1300.00);

INSERT IGNORE INTO `paiement` (`idpaiement`, `idvente`, `date_paiement`, `montant`, `mode`, `reference`, `utilisateur_nom`) VALUES
(1, 1, TIMESTAMP(CURDATE() - INTERVAL 28 DAY, '11:10:00'), 4700.00, 'carte', NULL, 'Administrateur'),
(2, 2, TIMESTAMP(CURDATE() - INTERVAL 21 DAY, '15:25:00'), 3510.00, 'especes', NULL, 'Administrateur'),
(3, 3, TIMESTAMP(CURDATE() - INTERVAL 14 DAY, '10:40:00'), 1050.00, 'cheque', NULL, 'Administrateur'),
(4, 4, TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '16:05:00'), 5000.00, 'virement', NULL, 'Administrateur'),
(5, 6, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '17:30:00'), 520.00, 'carte', NULL, 'Administrateur');

INSERT IGNORE INTO `commande_fournisseur` (`idcommande`, `numero`, `idfournisseur`, `fournisseur_nom`, `date_commande`, `statut`, `total`, `notes`, `date_reception`, `utilisateur_nom`) VALUES
(1, CONCAT('BC-', YEAR(CURDATE()), '-0001'), 1, 'Optique Atlas', CURDATE() - INTERVAL 12 DAY, 'recue', 12100.00, NULL, NOW() - INTERVAL 9 DAY, 'Administrateur'),
(2, CONCAT('BC-', YEAR(CURDATE()), '-0002'), 2, 'Vision Tanger', CURDATE() - INTERVAL 2 DAY, 'commandee', 4790.00, NULL, NULL, 'Administrateur');

INSERT IGNORE INTO `commande_ligne` (`idligne`, `idcommande`, `produit_type`, `produit_id`, `designation`, `quantite`, `prix_achat`, `total_ligne`) VALUES
(1, 1, 'monture', '11', 'Monture · CH011 — Paris Chic', 6, 1540.00, 9240.00),
(2, 1, 'monture', '14', 'Monture · AD014 — Sport Active', 4, 715.00, 2860.00),
(3, 2, 'verre', 'ES18', 'Verre · Essilor Crizal', 8, 475.00, 3800.00),
(4, 2, 'lentille', 'LT001', 'Lentille · Acuvue Oasys', 10, 99.00, 990.00);

INSERT IGNORE INTO `mouvement_stock` (`id`, `produit_type`, `produit_id`, `produit_label`, `type_mouvement`, `quantite`, `stock_avant`, `stock_apres`, `motif`, `utilisateur_id`, `utilisateur_nom`, `date_mouvement`) VALUES
(1001, 'monture', '11', 'CH011 — Paris Chic', 'sortie', 1, 6, 5, 'Vente F-0001', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 28 DAY),
(1002, 'verre', 'ES18', 'Essilor Crizal', 'sortie', 2, 12, 10, 'Vente F-0001', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 28 DAY),
(1003, 'monture', '12', 'TF012 — Luxury Vision', 'sortie', 1, 5, 4, 'Vente F-0002', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 21 DAY),
(1004, 'lentille', 'LT001', 'Acuvue Oasys', 'sortie', 2, 50, 48, 'Vente F-0002', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 21 DAY),
(1005, 'monture', '14', 'AD014 — Sport Active', 'sortie', 1, 14, 13, 'Vente F-0003', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 14 DAY),
(1006, 'verre', 'ES19', 'Essilor EyeZen', 'sortie', 2, 12, 10, 'Vente F-0003', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 14 DAY),
(1007, 'monture', '11', 'CH011 — Paris Chic', 'entree', 6, 5, 11, 'Réception BC-0001', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 9 DAY),
(1008, 'monture', '14', 'AD014 — Sport Active', 'entree', 4, 13, 17, 'Réception BC-0001', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 9 DAY),
(1009, 'monture', '12', 'TF012 — Luxury Vision', 'sortie', 1, 4, 3, 'Vente F-0004', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 9 DAY),
(1010, 'verre', 'ES18', 'Essilor Crizal', 'sortie', 2, 10, 8, 'Vente F-0004', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 9 DAY),
(1011, 'monture', '11', 'CH011 — Paris Chic', 'sortie', 1, 11, 10, 'Vente F-0005', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 4 DAY),
(1012, 'lentille', 'LT002', 'Air Optix Night & Day', 'sortie', 1, 40, 39, 'Vente F-0005', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 4 DAY),
(1013, 'monture', '14', 'AD014 — Sport Active', 'sortie', 1, 17, 16, 'Vente F-0006', (SELECT `id` FROM `utilisateur` WHERE `username` = 'admin' LIMIT 1), 'Administrateur', NOW() - INTERVAL 1 DAY);

-- Stocks après ces ventes et réceptions (valeurs absolues)
UPDATE `lentille` SET `stock` = 48 WHERE `idlentille` = 'LT001';
UPDATE `lentille` SET `stock` = 39 WHERE `idlentille` = 'LT002';
UPDATE `monture` SET `stock` = 10 WHERE `idmonture` = '11';
UPDATE `monture` SET `stock` = 3 WHERE `idmonture` = '12';
UPDATE `monture` SET `stock` = 16 WHERE `idmonture` = '14';
UPDATE `verre` SET `stock` = 8 WHERE `idverre` = 'ES18';
UPDATE `verre` SET `stock` = 10 WHERE `idverre` = 'ES19';
