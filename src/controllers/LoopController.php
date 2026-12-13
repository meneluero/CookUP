<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Loop;
use App\Entity\User;
use App\Exception\ValidationException;
use App\Repository\CollabRepository;
use App\Repository\FavoriteRepository;
use App\Repository\LoopRepository;
use App\Repository\UserRepository;
use App\Service\UploadService;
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
        $userId = $this->currentUserId();
        $user = $userId === null ? null : $this->userRepository->find($userId);

        $this->render('loops', [
            'pageTitle' => $this->t('loops.title') . ' | CookUP+',
            'activeNav' => 'loops',
            // filtry mają własne pole wyszukiwania, więc nagłówek nie pokazuje drugiego
            'hasPageSearch' => true,
            'genres' => $this->loopRepository->findGenres(),
            'keys' => $this->loopRepository->findKeys(),
            'minBpm' => Loop::MIN_BPM,
            'maxBpm' => Loop::MAX_BPM,
            'isSignedIn' => $userId !== null,
            // reklama planu Pro tylko dla tych, którzy mogą na niego przejść (gość i Starter)
            'showProPromo' => $user === null || $user->isStarter(),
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
            'deletedAuthor' => $this->t('collab.deleted_author'),
            'collabState' => match (true) {
                $user === null => 'sign-in',
                $isOwner => 'owner',
                $this->collabRepository->hasPending($id, $user->getId()) => 'pending',
                default => 'send',
            },
            'notice' => ($_GET['collab'] ?? '') === 'sent' ? $this->t('collab.notice.sent') : null,
            // po wgraniu (przekierowanie z ?uploaded=1); widzi to tylko autor, a nie każdy z takim linkiem
            'uploadedNotice' => $isOwner && isset($_GET['uploaded']) ? $this->t('loop.notice.uploaded') : null,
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
            $this->renderUploadForm($user, ['errors' => [$this->t('upload.error.too_large', [
                'audio' => UploadService::MAX_AUDIO_BYTES / 1024 / 1024,
                'cover' => UploadService::MAX_IMAGE_BYTES / 1024 / 1024,
            ])]]);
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
                $_FILES['audio'] ?? null, UploadService::AUDIO_TYPES, UploadService::MAX_AUDIO_BYTES, 'audio', 'audio',
            );
        } catch (ValidationException $exception) {
            $errors[] = $this->t($exception->getMessage(), $exception->params);
        }

        try {
            $coverPath = $this->uploadService->check(
                $_FILES['cover'] ?? null, UploadService::IMAGE_TYPES, UploadService::MAX_IMAGE_BYTES, 'covers', 'cover',
            );
        } catch (ValidationException $exception) {
            $errors[] = $this->t($exception->getMessage(), $exception->params);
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
            $this->renderUploadForm($user, ['errors' => [$this->t('upload.error.save_failed')], 'form' => $form]);
            return;
        }

        $this->redirect('/loops/' . $loop->getId() . '?uploaded=1');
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
            $this->forbidden($this->t('download.error.wav_pro_only'));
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
            $errors[] = $this->t('upload.error.title_required');
        } elseif (mb_strlen($form['title']) > Loop::MAX_TITLE_LENGTH) {
            $errors[] = $this->t('upload.error.title_too_long', ['max' => Loop::MAX_TITLE_LENGTH]);
        }

        if (!in_array($form['genre'], Loop::GENRES, true)) {
            $errors[] = $this->t('upload.error.genre');
        }

        if (!ctype_digit($form['bpm']) || (int) $form['bpm'] < Loop::MIN_BPM || (int) $form['bpm'] > Loop::MAX_BPM) {
            $errors[] = $this->t('validation.bpm', ['min' => Loop::MIN_BPM, 'max' => Loop::MAX_BPM]);
        }

        if (!in_array($form['key'], Loop::KEYS, true)) {
            $errors[] = $this->t('upload.error.key');
        }

        if (mb_strlen($form['description']) > Loop::MAX_DESCRIPTION_LENGTH) {
            $errors[] = $this->t('upload.error.description_too_long', ['max' => Loop::MAX_DESCRIPTION_LENGTH]);
        }

        return $errors;
    }

    private function renderUploadForm(User $user, array $variables = []): void
    {
        $this->render('upload', $variables + [
            'pageTitle' => $this->t('upload.title') . ' | CookUP+',
            'activeNav' => '',
            'genres' => Loop::GENRES,
            'keys' => Loop::KEYS,
            'minBpm' => Loop::MIN_BPM,
            'maxBpm' => Loop::MAX_BPM,
            'maxAudioMb' => UploadService::MAX_AUDIO_BYTES / 1024 / 1024,
            'maxCoverMb' => UploadService::MAX_IMAGE_BYTES / 1024 / 1024,
            // licznik "4/5" tylko dla Startera - Pro i Admin nie mają limitu
            'usedLoops' => $user->isStarter() ? $this->loopRepository->countByUser($user->getId()) : null,
            'loopLimit' => User::STARTER_LOOP_LIMIT,
            'limitReached' => $this->isLimitReached($user),
            'errors' => [],
            'form' => [],
        ]);
    }

    // teksty dla public/js/loops.js - w języku strony z lang/*.php; {count} podstawia dopiero JavaScript
    private function scriptMessages(): array
    {
        return [
            'loading' => $this->t('loops.loading'),
            'empty' => $this->t('loops.empty'),
            'count' => $this->t('loops.count'),
            'added' => $this->t('favorites.added'),
            'removed' => $this->t('favorites.removed'),
            // plakietka collabu po decyzji autora pętli
            'accepted' => $this->t('collab.status.accepted'),
            'rejected' => $this->t('collab.status.rejected'),
            'reviewed' => $this->t('collab.notice.reviewed'),
            'confirmReject' => $this->t('collab.confirm_reject'),
            'networkError' => $this->t('error.network'),
            'genericError' => $this->t('error.generic'),
        ];
    }
}
