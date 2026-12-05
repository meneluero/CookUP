<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Collab;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;

// Cały SQL dotyczący collabów. Odczyty idą z widoku collab_details (collab + autor + pętla).
final class CollabRepository extends Repository
{
    private const COLUMNS = 'id, loop_id, user_id, audio_path, message, status, author_name, loop_title, loop_owner_id, created_at';

    /**
     * Collaby pętli: wszystkie (dla autora pętli) albo tylko zaakceptowane (dla pozostałych).
     *
     * @return list<Collab>
     */
    public function findByLoop(int $loopId, bool $onlyAccepted): array
    {
        return $this->findWhere($onlyAccepted ? "loop_id = :id AND status = 'accepted'" : 'loop_id = :id', $loopId);
    }

    /**
     * @return list<Collab> collaby wysłane do pętli tego użytkownika
     */
    public function findIncoming(int $loopOwnerId): array
    {
        return $this->findWhere('loop_owner_id = :id', $loopOwnerId);
    }

    /**
     * @return list<Collab> collaby wysłane przez tego użytkownika
     */
    public function findSent(int $userId): array
    {
        return $this->findWhere('user_id = :id', $userId);
    }

    public function find(int $id): ?Collab
    {
        return $this->findWhere('id = :id', $id)[0] ?? null;
    }

    public function hasPending(int $loopId, int $userId): bool
    {
        $statement = $this->connection()->prepare(
            "SELECT 1 FROM collabs WHERE loop_id = :loop_id AND user_id = :user_id AND status = 'pending'"
        );
        $statement->execute(['loop_id' => $loopId, 'user_id' => $userId]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * @return list<string> pliki collabów pętli - kasujemy je z dysku razem z pętlą
     */
    public function findAudioPathsByLoop(int $loopId): array
    {
        $statement = $this->connection()->prepare('SELECT audio_path FROM collabs WHERE loop_id = :loop_id');
        $statement->execute(['loop_id' => $loopId]);

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    // indeks collabs_one_pending_idx może odrzucić drugi oczekujący collab tej samej osoby (PDOException)
    public function save(Collab $collab): void
    {
        if ($collab->getId() !== null) {
            throw new InvalidArgumentException('Collab is already saved.');
        }

        $statement = $this->connection()->prepare(
            'INSERT INTO collabs (loop_id, user_id, audio_path, message, status)
             VALUES (:loop_id, :user_id, :audio_path, :message, :status)
             RETURNING id'
        );
        $statement->execute([
            'loop_id' => $collab->getLoopId(),
            'user_id' => $collab->getUserId(),
            'audio_path' => $collab->getAudioPath(),
            'message' => $collab->getMessage(),
            'status' => $collab->getStatus(),
        ]);

        $collab->setId((int) $statement->fetchColumn());
    }

    // decyzja autora pętli. WHERE status = 'pending' sprawia, że przy dwóch kliknięciach naraz
    // zmieni się tylko raz; false = collab był już oceniony
    public function review(int $id, string $status): bool
    {
        if (!in_array($status, Collab::REVIEW_STATUSES, true)) {
            throw new InvalidArgumentException('Unknown review status: ' . $status);
        }

        $statement = $this->connection()->prepare(
            "UPDATE collabs SET status = :status WHERE id = :id AND status = 'pending'"
        );
        $statement->execute(['status' => $status, 'id' => $id]);

        return $statement->rowCount() === 1;
    }

    /**
     * @return list<Collab> od najnowszych
     */
    private function findWhere(string $condition, int $id): array
    {
        $statement = $this->connection()->prepare(
            'SELECT ' . self::COLUMNS . ' FROM collab_details WHERE ' . $condition . ' ORDER BY created_at DESC, id DESC'
        );
        $statement->execute(['id' => $id]);

        return array_map($this->mapRowToCollab(...), $statement->fetchAll());
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapRowToCollab(array $row): Collab
    {
        return new Collab(
            id: (int) $row['id'],
            loopId: (int) $row['loop_id'],
            userId: $row['user_id'] === null ? null : (int) $row['user_id'],
            audioPath: (string) $row['audio_path'],
            message: $row['message'] === null ? null : (string) $row['message'],
            status: (string) $row['status'],
            authorName: $row['author_name'] === null ? null : (string) $row['author_name'],
            loopTitle: (string) $row['loop_title'],
            loopOwnerId: (int) $row['loop_owner_id'],
            createdAt: new DateTimeImmutable((string) $row['created_at']),
        );
    }
}
