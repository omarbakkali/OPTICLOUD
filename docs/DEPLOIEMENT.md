# Déploiement

Guide de mise en ligne d'**OPTI CLOUD PRO** sur un hébergement mutualisé avec **cPanel** (o2switch, Hostinger, OVH, Ikoula, N0C…) ou un serveur équipé de Plesk / Nginx.

## 1. Choisir l'hébergement

| Exigence | Valeur recommandée |
|---|---|
| PHP | **8.1 ou plus récent** (l'application fonctionne dès PHP 5.2, mais cette version n'est plus maintenue) |
| Base de données | MySQL 5.7+ / MariaDB 10+ |
| Extensions PHP | `pdo_mysql`, `mbstring`, `json`, `iconv` |
| Certificat SSL | **Obligatoire** — activez *Let's Encrypt* (gratuit) et forcez HTTPS |
| Espace disque | 100 Mo suffisent largement |

## 2. Déployer en 15 minutes

### Étape 1 — Créer la base de données

Dans cPanel → *Bases de données MySQL* :

1. Créez une base (ex. `compte_opticloud`).
2. Créez un utilisateur avec un **mot de passe fort**.
3. Associez l'utilisateur à la base avec *Tous les privilèges*.

Notez les trois valeurs : elles sont souvent préfixées par le nom de votre compte.

### Étape 2 — Importer les tables

1. cPanel → *phpMyAdmin* → sélectionnez votre base.
2. Onglet **Importer** → `database/opticloud_hebergement.sql` → **Exécuter**.

Ce script contient les produits et les comptes de démonstration, sans instruction `CREATE DATABASE`.

### Étape 3 — Envoyer les fichiers

1. cPanel → *Gestionnaire de fichiers* → `public_html` (ou un sous-dossier, ex. `public_html/gestion`).
2. Téléversez l'archive du projet, puis cliquez sur **Extraire**.

Arborescence attendue :

```text
public_html/gestion/
├── index.php
├── config/
├── assets/
└── ...
```

### Étape 4 — Configurer l'application

Dans `config/`, copiez `config.local.example.php` en **`config.local.php`** et renseignez :

- le nom de la base, l'utilisateur et le mot de passe MySQL ;
- le nom, l'adresse, le téléphone, l'email, l'ICE et les mentions légales du magasin (affichés sur les factures) ;
- le taux de TVA si nécessaire.

### Étape 5 — Permissions

Le dossier `storage/logs` doit être accessible en écriture (`755`, ou `775` si *État du système* le demande).

### Étape 6 — Première connexion

Ouvrez `https://votre-domaine.ma/gestion/` et connectez-vous avec `admin` / `Admin@2026`.

### Étape 7 — Sécuriser immédiatement

1. Changez le mot de passe administrateur (*Mon profil*).
2. Faites de même pour le compte `employe`, ou désactivez-le.
3. Créez un compte nominatif pour chaque collaborateur.

### Étape 8 — Vérifier

*Administration → État du système* : PHP, base, HTTPS, mots de passe par défaut, permissions et sauvegarde doivent être au vert.

### Étape 9 — Données d'exemple (facultatif)

`database/exemples_v4.sql` ajoute des clients, ventes et rendez-vous fictifs. **Ne l'importez jamais sur une base de production** déjà utilisée.

## 3. Protections incluses

- `.htaccess` : bloque l'accès à `config/`, `database/`, `includes/`, `storage/`, `libs/` et aux fichiers `.sql`, `.md`, `.log`.
- Mots de passe hachés, protection CSRF, requêtes préparées, échappement des sorties.
- Anti force brute : blocage temporaire après plusieurs échecs de connexion (visible dans le journal).
- Session expirée après 1 h d'inactivité ; cookies `HttpOnly` et `Secure` en HTTPS ; en-têtes de sécurité (HSTS, `X-Frame-Options`, etc.).
- Erreurs PHP masquées aux visiteurs et journalisées dans `storage/logs/php-error.log`.
- Journal d'activité conservé 400 jours.

### Serveur Nginx

Les fichiers `.htaccess` sont ignorés par Nginx. Ajoutez à la configuration du site :

```nginx
location ~ ^/(config|database|includes|storage|libs)/ { deny all; }
location ~* \.(sql|md|log)$ { deny all; }
```

## 4. Sauvegardes

| Méthode | Fréquence | Conservation |
|---|---|---|
| *Administration → Sauvegarde* (fichier `.sql` complet) | Chaque semaine | Hors du serveur (cloud, disque externe) |
| Sauvegarde automatique de l'hébergeur (JetBackup…) | Selon l'offre | Vérifiez la restauration une fois par trimestre |
| Export manuel phpMyAdmin | Avant chaque mise à jour | Au moins 30 jours |

**Restaurer une sauvegarde** : phpMyAdmin → votre base → **Importer** → fichier `.sql` → **Exécuter**.

## 5. Mettre à jour l'application

1. Téléchargez une sauvegarde complète de la base.
2. Remplacez les fichiers du projet **sauf** `config/config.local.php` et le dossier `storage/`.
3. Importez le script SQL indiqué dans le [changelog](../CHANGELOG.md).
4. Videz le cache du navigateur, reconnectez-vous et vérifiez *État du système*.

## 6. Résolution des problèmes

| Message | Cause probable | Solution |
|---|---|---|
| *Connexion à la base de données impossible* | Identifiants incorrects | Reprenez `config/config.local.php` ; sur cPanel le nom est préfixé (`compte_base`) |
| *Unknown database* | Base inexistante | Copiez le nom exact affiché dans phpMyAdmin |
| *could not find driver* | `pdo_mysql` désactivé | cPanel → *Sélectionner la version de PHP* → Extensions → cochez `pdo_mysql` |
| Page blanche | Erreur masquée | Consultez `storage/logs/php-error.log` ; activez temporairement `APP_DEBUG` |
| Connexion bloquée | Anti force brute | Attendez la fin du blocage temporaire |
| Styles ou images absents | Mauvais dossier d'envoi | Vérifiez que `assets/` se trouve à côté de `index.php` |
| Erreur 403 sur une page | Permissions de fichier | Fichiers en `644`, dossiers en `755` |
