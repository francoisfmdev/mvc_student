<?php

declare(strict_types=1);

namespace App;

use App\Mail\PasswordResetMailer;
use App\Models\User;
use Core\Env;

/**
 * Jeton de réinitialisation stocké hashé sur users (jamais en clair).
 * L'envoi est fait par PHP mail() ou par Mailjet.
 */
final class PasswordResetService
{
    public function __construct(private PasswordResetMailer $mailer)
    {
    }

    /** Service branché sur MAIL_DRIVER. */
    public static function fromEnv(): self
    {
        return new self(PasswordResetMailer::fromEnv());
    }

    /** Service forcé sur « mail » ou « mailjet » (choix du formulaire ou du JSON). */
    public static function forDriver(string $driver): self
    {
        return new self(PasswordResetMailer::forDriver($driver));
    }

    /** Méthode d'envoi réellement utilisée. */
    public function driver(): string
    {
        return $this->mailer->driver();
    }

    /** true dès qu'un e-mail est envoyé (mail ou mailjet). false seulement en mode test « none ». */
    public function usesEmail(): bool
    {
        return $this->mailer->driver() !== 'none';
    }

    /**
     * @return array{found: bool, sent: bool, reset_url: string|null}
     */
    /**
     * Crée un jeton (1 heure), n'enregistre que son hash SHA-256, puis envoie le lien.
     * Si l'e-mail est inconnu, aucun jeton et aucun envoi.
     */
    public function request(string $email): array
    {
        $user = User::findByEmail($email);
        if ($user === null) {
            return ['found' => false, 'sent' => false, 'reset_url' => null];
        }

        // 32 octets aléatoires : le clair part dans l'e-mail, la base ne garde que le hash.
        $plain = bin2hex(random_bytes(32));
        User::update((int) $user['id'], [
            'reset_token_hash' => hash('sha256', $plain),
            'reset_token_expires_at' => date('Y-m-d H:i:s', time() + 3600),
        ]);

        $url = $this->resetUrl($plain);
        $displayed = $this->mailer->deliver($email, (string) $user['username'], $url);

        return [
            'found' => true,
            'sent' => $displayed === null,
            'reset_url' => $displayed,
        ];
    }

    /**
     * Retrouve l'utilisateur par le hash du jeton, change le mot de passe, efface le jeton.
     * false si le jeton est vide, inconnu ou expiré.
     */
    public function reset(string $plainToken, string $password): bool
    {
        $plainToken = trim($plainToken);
        if ($plainToken === '') {
            return false;
        }

        $user = User::table()->where('reset_token_hash', '=', hash('sha256', $plainToken))->first();
        if ($user === null || !$this->tokenIsValid($user)) {
            return false;
        }

        User::update((int) $user['id'], [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'reset_token_hash' => null,
            'reset_token_expires_at' => null,
        ]);

        return true;
    }

    /**
     * @param array<string, mixed> $user
     */
    /** Le jeton n'est valable que jusqu'à reset_token_expires_at. */
    private function tokenIsValid(array $user): bool
    {
        $expires = $user['reset_token_expires_at'] ?? null;
        if (!is_string($expires) || $expires === '') {
            return false;
        }

        $timestamp = strtotime($expires);

        return $timestamp !== false && $timestamp >= time();
    }

    /**
     * Lien absolu mis dans l'e-mail : APP_URL + APP_BASE_PATH + /reset-password?token=
     * Sous XAMPP, APP_URL=http://localhost et APP_BASE_PATH=/monapp.
     */
    private function resetUrl(string $plainToken): string
    {
        $path = Env::basePath() . '/reset-password?token=' . urlencode($plainToken);
        $origin = rtrim((string) Env::get('APP_URL', ''), '/');
        if ($origin === '') {
            return $path;
        }

        return $origin . $path;
    }
}
