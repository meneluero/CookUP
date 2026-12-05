<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Collab;
use App\Repository\CollabRepository;
use App\Repository\UserRepository;

// Decyzja autora pętli o collabie - wywołuje ją public/js/loops.js (Fetch, bez przeładowania strony).
final class CollabApiController extends ApiController
{
    public function __construct(
        private readonly CollabRepository $collabRepository,
        private readonly UserRepository $userRepository,
    ) {
    }

    // PATCH /api/collabs/{id} z {"status": "accepted"} albo {"status": "rejected"}
    public function review(int $id): never
    {
        $user = $this->requireUser($this->userRepository);
        $this->requireCsrfToken();

        $collab = $this->collabRepository->find($id);

        if ($collab === null) {
            $this->json(['error' => 'This collab does not exist.'], 404);
        }

        // oceniać może tylko autor pętli - sprawdza serwer, ukryte przyciski to za mało
        if ($collab->getLoopOwnerId() !== $user->getId()) {
            $this->forbidden('Only the author of the loop can review its collabs.');
        }

        $status = $this->jsonBody()['status'] ?? null;

        if (!in_array($status, Collab::REVIEW_STATUSES, true)) {
            $this->json(['error' => 'Status must be "accepted" or "rejected".'], 422);
        }

        if (!$this->collabRepository->review($id, $status)) {
            $this->json(['error' => 'This collab was already reviewed.'], 422);
        }

        $this->json(['data' => ['id' => $id, 'status' => $status]]);
    }
}
