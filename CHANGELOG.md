# Changelog

Toutes les évolutions notables du projet sont documentées dans ce fichier.

Le format s'appuie sur [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et le projet suit le [versionnage sémantique](https://semver.org/lang/fr/).

## [4.2.0] — 2026-12-11

### Ajouté

- Lien vers l'instance de démonstration en ligne dans le README.
- Identité visuelle du projet : logo vectoriel, bannière et captures d'interface dans `assets/branding/` et `docs/screenshots/`.
- Documentation structurée : guide d'installation, guide de déploiement, architecture, FAQ, politique de sécurité et guide de contribution.
- Fichiers `.htaccess` : blocage des dossiers sensibles, des scripts SQL, des journaux et du dossier `.git`.
- Modèles GitHub : rapport de bug, demande de fonctionnalité, modèle de pull request et intégration continue (lint PHP).
- Fichiers `.gitignore`, `.editorconfig` et licence MIT.

### Modifié

- **README** entièrement réécrit : présentation, fonctionnalités, stack, installation, sécurité et documentation.
- Écran de connexion : message et arguments alignés sur les modules de la version 4.
- Indicateurs du tableau de bord : montants longs affichés sans retour à la ligne sur les écrans intermédiaires.
- Journaux d'erreurs exclus du dépôt (conservés localement dans `storage/logs/`).

## [4.0.0] — 2026

### Ajouté

- **Clients** : fiche complète, historique des achats et des ordonnances.
- **Ordonnances** : correction OD / OG, addition, écart pupillaire.
- **Rendez-vous** : agenda, statuts et rappels sur le tableau de bord.
- **Ventes et factures** : panier multi-produits, remise, TVA, sortie de stock automatique, facture imprimable et PDF.
- **Paiements** : acompte, solde, modes de paiement, statuts *impayée / partielle / payée*.
- **Commandes fournisseurs** : bons de commande et réception automatique en stock.
- **Rapports** : chiffre d'affaires, encaissements, produits les plus vendus, impayés, export CSV.
- **Journal d'activité**, **sauvegarde** en un clic et page **État du système**.
- Tableau de bord illustré avec photos produits, alertes de stock et graphiques.

### Corrigé

- Liaison des paramètres à l'ajout et à la modification des lentilles et des verres.
- Reconnaissance des types de lentilles dans les listes.
- Suppression par simple lien remplacée par un formulaire POST protégé.
- Contrôle du stock lors des mouvements de sortie.

## Versions antérieures

Les versions 1.x à 3.x correspondaient à la gestion du catalogue, des fournisseurs, des marques, des catégories et des opticiens. Elles ne sont plus maintenues.
