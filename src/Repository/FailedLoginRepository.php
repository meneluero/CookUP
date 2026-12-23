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

    // sprzątanie (scripts/clean-failed-logins.php); zwraca liczbę usuniętych wpisów
    public function deleteOlderThan(int $days): int
    {
        $statement = $this->connection()->prepare(
            "DELETE FROM failed_logins WHERE attempted_at < CURRENT_TIMESTAMP - CAST(:days AS integer) * INTERVAL '1 day'"
        );
        $statement->execute(['days' => $days]);

        return $statement->rowCount();
    }
}
