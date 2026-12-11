# FAQ & dépannage

## Questions fréquentes

### L'application fonctionne-t-elle sans Internet ?

Oui. Bootstrap, Bootstrap Icons, Chart.js et FPDF sont servis depuis le dépôt. Aucune ressource externe n'est chargée.

### Puis-je l'installer sur un hébergement mutualisé ?

Oui, c'est le cas d'usage principal. Suivez [DEPLOIEMENT.md](DEPLOIEMENT.md). PHP 8.1+ et MySQL 5.7+ sont recommandés.

### Comment changer le nom du magasin sur les factures ?

Renseignez `SHOP_NAME`, `SHOP_ADDRESS`, `SHOP_PHONE`, `SHOP_EMAIL`, `SHOP_LEGAL` et `SHOP_FOOTER` dans `config/config.local.php` (ou `config/config.php`). Les prix sont saisis TTC ; la facture détaille HT, TVA et TTC.

### Comment modifier les droits d'un rôle ?

Les permissions sont centralisées dans `role_perms_map()` (`config/config.php`). Ajoutez ou retirez une permission (`create`, `edit`, `delete`, `reports`…) au rôle concerné.

### Où sont stockées les photos produits ?

Dans `assets/images/products/`. Les montures utilisent une image selon leur couleur (noir, doré, argent, marron, bleu, rouge, vert, gris). Vous pouvez remplacer ces fichiers par vos propres photos en conservant les noms.

### Comment ajouter un utilisateur ?

*Administration → Utilisateurs → Ajouter*. Choisissez le rôle **Administrateur** ou **Employé**, puis communiquez un mot de passe temporaire à la personne concernée.

### Comment sauvegarder les données ?

*Administration → Sauvegarde* télécharge un fichier `.sql` complet. Conservez-le hors du serveur et renouvelez l'opération chaque semaine.

### Peut-on utiliser l'application sur plusieurs postes ?

Oui, si elle est installée sur un serveur accessible par le réseau local ou sur Internet. Chaque utilisateur dispose de son propre compte et le journal d'activité enregistre les actions.

### Les données d'exemple peuvent-elles être supprimées ?

Oui. Les données de démonstration sont de vraies lignes en base : supprimez-les depuis l'interface, ou repartez d'une base neuve avec `database/opticloud_avec_vos_donnees.sql`. Ne les importez jamais sur une base de production.

---

## Dépannage

| Symptôme | Cause probable | Solution |
|---|---|---|
| « Connexion à la base de données impossible » | MySQL arrêté ou identifiants incorrects | Démarrez MySQL et vérifiez `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` |
| « could not find driver » | Extension `pdo_mysql` désactivée | Activez `php_pdo_mysql` ; sinon l'application utilise l'extension `mysql` |
| « Table utilisateur introuvable » | Base incomplète | Importez `database/mise_a_niveau.sql` ou `database/opticloud_complet.sql` |
| Bandeau jaune « Base à mettre à jour » | Tables ou colonnes manquantes | Importez le script SQL indiqué ; le bandeau liste les éléments manquants |
| Page blanche | Erreur PHP masquée | Consultez `storage/logs/php-error.log` ou activez `APP_DEBUG` temporairement |
| Accents illisibles | Encodage de la base | Utilisez `utf8` / `utf8mb4` (scripts fournis conformes) |
| Les styles ne se chargent pas | Chemin ou permissions | Vérifiez que `assets/` est à côté de `index.php`, fichiers en `644`, dossiers en `755` |
| Mot de passe administrateur perdu | — | Dans phpMyAdmin, table `utilisateur` : remplacez `motdepasse` par un hash `password_hash()` |
| Connexion bloquée après plusieurs essais | Anti force brute | Attendez la fin du blocage temporaire (2 minutes par défaut) |
| Une marque ne peut pas être supprimée | Elle est utilisée par des produits | Réaffectez ou supprimez d'abord les produits associés |
| Une sortie de stock est refusée | Quantité supérieure au stock | Vérifiez le stock disponible ou saisissez une entrée de stock |
| Les factures PDF ne s'ouvrent pas | Extension ou en-têtes déjà envoyés | Vérifiez qu'aucun `echo` ne précède le chargement de la page |
| Erreur 403 sur une page | Permissions trop restrictives | Fichiers en `644`, dossiers en `755` |
| Erreur 500 après activation d'`Options -Indexes` | `AllowOverride` trop limité chez l'hébergeur | Contactez l'hébergeur ou retirez la directive du `.htaccess` |

## Vérifications rapides

1. **État du système** (`Administration → État du système`) : PHP, extensions, base, HTTPS, mot de passe de démonstration, dossier de journaux et `.htaccess`.
2. **Mouvement de stock** : créez un produit avec 5 unités, tentez une sortie de 9 (refusée) puis de 3 (acceptée).
3. **Rôles** : connectez-vous en tant qu'employé ; les actions d'administration ne doivent pas apparaître.
4. **Facturation** : créez une vente, vérifiez le statut de paiement et l'aperçu de la facture.
