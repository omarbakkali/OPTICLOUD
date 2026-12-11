# Mettre OPTI CLOUD PRO en ligne (hébergement)

Guide pas à pas pour un hébergement mutualisé avec **cPanel** (o2switch, Hostinger, OVH, Ikoula, N0C…) — la même logique s'applique à Plesk ou à un VPS.

## 1. Ce qu'il faut choisir chez l'hébergeur

| Exigence | Valeur recommandée |
|---|---|
| PHP | **8.1 ou plus récent** (l'application fonctionne aussi dès PHP 5.2, mais une vieille version n'est plus sécurisée) |
| Base de données | MySQL 5.7+ / MariaDB 10+ (inclus partout) |
| Extensions PHP | `pdo_mysql`, `mbstring`, `json` (activées par défaut) |
| Certificat SSL | **Obligatoire** : activez *Let's Encrypt* (gratuit) puis forcez le HTTPS |
| Espace disque | 100 Mo suffisent largement |

## 2. Étapes (≈ 15 minutes)

1. **Créer la base** : cPanel → *Bases de données MySQL* → créez une base, un utilisateur avec un **mot de passe fort**, et associez-les (*Tous les privilèges*).
   Notez les trois noms : ils sont souvent préfixés (ex. `monsite_opticloud`).
2. **Importer les tables** : cPanel → *phpMyAdmin* → cliquez sur votre base → **Importer** → `database/opticloud_hebergement.sql` → Exécuter.
   *(Ce fichier contient vos produits et les comptes de démonstration, sans créer de base : l'hébergeur l'a déjà fait.)*
3. **Envoyer les fichiers** : cPanel → *Gestionnaire de fichiers* → `public_html` (ou un sous-dossier, ex. `public_html/gestion`) → *Téléverser* le zip → *Extraire*.
   Résultat attendu : `public_html/gestion/index.php`, `config/`, `assets/`…
4. **Régler la connexion** : dans `config/`, copiez `config.local.example.php` en **`config.local.php`** et remplacez le nom de la base, l'utilisateur, le mot de passe, ainsi que le nom, l'adresse, le téléphone et l'ICE de votre magasin (ils apparaissent sur les factures).
5. **Droits d'écriture** : le dossier `storage/logs` doit être inscriptible (permissions `755`, ou `775` si l'état du système le demande).
6. **Ouvrir** `https://votre-domaine.ma/gestion/` et vous connecter avec **admin / Admin@2026**.
7. **Sécuriser tout de suite** :
   * Tableau de bord → le bandeau jaune → *Changez-le maintenant* (ou Utilisateurs → Modifier).
   * Faites de même pour le compte **employe**, ou désactivez-le.
8. **Contrôler** : menu *Administration → État du système*. Tout doit être vert (HTTPS, mots de passe, dossier de journaux…).
9. *(Facultatif)* Pour démarrer avec des clients et ventes fictifs : importez `database/exemples_v4.sql` — **ne le faites pas sur votre vraie base de production**.

## 3. Protection incluse

* `.htaccess` : empêche le téléchargement de `config/`, `database/`, `includes/`, `storage/` et des fichiers `.sql`, `.md`, `.log`.
* Mots de passe hachés (jamais lisibles), protection CSRF sur tous les formulaires, requêtes SQL préparées, échappement de toutes les sorties.
* **Anti force brute** : 10 échecs de connexion en 15 minutes depuis la même adresse IP → blocage temporaire (visible dans le *Journal d'activité*).
* Session coupée après 1 h d'inactivité ; cookies *HttpOnly* et *Secure* (en HTTPS) ; en-têtes de sécurité (HSTS, X-Frame-Options…).
* Erreurs PHP **masquées** aux visiteurs et écrites dans `storage/logs/php-error.log`.
* Le *Journal d'activité* garde 400 jours d'historique : qui a fait quoi, quand et depuis quelle IP.

> **Nginx** (pas Apache) : les fichiers `.htaccess` sont ignorés. Ajoutez dans la configuration du site :
> `location ~ ^/(config|database|includes|storage|libs)/ { deny all; }` et `location ~* \.(sql|md|log)$ { deny all; }`.

## 4. Sauvegardes (à ne pas négliger)

* **Dans l'application** : *Administration → Sauvegarde* télécharge un fichier `.sql` complet. Faites-le **chaque semaine** et gardez-le hors du serveur (clé USB, Google Drive…).
* **Chez l'hébergeur** : activez aussi la sauvegarde automatique de cPanel (JetBackup / Sauvegardes) si elle est proposée.
* **Restaurer** : phpMyAdmin → votre base → Importer → le fichier `.sql`.

## 5. Mettre à jour plus tard

1. Faites une sauvegarde.
2. Remplacez les fichiers du projet **sauf** `config/config.local.php` et `storage/`.
3. Importez le fichier SQL de mise à jour indiqué dans les notes de version (sans danger : vos données ne sont pas touchées).

## 6. En cas de problème

| Message | Cause probable | Solution |
|---|---|---|
| *Connexion à la base de données impossible* | Mauvais nom / utilisateur / mot de passe | Reprenez `config/config.local.php` ; sur cPanel le nom est préfixé (`compte_base`) |
| *Unknown database* | Le nom dans `config.local.php` n'existe pas | Copiez le nom exact affiché dans phpMyAdmin |
| *could not find driver* | `pdo_mysql` désactivé | cPanel → *Sélectionner la version de PHP* → Extensions → cochez `pdo_mysql` |
| Page blanche | Erreur masquée | Lisez `storage/logs/php-error.log` ; ou mettez temporairement `APP_DEBUG` à `true` dans `config.local.php` (puis remettez `false`) |
| Pas de connexion possible après plusieurs essais | Anti force brute | Attendez 15 minutes |
| Les images / le style ne chargent pas | Mauvais dossier d'envoi | Vérifiez que `assets/` est bien à côté de `index.php` |
