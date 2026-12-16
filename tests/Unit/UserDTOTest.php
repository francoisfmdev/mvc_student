<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTO\UserDTO;
use PHPUnit\Framework\TestCase;

final class UserDTOTest extends TestCase
{
    public function testUserDtoHidesSecrets(): void
    {
        $dto = UserDTO::fromArray([
            'id' => 1,
            'username' => 'fmdev',
            'email' => 'fmdeveloppeur@gmail.com',
            'password_hash' => 'secret',
            'reset_token_hash' => 'secret-token',
        ]);

        $this->assertSame([
            'id' => 1,
            'username' => 'fmdev',
            'email' => 'fmdeveloppeur@gmail.com',
        ], $dto->toArray());
    }
}
