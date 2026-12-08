<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Collab;
use App\Entity\Loop;
use App\Exception\ValidationException;
use App\Repository\CollabRepository;
use App\Repository\LoopRepository;
use App\Repository\UserRepository;
use App\Service\UploadService;
use Throwable;

// Wysyłanie collabu: inny producent dorabia swoją część do pętli i odsyła ją autorowi do oceny.
final class CollabController extends AppController
{
    public function __construct(
        private readonly LoopRepository $loopRepository,
        private readonly CollabRepository $collabRepository,
        private readonly UserRepository $userRepository,
        private readonly UploadService $uploadService,
    ) {
    }

    // GET /loops/{id}/collab - formularz, POST - zapis collabu z plikiem audio
    public function send(int $id): void
    {
        $user = $this->requireUser($this->userRepository);
        $loop = $this->loopRepository->find($id);

        if ($loop === null) {
            $this->renderNotFound();
            return;
        }

        // collab to cudza wersja pętli - do własnej pętli się go nie wysyła
        if ($loop->getUserId() === $user->getId()) {
            $this->forbidden($this->t('collab.error.own_loop'));
        }

        $hasPending = $this->collabRepository->hasPending($id, $user->getId());

        if (!$this->isPost()) {
            $this->renderForm($loop, $hasPending);
            return;
        }

        if ($this->isPostTooLarge()) {
            http_response_code(413);
            $this->renderForm($loop, $hasPending, ['errors' => [$this->t('upload.audio.too_large', ['mb' => UploadService::MAX_AUDIO_BYTES / 1024 / 1024])]]);
            return;
        }

        $this->requireCsrfToken();

        // jeden oczekujący collab na osobę i pętlę (w bazie pilnuje tego indeks collabs_one_pending_idx)
        if ($hasPending) {
            http_response_code(409);
            $this->renderForm($loop, $hasPending);
            return;
        }

        $message = trim((string) ($_POST['message'] ?? ''));
        $errors = [];

        if (mb_strlen($message) > Collab::MAX_MESSAGE_LENGTH) {
            $errors[] = $this->t('collab.error.message_too_long', ['max' => Collab::MAX_MESSAGE_LENGTH]);
        }

        try {
            $audioPath = $this->uploadService->check(
                $_FILES['audio'] ?? null, UploadService::AUDIO_TYPES, UploadService::MAX_AUDIO_BYTES, 'collabs', 'audio',
            );
        } catch (ValidationException $exception) {
            $errors[] = $this->t($exception->getMessage(), $exception->params);
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->renderForm($loop, $hasPending, ['errors' => $errors, 'message' => $message]);
            return;
        }

        $collab = new Collab(null, $id, $user->getId(), $audioPath, $message === '' ? null : $message);

        // jak przy pętli: wiersz w bazie i plik na dysku razem albo wcale
        try {
            $this->collabRepository->transaction(function () use ($collab, $audioPath): void {
                $this->collabRepository->save($collab);
                $this->uploadService->move($_FILES['audio'], $audioPath);
            });
        } catch (Throwable $exception) {
            $this->uploadService->delete($audioPath);
            error_log('Collab upload failed: ' . $exception->getMessage());

            http_response_code(500);
            $this->renderForm($loop, $hasPending, ['errors' => [$this->t('collab.error.save_failed')], 'message' => $message]);
            return;
        }

        $this->redirect('/loops/' . $id . '?collab=sent#collabs-heading');
    }

    private function renderForm(Loop $loop, bool $hasPending, array $variables = []): void
    {
        $this->render('collab', $variables + [
            'pageTitle' => $this->t('collab.send.title') . ' | CookUP+',
            'activeNav' => 'loops',
            'loop' => $loop,
            'hasPending' => $hasPending,
            'maxAudioMb' => UploadService::MAX_AUDIO_BYTES / 1024 / 1024,
            'errors' => [],
            'message' => '',
        ]);
    }
}
