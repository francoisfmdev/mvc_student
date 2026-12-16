<?php

declare(strict_types=1);

namespace App\Web\Controllers;

use App\DTO\ForgotPasswordDTO;
use App\DTO\LoginDTO;
use App\DTO\RegisterDTO;
use App\DTO\ResetPasswordDTO;
use App\Models\User;
use App\PasswordResetService;
use Core\Controller;
use Core\Env;
use Core\Request;
use Core\ValidationException;

/**
 * Pages HTML d'authentification.
 * Connexion, inscription, déconnexion, puis mot de passe oublié :
 * le lien part par PHP mail() ou par Mailjet, au choix du formulaire.
 */
final class AuthController extends Controller
{
    /** Accueil : invité ou compte déjà connecté. */
    public function home(Request $request): void
    {
        $this->view('home/index.twig');
    }

    /** Formulaire de connexion. Un visiteur déjà connecté retourne à l'accueil. */
    public function showLogin(Request $request): void
    {
        if ($this->auth->check()) {
            $this->redirect('/');
        }
        $this->view('auth/login.twig');
    }

    /**
     * Vérifie l'e-mail et le mot de passe, puis ouvre la session.
     * En cas d'échec, on réaffiche le formulaire avec le message et l'e-mail saisi.
     */
    public function login(Request $request): void
    {
        try {
            $input = LoginDTO::fromArray($request->all());
        } catch (ValidationException $e) {
            $this->session->flash('errors', $e->errors);
            $this->session->flash('old', $request->all());
            $this->redirect('/login');
        }

        if (!$this->auth->attempt($input->email, $input->password)) {
            $this->session->flash('error', 'Email ou mot de passe incorrect.');
            $this->session->flash('old', ['email' => $input->email]);
            $this->redirect('/login');
        }

        $this->session->flash('success', 'Vous êtes connecté.');
        $this->redirect('/');
    }

    /** Formulaire d'inscription. Un visiteur déjà connecté retourne à l'accueil. */
    public function showRegister(Request $request): void
    {
        if ($this->auth->check()) {
            $this->redirect('/');
        }
        $this->view('auth/register.twig');
    }

    /**
     * Crée le compte si l'e-mail et le nom sont libres, puis connecte l'utilisateur.
     * Le mot de passe n'est jamais stocké en clair : seulement son hash.
     */
    public function register(Request $request): void
    {
        try {
            $input = RegisterDTO::fromArray($request->all());
        } catch (ValidationException $e) {
            $this->session->flash('errors', $e->errors);
            $this->session->flash('old', $request->all());
            $this->redirect('/register');
        }

        $email = $this->normalizeEmail($input->email);
        if ($email === null) {
            $this->session->flash('errors', ['email' => 'Adresse e-mail invalide.']);
            $this->session->flash('old', $request->all());
            $this->redirect('/register');
        }

        if (strlen($input->password) < 8) {
            $this->session->flash('errors', ['password' => 'Le mot de passe doit contenir au moins 8 caractères.']);
            $this->session->flash('old', $request->all());
            $this->redirect('/register');
        }

        if (User::findByEmail($email) !== null) {
            $this->session->flash('error', 'Cet email est déjà utilisé.');
            $this->session->flash('old', $request->all());
            $this->redirect('/register');
        }

        $usernameExists = User::table()->where('username', '=', $input->username)->first();
        if ($usernameExists !== null) {
            $this->session->flash('error', "Ce nom d'utilisateur est déjà utilisé.");
            $this->session->flash('old', $request->all());
            $this->redirect('/register');
        }

        $id = User::insert([
            'username' => $input->username,
            'email' => $email,
            'password_hash' => password_hash($input->password, PASSWORD_DEFAULT),
        ]);

        $user = User::find($id);
        if ($user !== null) {
            $this->auth->login($user);
        }

        $this->session->flash('success', 'Compte créé, vous êtes connecté.');
        $this->redirect('/');
    }

    /** Ferme la session web et renvoie vers la connexion. */
    public function logout(Request $request): void
    {
        $this->auth->logout();
        $this->session->flash('success', 'Vous êtes déconnecté.');
        $this->redirect('/login');
    }

    /**
     * Formulaire « mot de passe oublié ».
     * mail_driver coche PHP mail() ou Mailjet selon MAIL_DRIVER dans le .env.
     */
    public function showForgot(Request $request): void
    {
        if ($this->auth->check()) {
            $this->redirect('/');
        }

        $driver = $this->defaultMailDriver();
        $this->view('auth/forgot.twig', ['mail_driver' => $driver]);
    }

    /**
     * Envoie le lien de réinitialisation.
     * Le bouton du formulaire choisit la méthode : « mail » (PHP mail()) ou « mailjet ».
     * Si un e-mail part, le message reste le même que le compte existe ou non.
     */
    public function sendResetLink(Request $request): void
    {
        try {
            $input = ForgotPasswordDTO::fromArray($request->all());
        } catch (ValidationException $e) {
            $this->session->flash('errors', $e->errors);
            $this->session->flash('old', $request->all());
            $this->redirect('/forgot-password');
        }

        $email = $this->normalizeEmail($input->email);
        if ($email === null) {
            $this->session->flash('errors', ['email' => 'Adresse e-mail invalide.']);
            $this->session->flash('old', ['email' => $input->email]);
            $this->redirect('/forgot-password');
        }

        try {
            $service = PasswordResetService::forDriver($this->chosenDriver($request->input('driver')));
            $result = $service->request($email);
        } catch (\RuntimeException $e) {
            $this->session->flash('error', $e->getMessage());
            $this->session->flash('old', ['email' => $email, 'driver' => (string) $request->input('driver', '')]);
            $this->redirect('/forgot-password');
        }

        // Les deux envois (mail et mailjet) confirment sans dire si l'adresse existe.
        if ($service->usesEmail()) {
            $via = $service->driver() === 'mailjet' ? 'Mailjet' : 'la fonction PHP mail()';
            $this->session->flash('success', "Si un compte existe pour cet e-mail, un message a été envoyé avec {$via}.");
            $this->redirect('/forgot-password');
        }

        if ($result['reset_url'] !== null) {
            $this->session->flash('success', 'Mode sans e-mail : le lien de réinitialisation est affiché ci-dessous (valable 1 heure).');
            $this->session->flash('reset_url', $result['reset_url']);
            $this->redirect('/forgot-password');
        }

        $this->session->flash('error', 'Aucun compte ne correspond à cet e-mail.');
        $this->session->flash('old', ['email' => $email]);
        $this->redirect('/forgot-password');
    }

    /** Formulaire du nouveau mot de passe. Le jeton arrive dans l'URL (?token=). */
    public function showReset(Request $request): void
    {
        $token = trim((string) $request->input('token', ''));
        $this->view('auth/reset.twig', ['token' => $token]);
    }

    /**
     * Remplace le mot de passe si le jeton est encore valable, puis renvoie à la connexion.
     * Un jeton déjà utilisé ou expiré oblige à redemander un lien.
     */
    public function resetPassword(Request $request): void
    {
        try {
            $input = ResetPasswordDTO::fromArray($request->all());
        } catch (ValidationException $e) {
            $this->session->flash('errors', $e->errors);
            $this->redirect('/reset-password');
        }

        $error = $this->passwordError($input->password, $input->password_confirmation);
        if ($error !== null) {
            $this->session->flash('error', $error);
            $this->redirect('/reset-password?token=' . urlencode($input->token));
        }

        try {
            $ok = PasswordResetService::fromEnv()->reset($input->token, $input->password);
        } catch (\RuntimeException $e) {
            $this->session->flash('error', $e->getMessage());
            $this->redirect('/reset-password?token=' . urlencode($input->token));
        }

        if (!$ok) {
            $this->session->flash('error', 'Lien invalide ou expiré. Demandez un nouveau lien.');
            $this->redirect('/forgot-password');
        }

        $this->session->flash('success', 'Mot de passe mis à jour. Vous pouvez vous connecter.');
        $this->redirect('/login');
    }

    /** Valeur cochée par défaut : MAIL_DRIVER du .env, sinon PHP mail(). */
    private function defaultMailDriver(): string
    {
        $driver = strtolower(trim((string) Env::get('MAIL_DRIVER', 'mail')));

        return in_array($driver, ['mail', 'mailjet'], true) ? $driver : 'mail';
    }

    /** N'accepte que les deux envois prévus : PHP mail() ou Mailjet. */
    private function chosenDriver(mixed $driver): string
    {
        $driver = strtolower(trim((string) $driver));
        if ($driver === '') {
            return $this->defaultMailDriver();
        }
        if (!in_array($driver, ['mail', 'mailjet'], true)) {
            throw new \RuntimeException('Choisissez PHP mail() ou Mailjet.');
        }

        return $driver;
    }

    /** Met l'e-mail en minuscules. null si le format n'est pas une adresse. */
    private function normalizeEmail(string $email): ?string
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return $email;
    }

    /** null si le mot de passe fait au moins 8 caractères et que la confirmation est identique. */
    private function passwordError(string $password, string $confirmation): ?string
    {
        if (strlen($password) < 8) {
            return 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $confirmation) {
            return 'La confirmation ne correspond pas au mot de passe.';
        }

        return null;
    }
}
