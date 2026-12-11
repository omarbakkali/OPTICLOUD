<div align="center">

<img src="assets/branding/banner.png" alt="OPTI CLOUD PRO — Gestion de cabinet d'opticien" width="100%">

<br>

**Le logiciel de gestion complet du cabinet d'opticien.**
Ventes, stock, clients, ordonnances, rendez-vous et rapports — dans une seule application web, rapide et sécurisée.

<br>

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![Version](https://img.shields.io/badge/version-4.2-0e7490)](CHANGELOG.md)
[![Licence](https://img.shields.io/badge/licence-MIT-15803d)](LICENSE)
[![Démo](https://img.shields.io/badge/d%C3%A9mo-en%20ligne-0e7490?logo=googlechrome&logoColor=white)](https://omar.gt.tc/OPTICLOUD/)

[Fonctionnalités](#fonctionnalités) · [Démo en ligne](#démo-en-ligne) · [Aperçu](#aperçu-de-linterface) · [Installation](#démarrage-rapide) · [Documentation](#documentation) · [Sécurité](#sécurité)

</div>

---

## Présentation

**OPTI CLOUD PRO** centralise l'activité d'un magasin d'optique : du rendez-vous d'examen de vue à la facture, en passant par la gestion du stock et le suivi des impayés. L'application remplace les cahiers, les tableurs et les logiciels dispersés par une interface unique, pensée pour le comptoir.

- **Pour qui ?** Opticiens indépendants, cabinets d'optique et points de vente multi-collaborateurs.
- **Où ?** En local (XAMPP / WAMP) pour découvrir, ou sur un hébergement mutualisé (cPanel) pour produire.
- **Pourquoi ?** Gagner du temps au comptoir, sécuriser les encaissements et ne plus perdre le fil du stock.

> **Aucune dépendance externe** : Bootstrap, Bootstrap Icons et Chart.js sont servis depuis le dépôt. L'application fonctionne sans accès Internet.

## Démo en ligne

Une instance de démonstration est disponible ici :

### **[omar.gt.tc/OPTICLOUD](https://omar.gt.tc/OPTICLOUD/)**

Connectez-vous avec le compte **admin / Admin@2026** (ou consultez les [comptes de démonstration](#comptes-de-démonstration)).

> Instance publique de démonstration : les données peuvent être modifiées ou réinitialisées à tout moment. N'y saisissez **aucune donnée personnelle ou réelle** (clients, ordonnances, coordonnées).

## Aperçu de l'interface

<div align="center">
  <img src="docs/screenshots/dashboard.png" alt="Tableau de bord OPTI CLOUD PRO" width="100%">
  <br>
  <sub><strong>Tableau de bord</strong> — indicateurs du jour, alertes de stock, agenda et chiffre d'affaires.</sub>
</div>

<br>

| Connexion sécurisée | Ventes & factures |
|:---:|:---:|
| <img src="docs/screenshots/login.png" alt="Écran de connexion" width="100%"> | <img src="docs/screenshots/ventes.png" alt="Liste des ventes" width="100%"> |
| Accès par rôle, protection anti force brute. | Statuts de paiement, reste à encaisser, factures imprimables. |

## Fonctionnalités

### Cabinet & relation client

| Module | Détail |
|---|---|
| **Clients** | Fiche complète (téléphone, email, mutuelle, date de naissance), historique des achats et des ordonnances |
| **Ordonnances** | Correction OD / OG (sphère, cylindre, axe), addition, écart pupillaire, dates de contrôle |
| **Rendez-vous** | Agenda par jour, motifs (examen, essayage, retrait), statuts et rappels sur le tableau de bord |
| **Relances** | Liste des clients dont la dernière ordonnance date de plus d'un an |

### Ventes & encaissements

| Module | Détail |
|---|---|
| **Ventes** | Panier multi-produits, remise, TVA, génération du numéro de facture |
| **Paiements** | Acompte et solde, modes de paiement (espèces, carte, chèque, virement), statuts *impayée / partielle / payée* |
| **Factures** | Aperçu imprimable et export PDF avec les informations de votre magasin |
| **Stock automatique** | Chaque vente décrémente le stock et crée un mouvement tracé |

### Produits, stock & achats

| Module | Détail |
|---|---|
| **Catalogue** | Montures, lentilles et verres : référence, marque, fournisseur, catégorie, prix, seuils d'alerte |
| **Mouvements de stock** | Entrées / sorties motivées, historiques *avant → après*, contrôle atomique des quantités |
| **Commandes fournisseurs** | Bons de commande et réception automatique des quantités en stock |
| **Référentiels** | Fournisseurs, marques, catégories et opticiens, avec protection contre les suppressions utilisées |

### Pilotage & administration

| Module | Détail |
|---|---|
| **Tableau de bord** | Valeur du stock, ruptures, ventes du jour, CA du mois, rendez-vous, graphiques |
| **Rapports** | Chiffre d'affaires par jour, encaissements, produits les plus vendus, vendeurs, impayés |
| **Journal d'activité** | Qui a fait quoi, quand et depuis quelle adresse IP |
| **Sauvegarde** | Téléchargement d'une copie complète de la base en un clic |
| **État du système** | Contrôle de PHP, MySQL, HTTPS, mots de passe et permissions avant mise en ligne |
| **Recherche & exports** | Recherche instantanée, filtres, tri, pagination, export CSV et PDF sur chaque liste |

## Stack technique

| Couche | Choix |
|---|---|
| **Langage** | PHP 7.4 → 8.3 (compatibilité assurée jusqu'à PHP 5.2 via `includes/compat.php`) |
| **Base de données** | MySQL 5.7+ / MariaDB 10+ — PDO avec requêtes préparées |
| **Interface** | Bootstrap 5.3, Bootstrap Icons, thème « Bleu nuit & Turquoise » |
| **Graphiques** | Chart.js (local, sans CDN) |
| **PDF / CSV** | FPDF embarqué, export CSV compatible Excel |
| **Architecture** | Modules déclaratifs (`config/modules.php`) + moteur CRUD générique (`includes/crud.php`) |

## Démarrage rapide

### Prérequis

- PHP **7.4 ou plus récent** (8.1+ recommandé) avec `mbstring`, `json` et `pdo_mysql`
- MySQL **5.7+** ou MariaDB **10+**
- Apache, Nginx, XAMPP, WAMP, MAMP ou Laragon

### Installation locale (5 minutes)

1. Copiez le projet dans le dossier web de votre serveur (`htdocs`, `www`…).
2. Démarrez Apache et MySQL, puis ouvrez **phpMyAdmin**.
3. Onglet **Importer** → `database/opticloud_avec_vos_donnees_et_exemples.sql` → **Exécuter**.
   *Pour une base vierge : `database/opticloud_complet.sql`.*
4. Vérifiez `config/config.php` : `DB_NAME`, `DB_USER`, `DB_PASS`.
5. Ouvrez `http://localhost/OPTICLOUD/` et connectez-vous.

```bash
git clone https://github.com/omarbakkali/OPTICLOUD.git
```

> Le guide détaillé (WAMP, XAMPP, mise à niveau d'une base existante, dépannage) est disponible dans **[docs/INSTALLATION.md](docs/INSTALLATION.md)**.

### Comptes de démonstration

| Rôle | Identifiant | Mot de passe |
|---|---|---|
| Administrateur | `admin` | `Admin@2026` |
| Employé | `employe` | `Employe@2026` |

> ⚠️ **Changez ces mots de passe dès la première connexion** : *menu du profil → Mon profil*. L'application affiche un bandeau d'alerte tant qu'ils sont actifs.
> Ces identifiants fonctionnent également sur la [démo en ligne](https://omar.gt.tc/OPTICLOUD/).

### Mise en production

Le guide **[docs/DEPLOIEMENT.md](docs/DEPLOIEMENT.md)** couvre cPanel, HTTPS, permissions, sauvegardes et mise à jour. Avant d'ouvrir au public, vérifiez que **Administration → État du système** est entièrement vert.

## Sécurité

- Mots de passe hachés (`password_hash` / `password_verify`), sessions `HttpOnly` + `SameSite`, régénérées à la connexion
- Requêtes **PDO préparées** partout, protection **CSRF** sur tous les formulaires, échappement des sorties (XSS)
- Blocage temporaire après échecs de connexion répétés, expiration de session après 1 h d'inactivité
- Dossiers sensibles (`config/`, `includes/`, `database/`, `storage/`, `libs/`) protégés par `.htaccess`
- Erreurs PHP masquées en production, journalisées dans `storage/logs/`
- Permissions par rôle centralisées dans `config/config.php` (`role_perms_map`)

La politique de divulgation est décrite dans **[SECURITY.md](SECURITY.md)**.

## Structure du projet

```text
OPTICLOUD/
├── index.php               Point d'entrée → tableau de bord
├── config/                 Configuration, connexion PDO, définition des modules
├── auth/                   Connexion, déconnexion, profil, sessions et rôles
├── includes/               Moteur CRUD, en-tête, menu, PDF, stock, ventes, helpers
├── dashboard/              Tableau de bord et graphiques
├── ventes/                 Ventes, paiements et factures
├── clients/ ordonnances/ rendezvous/
├── montures/ lentilles/ verres/
├── stock/ commandes/ fournisseurs/ marques/ categories/ opticiens/
├── rapports/ journal/ sauvegarde/ systeme/ utilisateurs/ exemples/
├── assets/                 CSS, JS, images produits, bibliothèques locales
├── database/               Scripts SQL d'installation, de mise à niveau et de démonstration
├── docs/                   Documentation (installation, déploiement, architecture, FAQ)
└── libs/fpdf/              Génération des PDF
```

Chaque page métier est un contrôleur de quelques lignes qui appelle le moteur `includes/crud.php` ; la description des champs, colonnes et filtres se trouve dans `config/modules.php`. Voir **[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)**.

## Documentation

| Document | Contenu |
|---|---|
| [Installation](docs/INSTALLATION.md) | Installation locale, import SQL, mise à niveau, dépannage |
| [Déploiement](docs/DEPLOIEMENT.md) | cPanel, HTTPS, permissions, sauvegardes et mises à jour |
| [Architecture](docs/ARCHITECTURE.md) | Organisation du code, flux d'une requête, modèle de données |
| [FAQ](docs/FAQ.md) | Questions fréquentes et résolution des erreurs courantes |
| [Changelog](CHANGELOG.md) | Historique des versions |
| [Sécurité](SECURITY.md) | Bonnes pratiques et signalement d'une vulnérabilité |

## Feuille de route

- [ ] Mode hors-ligne (PWA) pour la saisie au comptoir
- [ ] Facturation électronique et envoi de factures par email
- [ ] Multi-magasins avec consolidation des rapports
- [ ] Application mobile de consultation du stock
- [ ] Sauvegarde automatique planifiée (cron)

## Contribution

Les contributions sont bienvenues : correction de bugs, documentation, traductions ou nouvelles fonctionnalités. Merci de lire **[CONTRIBUTING.md](CONTRIBUTING.md)** avant d'ouvrir une *issue* ou une *pull request*.

## Licence

Distribué sous licence **MIT** — voir **[LICENSE](LICENSE)**.

---

<div align="center">
  <sub>OPTI CLOUD PRO · Gestion de cabinet d'opticien · Version 4.2</sub>
</div>
