# OPTI CLOUD PRO — Gestion d'un cabinet d'opticien

Application web PHP / MySQL : produits, stock avec historique, **clients, ordonnances, rendez-vous, ventes, factures, paiements,
commandes fournisseurs, rapports, journal d'activité et sauvegarde**, utilisateurs avec rôles, tableau de bord, exports PDF et CSV.
Compatible **XAMPP**, **WAMP** et **phpMyAdmin** (PHP 5.2 → 8.x).

---

## 0. Vous aviez déjà la version précédente (base `opticloud` déjà importée) ?

Il suffit d'ajouter les nouvelles tables : phpMyAdmin → cliquez sur la base **opticloud** → **Importer** → `database/nouveautes_v4.sql` → **Exécuter**.
Sans danger : vos données ne sont pas touchées. Remplacez ensuite le dossier du projet par celui-ci.

**Nouveautés de la version 4**

| Module | Ce que ça fait |
|---|---|
| **Clients** | Fiche client (téléphone, mutuelle…), historique des ordonnances et des achats |
| **Ordonnances** | Correction OD / OG (sphère, cylindre, axe), addition, écart pupillaire |
| **Rendez-vous** | Agenda (examen, essayage, retrait) avec statut ; rappel sur le tableau de bord |
| **Ventes & factures** | Panier multi-produits, remise, TVA, sortie de stock automatique, facture imprimable / PDF |
| **Paiements** | Acompte, solde, mode (espèces, carte, chèque, virement), statut impayée / partielle / payée |
| **Commandes fournisseurs** | Bon de commande ; « Réceptionner » ajoute automatiquement les quantités au stock |
| **Rapports** (admin) | Chiffre d'affaires par jour, encaissements, produits les plus vendus, vendeurs, impayés, export CSV |
| **Journal d'activité** (admin) | Qui a fait quoi et quand (connexions, créations, modifications, suppressions, ventes…) |
| **Sauvegarde** (admin) | Téléchargement d'une copie complète de la base (.sql) |
| **Données d'exemple** (admin) | Menu *Administration → Données d'exemple* : charge en un clic 8 clients, ordonnances, rendez-vous, 6 ventes et 2 commandes (avec vos produits) — ou importez `database/exemples_v4.sql` |
| **État du système** (admin) | Contrôle PHP, base, HTTPS, mots de passe par défaut, sauvegarde : tout doit être vert avant la mise en ligne |
| **Tableau de bord illustré** | Photos des montures (selon leur couleur), lentilles et verres ; alertes de stock et derniers produits avec vignettes |

Pour que vos factures portent le nom de votre magasin, modifiez `SHOP_NAME`, `SHOP_ADDRESS`, `SHOP_PHONE`, `SHOP_LEGAL`… et `TVA_RATE`
dans `config/config.php`. Les prix saisis sont **TTC** ; la facture détaille HT / TVA / TTC.

> **Mise en ligne sur un hébergement** : voir **`HEBERGEMENT.md`** (cPanel, sécurité, sauvegardes).
> Fichiers SQL : `opticloud_avec_vos_donnees_et_exemples.sql` (local, avec exemples) · `opticloud_avec_vos_donnees.sql` (local, sans exemples) ·
> `opticloud_hebergement.sql` (hébergeur, sans création de base) · `exemples_v4.sql` (ajoute les exemples à une base existante) ·
> `nouveautes_v4.sql` (ajoute les tables v4) · `mise_a_niveau.sql` (base d'origine, convertit en UTF-8) · `opticloud_complet.sql` (base neuve avec produits de démonstration).

## 1. Installation sur XAMPP / WAMP (5 minutes)

1. **Copier le dossier** `OPTICLOUD_PRO` dans le dossier web de WAMP (`www`).
2. **Démarrer WAMP** (icône verte) puis ouvrir **phpMyAdmin** : <http://localhost/phpmyadmin>.
3. **Préparer la base** — plusieurs cas :
   * **Le plus simple pour découvrir l'application** : onglet **Importer** (sans choisir de base) → `database/opticloud_avec_vos_donnees_et_exemples.sql` → **Exécuter**.
     Vous obtenez la base `opticloud` avec **vos produits + 8 clients, ordonnances, rendez-vous, 6 ventes, 2 commandes** déjà remplis.
   * **Vos données seules, sans exemples** : onglet **Importer** (sans choisir de base) → `database/opticloud_avec_vos_donnees.sql` → **Exécuter**.
     Cela crée la base `opticloud` avec vos données + les tables de l'application. `config/config.php` est déjà réglé sur `opticloud`.
   * **Vous avez déjà une base existante** (ex. `opti cloude`) : cliquez sur cette base dans la colonne de gauche, onglet **Importer**,
     choisissez `database/mise_a_niveau.sql` → **Exécuter** (une seule fois), puis mettez le nom de cette base dans `DB_NAME` (`config/config.php`).
   * **Base neuve** : onglet **Importer** → `database/opticloud_complet.sql` (crée la base `opticloud`), puis (optionnel) `database/donnees_demo.sql`.
4. **Vérifier `config/config.php`** : `DB_NAME` doit être le nom **exact** de votre base (livré avec `opticloud`),
   `DB_USER` / `DB_PASS` = vos identifiants MySQL (XAMPP / WAMP : `root` sans mot de passe).
5. **Ouvrir** <http://localhost/OPTICLOUD_PRO/> et se connecter.

**Prérequis : PHP 5.2 ou plus récent** (fonctionne de PHP 5.2 jusqu'à PHP 8.x) et MySQL 5.0 ou plus récent / MariaDB. Extensions : `mbstring`, `iconv`, et
`pdo_mysql` **ou** `mysql` (si `pdo_mysql` est absent, l'application utilise automatiquement l'extension `mysql` classique).
Pour activer `pdo_mysql` dans WAMP : icône WAMP → PHP → Extensions PHP → cocher `php_pdo_mysql`.

> **Compatibilité ancien PHP** : `includes/compat.php` fournit les fonctions absentes des vieux PHP (`password_hash`, `hash_equals`, `random_bytes`, `array_column`…).
> Si le serveur n'a pas bcrypt (PHP 5.2 sous Windows), les mots de passe sont stockés au format interne `$oc1$` (SHA-1 salé, 10 000 itérations) et passent
> automatiquement en bcrypt dès que le serveur le permet.

## Identité visuelle
Thème **Bleu nuit & Turquoise** : barre latérale bleu nuit, actions en turquoise, surfaces blanches sur fond gris clair, états de stock vert / ambre / rouge.
Toute la feuille de style est dans `assets/css/app.css` (les couleurs sont des variables en haut du fichier). Les visuels produits (`assets/images/products/`)
sont des images de présentation : remplacez-les par vos propres photos si vous le souhaitez.

## 2. Comptes de démonstration

| Rôle | Identifiant | Mot de passe |
|---|---|---|
| Administrateur | `admin` | `Admin@2026` |
| Employé | `employe` | `Employe@2026` |

> **Changez ces mots de passe dès la première connexion** (menu en haut à droite → *Mon profil*), ou créez vos propres comptes
> dans *Utilisateurs* puis désactivez ceux de démonstration.

> Employé : ventes, clients, ordonnances, rendez-vous, stock. Administrateur : tout, y compris commandes fournisseurs, rapports, utilisateurs, journal et sauvegarde.

## 3. Rôles et permissions

| Action | Administrateur | Employé |
|---|:---:|:---:|
| Tableau de bord, consulter produits et référentiels | ✔ | ✔ |
| Recherche, filtres, tri, export PDF / CSV | ✔ | ✔ |
| Mouvements de stock (entrée / sortie) + historique | ✔ | ✔ |
| Ajouter / modifier / supprimer produits, fournisseurs, marques, catégories, opticiens | ✔ | ✘ |
| Gestion des utilisateurs | ✔ | ✘ |

Les permissions sont définies à **un seul endroit** : `role_perms_map()` dans `config/config.php` (ex. ajouter `'create','edit'` à `employe` si vous voulez
qu'il puisse créer des produits). *Choix par défaut fait à partir de votre cahier des charges : l'employé consulte et gère le stock, sans toucher aux comptes ni au catalogue.*

## 4. Fonctionnalités

* **Tableau de bord** : nombre de montures / lentilles / verres / fournisseurs / marques, quantité totale en stock, valeur du stock, produits en rupture et en stock faible,
  derniers produits ajoutés, alertes, derniers mouvements, 3 graphiques. **Tous les chiffres viennent de MySQL** (aucune valeur écrite en dur).
* **Produits** (montures, lentilles, verres) : ajouter, modifier, supprimer, **consulter** (fiche), recherche **instantanée**, filtres (genre, type, marque, catégorie, état du stock), tri par colonne,
  pagination (10/25/50/100), validation navigateur **et** serveur, messages de confirmation / d'erreur.
* **Stock** : entrée / sortie, historique (date, utilisateur, avant → après, motif), mise à jour automatique.
  **Une sortie supérieure au stock disponible est refusée** (contrôle atomique côté base, sûr même avec deux utilisateurs en même temps).
  Le stock ne se modifie que par mouvement (traçabilité) ; à la création d'un produit, le stock initial est enregistré comme mouvement « Stock initial ».
* **Référentiels** : fournisseurs, marques, catégories, opticiens (fonction conservée de l'ancien projet), utilisateurs.
* **Exports** conservés et améliorés : PDF de chaque liste (tient compte des filtres) et CSV (Excel).
* Une marque / catégorie / un fournisseur encore utilisé(e) **ne peut pas être supprimé(e)** : message clair au lieu d'une erreur.

## 5. Sécurité

Mots de passe hachés (`password_hash` / `password_verify`) · requêtes préparées PDO partout · protection CSRF sur tous les formulaires ·
suppression et déconnexion uniquement en POST · session `HttpOnly` + `SameSite`, régénérée à la connexion · expiration après 1 h d'inactivité ·
blocage temporaire après 5 échecs de connexion · compte désactivé = session coupée immédiatement · sorties HTML échappées (anti-XSS) ·
tri limité à une liste blanche de colonnes · dossiers `config/`, `includes/`, `database/`, `libs/` fermés par `.htaccess` ·
impossible de supprimer / rétrograder le dernier administrateur ou son propre compte.

## 6. Structure du projet

```
OPTICLOUD_PRO/
├── index.php                  → redirige vers le tableau de bord
├── config/       config.php (réglages) · database.php (PDO) · modules.php (champs/colonnes/filtres de chaque module)
├── auth/         login.php · logout.php · profil.php · auth.php (sessions, rôles)
├── includes/     header.php · sidebar.php · footer.php · crud.php (moteur) · stock.php · pdf.php · functions.php · bootstrap.php
├── assets/       css/app.css · js/app.js · vendor/ (Bootstrap 5, Bootstrap Icons, Chart.js : en local, sans internet)
├── dashboard/    index.php
├── montures/ lentilles/ verres/ fournisseurs/ marques/ categories/ opticiens/ utilisateurs/
│                 index · ajouter · modifier · voir · supprimer · imprimer (PDF) · export (CSV)
├── stock/        index.php (historique) · mouvement.php (entrée / sortie)
├── database/     opticloud_avec_vos_donnees.sql · opticloud_complet.sql (base neuve) · mise_a_niveau.sql (base existante) · donnees_demo.sql (optionnel)
└── libs/fpdf/    génération des PDF
```
Chaque page de dossier fait 2 lignes (elle appelle le moteur `includes/crud.php`) ; ce qui décrit un module (champs, colonnes, filtres, règles) est dans `config/modules.php`.

## 7. Base de données

* **Conservées telles quelles** : `categorie`, `fournisseur`, `marque`, `monture`, `lentille`, `verre`, `opticien` (aucune suppression, aucune donnée touchée).
* **Ajouts** : colonne `verre.stock` ; colonne `date_creation` sur `monture`, `lentille`, `verre` (sert à « derniers produits ajoutés » ; les lignes déjà présentes reçoivent la date d'import) ;
  tables `utilisateur` et `mouvement_stock` (+ clés étrangères et index).
* ⚠ **Important** : le fichier `opticloud.sql` d'origine ne figurait pas dans les fichiers reçus. La structure des 7 tables d'origine a donc été **déduite du code PHP de l'ancien projet**.
  Si vos tables existent déjà, elles ne sont pas modifiées. Si une de vos colonnes diffère de ce que l'application attend, un bandeau jaune « Base à mettre à jour » (visible par l'administrateur) liste précisément la table/colonne manquante.

## 8. Ce qui a été vérifié (et ce qui ne l'a pas été)

Vérifié avant livraison :
* syntaxe des 72 fichiers PHP et du JavaScript ;
* **124 tests automatiques** de l'application (connexion, rôles, toutes les pages, CRUD, validations, doublons, suppressions protégées, CSRF, XSS, injection SQL, mouvements de stock dont le refus d'une sortie > stock, PDF, CSV, compte désactivé, anti force brute), **0 échec et 0 avertissement PHP** ;
* **fichiers SQL exécutés sur un vrai serveur MySQL** : base neuve, mise à niveau d'une ancienne base contenant des données (données conservées), ré-import sans doublon, clés étrangères actives ;
* rendu visuel contrôlé dans un navigateur (ordinateur et mobile), recherche instantanée et graphiques sans erreur JavaScript.

Non vérifié : les tests de l'application ont tourné sur une base **SQLite équivalente** (l'environnement de test n'avait pas le pilote PDO-MySQL de PHP), pas sur WAMP lui-même.
Le code n'utilise que du SQL standard (aucune fonction propre à une version de MySQL), mais faites ce **contrôle rapide de 5 minutes** sur votre WAMP :
connexion `admin` → ajouter une monture avec stock 5 → *Nouveau mouvement* : sortie de 9 (doit être refusée) puis de 3 (acceptée) → *Historique* → connexion `employe` (le bouton Ajouter ne doit pas apparaître).

## 9. Dépannage

| Symptôme | Solution |
|---|---|
| « Connexion à la base impossible » | MySQL non démarré, ou `DB_NAME / DB_USER / DB_PASS` incorrects dans `config/config.php`. |
| « could not find driver » | Activer `php_pdo_mysql` (WAMP → PHP → Extensions PHP) ; sinon l'application bascule seule sur l'extension `mysql`. |
| « Table utilisateur introuvable » | Importer `database/mise_a_niveau.sql` (base existante) ou `opticloud_complet.sql` (base neuve). |
| Bandeau jaune « Base à mettre à jour » | Importer `mise_a_niveau.sql` sur votre base ; le détail indique ce qui manque. |
| Mot de passe admin perdu | Dans phpMyAdmin, table `utilisateur`, remplacer `motdepasse` par un hash généré avec `password_hash()`, ou réimporter le SQL après avoir supprimé la ligne `admin`. |
| Caractères accentués illisibles | La base doit être en `utf8` (c’est le cas avec le SQL fourni). |

## 10. Corrections par rapport à l'ancien projet

Plusieurs bugs de l'ancienne version sont corrigés (liaison de paramètres incorrecte à l'ajout/modification des lentilles et à la modification des verres,
types de lentilles non reconnus dans la liste, suppression par simple lien, aucune authentification, aucun contrôle de stock).
