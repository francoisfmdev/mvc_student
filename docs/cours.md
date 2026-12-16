# Cours — démarrer le projet MVC

Ce cours s'adresse à un débutant. Tu n'as pas besoin de connaître un framework comme Laravel. Tu suis les leçons dans l'ordre, sur Windows, avec XAMPP.

À la fin tu sais :

- lancer le site dans le navigateur ;
- créer un compte, te connecter, te déconnecter ;
- demander un nouveau mot de passe (PHP `mail()` ou Mailjet) ;
- ajouter une page, une table, un formulaire et une route protégée ;
- lire et écrire du SQL avec le modèle ;
- exposer la même action en JSON ;
- écrire un test PHPUnit.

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

## Leçon 13 — Les règles pour travailler dedans

Le framework est petit. Tu ajoutes du code en suivant toujours les mêmes règles.

1. Une classe de modèle = une table. Le fichier `app/Models/User.php` parle à la table `users`.
2. Un modèle renvoie un **tableau**, par exemple `['id' => 3, 'email' => 'ada@example.test']`. Tu lis `$row['email']`.
3. Les valeurs SQL passent par des requêtes préparées (`?`). Tu ne colles jamais une saisie utilisateur dans la chaîne SQL.
4. Le contrôleur web affiche une vue ou redirige. Le contrôleur API répond en JSON. Aucun des deux n'écrit de long HTML dans le PHP.
5. La vue Twig affiche. Elle n'ouvre pas la base.
6. Un DTO décrit les champs autorisés à entrer ou à sortir. `password_hash` et `reset_token_hash` n'y figurent pas.
7. Une nouvelle adresse s'écrit à la main dans `config/routes_web.php` ou `config/routes_api.php`.
8. Un formulaire POST contient `{{ csrf_field() }}`. Le routeur vérifie ce jeton tout seul sur le web. L'API n'a pas de CSRF : elle utilise le jeton Bearer.
9. Après un POST réussi, tu rediriges (Post-Redirect-Get) et tu préviens avec `flash`.
10. `core/` est le moteur. Une fonctionnalité nouvelle se place dans `app/` et `config/`.

Apache n'a pas besoin d'être redémarré quand tu modifies un fichier PHP ou Twig. Recharge la page.

## Leçon 14 — L'objet Request

Dans une méthode de contrôleur, le paramètre `$request` remplace `$_GET`, `$_POST` et `$_SERVER`.

| Appel | Rôle |
| --- | --- |
| `$request->method()` | `GET`, `POST`, `PUT`… |
| `$request->path()` | chemin sans `/monapp`, par exemple `/login` |
| `$request->input('email')` | valeur du formulaire, du JSON, ou du paramètre d'URL |
| `$request->all()` | tout le tableau, celui que tu passes à un DTO |
| `$request->param('id')` | morceau d'URL déclaré dans la route, par exemple `[i:id]` |
| `$request->header('Authorization')` | en-tête HTTP |
| `$request->isApi()` | vrai si le chemin commence par `/api` |

Un corps JSON n'est lu que si l'en-tête `Content-Type` contient `application/json`.

Paramètre d'URL dans la route :

```php
['GET', '/notes/[i:id]', 'App\\Web\\Controllers\\NoteController#show', ['middleware' => [AuthMiddleware::class]]],
```

`[i:id]` signifie « un entier, stocké sous le nom id ». Dans le contrôleur : `(int) $request->param('id')`.

## Leçon 15 — Session, message flash, redirection

`public/index.php` appelle `session_start()` une fois. Ensuite tu passes par `$this->session`.

```php
$this->session->set('user_id', 4);       // gardé jusqu'à la déconnexion
$id = $this->session->get('user_id');

$this->session->flash('success', 'Note enregistrée.');
$this->session->flash('error', 'Titre trop court.');
$this->session->flash('old', ['title' => $request->input('title')]);
$this->redirect('/notes');
```

`flash` ne vit que le temps de la **requête suivante**. C'est pour ça qu'on redirige après un POST : si l'élève recharge la page, le formulaire n'est pas renvoyé une deuxième fois, et le message s'affiche une seule fois.

Le layout lit déjà `flash_success`, `flash_error` et `flash_errors`. Tu n'as pas à les réécrire dans chaque vue. Pour réafficher un champ, la vue utilise `{{ old.title ?? '' }}`.

`redirect` ajoute `/monapp` tout seul. Tu lui passes un chemin interne : `'/notes'`, pas une adresse complète.

## Leçon 16 — Protéger une page

Une page réservée aux comptes connectés porte `AuthMiddleware` dans la route.

```php
use App\Middleware\AuthMiddleware;

['GET', '/notes', 'App\\Web\\Controllers\\NoteController#index', ['middleware' => [AuthMiddleware::class]]],
```

Comportement déjà écrit dans `app/Middleware/AuthMiddleware.php` :

- sur le web, un visiteur sans session est renvoyé vers `/login` ;
- sur `/api`, l'appel sans en-tête `Authorization: Bearer ...` reçoit un JSON 401.

Dans le contrôleur, l'utilisateur courant est disponible après ce middleware :

```php
$userId = $this->auth->id();
$account = $this->auth->user(); // id, username, email — jamais le hash
```

`logout` du projet est déjà protégé ainsi. Tu recopies la même troisième case du tableau de route.

## Leçon 17 — Lire et écrire avec le modèle

`User::table()` renvoie un QueryBuilder sur la table `users`. Les méthodes se chaînent. Rien n'est envoyé à MySQL avant `get()`, `first()`, `count()`, `insert()`, `update()` ou `delete()`.

```php
$row = User::table()->where('email', '=', 'ada@example.test')->first();

$latest = User::table()
    ->select('id', 'username', 'email')
    ->orderBy('id', 'DESC')
    ->limit(10)
    ->get();

User::table()->where('id', '=', 4)->update(['username' => 'ada']);
User::table()->where('id', '=', 4)->delete();
```

Raccourcis du modèle :

```php
User::all();
User::find(4);
User::insert(['username' => 'ada', 'email' => 'ada@example.test', 'password_hash' => $hash]);
User::update(4, ['username' => 'ada']);
User::delete(4);
```

`where` accepte deux ou trois arguments. `where('email', $adresse)` veut dire « égal à ». `where('id', '>', 10)` compare.

Autres filtres utiles : `orWhere`, `whereIn('id', [1, 2, 3])`, `whereNull('reset_token_hash')`, `join`, `leftJoin`, `groupBy`, `orderBy`, `limit`, `offset`.

Pour voir le SQL pendant un exercice, sans l'exécuter :

```php
$query = User::table()->where('email', '=', 'ada@example.test');
echo $query->toSql();
print_r($query->getBindings());
```

Tu dois obtenir une requête avec des `?`, et les valeurs à part. Si une saisie apparaît dans `toSql()`, la requête n'est pas préparée : il faut la réécrire.

`insert` retourne l'id créé. `update` et `delete` retournent le nombre de lignes touchées.

## Leçon 18 — Quand le QueryBuilder ne suffit pas

Un `JOIN` avec une expression, ou un `SELECT` très précis, s'écrit en SQL visible dans le modèle :

```php
public static function findByEmail(string $email): ?array
{
    return self::table()->where('email', '=', $email)->first();
}
```

Pour du SQL complet :

```php
public static function query(string $sql, array $params = []): array
```

Cette méthode est déjà sur `Core\Model`. Tu l'appelles ainsi :

```php
$rows = User::query(
    'SELECT id, username FROM users WHERE email = ?',
    [$email]
);
```

Le point d'interrogation et le tableau `$params` vont ensemble, dans le même ordre. MySQL ne reçoit jamais la variable collée dans le texte.

## Leçon 19 — Le DTO, entrée et sortie

Un DTO est une classe avec des propriétés publiques. Il ne contient pas de SQL.

Entrée d'un formulaire :

```php
namespace App\DTO;

use Core\DTO;

final class NoteInputDTO extends DTO
{
    public string $body;
}
```

```php
try {
    $input = NoteInputDTO::fromArray($request->all());
} catch (ValidationException $e) {
    $this->session->flash('errors', $e->errors);
    $this->session->flash('old', $request->all());
    $this->redirect('/notes');
}
```

`fromArray` exige chaque propriété sans valeur par défaut. Un champ absent devient une erreur « Le champ body est requis ». Les clés en trop (`password_hash`, `_csrf`) sont ignorées. Une propriété `int` accepte le texte `"3"` venu d'un formulaire et le convertit en entier.

Sortie vers le JSON ou Twig : un autre DTO, avec seulement les champs publics. `UserDTO` a `id`, `username`, `email`. Le hash du mot de passe ne peut pas fuir, parce qu'il n'est pas une propriété du DTO.

## Leçon 20 — Construire une fonctionnalité de A à Z

Exemple guidé : chaque compte peut enregistrer des notes courtes. Tu fais les étapes dans cet ordre. Tant que la route n'existe pas, l'adresse répond 404 : c'est normal.

### 1. La table

Dans phpMyAdmin, base `monapp` :

```sql
CREATE TABLE `notes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `body` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 2. Le modèle

`app/Models/Note.php` :

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

final class Note extends Model
{
    protected static string $table = 'notes';

    public static function forUser(int $userId): array
    {
        return self::table()
            ->where('user_id', '=', $userId)
            ->orderBy('id', 'DESC')
            ->get();
    }
}
```

Le nom de la propriété est `$table`. Il doit être exactement le nom SQL.

### 3. Le DTO

`app/DTO/NoteInputDTO.php` : la classe de la leçon 19, propriété `body`.

### 4. Le contrôleur

`app/Web/Controllers/NoteController.php` étend `Core\Controller`. Le constructeur est déjà fourni : tu disposes de `$this->view`, `$this->session`, `$this->request` et `$this->auth`. En haut du fichier, importe `Request`, `ValidationException`, `Note` et `NoteInputDTO`.

```php
public function index(Request $request): void
{
    $notes = Note::forUser((int) $this->auth->id());
    $this->view('notes/index.twig', ['notes' => $notes]);
}

public function store(Request $request): void
{
    try {
        $input = NoteInputDTO::fromArray($request->all());
    } catch (ValidationException $e) {
        $this->session->flash('errors', $e->errors);
        $this->redirect('/notes');
    }

    $body = trim($input->body);
    if ($body === '' || strlen($body) > 255) {
        $this->session->flash('error', 'La note doit contenir entre 1 et 255 caractères.');
        $this->redirect('/notes');
    }

    Note::insert([
        'user_id' => $this->auth->id(),
        'body' => $body,
    ]);

    $this->session->flash('success', 'Note enregistrée.');
    $this->redirect('/notes');
}
```

`user_id` vient de la session, jamais d'un champ caché du formulaire. Sinon un élève pourrait écrire une note au nom de quelqu'un d'autre.

### 5. La vue

`app/Web/Views/notes/index.twig` :

```twig
{% extends 'layout.twig' %}

{% block title %}Mes notes{% endblock %}

{% block content %}
    <h1>Mes notes</h1>
    <form method="post" action="{{ url('/notes') }}">
        {{ csrf_field() }}
        <label>
            Note
            <input type="text" name="body" required maxlength="255">
        </label>
        <button type="submit">Enregistrer</button>
    </form>
    <ul>
        {% for note in notes %}
            <li>{{ note.body }}</li>
        {% else %}
            <li>Aucune note pour le moment.</li>
        {% endfor %}
    </ul>
{% endblock %}
```

`{% extends 'layout.twig' %}` reprend le menu et les messages flash.

### 6. Les routes

Dans `config/routes_web.php`, à côté des `use` déjà présents :

```php
use App\Middleware\AuthMiddleware;

['GET', '/notes', 'App\\Web\\Controllers\\NoteController#index', ['middleware' => [AuthMiddleware::class]]],
['POST', '/notes', 'App\\Web\\Controllers\\NoteController#store', ['middleware' => [AuthMiddleware::class]]],
```

Le POST reçoit le CSRF automatiquement, parce que la route est dans le fichier web. Tu ajoutes quand même `csrf_field()` dans le formulaire.

### 7. Le menu

Dans `app/Web/Views/layout.twig`, à l'intérieur de `{% if auth_user %}` :

```twig
<a href="{{ url('/notes') }}">Notes</a>
```

Connecte-toi, ouvre `http://localhost/monapp/notes`, enregistre une phrase, recharge. La phrase reste. Déconnecte-toi : `/notes` doit ramener à `/login`.

## Leçon 21 — La même action en API

L'API répète le modèle et le DTO. Elle ne répète pas Twig.

`app/Api/Controllers/NoteController.php` étend `Core\ApiController`. Tu as `$this->request`, `$this->auth`, `$this->json()` et `$this->error()`.

```php
public function index(Request $request): void
{
    $this->json(['data' => Note::forUser((int) $this->auth->id())]);
}

public function store(Request $request): void
{
    try {
        $input = NoteInputDTO::fromArray($request->all());
    } catch (ValidationException $e) {
        $this->json(['error' => 'Validation échouée', 'status' => 422, 'errors' => $e->errors], 422);
        return;
    }

    $id = Note::insert([
        'user_id' => $this->auth->id(),
        'body' => trim($input->body),
    ]);

    $this->json(['data' => Note::find($id)], 201);
}
```

Routes dans `config/routes_api.php` :

```php
['GET', '/api/notes', 'App\\Api\\Controllers\\NoteController#index', ['middleware' => [CorsMiddleware::class, AuthMiddleware::class]]],
['POST', '/api/notes', 'App\\Api\\Controllers\\NoteController#store', ['middleware' => [CorsMiddleware::class, AuthMiddleware::class]]],
```

Appel, avec le jeton reçu à `POST /api/login` :

```text
curl.exe -s http://localhost/monapp/api/notes -H "Authorization: Bearer LE_JETON"
```

Une route API ne reçoit pas le middleware CSRF. Oublier `AuthMiddleware` laisserait la liste lisible sans compte.

## Leçon 22 — Écrire un middleware

Un middleware est une classe dans `app/Middleware/` qui implémente `Core\Middleware`. Elle reçoit la requête et la suite `$next`.

Elle laisse passer :

```php
return $next($request);
```

Ou elle s'arrête, comme `AuthMiddleware` qui redirige, ou comme `CsrfMiddleware` qui lance :

```php
throw new HttpException(419, 'Jeton CSRF invalide ou manquant.');
```

Le routeur appelle les middlewares de la route, puis le contrôleur. L'ordre écrit dans le tableau est l'ordre d'entrée. Pour une page connectée, `AuthMiddleware` suffit. Le CSRF, sur le web, est ajouté devant par `Core\Router` : tu ne le recopies pas dans le fichier de routes.

Le conteneur crée le middleware tout seul si son constructeur ne demande que des objets déjà connus (`Auth`, `Request`, `Session`…).

## Leçon 23 — Les erreurs

| Situation | Ce que tu fais |
| --- | --- |
| Champ de formulaire manquant | `ValidationException` via le DTO, puis flash `errors` et redirect |
| Règle métier (note vide, e-mail déjà pris) | `flash('error', ...)` puis redirect, ou `$this->error('...', 422)` en API |
| Visiteur sans compte | `AuthMiddleware` |
| Adresse inconnue | le routeur répond 404, page `errors/404.twig` ou JSON |
| Bug PHP | page `errors/500.twig`. Avec `APP_DEBUG=true`, le message et la trace s'affichent |

`throw new HttpException(404, 'Note introuvable.');` fixe le code HTTP. En API la réponse est `{"error":"Note introuvable.","status":404}`. Sur le web, le message apparaît sur la page d'erreur.

Avant de rendre un travail, remets `APP_DEBUG` à `true` seulement sur ta machine. Le fichier `.env` n'est pas envoyé sur GitHub.

## Leçon 24 — Écrire un test

Un test unitaire vit dans `tests/Unit`. Il étend `PHPUnit\Framework\TestCase`. Il ne doit pas dépendre d'Apache ni d'un e-mail réel.

```php
<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTO\NoteInputDTO;
use Core\ValidationException;
use PHPUnit\Framework\TestCase;

final class NoteInputDTOTest extends TestCase
{
    public function testBodyIsRequired(): void
    {
        $this->expectException(ValidationException::class);
        NoteInputDTO::fromArray([]);
    }

    public function testBodyIsKept(): void
    {
        $dto = NoteInputDTO::fromArray(['body' => 'Réviser les routes']);
        $this->assertSame('Réviser les routes', $dto->body);
    }
}
```

Lance :

```text
composer test
```

Le nom de la méthode commence par `test`. Un échec affiche le nom de la méthode et la valeur reçue. Tu corriges le code, puis tu relances. Tu ne modifies pas le test pour qu'il « passe quand même » si le comportement voulu est celui du test.

Les tests qui parlent à MySQL sont dans `tests/Feature`. Ils ont besoin de la base `framework_test`. Le site, lui, continue d'utiliser `monapp`.

## Leçon 25 — Checklist avant de dire que c'est fini

- La table existe dans `monapp`, avec une clé étrangère vers `users` si la ligne appartient à un compte.
- Le modèle déclare `protected static string $table`.
- Le contrôleur ne contient pas de mot de passe en clair, ni de hash envoyé à Twig ou au JSON.
- Chaque POST web a `csrf_field()` et une route.
- Les pages privées ont `AuthMiddleware`.
- `user_id` vient de `$this->auth->id()`.
- Un POST réussi finit par `redirect` et un flash.
- L'adresse répond dans le navigateur connecté, et renvoie au login une fois déconnecté.
- `composer test` est vert.
- `.env` n'a pas été commité.

## Erreurs fréquentes

| Symptôme | Piste |
| --- | --- |
| Page blanche ou 404 | Apache démarré ? Dossier bien nommé `monapp` ? |
| CSS absent, liens vers `/login` au lieu de `/monapp/login` | `APP_BASE_PATH=/monapp` |
| Erreur de connexion MySQL | MySQL démarré dans XAMPP ? Base `monapp` créée ? `DB_NAME` identique dans `.env` ? |
| `vendor/autoload.php` introuvable | Relance `composer install` |
| `mail()` ne joint pas localhost:25 | Normal sans serveur SMTP. Le code d'envoi est là ; le serveur mail ne l'est pas. |
| Mailjet refuse l'envoi | Clé, secret, et adresse d'expéditeur validée dans Mailjet. |
| Formulaire qui revient en arrière sans message | Le jeton CSRF manque (`csrf_field()`), ou la session PHP ne démarre pas. |
| 419 Jeton CSRF | Le formulaire POST n'a pas `{{ csrf_field() }}`. |
| Page privée visible sans compte | La route n'a pas `AuthMiddleware::class`. |
| `Table notes doesn't exist` | Le `CREATE TABLE` de la leçon 20 n'a pas été exécuté dans la base `monapp`. |
| `Méthode ... introuvable` | Le nom après `#` dans la route ne correspond pas à la méthode du contrôleur. |
| Note enregistrée au mauvais compte | `user_id` a été pris dans le formulaire au lieu de `$this->auth->id()`. |

## Ce qu'il faut retenir

- XAMPP sert le projet à `http://localhost/monapp/`.
- Une adresse = une ligne de route = une méthode de contrôleur = souvent une vue Twig.
- Pour ajouter une fonctionnalité : table, modèle, DTO, contrôleur, vue, route, lien de menu.
- Une page de compte connecté porte `AuthMiddleware`. Le POST web porte `csrf_field()`.
- Les mots de passe et les jetons ne sont stockés qu'en hash.
- Le mot de passe oublié a deux transports : `mail()` et Mailjet. Le reste du parcours est le même.
- `.env`, `vendor/`, `console/` et `database/` ne se publient pas avec le code de l'application.
