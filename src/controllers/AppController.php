<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\Translator;

abstract class AppController
{
    // tłumaczenia w języku bieżącego żądania - ustawia je raz public/index.php (język z ciasteczka)
    private static Translator $translator;

    public static function useTranslator(Translator $translator): void
    {
        self::$translator = $translator;
    }

    // tekst z lang/pl.php albo lang/en.php, np. t('upload.title') albo t('validation.bpm', ['min' => 60, 'max' => 200])
    protected function t(string $key, array $params = []): string
    {
        return self::$translator->get($key, $params);
    }

    // język bieżącego żądania: 'pl' albo 'en'
    protected function language(): string
    {
        return self::$translator->language();
    }

    protected function render(string $template, array $variables = []): void
    {
        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        // dane wspólne dla każdego widoku: token CSRF (formularz wylogowania w nagłówku), imię zalogowanego,
        // język (<html lang>, przełącznik PL/EN), bieżący adres (powrót po zmianie języka), link "Zaloguj się"
        // z powrotem na tę stronę i $t('klucz') - przetłumaczony tekst, od razu zabezpieczony przez htmlspecialchars()
        $variables += [
            'csrfToken' => $this->csrfToken(),
            'currentUserName' => $_SESSION['user_name'] ?? null,
            'lang' => $this->language(),
            'dateFormat' => self::$translator->get('date.format'),
            'currentUrl' => (string) ($_SERVER['REQUEST_URI'] ?? '/'),
            'loginUrl' => $this->loginUrl(),
            't' => static fn (string $key, array $params = []): string => htmlspecialchars(self::$translator->get($key, $params)),
        ];

        extract($variables, EXTR_SKIP);
        require $templatePath;
    }

    protected function renderNotFound(): void
    {
        $this->renderError(404, $this->t('error.not_found'));
    }

    // wspólna strona błędu (400, 403, 404, 500); tytuł strony wynika z kodu, np. error.title.404
    protected function renderError(int $statusCode, string $message): void
    {
        http_response_code($statusCode);

        $this->render('error', [
            'pageTitle' => $this->t('error.title.' . $statusCode) . ' | CookUP+',
            'statusCode' => $statusCode,
            'message' => $message,
        ]);
    }

    protected function forbidden(?string $message = null): never
    {
        $this->renderError(403, $message ?? $this->t('error.forbidden'));
        exit;
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    // formularz z plikami większy niż post_max_size: PHP odrzuca wtedy wszystkie dane (także token CSRF),
    // więc zamiast mylącego "formularz wygasł" pokazujemy komunikat o rozmiarze
    protected function isPostTooLarge(): bool
    {
        return $_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
    }

    // 303 See Other - po POST przeglądarka przechodzi na GET (wzorzec Post/Redirect/Get),
    // więc odświeżenie strony nie wyśle formularza ponownie
    protected function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }

    protected function currentUserId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    // ochrona strony po stronie serwera - samo ukrycie linku w menu nie wystarcza
    protected function requireLogin(): int
    {
        $userId = $this->currentUserId();

        if ($userId === null) {
            $this->unauthorized();
        }

        return $userId;
    }

    // niezalogowany na stronie HTML trafia na logowanie, a po nim wraca na stronę, którą chciał otworzyć
    // (tylko GET - wysłanego formularza nie da się powtórzyć przekierowaniem). ApiController odpowiada zamiast tego 401.
    protected function unauthorized(): never
    {
        $this->redirect($this->isPost() ? '/login' : $this->loginUrl());
    }

    // logowanie z powrotem na bieżącą stronę; z samego logowania i rejestracji nie ma po co wracać
    protected function loginUrl(): string
    {
        $url = (string) ($_SERVER['REQUEST_URI'] ?? '/');

        return in_array(parse_url($url, PHP_URL_PATH), ['/login', '/register'], true)
            ? '/login'
            : '/login?back=' . rawurlencode($url);
    }

    // tylko adres na naszej stronie: "/loops?genre=Trap" tak, "//obca.pl" albo "https://obca.pl" nie
    // (inaczej formularz dałoby się użyć do przekierowania ofiary na obcą stronę - open redirect)
    protected function safeBackUrl(string $url, string $fallback = '/'): string
    {
        $isLocal = str_starts_with($url, '/')
            && !str_starts_with($url, '//')
            && !str_contains($url, '\\')
            && !preg_match('/[\x00-\x1F]/', $url);

        return $isLocal ? $url : $fallback;
    }

    // zalogowany użytkownik pobrany z bazy - rola jest zawsze aktualna, nie z sesji
    protected function requireUser(UserRepository $userRepository): User
    {
        $user = $userRepository->find($this->requireLogin());

        // konto usunięte w trakcie sesji - kończymy sesję, żeby nie krążyć między /login a stroną
        if ($user === null) {
            $this->destroySession();
            $this->unauthorized();
        }

        return $user;
    }

    // gość trafia na logowanie, a zalogowany bez wymaganej roli dostaje 403
    protected function requireRole(UserRepository $userRepository, string ...$roles): User
    {
        $user = $this->requireUser($userRepository);

        if (!in_array($user->getRole(), $roles, true)) {
            $this->forbidden();
        }

        return $user;
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    protected function isCsrfTokenValid(string $token): bool
    {
        // hash_equals porównuje w stałym czasie, więc czas odpowiedzi nie zdradza tokenu
        return isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    // dla akcji POST bez własnego formularza do ponownego wyświetlenia (wylogowanie, upgrade, panel admina)
    protected function requireCsrfToken(): void
    {
        if (!$this->isCsrfTokenValid($this->submittedCsrfToken())) {
            $this->forbidden($this->t('error.form_expired'));
        }
    }

    // formularz HTML wysyła token w ukrytym polu (ApiController czyta go z nagłówka)
    protected function submittedCsrfToken(): string
    {
        return (string) ($_POST['csrfToken'] ?? '');
    }

    // czyści dane sesji, ciasteczko w przeglądarce i sesję na serwerze
    protected function destroySession(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }
}
