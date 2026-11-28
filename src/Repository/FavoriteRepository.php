<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

// Ulubione pętle użytkowników (tabela favorites: para user_id + loop_id).
final class FavoriteRepository extends Repository
{
    // true = nowy wpis, false = pętla już była w ulubionych (ON CONFLICT nic nie robi)
    public function add(int $userId, int $loopId): bool
    {
        $statement = $this->connection()->prepare(
            'INSERT INTO favorites (user_id, loop_id) VALUES (:user_id, :loop_id) ON CONFLICT DO NOTHING'
        );
        $statement->execute(['user_id' => $userId, 'loop_id' => $loopId]);

        return $statement->rowCount() === 1;
    }

    // false = tej pętli nie było w ulubionych
    public function remove(int $userId, int $loopId): bool
    {
        $statement = $this->connection()->prepare(
            'DELETE FROM favorites WHERE user_id = :user_id AND loop_id = :loop_id'
        );
        $statement->execute(['user_id' => $userId, 'loop_id' => $loopId]);

        return $statement->rowCount() === 1;
    }

    /**
     * @return list<int> id pętli w ulubionych użytkownika
     */
    public function findLoopIds(int $userId): array
    {
        $statement = $this->connection()->prepare('SELECT loop_id FROM favorites WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userId]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }
}
