<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Mail\MailjetClient;
use App\Mail\PasswordResetMailer;
use App\Mail\PhpMailer;
use PHPUnit\Framework\TestCase;

final class PasswordResetMailerTest extends TestCase
{
    public function testNoneDriverReturnsTheLinkAndDoesNotSend(): void
    {
        $mailer = new PasswordResetMailer('none');

        $link = $mailer->deliver('ada@example.test', 'Ada', 'http://localhost/reset-password?token=abc');

        $this->assertSame('none', $mailer->driver());
        $this->assertSame('http://localhost/reset-password?token=abc', $link);
    }

    public function testMailjetDriverSendsAndHidesTheLink(): void
    {
        $captured = null;
        $client = new MailjetClient(
            'key',
            'secret',
            'noreply@example.test',
            'MVC',
            function (array $payload, string $key, string $secret) use (&$captured): void {
                $captured = ['payload' => $payload, 'key' => $key, 'secret' => $secret];
            }
        );
        $mailer = new PasswordResetMailer('mailjet', $client);

        $link = $mailer->deliver('ada@example.test', 'Ada', 'http://localhost/reset-password?token=abc');

        $this->assertNull($link);
        $this->assertSame('mailjet', $mailer->driver());
        $this->assertIsArray($captured);
        $this->assertSame('key', $captured['key']);
        $this->assertSame('secret', $captured['secret']);
        $this->assertSame('ada@example.test', $captured['payload']['Messages'][0]['To'][0]['Email']);
        $this->assertSame('noreply@example.test', $captured['payload']['Messages'][0]['From']['Email']);
        $this->assertStringContainsString('token=abc', $captured['payload']['Messages'][0]['TextPart']);
    }

    public function testPhpMailDriverSendsWithoutMailjet(): void
    {
        $captured = null;
        $phpMail = new PhpMailer(
            'noreply@localhost',
            'MVC',
            function (string $to, string $subject, string $text, string $headers) use (&$captured): void {
                $captured = compact('to', 'subject', 'text', 'headers');
            }
        );
        $mailer = new PasswordResetMailer('mail', null, $phpMail);

        $link = $mailer->deliver('ada@example.test', 'Ada', 'http://localhost/monapp/reset-password?token=abc');

        $this->assertNull($link);
        $this->assertSame('mail', $mailer->driver());
        $this->assertIsArray($captured);
        $this->assertSame('ada@example.test', $captured['to']);
        $this->assertStringContainsString('token=abc', $captured['text']);
        $this->assertStringContainsString('noreply@localhost', $captured['headers']);
        $this->assertStringContainsString('Content-Type: text/plain; charset=UTF-8', $captured['headers']);
    }
}
