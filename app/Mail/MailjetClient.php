<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * Envoi HTTP vers l'API Mailjet v3.1 (pas de SDK).
 * Le transport est remplaçable en test pour ne pas appeler le réseau.
 */
final class MailjetClient
{
    /**
     * @param null|\Closure(array<string, mixed>, string, string): void $transport
     */
    public function __construct(
        private string $apiKey,
        private string $apiSecret,
        private string $fromEmail,
        private string $fromName,
        private ?\Closure $transport = null,
    ) {
    }

    /**
     * POST https://api.mailjet.com/v3.1/send.
     * L'authentification est HTTP Basic : clé API puis secret.
     * $transport remplace cURL dans les tests.
     */
    public function send(string $toEmail, string $toName, string $subject, string $text, string $html): void
    {
        $payload = self::payload($this->fromEmail, $this->fromName, $toEmail, $toName, $subject, $text, $html);

        if ($this->transport !== null) {
            ($this->transport)($payload, $this->apiKey, $this->apiSecret);

            return;
        }

        $this->post($payload);
    }

    /**
     * Corps JSON attendu par POST https://api.mailjet.com/v3.1/send.
     *
     * @return array{Messages: list<array<string, mixed>>}
     */
    public static function payload(
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $text,
        string $html,
    ): array {
        return [
            'Messages' => [[
                'From' => ['Email' => $fromEmail, 'Name' => $fromName],
                'To' => [['Email' => $toEmail, 'Name' => $toName]],
                'Subject' => $subject,
                'TextPart' => $text,
                'HTMLPart' => $html,
            ]],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    /** Appel cURL. Une réponse hors 2xx devient une exception lisible par le contrôleur. */
    private function post(array $payload): void
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('L\'extension PHP cURL est requise pour Mailjet.');
        }

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Impossible de préparer le message Mailjet.');
        }

        $ch = curl_init('https://api.mailjet.com/v3.1/send');
        if ($ch === false) {
            throw new \RuntimeException('Impossible d\'ouvrir une connexion vers Mailjet.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_USERPWD => $this->apiKey . ':' . $this->apiSecret,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_TIMEOUT => 15,
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false || $status < 200 || $status >= 300) {
            $detail = $error !== '' ? $error : 'réponse HTTP ' . $status;
            throw new \RuntimeException('Envoi Mailjet impossible : ' . $detail);
        }
    }
}
