<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepository;
use App\Service\Translator;

// Przełącznik PL / EN w nagłówku: zapisuje język w ciasteczku (zalogowanemu także w koncie) i wraca na tę samą stronę.
final class LanguageController extends AppController
{
    public const COOKIE = 'lang';
    private const COOKIE_LIFETIME = 365 * 24 * 60 * 60;

    public function __construct(private readonly UserRepository $userRepository)
    {
    }

    // POST /language z lang=pl|en i back=adres strony (formularz w partials/header.html.php)
    public function switch(): void
    {
        $this->requireCsrfToken();

        $language = Translator::languageFrom($_POST['lang'] ?? null);

        // język konta - w nim CRON wysyła newsletter (skrypt nie ma ciasteczek przeglądarki)
        $userId = $this->currentUserId();
        if ($userId !== null) {
            $this->userRepository->updateLanguage($userId, $language);
        }

        setcookie(self::COOKIE, $language, [
            'expires' => time() + self::COOKIE_LIFETIME,
            'path' => '/',
            'secure' => true,
            'httponly' => true,   // język czyta tylko serwer
            'samesite' => 'Lax',
        ]);

        $this->redirect($this->safeBackUrl((string) ($_POST['back'] ?? '/')));
    }

    // tylko adres na naszej stronie: "/loops?genre=Trap" tak, "//obca.pl" albo "https://obca.pl" nie
    // (inaczej formularz dałoby się użyć do przekierowania ofiary na obcą stronę - open redirect)
    private function safeBackUrl(string $url): string
    {
        $isLocal = str_starts_with($url, '/')
            && !str_starts_with($url, '//')
            && !str_contains($url, '\\')
            && !preg_match('/[\x00-\x1F]/', $url);

        return $isLocal ? $url : '/';
    }
}
