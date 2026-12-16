<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * Envoi avec la fonction native PHP mail(), sans Mailjet.
 * Sous XAMPP, mail() parle au SMTP indiqué dans php.ini (SMTP / smtp_port).
 * Le transport est remplaçable en test pour ne pas ouvrir de socket.
 */
final class PhpMailer
{
    /**
     * @param null|\Closure(string, string, string, string): void $transport
     */
    public function __construct(
        private string $fromEmail,
        private string $fromName,
        private ?\Closure $transport = null,
    ) {
    }

    /**
     * Envoie le texte avec mail().
     * Le sujet et le nom d'expéditeur sont encodés en UTF-8 (accents du français).
     * $transport, s'il est fourni, remplace mail() pendant les tests.
     */
    public function send(string $toEmail, string $toName, string $subject, string $text): void
    {
        $this->assertHeaderSafe($toEmail, 'destinataire');
        $this->assertHeaderSafe($this->fromEmail, 'expéditeur');

        // En-tête MIME : le sujet accentué ne doit pas casser le SMTP.
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = implode("\r\n", [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . $this->formatFrom(),
        ]);

        if ($this->transport !== null) {
            ($this->transport)($toEmail, $encodedSubject, $text, $headers);

            return;
        }

        // XAMPP : mail() utilise SMTP et smtp_port de php.ini. On échoue vite si rien n'écoute.
        $this->assertSmtpReachable();
        ini_set('sendmail_from', $this->fromEmail);

        $sent = $this->withoutWarnings(fn () => mail($toEmail, $encodedSubject, $text, $headers));
        if ($sent !== true) {
            throw new \RuntimeException('La fonction PHP mail() n\'a pas envoyé le message.');
        }
    }

    /** From: Nom encodé <adresse>. Les guillemets et retours ligne sont retirés du nom. */
    private function formatFrom(): string
    {
        $name = str_replace(['"', "\r", "\n"], '', $this->fromName);
        $encoded = '=?UTF-8?B?' . base64_encode($name) . '?=';

        return $encoded . ' <' . $this->fromEmail . '>';
    }

    /** Refuse une adresse vide ou contenant un retour ligne (injection d'en-têtes). */
    private function assertHeaderSafe(string $value, string $label): void
    {
        if ($value === '' || preg_match('/[\r\n]/', $value) === 1) {
            throw new \RuntimeException("Adresse {$label} invalide pour PHP mail().");
        }
    }

    /**
     * Ouvre le SMTP de php.ini deux secondes.
     * Sans ça, mail() peut bloquer longtemps quand localhost:25 ne répond pas.
     */
    private function assertSmtpReachable(): void
    {
        $host = trim((string) ini_get('SMTP'));
        $port = (int) ini_get('smtp_port');
        if ($host === '') {
            $host = 'localhost';
        }
        if ($port <= 0) {
            $port = 25;
        }

        $socket = $this->withoutWarnings(function () use ($host, $port) {
            $errno = 0;
            $errstr = '';

            return fsockopen($host, $port, $errno, $errstr, 2.0);
        });
        if ($socket === false) {
            throw new \RuntimeException(
                "PHP mail() ne joint pas le SMTP {$host}:{$port}. "
                . 'Dans C:\\xampp\\php\\php.ini, SMTP et smtp_port doivent pointer vers un serveur qui accepte le courrier.'
            );
        }

        fclose($socket);
    }

    /**
     * Le front convertit les warnings PHP en exceptions. On les absorbe ici
     * pour renvoyer une erreur métier à la place d'une page 500.
     */
    private function withoutWarnings(callable $callback): mixed
    {
        set_error_handler(static fn (): bool => true);
        try {
            return $callback();
        } finally {
            restore_error_handler();
        }
    }
}
