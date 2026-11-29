<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\FailedLoginRepository;
use App\Repository\UserRepository;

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

    // jeden ogólny komunikat - nie zdradzamy, czy konto z tym e-mailem istnieje
    private const INVALID_CREDENTIALS_ERROR = 'Invalid email or password.';

    // ten sam tekst pokazuje przeglądarka (public/js/forms.js) i serwer
    private const PASSWORD_MISMATCH_ERROR = 'Passwords do not match.';

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly FailedLoginRepository $failedLoginRepository,
    ) {
    }

    public function login(): void
    {
        if ($this->currentUserId() !== null) {
            $this->redirect('/profile');
        }

        if (!$this->isPost()) {
            // ten sam tekst dla nowego i zajętego e-maila - rejestracja nie zdradza, kto ma u nas konto
            $this->renderForm('login', [
                'notice' => isset($_GET['registered'])
                    ? 'If this email address was not used before, your account is ready. You can sign in now.'
                    : null,
            ]);
            return;
        }

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!$this->isCsrfTokenValid((string) ($_POST['csrfToken'] ?? ''))) {
            http_response_code(403);
            $this->renderForm('login', ['errors' => [self::EXPIRED_FORM_ERROR], 'form' => ['email' => $email]]);
            return;
        }

        // za długich danych nie ma żadne konto - odrzucamy je bez zapytań do bazy
        if (mb_strlen($email) > self::MAX_EMAIL_LENGTH || strlen($password) > self::MAX_PASSWORD_BYTES) {
            $this->renderForm('login', ['errors' => [self::INVALID_CREDENTIALS_ERROR]]);
            return;
        }

        // blokada sprawdzana przed hasłem, więc po 5 pomyłkach zgadywanie dalej nic nie daje
        // shortcut: liczymy próby dla e-maila, więc ktoś może celowo zablokować cudze konto na 15 minut
        if ($this->failedLoginRepository->countRecent($email, self::LOCKOUT_MINUTES) >= self::MAX_FAILED_LOGINS) {
            http_response_code(429);
            $this->renderForm('login', [
                'errors' => ['Too many failed sign-in attempts. Try again in ' . self::LOCKOUT_MINUTES . ' minutes.'],
                'form' => ['email' => $email],
            ]);
            return;
        }

        $user = $this->userRepository->findByEmail($email);

        if ($user === null || !password_verify($password, $user->getPasswordHash())) {
            $this->failedLoginRepository->record($email, (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
            $this->renderForm('login', ['errors' => [self::INVALID_CREDENTIALS_ERROR], 'form' => ['email' => $email]]);
            return;
        }

        // nowy identyfikator sesji po zalogowaniu chroni przed session fixation
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['user_name'] = $user->getName();
        $_SESSION['logged_in_at'] = time();

        $this->redirect('/profile');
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

        if (!$this->isCsrfTokenValid((string) ($_POST['csrfToken'] ?? ''))) {
            http_response_code(403);
            $this->renderForm('register', ['errors' => [self::EXPIRED_FORM_ERROR], 'form' => $form]);
            return;
        }

        // walidacja po stronie serwera - atrybuty required/minlength w HTML można ominąć
        $errors = [];

        if ($name === '') {
            $errors[] = 'Enter your name.';
        } elseif (mb_strlen($name) > self::MAX_NAME_LENGTH) {
            $errors[] = 'Name can have at most ' . self::MAX_NAME_LENGTH . ' characters.';
        }

        $isEmailValid = filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && mb_strlen($email) <= self::MAX_EMAIL_LENGTH;

        if (!$isEmailValid) {
            $errors[] = 'Enter a valid email address.';
        }
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $errors[] = 'Password must have at least ' . self::MIN_PASSWORD_LENGTH . ' characters.';
        } elseif (strlen($password) > self::MAX_PASSWORD_BYTES) {
            $errors[] = 'Password can have at most ' . self::MAX_PASSWORD_BYTES . ' characters.';
        }
        if ($password !== $confirmation) {
            $errors[] = self::PASSWORD_MISMATCH_ERROR;
        }

        if ($errors === []) {
            // zajęty e-mail kończy się tym samym przekierowaniem co nowe konto - formularz nie zdradza, kto ma u nas konto
            if ($this->userRepository->findByEmail($email) === null) {
                // create() zwraca null, gdy ten sam e-mail zapisał się równolegle - dla użytkownika efekt ten sam
                $this->userRepository->create($name, $email, password_hash($password, PASSWORD_DEFAULT), $newsletter);
            }

            $this->redirect('/login?registered=1');
        }

        $this->renderForm('register', ['errors' => $errors, 'form' => $form]);
    }

    public function logout(): void
    {
        // wylogowanie zmienia stan, więc tylko POST z tokenem CSRF
        $this->requireCsrfToken();

        $this->destroySession();
        $this->redirect('/login');
    }

    private function renderForm(string $mode, array $variables = []): void
    {
        $this->render('login', $variables + [
            'pageTitle' => ($mode === 'register' ? 'Register' : 'Sign in') . ' | CookUP+',
            'mode' => $mode,
            'errors' => [],
            'notice' => null,
            'form' => [],
            'passwordMismatchError' => self::PASSWORD_MISMATCH_ERROR,
        ]);
    }
}
