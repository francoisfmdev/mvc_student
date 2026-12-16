<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\PasswordResetMailer;
use App\Models\User;
use App\PasswordResetService;
use Core\Database;
use PDOException;
use PHPUnit\Framework\TestCase;

final class PasswordResetTest extends TestCase
{
    private string $email = '';

    protected function setUp(): void
    {
        parent::setUp();
        Database::reset();
        $this->email = 'reset-' . bin2hex(random_bytes(4)) . '@example.test';

        try {
            $pdo = Database::connection();
            $pdo->exec('
                CREATE TABLE IF NOT EXISTS `users` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `username` VARCHAR(100) NOT NULL UNIQUE,
                    `email` VARCHAR(190) NOT NULL UNIQUE,
                    `password_hash` VARCHAR(255) NOT NULL,
                    `reset_token_hash` CHAR(64) NULL UNIQUE,
                    `reset_token_expires_at` DATETIME NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ');
            $this->ensureColumn($pdo, 'reset_token_hash', 'CHAR(64) NULL UNIQUE');
            $this->ensureColumn($pdo, 'reset_token_expires_at', 'DATETIME NULL');
        } catch (PDOException $e) {
            $this->markTestSkipped('Base MySQL de test indisponible : ' . $e->getMessage());
        }
    }

    protected function tearDown(): void
    {
        if ($this->email !== '') {
            try {
                User::table()->where('email', '=', $this->email)->delete();
            } catch (PDOException) {
            }
        }
        Database::reset();
        parent::tearDown();
    }

    public function testRequestWithoutMailReturnsUrlAndResetChangesPassword(): void
    {
        User::insert([
            'username' => 'user-' . bin2hex(random_bytes(3)),
            'email' => $this->email,
            'password_hash' => password_hash('ancien-mot-de-passe', PASSWORD_DEFAULT),
        ]);

        $service = new PasswordResetService(new PasswordResetMailer('none'));
        $result = $service->request($this->email);

        $this->assertTrue($result['found']);
        $this->assertFalse($result['sent']);
        $this->assertIsString($result['reset_url']);

        $query = parse_url((string) $result['reset_url'], PHP_URL_QUERY);
        parse_str(is_string($query) ? $query : '', $params);
        $token = (string) ($params['token'] ?? '');
        $this->assertNotSame('', $token);

        $stored = User::findByEmail($this->email);
        $this->assertNotNull($stored);
        $this->assertSame(hash('sha256', $token), $stored['reset_token_hash']);
        $this->assertNotSame($token, $stored['reset_token_hash']);

        $this->assertTrue($service->reset($token, 'nouveau-mot-de-passe'));
        $this->assertFalse($service->reset($token, 'encore-un-autre'));

        $updated = User::findByEmail($this->email);
        $this->assertNotNull($updated);
        $this->assertTrue(password_verify('nouveau-mot-de-passe', (string) $updated['password_hash']));
        $this->assertNull($updated['reset_token_hash']);
    }

    public function testUnknownEmailDoesNotCreateALink(): void
    {
        $service = new PasswordResetService(new PasswordResetMailer('none'));
        $result = $service->request('absent-' . bin2hex(random_bytes(3)) . '@example.test');

        $this->assertFalse($result['found']);
        $this->assertNull($result['reset_url']);
    }

    private function ensureColumn(\PDO $pdo, string $column, string $definition): void
    {
        $stmt = $pdo->prepare('
            SELECT COUNT(*)
            FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = ?
              AND column_name = ?
        ');
        $stmt->execute(['users', $column]);
        if ((int) $stmt->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE `users` ADD COLUMN `' . $column . '` ' . $definition);
        }
    }
}
