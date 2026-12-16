<?php

declare(strict_types=1);

namespace App\Api\Controllers;

use App\DTO\ForgotPasswordDTO;
use App\DTO\LoginDTO;
use App\DTO\RegisterDTO;
use App\DTO\ResetPasswordDTO;
use App\DTO\UserDTO;
use App\Models\User;
use App\PasswordResetService;
use Core\ApiController;
use Core\Request;
use Core\ValidationException;

/**
 * Authentification JSON (/api).
 * Même règles que le web : hash du mot de passe, et lien oublié
 * envoyé par PHP mail() ou par Mailjet (champ driver).
 */
final class AuthController extends ApiController
{
    /**
     * Crée le compte et renvoie l'utilisateur plus un jeton Bearer (une seule fois en clair).
     */
    public function register(Request $request): void
    {
        try {
            $input = RegisterDTO::fromArray($request->all());
        } catch (ValidationException $e) {
            $this->json(['error' => 'Validation échouée', 'status' => 422, 'errors' => $e->errors], 422);

            return;
        }

        $email = strtolower(trim($input->email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['error' => 'Validation échouée', 'status' => 422, 'errors' => ['email' => 'Adresse e-mail invalide.']], 422);

            return;
        }

        if (strlen($input->password) < 8) {
            $this->json(['error' => 'Validation échouée', 'status' => 422, 'errors' => ['password' => 'Le mot de passe doit contenir au moins 8 caractères.']], 422);

            return;
        }

        if (User::findByEmail($email) !== null) {
            $this->error('Cet email est déjà utilisé.', 422);

            return;
        }

        $usernameExists = User::table()->where('username', '=', $input->username)->first();
        if ($usernameExists !== null) {
            $this->error("Ce nom d'utilisateur est déjà utilisé.", 422);

            return;
        }

        $id = User::insert([
            'username' => $input->username,
            'email' => $email,
            'password_hash' => password_hash($input->password, PASSWORD_DEFAULT),
        ]);
        $user = User::find($id);
        $token = $this->auth->issueToken($id);

        $this->json([
            'user' => UserDTO::fromArray($user),
            'token' => $token,
        ], 201);
    }

    /** Vérifie e-mail + mot de passe et renvoie un jeton Bearer. */
    public function login(Request $request): void
    {
        try {
            $input = LoginDTO::fromArray($request->all());
        } catch (ValidationException $e) {
            $this->json(['error' => 'Validation échouée', 'status' => 422, 'errors' => $e->errors], 422);

            return;
        }

        $row = User::findByEmail(strtolower(trim($input->email)));
        if ($row === null || !password_verify($input->password, (string) $row['password_hash'])) {
            $this->error('Email ou mot de passe incorrect.', 401);

            return;
        }

        $token = $this->auth->issueToken((int) $row['id']);

        $this->json([
            'user' => UserDTO::fromArray($row),
            'token' => $token,
        ]);
    }

    /**
     * Demande d'e-mail de réinitialisation.
     * driver vaut « mail » (PHP mail()) ou « mailjet ». Sans driver, on lit MAIL_DRIVER.
     * La réponse ne dit pas si l'adresse existe dès qu'un envoi est tenté.
     */
    public function forgotPassword(Request $request): void
    {
        try {
            $input = ForgotPasswordDTO::fromArray($request->all());
        } catch (ValidationException $e) {
            $this->json(['error' => 'Validation échouée', 'status' => 422, 'errors' => $e->errors], 422);

            return;
        }

        $email = strtolower(trim($input->email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['error' => 'Validation échouée', 'status' => 422, 'errors' => ['email' => 'Adresse e-mail invalide.']], 422);

            return;
        }

        $driver = strtolower(trim((string) $request->input('driver', '')));
        if ($driver !== '' && !in_array($driver, ['mail', 'mailjet'], true)) {
            $this->error('Choisissez PHP mail() ou Mailjet.', 422);

            return;
        }

        try {
            $service = $driver === ''
                ? PasswordResetService::fromEnv()
                : PasswordResetService::forDriver($driver);
            $result = $service->request($email);
        } catch (\RuntimeException $e) {
            $status = str_contains($e->getMessage(), 'doit être') ? 422 : 500;
            $this->error($e->getMessage(), $status);

            return;
        }

        // mail() et Mailjet : même forme de réponse, le champ driver indique la méthode.
        if ($service->usesEmail()) {
            $via = $service->driver() === 'mailjet' ? 'Mailjet' : 'la fonction PHP mail()';
            $this->json([
                'message' => "Si un compte existe pour cet e-mail, un message a été envoyé avec {$via}.",
                'driver' => $service->driver(),
            ]);

            return;
        }

        if ($result['reset_url'] === null) {
            $this->error('Aucun compte ne correspond à cet e-mail.', 404);

            return;
        }

        $this->json([
            'message' => 'Mode sans e-mail : utilisez reset_url pour choisir un nouveau mot de passe.',
            'reset_url' => $result['reset_url'],
        ]);
    }

    /**
     * Enregistre le nouveau mot de passe à partir du jeton reçu dans l'e-mail.
     * 422 si le jeton est inconnu, déjà utilisé ou expiré.
     */
    public function resetPassword(Request $request): void
    {
        try {
            $input = ResetPasswordDTO::fromArray($request->all());
        } catch (ValidationException $e) {
            $this->json(['error' => 'Validation échouée', 'status' => 422, 'errors' => $e->errors], 422);

            return;
        }

        if (strlen($input->password) < 8) {
            $this->json(['error' => 'Validation échouée', 'status' => 422, 'errors' => ['password' => 'Le mot de passe doit contenir au moins 8 caractères.']], 422);

            return;
        }

        if ($input->password !== $input->password_confirmation) {
            $this->json(['error' => 'Validation échouée', 'status' => 422, 'errors' => ['password_confirmation' => 'La confirmation ne correspond pas au mot de passe.']], 422);

            return;
        }

        try {
            $ok = PasswordResetService::fromEnv()->reset($input->token, $input->password);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage(), 500);

            return;
        }

        if (!$ok) {
            $this->error('Lien invalide ou expiré.', 422);

            return;
        }

        $this->json(['message' => 'Mot de passe mis à jour.']);
    }
}
