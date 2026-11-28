<?php

declare(strict_types=1);

namespace App\Controller;

use App\Data\LoopCatalog;
use App\Entity\Loop;
use App\Repository\FavoriteRepository;
use App\Repository\LoopRepository;

final class LoopController extends AppController
{
    public function __construct(
        private readonly LoopRepository $loopRepository,
        private readonly FavoriteRepository $favoriteRepository,
    ) {
    }

    // sama strona z filtrami - listę pętli pobiera public/js/loops.js z /api/loops
    public function index(): void
    {
        $this->render('loops', [
            'pageTitle' => 'Browse loops | CookUP+',
            'activeNav' => 'loops',
            'genres' => $this->loopRepository->findGenres(),
            'keys' => $this->loopRepository->findKeys(),
            'minBpm' => Loop::MIN_BPM,
            'maxBpm' => Loop::MAX_BPM,
            'isSignedIn' => $this->currentUserId() !== null,
            'messages' => $this->scriptMessages(),
            'scripts' => ['/js/loops.js'],
        ]);
    }

    public function show(int $id): void
    {
        $loop = $this->loopRepository->find($id);

        if ($loop === null) {
            $this->renderNotFound();
            return;
        }

        $userId = $this->currentUserId();

        $this->render('loop', [
            'pageTitle' => $loop->getTitle() . ' | CookUP+',
            'activeNav' => 'loops',
            'loop' => $loop,
            'isFavorite' => $userId !== null && in_array($id, $this->favoriteRepository->findLoopIds($userId), true),
            'stems' => LoopCatalog::stems(),
            'comments' => LoopCatalog::comments(),
            'messages' => $this->scriptMessages(),
            'scripts' => ['/js/loops.js'],
        ]);
    }

    // teksty dla public/js/loops.js - podaje je PHP, więc tłumaczenia zostaną po stronie serwera
    private function scriptMessages(): array
    {
        return [
            'loading' => 'Loading loops…',
            'empty' => 'No loops match these filters.',
            'count' => 'Loops found: {count}',
            'added' => 'Added to favorites.',
            'removed' => 'Removed from favorites.',
            'networkError' => 'Could not reach the server. Check your connection and try again.',
            'genericError' => 'Something went wrong. Please try again.',
        ];
    }
}
