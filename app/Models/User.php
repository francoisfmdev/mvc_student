<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Compte utilisateur (authentification).
 * Ne jamais envoyer password_hash ni le jeton de réinitialisation à Twig ou en JSON.
 */
final class User extends Model
{
    protected static string $table = 'users';

    /**
     * Ligne users pour cette adresse, ou null.
     * Sert à l'inscription (doublon) et au mot de passe oublié.
     *
     * @return array<string, mixed>|null
     */
    public static function findByEmail(string $email): ?array
    {
        return self::table()->where('email', '=', $email)->first();
    }
}
