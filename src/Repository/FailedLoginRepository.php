<?php

declare(strict_types=1);

namespace App\Repository;

// Nieudane logowania (tabela failed_logins): e-mail, IP i czas, nigdy hasło.
final class FailedLoginRepository extends Repository
{
    public function record(string $email, string $ipAddress): void
    {
        $statement = $this->connection()->prepare(
            'INSERT INTO failed_logins (email, ip_address) VALUES (:email, :ip_address)'
        );
        $statement->execute(['email' => $email, 'ip_address' => $ipAddress]);
    }

    public function countRecent(string $email, int $minutes): int
    {
        $statement = $this->connection()->prepare(
            "SELECT count(*) FROM failed_logins
             WHERE email = :email AND attempted_at > CURRENT_TIMESTAMP - CAST(:minutes AS integer) * INTERVAL '1 minute'"
        );
        $statement->execute(['email' => $email, 'minutes' => $minutes]);

        return (int) $statement->fetchColumn();
    }
}
