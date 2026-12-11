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
    // czytamy z widoku loop_details (pętla + nazwa autora); alias "loops", więc reszta SQL się nie zmienia
    private const SOURCE = 'loop_details AS loops';

    // z nazwą tabeli, bo przy JOIN z favorites kolumna created_at byłaby niejednoznaczna
    private const COLUMNS = 'loops.id, loops.user_id, loops.title, loops.genre, loops.bpm, loops.musical_key,
        loops.audio_path, loops.cover_path, loops.description, loops.producer, loops.created_at, loops.updated_at';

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
            'SELECT ' . self::COLUMNS . ' FROM ' . self::SOURCE . ' ORDER BY loops.created_at DESC, loops.id DESC'
        );

        return array_map($this->mapRowToLoop(...), $statement->fetchAll());
    }

    /**
     * @return list<Loop> najnowsze pętle (strona główna)
     */
    public function findLatest(int $limit): array
    {
        $statement = $this->connection()->prepare(
            'SELECT ' . self::COLUMNS . ' FROM ' . self::SOURCE . ' ORDER BY loops.created_at DESC, loops.id DESC LIMIT :limit'
        );
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return array_map($this->mapRowToLoop(...), $statement->fetchAll());
    }

    /**
     * @return list<Loop> pętle dodane w ostatnich $days dniach, od najnowszych (newsletter)
     */
    public function findAddedInLastDays(int $days, int $limit): array
    {
        $statement = $this->connection()->prepare(
            'SELECT ' . self::COLUMNS . ' FROM ' . self::SOURCE
            . " WHERE loops.created_at >= CURRENT_TIMESTAMP - INTERVAL '1 day' * :days"
            . ' ORDER BY loops.created_at DESC, loops.id DESC LIMIT :limit'
        );
        $statement->bindValue('days', $days, PDO::PARAM_INT);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return array_map($this->mapRowToLoop(...), $statement->fetchAll());
    }

    /**
     * @return list<Loop> pętle jednego autora, od najnowszych
     */
    public function findByUser(int $userId): array
    {
        $statement = $this->connection()->prepare(
            'SELECT ' . self::COLUMNS . ' FROM ' . self::SOURCE
            . ' WHERE loops.user_id = :user_id ORDER BY loops.created_at DESC, loops.id DESC'
        );
        $statement->execute(['user_id' => $userId]);

        return array_map($this->mapRowToLoop(...), $statement->fetchAll());
    }

    // liczy funkcja w bazie (user_loop_count) - ta sama, której używa wyzwalacz limitu Startera
    public function countByUser(int $userId): int
    {
        $statement = $this->connection()->prepare('SELECT user_loop_count(:user_id)');
        $statement->execute(['user_id' => $userId]);

        return (int) $statement->fetchColumn();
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
            'SELECT ' . self::COLUMNS . ' FROM ' . self::SOURCE . $join . $where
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
            'SELECT ' . self::COLUMNS . ' FROM ' . self::SOURCE . ' WHERE loops.id = :id'
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToLoop($row);
    }

    // wyzwalacz loops_starter_limit może odrzucić INSERT (6. pętla Startera) - wtedy leci PDOException
    public function save(Loop $loop): void
    {
        if ($loop->getId() !== null) {
            throw new InvalidArgumentException('Loop is already saved.');
        }

        $statement = $this->connection()->prepare(
            'INSERT INTO loops (user_id, title, genre, bpm, musical_key, audio_path, cover_path, description)
             VALUES (:user_id, :title, :genre, :bpm, :musical_key, :audio_path, :cover_path, :description)
             RETURNING id'
        );
        $statement->execute([
            'user_id' => $loop->getUserId(),
            'title' => $loop->getTitle(),
            'genre' => $loop->getGenre(),
            'bpm' => $loop->getBpm(),
            'musical_key' => $loop->getMusicalKey(),
            'audio_path' => $loop->getAudioPath(),
            'cover_path' => $loop->getCoverPath(),
            'description' => $loop->getDescription(),
        ]);

        $loop->setId((int) $statement->fetchColumn());
    }

    public function delete(int $id): void
    {
        $statement = $this->connection()->prepare('DELETE FROM loops WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapRowToLoop(array $row): Loop
    {
        return new Loop(
            id: (int) $row['id'],
            userId: (int) $row['user_id'],
            title: (string) $row['title'],
            genre: (string) $row['genre'],
            bpm: (int) $row['bpm'],
            musicalKey: (string) $row['musical_key'],
            audioPath: (string) $row['audio_path'],
            coverPath: (string) $row['cover_path'],
            description: $row['description'] === null ? null : (string) $row['description'],
            producer: (string) $row['producer'],
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            updatedAt: new DateTimeImmutable((string) $row['updated_at']),
        );
    }
}
