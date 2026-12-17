# MVC étudiant

Framework PHP 8.2 pour apprendre le MVC : routes, contrôleurs, modèles SQL, vues Twig. Le site tourne sous XAMPP.

Une fois le site ouvert, le cours pour **coder dedans** est dans [docs/cours.md](docs/cours.md). Cette page sert d'abord à **installer** le projet sans se tromper d'adresse.

## Ce que le site sait déjà faire

- inscription, connexion, déconnexion
- la même chose en API, avec un jeton Bearer
- mot de passe oublié, envoyé par PHP `mail()` ou par Mailjet
- tests : `composer test`

## 1. Installer les outils

1. Installe [XAMPP](https://www.apachefriends.org/) (Apache, MySQL, PHP 8.2).
2. Installe [Composer](https://getcomposer.org/).
3. Installe Git si tu clones le dépôt.

Ouvre le panneau XAMPP et démarre **Apache** et **MySQL**. Les deux lignes doivent être vertes.

Dans un terminal :

```text
C:\xampp\php\php.exe -v
composer -V
```

PHP doit afficher 8.2 ou plus. Si `composer` n'est pas reconnu, réouvre le terminal après l'installation.

## 2. Récupérer le code

Le nom du dossier dans `htdocs` devient l'adresse du site. Choisis une méthode et retiens le nom.

### Avec Git

```text
cd C:\xampp\htdocs
git clone https://github.com/francoisfmdev/mvc_student.git
cd mvc_student
```

Le dossier s'appelle `mvc_student`. Le site sera `http://localhost/mvc_student/`.

### Avec le ZIP GitHub

GitHub crée un dossier `mvc_student-main`. Place-le ici :

```text
C:\xampp\htdocs\mvc_student-main
```

Le site sera `http://localhost/mvc_student-main/`.

Tu peux renommer le dossier (par exemple `monapp`). L'adresse change avec le nom. La suite du README suppose le dossier `mvc_student`. Remplace ce nom partout si le tien est différent.

## 3. Installer les bibliothèques PHP

Toujours dans le dossier du projet :

```text
composer install
```

Cela crée `vendor/`. Ce dossier n'est pas sur GitHub. Chaque ordinateur doit lancer cette commande. Sans elle, le site répond que `vendor/autoload.php` est introuvable.

## 4. Créer le fichier .env

```text
copy .env.example .env
```

Ouvre `.env`. Il ne faut pas le committer : il reste sur ta machine.

```dotenv
APP_DEBUG=true
APP_BASE_PATH=/mvc_student

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=mvc_student
DB_USER=root
DB_PASS=

APP_URL=http://localhost
MAIL_DRIVER=mail
MAILJET_API_KEY=
MAILJET_API_SECRET=
MAIL_FROM_EMAIL=noreply@localhost
MAIL_FROM_NAME=MVC pédagogique
```

| Variable | Quoi mettre |
| --- | --- |
| `APP_BASE_PATH` | Le nom du dossier, avec un `/` devant. Dossier `mvc_student` → `/mvc_student`. Dossier `mvc_student-main` → `/mvc_student-main`. Dossier `monapp` → `/monapp`. |
| `APP_URL` | `http://localhost` seulement. Pas de nom de dossier, pas de `/` à la fin. Le lien de mot de passe oublié colle `APP_URL` et `APP_BASE_PATH`. |
| `APP_DEBUG` | `true` en cours : les erreurs PHP s'affichent. |
| `DB_HOST` | `127.0.0.1` avec XAMPP. |
| `DB_PORT` | `3306`. |
| `DB_NAME` | Le nom exact de la base créée à l'étape 5. |
| `DB_USER` | `root` sur un XAMPP neuf. |
| `DB_PASS` | Vide sur un XAMPP neuf. |
| `MAIL_DRIVER` | `mail` pour la fonction PHP `mail()`. `mailjet` seulement si les trois clés Mailjet sont remplies. |

Si `APP_BASE_PATH` ne correspond pas au dossier, le CSS disparaît et le lien reçu par e-mail ouvre une mauvaise adresse.

## 5. Créer la base MySQL

1. Ouvre [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
2. Onglet **Bases de données**.
3. Nom : `mvc_student` (le même que `DB_NAME`). Interclassement : `utf8mb4_unicode_ci`. Clique **Créer**.
4. Clique cette base, onglet **SQL**, colle le script, exécute.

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

`users` contient les comptes. Le mot de passe n'est jamais stocké en clair. `api_tokens` contient les jetons de l'API, hashés eux aussi. Les tables peuvent rester vides : le premier compte se crée avec **Inscription**.

Les dossiers `database/` et `console/` ne sont pas dans ce dépôt. Ce SQL remplace la commande de migration.

## 6. Ouvrir le site

[http://localhost/mvc_student/](http://localhost/mvc_student/)

Tu dois voir **Authentification**, puis **Connexion** et **Créer un compte**. Inscris-toi avec un e-mail quelconque et un mot de passe d'au moins 8 caractères.

Deux fichiers `.htaccess` (à la racine et dans `public/`) envoient toutes les adresses vers `public/index.php`. Si tu obtiens une 404 sur `/login` alors que l'accueil s'affiche, coche `rewrite_module` dans la config Apache de XAMPP et redémarre Apache.

## 7. Mot de passe oublié

Page : `http://localhost/mvc_student/forgot-password`.

Deux envois du même message :

- **PHP mail()** (`MAIL_DRIVER=mail`). XAMPP appelle le SMTP de `C:\xampp\php\php.ini` (`SMTP` et `smtp_port`, souvent `localhost` et `25`). S'il n'y a aucun serveur sur ce port, la page le dit clairement. Le code est en place ; il manque seulement un serveur mail.
- **Mailjet**. Passe `MAIL_DRIVER` à `mailjet` et remplis `MAILJET_API_KEY`, `MAILJET_API_SECRET` et `MAIL_FROM_EMAIL`. Cette adresse d'expéditeur doit être validée dans le compte Mailjet.

Le lien dans l'e-mail ressemble à :

```text
http://localhost/mvc_student/reset-password?token=...
```

`localhost` vient de `APP_URL`. `mvc_student` vient de `APP_BASE_PATH`. Si l'un des deux est faux, corrige `.env` et redemande un lien : l'ancien message ne se met pas à jour tout seul.

## 8. Quand ça bloque

| Ce que tu vois | Quoi vérifier |
| --- | --- |
| Page blanche, Apache ne répond pas | Apache est démarré dans XAMPP. |
| Introuvable sur `localhost/mvc_student` | Le dossier est bien `C:\xampp\htdocs\mvc_student`. |
| La page s'affiche sans CSS, les liens vont vers `/login` ou vers un autre dossier | `APP_BASE_PATH` n'est pas le nom du dossier. |
| Erreur de connexion MySQL | MySQL est démarré. La base existe. `DB_NAME`, `DB_USER` et `DB_PASS` correspondent. |
| `Table 'users' doesn't exist` | Le SQL de l'étape 5 n'a pas été exécuté dans la bonne base. |
| `vendor/autoload.php` introuvable | Relance `composer install` dans le dossier du projet. |
| 404 seulement sur `/login` ou `/register` | `rewrite_module` est désactivé. Redémarre Apache après l'avoir coché. |
| `mail()` ne joint pas localhost:25 | Normal sans serveur SMTP. Mailjet reste l'autre envoi. |
| Mailjet refuse l'envoi | Clé, secret, et expéditeur validé chez Mailjet. |
| Le lien de l'e-mail ouvre le mauvais dossier | `APP_URL` et `APP_BASE_PATH`, puis un nouveau lien. |

## 9. Ensuite

Le fonctionnement du framework (route, contrôleur, modèle, vue, page protégée, API, test) est le cours : [docs/cours.md](docs/cours.md). Lis-le dans l'ordre après avoir ouvert le site une fois.
