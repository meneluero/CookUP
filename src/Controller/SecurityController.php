<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\FailedLoginRepository;
use App\Repository\UserRepository;
use App\Service\MailService;
use RuntimeException;

final class SecurityController extends AppController
{
    private const MIN_PASSWORD_LENGTH = 8;
    // bcrypt (password_hash) bierze pod uwagę tylko pierwsze 72 bajty hasła - dłuższego nie przyjmujemy
    private const MAX_PASSWORD_BYTES = 72;
    private const MAX_NAME_LENGTH = 120;
    private const MAX_EMAIL_LENGTH = 255;

    // po tylu nieudanych próbach w ciągu LOCKOUT_MINUTES logowanie na ten e-mail jest zablokowane
    private const MAX_FAILED_LOGINS = 5;
    private const LOCKOUT_MINUTES = 15;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly FailedLoginRepository $failedLoginRepository,
        private readonly MailService $mailService,
    ) {
    }

    public function login(): void
    {
        if ($this->currentUserId() !== null) {
            $this->redirect($this->backAfterLogin());
        }

        if (!$this->isPost()) {
            // te same teksty dla nowego i zajętego e-maila - rejestracja nie zdradza, kto ma u nas konto;
            // ?mail= porównujemy z jedną znaną wartością, nic z adresu nie trafia na stronę
            $mailFailed = ($_GET['mail'] ?? '') === 'failed';
            $this->renderForm('login', variables: [
                'notice' => isset($_GET['registered'])
                    ? $this->t($mailFailed ? 'auth.notice.registered_mail_failed' : 'auth.notice.registered')
                    : null,
            ]);
            return;
        }

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!$this->isCsrfTokenValid($this->submittedCsrfToken())) {
            $this->renderForm('login', 403, ['errors' => [$this->t('error.form_expired')], 'form' => ['email' => $email]]);
            return;
        }

        // za długich danych nie ma żadne konto - odrzucamy je bez zapytań do bazy
        if (mb_strlen($email) > self::MAX_EMAIL_LENGTH || strlen($password) > self::MAX_PASSWORD_BYTES) {
            $this->renderForm('login', 422, ['errors' => [$this->t('auth.error.invalid_credentials')]]);
            return;
        }

        // blokada sprawdzana przed hasłem, więc po 5 pomyłkach zgadywanie dalej nic nie daje
        // shortcut: liczymy próby dla e-maila, więc ktoś może celowo zablokować cudze konto na 15 minut
        if ($this->failedLoginRepository->countRecent($email, self::LOCKOUT_MINUTES) >= self::MAX_FAILED_LOGINS) {
            $this->renderForm('login', 429, [
                'errors' => [$this->t('auth.error.locked', ['minutes' => self::LOCKOUT_MINUTES])],
                'form' => ['email' => $email],
            ]);
            return;
        }

        $user = $this->userRepository->findByEmail($email);

        if ($user === null || !password_verify($password, $user->getPasswordHash())) {
            $this->failedLoginRepository->record($email, (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
            // jeden ogólny komunikat - nie zdradzamy, czy konto z tym e-mailem istnieje
            $this->renderForm('login', 422, ['errors' => [$this->t('auth.error.invalid_credentials')], 'form' => ['email' => $email]]);
            return;
        }

        $this->startUserSession($user);
        $this->redirect($this->backAfterLogin());
    }

    private function startUserSession(User $user): void
    {
        // nowy identyfikator sesji po zalogowaniu chroni przed session fixation
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['user_name'] = $user->getName();
    }

    // dokąd po zalogowaniu: strona, z której przyszedł użytkownik (?back= w linku, potem ukryte pole formularza),
    // a bez niej albo przy obcym adresie - profil
    private function backAfterLogin(): string
    {
        return $this->safeBackUrl((string) ($_POST['back'] ?? $_GET['back'] ?? ''), '/profile');
    }

    public function register(): void
    {
        if ($this->currentUserId() !== null) {
            $this->redirect('/profile');
        }

        if (!$this->isPost()) {
            $this->renderForm('register');
            return;
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['passwordConfirmation'] ?? '');
        $newsletter = isset($_POST['newsletter']);

        // hasła nigdy nie wracają do formularza
        $form = ['name' => $name, 'email' => $email, 'newsletter' => $newsletter];

        if (!$this->isCsrfTokenValid($this->submittedCsrfToken())) {
            $this->renderForm('register', 403, ['errors' => [$this->t('error.form_expired')], 'form' => $form]);
            return;
        }

        $errors = $this->validateRegistration($name, $email, $password, $confirmation);

        if ($errors !== []) {
            $this->renderForm('register', 422, ['errors' => $errors, 'form' => $form]);
            return;
        }

        // create() zwraca null, gdy ten sam e-mail zapisał się równolegle - traktujemy to jak zajęty adres
        $isNewAccount = $this->userRepository->findByEmail($email) === null
            && $this->userRepository->create($name, $email, password_hash($password, PASSWORD_DEFAULT), $newsletter, $this->language()) !== null;

        $isMailSent = $this->sendRegistrationEmail($isNewAccount, $email, $name);

        $this->redirect('/login?registered=1' . ($isMailSent ? '' : '&mail=failed'));
    }

    /**
     * Walidacja po stronie serwera - atrybuty required/minlength w HTML można ominąć.
     *
     * @return list<string>
     */
    private function validateRegistration(string $name, string $email, string $password, string $confirmation): array
    {
        $errors = [];

        if ($name === '') {
            $errors[] = $this->t('auth.error.name_required');
        } elseif (mb_strlen($name) > self::MAX_NAME_LENGTH) {
            $errors[] = $this->t('auth.error.name_too_long', ['max' => self::MAX_NAME_LENGTH]);
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > self::MAX_EMAIL_LENGTH) {
            $errors[] = $this->t('auth.error.email_invalid');
        }

        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $errors[] = $this->t('auth.error.password_too_short', ['min' => self::MIN_PASSWORD_LENGTH]);
        } elseif (strlen($password) > self::MAX_PASSWORD_BYTES) {
            $errors[] = $this->t('auth.error.password_too_long', ['max' => self::MAX_PASSWORD_BYTES]);
        }

        if ($password !== $confirmation) {
            $errors[] = $this->t('auth.error.password_mismatch');
        }

        return $errors;
    }

    // Zajęty e-mail: mail z ostrzeżeniem do właściciela i to samo przekierowanie co przy nowym koncie, więc formularz
    // nie zdradza, kto ma u nas konto. Konto jest już zapisane - błąd poczty go nie cofa, tylko daje false.
    private function sendRegistrationEmail(bool $isNewAccount, string $email, string $name): bool
    {
        try {
            if ($isNewAccount) {
                $this->mailService->sendWelcomeEmail($email, $name);
            } else {
                $this->mailService->sendAccountExistsEmail($email);
            }

            return true;
        } catch (RuntimeException $exception) {
            error_log($exception->getMessage()); // szczegóły SMTP tylko do logu, użytkownik widzi krótki komunikat

            return false;
        }
    }

    public function logout(): void
    {
        // wylogowanie zmienia stan, więc tylko POST z tokenem CSRF
        $this->requireCsrfToken();

        $this->destroySession();
        $this->redirect('/login');
    }

    private function renderForm(string $mode, int $statusCode = 200, array $variables = []): void
    {
        http_response_code($statusCode);

        $this->render('login', $variables + [
            'pageTitle' => $this->t($mode === 'register' ? 'auth.register' : 'auth.sign_in') . ' | CookUP+',
            'mode' => $mode,
            'errors' => [],
            'notice' => null,
            'form' => [],
            'minPasswordLength' => self::MIN_PASSWORD_LENGTH,
            'back' => $this->backAfterLogin(),
            // ten sam tekst pokazuje przeglądarka (public/js/forms.js) i serwer
            'passwordMismatchError' => $this->t('auth.error.password_mismatch'),
        ]);
    }
}
