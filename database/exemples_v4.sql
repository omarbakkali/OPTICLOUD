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
