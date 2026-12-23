<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use PDOException;

// Cały SQL dotyczący użytkowników. Dane wychodzą stąd jako encje User.
final class UserRepository extends Repository
{
    private const COLUMNS = 'id, name, email, password_hash, role, newsletter, language, created_at';

    // poniedziałek bieżącego tygodnia (strefa czasowa z PGTZ w docker-compose.yaml) - klucz w newsletter_sends
    private const CURRENT_WEEK = "date_trunc('week', CURRENT_DATE)::date";

    // kod SQLSTATE naruszenia unikalnego indeksu (tu: users_email_unique)
    private const UNIQUE_VIOLATION = '23505';

    public function find(int $id): ?User
    {
        $statement = $this->connection()->prepare(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToUser($row);
    }

    /**
     * @return list<User>
     */
    public function findAll(): array
    {
        $statement = $this->connection()->query(
            'SELECT ' . self::COLUMNS . ' FROM users ORDER BY created_at, id'
        );

        return array_map($this->mapRowToUser(...), $statement->fetchAll());
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->connection()->prepare(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1'
        );
        $statement->execute(['email' => $email]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToUser($row);
    }

    /**
     * Zwraca id nowego konta albo null, gdy e-mail jest już zajęty
     * (np. dwa równoległe żądania przeszły wcześniejsze sprawdzenie).
     */
    public function create(string $name, string $email, string $passwordHash, bool $newsletter, string $language): ?int
    {
        $statement = $this->connection()->prepare(
            'INSERT INTO users (name, email, password_hash, newsletter, language)
             VALUES (:name, :email, :password_hash, :newsletter, :language)
             RETURNING id'
        );
        $statement->bindValue('name', $name);
        $statement->bindValue('email', $email);
        $statement->bindValue('password_hash', $passwordHash);
        $statement->bindValue('newsletter', $newsletter, PDO::PARAM_BOOL);
        $statement->bindValue('language', $language);

        try {
            $statement->execute();
        } catch (PDOException $exception) {
            if ($exception->getCode() === self::UNIQUE_VIOLATION) {
                return null;
            }

            throw $exception;
        }

        return (int) $statement->fetchColumn();
    }

    public function updateRole(int $id, string $role): void
    {
        if (!in_array($role, User::ROLES, true)) {
            throw new InvalidArgumentException('Unknown role: ' . $role);
        }

        $statement = $this->connection()->prepare('UPDATE users SET role = :role WHERE id = :id');
        $statement->execute(['role' => $role, 'id' => $id]);
    }

    // dozwolone języki pilnuje CHECK w bazie (users_language_check)
    public function updateLanguage(int $id, string $language): void
    {
        $statement = $this->connection()->prepare('UPDATE users SET language = :language WHERE id = :id');
        $statement->execute(['language' => $language, 'id' => $id]);
    }

    public function updateNewsletter(int $id, bool $newsletter): void
    {
        $statement = $this->connection()->prepare('UPDATE users SET newsletter = :newsletter WHERE id = :id');
        $statement->bindValue('newsletter', $newsletter, PDO::PARAM_BOOL);
        $statement->bindValue('id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public function delete(int $id): void
    {
        $statement = $this->connection()->prepare('DELETE FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * Zapisani na newsletter, którzy w tym tygodniu jeszcze go nie dostali.
     *
     * @return list<User>
     */
    public function findNewsletterRecipients(): array
    {
        $statement = $this->connection()->query(
            'SELECT ' . self::COLUMNS . ' FROM users
             WHERE newsletter
               AND NOT EXISTS (
                   SELECT 1 FROM newsletter_sends
                   WHERE newsletter_sends.user_id = users.id AND newsletter_sends.week = ' . self::CURRENT_WEEK . '
               )
             ORDER BY id'
        );

        return array_map($this->mapRowToUser(...), $statement->fetchAll());
    }

    /**
     * Oznacza newsletter na ten tydzień jako wysłany. Zwraca false, gdy już był oznaczony
     * (np. dwa uruchomienia skryptu naraz) - wtedy nie wysyłamy drugi raz.
     * Wywołujemy w transakcji razem z wysyłką: błąd poczty cofa oznaczenie.
     */
    public function markNewsletterSent(int $userId): bool
    {
        $statement = $this->connection()->prepare(
            'INSERT INTO newsletter_sends (user_id, week) VALUES (:user_id, ' . self::CURRENT_WEEK . ')
             ON CONFLICT DO NOTHING'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->rowCount() === 1;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapRowToUser(array $row): User
    {
        return new User(
            id: (int) $row['id'],
            name: (string) $row['name'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            role: (string) $row['role'],
            newsletter: (bool) $row['newsletter'],
            language: (string) $row['language'],
            createdAt: new DateTimeImmutable((string) $row['created_at']),
        );
    }
}
