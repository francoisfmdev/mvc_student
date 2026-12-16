# MVC étudiant

Petit framework PHP 8.2 pour apprendre le MVC (AltoRouter, Twig, PDO). Le site se lance avec XAMPP.

Cours débutant, à lire dans l'ordre : [docs/cours.md](docs/cours.md).

## Lancer

```text
cd C:\xampp\htdocs\monapp
composer install
copy .env.example .env
```

Crée la base `monapp` et les tables avec le SQL de la leçon 4 du cours, puis ouvre [http://localhost/monapp/](http://localhost/monapp/).

## Déjà en place

- inscription, connexion, déconnexion (session web)
- les mêmes actions en API, avec un jeton Bearer
- mot de passe oublié par PHP `mail()` ou par Mailjet
- tests PHPUnit : `composer test`

Les dossiers `console/` et `database/` ne sont pas dans ce dépôt. Le schéma SQL est dans le cours.
