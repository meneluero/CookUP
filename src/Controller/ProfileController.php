<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Collab;
use App\Entity\User;
use App\Repository\CollabRepository;
use App\Repository\LoopFilter;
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

    // GET /profile - własny profil: pętle z limitem, ulubione i collaby
    public function index(): void
    {
        $user = $this->requireUser($this->userRepository);
        $incomingCollabs = $this->collabRepository->findIncoming($user->getId());

        $this->render('profile', [
            'pageTitle' => $user->getName() . ' | CookUP+',
            'activeNav' => 'profile',
            'isPublic' => false,
            'user' => $user,
            'loops' => $this->loopRepository->findByUser($user->getId()),
            // limit pętli pokazujemy tylko Starterowi (Pro i Admin nie mają limitu)
            'loopLimit' => $user->isStarter() ? User::STARTER_LOOP_LIMIT : null,
            // pusty filtr + id użytkownika = wszystkie jego ulubione (JOIN z favorites)
            'favorites' => $this->loopRepository->findByFilter(new LoopFilter(), $user->getId()),
            // ekran "Collab - przychodzące i wysłane" z README
            'incomingCollabs' => $incomingCollabs,
            // collaby do moich pętli, które czekają na moją decyzję ("Do oceny: n")
            'pendingCount' => count(array_filter($incomingCollabs, static fn (Collab $collab): bool => $collab->isPending())),
            'sentCollabs' => $this->collabRepository->findSent($user->getId()),
            'deletedAuthor' => $this->t('collab.deleted_author'),
        ]);
    }

    // POST /profile/newsletter z newsletter=1 (zapis) albo 0 (wypisanie) - formularz na własnym profilu.
    // Docelowa wartość zamiast "przełącz", więc podwójne kliknięcie nie cofa wyboru.
    public function newsletter(): void
    {
        $user = $this->requireUser($this->userRepository);
        $this->requireCsrfToken();

        $this->userRepository->updateNewsletter($user->getId(), ($_POST['newsletter'] ?? '') === '1');

        $this->redirect('/profile');
    }

    // GET /users/{id} - publiczny profil producenta, widzi go też gość; bez e-maila, ulubionych i collabów
    public function show(int $id): void
    {
        $user = $this->userRepository->find($id);

        if ($user === null) {
            $this->renderNotFound();
            return;
        }

        $this->render('profile', [
            'pageTitle' => $user->getName() . ' | CookUP+',
            'activeNav' => '',
            'isPublic' => true,
            'user' => $user,
            'loops' => $this->loopRepository->findByUser($id),
        ]);
    }
}
