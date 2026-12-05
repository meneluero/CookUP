<?php

declare(strict_types=1);

namespace App\Controller;

use App\Data\LoopCatalog;
use App\Entity\Loop;
use App\Entity\User;
use App\Repository\CollabRepository;
use App\Repository\FavoriteRepository;
use App\Repository\LoopRepository;
use App\Repository\UserRepository;
use App\Service\UploadService;
use InvalidArgumentException;
use Throwable;

final class LoopController extends AppController
{
    public function __construct(
        private readonly LoopRepository $loopRepository,
        private readonly FavoriteRepository $favoriteRepository,
        private readonly UserRepository $userRepository,
        private readonly UploadService $uploadService,
        private readonly CollabRepository $collabRepository,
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
        $user = $userId === null ? null : $this->userRepository->find($userId);
        $isOwner = $user !== null && $user->getId() === $loop->getUserId();

        $this->render('loop', [
            'pageTitle' => $loop->getTitle() . ' | CookUP+',
            'activeNav' => 'loops',
            'loop' => $loop,
            'isFavorite' => $userId !== null && in_array($id, $this->favoriteRepository->findLoopIds($userId), true),
            // co pokazać zamiast przycisku: gość - logowanie, Starter przy cudzym WAV - Upgrade
            'downloadState' => match (true) {
                $user === null => 'sign-in',
                $this->canDownload($user, $loop) => 'allowed',
                default => 'upgrade',
            },
            // autor pętli widzi wszystkie collaby (i ocenia oczekujące), pozostali tylko zaakceptowane
            'isOwner' => $isOwner,
            'collabs' => $this->collabRepository->findByLoop($id, onlyAccepted: !$isOwner),
            'collabState' => match (true) {
                $user === null => 'sign-in',
                $isOwner => 'owner',
                $this->collabRepository->hasPending($id, $user->getId()) => 'pending',
                default => 'send',
            },
            'notice' => ($_GET['collab'] ?? '') === 'sent' ? 'Your collab was sent. The author of the loop will review it.' : null,
            'stems' => LoopCatalog::stems(),
            'comments' => LoopCatalog::comments(),
            'messages' => $this->scriptMessages(),
            'scripts' => ['/js/loops.js'],
        ]);
    }

    // GET /loops/new - formularz, POST /loops/new - zapis pętli z plikami
    public function upload(): void
    {
        $user = $this->requireUser($this->userRepository);

        if (!$this->isPost()) {
            $this->renderUploadForm($user);
            return;
        }

        if ($this->isPostTooLarge()) {
            http_response_code(413);
            $this->renderUploadForm($user, ['errors' => ['The files are too large. Audio can have at most 15 MB and the cover 2 MB.']]);
            return;
        }

        $this->requireCsrfToken();

        // limit sprawdzamy w PHP (czytelny komunikat), a w bazie pilnuje go dodatkowo wyzwalacz
        if ($this->isLimitReached($user)) {
            http_response_code(403);
            $this->renderUploadForm($user);
            return;
        }

        $form = [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'genre' => (string) ($_POST['genre'] ?? ''),
            'bpm' => trim((string) ($_POST['bpm'] ?? '')),
            'key' => (string) ($_POST['key'] ?? ''),
            'description' => trim((string) ($_POST['description'] ?? '')),
        ];
        $errors = $this->validate($form);

        try {
            $audioPath = $this->uploadService->check(
                $_FILES['audio'] ?? null, UploadService::AUDIO_TYPES, UploadService::MAX_AUDIO_BYTES, 'audio', 'audio file',
            );
        } catch (InvalidArgumentException $exception) {
            $errors[] = $exception->getMessage();
        }

        try {
            $coverPath = $this->uploadService->check(
                $_FILES['cover'] ?? null, UploadService::IMAGE_TYPES, UploadService::MAX_IMAGE_BYTES, 'covers', 'cover image',
            );
        } catch (InvalidArgumentException $exception) {
            $errors[] = $exception->getMessage();
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->renderUploadForm($user, ['errors' => $errors, 'form' => $form]);
            return;
        }

        $loop = new Loop(
            id: null,
            userId: $user->getId(),
            title: $form['title'],
            genre: $form['genre'],
            bpm: (int) $form['bpm'],
            musicalKey: $form['key'],
            audioPath: $audioPath,
            coverPath: $coverPath,
            description: $form['description'] === '' ? null : $form['description'],
        );

        // TRANSAKCJA: wiersz w bazie i oba pliki na dysku zapisują się razem - albo wszystko, albo nic.
        // Gdy coś się nie uda (np. wyzwalacz odrzuci 6. pętlę Startera), baza się cofa, a pliki kasujemy.
        try {
            $this->loopRepository->transaction(function () use ($loop, $audioPath, $coverPath): void {
                $this->loopRepository->save($loop);
                $this->uploadService->move($_FILES['audio'], $audioPath);
                $this->uploadService->move($_FILES['cover'], $coverPath);
            });
        } catch (Throwable $exception) {
            $this->uploadService->delete($audioPath);
            $this->uploadService->delete($coverPath);
            error_log('Loop upload failed: ' . $exception->getMessage());

            http_response_code(500);
            $this->renderUploadForm($user, ['errors' => ['Could not save the loop. Please try again.'], 'form' => $form]);
            return;
        }

        $this->redirect('/loops/' . $loop->getId());
    }

    // GET /loops/{id}/download - plik jako załącznik, uprawnienia sprawdza serwer
    public function download(int $id): void
    {
        $user = $this->requireUser($this->userRepository);
        $loop = $this->loopRepository->find($id);
        $file = $loop === null ? '' : $this->uploadService->fullPath($loop->getAudioPath());

        if ($loop === null || !is_file($file)) {
            $this->renderNotFound();
            return;
        }

        if (!$this->canDownload($user, $loop)) {
            $this->forbidden('Starter accounts can download MP3 loops only. Upgrade to Pro on the Pricing page to download WAV files.');
        }

        // nazwa pliku z tytułu, tylko bezpieczne znaki (cudzysłów w nagłówku zepsułby Content-Disposition)
        $fileName = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $loop->getTitle()), '-') ?: 'loop';

        header('Content-Type: ' . ($loop->getAudioFormat() === 'wav' ? 'audio/wav' : 'audio/mpeg'));
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: attachment; filename="' . $fileName . '.' . $loop->getAudioFormat() . '"');
        readfile($file);
    }

    // Starter: MP3 albo własne pliki; Pro i Admin: wszystko (AGENTS.md - role i uprawnienia)
    private function canDownload(User $user, Loop $loop): bool
    {
        return !$user->isStarter() || $loop->getAudioFormat() === 'mp3' || $loop->getUserId() === $user->getId();
    }

    private function isLimitReached(User $user): bool
    {
        return $user->isStarter() && $this->loopRepository->countByUser($user->getId()) >= User::STARTER_LOOP_LIMIT;
    }

    /**
     * @param array<string, string> $form
     * @return list<string>
     */
    private function validate(array $form): array
    {
        $errors = [];

        if ($form['title'] === '') {
            $errors[] = 'Enter a title.';
        } elseif (mb_strlen($form['title']) > Loop::MAX_TITLE_LENGTH) {
            $errors[] = 'Title can have at most ' . Loop::MAX_TITLE_LENGTH . ' characters.';
        }

        if (!in_array($form['genre'], Loop::GENRES, true)) {
            $errors[] = 'Choose a genre from the list.';
        }

        if (!ctype_digit($form['bpm']) || (int) $form['bpm'] < Loop::MIN_BPM || (int) $form['bpm'] > Loop::MAX_BPM) {
            $errors[] = 'BPM must be a whole number between ' . Loop::MIN_BPM . ' and ' . Loop::MAX_BPM . '.';
        }

        if (!in_array($form['key'], Loop::KEYS, true)) {
            $errors[] = 'Choose a key from the list.';
        }

        if (mb_strlen($form['description']) > Loop::MAX_DESCRIPTION_LENGTH) {
            $errors[] = 'Description can have at most ' . Loop::MAX_DESCRIPTION_LENGTH . ' characters.';
        }

        return $errors;
    }

    private function renderUploadForm(User $user, array $variables = []): void
    {
        $this->render('upload', $variables + [
            'pageTitle' => 'Upload a loop | CookUP+',
            'activeNav' => '',
            'genres' => Loop::GENRES,
            'keys' => Loop::KEYS,
            'minBpm' => Loop::MIN_BPM,
            'maxBpm' => Loop::MAX_BPM,
            // licznik "4/5" tylko dla Startera - Pro i Admin nie mają limitu
            'usedLoops' => $user->isStarter() ? $this->loopRepository->countByUser($user->getId()) : null,
            'loopLimit' => User::STARTER_LOOP_LIMIT,
            'limitReached' => $this->isLimitReached($user),
            'errors' => [],
            'form' => [],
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
            // plakietka collabu po decyzji autora pętli
            'accepted' => 'Accepted',
            'rejected' => 'Rejected',
            'reviewed' => 'Decision saved.',
            'networkError' => 'Could not reach the server. Check your connection and try again.',
            'genericError' => 'Something went wrong. Please try again.',
        ];
    }
}
