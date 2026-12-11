# Politique de sécurité

## Versions prises en charge

| Version | Support |
|---|---|
| 4.2.x | ✅ Corrections de sécurité |
| 4.1.x et antérieures | ❌ Mise à jour recommandée |

## Signaler une vulnérabilité

Merci de **ne pas ouvrir d'issue publique** pour un problème de sécurité.

1. Utilisez l'onglet **Security → Report a vulnerability** du dépôt GitHub (avis privé).
2. Décrivez la vulnérabilité, les étapes de reproduction, la version concernée et l'impact estimé.
3. Vous recevrez une réponse sous **72 heures ouvrées**.

Aucune donnée sensible (identifiants, base de production, données clients) ne doit être joint à un rapport. Utilisez une instance de démonstration.

## Bonnes pratiques de déploiement

- Servir l'application **exclusivement en HTTPS**.
- Modifier les mots de passe des comptes de démonstration dès la première connexion.
- Conserver `APP_DEBUG` à `false` en production.
- Garder `config/config.local.php` hors du dépôt Git (déjà ignoré par `.gitignore`).
- Vérifier régulièrement **Administration → État du système**.
- Sauvegarder la base au moins une fois par semaine, hors du serveur.
- Accorder le strict minimum de permissions aux comptes MySQL et aux comptes utilisateurs.

## Mesures présentes dans l'application

- Hachage des mots de passe (`password_hash`, `password_verify`) et migration automatique des anciens hachages.
- Requêtes préparées PDO, protection CSRF, échappement des sorties.
- Sessions régénérées à la connexion, expiration après inactivité, cookies `HttpOnly` / `SameSite`.
- Blocage temporaire après des échecs de connexion répétés.
- Dossiers sensibles protégés par `.htaccess` (Apache) ou configuration Nginx.
- Journal d'activité et journal des erreurs PHP dans `storage/logs/`.

## Périmètre

Sont considérés comme relevant de la sécurité : contournement d'authentification ou de permissions, injection SQL, XSS, CSRF, fuite de données, élévation de privilèges, accès non autorisé à des fichiers.

Ne sont pas considérés comme des vulnérabilités : absence de `Content-Security-Policy` stricte, résultats d'outils automatiques sans impact démontré, ou problèmes propres à un hébergement mal configuré.
