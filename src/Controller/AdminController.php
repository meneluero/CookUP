<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Loop;
use App\Entity\User;
use App\Repository\CollabRepository;
use App\Repository\LoopRepository;
use App\Repository\UserRepository;
use App\Service\UploadService;

// Panel admina. Każda akcja zaczyna się od requireRole(), więc ręczne wywołanie
// adresu przez kogoś innego niż admin kończy się 403 (gość trafia na logowanie).
final class AdminController extends AppController
{
    // komunikat po akcji - w adresie jest tylko krótki klucz, tekst wybieramy tutaj (klucz w lang/*.php)
    private const NOTICES = [
        'role' => 'admin.notice.role',
        'user-deleted' => 'admin.notice.user_deleted',
        'loop-deleted' => 'admin.notice.loop_deleted',
    ];

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly LoopRepository $loopRepository,
        private readonly UploadService $uploadService,
        private readonly CollabRepository $collabRepository,
    ) {
    }

    public function index(): void
    {
        $admin = $this->requireRole($this->userRepository, User::ROLE_ADMIN);
        $done = $_GET['done'] ?? '';

        $this->render('admin', [
            'pageTitle' => $this->t('admin.title') . ' | CookUP+',
            'activeNav' => '',
            'adminId' => $admin->getId(),
            'users' => $this->userRepository->findAll(),
            'loops' => $this->loopRepository->findAll(),
            'roles' => User::ROLES,
            'notice' => is_string($done) && isset(self::NOTICES[$done]) ? $this->t(self::NOTICES[$done]) : null,
        ]);
    }

    public function changeRole(int $id): void
    {
        $user = $this->findOtherUser($id);
        $role = (string) ($_POST['role'] ?? '');

        if (!in_array($role, User::ROLES, true)) {
            $this->renderError(400, $this->t('admin.error.unknown_role'));
            return;
        }

        $this->userRepository->updateRole($user->getId(), $role);
        $this->redirect('/admin?done=role');
    }

    public function deleteUser(int $id): void
    {
        $user = $this->findOtherUser($id);
        // pętle konta (i ich collaby) znikną z bazy przez ON DELETE CASCADE, ale pliki na dysku kasujemy sami.
        // Collaby wysłane przez to konto zostają przy cudzych pętlach (ON DELETE SET NULL), razem z plikami.
        $files = [];
        foreach ($this->loopRepository->findByUser($user->getId()) as $loop) {
            $files = [...$files, ...$this->filesOf($loop)];
        }

        $this->userRepository->delete($user->getId());
        $this->deleteFiles($files);
        $this->redirect('/admin?done=user-deleted');
    }

    public function deleteLoop(int $id): void
    {
        $this->requireRole($this->userRepository, User::ROLE_ADMIN);
        $this->requireCsrfToken();

        $loop = $this->loopRepository->find($id);

        if ($loop === null) {
            $this->renderNotFound();
            exit;
        }

        $files = $this->filesOf($loop);

        $this->loopRepository->delete($id);
        $this->deleteFiles($files);
        $this->redirect('/admin?done=loop-deleted');
    }

    // pliki pętli i jej collabów - zbieramy je przed usunięciem z bazy, bo CASCADE skasuje też wiersze collabów
    private function filesOf(Loop $loop): array
    {
        return [$loop->getAudioPath(), $loop->getCoverPath(), ...$this->collabRepository->findAudioPathsByLoop($loop->getId())];
    }

    private function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            $this->uploadService->delete($path);
        }
    }

    // wspólny początek akcji na koncie: admin + CSRF + konto istnieje + to nie jest własne konto
    private function findOtherUser(int $id): User
    {
        $admin = $this->requireRole($this->userRepository, User::ROLE_ADMIN);
        $this->requireCsrfToken();

        $user = $this->userRepository->find($id);

        if ($user === null) {
            $this->renderNotFound();
            exit;
        }

        // admin nie zmienia roli ani nie usuwa samego siebie, żeby nie zablokować sobie panelu
        if ($user->getId() === $admin->getId()) {
            $this->forbidden($this->t('admin.error.own_account'));
        }

        return $user;
    }
}
