<?php

declare(strict_types=1);

namespace App\Mail;

use Core\Env;

/**
 * Deux envois possibles :
 * - mail : fonction native PHP mail()
 * - mailjet : API HTTP Mailjet
 * Le mode none ne sert qu'aux tests : il renvoie le lien sans rien envoyer.
 */
final class PasswordResetMailer
{
    public function __construct(
        private string $driver,
        private ?MailjetClient $mailjet = null,
        private ?PhpMailer $phpMail = null,
    ) {
    }

    /** Lit MAIL_DRIVER (.env). Défaut : mail, donc PHP mail() sans Mailjet. */
    public static function fromEnv(): self
    {
        $driver = strtolower(trim((string) Env::get('MAIL_DRIVER', 'mail')));
        if ($driver === '') {
            $driver = 'mail';
        }

        return self::forDriver($driver);
    }

    /**
     * Construit l'envoyeur demandé.
     * mail : PhpMailer (fonction mail()). mailjet : client HTTP. none : aucun envoi (tests).
     */
    public static function forDriver(string $driver): self
    {
        $driver = strtolower(trim($driver));
        if (!in_array($driver, ['mail', 'mailjet', 'none'], true)) {
            throw new \RuntimeException('La méthode d\'envoi doit être « mail » (PHP mail()) ou « mailjet ».');
        }

        if ($driver === 'none') {
            return new self('none');
        }

        $from = trim((string) Env::get('MAIL_FROM_EMAIL', ''));
        $name = trim((string) Env::get('MAIL_FROM_NAME', 'MVC pédagogique'));
        if ($name === '') {
            $name = 'MVC pédagogique';
        }

        // PHP mail() n'a pas besoin des clés Mailjet. Une adresse d'expéditeur suffit.
        if ($driver === 'mail') {
            if ($from === '') {
                $from = 'noreply@localhost';
            }

            return new self('mail', null, new PhpMailer($from, $name));
        }

        // Mailjet refuse l'envoi sans clé, secret et expéditeur validé chez eux.
        $key = trim((string) Env::get('MAILJET_API_KEY', ''));
        $secret = trim((string) Env::get('MAILJET_API_SECRET', ''));
        if ($key === '' || $secret === '' || $from === '') {
            throw new \RuntimeException('MAILJET_API_KEY, MAILJET_API_SECRET et MAIL_FROM_EMAIL sont requis pour Mailjet.');
        }

        return new self('mailjet', new MailjetClient($key, $secret, $from, $name));
    }

    /** « mail », « mailjet » ou « none ». */
    public function driver(): string
    {
        return $this->driver;
    }

    /**
     * null = e-mail envoyé. string = lien à afficher (mode none, tests).
     */
    public function deliver(string $email, string $username, string $resetUrl): ?string
    {
        if ($this->driver === 'none') {
            return $resetUrl;
        }

        // Un seul contenu : texte pour mail(), texte + HTML pour Mailjet.
        $subject = 'Réinitialisation de votre mot de passe';
        $text = "Bonjour {$username},\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure) :\n{$resetUrl}\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message.";
        $html = '<p>Bonjour ' . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>Pour choisir un nouveau mot de passe, utilisez ce lien (valable 1 heure) :</p>'
            . '<p><a href="' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '">Réinitialiser le mot de passe</a></p>'
            . '<p>Si vous n\'êtes pas à l\'origine de cette demande, ignorez ce message.</p>';

        // Même texte dans les deux cas. PHP mail() n'envoie que la version texte.
        if ($this->driver === 'mail') {
            if ($this->phpMail === null) {
                throw new \RuntimeException('Envoi PHP mail() absent.');
            }
            $this->phpMail->send($email, $username, $subject, $text);

            return null;
        }

        // Mailjet reçoit aussi le HTML. null signifie « e-mail parti », le lien n'est pas réaffiché.

        if ($this->mailjet === null) {
            throw new \RuntimeException('Client Mailjet absent.');
        }
        $this->mailjet->send($email, $username, $subject, $text, $html);

        return null;
    }
}
