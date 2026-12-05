<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\CollabRepository;
use App\Repository\LoopRepository;
use App\Repository\UserRepository;

final class ProfileController extends AppController
{
    public function __construct(
        private readonly LoopRepository $loopRepository,
        private readonly UserRepository $userRepository,
        private readonly CollabRepository $collabRepository,
    ) {
    }

    public function index(): void
    {
        $user = $this->requireUser($this->userRepository);
        $loops = $this->loopRepository->findByUser($user->getId());

        $this->render('profile', [
            'pageTitle' => $user->getName() . ' | CookUP+',
            'activeNav' => 'profile',
            'user' => $user,
            'stats' => [
                ['label' => 'Total plays', 'value' => '1.42M', 'note' => 'Across 42 DSP aggregators'],
                ['label' => 'Stem downloads', 'value' => '48.2K', 'note' => 'Direct multi-track access'],
                ['label' => 'Active loop vaults', 'value' => '24', 'note' => 'Published & synchronized'],
                ['label' => 'Royalty clear rate', 'value' => '99.4%', 'note' => '100% sync ready'],
            ],
            'loops' => $loops,
            // limit pętli pokazujemy tylko Starterowi (Pro i Admin nie mają limitu)
            'loopLimit' => $user->isStarter() ? User::STARTER_LOOP_LIMIT : null,
            // ekran "Collab - przychodzące i wysłane" z README
            'incomingCollabs' => $this->collabRepository->findIncoming($user->getId()),
            'sentCollabs' => $this->collabRepository->findSent($user->getId()),
        ]);
    }
}
