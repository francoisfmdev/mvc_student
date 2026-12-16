<?php

declare(strict_types=1);

namespace App\DTO;

use Core\DTO;

/** Demande de lien de réinitialisation (formulaire ou JSON). */
final class ForgotPasswordDTO extends DTO
{
    /** Adresse qui doit recevoir le lien. */
    public string $email;
}
