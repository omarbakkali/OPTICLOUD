# Contribuer à OPTI CLOUD PRO

Merci de votre intérêt pour le projet. Ce guide décrit le fonctionnement attendu pour proposer une correction ou une amélioration.

## Avant de commencer

- Vérifiez qu'une **issue** ou une **pull request** ne traite pas déjà le sujet.
- Pour une nouvelle fonctionnalité, ouvrez d'abord une issue afin de discuter du besoin et de l'approche.
- Pour une faille de sécurité, suivez [SECURITY.md](SECURITY.md) — pas d'issue publique.

## Environnement de développement

1. Installez PHP 8.1+ et MySQL (XAMPP, WAMP, Laragon…).
2. Importez `database/opticloud_avec_vos_donnees_et_exemples.sql`.
3. Copiez `config/config.local.example.php` en `config/config.local.php` et renseignez vos identifiants.
4. Ouvrez `http://localhost/OPTICLOUD/` et connectez-vous avec `admin` / `Admin@2026`.

## Règles de code

- **PHP** : compatibilité jusqu'à PHP 5.2 conservée (`array()` plutôt que `[]`, pas de `finally`, pas de *short closures*).
- Respecter l'indentation de 4 espaces et l'encodage UTF-8 sans BOM.
- Toute requête SQL passe par `db_*()` avec des paramètres liés — jamais de concaténation de valeurs.
- Toute sortie HTML passe par `e()` ; tout formulaire contient `csrf_field()`.
- Les permissions se vérifient avec `can()` / `require_can()`, jamais en dur dans une page.
- Les textes de l'interface sont en français, avec un ton professionnel et cohérent.
- Ne pas ajouter de dépendance externe (CDN, Composer) sans discussion préalable.

## Vérifications avant une pull request

- [ ] `php -l` ne renvoie aucune erreur sur les fichiers modifiés.
- [ ] L'application fonctionne avec les rôles **administrateur** et **employé**.
- [ ] Les parcours concernés ont été testés (liste, création, modification, suppression, export).
- [ ] Aucun avertissement PHP n'apparaît avec `APP_DEBUG = true`.
- [ ] La documentation (`README.md`, `docs/`, `CHANGELOG.md`) est mise à jour si nécessaire.

## Pull request

1. Créez une branche descriptive : `fix/stock-negatif`, `feat/relances-email`, `docs/installation`.
2. Rédigez des commits clairs et atomiques (`fix: refuse une sortie de stock supérieure au disponible`).
3. Remplissez le modèle de pull request et joignez une capture si l'interface change.
4. Un mainteneur relit la proposition ; les échanges se font dans la pull request.

## Style des commits

```text
type(portée): description courte à l'impératif

Corps optionnel : explication du problème et de la solution.
```

Types : `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `chore`.
