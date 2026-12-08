# Cero Tattoo : portfolio d'un tatoueur gothique à Montréal

Site vitrine et back-office d'un tatoueur, codés sur mesure, **sans CMS ni framework**. En production : [cerotattoo.com](https://cerotattoo.com).

> Le code est sous licence MIT. Les dessins, le logo et le nom « Cero » appartiennent au tatoueur, **tous droits réservés** (voir [NOTICE.md](NOTICE.md)).

## Stack

- **PHP 8.4 natif** + [Twig](https://twig.symfony.com/) pour le rendu côté serveur (SEO, publication instantanée sans rebuild)
- **MySQL**, migrations SQL versionnées (`migrations/`, `bin/migrate.php`)
- **JavaScript vanilla** pour le site public ; deux îlots **React + Vite + TypeScript** pour le back-office (éditeur riche bridé, galerie en glisser-déposer), compilés en fichiers statiques
- **Docker** en local, hébergement mutualisé OVH en production (sans Node.js sur le serveur)
- Bilingue français (par défaut) / anglais (`translations/`, traduction automatique DeepL du contenu éditable, mise en cache)

## Architecture

```
www/          seule racine web : front controller index.php, assets, uploads/
src/          Http, Domain, Repository, Security, Image, Mailer, I18n, Privacy…
templates/    gabarits Twig (public et admin)
admin-app/    sources des îlots React (compilés vers www/assets/admin/)
migrations/   schéma de la base, versionné
bin/          outils en ligne de commande : migrations, création du compte admin, déploiement…
```

## Sécurité

- Aucune inscription publique : compte admin créé en ligne de commande (`bin/create-admin.php`), mot de passe Argon2id, URL de connexion non devinable
- Session `HttpOnly` / `Secure` / `SameSite`, régénérée à la connexion ; protection CSRF ; blocage progressif des tentatives
- HTML de l'éditeur assaini par liste blanche (HTML Purifier)
- Uploads : type vérifié sur le contenu réel, ré-encodage systématique en WebP (supprime EXIF/GPS), noms aléatoires, SVG refusés, PHP non exécutable dans `uploads/`
- En-têtes : CSP stricte (`script-src 'self'`), HSTS, `frame-ancestors`, `Referrer-Policy`, `Permissions-Policy`
- Formulaire de contact : pot de miel, limitation de débit, protection contre l'injection d'en-têtes
- Loi 25 (Québec) : aucun traceur, polices hébergées sur le site, durée de conservation puis suppression automatique (`bin/purge-expired-data.php`)
- CI GitHub Actions : PHP-CS-Fixer, PHPStan niveau 8, PHPUnit, `composer audit`, `npm audit`, migrations sur base jetable ; déploiement continu par SSH avec une clé limitée à un seul script ([docs/deploiement.md](docs/deploiement.md))

## Lancer en local

Prérequis : Docker, PHP 8.4 + Composer et Node.js 22 sur le poste.

```sh
cp .env.example .env            # puis remplir les mots de passe (jamais versionné)
composer install
docker compose up -d --build    # site sur http://localhost:8080, Adminer sur http://localhost:8081
docker compose exec php php bin/migrate.php
docker compose exec php php bin/seed.php          # données de test, jamais en production
docker compose exec php php bin/create-admin.php
(cd admin-app/editor && npm ci && npm run build)
(cd admin-app/gallery-dnd && npm ci && npm run build)
```

Contrôles qualité : `composer lint:check`, `composer analyse`, `composer test`, `php bin/check-translations.php`.

Les ports Docker ne sont publiés que sur `127.0.0.1`.

## Licences

- Code : [MIT](LICENSE)
- Dessins, logo, nom « Cero », textes propres à l'activité : tous droits réservés, [NOTICE.md](NOTICE.md)
- Polices Inter et Pirata One : [SIL Open Font License 1.1](LICENSES/OFL-1.1.txt)
