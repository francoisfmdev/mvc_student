# Cours — démarrer le projet MVC

Ce cours s'adresse à un débutant. Tu n'as pas besoin de connaître un framework comme Laravel. Tu suis les leçons dans l'ordre, sur Windows, avec XAMPP.

À la fin tu sais :

- lancer le site dans le navigateur ;
- créer un compte, te connecter, te déconnecter ;
- demander un nouveau mot de passe (PHP `mail()` ou Mailjet) ;
- lire une route, un contrôleur, un modèle et une vue ;
- lancer les tests.

Le projet est un petit MVC : **M**odèle (la base), **V**ue (le HTML), **C**ontrôleur (le PHP qui relie les deux). Il n'y a pas d'ORM. Les requêtes SQL passent par PDO.

## Leçon 1 — Ce que tu dois installer

1. [XAMPP](https://www.apachefriends.org/) avec Apache, MySQL et PHP 8.2.
2. [Composer](https://getcomposer.org/) (le gestionnaire de bibliothèques PHP).
3. Git, si tu clones le dépôt.

Dans le panneau XAMPP, démarre **Apache** et **MySQL**. Les deux doivent être verts.

Vérifie dans un terminal :

```text
C:\xampp\php\php.exe -v
composer -V
```

PHP doit afficher 8.2 ou plus.

## Leçon 2 — Récupérer le projet

Place le dossier ici :

```text
C:\xampp\htdocs\monapp
```

Le nom `monapp` compte. L'adresse du site sera `http://localhost/monapp/`.

Si tu clones :

```text
cd C:\xampp\htdocs
git clone https://github.com/francoisfmdev/mvc_student.git monapp
cd monapp
```

Installe les bibliothèques (AltoRouter, Twig, PHPUnit) :

```text
composer install
```

Cela crée le dossier `vendor/`. Il n'est pas dans Git. Chaque machine le régénère avec cette commande.

Copie la configuration :

```text
copy .env.example .env
```

`.env` reste sur ta machine. On ne le commit pas : il contient la base et, plus tard, les clés Mailjet.

## Leçon 3 — Le fichier .env

Ouvre `.env`. Pour XAMPP, garde :

```dotenv
APP_DEBUG=true
APP_BASE_PATH=/monapp

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=monapp
DB_USER=root
DB_PASS=

APP_URL=http://localhost
MAIL_DRIVER=mail
MAIL_FROM_EMAIL=noreply@localhost
MAIL_FROM_NAME=MVC pédagogique
```

| Clé | Rôle |
| --- | --- |
| `APP_DEBUG` | `true` affiche les erreurs PHP. Utile en cours, pas sur un serveur public. |
| `APP_BASE_PATH` | Préfixe des liens. Sous XAMPP c'est `/monapp`. Si tu te trompes, les liens et le CSS cassent. |
| `APP_URL` | Début de l'adresse mise dans l'e-mail de mot de passe. Ici `http://localhost`, sans `/monapp`. |
| `DB_*` | Connexion MySQL. Mot de passe vide = le `root` par défaut de XAMPP. |
| `MAIL_DRIVER` | `mail` = fonction PHP `mail()`. `mailjet` = API Mailjet. |

`APP_BASE_PATH` vide sert seulement si le site est à la racine (`http://localhost:8000` avec le serveur PHP intégré). En examen, on reste sur XAMPP et `/monapp`.

## Leçon 4 — Créer la base

Les dossiers `console/` (commandes `php framework`) et `database/` (fichiers de migration) ne sont pas dans ce dépôt Git. Tu crées donc les tables toi-même, une fois.

1. Ouvre [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
2. Onglet **Bases de données**.
3. Nom : `monapp`. Interclassement : `utf8mb4_unicode_ci`. Crée.
4. Clique la base `monapp`, onglet **SQL**, colle le script, exécute.

```sql
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `email` VARCHAR(190) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `reset_token_hash` CHAR(64) NULL UNIQUE,
    `reset_token_expires_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `api_tokens` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `token_hash` CHAR(64) NOT NULL UNIQUE,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_api_tokens_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

`users` garde les comptes. `password_hash` n'est jamais le mot de passe en clair. `reset_token_hash` sert au mot de passe oublié : on stocke un hash, pas le lien lui-même.

`api_tokens` garde les jetons de l'API, eux aussi sous forme de hash.

Le premier compte se crée avec la page **Inscription**. La table peut rester vide au départ.

## Leçon 5 — Ouvrir le site

Dans le navigateur :

[http://localhost/monapp/](http://localhost/monapp/)

Tu dois voir la page **Authentification**, avec **Connexion** et **Créer un compte**.

Apache envoie l'adresse vers `public/index.php` grâce à deux fichiers déjà dans le projet :

- `.htaccess` à la racine : tout passe par le dossier `public/` ;
- `public/.htaccess` : tout ce qui n'est pas un vrai fichier passe par `index.php`.

Si la page est introuvable, vérifie que le module `rewrite_module` est coché dans la config Apache de XAMPP, puis redémarre Apache.

## Leçon 6 — Les dossiers

```text
monapp/
  public/index.php          porte d'entrée HTTP
  config/routes_web.php     adresses HTML
  config/routes_api.php     adresses JSON
  config/services.php       objets créés une fois par requête
  app/Web/Controllers/      contrôleurs HTML
  app/Api/Controllers/      contrôleurs JSON
  app/Models/               tables SQL
  app/DTO/                  données validées (formulaire ou JSON)
  app/Mail/                 envoi d'e-mail
  app/Web/Views/            templates Twig
  core/                     router, PDO, vues, session
  tests/                    PHPUnit
  .env                      ta config locale
```

Tu modifies surtout `app/` et `config/`. Le dossier `core/` est le moteur : on le lit pour comprendre, on le change rarement.

`console/` et `database/` peuvent exister sur la machine du formateur. Ils ne sont pas versionnés. Un clone n'en a pas besoin pour lancer le site.

## Leçon 7 — Le chemin d'une page

Exemple : tu ouvres `http://localhost/monapp/login`.

1. Apache retire `/monapp` grâce à `APP_BASE_PATH` et arrive sur la route `/login`.
2. `public/index.php` charge `.env`, démarre la session, prépare le routeur.
3. `config/routes_web.php` dit : GET `/login` appelle `AuthController` méthode `showLogin`.
4. Le contrôleur affiche `app/Web/Views/auth/login.twig`.
5. Twig produit le HTML. Le layout ajoute le menu.

Une route s'écrit ainsi :

```php
['GET', '/login', 'App\\Web\\Controllers\\AuthController#showLogin'],
```

- le verbe HTTP (`GET` affiche, `POST` envoie un formulaire) ;
- le chemin ;
- `Classe#méthode`.

Les routes ne se créent pas toutes seules. Chaque nouvelle page s'ajoute dans `config/routes_web.php` ou `config/routes_api.php`.

## Leçon 8 — Contrôleur, modèle, vue

**Contrôleur.** Il reçoit la requête. Il ne écrit pas le HTML en dur et il ne mélange pas de longues requêtes SQL. Il appelle un modèle ou une vue, puis il redirige.

**Modèle.** `App\Models\User` représente la table `users`.

```php
User::findByEmail('ada@example.test');
User::insert([
    'username' => 'ada',
    'email' => 'ada@example.test',
    'password_hash' => password_hash('motdepasse1', PASSWORD_DEFAULT),
]);
```

Le résultat est un tableau PHP, pas un objet magique.

**Vue.** Fichier `.twig`. Elle affiche. Elle ne va pas chercher la base.

```twig
<h1>Connexion</h1>
<form method="post" action="{{ url('/login') }}">
    {{ csrf_field() }}
    <input type="email" name="email">
    <button type="submit">Se connecter</button>
</form>
```

- `url('/login')` ajoute `/monapp` tout seul ;
- `csrf_field()` pose un jeton caché. Sans lui, le POST est refusé. C'est une protection contre un autre site qui enverrait le formulaire à ta place.

**DTO.** Objet simple qui liste les champs attendus. `LoginDTO` demande `email` et `password`. Si un champ manque, le contrôleur réaffiche le formulaire avec les erreurs.

## Leçon 9 — Inscription, connexion, déconnexion

Pages :

| Adresse | Rôle |
| --- | --- |
| `/register` | créer un compte |
| `/login` | ouvrir la session |
| POST `/logout` | fermer la session (bouton du menu) |

À l'inscription, le contrôleur :

1. vérifie que l'e-mail a une forme valide ;
2. refuse un mot de passe de moins de 8 caractères ;
3. refuse un e-mail ou un pseudo déjà pris ;
4. enregistre `password_hash`, jamais le mot de passe ;
5. connecte tout de suite.

La connexion compare avec `password_verify`. Si ça échoue, le message est « Email ou mot de passe incorrect ». On ne dit pas lequel des deux est faux.

La session PHP mémorise `user_id`. Au prochain chargement, `Auth` relit l'utilisateur. Le menu affiche alors le pseudo et **Déconnexion**.

Exercice : inscris-toi avec un e-mail inventé, par exemple `moi@example.test` et un mot de passe d'au moins 8 caractères. Déconnecte-toi. Reconnecte-toi.

## Leçon 10 — Mot de passe oublié

Page : [http://localhost/monapp/forgot-password](http://localhost/monapp/forgot-password).

Le formulaire propose deux envois du **même** e-mail.

### PHP mail() — sans Mailjet

Case cochée par défaut (`MAIL_DRIVER=mail`).

PHP appelle la fonction `mail()`. Sous XAMPP, elle parle au serveur SMTP indiqué dans `C:\xampp\php\php.ini` :

```ini
SMTP=localhost
smtp_port=25
```

S'il n'y a aucun serveur sur le port 25, la page affiche une erreur claire : `mail()` ne joint pas `localhost:25`. Le code est prêt. Pour qu'un vrai message parte, `SMTP` et `smtp_port` doivent viser un serveur qui accepte le courrier, puis il faut redémarrer Apache.

### Mailjet

Coche **Mailjet** et remplis dans `.env` :

```dotenv
MAIL_DRIVER=mailjet
MAILJET_API_KEY=ta_cle
MAILJET_API_SECRET=ton_secret
MAIL_FROM_EMAIL=expediteur-valide@tondomaine.fr
MAIL_FROM_NAME=MVC pédagogique
```

`MAIL_FROM_EMAIL` doit être une adresse autorisée dans le compte Mailjet. L'envoi est un POST HTTPS vers `https://api.mailjet.com/v3.1/send`, avec la clé et le secret en authentification Basic. Il n'y a pas de bibliothèque Mailjet : le projet utilise cURL.

### Ce qui se passe dans les deux cas

1. On cherche l'utilisateur par e-mail.
2. S'il n'existe pas, aucun e-mail ne part. Le message à l'écran reste vague (« si un compte existe ») pour ne pas révéler les adresses inscrites.
3. S'il existe, on crée un jeton aléatoire de 32 octets. Le lien contient le jeton en clair. La base ne garde que `hash('sha256', jeton)` et une expiration d'une heure.
4. L'e-mail contient le lien `http://localhost/monapp/reset-password?token=...`.
5. La page `/reset-password` enregistre le nouveau mot de passe et efface le jeton. Un second clic sur le même lien échoue.

Le texte de l'e-mail est écrit dans `app/Mail/PasswordResetMailer.php`. `PhpMailer` envoie la version texte. `MailjetClient` envoie aussi le HTML.

## Leçon 11 — L'API

Les mêmes actions existent en JSON, sans formulaire et sans CSRF. Le client envoie `Content-Type: application/json`.

Inscription :

```text
curl.exe -s -X POST http://localhost/monapp/api/register -H "Content-Type: application/json" -d "{\"username\":\"ada\",\"email\":\"ada@example.test\",\"password\":\"motdepasse1\"}"
```

La réponse 201 contient `user` et `token`. Le `token` n'est montré qu'une fois. Ensuite tu le passes ainsi :

```text
Authorization: Bearer le_jeton
```

Connexion : `POST /api/login` avec `email` et `password`.

Mot de passe oublié :

```json
{
  "email": "ada@example.test",
  "driver": "mail"
}
```

`driver` vaut `mail` ou `mailjet`. Sans ce champ, c'est `MAIL_DRIVER` du `.env`.

Nouveau mot de passe : `POST /api/reset-password` avec `token`, `password` et `password_confirmation`.

Les routes sont dans `config/routes_api.php`.

## Leçon 12 — Les tests

PHPUnit est déjà demandé dans `composer.json`. Après `composer install` :

```text
composer test
```

ou :

```text
C:\xampp\php\php.exe vendor\bin\phpunit
```

Les tests du dossier `tests/Unit` ne touchent pas MySQL. Ils vérifient par exemple que l'e-mail « PHP mail() » et l'e-mail Mailjet sont bien construits, sans rien envoyer sur le réseau.

Les tests `tests/Feature` utilisent la base `framework_test` si elle existe (voir `.env.testing.example`). Sinon ils sont ignorés. Le site de l'examen, lui, utilise la base `monapp`.

## Leçon 13 — Modifier une page

Exercice guidé : change la phrase d'accueil.

1. Ouvre `app/Web/Views/home/index.twig`.
2. Modifie le paragraphe qui parle de la connexion.
3. Recharge `http://localhost/monapp/`.

Aucun redémarrage d'Apache n'est nécessaire : PHP relit le fichier à chaque requête.

Pour une page neuve, le chemin complet est :

1. une vue dans `app/Web/Views/` ;
2. une méthode dans un contrôleur ;
3. une ligne dans `config/routes_web.php` ;
4. un lien dans `app/Web/Views/layout.twig` si elle doit apparaître dans le menu.

## Erreurs fréquentes

| Symptôme | Piste |
| --- | --- |
| Page blanche ou 404 | Apache démarré ? Dossier bien nommé `monapp` ? |
| CSS absent, liens vers `/login` au lieu de `/monapp/login` | `APP_BASE_PATH=/monapp` |
| Erreur de connexion MySQL | MySQL démarré dans XAMPP ? Base `monapp` créée ? `DB_NAME` identique dans `.env` ? |
| `vendor/autoload.php` introuvable | Relance `composer install` |
| `mail()` ne joint pas localhost:25 | Normal sans serveur SMTP. Le code d'envoi est là ; le serveur mail ne l'est pas. |
| Mailjet refuse l'envoi | Clé, secret, et adresse d'expéditeur validée dans Mailjet. |
| Formulaire qui revient en arrière sans message | Le jeton CSRF manque, ou la session PHP ne démarre pas. |

## Ce qu'il faut retenir

- XAMPP sert le projet à `http://localhost/monapp/`.
- Une adresse = une ligne de route = une méthode de contrôleur = souvent une vue Twig.
- Les mots de passe et les jetons ne sont stockés qu'en hash.
- Le mot de passe oublié a deux transports : `mail()` et Mailjet. Le reste du parcours est le même.
- `.env`, `vendor/`, `console/` et `database/` ne se publient pas avec le code de l'application.
