# Architecture

OPTI CLOUD PRO est une application PHP « classique » (sans framework), volontairement simple à déployer sur un hébergement mutualisé : aucun `composer install`, aucune compilation, aucun service externe.

## Principes

1. **Un module = une description.** Les champs, colonnes, filtres, règles de validation et libellés d'un module vivent dans `config/modules.php`.
2. **Un moteur unique.** `includes/crud.php` gère les listes, formulaires, fiches, suppressions, exports PDF et CSV de tous les modules.
3. **Des pages contrôleurs.** `montures/index.php` tient en deux lignes : elle charge `bootstrap.php` puis appelle `crud_index('montures')`.
4. **Une seule configuration.** `config/config.php` centralise la base, le magasin, la devise, la TVA, les permissions et les seuils de stock.
5. **Aucune requête ad hoc.** Toutes les requêtes passent par `db_run()` (requêtes préparées PDO).

## Flux d'une requête

```text
Navigateur
   │
   ▼
montures/index.php
   │  require includes/bootstrap.php
   ▼
bootstrap.php
   ├── includes/compat.php      Fonctions de compatibilité PHP
   ├── config/config.php        Réglages + config.local.php éventuel
   ├── config/database.php      Connexion PDO + helpers db_*
   ├── includes/functions.php   Helpers (url, e, money, pager…)
   ├── auth/auth.php            Session, rôles, can(), require_can()
   ├── config/modules.php       Description des modules
   ├── includes/stock.php       Mouvements et états de stock
   ├── includes/activity.php    Journal d'activité
   ├── includes/ventes.php      Ventes, paiements, commandes
   ├── includes/system.php      Contrôles de santé
   └── includes/crud.php        Moteur CRUD
        │
        ├── send_security_headers() + start_session()
        ├── auth_require()      (sauf pages publiques)
        ▼
   crud_index('montures')
        ├── crud_where()  → WHERE + paramètres (recherche, filtres)
        ├── crud_order()  → tri limité à une liste blanche
        ├── db_all()      → lignes paginées
        └── page_start()  → includes/header.php + sidebar.php
            page_end()    → includes/footer.php
```

Les pages publiques (connexion) définissent `define('PUBLIC_PAGE', true)` avant de charger `bootstrap.php`.

## Organisation des dossiers

| Dossier | Rôle |
|---|---|
| `config/` | Configuration, connexion à la base, définition des modules |
| `auth/` | Connexion, déconnexion, profil, sessions et permissions |
| `includes/` | Moteur CRUD, gabarits, PDF, stock, ventes, journal, helpers |
| `dashboard/` | Tableau de bord et graphiques |
| `ventes/` | Ventes, paiements, factures |
| `clients/`, `ordonnances/`, `rendezvous/` | Relation client |
| `montures/`, `lentilles/`, `verres/` | Catalogue produits |
| `stock/`, `commandes/` | Mouvements et achats fournisseurs |
| `fournisseurs/`, `marques/`, `categories/`, `opticiens/` | Référentiels |
| `rapports/`, `journal/`, `sauvegarde/`, `systeme/`, `utilisateurs/`, `exemples/` | Administration |
| `assets/` | CSS, JS, images, bibliothèques servies en local |
| `database/` | Scripts SQL d'installation, de migration et de démonstration |
| `docs/` | Documentation fonctionnelle et technique |
| `libs/fpdf/` | Génération des PDF |

### Pages d'un module

Chaque dossier métier expose les mêmes points d'entrée :

| Fichier | Fonction |
|---|---|
| `index.php` | Liste paginée, recherche, filtres, tri |
| `ajouter.php` | Formulaire de création |
| `modifier.php` | Formulaire d'édition |
| `voir.php` | Fiche détaillée |
| `supprimer.php` | Suppression (POST + CSRF) |
| `imprimer.php` | Export PDF de la liste |
| `export.php` | Export CSV compatible Excel |

## Description d'un module

Extrait simplifié de `config/modules.php` :

```php
'montures' => array(
    'label'  => 'Montures',
    'table'  => 'monture',
    'pk'     => array('name' => 'idmonture', 'cast' => 'i', 'auto' => true),
    'search' => array('t.reference', 't.modele', 't.couleur'),
    'filters' => array(
        array('key' => 'genre', 'label' => 'Tous les genres', 'sql' => 't.genre', 'options' => $GENRES),
    ),
    'columns' => array(
        array('key' => 'reference', 'label' => 'Référence', 'bold' => true),
        array('key' => 'prix', 'label' => 'Prix', 'fmt' => 'money', 'align' => 'end'),
        array('key' => 'stock', 'label' => 'Stock', 'fmt' => 'stock', 'align' => 'center'),
    ),
    'fields' => array(
        'reference' => array('label' => 'Référence', 'req' => true, 'max' => 50),
        'prix'      => array('label' => 'Prix', 'type' => 'number', 'cast' => 'd', 'req' => true),
        'stock'     => array('label' => 'Stock', 'type' => 'number', 'cast' => 'i', 'stock' => true),
    ),
),
```

Le moteur déduit automatiquement de cette description :

- la requête `SELECT` (jointures, colonnes calculées, tri),
- les champs du formulaire (type, obligation, longueur, listes liées),
- les colonnes du tableau, les filtres et les exports,
- les contrôles de validation serveur et les messages d'erreur.

## Modèle de données

| Domaine | Tables |
|---|---|
| Catalogue | `monture`, `lentille`, `verre`, `marque`, `categorie`, `fournisseur`, `opticien` |
| Stock | `mouvement_stock` (entrées / sorties, stock avant et après) |
| Clients | `client`, `ordonnance`, `rendez_vous` |
| Ventes | `vente`, `vente_ligne`, `paiement` |
| Achats | `commande_fournisseur`, `commande_ligne` |
| Administration | `utilisateur`, `journal` |

Le détail des colonnes se trouve dans `database/opticloud_complet.sql` et `database/nouveautes_v4.sql`.

## Stock

Le stock d'un produit n'est jamais modifié directement : il évolue exclusivement par un **mouvement** enregistré dans `mouvement_stock` (date, utilisateur, quantité avant → après, motif). Une sortie supérieure au stock disponible est refusée côté base, ce qui garantit la cohérence même avec plusieurs utilisateurs simultanés.

## Ventes

Une vente contient des lignes (`vente_ligne`) et des paiements (`paiement`). Son statut est calculé à partir du total et du montant payé :

| Condition | Statut |
|---|---|
| `paye >= total` | Payée |
| `0 < paye < total` | Partielle |
| `paye = 0` | Impayée |
| Annulation explicite | Annulée |

La création d'une vente génère les mouvements de sortie de stock correspondants.

## Sécurité applicative

- `send_security_headers()` : HSTS (en HTTPS), `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`.
- `csrf_field()` / `csrf_check()` sur tous les formulaires ; suppression et déconnexion uniquement en `POST`.
- `e()` échappe toutes les sorties HTML ; le tri est limité à une liste blanche de colonnes.
- `auth_require()` protège chaque page ; `require_can()` vérifie la permission fine.
- Les dossiers sensibles sont fermés par `.htaccess` (Apache) ou par la configuration du site (Nginx).

## Ajouter un module

1. Créer la table correspondante (script SQL dans `database/`).
2. Décrire le module dans `config/modules.php` (table, clé primaire, champs, colonnes, filtres).
3. Créer le dossier et les pages contrôleurs (`index.php`, `ajouter.php`, `modifier.php`, `voir.php`, `supprimer.php`, `imprimer.php`, `export.php`).
4. Ajouter l'entrée dans `includes/sidebar.php` et, si nécessaire, une permission dans `role_perms_map()`.
5. Tester avec les deux rôles et vérifier *État du système*.

## Choix techniques

| Choix | Raison |
|---|---|
| PHP sans framework | Déploiement immédiat sur hébergement mutualisé, aucune dépendance à gérer |
| PDO exclusivement | Requêtes préparées, compatibilité MySQL / MariaDB |
| Bibliothèques servies en local | Fonctionnement hors ligne, pas de dépendance à un CDN |
| Moteur CRUD déclaratif | Ajout de modules rapide, comportement homogène |
| `config.local.php` prioritaire | Les mises à jour n'écrasent jamais les réglages du client |
