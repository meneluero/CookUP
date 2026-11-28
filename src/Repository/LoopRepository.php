<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Loop;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;

// Cały SQL dotyczący pętli. Dane wychodzą stąd jako encje Loop, nie tablice.
final class LoopRepository extends Repository
{
    // z nazwą tabeli, bo przy JOIN z favorites kolumna created_at byłaby niejednoznaczna
    private const COLUMNS = 'loops.id, loops.title, loops.producer, loops.genre, loops.bpm, loops.musical_key,
        loops.duration_seconds, loops.description, loops.created_at, loops.updated_at';

    // ?sort= z adresu -> ORDER BY; do SQL trafia tylko tekst z tej listy, nigdy wartość od użytkownika
    private const ORDER_BY = [
        'latest' => 'loops.created_at DESC, loops.id DESC',
        'bpm_asc' => 'loops.bpm ASC, loops.id ASC',
        'bpm_desc' => 'loops.bpm DESC, loops.id DESC',
        'title' => 'loops.title ASC, loops.id ASC',
    ];

    /**
     * @return list<Loop>
     */
    public function findAll(): array
    {
        // stałe zapytanie bez danych z zewnątrz - wystarczy query()
        $statement = $this->connection()->query(
            'SELECT ' . self::COLUMNS . ' FROM loops ORDER BY created_at DESC, id DESC'
        );

        return array_map($this->mapRowToLoop(...), $statement->fetchAll());
    }

    /**
     * Pętle według filtrów z adresu. Każda wartość od użytkownika idzie jako parametr (:nazwa),
     * więc nie da się nią zmienić zapytania (SQL injection).
     * $favoritesOfUserId - tylko ulubione tego użytkownika (JOIN z tabelą favorites).
     *
     * @return list<Loop>
     */
    public function findByFilter(LoopFilter $filter, ?int $favoritesOfUserId = null): array
    {
        $join = '';
        $conditions = [];
        $parameters = [];

        if ($favoritesOfUserId !== null) {
            $join = ' JOIN favorites ON favorites.loop_id = loops.id AND favorites.user_id = :user_id';
            $parameters['user_id'] = $favoritesOfUserId;
        }

        if ($filter->genre !== null) {
            $conditions[] = 'loops.genre = :genre';
            $parameters['genre'] = $filter->genre;
        }

        if ($filter->bpmMin !== null) {
            $conditions[] = 'loops.bpm >= :bpm_min';
            $parameters['bpm_min'] = $filter->bpmMin;
        }

        if ($filter->bpmMax !== null) {
            $conditions[] = 'loops.bpm <= :bpm_max';
            $parameters['bpm_max'] = $filter->bpmMax;
        }

        if ($filter->key !== null) {
            $conditions[] = 'loops.musical_key = :musical_key';
            $parameters['musical_key'] = $filter->key;
        }

        if ($filter->search !== null) {
            // % i _ wpisane w wyszukiwarkę traktujemy dosłownie, a nie jako symbole wieloznaczne LIKE
            $pattern = '%' . addcslashes($filter->search, '%_\\') . '%';
            $conditions[] = '(loops.title ILIKE :search_title OR loops.producer ILIKE :search_producer)';
            $parameters['search_title'] = $pattern;
            $parameters['search_producer'] = $pattern;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $statement = $this->connection()->prepare(
            'SELECT ' . self::COLUMNS . ' FROM loops' . $join . $where
            . ' ORDER BY ' . self::ORDER_BY[$filter->sort]
        );
        $statement->execute($parameters);

        return array_map($this->mapRowToLoop(...), $statement->fetchAll());
    }

    /**
     * Gatunki, które mają jakieś pętle - opcje filtra na stronie /loops.
     *
     * @return list<string>
     */
    public function findGenres(): array
    {
        return $this->connection()->query('SELECT DISTINCT genre FROM loops ORDER BY genre')->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @return list<string>
     */
    public function findKeys(): array
    {
        return $this->connection()->query('SELECT DISTINCT musical_key FROM loops ORDER BY musical_key')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function find(int $id): ?Loop
    {
        $statement = $this->connection()->prepare(
            'SELECT ' . self::COLUMNS . ' FROM loops WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToLoop($row);
    }

    public function save(Loop $loop): void
    {
        if ($loop->getId() !== null) {
            throw new InvalidArgumentException('Loop is already saved - use update().');
        }

        $statement = $this->connection()->prepare(
            'INSERT INTO loops (title, producer, genre, bpm, musical_key, duration_seconds, description)
             VALUES (:title, :producer, :genre, :bpm, :musical_key, :duration_seconds, :description)
             RETURNING id'
        );
        $statement->execute($this->toParameters($loop));

        $loop->setId((int) $statement->fetchColumn());
    }

    public function update(Loop $loop): void
    {
        if ($loop->getId() === null) {
            throw new InvalidArgumentException('Cannot update a loop without an id.');
        }

        $statement = $this->connection()->prepare(
            'UPDATE loops
             SET title = :title,
                 producer = :producer,
                 genre = :genre,
                 bpm = :bpm,
                 musical_key = :musical_key,
                 duration_seconds = :duration_seconds,
                 description = :description,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $statement->execute(['id' => $loop->getId()] + $this->toParameters($loop));
    }

    public function delete(int $id): void
    {
        $statement = $this->connection()->prepare('DELETE FROM loops WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * @return array<string, int|string|null>
     */
    private function toParameters(Loop $loop): array
    {
        return [
            'title' => $loop->getTitle(),
            'producer' => $loop->getProducer(),
            'genre' => $loop->getGenre(),
            'bpm' => $loop->getBpm(),
            'musical_key' => $loop->getMusicalKey(),
            'duration_seconds' => $loop->getDurationSeconds(),
            'description' => $loop->getDescription(),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapRowToLoop(array $row): Loop
    {
        return new Loop(
            id: (int) $row['id'],
            title: (string) $row['title'],
            producer: (string) $row['producer'],
            genre: (string) $row['genre'],
            bpm: (int) $row['bpm'],
            musicalKey: (string) $row['musical_key'],
            durationSeconds: (int) $row['duration_seconds'],
            description: $row['description'] === null ? null : (string) $row['description'],
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            updatedAt: new DateTimeImmutable((string) $row['updated_at']),
        );
    }
}
