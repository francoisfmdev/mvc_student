<?php

declare(strict_types=1);

namespace App\DTO;

use Core\DTO;

/** Nouveau mot de passe, avec le jeton reçu par e-mail ou affiché à l'écran. */
final class ResetPasswordDTO extends DTO
{
    /** Jeton en clair, celui qui figure dans le lien de l'e-mail. */
    public string $token;

    /** Nouveau mot de passe, hashé ensuite, jamais réaffiché. */
    public string $password;

    /** Doit être identique à password. */
    public string $password_confirmation;
}
