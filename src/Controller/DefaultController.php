<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\LoopRepository;

final class DefaultController extends AppController
{
    private const LATEST_LOOPS = 6;

    public function __construct(private readonly LoopRepository $loopRepository)
    {
    }

    public function index(): void
    {
        $this->render('home', [
            'pageTitle' => 'CookUP+ | ' . $this->t('home.tagline'),
            'activeNav' => 'home',
            'loops' => $this->loopRepository->findLatest(self::LATEST_LOOPS),
            'isSignedIn' => $this->currentUserId() !== null,
            'loopLimit' => User::STARTER_LOOP_LIMIT,
        ]);
    }

    public function notFound(): void
    {
        $this->renderNotFound();
    }

    public function serverError(): void
    {
        $this->renderError(500, $this->t('error.server'));
    }
}
