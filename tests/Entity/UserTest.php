<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\User;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    #[DataProvider('roles')]
    public function testRecognisesRoles(string $role, bool $isStarter, bool $isAdmin): void
    {
        $user = self::user($role);

        self::assertSame($role, $user->getRole());
        self::assertSame($isStarter, $user->isStarter());
        self::assertSame($isAdmin, $user->isAdmin());
    }

    /**
     * @return array<string, array{string, bool, bool}>
     */
    public static function roles(): array
    {
        return [
            'Starter' => [User::ROLE_STARTER, true, false],
            'Pro' => [User::ROLE_PRO, false, false],
            'Admin' => [User::ROLE_ADMIN, false, true],
        ];
    }

    public function testRejectsUnknownRole(): void
    {
        $this->expectException(InvalidArgumentException::class);

        self::user('superadmin');
    }

    private static function user(string $role): User
    {
        return new User(1, 'Demo', 'demo@cookup.test', 'hash', $role, false, 'pl', new DateTimeImmutable());
    }
}
