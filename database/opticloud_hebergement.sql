-- ============================================================================
--  VERSION HÉBERGEMENT (cPanel, Plesk, OVH, o2switch…) : sans CREATE DATABASE ni USE.
--  1) Créez la base dans l'interface de l'hébergeur  2) phpMyAdmin → cliquez sur cette base → Importer → ce fichier.
--  Ensuite : changez les mots de passe admin / employe (voir HEBERGEMENT.md).
-- ============================================================================
-- =====================================================================
--  OPTI CLOUD PRO  ·  opticloud_avec_vos_donnees.sql
--  Crée la base « opticloud » avec VOS données (montures, lentilles, verres, marques, fournisseurs,
--  catégories, opticiens) + les tables de l'application + les comptes de démonstration.
--
--  MODE D'EMPLOI (phpMyAdmin) : cliquez sur « Importer » (sans choisir de base) -> ce fichier -> Exécuter.
--  Puis dans config/config.php : DB_NAME = 'opticloud'  (déjà réglé dans cette version).
--  Sans danger : peut être ré-importé, il ne supprime rien. Compatible MySQL 5.0 et plus.
-- =====================================================================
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
