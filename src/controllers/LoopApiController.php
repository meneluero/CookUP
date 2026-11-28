<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Loop;
use App\Repository\FavoriteRepository;
use App\Repository\LoopFilter;
use App\Repository\LoopRepository;
use App\Repository\UserRepository;
use InvalidArgumentException;

// API pętli dla public/js/loops.js: lista z filtrami (GET) i ulubione (POST / DELETE).
final class LoopApiController extends ApiController
{
    public function __construct(
        private readonly LoopRepository $loopRepository,
        private readonly FavoriteRepository $favoriteRepository,
        private readonly UserRepository $userRepository,
    ) {
    }

    // GET /api/loops?genre=&bpm_min=&bpm_max=&key=&q=&sort=&favorites=1 - dostępne też dla gościa
    public function index(): never
    {
        try {
            $filter = LoopFilter::fromQuery($_GET);
        } catch (InvalidArgumentException $exception) {
            $this->json(['error' => $exception->getMessage()], 400);
        }

        // "tylko ulubione" wymaga logowania (gość dostaje 401), a serduszka zalogowanego widać zawsze
        $userId = $filter->favoritesOnly
            ? $this->requireUser($this->userRepository)->getId()
            : $this->currentUserId();

        $loops = $this->loopRepository->findByFilter($filter, $filter->favoritesOnly ? $userId : null);
        $favoriteIds = $userId === null ? [] : $this->favoriteRepository->findLoopIds($userId);

        $this->json([
            'data' => array_map(
                static fn (Loop $loop): array => $loop->jsonSerialize() + [
                    'isFavorite' => in_array($loop->getId(), $favoriteIds, true),
                ],
                $loops,
            ),
        ]);
    }

    // POST /api/loops/{id}/favorite - 201 gdy dodano, 200 gdy pętla już była w ulubionych
    public function addFavorite(int $id): never
    {
        $user = $this->requireUser($this->userRepository);
        $this->requireCsrfToken();

        if ($this->loopRepository->find($id) === null) {
            $this->json(['error' => 'This loop does not exist.'], 404);
        }

        $isNew = $this->favoriteRepository->add($user->getId(), $id);

        $this->json(['data' => ['loopId' => $id, 'isFavorite' => true]], $isNew ? 201 : 200);
    }

    // DELETE /api/loops/{id}/favorite - 204 bez treści
    public function removeFavorite(int $id): never
    {
        $user = $this->requireUser($this->userRepository);
        $this->requireCsrfToken();

        if (!$this->favoriteRepository->remove($user->getId(), $id)) {
            $this->json(['error' => 'This loop is not in your favorites.'], 404);
        }

        $this->noContent();
    }
}
