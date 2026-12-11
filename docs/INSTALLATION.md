# Installation

Ce guide décrit l'installation locale d'**OPTI CLOUD PRO** sur XAMPP, WAMP, MAMP ou Laragon, l'import de la base de données et la mise à niveau d'une installation existante.

> Nouveau sur le projet ? Lisez d'abord la [présentation](../README.md) et le [démarrage rapide](../README.md#démarrage-rapide).

## Prérequis

| Élément | Minimum | Recommandé |
|---|---|---|
| PHP | 5.2 | **8.1 ou plus récent** |
| MySQL / MariaDB | MySQL 5.0 / MariaDB 5.5 | MySQL 5.7+ / MariaDB 10+ |
| Extensions PHP | `mbstring`, `json`, `pdo_mysql` *ou* `mysql` | `pdo_mysql`, `mbstring`, `json`, `iconv` |
| Serveur web | Apache (XAMPP, WAMP…), Nginx, PHP intégré | Apache ou Nginx |
| Navigateur | Chrome, Firefox, Edge, Safari récents | Dernière version |

`includes/compat.php` fournit les fonctions absentes des anciennes versions de PHP (`password_hash`, `hash_equals`, `random_bytes`, `array_column`…). Si bcrypt n'est pas disponible, les mots de passe sont stockés au format interne `$oc1$` (SHA-1 salé, 10 000 itérations) puis migrent automatiquement en bcrypt.

## 1. Copier le projet

Placez le dossier `OPTICLOUD` dans la racine web de votre serveur :

| Environnement | Dossier |
|---|---|
| XAMPP (Windows) | `C:\xampp\htdocs\` |
| WAMP (Windows) | `C:\wamp64\www\` |
| MAMP (macOS) | `/Applications/MAMP/htdocs/` |
| Laragon | `C:\laragon\www\` |

## 2. Démarrer les services

Lancez **Apache** et **MySQL** depuis le panneau de votre environnement, puis ouvrez phpMyAdmin : `http://localhost/phpmyadmin`.

## 3. Importer la base de données

Choisissez le scénario qui correspond à votre situation.

### A. Découvrir l'application avec des données d'exemple

1. Onglet **Importer** (sans sélectionner de base).
2. Choisissez `database/opticloud_avec_vos_donnees_et_exemples.sql`.
3. Cliquez sur **Exécuter**.

La base `opticloud` est créée avec les produits, **8 clients, des ordonnances, des rendez-vous, 6 ventes et 2 commandes**.

### B. Vos données seules, sans exemples

1. Onglet **Importer** (sans sélectionner de base).
2. Choisissez `database/opticloud_avec_vos_donnees.sql`.
3. Cliquez sur **Exécuter**.

### C. Vous avez déjà une base existante

1. Sélectionnez votre base dans la colonne de gauche de phpMyAdmin.
2. Onglet **Importer** → `database/mise_a_niveau.sql` → **Exécuter** *(une seule fois)*.
3. Renseignez le nom exact de cette base dans `DB_NAME` (`config/config.php`).

Vos données ne sont pas modifiées : seules les tables et colonnes manquantes sont ajoutées.

### D. Base neuve et vierge

1. Onglet **Importer** → `database/opticloud_complet.sql` *(crée la base `opticloud`)*.
2. *(Facultatif)* Importez `database/donnees_demo.sql` pour ajouter un jeu de démonstration.

## 4. Configurer la connexion

Ouvrez `config/config.php` et vérifiez :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'opticloud');   // nom exact de votre base
define('DB_USER', 'root');        // XAMPP / WAMP par défaut
define('DB_PASS', '');            // vide par défaut en local
```

Pour ne jamais écraser vos réglages lors d'une mise à jour, copiez `config/config.local.example.php` en **`config/config.local.php`** et placez-y vos identifiants, le nom du magasin, l'adresse, le téléphone et l'ICE utilisés sur les factures. Ce fichier est prioritaire sur `config/config.php`.

## 5. Ouvrir l'application

Rendez-vous sur :

```text
http://localhost/OPTICLOUD/
```

La page de connexion s'affiche. Utilisez un compte de démonstration :

| Rôle | Identifiant | Mot de passe |
|---|---|---|
| Administrateur | `admin` | `Admin@2026` |
| Employé | `employe` | `Employe@2026` |

> **Changez ces mots de passe immédiatement** (menu du profil → *Mon profil*), puis créez vos propres comptes dans *Utilisateurs* et désactivez les comptes de démonstration.

## 6. Vérifier l'installation

1. **Administration → État du système** : PHP, base de données, HTTPS, mots de passe et permissions doivent être au vert.
2. Créez une monture avec un stock de 5.
3. Testez un mouvement de sortie de 9 (doit être refusé), puis de 3 (doit être accepté).
4. Consultez l'historique des mouvements et le tableau de bord.
5. Connectez-vous avec le compte `employe` : les actions réservées à l'administrateur ne doivent pas apparaître.

## Mise à jour d'une version précédente

1. **Sauvegardez** la base (`Administration → Sauvegarde` ou export phpMyAdmin).
2. Remplacez les fichiers du projet en conservant `config/config.local.php` et le dossier `storage/`.
3. Importez le script SQL indiqué dans le [changelog](../CHANGELOG.md) (par exemple `database/nouveautes_v4.sql` pour la version 4).
4. Videz le cache du navigateur et vérifiez *État du système*.

## Dépannage

| Symptôme | Solution |
|---|---|
| « Connexion à la base de données impossible » | MySQL n'est pas démarré, ou `DB_NAME` / `DB_USER` / `DB_PASS` sont incorrects. |
| « could not find driver » | Activez `pdo_mysql` (WAMP → PHP → Extensions PHP → `php_pdo_mysql`). À défaut, l'application bascule sur l'extension `mysql`. |
| « Table utilisateur introuvable » | Importez `database/mise_a_niveau.sql` (base existante) ou `database/opticloud_complet.sql` (base neuve). |
| Bandeau jaune « Base à mettre à jour » | Importez `mise_a_niveau.sql` ; le détail indique la table ou la colonne manquante. |
| Mot de passe administrateur perdu | Dans phpMyAdmin, table `utilisateur` : remplacez `motdepasse` par un hash généré avec `password_hash()`. |
| Accents illisibles | La base doit être en `utf8` / `utf8mb4` (c'est le cas avec les scripts fournis). |
| Page blanche | Consultez `storage/logs/php-error.log` ou activez temporairement `APP_DEBUG` dans `config/config.local.php`. |

Pour les autres cas, consultez la [FAQ](FAQ.md).

## Fichiers SQL fournis

| Fichier | Usage |
|---|---|
| `opticloud_avec_vos_donnees_et_exemples.sql` | Base locale complète avec données d'exemple |
| `opticloud_avec_vos_donnees.sql` | Base locale avec vos données, sans exemples |
| `opticloud_complet.sql` | Base neuve avec le catalogue de démonstration |
| `opticloud_hebergement.sql` | Import chez un hébergeur (la base est déjà créée) |
| `mise_a_niveau.sql` | Met à niveau une base existante sans perte de données |
| `nouveautes_v4.sql` | Ajoute les tables de la version 4 (clients, ventes, rendez-vous…) |
| `exemples_v4.sql` | Ajoute les données d'exemple à une base existante |
| `donnees_demo.sql` | Jeu de démonstration minimal |
