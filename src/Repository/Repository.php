<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use PDO;
use Throwable;

// Bazowa klasa repozytoriów - wspólny dostęp do połączenia z bazą.
abstract class Repository
{
    public function __construct(private readonly Database $database)
    {
    }

    /**
     * Wszystko w $work wykonuje się w jednej transakcji: albo całość, albo nic.
     * Wyjątek (np. z wyzwalacza w bazie albo przy zapisie pliku) cofa zmiany i leci dalej.
     * Połączenie jest wspólne dla wszystkich repozytoriów, więc transakcja obejmuje je wszystkie.
     *
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        $connection = $this->connection();
        $connection->beginTransaction();

        try {
            $result = $work();
            $connection->commit();

            return $result;
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    // połączenie otwiera się dopiero przy pierwszym zapytaniu,
    // więc strony bez danych z bazy (np. logowanie) w ogóle się nie łączą
    protected function connection(): PDO
    {
        return $this->database->connect();
    }
}
