-- =====================================================================
--  OPTI CLOUD PRO  ·  donnees_demo.sql   (OPTIONNEL — pour une base neuve)
--  Quelques lignes d'exemple pour tester l'application. N'ajoute que les lignes absentes (INSERT IGNORE).
--  Ne l'importez PAS si vous avez déjà vos vraies données.
--  Les statistiques du tableau de bord sont toujours calculées depuis les tables : rien n'est écrit en dur.
-- =====================================================================
USE `opticloud`;
SET NAMES utf8;
INSERT IGNORE INTO `categorie` (`idcategorie`,`nomcategorie`) VALUES
 ('CAT01','Lunettes de vue'),('CAT02','Lunettes de soleil'),('CAT03','Lunettes enfant'),('CAT04','Accessoires');
INSERT IGNORE INTO `marque` (`idmarque`,`nom`,`pays`,`description`) VALUES
 ('RB','Ray-Ban','Italie','Montures et solaires iconiques'),('ESS','Essilor','France','Verres optiques'),
 ('ZE','Zeiss','Allemagne','Verres haute précision'),('AC','Acuvue','États-Unis','Lentilles de contact'),('OA','Oakley','États-Unis','Sport et solaires');
INSERT IGNORE INTO `fournisseur` (`idfournisseur`,`nom`,`responsable`,`adresse`,`ville`,`telephone`,`email`) VALUES
 (1,'OptiDistrib Maroc','Karim Benali','12 Bd Zerktouni','Casablanca','0522000001','contact@optidistrib.ma'),
 (2,'Vision Import','Salma Idrissi','45 Av. Hassan II','Rabat','0537000002','ventes@visionimport.ma'),
 (3,'LensPro','Youssef Alaoui','8 Rue de Fès','Tétouan','0539000003','info@lenspro.ma');
INSERT IGNORE INTO `monture` (`idmonture`,`reference`,`modele`,`couleur`,`materiau`,`genre`,`prix`,`stock`,`idmarque`,`idfournisseur`,`idcategorie`,`description`) VALUES
 (1,'RB3025','Aviator Classic','Doré','Métal','mixte',1450.00,14,'RB',1,'CAT02','Aviateur légendaire'),
 (2,'RB5154','Clubmaster','Noir','Acétate','homme',1250.00,6,'RB',1,'CAT01',NULL),
 (3,'OA9102','Holbrook','Gris','Plastique','homme',1190.00,0,'OA',2,'CAT02','Style sportif'),
 (4,'RB9052','Junior Round','Bleu','TR90','enfant',690.00,22,'RB',2,'CAT03',NULL),
 (5,'TI2201','Titane Léger','Argent','Titane','femme',1890.00,3,'OA',1,'CAT01','Ultra léger'),
 (6,'RB4165','Justin','Écaille','Acétate','mixte',980.00,12,'RB',2,'CAT01',NULL);
INSERT IGNORE INTO `lentille` (`idlentille`,`nom`,`idmarque`,`type`,`materiau`,`correction`,`couleur`,`diametre`,`rayon_courbure`,`puissance_min`,`puissance_max`,`prix`,`stock`,`idfournisseur`,`description`) VALUES
 ('LT001','Acuvue Moist 1-Day','AC','journalière','Hydrogel','sphérique','transparent',14.2,8.50,-12.00,6.00,320.00,40,3,NULL),
 ('LT002','Acuvue Oasys','AC','hebdomadaire','Silicone-hydrogel','sphérique','transparent',14.0,8.40,-12.00,8.00,280.00,18,3,NULL),
 ('LT003','Acuvue Toric','AC','mensuelle','Silicone-hydrogel','torique','transparent',14.5,8.50,-9.00,6.00,350.00,4,3,'Pour astigmatisme'),
 ('LT004','Multifocale Pro','AC','mensuelle','Hydrogel','multifocale','transparent',14.2,8.60,-8.00,5.00,420.00,0,3,NULL);
INSERT IGNORE INTO `verre` (`idverre`,`nom`,`type`,`indice`,`traitement`,`prix`,`stock`,`idmarque`,`description`) VALUES
 ('ZE20','Zeiss Individual 2','Progressif',1.60,'Antireflet DuraVision',2450.00,10,'ZE',NULL),
 ('ES10','Essilor Varilux X','Progressif',1.67,'Crizal Sapphire',2890.00,5,'ESS',NULL),
 ('ES20','Essilor Eyezen','Simple',1.50,'Filtre lumière bleue',890.00,32,'ESS',NULL),
 ('ZE30','Zeiss Photofusion','Bifocal',1.74,'Photochromique',1990.00,0,'ZE','Teinte auto');
INSERT IGNORE INTO `opticien` (`idopticien`,`nommagasin`,`responsable`,`telephone`,`email`,`adresse`,`ville`,`pays`,`dateinscription`,`statut`,`license`,`motdepasse`) VALUES
 (1,'Optique Vision Plus','Nadia Tazi','0612000001','vision@plus.ma','10 Rue Atlas','Casablanca','Maroc','2025-02-10','actif','LIC-OPT-1001',''),
 (2,'Lunetterie du Nord','Hamza Ouazzani','0612000002','contact@lunnord.ma','3 Av. Mohammed V','Tétouan','Maroc','2025-05-22','actif','LIC-OPT-1002',''),
 (3,'Optic Center','Imane Berrada','0612000003','info@opticcenter.ma','21 Bd Anfa','Casablanca','Maroc','2025-09-01','inactif','LIC-OPT-1003','');
