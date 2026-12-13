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

        // safeBackUrl() z AppController - tylko adresy w naszym serwisie (ochrona przed open redirect)
        $this->redirect($this->safeBackUrl((string) ($_POST['back'] ?? '/')));
    }
}
